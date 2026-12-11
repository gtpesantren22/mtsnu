<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Create_notifikasi_wa
 *
 * Membuat tabel notifikasi_wa untuk antrean dan riwayat pengiriman notifikasi
 * WhatsApp kehadiran siswa (datang dan pulang) melalui gateway Fonnte.
 * Sesuai ATURAN_INDUK.md Bagian 5 & 11 serta DATABASE.md.
 */
class Migration_Create_notifikasi_wa extends CI_Migration {

	public function up()
	{
		if ( ! $this->db->table_exists('notifikasi_wa'))
		{
			$this->db->query("
				CREATE TABLE IF NOT EXISTS `notifikasi_wa` (
				  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
				  `absensi_siswa_id` INT(11) UNSIGNED NOT NULL,
				  `siswa_id` INT(11) UNSIGNED NOT NULL,
				  `jenis` ENUM('datang','pulang') NOT NULL,
				  `tujuan` VARCHAR(20) NULL DEFAULT NULL,
				  `isi_pesan` TEXT NOT NULL,
				  `status` ENUM('menunggu','diproses','terkirim','gagal','tanpa_nomor') NOT NULL DEFAULT 'menunggu',
				  `percobaan` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
				  `coba_lagi_pada` DATETIME NULL DEFAULT NULL,
				  `keterangan` VARCHAR(255) NULL DEFAULT NULL,
				  `dikirim_pada` DATETIME NULL DEFAULT NULL,
				  `dibuat_pada` DATETIME NOT NULL,
				  `diubah_pada` DATETIME NULL DEFAULT NULL,
				  PRIMARY KEY (`id`),
				  UNIQUE KEY `uk_notifikasi_wa_absensi_jenis` (`absensi_siswa_id`, `jenis`),
				  KEY `idx_notifikasi_wa_antrean` (`status`, `coba_lagi_pada`),
				  KEY `idx_notifikasi_wa_dibuat` (`dibuat_pada`),
				  KEY `idx_notifikasi_wa_siswa` (`siswa_id`),
				  CONSTRAINT `fk_notifikasi_wa_absensi` FOREIGN KEY (`absensi_siswa_id`) REFERENCES `absensi_siswa` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
				  CONSTRAINT `fk_notifikasi_wa_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
			");
		}
	}

	public function down()
	{
		if ($this->db->table_exists('notifikasi_wa'))
		{
			$this->db->query("DROP TABLE IF EXISTS `notifikasi_wa`");
		}
	}
}
