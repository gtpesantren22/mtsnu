<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Create_absensi_siswa
 *
 * Menambahkan tabel absensi_siswa dan kunci-kunci pengaturan kehadiran siswa.
 * Sesuai DATABASE.md bagian "Tabel Kehadiran Siswa (Gerbang)" dan ATURAN_INDUK.md bagian 11.
 */
class Migration_Create_absensi_siswa extends CI_Migration {

	public function up()
	{
		// 1. Buat Tabel absensi_siswa jika belum ada
		if ( ! $this->db->table_exists('absensi_siswa'))
		{
			$this->db->query("
				CREATE TABLE IF NOT EXISTS `absensi_siswa` (
				  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
				  `siswa_id` INT(11) UNSIGNED NOT NULL,
				  `kelas_id` INT(11) UNSIGNED NOT NULL,
				  `tanggal` DATE NOT NULL,
				  `jam_datang` TIME NULL DEFAULT NULL,
				  `jam_pulang` TIME NULL DEFAULT NULL,
				  `status` ENUM('hadir','terlambat','izin','sakit') NOT NULL DEFAULT 'hadir',
				  `keterangan` VARCHAR(255) NULL DEFAULT NULL,
				  `sumber` ENUM('scan','admin') NOT NULL DEFAULT 'scan',
				  `dikoreksi_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
				  `dibuat_pada` DATETIME NOT NULL,
				  PRIMARY KEY (`id`),
				  UNIQUE KEY `uk_absensi_siswa_tanggal` (`siswa_id`, `tanggal`),
				  KEY `idx_absensi_siswa_tgl_kls` (`tanggal`, `kelas_id`),
				  KEY `idx_absensi_siswa_status` (`status`),
				  CONSTRAINT `fk_absensi_siswa_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
				  CONSTRAINT `fk_absensi_siswa_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
				  CONSTRAINT `fk_absensi_siswa_dikoreksi` FOREIGN KEY (`dikoreksi_oleh`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
			");
		}

		// 2. Tambahkan default kunci-kunci pengaturan kehadiran siswa di tabel pengaturan
		if ($this->db->table_exists('pengaturan'))
		{
			$default_settings = array(
				'siswa_absensi_aktif'    => '1',
				'siswa_jam_masuk'        => '07:00',
				'siswa_jam_pulang'       => '13:00',
				'siswa_toleransi_menit'  => '0',
				'siswa_jeda_scan_menit'  => '60',
			);

			$now = date('Y-m-d H:i:s');
			foreach ($default_settings as $k => $v)
			{
				$cek = $this->db->get_where('pengaturan', array('kunci' => $k))->row();
				if ( ! $cek)
				{
					$this->db->insert('pengaturan', array(
						'kunci'       => $k,
						'nilai'       => $v,
						'dibuat_pada' => $now,
					));
				}
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('absensi_siswa'))
		{
			$this->db->query("DROP TABLE IF EXISTS `absensi_siswa`");
		}

		if ($this->db->table_exists('pengaturan'))
		{
			$this->db->where_in('kunci', array(
				'siswa_absensi_aktif',
				'siswa_jam_masuk',
				'siswa_jam_pulang',
				'siswa_toleransi_menit',
				'siswa_jeda_scan_menit',
			))->delete('pengaturan');
		}
	}
}
