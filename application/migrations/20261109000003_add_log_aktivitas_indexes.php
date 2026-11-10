<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_log_aktivitas_indexes
 *
 * Menambahkan indeks database pada tabel log_aktivitas untuk mempercepat
 * pengurutan waktu terbaru, filter rentang tanggal, dan filter pengguna.
 */
class Migration_Add_log_aktivitas_indexes extends CI_Migration {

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
		if ($this->db->table_exists('log_aktivitas'))
		{
			if ( ! $this->_has_index('log_aktivitas', 'idx_log_dibuat_pada'))
			{
				$this->db->query('ALTER TABLE `log_aktivitas` ADD INDEX `idx_log_dibuat_pada` (`dibuat_pada`)');
			}
			if ( ! $this->_has_index('log_aktivitas', 'idx_log_user_dibuat'))
			{
				$this->db->query('ALTER TABLE `log_aktivitas` ADD INDEX `idx_log_user_dibuat` (`user_id`, `dibuat_pada`)');
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('log_aktivitas'))
		{
			if ($this->_has_index('log_aktivitas', 'idx_log_dibuat_pada'))
			{
				$this->db->query('ALTER TABLE `log_aktivitas` DROP INDEX `idx_log_dibuat_pada`');
			}
			if ($this->_has_index('log_aktivitas', 'idx_log_user_dibuat'))
			{
				$this->db->query('ALTER TABLE `log_aktivitas` DROP INDEX `idx_log_user_dibuat`');
			}
		}
	}
}

