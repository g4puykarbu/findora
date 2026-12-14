<?php

// Session dan koneksi
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../config/koneksi.php";

// Cek data registrasi
if (!isset($_SESSION["register_pending"])) {
    header("Location: register.php");
    exit;
}

$data = $_SESSION["register_pending"];
$error = "";

// Proses verifikasi OTP
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $otpInput = trim($_POST["otp"] ?? "");

    // Validasi OTP kosong
    if ($otpInput === "") {
        $error = "Kode OTP wajib diisi.";
    }

    // Validasi format OTP
    elseif (!preg_match("/^[0-9]{6}$/", $otpInput)) {
        $error = "Kode OTP harus terdiri dari 6 digit angka.";
    }

    // Validasi masa berlaku OTP
    elseif (time() > $data["expires_at"]) {
        $error = "Kode OTP sudah kadaluarsa. Silakan daftar kembali.";
        unset($_SESSION["register_pending"]);
    }

    // Validasi kecocokan OTP
    elseif (!password_verify($otpInput, $data["otp_hash"])) {
        $error = "Kode OTP salah.";
    }

    else {
        try {
            // Insert user ke database
            $query = "INSERT INTO users
                (nama, nim, email, password, status, role)
                VALUES
                (:nama, :nim, :email, :password, 'mahasiswa', 'user')";

            $stmt = $conn->prepare($query);

            $stmt->execute([
                ":nama" => $data["nama"],
                ":nim" => $data["nim"],
                ":email" => $data["email"],
                ":password" => $data["password_hash"]
            ]);

            // Hapus session OTP
            unset($_SESSION["register_pending"]);

            // Simpan notifikasi untuk halaman login
            $_SESSION["register_success"] =
                "Registrasi berhasil! Silakan login menggunakan akun kamu.";

            // Redirect ke halaman login
            header("Location: login.php");
            exit;

        } catch (PDOException $e) {

            // Simpan error ke log
            error_log(
                "Findora Register OTP Error: " .
                $e->getMessage()
            );

            $error = "Registrasi gagal. Silakan coba lagi.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verifikasi OTP - Findora</title>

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

    <!-- Halaman OTP -->
    <main class="auth-container">

        <div class="auth-card">

            <div class="auth-photo-section">
                <img src="../assets/f-otp.png" alt="otp">
            </div>

            <div class="auth-form-section">

                <h1>Verifikasi Email</h1>

                <p class="auth-subtitle">
                    Masukkan kode OTP yang dikirim ke email kamu.
                </p>

                <!-- Toast Error dari PHP -->
                <?php if (!empty($error)) : ?>
                    <div class="register-toast" id="otpToast" role="alert">
                        <strong>Verifikasi Gagal</strong>
                        <p>
                            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                        </p>
                    </div>
                <?php endif; ?>

                <p style="font-size: 13.5px; color: #71809a; margin-bottom: 20px; line-height: 1.5;">
                    Kode OTP telah dikirim ke:

                    <strong style="color: #172033;">
                        <?= htmlspecialchars($data["email"] ?? '', ENT_QUOTES, "UTF-8") ?>
                    </strong>
                </p>

                <!-- Form OTP -->
                <form
                    method="POST"
                    action="otp.php"
                    id="otpForm"
                    autocomplete="off"
                    novalidate
                >

                    <div class="form-group">

                        <label for="otp">Kode OTP</label>

                        <div class="input-wrapper">
                            <input
                                type="text"
                                id="otp"
                                name="otp"
                                placeholder="Masukkan 6 digit OTP"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                required
                            >
                        </div>

                    </div>

                    <button
                        type="submit"
                        class="login-button"
                        id="otpButton"
                    >
                        Verifikasi OTP
                    </button>

                </form>

                <div class="register-text">
                    <a href="register.php">← Kembali ke registrasi</a>
                </div>

            </div>

        </div>

    </main>

    <!-- Modal Loading OTP -->
    <div class="register-loading" id="otpLoading">

        <div class="register-loading-box">

            <div class="register-spinner"></div>

            <h3>Memverifikasi OTP</h3>

            <p>
                Mohon tunggu, kami sedang memverifikasi kode OTP kamu...
            </p>

        </div>

    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
    </footer>

    <script src="../js/script.js"></script>

</body>

</html>