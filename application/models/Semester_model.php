<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Semester_model
 *
 * Model untuk mengelola data semester (tabel semester).
 * Sesuai aturan: hanya satu semester yang berstatus aktif.
 */
#[\AllowDynamicProperties]
class Semester_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil daftar semester dengan relasi tahun pelajaran, pencarian, dan pagination
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param int $tp_id Filter tahun pelajaran opsional
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '', $tp_id = 0)
	{
		$this->db->select('semester.*, tp.nama as tahun_pelajaran_nama');
		$this->db->from('semester');
		$this->db->join('tahun_pelajaran tp', 'tp.id = semester.tahun_pelajaran_id', 'left');

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('semester.nama', $search);
			$this->db->or_like('tp.nama', $search);
			$this->db->group_end();
		}

		if ($tp_id > 0)
		{
			$this->db->where('semester.tahun_pelajaran_id', (int)$tp_id);
		}

		$this->db->order_by('tp.nama', 'DESC');
		$this->db->order_by('semester.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total baris semester berdasarkan pencarian
	 *
	 * @param string $search
	 * @param int $tp_id Filter tahun pelajaran opsional
	 * @return int
	 */
	public function count_all($search = '', $tp_id = 0)
	{
		$this->db->from('semester');
		$this->db->join('tahun_pelajaran tp', 'tp.id = semester.tahun_pelajaran_id', 'left');

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('semester.nama', $search);
			$this->db->or_like('tp.nama', $search);
			$this->db->group_end();
		}

		if ($tp_id > 0)
		{
			$this->db->where('semester.tahun_pelajaran_id', (int)$tp_id);
		}

		return $this->db->count_all_results();
	}

	/**
	 * Ambil satu record semester berdasarkan ID beserta nama tahun pelajaran
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select('semester.*, tp.nama as tahun_pelajaran_nama');
		$this->db->from('semester');
		$this->db->join('tahun_pelajaran tp', 'tp.id = semester.tahun_pelajaran_id', 'left');
		$this->db->where('semester.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Ambil semester yang sedang aktif saat ini
	 *
	 * @return object|null
	 */
	public function get_active()
	{
		$this->db->select('semester.*, tp.nama as tahun_pelajaran_nama');
		$this->db->from('semester');
		$this->db->join('tahun_pelajaran tp', 'tp.id = semester.tahun_pelajaran_id', 'left');
		$this->db->where('semester.is_active', 1);
		return $this->db->get()->row();
	}

	/**
	 * Cek duplikasi semester pada tahun pelajaran yang sama
	 *
	 * @param int $tp_id
	 * @param string $nama 'Ganjil' atau 'Genap'
	 * @param int $exclude_id
	 * @return object|null
	 */
	public function get_by_tp_and_nama($tp_id, $nama, $exclude_id = 0)
	{
		$this->db->where('tahun_pelajaran_id', (int)$tp_id);
		$this->db->where('nama', $nama);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return $this->db->get('semester')->row();
	}

	/**
	 * Tambah data semester baru
	 *
	 * @param array $data
	 * @return int ID
	 */
	public function insert($data)
	{
		$data['dibuat_pada'] = date('Y-m-d H:i:s');
		$this->db->insert('semester', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data semester
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		return $this->db->where('id', (int)$id)->update('semester', $data);
	}

	/**
	 * Hapus data semester
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('semester');
	}

	/**
	 * Aktifkan satu semester terpilih dan otomatis nonaktifkan semester lainnya.
	 * Juga mengaktifkan tahun pelajaran induknya dan menonaktifkan tahun pelajaran lainnya.
	 *
	 * @param int $id
	 * @return bool
	 */
	public function set_active($id)
	{
		$sem = $this->get_by_id($id);
		if ( ! $sem)
		{
			return FALSE;
		}

		$now = date('Y-m-d H:i:s');

		$this->db->trans_start();

		// 1. Nonaktifkan semua semester
		$this->db->update('semester', array('is_active' => 0, 'diubah_pada' => $now));

		// 2. Aktifkan semester terpilih
		$this->db->where('id', (int)$id)->update('semester', array(
			'is_active'   => 1,
			'diubah_pada' => $now,
		));

		// 3. Nonaktifkan semua tahun pelajaran
		$this->db->update('tahun_pelajaran', array('is_active' => 0, 'diubah_pada' => $now));

		// 4. Aktifkan tahun pelajaran induknya
		$this->db->where('id', (int)$sem->tahun_pelajaran_id)->update('tahun_pelajaran', array(
			'is_active'   => 1,
			'diubah_pada' => $now,
		));

		$this->db->trans_complete();

		return $this->db->trans_status();
	}

	/**
	 * Periksa apakah data semester dapat dihapus dengan aman
	 * Aturan: data yang sudah dipakai tidak boleh dihapus.
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$sem = $this->get_by_id($id);
		if ( ! $sem)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data semester tidak ditemukan.');
		}

		// Tolak jika semester sedang aktif
		if ((int)$sem->is_active === 1)
		{
			return array('can_delete' => FALSE, 'reason' => 'Semester yang sedang aktif tidak dapat dihapus.');
		}

		// Cek apakah ada jadwal pelajaran terkait
		$total_jadwal = $this->db->where('semester_id', (int)$id)->count_all_results('jadwal');
		if ($total_jadwal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Semester '{$sem->nama}' ({$sem->tahun_pelajaran_nama}) tidak dapat dihapus karena masih digunakan dalam data jadwal pelajaran ({$total_jadwal} data).",
			);
		}

		// Cek apakah ada jurnal KBM terkait
		$total_jurnal = $this->db->where('semester_id', (int)$id)->count_all_results('jurnal');
		if ($total_jurnal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Semester '{$sem->nama}' ({$sem->tahun_pelajaran_nama}) tidak dapat dihapus karena masih digunakan dalam data jurnal KBM ({$total_jurnal} data).",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}

