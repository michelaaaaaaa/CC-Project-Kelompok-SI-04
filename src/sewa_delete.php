<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$info = 'dihapus';
if ($id > 0) {
    $r = mysqli_query($conn, "SELECT id_mobil, status_sewa FROM sewa WHERE id_sewa=$id");
    $sw = $r ? mysqli_fetch_assoc($r) : null;
    $q = mysqli_query($conn, "SELECT (SELECT COUNT(*) FROM pembayaran WHERE id_sewa=$id) + (SELECT COUNT(*) FROM pengembalian WHERE id_sewa=$id) AS n");
    $punyaCatatan = (int)(mysqli_fetch_assoc($q)['n'] ?? 0);
    if ($punyaCatatan > 0) {
        $info = 'terpakai';
    } elseif ($sw && mysqli_query($conn, "DELETE FROM sewa WHERE id_sewa=$id")) {
        if ($sw['status_sewa'] === 'berjalan') {
            mysqli_query($conn, "UPDATE mobil SET status='tersedia' WHERE id_mobil=".(int)$sw['id_mobil']." AND status='disewa'");
        }
    }
}
header("Location: sewa_list.php?info=$info");
exit;
