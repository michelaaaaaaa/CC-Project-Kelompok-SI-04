# AUTORA — Sistem Informasi Sewa Mobil

Aplikasi web manajemen sewa mobil (PHP + MySQL) yang dikemas dan dijalankan menggunakan **Docker**.
Dibuat untuk **UAP Praktikum Cloud Computing** — S1 Universitas Lampung.

## Anggota Kelompok

| No | Nama | NPM |
|----|------|-----|
| 1 | Siva Sinaga | 2417052030 |
| 2 | Khalisha Zahwa N | 2417052020 |
| 3 | Salsabila Yuriska | 2417052025 |
| 4 | Michela Irena H | 2417052009 |

## Gambaran Aplikasi

**AUTORA** adalah sistem sewa mobil dengan dua sisi pengguna:

- **Pelanggan** — melihat katalog mobil, mendaftar/login, mengajukan sewa online, melihat riwayat sewa, dan mengelola profil.
- **Pegawai / Admin** — mengelola data mobil (termasuk upload foto), pelanggan, sewa, pembayaran (dengan bukti transfer), pengembalian, dan menyetujui/menolak pengajuan sewa online.

Fitur lain: tiga level akun pegawai (Super Admin, Admin, Pegawai), audit pegawai yang memvalidasi pembayaran, dan data contoh siap pakai (120 pelanggan, 50 mobil, 100 transaksi sewa).

## Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Backend | PHP 8.2 (mysqli) + Apache |
| Database | MySQL 8.0 |
| Frontend | HTML, CSS, Bootstrap (CDN) |
| Container | Docker + Docker Compose |

## Arsitektur Docker

```
Browser ──:8080──> [ web : php:8.2-apache ] ──jaringan autora_net──> [ db : mysql:8.0 ]
                          │                                                │
                volume uploads_data + mobil_photos                    volume db_data
                (bukti transfer + foto mobil)                 (+ db/init: skema & data awal)
```

| File / Komponen | Fungsi |
|-----------------|--------|
| `Dockerfile` | Membangun image web: base `php:8.2-apache`, pasang ekstensi `mysqli`, salin folder `src/` |
| `compose.yaml` | Menjalankan 2 container (`web` dan `db`), jaringan `autora_net`, 3 volume, dan healthcheck database |
| `db/init/*.sql` | Skema dan data awal, otomatis dijalankan **sekali** saat database pertama dibuat |
| `.env.example` | Contoh pengaturan password database (opsional) |
| Volume `db_data` | Menyimpan data MySQL agar tidak hilang saat container dihapus |
| Volume `uploads_data` | Menyimpan bukti transfer (di luar folder web, hanya bisa dibuka lewat halaman yang butuh login) |
| Volume `mobil_photos` | Menyimpan foto mobil yang diupload admin |

## Prasyarat

- Git
- Docker Desktop (Windows/Mac) atau Docker Engine + Docker Compose (Linux), dalam keadaan **berjalan**

Cek instalasi:

```bash
docker --version
docker compose version
```

## Cara Menjalankan

```bash
# 1. Clone repository
git clone https://github.com/Khalishazahwa15/rental_mobil_autora.git
cd rental_mobil_autora

# 2. (Opsional) ganti password database
cp .env.example .env

# 3. Build image dan jalankan container
docker compose up -d --build
```

Tunggu sekitar 30–60 detik pada saat pertama kali, karena MySQL sedang mengimpor data awal. Cek statusnya:

```bash
docker compose ps                 # status db harus "healthy"
docker compose logs -f db         # tunggu "ready for connections" (Ctrl+C untuk keluar)
```

Setelah itu buka **http://localhost:8080** di browser.

> Tampilan memakai Bootstrap dari CDN, jadi butuh koneksi internet.

## Akun untuk Login

**Pegawai / Admin** (login lewat menu login pegawai):

| Username | Password | Role |
|----------|----------|------|
| `agus` | `admin123` | Super Admin |
| `lina` | `admin456` | Admin |
| `rian` | `admin789` | Pegawai |

**Pelanggan:** buat akun sendiri lewat menu **Daftar** di halaman utama.

## Tahapan Build Image dan Menjalankan Container

1. **Build image web** dari `Dockerfile`:
   `docker build -t autora-web:1.0 .` (otomatis dilakukan oleh `docker compose up --build`)
2. **Pull image database** `mysql:8.0` dari Docker Hub (otomatis).
3. **Buat jaringan dan volume**, lalu jalankan container `db`. Healthcheck menunggu MySQL siap.
4. **Jalankan container `web`** setelah `db` berstatus *healthy*, dengan port host `8080` → port container `80`.
5. Akses aplikasi di **http://localhost:8080**.

## Perintah Docker yang Berguna

```bash
docker compose ps                 # lihat status container
docker compose logs -f web        # lihat log web
docker compose stop               # hentikan container (data tetap)
docker compose down               # hapus container (data di volume tetap)
docker compose down -v            # hapus container + volume (data kembali ke awal)
docker images                     # daftar image
docker volume ls                  # daftar volume
docker compose exec db mysql -uroot -proot_pass autora   # masuk ke database
```

## Troubleshooting

| Masalah | Solusi |
|---------|--------|
| `docker: command not found` | Docker belum terpasang atau Docker Desktop belum dibuka |
| Port 8080 sudah dipakai | Ubah `"8080:80"` di `compose.yaml`, misalnya `"8081:80"` |
| Web error koneksi database di awal | Tunggu sampai db *healthy* (`docker compose ps`), lalu refresh |
| Data awal tidak masuk / ingin reset | `docker compose down -v` lalu `docker compose up -d --build` |
| Upload gambar gagal | Pastikan file JPG/PNG/WEBP dan ukuran maksimal 2 MB |

## Struktur Repository

```
.
├── Dockerfile
├── compose.yaml
├── .env.example
├── .dockerignore
├── .gitignore
├── README.md
├── db/
│   └── init/        # skema + data awal (otomatis dimuat saat database pertama dibuat)
└── src/             # kode aplikasi PHP, CSS, dan gambar
```

## Catatan

- Password bawaan di `compose.yaml` dan `.env.example` hanya untuk keperluan tugas.
- Data database dan upload tersimpan di volume Docker lokal.
