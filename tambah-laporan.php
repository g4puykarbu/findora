<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = (int) $_SESSION["user_id"];
$pesan = "";
$tipePesan = "";

// Proses pengiriman laporan.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $namaFasilitas = trim($_POST["nama_fasilitas"] ?? "");
    $lokasi = trim($_POST["lokasi"] ?? "");
    $tingkatKerusakan = $_POST["tingkat_kerusakan"] ?? "";
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    // Validasi CSRF.
    if (
        empty($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"])
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $tipePesan = "danger";
    } elseif (
        $namaFasilitas === "" ||
        $lokasi === "" ||
        $deskripsi === "" ||
        !in_array($tingkatKerusakan, ["rendah", "sedang", "tinggi"], true) ||
        !isset($_FILES["foto"]) ||
        $_FILES["foto"]["error"] === UPLOAD_ERR_NO_FILE
    ) {
        $pesan = "Mohon lengkapi seluruh data laporan, termasuk foto kerusakan.";
        $tipePesan = "danger";
    } else {
        $foto = null;
        $fileBerhasilUpload = false;
        $folderUpload = __DIR__ . "/uploads/laporan-fasilitas/";

        try {
            // Upload foto wajib.
            if (
                isset($_FILES["foto"]) &&
                $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                    throw new Exception("Terjadi kesalahan saat mengunggah foto.");
                }

                if ($_FILES["foto"]["size"] > 5 * 1024 * 1024) {
                    throw new Exception("Ukuran foto maksimal 5 MB.");
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($_FILES["foto"]["tmp_name"]);

                $formatFoto = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp",
                ];

                if (!isset($formatFoto[$mimeType])) {
                    throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
                }

                if (getimagesize($_FILES["foto"]["tmp_name"]) === false) {
                    throw new Exception("File yang diunggah bukan gambar valid.");
                }

                if (!is_dir($folderUpload)) {
                    if (!mkdir($folderUpload, 0755, true)) {
                        throw new Exception("Folder upload tidak dapat dibuat.");
                    }
                }

                $namaFile = bin2hex(random_bytes(16)) . "." . $formatFoto[$mimeType];
                $pathFoto = $folderUpload . $namaFile;

                if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $pathFoto)) {
                    throw new Exception("Foto gagal diunggah.");
                }

                $foto = $namaFile;
                $fileBerhasilUpload = true;
            }

            // Mulai transaksi database.
            $conn->beginTransaction();

            // Simpan laporan fasilitas.
            $query = "
                INSERT INTO laporan_fasilitas (
                    user_id,
                    nama_fasilitas,
                    lokasi,
                    tingkat_kerusakan,
                    deskripsi,
                    foto,
                    created_by
                ) VALUES (
                    :user_id,
                    :nama_fasilitas,
                    :lokasi,
                    :tingkat_kerusakan,
                    :deskripsi,
                    :foto,
                    :created_by
                )
            ";

            $stmt = $conn->prepare($query);
            $stmt->execute([
                ":user_id" => $userId,
                ":nama_fasilitas" => $namaFasilitas,
                ":lokasi" => $lokasi,
                ":tingkat_kerusakan" => $tingkatKerusakan,
                ":deskripsi" => $deskripsi,
                ":foto" => $foto,
                ":created_by" => $userId,
            ]);

            // Simpan notifikasi untuk user.
            $stmtNotif = $conn->prepare("
                INSERT INTO notifications (
                    user_id,
                    title,
                    message,
                    type,
                    created_by
                ) VALUES (
                    :user_id,
                    :title,
                    :message,
                    :type,
                    :created_by
                )
            ");

            $stmtNotif->execute([
                ":user_id" => $userId,
                ":title" => "Laporan Berhasil Dibuat",
                ":message" => "Laporan fasilitas {$namaFasilitas} berhasil dikirim dan sedang menunggu verifikasi admin.",
                ":type" => "laporan_fasilitas",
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
                ":title" => "Laporan Fasilitas Baru",
                ":message" => "Ada laporan fasilitas {$namaFasilitas} di {$lokasi} yang membutuhkan pemeriksaan.",
                ":type" => "laporan_fasilitas",
                ":created_by" => $userId,
            ]);

            // Simpan seluruh perubahan.
            $conn->commit();

            // Buat token CSRF baru.
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            // Redirect ke halaman laporan.
            header("Location: laporan.php?berhasil=1");
            exit;
        } catch (Throwable $e) {
            // Batalkan transaksi jika terjadi kesalahan.
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            // Hapus foto jika database gagal menyimpan.
            if ($fileBerhasilUpload && $foto !== null) {
                $pathFoto = $folderUpload . $foto;

                if (file_exists($pathFoto)) {
                    unlink($pathFoto);
                }
            }

            error_log($e->getMessage());

            $pesan = $e instanceof PDOException
                ? "Terjadi kesalahan saat menyimpan laporan."
                : $e->getMessage();

            $tipePesan = "danger";
        }
    }
}

// Buat token CSRF.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Laporan Fasilitas - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>
    <?php include __DIR__ . "/layout/sidebar.php"; ?>
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <main class="lapor-content">
        <div class="lapor-container">
            <div class="lapor-card">

                <div class="lapor-header">
                    <h1 class="lapor-title">Buat Laporan Fasilitas</h1>
                    <p class="lapor-subtitle">
                        Laporkan fasilitas kampus yang mengalami kerusakan agar segera ditindaklanjuti.
                    </p>
                </div>

                <?php if ($pesan !== ""): ?>
                    <div class="lapor-alert <?= htmlspecialchars($tipePesan, ENT_QUOTES, 'UTF-8'); ?>">
                        <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="formLaporan">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <div class="lapor-form-group">
                        <label class="lapor-label" for="nama_fasilitas">
                            Nama Fasilitas <span>*</span>
                        </label>
                        <input
                            type="text"
                            class="lapor-control"
                            id="nama_fasilitas"
                            name="nama_fasilitas"
                            placeholder="Contoh: Proyektor, AC, Meja, Kursi"
                            maxlength="100"
                            value="<?= htmlspecialchars($_POST["nama_fasilitas"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="lapor-form-group">
                        <label class="lapor-label" for="lokasi">
                            Lokasi Fasilitas <span>*</span>
                        </label>
                        <input
                            type="text"
                            class="lapor-control"
                            id="lokasi"
                            name="lokasi"
                            placeholder="Contoh: Gedung A, Ruang 203"
                            maxlength="150"
                            value="<?= htmlspecialchars($_POST["lokasi"] ?? "", ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="lapor-form-group">
                        <label class="lapor-label" for="tingkat_kerusakan">
                            Tingkat Kerusakan <span>*</span>
                        </label>
                        <select
                            class="lapor-control"
                            id="tingkat_kerusakan"
                            name="tingkat_kerusakan"
                            required
                        >
                            <option value="">Pilih tingkat kerusakan</option>
                            <option value="rendah" <?= ($_POST["tingkat_kerusakan"] ?? "") === "rendah" ? "selected" : ""; ?>>
                                Rendah
                            </option>
                            <option value="sedang" <?= ($_POST["tingkat_kerusakan"] ?? "") === "sedang" ? "selected" : ""; ?>>
                                Sedang
                            </option>
                            <option value="tinggi" <?= ($_POST["tingkat_kerusakan"] ?? "") === "tinggi" ? "selected" : ""; ?>>
                                Tinggi
                            </option>
                        </select>
                    </div>

                    <div class="lapor-form-group">
                        <label class="lapor-label" for="deskripsi">
                            Deskripsi Kerusakan <span>*</span>
                        </label>
                        <textarea
                            class="lapor-control lapor-textarea"
                            id="deskripsi"
                            name="deskripsi"
                            rows="5"
                            placeholder="Jelaskan kondisi kerusakan fasilitas secara lengkap..."
                            required
                        ><?= htmlspecialchars($_POST["deskripsi"] ?? "", ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="lapor-form-group">
                        <label class="lapor-label" for="foto">
                            Foto Kerusakan <span>*</span>
                        </label>
                        <input
                            type="file"
                            class="lapor-control"
                            id="foto"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                        <small class="lapor-help">
                            Foto wajib diunggah. Format JPG, PNG, atau WEBP. Maksimal ukuran 5 MB.
                        </small>

                        <div class="lapor-preview" id="previewContainer" hidden>
                            <img src="" id="previewFoto" alt="Preview foto kerusakan">
                            <button type="button" id="hapusFoto" class="lapor-remove-photo">
                                Hapus Foto
                            </button>
                        </div>
                    </div>

                    <div class="lapor-info-box">
                        <h3>
                            <i class="fas fa-info-circle"></i>
                            Informasi Pelaporan
                        </h3>
                        <ul>
                            <li>Pastikan informasi fasilitas dan lokasi sudah benar.</li>
                            <li>Foto kerusakan wajib disertakan sebagai bukti laporan.</li>
                            <li>Admin akan memeriksa laporan yang telah dikirim.</li>
                            <li>Status laporan dapat berubah menjadi Menunggu, Diterima, Dalam Proses, Selesai, atau Ditolak.</li>
                            <li>Kamu akan menerima notifikasi setiap kali terdapat perubahan status laporan.</li>
                        </ul>
                    </div>

                    <div class="lapor-actions">
                        <a href="laporan.php" class="lapor-btn-cancel">
                            Batal
                        </a>
                        <button type="submit" class="lapor-btn-submit">
                            Kirim Laporan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </main>

    <!-- Modal Konfirmasi Laporan -->
    <div class="confirm-overlay" id="modalKonfirmasiLaporan">
        <div class="confirm-modal">
            <div class="confirm-icon">
                <i class="fa-solid fa-circle-question"></i>
            </div>

            <h3>Konfirmasi Laporan</h3>
            <p>Apakah kamu yakin ingin mengirim laporan fasilitas ini?</p>

            <div class="confirm-actions" id="confirmActionsLaporan">
                <button type="button" class="btn btn-cancel" id="btnBatalLaporan">
                    Batal
                </button>
                <button type="button" class="btn btn-submit" id="btnYakinLaporan">
                    Yakin
                </button>
            </div>

            <div class="confirm-loading" id="confirmLoadingLaporan">
                <span class="loading-spinner"></span>
                <p>Sedang mengirim laporan...</p>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script src="js/tambah-laporan.js"></script>
</body>

</html>