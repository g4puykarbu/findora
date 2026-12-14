<?php

require_once "../../config/koneksi.php";
require_once "../../auth/cek-login.php";
require_once "../../config/user.php";

// Pastikan hanya admin yang bisa mengakses
if ($role !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Ambil ID admin dari data pengguna
$adminId = (int) $currentUser["id"];

// Pastikan request menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../barang-temuan.php");
    exit;
}

// Ambil data dari form
$id = $_POST["id"] ?? null;
$action = $_POST["action"] ?? null;
$alasan = trim($_POST["alasan"] ?? "");

// Validasi ID
if (!$id || !ctype_digit((string) $id)) {
    header("Location: ../barang-temuan.php?tab=tab-request");
    exit;
}

// Validasi aksi
if (!in_array($action, ["agree", "disagree"], true)) {
    header("Location: ../barang-temuan.php?tab=tab-request");
    exit;
}

// Alasan wajib diisi jika request ditolak
if ($action === "disagree" && $alasan === "") {
    header("Location: ../barang-temuan.php?tab=tab-request");
    exit;
}

try {
    $conn->beginTransaction();

    // Ambil informasi barang dan pemilik request
    $queryBarang = "
        SELECT id, user_id, nama_barang
        FROM barang_temuan
        WHERE id = :id
          AND status = 'menunggu'
          AND deleted_at IS NULL
        FOR UPDATE
    ";

    $stmtBarang = $conn->prepare($queryBarang);
    $stmtBarang->execute(["id" => $id]);

    $barang = $stmtBarang->fetch(PDO::FETCH_ASSOC);

    if (!$barang) {
        throw new Exception("Request barang tidak ditemukan atau sudah diproses.");
    }

    $namaBarang = $barang["nama_barang"];
    $pemilikId = $barang["user_id"];

    // Jika admin menyetujui request
    if ($action === "agree") {

        $query = "
            UPDATE barang_temuan
            SET status = 'tersedia',
                tersedia_sejak = NOW(),
                updated_by = :updated_by
            WHERE id = :id
              AND status = 'menunggu'
              AND deleted_at IS NULL
        ";

        $stmt = $conn->prepare($query);
        $stmt->execute([
            "updated_by" => $adminId,
            "id" => $id
        ]);

        $judul = "Request Barang Disetujui";

        $pesan = "Laporan barang temuan berupa " . $namaBarang .
                 " telah disetujui oleh admin dan berhasil dipublikasikan.";

        $tipe = "request_disetujui";

    // Jika admin menolak request
    } elseif ($action === "disagree") {

        $query = "
            UPDATE barang_temuan
            SET deleted_at = NOW(),
                deleted_by = :deleted_by
            WHERE id = :id
              AND status = 'menunggu'
              AND deleted_at IS NULL
        ";

        $stmt = $conn->prepare($query);
        $stmt->execute([
            "deleted_by" => $adminId,
            "id" => $id
        ]);

        $judul = "Request Barang Ditolak";

        $pesan = "Maaf, laporan barang temuan berupa " . $namaBarang .
                 " belum dapat disetujui oleh admin. Alasan penolakan: " .
                 $alasan;

        $tipe = "request_ditolak";
    }

    // Simpan notifikasi untuk pengguna yang mengajukan barang
    $queryNotifikasi = "
        INSERT INTO notifications
            (user_id, title, message, type, created_by)
        VALUES
            (:user_id, :title, :message, :type, :created_by)
    ";

    $stmtNotifikasi = $conn->prepare($queryNotifikasi);

    $stmtNotifikasi->execute([
        "user_id" => $pemilikId,
        "title" => $judul,
        "message" => $pesan,
        "type" => $tipe,
        "created_by" => $adminId
    ]);

    $conn->commit();

    header("Location: ../barang-temuan.php?tab=tab-request");
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Terjadi kesalahan: " . $e->getMessage());
}
?>