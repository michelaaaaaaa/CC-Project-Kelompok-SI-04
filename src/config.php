<?php
// config.php - konfigurasi database, session, dan fungsi bantu.
// Nilai koneksi dibaca dari environment variable (diisi oleh compose.yaml),
// sehingga aplikasi bisa jalan di Docker maupun di XAMPP (pakai nilai default).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_OFF); // perilaku klasik: query gagal tidak melempar exception

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db   = getenv('DB_NAME') ?: 'autora';

// Folder penyimpanan bukti transfer. Di Docker ini adalah VOLUME terpisah
// dan berada di LUAR folder web, jadi file tidak bisa dibuka langsung lewat URL.
define('UPLOAD_DIR', getenv('UPLOAD_DIR') ?: __DIR__ . '/../uploads');
define('MOBIL_UPLOAD_DIR', getenv('MOBIL_UPLOAD_DIR') ?: __DIR__ . '/uploads/mobil');
define('MOBIL_UPLOAD_URL', 'uploads/mobil');

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// Proteksi akses: status akun selalu diperiksa ulang dari database.
function paksa_logout(string $role): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    header('Location: login.php?role=' . $role . '&status=nonaktif');
    exit;
}
function cek_login(){
    global $conn;
    if (!isset($_SESSION['id_pegawai'])) { header("Location: login.php?role=pegawai"); exit; }
    $id = (int)$_SESSION['id_pegawai'];
    $q = mysqli_query($conn, "SELECT nama_pegawai, role, status_akun FROM pegawai WHERE id_pegawai=$id LIMIT 1");
    $akun = $q ? mysqli_fetch_assoc($q) : null;
    if (!$akun || ($akun['status_akun'] ?? 'aktif') !== 'aktif') paksa_logout('pegawai');
    $_SESSION['nama_pegawai'] = $akun['nama_pegawai'];
    $_SESSION['role_pegawai'] = $akun['role'];
}
function cek_admin_akun(){
    cek_login();
    if (!in_array($_SESSION['role_pegawai'] ?? 'pegawai', ['super_admin','admin'], true)) {
        http_response_code(403); exit('Akses ditolak. Fitur ini hanya untuk Admin dan Super Admin.');
    }
}
function cek_super_admin(){
    cek_login();
    if (($_SESSION['role_pegawai'] ?? 'pegawai') !== 'super_admin') {
        http_response_code(403); exit('Akses ditolak. Halaman ini hanya untuk Super Admin.');
    }
}
function cek_pelanggan(){
    global $conn;
    if (!isset($_SESSION['id_pelanggan'])) { header('Location: login.php?role=pelanggan'); exit; }
    $id = (int)$_SESSION['id_pelanggan'];
    $q = mysqli_query($conn, "SELECT nama_pelanggan, status_akun FROM pelanggan WHERE id_pelanggan=$id LIMIT 1");
    $akun = $q ? mysqli_fetch_assoc($q) : null;
    if (!$akun || ($akun['status_akun'] ?? 'aktif') !== 'aktif') paksa_logout('pelanggan');
    $_SESSION['nama_pelanggan'] = $akun['nama_pelanggan'];
}
function rupiah($angka){ return 'Rp ' . number_format((float)$angka, 0, ',', '.'); }
function verifikasi_password_pegawai(string $password, string $hash): bool {
    if (preg_match('/^[a-f0-9]{64}$/i', $hash)) return hash_equals(strtolower($hash), hash('sha256', $password));
    return password_verify($password, $hash);
}

// ---------- Bukti transfer ----------

// Menyimpan file upload bukti transfer. Mengembalikan nama file baru,
// null jika tidak ada file, dan mengisi $error jika file ditolak.
function simpan_bukti(array $f, ?string &$error): ?string {
    $error = null;
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload bukti gagal (kode ' . (int)$f['error'] . '). Pastikan ukuran file maksimal 2 MB.';
        return null;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran bukti maksimal 2 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($boleh[$mime]) || @getimagesize($f['tmp_name']) === false) {
        $error = 'Bukti harus berupa gambar JPG, PNG, atau WEBP.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0775, true);
    }
    $nama = bin2hex(random_bytes(16)) . '.' . $boleh[$mime]; // nama acak, bukan nama asli file
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $nama)) {
        $error = 'Gagal menyimpan file bukti di server.';
        return null;
    }
    return $nama;
}

function hapus_bukti(?string $nama): void {
    if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nama)) {
        @unlink(UPLOAD_DIR . '/' . $nama);
    }
}


// Upload foto mobil ke volume publik terpisah dari bukti pembayaran.
function simpan_foto_mobil(array $f, ?string &$error): ?string {
    $error = null;
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) { $error = 'Upload foto gagal. Pastikan ukuran file maksimal 2 MB.'; return null; }
    if ($f['size'] > 2 * 1024 * 1024) { $error = 'Ukuran foto maksimal 2 MB.'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) { $error = 'Foto harus JPG, PNG, atau WEBP.'; return null; }
    if (!is_dir(MOBIL_UPLOAD_DIR) && !mkdir(MOBIL_UPLOAD_DIR, 0775, true) && !is_dir(MOBIL_UPLOAD_DIR)) { $error='Folder foto tidak dapat dibuat.'; return null; }
    $name = 'mobil_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], MOBIL_UPLOAD_DIR . '/' . $name)) { $error='Foto gagal disimpan.'; return null; }
    return $name;
}
function hapus_foto_mobil(?string $name): void {
    if ($name && preg_match('/^mobil_[a-f0-9]{24}\.(jpg|png|webp)$/', $name)) @unlink(MOBIL_UPLOAD_DIR . '/' . $name);
}
function url_foto_mobil(?string $name, string $fallback='assets/img/car-placeholder.svg'): string {
    return $name ? MOBIL_UPLOAD_URL . '/' . rawurlencode(basename($name)) : $fallback;
}

// ---------- Foto mobil: selalu tampil foto, tidak pernah kosong/ilustrasi ----------

// Mengelompokkan tipe mobil ke kategori bodi untuk memilih foto yang cocok.
function kategori_mobil(?string $tipe): string {
    $t = strtolower(trim((string)$tipe));
    $peta = [
        'hatchback' => ['ignis','jazz','yaris','brio','march','ayla','baleno'],
        'sedan'     => ['city','camry','accord'],
        'suv'       => ['hr-v','cx-5','cx-3','creta','fortuner','cr-v','juke'],
        'mpv'       => ['voxy','odyssey','stargazer','livina','ertiga','xpander','avanza','serena','sigra'],
        'pickup'    => ['ranger','d-max'],
    ];
    foreach ($peta as $kat => $daftar) {
        if (in_array($t, $daftar, true)) return $kat;
    }
    return 'default';
}

// Urutan pilihan: (1) foto unggahan admin yang filenya masih ada,
// (2) foto kategori di assets/img/cars/<kategori>.jpg, (3) assets/img/cars/default.jpg,
// (4) foto mobil dari Unsplash (butuh internet, sama seperti Bootstrap CDN).
function foto_mobil_final(array $m): string {
    $nama = $m['foto_mobil'] ?? null;
    if ($nama) {
        $nama = basename($nama);
        if (is_file(MOBIL_UPLOAD_DIR . '/' . $nama)) {
            return MOBIL_UPLOAD_URL . '/' . rawurlencode($nama);
        }
    }
    $dir = __DIR__ . '/assets/img/cars/';
    $kat = kategori_mobil($m['tipe'] ?? '');
    foreach ([$kat, 'default'] as $dasar) {
        foreach (['jpg','jpeg','webp','png'] as $ext) {
            if (is_file($dir . $dasar . '.' . $ext)) return 'assets/img/cars/' . $dasar . '.' . $ext;
        }
    }
    $cadangan = [
        'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=900&q=80',
    ];
    return $cadangan[((int)($m['id_mobil'] ?? 0)) % 2];
}

// ---------- Pembantu tampilan ----------
function tgl_id($tgl): string {
    $t = strtotime((string)$tgl);
    if (!$t) return '-';
    $bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return date('d', $t) . ' ' . $bln[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function label_status($s): string {
    return ucfirst(str_replace('_', ' ', (string)$s));
}
function kelas_status($s): string {
    // hijau = baik/selesai, biru = sedang berjalan/disewa, kuning = menunggu/perawatan,
    // oranye = belum lunas, merah = batal/ditolak, abu-abu = nonaktif
    static $peta = [
        'tersedia'=>'ok','selesai'=>'ok','disetujui'=>'ok','lunas'=>'ok','aktif'=>'ok',
        'disewa'=>'info','berjalan'=>'info',
        'perawatan'=>'warn','pending'=>'warn','menunggu'=>'warn',
        'belum_lunas'=>'orange',
        'batal'=>'bad','ditolak'=>'bad',
        'nonaktif'=>'muted',
    ];
    return $peta[strtolower(trim((string)$s))] ?? 'muted';
}
function badge_status($s): string {
    return '<span class="status-pill ' . kelas_status($s) . '">' . htmlspecialchars(label_status($s)) . '</span>';
}

// Alamat CSS dengan nomor versi (waktu ubah file) supaya cache browser tidak memakai CSS lama.
function css_href(): string {
    return 'assets/css/style.css?v=' . (int)@filemtime(__DIR__ . '/assets/css/style.css');
}
