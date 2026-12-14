<?php

require_once "../../config/koneksi.php";
require_once "../../auth/cek-login.php";
require_once "../../config/user.php";

// Hanya admin yang bisa mengakses API.
if (($role ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak.'
    ]);

    exit;
}

// Format respons JSON.
header('Content-Type: application/json; charset=utf-8');

try {

    // ==========================================
    // 1. STATUS BARANG TEMUAN
    // ==========================================

    $statusBarang = [
        'menunggu' => 0,
        'tersedia' => 0,
        'diklaim' => 0,
        'barang_ditangani' => 0
    ];

    // Menghitung status barang yang belum ditangani.
    $queryStatusBarang = $conn->query("
        SELECT bt.status, COUNT(*) AS total
        FROM barang_temuan bt
        WHERE bt.deleted_at IS NULL
        AND NOT EXISTS (
            SELECT 1
            FROM penanganan_barang pb
            WHERE pb.barang_id = bt.id
            AND pb.deleted_at IS NULL
        )
        GROUP BY bt.status
    ");

    foreach ($queryStatusBarang->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['status'], $statusBarang)) {
            $statusBarang[$row['status']] = (int) $row['total'];
        }
    }

    // Menghitung barang yang sudah memiliki data penanganan.
    $queryBarangDitangani = $conn->query("
        SELECT COUNT(DISTINCT pb.barang_id) AS total
        FROM penanganan_barang pb
        INNER JOIN barang_temuan bt ON pb.barang_id = bt.id
        WHERE pb.deleted_at IS NULL
        AND bt.deleted_at IS NULL
    ");

    $statusBarang['barang_ditangani'] = (int) $queryBarangDitangani->fetchColumn();

    // ==========================================
    // 2. STATUS LAPORAN FASILITAS
    // ==========================================

    $statusFasilitas = [
        'menunggu' => 0,
        'diterima' => 0,
        'proses' => 0,
        'selesai' => 0,
        'ditolak' => 0
    ];

    $queryStatusFasilitas = $conn->query("
        SELECT status, COUNT(*) AS total
        FROM laporan_fasilitas
        WHERE deleted_at IS NULL
        GROUP BY status
    ");

    foreach ($queryStatusFasilitas->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['status'], $statusFasilitas)) {
            $statusFasilitas[$row['status']] = (int) $row['total'];
        }
    }

    // ==========================================
    // HASIL AKHIR JSON
    // ==========================================

    echo json_encode([

        'success' => true,

        'status_barang' => [
            'labels' => [
                'Menunggu',
                'Tersedia',
                'Diklaim',
                'Barang Ditangani'
            ],
            'data' => array_values($statusBarang)
        ],

        'status_fasilitas' => [
            'labels' => [
                'Menunggu',
                'Diterima',
                'Proses',
                'Selesai',
                'Ditolak'
            ],
            'data' => array_values($statusFasilitas)
        ]

    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    error_log("API Statistik Findora: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data statistik.'
    ]);

}
