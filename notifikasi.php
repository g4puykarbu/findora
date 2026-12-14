<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

// ID pengguna yang sedang login
$userId = $_SESSION["user_id"];

// Proses aksi notifikasi
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $selectedIds = $_POST["selected_ids"] ?? [];

    // Tandai notifikasi terpilih sebagai sudah dibaca
    if ($action === "mark_read" && !empty($selectedIds)) {
        $selectedIds = array_map("intval", $selectedIds);
        $placeholders = implode(",", array_fill(0, count($selectedIds), "?"));

        $sql = "
            UPDATE notifications
            SET is_read = 1
            WHERE user_id = ?
            AND id IN ($placeholders)
            AND deleted_at IS NULL
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge([$userId], $selectedIds));

        $_SESSION["notification_message"] = "Notifikasi berhasil ditandai sudah dibaca.";
    } elseif ($action === "delete" && !empty($selectedIds)) {
        // Hapus notifikasi terpilih
        $selectedIds = array_map("intval", $selectedIds);
        $placeholders = implode(",", array_fill(0, count($selectedIds), "?"));

        $sql = "
            UPDATE notifications
            SET deleted_at = NOW()
            WHERE user_id = ?
            AND id IN ($placeholders)
            AND deleted_at IS NULL
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge([$userId], $selectedIds));

        $_SESSION["notification_message"] = "Notifikasi berhasil dihapus.";
    } elseif ($action === "mark_all_read") {
        // Tandai semua notifikasi sebagai sudah dibaca
        $stmt = $conn->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE user_id = ?
            AND is_read = 0
            AND deleted_at IS NULL
        ");

        $stmt->execute([$userId]);

        $_SESSION["notification_message"] = "Semua notifikasi berhasil ditandai sudah dibaca.";
    }

    header("Location: notifikasi.php");
    exit;
}

// Ambil jumlah notifikasi belum dibaca
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
    AND deleted_at IS NULL
");

$stmt->execute([$userId]);
$unreadCount = (int) $stmt->fetchColumn();

// Ambil seluruh notifikasi pengguna
$stmt = $conn->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    AND deleted_at IS NULL
    ORDER BY created_at DESC
");

$stmt->execute([$userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil pesan berhasil
$successMessage = $_SESSION["notification_message"] ?? "";
unset($_SESSION["notification_message"]);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Findora</title>

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <?php require_once __DIR__ . "/layout/sidebar.php"; ?>
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <main class="notification-container">

        <!-- Header -->
        <div class="notification-header">
            <div>
                <h1>Notifikasi</h1>
                <p>Informasi terbaru mengenai aktivitas akun Findora kamu.</p>
            </div>

            <div class="unread-counter">
                <i class="fa-solid fa-bell"></i>
                <span><?= $unreadCount ?> Belum Dibaca</span>
            </div>
        </div>

        <!-- Pesan Berhasil -->
        <?php if ($successMessage): ?>
            <div class="notification-alert">
                <i class="fa-solid fa-circle-check"></i>
                <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Form Notifikasi -->
        <form method="POST" id="notificationForm">

            <!-- Toolbar -->
            <div class="notification-toolbar">
                <label class="select-all">
                    <input type="checkbox" id="selectAll">
                    <span>Pilih Semua</span>
                </label>

                <div class="notification-actions">
                    <button
                        type="submit"
                        name="action"
                        value="mark_read"
                        onclick="return confirm('Tandai notifikasi yang dipilih sebagai sudah dibaca?')"
                    >
                        <i class="fa-solid fa-check"></i>
                        Tandai Dibaca
                    </button>

                    <button
                        type="submit"
                        name="action"
                        value="delete"
                        class="delete-button"
                        onclick="return confirm('Yakin ingin menghapus notifikasi yang dipilih?')"
                    >
                        <i class="fa-solid fa-trash"></i>
                        Hapus
                    </button>
                </div>
            </div>

            <!-- Daftar Notifikasi -->
            <?php if (!empty($notifications)): ?>
                <div class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?= $notification["is_read"] ? "read" : "unread" ?>">
                            <input
                                type="checkbox"
                                name="selected_ids[]"
                                value="<?= (int) $notification["id"] ?>"
                                class="notification-checkbox"
                            >

                            <div class="notification-icon">
                                <i class="fa-solid fa-bell"></i>
                            </div>

                            <div class="notification-content">
                                <div class="notification-title">
                                    <h3>
                                        <?= htmlspecialchars($notification["title"], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>

                                    <?php if (!$notification["is_read"]): ?>
                                        <span class="unread-dot"></span>
                                    <?php endif; ?>
                                </div>

                                <p>
                                    <?= nl2br(htmlspecialchars($notification["message"], ENT_QUOTES, 'UTF-8')) ?>
                                </p>

                                <span class="notification-date">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= date("d M Y, H:i", strtotime($notification["created_at"])) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>

                <!-- Tampilan Kosong -->
                <div class="empty-notification">
                    <i class="fa-regular fa-bell-slash"></i>
                    <h3>Belum Ada Notifikasi</h3>
                    <p>Notifikasi terbaru akan muncul di halaman ini.</p>
                </div>

            <?php endif; ?>
        </form>

        <!-- Tandai Semua Sudah Dibaca -->
        <?php if (!empty($notifications) && $unreadCount > 0): ?>
            <form method="POST" class="mark-all-form">
                <input type="hidden" name="action" value="mark_all_read">

                <button
                    type="submit"
                    onclick="return confirm('Tandai semua notifikasi sebagai sudah dibaca?')"
                >
                    <i class="fa-solid fa-check-double"></i>
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        <?php endif; ?>

    </main>

    <!-- JavaScript -->
    <script src="js/script.js" defer></script>
</body>

</html>