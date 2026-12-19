# Daftar Nama Obat — Sistem Inventaris Obat & Ruangan Rumah Sakit

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/Database-SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white)
![Frontend](https://img.shields.io/badge/Frontend-HTML%20%7C%20CSS%20%7C%20JS-0f766e?style=flat-square)
![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)

Aplikasi web dinamis untuk pencatatan **Nama Obat**, pemantauan **ketersediaan stok & kedaluwarsa**, serta **manajemen ruangan pada setiap rumah sakit**. Dibangun ringan, responsif, dan **100% offline-ready** (tanpa framework berat, tanpa CDN eksternal, dan tanpa perlu setup server database manual).

> **Catatan / Disclaimer Data Simulasi:** Seluruh data stok, harga, kategori, catatan obat, dan contoh rumah sakit/ruangan pada aplikasi ini dibuat **semata-mata untuk keperluan pembelajaran dan portofolio**, bukan data operasional atau inventaris resmi dari rumah sakit mana pun.

---

## Tangkapan Layar

> Simpan tangkapan layar aplikasi di folder `screenshots/` lalu hapus komentar di bawah agar tampil di halaman GitHub:
>
> - `screenshots/dashboard.png` — Ringkasan dashboard & sebaran ruangan
> - `screenshots/tabel-obat.png` — Tabel obat tersedia dengan filter bertingkat & tombol stok cepat
> - `screenshots/ruangan.png` — Manajemen ruangan per rumah sakit

<!--
| Dashboard | Tabel Obat Tersedia | Manajemen Ruangan |
| :---: | :---: | :---: |
| ![Dashboard](screenshots/dashboard.png) | ![Tabel Obat](screenshots/tabel-obat.png) | ![Ruangan](screenshots/ruangan.png) |
-->

---

## Fitur Utama

- **Dashboard Interaktif (`index.php`)**
  - Ringkasan total jenis obat, obat tersedia (aman), peringatan kedaluwarsa (≤30 hari / sudah kedaluwarsa), dan estimasi nilai stok.
  - Daftar obat yang perlu perhatian segera (Habis, Menipis, Hampir Kedaluwarsa, Kedaluwarsa).
  - Grafik batang distribusi obat per kategori.
  - Kartu ringkasan **Sebaran Rumah Sakit & Ruangan** dengan tautan filter cepat.
- **Tabel Obat Yang Tersedia (`obat.php`)**
  - Pencarian instan (real-time JavaScript) & pencarian server-side (nama obat, generik, kode, produsen, rak, RS, ruangan).
  - Filter bertingkat (*cascading*) **Rumah Sakit → Ruangan**, serta filter Kategori, Golongan, dan Status.
  - Pengurutan kolom (Kode, Nama Obat, Kategori, Ruangan, Harga, Stok, Kedaluwarsa) dan paginasi.
  - **Update stok cepat (+ / −)** langsung dari tabel tanpa reload halaman (AJAX `fetch()` ke `stok.php`).
  - Ringkasan otomatis jumlah jenis obat, unit stok, dan nilai persediaan sesuai filter aktif.
  - Dukungan **Cetak** (`@media print`) dan **Export CSV**.
- **CRUD Obat Lengkap (`tambah.php`, `edit.php`, `detail.php`, `hapus.php`)**
  - Saran kode obat otomatis (`OBT-013`, dst.).
  - Format input Rupiah otomatis & preview status stok langsung saat mengisi formulir.
  - Modal konfirmasi khusus sebelum menghapus data (tanpa `alert()`/`confirm()` bawaan browser).
- **Manajemen Rumah Sakit & Ruangan (`rumah_sakit.php`, `ruangan.php`)**
  - Kelola daftar rumah sakit beserta ringkasan jumlah ruangan, item obat, dan total unit stok.
  - Kelola ruangan per rumah sakit (*Gudang Farmasi, Apotek Rawat Jalan/Inap, IGD, ICU, Poli/Klinik, Ruang Operasi, Depo Farmasi*, dll.) lengkap dengan lantai/gedung dan penanggung jawab.
  - Proteksi relasi: rumah sakit yang masih memiliki ruangan dan ruangan yang masih berisi obat tidak dapat dihapus sembarangan.
- **Kelola Kategori Obat (`kategori.php`)**
  - Tambah, edit, dan hapus kategori dengan label warna khusus serta proteksi relasi obat.
- **Export CSV (`export.php`)**
  - Format UTF-8 BOM dengan pemisah `;` agar langsung rapi saat dibuka di Microsoft Excel, mengikuti filter yang sedang aktif.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.x (native, tanpa framework) + PDO (`pdo_sqlite`)
- **Database:** SQLite (auto-create & auto-seed saat pertama kali dijalankan) + skema referensi MySQL/MariaDB ([`database.sql`](database.sql))
- **Frontend:** HTML5, CSS3 (Grid/Flexbox responsif & print stylesheet), Vanilla JavaScript (ES6+, `fetch()` API)
- **Ikon:** Inline SVG ringan (100% offline, tanpa ketergantungan CDN)

---

## Praktik Keamanan Dasar

- **Anti SQL Injection:** seluruh query memakai *prepared statements* PDO.
- **Anti XSS:** seluruh output teks melalui helper `e()` (`htmlspecialchars`).
- **Proteksi CSRF:** setiap form `POST` dan request AJAX `stok.php` diverifikasi dengan token CSRF (`hash_equals`).
- **Proteksi Folder Internal:** `router.php`, `data/.htaccess`, dan `data/index.php` memblokir akses web langsung ke `data/`, `config/`, `includes/`, file `.sqlite`, dan `.sql`.

---

## Persyaratan

- **PHP 8.0+** (disarankan PHP 8.1/8.2/8.3)
- Ekstensi PHP `pdo_sqlite` dan `mbstring` aktif

---

## Cara Menjalankan

File database lokal (`data/obat.sqlite`) beserta data contoh awal akan **dibuat otomatis** saat aplikasi pertama kali diakses (file database tidak di-commit ke Git).

### 1. Menggunakan PowerShell Script (Windows)

```powershell
git clone https://github.com/krismayantoalponsius58-dotcom/daftar-nama-obat.git
cd daftar-nama-obat
.\start.ps1
```

Secara default memakai port **`8001`** (otomatis mencari port kosong berikutnya jika sedang dipakai). Untuk menentukan port lain:

```powershell
.\start.ps1 -Port 8080
```

Buka browser ke **`http://localhost:8001`**.

### 2. PHP Built-in Server (Linux / macOS / Windows Manual)

```bash
php -S localhost:8001 router.php
```

> Pengguna XAMPP di Windows dapat memanggil: `C:\xampp\php\php.exe -S localhost:8001 router.php`.

### 3. XAMPP / Laragon (Apache)

1. Salin folder proyek ke `C:\xampp\htdocs\Daftar Nama Obat` (atau `C:\laragon\www\Daftar Nama Obat`).
2. Nyalakan modul **Apache** (MySQL tidak wajib karena memakai SQLite).
3. Buka browser ke `http://localhost/Daftar%20Nama%20Obat/`.

---

## Struktur Folder

```text
Daftar Nama Obat/
├── assets/
│   ├── css/style.css       # Tema apotek modern responsif & stylesheet cetak
│   └── js/app.js           # AJAX stok +/-, filter live, cascading dropdown, modal, toast
├── config/
│   └── database.php        # Koneksi PDO SQLite, migrasi otomatis & data contoh
├── data/
│   ├── .htaccess           # Blokir akses web langsung ke database (Apache)
│   └── index.php           # Guard folder data
├── includes/
│   ├── header.php          # Layout sidebar & topbar
│   ├── footer.php          # Footer, modal konfirmasi & toast container
│   └── helpers.php         # Helper escape, CSRF, format Rupiah/tanggal, status, ikon SVG
├── screenshots/            # Tempat menyimpan tangkapan layar untuk README
├── index.php               # Dashboard & ringkasan
├── obat.php                # Tabel Obat Yang Tersedia
├── tambah.php              # Form tambah obat baru
├── edit.php                # Form edit obat
├── detail.php              # Detail lengkap obat
├── hapus.php               # Endpoint POST hapus obat
├── stok.php                # Endpoint JSON update cepat stok (+/-)
├── rumah_sakit.php         # Master data rumah sakit
├── ruangan.php             # Manajemen ruangan per rumah sakit
├── kategori.php            # Kelola kategori obat
├── export.php              # Export CSV sesuai filter
├── router.php              # Router PHP built-in server (keamanan folder internal)
├── database.sql            # Skema referensi MySQL/MariaDB
├── start.ps1               # Launcher PowerShell (deteksi PHP & port otomatis)
├── .gitignore              # Mengabaikan file database lokal & log
├── LICENSE                 # Lisensi MIT
└── README.md               # Dokumentasi proyek
```

---

## Rencana Pengembangan Selanjutnya (Roadmap)

- [ ] Autentikasi login & manajemen hak akses (`Admin`, `Apoteker`, `Petugas Ruangan`) dengan `password_hash()`.
- [ ] Riwayat mutasi stok (obat masuk, keluar, dan transfer antar ruangan).
- [ ] Dukungan stok multi-ruangan untuk satu kode obat yang sama.
- [ ] Dashboard laporan bulanan & grafik tren pemakaian obat.

---

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](LICENSE).
