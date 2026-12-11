<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_kelas_siswa_index
 *
 * Menambahkan indeks komposit pada tabel kelas_siswa untuk mempercepat
 * query penempatan kelas aktif berdasarkan tanggal (harian dan rekap siswa).
 */
class Migration_Add_kelas_siswa_index extends CI_Migration {

	/**
	 * Periksa apakah indeks sudah ada pada tabel tertentu.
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
		if ($this->db->table_exists('kelas_siswa'))
		{
			if ( ! $this->_has_index('kelas_siswa', 'idx_ks_siswa_status_tgl'))
			{
				$this->db->query('ALTER TABLE `kelas_siswa` ADD INDEX `idx_ks_siswa_status_tgl` (`siswa_id`, `status`, `tgl_masuk`, `tgl_keluar`)');
			}
			if ( ! $this->_has_index('kelas_siswa', 'idx_ks_kelas_status'))
			{
				$this->db->query('ALTER TABLE `kelas_siswa` ADD INDEX `idx_ks_kelas_status` (`kelas_id`, `status`)');
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('kelas_siswa'))
		{
			if ($this->_has_index('kelas_siswa', 'idx_ks_siswa_status_tgl'))
			{
				$this->db->query('ALTER TABLE `kelas_siswa` DROP INDEX `idx_ks_siswa_status_tgl`');
			}
			if ($this->_has_index('kelas_siswa', 'idx_ks_kelas_status'))
			{
				$this->db->query('ALTER TABLE `kelas_siswa` DROP INDEX `idx_ks_kelas_status`');
			}
		}
	}
}
