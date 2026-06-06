# 🚗 Aplikasi Rental Mobil
## LKPD Asesmen Sumatif Akhir Semester Genap 2025-2026
### XI RPL 2 — Muh Faqihuddin Assholih, S.Kom

---

## 📋 CARA INSTALASI

### 1. Persiapkan XAMPP / Laragon
- Pastikan Apache dan MySQL sudah berjalan
- Buka phpMyAdmin: `http://localhost/phpmyadmin`

### 2. Import Database
1. Buka phpMyAdmin
2. Klik tab **"SQL"** atau **"Import"**
3. Import file `database.sql` yang ada di folder ini
4. Database `rentalmobil_rpl1` akan otomatis dibuat

### 3. Letakkan File Proyek
- Salin folder `rentalmobil` ke dalam:
  - **XAMPP**: `C:/xampp/htdocs/`
  - **Laragon**: `C:/laragon/www/`

### 4. Konfigurasi Database (jika perlu)
- Buka file `includes/config.php`
- Sesuaikan pengaturan berikut:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');       // Isi jika ada password
define('DB_NAME', 'rentalmobil_rpl1');
```

### 5. Jalankan Aplikasi
- Buka browser: `http://localhost/rentalmobil/`

---

## 🔑 AKUN DEFAULT

| Username | Password | Role     |
|----------|----------|----------|
| admin    | admin123 | Admin    |
| budi     | budi123  | Penyewa  |
| siti     | siti123  | Penyewa  |

---

## 📁 STRUKTUR FOLDER

```
rentalmobil/
├── index.php               ← Halaman login
├── database.sql            ← File database (import dulu!)
├── includes/
│   ├── config.php          ← Konfigurasi database
│   ├── auth.php            ← Helper session/login
│   └── logout.php          ← Proses logout
├── assets/
│   └── css/
│       └── style.css       ← Stylesheet utama
├── admin/
│   ├── sidebar.php         ← Menu sidebar admin
│   ├── dashboard.php       ← Dashboard admin
│   ├── mobil.php           ← Kelola data mobil (CRUD)
│   ├── user.php            ← Kelola data user
│   ├── penyewaan.php       ← Lihat semua penyewaan
│   ├── pengembalian.php    ← Proses pengembalian & denda
│   └── laporan.php         ← Laporan per tanggal
└── penyewa/
    ├── sidebar.php         ← Menu sidebar penyewa
    ├── dashboard.php       ← Dashboard penyewa
    ├── mobil.php           ← Katalog & form sewa mobil
    └── riwayat.php         ← Riwayat penyewaan
```

---

## ✅ FITUR YANG TERSEDIA

### Admin:
- ✅ Login admin
- ✅ Dashboard dengan statistik
- ✅ CRUD Data Mobil
- ✅ Kelola Data User
- ✅ Lihat semua penyewaan
- ✅ Proses pengembalian mobil
- ✅ Hitung denda otomatis (50%/hari telat)
- ✅ Laporan penyewaan per tanggal

### Penyewa:
- ✅ Login penyewa
- ✅ Katalog mobil (grid view)
- ✅ Form sewa dengan estimasi biaya
- ✅ Validasi stok mobil
- ✅ Riwayat penyewaan

### Database:
- ✅ Stored Procedure `sewa_mobil()`
- ✅ Stored Procedure `kembalikan_mobil()`
- ✅ Function `status_mobil()`
- ✅ Stok mobil otomatis berkurang saat sewa
- ✅ Stok mobil otomatis bertambah saat kembali
- ✅ Denda keterlambatan otomatis

---

## 📝 TUGAS TAMBAHAN (Sudah Diimplementasikan)

1. ✅ **Fitur pengembalian mobil** → `/admin/pengembalian.php`
2. ✅ **Denda keterlambatan** → 50% harga sewa per hari, dihitung otomatis via Stored Procedure
3. ✅ **Laporan penyewaan per tanggal** → `/admin/laporan.php`

---

*Selamat mengerjakan! 🎉*
