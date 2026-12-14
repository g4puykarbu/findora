<?php

// Hitung notifikasi yang belum dibaca
$unreadCount = 0;

if (isset($conn) && isset($_SESSION["user_id"])) {
    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = ?
        AND is_read = 0
        AND deleted_at IS NULL
    ");

    $stmt->execute([$_SESSION["user_id"]]);
    $unreadCount = (int) $stmt->fetchColumn();
}

// Halaman aktif
$halamanAktif = basename($_SERVER['PHP_SELF']);

$halamanBarangTemuan = [
    'temuan-barang.php',
    'hilang-barang.php',
    'detail-barang.php',
    'detail-hilang.php',
    'tambah-barang.php',
    'tambah-kehilangan.php',
    'klaim-barang.php'
];

$halamanProfil = [
    'profil.php',
    'customize-profile.php'
];

$halamanLaporan = [
    'laporan.php',
    'tambah-laporan.php'
];

$halamanPenanganan = [
    'penanganan-barang.php'
];

$menuBarangTemuanAktif = in_array($halamanAktif, $halamanBarangTemuan, true);
$menuProfilAktif = in_array($halamanAktif, $halamanProfil, true);
$menuLaporanAktif = in_array($halamanAktif, $halamanLaporan, true);
$menuPenangananAktif = in_array($halamanAktif, $halamanPenanganan, true);

?>

<header class="topbar">

    <div class="topbar-left"></div>

    <div class="topbar-right">

        <!-- Notifikasi -->
        <button
            type="button"
            class="notification-button"
            id="notificationToggle"
            aria-label="Buka Notifikasi"
        >
            <svg viewBox="0 0 24 24" fill="none">
                <path
                    d="M18 8C18 4.686 15.314 2 12 2C8.686 2 6 4.686 6 8C6 15 3 15 3 17H21C21 15 18 15 18 8Z"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
                <path
                    d="M10 21H14"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                />
            </svg>

            <?php if ($unreadCount > 0): ?>
                <span class="notification-badge" id="notificationBadge">
                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>
            <?php endif; ?>
        </button>

        <!-- Profil pengguna -->
        <div class="user-profile">

            <span><?= htmlspecialchars($nama ?? '') ?></span>

            <div class="profile-icon">
                <?php if (!empty($fotoAda) && !empty($foto)): ?>
                    <img
                        src="<?= htmlspecialchars($foto) ?>"
                        alt="Foto Profil"
                    >
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle
                            cx="12"
                            cy="8"
                            r="4"
                            stroke="currentColor"
                            stroke-width="1.8"
                        />
                        <path
                            d="M4 21C4 16.582 7.582 13 12 13C16.418 13 20 16.582 20 21"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        />
                    </svg>
                <?php endif; ?>
            </div>

        </div>

        <!-- Hamburger khusus mobile -->
        <button
            type="button"
            class="mobile-menu-toggle"
            id="mobileMenuToggle"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="mobileNavMenu"
        >
            <i class="fa-solid fa-bars"></i>
        </button>

    </div>

</header>


<!-- Overlay navigasi mobile -->
<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>


<!-- Dropdown navigasi mobile -->
<nav class="mobile-nav-menu" id="mobileNavMenu">

    <!-- Dashboard -->
    <a
        href="index.php"
        class="mobile-nav-item <?= ($halamanAktif === 'index.php') ? 'active' : '' ?>"
    >
        <i class="fa-solid fa-house"></i>
        <span>Dashboard</span>
    </a>

    <!-- Temuan & Kehilangan -->
    <a
        href="temuan-barang.php"
        class="mobile-nav-item <?= $menuBarangTemuanAktif ? 'active' : '' ?>"
    >
        <i class="fa-solid fa-box"></i>
        <span>Temuan &amp; Kehilangan</span>
    </a>

    <!-- Laporan Fasilitas -->
    <a
        href="laporan.php"
        class="mobile-nav-item <?= $menuLaporanAktif ? 'active' : '' ?>"
    >
        <i class="fa-solid fa-clipboard-list"></i>
        <span>Laporan Fasilitas</span>
    </a>

    <!-- Penanganan Barang -->
    <a
        href="penanganan-barang.php"
        class="mobile-nav-item <?= $menuPenangananAktif ? 'active' : '' ?>"
    >
        <i class="fa-solid fa-box-archive"></i>
        <span>Penanganan Barang</span>
    </a>

    <!-- Profile -->
    <a
        href="profil.php"
        class="mobile-nav-item <?= $menuProfilAktif ? 'active' : '' ?>"
    >
        <i class="fa-solid fa-circle-user"></i>
        <span>Profile</span>
    </a>

    <div class="mobile-nav-divider"></div>

    <!-- Logout -->
    <button
        type="button"
        class="mobile-nav-item mobile-nav-logout"
        id="mobileLogoutLink"
    >
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
    </button>

</nav>


<!-- Panel notifikasi -->
<?php require_once __DIR__ . "/notification-panel.php"; ?>