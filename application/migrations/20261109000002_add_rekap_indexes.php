<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_rekap_indexes
 *
 * Menambahkan indeks database untuk optimasi query rekap kehadiran dan rekap jurnal KBM.
 */
class Migration_Add_rekap_indexes extends CI_Migration {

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
		if ($this->db->table_exists('absensi_guru'))
		{
			if ( ! $this->_has_index('absensi_guru', 'idx_absensi_tanggal'))
			{
				$this->db->query('ALTER TABLE `absensi_guru` ADD INDEX `idx_absensi_tanggal` (`tanggal`)');
			}
			if ( ! $this->_has_index('absensi_guru', 'idx_absensi_status'))
			{
				$this->db->query('ALTER TABLE `absensi_guru` ADD INDEX `idx_absensi_status` (`status`)');
			}
		}

		if ($this->db->table_exists('jurnal'))
		{
			if ( ! $this->_has_index('jurnal', 'idx_jurnal_guru_tanggal'))
			{
				$this->db->query('ALTER TABLE `jurnal` ADD INDEX `idx_jurnal_guru_tanggal` (`guru_id`, `tanggal`)');
			}
			if ( ! $this->_has_index('jurnal', 'idx_jurnal_kelas_tanggal'))
			{
				$this->db->query('ALTER TABLE `jurnal` ADD INDEX `idx_jurnal_kelas_tanggal` (`kelas_id`, `tanggal`)');
			}
		}

		if ($this->db->table_exists('jadwal'))
		{
			if ( ! $this->_has_index('jadwal', 'idx_jadwal_semester_hari'))
			{
				$this->db->query('ALTER TABLE `jadwal` ADD INDEX `idx_jadwal_semester_hari` (`semester_id`, `hari`, `jam_ke`)');
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('absensi_guru'))
		{
			if ($this->_has_index('absensi_guru', 'idx_absensi_tanggal'))
			{
				$this->db->query('ALTER TABLE `absensi_guru` DROP INDEX `idx_absensi_tanggal`');
			}
			if ($this->_has_index('absensi_guru', 'idx_absensi_status'))
			{
				$this->db->query('ALTER TABLE `absensi_guru` DROP INDEX `idx_absensi_status`');
			}
		}

		if ($this->db->table_exists('jurnal'))
		{
			if ($this->_has_index('jurnal', 'idx_jurnal_guru_tanggal'))
			{
				$this->db->query('ALTER TABLE `jurnal` DROP INDEX `idx_jurnal_guru_tanggal`');
			}
			if ($this->_has_index('jurnal', 'idx_jurnal_kelas_tanggal'))
			{
				$this->db->query('ALTER TABLE `jurnal` DROP INDEX `idx_jurnal_kelas_tanggal`');
			}
		}

		if ($this->db->table_exists('jadwal'))
		{
			if ($this->_has_index('jadwal', 'idx_jadwal_semester_hari'))
			{
				$this->db->query('ALTER TABLE `jadwal` DROP INDEX `idx_jadwal_semester_hari`');
			}
		}
	}
}

