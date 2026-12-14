<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

// Ambil kata pencarian
$pencarian = trim($_GET["cari"] ?? "");

// Query laporan fasilitas
$query = "
    SELECT *
    FROM laporan_fasilitas
    WHERE deleted_at IS NULL
";

$params = [];

if ($pencarian !== "") {
    $query .= "
        AND (
            nama_fasilitas LIKE :cari_nama
            OR lokasi LIKE :cari_lokasi
        )
    ";

    $params[":cari_nama"] = "%$pencarian%";
    $params[":cari_lokasi"] = "%$pencarian%";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah laporan
$totalLaporan = count($laporan);

// Format status
function formatStatusFasilitas($status)
{
    $labels = [
        "menunggu" => "Menunggu",
        "diterima" => "Diterima",
        "proses" => "Dalam Proses",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak",
    ];

    return $labels[$status] ?? ucfirst($status);
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Fasilitas - Findora</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/laporan-fasilitas.css">
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >
</head>

<body>

    <!-- Sidebar -->
    <?php include __DIR__ . "/layout/sidebar.php"; ?>

    <!-- Topbar -->
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <!-- Toast Notifikasi Berhasil -->
    <div class="success-toast" id="successToast">
        <i class="fa-solid fa-circle-check"></i>
        <span>Laporan berhasil dikirim.</span>
    </div>

    <!-- Main Content -->
    <main class="fasilitas-content">

        <!-- Header Halaman -->
        <section class="fasilitas-header">
            <div>
                <h1>Laporan Fasilitas</h1>
                <p>
                    Informasi fasilitas kampus yang mengalami kerusakan.
                </p>
            </div>

            <a href="tambah-laporan.php" class="fasilitas-btn-tambah">
                + Buat Laporan
            </a>
        </section>

        <!-- Daftar Laporan -->
        <section class="fasilitas-section">

            <!-- Header Section -->
            <div class="fasilitas-section-header">
                <div>
                    <h2>Daftar Kerusakan Fasilitas</h2>
                    <p>
                        Daftar laporan kerusakan fasilitas kampus.
                    </p>
                </div>
            </div>

            <!-- List Laporan -->
            <?php if (!empty($laporan)): ?>
                <div class="fasilitas-list">
                    <?php foreach ($laporan as $item): ?>
                        <?php
                        // Status laporan
                        $status = strtolower($item["status"]);

                        $statusClass = [
                            "menunggu" => "menunggu",
                            "diterima" => "diterima",
                            "proses" => "proses",
                            "selesai" => "selesai",
                            "ditolak" => "ditolak",
                        ];

                        $statusBadge = $statusClass[$status] ?? "menunggu";

                        // Tingkat kerusakan
                        $tingkatKerusakan = strtolower($item["tingkat_kerusakan"]);

                        $kerusakanClass = [
                            "rendah" => "rendah",
                            "sedang" => "sedang",
                            "tinggi" => "tinggi",
                        ];

                        $kerusakanBadge = $kerusakanClass[$tingkatKerusakan] ?? "rendah";

                        // Lokasi foto
                        $namaFoto = !empty($item["foto"])
                            ? basename($item["foto"])
                            : "";
                        ?>

                        <article class="fasilitas-card">

                            <!-- Foto Fasilitas -->
                            <div class="fasilitas-card-foto">
                                <?php if (!empty($namaFoto)): ?>
                                    <img
                                        src="uploads/laporan-fasilitas/<?= htmlspecialchars($namaFoto, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="Foto kerusakan fasilitas"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="fasilitas-no-foto">
                                        <i class="fas fa-image"></i>
                                        <span>Tidak ada foto</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Informasi Fasilitas -->
                            <div class="fasilitas-card-content">

                                <!-- Header Card -->
                                <div class="fasilitas-card-header">
                                    <div>
                                        <h3>
                                            <?= htmlspecialchars($item["nama_fasilitas"], ENT_QUOTES, 'UTF-8'); ?>
                                        </h3>

                                        <p class="fasilitas-lokasi">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($item["lokasi"], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    </div>

                                    <span class="fasilitas-status <?= $statusBadge ?>">
                                        <?= htmlspecialchars(formatStatusFasilitas($status), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>

                                <!-- Deskripsi -->
                                <p class="fasilitas-deskripsi">
                                    <?= htmlspecialchars($item["deskripsi"], ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                                <!-- Footer Card -->
                                <div class="fasilitas-card-footer">
                                    <span class="fasilitas-tingkat <?= $kerusakanBadge ?>">
                                        Kerusakan:
                                        <?= ucfirst(htmlspecialchars($tingkatKerusakan, ENT_QUOTES, 'UTF-8')); ?>
                                    </span>

                                    <span class="fasilitas-tanggal">
                                        <i class="far fa-calendar-alt"></i>
                                        <?= date(
                                            "d M Y",
                                            strtotime($item["created_at"])
                                        ); ?>
                                    </span>
                                </div>

                            </div>

                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>

                <!-- Tampilan Jika Tidak Ada Laporan -->
                <div class="fasilitas-empty">
                    <i class="fas fa-clipboard-list"></i>

                    <h3>
                        <?= $pencarian !== ""
                            ? "Laporan Tidak Ditemukan"
                            : "Belum Ada Laporan"; ?>
                    </h3>

                    <p>
                        <?= $pencarian !== ""
                            ? "Coba gunakan kata pencarian yang berbeda."
                            : "Belum ada fasilitas kampus yang dilaporkan mengalami kerusakan."; ?>
                    </p>
                </div>

            <?php endif; ?>

        </section>

    </main>

    <script src="js/script.js"></script>

    <!-- Toast Notification -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const successToast = document.getElementById("successToast");
            const params = new URLSearchParams(window.location.search);

            if (successToast && params.get("berhasil") === "1") {
                successToast.classList.add("show");

                setTimeout(function () {
                    successToast.classList.remove("show");

                    window.history.replaceState(
                        {},
                        document.title,
                        window.location.pathname
                    );
                }, 3500);
            }
        });
    </script>

</body>

</html>