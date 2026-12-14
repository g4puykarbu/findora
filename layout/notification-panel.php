<?php

// Ambil notifikasi terbaru milik pengguna
$recentNotifications = [];

if (isset($conn) && isset($_SESSION["user_id"])) {

    $stmt = $conn->prepare("
        SELECT *
        FROM notifications
        WHERE user_id = ?
        AND deleted_at IS NULL
        ORDER BY created_at DESC
        LIMIT 10
    ");

    $stmt->execute([$_SESSION["user_id"]]);
    $recentNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>

<!-- Overlay -->
<div class="notification-overlay" id="notificationOverlay"></div>

<!-- Notification Drawer -->
<aside class="notification-panel" id="notificationPanel">

    <!-- Header -->
    <div class="notification-panel-header">

        <div>
            <h3>Notifikasi</h3>
            <p>Informasi terbaru aktivitas akunmu.</p>
        </div>

        <button
            type="button"
            id="notificationClose"
            class="notification-close"
            aria-label="Tutup notifikasi"
        >
            &times;
        </button>

    </div>

    <!-- Toolbar -->
    <div class="notification-toolbar">

        <label>
            <input
                type="checkbox"
                id="selectAllNotifications"
            >
            Pilih Semua
        </label>

        <div class="notification-actions">

            <button
                type="button"
                id="markSelectedRead"
            >
                Tandai Dibaca
            </button>

            <button
                type="button"
                id="deleteSelected"
            >
                Hapus
            </button>

        </div>

    </div>

    <!-- Notification Content -->
    <div class="notification-panel-content" id="notificationContent">

        <?php if (!empty($recentNotifications)): ?>

            <?php foreach ($recentNotifications as $notification): ?>

                <div
                    class="notification-item <?= $notification["is_read"] ? "read" : "unread" ?>"
                    data-id="<?= (int) $notification["id"] ?>"
                >

                    <!-- Checkbox -->
                    <input
                        type="checkbox"
                        class="notification-checkbox"
                        value="<?= (int) $notification["id"] ?>"
                    >

                    <!-- Icon -->
                    <div class="notification-icon">

                        <svg viewBox="0 0 24 24" fill="none">

                            <path
                                d="M18 9C18 5.7 15.8 3 12 3C8.2 3 6 5.7 6 9C6 15 3.5 17 3.5 17H20.5C20.5 17 18 15 18 9Z"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                            />

                            <path
                                d="M10 21H14"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />

                        </svg>

                    </div>

                    <!-- Detail -->
                    <div class="notification-detail">

                        <h4>
                            <?= htmlspecialchars($notification["title"]) ?>
                        </h4>

                        <p>
                            <?= htmlspecialchars($notification["message"]) ?>
                        </p>

                        <small>
                            <?= date(
                                "d M Y, H:i",
                                strtotime($notification["created_at"])
                            ) ?>
                        </small>

                    </div>

                    <!-- Unread Indicator -->
                    <?php if (!$notification["is_read"]): ?>

                        <span class="unread-indicator"></span>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <!-- Empty State -->
            <div class="notification-empty">

                <div class="empty-icon">♧</div>

                <h4>Belum Ada Notifikasi</h4>

                <p>
                    Notifikasi aktivitas akunmu akan muncul di sini.
                </p>

            </div>

        <?php endif; ?>

    </div>

</aside>