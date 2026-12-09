# AUTORA — Sistem Informasi Sewa Mobil

Aplikasi sewa mobil berbasis PHP dan MySQL untuk UAP Praktikum Cloud Computing, S1 Universitas Lampung. Aplikasi dikemas menggunakan Docker Compose.

> Branch kontribusi ini berisi konfigurasi Docker, dokumentasi, halaman pengelolaan pegawai, dan template admin. Agar aplikasi berjalan lengkap, gabungkan juga modul aplikasi lainnya beserta folder `db/init/` yang berisi skema dan data awal.

## Anggota Kelompok

| No | Nama | NPM |
|----|------|-----|
| 1 | Siva Sinaga | 2417052030 |
| 2 | Khalisha Zahwa N | 2417052020 |
| 3 | Salsabila Yuriska | 2417052025 |
| 4 | Michela Irena H | 2417052009 |

## Isi Kontribusi Ini

| File | Fungsi |
|------|--------|
| `Dockerfile` | Membuat image PHP 8.2 + Apache, memasang ekstensi `mysqli`, dan menyalin `src/` ke web server. |
| `compose.yaml` | Menjalankan layanan web dan MySQL, mengatur port, jaringan, volume, dan healthcheck database. |
| `.env.example` | Contoh variabel untuk nama database dan kredensial lokal. Salin menjadi `.env` bila ingin mengubah nilai bawaan. |
| `.dockerignore` | Menentukan file yang tidak perlu dikirim saat image Docker dibangun. |
| `.gitignore` | Mencegah file lokal dan konfigurasi rahasia ikut masuk Git. |
| `src/pegawai_list.php` | Menampilkan daftar pegawai. |
| `src/pegawai_form.php` | Form tambah atau ubah data pegawai. |
| `src/pegawai_delete.php` | Menghapus data pegawai. |
| `src/templates/header.php` | Bagian header bersama untuk halaman admin. |
| `src/templates/footer.php` | Bagian footer bersama untuk halaman admin. |

## Teknologi dan Layanan Docker

- PHP 8.2 dengan Apache dan ekstensi `mysqli`
- MySQL 8.0
- Docker Compose
- Layanan web tersedia di port `8080` pada komputer lokal
- Volume `db_data` menyimpan data MySQL, `uploads_data` menyimpan bukti transfer, dan `mobil_photos` menyimpan foto kendaraan

## Akun Demo

Setelah aplikasi berjalan di **http://localhost:8080**, klik **Masuk**. Halaman login punya dua tab: **Pegawai** (login dengan username) dan **Pengguna** (login dengan email).

### Akun Pegawai

Akun ini dimuat otomatis dari `db/init/02_data_pegawai.sql`.

| Peran | Username | Password |
|-------|----------|----------|
| Super Admin | `agus` | `admin123` |
| Admin | `lina` | `admin456` |
| Pegawai | `rian` | `admin789` |
| Pegawai | `siti` | `admin321` |
| Pegawai | `budi` | `admin654` |

Akun pegawai lain di database berstatus nonaktif dan tidak dapat digunakan untuk login.

### Peran dan Hak Akses

| Peran | Hak akses |
|-------|-----------|
| **Super Admin** | Mengelola seluruh akun dan peran pegawai, serta seluruh data operasional. |
| **Admin** | Mengelola akun pelanggan dan pegawai biasa, serta data operasional. |
| **Pegawai** | Mengelola operasional: penyewaan, pembayaran, dan pengembalian. |
| **Pelanggan** | Melihat katalog, mengajukan sewa, melihat riwayat, dan mengelola profil. |

### Akun Pelanggan

Data pelanggan bawaan bersifat historis dan tidak memiliki kredensial login. Untuk mencoba sisi pelanggan, buat akun baru melalui **Masuk → Daftar sekarang**, lalu login menggunakan email dan kata sandi yang didaftarkan.

> Akun di atas hanya untuk keperluan demo dan pengujian lokal.

## Menjalankan Aplikasi

Pastikan seluruh file proyek sudah digabung, termasuk modul PHP lain di `src/` dan skrip database di `db/init/`. Folder `db/init/` diperlukan oleh `compose.yaml` untuk menginisialisasi database.

```bash
git clone https://github.com/michelaaaaaaa/CC-Project-Kelompok-SI-04.git
cd CC-Project-Kelompok-SI-04
cp .env.example .env
docker compose up -d --build
```

Saat pertama kali dijalankan, tunggu MySQL selesai melakukan inisialisasi. Periksa status layanan dengan:

```bash
docker compose ps
docker compose logs -f db
```

Setelah layanan database siap, buka **http://localhost:8080**.

> Branch kontribusi ini saja belum dapat menjalankan aplikasi secara lengkap karena belum memuat seluruh halaman aplikasi dan folder `db/init/`. Jalankan perintah Docker setelah file-file tersebut tersedia hasil penggabungan proyek.

## Perintah Docker

```bash
docker compose ps                 # status layanan

docker compose logs -f web        # log aplikasi web
docker compose stop               # hentikan layanan, data volume tetap ada
docker compose down               # hapus container, data volume tetap ada
docker compose down -v            # hapus container dan volume database
```

## Struktur File di Branch Ini

```text
.
├── .dockerignore
├── .env.example
├── .gitignore
├── Dockerfile
├── README.md
├── compose.yaml
└── src/
    ├── pegawai_delete.php
    ├── pegawai_form.php
    ├── pegawai_list.php
    └── templates/
        ├── footer.php
        └── header.php
```

## Catatan

- Jangan commit file `.env` atau kredensial pribadi ke repository.
- `docker compose down -v` menghapus volume database lokal beserta data di dalamnya.
