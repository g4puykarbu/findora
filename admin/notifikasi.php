<?php
require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

// Pastikan hanya admin yang bisa mengakses
if (($role ?? '') !== 'admin') {
    header("Location: /Findora/index.php");
    exit;
}

$adminId = $id;

// ================================
// CSRF TOKEN
// ================================

if (empty($_SESSION['csrf_notifikasi'])) {
    $_SESSION['csrf_notifikasi'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_notifikasi'];

// ================================
// PROSES AKSI NOTIFIKASI
// ================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, $token)) {
        die("Token keamanan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        // Ambil notifikasi yang dipilih
        if (in_array($aksi, ['baca_terpilih', 'hapus_terpilih'], true)) {

            $ids = $_POST['notification_ids'] ?? [];

            $ids = array_values(array_unique(array_filter(
                array_map('intval', $ids),
                fn($id) => $id > 0
            )));

            if (empty($ids)) {
                throw new Exception("Pilih minimal satu notifikasi.");
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            // Tandai notifikasi terpilih sebagai sudah dibaca
            if ($aksi === 'baca_terpilih') {

                $sql = "
                    UPDATE notifications
                    SET is_read = 1,
                        updated_by = ?
                    WHERE id IN ($placeholders)
                    AND user_id = ?
                    AND deleted_at IS NULL
                ";

                $stmt = $conn->prepare($sql);

                $stmt->execute(array_merge(
                    [$adminId],
                    $ids,
                    [$adminId]
                ));

                $pesan = "Notifikasi terpilih berhasil ditandai sudah dibaca.";
            }

            // Hapus notifikasi terpilih
            elseif ($aksi === 'hapus_terpilih') {

                $sql = "
                    UPDATE notifications
                    SET deleted_at = NOW(),
                        deleted_by = ?
                    WHERE id IN ($placeholders)
                    AND user_id = ?
                    AND deleted_at IS NULL
                ";

                $stmt = $conn->prepare($sql);

                $stmt->execute(array_merge(
                    [$adminId],
                    $ids,
                    [$adminId]
                ));

                $pesan = "Notifikasi terpilih berhasil dihapus.";
            }

        } else {
            throw new Exception("Aksi tidak dikenali.");
        }

        $_SESSION['flash_notifikasi'] = [
            'pesan' => $pesan,
            'jenis' => 'success'
        ];

    } catch (Throwable $e) {

        $_SESSION['flash_notifikasi'] = [
            'pesan' => $e->getMessage(),
            'jenis' => 'danger'
        ];
    }

    header("Location: notifikasi.php");
    exit;
}

// ================================
// FLASH MESSAGE
// ================================

$flash = $_SESSION['flash_notifikasi'] ?? null;
unset($_SESSION['flash_notifikasi']);

// ================================
// STATISTIK NOTIFIKASI
// ================================

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END), 0) AS belum_dibaca,
        COALESCE(SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END), 0) AS sudah_dibaca
    FROM notifications
    WHERE user_id = :user_id
    AND deleted_at IS NULL
");

$stmt->execute(['user_id' => $adminId]);

$statistik = $stmt->fetch(PDO::FETCH_ASSOC);

$totalNotifications = (int) $statistik['total'];
$unreadNotifications = (int) $statistik['belum_dibaca'];
$readNotifications = (int) $statistik['sudah_dibaca'];

// ================================
// AMBIL DATA NOTIFIKASI
// ================================

$stmt = $conn->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = :user_id
    AND deleted_at IS NULL
    ORDER BY created_at DESC
");

$stmt->execute(['user_id' => $adminId]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================================
// ICON NOTIFIKASI
// ================================

function notificationIcon($type)
{
    switch ($type) {
        case 'barang_temuan':
            return 'fa-box';

        case 'laporan_fasilitas':
            return 'fa-triangle-exclamation';

        case 'klaim':
            return 'fa-file-circle-check';

        case 'request_disetujui':
            return 'fa-circle-check';

        case 'request_ditolak':
            return 'fa-circle-xmark';

        default:
            return 'fa-bell';
    }
}

// ================================
// HALAMAN
// ================================

$activePage = 'notifikasi';
$pageTitle = 'Notifikasi';
$pageDescription = 'Kelola seluruh pemberitahuan aktivitas Findora.';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifikasi | Findora Admin</title>

    <link rel="stylesheet" href="../css/admin/admin.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

</head>

<body>

    <?php include "components/sidebar.php"; ?>

    <?php include "components/topbar.php"; ?>

    <main class="content-wrapper notification-content">

        <!-- HEADER -->

        <div class="notification-header">

            <div>
                <h1>Notifikasi</h1>
                <p>Kelola seluruh pemberitahuan aktivitas Findora.</p>
            </div>

        </div>

        <!-- FLASH MESSAGE -->

        <?php if ($flash): ?>

            <div class="notification-alert <?= htmlspecialchars($flash['jenis']) ?>">

                <?= htmlspecialchars($flash['pesan']) ?>

            </div>

        <?php endif; ?>

        <!-- STATISTIK -->

        <div class="notification-stats">

            <div class="notification-stat">

                <div class="notification-stat-icon total">
                    <i class="fa-solid fa-bell"></i>
                </div>

                <div class="notification-stat-info">
                    <span>Total Notifikasi</span>
                    <h3><?= $totalNotifications ?></h3>
                </div>

            </div>

            <div class="notification-stat">

                <div class="notification-stat-icon unread">
                    <i class="fa-solid fa-envelope"></i>
                </div>

                <div class="notification-stat-info">
                    <span>Belum Dibaca</span>
                    <h3><?= $unreadNotifications ?></h3>
                </div>

            </div>

            <div class="notification-stat">

                <div class="notification-stat-icon read">
                    <i class="fa-solid fa-envelope-open"></i>
                </div>

                <div class="notification-stat-info">
                    <span>Sudah Dibaca</span>
                    <h3><?= $readNotifications ?></h3>
                </div>

            </div>

        </div>

        <!-- FORM NOTIFIKASI -->

        <form method="POST" id="notificationForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken) ?>"
            >

            <!-- TOOLBAR -->

            <div class="notification-toolbar">

                <div class="notification-select">

                    <label>
                        <input type="checkbox" id="selectAll">
                        Pilih Semua
                    </label>

                    <span id="selectedCount">0 dipilih</span>

                </div>

                <div class="notification-actions">

                    <!-- Tandai Dibaca -->
                    <button
                        type="submit"
                        name="aksi"
                        value="baca_terpilih"
                        class="btn-notification read-btn"
                    >

                        <i class="fa-solid fa-check"></i>
                        Tandai Dibaca

                    </button>

                    <!-- Hapus -->
                    <button
                        type="button"
                        class="btn-notification delete-btn"
                        id="deleteSelected"
                    >

                        <i class="fa-solid fa-trash"></i>
                        Hapus

                    </button>

                </div>

            </div>

            <!-- DAFTAR NOTIFIKASI -->

            <div class="notification-list">

                <?php if (empty($notifications)): ?>

                    <div class="notification-empty">

                        <i class="fa-regular fa-bell-slash"></i>

                        <h3>Belum Ada Notifikasi</h3>

                        <p>
                            Notifikasi aktivitas Findora akan muncul di sini.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach ($notifications as $item): ?>

                        <div class="notification-item <?= !$item['is_read'] ? 'unread' : '' ?>">

                            <input
                                type="checkbox"
                                class="notification-checkbox"
                                name="notification_ids[]"
                                value="<?= (int) $item['id'] ?>"
                            >

                            <div class="notification-icon">

                                <i class="fa-solid <?= notificationIcon($item['type'] ?? '') ?>"></i>

                            </div>

                            <div class="notification-body">

                                <div class="notification-title-row">

                                    <h3>
                                        <?= htmlspecialchars($item['title']) ?>
                                    </h3>

                                    <?php if (!$item['is_read']): ?>

                                        <span class="unread-label">
                                            Baru
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <p>
                                    <?= htmlspecialchars($item['message']) ?>
                                </p>

                                <span class="notification-date">

                                    <i class="fa-regular fa-clock"></i>

                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($item['created_at'])
                                    ) ?>

                                </span>

                            </div>

                            <span class="notification-status <?= $item['is_read'] ? 'read' : 'unread' ?>">

                                <?= $item['is_read'] ? 'Sudah Dibaca' : 'Belum Dibaca' ?>

                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </form>

    </main>

    <!-- MODAL KONFIRMASI HAPUS -->

    <div class="delete-confirm-overlay" id="deleteConfirmModal">

        <div class="delete-confirm-box">

            <div class="delete-confirm-icon">
                <i class="fa-solid fa-trash"></i>
            </div>

            <h3>Hapus Notifikasi?</h3>

            <p>
                Apakah kamu yakin ingin menghapus notifikasi yang dipilih?
                Notifikasi yang dihapus tidak akan ditampilkan lagi.
            </p>

            <div class="delete-confirm-actions">

                <button
                    type="button"
                    class="btn-cancel"
                    id="cancelDelete"
                >
                    Batal
                </button>

                <button
                    type="button"
                    class="btn-delete-confirm"
                    id="confirmDelete"
                >
                    Ya, Hapus
                </button>

            </div>

        </div>

    </div>

    <script src="../js/admin/admin.js"></script>

    <script>

        (function () {

            // ======================================
            // CHECKBOX NOTIFIKASI
            // ======================================

            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.notification-checkbox');
            const selectedCount = document.getElementById('selectedCount');

            // Update jumlah notifikasi yang dipilih
            function updateSelectedCount() {

                const jumlahDipilih = document.querySelectorAll(
                    '.notification-checkbox:checked'
                ).length;

                selectedCount.textContent = jumlahDipilih + ' dipilih';

                if (selectAll) {
                    selectAll.checked =
                        checkboxes.length > 0 &&
                        jumlahDipilih === checkboxes.length;
                }

            }

            // Pilih semua notifikasi
            selectAll.addEventListener('change', function () {

                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });

                updateSelectedCount();

            });

            // Perubahan checkbox satu per satu
            checkboxes.forEach(function (checkbox) {

                checkbox.addEventListener('change', updateSelectedCount);

            });

            updateSelectedCount();


            // ======================================
            // MODAL KONFIRMASI HAPUS
            // ======================================

            const notificationForm = document.getElementById('notificationForm');

            const deleteButton = document.getElementById('deleteSelected');
            const deleteModal = document.getElementById('deleteConfirmModal');

            const cancelDelete = document.getElementById('cancelDelete');
            const confirmDelete = document.getElementById('confirmDelete');

            // Tampilkan modal
            deleteButton.addEventListener('click', function () {

                const selectedNotifications = document.querySelectorAll(
                    '.notification-checkbox:checked'
                );

                if (selectedNotifications.length === 0) {
                    alert('Pilih minimal satu notifikasi.');
                    return;
                }

                deleteModal.classList.add('show');

            });

            // Tutup modal
            cancelDelete.addEventListener('click', function () {

                deleteModal.classList.remove('show');

            });

            // Konfirmasi penghapusan
            confirmDelete.addEventListener('click', function () {

                const inputAksi = document.createElement('input');

                inputAksi.type = 'hidden';
                inputAksi.name = 'aksi';
                inputAksi.value = 'hapus_terpilih';

                notificationForm.appendChild(inputAksi);

                notificationForm.submit();

            });

            // Tutup modal ketika klik area luar
            deleteModal.addEventListener('click', function (event) {

                if (event.target === deleteModal) {
                    deleteModal.classList.remove('show');
                }

            });

            // Tutup modal dengan tombol Escape
            document.addEventListener('keydown', function (event) {

                if (event.key === 'Escape') {
                    deleteModal.classList.remove('show');
                }

            });

        })();

    </script>

</body>

</html>