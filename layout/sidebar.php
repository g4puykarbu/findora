<?php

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

<aside class="sidebar" id="appSidebar">

    <div class="sidebar-logo" id="logoDropdownToggle">
        <img src="assets/logo-findora.png" alt="Logo Findora">
        <span>Findora</span>
    </div>

    <nav class="sidebar-menu">

        <!-- Dashboard -->
        <a href="index.php" class="menu-item <?= ($halamanAktif === 'index.php') ? 'active' : '' ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-house"></i>
            </span>
            <span>Dashboard</span>
        </a>

        <!-- Temuan & Kehilangan -->
        <a href="temuan-barang.php" class="menu-item <?= $menuBarangTemuanAktif ? 'active' : '' ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-box"></i>
            </span>
            <span>Temuan &amp; Kehilangan</span>
        </a>

        <!-- Laporan Fasilitas -->
        <a href="laporan.php" class="menu-item <?= $menuLaporanAktif ? 'active' : '' ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-clipboard-list"></i>
            </span>
            <span>Laporan Fasilitas</span>
        </a>

        <!-- Penanganan Barang -->
        <a href="penanganan-barang.php" class="menu-item <?= $menuPenangananAktif ? 'active' : '' ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-box-archive"></i>
            </span>
            <span>Penanganan Barang</span>
        </a>

        <!-- Profile -->
        <a href="profil.php" class="menu-item <?= $menuProfilAktif ? 'active' : '' ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-circle-user"></i>
            </span>
            <span>Profile</span>
        </a>

    </nav>

    <!-- Logout -->
    <a href="logout.php" class="logout" id="logoutLink">
        <span class="menu-icon">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M10 5H5V19H10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M14 8L19 12L14 16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M19 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </span>
        <span>Logout</span>
    </a>

    <!-- Modal Konfirmasi Logout -->
    <div class="confirm-overlay" id="modalLogout">
        <div class="confirm-modal">
            <div class="confirm-icon logout-icon">
                <i class="fa-solid fa-right-from-bracket"></i>
            </div>

            <h3>Konfirmasi Logout</h3>

            <p>Apakah kamu yakin ingin keluar dari akun ini?</p>

            <div class="confirm-actions" id="logoutActions">
                <button type="button" class="btn btn-cancel" id="btnBatalLogout">
                    Batal
                </button>

                <button type="button" class="btn btn-submit" id="btnYakinLogout">
                    Yakin
                </button>
            </div>

            <div class="confirm-loading" id="logoutLoading">
                <span class="loading-spinner"></span>
                <p>Sedang keluar dari akun...</p>
            </div>
        </div>
    </div>

</aside>