<?php

// Session dan koneksi
session_start();

require "../config/koneksi.php";
require "../config/mail.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require "../vendor/autoload.php";

$error = "";
$success = "";

// Ambil pesan error
if (isset($_SESSION["forgot_error"])) {
    $error = $_SESSION["forgot_error"];
    unset($_SESSION["forgot_error"]);
}

// Proses lupa password
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    // Validasi email
    if (empty($email)) {
        $error = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        try {
            // Cek email user
            $query = "SELECT id, nama, email FROM users
                WHERE email = :email
                AND deleted_at IS NULL
                LIMIT 1";

            $stmt = $conn->prepare($query);
            $stmt->execute([
                ":email" => $email
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Buat OTP
                $otp = random_int(100000, 999999);

                $_SESSION["forgot_password_pending"] = [
                    "user_id" => $user["id"],
                    "email" => $user["email"],
                    "otp_hash" => password_hash($otp, PASSWORD_DEFAULT),
                    "expires_at" => time() + (5 * 60)
                ];

                // Konfigurasi email
                $mail = new PHPMailer(true);

                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = MAIL_USERNAME;
                $mail->Password = MAIL_PASSWORD;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = MAIL_PORT;

                $mail->setFrom(
                    MAIL_FROM,
                    MAIL_FROM_NAME
                );

                $mail->addAddress(
                    $user["email"],
                    $user["nama"]
                );

                // Isi email OTP
                $mail->isHTML(true);
                $mail->Subject = "Kode OTP Reset Password - Findora";

                $mail->Body = "
                    <div style='font-family:Arial,sans-serif;'>
                        <h2>Reset Password Findora</h2>
                        <p>Halo {$user["nama"]},</p>
                        <p>Gunakan kode OTP berikut untuk melanjutkan proses reset password:</p>&#x20;
                        <h1 style='letter-spacing:6px;'>{$otp}</h1>
                        <p>Kode OTP ini berlaku selama<strong>5 menit</strong>.</p>
                        <p>Jika kamu tidak meminta reset password, abaikan email ini.</p>
                        <p>Salam,<br><strong>Findora</strong></p>
                    </div>";

                $mail->AltBody = "Kode OTP reset password Findora: {$otp}. Kode berlaku selama 5 menit.";
                $mail->send();

                // Lanjut ke verifikasi OTP
                header("Location: reset-otp.php");
                exit;

            } else {
                // Jangan memberitahu apakah email terdaftar
                $success = "Jika email terdaftar, kode OTP akan dikirim ke email tersebut.";
            }

        } catch (PDOException $e) {
            // Simpan error database ke log
            error_log("Findora Forgot Password Database Error: " .
                $e->getMessage()
            );

            $error = "Terjadi kesalahan pada sistem. Silakan coba lagi.";

        } catch (Exception $e) {
            // Simpan error email ke log
            error_log("Findora Forgot Password Error: " .
                $e->getMessage()
            );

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
    <title>Lupa Password - Findora</title>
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
                <img src="../assets/f-forgot-password.png" alt="forgot password">
            </div>

            <div class="auth-form-section">

                <h1>Lupa Password?</h1>

                <p class="auth-subtitle">
                    Masukkan email akun kamu untuk menerima kode OTP.
                </p>

                <?php if (!empty($error)) : ?>
                    <div class="login-error">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)) : ?>
                    <div class="alert-success">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <form id="forgotPasswordForm" method="POST" action="lupa-password.php">

                    <div class="form-group">
                        <label for="email">Email</label>

                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Masukkan email akun kamu"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="login-button" id="forgotPasswordButton">
                        Kirim Kode OTP
                    </button>

                </form>

                <div class="register-text">
                    <a href="login.php">← Kembali ke Login</a>
                </div>

            </div>
        </div>
    </main>

    <footer class="footer">
        <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
    </footer>

    <!-- Modal Loading Lupa Password -->
    <div class="loading-overlay" id="forgotPasswordLoading">

        <div class="loading-modal">

            <div class="loading-spinner"></div>

            <h3>Mengirim Kode OTP</h3>

            <p>
                Mohon tunggu, sedang mengirim kode OTP ke email kamu...
            </p>

        </div>

    </div>

    <script>
        // Loading Modal Lupa Password
        const forgotPasswordForm = document.getElementById("forgotPasswordForm");
        const forgotPasswordLoading = document.getElementById("forgotPasswordLoading");
        const forgotPasswordButton = document.getElementById("forgotPasswordButton");

        if (forgotPasswordForm && forgotPasswordLoading) {
            forgotPasswordForm.addEventListener("submit", function () {

                // Tampilkan loading
                forgotPasswordLoading.classList.add("active");

                // Nonaktifkan tombol
                if (forgotPasswordButton) {
                    forgotPasswordButton.disabled = true;
                    forgotPasswordButton.textContent = "Mengirim...";
                }

            });
        }
    </script>

</body>
</html>