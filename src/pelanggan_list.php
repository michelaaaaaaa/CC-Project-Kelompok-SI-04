<?php
require 'config.php';
cek_login();
$bolehKelolaAkun = in_array($_SESSION['role_pegawai'] ?? 'pegawai', ['super_admin','admin'], true);
include 'templates/header.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = '';
if ($q !== ''){
    $q_esc = mysqli_real_escape_string($conn, $q);
    $where = "WHERE nama_pelanggan LIKE '%$q_esc%' 
              OR no_hp LIKE '%$q_esc%' 
              OR no_ktp LIKE '%$q_esc%' 
              OR alamat LIKE '%$q_esc%'";
}
$sql = "SELECT * FROM pelanggan $where ORDER BY id_pelanggan DESC";
$data = mysqli_query($conn, $sql);
?>

<?php if(isset($_GET['info'])): ?><div class="alert alert-warning">Akun belum dapat diaktifkan. Pastikan email dan kata sandi sudah diisi, serta jumlah pelanggan aktif belum mencapai 60.</div><?php endif; ?>
<div class="page-head">
  <h1 class="admin-title">Data Pelanggan</h1>
  <?php if($bolehKelolaAkun): ?><a href="pelanggan_form.php" class="btn btn-pink">+ Tambah Pelanggan</a><?php endif; ?>
</div>

<form class="admin-toolbar" method="get">
  <div class="at-search"><input type="search" class="form-control" name="q" placeholder="Cari nama / no HP / KTP..." value="<?= htmlspecialchars($q) ?>"><button class="btn btn-primary" type="submit">Cari</button></div>
</form>

<div class="card card-soft">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama</th>
          <th>Email Login</th>
          <th>No HP</th>
          <th>No KTP</th>
          <th>Alamat</th>
          <th>Tgl Daftar</th>
          <th>Status Akun</th>
          <?php if($bolehKelolaAkun): ?><th>Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
      <?php $no=1; while($p=mysqli_fetch_assoc($data)): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($p['nama_pelanggan']) ?></td>
          <td><?= htmlspecialchars($p['email']??'-') ?></td>
          <td><?= htmlspecialchars($p['no_hp']) ?></td>
          <td><?= htmlspecialchars($p['no_ktp']) ?></td>
          <td><?= htmlspecialchars($p['alamat']) ?></td>
          <td class="nw"><?= tgl_id($p['created_at']) ?></td>
          <td><?= badge_status($p['status_akun']??'aktif') ?></td>
          <?php if($bolehKelolaAkun): ?><td><div class="row-actions">
            <a class="btn btn-sm btn-outline-secondary" href="pelanggan_form.php?id=<?= $p['id_pelanggan'] ?>">Edit</a>
            <form method="post" action="pelanggan_delete.php" onsubmit="return confirm('Ubah status akun pelanggan ini?')">
              <input type="hidden" name="id" value="<?= $p['id_pelanggan'] ?>">
              <input type="hidden" name="aksi" value="<?= ($p['status_akun']??'aktif')==='aktif'?'nonaktif':'aktif' ?>">
              <button class="btn btn-sm <?= ($p['status_akun']??'aktif')==='aktif'?'btn-outline-danger':'btn-outline-success' ?>"><?= ($p['status_akun']??'aktif')==='aktif'?'Nonaktifkan':'Aktifkan' ?></button>
            </form></div></td><?php endif; ?>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
