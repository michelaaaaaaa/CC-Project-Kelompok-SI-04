<?php
require 'config.php';
cek_admin_akun();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Metode tidak diizinkan.');}
$id=(int)($_POST['id']??0);
$aksi=($_POST['aksi']??'')==='aktif'?'aktif':'nonaktif';
if(!$id || $id===(int)$_SESSION['id_pegawai']){header('Location:pegawai_list.php'.($limitReached?'?info=limit':''));exit;}
$q=mysqli_query($conn,"SELECT role FROM pegawai WHERE id_pegawai=$id LIMIT 1");
$row=$q?mysqli_fetch_assoc($q):null;
$limitReached=false;
if($row && ($_SESSION['role_pegawai']==='super_admin' || $row['role']==='pegawai')){
 $boleh=true;
 if($aksi==='aktif'){
  $cnt=mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM pegawai WHERE status_akun='aktif'"));
  if((int)($cnt['n']??0)>=10) {$boleh=false;$limitReached=true;}
 }
 if($boleh) mysqli_query($conn,"UPDATE pegawai SET status_akun='$aksi' WHERE id_pegawai=$id");
}
header('Location:pegawai_list.php'.($limitReached?'?info=limit':''));exit;
