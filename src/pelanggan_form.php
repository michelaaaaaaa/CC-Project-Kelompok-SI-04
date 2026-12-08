<?php
require 'config.php';
cek_admin_akun();

$id = (int)($_GET['id'] ?? 0);
$edit = $id > 0;
$pel = ['nama_pelanggan'=>'','alamat'=>'','no_hp'=>'','no_ktp'=>'','email'=>'','password'=>'','status_akun'=>'aktif'];

if ($edit) {
    $res = mysqli_query($conn, "SELECT * FROM pelanggan WHERE id_pelanggan=$id LIMIT 1");
    if (!$res || mysqli_num_rows($res) !== 1) exit('Pelanggan tidak ditemukan.');
    $pel = mysqli_fetch_assoc($res);
}

$error = '';
if (isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_pelanggan'] ?? ''));
    $alamat = mysqli_real_escape_string($conn, trim($_POST['alamat'] ?? ''));
    $hp = mysqli_real_escape_string($conn, trim($_POST['no_hp'] ?? ''));
    $ktp = mysqli_real_escape_string($conn, trim($_POST['no_ktp'] ?? ''));
    $emailRaw = strtolower(trim($_POST['email'] ?? ''));
    $emailSql = $emailRaw === '' ? 'NULL' : "'" . mysqli_real_escape_string($conn, $emailRaw) . "'";
    $pw = $_POST['password'] ?? '';
    $status = ($_POST['status_akun'] ?? 'nonaktif') === 'aktif' ? 'aktif' : 'nonaktif';
    $hasPassword = $pw !== '' || ($edit && !empty($pel['password']));

    if (!$nama || !$ktp) $error = 'Nama dan nomor identitas wajib diisi.';
    elseif ($status === 'aktif' && ($emailRaw === '' || !$hasPassword)) $error = 'Akun aktif harus memiliki email dan kata sandi. Isi kredensial terlebih dahulu.';
    elseif ($pw !== '' && strlen($pw) < 8) $error = 'Kata sandi minimal 8 karakter.';
    else {
        $emailCheck = $emailRaw === '' ? null : mysqli_query($conn, "SELECT id_pelanggan FROM pelanggan WHERE email=$emailSql AND id_pelanggan<>$id LIMIT 1");
        if ($emailCheck && mysqli_num_rows($emailCheck) > 0) $error = 'Email sudah digunakan pelanggan lain.';
        if (!$error && $status === 'aktif' && (!$edit || ($pel['status_akun'] ?? '') !== 'aktif')) {
            $cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM pelanggan WHERE status_akun='aktif'"));
            if ((int)($cnt['n'] ?? 0) >= 50) $error = 'Batas 50 akun pelanggan aktif sudah tercapai.';
        }
        if (!$error) {
            if ($edit) {
                $set = "nama_pelanggan='$nama', alamat='$alamat', no_hp='$hp', no_ktp='$ktp', email=$emailSql, status_akun='$status'";
                if ($pw !== '') $set .= ", password='" . password_hash($pw, PASSWORD_DEFAULT) . "'";
                $sql = "UPDATE pelanggan SET $set WHERE id_pelanggan=$id";
            } else {
                $passwordSql = $pw !== '' ? "'" . password_hash($pw, PASSWORD_DEFAULT) . "'" : "NULL";
                $sql = "INSERT INTO pelanggan(nama_pelanggan,alamat,no_hp,no_ktp,email,password,status_akun) VALUES('$nama','$alamat','$hp','$ktp',$emailSql,$passwordSql,'$status')";
            }
            if (mysqli_query($conn, $sql)) {
                header('Location: pelanggan_list.php');
                exit;
            }
            $error = 'Gagal menyimpan. Periksa apakah nomor KTP atau email sudah digunakan.';
        }
    }
}
include 'templates/header.php';
?>
<h4 class="fw-bold mb-3"><?= $edit ? 'Edit' : 'Tambah' ?> Pelanggan</h4>
<?php if($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
<div class="card card-soft"><div class="card-body">
<form method="post" class="row g-3">
<div class="col-md-6"><label class="form-label">Nama</label><input required name="nama_pelanggan" class="form-control" value="<?=htmlspecialchars($pel['nama_pelanggan'])?>"></div>
<div class="col-md-6"><label class="form-label">No HP</label><input name="no_hp" class="form-control" value="<?=htmlspecialchars($pel['no_hp']??'')?>"></div>
<div class="col-md-6"><label class="form-label">No KTP</label><input required name="no_ktp" class="form-control" value="<?=htmlspecialchars($pel['no_ktp'])?>"></div>
<div class="col-md-6"><label class="form-label">Email Login</label><input type="email" name="email" class="form-control" value="<?=htmlspecialchars($pel['email']??'')?>" placeholder="nama@email.com"></div>
<div class="col-md-6"><label class="form-label">Kata Sandi Login</label><input type="password" name="password" class="form-control" minlength="8" placeholder="Kosongkan jika tidak diubah"><small class="text-muted">Isi untuk membuat atau mengganti akses login pelanggan.</small></div>
<div class="col-md-6"><label class="form-label">Status Akun</label><select class="form-select" name="status_akun"><option value="aktif" <?=($pel['status_akun']??'nonaktif')==='aktif'?'selected':''?>>Aktif — boleh login</option><option value="nonaktif" <?=($pel['status_akun']??'nonaktif')==='nonaktif'?'selected':''?>>Nonaktif — tidak boleh login</option></select></div>
<div class="col-12"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="3"><?=htmlspecialchars($pel['alamat']??'')?></textarea></div>
<div class="col-12 d-flex gap-2"><button type="submit" name="simpan" class="btn btn-pink">Simpan</button><a href="pelanggan_list.php" class="btn btn-outline-secondary">Kembali</a></div>
</form></div></div>
<?php include 'templates/footer.php'; ?>
