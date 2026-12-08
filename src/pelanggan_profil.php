<?php
require 'config.php';
cek_pelanggan();
$uid = (int)$_SESSION['id_pelanggan'];
$r = mysqli_query($conn, "SELECT * FROM pelanggan WHERE id_pelanggan=$uid");
$u = mysqli_fetch_assoc($r);
$error = '';
$ok = '';

if (isset($_POST['simpan'])) {
    $nama   = trim($_POST['nama'] ?? '');
    $hp     = trim($_POST['hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $pw     = $_POST['password_baru'] ?? '';

    if ($nama === '' || $hp === '' || $alamat === '') {
        $error = 'Nama, nomor HP, dan alamat wajib diisi.';
    } elseif ($pw !== '' && strlen($pw) < 8) {
        $error = 'Kata sandi baru minimal 8 karakter.';
    } else {
        if ($pw !== '') {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $st = mysqli_prepare($conn, "UPDATE pelanggan SET nama_pelanggan=?, no_hp=?, alamat=?, password=? WHERE id_pelanggan=?");
            if ($st) mysqli_stmt_bind_param($st, 'ssssi', $nama, $hp, $alamat, $hash, $uid);
        } else {
            $st = mysqli_prepare($conn, "UPDATE pelanggan SET nama_pelanggan=?, no_hp=?, alamat=? WHERE id_pelanggan=?");
            if ($st) mysqli_stmt_bind_param($st, 'sssi', $nama, $hp, $alamat, $uid);
        }
        if ($st && mysqli_stmt_execute($st)) {
            $_SESSION['nama_pelanggan'] = $nama;
            $ok = $pw !== '' ? 'Profil dan kata sandi berhasil diperbarui.' : 'Profil berhasil diperbarui.';
            $u['nama_pelanggan'] = $nama; $u['no_hp'] = $hp; $u['alamat'] = $alamat;
        } else {
            $error = 'Profil gagal diperbarui. Silakan coba lagi.';
        }
    }
}

$namaTampil = $u['nama_pelanggan'] ?? 'Pelanggan';
$inisial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($namaTampil, 0, 1)) : strtoupper(substr($namaTampil, 0, 1));
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Profil | AUTORA</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?=css_href()?>" rel="stylesheet"><link rel="icon" type="image/png" href="assets/img/autora-symbol.png"></head><body>
<?php include 'templates/public_nav.php'; ?>
<div class="container py-5">
  <div class="eyebrow">Akun saya</div>
  <h1 class="section-heading mt-2">Profil</h1>
  <p class="text-muted">Perbarui data diri dan kata sandi akun Anda.</p>

  <div class="row g-4 mt-1">
    <div class="col-lg-4">
      <div class="card-soft p-4 text-center profile-summary">
        <div class="profile-avatar"><?=htmlspecialchars($inisial)?></div>
        <h5 class="fw-bold mt-3 mb-1"><?=htmlspecialchars($namaTampil)?></h5>
        <div class="text-muted small"><?=htmlspecialchars($u['email'] ?? '')?></div>
        <hr>
        <div class="d-flex justify-content-between small"><span class="text-muted">Status akun</span><span class="status-pill ok"><?=htmlspecialchars(label_status($u['status_akun'] ?? 'aktif'))?></span></div>
        <?php if (!empty($u['created_at'])): ?>
        <div class="d-flex justify-content-between small mt-2"><span class="text-muted">Bergabung</span><strong><?=htmlspecialchars(tgl_id($u['created_at']))?></strong></div>
        <?php endif; ?>
        <a href="pelanggan_riwayat.php" class="btn btn-outline-secondary w-100 mt-4">Lihat Riwayat Sewa</a>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card-soft p-4">
        <?php if ($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
        <?php if ($ok): ?><div class="alert alert-success"><?=htmlspecialchars($ok)?></div><?php endif; ?>
        <form method="post" class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Nama</label>
            <input class="form-control" name="nama" required value="<?=htmlspecialchars($u['nama_pelanggan'] ?? '')?>">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Email</label>
            <input class="form-control" disabled value="<?=htmlspecialchars($u['email'] ?? '')?>">
            <small class="text-muted">Email akun tidak dapat diubah melalui halaman ini.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Nomor HP</label>
            <input class="form-control" name="hp" required value="<?=htmlspecialchars($u['no_hp'] ?? '')?>">
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Alamat</label>
            <textarea class="form-control" name="alamat" rows="3" required><?=htmlspecialchars($u['alamat'] ?? '')?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold">Kata sandi baru <span class="text-muted fw-normal">(opsional)</span></label>
            <input class="form-control" type="password" name="password_baru" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti">
            <small class="text-muted">Minimal 8 karakter.</small>
          </div>
          <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" name="simpan" value="1">Simpan Perubahan</button>
            <a class="btn btn-outline-secondary" href="landing.php">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include 'templates/public_footer.php'; ?></body></html>
