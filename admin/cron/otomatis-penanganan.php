<?php

date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Akses ditolak.");
}

require_once __DIR__ . '/../config/koneksi.php';

$pdo = $conn;

try {
    $pdo->beginTransaction();

    // Membuat data penanganan otomatis untuk barang yang sudah 2 bulan
    $stmt = $pdo->prepare("
        INSERT INTO penanganan_barang (
            barang_id,
            status,
            created_at,
            updated_at
        )
        SELECT
            b.id,
            'menunggu',
            NOW(),
            NOW()
        FROM barang_temuan b
        WHERE b.status = 'tersedia'
          AND b.deleted_at IS NULL
          AND b.tanggal_ditemukan IS NOT NULL
          AND b.tanggal_ditemukan <= DATE_SUB(CURDATE(), INTERVAL 2 MONTH)
          AND NOT EXISTS (
              SELECT 1
              FROM penanganan_barang pb
              WHERE pb.barang_id = b.id
          )
    ");

    $stmt->execute();
    $jumlahBaru = $stmt->rowCount();

    // Mengubah status barang menjadi dalam_penanganan
    $stmt = $pdo->prepare("
        UPDATE barang_temuan b
        INNER JOIN penanganan_barang pb
            ON pb.barang_id = b.id
        SET
            b.status = 'dalam_penanganan',
            b.updated_at = NOW()
        WHERE b.status = 'tersedia'
          AND b.deleted_at IS NULL
          AND pb.deleted_at IS NULL
          AND b.tanggal_ditemukan <= DATE_SUB(CURDATE(), INTERVAL 2 MONTH)
    ");

    $stmt->execute();
    $jumlahDiperbarui = $stmt->rowCount();

    $pdo->commit();

    echo "Proses otomatis berhasil.\n";
    echo "Data penanganan baru: $jumlahBaru\n";
    echo "Status barang diperbarui: $jumlahDiperbarui\n";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Terjadi kesalahan: " . $e->getMessage() . "\n";
    exit(1);
}