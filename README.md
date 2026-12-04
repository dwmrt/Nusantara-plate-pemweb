# Nusantara Plate

Portal web dokumentasi kuliner tradisional Nusantara untuk mencatat resep autentik, cerita asal-usul hidangan, narasumber keluarga, dan galeri foto makanan khas dari berbagai daerah di Indonesia.

Proyek ini dibuat untuk UAS Pemrograman Web menggunakan PHP Native, MySQL/MariaDB (XAMPP), HTML/CSS responsif bertema **Batik Nila & Kain Mori**, serta JavaScript.

## Teknologi yang Digunakan

- **Backend & Database:** PHP Native (PDO prepared statements, CSRF token, session timeout 30 menit), MySQL / MariaDB (`utf8mb4`).
- **Frontend & Tipografi:** HTML5 semantik, CSS kustom responsif bertema Batik Nila & Kain Mori, font **Fraunces** dan **Plus Jakarta Sans** (Google Fonts), ilustrasi latar rempah & alat masak SVG.
- **Interaksi & Animasi:** Vanilla JavaScript (slider otomatis 4,5 detik, navbar scroll-spy, modal aksesibel, validasi form, `IntersectionObserver`), ditambah **GSAP + ScrollTrigger**, **Motion**, dan **Lenis** via CDN.

## Status Pengerjaan

### Tahap 1 (Selesai)
- Skema dan data demo `database.sql` (database `nusantara_plate` berisi tabel utama `users`, `articles`, `gallery`, `messages`, serta tabel pendukung `login_attempts`, `comments`, `favorites`, `likes`).
- Konfigurasi koneksi database (`config/database.php` + template `config/database.example.php`) dan helper keamanan/utilitas (`includes/auth.php`, `includes/functions.php`).
- Halaman Beranda (`index.php`) dengan fitur:
  - Pencarian kata kunci serta filter daerah dan jenis makanan.
  - Slider otomatis tanpa library eksternal (CSS + Vanilla JS) di Hero (5 resep terbaru) dan Galeri (5 foto terbaru) dengan interval 4,5 detik, pause on hover/fokus, tombol panah, dan titik indikator.
  - Section Makanan Khas Pilihan, Resep Terbaru, Galeri Kuliner Daerah, Tentang Nusantara Plate (menampilkan jumlah data nyata dari database), dan formulir **Contact Us** (`#kontak`) dengan validasi JS + PHP serta penyimpanan ke tabel `messages`.
  - Modal detail resep dan rincian foto galeri yang mendukung keyboard (`Escape`) dan manajemen fokus.
  - Navbar responsif dengan perpindahan status aktif otomatis berdasarkan klik, hash URL, dan posisi scroll.
  - Animasi halus (Lenis smooth scroll, GSAP ScrollTrigger judul muncul per kata, Motion card entrance & hover, fade-in section via `IntersectionObserver`) yang otomatis nonaktif pada `prefers-reduced-motion: reduce`.

### Tahap 2 sampai 8 (Rencana Sesuai `prd.md`)
- **Tahap 2:** Halaman Register (`register.php`) dengan validasi lengkap JS & PHP, captcha, dan upload foto profil.
- **Tahap 3:** Login (`login.php`), Logout (`logout.php`), batas 5 kali gagal login, cek status akun nonaktif, dan proteksi 3 segmen.
- **Tahap 4:** Halaman publik penuh (Tentang Kami, Galeri dengan pagination 9 item/halaman, Daftar & Detail Artikel).
- **Tahap 5:** Dashboard & CRUD User Login (`user/`).
- **Tahap 6:** Dashboard & CRUD Admin (`admin/`) dengan Chart.js, DataTables, dan manajemen Pesan Masuk.
- **Tahap 7 & 8:** Fitur tambahan (komentar & rating, favorit, cetak resep, export) serta pengujian 14 kriteria penerimaan.

## Struktur Proyek

```text
pemrograman-web-UAS/
├── admin/                     # Halaman segmen Admin (Tahap 6)
├── assets/
│   ├── css/style.css          # Stylesheet tema Batik Nila & Kain Mori
│   ├── images/
│   │   └── culinary-pattern.svg # Pola latar garis kuliner & rempah Nusantara
│   └── js/
│       ├── animations.js      # Integrasi Lenis, GSAP ScrollTrigger, dan Motion
│       └── main.js            # Menu mobile, scroll-spy, slider, modal, validasi form
├── config/
│   ├── database.example.php   # Template koneksi database (disimpan di Git)
│   └── database.php           # Koneksi database lokal (diabaikan .gitignore)
├── includes/
│   ├── auth.php               # Session, timeout 30 menit, proteksi role, CSRF
│   ├── footer.php             # Footer minimalis, kerangka modal, pemuatan skrip
│   ├── functions.php          # Escape XSS, format tanggal, ikon SVG, upload foto
│   └── header.php             # Head, Google Fonts, dan navigasi utama
├── uploads/                   # Foto unggahan lokal (diabaikan .gitignore)
│   ├── articles/              # Foto artikel resep (10 file demo lokal)
│   └── gallery/               # Foto galeri kuliner (10 file demo lokal)
├── user/                      # Halaman segmen User Login (Tahap 5)
├── database.sql               # Skema database nusantara_plate + data demo
├── index.php                  # Halaman Beranda
├── prd.md                     # Product Requirements Document
└── README.md                  # Dokumentasi proyek
```

## Cara Menjalankan di XAMPP

1. Clone atau simpan folder proyek di `C:\xampp\htdocs\pemrograman-web-UAS`.
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Salin `config/database.example.php` menjadi `config/database.php`, lalu sesuaikan `DB_USER` dan `DB_PASS` jika berbeda dari default XAMPP (`root`, password kosong).
4. Import `database.sql` ke MySQL:
   - Melalui phpMyAdmin: buka tab **SQL**, salin seluruh isi `database.sql`, lalu klik **Go** (atau gunakan tab **Import**).
   - Atau melalui PowerShell:
     ```powershell
     Get-Content C:\xampp\htdocs\pemrograman-web-UAS\database.sql -Raw | C:\xampp\mysql\bin\mysql.exe -u root
     ```
5. *(Opsional untuk tampilan foto demo)* Buat folder `uploads/articles/` dan `uploads/gallery/`, lalu masukkan gambar `.jpg` sesuai nama file yang tercatat di `database.sql` (jika belum diisi, aplikasi otomatis menampilkan placeholder keterangan).
6. Buka `http://localhost/pemrograman-web-UAS/` di browser.

## Catatan Deployment ke Hosting

1. Buat database dan user MySQL melalui panel hosting (misalnya cPanel / hPanel), lalu catat `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.
2. Pilih database tersebut di phpMyAdmin hosting, lalu import `database.sql` (jika hosting membatasi hak `CREATE DATABASE`, hapus atau komentari baris `CREATE DATABASE` dan `USE nusantara_plate;` di bagian atas file sebelum import).
3. Salin `config/database.example.php` menjadi `config/database.php` di server hosting, lalu isi kredensial MySQL dari panel hosting.
4. Unggah folder `uploads/articles/` dan `uploads/gallery/` secara terpisah melalui File Manager atau FTP (karena `uploads/` diabaikan `.gitignore`) dan pastikan izin folder bernilai `755`.
5. Pastikan hosting menggunakan PHP 8.0 ke atas dengan ekstensi `pdo_mysql` dan `fileinfo` aktif, serta aktifkan HTTPS agar cookie sesi otomatis berjalan dengan flag `secure`.

## Akun Demo (`database.sql`)

| Role | Nama | Username | Email | Password |
| --- | --- | --- | --- | --- |
| Admin | Admin Nusantara | `admin_nusantara` | `admin@nusantaraplate.id` | `Admin1234` |
| User | Elise Zakaria | `elise_zakaria` | `zakaria_elise@example.com` | `User1234` |
| User | Anya Butler | `anya_butler` | `anyabutler06@example.com` | `User1234` |
| User | Katie Fraser | `katie_fraser` | `katie.fraser@example.com` | `User1234` |
| User | Steven Maxwell | `steven_maxwell` | `steven7@example.com` | `User1234` |
| User | Grace Franklin | `grace_franklin` | `grace.franklin@example.com` | `User1234` |
