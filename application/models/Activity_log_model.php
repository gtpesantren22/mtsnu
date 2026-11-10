<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Activity_log_model
 *
 * Model untuk mencatat dan membaca log aktivitas sistem (tabel log_aktivitas).
 * Bersifat append-only dan read-only di tampilan admin log (tanpa ubah/hapus).
 */
#[\AllowDynamicProperties]
class Activity_log_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Simpan satu baris log aktivitas
	 *
	 * @param array $data
	 * @return bool
	 */
	public function insert_log($data)
	{
		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}
		return $this->db->insert('log_aktivitas', $data);
	}

	/**
	 * Hitung total log aktivitas sesuai filter
	 *
	 * @param string $q Pencarian keterangan
	 * @param int $user_id ID pengguna (0 = semua, -1 = tanpa akun)
	 * @param string $tgl_mulai YYYY-MM-DD opsional
	 * @param string $tgl_selesai YYYY-MM-DD opsional
	 * @return int
	 */
	public function count_filtered($q = '', $user_id = 0, $tgl_mulai = '', $tgl_selesai = '')
	{
		$this->db->from('log_aktivitas l');
		$this->_apply_filters($q, $user_id, $tgl_mulai, $tgl_selesai);
		return (int)$this->db->count_all_results();
	}

	/**
	 * Ambil daftar log aktivitas berpaginasi, urut terbaru
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $q Pencarian keterangan
	 * @param int $user_id ID pengguna (0 = semua, -1 = tanpa akun)
	 * @param string $tgl_mulai YYYY-MM-DD opsional
	 * @param string $tgl_selesai YYYY-MM-DD opsional
	 * @return array
	 */
	public function get_paginated($limit = 20, $offset = 0, $q = '', $user_id = 0, $tgl_mulai = '', $tgl_selesai = '')
	{
		$this->db->select('l.id, l.user_id, l.aksi, l.modul, l.data_id, l.keterangan, l.ip, l.dibuat_pada, u.nama AS user_nama, u.username AS user_username, u.role AS user_role');
		$this->db->from('log_aktivitas l');
		$this->db->join('users u', 'u.id = l.user_id', 'left');
		$this->_apply_filters($q, $user_id, $tgl_mulai, $tgl_selesai);
		$this->db->order_by('l.dibuat_pada', 'DESC');
		$this->db->order_by('l.id', 'DESC');
		$this->db->limit(max(1, (int)$limit), max(0, (int)$offset));

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar pengguna untuk dropdown filter log aktivitas
	 *
	 * @return array
	 */
	public function get_user_filter_options()
	{
		$this->db->select('id, nama, username, role, is_active');
		$this->db->from('users');
		$this->db->order_by("CASE
			WHEN role = 'admin_utama' THEN 1
			WHEN role = 'admin' THEN 2
			WHEN role = 'kepsek' THEN 3
			ELSE 4 END", 'ASC', FALSE);
		$this->db->order_by('nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Terapkan klausa filter pencarian keterangan, pengguna, dan rentang tanggal
	 *
	 * @param string $q
	 * @param int $user_id
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 */
	private function _apply_filters($q = '', $user_id = 0, $tgl_mulai = '', $tgl_selesai = '')
	{
		$q = trim((string)$q);
		if ($q !== '')
		{
			$this->db->like('l.keterangan', $q);
		}

		$user_id = (int)$user_id;
		if ($user_id === -1)
		{
			$this->db->where('l.user_id IS NULL', NULL, FALSE);
		}
		elseif ($user_id > 0)
		{
			$this->db->where('l.user_id', $user_id);
		}

		if ($tgl_mulai !== '')
		{
			$this->db->where('l.dibuat_pada >=', $tgl_mulai . ' 00:00:00');
		}

		if ($tgl_selesai !== '')
		{
			$this->db->where('l.dibuat_pada <=', $tgl_selesai . ' 23:59:59');
		}
	}
}
