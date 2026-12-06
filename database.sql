SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS `nusantara_plate`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nusantara_plate`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `likes`;
DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `gallery_photos`;
DROP TABLE IF EXISTS `article_photos`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `gallery`;
DROP TABLE IF EXISTS `articles`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. TABEL UTAMA

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `telp` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`),
  KEY `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: articles
-- Menyimpan artikel resep tradisional dan cerita asal-usul makanan

CREATE TABLE `articles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `daerah` VARCHAR(100) NOT NULL,
  `kategori` ENUM(
    'Makanan Utama',
    'Lauk dan Sayur',
    'Jajanan dan Kue',
    'Minuman Tradisional',
    'Sambal dan Bumbu'
  ) NOT NULL,
  `ringkasan` TEXT DEFAULT NULL,
  `asal_usul` TEXT NOT NULL,
  `bahan` TEXT NOT NULL,
  `langkah` TEXT NOT NULL,
  `porsi` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `waktu_masak` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `kesulitan` ENUM('mudah', 'sedang', 'sulit') NOT NULL DEFAULT 'sedang',
  `narasumber` VARCHAR(150) NOT NULL,
  `gambar` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('publish', 'pending') NOT NULL DEFAULT 'publish',
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_articles_user_id` (`user_id`),
  KEY `idx_articles_daerah` (`daerah`),
  KEY `idx_articles_kategori` (`kategori`),
  KEY `idx_articles_status` (`status`),
  KEY `idx_articles_views` (`views`),
  KEY `idx_articles_created_at` (`created_at`),
  CONSTRAINT `fk_articles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: article_photos
-- Menyimpan foto tambahan (album/slider) untuk setiap artikel resep

CREATE TABLE `article_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_id` INT UNSIGNED NOT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_article_photos_article_id` (`article_id`),
  CONSTRAINT `fk_article_photos_article`
    FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: gallery
-- Menyimpan foto makanan khas daerah untuk galeri publik & user

CREATE TABLE `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nama_makanan` VARCHAR(150) NOT NULL,
  `daerah` VARCHAR(100) NOT NULL,
  `kategori` ENUM(
    'Makanan Utama',
    'Lauk dan Sayur',
    'Jajanan dan Kue',
    'Minuman Tradisional',
    'Sambal dan Bumbu'
  ) NOT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_user_id` (`user_id`),
  KEY `idx_gallery_daerah` (`daerah`),
  KEY `idx_gallery_kategori` (`kategori`),
  KEY `idx_gallery_created_at` (`created_at`),
  CONSTRAINT `fk_gallery_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: gallery_photos
-- Menyimpan foto tambahan (album) untuk setiap satu item galeri makanan

CREATE TABLE `gallery_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gallery_id` INT UNSIGNED NOT NULL,
  `file_foto` VARCHAR(255) NOT NULL,
  `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_photos_gallery_id` (`gallery_id`),
  CONSTRAINT `fk_gallery_photos_gallery`
    FOREIGN KEY (`gallery_id`) REFERENCES `gallery` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: messages
-- Menyimpan pesan masuk dari formulir Contact Us

CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `pesan` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL KEAMANAN & FITUR TAMBAHAN 

-- Tabel: login_attempts
-- Membatasi percobaan login gagal 

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_login_attempts_email_ip` (`email`, `ip_address`),
  KEY `idx_login_attempts_locked_until` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: comments
-- Komentar dan rating 1-5 bintang pada artikel oleh user login 

CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `komentar` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_article_id` (`article_id`),
  KEY `idx_comments_user_id` (`user_id`),
  CONSTRAINT `chk_comments_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_comments_article`
    FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: favorites
-- Daftar resep favorit milik user login (FR-31)

CREATE TABLE `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_favorites_user_article` (`user_id`, `article_id`),
  KEY `idx_favorites_article_id` (`article_id`),
  CONSTRAINT `fk_favorites_article`
    FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorites_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: likes
-- Menyimpan tanda suka (like) user pada artikel resep

CREATE TABLE `likes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_likes_user_article` (`user_id`, `article_id`),
  KEY `idx_likes_article_id` (`article_id`),
  CONSTRAINT `fk_likes_article`
    FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_likes_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. DATA DEMO

-- Seed: users (1 Admin + 5 User, tanggal daftar tersebar di beberapa bulan)

INSERT INTO `users` (`id`, `nama`, `username`, `alamat`, `telp`, `email`, `password`, `foto`, `role`, `status`, `created_at`) VALUES
(1, 'Admin Nusantara', 'admin_nusantara', 'Jl. Diponegoro No. 10, Surabaya, Jawa Timur', '081234567890', 'admin@nusantaraplate.id', '$2y$10$4A4XdAlJSKoAoo6yT1ek4ufgd1cxxZ5smNw0efjpqP1p.bCFT7YVO', 'avatar-admin.jpg', 'admin', 'aktif', '2026-01-10 08:30:00'),
(2, 'Elise Zakaria', 'elise_zakaria', 'Jl. Dhoho No. 45, Kota Kediri, Jawa Timur', '081345678901', 'zakaria_elise@example.com', '$2y$10$sBm0tJs4RVe1D0AiI4sYpe5LEg/0m16GoHIq0mTMMSeqPjFYcrxyW', 'avatar-elise.jpg', 'user', 'aktif', '2026-02-14 09:15:00'),
(3, 'Anya Butler', 'anya_butler', 'Jl. Malioboro No. 22, Yogyakarta, DI Yogyakarta', '081567890123', 'anyabutler06@example.com', '$2y$10$sBm0tJs4RVe1D0AiI4sYpe5LEg/0m16GoHIq0mTMMSeqPjFYcrxyW', 'avatar-anya.jpg', 'user', 'aktif', '2026-03-19 14:20:00'),
(4, 'Katie Fraser', 'katie_fraser', 'Jl. Sudirman No. 88, Padang, Sumatera Barat', '082178901234', 'katie.fraser@example.com', '$2y$10$sBm0tJs4RVe1D0AiI4sYpe5LEg/0m16GoHIq0mTMMSeqPjFYcrxyW', 'avatar-katie.jpg', 'user', 'aktif', '2026-04-08 11:05:00'),
(5, 'Steven Maxwell', 'steven_maxwell', 'Jl. Ahmad Yani No. 17, Palembang, Sumatera Selatan', '085289012345', 'steven7@example.com', '$2y$10$sBm0tJs4RVe1D0AiI4sYpe5LEg/0m16GoHIq0mTMMSeqPjFYcrxyW', 'avatar-dimas.jpg', 'user', 'aktif', '2026-05-21 16:40:00'),
(6, 'Grace Franklin', 'grace_franklin', 'Jl. Raya Ubud No. 12, Gianyar, Bali', '+6281901234567', 'grace.franklin@example.com', '$2y$10$sBm0tJs4RVe1D0AiI4sYpe5LEg/0m16GoHIq0mTMMSeqPjFYcrxyW', 'avatar-ayu.jpg', 'user', 'aktif', '2026-06-12 10:00:00');

-- Seed: articles (10 Artikel Resep dari berbagai daerah & 5 kategori)

INSERT INTO `articles` (`id`, `user_id`, `judul`, `daerah`, `kategori`, `ringkasan`, `asal_usul`, `bahan`, `langkah`, `porsi`, `waktu_masak`, `kesulitan`, `narasumber`, `gambar`, `status`, `views`, `created_at`) VALUES
(
  1, 2,
  'Rawon Daging Sapi Khas Surabaya',
  'Jawa Timur',
  'Makanan Utama',
  'Sup daging sapi berkuah hitam pekat dari kluwek yang gurih dan harum rempah, disajikan bersama tauge pendek dan telur asin.',
  'Rawon merupakan hidangan sup daging legendaris dari Jawa Timur yang warna gelapnya berasal dari biji kluwek tua. Di keluarga kami di Surabaya, rawon dahulu sering dimasak saat acara selamatan maupun kumpul keluarga besar karena kuahnya semakin nikmat ketika dihangatkan keesokan harinya.',
  '500 gram daging sapi sandung lamur, potong dadu
2 liter air untuk merebus
4 buah kluwek tua, ambil isinya lalu rendam air hangat
8 siung bawang merah
5 siung bawang putih
4 butir kemiri sangrai
2 cm kunyit bakar
1 sendok teh ketumbar sangrai
2 batang serai, memarkan
5 lembar daun jeruk purut
3 cm lengkuas, memarkan
2 sendok teh garam dan 1 sendok teh gula pasir
Tauge pendek, telur asin, dan sambal terasi untuk pelengkap',
  'Rebus daging sapi hingga empuk, lalu sisihkan kaldu hasil rebusannya.
Haluskan bawang merah, bawang putih, kemiri, kunyit, ketumbar, dan isi kluwek yang sudah direndam.
Tumis bumbu halus bersama serai, lengkuas, dan daun jeruk hingga harum dan matang sempurna.
Masukkan tumisan bumbu ke dalam panci berisi kaldu dan potongan daging sapi.
Bumbui dengan garam dan gula pasir, kemudian masak dengan api kecil selama 30 menit agar bumbu meresap.
Sajikan rawon selagi hangat bersama nasi putih, tauge pendek, potongan telur asin, dan sambal terasi.',
  5, 90, 'sedang', 'Nenek Hj. Siti Aminah (Surabaya)', 'rawon-surabaya.jpg', 'publish', 245, '2026-03-05 10:15:00'
),
(
  2, 3,
  'Gudeg Nangka Muda Khas Yogyakarta',
  'DI Yogyakarta',
  'Lauk dan Sayur',
  'Olahan nangka muda bercita rasa manis gurih yang dimasak perlahan dengan santan, gula jawa, dan daun jati hingga berwarna cokelat kemerahan.',
  'Gudeg sudah melekat erat dengan sejarah masyarakat Yogyakarta sejak masa pembangunan Kerajaan Mataram Islam. Proses memasaknya yang sabar memakai api kecil mencerminkan ketekunan dapur tradisional Jawa agar nangka muda benar-benar lembut dan bumbunya menyatu sempurna.',
  '1 kilogram nangka muda, potong sedang
800 ml santan kental dari 1 butir kelapa
500 ml air kelapa
150 gram gula merah, sisir halus
8 siung bawang merah
6 siung bawang putih
6 butir kemiri sangrai
1 sendok makan ketumbar sangrai
4 lembar daun salam
3 cm lengkuas, memarkan
2 lembar daun jati muda (opsional untuk warna)
Garam secukupnya',
  'Alasi dasar panci tebal dengan daun jati dan daun salam agar nangka tidak mudah gosong.
Haluskan bawang merah, bawang putih, kemiri, dan ketumbar hingga lembut.
Tata potongan nangka muda di atas panci, lalu masukkan bumbu halus, lengkuas, gula merah, dan garam.
Tuang air kelapa terlebih dahulu, tutup panci, dan masak dengan api kecil selama 2 jam.
Tambahkan santan kental, aduk perlahan dari pinggir agar nangka tidak hancur, lalu lanjutkan memasak hingga kuah menyusut.
Angkat dan sajikan bersama krecek pedas, telur pindang, dan areh santan kental.',
  6, 180, 'sulit', 'Ibu Ratna Sari (Bantul, Yogyakarta)', 'gudeg-yogyakarta.jpg', 'publish', 312, '2026-03-22 13:00:00'
),
(
  3, 4,
  'Rendang Daging Minangkabau Asli',
  'Sumatera Barat',
  'Lauk dan Sayur',
  'Masakan daging sapi bersantan kaya rempah dari Ranah Minang yang dimasak hingga kering, berminyak alami, dan tahan lama.',
  'Bagi masyarakat Minangkabau, rendang bukan sekadar lauk sehari-hari melainkan hidangan kehormatan yang selalu hadir pada upacara adat dan hari raya. Teknik memasak marandang secara bertahap dari gulai, kalio, hingga rendang kering menghasilkan cita rasa mendalam sekaligus menjadi cara alami mengawetkan makanan.',
  '1 kilogram daging sapi bagian paha, potong kotak agak besar
1,5 liter santan kental dari 3 butir kelapa tua
100 gram cabai merah keriting
12 siung bawang merah
6 siung bawang putih
3 cm jahe dan 3 cm lengkuas
2 batang serai, memarkan
1 lembar daun kunyit, simpulkan
4 lembar daun jeruk dan 2 lembar daun salam
2 butir asam kandis
Garam secukupnya',
  'Haluskan cabai merah, bawang merah, bawang putih, jahe, dan sebagian lengkuas.
Tuang santan ke dalam wajan besar bersama bumbu halus, serai, daun kunyit, daun jeruk, daun salam, dan asam kandis.
Masak santan sambil terus diaduk agar tidak pecah hingga mendidih dan mulai mengeluarkan minyak.
Masukkan potongan daging sapi dan garam, lalu kecilkan api.
Masak terus sambil sesekali diaduk dari dasar wajan hingga santan mengental menjadi kalio lalu berubah cokelat gelap dan mengering.
Angkat rendang setelah dedak bumbunya harum dan kering, lalu sajikan bersama nasi hangat.',
  8, 210, 'sulit', 'Bundo Kartini (Bukittinggi, Sumatera Barat)', 'rendang-minang.jpg', 'publish', 418, '2026-04-12 09:45:00'
),
(
  4, 5,
  'Pempek Kapal Selam Palembang',
  'Sumatera Selatan',
  'Jajanan dan Kue',
  'Olahan ikan tenggiri dan tepung sagu berisi telur ayam utuh, disajikan hangat bersama kuah cuko asam pedas manis dan potongan mentimun.',
  'Pempek telah menjadi ikon kuliner Sungai Musi sejak berabad-abad lalu ketika hasil tangkapan ikan sungai melimpah di Palembang. Perpaduan daging ikan giling yang kenyal dengan kuah cuko berbahan gula aren batok dan asam jawa menjadikan pempek digemari lintas generasi.',
  '500 gram daging ikan tenggiri giling dingin
350 gram tepung sagu tani
200 ml air es
1 sendok makan garam halus
1 sendok teh gula pasir
4 butir telur ayam untuk isian
250 gram gula merah batok untuk kuah cuko
50 gram asam jawa, larutkan dengan 500 ml air
8 siung bawang putih dan 10 cabai rawit hijau untuk cuko
Mentimun potong dadu dan ebi sangrai halus',
  'Campurkan ikan tenggiri giling, air es, dan gula pasir, uleni perlahan lalu tambahkan garam hingga adonan mengental.
Masukkan tepung sagu sedikit demi sedikit dan aduk ringan tanpa ditekan kuat agar pempek tetap empuk.
Ambil segenggam adonan, bentuk cekungan seperti kantong, masukkan satu butir telur mentah, lalu rapatkan ujungnya.
Rebus pempek dalam air mendidih hingga mengapung dan matang, lalu tiriskan sebelum digoreng keemasan.
Untuk cuko, rebus gula batok, air asam jawa, bawang putih halus, cabai rawit halus, dan garam hingga harum lalu saring.
Potong pempek goreng dan sajikan dengan kuah cuko, potongan mentimun, serta taburan ebi.',
  4, 60, 'sedang', 'Ibu Zainab (Palembang)', 'pempek-palembang.jpg', 'publish', 276, '2026-05-02 15:30:00'
),
(
  5, 2,
  'Soto Ayam Lamongan Koya Gurih',
  'Jawa Timur',
  'Makanan Utama',
  'Soto ayam berkuah kuning bening yang harum kunyit dan serai, dilengkapi taburan bubuk koya kerupuk udang yang memperkaya rasa.',
  'Soto Lamongan dikenal luas berkat kehadiran bubuk koya yang membuat kuah soto terasa jauh lebih gurih dan sedikit kental saat diaduk. Di daerah pesisir utara Jawa Timur, perpaduan kaldu ayam kampung dengan kerupuk udang goreng dan bawang putih goreng ini menjadi sarapan favorit warga.',
  '1 ekor ayam kampung, potong 4 bagian
2 liter air
8 siung bawang merah dan 5 siung bawang putih
4 butir kemiri sangrai
3 cm kunyit bakar dan 2 cm jahe
2 batang serai, memarkan
4 lembar daun jeruk purut
100 gram soun, rendam air hangat
150 gram kol iris halus dan 2 butir telur rebus
8 keping kerupuk udang goreng dan 3 sendok makan bawang putih goreng untuk koya
Jeruk nipis, daun seledri, dan sambal rawit',
  'Rebus ayam kampung hingga empuk, angkat ayam lalu goreng sebentar dan suwir dagingnya.
Haluskan bawang merah, bawang putih, kemiri, kunyit, dan jahe lalu tumis bersama serai dan daun jeruk hingga matang.
Masukkan tumisan bumbu ke dalam kaldu ayam, bumbui garam, merica, dan sedikit gula, lalu didihkan kembali.
Buat bubuk koya dengan menghaluskan kerupuk udang goreng dan bawang putih goreng hingga menjadi bubuk halus.
Tata nasi, soun, irisan kol, suwiran ayam, dan irisan telur rebus ke dalam mangkuk.
Siram dengan kuah soto panas, taburi bubuk koya dan daun seledri, lalu sajikan bersama jeruk nipis.',
  5, 75, 'sedang', 'Pak Slamet Raharjo (Lamongan)', 'soto-lamongan.jpg', 'publish', 198, '2026-05-15 08:20:00'
),
(
  6, 2,
  'Tahu Takwa Kuning Khas Kediri',
  'Jawa Timur',
  'Lauk dan Sayur',
  'Tahu kuning padat dan lembut yang direbus dengan air kunyit dan rempah bawang putih, nikmat digoreng garing di luar namun tetap lembut di dalam.',
  'Tahu takwa telah menjadi buah tangan kebanggaan Kota Kediri sejak awal abad ke-20, berawal dari akulturasi perajin tahu Tionghoa dengan selera masyarakat lokal. Warna kuning cerahnya berasal dari kunyit alami yang juga memberi aroma harum khas dan membuat tekstur tahu lebih kenyal.',
  '8 kotak tahu putih padat berkualitas baik
1 liter air bersih
4 cm kunyit segar, haluskan
5 siung bawang putih, haluskan
1 sendok makan garam halus
1 sendok teh ketumbar bubuk
Minyak goreng secukupnya untuk menggoreng',
  'Cuci bersih tahu putih dengan hati-hati agar permukaannya tidak hancur.
Didihkan air dalam panci bersama kunyit halus, bawang putih halus, ketumbar bubuk, dan garam.
Masukkan potongan tahu ke dalam air rebusan bumbu kuning, pastikan seluruh permukaan tahu terendam.
Masak dengan api kecil selama 20 menit hingga warna kuning meresap ke dalam tahu, lalu matikan api dan diamkan 15 menit.
Angkat dan tiriskan tahu hingga permukaan agak kering.
Goreng tahu dalam minyak panas hingga bagian luar sedikit berkulit, lalu sajikan hangat bersama cabai rawit hijau.',
  4, 40, 'mudah', 'Ibu Endang Sulistyowati (Kediri)', 'tahu-takwa-kediri.jpg', 'publish', 164, '2026-05-28 11:10:00'
),
(
  7, 2,
  'Getuk Pisang Manis Khas Kediri',
  'Jawa Timur',
  'Jajanan dan Kue',
  'Jajanan tradisional berbahan pisang raja nangka kukus yang ditumbuk halus bersama gula, dibungkus daun pisang hingga beraroma harum.',
  'Getuk pisang merupakan kudapan legendaris Kediri yang memiliki perpaduan rasa manis legit dan sedikit asam segar dari pisang raja nangka. Pembungkusan berbentuk silinder dengan daun pisang lalu dikukus kembali membuat kue tradisional ini beraroma khas dan tidak mudah basi.',
  '1 sisir pisang raja nangka yang matang sempurna
100 gram gula pasir
50 gram tepung beras
25 gram tepung tapioka
Setengah sendok teh garam halus
Daun pisang secukupnya untuk membungkus, layukan di atas api
Lidi atau tusuk gigi untuk menyemat bungkus',
  'Kukus pisang raja nangka bersama kulitnya selama 20 menit hingga matang dan lunak, lalu kupas kulitnya.
Tumbuk pisang selagi masih panas hingga benar-benar halus dan licin.
Campurkan gula pasir, tepung beras, tepung tapioka, dan garam, lalu uleni bersama pisang tumbuk hingga rata.
Ambil dua sendok makan adonan, letakkan di atas daun pisang, gulung memanjang menyerupai lontong, dan sematkan kedua ujungnya.
Kukus kembali bungkusan getuk pisang selama 30 menit hingga matang dan aromanya harum.
Dinginkan terlebih dahulu sebelum dipotong agar teksturnya padat dan rapi saat disajikan.',
  6, 65, 'mudah', 'Mbah Suparni (Mojoroto, Kediri)', 'getuk-pisang-kediri.jpg', 'publish', 152, '2026-06-03 14:05:00'
),
(
  8, 3,
  'Es Dawet Ayu Banjarnegara',
  'Jawa Tengah',
  'Minuman Tradisional',
  'Minuman dingin menyegarkan berisi cendol tepung beras beraroma daun pandan, kuah santan gurih, dan sirup gula aren wangi nangka.',
  'Es Dawet Ayu berasal dari Banjarnegara, Jawa Tengah, dan sudah dikenal di seluruh Pulau Jawa berkat kesegarannya saat cuaca panas. Cendol hijaunya dibuat secara alami menggunakan sari daun pandan dan suji, lalu dipadukan dengan juruh gula aren kental dan santan segar.',
  '100 gram tepung beras
50 gram tepung tapioka
600 ml air sari daun pandan dan daun suji
Setengah sendok teh garam
500 ml santan sedang dari 1 butir kelapa
2 lembar daun pandan untuk merebus santan
250 gram gula aren, sisir halus
200 ml air untuk sirup gula
5 buah daging nangka matang, potong dadu kecil
Es batu serut atau es batu kotak secukupnya',
  'Campur tepung beras, tepung tapioka, garam, dan air sari pandan suji, lalu masak sambil diaduk hingga adonan kental dan meletup.
Tekan adonan panas melalui cetakan cendol ke dalam baskom berisi air es agar terbentuk butiran dawet yang kenyal.
Rebus santan bersama daun pandan dan sejumput garam sambil diaduk hingga mendidih, lalu dinginkan.
Masak gula aren bersama air, daun pandan, dan potongan nangka hingga larut dan sedikit mengental.
Siapkan gelas saji, masukkan sirup gula aren, butiran dawet, dan es batu.
Tuang kuah santan gurih di atasnya dan sajikan segera selagi dingin.',
  5, 45, 'mudah', 'Ibu Karina (Banjarnegara)', 'es-dawet-ayu.jpg', 'publish', 229, '2026-06-15 16:00:00'
),
(
  9, 6,
  'Sambal Matah Segar Khas Bali',
  'Bali',
  'Sambal dan Bumbu',
  'Sambal mentah khas Pulau Dewata berbahan irisan bawang merah, serai, cabai rawit, dan daun jeruk yang disiram minyak kelapa hangat.',
  'Kata matah dalam bahasa Bali berarti mentah, merujuk pada seluruh bahan sambal yang tidak diulek maupun dimasak di wajan. Kesegaran serai bagian putih, aroma daun jeruk, dan wangi minyak kelapa asli menjadikan sambal matah pendamping sempurna untuk ikan bakar dan ayam suwir Bali.',
  '12 siung bawang merah, iris tipis
10 buah cabai rawit merah, iris serong tipis
3 batang serai, ambil bagian putihnya saja lalu iris sangat tipis
5 lembar daun jeruk purut, buang tulang daun lalu iris halus
1 sendok teh terasi bakar, hancurkan
5 sendok makan minyak kelapa murni, panaskan
1 buah jeruk limau, peras airnya
Garam dan sedikit gula pasir secukupnya',
  'Letakkan irisan bawang merah, cabai rawit, serai, dan daun jeruk dalam mangkuk tahan panas.
Tambahkan terasi bakar yang sudah dihancurkan, garam, dan sejumput gula pasir.
Panaskan minyak kelapa hingga benar-benar panas tetapi tidak berasap, lalu siramkan langsung ke atas campuran bahan.
Aduk rata menggunakan sendok sambil sedikit ditekan agar aroma bawang dan serai keluar maksimal.
Tambahkan perasan air jeruk limau setelah suhu sambal agak turun agar rasanya tetap segar.
Sajikan segera sebagai pelengkap lauk goreng maupun panggangan.',
  4, 15, 'mudah', 'Nyoman Ayu Carmenita (Gianyar, Bali)', 'sambal-matah-bali.jpg', 'publish', 287, '2026-06-24 12:30:00'
),
(
  10, 5,
  'Coto Makassar Kuah Kacang Rempah',
  'Sulawesi Selatan',
  'Makanan Utama',
  'Hidangan berkuah pekat khas Makassar dari daging sapi yang dimasak bersama air cucian beras, kacang tanah sangrai, dan paduan rempah Nusantara.',
  'Coto Makassar merupakan warisan kuliner Kerajaan Gowa sejak abad ke-16 yang dahulu disajikan bagi para pengawal dan tamu kerajaan. Keunikan utamanya terletak pada penggunaan air tajin atau cucian beras serta kacang tanah sangrai halus yang menciptakan kuah gurih, kental, dan harum rempah.',
  '600 gram daging sapi sandung lamur
1,5 liter air cucian beras kedua (bersih)
150 gram kacang tanah sangrai tanpa kulit, haluskan
10 siung bawang merah dan 6 siung bawang putih
5 batang serai, memarkan
4 cm lengkuas dan 3 cm jahe
1 sendok makan ketumbar sangrai
1 sendok teh jintan sangrai dan setengah sendok teh pala bubuk
3 lembar daun salam dan 2 cm kayu manis
Bawang goreng, daun bawang, jeruk nipis, dan buras untuk pelengkap',
  'Rebus daging sapi dalam air cucian beras bersama serai, lengkuas, daun salam, dan kayu manis hingga empuk, lalu potong dadu.
Haluskan bawang merah, bawang putih, jahe, ketumbar, jintan, dan pala, kemudian tumis hingga wangi.
Masukkan bumbu tumis dan kacang tanah sangrai halus ke dalam kaldu rebusan daging.
Tambahkan garam dan masak kembali dengan api kecil selama 25 menit hingga kuah sedikit mengental dan bumbu menyatu.
Sajikan potongan daging dalam mangkuk, siram kuah coto panas, dan taburi daun bawang serta bawang goreng.
Nikmati bersama buras atau ketupat, perasan jeruk nipis, dan sambal tauco.',
  6, 100, 'sulit', 'Daeng Basri (Makassar, Sulawesi Selatan)', 'coto-makassar.jpg', 'publish', 214, '2026-07-04 17:10:00'
);

-- Seed: gallery (10 Foto Galeri Makanan Khas Daerah)

INSERT INTO `gallery` (`id`, `user_id`, `nama_makanan`, `daerah`, `kategori`, `file_foto`, `deskripsi`, `created_at`) VALUES
(1, 2, 'Rawon Setan Khas Surabaya', 'Jawa Timur', 'Makanan Utama', 'gallery-rawon.jpg', 'Seporsi rawon daging sapi kuah hitam kluwek lengkap dengan tauge pendek, telur asin, dan kerupuk udang.', '2026-03-08 11:00:00'),
(2, 3, 'Gudeg Komplit Kendil Jogja', 'DI Yogyakarta', 'Lauk dan Sayur', 'gallery-gudeg.jpg', 'Nasi gudeg nangka muda disajikan bersama sambal goreng krecek, opor ayam suwir, dan telur pindang.', '2026-03-25 12:30:00'),
(3, 4, 'Rendang Daging Sapi Kering', 'Sumatera Barat', 'Lauk dan Sayur', 'gallery-rendang.jpg', 'Potongan rendang daging sapi berwarna cokelat gelap dengan bumbu kelapa sangrai yang meresap sempurna.', '2026-04-15 10:20:00'),
(4, 5, 'Pempek Kapal Selam dan Lenjer', 'Sumatera Selatan', 'Jajanan dan Kue', 'gallery-pempek.jpg', 'Hidangan pempek goreng renyah di luar dan lembut di dalam, disiram kuah cuko pedas manis.', '2026-05-05 14:45:00'),
(5, 2, 'Soto Ayam Lamongan Spesial', 'Jawa Timur', 'Makanan Utama', 'gallery-soto-lamongan.jpg', 'Semangkuk soto kuning hangat dengan taburan koya gurih melimpah dan potongan jeruk nipis segar.', '2026-05-18 09:00:00'),
(6, 2, 'Tahu Takwa Goreng Hangat', 'Jawa Timur', 'Lauk dan Sayur', 'gallery-tahu-takwa.jpg', 'Tahu kuning khas Kediri yang digoreng keemasan dan disajikan bersama cabai rawit hijau.', '2026-05-30 16:15:00'),
(7, 2, 'Getuk Pisang Bungkus Daun', 'Jawa Timur', 'Jajanan dan Kue', 'gallery-getuk-pisang.jpg', 'Irisan getuk pisang raja nangka berwarna kemerahan alami dengan aroma daun pisang kukus.', '2026-06-05 15:10:00'),
(8, 3, 'Es Dawet Ayu Gula Aren', 'Jawa Tengah', 'Minuman Tradisional', 'gallery-es-dawet.jpg', 'Segelas es dawet hijau pandan berpadu santan segar dan sirup gula aren kental dengan irisan nangka.', '2026-06-18 13:20:00'),
(9, 6, 'Sambal Matah Bali Segar', 'Bali', 'Sambal dan Bumbu', 'gallery-sambal-matah.jpg', 'Irisan segar bawang merah, serai, cabai rawit, dan daun jeruk purut disiram minyak kelapa hangat.', '2026-06-26 11:40:00'),
(10, 5, 'Coto Makassar dan Buras', 'Sulawesi Selatan', 'Makanan Utama', 'gallery-coto-makassar.jpg', 'Semangkuk coto Makassar kuah kacang rempah disajikan hangat bersama potongan buras.', '2026-07-06 18:00:00');

-- Seed: messages (Pesan Contact Us contoh untuk Dashboard Admin)
INSERT INTO `messages` (`id`, `nama`, `email`, `pesan`, `created_at`) VALUES
(1, 'Jiwoo Putri Anindya', 'jiwooputrianindya97@example.com', 'Halo tim Nusantara Plate, resep rawon dan gudegnya sangat jelas. Apakah ke depan akan ada kategori khusus kue basah pasar?', '2026-06-20 09:30:00'),
(2, 'Stella Aulia Prameswari', 'stellaauu@example.com', 'Terima kasih sudah menyediakan wadah dokumentasi resep warisan keluarga. Saya ingin ikut menyumbangkan resep papeda dari Maluku.', '2026-07-01 14:15:00'),
(3, 'Winter Madeline', 'wintermad69@example.com', 'Saran kecil: tampilan cetak resep akan sangat membantu saat memasak langsung di dapur. Sukses selalu untuk Nusantara Plate!', '2026-07-08 19:05:00');

-- Seed: comments, favorites, likes
INSERT INTO `comments` (`id`, `article_id`, `user_id`, `rating`, `komentar`, `created_at`) VALUES
(1, 1, 3, 5, 'Resep rawonnya mantap sekali! Kluweknya terasa pas dan kuahnya wangi rempah.', '2026-06-10 12:00:00'),
(2, 2, 4, 5, 'Sudah saya coba di rumah, butuh sabar memang memasaknya tapi hasilnya autentik seperti di Jogja.', '2026-06-14 15:20:00'),
(3, 3, 2, 5, 'Penjelasan tahapan dari kalio ke rendang kering sangat membantu pemula.', '2026-06-22 18:40:00'),
(4, 9, 5, 4, 'Segar sekali dipadukan dengan ikan bakar, aroma serai dan daun jeruknya kuat.', '2026-07-02 13:10:00');

INSERT INTO `favorites` (`id`, `article_id`, `user_id`, `created_at`) VALUES
(1, 1, 3, '2026-06-10 12:05:00'),
(2, 3, 2, '2026-06-22 18:45:00'),
(3, 8, 6, '2026-06-28 10:15:00'),
(4, 9, 5, '2026-07-02 13:12:00');

INSERT INTO `likes` (`id`, `article_id`, `user_id`, `created_at`) VALUES
(1, 1, 3, '2026-06-10 12:01:00'),
(2, 1, 4, '2026-06-11 08:30:00'),
(3, 2, 4, '2026-06-14 15:21:00'),
(4, 3, 2, '2026-06-22 18:41:00'),
(5, 9, 5, '2026-07-02 13:11:00');
