<?php
require 'config.php';
cek_admin_akun();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Metode tidak diizinkan.');}
$id=(int)($_POST['id']??0);
$aksi=($_POST['aksi']??'')==='aktif'?'aktif':'nonaktif';
$gagal=false;
if($id>0 && $aksi==='nonaktif'){
    mysqli_query($conn,"UPDATE pelanggan SET status_akun='nonaktif' WHERE id_pelanggan=$id");
} elseif($id>0) {
    $q=mysqli_query($conn,"SELECT email,password FROM pelanggan WHERE id_pelanggan=$id LIMIT 1");
    $p=$q?mysqli_fetch_assoc($q):null;
    $cnt=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS n FROM pelanggan WHERE status_akun='aktif'"));
    if($p && !empty($p['email']) && !empty($p['password']) && (int)($cnt['n']??0)<50){
        mysqli_query($conn,"UPDATE pelanggan SET status_akun='aktif' WHERE id_pelanggan=$id");
    } else {
        $gagal=true;
    }
}
header('Location: pelanggan_list.php'.($gagal?'?info=1':''));
exit;
