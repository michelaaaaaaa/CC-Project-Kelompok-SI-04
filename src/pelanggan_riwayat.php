<?php
require 'config.php';
cek_pelanggan();
$uid = (int)$_SESSION['id_pelanggan'];

$rows = mysqli_query($conn, "SELECT s.*, m.merk, m.tipe, m.foto_mobil, m.id_mobil AS mid,
    (SELECT p.status_bayar FROM pembayaran p WHERE p.id_sewa=s.id_sewa ORDER BY p.id_bayar DESC LIMIT 1) AS status_bayar
    FROM sewa s JOIN mobil m ON m.id_mobil=s.id_mobil
    WHERE s.id_pelanggan=$uid ORDER BY s.tanggal_sewa DESC, s.id_sewa DESC");

$book = mysqli_query($conn, "SELECT b.*, m.merk, m.tipe, m.foto_mobil
    FROM booking_request b JOIN mobil m ON m.id_mobil=b.id_mobil
    WHERE b.id_pelanggan=$uid ORDER BY b.created_at DESC");

$transaksi = [];
if ($rows) while ($r = mysqli_fetch_assoc($rows)) $transaksi[] = $r;
$pengajuan = [];
if ($book) while ($b = mysqli_fetch_assoc($book)) $pengajuan[] = $b;

$jmlBerjalan = count(array_filter($transaksi, fn($x) => $x['status_sewa'] === 'berjalan'));
$jmlSelesai  = count(array_filter($transaksi, fn($x) => $x['status_sewa'] === 'selesai'));
$jmlMenunggu = count(array_filter($pengajuan, fn($x) => $x['status'] === 'menunggu'));
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Riwayat Penyewaan | AUTORA</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?=css_href()?>" rel="stylesheet"><link rel="icon" type="image/png" href="assets/img/autora-symbol.png"></head><body>
<?php include 'templates/public_nav.php'; ?>
<div class="container py-5">
  <div class="eyebrow">Aktivitas saya</div>
  <h1 class="section-heading mt-2">Riwayat Penyewaan</h1>
  <p class="text-muted">Daftar transaksi dan pengajuan penyewaan akun Anda.</p>

  <div class="row g-3 my-3">
    <div class="col-6 col-md-3"><div class="stat-card"><div class="car-meta">Sedang disewa</div><div class="stat-value"><?=$jmlBerjalan?></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="car-meta">Sewa selesai</div><div class="stat-value"><?=$jmlSelesai?></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="car-meta">Pengajuan menunggu</div><div class="stat-value"><?=$jmlMenunggu?></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="car-meta">Total transaksi</div><div class="stat-value"><?=count($transaksi)?></div></div></div>
  </div>

  <div class="card-soft p-3 p-md-4 mb-4">
    <h5 class="fw-bold mb-3">Transaksi sewa</h5>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Mobil</th><th>Tanggal sewa</th><th>Rencana kembali</th><th>Total</th><th>Pembayaran</th><th>Status</th></tr></thead>
        <tbody>
        <?php if ($transaksi): foreach ($transaksi as $r): $nm = $r['merk'].' '.$r['tipe']; ?>
          <tr>
            <td><div class="d-flex align-items-center gap-3"><img class="thumb-mobil" src="<?=htmlspecialchars(foto_mobil_final(['foto_mobil'=>$r['foto_mobil'],'tipe'=>$r['tipe'],'id_mobil'=>$r['mid']]))?>" alt="<?=htmlspecialchars($nm)?>"><strong><?=htmlspecialchars($nm)?></strong></div></td>
            <td><?=htmlspecialchars(tgl_id($r['tanggal_sewa']))?></td>
            <td><?=htmlspecialchars(tgl_id($r['tanggal_rencana_kembali']))?></td>
            <td class="fw-semibold"><?=rupiah($r['total_harga'])?></td>
            <td><?php if ($r['status_bayar']): ?><span class="status-pill <?=kelas_status($r['status_bayar'])?>"><?=htmlspecialchars(label_status($r['status_bayar']))?></span><?php else: ?><span class="text-muted">Belum ada data</span><?php endif; ?></td>
            <td><span class="status-pill <?=kelas_status($r['status_sewa'])?>"><?=htmlspecialchars(label_status($r['status_sewa']))?></span></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-5">Belum ada transaksi sewa. <a href="catalog.php" class="fw-bold">Lihat katalog</a></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-soft p-3 p-md-4">
    <h5 class="fw-bold mb-3">Pengajuan online</h5>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Mobil</th><th>Tanggal mulai</th><th>Durasi</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php if ($pengajuan): foreach ($pengajuan as $b): $nm = $b['merk'].' '.$b['tipe']; ?>
          <tr>
            <td><div class="d-flex align-items-center gap-3"><img class="thumb-mobil" src="<?=htmlspecialchars(foto_mobil_final(['foto_mobil'=>$b['foto_mobil'],'tipe'=>$b['tipe'],'id_mobil'=>$b['id_mobil']]))?>" alt="<?=htmlspecialchars($nm)?>"><strong><?=htmlspecialchars($nm)?></strong></div></td>
            <td><?=htmlspecialchars(tgl_id($b['tanggal_mulai']))?>, <?=htmlspecialchars(substr($b['jam_mulai'],0,5))?></td>
            <td><?=(int)$b['durasi_jam']?> jam</td>
            <td class="fw-semibold"><?=rupiah($b['total_harga'])?></td>
            <td><span class="status-pill <?=kelas_status($b['status'])?>"><?=htmlspecialchars(label_status($b['status']))?></span></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="5" class="text-center text-muted py-5">Belum ada pengajuan. <a href="catalog.php" class="fw-bold">Ajukan sewa dari katalog</a></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include 'templates/public_footer.php'; ?></body></html>
