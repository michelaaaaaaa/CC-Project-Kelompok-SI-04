<?php
require 'config.php';
cek_admin_akun();
$roleAktif = $_SESSION['role_pegawai'];
$where = $roleAktif === 'admin' ? "WHERE role='pegawai'" : "";
$rows = mysqli_query($conn, "SELECT id_pegawai,nama_pegawai,username,no_hp,role,status_akun FROM pegawai $where ORDER BY FIELD(role,'super_admin','admin','pegawai'), nama_pegawai");
include 'templates/header.php';
?>
<?php if(isset($_GET['info']) && $_GET['info']==='limit'): ?><div class="alert alert-warning">Batas 10 akun pegawai aktif sudah tercapai. Nonaktifkan akun lain sebelum mengaktifkan akun ini.</div><?php endif; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div><h1 class="admin-title mb-1"><?= $roleAktif==='super_admin'?'Kelola Akun':'Kelola Akun Pegawai' ?></h1><p class="text-muted mb-0"><?= $roleAktif==='super_admin'?'Super Admin memiliki kendali pengelolaan akun dan peran pegawai.':'Admin dapat mengelola akun Pegawai, tetapi tidak dapat mengubah akun Admin atau Super Admin.' ?></p></div>
  <a href="pegawai_form.php" class="btn btn-primary">+ Tambah Akun</a>
</div>
<div class="card-soft p-3 table-responsive">
<table class="table table-hover align-middle mb-0">
<thead><tr><th>Nama</th><th>Username</th><th>No. HP</th><th>Peran</th><th>Status Akun</th><th>Aksi</th></tr></thead>
<tbody>
<?php while($a=mysqli_fetch_assoc($rows)): ?>
<tr>
<td><?=htmlspecialchars($a['nama_pegawai'])?></td><td><?=htmlspecialchars($a['username'])?></td><td><?=htmlspecialchars($a['no_hp']??'-')?></td>
<td><span class="badge text-bg-light"><?= $a['role']==='super_admin'?'Super Admin':($a['role']==='admin'?'Admin':'Pegawai') ?></span></td>
<td><?= badge_status($a['status_akun']) ?></td>
<td><div class="row-actions">
<?php if($roleAktif==='super_admin' || $a['role']==='pegawai'): ?>
<a class="btn btn-sm btn-outline-secondary" href="pegawai_form.php?id=<?=$a['id_pegawai']?>">Edit</a>
<?php if((int)$a['id_pegawai']!==(int)$_SESSION['id_pegawai']): ?>
<form method="post" action="pegawai_delete.php" onsubmit="return confirm('<?= $a['status_akun']==='aktif'?'Nonaktifkan':'Aktifkan' ?> akun ini?')">
<input type="hidden" name="id" value="<?=$a['id_pegawai']?>"><input type="hidden" name="aksi" value="<?=$a['status_akun']==='aktif'?'nonaktif':'aktif'?>">
<button class="btn btn-sm <?= $a['status_akun']==='aktif'?'btn-outline-danger':'btn-outline-success' ?>" type="submit"><?=$a['status_akun']==='aktif'?'Nonaktifkan':'Aktifkan'?></button>
</form>
<?php endif; endif; ?>
</div></td>
</tr>
<?php endwhile; ?>
</tbody></table></div>
<?php include 'templates/footer.php'; ?>
