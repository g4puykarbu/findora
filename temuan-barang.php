<?php

$menuAktif = 'barang-hilang';

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

// Mengambil pesan sukses dari session setelah pengajuan klaim.
$pesanSukses = $_SESSION["flash_success"] ?? "";
unset($_SESSION["flash_success"]);

// Menentukan apakah toast perlu ditampilkan.
$tampilkanToast = ($pesanSukses !== "" || (isset($_GET["berhasil"]) && $_GET["berhasil"] === "1"));

// Pesan default untuk penambahan barang.
if ($pesanSukses === "" && isset($_GET["berhasil"]) && $_GET["berhasil"] === "1") {
    $pesanSukses = "Request tambah barang Anda berhasil.";
}

// Mengambil barang yang sudah disetujui admin.
$sql = "SELECT
            bt.*,
            pb.status AS status_penanganan
        FROM barang_temuan bt
        LEFT JOIN penanganan_barang pb
            ON pb.barang_id = bt.id
            AND pb.deleted_at IS NULL
        WHERE bt.status IN ('tersedia', 'diklaim', 'dalam_penanganan')
        AND bt.deleted_at IS NULL
        ORDER BY bt.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();
$daftarBarang = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($nilai)
{
    return htmlspecialchars((string) ($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

// Mengubah status barang menjadi teks yang mudah dibaca.
function statusBarang($status, $statusPenanganan = null)
{
    $status = strtolower(trim((string) $status));
    $statusPenanganan = strtolower(trim((string) $statusPenanganan));

    // Jika penanganan sudah selesai.
    if ($status === "dalam_penanganan" && $statusPenanganan === "selesai") {
        return "Selesai Ditangani";
    }

    switch ($status) {
        case "tersedia":
            return "Belum Diklaim";

        case "diklaim":
            return "Sudah Diklaim";

        case "dalam_penanganan":
            return "Dalam Penanganan";

        default:
            return ucwords(str_replace("_", " ", $status ?: "Tersedia"));
    }
}

// Memformat tanggal penemuan.
function formatTanggalTemuan($tanggal)
{
    if (empty($tanggal)) {
        return "Tanggal tidak tersedia";
    }

    $timestamp = strtotime($tanggal);

    if ($timestamp === false) {
        return e($tanggal);
    }

    return date("d-m-Y", $timestamp);
}

// Menghitung jumlah barang berdasarkan status.
$totalBarang = count($daftarBarang);
$totalTersedia = 0;
$totalProses = 0;

foreach ($daftarBarang as $barang) {
    $status = strtolower(trim((string) ($barang["status"] ?? "tersedia")));

    if ($status === "tersedia") {
        $totalTersedia++;
    }

    if ($status === "dalam_penanganan") {
        $totalProses++;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Temuan - Findora</title>

    <!-- Hubungkan file CSS dan Font Awesome -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- Bagian sidebar dan topbar -->
    <?php require_once __DIR__ . "/layout/sidebar.php"; ?>
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <!-- Bagian utama halaman barang temuan -->
    <main class="temuan-content">

        <!-- Header halaman -->
        <section class="temuan-header">
            <div>
                <h1>Barang Temuan</h1>
                <p>
                    Temukan barang yang ditemukan di sekitar kampus
                    atau laporkan barang milikmu yang hilang.
                </p>
            </div>

            <a href="tambah-barang.php" class="temuan-add-button">
                + Tambah Barang
            </a>
        </section>

        <!-- INFORMASI -->
        <section class="handling-info">
            <i class="fa-solid fa-circle-info"></i>

            <p>
                Barang yang tidak diklaim dalam jangka waktu lebih dari
                dua bulan akan melalui proses penanganan oleh admin.
                Jenis penanganan ditentukan oleh pihak pengelola.
            </p>
        </section>

        <!-- Bagian pencarian barang -->
        <section class="temuan-search-panel">
            <form id="formPencarian" class="temuan-search-form" role="search">

                <div class="temuan-search-input">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2" />
                        <path d="M16 16L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>

                    <input
                        type="search"
                        id="searchTemuan"
                        placeholder="Cari nama barang, kategori, atau lokasi..."
                        aria-label="Cari barang temuan">
                </div>

                <button type="submit" class="temuan-search-button">
                    Cari
                </button>

            </form>
        </section>

        <!-- Bagian daftar barang temuan -->
        <section class="temuan-grid" id="daftarTemuan">

            <?php foreach ($daftarBarang as $barang): ?>

                <?php

                $namaBarang = $barang["nama_barang"] ?? "";
                $kategori = $barang["kategori"] ?? "";
                $deskripsi = $barang["deskripsi"] ?? "";
                $lokasi = $barang["lokasi"] ?? "";
                $tanggalDitemukan = $barang["tanggal_ditemukan"] ?? "";
                $status = $barang["status"] ?? "tersedia";
                $statusPenanganan = $barang["status_penanganan"] ?? "";

                // Memastikan foto berasal dari folder unggahan.
                $foto = trim((string) ($barang["foto"] ?? ""));
                $pathFoto = "";

                if ($foto !== "") {
                    if (strpos($foto, "uploads/barang/") === 0) {
                        $pathFoto = $foto;
                    } else {
                        $pathFoto = "uploads/barang/" . basename($foto);
                    }

                    $lokasiFile = __DIR__ . "/" . $pathFoto;

                    if (!is_file($lokasiFile)) {
                        $pathFoto = "";
                    }
                }

                // Data untuk pencarian.
                $kataPencarian = strtolower(
                    $namaBarang . " " .
                    $kategori . " " .
                    $lokasi . " " .
                    $deskripsi
                );

                $idBarang = $barang["id"] ?? $barang["id_barang"] ?? null;

                ?>

                <article class="temuan-card" data-search="<?= e($kataPencarian) ?>">

                    <!-- Bagian gambar dan status barang -->
                    <div class="temuan-card-image">

                        <?php if ($pathFoto !== ""): ?>

                            <img
                                src="<?= e($pathFoto) ?>"
                                alt="Foto <?= e($namaBarang) ?>"
                                class="temuan-card-photo"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.hidden=false;">

                            <div class="temuan-image-placeholder" hidden>
                                <span>Foto barang belum tersedia</span>
                            </div>

                        <?php else: ?>

                            <div class="temuan-image-placeholder">
                                <span>Foto barang belum tersedia</span>
                            </div>

                        <?php endif; ?>

                        <!-- Menampilkan kategori barang -->
                        <span class="temuan-category">
                            <?= e($kategori) ?>
                        </span>

                        <!-- Menampilkan status barang -->
                        <span class="temuan-status">
                            <?= e(statusBarang($status, $statusPenanganan)) ?>
                        </span>

                    </div>

                    <!-- Bagian informasi barang -->
                    <div class="temuan-card-body">

                        <h2><?= e($namaBarang) ?></h2>

                        <?php if (!empty($deskripsi)): ?>
                            <p class="temuan-description">
                                <?= e($deskripsi) ?>
                            </p>
                        <?php endif; ?>

                        <!-- Menampilkan lokasi penemuan -->
                        <div class="temuan-info">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M20 10C20 15 12 22 12 22S4 15 4 10A8 8 0 1 1 20 10Z" stroke="currentColor" stroke-width="1.8" />
                                <circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.8" />
                            </svg>

                            <span><?= e($lokasi) ?></span>
                        </div>

                        <!-- Menampilkan tanggal barang ditemukan -->
                        <div class="temuan-info">
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8" />
                                <path d="M12 7V12L15 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                            </svg>

                            <span>
                                Ditemukan pada <?= e(formatTanggalTemuan($tanggalDitemukan)) ?>
                            </span>
                        </div>

                        <!-- Tombol untuk melihat detail barang -->
                        <?php if ($idBarang !== null): ?>

                            <a
                                href="detail-barang.php?id=<?= urlencode((string) $idBarang) ?>"
                                class="temuan-detail-button">

                                Lihat Detail

                                <svg viewBox="0 0 24 24" fill="none">
                                    <path d="M5 12H19M12 5L19 12L12 19" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>

                            </a>

                        <?php endif; ?>

                    </div>
                </article>

            <?php endforeach; ?>

        </section>

        <!-- Pesan ketika barang tidak ditemukan -->
        <div class="temuan-empty" id="temuanKosong" <?= empty($daftarBarang) ? "" : "hidden" ?>>

            <h3 id="temuanKosongJudul">Barang Tidak Ditemukan</h3>

            <p id="temuanKosongPesan">

                <?php if (empty($daftarBarang)): ?>

                    Belum ada barang temuan yang tersedia.

                <?php else: ?>

                    Coba gunakan kata kunci nama barang, kategori,
                    atau lokasi lainnya.

                <?php endif; ?>

            </p>

        </div>

    </main>

    <!-- Toast Notification -->
    <div class="success-toast" id="successToast">
        <i class="fa-solid fa-circle-check"></i>
        <span><?= e($pesanSukses) ?></span>
    </div>

    <!-- Hubungkan file JavaScript -->
    <script src="js/script.js"></script>

    <!-- Menampilkan toast setelah proses berhasil -->
    <script>
        const successToast = document.getElementById("successToast");
        const tampilkanToast = <?= $tampilkanToast ? "true" : "false" ?>;

        if (successToast && tampilkanToast) {
            successToast.classList.add("show");

            setTimeout(() => {
                successToast.classList.remove("show");

                window.history.replaceState(
                    {},
                    document.title,
                    window.location.pathname
                );
            }, 3500);
        }
    </script>

</body>

</html>