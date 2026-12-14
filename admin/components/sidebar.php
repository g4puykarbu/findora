<?php
$activePage = $activePage ?? '';

$menu = [
    'dashboard'  => '/admin/dashboard.php',
    'barang'     => '/admin/barang-temuan.php',
    'klaim'      => '/admin/klaim-barang.php',
    'fasilitas'  => '/admin/laporan-fasilitas.php',
    'penanganan' => '/admin/penanganan.php',
    'pengguna'   => '/admin/pengguna.php',
    'notifikasi' => '/admin/notifikasi.php',
    'profile'    => '/admin/profile.php'
];
?>

<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">
            <img src="../assets/logo-findora.png" alt="Logo Findora">
        </div>

        <span>Findora</span>
        <small>ADMIN PANEL</small>
    </div>

    <nav class="sidebar-menu">

        <!-- MENU UTAMA -->
        <div class="menu-group">
            <p class="menu-title">MENU UTAMA</p>

            <a href="<?= $menu['dashboard'] ?>" class="menu-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>
        </div>

        <!-- MANAJEMEN -->
        <div class="menu-group">
            <p class="menu-title">MANAJEMEN</p>

            <a href="<?= $menu['barang'] ?>" class="menu-link <?= $activePage === 'barang' ? 'active' : '' ?>">
                <i class="fa-solid fa-box"></i>
                <span>Barang Temuan</span>
            </a>

            <a href="<?= $menu['klaim'] ?>" class="menu-link <?= $activePage === 'klaim' ? 'active' : '' ?>">
                <i class="fa-solid fa-file-circle-check"></i>
                <span>Klaim Barang</span>
            </a>

            <a href="<?= $menu['fasilitas'] ?>" class="menu-link <?= $activePage === 'fasilitas' ? 'active' : '' ?>">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Laporan Fasilitas</span>
            </a>

            <a href="<?= $menu['penanganan'] ?>" class="menu-link <?= $activePage === 'penanganan' ? 'active' : '' ?>">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span>Kelola Penanganan</span>
            </a>
        </div>

        <!-- LAINNYA -->
        <div class="menu-group">
            <p class="menu-title">LAINNYA</p>

            <a href="<?= $menu['pengguna'] ?>" class="menu-link <?= $activePage === 'pengguna' ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Pengguna</span>
            </a>

            <a href="<?= $menu['notifikasi'] ?>" class="menu-link <?= $activePage === 'notifikasi' ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i>
                <span>Notifikasi</span>

                <span class="notification-badge" id="notificationBadge" hidden>
                    0
                </span>
            </a>

            <a href="<?= $menu['profile'] ?>" class="menu-link <?= $activePage === 'profile' ? 'active' : '' ?>">
                <i class="fa-solid fa-user"></i>
                <span>Profil Admin</span>
            </a>
        </div>

    </nav>

    <!-- LOGOUT -->
    <div class="sidebar-bottom">
        <a href="../../logout.php" class="logout-link" id="logoutButton">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>

</aside>

<!-- Modal Konfirmasi Logout -->
<div class="logout-confirm-overlay" id="logoutModal">

    <div class="logout-confirm-box">

        <div class="logout-confirm-icon">
            <i class="fa-solid fa-right-from-bracket"></i>
        </div>

        <h3>Logout?</h3>

        <p>
            Apakah kamu yakin ingin keluar dari akun Findora?
        </p>

        <div class="logout-confirm-actions">

            <button type="button" class="btn-cancel" id="cancelLogout">
                Batal
            </button>

            <button type="button" class="btn-logout-confirm" id="confirmLogout">
                Ya, Logout
            </button>

        </div>

    </div>

</div>

<script>
// Modal konfirmasi logout
const logoutButton = document.getElementById('logoutButton');
const logoutModal = document.getElementById('logoutModal');
const cancelLogout = document.getElementById('cancelLogout');
const confirmLogout = document.getElementById('confirmLogout');

// Tampilkan modal saat tombol logout diklik
logoutButton.addEventListener('click', function (event) {
    event.preventDefault();

    logoutModal.classList.add('show');
});

// Tutup modal
cancelLogout.addEventListener('click', function () {
    logoutModal.classList.remove('show');
});

// Lanjutkan logout setelah dikonfirmasi
confirmLogout.addEventListener('click', function () {
    window.location.href = logoutButton.href;
});

// Tutup modal ketika klik area luar
logoutModal.addEventListener('click', function (event) {
    if (event.target === logoutModal) {
        logoutModal.classList.remove('show');
    }
});
</script>