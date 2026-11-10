<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Jadwal_model
 *
 * Model untuk mengelola data jadwal pelajaran (tabel jadwal).
 * Sesuai DATABASE.md dan Bagian 6 & 11 ATURAN_INDUK.md:
 * - Mengacu ke semester aktif
 * - Satu baris mewakili satu jam pelajaran
 * - Validasi pencegah bentrok (aturan bisnis nomor 14):
 *   1. Guru tidak di dua kelas pada jam yang sama
 *   2. Kelas tidak punya dua guru pada jam yang sama
 * - Fungsi pengambilan jadwal guru hari tertentu dan jadwal satu minggu (untuk Tahap 11)
 */
#[\AllowDynamicProperties]
class Jadwal_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel jadwal beserta indeks unik pencegah bentrok tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('jadwal'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `jadwal` (
				`id` int(11) NOT NULL AUTO_INCREMENT,
				`semester_id` int(11) NOT NULL,
				`guru_id` int(11) NOT NULL,
				`mapel_id` int(11) NOT NULL,
				`kelas_id` int(11) NOT NULL,
				`hari` tinyint(4) NOT NULL COMMENT '1 = Senin s.d. 7 = Minggu',
				`jam_ke` tinyint(4) NOT NULL,
				`dibuat_pada` datetime DEFAULT NULL,
				`diubah_pada` datetime DEFAULT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_jadwal_guru_bentrok` (`semester_id`,`guru_id`,`hari`,`jam_ke`),
				UNIQUE KEY `uk_jadwal_kelas_bentrok` (`semester_id`,`kelas_id`,`hari`,`jam_ke`),
				KEY `fk_jadwal_guru` (`guru_id`),
				KEY `fk_jadwal_mapel` (`mapel_id`),
				KEY `fk_jadwal_kelas` (`kelas_id`),
				KEY `fk_jadwal_semester` (`semester_id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Ambil daftar jadwal dengan filter kelas, guru, dan pencarian pada semester tertentu
	 *
	 * @param int $semester_id ID semester
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param int $kelas_id Filter kelas
	 * @param int $guru_id Filter guru
	 * @return array
	 */
	public function get_paginated($semester_id, $limit = 10, $offset = 0, $search = '', $kelas_id = 0, $guru_id = 0)
	{
		$this->_apply_filters($semester_id, $search, $kelas_id, $guru_id);

		// Urutan baku: Hari (Senin ke Minggu), lalu Jam Ke- (1, 2, 3..), lalu Kelas
		$this->db->order_by('j.hari', 'ASC');
		$this->db->order_by('j.jam_ke', 'ASC');
		$this->db->order_by('k.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Ambil seluruh baris jadwal terfilter tanpa LIMIT (untuk pengelompokan per sesi & pagination sesi)
	 *
	 * @param int $semester_id
	 * @param string $search
	 * @param int $kelas_id
	 * @param int $guru_id
	 * @return array
	 */
	public function get_all_filtered($semester_id, $search = '', $kelas_id = 0, $guru_id = 0)
	{
		$this->_apply_filters($semester_id, $search, $kelas_id, $guru_id);

		$this->db->order_by('j.hari', 'ASC');
		$this->db->order_by('j.jam_ke', 'ASC');
		$this->db->order_by('k.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil beberapa baris jadwal berdasarkan daftar ID
	 *
	 * @param array $ids
	 * @return array
	 */
	public function get_by_ids($ids)
	{
		if (empty($ids) || ! is_array($ids))
		{
			return array();
		}

		$clean_ids = array_values(array_unique(array_filter(array_map('intval', $ids), function($v) {
			return $v > 0;
		})));

		if (empty($clean_ids))
		{
			return array();
		}

		$this->db->select('
			j.*,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.jabatan as guru_jabatan,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			s.nama as semester_nama,
			tp.nama as tahun_pelajaran_nama
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('semester s', 's.id = j.semester_id', 'left');
		$this->db->join('tahun_pelajaran tp', 'tp.id = s.tahun_pelajaran_id', 'left');
		$this->db->where_in('j.id', $clean_ids);
		$this->db->order_by('j.hari', 'ASC');
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Hitung total baris jadwal sesuai filter
	 *
	 * @param int $semester_id
	 * @param string $search
	 * @param int $kelas_id
	 * @param int $guru_id
	 * @return int
	 */
	public function count_all($semester_id, $search = '', $kelas_id = 0, $guru_id = 0)
	{
		$this->_apply_filters($semester_id, $search, $kelas_id, $guru_id);
		return $this->db->count_all_results();
	}

	/**
	 * Query dasar dan filter jadwal
	 */
	private function _apply_filters($semester_id, $search = '', $kelas_id = 0, $guru_id = 0)
	{
		$this->db->select('
			j.*,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.jabatan as guru_jabatan,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			s.nama as semester_nama,
			tp.nama as tahun_pelajaran_nama
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('semester s', 's.id = j.semester_id', 'left');
		$this->db->join('tahun_pelajaran tp', 'tp.id = s.tahun_pelajaran_id', 'left');

		$this->db->where('j.semester_id', (int)$semester_id);

		if ($kelas_id > 0)
		{
			$this->db->where('j.kelas_id', (int)$kelas_id);
		}

		if ($guru_id > 0)
		{
			$this->db->where('j.guru_id', (int)$guru_id);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('g.nama', $search);
			$this->db->or_like('m.nama', $search);
			$this->db->or_like('m.kode', $search);
			$this->db->or_like('k.nama', $search);
			$this->db->group_end();
		}
	}

	/**
	 * Ambil satu jadwal berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select('
			j.*,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.jabatan as guru_jabatan,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			s.nama as semester_nama,
			tp.nama as tahun_pelajaran_nama
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('semester s', 's.id = j.semester_id', 'left');
		$this->db->join('tahun_pelajaran tp', 'tp.id = s.tahun_pelajaran_id', 'left');
		$this->db->where('j.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Terapkan pengecualian satu ID atau kumpulan ID jadwal
	 *
	 * @param int|array $exclude_id
	 */
	private function _apply_exclude_ids($exclude_id)
	{
		if (is_array($exclude_id))
		{
			$clean_ids = array_values(array_unique(array_filter(array_map('intval', $exclude_id), function($v) {
				return $v > 0;
			})));
			if ( ! empty($clean_ids))
			{
				$this->db->where_not_in('j.id', $clean_ids);
			}
		}
		elseif ((int)$exclude_id > 0)
		{
			$this->db->where('j.id !=', (int)$exclude_id);
		}
	}

	/**
	 * Validasi Bentrok Guru (Aturan Bisnis Nomor 14)
	 * Satu guru tidak boleh di dua kelas pada jam dan hari yang sama dalam semester yang sama.
	 *
	 * @param int $semester_id
	 * @param int $guru_id
	 * @param int $hari (1..7)
	 * @param int $jam_ke
	 * @param int|array $exclude_id
	 * @return object|null Data jadwal yang bertabrakan jika ada
	 */
	public function check_bentrok_guru($semester_id, $guru_id, $hari, $jam_ke, $exclude_id = 0)
	{
		$this->db->select('j.*, g.nama as guru_nama, k.nama as kelas_nama, m.nama as mapel_nama');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->where('j.semester_id', (int)$semester_id);
		$this->db->where('j.guru_id', (int)$guru_id);
		$this->db->where('j.hari', (int)$hari);
		$this->db->where('j.jam_ke', (int)$jam_ke);

		$this->_apply_exclude_ids($exclude_id);

		return $this->db->get()->row();
	}

	/**
	 * Validasi Bentrok Kelas (Aturan Bisnis Nomor 14)
	 * Satu kelas tidak boleh punya dua guru/mapel pada jam dan hari yang sama dalam semester yang sama.
	 *
	 * @param int $semester_id
	 * @param int $kelas_id
	 * @param int $hari (1..7)
	 * @param int $jam_ke
	 * @param int|array $exclude_id
	 * @return object|null Data jadwal yang bertabrakan jika ada
	 */
	public function check_bentrok_kelas($semester_id, $kelas_id, $hari, $jam_ke, $exclude_id = 0)
	{
		$this->db->select('j.*, g.nama as guru_nama, k.nama as kelas_nama, m.nama as mapel_nama');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->where('j.semester_id', (int)$semester_id);
		$this->db->where('j.kelas_id', (int)$kelas_id);
		$this->db->where('j.hari', (int)$hari);
		$this->db->where('j.jam_ke', (int)$jam_ke);

		$this->_apply_exclude_ids($exclude_id);

		return $this->db->get()->row();
	}

	/**
	 * Siapkan fungsi di model untuk mengambil jadwal satu guru pada hari tertentu (Dipakai Tahap 11)
	 * Mengambil jadwal mengajar guru pada hari spesifik (1-7) pada semester aktif
	 *
	 * @param int $guru_id
	 * @param int $hari (1 = Senin .. 7 = Minggu)
	 * @param int|null $semester_id Jika null, otomatis mengacu ke semester aktif
	 * @return array
	 */
	public function get_jadwal_guru_hari($guru_id, $hari, $semester_id = NULL)
	{
		if ($semester_id === NULL)
		{
			$sem_aktif = $this->db->get_where('semester', array('is_active' => 1))->row();
			$semester_id = $sem_aktif ? $sem_aktif->id : 0;
		}

		$this->db->select('
			j.*,
			g.nama as guru_nama,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->where('j.semester_id', (int)$semester_id);
		$this->db->where('j.guru_id', (int)$guru_id);
		$this->db->where('j.hari', (int)$hari);
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Siapkan fungsi di model untuk mengambil jadwal satu guru dalam satu minggu (Dipakai Tahap 11)
	 * Mengambil seluruh jadwal mengajar guru dalam satu minggu pada semester aktif
	 *
	 * @param int $guru_id
	 * @param int|null $semester_id Jika null, otomatis mengacu ke semester aktif
	 * @return array
	 */
	public function get_jadwal_guru_minggu($guru_id, $semester_id = NULL)
	{
		if ($semester_id === NULL)
		{
			$sem_aktif = $this->db->get_where('semester', array('is_active' => 1))->row();
			$semester_id = $sem_aktif ? $sem_aktif->id : 0;
		}

		$this->db->select('
			j.*,
			g.nama as guru_nama,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat
		');
		$this->db->from('jadwal j');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->where('j.semester_id', (int)$semester_id);
		$this->db->where('j.guru_id', (int)$guru_id);
		$this->db->order_by('j.hari', 'ASC');
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar sesi mengajar guru pada tanggal tertentu
	 * (Menggabungkan jadwal tetap minus jam yang digantikan + tugas pengganti + status is_filled, lalu dikelompokkan per sesi)
	 *
	 * @param int $guru_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param int|null $semester_id
	 * @return array Daftar objek sesi
	 */
	public function get_sesi_mengajar_guru_tanggal($guru_id, $tanggal, $semester_id = NULL)
	{
		$CI =& get_instance();
		$CI->load->model('guru_pengganti_model');
		$CI->load->model('jurnal_model');
		$CI->load->helper('jadwal');

		if ($semester_id === NULL)
		{
			$sem_aktif   = $this->db->get_where('semester', array('is_active' => 1))->row();
			$semester_id = $sem_aktif ? (int)$sem_aktif->id : 0;
		}

		$guru_id = (int)$guru_id;
		$hari_ke = (int)date('N', strtotime($tanggal));

		$jadwal_asli    = $this->get_jadwal_guru_hari($guru_id, $hari_ke, $semester_id);
		$jam_digantikan = array_map('intval', $CI->guru_pengganti_model->get_jadwal_id_digantikan_hari_ini($guru_id, $tanggal));

		$jadwal_raw = array();
		foreach ($jadwal_asli as $ja)
		{
			if ( ! in_array((int)$ja->id, $jam_digantikan, TRUE))
			{
				$ja->is_pengganti   = FALSE;
				$ja->guru_asli_id   = NULL;
				$ja->guru_asli_nama = NULL;
				$ja->is_filled      = $CI->jurnal_model->is_filled($ja->id, $tanggal);
				$jadwal_raw[]       = $ja;
			}
		}

		$tugas_pengganti = $CI->guru_pengganti_model->get_tugas_pengganti_hari_ini($guru_id, $tanggal);
		foreach ($tugas_pengganti as $tp)
		{
			$tp->is_pengganti = TRUE;
			$tp->guru_id      = $guru_id;
			$tp->is_filled    = $CI->jurnal_model->is_filled($tp->id, $tanggal);
			$jadwal_raw[]     = $tp;
		}

		return kelompokkan_sesi($jadwal_raw, array('mode' => 'jadwal'));
	}

	/**
	 * Tambah data jadwal
	 *
	 * @param array $data
	 * @return int ID jadwal baru
	 */
	public function insert($data)
	{
		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}

		$this->db->insert('jadwal', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data jadwal
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		$this->db->where('id', (int)$id);
		return $this->db->update('jadwal', $data);
	}

	/**
	 * Hapus data jadwal
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		$this->db->where('id', (int)$id);
		return $this->db->delete('jadwal');
	}

	/**
	 * Periksa apakah jadwal dapat dihapus dengan aman
	 * Aturan: data yang sudah dipakai tidak boleh dihapus.
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$jadwal = $this->get_by_id($id);
		if ( ! $jadwal)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data jadwal tidak ditemukan.');
		}

		// 1. Cek riwayat jurnal KBM
		if ($this->db->table_exists('jurnal'))
		{
			$total_jurnal = $this->db->where('jadwal_id', (int)$id)->count_all_results('jurnal');
			if ($total_jurnal > 0)
			{
				return array(
					'can_delete' => FALSE,
					'reason'     => "Jadwal ini tidak dapat dihapus karena sudah memiliki {$total_jurnal} data riwayat jurnal KBM.",
				);
			}
		}

		// 2. Cek riwayat penugasan guru pengganti
		if ($this->db->table_exists('guru_pengganti'))
		{
			$total_gp = $this->db->where('jadwal_id', (int)$id)->count_all_results('guru_pengganti');
			if ($total_gp > 0)
			{
				return array(
					'can_delete' => FALSE,
					'reason'     => "Jadwal ini tidak dapat dihapus karena tercatat dalam {$total_gp} riwayat guru pengganti.",
				);
			}
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}
