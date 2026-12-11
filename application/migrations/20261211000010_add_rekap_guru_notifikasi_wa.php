<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_rekap_guru_notifikasi_wa
 *
 * Memperluas tabel notifikasi_wa agar mendukung antrean & riwayat rekap kehadiran guru
 * ke grup WhatsApp tanpa merusak data notifikasi siswa yang sudah ada:
 * - Tambah kolom kategori ('siswa','rekap_guru') default 'siswa'
 * - Tambah kolom penerima ('wali','grup') default 'wali'
 * - Perluas ENUM jenis dengan 'rekap_pagi' dan 'rekap_sore'
 * - Tambah kolom tanggal_rekap (DATE NULL) dan bagian (TINYINT NULL)
 * - Jadikan absensi_siswa_id dan siswa_id boleh bernilai NULL
 * - Tambah indeks unik (jenis, tanggal_rekap, bagian) dan indeks kategori
 * - Tambah kunci pengaturan wa_rekap_guru_aktif, wa_rekap_pagi_aktif,
 *   wa_rekap_pagi_jam, wa_rekap_sore_jam, wa_grup_id
 */
class Migration_Add_rekap_guru_notifikasi_wa extends CI_Migration {

	private function _has_index($table, $index_name)
	{
		if ( ! $this->db->table_exists($table))
		{
			return FALSE;
		}
		$sql = 'SHOW INDEX FROM `' . $this->db->escape_str($table) . '` WHERE Key_name = ?';
		$res = $this->db->query($sql, array($index_name));
		return ($res && $res->num_rows() > 0);
	}

	private function _has_fk($table, $fk_name)
	{
		$db_name = $this->db->database;
		$res = $this->db->query(
			"SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'",
			array($db_name, $table, $fk_name)
		);
		return ($res && $res->num_rows() > 0);
	}

	public function up()
	{
		if ($this->db->table_exists('notifikasi_wa'))
		{
			// 1. Lepas FK sementara agar nullability absensi_siswa_id & siswa_id bisa diubah aman
			if ($this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_absensi'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP FOREIGN KEY `fk_notifikasi_wa_absensi`');
			}
			if ($this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_siswa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP FOREIGN KEY `fk_notifikasi_wa_siswa`');
			}

			// 2. Tambah kolom kategori (baris lama otomatis berkategori 'siswa')
			if ( ! $this->db->field_exists('kategori', 'notifikasi_wa'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD COLUMN `kategori` ENUM('siswa','rekap_guru') NOT NULL DEFAULT 'siswa' AFTER `id`");
			}

			// 3. Tambah kolom penerima ('wali' | 'grup')
			if ( ! $this->db->field_exists('penerima', 'notifikasi_wa'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD COLUMN `penerima` ENUM('wali','grup') NOT NULL DEFAULT 'wali' AFTER `kategori`");
			}

			// 4. Ubah absensi_siswa_id & siswa_id boleh NULL
			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `absensi_siswa_id` INT(11) UNSIGNED NULL DEFAULT NULL");
			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `siswa_id` INT(11) UNSIGNED NULL DEFAULT NULL");

			// 5. Perluas jenis dengan rekap_pagi & rekap_sore
			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `jenis` ENUM('datang','pulang','rekap_pagi','rekap_sore') NOT NULL");

			// 6. Tambah tanggal_rekap dan bagian
			if ( ! $this->db->field_exists('tanggal_rekap', 'notifikasi_wa'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD COLUMN `tanggal_rekap` DATE NULL DEFAULT NULL AFTER `jenis`");
			}
			if ( ! $this->db->field_exists('bagian', 'notifikasi_wa'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD COLUMN `bagian` TINYINT(3) UNSIGNED NULL DEFAULT NULL AFTER `tanggal_rekap`");
			}

			// 7. Tambah indeks unik rekap (jenis, tanggal_rekap, bagian) & indeks kategori
			if ( ! $this->_has_index('notifikasi_wa', 'uk_notifikasi_wa_rekap'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD UNIQUE KEY `uk_notifikasi_wa_rekap` (`jenis`, `tanggal_rekap`, `bagian`)");
			}
			if ( ! $this->_has_index('notifikasi_wa', 'idx_notifikasi_wa_kategori'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD KEY `idx_notifikasi_wa_kategori` (`kategori`)");
			}

			// 8. Pasang kembali FK
			if ( ! $this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_absensi'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD CONSTRAINT `fk_notifikasi_wa_absensi` FOREIGN KEY (`absensi_siswa_id`) REFERENCES `absensi_siswa` (`id`) ON UPDATE CASCADE ON DELETE CASCADE");
			}
			if ( ! $this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_siswa'))
			{
				$this->db->query("ALTER TABLE `notifikasi_wa` ADD CONSTRAINT `fk_notifikasi_wa_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT");
			}
		}

		// 9. Tambahkan kunci pengaturan baru rekap guru ke grup WhatsApp
		if ($this->db->table_exists('pengaturan'))
		{
			$new_settings = array(
				'wa_rekap_guru_aktif' => '0',
				'wa_rekap_pagi_aktif' => '0',
				'wa_rekap_pagi_jam'   => '08:00',
				'wa_rekap_sore_jam'   => '15:30',
				'wa_grup_id'          => '',
			);

			$now = date('Y-m-d H:i:s');
			foreach ($new_settings as $k => $v)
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
		if ($this->db->table_exists('pengaturan'))
		{
			$this->db->where_in('kunci', array(
				'wa_rekap_guru_aktif',
				'wa_rekap_pagi_aktif',
				'wa_rekap_pagi_jam',
				'wa_rekap_sore_jam',
				'wa_grup_id',
			))->delete('pengaturan');
		}

		if ($this->db->table_exists('notifikasi_wa'))
		{
			// Hapus baris rekap_guru sebelum rollback kolom
			$this->db->where('kategori', 'rekap_guru')->delete('notifikasi_wa');

			if ($this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_absensi'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP FOREIGN KEY `fk_notifikasi_wa_absensi`');
			}
			if ($this->_has_fk('notifikasi_wa', 'fk_notifikasi_wa_siswa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP FOREIGN KEY `fk_notifikasi_wa_siswa`');
			}

			if ($this->_has_index('notifikasi_wa', 'uk_notifikasi_wa_rekap'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP INDEX `uk_notifikasi_wa_rekap`');
			}
			if ($this->_has_index('notifikasi_wa', 'idx_notifikasi_wa_kategori'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP INDEX `idx_notifikasi_wa_kategori`');
			}

			if ($this->db->field_exists('bagian', 'notifikasi_wa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP COLUMN `bagian`');
			}
			if ($this->db->field_exists('tanggal_rekap', 'notifikasi_wa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP COLUMN `tanggal_rekap`');
			}
			if ($this->db->field_exists('penerima', 'notifikasi_wa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP COLUMN `penerima`');
			}
			if ($this->db->field_exists('kategori', 'notifikasi_wa'))
			{
				$this->db->query('ALTER TABLE `notifikasi_wa` DROP COLUMN `kategori`');
			}

			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `jenis` ENUM('datang','pulang') NOT NULL");
			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `absensi_siswa_id` INT(11) UNSIGNED NOT NULL");
			$this->db->query("ALTER TABLE `notifikasi_wa` MODIFY COLUMN `siswa_id` INT(11) UNSIGNED NOT NULL");

			$this->db->query("ALTER TABLE `notifikasi_wa` ADD CONSTRAINT `fk_notifikasi_wa_absensi` FOREIGN KEY (`absensi_siswa_id`) REFERENCES `absensi_siswa` (`id`) ON UPDATE CASCADE ON DELETE CASCADE");
			$this->db->query("ALTER TABLE `notifikasi_wa` ADD CONSTRAINT `fk_notifikasi_wa_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT");
		}
	}
}
