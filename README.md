# Nusantara Plate

Portal web dokumentasi kuliner tradisional Nusantara untuk mencatat resep autentik, cerita asal-usul hidangan, narasumber keluarga, dan galeri foto makanan khas dari berbagai daerah di Indonesia.

Proyek ini dibuat untuk UAS Pemrograman Web menggunakan PHP Native, MySQL/MariaDB (XAMPP), HTML/CSS responsif, serta JavaScript.

## Teknologi yang Digunakan

- **Backend & Database:** PHP Native (PDO prepared statements, CSRF token, session timeout 30 menit), MySQL / MariaDB (`utf8mb4`).
- **Frontend & Tipografi:** HTML5 semantik, CSS kustom responsif, font **Fraunces** dan **Plus Jakarta Sans** (Google Fonts), ilustrasi latar rempah & alat masak SVG.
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

### Tahap 2 (Selesai)
- Halaman Register (`register.php`) satu kolom vertikal dengan validasi ganda (JavaScript real-time + PHP server-side): nama huruf & spasi, username unik 4–20 karakter, alamat, telepon `08`/`+62` (10–13 digit), email unik, password minimal 8 karakter + konfirmasi dengan ikon mata.
- Endpoint captcha gambar SVG dinamis (`captcha.php`) tersimpan di session tanpa ketergantungan ekstensi GD, lengkap dengan tombol **Ganti Kode**.
- Upload foto profil (`uploads/users/`) dengan cek tipe MIME asli (`finfo`, hanya JPG/PNG maksimal 2 MB) dan modal pemotong foto 1:1 bergaya media sosial berbasis HTML5 Canvas + Vanilla JS.

### Tahap 3 (Selesai)
- Halaman Login (`login.php`) satu kolom vertikal dengan ikon mata, verifikasi `password_verify()`, proteksi CSRF, penolakan akun `nonaktif`, serta blokir sementara 15 menit setelah 5 kali salah berturut-turut melalui tabel `login_attempts`.
- Endpoint Logout (`logout.php`) yang menghapus session dan cookie secara aman.
- Proteksi 3 segmen pengguna: `user/dashboard.php` (dilindungi `require_login`) dan `admin/dashboard.php` (dilindungi `require_admin` dengan halaman **Akses Ditolak 403** untuk user biasa), lengkap dengan navbar dinamis untuk Tamu, Anggota, dan Admin.
- Desain UI Figma: https://www.figma.com/design/xTcc8XWVwkWA8hsK93Af2r

### Tahap 4 (Selesai)
- Halaman **Tentang Kami** (`tentang.php`) berisi profil portal, tujuan & prinsip arsip bernomor, statistik langsung dari database, persebaran resep per daerah (tautan filter ke daftar artikel), serta daftar pengelola dan kontributor terdaftar.
- Halaman **Galeri Publik** (`galeri.php`) menampilkan grid foto makanan 3 kolom dengan pagination 9 item per halaman, pencarian kata kunci, filter daerah dan jenis makanan, serta klik foto langsung untuk membuka tampilan besar (modal aksesibel).
- Halaman **Artikel Publik** (`artikel.php`) menampilkan daftar resep terpublikasi dengan pencarian kata kunci, filter daerah & jenis makanan, bilah kategori cepat, pengurutan (Terbaru, Paling Banyak Dibaca, Waktu Masak Tercepat), dan pagination.
- Halaman **Detail Artikel** (`detail-artikel.php`) menampilkan foto besar, cerita asal-usul, spesifikasi resep (porsi, waktu masak, kesulitan, narasumber), daftar bahan dengan checklist interaktif, langkah memasak bernomor, info penulis, resep terkait, dan pencatatan jumlah pembaca (`views`) otomatis per sesi.
- Integrasi tautan dari Beranda, navbar utama (`Beranda`, `Tentang`, `Artikel`, `Galeri`, `Kontak`), dan tabel dashboard menuju halaman publik terkait.

### Tahap 5 (Selesai)
- Navigasi segmen User (`includes/user_nav.php`) dan pembaruan Dashboard User (`user/dashboard.php`) dengan pintasan langsung ke **Resep Saya**, **Galeri Saya**, dan **Edit Profil**.
- Halaman **Edit Profil & Ganti Password** (`user/profil.php`) untuk memperbarui nama, telepon, alamat, foto profil (dengan pemotong foto 1:1, pratinjau sebelum unggah, dan opsi hapus foto), serta ganti password dengan verifikasi password lama (`password_verify()`).
- Halaman **CRUD Galeri Saya** (`user/galeri.php`) dan **CRUD Resep Saya** (`user/resep.php`) lengkap dengan validasi ganda JS + PHP sesuai PRD Bagian 6.2 (judul, daerah, jenis, asal-usul minimal 100 karakter dengan penghitung huruf, bahan & langkah per baris, porsi, waktu masak, kesulitan, narasumber, dan foto JPG/PNG maks 2 MB).
- Perlindungan kepemilikan data ketat (`WHERE id = :id AND user_id = :uid`) sehingga perubahan atau penghapusan konten milik user lain lewat manipulasi URL ditolak oleh server, serta dialog konfirmasi hapus menggunakan **SweetAlert2**.

### Tahap 6 (Selesai)
- Navigasi segmen Admin (`includes/admin_nav.php`) dan pembaruan **Dashboard Admin** (`admin/dashboard.php`) dengan 4 kartu statistik interaktif, **3 grafik Chart.js** langsung dari database (Pendaftar per Bulan, Artikel per Jenis Makanan, dan Persebaran Resep per Daerah), serta tabel 5 akun & 5 resep terbaru.
- **CRUD User** (`admin/users.php`) dengan tabel interaktif DataTables, tambah/edit akun, ubah role, reset password opsional, tombol cepat **Aktifkan / Nonaktifkan** akun, hapus akun beserta pembersihan file foto terkait, dan proteksi diri agar admin tidak menghapus/menonaktifkan akunnya sendiri.
- **CRUD Artikel** (`admin/articles.php`) dan **CRUD Galeri** (`admin/gallery.php`) lintas semua kontributor dengan tabel interaktif DataTables, moderasi status artikel (`publish`/`pending`), dukungan **album multi-foto (hingga 5 foto per 1 artikel / 1 item galeri)** melalui tabel `article_photos` dan `gallery_photos`, serta konfirmasi hapus SweetAlert2.
- **Daftar Pesan Masuk** (`admin/messages.php`) dari formulir Contact Us dalam tabel DataTables dengan tombol balas email dan hapus pesan.

### Tahap 7 (Selesai)
- **Komentar & Rating 1 sampai 5 Bintang** (`detail-artikel.php`, tabel `comments`): user login dapat memberi rating bintang dan ulasan, melihat rata-rata rating resep, serta menghapus komentarnya sendiri (atau oleh admin).
- **Resep Favorit & Suka** (`detail-artikel.php`, `user/favorit.php`, tabel `favorites` & `likes`): tombol simpan favorit dan tanda suka di halaman detail resep, ditambah halaman khusus **Resep Favorit** pada menu anggota dan kartu statistik di Dashboard User.
- **Penghitung Jumlah Porsi** (`detail-artikel.php`, `assets/js/main.js`): pengatur jumlah porsi (`-`/`+`/`Reset`) yang otomatis menghitung ulang takaran angka pada daftar bahan secara real-time.
- **Export Data Admin** (`admin/export.php`): unduh data pengguna dan artikel resep dalam format **Excel (`.xls`)** maupun laporan siap cetak **PDF** langsung dari Dashboard Admin, Kelola User, dan Kelola Artikel.

### Tahap 8 (Selesai)
- **Penguatan Keamanan Server & HTTP:** penambahan `.htaccess` di root (menonaktifkan directory listing, memblokir akses langsung ke `database.sql`, `prd.md`, `config/database.php`, dan `.git`), `includes/.htaccess` (memblokir akses HTTP langsung ke file helper PHP), `uploads/.htaccess` (menonaktifkan eksekusi PHP/skrip di folder unggahan), serta header keamanan HTTP (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`) pada `includes/header.php`.
- **Konfigurasi Bahasa Repositori:** penambahan `.gitattributes` agar seluruh file `.php` terdeteksi konsisten sebagai PHP di GitHub.
- **Audit Kode & Pengujian Menyeluruh:** pemeriksaan sintaks seluruh 29 file PHP (`php -l`) dan 3 file JavaScript (`node --check`), audit token CSRF pada semua form `POST`, penamaan file lowercase, serta pengujian otomatis terhadap seluruh **14 kriteria penerimaan** pada `prd.md` langsung di Apache dan MySQL XAMPP.

## Struktur Proyek

```text
pemrograman-web-UAS/
├── admin/
│   ├── articles.php
│   ├── dashboard.php
│   ├── export.php
│   ├── gallery.php
│   ├── messages.php
│   └── users.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── images/
│   │   └── culinary-pattern.svg
│   └── js/
│       ├── admin.js
│       ├── animations.js
│       └── main.js
├── config/
│   ├── database.example.php
│   └── database.php
├── includes/
│   ├── .htaccess
│   ├── admin_nav.php
│   ├── auth.php
│   ├── crop_modal.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── user_nav.php
├── uploads/
│   ├── .htaccess
│   ├── articles/
│   ├── gallery/
│   └── users/
├── user/
│   ├── dashboard.php
│   ├── favorit.php
│   ├── galeri.php
│   ├── profil.php
│   └── resep.php
├── .gitattributes
├── .gitignore
├── .htaccess
├── artikel.php
├── captcha.php
├── database.sql
├── detail-artikel.php
├── galeri.php
├── index.php
├── login.php
├── logout.php
├── prd.md
├── README.md
├── register.php
└── tentang.php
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
