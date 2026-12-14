<?php

require_once "../../config/koneksi.php";
require_once "../../auth/cek-login.php";
require_once "../../config/user.php";

// Pastikan hanya admin yang bisa mengakses
if ($role !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Pastikan request menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../barang-temuan.php");
    exit;
}

// Ambil data dari form
$id = $_POST["id"] ?? null;
$action = $_POST["action"] ?? null;

// Ambil ID admin
$adminId = (int) $currentUser["id"];

// Validasi ID untuk aksi selain tambah barang
if ($action !== "create" && (!$id || !ctype_digit((string) $id))) {
    header("Location: ../barang-temuan.php");
    exit;
}

try {

    // TAMBAH BARANG OLEH ADMIN
    if ($action === "create") {

        $namaBarang = trim($_POST["nama_barang"] ?? "");
        $kategori = trim($_POST["kategori"] ?? "");
        $lokasi = trim($_POST["lokasi"] ?? "");
        $tanggalDitemukan = !empty($_POST["tanggal_ditemukan"])
            ? $_POST["tanggal_ditemukan"]
            : null;
        $deskripsi = trim($_POST["deskripsi"] ?? "");

        if ($namaBarang === "" || $kategori === "") {
            die("Nama barang dan kategori wajib diisi.");
        }

        $foto = null;

        // Upload foto jika tersedia
        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                die("Upload foto gagal.");
            }

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $mimeType = mime_content_type($_FILES["foto"]["tmp_name"]);

            if (!isset($allowedTypes[$mimeType])) {
                die("Format foto harus JPG, PNG, atau WEBP.");
            }

            if ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
                die("Ukuran foto maksimal 2 MB.");
            }

            $namaFile = "barang_admin_" . bin2hex(random_bytes(8)) . "." . $allowedTypes[$mimeType];

            $folderUpload = "../../uploads/barang/";

            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0755, true);
            }

            if (!move_uploaded_file(
                $_FILES["foto"]["tmp_name"],
                $folderUpload . $namaFile
            )) {
                die("Gagal menyimpan foto.");
            }

            $foto = "uploads/barang/" . $namaFile;
        }

        // Simpan barang langsung sebagai tersedia
        $query = "
            INSERT INTO barang_temuan (
                nama_barang,
                kategori,
                lokasi,
                tanggal_ditemukan,
                deskripsi,
                foto,
                status,
                tersedia_sejak,
                created_by,
                user_id
            ) VALUES (
                :nama_barang,
                :kategori,
                :lokasi,
                :tanggal_ditemukan,
                :deskripsi,
                :foto,
                'tersedia',
                NOW(),
                :created_by,
                :user_id
            )
        ";

        $stmt = $conn->prepare($query);

        $stmt->execute([
            ":nama_barang" => $namaBarang,
            ":kategori" => $kategori,
            ":lokasi" => $lokasi,
            ":tanggal_ditemukan" => $tanggalDitemukan,
            ":deskripsi" => $deskripsi,
            ":foto" => $foto,
            ":created_by" => $adminId,
            ":user_id" => $adminId
        ]);

        header("Location: ../barang-temuan.php?tab=tab-barang");
        exit;

    // HAPUS BARANG
    } elseif ($action === "delete") {

        $query = "UPDATE barang_temuan
                  SET deleted_at = NOW(),
                      deleted_by = :deleted_by
                  WHERE id = :id
                  AND deleted_at IS NULL";

        $stmt = $conn->prepare($query);

        $stmt->execute([
            ":deleted_by" => $adminId,
            ":id" => $id
        ]);

    // PROSES PENANGANAN BARANG
    } elseif ($action === "handling") {

        $conn->beginTransaction();

        try {

            // Ubah status barang menjadi dalam penanganan
            $query = "
                UPDATE barang_temuan
                SET
                    status = 'dalam_penanganan',
                    updated_by = :updated_by
                WHERE id = :id
                  AND status = 'tersedia'
                  AND deleted_at IS NULL
                  AND tersedia_sejak IS NOT NULL
                  AND tersedia_sejak <= DATE_SUB(NOW(), INTERVAL 2 MONTH)
            ";

            $stmt = $conn->prepare($query);

            $stmt->execute([
                ":updated_by" => $adminId,
                ":id" => $id
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Barang belum memenuhi syarat penanganan.");
            }

            // Masukkan barang ke tabel penanganan
            $query = "
                INSERT INTO penanganan_barang (
                    barang_id,
                    status,
                    created_at,
                    updated_at
                )
                SELECT
                    :barang_id,
                    'menunggu',
                    NOW(),
                    NOW()
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM penanganan_barang
                    WHERE barang_id = :cek_id
                      AND deleted_at IS NULL
                )
            ";

            $stmt = $conn->prepare($query);

            $stmt->execute([
                ":barang_id" => $id,
                ":cek_id" => $id
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Data penanganan sudah tersedia atau gagal dibuat.");
            }

            $conn->commit();

            $_SESSION["flash_success"] = "Barang berhasil dimasukkan ke daftar penanganan.";

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $_SESSION["flash_error"] = "Gagal memasukkan barang ke daftar penanganan: " . $e->getMessage();
        }

    // EDIT BARANG
    } elseif ($action === "edit") {

        $namaBarang = trim($_POST["nama_barang"] ?? "");
        $kategori = trim($_POST["kategori"] ?? "");
        $lokasi = trim($_POST["lokasi"] ?? "");
        $tanggalDitemukan = !empty($_POST["tanggal_ditemukan"])
            ? $_POST["tanggal_ditemukan"]
            : null;
        $deskripsi = trim($_POST["deskripsi"] ?? "");

        if ($namaBarang === "" || $kategori === "") {
            die("Nama barang dan kategori wajib diisi.");
        }

        // Ambil foto lama
        $stmtFoto = $conn->prepare(
            "SELECT foto
             FROM barang_temuan
             WHERE id = :id
             AND deleted_at IS NULL"
        );

        $stmtFoto->execute([
            ":id" => $id
        ]);

        $barangLama = $stmtFoto->fetch(PDO::FETCH_ASSOC);

        if (!$barangLama) {
            die("Barang tidak ditemukan.");
        }

        $foto = $barangLama["foto"];

        // Periksa apakah admin mengunggah foto baru
        if (
            isset($_FILES["foto"]) &&
            $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                die("Upload foto gagal.");
            }

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $mimeType = mime_content_type($_FILES["foto"]["tmp_name"]);

            if (!isset($allowedTypes[$mimeType])) {
                die("Format foto harus JPG, PNG, atau WEBP.");
            }

            if ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
                die("Ukuran foto maksimal 2 MB.");
            }

            // Buat nama file baru
            $namaFile = "barang_" . $id . "_" . time() . "." . $allowedTypes[$mimeType];

            $folderUpload = "../../uploads/barang/";

            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0755, true);
            }

            // Simpan foto baru
            if (!move_uploaded_file(
                $_FILES["foto"]["tmp_name"],
                $folderUpload . $namaFile
            )) {
                die("Gagal menyimpan foto.");
            }

            $foto = "uploads/barang/" . $namaFile;
        }

        // Update data barang
        $query = "UPDATE barang_temuan
                  SET nama_barang = :nama_barang,
                      kategori = :kategori,
                      lokasi = :lokasi,
                      tanggal_ditemukan = :tanggal_ditemukan,
                      deskripsi = :deskripsi,
                      foto = :foto,
                      updated_by = :updated_by
                  WHERE id = :id
                  AND deleted_at IS NULL";

        $stmt = $conn->prepare($query);

        $stmt->execute([
            ":nama_barang" => $namaBarang,
            ":kategori" => $kategori,
            ":lokasi" => $lokasi,
            ":tanggal_ditemukan" => $tanggalDitemukan,
            ":deskripsi" => $deskripsi,
            ":foto" => $foto,
            ":updated_by" => $adminId,
            ":id" => $id
        ]);

    } else {

        die("Aksi tidak valid.");

    }

    header("Location: ../barang-temuan.php");
    exit;

} catch (PDOException $e) {

    die("Terjadi kesalahan: " . $e->getMessage());

}