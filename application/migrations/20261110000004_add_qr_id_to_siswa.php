<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_qr_id_to_siswa
 *
 * Menambahkan kolom qr_id (CHAR 36, unik) di tabel siswa,
 * dan mengisi otomatis seluruh siswa yang sudah ada dengan UUID v4 unik.
 * Sesuai ATURAN_INDUK.md Bagian 11 & DATABASE.md Bagian 4.
 */
class Migration_Add_qr_id_to_siswa extends CI_Migration {

	/**
	 * Periksa apakah kolom sudah ada di tabel
	 *
	 * @param string $table
	 * @param string $column
	 * @return bool
	 */
	private function _has_column($table, $column)
	{
		return $this->db->field_exists($column, $table);
	}

	/**
	 * Periksa apakah indeks sudah ada di tabel
	 *
	 * @param string $table
	 * @param string $index_name
	 * @return bool
	 */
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

	public function up()
	{
		if ($this->db->table_exists('siswa'))
		{
			// 1. Tambah kolom qr_id CHAR(36) nullable jika belum ada
			if ( ! $this->_has_column('siswa', 'qr_id'))
			{
				$this->db->query("ALTER TABLE `siswa` ADD COLUMN `qr_id` CHAR(36) NULL AFTER `nisn`");
			}

			// 2. Isi nilai UUID v4 untuk setiap siswa yang qr_id-nya masih kosong/null
			$rows = $this->db->query("SELECT `id` FROM `siswa` WHERE `qr_id` IS NULL OR `qr_id` = ''")->result();
			if ( ! empty($rows))
			{
				foreach ($rows as $s)
				{
					$uuid = function_exists('generate_uuid_v4') ? generate_uuid_v4() : sprintf(
						'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
						mt_rand(0, 0xffff), mt_rand(0, 0xffff),
						mt_rand(0, 0xffff),
						mt_rand(0, 0x0fff) | 0x4000,
						mt_rand(0, 0x3fff) | 0x8000,
						mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
					);

					$this->db->update('siswa', array('qr_id' => $uuid), array('id' => $s->id));
				}
			}

			// 3. Pastikan kolom qr_id NOT NULL dan tambahkan indeks UNIQUE jika belum ada
			$this->db->query("ALTER TABLE `siswa` MODIFY COLUMN `qr_id` CHAR(36) NOT NULL");

			if ( ! $this->_has_index('siswa', 'qr_id') && ! $this->_has_index('siswa', 'uk_siswa_qr_id'))
			{
				$this->db->query("ALTER TABLE `siswa` ADD UNIQUE KEY `uk_siswa_qr_id` (`qr_id`)");
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('siswa') && $this->_has_column('siswa', 'qr_id'))
		{
			if ($this->_has_index('siswa', 'uk_siswa_qr_id'))
			{
				$this->db->query("ALTER TABLE `siswa` DROP INDEX `uk_siswa_qr_id`");
			}
			elseif ($this->_has_index('siswa', 'qr_id'))
			{
				$this->db->query("ALTER TABLE `siswa` DROP INDEX `qr_id`");
			}

			$this->db->query("ALTER TABLE `siswa` DROP COLUMN `qr_id`");
		}
	}
}
