<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

// Pengaturan halaman
$activePage = 'barang';
$pageTitle = 'Barang Temuan';
$pageDescription = 'Kelola data barang temuan dan pengajuan barang dari pengguna.';
// Pengaturan pagination
$pilihanPerPage = [5, 10, 15, 20, 50];
$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

if (!in_array($perPage, $pilihanPerPage, true)) {
    $perPage = 10;
}

// Halaman aktif
$barangPage = max(1, (int) ($_GET['barang_page'] ?? 1));
$requestPage = max(1, (int) ($_GET['request_page'] ?? 1));

// Tab aktif
$activeTab = $_GET['tab'] ?? 'tab-barang';

if (!in_array($activeTab, ['tab-barang', 'tab-request'], true)) {
    $activeTab = 'tab-barang';
}

// Hitung total barang yang sudah dipublikasikan
$stmtTotalBarang = $conn->prepare("
    SELECT COUNT(*)
    FROM barang_temuan
    WHERE status IN ('tersedia', 'diklaim', 'dalam_penanganan')
    AND deleted_at IS NULL
");

$stmtTotalBarang->execute();
$totalBarang = (int) $stmtTotalBarang->fetchColumn();

// Hitung total request yang menunggu
$stmtTotalRequest = $conn->prepare("
    SELECT COUNT(*)
    FROM barang_temuan
    WHERE status = 'menunggu'
    AND deleted_at IS NULL
");

$stmtTotalRequest->execute();
$totalRequest = (int) $stmtTotalRequest->fetchColumn();

// Hitung jumlah halaman
$totalHalamanBarang = max(1, (int) ceil($totalBarang / $perPage));
$totalHalamanRequest = max(1, (int) ceil($totalRequest / $perPage));

// Pastikan halaman tidak melebihi jumlah halaman
$barangPage = min($barangPage, $totalHalamanBarang);
$requestPage = min($requestPage, $totalHalamanRequest);

// Hitung offset
$barangOffset = ($barangPage - 1) * $perPage;
$requestOffset = ($requestPage - 1) * $perPage;

// Ambil data barang yang sudah dipublikasikan
$queryBarang = "
    SELECT
        b.*,
        u.nama AS nama_pengunggah,
        u.foto AS foto_pengunggah
    FROM barang_temuan b
    LEFT JOIN users u ON b.user_id = u.id
    WHERE b.status IN ('tersedia', 'diklaim', 'dalam_penanganan')
    AND b.deleted_at IS NULL
    ORDER BY b.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmtBarang = $conn->prepare($queryBarang);
$stmtBarang->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtBarang->bindValue(':offset', $barangOffset, PDO::PARAM_INT);
$stmtBarang->execute();
$dataBarang = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);

// Ambil data request barang
$queryRequest = "
    SELECT
        b.*,
        u.nama AS nama_pengunggah,
        u.foto AS foto_pengunggah
    FROM barang_temuan b
    LEFT JOIN users u ON b.user_id = u.id
    WHERE b.status = 'menunggu'
    AND b.deleted_at IS NULL
    ORDER BY b.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmtRequest = $conn->prepare($queryRequest);
$stmtRequest->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtRequest->bindValue(':offset', $requestOffset, PDO::PARAM_INT);
$stmtRequest->execute();
$dataRequest = $stmtRequest->fetchAll(PDO::FETCH_ASSOC);

// Format tanggal
function formatTanggal($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d M Y', strtotime($tanggal));
}

// Membuat URL pagination
function urlPagination($pageKey, $page, $tab, $perPage)
{
    $params = [
        'tab' => $tab,
        'per_page' => $perPage,
        $pageKey => $page
    ];

    return '?' . http_build_query($params);
}

// Menampilkan pagination
function renderPagination(
    $currentPage,
    $totalPages,
    $totalData,
    $perPage,
    $pageKey,
    $tab
) {
    if ($totalData <= 0) {
        return;
    }

    $start = (($currentPage - 1) * $perPage) + 1;
    $end = min($currentPage * $perPage, $totalData);
    ?>

    <div class="pagination-container">
        <div class="pagination-info">
            Menampilkan
            <strong><?= $start ?>–<?= $end ?></strong>
            dari
            <strong><?= $totalData ?></strong>
            data
        </div>

        <div class="pagination-buttons">

            <?php if ($currentPage > 1): ?>

                <a
                    href="<?= htmlspecialchars(urlPagination($pageKey, $currentPage - 1, $tab, $perPage)) ?>"
                    class="pagination-arrow"
                    title="Halaman sebelumnya"
                >
                    <i class="fa-solid fa-chevron-left"></i>
                </a>

            <?php else: ?>

                <span class="pagination-arrow disabled">
                    <i class="fa-solid fa-chevron-left"></i>
                </span>

            <?php endif; ?>

            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPages, $currentPage + 2);
            ?>

            <?php if ($startPage > 1): ?>

                <a href="<?= htmlspecialchars(urlPagination($pageKey, 1, $tab, $perPage)) ?>">
                    1
                </a>

                <?php if ($startPage > 2): ?>
                    <span class="pagination-dots">...</span>
                <?php endif; ?>

            <?php endif; ?>

            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                <a
                    href="<?= htmlspecialchars(urlPagination($pageKey, $i, $tab, $perPage)) ?>"
                    class="<?= $i === $currentPage ? 'active' : '' ?>"
                >
                    <?= $i ?>
                </a>

            <?php endfor; ?>

            <?php if ($endPage < $totalPages): ?>

                <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-dots">...</span>
                <?php endif; ?>

                <a href="<?= htmlspecialchars(urlPagination($pageKey, $totalPages, $tab, $perPage)) ?>">
                    <?= $totalPages ?>
                </a>

            <?php endif; ?>

            <?php if ($currentPage < $totalPages): ?>

                <a
                    href="<?= htmlspecialchars(urlPagination($pageKey, $currentPage + 1, $tab, $perPage)) ?>"
                    class="pagination-arrow"
                    title="Halaman berikutnya"
                >
                    <i class="fa-solid fa-chevron-right"></i>
                </a>

            <?php else: ?>

                <span class="pagination-arrow disabled">
                    <i class="fa-solid fa-chevron-right"></i>
                </span>

            <?php endif; ?>

        </div>
    </div>

    <?php
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> - Findora</title>

    <link rel="stylesheet" href="../css/admin/admin.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>
        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .btn-add-barang {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 16px;
            border: none;
            border-radius: 8px;
            background: #0d9c94;
            color: #fff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-add-barang:hover {
            background: #087f79;
        }

        .handling-btn {
            background: #fff7ed;
            color: #ea580c;
        }

        .handling-btn:hover {
            background: #ffedd5;
        }

        @media (max-width: 600px) {
            .table-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>

</head>

<body>

    <div class="admin-container">

        <?php include 'components/sidebar.php'; ?>

        <main class="main-content">

            <?php require_once "components/topbar.php"; ?>

            <section class="barang-page">

                <!-- Ringkasan -->
                <div class="barang-summary">

                    <div class="summary-card">
                        <div>
                            <p>Barang Dipublikasikan</p>
                            <h3><?= $totalBarang ?></h3>
                        </div>

                        <div class="summary-icon blue">
                            <i class="fa-solid fa-box"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Request Menunggu</p>
                            <h3><?= $totalRequest ?></h3>
                        </div>

                        <div class="summary-icon orange">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>

                </div>

                <!-- Kontainer Barang -->
                <div class="barang-card">

                    <!-- Navigasi Tab -->
                    <div class="barang-tabs">

                        <button
                            type="button"
                            class="tab-button <?= $activeTab === 'tab-barang' ? 'active' : '' ?>"
                            data-tab="tab-barang"
                        >
                            Barang Temuan
                            <span><?= $totalBarang ?></span>
                        </button>

                        <button
                            type="button"
                            class="tab-button <?= $activeTab === 'tab-request' ? 'active' : '' ?>"
                            data-tab="tab-request"
                        >
                            Request Barang Temuan
                            <span><?= $totalRequest ?></span>
                        </button>

                    </div>

                    <!-- TAB BARANG TEMUAN -->
                    <div
                        class="tab-content <?= $activeTab === 'tab-barang' ? 'active' : '' ?>"
                        id="tab-barang"
                    >

                        <div class="table-heading">
                            <div>
                                <h3>Daftar Barang Temuan</h3>
                                <p>Barang yang telah disetujui dan dipublikasikan.</p>
                            </div>

                            <button
                                type="button"
                                class="btn-add-barang"
                                id="openTambahBarang"
                            >
                                <i class="fa-solid fa-plus"></i>
                                Tambah Barang
                            </button>
                        </div>

                        <!-- Pengaturan Jumlah Data -->
                        <div class="table-toolbar">

                            <form method="GET" class="per-page-form">

                                <input type="hidden" name="tab" value="tab-barang">

                                <label for="perPageBarang">
                                    Tampilkan
                                </label>

                                <select
                                    name="per_page"
                                    id="perPageBarang"
                                    onchange="this.form.submit()"
                                >
                                    <?php foreach ($pilihanPerPage as $jumlah): ?>

                                        <option
                                            value="<?= $jumlah ?>"
                                            <?= $perPage === $jumlah ? 'selected' : '' ?>
                                        >
                                            <?= $jumlah ?>
                                        </option>

                                    <?php endforeach; ?>
                                </select>

                                <span>data per halaman</span>

                            </form>

                        </div>

                        <div class="table-responsive">

                            <table class="barang-table">

                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Barang</th>
                                        <th>Kategori</th>
                                        <th>Lokasi</th>
                                        <th>Tanggal Upload</th>
                                        <th>Penanganan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (!empty($dataBarang)): ?>

                                        <?php $no = $barangOffset + 1; ?>

                                        <?php foreach ($dataBarang as $barang): ?>

                                            <?php
                                            $dataDetail = htmlspecialchars(
                                                json_encode(
                                                    $barang,
                                                    JSON_UNESCAPED_UNICODE
                                                    | JSON_INVALID_UTF8_SUBSTITUTE
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );

                                            // Hitung batas waktu penanganan
                                            $batasPenanganan = null;

                                            if (!empty($barang['tersedia_sejak'])) {
                                                $tanggalTersedia = new DateTimeImmutable(
                                                    $barang['tersedia_sejak']
                                                );

                                                $batasPenanganan = $tanggalTersedia
                                                    ->modify('+2 months')
                                                    ->getTimestamp();
                                            }

                                            // Periksa apakah barang sudah siap ditangani
                                            $siapDitangani = (
                                                $barang['status'] === 'tersedia' &&
                                                $batasPenanganan !== null &&
                                                time() >= $batasPenanganan
                                            );
                                            ?>

                                            <tr>

                                                <td><?= $no++ ?></td>

                                                <td>
                                                    <div class="barang-info">

                                                        <?php if (!empty($barang['foto'])): ?>

                                                            <img
                                                                src="../uploads/barang/<?= htmlspecialchars(basename($barang['foto'])) ?>"
                                                                alt="Foto barang"
                                                            >

                                                        <?php else: ?>

                                                            <div class="barang-placeholder">
                                                                <i class="fa-solid fa-image"></i>
                                                            </div>

                                                        <?php endif; ?>

                                                        <strong>
                                                            <?= htmlspecialchars($barang['nama_barang']) ?>
                                                        </strong>

                                                    </div>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($barang['kategori']) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($barang['lokasi'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= formatTanggal($barang['created_at']) ?>
                                                </td>

                                                <td>

                                                    <?php if ($barang['status'] === 'dalam_penanganan'): ?>

                                                        <span class="status-badge pending">
                                                            Sedang Ditangani
                                                        </span>

                                                    <?php elseif ($barang['status'] === 'diklaim'): ?>

                                                        <span class="status-badge claimed">
                                                            Tidak Perlu Ditangani
                                                        </span>

                                                    <?php elseif ($siapDitangani): ?>

                                                        <span class="status-badge available">
                                                            Siap Ditangani
                                                        </span>

                                                    <?php elseif ($batasPenanganan !== null && $barang['status'] === 'tersedia'): ?>

                                                        <span
                                                            class="status-badge pending countdown"
                                                            data-deadline="<?= $batasPenanganan ?>"
                                                        >
                                                            Menghitung...
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="status-badge pending">
                                                            Belum Ada Waktu
                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                                <td>

                                                    <?php if ($barang['status'] === 'diklaim'): ?>

                                                        <span class="status-badge claimed">
                                                            Diklaim
                                                        </span>

                                                    <?php elseif ($barang['status'] === 'dalam_penanganan'): ?>

                                                        <span class="status-badge pending">
                                                            Dalam Penanganan
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="status-badge available">
                                                            Tersedia
                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                                <td>

                                                    <div class="action-buttons">

                                                        <!-- Detail -->
                                                        <button
                                                            type="button"
                                                            class="action-btn detail-btn"
                                                            data-detail="<?= $dataDetail ?>"
                                                            title="Detail"
                                                        >
                                                            <i class="fa-solid fa-eye"></i>
                                                        </button>

                                                        <!-- Edit -->
                                                        <button
                                                            type="button"
                                                            class="action-btn edit-btn"
                                                            data-edit="<?= $dataDetail ?>"
                                                            title="Edit"
                                                        >
                                                            <i class="fa-solid fa-pen"></i>
                                                        </button>

                                                        <!-- Delete -->
                                                        <form
                                                            action="barang/proses-barang.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Yakin ingin menghapus barang ini?')"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= $barang['id'] ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="action"
                                                                value="delete"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="action-btn delete-btn"
                                                                title="Hapus"
                                                            >
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>

                                                        <!-- Penanganan Barang -->
                                                        <?php if ($siapDitangani): ?>

                                                            <form
                                                                action="barang/proses-barang.php"
                                                                method="POST"
                                                                onsubmit="return confirm('Mulai proses penanganan barang ini?')"
                                                            >
                                                                <input
                                                                    type="hidden"
                                                                    name="id"
                                                                    value="<?= $barang['id'] ?>"
                                                                >

                                                                <input
                                                                    type="hidden"
                                                                    name="action"
                                                                    value="handling"
                                                                >

                                                                <button
                                                                    type="submit"
                                                                    class="action-btn handling-btn"
                                                                    title="Penanganan Barang"
                                                                >
                                                                    <i class="fa-solid fa-screwdriver-wrench"></i>
                                                                </button>
                                                            </form>

                                                        <?php endif; ?>

                                                    </div>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>
                                            <td colspan="8" class="empty-table">
                                                Belum ada barang temuan.
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                        <!-- Pagination Barang -->
                        <?php
                        renderPagination(
                            $barangPage,
                            $totalHalamanBarang,
                            $totalBarang,
                            $perPage,
                            'barang_page',
                            'tab-barang'
                        );
                        ?>

                    </div>

                    <!-- TAB REQUEST BARANG -->
                    <div
                        class="tab-content <?= $activeTab === 'tab-request' ? 'active' : '' ?>"
                        id="tab-request"
                    >

                        <div class="table-heading">
                            <div>
                                <h3>Request Barang Temuan</h3>
                                <p>Periksa barang yang dikirimkan oleh pengguna.</p>
                            </div>
                        </div>

                        <!-- Pengaturan Jumlah Data -->
                        <div class="table-toolbar">

                            <form method="GET" class="per-page-form">

                                <input type="hidden" name="tab" value="tab-request">

                                <label for="perPageRequest">
                                    Tampilkan
                                </label>

                                <select
                                    name="per_page"
                                    id="perPageRequest"
                                    onchange="this.form.submit()"
                                >
                                    <?php foreach ($pilihanPerPage as $jumlah): ?>

                                        <option
                                            value="<?= $jumlah ?>"
                                            <?= $perPage === $jumlah ? 'selected' : '' ?>
                                        >
                                            <?= $jumlah ?>
                                        </option>

                                    <?php endforeach; ?>
                                </select>

                                <span>data per halaman</span>

                            </form>

                        </div>

                        <div class="table-responsive">

                            <table class="barang-table">

                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Barang</th>
                                        <th>Kategori</th>
                                        <th>Lokasi</th>
                                        <th>Tanggal Request</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (!empty($dataRequest)): ?>

                                        <?php $no = $requestOffset + 1; ?>

                                        <?php foreach ($dataRequest as $barang): ?>

                                            <?php
                                            $dataDetail = htmlspecialchars(
                                                json_encode(
                                                    $barang,
                                                    JSON_UNESCAPED_UNICODE
                                                    | JSON_INVALID_UTF8_SUBSTITUTE
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>

                                            <tr>

                                                <td><?= $no++ ?></td>

                                                <td>
                                                    <div class="barang-info">

                                                        <?php if (!empty($barang['foto'])): ?>

                                                            <img
                                                                src="../uploads/barang/<?= htmlspecialchars(basename($barang['foto'])) ?>"
                                                                alt="Foto barang"
                                                            >

                                                        <?php else: ?>

                                                            <div class="barang-placeholder">
                                                                <i class="fa-solid fa-image"></i>
                                                            </div>

                                                        <?php endif; ?>

                                                        <strong>
                                                            <?= htmlspecialchars($barang['nama_barang']) ?>
                                                        </strong>

                                                    </div>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($barang['kategori']) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($barang['lokasi'] ?? '-') ?>
                                                </td>

                                                <td>
                                                    <?= formatTanggal($barang['created_at']) ?>
                                                </td>

                                                <td>
                                                    <span class="status-badge pending">
                                                        Menunggu
                                                    </span>
                                                </td>

                                                <td>

                                                    <div class="action-buttons">

                                                        <!-- Detail -->
                                                        <button
                                                            type="button"
                                                            class="action-btn detail-btn"
                                                            data-detail="<?= $dataDetail ?>"
                                                            title="Detail"
                                                        >
                                                            <i class="fa-solid fa-eye"></i>
                                                        </button>

                                                        <!-- Agree -->
                                                        <form
                                                            action="barang/proses-request.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Setujui dan publikasikan barang ini?')"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= $barang['id'] ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="action"
                                                                value="agree"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="action-btn agree-btn"
                                                                title="Setujui"
                                                            >
                                                                <i class="fa-solid fa-check"></i>
                                                            </button>
                                                        </form>

                                                        <!-- Disagree -->
                                                        <button
                                                            type="button"
                                                            class="action-btn delete-btn btn-tolak-request"
                                                            data-id="<?= $barang['id'] ?>"
                                                            title="Tolak"
                                                        >
                                                            <i class="fa-solid fa-xmark"></i>
                                                        </button>

                                                    </div>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>
                                            <td colspan="7" class="empty-table">
                                                Tidak ada request barang saat ini.
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                        <!-- Pagination Request -->
                        <?php
                        renderPagination(
                            $requestPage,
                            $totalHalamanRequest,
                            $totalRequest,
                            $perPage,
                            'request_page',
                            'tab-request'
                        );
                        ?>

                    </div>

                </div>

            </section>

        </main>

    </div>

    <!-- MODAL TAMBAH BARANG -->
    <div class="modal-overlay" id="tambahBarangModal">

        <div class="modal-box edit-modal-box">

            <div class="modal-header">
                <div>
                    <h3>Tambah Barang Temuan</h3>
                    <p>Masukkan informasi barang temuan baru.</p>
                </div>

                <button
                    type="button"
                    class="modal-close"
                    id="closeTambahBarang"
                >
                    &times;
                </button>
            </div>

            <form
                action="barang/proses-barang.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="modal-form">

                    <input type="hidden" name="action" value="create">

                    <label>Nama Barang</label>
                    <input
                        type="text"
                        name="nama_barang"
                        maxlength="100"
                        required
                    >

                    <label>Kategori</label>
                    <input
                        type="text"
                        name="kategori"
                        maxlength="50"
                        required
                    >

                    <label>Lokasi</label>
                    <input
                        type="text"
                        name="lokasi"
                        maxlength="100"
                    >

                    <label>Tanggal Ditemukan</label>
                    <input
                        type="date"
                        name="tanggal_ditemukan"
                    >

                    <label>Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        rows="4"
                    ></textarea>

                    <label>Foto Barang</label>
                    <input
                        type="file"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                    >

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn-cancel modal-close">
                        Batal
                    </button>

                    <button type="submit" class="btn-save">
                        Simpan Barang
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- MODAL DETAIL BARANG -->
    <div class="modal-overlay" id="detailModal">

        <div class="modal-box">

            <div class="modal-header">
                <div>
                    <h3>Detail Barang</h3>
                    <p>Informasi lengkap barang temuan.</p>
                </div>

                <button type="button" class="modal-close">
                    &times;
                </button>
            </div>

            <div class="modal-body">

                <div class="detail-image" id="detailImage">
                    <i class="fa-solid fa-image"></i>
                </div>

                <div class="detail-content">

                    <h2 id="detailNama">-</h2>

                    <div class="detail-grid">

                        <div>
                            <span>Kategori</span>
                            <strong id="detailKategori">-</strong>
                        </div>

                        <div>
                            <span>Lokasi</span>
                            <strong id="detailLokasi">-</strong>
                        </div>

                        <div>
                            <span>Tanggal Ditemukan</span>
                            <strong id="detailTanggalDitemukan">-</strong>
                        </div>

                        <div>
                            <span>Tanggal Upload</span>
                            <strong id="detailTanggalUpload">-</strong>
                        </div>

                    </div>

                    <div class="detail-description">
                        <span>Deskripsi</span>
                        <p id="detailDeskripsi">-</p>
                    </div>

                    <div class="detail-uploader" id="detailUploader">
                        <span>Diunggah oleh</span>

                        <div class="uploader-info">
                            <img id="uploaderFoto" src="" alt="Foto pengunggah">
                            <strong id="uploaderNama">-</strong>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- MODAL EDIT BARANG -->
    <div class="modal-overlay" id="editModal">

        <div class="modal-box edit-modal-box">

            <div class="modal-header">
                <div>
                    <h3>Edit Barang</h3>
                    <p>Perbarui informasi barang temuan.</p>
                </div>

                <button type="button" class="modal-close">
                    &times;
                </button>
            </div>

            <form
                action="barang/proses-barang.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="modal-form">

                    <input type="hidden" name="id" id="editId">
                    <input type="hidden" name="action" value="edit">

                    <label>Nama Barang</label>
                    <input
                        type="text"
                        name="nama_barang"
                        id="editNama"
                        required
                    >

                    <label>Kategori</label>
                    <input
                        type="text"
                        name="kategori"
                        id="editKategori"
                        required
                    >

                    <label>Lokasi</label>
                    <input
                        type="text"
                        name="lokasi"
                        id="editLokasi"
                    >

                    <label>Tanggal Ditemukan</label>
                    <input
                        type="date"
                        name="tanggal_ditemukan"
                        id="editTanggal"
                    >

                    <label>Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        id="editDeskripsi"
                        rows="4"
                    ></textarea>

                    <label>Foto Baru (Opsional)</label>
                    <input
                        type="file"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                    >

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-cancel modal-close"
                    >
                        Batal
                    </button>

                    <button type="submit" class="btn-save">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- MODAL ALASAN PENOLAKAN -->
    <div class="modal-overlay" id="alasanPenolakanModal">

        <div class="modal-box edit-modal-box">

            <div class="modal-header">
                <div>
                    <h3>Tolak Request Barang</h3>
                    <p>Berikan alasan mengapa request barang ini ditolak.</p>
                </div>

                <button
                    type="button"
                    class="modal-close"
                    id="closeAlasanPenolakan"
                >
                    &times;
                </button>
            </div>

            <form
                action="barang/proses-request.php"
                method="POST"
                id="formAlasanPenolakan"
            >

                <div class="modal-form">

                    <input
                        type="hidden"
                        name="id"
                        id="idRequestDitolak"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="disagree"
                    >

                    <label for="alasanPenolakan">
                        Alasan Penolakan
                    </label>

                    <textarea
                        name="alasan"
                        id="alasanPenolakan"
                        rows="4"
                        maxlength="500"
                        placeholder="Tuliskan alasan penolakan..."
                        required
                    ></textarea>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-cancel"
                        id="batalAlasanPenolakan"
                    >
                        Batal
                    </button>

                    <button type="submit" class="btn-save">
                        Tolak Request
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- Script Alasan Penolakan dan Fitur Admin -->
    <script src="../js/admin/admin.js"></script>

    <!-- Script Modal Tambah Barang -->
    <script>
        const tambahBarangModal = document.getElementById('tambahBarangModal');

        // Buka modal
        document.getElementById('openTambahBarang').addEventListener('click', function () {
            tambahBarangModal.classList.add('active');
        });

        // Tutup modal melalui tombol X dan Batal
        tambahBarangModal.querySelectorAll('.modal-close').forEach(button => {
            button.addEventListener('click', function () {
                tambahBarangModal.classList.remove('active');
            });
        });

        // Tutup modal saat klik area luar
        tambahBarangModal.addEventListener('click', function (event) {
            if (event.target === tambahBarangModal) {
                tambahBarangModal.classList.remove('active');
            }
        });
    </script>

    <!-- Script Modal Alasan Penolakan -->
    <script>
        const alasanPenolakanModal = document.getElementById('alasanPenolakanModal');
        const idRequestDitolak = document.getElementById('idRequestDitolak');
        const alasanPenolakan = document.getElementById('alasanPenolakan');

        // Buka modal alasan penolakan
        document.querySelectorAll('.btn-tolak-request').forEach(button => {
            button.addEventListener('click', function () {
                idRequestDitolak.value = this.dataset.id;
                alasanPenolakan.value = '';

                alasanPenolakanModal.classList.add('active');
                alasanPenolakan.focus();
            });
        });

        // Tutup modal
        function tutupModalAlasan() {
            alasanPenolakanModal.classList.remove('active');
        }

        document.getElementById('closeAlasanPenolakan').addEventListener('click', tutupModalAlasan);

        document.getElementById('batalAlasanPenolakan').addEventListener('click', tutupModalAlasan);

        // Tutup saat klik area luar modal
        alasanPenolakanModal.addEventListener('click', function (event) {
            if (event.target === alasanPenolakanModal) {
                tutupModalAlasan();
            }
        });

        // Tutup dengan tombol Escape
        document.addEventListener('keydown', function (event) {
            if (
                event.key === 'Escape' &&
                alasanPenolakanModal.classList.contains('active')
            ) {
                tutupModalAlasan();
            }
        });
    </script>

    <!-- Script Hitung Mundur Penanganan Barang -->
    <script>
        function updateCountdown() {
            document.querySelectorAll('.countdown').forEach(element => {
                const deadline = Number(element.dataset.deadline) * 1000;
                const now = Date.now();
                const sisaWaktu = deadline - now;

                if (sisaWaktu <= 0) {
                    element.textContent = 'Siap Ditangani';
                    element.classList.remove('countdown');
                    element.classList.remove('pending');
                    element.classList.add('available');
                    return;
                }

                const sekarang = new Date(now);
                const batas = new Date(deadline);

                let bulan =
                    (batas.getFullYear() - sekarang.getFullYear()) * 12 +
                    (batas.getMonth() - sekarang.getMonth());

                let patokan = new Date(sekarang);
                patokan.setMonth(patokan.getMonth() + bulan);

                if (patokan > batas) {
                    bulan--;
                    patokan = new Date(sekarang);
                    patokan.setMonth(patokan.getMonth() + bulan);
                }

                const hari = Math.ceil(
                    (batas - patokan) / (1000 * 60 * 60 * 24)
                );

                let teks = [];

                if (bulan > 0) {
                    teks.push(bulan + ' bulan');
                }

                if (hari > 0) {
                    teks.push(hari + ' hari');
                }

                element.textContent = teks.length
                    ? teks.join(' ') + ' lagi'
                    : 'Segera Siap';
            });
        }

        updateCountdown();
        setInterval(updateCountdown, 60000);
    </script>

</body>
</html>
