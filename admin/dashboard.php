<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

$activePage = 'dashboard';

// Pastikan hanya admin yang bisa mengakses halaman ini.
if (($role ?? '') !== 'admin') {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini hanya untuk admin.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - Findora</title>

    <link rel="stylesheet" href="../css/admin/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <div class="admin-layout">

        <!-- SIDEBAR -->
        <?php require_once __DIR__ . "/components/sidebar.php"; ?>

        <!-- MAIN AREA -->
        <div class="main-area">

            <!-- TOPBAR -->
            <?php require_once __DIR__ . "/components/topbar.php"; ?>

            <!-- CONTENT -->
            <main class="dashboard-content">

                <!-- WELCOME SECTION -->
                <section class="welcome-section">

                    <div class="welcome-text">

                        <span class="welcome-label">
                            ADMINISTRATOR PANEL
                        </span>

                        <h1>
                            Halo, <?= htmlspecialchars($namaAdmin) ?>!
                        </h1>

                        <p>
                            Berikut adalah ringkasan aktivitas dan informasi
                            terbaru dari platform Findora.
                        </p>

                    </div>

                </section>

                <!-- STATISTIK DAN GRAFIK -->
                <section class="statistics-section">

                    <div class="section-heading">

                        <div>

                            <h2>Statistik Findora</h2>

                            <p>
                                Pantau aktivitas platform melalui visualisasi data.
                            </p>

                        </div>

                        <span class="live-indicator">
                            <span></span>
                            Data Dashboard
                        </span>

                    </div>

                    <!-- AREA GRAFIK -->
                    <div class="dashboard-charts">

                        <!-- GRAFIK STATUS BARANG TEMUAN -->
                        <div class="chart-card">

                            <div class="chart-header">

                                <div>
                                    <h3>Status Barang Temuan</h3>
                                    <p>Perbandingan status barang.</p>
                                </div>

                            </div>

                            <div class="chart-container">
                                <canvas id="grafikStatusBarang"></canvas>
                            </div>

                        </div>

                        <!-- GRAFIK STATUS LAPORAN FASILITAS -->
                        <div class="chart-card">

                            <div class="chart-header">

                                <div>
                                    <h3>Status Laporan Fasilitas</h3>
                                    <p>Perbandingan status laporan.</p>
                                </div>

                            </div>

                            <div class="chart-container">
                                <canvas id="grafikStatusFasilitas"></canvas>
                            </div>

                        </div>
                </section>

                <!-- FOOTER -->
                <footer class="dashboard-footer">

                    <p>
                        &copy; <?= date('Y') ?> Findora. All Rights Reserved.
                    </p>

                </footer>

            </main>

        </div>

    </div>

    <!-- CHART JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- ADMIN JS -->
    <script src="../js/admin/admin.js"></script>

    <!-- DASHBOARD JS -->
    <script src="../js/admin/dashboard.js"></script>

</body>
</html>