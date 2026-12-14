<?php

// Session
session_start();

require "../config/koneksi.php";

$error = "";

// Ambil notifikasi registrasi berhasil
$registerSuccess = $_SESSION["register_success"] ?? "";
unset($_SESSION["register_success"]);

// Ambil notifikasi reset password berhasil
$passwordSuccess = $_SESSION["password_success"] ?? "";
unset($_SESSION["password_success"]);

// Ambil pesan error
if (isset($_SESSION["login_error"])) {
    $error = $_SESSION["login_error"];
    unset($_SESSION["login_error"]);
}

// Ambil NIM sebelumnya
$oldNim = "";

if (isset($_SESSION["old_nim"])) {
    $oldNim = $_SESSION["old_nim"];
    unset($_SESSION["old_nim"]);
}

// Buat CAPTCHA
if (!isset($_SESSION["captcha"])) {
    $_SESSION["captcha"] = random_int(10000, 99999);
}

// Proses login
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nim = trim($_POST["nim"] ?? "");
    $password = $_POST["password"] ?? "";
    $captchaInput = trim($_POST["captcha"] ?? "");

    $_SESSION["old_nim"] = $nim;

    // Validasi input
    if (empty($captchaInput)) {
        $_SESSION["login_error"] = "Kode keamanan wajib diisi.";
        header("Location: login.php");
        exit;
    }

    if (empty($nim) || empty($password)) {
        $_SESSION["login_error"] = "Semua field wajib diisi.";
        header("Location: login.php");
        exit;
    }

    // Validasi CAPTCHA
    if ($captchaInput !== (string) $_SESSION["captcha"]) {
        $_SESSION["login_error"] = "Kode keamanan salah.";
        $_SESSION["captcha"] = random_int(10000, 99999);
        header("Location: login.php");
        exit;
    }

    try {
        // Cek data user
        $query = "SELECT id, nama, nim, email, password, status, role
                  FROM users
                  WHERE nim = :nim
                  AND deleted_at IS NULL
                  LIMIT 1";

        $stmt = $conn->prepare($query);
        $stmt->execute([
            ":nim" => $nim
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Cek password
        if ($user && password_verify($password, $user["password"])) {
            session_regenerate_id(true);

            // Simpan data user
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["nim"] = $user["nim"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["status"] = $user["status"];
            $_SESSION["role"] = $user["role"];

            unset($_SESSION["captcha"]);
            unset($_SESSION["old_nim"]);

            // Redirect berdasarkan role
            if ($user["role"] === "admin") {
                header("Location: ../admin/dashboard.php");
                exit;
            }

            header("Location: ../index.php");
            exit;

        } else {
            $_SESSION["login_error"] = "NIM atau password salah.";
            $_SESSION["captcha"] = random_int(10000, 99999);
            header("Location: login.php");
            exit;
        }

    } catch (PDOException $e) {
        // Simpan error ke log
        error_log("Findora Login Error: " . $e->getMessage());

        $_SESSION["login_error"] = "Terjadi kesalahan pada sistem. Silakan coba lagi.";
        header("Location: login.php");
        exit;
    }
}

// Tentukan judul toast berdasarkan error
$toastTitle = "";

if ($error === "Kode keamanan wajib diisi.") {
    $toastTitle = "CAPTCHA Belum Diisi";
} elseif ($error === "Semua field wajib diisi.") {
    $toastTitle = "Form Belum Lengkap";
} elseif ($error === "Kode keamanan salah.") {
    $toastTitle = "CAPTCHA Tidak Sesuai";
} elseif ($error === "NIM atau password salah.") {
    $toastTitle = "Autentikasi Gagal";
} elseif ($error === "Terjadi kesalahan pada sistem. Silakan coba lagi.") {
    $toastTitle = "Kesalahan Sistem";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Findora</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <header class="navbar">
        <div class="logo">
            <img src="../assets/logo-findora.png" alt="Logo Findora">
            <span>Findora</span>
        </div>
    </header>

    <main class="auth-container">
        <div class="auth-card">

            <div class="auth-photo-section">
                <img src="../assets/f-login.png" alt="login">
            </div>

            <div class="auth-form-section">

                <h1>Selamat Datang</h1>
                <p class="auth-subtitle">
                    Silahkan masuk untuk melanjutkan ke halaman utama findora.
                </p>

                <!-- Toast Reset Password Berhasil -->
                <?php if (!empty($passwordSuccess)) : ?>
                    <div class="toast-notification success" id="passwordSuccessToast">

                        <div class="toast-icon">✓</div>

                        <div class="toast-content">
                            <strong>Password Berhasil Diubah</strong>
                            <span><?= htmlspecialchars($passwordSuccess, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <button type="button" class="toast-close">
                            &times;
                        </button>

                    </div>
                <?php endif; ?>

                <!-- Toast Registrasi Berhasil -->
                <?php if (!empty($registerSuccess)) : ?>
                    <div class="toast-notification success" id="registerSuccessToast">

                        <div class="toast-icon">✓</div>

                        <div class="toast-content">
                            <strong>Registrasi Berhasil</strong>
                            <span><?= htmlspecialchars($registerSuccess, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <button type="button" class="toast-close" id="closeRegisterToast">
                            &times;
                        </button>

                    </div>
                <?php endif; ?>

                <!-- Toast Error Login -->
                <?php if (!empty($error)) : ?>
                    <div class="toast-notification error" id="loginToast">

                        <div class="toast-icon">!</div>

                        <div class="toast-content">
                            <strong><?= htmlspecialchars($toastTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <button type="button" class="toast-close" id="closeLoginToast">
                            &times;
                        </button>

                    </div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="login.php" novalidate>

                    <div class="form-group">
                        <label for="nim">Nomor Induk Mahasiswa (NIM)</label>

                        <div class="input-wrapper">
                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                placeholder="Masukkan NIM (contoh: 21071001)"
                                value="<?= htmlspecialchars($oldNim, ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </div>

                        <small class="error-message" id="nimError"></small>
                    </div>

                    <div class="form-group">

                        <div
                            class="password-label"
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px;"
                        >

                            <label for="password" style="margin-bottom: 0;">
                                Password
                            </label>

                            <a
                                href="lupa-password.php"
                                id="forgotPassword"
                                style="color: #079d95; font-size: 12.5px; text-decoration: none;"
                            >
                                Lupa Password?
                            </a>

                        </div>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Tampilkan password"
                            >
                                <svg viewBox="0 0 24 24" fill="none">
                                    <path
                                        d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                    />
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="3"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                    />
                                </svg>
                            </button>

                        </div>

                        <small class="error-message" id="passwordError"></small>

                    </div>

                    <div class="form-group captcha-group">

                        <label for="captcha">Kode Keamanan</label>

                        <div class="captcha-container" style="display: flex; gap: 10px; align-items: center;">

                            <div
                                class="captcha-code"
                                id="captchaCode"
                                style="background: #e6e8ec; padding: 10px 15px; border-radius: 7px; font-weight: bold; letter-spacing: 3px;"
                            >
                                <?= htmlspecialchars((string) ($_SESSION["captcha"] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </div>

                            <input
                                type="text"
                                id="captcha"
                                name="captcha"
                                placeholder="Masukkan kode"
                                maxlength="5"
                                inputmode="numeric"
                                autocomplete="off"
                                style="width: 100%; height: 45px; border: 1px solid #cbd6e5; border-radius: 11px; padding: 0 16px;"
                            >

                        </div>

                    </div>

                    <button type="submit" class="login-button">
                        Masuk
                    </button>

                </form>

                <div class="register-text">
                    Belum punya akun?
                    <a href="register.php">Daftar sekarang</a>
                </div>

            </div>
        </div>
    </main>

    <footer class="footer">
        <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
    </footer>

    <!-- Modal Loading Login -->
    <div class="loading-overlay" id="loginLoading">

        <div class="loading-modal">

            <div class="loading-spinner"></div>

            <h3>Memproses Login</h3>

            <p>
                Mohon tunggu, sedang memverifikasi akun Anda...
            </p>

        </div>

    </div>

    <script src="../js/script.js"></script>

    <script>
        // Login Loading Modal
        const loginForm = document.getElementById("loginForm");
        const loginLoading = document.getElementById("loginLoading");

        if (loginForm && loginLoading) {
            loginForm.addEventListener("submit", function () {
                loginLoading.classList.add("active");

                const loginButton = loginForm.querySelector(".login-button");

                if (loginButton) {
                    loginButton.disabled = true;
                    loginButton.textContent = "Memproses...";
                }
            });
        }

        // Toast Notification
        document.addEventListener("DOMContentLoaded", function () {
            const toastElements = [
                document.getElementById("loginToast"),
                document.getElementById("registerSuccessToast"),
                document.getElementById("passwordSuccessToast")
            ];

            toastElements.forEach(function (toast) {
                if (!toast) return;

                const closeButton = toast.querySelector(".toast-close");

                function closeToast() {
                    toast.classList.add("hide");

                    setTimeout(function () {
                        toast.remove();
                    }, 300);
                }

                if (closeButton) {
                    closeButton.addEventListener("click", closeToast);
                }

                setTimeout(closeToast, 4500);
            });
        });
    </script>

    <script>function closePasswordToast() {
    const toast = document.getElementById("passwordSuccessToast");

    if (toast) {
        toast.classList.add("hide");

        setTimeout(() => {
            toast.remove();
        }, 300);
    }
}

const passwordSuccessToast = document.getElementById("passwordSuccessToast");

if (passwordSuccessToast) {
    setTimeout(() => {
        passwordSuccessToast.classList.add("hide");
    }, 4000);
}
</script>

</body>
</html>