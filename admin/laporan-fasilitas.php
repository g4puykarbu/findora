<?php
require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

// Pengaturan halaman
$activePage = 'fasilitas';
$pageTitle = 'Laporan Fasilitas';
$pageDescription = 'Kelola laporan kerusakan fasilitas kampus.';

// Status yang diperbolehkan
$statusValid = ['menunggu', 'diterima', 'proses', 'selesai', 'ditolak'];

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Proses hapus laporan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_report') {
    $token = $_POST['csrf_token'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    } elseif ($id <= 0) {
        $_SESSION['flash_error'] = 'Data laporan tidak valid.';
    } else {
        try {
            $stmtDelete = $conn->prepare("
                UPDATE laporan_fasilitas
                SET deleted_at = CURRENT_TIMESTAMP
                WHERE id = :id
                AND deleted_at IS NULL
            ");

            $stmtDelete->execute([
                ':id' => $id
            ]);

            if ($stmtDelete->rowCount() > 0) {
                $_SESSION['flash_success'] = 'Laporan fasilitas berhasil dihapus.';
            } else {
                $_SESSION['flash_error'] = 'Laporan tidak ditemukan atau sudah dihapus.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['flash_error'] = 'Terjadi kesalahan saat menghapus laporan.';
        }
    }

    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    header("Location: laporan-fasilitas.php" . ($queryString ? "?$queryString" : ""));
    exit;
}

// Proses update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $token = $_POST['csrf_token'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $alasanPenolakan = trim($_POST['alasan_penolakan'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    } elseif (
        $id <= 0 ||
        !in_array($status, $statusValid, true) ||
        ($status === 'ditolak' && $alasanPenolakan === '')
    ) {
        $_SESSION['flash_error'] = 'Data laporan atau alasan penolakan tidak valid.';
    } else {
        try {
            $conn->beginTransaction();

            // Ambil data laporan
            $stmtCheck = $conn->prepare("
                SELECT id, user_id, nama_fasilitas, status
                FROM laporan_fasilitas
                WHERE id = :id
                AND deleted_at IS NULL
                FOR UPDATE
            ");

            $stmtCheck->execute([
                ':id' => $id
            ]);

            $laporan = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$laporan) {
                throw new Exception('Laporan tidak ditemukan.');
            }

            $statusLama = $laporan['status'];

            // Periksa perubahan status
            if ($statusLama === $status) {
                $conn->rollBack();
                $_SESSION['flash_error'] = 'Status laporan tidak mengalami perubahan.';
            } else {
                // Update status laporan
                $stmtUpdate = $conn->prepare("
                    UPDATE laporan_fasilitas
                    SET status = :status,
                        updated_by = :updated_by
                    WHERE id = :id
                    AND deleted_at IS NULL
                ");

                $stmtUpdate->execute([
                    ':status' => $status,
                    ':updated_by' => $_SESSION['user_id'],
                    ':id' => $id
                ]);

                // Tentukan isi notifikasi
                $notifikasi = [];

                switch ($status) {
                    case 'diterima':
                        $notifikasi = [
                            'title' => 'Laporan Diterima',
                            'message' => "Laporan fasilitas {$laporan['nama_fasilitas']} telah diterima oleh admin."
                        ];
                        break;

                    case 'proses':
                        $notifikasi = [
                            'title' => 'Laporan Sedang Diproses',
                            'message' => "Laporan fasilitas {$laporan['nama_fasilitas']} sedang ditindaklanjuti oleh admin."
                        ];
                        break;

                    case 'selesai':
                        $notifikasi = [
                            'title' => 'Laporan Selesai',
                            'message' => "Laporan fasilitas {$laporan['nama_fasilitas']} telah selesai ditangani."
                        ];
                        break;

                    case 'ditolak':
                        $notifikasi = [
                            'title' => 'Laporan Ditolak',
                            'message' => "Laporan fasilitas {$laporan['nama_fasilitas']} ditolak oleh admin. Alasan: {$alasanPenolakan}"
                        ];
                        break;
                }

                // Simpan notifikasi ke database
                if (!empty($notifikasi)) {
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
                        ':user_id' => $laporan['user_id'],
                        ':title' => $notifikasi['title'],
                        ':message' => $notifikasi['message'],
                        ':type' => 'laporan_fasilitas',
                        ':created_by' => $_SESSION['user_id']
                    ]);
                }

                $conn->commit();
                $_SESSION['flash_success'] = 'Status laporan berhasil diperbarui.';
            }
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($e->getMessage());
            $_SESSION['flash_error'] = 'Terjadi kesalahan saat memperbarui status.';
        }
    }

    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    header("Location: laporan-fasilitas.php" . ($queryString ? "?$queryString" : ""));
    exit;
}

// Notifikasi halaman
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';

unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Pengaturan pagination
$pilihanPerPage = [5, 10, 15, 20, 50];
$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

if (!in_array($perPage, $pilihanPerPage, true)) {
    $perPage = 10;
}

// Pencarian
$keyword = trim($_GET['cari'] ?? '');

// Filter status
$filterStatus = $_GET['status'] ?? '';

if (!in_array($filterStatus, array_merge([''], $statusValid), true)) {
    $filterStatus = '';
}

// Halaman aktif
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
// Kondisi pencarian
$where = "WHERE lf.deleted_at IS NULL";
$params = [];

if ($keyword !== '') {
    $where .= " AND (
        lf.nama_fasilitas LIKE :keyword1
        OR lf.lokasi LIKE :keyword2
    )";

    $params[':keyword1'] = "%$keyword%";
    $params[':keyword2'] = "%$keyword%";
}

if ($filterStatus !== '') {
    $where .= " AND lf.status = :status";
    $params[':status'] = $filterStatus;
}

// Ringkasan laporan
$stmtSummary = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'diterima') AS diterima,
        SUM(status = 'proses') AS proses,
        SUM(status = 'selesai') AS selesai,
        SUM(status = 'ditolak') AS ditolak
    FROM laporan_fasilitas
    WHERE deleted_at IS NULL
");

$summary = $stmtSummary->fetch(PDO::FETCH_ASSOC);

// Pastikan nilai tidak NULL
$totalLaporan = (int) ($summary['total'] ?? 0);
$totalMenunggu = (int) ($summary['menunggu'] ?? 0);
$totalDiterima = (int) ($summary['diterima'] ?? 0);
$totalProses = (int) ($summary['proses'] ?? 0);
$totalSelesai = (int) ($summary['selesai'] ?? 0);
$totalDitolak = (int) ($summary['ditolak'] ?? 0);

// Hitung total data
$queryCount = "
    SELECT COUNT(*)
    FROM laporan_fasilitas lf
    $where
";

$stmtCount = $conn->prepare($queryCount);
$stmtCount->execute($params);
$totalData = (int) $stmtCount->fetchColumn();

// Hitung halaman
$totalHalaman = max(1, (int) ceil($totalData / $perPage));
$currentPage = min($currentPage, $totalHalaman);
$offset = ($currentPage - 1) * $perPage;

// Ambil data laporan
$queryLaporan = "
    SELECT
        lf.*,
        u.nama AS nama_pelapor,
        u.foto AS foto_pelapor
    FROM laporan_fasilitas lf
    LEFT JOIN users u ON lf.user_id = u.id
    $where
    ORDER BY lf.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmtLaporan = $conn->prepare($queryLaporan);

foreach ($params as $key => $value) {
    $stmtLaporan->bindValue($key, $value);
}

$stmtLaporan->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtLaporan->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmtLaporan->execute();
$dataLaporan = $stmtLaporan->fetchAll(PDO::FETCH_ASSOC);

// Format tanggal
function formatTanggalLaporan($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d M Y', strtotime($tanggal));
}

// Label status
function labelStatusLaporan($status)
{
    $labels = [
        'menunggu' => 'Menunggu',
        'diterima' => 'Diterima',
        'proses' => 'Dalam Proses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak'
    ];

    return $labels[$status] ?? '-';
}

// URL pagination
function urlPaginationLaporan($page)
{
    $params = $_GET;
    $params['page'] = $page;

    return '?' . http_build_query($params);
}

// Render pagination
function renderPaginationLaporan($currentPage, $totalPages, $totalData, $perPage)
{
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
                <a href="<?= htmlspecialchars(urlPaginationLaporan($currentPage - 1)) ?>" class="pagination-arrow">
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
                <a href="<?= htmlspecialchars(urlPaginationLaporan(1)) ?>">1</a>

                <?php if ($startPage > 2): ?>
                    <span class="pagination-dots">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                <a href="<?= htmlspecialchars(urlPaginationLaporan($i)) ?>" class="<?= $i === $currentPage ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-dots">...</span>
                <?php endif; ?>

                <a href="<?= htmlspecialchars(urlPaginationLaporan($totalPages)) ?>">
                    <?= $totalPages ?>
                </a>
            <?php endif; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="<?= htmlspecialchars(urlPaginationLaporan($currentPage + 1)) ?>" class="pagination-arrow">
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
    <link rel="stylesheet" href="../css/admin/laporan-fasilitas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>
    <div class="admin-container">
        <?php include 'components/sidebar.php'; ?>

        <main class="main-content">
            <?php require_once "components/topbar.php"; ?>

            <section class="laporan-admin-page">
                <!-- Ringkasan -->
                <div class="laporan-summary">
                    <div class="summary-card">
                        <div>
                                                        <p>Total Laporan</p>
                            <h3><?= $totalLaporan ?></h3>
                        </div>

                        <div class="summary-icon blue">
                            <i class="fa-solid fa-clipboard-list"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Menunggu</p>
                            <h3><?= $totalMenunggu ?></h3>
                        </div>

                        <div class="summary-icon orange">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Diterima</p>
                            <h3><?= $totalDiterima ?></h3>
                        </div>

                        <div class="summary-icon green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Dalam Proses</p>
                            <h3><?= $totalProses ?></h3>
                        </div>

                        <div class="summary-icon purple">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Selesai</p>
                            <h3><?= $totalSelesai ?></h3>
                        </div>

                        <div class="summary-icon green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Ditolak</p>
                            <h3><?= $totalDitolak ?></h3>
                        </div>

                        <div class="summary-icon orange">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>
                    </div>
                </div>

                <!-- Kontainer Laporan -->
                <div class="laporan-admin-card">
                    <div class="table-heading">
                        <div>
                            <h3>Daftar Laporan Fasilitas</h3>
                            <p>Periksa dan kelola laporan kerusakan fasilitas kampus.</p>
                        </div>
                    </div>

                    <!-- Notifikasi -->
                    <?php if ($flashSuccess): ?>
                        <div class="laporan-alert success">
                            <i class="fa-solid fa-circle-check"></i>
                            <?= htmlspecialchars($flashSuccess) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError): ?>
                        <div class="laporan-alert danger">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <?= htmlspecialchars($flashError) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Toolbar -->
                    <div class="laporan-toolbar">
                        <form method="GET" class="laporan-search">
                            <div class="search-input">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input
                                    type="text"
                                    name="cari"
                                    placeholder="Cari nama fasilitas atau lokasi..."
                                    value="<?= htmlspecialchars($keyword) ?>"
                                >
                            </div>

                            <select name="status" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="diterima" <?= $filterStatus === 'diterima' ? 'selected' : '' ?>>Diterima</option>
                                <option value="proses" <?= $filterStatus === 'proses' ? 'selected' : '' ?>>Dalam Proses</option>
                                <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            </select>

                            <button type="submit" class="search-btn">Cari</button>
                        </form>

                        <form method="GET" class="per-page-form">
                            <input type="hidden" name="cari" value="<?= htmlspecialchars($keyword) ?>">
                            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">

                            <label for="perPage">Tampilkan</label>

                            <select name="per_page" id="perPage" onchange="this.form.submit()">
                                <?php foreach ($pilihanPerPage as $jumlah): ?>
                                    <option value="<?= $jumlah ?>" <?= $perPage === $jumlah ? 'selected' : '' ?>>
                                        <?= $jumlah ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <span>data</span>
                        </form>
                    </div>

                    <!-- Tabel -->
                    <div class="table-responsive">
                        <table class="laporan-admin-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Fasilitas</th>
                                    <th>Pelapor</th>
                                    <th>Lokasi</th>
                                    <th>Kerusakan</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($dataLaporan)): ?>
                                    <?php $no = $offset + 1; ?>

                                    <?php foreach ($dataLaporan as $laporan): ?>
                                        <?php
                                        $dataDetail = htmlspecialchars(
                                            json_encode(
                                                $laporan,
                                                JSON_UNESCAPED_UNICODE |
                                                JSON_INVALID_UTF8_SUBSTITUTE
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>

                                        <tr>
                                            <td><?= $no++ ?></td>

                                            <td>
                                                <div class="laporan-fasilitas-info">
                                                    <?php if (!empty($laporan['foto'])): ?>
                                                        <img
                                                            src="../uploads/laporan-fasilitas/<?= htmlspecialchars(basename($laporan['foto'])) ?>"
                                                            alt="Foto fasilitas"
                                                        >
                                                    <?php else: ?>
                                                        <div class="laporan-placeholder">
                                                            <i class="fa-solid fa-image"></i>
                                                        </div>
                                                    <?php endif; ?>

                                                    <strong><?= htmlspecialchars($laporan['nama_fasilitas']) ?></strong>
                                                </div>
                                            </td>

                                            <td><?= htmlspecialchars($laporan['nama_pelapor'] ?? 'Pengguna') ?></td>
                                            <td><?= htmlspecialchars($laporan['lokasi']) ?></td>

                                            <td>
                                                <span class="severity-badge <?= htmlspecialchars($laporan['tingkat_kerusakan']) ?>">
                                                    <?= ucfirst(htmlspecialchars($laporan['tingkat_kerusakan'])) ?>
                                                </span>
                                            </td>

                                            <td><?= formatTanggalLaporan($laporan['created_at']) ?></td>

                                            <td>
                                                <span class="status-badge <?= htmlspecialchars($laporan['status']) ?>">
                                                    <?= labelStatusLaporan($laporan['status']) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div class="laporan-action-buttons">
                                                    <button
                                                        type="button"
                                                        class="action-btn detail-btn"
                                                        data-detail="<?= $dataDetail ?>"
                                                        title="Detail"
                                                    >
                                                        <i class="fa-solid fa-eye"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="action-btn status-btn"
                                                        data-id="<?= (int) $laporan['id'] ?>"
                                                        data-status="<?= htmlspecialchars($laporan['status']) ?>"
                                                        data-nama="<?= htmlspecialchars($laporan['nama_fasilitas'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="Ubah Status"
                                                    >
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>

                                                    <form
                                                        method="POST"
                                                        class="delete-form"
                                                        data-nama="<?= htmlspecialchars($laporan['nama_fasilitas'], ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                                        >
                                                        <input type="hidden" name="action" value="delete_report">
                                                        <input type="hidden" name="id" value="<?= (int) $laporan['id'] ?>">

                                                        <button type="submit" class="action-btn delete-btn" title="Hapus Laporan">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="empty-table">
                                            <i class="fa-solid fa-folder-open"></i>
                                            <p>Belum ada laporan fasilitas.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php
                    renderPaginationLaporan(
                        $currentPage,
                        $totalHalaman,
                        $totalData,
                        $perPage
                    );
                    ?>
                </div>
            </section>
        </main>
    </div>

    <!-- Modal Detail -->
    <div class="laporan-modal-overlay" id="detailModal">
        <div class="laporan-modal-box">
            <div class="laporan-modal-header">
                <div>
                    <h3>Detail Laporan Fasilitas</h3>
                    <p>Informasi lengkap laporan kerusakan fasilitas.</p>
                </div>

                <button type="button" class="modal-close">&times;</button>
            </div>

            <div class="laporan-modal-body">
                <div class="detail-image" id="detailImage">
                    <i class="fa-solid fa-image"></i>
                </div>

                <div class="detail-content">
                    <h2 id="detailNama">-</h2>

                    <div class="detail-grid">
                        <div>
                            <span>Lokasi</span>
                            <strong id="detailLokasi">-</strong>
                        </div>

                        <div>
                            <span>Tingkat Kerusakan</span>
                            <strong id="detailKerusakan">-</strong>
                        </div>

                        <div>
                            <span>Nama Pelapor</span>
                            <strong id="detailPelapor">-</strong>
                        </div>

                        <div>
                            <span>Tanggal Laporan</span>
                            <strong id="detailTanggal">-</strong>
                        </div>

                        <div>
                            <span>Status</span>
                            <strong id="detailStatus">-</strong>
                        </div>
                    </div>

                    <div class="detail-description">
                        <span>Deskripsi Kerusakan</span>
                        <p id="detailDeskripsi">-</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
        <!-- Modal Update Status -->
    <div class="laporan-modal-overlay" id="statusModal">
        <div class="laporan-modal-box status-modal-box">
            <div class="laporan-modal-header">
                <div>
                    <h3>Ubah Status Laporan</h3>
                    <p>Perbarui perkembangan penanganan laporan.</p>
                </div>

                <button type="button" class="modal-close">&times;</button>
            </div>

            <form method="POST" class="status-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="statusId">

                <div class="status-form-group">
                    <label>Nama Fasilitas</label>
                    <input type="text" id="statusNama" readonly>
                </div>

                <div class="status-form-group">
                    <label for="statusSelect">Status Laporan</label>
                    <select name="status" id="statusSelect" required>
                        <option value="menunggu">Menunggu</option>
                        <option value="diterima">Diterima</option>
                        <option value="proses">Dalam Proses</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>

                <div class="status-form-group" id="alasanPenolakanGroup" style="display: none;">
                    <label for="alasanPenolakan">Alasan Penolakan</label>
                    <textarea
                        name="alasan_penolakan"
                        id="alasanPenolakan"
                        rows="4"
                        placeholder="Masukkan alasan penolakan..."
                    ></textarea>
                </div>

                <div class="status-modal-footer">
                    <button type="button" class="btn-cancel modal-close">
                        Batal
                    </button>

                    <button type="submit" class="btn-save">
                        Simpan Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
<div class="delete-confirm-overlay" id="deleteConfirmModal">
    <div class="delete-confirm-box">
        <div class="delete-confirm-icon">
            <i class="fa-solid fa-trash"></i>
        </div>

        <h3>Hapus Laporan?</h3>

        <p>
            Apakah kamu yakin ingin menghapus laporan
            <strong id="deleteNama">-</strong>?
            Data yang dihapus tidak akan ditampilkan lagi.
        </p>

        <div class="delete-confirm-actions">
            <button type="button" class="btn-cancel" id="cancelDelete">
                Batal
            </button>

            <button type="button" class="btn-delete-confirm" id="confirmDelete">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

    <style>
        #alasanPenolakanGroup {
            margin-top: 15px;
        }

        #alasanPenolakan {
            display: block;
            width: 100%;
            min-height: 120px;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            outline: none;
            resize: vertical;
            box-sizing: border-box;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.5;
        }

        #alasanPenolakan:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.1);
        }
    </style>

    <script>
        const statusSelect = document.getElementById('statusSelect');
        const alasanGroup = document.getElementById('alasanPenolakanGroup');
        const alasanInput = document.getElementById('alasanPenolakan');

        function aturAlasanPenolakan() {
            const ditolak = statusSelect.value === 'ditolak';

            alasanGroup.style.display = ditolak ? 'block' : 'none';
            alasanInput.required = ditolak;

            if (!ditolak) {
                alasanInput.value = '';
            }
        }

        statusSelect.addEventListener('change', aturAlasanPenolakan);
        aturAlasanPenolakan();

        document.querySelector('.status-form').addEventListener('submit', function (event) {
            if (statusSelect.value === 'ditolak' && alasanInput.value.trim() === '') {
                event.preventDefault();
                alasanInput.focus();
            }
        });

const statusModal = document.getElementById('statusModal');
const statusIdInput = document.getElementById('statusId');
const statusNamaInput = document.getElementById('statusNama');

document.querySelectorAll('.status-btn').forEach(function (button) {
    button.addEventListener('click', function () {
        statusIdInput.value = this.dataset.id || '';
        statusNamaInput.value = this.dataset.nama || '';
        statusSelect.value = this.dataset.status || 'menunggu';

        aturAlasanPenolakan();

        statusModal.classList.add('active');
    });
});

statusModal.querySelectorAll('.modal-close').forEach(function (closeBtn) {
    closeBtn.addEventListener('click', function () {
        statusModal.classList.remove('active');
    });
});

statusModal.addEventListener('click', function (event) {
    if (event.target === statusModal) {
        statusModal.classList.remove('active');
    }
});

        // Modal konfirmasi hapus laporan
const deleteModal = document.getElementById('deleteConfirmModal');
const deleteNama = document.getElementById('deleteNama');
const cancelDelete = document.getElementById('cancelDelete');
const confirmDelete = document.getElementById('confirmDelete');

let formDelete = null;

// Tampilkan modal saat tombol hapus diklik
document.querySelectorAll('.delete-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();

        formDelete = this;
        deleteNama.textContent = this.dataset.nama;

        deleteModal.classList.add('show');
    });
});

// Tutup modal
cancelDelete.addEventListener('click', function () {
    deleteModal.classList.remove('show');
    formDelete = null;
});

// Jalankan penghapusan setelah dikonfirmasi
confirmDelete.addEventListener('click', function () {
    if (formDelete) {
        formDelete.submit();
    }
});
    </script>

    <script src="../js/admin/admin.js"></script>
</body>
</html>