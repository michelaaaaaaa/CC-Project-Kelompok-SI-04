<?php 
require 'config.php';
cek_login();
include 'templates/header.php';
/*filter*/
$q      = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'semua';
if (!in_array($status, ['semua','tersedia','disewa','perawatan'], true)) $status = 'semua';
$limit  = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
if (!in_array($limit, [0, 10, 25, 50, 100], true)) $limit = 0;

$whereParts = [];

if ($q !== '') {
    $q_esc = mysqli_real_escape_string($conn, $q);
    $whereParts[] = "(merk LIKE '%$q_esc%' 
                  OR tipe LIKE '%$q_esc%' 
                  OR plat_nomor LIKE '%$q_esc%' 
                  OR warna LIKE '%$q_esc%')";
}

if ($status !== 'semua') {
    $status_esc = mysqli_real_escape_string($conn, $status);
    $whereParts[] = "status = '$status_esc'";
}

$where = '';
if (!empty($whereParts)) {
    $where = 'WHERE ' . implode(' AND ', $whereParts);
}

/* query data mobil*/
$sql  = "SELECT * FROM mobil $where ORDER BY id_mobil ASC" . ($limit > 0 ? " LIMIT $limit" : "");
$data = mysqli_query($conn, $sql);
?>

<?php if(isset($_GET['info'])): ?>
  <?php if($_GET['info']==='terpakai'): ?><div class="alert alert-warning">Mobil tidak dapat dihapus karena sudah memiliki riwayat sewa atau permintaan online. Ubah statusnya menjadi Perawatan jika tidak ingin dipakai lagi.</div>
  <?php elseif($_GET['info']==='dihapus'): ?><div class="alert alert-success">Data mobil berhasil dihapus.</div><?php endif; ?>
<?php endif; ?>
<div class="page-head">
  <h1 class="admin-title">Data Mobil</h1>
  <a href="mobil_form.php" class="btn btn-pink">+ Tambah Mobil</a>
</div>

<form class="admin-toolbar" method="get">
  <div class="at-filters">
    <select name="limit" class="form-select" aria-label="Jumlah data" onchange="this.form.submit()"><option value="0" <?= $limit==0?'selected':'' ?>>Semua data</option><option value="10" <?= $limit==10?'selected':'' ?>>10 data</option><option value="25" <?= $limit==25?'selected':'' ?>>25 data</option><option value="50" <?= $limit==50?'selected':'' ?>>50 data</option><option value="100" <?= $limit==100?'selected':'' ?>>100 data</option></select>
    <select name="status" class="form-select" aria-label="Status mobil" onchange="this.form.submit()"><option value="semua" <?=$status==='semua'?'selected':''?>>Semua status</option><option value="tersedia" <?=$status==='tersedia'?'selected':''?>>Tersedia</option><option value="disewa" <?=$status==='disewa'?'selected':''?>>Disewa</option><option value="perawatan" <?=$status==='perawatan'?'selected':''?>>Perawatan</option></select>
    <a class="btn btn-light border" href="mobil_list.php">Reset</a>
  </div>
  <div class="at-search"><input type="search" class="form-control" name="q" placeholder="Cari merk / tipe / plat..." value="<?= htmlspecialchars($q) ?>"><button class="btn btn-primary" type="submit">Cari</button></div>
</form>

<div class="card card-soft">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>ID</th>
          <th>Foto</th>
          <th>Merk</th>
          <th>Tipe</th>
          <th>Plat</th>
          <th>Tahun</th>
          <th>Warna</th>
          <th>Harga/Hari</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php while($m = mysqli_fetch_assoc($data)): ?>
    <tr> 
          <td><?= $m['id_mobil'] ?></td>
          <td><img src="<?= htmlspecialchars(foto_mobil_final($m)) ?>" alt="Foto mobil" style="width:76px;height:48px;object-fit:cover;border-radius:8px"></td>
          <td><?= htmlspecialchars($m['merk']) ?></td>
          <td><?= htmlspecialchars($m['tipe']) ?></td>
          <td><?= htmlspecialchars($m['plat_nomor']) ?></td>
          <td><?= $m['tahun'] ?></td>
          <td><?= htmlspecialchars($m['warna']) ?></td>
          <td class="nw">Rp <?= number_format($m['harga_sewa'], 0, ',', '.') ?></td>
         <td><?= badge_status($m['status']) ?></td>
          <td><div class="row-actions">
            <a class="btn btn-sm btn-outline-secondary"
               href="mobil_form.php?id=<?= $m['id_mobil'] ?>">Edit</a>
            <a class="btn btn-sm btn-outline-danger"
               onclick="return confirm('Hapus mobil ini?')"
               href="mobil_delete.php?id=<?= $m['id_mobil'] ?>">Hapus</a>
          </div></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
