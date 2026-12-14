<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

// Pengaturan halaman
$activePage = 'pengguna';
$pageTitle = 'Manajemen Pengguna';
$pageDescription = 'Kelola akun pengguna yang terdaftar di Findora.';

// Pengaturan pagination
$pilihanPerPage = [5, 10, 15, 20, 50];
$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

if (!in_array($perPage, $pilihanPerPage, true)) {
    $perPage = 10;
}

$currentPage = max(1, (int) ($_GET['page'] ?? 1));

// Pencarian
$keyword = trim($_GET['keyword'] ?? '');

// Filter jenis pengguna
$filterStatus = $_GET['status'] ?? '';

if (!in_array($filterStatus, ['', 'mahasiswa', 'dosen', 'staff'], true)) {
    $filterStatus = '';
}

// Proses ubah status pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $idPengguna = (int) ($_POST['id'] ?? 0);
    $statusBaru = $_POST['status'] ?? '';
    $adminId = (int) ($_SESSION['user_id'] ?? 0);

    $statusValid = ['mahasiswa', 'dosen', 'staff'];

    if ($idPengguna > 0 && in_array($statusBaru, $statusValid, true)) {
        $stmtCek = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = :id
            AND role = 'user'
            AND deleted_at IS NULL
        ");

        $stmtCek->execute([
            ':id' => $idPengguna
        ]);

        if ($stmtCek->fetchColumn()) {
            $stmtStatus = $conn->prepare("
                UPDATE users
                SET
                    status = :status,
                    updated_by = :admin_id,
                    updated_at = NOW()
                WHERE id = :id
                AND role = 'user'
                AND deleted_at IS NULL
            ");

            $stmtStatus->execute([
                ':status' => $statusBaru,
                ':admin_id' => $adminId,
                ':id' => $idPengguna
            ]);

            header("Location: pengguna.php?pesan=status_berhasil");
            exit;
        }
    }

    header("Location: pengguna.php?pesan=status_gagal");
    exit;
}

// Proses hapus pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengguna'])) {
    $idPengguna = (int) ($_POST['id'] ?? 0);
    $adminId = (int) ($_SESSION['user_id'] ?? 0);

    if ($idPengguna > 0) {
        $stmtHapus = $conn->prepare("
            UPDATE users
            SET
                deleted_at = NOW(),
                deleted_by = :admin_id
            WHERE id = :id
            AND role = 'user'
            AND deleted_at IS NULL
        ");

        $stmtHapus->execute([
            ':admin_id' => $adminId,
            ':id' => $idPengguna
        ]);

        if ($stmtHapus->rowCount() > 0) {
            header("Location: pengguna.php?pesan=berhasil");
            exit;
        }
    }

    header("Location: pengguna.php?pesan=gagal");
    exit;
}

// Filter query
$where = [
    "role = 'user'",
    "deleted_at IS NULL"
];

$params = [];

if ($keyword !== '') {
    $where[] = "(
        nama LIKE :keyword1
        OR nim LIKE :keyword2
        OR email LIKE :keyword3
    )";

    $params[':keyword1'] = "%$keyword%";
    $params[':keyword2'] = "%$keyword%";
    $params[':keyword3'] = "%$keyword%";
}

if ($filterStatus !== '') {
    $where[] = "status = :status";
    $params[':status'] = $filterStatus;
}

$whereSQL = implode(' AND ', $where);

// Ringkasan pengguna
$stmtTotal = $conn->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
    AND deleted_at IS NULL
");

$totalPengguna = (int) $stmtTotal->fetchColumn();

$stmtJenis = $conn->query("
    SELECT
        status,
        COUNT(*) AS total
    FROM users
    WHERE role = 'user'
    AND deleted_at IS NULL
    GROUP BY status
");

$dataJenis = [
    'mahasiswa' => 0,
    'dosen' => 0,
    'staff' => 0
];

foreach ($stmtJenis->fetchAll(PDO::FETCH_ASSOC) as $jenis) {
    if (isset($dataJenis[$jenis['status']])) {
        $dataJenis[$jenis['status']] = (int) $jenis['total'];
    }
}

// Hitung total data berdasarkan pencarian dan filter
$stmtCount = $conn->prepare("
    SELECT COUNT(*)
    FROM users
    WHERE $whereSQL
");

$stmtCount->execute($params);

$totalData = (int) $stmtCount->fetchColumn();

// Pagination
$totalHalaman = max(1, (int) ceil($totalData / $perPage));
$currentPage = min($currentPage, $totalHalaman);

$offset = ($currentPage - 1) * $perPage;

// Ambil data pengguna
$queryPengguna = "
    SELECT
        id,
        nama,
        nim,
        email,
        foto,
        status,
        created_at,
        email_verified_at
    FROM users
    WHERE $whereSQL
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmtPengguna = $conn->prepare($queryPengguna);

foreach ($params as $key => $value) {
    $stmtPengguna->bindValue($key, $value);
}

$stmtPengguna->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtPengguna->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmtPengguna->execute();

$dataPengguna = $stmtPengguna->fetchAll(PDO::FETCH_ASSOC);

// Format tanggal
function formatTanggalPengguna($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d M Y', strtotime($tanggal));
}

// URL pagination
function urlPengguna($page)
{
    $params = $_GET;
    $params['page'] = $page;

    return '?' . http_build_query($params);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> - Findora</title>

    <link rel="stylesheet" href="../css/admin/admin.css">
    <link rel="stylesheet" href="../css/admin/pengguna.css">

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

            <section class="pengguna-page">

                <!-- Notifikasi -->
                <?php if (isset($_GET['pesan'])): ?>

                    <?php if ($_GET['pesan'] === 'berhasil'): ?>

                        <div class="pengguna-alert success">
                            <i class="fa-solid fa-circle-check"></i>
                            Pengguna berhasil dihapus.
                        </div>

                    <?php elseif ($_GET['pesan'] === 'gagal'): ?>

                        <div class="pengguna-alert error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            Pengguna gagal dihapus.
                        </div>

                    <?php elseif ($_GET['pesan'] === 'status_berhasil'): ?>

                        <div class="pengguna-alert success">
                            <i class="fa-solid fa-circle-check"></i>
                            Status pengguna berhasil diperbarui.
                        </div>

                    <?php elseif ($_GET['pesan'] === 'status_gagal'): ?>

                        <div class="pengguna-alert error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            Status pengguna gagal diperbarui.
                        </div>

                    <?php endif; ?>

                <?php endif; ?>

                <!-- Ringkasan -->
                <div class="pengguna-summary">

                    <div class="summary-card">
                        <div>
                            <p>Total Pengguna</p>
                            <h3><?= $totalPengguna ?></h3>
                        </div>

                        <div class="summary-icon teal">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Mahasiswa</p>
                            <h3><?= $dataJenis['mahasiswa'] ?></h3>
                        </div>

                        <div class="summary-icon blue">
                            <i class="fa-solid fa-user-graduate"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Dosen</p>
                            <h3><?= $dataJenis['dosen'] ?></h3>
                        </div>

                        <div class="summary-icon purple">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </div>
                    </div>

                    <div class="summary-card">
                        <div>
                            <p>Staff</p>
                            <h3><?= $dataJenis['staff'] ?></h3>
                        </div>

                        <div class="summary-icon orange">
                            <i class="fa-solid fa-user-tie"></i>
                        </div>
                    </div>

                </div>

                <!-- Kontainer Pengguna -->
                <div class="pengguna-card">

                    <div class="table-heading">
                        <div>
                            <h3>Daftar Pengguna</h3>
                            <p>Seluruh akun pengguna yang terdaftar di Findora.</p>
                        </div>
                    </div>

                    <!-- Toolbar -->
                    <div class="table-toolbar">

                        <form method="GET" class="pengguna-filter">

                            <div class="search-box">
                                <i class="fa-solid fa-magnifying-glass"></i>

                                <input
                                    type="text"
                                    name="keyword"
                                    placeholder="Cari nama, NIM, atau email..."
                                    value="<?= htmlspecialchars($keyword) ?>"
                                >
                            </div>

                            <select name="status" onchange="this.form.submit()">
                                <option value="">Semua Jenis</option>

                                <option value="mahasiswa" <?= $filterStatus === 'mahasiswa' ? 'selected' : '' ?>>
                                    Mahasiswa
                                </option>

                                <option value="dosen" <?= $filterStatus === 'dosen' ? 'selected' : '' ?>>
                                    Dosen
                                </option>

                                <option value="staff" <?= $filterStatus === 'staff' ? 'selected' : '' ?>>
                                    Staff
                                </option>
                            </select>

                            <input type="hidden" name="per_page" value="<?= $perPage ?>">

                            <button type="submit" class="btn-search">
                                Cari
                            </button>

                        </form>

                        <form method="GET" class="per-page-form">

                            <input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword) ?>">
                            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">

                            <label for="perPage">
                                Tampilkan
                            </label>

                            <select name="per_page" id="perPage" onchange="this.form.submit()">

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

                    <!-- Tabel Pengguna -->
                    <div class="table-responsive">

                        <table class="pengguna-table">

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Pengguna</th>
                                    <th>NIM</th>
                                    <th>Email</th>
                                    <th>Jenis</th>
                                    <th>Bergabung</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($dataPengguna)): ?>

                                    <?php $no = $offset + 1; ?>

                                    <?php foreach ($dataPengguna as $pengguna): ?>

                                        <?php
                                        $dataDetail = htmlspecialchars(
                                            json_encode(
                                                $pengguna,
                                                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <div class="pengguna-info">

                                                    <?php if (!empty($pengguna['foto'])): ?>

                                                        <img
                                                            src="../<?= htmlspecialchars(ltrim($pengguna['foto'], '/')) ?>"
                                                            alt="Foto profil"
                                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                        >

                                                        <div class="pengguna-placeholder" style="display:none;">
                                                            <i class="fa-solid fa-user"></i>
                                                        </div>

                                                    <?php else: ?>

                                                        <div class="pengguna-placeholder">
                                                            <i class="fa-solid fa-user"></i>
                                                        </div>

                                                    <?php endif; ?>

                                                    <strong>
                                                        <?= htmlspecialchars($pengguna['nama']) ?>
                                                    </strong>

                                                </div>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pengguna['nim']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pengguna['email']) ?>
                                            </td>

                                            <td>
                                                <span class="jenis-badge <?= htmlspecialchars($pengguna['status']) ?>">
                                                    <?= ucfirst(htmlspecialchars($pengguna['status'])) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= formatTanggalPengguna($pengguna['created_at']) ?>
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

                                                    <!-- Ubah Status -->
                                                    <button
                                                        type="button"
                                                        class="action-btn edit-btn"
                                                        data-id="<?= $pengguna['id'] ?>"
                                                        data-nama="<?= htmlspecialchars($pengguna['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-status="<?= htmlspecialchars($pengguna['status'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="Ubah Status"
                                                    >
                                                        <i class="fa-solid fa-user-pen"></i>
                                                    </button>

                                                    <!-- Hapus -->
<form
    method="POST"
    class="delete-form"
    data-nama="<?= htmlspecialchars($pengguna['nama'], ENT_QUOTES, 'UTF-8') ?>"
>
    <input
        type="hidden"
        name="id"
        value="<?= $pengguna['id'] ?>"
    >

    <input
        type="hidden"
        name="hapus_pengguna"
        value="1"
    >

    <button
        type="submit"
        class="action-btn delete-btn"
        title="Hapus"
    >
        <i class="fa-solid fa-trash"></i>
    </button>
</form>
                                                </div>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="empty-table">
                                            <i class="fa-solid fa-users"></i>
                                            <p>Data pengguna tidak ditemukan.</p>
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- Pagination -->
                    <?php if ($totalData > 0): ?>

                        <?php
                        $start = $offset + 1;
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

                                    <a href="<?= htmlspecialchars(urlPengguna($currentPage - 1)) ?>">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </a>

                                <?php endif; ?>

                                <?php
                                $startPage = max(1, $currentPage - 2);
                                $endPage = min($totalHalaman, $currentPage + 2);
                                ?>

                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                                    <a
                                        href="<?= htmlspecialchars(urlPengguna($i)) ?>"
                                        class="<?= $i === $currentPage ? 'active' : '' ?>"
                                    >
                                        <?= $i ?>
                                    </a>

                                <?php endfor; ?>

                                <?php if ($currentPage < $totalHalaman): ?>

                                    <a href="<?= htmlspecialchars(urlPengguna($currentPage + 1)) ?>">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </main>

    </div>

    <!-- Modal Detail Pengguna -->
    <div class="modal-overlay" id="detailModal">

        <div class="modal-box">

            <div class="modal-header">

                <div>
                    <h3>Detail Pengguna</h3>
                    <p>Informasi lengkap akun pengguna Findora.</p>
                </div>

                <button type="button" class="modal-close">
                    &times;
                </button>

            </div>

            <div class="modal-body">

                <div class="detail-profile">

                    <img id="detailFoto" src="" alt="Foto pengguna">

                    <div>
                        <h2 id="detailNama">-</h2>
                        <span id="detailJenis">-</span>
                    </div>

                </div>

                <div class="detail-grid">

                    <div>
                        <span>NIM</span>
                        <strong id="detailNim">-</strong>
                    </div>

                    <div>
                        <span>Email</span>
                        <strong id="detailEmail">-</strong>
                    </div>

                    <div>
                        <span>Tanggal Bergabung</span>
                        <strong id="detailTanggal">-</strong>
                    </div>

                    <div>
                        <span>Verifikasi Email</span>
                        <strong id="detailVerifikasi">-</strong>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Modal Ubah Status -->
    <div class="modal-overlay" id="statusModal">

        <div class="modal-box">

            <div class="modal-header">

                <div>
                    <h3>Ubah Status Pengguna</h3>
                    <p>Perbarui jenis akun pengguna.</p>
                </div>

                <button type="button" class="modal-close status-modal-close">
                    &times;
                </button>

            </div>

            <div class="modal-body">

                <form method="POST" id="statusForm">

                    <input type="hidden" name="id" id="statusUserId">
                    <div class="form-group">
                        <label for="statusBaru">Status Pengguna</label>

                        <select
                            name="status"
                            id="statusBaru"
                            required
                            style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px;"
                        >
                            <option value="mahasiswa">Mahasiswa</option>
                            <option value="dosen">Dosen</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>

                    <div class="customize-actions" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">

                        <button
                            type="button"
                            class="modal-close status-modal-close"
                            style="padding: 10px 18px; border: none; border-radius: 7px; cursor: pointer;"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            name="ubah_status"
                            value="1"
                            style="padding: 10px 18px; background: #0d9c94; color: white; border: none; border-radius: 7px; cursor: pointer;"
                        >
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- Modal Konfirmasi Hapus -->
<div class="delete-confirm-overlay" id="deleteConfirmModal">

    <div class="delete-confirm-box">

        <div class="delete-confirm-icon">
            <i class="fa-solid fa-trash"></i>
        </div>

        <h3>Hapus Pengguna?</h3>

        <p>
            Apakah kamu yakin ingin menghapus akun pengguna
            <strong id="deleteNama">-</strong>?
            Akun yang dihapus tidak akan ditampilkan lagi.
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

    <script src="../js/admin/admin.js"></script>

    <script>
        // Modal detail pengguna
        const detailModal = document.getElementById('detailModal');

        document.querySelectorAll('.detail-btn').forEach(button => {

            button.addEventListener('click', function () {

                const pengguna = JSON.parse(this.dataset.detail);

                document.getElementById('detailNama').textContent = pengguna.nama;
                document.getElementById('detailJenis').textContent = pengguna.status;
                document.getElementById('detailNim').textContent = pengguna.nim;
                document.getElementById('detailEmail').textContent = pengguna.email;

                document.getElementById('detailTanggal').textContent =
                    pengguna.created_at
                        ? new Date(pengguna.created_at).toLocaleDateString('id-ID')
                        : '-';

                document.getElementById('detailVerifikasi').textContent =
                    pengguna.email_verified_at ? 'Terverifikasi' : 'Belum diverifikasi';

                const foto = document.getElementById('detailFoto');

                if (pengguna.foto) {
                    foto.style.display = 'block';
                    foto.onerror = function () {
                        this.style.display = 'none';
                    };
                    foto.src = '../' + pengguna.foto.replace(/^\/+/, '');
                } else {
                    foto.removeAttribute('src');
                    foto.style.display = 'none';
                }

                detailModal.classList.add('active');

            });

        });

        // Modal ubah status
        const statusModal = document.getElementById('statusModal');

        document.querySelectorAll('.edit-btn').forEach(button => {

            button.addEventListener('click', function () {

                document.getElementById('statusUserId').value = this.dataset.id;
                document.getElementById('statusBaru').value = this.dataset.status;

                statusModal.classList.add('active');

            });

        });

        // Tutup modal
        document.querySelectorAll('.modal-close').forEach(button => {

            button.addEventListener('click', function () {
                this.closest('.modal-overlay').classList.remove('active');
            });

        });

        // Tutup modal ketika klik area luar
        document.querySelectorAll('.modal-overlay').forEach(modal => {

            modal.addEventListener('click', function (event) {

                if (event.target === modal) {
                    modal.classList.remove('active');
                }

            });

        });
    </script>

</body>
</html>
