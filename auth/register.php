<?php

// Session dan koneksi
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../config/koneksi.php";
require "../config/mail.php";
require "../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = "";
$success = "";
$nama = "";
$nim = "";
$email = "";

// Proses registrasi
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $nim = trim($_POST["nim"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    // Validasi input kosong
    if (
        $nama === "" ||
        $nim === "" ||
        $email === "" ||
        $password === "" ||
        $konfirmasi === ""
    ) {
        $error = "Semua field wajib diisi.";
    }

    // Validasi nama lengkap: hanya huruf dan spasi
    elseif (!preg_match("/^[\p{L} ]+$/u", $nama)) {
        $error = "Nama lengkap hanya boleh berisi huruf dan spasi.";
    }

    // Validasi NIM: hanya angka
    elseif (!preg_match("/^[0-9]+$/", $nim)) {
        $error = "NIM hanya boleh berisi angka.";
    }

    // Validasi maksimal NIM 15 digit
    elseif (strlen($nim) > 15) {
        $error = "NIM maksimal 15 angka.";
    }

    // Validasi email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    }

    // Validasi konfirmasi password
    elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sesuai.";
    }

    // Validasi panjang password
    elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {

        // Cek NIM dan email yang sudah terdaftar
        $query = "SELECT id FROM users
            WHERE nim = :nim
            OR email = :email
            LIMIT 1";

        $stmt = $conn->prepare($query);
        $stmt->execute([
            ":nim" => $nim,
            ":email" => $email
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $error = "NIM atau email sudah terdaftar.";
        } else {

            // Hash password
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Buat OTP enam digit
            $otp = random_int(100000, 999999);

            // Simpan data registrasi sementara di session
            $_SESSION["register_pending"] = [
                "nama" => $nama,
                "nim" => $nim,
                "email" => $email,
                "password_hash" => $passwordHash,
                "otp_hash" => password_hash(
                    (string) $otp,
                    PASSWORD_DEFAULT
                ),
                "expires_at" => time() + 300
            ];

            // Kirim email OTP
            $mail = null;

            try {
                $mail = new PHPMailer(true);

                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = MAIL_USERNAME;
                $mail->Password = MAIL_PASSWORD;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = MAIL_PORT;
                $mail->CharSet = "UTF-8";

                // Email pengirim
                $mail->setFrom(
                    MAIL_FROM,
                    MAIL_FROM_NAME
                );

                // Email penerima
                $mail->addAddress(
                    $email,
                    $nama
                );

                // Isi email OTP
                $mail->isHTML(true);
                $mail->Subject = "Kode OTP Registrasi Findora";

                $namaEmail = htmlspecialchars(
                    $nama,
                    ENT_QUOTES,
                    "UTF-8"
                );

                $mail->Body = "
                    <div style='font-family: Arial, sans-serif;'>
                        <h2>Verifikasi Akun Findora</h2>
                        <p>Halo <strong>{$namaEmail}</strong>,</p>
                        <p>Gunakan kode OTP berikut untuk menyelesaikan registrasi akun Findora:</p>
                        <h1 style='letter-spacing: 8px; color: #129e92;'>{$otp}</h1>
                        <p>Kode OTP ini berlaku selama <strong>5 menit</strong>.</p>
                        <p>Jika kamu tidak melakukan registrasi, abaikan email ini.</p>
                        <br>
                        <p>Terima kasih,<br><strong>Findora</strong></p>
                    </div>
                ";

                // Kirim email
                $mail->send();

                // Redirect ke halaman OTP
                header("Location: otp.php");
                exit;

            } catch (Exception $e) {

                // Simpan detail error ke log server
                error_log(
                    "Findora OTP Error: " .
                    ($mail ? $mail->ErrorInfo : $e->getMessage())
                );

                // Pesan error untuk pengguna
                $error = "OTP gagal dikirim. Silakan coba lagi.";

                unset($_SESSION["register_pending"]);
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun - Findora</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <!-- Navbar -->
    <header class="navbar">
        <div class="logo">
            <img src="../assets/logo-findora.png" alt="Logo Findora">
            <span>Findora</span>
        </div>
    </header>

    <!-- Halaman Registrasi -->
    <main class="auth-container">

        <div class="auth-card">

            <!-- Ilustrasi -->
            <div class="auth-photo-section">
                <img src="../assets/f-register.png" alt="register">
            </div>

            <!-- Form Registrasi -->
            <div class="auth-form-section">

                <h1>Daftar Akun</h1>

                <p class="auth-subtitle">
                    Buat akun untuk mengakses layanan kampus.
                </p>

                <!-- Toast Error -->
                <?php if (!empty($error)): ?>
                    <div class="register-toast" id="registerToast" role="alert">
                        <strong>Registrasi Gagal</strong>
                        <p>
                            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Pesan Sukses -->
                <?php if (!empty($success)): ?>
                    <div class="alert-success">
                        <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
                    </div>
                <?php endif; ?>

                <form
                    method="POST"
                    action="register.php"
                    id="registerForm"
                    autocomplete="off"
                    novalidate
                >

                    <!-- Nama Lengkap -->
                    <div class="form-group">

                        <label for="nama">Nama Lengkap</label>

                        <div class="input-wrapper">
                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                placeholder="Masukkan nama lengkap"
                                value="<?= htmlspecialchars($nama, ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <small class="register-hint" id="nama-error">
                            Format: hanya menggunakan huruf dan spasi.
                        </small>

                    </div>

                    <!-- NIM -->
                    <div class="form-group">

                        <label for="nim">NIM</label>

                        <div class="input-wrapper">
                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                placeholder="Masukkan NIM"
                                value="<?= htmlspecialchars($nim, ENT_QUOTES, "UTF-8") ?>"
                                inputmode="numeric"
                                maxlength="15"
                                required
                            >
                        </div>

                        <small class="register-hint" id="nim-error">
                            Format: hanya angka, maksimal 15 digit.
                        </small>

                    </div>

                    <!-- Email -->
                    <div class="form-group">

                        <label for="email">Email</label>

                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Masukkan email"
                                value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <small class="register-hint" id="email-error">
                            Format: gunakan email yang valid, contoh nama@email.com.
                        </small>

                    </div>

                    <!-- Password -->
                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                minlength="6"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('password', this)"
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

                        <small class="register-hint" id="password-error">
                            Format: minimal 6 karakter.
                        </small>

                    </div>

                    <!-- Konfirmasi Password -->
                    <div class="form-group">

                        <label for="konfirmasi">Konfirmasi Password</label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="konfirmasi"
                                name="konfirmasi"
                                placeholder="Ulangi password"
                                minlength="6"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('konfirmasi', this)"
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

                        <small class="register-hint" id="konfirmasi-error">
                            Format: harus sama dengan password yang dimasukkan.
                        </small>

                    </div>

                    <!-- Tombol Daftar -->
                    <button
                        type="submit"
                        class="login-button"
                        id="registerButton"
                    >
                        Daftar
                    </button>

                </form>

                <!-- Link Login -->
                <div class="register-text">
                    Sudah punya akun?
                    <a href="login.php">Masuk</a>
                </div>

            </div>

        </div>

    </main>

    <!-- Modal Loading -->
    <div class="register-loading" id="registerLoading">

        <div class="register-loading-box">

            <div class="register-spinner"></div>

            <h3>Memproses Registrasi</h3>

            <p>
                Mohon tunggu, kami sedang mengirim kode verifikasi ke email kamu...
            </p>

        </div>

    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
    </footer>

    <!-- JavaScript -->
    <script src="../js/script.js"></script>

</body>

</html>