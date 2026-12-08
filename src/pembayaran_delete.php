<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT bukti_transfer FROM pembayaran WHERE id_bayar=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $del = mysqli_prepare($conn, "DELETE FROM pembayaran WHERE id_bayar=?");
    mysqli_stmt_bind_param($del, 'i', $id);
    if (mysqli_stmt_execute($del) && $row) {
        hapus_bukti($row['bukti_transfer']);
    }
}
header('Location: pembayaran_list.php');
exit;
