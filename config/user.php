<?php

// Pastikan data user tersedia
if (!isset($currentUser) || !is_array($currentUser)) {
    http_response_code(500);
    exit("Data pengguna tidak tersedia.");
}

// Mapping data user
$id      = (int) $currentUser["id"];
$nama    = $currentUser["nama"];
$nim     = $currentUser["nim"];
$email   = $currentUser["email"];
$status  = $currentUser["status"];
$role    = $currentUser["role"];
$foto    = $currentUser["foto"] ?? "";

// =========================
// VALIDASI FOTO PROFIL
// =========================
$fotoPath = "";
$fotoAda  = false;

if (!empty($foto)) {
    $fotoPath = dirname(__DIR__) . "/" . $foto;
    $fotoAda  = file_exists($fotoPath);
}

// Data khusus tampilan topbar admin
$namaAdmin = $nama ?? "Administrator";
$fotoAdmin = $foto ?? "";
$roleAdmin = "Administrator";