<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT bukti_transfer FROM pembayaran WHERE id_bayar=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$nama = $row['bukti_transfer'] ?? '';
$path = UPLOAD_DIR . '/' . $nama;

if (!$nama || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nama) || !is_file($path)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
