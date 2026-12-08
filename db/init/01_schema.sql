-- Skema database Rental Mobil
-- File ini dijalankan otomatis oleh container MySQL SAAT PERTAMA KALI database dibuat.
CREATE DATABASE IF NOT EXISTS autora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autora;
SET NAMES utf8mb4;

CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    alamat TEXT,
    no_hp VARCHAR(20),
    no_ktp VARCHAR(30) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_akun ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif'
);

CREATE TABLE pegawai (
    id_pegawai INT AUTO_INCREMENT PRIMARY KEY,
    nama_pegawai VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    role ENUM('super_admin','admin','pegawai') NOT NULL DEFAULT 'pegawai',
    status_akun ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif'
);

CREATE TABLE mobil (
    id_mobil INT AUTO_INCREMENT PRIMARY KEY,
    merk VARCHAR(50) NOT NULL,
    tipe VARCHAR(50) NOT NULL,
    plat_nomor VARCHAR(15) NOT NULL UNIQUE,
    tahun YEAR NOT NULL,
    warna VARCHAR(30) NOT NULL,
    harga_sewa FLOAT NOT NULL,
    status ENUM('tersedia','disewa','perawatan') DEFAULT 'tersedia',
    foto_mobil VARCHAR(255) NULL
);

CREATE TABLE sewa (
    id_sewa INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    id_mobil INT NOT NULL,
    id_pegawai INT NOT NULL,
    tanggal_sewa DATE NOT NULL,
    tanggal_rencana_kembali DATE NOT NULL,
    total_harga FLOAT,
    status_sewa ENUM('berjalan','selesai','batal') DEFAULT 'berjalan',
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
    FOREIGN KEY (id_mobil) REFERENCES mobil(id_mobil),
    FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai)
);

-- Tabel pembayaran + fitur baru:
--   bukti_transfer  : nama file foto bukti (disimpan di volume uploads)
--   divalidasi_oleh : pegawai yang menandai pembayaran LUNAS (audit trail)
--   divalidasi_pada : waktu validasi
CREATE TABLE pembayaran (
    id_bayar INT AUTO_INCREMENT PRIMARY KEY,
    id_sewa INT NOT NULL,
    tanggal_bayar DATE NOT NULL,
    metode_bayar ENUM('cash', 'transfer', 'qris') NOT NULL,
    jumlah_bayar FLOAT NOT NULL,
    status_bayar ENUM('lunas', 'belum_lunas', 'pending') NOT NULL,
    bukti_transfer VARCHAR(255) NULL,
    divalidasi_oleh INT NULL,
    divalidasi_pada DATETIME NULL,
    FOREIGN KEY (id_sewa) REFERENCES sewa(id_sewa),
    FOREIGN KEY (divalidasi_oleh) REFERENCES pegawai(id_pegawai) ON DELETE SET NULL
);

CREATE TABLE pengembalian (
    id_kembali INT AUTO_INCREMENT PRIMARY KEY,
    id_sewa INT NOT NULL,
    tanggal_kembali DATE NOT NULL,
    kondisi_mobil TEXT,
    keterlambatan_hari INT,
    denda FLOAT,
    FOREIGN KEY (id_sewa) REFERENCES sewa(id_sewa)
);


-- Akun pengguna dan pengajuan penyewaan online (fitur katalog publik)
ALTER TABLE pelanggan ADD COLUMN email VARCHAR(150) NULL UNIQUE, ADD COLUMN password VARCHAR(255) NULL;
CREATE TABLE booking_request (
 id_booking INT AUTO_INCREMENT PRIMARY KEY,
 id_pelanggan INT NOT NULL,
 id_mobil INT NOT NULL,
 tanggal_mulai DATE NOT NULL,
 jam_mulai TIME NOT NULL,
 durasi_jam INT NOT NULL,
 total_harga DECIMAL(12,2) NOT NULL,
 status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
 id_sewa INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
 FOREIGN KEY (id_mobil) REFERENCES mobil(id_mobil),
 FOREIGN KEY (id_sewa) REFERENCES sewa(id_sewa) ON DELETE SET NULL
);
