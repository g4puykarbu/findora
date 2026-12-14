<?php

// Data admin
$namaAdmin = $namaAdmin ?? $nama ?? "Administrator";
$fotoAdmin = $fotoAdmin ?? $foto ?? "";
$roleAdmin = $roleAdmin ?? "Administrator";

// Data halaman
$pageTitle = $pageTitle ?? "Dashboard";
$pageDescription = $pageDescription ?? "Selamat datang di panel administrasi Findora.";

// Path foto profil
$fotoAdminAda = !empty($fotoAdmin);

$fotoAdminPath = $fotoAdminAda
    ? "../" . $fotoAdmin
    : "../assets/img/default-profile.png";

?>

<header class="topbar">

    <div class="topbar-title">
        <h2><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="topbar-right">

        <div class="datetime">
            <i class="fa-regular fa-calendar"></i>

            <div>
                <span id="current-date">Memuat tanggal...</span>
                <strong id="current-time">--:--:--</strong>
            </div>
        </div>

        <div class="topbar-divider"></div>

        <div class="admin-profile">

            <img
                src="<?= htmlspecialchars($fotoAdminPath, ENT_QUOTES, 'UTF-8') ?>"
                alt="Foto Admin"
                class="admin-avatar"
                onerror="this.onerror=null; this.src='../assets/img/default-profile.png';"
            >

            <div class="admin-profile-info">

                <strong>
                    <?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>
                    <?= htmlspecialchars($roleAdmin, ENT_QUOTES, 'UTF-8') ?>
                </span>

            </div>

        </div>

    </div>

</header>