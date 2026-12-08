<?php
require 'config.php';
$q=trim($_GET['q']??'');
$safe=mysqli_real_escape_string($conn,$q);
$sql="SELECT * FROM mobil WHERE status='tersedia'".($q!==""?" AND (merk LIKE '%$safe%' OR tipe LIKE '%$safe%')":"")." ORDER BY merk,tipe";
$cars=mysqli_query($conn,$sql);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Katalog | AUTORA</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?=css_href()?>" rel="stylesheet"><link rel="icon" type="image/png" href="assets/img/autora-symbol.png"></head><body>
<?php include 'templates/public_nav.php';?>
<main class="container py-5"><div class="eyebrow">Katalog kendaraan</div><h1 class="section-heading mt-2">Pilih kendaraan perjalanan Anda</h1><p class="text-muted">Lihat unit yang tersedia dan ajukan penyewaan sesuai kebutuhan.</p>
<?php if(isset($_GET['booking'])&&$_GET['booking']==='success'):?><div class="alert alert-success">Pengajuan berhasil dikirim. Pantau statusnya melalui dashboard pelanggan.</div><?php endif;?>
<form class="admin-toolbar my-4" method="get"><div class="at-search"><input class="form-control" name="q" value="<?=htmlspecialchars($q)?>" placeholder="Cari merek atau tipe mobil"><button class="btn btn-primary" type="submit">Cari</button><?php if($q!==''): ?><a class="btn btn-outline-secondary" href="catalog.php">Reset</a><?php endif; ?></div></form>
<div class="row g-4">
<?php if($cars && mysqli_num_rows($cars)>0): ?>
<?php while($m=mysqli_fetch_assoc($cars)): $name=$m['merk'].' '.$m['tipe']; ?>
<div class="col-md-4 col-lg-3"><a class="car-card d-block text-dark" href="mobil_detail.php?id=<?=$m['id_mobil']?>"><img class="car-image" src="<?=htmlspecialchars(foto_mobil_final($m))?>" alt="<?=htmlspecialchars($name)?>"><div class="car-body"><div class="d-flex justify-content-between"><span class="badge-soft">Tersedia</span><span class="car-meta"><?=htmlspecialchars($m['tahun'])?></span></div><div class="car-name mt-3"><?=htmlspecialchars($name)?></div><div class="car-meta mt-1"><?=htmlspecialchars($m['warna'])?> · <?=htmlspecialchars($m['plat_nomor'])?></div><div class="mt-3"><span class="price-main"><?=rupiah($m['harga_sewa'])?><small class="text-muted fw-normal"> /hari</small></span></div></div></a></div>
<?php endwhile; ?>
<?php else: ?><div class="col-12"><div class="empty-state"><h5>Mobil tidak ditemukan</h5><p class="text-muted">Coba kata kunci lain atau lihat seluruh katalog.</p></div></div><?php endif; ?>
</div></main>
<?php include 'templates/public_footer.php';?></body></html>
