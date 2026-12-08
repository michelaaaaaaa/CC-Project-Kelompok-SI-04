<?php
require 'config.php';
cek_admin_akun();
$actor=$_SESSION['role_pegawai'];
$id=(int)($_GET['id']??0);
$row=['nama_pegawai'=>'','username'=>'','no_hp'=>'','role'=>'pegawai','status_akun'=>'aktif'];
if($id){
 $r=mysqli_query($conn,"SELECT * FROM pegawai WHERE id_pegawai=$id LIMIT 1");
 if(!$r||!mysqli_num_rows($r)) exit('Akun tidak ditemukan.');
 $row=mysqli_fetch_assoc($r);
 if($actor==='admin' && $row['role']!=='pegawai'){http_response_code(403);exit('Admin hanya boleh mengelola akun Pegawai.');}
}
$err='';
if(isset($_POST['simpan'])){
 $nama=mysqli_real_escape_string($conn,trim($_POST['nama']??''));
 $user=mysqli_real_escape_string($conn,trim($_POST['username']??''));
 $hp=mysqli_real_escape_string($conn,trim($_POST['no_hp']??''));
 $pw=$_POST['password']??'';
 $role=($id && ($row['role']??'')==='super_admin') ? 'super_admin' : ($actor==='super_admin' ? (in_array($_POST['role']??'', ['admin','pegawai'],true)?$_POST['role']:'pegawai') : 'pegawai');
 $status=($id && $id===(int)$_SESSION['id_pegawai'])?'aktif':(($_POST['status_akun']??'aktif')==='nonaktif'?'nonaktif':'aktif');
 if(!$nama||!$user||(!$id&&$pw==='')) $err='Nama, username, dan kata sandi wajib diisi.';
 elseif($pw!==''&&strlen($pw)<8) $err='Kata sandi minimal 8 karakter.';
 else {
  if($status==='aktif' && (!$id || ($row['status_akun']??'')!=='aktif')) {
   $active=mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM pegawai WHERE status_akun='aktif'"));
   if((int)($active['n']??0)>=10) $err='Batas 10 akun pegawai aktif sudah tercapai.';
  }
  if(!$err) {
  if($id){
   $set="nama_pegawai='$nama',username='$user',no_hp='$hp',status_akun='$status'";
   if($actor==='super_admin') $set.=",role='$role'";
   if($pw!=='') $set.=",password='".password_hash($pw,PASSWORD_DEFAULT)."'";
   $sql="UPDATE pegawai SET $set WHERE id_pegawai=$id";
  } else {
   $sql="INSERT INTO pegawai(nama_pegawai,username,no_hp,role,status_akun,password) VALUES('$nama','$user','$hp','$role','$status','".password_hash($pw,PASSWORD_DEFAULT)."')";
  }
  if(mysqli_query($conn,$sql)){header('Location:pegawai_list.php');exit;}
  $err='Gagal menyimpan. Pastikan username belum digunakan.';
  }
 }
}
include 'templates/header.php';
?>
<h1 class="admin-title"><?=$id?'Edit':'Tambah'?> Akun Pegawai</h1>
<?php if($err):?><div class="alert alert-danger"><?=htmlspecialchars($err)?></div><?php endif;?>
<div class="card-soft p-4 mt-3"><form method="post" class="row g-3">
<div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="nama" required value="<?=htmlspecialchars($row['nama_pegawai'])?>"></div>
<div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" required value="<?=htmlspecialchars($row['username'])?>"></div>
<div class="col-md-6"><label class="form-label">Nomor HP</label><input class="form-control" name="no_hp" value="<?=htmlspecialchars($row['no_hp']??'')?>"></div>
<?php if($actor==='super_admin' && $row['role']!=='super_admin'):?><div class="col-md-6"><label class="form-label">Peran</label><select class="form-select" name="role"><option value="pegawai" <?=$row['role']==='pegawai'?'selected':''?>>Pegawai</option><option value="admin" <?=$row['role']==='admin'?'selected':''?>>Admin</option></select><small class="text-muted">Akun Super Admin tidak dapat dibuat atau diubah melalui formulir ini.</small></div><?php elseif($row['role']==='super_admin'):?><div class="col-md-6"><label class="form-label">Peran</label><input class="form-control" value="Super Admin" disabled></div><?php endif;?>
<div class="col-md-6"><label class="form-label">Status Akun</label><select class="form-select" name="status_akun"><option value="aktif" <?=$row['status_akun']==='aktif'?'selected':''?>>Aktif — boleh login</option><option value="nonaktif" <?=$row['status_akun']==='nonaktif'?'selected':''?>>Nonaktif — tidak boleh login</option></select></div>
<div class="col-12"><label class="form-label">Kata sandi <?=$id?'(kosongkan jika tidak diubah)':''?></label><input class="form-control" type="password" name="password" <?=$id?'':'required'?>></div>
<div class="col-12"><button class="btn btn-primary" name="simpan">Simpan</button> <a class="btn btn-light border" href="pegawai_list.php">Batal</a></div>
</form></div><?php include 'templates/footer.php';?>
