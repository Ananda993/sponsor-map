# SponsorMap

Aplikasi web untuk mencatat, mengelola, dan memetakan calon sponsor atau perusahaan yang sudah dihubungi menggunakan peta gratis (OpenStreetMap + Leaflet.js).

## Teknologi yang Digunakan

- **PHP Native** (Tanpa framework)
- **MySQL / MariaDB**
- **Bootstrap 5** - Untuk UI yang responsif
- **Leaflet.js** - Library peta interaktif
- **OpenStreetMap** - Sumber peta gratis
- **JavaScript Vanilla** - Untuk interaksi peta

## Persyaratan Sistem

- Web Server (Apache/Nginx) - Disarankan XAMPP atau Laragon
- PHP 7.4 atau lebih baru
- MySQL 5.7 atau MariaDB 10.2 atau lebih baru
- Browser modern (Chrome, Firefox, Edge, Safari)

## Cara Installasi

### 1. Clone atau Extract Project

Salin semua file ke dalam folder project di web server Anda. Misalnya:
- XAMPP: `C:\xampp\htdocs\sponsormap`
- Laragon: `C:\laragon\www\sponsormap`

### 2. Import Database

1. Buka phpMyAdmin (biasanya di `http://localhost/phpmyadmin`)
2. Buat database baru dengan nama `sponsormap_db`
3. Pilih database `sponsormap_db`
4. Klik tab **Import**
5. Pilih file `sql/database.sql` yang ada di folder project
6. Klik **Go** untuk menjalankan import

Atau via command line:
```bash
mysql -u root -p sponsormap_db < sql/database.sql
```

### 3. Konfigurasi Database

Buka file `config/database.php` dan sesuaikan konfigurasi koneksi database:

```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sponsormap_db');
```

Ganti nilai-nilai tersebut sesuai dengan konfigurasi database Anda.

### 4. Jalankan Aplikasi

Buka browser dan kunjungi:
```
http://localhost/sponsormap
```

Atau jika menggunakan Laragon dengan virtual host:
```
http://sponsormap.test
```

## Fitur Utama

### Dashboard
- Menampilkan total sponsor
- Statistik sponsor berdasarkan status (Belum Dihubungi, Sudah Dihubungi, Menunggu Respon, Tertarik, Ditolak, Deal)
- Statistik sponsor berdasarkan tier (Bronze, Silver, Gold, Platinum)
- Daftar sponsor yang perlu follow up hari ini atau sudah melewati tanggal follow up

### Sponsor Map
- Menampilkan semua sponsor di peta interaktif
- Marker dengan warna berbeda berdasarkan status
- Popup detail saat marker diklik
- Default location: Denpasar, Bali

### Manajemen Sponsor
- Tambah sponsor baru
- Lihat detail sponsor
- Edit sponsor
- Hapus sponsor (dengan konfirmasi)

### Pencarian & Filter
- Cari berdasarkan nama perusahaan
- Filter berdasarkan tier
- Filter berdasarkan status
- Filter berdasarkan tanggal follow up
- Tombol reset filter

## Catatan Keamanan

- Semua query database menggunakan **PDO Prepared Statement**
- Output HTML menggunakan `htmlspecialchars()` untuk mencegah XSS
- Validasi input untuk field wajib
- Validasi latitude dan longitude harus berupa angka
- Konfirmasi sebelum menghapus data

## Struktur Folder

```
sponsormap/
├── config/
│   └── database.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── map.js
├── includes/
│   ├── header.php
│   ├── navbar.php
│   └── footer.php
├── pages/
│   ├── dashboard.php
│   ├── sponsors.php
│   ├── sponsor_add.php
│   ├── sponsor_edit.php
│   ├── sponsor_detail.php
│   └── sponsor_delete.php
├── sql/
│   └── database.sql
├── index.php
└── README.md
```

## Troubleshooting

### Error: Database connection failed
- Pastikan MySQL server sedang berjalan
- Periksa kredensial database di `config/database.php`
- Pastikan nama database sudah benar

### Error: PDO extension not loaded
- Aktifkan ekstensi PDO di file `php.ini`
- Uncomment baris: `extension=pdo_mysql`
- Restart web server

### Peta tidak muncul
- Pastikan koneksi internet aktif (OpenStreetMap memerlukan koneksi internet)
- Periksa console browser untuk error JavaScript
- Pastikan file Leaflet.js CSS dan JS sudah dimuat

### CSS Bootstrap tidak berfungsi
- Pastikan file Bootstrap CDN accessible
- Periksa console browser untuk error 404

## Lisensi

Aplikasi ini dibuat untuk tujuan pembelajaran dan manajemen sponsor. Gratis digunakan untuk keperluan pribadi atau organisasi.

## Kontak

Jika menemukan bug atau memiliki pertanyaan, silakan periksa ulang konfigurasi dan setup Anda.
