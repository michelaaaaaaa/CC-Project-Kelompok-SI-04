<?php
require 'config.php';
cek_login();
include 'templates/header.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'semua';
if (!in_array($status, ['semua','lunas','pending','belum_lunas'], true)) $status = 'semua';
$limit = 200; // batasi baris agar halaman tetap ringan

$sql = "SELECT b.*, p.nama_pelanggan, v.nama_pegawai AS validator
        FROM pembayaran b
        JOIN sewa s ON b.id_sewa=s.id_sewa
        JOIN pelanggan p ON s.id_pelanggan=p.id_pelanggan
        LEFT JOIN pegawai v ON b.divalidasi_oleh=v.id_pegawai";
$kond = []; $tipe = ''; $param = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $kond[] = "(p.nama_pelanggan LIKE ? OR b.metode_bayar LIKE ? OR b.status_bayar LIKE ?)";
    $tipe .= 'sss'; array_push($param, $like, $like, $like);
}
if ($status !== 'semua') { $kond[] = "b.status_bayar = ?"; $tipe .= 's'; $param[] = $status; }
if ($kond) $sql .= ' WHERE ' . implode(' AND ', $kond);
$sql .= " ORDER BY b.id_bayar DESC LIMIT $limit";
$stmt = mysqli_prepare($conn, $sql);
if ($param) mysqli_stmt_bind_param($stmt, $tipe, ...$param);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);
?>

<div class="page-head">
  <h1 class="admin-title">Data Pembayaran</h1>
  <a href="pembayaran_form.php" class="btn btn-pink">+ Tambah Pembayaran</a>
</div>

<form class="admin-toolbar" method="get">
  <div class="at-filters">
    <select name="status" class="form-select" aria-label="Status pembayaran" onchange="this.form.submit()"><option value="semua" <?=$status==='semua'?'selected':''?>>Semua status</option><option value="lunas" <?=$status==='lunas'?'selected':''?>>Lunas</option><option value="pending" <?=$status==='pending'?'selected':''?>>Pending</option><option value="belum_lunas" <?=$status==='belum_lunas'?'selected':''?>>Belum lunas</option></select>
    <a class="btn btn-light border" href="pembayaran_list.php">Reset</a>
  </div>
  <div class="at-search"><input type="search" class="form-control" name="q" placeholder="Cari pelanggan / metode / status..." value="<?= htmlspecialchars($q) ?>"><button class="btn btn-primary" type="submit">Cari</button></div>
</form>

<div class="card card-soft">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>ID</th>
          <th>Pelanggan</th>
          <th>ID Sewa</th>
          <th>Tanggal Bayar</th>
          <th>Metode</th>
          <th>Jumlah</th>
          <th>Status</th>
          <th>Bukti</th>
          <th>Divalidasi oleh</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php while($b = mysqli_fetch_assoc($data)): ?>
        <tr>
          <td><?= $b['id_bayar'] ?></td>
          <td><?= htmlspecialchars($b['nama_pelanggan']) ?></td>
          <td><?= $b['id_sewa'] ?></td>
          <td class="nw"><?= tgl_id($b['tanggal_bayar']) ?></td>
          <td><?= htmlspecialchars(strtoupper($b['metode_bayar'])) ?></td>
          <td class="nw">Rp <?= number_format($b['jumlah_bayar'], 0, ',', '.') ?></td>
          <td><?= badge_status($b['status_bayar']) ?></td>
          <td>
            <?php if ($b['bukti_transfer']): ?>
              <a href="bukti.php?id=<?= $b['id_bayar'] ?>" target="_blank">Lihat</a>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td>
            <?php if ($b['validator']): ?>
              <?= htmlspecialchars($b['validator']) ?><br>
              <small class="text-muted"><?= htmlspecialchars($b['divalidasi_pada']) ?></small>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td><div class="row-actions">
            <a class="btn btn-sm btn-outline-secondary" href="pembayaran_form.php?id=<?= $b['id_bayar'] ?>">Edit</a>
            <a class="btn btn-sm btn-outline-danger"
               onclick="return confirm('Hapus pembayaran ini?')"
               href="pembayaran_delete.php?id=<?= $b['id_bayar'] ?>">Hapus</a>
          </div></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <div class="form-text">Menampilkan maksimal <?= $limit ?> data terbaru. Gunakan pencarian untuk menyaring.</div>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
