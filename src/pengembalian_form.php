<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = $id > 0;
$error = '';

$kembali = [
  'id_sewa'=>'',
  'tanggal_kembali'=>date('Y-m-d'),
  'kondisi_mobil'=>'baik',
  'keterlambatan_hari'=>0,
  'denda'=>0
];

if ($edit) {
    $res = mysqli_query($conn, "SELECT * FROM pengembalian WHERE id_kembali=$id");
    if ($res && mysqli_num_rows($res) === 1) {
        $kembali = mysqli_fetch_assoc($res);
    } else {
        http_response_code(404); die('Data pengembalian tidak ditemukan.');
    }
}

if (isset($_POST['simpan'])) {
    $id_sewa  = (int)($_POST['id_sewa'] ?? 0);
    $tgl      = $_POST['tanggal_kembali'] ?? '';
    $kondisi  = trim($_POST['kondisi_mobil'] ?? '');
    $telat    = max(0, (int)($_POST['keterlambatan_hari'] ?? 0));
    $denda    = max(0, (float)($_POST['denda'] ?? 0));
    $kembali  = ['id_sewa'=>$id_sewa,'tanggal_kembali'=>$tgl,'kondisi_mobil'=>$kondisi,'keterlambatan_hari'=>$telat,'denda'=>$denda];

    $cek = mysqli_query($conn, "SELECT id_mobil, status_sewa FROM sewa WHERE id_sewa=$id_sewa");
    $sw = $cek ? mysqli_fetch_assoc($cek) : null;
    $dupe = mysqli_query($conn, "SELECT 1 FROM pengembalian WHERE id_sewa=$id_sewa".($edit ? " AND id_kembali<>$id" : "")." LIMIT 1");

    if (!$sw) {
        $error = 'Silakan pilih transaksi sewa.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
        $error = 'Tanggal kembali wajib diisi.';
    } elseif ($dupe && mysqli_num_rows($dupe) > 0) {
        $error = 'Transaksi sewa ini sudah memiliki catatan pengembalian.';
    } else {
        if ($edit) {
            $st = mysqli_prepare($conn, "UPDATE pengembalian SET id_sewa=?, tanggal_kembali=?, kondisi_mobil=?, keterlambatan_hari=?, denda=? WHERE id_kembali=?");
            mysqli_stmt_bind_param($st, 'issidi', $id_sewa, $tgl, $kondisi, $telat, $denda, $id);
        } else {
            $st = mysqli_prepare($conn, "INSERT INTO pengembalian(id_sewa,tanggal_kembali,kondisi_mobil,keterlambatan_hari,denda) VALUES(?,?,?,?,?)");
            mysqli_stmt_bind_param($st, 'issid', $id_sewa, $tgl, $kondisi, $telat, $denda);
        }
        if (!mysqli_stmt_execute($st)) {
            $error = 'Data pengembalian gagal disimpan.';
        } else {
            // mobil kembali: sewa selesai, mobil tersedia lagi
            if ($sw['status_sewa'] === 'berjalan') {
                mysqli_query($conn, "UPDATE sewa SET status_sewa='selesai' WHERE id_sewa=$id_sewa");
                mysqli_query($conn, "UPDATE mobil SET status='tersedia' WHERE id_mobil=".(int)$sw['id_mobil']." AND status='disewa'");
            }
            header("Location: pengembalian_list.php");
            exit;
        }
    }
}

// Sewa yang bisa dicatat pengembaliannya: belum batal & belum punya catatan pengembalian
$sewa = mysqli_query($conn, "
    SELECT s.id_sewa, p.nama_pelanggan, m.merk, m.tipe
    FROM sewa s
    JOIN pelanggan p ON s.id_pelanggan=p.id_pelanggan
    JOIN mobil m ON s.id_mobil=m.id_mobil
    WHERE (s.status_sewa<>'batal' AND NOT EXISTS (SELECT 1 FROM pengembalian k WHERE k.id_sewa=s.id_sewa))
       OR s.id_sewa=".(int)$kembali['id_sewa']."
    ORDER BY s.id_sewa DESC
");

include 'templates/header.php';
?>

<h1 class="admin-title mb-3"><?= $edit ? 'Edit' : 'Tambah' ?> Pengembalian</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card card-soft">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">ID Sewa - Pelanggan</label>
        <select name="id_sewa" class="form-select" required>
          <option value="">- pilih sewa -</option>
          <?php mysqli_data_seek($sewa,0); while($s=mysqli_fetch_assoc($sewa)): ?>
            <option value="<?= $s['id_sewa'] ?>" <?= $kembali['id_sewa']==$s['id_sewa']?'selected':''; ?>>
              <?= '#'.$s['id_sewa'].' - '.htmlspecialchars($s['nama_pelanggan'].' · '.$s['merk'].' '.$s['tipe']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Tanggal Kembali</label>
        <input type="date" name="tanggal_kembali" class="form-control" required value="<?= htmlspecialchars($kembali['tanggal_kembali']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Keterlambatan (hari)</label>
        <input type="number" min="0" name="keterlambatan_hari" class="form-control" value="<?= htmlspecialchars($kembali['keterlambatan_hari']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Kondisi Mobil</label>
        <textarea name="kondisi_mobil" class="form-control" rows="3"><?= htmlspecialchars($kembali['kondisi_mobil']) ?></textarea>
      </div>
      <div class="col-md-4">
        <label class="form-label">Denda</label>
        <input type="number" min="0" step="0.01" name="denda" class="form-control" value="<?= htmlspecialchars($kembali['denda']) ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button type="submit" name="simpan" class="btn btn-pink">Simpan</button>
        <a href="pengembalian_list.php" class="btn btn-outline-secondary">Kembali</a>
      </div>
    </form>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
