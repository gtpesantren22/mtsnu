<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Production_indexes_and_foto
 *
 * Menyelaraskan skema migrasi dengan kolom `guru.foto` serta menambahkan indeks
 * performa pada kolom yang sering difilter (tanggal, guru_id, kelas_id, semester_id,
 * status, dan log_aktivitas) secara idempoten.
 */
class Migration_Production_indexes_and_foto extends CI_Migration {

	public function up()
	{
		// 1. Selaraskan kolom guru.foto pada skema migrasi (sudah menjadi bagian dari DATABASE.md)
		if ($this->db->table_exists('guru') && ! $this->db->field_exists('foto', 'guru'))
		{
			$this->db->query("ALTER TABLE `guru` ADD COLUMN `foto` VARCHAR(255) DEFAULT NULL AFTER `jabatan`");
		}

		// 2. Indeks performa pada tabel yang sering difilter & diagregasi
		$indexes = array(
			'guru' => array(
				'idx_guru_active_jabatan' => '(`is_active`, `jabatan`)',
			),
			'semester' => array(
				'idx_semester_active' => '(`is_active`)',
			),
			'kelas_siswa' => array(
				'idx_ks_kelas_tanggal' => '(`kelas_id`, `tgl_masuk`, `tgl_keluar`)',
				'idx_ks_siswa_status'  => '(`siswa_id`, `status`)',
			),
			'jadwal' => array(
				'idx_jadwal_sem_hari_jam' => '(`semester_id`, `hari`, `jam_ke`)',
				'idx_jadwal_guru_sem'     => '(`guru_id`, `semester_id`)',
			),
			'guru_pengganti' => array(
				'idx_gp_guru_pengganti' => '(`guru_pengganti_id`, `tanggal`)',
				'idx_gp_guru_asli'      => '(`guru_asli_id`, `tanggal`)',
			),
			'absensi_guru' => array(
				'idx_absensi_tanggal' => '(`tanggal`)',
				'idx_absensi_status'  => '(`status`)',
			),
			'jurnal' => array(
				'idx_jurnal_guru_tanggal'     => '(`guru_id`, `tanggal`)',
				'idx_jurnal_kelas_tanggal'    => '(`kelas_id`, `tanggal`)',
				'idx_jurnal_semester_tanggal' => '(`semester_id`, `tanggal`)',
				'idx_jurnal_tanggal'          => '(`tanggal`)',
			),
			'jurnal_siswa' => array(
				'idx_jurnal_status' => '(`status`)',
			),
			'log_aktivitas' => array(
				'idx_log_modul_aksi' => '(`modul`, `aksi`)',
				'idx_log_user_waktu' => '(`user_id`, `dibuat_pada`)',
			),
		);

		foreach ($indexes as $table => $table_indexes)
		{
			if ( ! $this->db->table_exists($table))
			{
				continue;
			}

			foreach ($table_indexes as $index_name => $columns_sql)
			{
				if ( ! $this->_index_exists($table, $index_name))
				{
					$this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$index_name}` {$columns_sql}");
				}
			}
		}
	}

	public function down()
	{
		$indexes = array(
			'guru'           => array('idx_guru_active_jabatan'),
			'semester'       => array('idx_semester_active'),
			'kelas_siswa'    => array('idx_ks_kelas_tanggal', 'idx_ks_siswa_status'),
			'jadwal'         => array('idx_jadwal_sem_hari_jam', 'idx_jadwal_guru_sem'),
			'guru_pengganti' => array('idx_gp_guru_pengganti', 'idx_gp_guru_asli'),
			'absensi_guru'   => array('idx_absensi_tanggal', 'idx_absensi_status'),
			'jurnal'         => array('idx_jurnal_guru_tanggal', 'idx_jurnal_kelas_tanggal', 'idx_jurnal_semester_tanggal', 'idx_jurnal_tanggal'),
			'jurnal_siswa'   => array('idx_jurnal_status'),
			'log_aktivitas'  => array('idx_log_modul_aksi', 'idx_log_user_waktu'),
		);

		foreach ($indexes as $table => $index_names)
		{
			if ( ! $this->db->table_exists($table))
			{
				continue;
			}

			foreach ($index_names as $index_name)
			{
				if ($this->_index_exists($table, $index_name))
				{
					$this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$index_name}`");
				}
			}
		}
	}

	/**
	 * Cek apakah nama indeks sudah ada pada tabel (idempoten)
	 *
	 * @param string $table
	 * @param string $index_name
	 * @return bool
	 */
	private function _index_exists($table, $index_name)
	{
		$res = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", array($index_name));
		return ($res && $res->num_rows() > 0);
	}
}

