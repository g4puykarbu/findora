<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = (int) $_SESSION["user_id"];
$barangId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// Validasi ID barang.
if (!$barangId) {
    header("Location: temuan-barang.php");
    exit;
}

// Ambil data barang.
$queryBarang = "
    SELECT
        id,
        nama_barang,
        kategori,
        deskripsi,
        lokasi,
        foto,
        status
    FROM barang_temuan
    WHERE id = :id
    AND status = 'tersedia'
    AND deleted_at IS NULL
    LIMIT 1
";

$stmtBarang = $conn->prepare($queryBarang);
$stmtBarang->execute([
    ":id" => $barangId,
]);

$barang = $stmtBarang->fetch(PDO::FETCH_ASSOC);

// Pastikan barang tersedia.
if (!$barang) {
    die("Barang tidak ditemukan atau sudah tidak tersedia untuk diklaim.");
}

// Ambil data pengguna.
$queryUser = "
    SELECT id, nama, nim
    FROM users
    WHERE id = :id
    AND deleted_at IS NULL
    LIMIT 1
";

$stmtUser = $conn->prepare($queryUser);
$stmtUser->execute([
    ":id" => $userId,
]);

$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Data pengguna tidak ditemukan.");
}

$error = "";

// Proses pengajuan klaim.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $deskripsiKlaim = trim($_POST["deskripsiKlaim"] ?? "");
    $setuju = isset($_POST["setuju"]);

    // Validasi deskripsi.
    if ($deskripsiKlaim === "") {
        $error = "Mohon lengkapi deskripsi klaim.";
    } elseif (!$setuju) {
        $error = "Anda harus menyetujui syarat dan ketentuan.";
    } elseif (
        !isset($_FILES["buktiKepemilikan"]) ||
        $_FILES["buktiKepemilikan"]["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "Silakan upload bukti kepemilikan.";
    } else {
        $file = $_FILES["buktiKepemilikan"];
        $maxSize = 5 * 1024 * 1024;

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "application/pdf" => "pdf",
        ];

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($file["tmp_name"]);

        // Validasi ukuran file.
        if ($file["size"] > $maxSize) {
            $error = "Ukuran file maksimal 5 MB.";
        } elseif (!isset($allowedTypes[$mimeType])) {
            // Validasi format file.
            $error = "Format file harus JPG, PNG, atau PDF.";
        } else {
            // Cek ulang ketersediaan barang.
            $checkBarang = $conn->prepare("
                SELECT id
                FROM barang_temuan
                WHERE id = :id
                AND status = 'tersedia'
                AND deleted_at IS NULL
                LIMIT 1
            ");

            $checkBarang->execute([
                ":id" => $barangId,
            ]);

            // Cek klaim yang masih menunggu dari user yang sama.
            $checkKlaim = $conn->prepare("
                SELECT id
                FROM klaim
                WHERE barang_id = :barang_id
                AND user_id = :user_id
                AND status = 'menunggu'
                AND deleted_at IS NULL
                LIMIT 1
            ");

            $checkKlaim->execute([
                ":barang_id" => $barangId,
                ":user_id" => $userId,
            ]);

            if (!$checkBarang->fetch()) {
                $error = "Barang sudah tidak tersedia untuk diklaim.";
            } elseif ($checkKlaim->fetch()) {
                $error = "Anda sudah mengajukan klaim untuk barang ini.";
            } else {
                // Lokasi penyimpanan file.
                $uploadDir = __DIR__ . "/uploads/bukti-klaim/";

                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true)) {
                        $error = "Folder penyimpanan bukti gagal dibuat.";
                    }
                }

                if ($error === "") {
                    // Buat nama file unik.
                    $extension = $allowedTypes[$mimeType];
                    $fileName = bin2hex(random_bytes(16)) . "." . $extension;
                    $filePath = $uploadDir . $fileName;
                    $databasePath = "uploads/bukti-klaim/" . $fileName;

                    // Upload file.
                    if (move_uploaded_file($file["tmp_name"], $filePath)) {
                        try {
                            // Mulai transaksi database.
                            $conn->beginTransaction();

                            // Simpan pengajuan klaim.
                            $queryInsert = "
                                INSERT INTO klaim (
                                    barang_id,
                                    user_id,
                                    alasan,
                                    bukti,
                                    status,
                                    created_by
                                ) VALUES (
                                    :barang_id,
                                    :user_id,
                                    :alasan,
                                    :bukti,
                                    'menunggu',
                                    :created_by
                                )
                            ";

                            $stmtInsert = $conn->prepare($queryInsert);
                            $stmtInsert->execute([
                                ":barang_id" => $barangId,
                                ":user_id" => $userId,
                                ":alasan" => $deskripsiKlaim,
                                ":bukti" => $databasePath,
                                ":created_by" => $userId,
                            ]);

                            // Kirim notifikasi kepada seluruh admin.
                            $stmtNotifAdmin = $conn->prepare("
                                INSERT INTO notifications (
                                    user_id,
                                    title,
                                    message,
                                    type,
                                    created_by
                                )
                                SELECT
                                    id,
                                    :title,
                                    :message,
                                    :type,
                                    :created_by
                                FROM users
                                WHERE role = 'admin'
                                AND deleted_at IS NULL
                            ");

                            $stmtNotifAdmin->execute([
                                ":title" => "Pengajuan Klaim Baru",
                                ":message" => "Ada pengajuan klaim untuk barang {$barang['nama_barang']} yang membutuhkan verifikasi.",
                                ":type" => "klaim",
                                ":created_by" => $userId,
                            ]);

                            // Simpan seluruh perubahan.
                            $conn->commit();

                            // Simpan pesan sukses ke session.
                            $_SESSION["flash_success"] = "Pengajuan klaim berhasil, menunggu persetujuan admin.";

                            // Redirect ke halaman temuan barang.
                            header("Location: temuan-barang.php");
                            exit;
                        } catch (Throwable $e) {
                            // Batalkan transaksi.
                            if ($conn->inTransaction()) {
                                $conn->rollBack();
                            }

                            // Hapus file jika database gagal.
                            if (file_exists($filePath)) {
                                unlink($filePath);
                            }

                            error_log("Findora Claim Error: " . $e->getMessage());

                            $error = "Terjadi kesalahan saat mengirim klaim.";
                        }
                    } else {
                        $error = "Gagal mengupload bukti kepemilikan.";
                    }
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Klaim Barang - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <?php require_once "layout/sidebar.php"; ?>
    <?php require_once "layout/topbar.php"; ?>

    <div class="claim-container">
        <div class="claim-card">

            <div class="claim-header">
                <h3 class="claim-title">Pengajuan Klaim Barang</h3>
                <p class="claim-subtitle">
                    Lengkapi informasi berikut untuk mengajukan klaim kepemilikan barang.
                </p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <div class="item-info">
                <h6 class="item-info-title">Barang yang Diklaim</h6>

                <div class="item-info-content">
                    <p>
                        <strong>Nama Barang:</strong>
                        <?= htmlspecialchars($barang["nama_barang"], ENT_QUOTES, "UTF-8") ?>
                    </p>

                    <p>
                        <strong>Kategori:</strong>
                        <?= htmlspecialchars($barang["kategori"], ENT_QUOTES, "UTF-8") ?>
                    </p>

                    <p>
                        <strong>Lokasi:</strong>
                        <?= htmlspecialchars($barang["lokasi"] ?? "-", ENT_QUOTES, "UTF-8") ?>
                    </p>

                    <p class="mb-0">
                        <strong>Status:</strong>
                        <span class="badge bg-success">Tersedia</span>
                    </p>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data" id="formKlaim">

                <div class="form-group mb-3">
                    <label for="nama" class="form-label">
                        Nama Pemilik
                    </label>
                    <input
                        type="text"
                        id="nama"
                        class="form-control"
                        value="<?= htmlspecialchars($user["nama"], ENT_QUOTES, "UTF-8") ?>"
                        readonly
                    >
                </div>

                <div class="form-group mb-3">
                    <label for="nim" class="form-label">
                        NIM
                    </label>
                    <input
                        type="text"
                        id="nim"
                        class="form-control"
                        value="<?= htmlspecialchars($user["nim"], ENT_QUOTES, "UTF-8") ?>"
                        readonly
                    >
                </div>

                <div class="form-group mb-3">
                    <label for="deskripsiKlaim" class="form-label">
                        Deskripsi Barang
                    </label>
                    <textarea
                        name="deskripsiKlaim"
                        id="deskripsiKlaim"
                        class="form-control"
                        rows="5"
                        placeholder="Jelaskan ciri-ciri barang yang dapat membuktikan bahwa barang tersebut milik Anda..."
                        required
                    ><?= htmlspecialchars($_POST["deskripsiKlaim"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>
                    <small class="form-text">
                        Berikan informasi yang jelas mengenai ciri-ciri barang.
                    </small>
                </div>

                <div class="form-group mb-3">
                    <label for="buktiKepemilikan" class="form-label">
                        Bukti Kepemilikan
                    </label>
                    <input
                        type="file"
                        name="buktiKepemilikan"
                        id="buktiKepemilikan"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.pdf"
                        required
                    >
                    <small class="form-text">
                        Format JPG, PNG, atau PDF. Maksimal 5 MB.
                    </small>

                    <div id="namaFile" class="file-info"></div>
                </div>

                <div class="terms-box">
                    <h6 class="terms-title">
                        Syarat dan Ketentuan Klaim
                    </h6>

                    <ol class="terms-list">
                        <li>
                            Pengajuan klaim hanya boleh dilakukan oleh pihak yang benar-benar memiliki barang tersebut.
                        </li>
                        <li>
                            Pengguna wajib memberikan deskripsi barang dan bukti kepemilikan yang sesuai.
                        </li>
                        <li>
                            Informasi dan bukti yang diberikan harus benar serta dapat dipertanggungjawabkan.
                        </li>
                        <li>
                            Setiap pengajuan klaim akan diperiksa dan diverifikasi oleh admin Findora.
                        </li>
                        <li>
                            Pengajuan klaim belum berarti barang otomatis menjadi milik pengguna. Pengguna harus menunggu hasil verifikasi admin.
                        </li>
                        <li>
                            Admin berhak menolak pengajuan apabila informasi atau bukti kepemilikan tidak cukup meyakinkan.
                        </li>
                    </ol>

                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="setuju"
                            id="setuju"
                            required
                        >
                        <label class="form-check-label" for="setuju">
                            Saya telah membaca dan menyetujui syarat dan ketentuan klaim barang.
                        </label>
                    </div>
                </div>

                <div class="claim-actions">
                    <a href="detail-barang.php?id=<?= $barangId ?>" class="btn btn-cancel">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-submit">
                        Kirim Klaim
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Klaim -->
    <div class="confirm-overlay" id="modalKonfirmasiKlaim">
        <div class="confirm-modal">
            <div class="confirm-icon">
                <i class="fa-solid fa-circle-question"></i>
            </div>

            <h3>Konfirmasi Klaim</h3>
            <p>Apakah kamu yakin ingin mengajukan klaim barang ini?</p>

            <div class="confirm-actions" id="confirmActionsKlaim">
                <button type="button" class="btn btn-cancel" id="btnTidakKlaim">
                    Tidak
                </button>
                <button type="button" class="btn btn-submit" id="btnYakinKlaim">
                    Yakin
                </button>
            </div>

            <div class="confirm-loading" id="confirmLoadingKlaim">
                <span class="loading-spinner"></span>
                <p>Sedang mengirim klaim...</p>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>

</body>

</html>