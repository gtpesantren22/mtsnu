-- ============================================================
-- SQL Schema & Initial Seed: Aplikasi Absensi & Jurnal KBM MTs NU
-- Kompatibel dengan MySQL 5.7+ / MariaDB 10.3+ / InfinityFree
-- Collation: utf8mb4_unicode_ci | Engine: InnoDB
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. Tabel users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin_utama','admin','guru','kepsek') NOT NULL DEFAULT 'guru',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `wajib_ganti_password` tinyint(1) NOT NULL DEFAULT 0,
  `device_id` varchar(100) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `device_locked_at` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel guru
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `guru`;
CREATE TABLE `guru` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) UNSIGNED NOT NULL,
  `nip` varchar(30) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `jk` enum('L','P') NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `jabatan` enum('guru','kepsek') NOT NULL DEFAULT 'guru',
  `foto` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_guru_active_jabatan` (`is_active`,`jabatan`),
  CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel tahun_pelajaran
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `tahun_pelajaran`;
CREATE TABLE `tahun_pelajaran` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` varchar(20) NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel semester
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `semester`;
CREATE TABLE `semester` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_pelajaran_id` int(11) UNSIGNED NOT NULL,
  `nama` enum('Ganjil','Genap') NOT NULL,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_semester_active` (`is_active`),
  UNIQUE KEY `uk_semester_tp_nama` (`tahun_pelajaran_id`,`nama`),
  CONSTRAINT `fk_semester_tp` FOREIGN KEY (`tahun_pelajaran_id`) REFERENCES `tahun_pelajaran` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel mapel
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `mapel`;
CREATE TABLE `mapel` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Tabel kelas
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `kelas`;
CREATE TABLE `kelas` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_pelajaran_id` int(11) UNSIGNED NOT NULL,
  `nama` varchar(20) NOT NULL,
  `tingkat` enum('7','8','9') NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kelas_tp_nama` (`tahun_pelajaran_id`,`nama`),
  CONSTRAINT `fk_kelas_tp` FOREIGN KEY (`tahun_pelajaran_id`) REFERENCES `tahun_pelajaran` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. Tabel siswa
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `siswa`;
CREATE TABLE `siswa` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nis` varchar(30) NOT NULL,
  `nisn` varchar(30) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `jk` enum('L','P') NOT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nama_bapak` varchar(100) DEFAULT NULL,
  `no_hp_bapak` varchar(20) DEFAULT NULL,
  `nama_ibu` varchar(100) DEFAULT NULL,
  `no_hp_ibu` varchar(20) DEFAULT NULL,
  `status` enum('aktif','lulus','keluar') NOT NULL DEFAULT 'aktif',
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nis` (`nis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. Tabel kelas_siswa
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `kelas_siswa`;
CREATE TABLE `kelas_siswa` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` int(11) UNSIGNED NOT NULL,
  `siswa_id` int(11) UNSIGNED NOT NULL,
  `tgl_masuk` date NOT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `status` enum('aktif','pindah_kelas','keluar') NOT NULL DEFAULT 'aktif',
  `keterangan` varchar(255) DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ks_kelas_tanggal` (`kelas_id`,`tgl_masuk`,`tgl_keluar`),
  KEY `idx_ks_siswa_status` (`siswa_id`,`status`),
  CONSTRAINT `fk_ks_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. Tabel jadwal
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `jadwal`;
CREATE TABLE `jadwal` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id` int(11) UNSIGNED NOT NULL,
  `hari` tinyint(4) NOT NULL,
  `jam_ke` tinyint(4) NOT NULL,
  `kelas_id` int(11) UNSIGNED NOT NULL,
  `mapel_id` int(11) UNSIGNED NOT NULL,
  `guru_id` int(11) UNSIGNED NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jadwal_sem_hari_jam` (`semester_id`,`hari`,`jam_ke`),
  KEY `idx_jadwal_guru_sem` (`guru_id`,`semester_id`),
  UNIQUE KEY `uk_jadwal_guru_bentrok` (`semester_id`,`guru_id`,`hari`,`jam_ke`),
  UNIQUE KEY `uk_jadwal_kelas_bentrok` (`semester_id`,`kelas_id`,`hari`,`jam_ke`),
  CONSTRAINT `fk_jadwal_semester` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jadwal_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jadwal_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapel` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jadwal_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. Tabel guru_pengganti
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `guru_pengganti`;
CREATE TABLE `guru_pengganti` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `jadwal_id` int(11) UNSIGNED NOT NULL,
  `guru_asli_id` int(11) UNSIGNED NOT NULL,
  `guru_pengganti_id` int(11) UNSIGNED NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `dibuat_oleh` int(11) UNSIGNED NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gp_guru_pengganti` (`guru_pengganti_id`,`tanggal`),
  KEY `idx_gp_guru_asli` (`guru_asli_id`,`tanggal`),
  UNIQUE KEY `uk_gp_tanggal_jadwal` (`tanggal`,`jadwal_id`),
  CONSTRAINT `fk_gp_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gp_guru_asli` FOREIGN KEY (`guru_asli_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gp_guru_pengganti` FOREIGN KEY (`guru_pengganti_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_gp_dibuat_oleh` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. Tabel absensi_guru
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `absensi_guru`;
CREATE TABLE `absensi_guru` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `guru_id` int(11) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `jam_datang` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `status` enum('hadir','terlambat','izin','sakit','dinas') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `sumber` enum('guru','admin') NOT NULL DEFAULT 'guru',
  `dikoreksi_oleh` int(11) UNSIGNED DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_absensi_tanggal` (`tanggal`),
  KEY `idx_absensi_status` (`status`),
  UNIQUE KEY `uk_ag_guru_tanggal` (`guru_id`,`tanggal`),
  CONSTRAINT `fk_ag_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ag_dikoreksi_oleh` FOREIGN KEY (`dikoreksi_oleh`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12. Tabel kode_harian
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `kode_harian`;
CREATE TABLE `kode_harian` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `kode` varchar(10) NOT NULL,
  `status` enum('belum_dipakai','sudah_dipakai') NOT NULL DEFAULT 'belum_dipakai',
  `dipakai_oleh` int(11) UNSIGNED DEFAULT NULL,
  `jenis_absen` enum('datang','pulang') DEFAULT NULL,
  `dipakai_pada` datetime DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  KEY `tanggal_status` (`tanggal`,`status`),
  KEY `fk_kh_guru` (`dipakai_oleh`),
  CONSTRAINT `fk_kh_guru` FOREIGN KEY (`dipakai_oleh`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13. Tabel jurnal
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `jurnal`;
CREATE TABLE `jurnal` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `jadwal_id` int(11) UNSIGNED NOT NULL,
  `semester_id` int(11) UNSIGNED NOT NULL,
  `kelas_id` int(11) UNSIGNED NOT NULL,
  `mapel_id` int(11) UNSIGNED NOT NULL,
  `jam_ke` tinyint(4) NOT NULL,
  `guru_id` int(11) UNSIGNED NOT NULL,
  `guru_asli_id` int(11) UNSIGNED DEFAULT NULL,
  `materi` text NOT NULL,
  `catatan` text DEFAULT NULL,
  `diubah_oleh_admin` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jurnal_guru_tanggal` (`guru_id`,`tanggal`),
  KEY `idx_jurnal_kelas_tanggal` (`kelas_id`,`tanggal`),
  KEY `idx_jurnal_semester_tanggal` (`semester_id`,`tanggal`),
  KEY `idx_jurnal_tanggal` (`tanggal`),
  UNIQUE KEY `uk_jurnal_tanggal_jadwal` (`tanggal`,`jadwal_id`),
  CONSTRAINT `fk_jurnal_jadwal` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jurnal_semester` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jurnal_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jurnal_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapel` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jurnal_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_jurnal_guru_asli` FOREIGN KEY (`guru_asli_id`) REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 14. Tabel jurnal_siswa
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `jurnal_siswa`;
CREATE TABLE `jurnal_siswa` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `jurnal_id` int(11) UNSIGNED NOT NULL,
  `siswa_id` int(11) UNSIGNED NOT NULL,
  `status` enum('H','S','I','A') NOT NULL DEFAULT 'H',
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jurnal_status` (`status`),
  UNIQUE KEY `uk_js_jurnal_siswa` (`jurnal_id`,`siswa_id`),
  CONSTRAINT `fk_js_jurnal` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_js_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 15. Tabel hari_libur
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `hari_libur`;
CREATE TABLE `hari_libur` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 16. Tabel pengaturan
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `pengaturan`;
CREATE TABLE `pengaturan` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kunci` varchar(50) NOT NULL,
  `nilai` text DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT NULL,
  `diubah_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kunci` (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 17. Tabel log_aktivitas
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `log_aktivitas`;
CREATE TABLE `log_aktivitas` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) UNSIGNED DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `modul` varchar(50) NOT NULL,
  `data_id` varchar(50) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `dibuat_pada` (`dibuat_pada`),
  KEY `user_id` (`user_id`),
  KEY `idx_log_modul_aksi` (`modul`,`aksi`),
  KEY `idx_log_user_waktu` (`user_id`,`dibuat_pada`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 18. Tabel login_attempt
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempt`;
CREATE TABLE `login_attempt` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `waktu` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip_waktu` (`ip`,`waktu`),
  KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 19. Tabel ci_sessions (Native CI3 Session Storage)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `ci_sessions`;
CREATE TABLE `ci_sessions` (
  `id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `timestamp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `data` blob NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ci_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel migrations tracking (CodeIgniter 3)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `version` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `migrations` (`version`) VALUES (20261109000002);

-- ------------------------------------------------------------
-- PENGATURAN AWAL SISTEM
-- Catatan: Akun Admin Utama dibuat secara aman via URL /migrate/seed
-- agar hash password bcrypt terenkripsi sempurna oleh PHP server.
-- ------------------------------------------------------------
INSERT INTO `pengaturan` (`kunci`, `nilai`, `dibuat_pada`) VALUES
('nama_lembaga', 'MTs Nahdlatul Ulama', NOW()),
('alamat', 'Jl. Pendidikan No. 1', NOW()),
('nama_kepala_sekolah', 'H. Ahmad Dahlan, M.Pd.', NOW()),
('jam_masuk', '07:00', NOW()),
('jam_pulang', '14:00', NOW()),
('toleransi_menit', '0', NOW()),
('hari_kerja', '1,2,3,4,5', NOW()),
('pakai_kode_harian', '1', NOW()),
('pakai_kunci_perangkat', '1', NOW());

SET FOREIGN_KEY_CHECKS = 1;
