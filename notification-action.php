<?php

require_once "config/koneksi.php";
require_once "auth/cek-login.php";
require_once "config/user.php";

header("Content-Type: application/json");

$userId = $_SESSION["user_id"];
$action = $_POST["action"] ?? "";
$ids = $_POST["ids"] ?? [];

if (!is_array($ids)) {
    echo json_encode(["success" => false]);
    exit;
}

$ids = array_values(array_unique(array_filter(
    array_map("intval", $ids),
    fn($id) => $id > 0
)));

if (empty($ids)) {
    echo json_encode(["success" => false]);
    exit;
}

$placeholders = implode(",", array_fill(0, count($ids), "?"));

if ($action === "mark_read") {
    $sql = "
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
        AND id IN ($placeholders)
        AND deleted_at IS NULL
    ";
} elseif ($action === "delete") {
    $sql = "
        UPDATE notifications
        SET deleted_at = NOW()
        WHERE user_id = ?
        AND id IN ($placeholders)
        AND deleted_at IS NULL
    ";
} else {
    echo json_encode(["success" => false]);
    exit;
}

$stmt = $conn->prepare($sql);
$stmt->execute(array_merge([$userId], $ids));

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
    AND deleted_at IS NULL
");

$stmt->execute([$userId]);

$unreadCount = (int) $stmt->fetchColumn();

echo json_encode([
    "success" => true,
    "unreadCount" => $unreadCount
]);