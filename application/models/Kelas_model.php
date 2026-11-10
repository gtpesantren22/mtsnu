<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kelas_model
 *
 * Model untuk mengelola data rombongan belajar / kelas (tabel kelas)
 * serta riwayat penempatan dan mutasi siswa (tabel kelas_siswa).
 * Sesuai DATABASE.md dan ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Kelas_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/* =========================================================================
	   BAGIAN 1: PENGELOLAAN DATA KELAS (CRUD & DAFTAR)
	   ========================================================================= */

	/**
	 * Terapkan filter pencarian dan tahun pelajaran
	 *
	 * @param string $search
	 * @param int $tahun_pelajaran_id
	 */
	private function _apply_filters($search = '', $tahun_pelajaran_id = 0)
	{
		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('k.nama', $search);
			$this->db->or_like('k.tingkat', $search);
			$this->db->group_end();
		}

		if ($tahun_pelajaran_id > 0)
		{
			$this->db->where('k.tahun_pelajaran_id', (int)$tahun_pelajaran_id);
		}
	}

	/**
	 * Ambil daftar kelas dengan pagination, pencarian, dan satu filter tahun pelajaran
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param int $tahun_pelajaran_id
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '', $tahun_pelajaran_id = 0)
	{
		$this->db->select("
			k.*,
			tp.nama as tahun_pelajaran_nama,
			tp.is_active as tp_active,
			(SELECT COUNT(*) FROM kelas_siswa ks
			 WHERE ks.kelas_id = k.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())) as total_siswa_aktif,
			(SELECT COUNT(*) FROM kelas_siswa ks2
			 WHERE ks2.kelas_id = k.id) as total_riwayat_siswa
		", FALSE);

		$this->db->from('kelas k');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id', 'left');
		$this->_apply_filters($search, $tahun_pelajaran_id);

		$this->db->order_by('k.tahun_pelajaran_id', 'DESC');
		$this->db->order_by('k.tingkat', 'ASC');
		$this->db->order_by('k.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total baris kelas berdasarkan pencarian dan filter tahun pelajaran
	 *
	 * @param string $search
	 * @param int $tahun_pelajaran_id
	 * @return int
	 */
	public function count_all($search = '', $tahun_pelajaran_id = 0)
	{
		$this->db->from('kelas k');
		$this->_apply_filters($search, $tahun_pelajaran_id);
		return $this->db->count_all_results();
	}

	/**
	 * Ambil seluruh kelas beserta informasi tahun pelajaran
	 *
	 * @param int $tahun_pelajaran_id Filter opsional
	 * @return array
	 */
	public function get_all($tahun_pelajaran_id = 0)
	{
		$this->db->select('k.*, tp.nama as tahun_pelajaran_nama, tp.is_active as tp_active');
		$this->db->from('kelas k');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id', 'left');

		if ($tahun_pelajaran_id > 0)
		{
			$this->db->where('k.tahun_pelajaran_id', (int)$tahun_pelajaran_id);
		}

		$this->db->order_by('tp.id', 'DESC');
		$this->db->order_by('k.tingkat', 'ASC');
		$this->db->order_by('k.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil semua data rombel / kelas untuk pilihan dropdown
	 *
	 * @param int $tahun_pelajaran_id
	 * @return array
	 */
	public function get_all_by_tp($tahun_pelajaran_id = 0)
	{
		$this->db->select('k.*, tp.nama as tahun_pelajaran_nama');
		$this->db->from('kelas k');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id', 'left');
		if ($tahun_pelajaran_id > 0)
		{
			$this->db->where('k.tahun_pelajaran_id', (int)$tahun_pelajaran_id);
		}
		$this->db->order_by('k.tingkat', 'ASC');
		$this->db->order_by('k.nama', 'ASC');
		return $this->db->get()->result();
	}

	/**
	 * Ambil satu data kelas berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select("
			k.*,
			tp.nama as tahun_pelajaran_nama,
			tp.is_active as tp_active,
			(SELECT COUNT(*) FROM kelas_siswa ks
			 WHERE ks.kelas_id = k.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())) as total_siswa_aktif,
			(SELECT COUNT(*) FROM kelas_siswa ks2
			 WHERE ks2.kelas_id = k.id) as total_riwayat_siswa
		", FALSE);
		$this->db->from('kelas k');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id', 'left');
		$this->db->where('k.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Cek apakah nama kelas sudah ada dalam tahun pelajaran yang sama
	 *
	 * @param string $nama
	 * @param int $tahun_pelajaran_id
	 * @param int $exclude_id
	 * @return bool True jika unik, false jika sudah ada
	 */
	public function is_nama_unique($nama, $tahun_pelajaran_id, $exclude_id = 0)
	{
		$this->db->where('nama', trim($nama));
		$this->db->where('tahun_pelajaran_id', (int)$tahun_pelajaran_id);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return ($this->db->count_all_results('kelas') === 0);
	}

	/**
	 * Tambah data kelas baru
	 *
	 * @param array $data
	 * @return int ID kelas baru
	 */
	public function insert($data)
	{
		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}

		$this->db->insert('kelas', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data kelas
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		$this->db->where('id', (int)$id);
		return $this->db->update('kelas', $data);
	}

	/**
	 * Hapus data kelas
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		$this->db->where('id', (int)$id);
		return $this->db->delete('kelas');
	}

	/**
	 * Periksa apakah kelas dapat dihapus dengan aman
	 * Aturan: "Data yang sudah dipakai tidak boleh dihapus (tolak dengan pesan jelas)."
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$kelas = $this->get_by_id($id);
		if ( ! $kelas)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data kelas tidak ditemukan.');
		}

		// 1. Cek penempatan siswa di kelas ini
		$count_ks = $this->db->where('kelas_id', (int)$id)->count_all_results('kelas_siswa');
		if ($count_ks > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Kelas '{$kelas->nama}' tidak dapat dihapus karena sudah memiliki {$count_ks} riwayat penempatan siswa. Kosongkan atau alihkan siswa terlebih dahulu.",
			);
		}

		// 2. Cek jadwal pelajaran
		$count_jadwal = $this->db->where('kelas_id', (int)$id)->count_all_results('jadwal');
		if ($count_jadwal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Kelas '{$kelas->nama}' tidak dapat dihapus karena sudah tercatat dalam {$count_jadwal} jam jadwal pelajaran.",
			);
		}

		// 3. Cek jurnal KBM
		$count_jurnal = $this->db->where('kelas_id', (int)$id)->count_all_results('jurnal');
		if ($count_jurnal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Kelas '{$kelas->nama}' tidak dapat dihapus karena sudah memiliki {$count_jurnal} data riwayat jurnal KBM.",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}


	/* =========================================================================
	   BAGIAN 2: PENGELOLAAN SISWA DI KELAS (PENEMPATAN & RIWAYAT MUTASI)
	   ========================================================================= */

	/**
	 * Ambil daftar siswa yang sedang AKTIF di kelas ini
	 *
	 * @param int $kelas_id
	 * @return array
	 */
	public function get_siswa_aktif_kelas($kelas_id)
	{
		$this->db->select('
			ks.id as kelas_siswa_id,
			ks.tgl_masuk,
			ks.status as status_kelas,
			ks.keterangan,
			s.id as siswa_id,
			s.nis,
			s.nisn,
			s.nama as siswa_nama,
			s.jk,
			s.status as status_siswa,
			s.no_hp_bapak,
			s.no_hp_ibu
		');
		$this->db->from('kelas_siswa ks');
		$this->db->join('siswa s', 's.id = ks.siswa_id');
		$this->db->where('ks.kelas_id', (int)$kelas_id);
		$this->db->where('ks.status', 'aktif');
		$this->db->group_start();
		$this->db->where('ks.tgl_keluar IS NULL', NULL, FALSE);
		$this->db->or_where('ks.tgl_keluar >=', date('Y-m-d'));
		$this->db->group_end();
		$this->db->order_by('s.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar siswa kelas yang berlaku pada tanggal tertentu (Sesuai Aturan Bisnis #11 & DATABASE.md)
	 * "Daftar siswa pada jurnal tanggal tertentu diambil dari baris dengan tgl_masuk kurang dari atau sama dengan tanggal itu,
	 *  dan tgl_keluar kosong atau lebih besar dari tanggal itu."
	 *
	 * @param int $kelas_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return array
	 */
	public function get_siswa_kelas_pada_tanggal($kelas_id, $tanggal)
	{
		$this->db->select('
			s.id as siswa_id,
			s.nis,
			s.nisn,
			s.nama as siswa_nama,
			s.jk,
			s.status as status_siswa,
			ks.tgl_masuk,
			ks.tgl_keluar
		');
		$this->db->from('kelas_siswa ks');
		$this->db->join('siswa s', 's.id = ks.siswa_id');
		$this->db->where('ks.kelas_id', (int)$kelas_id);
		$this->db->where('ks.tgl_masuk <=', $tanggal);
		$this->db->group_start();
		$this->db->where('ks.tgl_keluar IS NULL', NULL, FALSE);
		$this->db->or_where('ks.tgl_keluar >', $tanggal);
		$this->db->group_end();
		$this->db->order_by('s.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil SELURUH riwayat siswa di kelas ini (aktif, pindah kelas, atau keluar)
	 * "Riwayat siswa di kelas ini ditampilkan sebagai bagian halaman yang sama. Riwayat tidak pernah dihapus."
	 *
	 * @param int $kelas_id
	 * @return array
	 */
	public function get_riwayat_siswa_kelas($kelas_id)
	{
		$this->db->select('
			ks.id as kelas_siswa_id,
			ks.tgl_masuk,
			ks.tgl_keluar,
			ks.status as status_kelas,
			ks.keterangan,
			ks.dibuat_pada,
			ks.diubah_pada,
			s.id as siswa_id,
			s.nis,
			s.nama as siswa_nama,
			s.jk,
			s.status as status_siswa
		');
		$this->db->from('kelas_siswa ks');
		$this->db->join('siswa s', 's.id = ks.siswa_id');
		$this->db->where('ks.kelas_id', (int)$kelas_id);
		$this->db->order_by('ks.id', 'DESC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar siswa yang belum memiliki kelas aktif di tahun pelajaran tertentu
	 * Aturan: "Tambah siswa: pilih dari siswa yang belum punya kelas aktif di tahun pelajaran itu, dengan tanggal masuk.
	 *          Satu siswa hanya punya satu kelas aktif per tahun pelajaran."
	 *
	 * @param int $tahun_pelajaran_id
	 * @return array
	 */
	public function get_siswa_tersedia($tahun_pelajaran_id)
	{
		$this->db->select('s.id, s.nis, s.nama, s.jk');
		$this->db->from('siswa s');
		$this->db->where('s.status', 'aktif');
		$this->db->where("NOT EXISTS (
			SELECT 1 FROM kelas_siswa ks
			JOIN kelas k ON k.id = ks.kelas_id
			WHERE ks.siswa_id = s.id
			  AND k.tahun_pelajaran_id = " . (int)$tahun_pelajaran_id . "
			  AND ks.status = 'aktif'
			  AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
		)", NULL, FALSE);
		$this->db->order_by('s.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar kelas lain di tahun pelajaran yang sama untuk tujuan pindah kelas
	 *
	 * @param int $kelas_asal_id
	 * @param int $tahun_pelajaran_id
	 * @return array
	 */
	public function get_kelas_tujuan_pindah($kelas_asal_id, $tahun_pelajaran_id)
	{
		$this->db->select('k.*, tp.nama as tahun_pelajaran_nama');
		$this->db->from('kelas k');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id', 'left');
		$this->db->where('k.tahun_pelajaran_id', (int)$tahun_pelajaran_id);
		$this->db->where('k.id !=', (int)$kelas_asal_id);
		$this->db->order_by('k.tingkat', 'ASC');
		$this->db->order_by('k.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Tambah siswa ke dalam kelas
	 *
	 * @param int $kelas_id
	 * @param int $siswa_id
	 * @param string $tgl_masuk
	 * @param string $keterangan
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function tambah_siswa_ke_kelas($kelas_id, $siswa_id, $tgl_masuk, $keterangan = '')
	{
		$kelas = $this->get_by_id($kelas_id);
		if ( ! $kelas)
		{
			return array('success' => FALSE, 'message' => 'Kelas tidak ditemukan.');
		}

		// Validasi: Pastikan siswa belum punya kelas aktif di tahun pelajaran ini
		$existing = $this->db->select('k.nama as nama_kelas')
			->from('kelas_siswa ks')
			->join('kelas k', 'k.id = ks.kelas_id')
			->where('ks.siswa_id', (int)$siswa_id)
			->where('k.tahun_pelajaran_id', (int)$kelas->tahun_pelajaran_id)
			->where('ks.status', 'aktif')
			->group_start()
				->where('ks.tgl_keluar IS NULL', NULL, FALSE)
				->or_where('ks.tgl_keluar >=', date('Y-m-d'))
			->group_end()
			->get()->row();

		if ($existing)
		{
			return array(
				'success' => FALSE,
				'message' => "Siswa ini sudah terdaftar aktif di Kelas '{$existing->nama_kelas}' pada tahun pelajaran yang sama. Satu siswa hanya boleh memiliki satu kelas aktif per tahun pelajaran.",
			);
		}

		$now = date('Y-m-d H:i:s');
		$data = array(
			'kelas_id'    => (int)$kelas_id,
			'siswa_id'    => (int)$siswa_id,
			'tgl_masuk'   => $tgl_masuk ? $tgl_masuk : date('Y-m-d'),
			'tgl_keluar'  => NULL,
			'status'      => 'aktif',
			'keterangan'  => $keterangan ? $keterangan : 'Masuk kelas',
			'dibuat_pada' => $now,
		);

		$this->db->insert('kelas_siswa', $data);
		$insert_id = $this->db->insert_id();

		return array('success' => TRUE, 'insert_id' => $insert_id);
	}

	/**
	 * Pindah kelas siswa
	 * Aturan: "Pindah kelas: pilih kelas tujuan dan tanggal. Baris lama diberi tgl_keluar dan status pindah_kelas,
	 *          baris baru dibuat dengan tgl_masuk yang sama. Riwayat tidak pernah dihapus."
	 *
	 * @param int $kelas_siswa_id ID baris kelas_siswa saat ini
	 * @param int $kelas_tujuan_id ID kelas tujuan
	 * @param string $tanggal_pindah Tanggal mutasi
	 * @param string $alasan
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function pindah_kelas($kelas_siswa_id, $kelas_tujuan_id, $tanggal_pindah, $alasan = '')
	{
		$old_ks = $this->db->get_where('kelas_siswa', array('id' => (int)$kelas_siswa_id))->row();
		if ( ! $old_ks)
		{
			return array('success' => FALSE, 'message' => 'Data penempatan siswa tidak ditemukan.');
		}

		$kelas_lama   = $this->get_by_id($old_ks->kelas_id);
		$kelas_tujuan = $this->get_by_id($kelas_tujuan_id);

		if ( ! $kelas_lama || ! $kelas_tujuan)
		{
			return array('success' => FALSE, 'message' => 'Data kelas asal atau kelas tujuan tidak valid.');
		}

		if ($kelas_lama->id === $kelas_tujuan->id)
		{
			return array('success' => FALSE, 'message' => 'Kelas tujuan tidak boleh sama dengan kelas saat ini.');
		}

		if ($kelas_lama->tahun_pelajaran_id !== $kelas_tujuan->tahun_pelajaran_id)
		{
			return array('success' => FALSE, 'message' => 'Pindah kelas hanya dapat dilakukan antar kelas dalam tahun pelajaran yang sama.');
		}

		$now = date('Y-m-d H:i:s');
		$tgl_mutasi = $tanggal_pindah ? $tanggal_pindah : date('Y-m-d');

		$this->db->trans_start();

		// 1. Update baris lama di kelas_siswa: beri tgl_keluar dan status pindah_kelas
		$ket_lama = "Pindah ke Kelas {$kelas_tujuan->nama}" . ($alasan ? " ({$alasan})" : '');
		$this->db->where('id', (int)$kelas_siswa_id)->update('kelas_siswa', array(
			'tgl_keluar'  => $tgl_mutasi,
			'status'      => 'pindah_kelas',
			'keterangan'  => $ket_lama,
			'diubah_pada' => $now,
		));

		// 2. Buat baris baru di kelas tujuan dengan tgl_masuk yang sama
		$ket_baru = "Pindahan dari Kelas {$kelas_lama->nama}" . ($alasan ? " ({$alasan})" : '');
		$this->db->insert('kelas_siswa', array(
			'kelas_id'    => (int)$kelas_tujuan_id,
			'siswa_id'    => (int)$old_ks->siswa_id,
			'tgl_masuk'   => $tgl_mutasi,
			'tgl_keluar'  => NULL,
			'status'      => 'aktif',
			'keterangan'  => $ket_baru,
			'dibuat_pada' => $now,
		));

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			return array('success' => FALSE, 'message' => 'Gagal memproses pemindahan kelas di database.');
		}

		return array(
			'success'          => TRUE,
			'siswa_id'         => $old_ks->siswa_id,
			'kelas_lama_nama'  => $kelas_lama->nama,
			'kelas_tujuan_nama'=> $kelas_tujuan->nama,
		);
	}

	/**
	 * Keluarkan siswa dari kelas
	 * Aturan: "Keluarkan: tanggal dan status keluar. Riwayat tidak pernah dihapus."
	 *
	 * @param int $kelas_siswa_id
	 * @param string $tgl_keluar
	 * @param string $keterangan
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function keluarkan_siswa($kelas_siswa_id, $tgl_keluar, $keterangan = '')
	{
		$ks = $this->db->get_where('kelas_siswa', array('id' => (int)$kelas_siswa_id))->row();
		if ( ! $ks)
		{
			return array('success' => FALSE, 'message' => 'Data penempatan siswa tidak ditemukan.');
		}

		$now = date('Y-m-d H:i:s');
		$tgl_selesai = $tgl_keluar ? $tgl_keluar : date('Y-m-d');

		$this->db->where('id', (int)$kelas_siswa_id)->update('kelas_siswa', array(
			'tgl_keluar'  => $tgl_selesai,
			'status'      => 'keluar',
			'keterangan'  => $keterangan ? $keterangan : 'Dikeluarkan dari rombongan belajar',
			'diubah_pada' => $now,
		));

		return array(
			'success'  => TRUE,
			'siswa_id' => $ks->siswa_id,
			'kelas_id' => $ks->kelas_id,
		);
	}

	/**
	 * Ambil daftar siswa aktif pada tanggal tertentu (Digunakan untuk Tahap Jurnal KBM)
	 * Sesuai DATABASE.md bagian 4 & 11:
	 * "Daftar siswa pada jurnal tanggal tertentu diambil dari baris dengan tgl_masuk kurang dari
	 *  atau sama dengan tanggal itu, dan tgl_keluar kosong atau lebih besar dari tanggal itu."
	 *
	 * @param int $kelas_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return array
	 */
	public function get_siswa_by_kelas_dan_tanggal($kelas_id, $tanggal)
	{
		$this->db->select('
			s.*,
			ks.id as kelas_siswa_id,
			ks.tgl_masuk,
			ks.tgl_keluar,
			ks.status as status_kelas
		');
		$this->db->from('kelas_siswa ks');
		$this->db->join('siswa s', 's.id = ks.siswa_id');
		$this->db->where('ks.kelas_id', (int)$kelas_id);
		$this->db->where('ks.tgl_masuk <=', $tanggal);
		$this->db->group_start();
		$this->db->where('ks.tgl_keluar IS NULL', NULL, FALSE);
		$this->db->or_where('ks.tgl_keluar >', $tanggal);
		$this->db->group_end();
		$this->db->order_by('s.nama', 'ASC');

		return $this->db->get()->result();
	}
}
