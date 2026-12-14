<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$error = '';

$kategoriBarang = [
    'Elektronik',
    'Aksesoris',
    'Dokumen',
    'Pakaian',
    'Tas dan Dompet',
    'Lainnya',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $tanggalTemuan = $_POST['tanggal_temuan'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    // Mengambil ID user yang sedang login.
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$userId || $userId < 1) {
        $error = 'Sesi pengguna tidak valid. Silakan login kembali.';
    } elseif (
        $namaBarang === '' ||
        $kategori === '' ||
        $lokasi === '' ||
        $tanggalTemuan === '' ||
        $deskripsi === '' ||
        !isset($_FILES['foto']) ||
        $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        $error = 'Semua kolom wajib diisi, termasuk foto barang.';
    } elseif (
        strlen($namaBarang) > 100 ||
        strlen($kategori) > 50 ||
        strlen($lokasi) > 100 ||
        !in_array($kategori, $kategoriBarang, true) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalTemuan) ||
        !checkdate(
            (int) substr($tanggalTemuan, 5, 2),
            (int) substr($tanggalTemuan, 8, 2),
            (int) substr($tanggalTemuan, 0, 4)
        ) ||
        $tanggalTemuan > date('Y-m-d')
    ) {
        $error = 'Data yang dimasukkan tidak valid.';
    } else {
        $fotoPath = null;
        $tujuanFoto = null;

        try {
            // Proses upload foto.
            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Upload foto gagal.');
                }

                if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    throw new RuntimeException('Ukuran foto melebihi batas.');
                }

                $tmpFoto = $_FILES['foto']['tmp_name'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpFoto);

                $formatFoto = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];

                if (
                    !isset($formatFoto[$mime]) ||
                    getimagesize($tmpFoto) === false
                ) {
                    throw new RuntimeException('Format foto tidak valid.');
                }

                $folderFoto = __DIR__ . '/uploads/barang/';

                if (
                    !is_dir($folderFoto) &&
                    !mkdir($folderFoto, 0755, true)
                ) {
                    throw new RuntimeException('Folder foto gagal dibuat.');
                }

                $namaFile = bin2hex(random_bytes(16)) . '.' . $formatFoto[$mime];
                $tujuanFoto = $folderFoto . $namaFile;

                if (!move_uploaded_file($tmpFoto, $tujuanFoto)) {
                    throw new RuntimeException('Foto gagal disimpan.');
                }

                $fotoPath = $namaFile;
            }

            // Mulai transaksi database.
            $conn->beginTransaction();

            // Simpan barang temuan.
            $sql = "INSERT INTO barang_temuan (
                nama_barang,
                kategori,
                lokasi,
                tanggal_ditemukan,
                deskripsi,
                foto,
                status,
                user_id,
                deleted_at
            ) VALUES (
                :nama_barang,
                :kategori,
                :lokasi,
                :tanggal_ditemukan,
                :deskripsi,
                :foto,
                'menunggu',
                :user_id,
                NULL
            )";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':nama_barang' => $namaBarang,
                ':kategori' => $kategori,
                ':lokasi' => $lokasi,
                ':tanggal_ditemukan' => $tanggalTemuan,
                ':deskripsi' => $deskripsi,
                ':foto' => $fotoPath,
                ':user_id' => $userId,
            ]);

            // Simpan notifikasi untuk seluruh admin.
            $sqlNotif = "INSERT INTO notifications (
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
            AND deleted_at IS NULL";

            $stmtNotif = $conn->prepare($sqlNotif);
            $stmtNotif->execute([
                ':title' => 'Barang Temuan Baru',
                ':message' => "Ada laporan barang temuan baru: {$namaBarang} di {$lokasi}. Silakan periksa dan verifikasi laporan tersebut.",
                ':type' => 'barang_temuan',
                ':created_by' => $userId,
            ]);

            // Simpan seluruh perubahan.
            $conn->commit();

            header('Location: temuan-barang.php?berhasil=1');
            exit;
        } catch (Throwable $e) {
            // Batalkan transaksi jika terjadi kesalahan.
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            // Hapus foto jika penyimpanan database gagal.
            if ($tujuanFoto !== null && is_file($tujuanFoto)) {
                unlink($tujuanFoto);
            }

            error_log('[Findora] Gagal menyimpan laporan temuan: ' . $e->getMessage());

            $error = 'Laporan gagal dikirim. Silakan coba lagi.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Temuan Barang | Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <?php require_once __DIR__ . '/layout/sidebar.php'; ?>
    <?php require_once __DIR__ . '/layout/topbar.php'; ?>

    <main class="main-content">
        <section class="report-container">

            <div class="report-header">
                <h1>Laporan Temuan Barang</h1>
                <p>
                    Laporkan barang yang ditemukan agar pemiliknya dapat menemukannya kembali.
                </p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form
                action=""
                method="POST"
                enctype="multipart/form-data"
                class="report-form"
                id="formLaporanTemuan"
            >

                <div class="form-group">
                    <label for="nama_barang">Nama Barang</label>
                    <input
                        type="text"
                        id="nama_barang"
                        name="nama_barang"
                        placeholder="Contoh: Dompet hitam"
                        maxlength="100"
                        value="<?= htmlspecialchars($_POST['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori Barang</label>
                    <select id="kategori" name="kategori" required>
                        <option value="">Pilih kategori</option>

                        <?php foreach ($kategoriBarang as $item): ?>
                            <option
                                value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>"
                                <?= (($_POST['kategori'] ?? '') === $item) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi Ditemukan</label>
                    <input
                        type="text"
                        id="lokasi"
                        name="lokasi"
                        placeholder="Contoh: Gedung A, lantai 2"
                        maxlength="100"
                        value="<?= htmlspecialchars($_POST['lokasi'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="tanggal_temuan">Tanggal Ditemukan</label>
                    <input
                        type="date"
                        id="tanggal_temuan"
                        name="tanggal_temuan"
                        value="<?= htmlspecialchars($_POST['tanggal_temuan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        max="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi Barang</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        placeholder="Jelaskan ciri-ciri barang yang ditemukan..."
                        required
                    ><?= htmlspecialchars($_POST['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <div class="form-group full-width">
                    <label for="foto">Foto Barang</label>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >
                    <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>

                    <div id="previewContainer" class="preview-container">
                        <img id="previewFoto" src="" alt="Preview foto barang">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="temuan-barang.php" class="btn btn-cancel">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-submit">
                        Tambah Barang
                    </button>
                </div>

            </form>
        </section>
    </main>

    <!-- Modal Konfirmasi -->
    <div class="confirm-overlay" id="modalKonfirmasi">
        <div class="confirm-modal">

            <div class="confirm-icon">
                <i class="fa-solid fa-circle-question"></i>
            </div>

            <h3>Konfirmasi Tambah Barang</h3>
            <p>
                Apakah Anda yakin menambahkan barang tersebut?
            </p>

            <div class="confirm-actions" id="confirmActions">
                <button type="button" class="btn btn-cancel" id="btnBatal">
                    Batal
                </button>
                <button type="button" class="btn btn-submit" id="btnYakin">
                    Yakin
                </button>
            </div>

            <div class="confirm-loading" id="confirmLoading">
                <span class="loading-spinner"></span>
                <p>Sedang mengirim laporan...</p>
            </div>

        </div>
    </div>

    <script src="js/script.js"></script>

</body>

</html>