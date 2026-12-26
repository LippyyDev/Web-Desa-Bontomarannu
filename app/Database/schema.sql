-- Struktur database Website Desa Bonto Marannu (tanpa data).
-- Impor ke database kosong. Tabel `migrations` diisi agar `php spark migrate` hanya menjalankan migrasi baru.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;



CREATE TABLE `app_settings` (
  `setting_key` varchar(64) COLLATE utf8mb4_general_ci NOT NULL,
  `setting_value` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `data_warga` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nik_hash` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `kk_hash` char(64) COLLATE utf8mb4_general_ci NOT NULL,
  `data_enc` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nik_hash` (`nik_hash`),
  KEY `kk_hash` (`kk_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `desa_profile` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `deskripsi_lokasi` text COLLATE utf8mb4_unicode_ci,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `nama_desa` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kecamatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kabupaten` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provinsi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_pos` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah_penduduk` int DEFAULT '0',
  `jumlah_kk` int DEFAULT '0',
  `tahun_berdiri` int DEFAULT NULL,
  `sejarah_desa` text COLLATE utf8mb4_unicode_ci,
  `alamat_kantor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_wa` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_facebook` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_instagram` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kontak_youtube` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visi` text COLLATE utf8mb4_unicode_ci,
  `misi` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_desa_updated_by` (`updated_by`),
  CONSTRAINT `fk_desa_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `email_queue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `recipient` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `body` text COLLATE utf8mb4_general_ci NOT NULL,
  `is_sent` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0 = pending, 2 = processing, 1 = sent',
  `processing_token` varchar(64) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `processing_at` datetime DEFAULT NULL,
  `fail_count` int unsigned NOT NULL DEFAULT '0',
  `last_error` text COLLATE utf8mb4_general_ci,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `is_sent` (`is_sent`),
  KEY `processing_token` (`processing_token`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `gallery_albums` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_album` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `tanggal_waktu` datetime NOT NULL,
  `thumbnail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_album_datetime` (`tanggal_waktu`),
  KEY `fk_album_created_by` (`created_by`),
  CONSTRAINT `fk_album_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `gallery_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `album_id` bigint unsigned NOT NULL,
  `media_type` enum('foto','video_link') COLLATE utf8mb4_unicode_ci NOT NULL,
  `media_path` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_media_album` (`album_id`),
  CONSTRAINT `fk_gallery_media_album` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `geografi_desa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `maps_url` text COLLATE utf8mb4_general_ci,
  `maps_embed_url` text COLLATE utf8mb4_general_ci,
  `luas_wilayah` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `batas_wilayah` text COLLATE utf8mb4_general_ci,
  `kondisi_geografis` text COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `inventaris_desa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_barang` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `jenis` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `total` int NOT NULL DEFAULT '0',
  `status` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Baik',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `letter_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `letter_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_letter_attach_letter` (`letter_id`),
  CONSTRAINT `fk_letter_attach_letter` FOREIGN KEY (`letter_id`) REFERENCES `letters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `letter_replies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `letter_id` bigint unsigned NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `reply_text` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_replies_letter` (`letter_id`),
  KEY `fk_reply_staff` (`staff_id`),
  CONSTRAINT `fk_reply_letter` FOREIGN KEY (`letter_id`) REFERENCES `letters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reply_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `letters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_unik` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `assigned_staff_id` bigint unsigned DEFAULT NULL,
  `judul_perihal` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_surat` enum('Keterangan Usaha','Keterangan Tidak Mampu','Keterangan Belum Menikah','Keterangan Domisili','Undangan','Lain Lain') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Lain Lain',
  `nama_usaha` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_berdiri` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `letak_dusun` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_dusun` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Menunggu','Dibaca','Diterima','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  `sent_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `catatan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_letters_user` (`user_id`),
  KEY `idx_letters_staff` (`assigned_staff_id`),
  KEY `idx_letters_status` (`status`),
  CONSTRAINT `fk_letters_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_letters_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `class` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `namespace` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `news` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_waktu` datetime NOT NULL,
  `thumbnail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isi` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_news_datetime` (`tanggal_waktu`),
  KEY `fk_news_created_by` (`created_by`),
  CONSTRAINT `fk_news_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `news_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `news_id` bigint unsigned NOT NULL,
  `media_type` enum('foto','video_link') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'foto',
  `media_path` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_news_media_news` (`news_id`),
  CONSTRAINT `fk_news_media_news` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `related_letter_id` bigint unsigned DEFAULT NULL,
  `related_reply_id` bigint unsigned DEFAULT NULL,
  `related_umkm_id` int unsigned DEFAULT NULL,
  `related_pengaduan_id` int unsigned DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`),
  KEY `idx_notif_read` (`is_read`),
  KEY `idx_notif_created` (`created_at`),
  KEY `fk_notif_letter` (`related_letter_id`),
  KEY `fk_notif_reply` (`related_reply_id`),
  CONSTRAINT `fk_notif_letter` FOREIGN KEY (`related_letter_id`) REFERENCES `letters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_reply` FOREIGN KEY (`related_reply_id`) REFERENCES `letter_replies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `pariwisata` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_tempat` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `alamat` text COLLATE utf8mb4_general_ci,
  `maps_embed_url` text COLLATE utf8mb4_general_ci,
  `thumbnail` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `pariwisata_gambar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pariwisata_id` int unsigned NOT NULL,
  `gambar_path` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pariwisata_id` (`pariwisata_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `pengaduan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `kontak` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `perihal` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `isi` text COLLATE utf8mb4_general_ci NOT NULL,
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','processed') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `pengumuman` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `isi` text COLLATE utf8mb4_general_ci NOT NULL,
  `thumbnail` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `perangkat_desa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `foto` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jabatan` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `kontak` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `reply_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reply_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reply_attach_reply` (`reply_id`),
  CONSTRAINT `fk_reply_attach_reply` FOREIGN KEY (`reply_id`) REFERENCES `letter_replies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `umkm` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL COMMENT 'null jika dibuat langsung oleh staff',
  `nama_toko` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `alamat` text COLLATE utf8mb4_general_ci,
  `maps_embed_url` text COLLATE utf8mb4_general_ci,
  `kontak` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `foto_toko` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `alasan_tolak` text COLLATE utf8mb4_general_ci,
  `created_by` int unsigned DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `umkm_ecommerce` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `umkm_id` int unsigned NOT NULL,
  `platform` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'nama platform bebas, e.g. Shopee, Tokopedia',
  `url` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `umkm_id` (`umkm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `umkm_produk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `umkm_id` int unsigned NOT NULL,
  `nama_produk` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `harga` decimal(15,2) DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `umkm_id` (`umkm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `umkm_produk_gambar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `produk_id` int unsigned NOT NULL,
  `gambar_path` varchar(500) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produk_id` (`produk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `user_profiles` (
  `user_id` bigint unsigned NOT NULL,
  `foto_profil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_lengkap` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tempat_lahir` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agama` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pekerjaan` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nik` text COLLATE utf8mb4_unicode_ci,
  `nik_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uk_profiles_nik_hash` (`nik_hash`),
  CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `security_question` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `security_answer_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('admin','staf','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `daftar_via` enum('email','nik') COLLATE utf8mb4_unicode_ci DEFAULT 'email',
  `last_seen_at` datetime DEFAULT NULL,
  `firebase_uid` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`),
  UNIQUE KEY `uk_users_firebase_uid` (`firebase_uid`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_firebase_uid` (`firebase_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO `migrations` VALUES (1,'2026-01-02-101717','App\\Database\\Migrations\\CreatePerangkatDesaTable','default','App',1767349148,1);
INSERT INTO `migrations` VALUES (2,'2026-01-03-000000','App\\Database\\Migrations\\AddKodeUnikToLettersTable','default','App',1767484983,2);
INSERT INTO `migrations` VALUES (3,'2026-01-04-000000','App\\Database\\Migrations\\ChangeTipeSuratToEnum','default','App',1767589677,3);
INSERT INTO `migrations` VALUES (4,'2026-01-06-000000','App\\Database\\Migrations\\CreateEmailQueueTable','default','App',1767875431,4);
INSERT INTO `migrations` VALUES (5,'2026-01-12-025949','App\\Database\\Migrations\\AddJenisKelaminToUserProfiles','default','App',1768187091,5);
INSERT INTO `migrations` VALUES (6,'2026-01-14-035118','App\\Database\\Migrations\\DropProjectTables','default','App',1768362702,6);
INSERT INTO `migrations` VALUES (7,'2026-01-14-055608','App\\Database\\Migrations\\DropPopulationColumnsFromDesaProfile','default','App',1768370187,7);
INSERT INTO `migrations` VALUES (8,'2026-01-14-060043','App\\Database\\Migrations\\RefactorDesaProfileSchema','default','App',1768370646,8);
INSERT INTO `migrations` VALUES (9,'2026-01-14-060342','App\\Database\\Migrations\\RestructureDesaProfile','default','App',1768370646,8);
INSERT INTO `migrations` VALUES (10,'2026-01-14-062016','App\\Database\\Migrations\\AddVisiMisiToDesaProfile','default','App',1768371637,9);
INSERT INTO `migrations` VALUES (11,'2026-01-14-062617','App\\Database\\Migrations\\CreateGeografiDesaTable','default','App',1768371997,10);
INSERT INTO `migrations` VALUES (12,'2026-01-14-113838','App\\Database\\Migrations\\CreateInventarisDesaTable','default','App',1768390746,11);
INSERT INTO `migrations` VALUES (13,'2026-01-14-131346','App\\Database\\Migrations\\CreatePengumumanTable','default','App',1768396469,12);
INSERT INTO `migrations` VALUES (14,'2026-01-14-141316','App\\Database\\Migrations\\CreatePengaduanTable','default','App',1768400025,13);
INSERT INTO `migrations` VALUES (15,'2026-05-07-000000','App\\Database\\Migrations\\UpdateLetterStatusEnum','default','App',1778109526,14);
INSERT INTO `migrations` VALUES (16,'2026-05-07-010000','App\\Database\\Migrations\\CreateUmkmTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (17,'2026-05-07-010001','App\\Database\\Migrations\\CreateUmkmEcommerceTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (18,'2026-05-07-010002','App\\Database\\Migrations\\CreateUmkmProdukTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (19,'2026-05-07-010003','App\\Database\\Migrations\\CreateUmkmProdukGambarTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (20,'2026-05-07-010004','App\\Database\\Migrations\\CreatePariwisataTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (21,'2026-05-07-010005','App\\Database\\Migrations\\CreatePariwisataGambarTable','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (22,'2026-05-07-010006','App\\Database\\Migrations\\AddRelatedUmkmIdToNotifications','default','App',1778115439,15);
INSERT INTO `migrations` VALUES (23,'2026-05-08-010007','App\\Database\\Migrations\\AddRelatedPengaduanIdToNotifications','default','App',1778244354,16);
INSERT INTO `migrations` VALUES (24,'2026-05-12-000001','App\\Database\\Migrations\\AddFotoTokoToUmkm','default','App',1778561685,17);
INSERT INTO `migrations` VALUES (25,'2026-05-18-000001','App\\Database\\Migrations\\AddLastSeenAtToUsers','default','App',1779062457,18);
INSERT INTO `migrations` VALUES (26,'2026-05-18-000002','App\\Database\\Migrations\\AddJenisKelaminToUserProfiles','default','App',1779077466,19);
INSERT INTO `migrations` VALUES (27,'2026-05-22-000001','App\\Database\\Migrations\\AddKontakToDesaProfile','default','App',1779447090,20);
INSERT INTO `migrations` VALUES (28,'2026-05-25-210000','App\\Database\\Migrations\\AddSecurityQuestionToUsers','default','App',1779715305,21);
INSERT INTO `migrations` VALUES (29,'2026-12-25-000001','App\\Database\\Migrations\\CreateDataWargaTable','default','App',1798198057,22);
INSERT INTO `migrations` VALUES (30,'2026-12-25-000002','App\\Database\\Migrations\\AllowNikAccountsOnUsers','default','App',1798198057,22);
INSERT INTO `migrations` VALUES (31,'2026-12-25-000003','App\\Database\\Migrations\\EncryptProfileNik','default','App',1798198058,22);

SET FOREIGN_KEY_CHECKS = 1;
