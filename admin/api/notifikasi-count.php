<?php

require_once "../../config/koneksi.php";
require_once "../../auth/cek-login.php";
require_once "../../config/user.php";

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($role ?? '') !== 'admin') {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'count' => 0
    ]);

    exit;
}

$adminId = $id;

try {

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = :user_id
        AND is_read = 0
        AND deleted_at IS NULL
    ");

    $stmt->execute([
        'user_id' => $adminId
    ]);

    $count = (int) $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'count' => $count
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'count' => 0,
        'message' => 'Gagal mengambil jumlah notifikasi.'
    ]);

}