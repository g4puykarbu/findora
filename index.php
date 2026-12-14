<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = $_SESSION['user_id'];

// ==========================================
// RINGKASAN AKTIVITAS PENGGUNA
// ==========================================

$queryBarang = $conn->prepare("
    SELECT COUNT(*)
    FROM barang_temuan
    WHERE user_id = ?
    AND deleted_at IS NULL
");
$queryBarang->execute([$userId]);
$totalBarang = $queryBarang->fetchColumn();

$queryKlaim = $conn->prepare("
    SELECT COUNT(*)
    FROM klaim
    WHERE user_id = ?
    AND deleted_at IS NULL
");
$queryKlaim->execute([$userId]);
$totalKlaim = $queryKlaim->fetchColumn();

$queryLaporan = $conn->prepare("
    SELECT COUNT(*)
    FROM laporan_fasilitas
    WHERE user_id = ?
    AND deleted_at IS NULL
");
$queryLaporan->execute([$userId]);
$totalLaporan = $queryLaporan->fetchColumn();

$queryMenunggu = $conn->prepare("
    SELECT
        (SELECT COUNT(*) FROM klaim
         WHERE user_id = ? AND status = 'menunggu'
         AND deleted_at IS NULL)
        +
        (SELECT COUNT(*) FROM laporan_fasilitas
         WHERE user_id = ? AND status = 'menunggu'
         AND deleted_at IS NULL)
");
$queryMenunggu->execute([$userId, $userId]);
$totalMenunggu = $queryMenunggu->fetchColumn();

// ==========================================
// AKTIVITAS TERBARU
// ==========================================

$queryAktivitas = $conn->prepare("
    SELECT *
    FROM (
        SELECT
            'Klaim Barang' AS jenis,
            barang_temuan.nama_barang AS judul,
            klaim.status,
            klaim.created_at
        FROM klaim
        JOIN barang_temuan
            ON klaim.barang_id = barang_temuan.id
        WHERE klaim.user_id = ?
        AND klaim.deleted_at IS NULL

        UNION ALL

        SELECT
            'Laporan Fasilitas' AS jenis,
            laporan_fasilitas.nama_fasilitas AS judul,
            laporan_fasilitas.status,
            laporan_fasilitas.created_at
        FROM laporan_fasilitas
        WHERE laporan_fasilitas.user_id = ?
        AND laporan_fasilitas.deleted_at IS NULL
    ) AS aktivitas
    ORDER BY created_at DESC
    LIMIT 4
");

$queryAktivitas->execute([$userId, $userId]);
$aktivitasTerbaru = $queryAktivitas->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// BARANG TEMUAN TERBARU
// ==========================================

$queryTemuan = $conn->query("
    SELECT
        id,
        nama_barang,
        kategori,
        tanggal_ditemukan
    FROM barang_temuan
    WHERE status = 'tersedia'
    AND deleted_at IS NULL
    ORDER BY created_at DESC
    LIMIT 3
");

$barangTerbaru = $queryTemuan->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . "/layout/sidebar.php"; ?>

    <!-- TOPBAR -->
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="dashboard-content">

        <!-- WELCOME SECTION -->
        <section class="welcome-card">

            <div class="welcome-left">
                <div class="welcome-avatar">

                    <?php if ($fotoAda): ?>
                        <img src="<?= htmlspecialchars($foto) ?>" alt="Foto Profil">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/>
                            <path d="M4 21C4 16.6 7.6 14 12 14C16.4 14 20 16.6 20 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    <?php endif; ?>

                </div>

                <div>
                    <div class="welcome-label">PORTAL MAHASISWA</div>
                    <h1>Halo, <?= htmlspecialchars($nama) ?>!</h1>
                    <p>Selamat datang kembali di layanan Findora.</p>
                </div>
            </div>

            <div class="welcome-right">
                <div class="student-number">
                    <span>NIM Mahasiswa</span>
                    <strong><?= htmlspecialchars($nim) ?></strong>
                </div>

                <div class="account-status">
                    <span></span>
                    Akun Aktif
                </div>
            </div>

        </section>

        <!-- RINGKASAN AKTIVITAS -->
        <section class="user-summary">

            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fa-solid fa-box"></i>
                </div>

                <div>
                    <p>Barang Dilaporkan</p>
                    <h2><?= $totalBarang ?></h2>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fa-solid fa-file-circle-check"></i>
                </div>

                <div>
                    <p>Klaim Saya</p>
                    <h2><?= $totalKlaim ?></h2>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>

                <div>
                    <p>Laporan Fasilitas</p>
                    <h2><?= $totalLaporan ?></h2>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fa-regular fa-clock"></i>
                </div>

                <div>
                    <p>Menunggu Konfirmasi</p>
                    <h2><?= $totalMenunggu ?></h2>
                </div>
            </div>

        </section>

        <!-- AKTIVITAS DAN BARANG TERBARU -->
        <section class="user-dashboard-grid">

            <!-- AKTIVITAS TERBARU -->
            <div class="user-panel">

                <div class="user-panel-header">
                    <div>
                        <h2>Aktivitas Terbaru</h2>
                        <p>Riwayat aktivitas akun kamu.</p>
                    </div>
                </div>

                <div class="activity-list">

                    <?php if (count($aktivitasTerbaru) > 0): ?>

                        <?php foreach ($aktivitasTerbaru as $aktivitas): ?>

                            <div class="activity-item">

                                <div class="activity-icon">
                                    <i class="fa-solid <?= $aktivitas['jenis'] === 'Klaim Barang' ? 'fa-box' : 'fa-clipboard-list' ?>"></i>
                                </div>

                                <div class="activity-info">
                                    <h4><?= htmlspecialchars($aktivitas['jenis']) ?></h4>
                                    <p><?= htmlspecialchars($aktivitas['judul']) ?></p>
                                    <span>
                                        <?= date('d-m-Y H:i', strtotime($aktivitas['created_at'])) ?>
                                    </span>
                                </div>

                                <span class="activity-status status-<?= htmlspecialchars($aktivitas['status']) ?>">
                                    <?= htmlspecialchars(ucfirst($aktivitas['status'])) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty-activity">
                            <i class="fa-regular fa-folder-open"></i>
                            <p>Belum ada aktivitas.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- BARANG TEMUAN TERBARU -->
            <div class="user-panel">

                <div class="user-panel-header">
                    <div>
                        <h2>Barang Temuan Terbaru</h2>
                        <p>Barang yang tersedia untuk diklaim.</p>
                    </div>

                    <a href="temuan-barang.php">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
                </div>

                <div class="latest-items">

                    <?php if (count($barangTerbaru) > 0): ?>

                        <?php foreach ($barangTerbaru as $barang): ?>

                            <div class="latest-item">

                                <div class="latest-item-icon">
                                    <i class="fa-solid fa-box"></i>
                                </div>

                                <div class="latest-item-info">
                                    <h4><?= htmlspecialchars($barang['nama_barang']) ?></h4>
                                    <p><?= htmlspecialchars($barang['kategori']) ?></p>
                                    <span>
                                        <?= $barang['tanggal_ditemukan']
                                            ? date('d-m-Y', strtotime($barang['tanggal_ditemukan']))
                                            : '-' ?>
                                    </span>
                                </div>

                                <span class="available-status">Tersedia</span>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty-activity">
                            <i class="fa-regular fa-folder-open"></i>
                            <p>Belum ada barang tersedia.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

    <!-- JAVASCRIPT -->
    <script src="js/script.js"></script>

</body>
</html>