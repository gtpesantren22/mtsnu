<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User_model
 *
 * Model untuk mengelola data pengguna (tabel users) dan relasinya dengan tabel guru.
 */
#[\AllowDynamicProperties]
class User_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil user berdasarkan username
	 *
	 * @param string $username
	 * @param int $exclude_id
	 * @return object|null
	 */
	public function get_by_username($username, $exclude_id = 0)
	{
		$this->db->where('username', $username);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return $this->db->get('users')->row();
	}

	/**
	 * Ambil user berdasarkan ID
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		return $this->db->get_where('users', array('id' => (int)$id))->row();
	}

	/**
	 * Ambil profil guru berdasarkan user_id
	 *
	 * @param int $user_id
	 * @return object|null
	 */
	public function get_guru_by_user_id($user_id)
	{
		return $this->db->get_where('guru', array('user_id' => (int)$user_id))->row();
	}

	/**
	 * Ambil daftar user dengan pagination, pencarian, dan filter hak akses peran
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param string $role_filter Filter kategori role: 'admin_only', 'guru_only', atau role spesifik
	 * @param array $allowed_roles Batasan role yang boleh dilihat pengguna saat ini
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '', $role_filter = '', $allowed_roles = array())
	{
		$this->_apply_user_filters($search, $role_filter, $allowed_roles);
		$this->db->order_by("CASE 
			WHEN role = 'admin_utama' THEN 1 
			WHEN role = 'admin' THEN 2 
			WHEN role = 'kepsek' THEN 3 
			ELSE 4 END", "ASC", FALSE);
		$this->db->order_by('nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);
		return $this->db->get('users')->result();
	}

	/**
	 * Hitung total baris user berdasarkan pencarian dan filter
	 *
	 * @param string $search
	 * @param string $role_filter
	 * @param array $allowed_roles
	 * @return int
	 */
	public function count_all($search = '', $role_filter = '', $allowed_roles = array())
	{
		$this->_apply_user_filters($search, $role_filter, $allowed_roles);
		return $this->db->count_all_results('users');
	}

	/**
	 * Terapkan filter query pada tabel users
	 */
	private function _apply_user_filters($search = '', $role_filter = '', $allowed_roles = array())
	{
		if ( ! empty($allowed_roles))
		{
			$this->db->where_in('role', $allowed_roles);
		}

		if ( ! empty($role_filter))
		{
			if ($role_filter === 'admin_only')
			{
				$this->db->where_in('role', array('admin_utama', 'admin'));
			}
			elseif ($role_filter === 'guru_only')
			{
				$this->db->where_in('role', array('guru', 'kepsek'));
			}
			else
			{
				$this->db->where('role', $role_filter);
			}
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('username', $search);
			$this->db->or_like('nama', $search);
			$this->db->group_end();
		}
	}

	/**
	 * Tambah user baru
	 *
	 * @param array $data
	 * @return int ID user baru
	 */
	public function insert($data)
	{
		$data['dibuat_pada'] = date('Y-m-d H:i:s');
		$this->db->insert('users', $data);
		return $this->db->insert_id();
	}

	/**
	 * Update data user
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		return $this->db->where('id', (int)$id)->update('users', $data);
	}

	/**
	 * Hapus user
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('users');
	}

	/**
	 * Hitung jumlah user berdasarkan role
	 *
	 * @param string $role
	 * @return int
	 */
	public function count_by_role($role)
	{
		return $this->db->where('role', $role)->count_all_results('users');
	}

	/**
	 * Perbarui waktu last_login user
	 *
	 * @param int $id
	 * @return bool
	 */
	public function update_last_login($id)
	{
		return $this->db->where('id', (int)$id)->update('users', array(
			'last_login' => date('Y-m-d H:i:s'),
		));
	}

	/**
	 * Kunci perangkat user (simpan hash token dan metadata perangkat)
	 *
	 * @param int $id
	 * @param string $token_hash
	 * @param string $device_info
	 * @return bool
	 */
	public function lock_device($id, $token_hash, $device_info)
	{
		return $this->db->where('id', (int)$id)->update('users', array(
			'device_id'        => $token_hash,
			'device_info'      => $device_info,
			'device_locked_at' => date('Y-m-d H:i:s'),
			'diubah_pada'      => date('Y-m-d H:i:s'),
		));
	}

	/**
	 * Reset kunci perangkat (dapat dilakukan oleh Admin)
	 *
	 * @param int $id
	 * @return bool
	 */
	public function reset_device_lock($id)
	{
		return $this->db->where('id', (int)$id)->update('users', array(
			'device_id'        => NULL,
			'device_info'      => NULL,
			'device_locked_at' => NULL,
			'diubah_pada'      => date('Y-m-d H:i:s'),
		));
	}

	/**
	 * Ubah password dan tandai apakah wajib ganti password
	 *
	 * @param int $id
	 * @param string $hashed_password
	 * @param int $wajib_ganti_password 1 jika dari reset admin, 0 jika diubah sendiri oleh user
	 * @return bool
	 */
	public function update_password($id, $hashed_password, $wajib_ganti_password = 0)
	{
		return $this->db->where('id', (int)$id)->update('users', array(
			'password'             => $hashed_password,
			'wajib_ganti_password' => (int)$wajib_ganti_password,
			'diubah_pada'          => date('Y-m-d H:i:s'),
		));
	}
}
