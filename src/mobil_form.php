<?php
require 'config.php'; cek_login();
$id=(int)($_GET['id']??0); $edit=$id>0; $error='';
$mobil=['merk'=>'','tipe'=>'','plat_nomor'=>'','tahun'=>date('Y'),'warna'=>'','harga_sewa'=>'','status'=>'tersedia','foto_mobil'=>null];
if($edit){$r=mysqli_query($conn,"SELECT * FROM mobil WHERE id_mobil=$id");if(!$r||!mysqli_num_rows($r)){http_response_code(404);die('Mobil tidak ditemukan.');}$mobil=mysqli_fetch_assoc($r);}
if(isset($_POST['simpan'])){
 $merk=trim($_POST['merk']??'');$tipe=trim($_POST['tipe']??'');$plat=strtoupper(trim($_POST['plat_nomor']??''));$tahun=(int)($_POST['tahun']??0);$warna=trim($_POST['warna']??'');$hargaRaw=preg_replace('/[^0-9]/', '', (string)($_POST['harga_sewa']??''));$harga=(float)$hargaRaw;$status=$_POST['status']??'tersedia';
 if(!$merk||!$tipe||!$plat||!$warna||$tahun<1990||$tahun>(int)date('Y')+1||$harga<=0||!in_array($status,['tersedia','disewa','perawatan'])) $error='Periksa kembali seluruh data mobil.';
 $newPhoto=null; if(!$error && isset($_FILES['foto_mobil'])) $newPhoto=simpan_foto_mobil($_FILES['foto_mobil'],$error);
 if(!$error){$vals=array_map(fn($v)=>mysqli_real_escape_string($conn,(string)$v),[$merk,$tipe,$plat,$warna]);[$merkE,$tipeE,$platE,$warnaE]=$vals;
  if($edit){$photoSql=$newPhoto?", foto_mobil='".mysqli_real_escape_string($conn,$newPhoto)."'":'';$sql="UPDATE mobil SET merk='$merkE',tipe='$tipeE',plat_nomor='$platE',tahun=$tahun,warna='$warnaE',harga_sewa=$harga,status='".mysqli_real_escape_string($conn,$status)."'$photoSql WHERE id_mobil=$id";}
  else {$photoSql=$newPhoto?"'".mysqli_real_escape_string($conn,$newPhoto)."'":'NULL';$sql="INSERT INTO mobil(merk,tipe,plat_nomor,tahun,warna,harga_sewa,status,foto_mobil) VALUES('$merkE','$tipeE','$platE',$tahun,'$warnaE',$harga,'".mysqli_real_escape_string($conn,$status)."',$photoSql)";}
  if(mysqli_query($conn,$sql)){if($newPhoto&&$edit&&$mobil['foto_mobil'])hapus_foto_mobil($mobil['foto_mobil']);header('Location:mobil_list.php');exit;}else{if($newPhoto)hapus_foto_mobil($newPhoto);$error='Data gagal disimpan. Periksa kemungkinan plat nomor sudah digunakan.';}
 }
}
include 'templates/header.php'; ?>
<div class="mb-4"><div class="text-muted small">ARMADA / DATA MOBIL</div><h1 class="admin-title"><?= $edit?'Edit':'Tambah' ?> Mobil</h1><p class="text-muted">Lengkapi informasi kendaraan dan foto unit.</p></div>
<div class="card-soft p-4"><form method="post" enctype="multipart/form-data" class="row g-3">
<?php if($error):?><div class="col-12"><div class="alert alert-danger mb-0"><?=htmlspecialchars($error)?></div></div><?php endif;?>
<div class="col-md-6"><label class="form-label">Merk</label><input required name="merk" class="form-control" value="<?=htmlspecialchars($mobil['merk'])?>"></div><div class="col-md-6"><label class="form-label">Tipe</label><input required name="tipe" class="form-control" value="<?=htmlspecialchars($mobil['tipe'])?>"></div>
<div class="col-md-6"><label class="form-label">Plat Nomor</label><input required name="plat_nomor" class="form-control" value="<?=htmlspecialchars($mobil['plat_nomor'])?>"></div><div class="col-md-3"><label class="form-label">Tahun</label><input required type="number" min="1990" max="<?=date('Y')+1?>" name="tahun" class="form-control" value="<?=htmlspecialchars($mobil['tahun'])?>"></div><div class="col-md-3"><label class="form-label">Warna</label><input required name="warna" class="form-control" value="<?=htmlspecialchars($mobil['warna'])?>"></div>
<div class="col-md-4"><label class="form-label">Harga sewa per hari (Rp)</label><input required type="text" inputmode="numeric" name="harga_sewa" class="form-control" placeholder="Contoh: 500000 atau Rp500,000" value="<?=htmlspecialchars(number_format((float)$mobil['harga_sewa'],0,',','.'))?>"></div><div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['tersedia','disewa','perawatan'] as $st):?><option value="<?=$st?>" <?=$mobil['status']===$st?'selected':''?>><?=ucfirst($st)?></option><?php endforeach;?></select></div>
<div class="col-md-4"><label class="form-label">Foto mobil (maks. 2 MB)</label><input type="file" name="foto_mobil" class="form-control" accept="image/jpeg,image/png,image/webp" id="fotoInput"><small class="text-muted">JPG, PNG, WEBP</small></div>
<div class="col-12"><img id="fotoPreview" class="rounded-4 border" style="width:min(100%,420px);height:220px;object-fit:cover;<?=empty($mobil['foto_mobil'])?'display:none;':''?>" src="<?=!empty($mobil['foto_mobil'])?htmlspecialchars(foto_mobil_final($mobil)):''?>" alt="Preview foto mobil"></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary" name="simpan">Simpan Mobil</button><a href="mobil_list.php" class="btn btn-outline-secondary">Batal</a></div></form></div>
<script>document.getElementById('fotoInput').addEventListener('change',e=>{const f=e.target.files[0],p=document.getElementById('fotoPreview');if(f){p.src=URL.createObjectURL(f);p.style.display='block';}});</script>
<?php include 'templates/footer.php'; ?>