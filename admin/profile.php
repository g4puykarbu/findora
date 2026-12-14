<?php

require_once "../config/koneksi.php";
require_once "../auth/cek-login.php";
require_once "../config/user.php";

// Pastikan hanya admin yang bisa mengakses
if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../index.php");
    exit;
}

// Pengaturan halaman
$activePage = "profile";
$pageTitle = "Profil Admin";
$pageDescription = "Kelola informasi profil administrator.";

// Ambil ID admin
$adminId = $_SESSION["user_id"];

// Ambil data admin
$query = "SELECT id, nama, nim, email, status, foto, role
          FROM users
          WHERE id = :id
          AND role = 'admin'
          AND deleted_at IS NULL
          LIMIT 1";

$stmt = $conn->prepare($query);
$stmt->execute([
    ":id" => $adminId
]);

$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Foto profil
$foto = $admin["foto"] ?? "";

$fotoPath = !empty($foto)
    ? "../" . $foto
    : "../assets/img/default-profile.png";

// Pesan
$error = "";
$success = "";

// Proses update profil
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $namaBaru = trim($_POST["nama"] ?? "");
    $fotoLama = $admin["foto"] ?? "";
    $fotoBaru = $fotoLama;
    $fileFotoBaru = null;

    if ($namaBaru === "") {
        $error = "Nama tidak boleh kosong.";
    } else {

        // Periksa apakah admin mengunggah foto baru
        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            $upload = $_FILES["foto"];

            if ($upload["error"] !== UPLOAD_ERR_OK) {
                $error = "Terjadi kesalahan saat mengunggah foto.";

            } elseif ($upload["size"] > 2 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 2 MB.";

            } else {

                // Validasi tipe file
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($upload["tmp_name"]);

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    $error = "Format foto harus JPG, PNG, atau WEBP.";

                } elseif (getimagesize($upload["tmp_name"]) === false) {
                    $error = "File yang diunggah bukan gambar yang valid.";

                } else {

                    // Folder penyimpanan foto
                    $uploadDir = "../uploads/profile/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    // Nama file unik
                    $extension = $allowedTypes[$mimeType];
                    $fileName = "admin_" . $adminId . "_" . bin2hex(random_bytes(8)) . "." . $extension;

                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($upload["tmp_name"], $targetPath)) {

                        $fotoBaru = "uploads/profile/" . $fileName;
                        $fileFotoBaru = $targetPath;

                    } else {
                        $error = "Gagal menyimpan foto profil.";
                    }
                }
            }
        }

        // Simpan perubahan jika tidak ada error
        if ($error === "") {

            try {

                $query = "UPDATE users
                          SET nama = :nama,
                              foto = :foto,
                              updated_by = :updated_by
                          WHERE id = :id
                          AND role = 'admin'
                          AND deleted_at IS NULL";

                $stmt = $conn->prepare($query);

                $stmt->execute([
                    ":nama" => $namaBaru,
                    ":foto" => $fotoBaru,
                    ":updated_by" => $adminId,
                    ":id" => $adminId
                ]);

                // Update session
                $_SESSION["admin_nama"] = $namaBaru;
                $_SESSION["admin_foto"] = $fotoBaru;

                // Ambil ulang data admin
                $query = "SELECT id, nama, nim, email, status, foto, role
                          FROM users
                          WHERE id = :id
                          AND role = 'admin'
                          AND deleted_at IS NULL
                          LIMIT 1";

                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ":id" => $adminId
                ]);

                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                // Perbarui variabel untuk topbar
                $nama = $admin["nama"];
                $foto = $admin["foto"];
                $namaAdmin = $admin["nama"];
                $fotoAdmin = $admin["foto"];

                $success = "Profil berhasil diperbarui.";

                // Hapus foto lama jika berasal dari folder profil
                if (
                    !empty($fotoLama) &&
                    $fotoLama !== $fotoBaru &&
                    strpos($fotoLama, "uploads/profile/") === 0
                ) {

                    $oldPhotoPath = "../" . $fotoLama;

                    if (file_exists($oldPhotoPath)) {
                        unlink($oldPhotoPath);
                    }
                }

            } catch (PDOException $e) {

                // Hapus foto baru jika database gagal diperbarui
                if ($fileFotoBaru && file_exists($fileFotoBaru)) {
                    unlink($fileFotoBaru);
                }

                error_log("Update Profil Admin: " . $e->getMessage());

                $error = "Terjadi kesalahan saat memperbarui profil.";
            }
        }
    }

    // Ambil ulang foto jika proses gagal
    if ($error !== "") {

        $stmt = $conn->prepare("
            SELECT id, nama, nim, email, status, foto, role
            FROM users
            WHERE id = :id
            AND role = 'admin'
            AND deleted_at IS NULL
            LIMIT 1
        ");

        $stmt->execute([
            ":id" => $adminId
        ]);

        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Format foto setelah proses
$foto = $admin["foto"] ?? "";

$fotoPath = !empty($foto)
    ? "../" . $foto
    : "../assets/img/default-profile.png";

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?> - Findora</title>

    <link rel="stylesheet" href="../css/admin/admin.css">
    <link rel="stylesheet" href="assets/css/profile.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <div class="admin-layout">

        <?php require_once "components/sidebar.php"; ?>

        <div class="main-content">

            <?php require_once "components/topbar.php"; ?>

            <main class="content-area">

                <div class="profile-wrapper">

                    <div class="profile-card">

                        <div class="profile-header">

                            <div class="profile-avatar-wrapper">

                                <div class="profile-avatar">

                                    <img
                                        src="<?= htmlspecialchars($fotoPath) ?>"
                                        alt="Foto Profil Admin"
                                        id="profilePreview"
                                        onerror="this.src='../assets/img/default-profile.png'"
                                    >

                                </div>

                                <label for="foto" class="btn-change-photo">
                                    <i class="fa-solid fa-camera"></i>
                                </label>

                            </div>

                            <span class="photo-hint">
                                Klik ikon kamera untuk mengganti foto
                            </span>

                            <h2>
                                <?= htmlspecialchars($admin["nama"]) ?>
                            </h2>

                            <span class="profile-role">
                                <i class="fa-solid fa-shield-halved"></i>
                                Administrator
                            </span>

                        </div>

                        <div class="profile-divider"></div>

                        <?php if ($error !== ""): ?>
                            <div class="profile-alert error">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success !== ""): ?>
                            <div class="profile-alert success">
                                <i class="fa-solid fa-circle-check"></i>
                                <?= htmlspecialchars($success) ?>
                            </div>
                        <?php endif; ?>

                        <form
                            method="POST"
                            enctype="multipart/form-data"
                            id="profileForm"
                        >

                            <!-- Input Foto -->
                            <input
                                type="file"
                                id="foto"
                                name="foto"
                                accept="image/jpeg,image/png,image/webp"
                                hidden
                            >

                            <div class="profile-section-title">
                                <i class="fa-solid fa-user"></i>
                                Informasi Profil
                            </div>

                            <div class="profile-form-grid">

                                <div class="profile-form-group">

                                    <label for="nama">Nama Admin</label>

                                    <input
                                        type="text"
                                        id="nama"
                                        name="nama"
                                        value="<?= htmlspecialchars($admin["nama"]) ?>"
                                        placeholder="Masukkan nama admin"
                                        required
                                    >

                                </div>

                                <div class="profile-form-group">

                                    <label for="nim">NIM</label>

                                    <input
                                        type="text"
                                        id="nim"
                                        value="<?= htmlspecialchars($admin["nim"]) ?>"
                                        readonly
                                    >

                                </div>

                                <div class="profile-form-group">

                                    <label for="email">Email</label>

                                    <input
                                        type="email"
                                        id="email"
                                        value="<?= htmlspecialchars($admin["email"]) ?>"
                                        readonly
                                    >

                                </div>

                                <div class="profile-form-group">

                                    <label for="status">Status</label>

                                    <input
                                        type="text"
                                        id="status"
                                        value="<?= htmlspecialchars($admin["status"]) ?>"
                                        readonly
                                    >

                                </div>

                            </div>

                            <div class="profile-info-note">

                                <i class="fa-solid fa-circle-info"></i>

                                NIM, email, dan status hanya dapat dilihat pada halaman ini.

                            </div>

                            <div class="profile-actions">

                                <a href="dashboard.php" class="btn-back">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    Kembali
                                </a>

                                <button type="submit" class="btn-save">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    Simpan Perubahan
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </main>

        </div>

    </div>

    <script src="../js/admin/admin.js"></script>

</body>

</html>