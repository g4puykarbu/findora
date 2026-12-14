<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = $_SESSION["user_id"];

try {
    $query = "
        SELECT id, nama, nim, email, status, role, created_at
        FROM users
        WHERE id = :id
        AND deleted_at IS NULL
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);
    $stmt->execute([
        ":id" => $userId,
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_destroy();
        header("Location: auth/login.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Findora Profile Error: " . $e->getMessage());
    die("Terjadi kesalahan pada sistem.");
}

$nama = $user["nama"];
$nim = $user["nim"];
$email = $user["email"];
$status = $user["status"];
$role = $user["role"];
$createdAt = $user["created_at"];

$statusLabel = ucfirst($status);
$roleLabel = ucfirst($role);
$tanggalBergabung = date("d F Y", strtotime($createdAt));

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>
    <!-- Sidebar -->
    <?php include __DIR__ . "/layout/sidebar.php"; ?>

    <!-- Topbar -->
    <?php require_once __DIR__ . "/layout/topbar.php"; ?>

    <!-- Main Content -->
    <main class="profile-content">
        <div class="profile-header">
            <div>
                <h1>Profil Saya</h1>
                <p>Kelola informasi akun Findora kamu.</p>
            </div>

            <a href="customize-profile.php" class="profile-edit-button">Edit Profil</a>
        </div>

        <!-- Profile Overview -->
        <section class="profile-overview">
            <div class="profile-overview-left">
                <div class="profile-avatar-large">
                    <?php if ($fotoAda): ?>
                        <img src="<?= htmlspecialchars($foto) ?>" alt="Foto Profil">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2" />
                            <path d="M4 21C4 16.6 7.6 14 12 14C16.4 14 20 16.6 20 21" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    <?php endif; ?>
                </div>

                <div class="profile-main-info">
                    <h2><?= htmlspecialchars($nama) ?></h2>
                    <p><?= htmlspecialchars($nim) ?></p>

                    <div class="profile-meta">
                        <span class="profile-status">
                            <span></span>
                            Akun Aktif
                        </span>

                        <span class="profile-role">
                            <?= htmlspecialchars($roleLabel) ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="profile-overview-decoration">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </section>

        <!-- Informasi Pribadi -->
        <section class="profile-section">
            <div class="profile-section-title">
                <div class="section-icon">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2" />
                        <path d="M4 21C4 16.6 7.6 14 12 14C16.4 14 20 16.6 20 21" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <div>
                    <h3>Informasi Pribadi</h3>
                    <p>Data utama akun yang terdaftar di Findora.</p>
                </div>
            </div>

            <div class="profile-info-grid">
                <div class="profile-info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2" />
                            <path d="M4 21C4 16.6 7.6 14 12 14C16.4 14 20 16.6 20 21" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div>
                        <span>Nama Lengkap</span>
                        <strong><?= htmlspecialchars($nama) ?></strong>
                    </div>
                </div>

                <div class="profile-info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M5 5H19V19H5V5Z" stroke="currentColor" stroke-width="2" />
                            <path d="M8 9H16" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <path d="M8 13H14" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div>
                        <span>NIM</span>
                        <strong><?= htmlspecialchars($nim) ?></strong>
                    </div>
                </div>

                <div class="profile-info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2" />
                            <path d="M3 7L12 13L21 7" stroke="currentColor" stroke-width="2" />
                        </svg>
                    </div>

                    <div>
                        <span>Email</span>
                        <strong><?= htmlspecialchars($email) ?></strong>
                    </div>
                </div>

                <div class="profile-info-item">
                    <div class="info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M4 5H20V19H4V5Z" stroke="currentColor" stroke-width="2" />
                            <path d="M8 9H16" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <path d="M8 13H14" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </div>

                    <div>
                        <span>Status</span>
                        <strong><?= htmlspecialchars($statusLabel) ?></strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- Informasi Akun -->
        <section class="profile-section account-section">
            <div class="profile-section-title">
                <div class="section-icon">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 3L19 6V11C19 16 16 19 12 21C8 19 5 16 5 11V6L12 3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                        <path d="M9 12L11 14L15 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>

                <div>
                    <h3>Informasi Akun</h3>
                    <p>Informasi status dan aktivitas akun kamu.</p>
                </div>
            </div>

            <div class="account-info-grid">
                <div class="account-info-item">
                    <div class="account-info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="2" />
                            <path d="M8.5 12L11 14.5L15.5 9.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <div>
                        <span>Status Akun</span>
                        <strong class="active-text">Aktif</strong>
                    </div>
                </div>

                <div class="account-info-item">
                    <div class="account-info-icon">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="4" y="5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="2" />
                            <path d="M8 3V7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <path d="M16 3V7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <path d="M4 10H20" stroke="currentColor" stroke-width="2" />
                        </svg>
                    </div>

                    <div>
                        <span>Bergabung Sejak</span>
                        <strong><?= htmlspecialchars($tanggalBergabung) ?></strong>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="js/script.js"></script>
</body>

</html>