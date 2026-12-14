<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";
$id_barang = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_barang || $id_barang < 1) {
    http_response_code(400);
    exit("ID barang tidak valid.");
}

try {
    $sql = "SELECT
                barang_temuan.*,
                users.nama AS nama_pengunggah,
                users.foto AS foto_profil_pengunggah
            FROM barang_temuan
            LEFT JOIN users
                ON barang_temuan.user_id = users.id
            WHERE barang_temuan.id = :id
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':id' => $id_barang
    ]);

    $barang = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$barang) {
        http_response_code(404);
        exit("Barang temuan tidak ditemukan.");
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Terjadi kesalahan saat mengambil data barang.");
}

$nama_barang = $barang['nama_barang'] ?? 'Nama barang tidak tersedia';
$kategori = $barang['kategori'] ?? 'Tidak diketahui';
$lokasi = $barang['lokasi'] ?? 'Lokasi tidak tersedia';
$deskripsi = $barang['deskripsi'] ?? 'Belum ada deskripsi barang.';
$status = $barang['status'] ?? 'Belum diketahui';
$tanggal = $barang['tanggal_ditemukan'] ?? null;
$foto_barang = $barang['foto'] ?? '';
$nama_pengunggah = $barang['nama_pengunggah'] ?? 'Pengguna tidak diketahui';
$foto_profil_pengunggah = $barang['foto_profil_pengunggah'] ?? '';

$status_normal = strtolower(trim($status));

$barang_tersedia = in_array(
    $status_normal,
    ['belum diklaim', 'tersedia'],
    true
);

$foto_url = '';

if ($foto_barang !== '') {
    $foto_url = 'uploads/barang/' . basename($foto_barang);
}

$foto_profil_url = '';

if (!empty($foto_profil_pengunggah)) {
    $foto_profil_url = $foto_profil_pengunggah;
}

function h($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Barang - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <?php require_once __DIR__ . "/layout/sidebar.php"; ?>
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <main class="detail-barang-content">

        <section class="detail-barang-header">

            <a href="temuan-barang.php" class="detail-back-button">
                &larr; Kembali ke Barang Temuan
            </a>

            <h1>Detail Barang</h1>
            <p>
                Informasi lengkap barang temuan dan pengajuan klaim kepemilikan.
            </p>

        </section>

        <section class="detail-barang-card">

            <div class="detail-barang-image">

                <?php if ($foto_url !== ''): ?>

                    <img
                        src="<?= h($foto_url) ?>"
                        alt="<?= h($nama_barang) ?>"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >

                    <div class="detail-image-placeholder" style="display: none;">
                        <span>Foto barang belum tersedia</span>
                    </div>

                <?php else: ?>

                    <div class="detail-image-placeholder">
                        <span>Foto barang belum tersedia</span>
                    </div>

                <?php endif; ?>

            </div>

            <div class="detail-barang-information">

                <span class="detail-barang-category">
                    <?= h($kategori) ?>
                </span>

                <span class="detail-barang-status">
                    <?= h($status) ?>
                </span>

                <h2><?= h($nama_barang) ?></h2>

                <div class="detail-information-item">
                    <span class="detail-information-label">Lokasi Penemuan</span>
                    <p><?= h($lokasi) ?></p>
                </div>

                <div class="detail-information-item">
                    <span class="detail-information-label">Tanggal Ditemukan</span>
                    <p>
                        <?php if ($tanggal): ?>
                            <?= h(date('d-m-Y', strtotime($tanggal))) ?>
                        <?php else: ?>
                            Tidak tersedia
                        <?php endif; ?>
                    </p>
                </div>

                <div class="detail-information-item">
                    <span class="detail-information-label">Deskripsi Barang</span>
                    <p><?= nl2br(h($deskripsi)) ?></p>
                </div>

                <div class="detail-information-item">

                    <span class="detail-information-label">Diunggah oleh</span>

                    <div class="detail-uploader">

                        <?php if ($foto_profil_url !== ''): ?>

                            <img
                                src="<?= h($foto_profil_url) ?>"
                                alt="Foto profil <?= h($nama_pengunggah) ?>"
                                class="detail-uploader-image"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >

                            <div class="detail-uploader-placeholder" style="display: none;">
                                <?= h(strtoupper(substr($nama_pengunggah, 0, 1))) ?>
                            </div>

                        <?php else: ?>

                            <div class="detail-uploader-placeholder">
                                <?= h(strtoupper(substr($nama_pengunggah, 0, 1))) ?>
                            </div>

                        <?php endif; ?>

                        <span class="detail-uploader-name">
                            <?= h($nama_pengunggah) ?>
                        </span>

                    </div>

                </div>

                <div class="detail-barang-action">

                    <?php if ($barang_tersedia): ?>

                        <a
                            href="klaim-barang.php?id=<?= (int) $id_barang ?>"
                            class="detail-claim-button"
                        >
                            Klaim Barang
                        </a>

                        <p class="detail-claim-note">
                            Pengajuan klaim akan diperiksa oleh admin.
                        </p>

                    <?php else: ?>

                        <button
                            type="button"
                            class="detail-claim-button"
                            disabled
                        >
                            Barang Tidak Tersedia
                        </button>

                        <p class="detail-claim-note">
                            Barang ini tidak dapat diajukan klaim saat ini.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

    <script src="js/script.js"></script>

</body>
</html>