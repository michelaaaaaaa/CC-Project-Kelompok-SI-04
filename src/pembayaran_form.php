<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = $id > 0;
$error = '';

$bayar = [
  'id_sewa'=>'',
  'tanggal_bayar'=>date('Y-m-d'),
  'metode_bayar'=>'cash',
  'jumlah_bayar'=>'',
  'status_bayar'=>'pending',
  'bukti_transfer'=>null,
  'divalidasi_oleh'=>null,
  'divalidasi_pada'=>null,
  'validator'=>null
];

if ($edit) {
    $stmt = mysqli_prepare($conn, "SELECT b.*, v.nama_pegawai AS validator
                                   FROM pembayaran b
                                   LEFT JOIN pegawai v ON b.divalidasi_oleh=v.id_pegawai
                                   WHERE b.id_bayar=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($row) {
        $bayar = $row;
    } else {
        header('Location: pembayaran_list.php');
        exit;
    }
}
$db_row = $bayar; // salinan data tersimpan di database (sebelum diubah form)

$sewa = mysqli_query($conn, "
    SELECT s.id_sewa, p.nama_pelanggan
    FROM sewa s
    JOIN pelanggan p ON s.id_pelanggan=p.id_pelanggan
    ORDER BY s.id_sewa DESC
    LIMIT 500
");

if (isset($_POST['simpan'])) {
    $id_sewa = (int)$_POST['id_sewa'];
    $tgl     = $_POST['tanggal_bayar'] ?? '';
    $metode  = $_POST['metode_bayar'] ?? '';
    $jumlah  = (float)($_POST['jumlah_bayar'] ?? 0);
    $status  = $_POST['status_bayar'] ?? '';

    // tampilkan kembali isian jika ada error
    $bayar['id_sewa'] = $id_sewa; $bayar['tanggal_bayar'] = $tgl; $bayar['metode_bayar'] = $metode;
    $bayar['jumlah_bayar'] = $jumlah; $bayar['status_bayar'] = $status;

    $bukti_lama = $db_row['bukti_transfer'];
    $bukti_baru = simpan_bukti($_FILES['bukti_transfer'] ?? [], $err_upload);
    $bukti      = $bukti_baru ?? $bukti_lama;

    if ($err_upload) {
        $error = $err_upload;
    } elseif (!in_array($metode, ['cash','transfer','qris'], true) ||
              !in_array($status, ['lunas','belum_lunas','pending'], true) ||
              !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || $id_sewa <= 0) {
        $error = 'Data yang dikirim tidak valid.';
    } elseif ($status === 'lunas' && $metode !== 'cash' && !$bukti) {
        // aturan bisnis: transfer/QRIS baru boleh LUNAS jika ada bukti
        $error = 'Pembayaran ' . strtoupper($metode) . ' yang ditandai lunas wajib melampirkan bukti transfer.';
    }

    if ($error === '') {
        // ---- Audit trail: siapa yang memvalidasi & kapan ----
        if ($status === 'lunas') {
            if ($db_row['status_bayar'] === 'lunas' && $db_row['divalidasi_oleh']) {
                $validator_id = (int)$db_row['divalidasi_oleh'];   // tetap pegawai yang pertama memvalidasi
                $validator_at = $db_row['divalidasi_pada'];
            } else {
                $validator_id = (int)$_SESSION['id_pegawai'];      // pegawai yang sedang login
                $validator_at = date('Y-m-d H:i:s');
            }
        } else {
            $validator_id = null;   // belum lunas -> belum ada validasi
            $validator_at = null;
        }

        if ($edit) {
            $stmt = mysqli_prepare($conn, "UPDATE pembayaran SET id_sewa=?, tanggal_bayar=?, metode_bayar=?,
                    jumlah_bayar=?, status_bayar=?, bukti_transfer=?, divalidasi_oleh=?, divalidasi_pada=?
                    WHERE id_bayar=?");
            mysqli_stmt_bind_param($stmt, 'issdssisi', $id_sewa, $tgl, $metode, $jumlah, $status,
                                   $bukti, $validator_id, $validator_at, $id);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO pembayaran
                    (id_sewa,tanggal_bayar,metode_bayar,jumlah_bayar,status_bayar,bukti_transfer,divalidasi_oleh,divalidasi_pada)
                    VALUES(?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'issdssis', $id_sewa, $tgl, $metode, $jumlah, $status,
                                   $bukti, $validator_id, $validator_at);
        }

        if (mysqli_stmt_execute($stmt)) {
            if ($bukti_baru && $bukti_lama) {
                hapus_bukti($bukti_lama); // bukti lama diganti
            }
            header("Location: pembayaran_list.php");
            exit;
        }
        $error = 'Gagal menyimpan pembayaran: ' . mysqli_error($conn);
        if ($bukti_baru) { hapus_bukti($bukti_baru); }
    } elseif ($bukti_baru) {
        hapus_bukti($bukti_baru); // validasi gagal -> buang file yang baru terupload
    }
}

include 'templates/header.php';
?>

<h4 class="fw-bold mb-3"><?= $edit ? 'Edit' : 'Tambah' ?> Pembayaran</h4>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card card-soft">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">ID Sewa - Pelanggan</label>
        <select name="id_sewa" class="form-select" required>
          <option value="">- pilih sewa -</option>
          <?php mysqli_data_seek($sewa,0); while($s=mysqli_fetch_assoc($sewa)): ?>
            <option value="<?= $s['id_sewa'] ?>" <?= $bayar['id_sewa']==$s['id_sewa']?'selected':''; ?>>
              <?= $s['id_sewa'].' - '.htmlspecialchars($s['nama_pelanggan']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Tanggal Bayar</label>
        <input type="date" name="tanggal_bayar" class="form-control" required value="<?= htmlspecialchars($bayar['tanggal_bayar']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Metode</label>
        <select name="metode_bayar" class="form-select">
          <?php foreach (['cash','transfer','qris'] as $m): ?>
            <option value="<?= $m ?>" <?= $bayar['metode_bayar']===$m?'selected':''; ?>><?= strtoupper($m) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Jumlah Bayar</label>
        <input type="number" step="0.01" name="jumlah_bayar" class="form-control" required value="<?= htmlspecialchars($bayar['jumlah_bayar']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status_bayar" class="form-select">
          <?php foreach (['lunas','belum_lunas','pending'] as $st): ?>
            <option value="<?= $st ?>" <?= $bayar['status_bayar']===$st?'selected':''; ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text">Saat diubah ke <b>lunas</b>, sistem mencatat pegawai yang login sebagai pemvalidasi.</div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Bukti Transfer (JPG/PNG/WEBP, maks 2 MB)</label>
        <input type="file" name="bukti_transfer" class="form-control" accept="image/jpeg,image/png,image/webp">
        <?php if ($db_row['bukti_transfer']): ?>
          <div class="form-text">Bukti saat ini: <a href="bukti.php?id=<?= $id ?>" target="_blank">lihat</a> (upload baru untuk mengganti)</div>
        <?php endif; ?>
      </div>

      <?php if ($edit && $db_row['validator']): ?>
      <div class="col-12">
        <div class="alert alert-secondary py-2 mb-0">
          Divalidasi oleh <b><?= htmlspecialchars($db_row['validator']) ?></b>
          pada <?= htmlspecialchars($db_row['divalidasi_pada']) ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="col-12 d-flex gap-2">
        <button type="submit" name="simpan" class="btn btn-pink">Simpan</button>
        <a href="pembayaran_list.php" class="btn btn-outline-secondary">Kembali</a>
      </div>
    </form>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
