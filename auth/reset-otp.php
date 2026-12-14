<?php

// Session
session_start();

if (!isset($_SESSION["forgot_password_pending"])) {
    header("Location: lupa-password.php");
    exit;
}

$data = $_SESSION["forgot_password_pending"];
$error = "";

// Proses verifikasi OTP
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $otp = trim($_POST["otp"] ?? "");

    // Validasi OTP
    if (empty($otp)) {
        $error = "Kode OTP wajib diisi.";
    } elseif (!preg_match('/^[0-9]{6}$/', $otp)) {
        $error = "Kode OTP harus terdiri dari 6 angka.";
    } elseif (time() > $data["expires_at"]) {
        $error = "Kode OTP sudah kadaluarsa. Silakan meminta OTP baru.";

        unset($_SESSION["forgot_password_pending"]);
    } elseif (!password_verify($otp, $data["otp_hash"])) {
        $error = "Kode OTP salah.";
    } else {
        // Simpan status verifikasi
        $_SESSION["reset_password_verified"] = [
            "user_id" => $data["user_id"],
            "email" => $data["email"],
            "verified_at" => time()
        ];

        unset($_SESSION["forgot_password_pending"]);

        header("Location: reset-password.php");
        exit;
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

    <header class="navbar">
        <div class="logo">
            <img src="../assets/logo-findora.png" alt="Logo Findora">
            <span>Findora</span>
        </div>
    </header>

    <main class="auth-container">
        <div class="auth-card">

            <div class="auth-photo-section">
                <img src="../assets/f-otp.png" alt="otp">
            </div>

            <div class="auth-form-section">

                <h1>Verifikasi OTP</h1>

                <p class="auth-subtitle">
                    Masukkan kode OTP yang telah dikirim ke email kamu.
                </p>

                <?php if (!empty($error)) : ?>
                    <div class="login-error">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <p style="font-size: 13.5px; color: #71809a; margin-bottom: 20px; line-height: 1.5;">
                    Kode OTP dikirim ke:
                    <strong style="color: #172033;">
                        <?= htmlspecialchars($data["email"] ?? '') ?>
                    </strong>
                </p>

                <form id="resetOtpForm" method="POST" action="reset-otp.php" novalidate>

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

                    <button type="submit" class="login-button" id="verifyOtpButton">
                        Verifikasi OTP
                    </button>

                </form>

                <div class="register-text">
                    <a href="lupa-password.php">← Kembali</a>
                </div>

            </div>

        </div>
    </main>

    <footer class="footer">
        <p>© 2026 Findora Portal. Hak Cipta Dilindungi.</p>
    </footer>

    <!-- Modal Loading Verifikasi OTP -->
    <div class="loading-overlay" id="resetOtpLoading">

        <div class="loading-modal">

            <div class="loading-spinner"></div>

            <h3>Memverifikasi OTP</h3>

            <p>
                Mohon tunggu, sedang memverifikasi kode OTP kamu...
            </p>

        </div>

    </div>

    <script>
        // Loading Modal Verifikasi OTP
        const resetOtpForm = document.getElementById("resetOtpForm");
        const resetOtpLoading = document.getElementById("resetOtpLoading");
        const verifyOtpButton = document.getElementById("verifyOtpButton");
        const otpInput = document.getElementById("otp");

        if (resetOtpForm && resetOtpLoading) {

            // Hanya izinkan angka
            otpInput.addEventListener("input", function () {
                this.value = this.value.replace(/[^0-9]/g, "").slice(0, 6);
            });

            resetOtpForm.addEventListener("submit", function (event) {

                const otp = otpInput.value.trim();

                // Validasi OTP
                if (otp === "") {
                    event.preventDefault();
                    otpInput.focus();
                    return;
                }

                if (!/^[0-9]{6}$/.test(otp)) {
                    event.preventDefault();
                    otpInput.focus();
                    return;
                }

                // Tampilkan loading
                resetOtpLoading.classList.add("active");

                // Nonaktifkan tombol
                if (verifyOtpButton) {
                    verifyOtpButton.disabled = true;
                    verifyOtpButton.textContent = "Memverifikasi...";
                }

            });
        }
    </script>

</body>
</html>