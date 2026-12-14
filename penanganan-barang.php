<?php

$menuAktif = 'penanganan-barang.php';

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    header("Location: login.php");
    exit;
}

// Filter pencarian dan kategori penanganan.
$keyword = trim($_GET['q'] ?? '');
$jenis = trim($_GET['jenis'] ?? '');

$kategoriValid = [
    'disimpan',
    'disumbangkan',
    'diserahkan',
    'dimusnahkan',
    'lainnya',
];

$where = [
    "pb.status = 'selesai'",
    "pb.deleted_at IS NULL",
    "bt.deleted_at IS NULL",
];

$params = [];

if ($keyword !== '') {
    $where[] = "(bt.nama_barang LIKE ? OR bt.kategori LIKE ? OR bt.lokasi LIKE ?)";

    $search = "%" . $keyword . "%";

    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if ($jenis !== '' && in_array($jenis, $kategoriValid, true)) {
    $where[] = "pb.jenis_penanganan = ?";
    $params[] = $jenis;
}

$whereSql = implode(" AND ", $where);

// ==========================================
// RINGKASAN PENANGANAN
// ==========================================

$queryRingkasan = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(pb.jenis_penanganan = 'disimpan') AS disimpan,
        SUM(pb.jenis_penanganan = 'disumbangkan') AS disumbangkan,
        SUM(pb.jenis_penanganan = 'diserahkan') AS diserahkan,
        SUM(pb.jenis_penanganan = 'dimusnahkan') AS dimusnahkan
    FROM penanganan_barang pb
    INNER JOIN barang_temuan bt
        ON bt.id = pb.barang_id
    WHERE pb.status = 'selesai'
      AND pb.deleted_at IS NULL
      AND bt.deleted_at IS NULL
");

$queryRingkasan->execute();
$ringkasan = $queryRingkasan->fetch(PDO::FETCH_ASSOC);

// ==========================================
// DAFTAR BARANG YANG SUDAH DITANGANI
// ==========================================

$queryBarang = $conn->prepare("
    SELECT
        bt.id,
        bt.nama_barang,
        bt.kategori,
        bt.deskripsi,
        bt.lokasi,
        bt.foto,
        bt.tanggal_ditemukan,
        pb.jenis_penanganan,
        pb.tanggal_penanganan,
        pb.catatan
    FROM penanganan_barang pb
    INNER JOIN barang_temuan bt
        ON bt.id = pb.barang_id
    WHERE $whereSql
    ORDER BY pb.tanggal_penanganan DESC, pb.updated_at DESC
");

$queryBarang->execute($params);
$daftarBarang = $queryBarang->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// FUNGSI BANTUAN
// ==========================================

function e($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function labelPenanganan($jenis)
{
    $labels = [
        'disimpan' => 'Disimpan',
        'disumbangkan' => 'Disumbangkan',
        'diserahkan' => 'Diserahkan',
        'dimusnahkan' => 'Dimusnahkan',
        'lainnya' => 'Lainnya',
    ];

    return $labels[$jenis] ?? 'Belum ditentukan';
}

function formatTanggal($tanggal)
{
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return 'Tanggal tidak tersedia';
    }

    return date('d M Y', strtotime($tanggal));
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penanganan Barang - Findora</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/penanganan-barang.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>
    <!-- SIDEBAR -->
    <?php require_once __DIR__ . "/layout/sidebar.php"; ?>

    <!-- TOPBAR -->
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <main class="dashboard-content handling-content">

        <!-- HEADER -->
        <div class="handling-heading">
            <div class="handling-heading-text">
                <h1>Penanganan Barang</h1>
                <p>
                    Lihat informasi barang temuan yang telah selesai ditangani
                    oleh pihak Findora.
                </p>
            </div>

            <div class="handling-heading-icon">
                <i class="fa-solid fa-box-archive"></i>
            </div>
        </div>

        <!-- STATISTIK -->
        <section class="handling-stats">
            <article class="handling-stat-card">
                <span class="handling-stat-icon">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>

                <div>
                    <p>Total Ditangani</p>
                    <strong>
                        <?= number_format((int) ($ringkasan['total'] ?? 0), 0, ',', '.') ?>
                    </strong>
                </div>
            </article>

            <article class="handling-stat-card">
                <span class="handling-stat-icon saved">
                    <i class="fa-solid fa-box"></i>
                </span>

                <div>
                    <p>Disimpan</p>
                    <strong>
                        <?= number_format((int) ($ringkasan['disimpan'] ?? 0), 0, ',', '.') ?>
                    </strong>
                </div>
            </article>

            <article class="handling-stat-card">
                <span class="handling-stat-icon donated">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                </span>

                <div>
                    <p>Disumbangkan</p>
                    <strong>
                        <?= number_format((int) ($ringkasan['disumbangkan'] ?? 0), 0, ',', '.') ?>
                    </strong>
                </div>
            </article>

            <article class="handling-stat-card">
                <span class="handling-stat-icon handed">
                    <i class="fa-solid fa-handshake"></i>
                </span>

                <div>
                    <p>Diserahkan</p>
                    <strong>
                        <?= number_format((int) ($ringkasan['diserahkan'] ?? 0), 0, ',', '.') ?>
                    </strong>
                </div>
            </article>
        </section>

        <!-- RIWAYAT PENANGANAN -->
        <section class="handling-list-section">
            <div class="handling-list-heading">
                <div>
                    <h2>Riwayat Penanganan</h2>
                    <p>
                        Daftar barang yang proses penanganannya telah selesai.
                    </p>
                </div>

                <span class="handling-result-count">
                    <?= count($daftarBarang) ?> barang
                </span>
            </div>

            <!-- FILTER -->
            <form class="handling-filter" method="GET" action="">
                <label class="handling-search">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        name="q"
                        value="<?= e($keyword) ?>"
                        placeholder="Cari nama, kategori, atau lokasi barang..."
                        aria-label="Cari barang"
                    >
                </label>

                <select name="jenis" aria-label="Filter jenis penanganan">
                    <option value="">
                        Semua Penanganan
                    </option>

                    <?php foreach ($kategoriValid as $kategori): ?>
                        <option
                            value="<?= e($kategori) ?>"
                            <?= $jenis === $kategori ? 'selected' : '' ?>
                        >
                            <?= e(labelPenanganan($kategori)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="handling-filter-button">
                    <i class="fa-solid fa-filter"></i>
                    Filter
                </button>

                <?php if ($keyword !== '' || $jenis !== ''): ?>
                    <a href="penanganan-barang.php" class="handling-reset-button">
                        Reset
                    </a>
                <?php endif; ?>
            </form>

            <!-- DAFTAR BARANG -->
            <?php if (count($daftarBarang) > 0): ?>
                <div class="handling-grid">
                    <?php foreach ($daftarBarang as $barang): ?>
                        <?php
                        $foto = trim((string) ($barang['foto'] ?? ''));
                        $fotoAda = $foto !== '';
                        $statusJenis = $barang['jenis_penanganan'] ?? '';
                        ?>

                        <article class="handling-card">

                            <!-- FOTO BARANG -->
                            <div class="handling-card-image">
                                <?php if ($fotoAda): ?>
                                    <img
                                        src="<?= e($foto) ?>"
                                        alt="<?= e($barang['nama_barang']) ?>"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="handling-no-image">
                                        <i class="fa-regular fa-image"></i>
                                        <span>Foto tidak tersedia</span>
                                    </div>
                                <?php endif; ?>

                                <span class="handling-complete-badge">
                                    <i class="fa-solid fa-check"></i>
                                    Selesai
                                </span>
                            </div>

                            <!-- INFORMASI BARANG -->
                            <div class="handling-card-body">
                                <div class="handling-card-top">
                                    <span class="handling-category">
                                        <?= e($barang['kategori']) ?>
                                    </span>

                                    <span class="handling-date">
                                        <?= e(formatTanggal($barang['tanggal_penanganan'])) ?>
                                    </span>
                                </div>

                                <h3>
                                    <?= e($barang['nama_barang']) ?>
                                </h3>

                                <p class="handling-description">
                                    <?= e($barang['deskripsi'] ?: 'Tidak ada deskripsi barang.') ?>
                                </p>

                                <div class="handling-location">
                                    <i class="fa-solid fa-location-dot"></i>

                                    <span>
                                        <?= e($barang['lokasi'] ?: 'Lokasi tidak tersedia') ?>
                                    </span>
                                </div>

                                <!-- JENIS PENANGANAN -->
                                <div class="handling-type handling-type-<?= e($statusJenis) ?>">
                                    <span>Jenis penanganan</span>

                                    <strong>
                                        <?= e(labelPenanganan($statusJenis)) ?>
                                    </strong>
                                </div>

                                <!-- CATATAN -->
                                <?php if (!empty($barang['catatan'])): ?>
                                    <div class="handling-note">
                                        <span>Catatan</span>

                                        <p>
                                            <?= e($barang['catatan']) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>

                <!-- EMPTY STATE -->
                <div class="handling-empty">
                    <div class="handling-empty-icon">
                        <i class="fa-solid fa-box"></i>
                    </div>

                    <h3>Belum Ada Riwayat Penanganan</h3>

                    <p>
                        <?php if ($keyword !== '' || $jenis !== ''): ?>
                            Tidak ada barang yang cocok dengan pencarian
                            atau filter tersebut.
                        <?php else: ?>
                            Informasi barang yang telah selesai ditangani
                            akan ditampilkan di halaman ini.
                        <?php endif; ?>
                    </p>

                    <?php if ($keyword !== '' || $jenis !== ''): ?>
                        <a href="penanganan-barang.php">
                            Tampilkan semua barang
                        </a>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </section>
    </main>

    <script src="js/script.js"></script>
    <script src="js/penanganan-barang.js"></script>
</body>

</html>