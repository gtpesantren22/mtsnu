<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tahun_pelajaran_model
 *
 * Model untuk mengelola data tahun pelajaran (tabel tahun_pelajaran).
 */
#[\AllowDynamicProperties]
class Tahun_pelajaran_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil daftar tahun pelajaran dengan pagination dan pencarian
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '')
	{
		if ( ! empty($search))
		{
			$this->db->like('nama', $search);
		}

		$this->db->order_by('nama', 'DESC');
		$this->db->limit((int)$limit, (int)$offset);
		return $this->db->get('tahun_pelajaran')->result();
	}

	/**
	 * Hitung total baris tahun pelajaran berdasarkan pencarian
	 *
	 * @param string $search
	 * @return int
	 */
	public function count_all($search = '')
	{
		if ( ! empty($search))
		{
			$this->db->like('nama', $search);
		}

		return $this->db->count_all_results('tahun_pelajaran');
	}

	/**
	 * Ambil semua tahun pelajaran untuk opsi dropdown select
	 *
	 * @return array
	 */
	public function get_all()
	{
		$this->db->order_by('nama', 'DESC');
		return $this->db->get('tahun_pelajaran')->result();
	}

	/**
	 * Ambil satu record tahun pelajaran berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		return $this->db->get_where('tahun_pelajaran', array('id' => (int)$id))->row();
	}

	/**
	 * Ambil satu record tahun pelajaran berdasarkan nama
	 *
	 * @param string $nama
	 * @param int $exclude_id
	 * @return object|null
	 */
	public function get_by_nama($nama, $exclude_id = 0)
	{
		$this->db->where('nama', $nama);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return $this->db->get('tahun_pelajaran')->row();
	}

	/**
	 * Tambah tahun pelajaran baru
	 *
	 * @param array $data
	 * @return int ID data baru
	 */
	public function insert($data)
	{
		$data['dibuat_pada'] = date('Y-m-d H:i:s');
		$this->db->insert('tahun_pelajaran', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data tahun pelajaran
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		return $this->db->where('id', (int)$id)->update('tahun_pelajaran', $data);
	}

	/**
	 * Hapus tahun pelajaran
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('tahun_pelajaran');
	}

	/**
	 * Periksa apakah data tahun pelajaran dapat dihapus dengan aman
	 * Aturan: data yang sudah dipakai tidak boleh dihapus.
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$tp = $this->get_by_id($id);
		if ( ! $tp)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data tahun pelajaran tidak ditemukan.');
		}

		if ((int)$tp->is_active === 1)
		{
			return array('can_delete' => FALSE, 'reason' => 'Tahun pelajaran yang sedang aktif tidak dapat dihapus.');
		}

		// Cek apakah ada semester terkait
		$total_semester = $this->db->where('tahun_pelajaran_id', (int)$id)->count_all_results('semester');
		if ($total_semester > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Tahun pelajaran '{$tp->nama}' tidak dapat dihapus karena masih memiliki {$total_semester} data semester terkait. Hapus semester terlebih dahulu.",
			);
		}

		// Cek apakah ada kelas (rombel) terkait
		$total_kelas = $this->db->where('tahun_pelajaran_id', (int)$id)->count_all_results('kelas');
		if ($total_kelas > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Tahun pelajaran '{$tp->nama}' tidak dapat dihapus karena masih digunakan oleh {$total_kelas} data rombongan belajar.",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}

