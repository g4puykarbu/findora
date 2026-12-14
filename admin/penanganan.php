<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

$pdo = $conn;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$activePage = 'penanganan';
$pageTitle = 'Kelola Penanganan Barang';
$pageDescription = 'Kelola barang temuan yang telah melewati batas waktu klaim.';

$adminId = $_SESSION['user_id'];

$jenisPenanganan = [
    'disimpan' => 'Disimpan',
    'disumbangkan' => 'Disumbangkan',
    'diserahkan' => 'Diserahkan',
    'dimusnahkan' => 'Dimusnahkan',
    'lainnya' => 'Lainnya'
];

$statusPenanganan = [
    'menunggu' => 'Menunggu',
    'diproses' => 'Diproses',
    'selesai' => 'Selesai'
];

// Proses update penanganan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_penanganan'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $jenis = $_POST['jenis_penanganan'] ?? '';
    $status = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if (
        $id <= 0 ||
        !array_key_exists($jenis, $jenisPenanganan) ||
        !array_key_exists($status, $statusPenanganan)
    ) {
        $_SESSION['flash_error'] = 'Data penanganan tidak valid.';
        header("Location: penanganan.php");
        exit;
    }

    try {
        // Ambil data penanganan sebelumnya
        $stmt = $pdo->prepare("
            SELECT tanggal_penanganan, status
            FROM penanganan_barang
            WHERE id = :id
              AND deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        $dataLama = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dataLama) {
            throw new Exception('Data penanganan tidak ditemukan.');
        }

        // Tentukan tanggal selesai
        if ($status === 'selesai') {
            $tanggal = $dataLama['status'] === 'selesai' && !empty($dataLama['tanggal_penanganan'])
                ? $dataLama['tanggal_penanganan']
                : date('Y-m-d');
        } else {
            $tanggal = null;
        }

        $stmt = $pdo->prepare("
            UPDATE penanganan_barang
            SET
                jenis_penanganan = :jenis,
                status = :status,
                tanggal_penanganan = :tanggal,
                catatan = :catatan,
                admin_id = :admin_id,
                updated_at = NOW()
            WHERE id = :id
              AND deleted_at IS NULL
        ");

        $stmt->execute([
            ':jenis' => $jenis,
            ':status' => $status,
            ':tanggal' => $tanggal,
            ':catatan' => $catatan,
            ':admin_id' => $adminId,
            ':id' => $id
        ]);

        $_SESSION['flash_success'] = 'Data penanganan berhasil diperbarui.';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Gagal memperbarui data penanganan.';
    }

    header("Location: penanganan.php");
    exit;
}

// Statistik
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'menunggu'), 0) AS menunggu,
        COALESCE(SUM(status = 'diproses'), 0) AS diproses,
        COALESCE(SUM(status = 'selesai'), 0) AS selesai
    FROM penanganan_barang
    WHERE deleted_at IS NULL
")->fetch(PDO::FETCH_ASSOC);

// Filter
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        pb.id,
        pb.barang_id,
        pb.jenis_penanganan,
        pb.status AS status_penanganan,
        pb.tanggal_penanganan,
        pb.catatan,
        pb.created_at,
        bt.nama_barang,
        bt.kategori,
        bt.lokasi,
        bt.tanggal_ditemukan,
        bt.foto
    FROM penanganan_barang pb
    INNER JOIN barang_temuan bt ON bt.id = pb.barang_id
    WHERE pb.deleted_at IS NULL
";

$params = [];

if (array_key_exists($filterStatus, $statusPenanganan)) {
    $sql .= " AND pb.status = :status";
    $params[':status'] = $filterStatus;
}

if ($search !== '') {
    $sql .= " AND (
        bt.nama_barang LIKE :search
        OR bt.kategori LIKE :search
        OR bt.lokasi LIKE :search
    )";

    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY pb.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataPenanganan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Flash message
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Findora</title>
    <link rel="stylesheet" href="../css/admin/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <?php require_once "components/sidebar.php"; ?>

    <div class="main-content">

        <?php require_once "components/topbar.php"; ?>

        <div class="content-wrapper handling-content">

            <!-- Heading -->

            <!-- Flash Message -->
            <?php if ($flashSuccess): ?>
                <div class="handling-alert handling-alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($flashSuccess) ?>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="handling-alert handling-alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($flashError) ?>
                </div>
            <?php endif; ?>

            <!-- Statistik -->
            <div class="handling-stats">

                <div class="handling-stat-card">
                    <div class="handling-stat-info">
                        <span>Total Penanganan</span>
                        <h3><?= (int) $stats['total'] ?></h3>
                    </div>
                    <div class="handling-stat-icon">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                </div>

                <div class="handling-stat-card">
                    <div class="handling-stat-info">
                        <span>Menunggu</span>
                        <h3><?= (int) $stats['menunggu'] ?></h3>
                    </div>
                    <div class="handling-stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>

                <div class="handling-stat-card">
                    <div class="handling-stat-info">
                        <span>Diproses</span>
                        <h3><?= (int) $stats['diproses'] ?></h3>
                    </div>
                    <div class="handling-stat-icon">
                        <i class="fas fa-spinner"></i>
                    </div>
                </div>

                <div class="handling-stat-card">
                    <div class="handling-stat-info">
                        <span>Selesai</span>
                        <h3><?= (int) $stats['selesai'] ?></h3>
                    </div>
                    <div class="handling-stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>

            </div>

            <!-- Filter -->
            <div class="handling-section">

                <form method="GET" class="handling-filter">

                    <input
                        type="text"
                        name="search"
                        placeholder="Cari nama barang, kategori, atau lokasi..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <select name="status">
                        <option value="">Semua Status</option>

                        <?php foreach ($statusPenanganan as $value => $label): ?>
                            <option
                                value="<?= htmlspecialchars($value) ?>"
                                <?= $filterStatus === $value ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">
                        <i class="fas fa-search"></i> Cari
                    </button>

                    <a href="penanganan.php">
                        Reset
                    </a>

                </form>

            </div>

            <!-- Daftar Penanganan -->
            <div class="handling-section">

                <div class="handling-section-heading">
                    <h2>Daftar Barang dalam Penanganan</h2>
                    <span><?= count($dataPenanganan) ?> barang</span>
                </div>

                <?php if (empty($dataPenanganan)): ?>

                    <div class="handling-empty">
                        <i class="fa-solid fa-box"></i>
                        <h3>Belum Ada Data Penanganan</h3>
                        <p>Barang yang masuk proses penanganan akan muncul di sini.</p>
                    </div>

                <?php else: ?>

                    <div class="handling-list">

                        <?php foreach ($dataPenanganan as $item): ?>

                            <div class="handling-card">

                                <!-- Informasi Barang -->
                                <div class="handling-info">

                                    <div class="handling-image">
                                        <?php if (!empty($item['foto'])): ?>
                                            <img
                                                src="../<?= htmlspecialchars($item['foto']) ?>"
                                                alt="Foto barang"
                                            >
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>

                                    <div class="handling-details">

                                        <h3>
                                            <?= htmlspecialchars($item['nama_barang']) ?>
                                        </h3>

                                        <p>
                                            <?= htmlspecialchars($item['kategori']) ?>
                                        </p>

                                        <p>
                                            <i class="fas fa-location-dot"></i>
                                            <?= htmlspecialchars($item['lokasi'] ?? '-') ?>
                                        </p>

                                        <p>
                                            Ditemukan:
                                            <?= !empty($item['tanggal_ditemukan'])
                                                ? date('d-m-Y', strtotime($item['tanggal_ditemukan']))
                                                : '-' ?>
                                        </p>

                                    </div>

                                </div>

                                <!-- Status Penanganan -->
                                <div class="handling-status">

                                    <span class="status-badge status-<?= htmlspecialchars($item['status_penanganan']) ?>">
                                        <?= htmlspecialchars($statusPenanganan[$item['status_penanganan']] ?? $item['status_penanganan']) ?>
                                    </span>

                                    <p>
                                        Jenis:
                                        <?= htmlspecialchars(
                                            $jenisPenanganan[$item['jenis_penanganan']] ?? 'Belum ditentukan'
                                        ) ?>
                                    </p>

                                </div>

                                <!-- Form Update -->
                                <form method="POST" class="handling-form">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $item['id'] ?>"
                                    >

                                    <div class="form-group">
                                        <label>Jenis Penanganan</label>

                                        <select name="jenis_penanganan" required>
                                            <option value="">Pilih Penanganan</option>

                                            <?php foreach ($jenisPenanganan as $value => $label): ?>
                                                <option
                                                    value="<?= htmlspecialchars($value) ?>"
                                                    <?= $item['jenis_penanganan'] === $value ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Status Penanganan</label>

                                        <select name="status" required>
                                            <?php foreach ($statusPenanganan as $value => $label): ?>
                                                <option
                                                    value="<?= htmlspecialchars($value) ?>"
                                                    <?= $item['status_penanganan'] === $value ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Catatan Admin</label>

                                        <textarea
                                            name="catatan"
                                            rows="2"
                                            placeholder="Tambahkan catatan penanganan..."
                                        ><?= htmlspecialchars($item['catatan'] ?? '') ?></textarea>
                                    </div>

                                    <button type="submit" name="update_penanganan">
                                        <i class="fas fa-save"></i>
                                        Simpan Perubahan
                                    </button>

                                </form>

                                <!-- Tanggal Selesai -->
                                <?php if (!empty($item['tanggal_penanganan'])): ?>
                                    <p class="handling-completed-date">
                                        <i class="fas fa-calendar-check"></i>
                                        Selesai pada:
                                        <?= date('d-m-Y', strtotime($item['tanggal_penanganan'])) ?>
                                    </p>
                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <script src="../js/admin/admin.js"></script>

</body>
</html>