<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Guru_pengganti_model
 *
 * Model untuk mengelola penugasan guru pengganti harian (tabel guru_pengganti).
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Berlaku hanya pada tanggal tertentu.
 * - Indeks unik: (tanggal, jadwal_id).
 * - Jadwal asli di tabel jadwal tidak diubah.
 * - Jam pengganti muncul di beranda guru pengganti dan hilang dari beranda guru asli pada tanggal tersebut.
 */
#[\AllowDynamicProperties]
class Guru_pengganti_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel guru_pengganti tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('guru_pengganti'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `guru_pengganti` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`tanggal` date NOT NULL,
				`jadwal_id` int(11) NOT NULL,
				`guru_asli_id` int(11) NOT NULL,
				`guru_pengganti_id` int(11) NOT NULL,
				`keterangan` varchar(255) DEFAULT NULL,
				`dibuat_oleh` int(11) DEFAULT NULL,
				`dibuat_pada` datetime NOT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_gp_tanggal_jadwal` (`tanggal`,`jadwal_id`),
				KEY `idx_gp_guru_pengganti` (`guru_pengganti_id`,`tanggal`),
				KEY `idx_gp_guru_asli` (`guru_asli_id`,`tanggal`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Ambil daftar jadwal di mana seorang guru bertugas sebagai pengganti pada tanggal tertentu
	 *
	 * @param int $guru_id ID guru pengganti
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return array
	 */
	public function get_tugas_pengganti_hari_ini($guru_id, $tanggal)
	{
		$this->db->select('
			gp.id as pengganti_id,
			gp.tanggal,
			gp.keterangan as keterangan_pengganti,
			gp.guru_asli_id,
			ga.nama as guru_asli_nama,
			j.id,
			j.semester_id,
			j.guru_id as guru_jadwal_id,
			j.mapel_id,
			j.kelas_id,
			j.hari,
			j.jam_ke,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat
		');
		$this->db->from('guru_pengganti gp');
		$this->db->join('jadwal j', 'j.id = gp.jadwal_id');
		$this->db->join('guru ga', 'ga.id = gp.guru_asli_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->where('gp.guru_pengganti_id', (int)$guru_id);
		$this->db->where('gp.tanggal', $tanggal);
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar jadwal_id asli milik guru yang digantikan orang lain pada tanggal tertentu
	 * (Digunakan untuk menyembunyikan jam tersebut dari beranda guru asli)
	 *
	 * @param int $guru_id ID guru asli
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return array Array berisi jadwal_id
	 */
	public function get_jadwal_id_digantikan_hari_ini($guru_id, $tanggal)
	{
		$rows = $this->db->select('jadwal_id')
		                 ->where('guru_asli_id', (int)$guru_id)
		                 ->where('tanggal', $tanggal)
		                 ->get('guru_pengganti')
		                 ->result_array();

		return array_column($rows, 'jadwal_id');
	}

	/**
	 * Ambil satu data penugasan pengganti berdasarkan tanggal dan jadwal_id
	 *
	 * @param string $tanggal
	 * @param int $jadwal_id
	 * @return object|null
	 */
	public function get_by_tanggal_jadwal($tanggal, $jadwal_id)
	{
		$this->db->select('gp.*, ga.nama as guru_asli_nama, gp_user.nama as guru_pengganti_nama');
		$this->db->from('guru_pengganti gp');
		$this->db->join('guru ga', 'ga.id = gp.guru_asli_id', 'left');
		$this->db->join('guru gp_user', 'gp_user.id = gp.guru_pengganti_id', 'left');
		$this->db->where('gp.tanggal', $tanggal);
		$this->db->where('gp.jadwal_id', (int)$jadwal_id);

		return $this->db->get()->row();
	}

	/**
	 * Terapkan query filter daftar guru pengganti
	 *
	 * @param string $tanggal Filter tanggal opsional YYYY-MM-DD
	 * @param string $search Pencarian guru asli/pengganti/kelas/mapel/keterangan
	 */
	private function _apply_filters($tanggal = '', $search = '')
	{
		$this->db->from('guru_pengganti gp');
		$this->db->join('jadwal j', 'j.id = gp.jadwal_id');
		$this->db->join('guru ga', 'ga.id = gp.guru_asli_id', 'left');
		$this->db->join('guru gpn', 'gpn.id = gp.guru_pengganti_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('users u', 'u.id = gp.dibuat_oleh', 'left');

		if ( ! empty($tanggal))
		{
			$this->db->where('gp.tanggal', $tanggal);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('ga.nama', $search);
			$this->db->or_like('gpn.nama', $search);
			$this->db->or_like('k.nama', $search);
			$this->db->or_like('m.nama', $search);
			$this->db->or_like('gp.keterangan', $search);
			$this->db->group_end();
		}
	}

	/**
	 * Ambil daftar penugasan guru pengganti (paginated)
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $tanggal
	 * @param string $search
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $tanggal = '', $search = '')
	{
		$this->db->select('
			gp.*,
			j.semester_id,
			j.hari,
			j.jam_ke,
			ga.nama as guru_asli_nama,
			ga.foto as guru_asli_foto,
			gpn.nama as guru_pengganti_nama,
			gpn.foto as guru_pengganti_foto,
			k.nama as kelas_nama,
			m.nama as mapel_nama,
			u.nama as dibuat_oleh_nama
		');

		$this->_apply_filters($tanggal, $search);

		$this->db->order_by('gp.tanggal', 'DESC');
		$this->db->order_by('j.jam_ke', 'ASC');
		$this->db->order_by('k.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total data guru pengganti sesuai filter
	 *
	 * @param string $tanggal
	 * @param string $search
	 * @return int
	 */
	public function count_all($tanggal = '', $search = '')
	{
		$this->_apply_filters($tanggal, $search);
		return $this->db->count_all_results();
	}

	/**
	 * Ambil satu data penugasan guru pengganti berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select('
			gp.*,
			j.semester_id,
			j.hari,
			j.jam_ke,
			j.kelas_id,
			j.mapel_id,
			ga.nama as guru_asli_nama,
			gpn.nama as guru_pengganti_nama,
			k.nama as kelas_nama,
			m.nama as mapel_nama,
			u.nama as dibuat_oleh_nama
		');
		$this->db->from('guru_pengganti gp');
		$this->db->join('jadwal j', 'j.id = gp.jadwal_id', 'left');
		$this->db->join('guru ga', 'ga.id = gp.guru_asli_id', 'left');
		$this->db->join('guru gpn', 'gpn.id = gp.guru_pengganti_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('users u', 'u.id = gp.dibuat_oleh', 'left');
		$this->db->where('gp.id', (int)$id);

		return $this->db->get()->row();
	}

	/**
	 * Ambil daftar jam jadwal aktif pada hari tertentu untuk pilihan form Guru Pengganti
	 * Disertai penanda apakah jadwal pada tanggal tersebut sudah digantikan atau sudah diisi jurnal.
	 *
	 * @param string $tanggal YYYY-MM-DD
	 * @param int $hari_ke 1..7
	 * @param int $semester_id
	 * @return array
	 */
	public function get_jadwal_hari_untuk_pengganti($tanggal, $hari_ke, $semester_id)
	{
		$escaped_tanggal = $this->db->escape($tanggal);

		$this->db->select('
			j.id,
			j.hari,
			j.jam_ke,
			j.guru_id,
			g.nama as guru_nama,
			k.nama as kelas_nama,
			m.nama as mapel_nama,
			gp.id as pengganti_id,
			gpn.nama as guru_pengganti_nama,
			jnl.id as jurnal_id
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru_pengganti gp', "gp.jadwal_id = j.id AND gp.tanggal = {$escaped_tanggal}", 'left', FALSE);
		$this->db->join('guru gpn', 'gpn.id = gp.guru_pengganti_id', 'left');
		$this->db->join('jurnal jnl', "jnl.jadwal_id = j.id AND jnl.tanggal = {$escaped_tanggal}", 'left', FALSE);
		$this->db->where('j.semester_id', (int)$semester_id);
		$this->db->where('j.hari', (int)$hari_ke);
		$this->db->order_by('j.jam_ke', 'ASC');
		$this->db->order_by('k.nama', 'ASC');
		$this->db->order_by('g.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Periksa bentrok jadwal guru pengganti pada tanggal dan jam pelajaran tertentu.
	 * Memeriksa:
	 * 1. Jadwal tetap milik guru pengganti pada hari & jam tersebut (kecuali jam miliknya itu juga sudah dialihkan ke pengganti lain).
	 * 2. Penugasan guru pengganti lain untuk guru pengganti yang sama pada tanggal & jam tersebut.
	 *
	 * @param string $tanggal
	 * @param int $guru_pengganti_id
	 * @param int $hari_ke
	 * @param int $jam_ke
	 * @param int $semester_id
	 * @param int $exclude_gp_id
	 * @return array ['bentrok' => bool, 'tipe' => string, 'detail' => object|null]
	 */
	public function cek_bentrok_pengganti($tanggal, $guru_pengganti_id, $hari_ke, $jam_ke, $semester_id, $exclude_gp_id = 0)
	{
		// 1. Cek jadwal reguler milik guru pengganti di hari & jam yang sama
		$reguler = $this->db->select('j.id, j.jam_ke, k.nama as kelas_nama, m.nama as mapel_nama, g.nama as guru_nama')
		                    ->from('jadwal j')
		                    ->join('kelas k', 'k.id = j.kelas_id', 'left')
		                    ->join('mapel m', 'm.id = j.mapel_id', 'left')
		                    ->join('guru g', 'g.id = j.guru_id', 'left')
		                    ->where('j.semester_id', (int)$semester_id)
		                    ->where('j.guru_id', (int)$guru_pengganti_id)
		                    ->where('j.hari', (int)$hari_ke)
		                    ->where('j.jam_ke', (int)$jam_ke)
		                    ->get()
		                    ->row();

		if ($reguler)
		{
			// Pastikan apakah jam reguler miliknya itu sudah dialihkan ke pengganti lain pada tanggal ini
			$dialihkan = $this->db->where('tanggal', $tanggal)
			                      ->where('jadwal_id', (int)$reguler->id)
			                      ->count_all_results('guru_pengganti');

			if ((int)$dialihkan === 0)
			{
				return array(
					'bentrok' => TRUE,
					'tipe'    => 'jadwal_reguler',
					'detail'  => $reguler,
				);
			}
		}

		// 2. Cek apakah guru pengganti sudah ditugaskan menggantikan jadwal lain pada tanggal & jam ke yang sama
		$this->db->select('gp.id, j.jam_ke, k.nama as kelas_nama, m.nama as mapel_nama, ga.nama as guru_asli_nama');
		$this->db->from('guru_pengganti gp');
		$this->db->join('jadwal j', 'j.id = gp.jadwal_id');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru ga', 'ga.id = gp.guru_asli_id', 'left');
		$this->db->where('gp.tanggal', $tanggal);
		$this->db->where('gp.guru_pengganti_id', (int)$guru_pengganti_id);
		$this->db->where('j.jam_ke', (int)$jam_ke);
		if ((int)$exclude_gp_id > 0)
		{
			$this->db->where('gp.id !=', (int)$exclude_gp_id);
		}
		$sub_conflict = $this->db->get()->row();

		if ($sub_conflict)
		{
			return array(
				'bentrok' => TRUE,
				'tipe'    => 'tugas_pengganti',
				'detail'  => $sub_conflict,
			);
		}

		return array(
			'bentrok' => FALSE,
			'tipe'    => '',
			'detail'  => NULL,
		);
	}

	/**
	 * Cek apakah tanggal & jadwal_id sudah memiliki jurnal KBM terisi
	 *
	 * @param string $tanggal
	 * @param int $jadwal_id
	 * @return bool
	 */
	public function has_jurnal($tanggal, $jadwal_id)
	{
		if ( ! $this->db->table_exists('jurnal'))
		{
			return FALSE;
		}

		$count = $this->db->where('tanggal', $tanggal)
		                  ->where('jadwal_id', (int)$jadwal_id)
		                  ->count_all_results('jurnal');

		return ($count > 0);
	}

	/**
	 * Tambah data guru pengganti
	 *
	 * @param array $data
	 * @return int ID baru
	 */
	public function insert($data)
	{
		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}
		$this->db->insert('guru_pengganti', $data);
		return (int)$this->db->insert_id();
	}

	/**
	 * Perbarui data guru pengganti
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		return $this->db->where('id', (int)$id)->update('guru_pengganti', $data);
	}

	/**
	 * Hapus data guru pengganti
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('guru_pengganti');
	}
}

