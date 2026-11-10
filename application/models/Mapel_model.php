<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mapel_model
 *
 * Model untuk mengelola data mata pelajaran (tabel mapel).
 */
#[\AllowDynamicProperties]
class Mapel_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil daftar mata pelajaran dengan pagination dan pencarian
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
			$this->db->group_start();
			$this->db->like('kode', $search);
			$this->db->or_like('nama', $search);
			$this->db->group_end();
		}

		$this->db->order_by('nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);
		return $this->db->get('mapel')->result();
	}

	/**
	 * Hitung total baris mata pelajaran berdasarkan pencarian
	 *
	 * @param string $search
	 * @return int
	 */
	public function count_all($search = '')
	{
		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('kode', $search);
			$this->db->or_like('nama', $search);
			$this->db->group_end();
		}

		return $this->db->count_all_results('mapel');
	}

	/**
	 * Ambil satu record mata pelajaran berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		return $this->db->get_where('mapel', array('id' => (int)$id))->row();
	}

	/**
	 * Ambil semua mata pelajaran untuk dropdown
	 *
	 * @return array
	 */
	public function get_all()
	{
		$this->db->order_by('nama', 'ASC');
		return $this->db->get('mapel')->result();
	}

	/**
	 * Ambil satu record mata pelajaran berdasarkan kode (untuk cek duplikasi)
	 *
	 * @param string $kode
	 * @param int $exclude_id
	 * @return object|null
	 */
	public function get_by_kode($kode, $exclude_id = 0)
	{
		$this->db->where('kode', $kode);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return $this->db->get('mapel')->row();
	}

	/**
	 * Tambah data mata pelajaran baru
	 *
	 * @param array $data
	 * @return int ID
	 */
	public function insert($data)
	{
		$data['dibuat_pada'] = date('Y-m-d H:i:s');
		$this->db->insert('mapel', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data mata pelajaran
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		return $this->db->where('id', (int)$id)->update('mapel', $data);
	}

	/**
	 * Hapus data mata pelajaran
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('mapel');
	}

	/**
	 * Periksa apakah data mata pelajaran dapat dihapus dengan aman
	 * Aturan: data yang sudah dipakai tidak boleh dihapus.
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$mapel = $this->get_by_id($id);
		if ( ! $mapel)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data mata pelajaran tidak ditemukan.');
		}

		// Cek apakah ada jadwal pelajaran terkait
		$total_jadwal = $this->db->where('mapel_id', (int)$id)->count_all_results('jadwal');
		if ($total_jadwal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Mata pelajaran '{$mapel->nama}' ({$mapel->kode}) tidak dapat dihapus karena masih digunakan dalam data jadwal pelajaran ({$total_jadwal} data).",
			);
		}

		// Cek apakah ada riwayat jurnal KBM terkait
		$total_jurnal = $this->db->where('mapel_id', (int)$id)->count_all_results('jurnal');
		if ($total_jurnal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Mata pelajaran '{$mapel->nama}' ({$mapel->kode}) tidak dapat dihapus karena masih digunakan dalam riwayat jurnal KBM ({$total_jurnal} data).",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}

