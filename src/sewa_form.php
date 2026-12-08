<?php
require 'config.php';
cek_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = $id > 0;
$error = '';

$sewa = [
  'id_pelanggan'=>'',
  'id_mobil'=>'',
  'tanggal_sewa'=>date('Y-m-d'),
  'tanggal_rencana_kembali'=>date('Y-m-d', strtotime('+1 day')),
  'status_sewa'=>'berjalan'
];
$nama_pelanggan_terpilih = '';

if ($edit) {
    $res = mysqli_query($conn, "SELECT * FROM sewa WHERE id_sewa=$id");
    if ($res && mysqli_num_rows($res) === 1) {
        $sewa = mysqli_fetch_assoc($res);
        $resPel = mysqli_query($conn, "SELECT nama_pelanggan FROM pelanggan WHERE id_pelanggan=".(int)$sewa['id_pelanggan']." LIMIT 1");
        if ($resPel && mysqli_num_rows($resPel) === 1) {
            $nama_pelanggan_terpilih = mysqli_fetch_assoc($resPel)['nama_pelanggan'];
        }
    } else {
        http_response_code(404); die('Data sewa tidak ditemukan.');
    }
}
$sewaLama = $sewa; // kondisi sebelum disimpan (untuk sinkron status mobil)

if (isset($_POST['simpan'])) {
    $nama_pel    = trim($_POST['nama_pelanggan'] ?? '');
    $id_mobil    = (int)($_POST['id_mobil'] ?? 0);
    $tgl_sewa    = $_POST['tanggal_sewa'] ?? '';
    $tgl_kembali = $_POST['tanggal_rencana_kembali'] ?? '';
    $status_sewa = $edit ? ($_POST['status_sewa'] ?? 'berjalan') : 'berjalan';
    $id_pegawai  = (int)$_SESSION['id_pegawai'];

    // isi ulang form jika ada error
    $nama_pelanggan_terpilih = $nama_pel;
    $sewa['id_mobil'] = $id_mobil; $sewa['tanggal_sewa'] = $tgl_sewa;
    $sewa['tanggal_rencana_kembali'] = $tgl_kembali; $sewa['status_sewa'] = $status_sewa;

    $okTgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_sewa) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_kembali);
    $stmtP = mysqli_prepare($conn, "SELECT id_pelanggan FROM pelanggan WHERE nama_pelanggan=? LIMIT 1");
    mysqli_stmt_bind_param($stmtP, 's', $nama_pel);
    mysqli_stmt_execute($stmtP);
    $rowPel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtP));
    $resMobil = mysqli_query($conn, "SELECT harga_sewa, status FROM mobil WHERE id_mobil=$id_mobil");
    $rowMobil = $resMobil ? mysqli_fetch_assoc($resMobil) : null;

    if (!$rowPel) {
        $error = 'Pelanggan dengan nama tersebut tidak ditemukan. Tambahkan dulu di menu Pelanggan.';
    } elseif (!$rowMobil) {
        $error = 'Silakan pilih mobil.';
    } elseif (!$okTgl) {
        $error = 'Tanggal sewa dan rencana kembali wajib diisi.';
    } elseif (strtotime($tgl_kembali) < strtotime($tgl_sewa)) {
        $error = 'Rencana kembali tidak boleh lebih awal dari tanggal sewa.';
    } elseif (!in_array($status_sewa, ['berjalan','selesai','batal'], true)) {
        $error = 'Status sewa tidak valid.';
    } elseif ($rowMobil['status'] !== 'tersedia' && !($edit && (int)$sewaLama['id_mobil'] === $id_mobil)) {
        $error = 'Mobil yang dipilih sedang tidak tersedia (disewa atau dalam perawatan).';
    } else {
        $id_pelanggan = (int)$rowPel['id_pelanggan'];
        $lama = max(1, (strtotime($tgl_kembali) - strtotime($tgl_sewa)) / 86400);
        $total = $lama * (float)$rowMobil['harga_sewa'];

        if ($edit) {
            $st = mysqli_prepare($conn, "UPDATE sewa SET id_pelanggan=?, id_mobil=?, id_pegawai=?, tanggal_sewa=?, tanggal_rencana_kembali=?, total_harga=?, status_sewa=? WHERE id_sewa=?");
            mysqli_stmt_bind_param($st, 'iiissdsi', $id_pelanggan, $id_mobil, $id_pegawai, $tgl_sewa, $tgl_kembali, $total, $status_sewa, $id);
        } else {
            $st = mysqli_prepare($conn, "INSERT INTO sewa(id_pelanggan,id_mobil,id_pegawai,tanggal_sewa,tanggal_rencana_kembali,total_harga,status_sewa) VALUES(?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($st, 'iiissds', $id_pelanggan, $id_mobil, $id_pegawai, $tgl_sewa, $tgl_kembali, $total, $status_sewa);
        }
        if (!mysqli_stmt_execute($st)) {
            $error = 'Data sewa gagal disimpan. Silakan coba lagi.';
        } else {
            // sinkronkan status mobil dengan status sewa
            if ($edit && $sewaLama['status_sewa'] === 'berjalan' && ($status_sewa !== 'berjalan' || (int)$sewaLama['id_mobil'] !== $id_mobil)) {
                mysqli_query($conn, "UPDATE mobil SET status='tersedia' WHERE id_mobil=".(int)$sewaLama['id_mobil']);
            }
            if ($status_sewa === 'berjalan') {
                mysqli_query($conn, "UPDATE mobil SET status='disewa' WHERE id_mobil=$id_mobil");
            } else {
                mysqli_query($conn, "UPDATE mobil SET status='tersedia' WHERE id_mobil=$id_mobil AND status='disewa'");
            }
            header("Location: sewa_list.php");
            exit;
        }
    }
}

// Daftar mobil: hanya yang tersedia (ditambah mobil yang sedang dipilih)
$pilihMobil = (int)$sewa['id_mobil'];
$pelanggan = mysqli_query($conn, "SELECT id_pelanggan, nama_pelanggan FROM pelanggan WHERE status_akun='aktif' OR id_pelanggan=".(int)$sewa['id_pelanggan']." ORDER BY nama_pelanggan");
$mobil = mysqli_query($conn, "SELECT id_mobil, merk, tipe, harga_sewa, status FROM mobil WHERE status='tersedia' OR id_mobil=$pilihMobil ORDER BY merk, tipe");

include 'templates/header.php';
?>

<h1 class="admin-title mb-3"><?= $edit ? 'Edit' : 'Transaksi' ?> Sewa</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card card-soft">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Pelanggan</label>
        <input type="text"
               name="nama_pelanggan"
               class="form-control"
               list="pelangganList"
               placeholder="ketik nama pelanggan..."
               value="<?= htmlspecialchars($nama_pelanggan_terpilih) ?>"
               required>
        <datalist id="pelangganList">
          <?php if ($pelanggan): ?>
            <?php while($p = mysqli_fetch_assoc($pelanggan)): ?>
              <option value="<?= htmlspecialchars($p['nama_pelanggan']) ?>"></option>
            <?php endwhile; ?>
          <?php endif; ?>
        </datalist>
        <div class="form-text">
          Nama harus sudah terdaftar di menu Pelanggan.
        </div>
      </div>
      
      <div class="col-md-6">
        <label class="form-label">Mobil</label>
        <select name="id_mobil" class="form-select" required>
          <option value="">- pilih mobil -</option>
          <?php mysqli_data_seek($mobil,0); while($m=mysqli_fetch_assoc($mobil)): ?>
            <option value="<?= $m['id_mobil'] ?>" <?= $sewa['id_mobil']==$m['id_mobil']?'selected':''; ?>>
              <?= htmlspecialchars($m['merk'].' '.$m['tipe'].' (Rp '.number_format($m['harga_sewa'],0,',','.').'/hari)') ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Tanggal Sewa</label>
        <input type="date" name="tanggal_sewa" class="form-control" required value="<?= htmlspecialchars($sewa['tanggal_sewa']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Rencana Kembali</label>
        <input type="date" name="tanggal_rencana_kembali" class="form-control" required value="<?= htmlspecialchars($sewa['tanggal_rencana_kembali']) ?>">
      </div>
      <?php if ($edit): ?>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status_sewa" class="form-select">
          <?php foreach (['berjalan','selesai','batal'] as $st): ?>
            <option value="<?= $st ?>" <?= $sewa['status_sewa']===$st?'selected':''; ?>><?= label_status($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-12 d-flex gap-2">
        <button type="submit" name="simpan" class="btn btn-pink">Simpan</button>
        <a href="sewa_list.php" class="btn btn-outline-secondary">Kembali</a>
      </div>
    </form>
  </div>
</div>

<?php include 'templates/footer.php'; ?>
