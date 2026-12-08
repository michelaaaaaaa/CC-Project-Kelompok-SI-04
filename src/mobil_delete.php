<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$info = 'dihapus';
if ($id > 0) {
    $q = mysqli_query($conn, "SELECT (SELECT COUNT(*) FROM sewa WHERE id_mobil=$id) + (SELECT COUNT(*) FROM booking_request WHERE id_mobil=$id) AS n");
    $dipakai = (int)(mysqli_fetch_assoc($q)['n'] ?? 0);
    if ($dipakai > 0) {
        $info = 'terpakai'; // punya riwayat: jangan dihapus agar data transaksi tetap utuh
    } else {
        $r = mysqli_query($conn, "SELECT foto_mobil FROM mobil WHERE id_mobil=$id");
        $row = $r ? mysqli_fetch_assoc($r) : null;
        if (mysqli_query($conn, "DELETE FROM mobil WHERE id_mobil=$id") && $row) {
            hapus_foto_mobil($row['foto_mobil']);
        }
    }
}
header("Location: mobil_list.php?info=$info");
exit;
