<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Optimize_indexes
 *
 * Menambahkan indeks performa untuk kolom yang sering difilter pada tabel master:
 * - siswa(status)
 * - guru(is_active)
 * - users(role, is_active)
 * Sesuai ATURAN_INDUK.md dan persiapan rilis produksi.
 */
class Migration_Optimize_indexes extends CI_Migration {

	/**
	 * Periksa apakah indeks sudah ada pada tabel tertentu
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
		// 1. Indeks status siswa
		if ($this->db->table_exists('siswa'))
		{
			if ( ! $this->_has_index('siswa', 'idx_siswa_status'))
			{
				$this->db->query('ALTER TABLE `siswa` ADD INDEX `idx_siswa_status` (`status`)');
			}
		}

		// 2. Indeks keaktifan guru
		if ($this->db->table_exists('guru'))
		{
			if ( ! $this->_has_index('guru', 'idx_guru_is_active'))
			{
				$this->db->query('ALTER TABLE `guru` ADD INDEX `idx_guru_is_active` (`is_active`)');
			}
		}

		// 3. Indeks role dan keaktifan user
		if ($this->db->table_exists('users'))
		{
			if ( ! $this->_has_index('users', 'idx_users_role_active'))
			{
				$this->db->query('ALTER TABLE `users` ADD INDEX `idx_users_role_active` (`role`, `is_active`)');
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('siswa'))
		{
			if ($this->_has_index('siswa', 'idx_siswa_status'))
			{
				$this->db->query('ALTER TABLE `siswa` DROP INDEX `idx_siswa_status`');
			}
		}

		if ($this->db->table_exists('guru'))
		{
			if ($this->_has_index('guru', 'idx_guru_is_active'))
			{
				$this->db->query('ALTER TABLE `guru` DROP INDEX `idx_guru_is_active`');
			}
		}

		if ($this->db->table_exists('users'))
		{
			if ($this->_has_index('users', 'idx_users_role_active'))
			{
				$this->db->query('ALTER TABLE `users` DROP INDEX `idx_users_role_active`');
			}
		}
	}
}
