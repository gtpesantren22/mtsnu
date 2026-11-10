<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hari_libur_model
 *
 * Model untuk mengelola data hari libur (tabel hari_libur).
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Kolom: id, tgl_mulai, tgl_selesai, keterangan, dibuat_pada
 * - Tanggal mulai dan tanggal selesai boleh sama jika libur hanya satu hari
 */
#[\AllowDynamicProperties]
class Hari_libur_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel hari_libur tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('hari_libur'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `hari_libur` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`tgl_mulai` date NOT NULL,
				`tgl_selesai` date NOT NULL,
				`keterangan` varchar(100) NOT NULL,
				`dibuat_pada` datetime DEFAULT NULL,
				PRIMARY KEY (`id`),
				KEY `idx_hari_libur_tanggal` (`tgl_mulai`,`tgl_selesai`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Ambil daftar hari libur dengan pagination dan pencarian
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
			$this->db->like('keterangan', $search);
			$this->db->or_like('tgl_mulai', $search);
			$this->db->or_like('tgl_selesai', $search);
			$this->db->group_end();
		}

		$this->db->order_by('tgl_mulai', 'DESC');
		$this->db->limit((int)$limit, (int)$offset);
		return $this->db->get('hari_libur')->result();
	}

	/**
	 * Hitung total data hari libur sesuai pencarian
	 *
	 * @param string $search
	 * @return int
	 */
	public function count_all($search = '')
	{
		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('keterangan', $search);
			$this->db->or_like('tgl_mulai', $search);
			$this->db->or_like('tgl_selesai', $search);
			$this->db->group_end();
		}

		return $this->db->count_all_results('hari_libur');
	}

	/**
	 * Ambil satu record hari libur berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		return $this->db->get_where('hari_libur', array('id' => (int)$id))->row();
	}

	/**
	 * Tambah data hari libur baru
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

		$this->db->insert('hari_libur', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data hari libur
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$this->db->where('id', (int)$id);
		return $this->db->update('hari_libur', $data);
	}

	/**
	 * Hapus data hari libur
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		$this->db->where('id', (int)$id);
		return $this->db->delete('hari_libur');
	}

	/**
	 * Ambil data libur jika tanggal tertentu jatuh pada hari libur
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return object|null
	 */
	public function get_libur_tanggal($tanggal)
	{
		$this->db->where('tgl_mulai <=', $tanggal);
		$this->db->where('tgl_selesai >=', $tanggal);
		return $this->db->get('hari_libur')->row();
	}
}
