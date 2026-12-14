<?php

// Session dan koneksi
session_start();

require "../config/koneksi.php";

if (!isset($_SESSION["reset_password_verified"])) {
    header("Location: lupa-password.php");
    exit;
}

$data = $_SESSION["reset_password_verified"];
$error = "";

// Proses reset password
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    // Validasi input
    if (empty($password) || empty($konfirmasi)) {
        $error = "Semua field wajib diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Password dan konfirmasi password tidak sama.";
    } else {
        try {
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Update password
            $query = "UPDATE users
                SET password = :password
                WHERE id = :id
                AND deleted_at IS NULL";

            $stmt = $conn->prepare($query);
            $stmt->execute([
                ":password" => $passwordHash,
                ":id" => $data["user_id"]
            ]);

            // Hapus status verifikasi
            unset($_SESSION["reset_password_verified"]);

            // Simpan notifikasi sukses
            $_SESSION["password_success"] = "Password sudah diubah, silakan login dengan password terbaru.";

            // Redirect ke halaman login
            header("Location: login.php");
            exit;

        } catch (PDOException $e) {
            error_log("Findora Reset Password Error: " . $e->getMessage());

            $error = "Terjadi kesalahan pada sistem. Silakan coba lagi.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Findora</title>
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
            <img src="../assets/f-reset-password.png" alt="reset password">
        </div>

        <div class="auth-form-section">
            <h1>Reset Password</h1>
            <p class="auth-subtitle">Buat password baru untuk akun kamu.</p>

            <form method="POST" action="reset-password.php" id="resetPasswordForm" novalidate>

                <div class="form-group">
                    <label for="password">Password Baru</label>

                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Masukkan password baru" required>

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('password', this)"
                            aria-label="Tampilkan password"
                        >
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7"/>
                                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="konfirmasi">Konfirmasi Password</label>

                    <div class="input-wrapper">
                        <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Masukkan ulang password" required>

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('konfirmasi', this)"
                            aria-label="Tampilkan password"
                        >
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M2.5 12S6 5.5 12 5.5 21.5 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.7"/>
                                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-button" id="savePasswordButton">
                    Simpan Password
                </button>

            </form>

            <div class="register-text">
                <a href="login.php">Kembali ke Login</a>
            </div>
        </div>

    </div>
</main>

<footer class="footer">
    <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
</footer>

<!-- Toast Error -->
<?php if (!empty($error)) : ?>
    <div class="toast-notification error" id="resetPasswordToast">
        <div class="toast-icon">
            <i class="fa-solid fa-exclamation"></i>
        </div>

        <div class="toast-content">
            <strong>Gagal Mengubah Password</strong>
            <p><?= htmlspecialchars($error) ?></p>
        </div>

        <button type="button" class="toast-close" onclick="closeResetToast()">
            &times;
        </button>
    </div>
<?php endif; ?>

<!-- Loading Modal -->
<div class="loading-overlay" id="resetPasswordLoading">
    <div class="loading-modal">
        <div class="loading-spinner"></div>
        <h3>Menyimpan Password</h3>
        <p>Mohon tunggu sebentar...</p>
    </div>
</div>

<script src="../js/script.js"></script>

<script>
    const resetPasswordForm = document.getElementById("resetPasswordForm");
    const resetPasswordLoading = document.getElementById("resetPasswordLoading");
    const savePasswordButton = document.getElementById("savePasswordButton");

    const passwordInput = document.getElementById("password");
    const konfirmasiInput = document.getElementById("konfirmasi");

    // Menampilkan toast error
    function showResetToast(message) {
        const oldToast = document.getElementById("resetPasswordToast");

        if (oldToast) {
            oldToast.remove();
        }

        const toast = document.createElement("div");
        toast.className = "toast-notification error";
        toast.id = "resetPasswordToast";

        toast.innerHTML = `
            <div class="toast-icon">
                <i class="fa-solid fa-exclamation"></i>
            </div>
            <div class="toast-content">
                <strong>Gagal Mengubah Password</strong>
                <p>${message}</p>
            </div>
            <button type="button" class="toast-close" onclick="closeResetToast()">
                &times;
            </button>
        `;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.classList.add("hide");
        }, 4000);
    }

    // Menutup toast
    function closeResetToast() {
        const toast = document.getElementById("resetPasswordToast");

        if (toast) {
            toast.classList.add("hide");

            setTimeout(() => {
                toast.remove();
            }, 300);
        }
    }

    // Validasi dan loading
    resetPasswordForm.addEventListener("submit", function(event) {
        const password = passwordInput.value;
        const konfirmasi = konfirmasiInput.value;

        if (password === "" || konfirmasi === "") {
            event.preventDefault();
            showResetToast("Semua field wajib diisi.");
            return;
        }

        if (password.length < 6) {
            event.preventDefault();
            showResetToast("Password minimal 6 karakter.");
            return;
        }

        if (password !== konfirmasi) {
            event.preventDefault();
            showResetToast("Password dan konfirmasi password tidak sama.");
            return;
        }

        // Tampilkan loading jika semua valid
        resetPasswordLoading.classList.add("active");

        savePasswordButton.disabled = true;
        savePasswordButton.textContent = "Menyimpan...";
    });

    // Toast dari validasi PHP
    const resetPasswordToast = document.getElementById("resetPasswordToast");

    if (resetPasswordToast) {
        setTimeout(() => {
            resetPasswordToast.classList.add("hide");
        }, 4000);
    }
</script>

</body>
</html>