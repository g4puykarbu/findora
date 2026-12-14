<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

$userId = $_SESSION["user_id"];
$error = "";
$success = "";

try {
    // Ambil data user
    $query = "SELECT id,nama,nim,email,status,role,foto
              FROM users
              WHERE id = :id
              AND deleted_at IS NULL
              LIMIT 1";

    $stmt = $conn->prepare($query);
    $stmt->execute([
        ":id" => $userId
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_destroy();
        header("Location: auth/login.php");
        exit;
    }
} catch (PDOException $e) {
    error_log(
        "Findora Customize Profile Error: " .
        $e->getMessage()
    );

    die("Terjadi kesalahan pada sistem.");
}

$nama = $user["nama"];
$nim = $user["nim"];
$email = $user["email"];
$status = $user["status"];
$role = $user["role"];
$foto = $user["foto"];

// Proses update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $namaBaru = trim($_POST["nama"] ?? "");

    if ($namaBaru === "") {
        $error = "Nama lengkap wajib diisi.";
    } else {
        $fotoBaru = $foto;

        // Upload foto
        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Foto gagal diupload.";
            } else {
                $file = $_FILES["foto"];
                $allowedTypes = ["image/jpeg", "image/png", "image/webp"];

                if (!in_array($file["type"], $allowedTypes)) {
                    $error = "Format foto harus JPG, PNG, atau WEBP.";
                } elseif ($file["size"] > 2 * 1024 * 1024) {
                    $error = "Ukuran foto maksimal 2 MB.";
                } else {
                    $uploadDir = "uploads/profile/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $extension = strtolower(
                        pathinfo(
                            $file["name"],
                            PATHINFO_EXTENSION
                        )
                    );

                    $namaFile = "profile_" .
                        $userId .
                        "_" .
                        time() .
                        "." .
                        $extension;

                    $targetFile = $uploadDir . $namaFile;

                    if (move_uploaded_file(
                        $file["tmp_name"],
                        $targetFile
                    )) {
                        // Hapus foto lama
                        if (
                            !empty($foto) &&
                            file_exists($foto)
                        ) {
                            unlink($foto);
                        }

                        $fotoBaru = $targetFile;
                    } else {
                        $error = "Foto gagal disimpan.";
                    }
                }
            }
        }

        // Update database
        if ($error === "") {
            try {
                $query = "UPDATE users
                          SET nama = :nama,
                              foto = :foto,
                              updated_by = :updated_by
                          WHERE id = :id
                ";

                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ":nama" => $namaBaru,
                    ":foto" => $fotoBaru,
                    ":updated_by" => $userId,
                    ":id" => $userId
                ]);

                header("Location: profil.php");
                exit;
            } catch (PDOException $e) {
                error_log(
                    "Findora Update Profile Error: " .
                    $e->getMessage()
                );

                $error = "Profil gagal diperbarui.";
            }
        }
    }
}

$statusLabel = ucfirst($status);
$roleLabel = ucfirst($role);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Findora</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- Sidebar -->
    <?php require __DIR__ . "/layout/sidebar.php"; ?>

    <!-- Topbar -->
    <?php require __DIR__ . "/layout/topbar.php"; ?>

    <!-- =========================
         MAIN
    ========================= -->
    <main class="customize-content">

        <div class="customize-header">
            <div>
                <h1>Edit Profil</h1>
                <p>
                    Perbarui informasi profil kamu.
                </p>
            </div>
        </div>

        <?php if ($error !== ""): ?>
            <div class="profile-alert profile-alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="profile-alert profile-alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="customize-card">

            <!-- FOTO PROFIL -->
            <div class="photo-section">

                <div class="photo-preview">

                    <?php if (!empty($foto) && file_exists(__DIR__ . "/" . $foto)): ?>

                        <img src="<?= htmlspecialchars($foto) ?>" alt="Foto Profil">

                    <?php else: ?>

                        <svg viewBox="0 0 24 24" fill="none>
                            <circle
                                cx="12"
                                cy="8"
                                r="4"
                                stroke="currentColor"
                                stroke-width="2"
                            />

                            <path
                                d="M4 21C4 16.6 7.6 14 12 14C16.4 14 20 16.6 20 21"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                            />
                        </svg>

                    <?php endif; ?>

                </div>

                <div class="photo-info">
                    <h3>Foto Profil</h3>
                    <p>
                        Gunakan foto JPG, PNG, atau WEBP.
                        Maksimal 2 MB.
                    </p>

                    <label for="foto" class="photo-button">
                        Pilih Foto
                    </label>

                    <input type="file" name="foto" id="foto" accept=".jpg,.jpeg,.png,.webp" hidden>
                </div>

            </div>

            <!-- NAMA -->
            <div class="form-group">
                <label for="nama">
                    Nama Lengkap
                </label>

                <input
                    type="text"
                    name="nama"
                    id="nama"
                    value="<?= htmlspecialchars($nama) ?>"
                    required
                >
            </div>

            <!-- EMAIL -->
            <div class="form-group">
                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    value="<?= htmlspecialchars($email) ?>"
                    readonly
                >

                <small>
                    Email tidak dapat diubah.
                </small>
            </div>

            <!-- NIM -->
            <div class="form-group">
                <label for="nim">
                    NIM
                </label>

                <input
                    type="text"
                    id="nim"
                    value="<?= htmlspecialchars($nim) ?>"
                    readonly
                >

                <small>
                    NIM tidak dapat diubah.
                </small>
            </div>

            <!-- STATUS -->
            <div class="form-group">
                <label for="status">
                    Status
                </label>

                <input
                    type="text"
                    id="status"
                    value="<?= htmlspecialchars($statusLabel) ?>"
                    readonly
                >

                <small>
                    Status akun ditentukan oleh sistem.
                </small>
            </div>

            <!-- BUTTON -->
            <div class="customize-actions">
                <a href="profil.php" class="cancel-button">
                    Batal
                </a>

                <button type="submit" class="save-button">
                    Simpan Perubahan
                </button>
            </div>

        </form>

    </main>

    <script src="js/script.js"></script>

</body>
</html>