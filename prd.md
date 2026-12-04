# Product Requirements Document (PRD)

## 1. Ringkasan Produk

**Nusantara Plate** adalah portal web untuk mendokumentasikan dan membagikan kuliner tradisional Nusantara bagi masyarakat umum dan pecinta masakan daerah. Anggota mengunggah foto makanan khas daerah ke galeri, serta menulis artikel berisi resep autentik dan cerita asal-usul makanannya. Admin mengelola seluruh anggota dan konten, serta memantau perkembangan portal lewat dashboard laporan.

Website dibagi menjadi tiga segmen pengguna sesuai ketentuan UAS, yaitu Tamu, User Login, dan Admin.

## 2. Tujuan dan Indikator Keberhasilan

### 2.1 Tujuan

Website ini bertujuan melestarikan resep dan cerita makanan tradisional dari berbagai daerah dalam satu tempat yang mudah dicari, serta memudahkan anggota berbagi resep warisan keluarga lengkap dengan narasumbernya. Selain itu, sistem ini memberi admin alat untuk mengelola anggota dan konten tanpa mengubah database secara manual, sekaligus memenuhi seluruh ketentuan UAS meliputi tiga segmen pengguna, CRUD, dashboard admin, dan form register dengan validasi lengkap.

### 2.2 Indikator Keberhasilan

Proyek dinyatakan berhasil apabila ketiga segmen berjalan dengan hak akses yang terpisah dan tidak bisa ditembus lewat URL langsung. Semua validasi form register harus bekerja dan menampilkan pesan error yang jelas. Fitur CRUD user, artikel resep, dan galeri harus berjalan tanpa error pada saat demo. Pengunjung harus dapat menemukan makanan berdasarkan daerah, jenis, atau kata kunci, serta dashboard admin menampilkan statistik, grafik, dan tabel dari data yang sebenarnya.

## 3. Peran Pengguna

**Tamu (Pengunjung yang belum login)**

Tamu memiliki hak akses untuk melihat galeri dan artikel, mencari resep, mendaftar, dan login. Tamu tidak bisa menambah atau mengubah data.

**User (Anggota kontributor yang sudah login, role = user)**

User memiliki hak akses ke dashboard pribadi, edit profil, serta melakukan CRUD galeri dan artikel resep milik sendiri.

**Admin (Pengelola portal, role = admin)**

Admin memiliki hak akses ke dashboard laporan, CRUD semua user, artikel, dan foto, serta melihat pesan Contact Us.

## 4. Ruang Lingkup

### 4.1 Termasuk

Ruang lingkup proyek mencakup halaman publik, register, login, dan logout, serta galeri foto makanan khas daerah dan artikel resep dengan cerita asal-usul. Sistem juga dilengkapi pencarian dan filter berdasarkan daerah serta jenis makanan, dashboard dan CRUD untuk user dan admin, upload foto dengan validasi, captcha, pagination, serta tampilan responsif (HP dan desktop) dengan tema Batik Nila & Kain Mori bernuansa kuliner tradisional.

### 4.2 Tidak Termasuk

Proyek ini tidak mencakup fitur jual beli makanan, pembayaran, pemesanan online, aplikasi mobile native, maupun fitur video streaming.

## 5. Kebutuhan Fungsional

### 5.1 Segmen Tamu (Prioritas: Wajib)

**FR-01 — Beranda:** Menampilkan hero, makanan khas pilihan, resep terbaru, dan galeri terbaru.

**FR-02 — Profil Portal:** Menampilkan informasi tentang Nusantara Plate, tujuan, dan tim pengelola.

**FR-03 — Galeri Publik:** Menampilkan grid foto makanan, pagination 9 item per halaman, filter per daerah dan jenis, serta klik foto untuk membuka tampilan besar.

**FR-04 — Artikel Publik:** Menampilkan daftar artikel, pencarian, serta filter daerah dan jenis makanan.

**FR-05 — Detail Artikel:** Menampilkan foto, cerita asal-usul, daftar bahan, langkah memasak, porsi, waktu masak, tingkat kesulitan, narasumber, dan penulis.

**FR-06 — Contact Us:** Menyediakan form nama, email, dan pesan yang disimpan ke database dengan validasi.

**FR-07 — Register:** Menyediakan pendaftaran akun dengan validasi lengkap sesuai aturan pada Bagian 6.

**FR-08 — Login:** Menyediakan fitur masuk dengan email dan password, opsi show/hide password, serta batas 5 kali salah.

### 5.2 Segmen User Login (Prioritas: Wajib)

**FR-10 — Dashboard User:** Menampilkan data profil, jumlah artikel dan foto miliknya, serta artikel terbaru miliknya.

**FR-11 — Edit Profil:** Memungkinkan user mengubah nama, alamat, telp, foto, dan mengganti password dengan memasukkan password lama.

**FR-12 — CRUD Galeri Milik Sendiri:** Memungkinkan user menambah, melihat, mengedit, dan menghapus foto makanan (nama makanan, daerah asal, jenis, deskripsi).

**FR-13 — CRUD Artikel Resep Milik Sendiri:** Memungkinkan user menambah, melihat, mengedit, dan menghapus resep (judul, daerah, jenis, cerita asal-usul, bahan, langkah, porsi, waktu masak, tingkat kesulitan, narasumber, foto).

**FR-14 — Logout & Konfirmasi:** Menyediakan fitur logout akun dan konfirmasi sebelum menghapus data.

### 5.3 Segmen Admin (Prioritas: Wajib)

**FR-20 — Dashboard Admin:** Menampilkan kartu statistik (user, artikel, foto, pesan), grafik pendaftar per bulan, grafik resep per daerah, grafik artikel per jenis makanan, serta tabel 5 user dan 5 artikel terbaru.

**FR-21 — CRUD User:** Memungkinkan admin menambah, mengedit, menghapus, mengaktifkan atau menonaktifkan akun, serta mengubah role.

**FR-22 — CRUD Artikel:** Memungkinkan admin mengelola artikel dari semua user.

**FR-23 — CRUD Foto Galeri:** Memungkinkan admin mengelola foto galeri dari semua user.

**FR-24 — Daftar Pesan:** Menampilkan daftar pesan masuk dari Contact Us.

**FR-25 — Tabel Interaktif:** Menyediakan tabel data dengan fitur pencarian, pengurutan, dan pagination.

### 5.4 Fitur Tambahan (Prioritas: Tambahan)

**FR-30:** Komentar dan rating (1–5 bintang) pada artikel, khusus user login.

**FR-31:** Resep favorit agar user dapat menyimpan resep ke daftar favoritnya.

**FR-32:** Jumlah pembaca (views) per artikel dan daftar resep terpopuler.

**FR-33:** Moderasi artikel dengan status pending atau publish yang disetujui oleh admin.

**FR-34:** Tombol cetak resep dan penghitung jumlah porsi.

**FR-35:** Peta atau daftar persebaran kuliner per daerah.

**FR-36:** Export data user dan artikel ke Excel atau PDF dari dashboard admin.

## 6. Aturan Validasi Form

Validasi dilakukan di sisi browser (JavaScript) agar responsif, dan diulang di sisi server (PHP) agar aman.

### 6.1 Validasi Form Register

**Nama:** Wajib diisi, hanya huruf dan spasi.

**Username:** Wajib diisi, 4 sampai 20 karakter (hanya huruf, angka, dan underscore), tidak boleh sama dengan yang sudah terdaftar.

**Alamat:** Wajib diisi.

**Telepon:** Diawali 08 atau +62, total 10 sampai 13 digit angka.

**Email:** Format xxx@xxx.xxx, tidak boleh sama dengan yang sudah terdaftar.

**Password & Konfirmasi:** Minimal 8 karakter; password 1 harus sama persis dengan password 2.

**Captcha:** Kode pada gambar (atau soal penjumlahan) harus diisi dengan benar.

**Upload Foto:** Hanya jpg atau png, maksimal 2 MB, tipe file asli dicek (bukan hanya ekstensi), nama file diganti unik.

### 6.2 Validasi Form Artikel Resep

**Judul:** Wajib diisi, maksimal 150 karakter.

**Daerah & Jenis:** Wajib dipilih dari daftar (dropdown).

**Cerita Asal-Usul:** Wajib diisi, minimal 100 karakter.

**Bahan & Langkah:** Wajib diisi, ditulis satu item per baris.

**Porsi & Waktu Masak:** Harus berupa angka positif.

**Foto:** Mengikuti aturan yang sama dengan upload foto register.

## 7. Model Data

### 7.1 Struktur Tabel Utama

**Tabel `users`:** `id`, `nama`, `username` (unik), `alamat`, `telp`, `email` (unik), `password` (hash), `foto`, `role` (`'user'`/`'admin'`), `status` (`'aktif'`/`'nonaktif'`), `created_at`.

**Tabel `articles`:** `id`, `user_id`, `judul`, `daerah`, `kategori`, `ringkasan`, `asal_usul`, `bahan`, `langkah`, `porsi`, `waktu_masak`, `kesulitan` (`'mudah'`/`'sedang'`/`'sulit'`), `narasumber`, `gambar`, `status`, `views`, `created_at`.

**Tabel `gallery`:** `id`, `user_id`, `nama_makanan`, `daerah`, `kategori`, `file_foto`, `deskripsi`, `created_at`.

**Tabel `messages`:** `id`, `nama`, `email`, `pesan`, `created_at`.

Relasi: Satu user memiliki banyak artikel dan banyak foto melalui kolom `user_id`. Untuk fitur tambahan, tabel `comments` (dengan rating), `favorites`, dan `likes` berelasi ke `articles` dan `users`.

### 7.2 Nilai Daftar Pilihan

**Jenis Makanan:** Makanan Utama, Lauk dan Sayur, Jajanan dan Kue, Minuman Tradisional, Sambal dan Bumbu.

**Daerah (Contoh):** Jawa Timur, Jawa Tengah, DI Yogyakarta, Jawa Barat, Sumatera Barat, Sumatera Selatan, Sulawesi Selatan, Bali, Maluku dan Papua, Lainnya.

## 8. Aturan Bisnis

**Kepemilikan Data:** User hanya bisa mengubah dan menghapus artikel serta foto miliknya sendiri. Server mengecek `user_id` pada setiap query sehingga mengganti `id` di URL tidak berpengaruh. Admin tidak dibatasi oleh aturan ini.

**Akun Admin Pertama:** Dibuat manual lewat database (insert satu baris dengan role `'admin'` dan password yang sudah di-hash). Register biasa selalu menghasilkan role `'user'`.

**Akun Nonaktif:** Tidak bisa login dan menampilkan pesan bahwa akun telah dinonaktifkan.

**Status Artikel:** Secara default artikel langsung tampil. Jika moderasi (FR-33) dipakai, artikel baru berstatus `pending` sampai disetujui admin.

**Keaslian Konten:** Resep ditulis dengan kata-kata sendiri, narasumber dicantumkan (misalnya nenek, ibu, atau buku), dan foto memakai foto sendiri atau foto bebas pakai. Menyalin teks atau foto dari situs lain tidak diperbolehkan.

## 9. Kebutuhan Non-Fungsional

### 9.1 Keamanan

Password disimpan dengan hash (`password_hash`) dan diverifikasi menggunakan `password_verify`. Semua query memakai prepared statement untuk mencegah SQL Injection, dan semua output di-escape (`htmlspecialchars`) untuk mencegah XSS. Halaman user dan admin dilindungi session sehingga akses tanpa hak diarahkan ke login atau ditolak. Sistem juga menerapkan session timeout 30 menit tanpa aktivitas serta pembatasan percobaan login.

### 9.2 Tampilan dan Kegunaan (Tema Pilihan No. 3: Batik Nila & Kain Mori)

Seluruh tampilan antarmuka berbahasa Indonesia dan responsif untuk layar HP, dilengkapi pesan error per field, preview foto sebelum upload, dan konfirmasi sebelum hapus.

**Palet Warna — Batik Nila & Kain Mori:**

Background Utama menggunakan Kain Mori (`#F9F8F6`) untuk latar belakang utama halaman.

Teks Utama & Struktur menggunakan Biru Nila Tua (`#1C2536`) untuk judul, teks utama, navbar, dan footer.

Aksen Utama menggunakan Cokelat Sogan (`#B85D3B`) untuk tombol utama (CTA), badge daerah, dan penanda aktif.

Background Kartu menggunakan Putih Bersih (`#FFFFFF`) untuk kartu artikel resep, galeri, dan form.

Garis / Border menggunakan Krem Kain (`#E4E0D8`) untuk garis tepi kartu (`1px solid`) dan pembatas bagian.

Teks Sekunder menggunakan Abu Nila (`#5C6470`) untuk deskripsi singkat, tanggal, dan nama penulis.

**Gaya Visual & Nuansa Nusantara:**

Desain menggunakan warna solid (matte) tanpa gradien mencolok dan tanpa bayangan (box-shadow) berlebihan. Tekstur motif batik (Kawung/Parang) atau ilustrasi garis rempah tipis dipasang sangat samar (transparansi 3–5%) di sudut hero section dan footer. Tipografi memadukan font judul serif (Playfair Display) dan font isi sans-serif (Inter), dengan foto makanan ditonjolkan melalui kartu berukuran besar.

### 9.3 Teknologi

**Stack Utama:** PHP native, MySQL, Bootstrap 5, JavaScript, dijalankan di XAMPP.

**Library (via CDN):** Chart.js, DataTables, SweetAlert2, Font Awesome.

**Version Control:** Kode disimpan di GitHub dengan mengecualikan `config.php`, folder `uploads/`, dan `vendor/` melalui `.gitignore`.

## 10. Peta Halaman

**Segmen Tamu:** Beranda, Tentang Kami, Galeri, Artikel (Daftar & Detail), Contact Us, Register, Login.

**Segmen User:** Dashboard, Edit Profil, Ganti Password, Galeri Saya (Daftar, Tambah, Edit), Resep Saya (Daftar, Tambah, Edit).

**Segmen Admin:** Dashboard, Kelola User, Kelola Artikel, Kelola Galeri, Pesan Masuk.

## 11. Data Demo

Data contoh disiapkan agar dashboard dan seluruh fitur terlihat berjalan saat presentasi, terdiri dari 1 akun admin (dibuat manual melalui database), 5 akun user, 10 artikel resep dari berbagai daerah dan jenis (misalnya Rawon, Gudeg, Rendang, Pempek, Soto Lamongan, Tahu Takwa Kediri, Getuk Pisang, dan Es Dawet), serta 10 foto galeri makanan khas daerah. Tanggal pendaftaran user disebar di beberapa bulan agar grafik pendaftar per bulan terlihat jelas. Foto demo menggunakan foto sendiri atau foto bebas pakai, dan teks resep ditulis ulang dengan kata-kata sendiri.

## 12. Kriteria Penerimaan

1. Tamu membuka halaman dashboard user atau admin lewat URL → Diarahkan ke halaman login.

2. User biasa membuka halaman admin lewat URL → Akses ditolak.

3. Register dengan email atau username yang sudah terdaftar → Ditolak dengan pesan error.

4. Register dengan password 1 berbeda dari password 2 → Ditolak dengan pesan error.

5. Upload foto berformat PDF atau berukuran lebih dari 2 MB → Ditolak dengan pesan error.

6. Register dengan captcha salah → Ditolak dengan pesan error.

7. User A mengubah `id` artikel di URL menjadi artikel milik User B → Perubahan ditolak.

8. User menambah artikel resep tanpa bahan atau langkah → Ditolak dengan pesan error.

9. User menambah, mengedit, dan menghapus artikel serta foto miliknya → Berhasil dan tampil di halaman publik.

10. Tamu memfilter galeri dan artikel berdasarkan daerah dan jenis makanan → Hanya data yang sesuai yang tampil.

11. Admin menambah, mengedit, dan menghapus user, artikel, dan foto → Berhasil dan statistik dashboard ikut berubah.

12. Admin menonaktifkan akun user lalu user mencoba login → Login ditolak.

13. Login salah 5 kali berturut-turut → Login diblokir sementara.

14. Halaman dibuka di layar HP → Tampilan tetap rapi dan bisa digunakan.

## 13. Tahapan Pengerjaan

1. Tahap 1 — Kerangka proyek, database, layout, beranda: Struktur proyek dan halaman beranda berjalan.

2. Tahap 2 — Register dan validasi: Pendaftaran lengkap dengan captcha dan upload foto.

3. Tahap 3 — Login, session, proteksi halaman: Tiga segmen terpisah hak aksesnya.

4. Tahap 4 — Halaman publik: Galeri, artikel resep, filter daerah, Tentang Kami, Contact Us.

5. Tahap 5 — Dashboard dan CRUD user: Profil, galeri, dan resep milik sendiri berjalan.

6. Tahap 6 — Dashboard dan CRUD admin: Statistik, grafik, dan pengelolaan semua data berjalan.

7. Tahap 7 — Fitur tambahan: Komentar dan rating, favorit, cetak resep, export.

8. Tahap 8 — Keamanan, data demo, dan pengujian: Semua kriteria penerimaan lolos uji.