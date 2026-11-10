<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Guru_model
 *
 * Model untuk mengelola data guru & kepala sekolah (tabel guru) serta relasinya ke tabel users.
 */
#[\AllowDynamicProperties]
class Guru_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_foto_column();
	}

	/**
	 * Pastikan kolom 'foto' ada di tabel guru
	 */
	private function _ensure_foto_column()
	{
		if ( ! $this->db->field_exists('foto', 'guru'))
		{
			$this->load->dbforge();
			$this->dbforge->add_column('guru', array(
				'foto' => array(
					'type'       => 'VARCHAR',
					'constraint' => 255,
					'null'       => TRUE,
					'default'    => NULL,
					'after'      => 'jabatan',
				),
			));
		}
	}

	/**
	 * Ambil daftar guru dengan join users, pencarian, dan pagination
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param string $jabatan_filter
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '', $jabatan_filter = '')
	{
		$this->db->select('guru.*, u.username, u.is_active as user_active, u.last_login, u.device_id');
		$this->db->from('guru');
		$this->db->join('users u', 'u.id = guru.user_id', 'left');

		if ( ! empty($jabatan_filter))
		{
			$this->db->where('guru.jabatan', $jabatan_filter);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('guru.nama', $search);
			$this->db->or_like('guru.nip', $search);
			$this->db->or_like('guru.no_hp', $search);
			$this->db->or_like('u.username', $search);
			$this->db->group_end();
		}

		// Utamakan Kepala Sekolah di atas, lalu urutkan nama secara alfabetis
		$this->db->order_by("CASE WHEN guru.jabatan = 'kepsek' THEN 1 ELSE 2 END", "ASC", FALSE);
		$this->db->order_by('guru.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total baris guru berdasarkan pencarian dan filter
	 *
	 * @param string $search
	 * @param string $jabatan_filter
	 * @return int
	 */
	public function count_all($search = '', $jabatan_filter = '')
	{
		$this->db->from('guru');
		$this->db->join('users u', 'u.id = guru.user_id', 'left');

		if ( ! empty($jabatan_filter))
		{
			$this->db->where('guru.jabatan', $jabatan_filter);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('guru.nama', $search);
			$this->db->or_like('guru.nip', $search);
			$this->db->or_like('guru.no_hp', $search);
			$this->db->or_like('u.username', $search);
			$this->db->group_end();
		}

		return $this->db->count_all_results();
	}

	/**
	 * Ambil satu record guru berdasarkan ID beserta data akun users
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select('guru.*, u.username, u.role as user_role, u.is_active as user_active, u.device_id, u.device_info, u.last_login');
		$this->db->from('guru');
		$this->db->join('users u', 'u.id = guru.user_id', 'left');
		$this->db->where('guru.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Ambil guru berdasarkan user_id
	 *
	 * @param int $user_id
	 * @return object|null
	 */
	public function get_by_user_id($user_id)
	{
		return $this->db->get_where('guru', array('user_id' => (int)$user_id))->row();
	}

	/**
	 * Ambil guru berdasarkan NIP
	 *
	 * @param string $nip
	 * @param int $exclude_id
	 * @return object|null
	 */
	public function get_by_nip($nip, $exclude_id = 0)
	{
		if (empty($nip)) return NULL;
		$this->db->where('nip', $nip);
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return $this->db->get('guru')->row();
	}

	/**
	 * Ambil semua guru untuk pilihan dropdown (misalnya untuk jadwal)
	 *
	 * @param bool $active_only
	 * @return array
	 */
	public function get_all($active_only = TRUE)
	{
		if ($active_only)
		{
			$this->db->where('is_active', 1);
		}
		$this->db->order_by('nama', 'ASC');
		return $this->db->get('guru')->result();
	}

	/**
	 * Ambil guru pengajar (khusus jabatan = 'guru', kepala sekolah dikecualikan)
	 * Sesuai aturan: "Kepala sekolah tidak bisa dipilih sebagai guru pengajar."
	 *
	 * @param bool $active_only
	 * @return array
	 */
	public function get_guru_pengajar($active_only = TRUE)
	{
		$this->db->where('jabatan', 'guru');
		if ($active_only)
		{
			$this->db->where('is_active', 1);
		}
		$this->db->order_by('nama', 'ASC');
		return $this->db->get('guru')->result();
	}

	/**
	 * Tambah data guru baru
	 *
	 * @param array $data
	 * @return int ID guru baru
	 */
	public function insert($data)
	{
		$data['dibuat_pada'] = date('Y-m-d H:i:s');
		$this->db->insert('guru', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui data guru
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		return $this->db->where('id', (int)$id)->update('guru', $data);
	}

	/**
	 * Hapus data guru
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		return $this->db->where('id', (int)$id)->delete('guru');
	}

	/**
	 * Ubah status aktif/nonaktif guru sekaligus sinkronkan akun users-nya
	 * Aturan: "Menonaktifkan guru menonaktifkan akunnya."
	 *
	 * @param int $id
	 * @param int $is_active 1 atau 0
	 * @return bool
	 */
	public function set_status($id, $is_active)
	{
		$guru = $this->get_by_id($id);
		if ( ! $guru)
		{
			return FALSE;
		}

		$now = date('Y-m-d H:i:s');
		$this->db->trans_start();

		// 1. Update tabel guru
		$this->db->where('id', (int)$id)->update('guru', array(
			'is_active'   => (int)$is_active,
			'diubah_pada' => $now,
		));

		// 2. Sinkronkan ke tabel users
		if ($guru->user_id)
		{
			$this->db->where('id', (int)$guru->user_id)->update('users', array(
				'is_active'   => (int)$is_active,
				'diubah_pada' => $now,
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Periksa apakah data guru dapat dihapus dengan aman
	 * Aturan: "Guru yang sudah punya jadwal atau absensi tidak bisa dihapus."
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$guru = $this->get_by_id($id);
		if ( ! $guru)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data guru tidak ditemukan.');
		}

		// 1. Cek riwayat absensi guru
		$total_absen = $this->db->where('guru_id', (int)$id)->count_all_results('absensi_guru');
		if ($total_absen > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Guru '{$guru->nama}' tidak dapat dihapus karena sudah memiliki {$total_absen} data riwayat absensi kehadiran. Silakan nonaktifkan status guru jika sudah tidak aktif mengajar.",
			);
		}

		// 2. Cek jadwal pelajaran
		$total_jadwal = $this->db->where('guru_id', (int)$id)->count_all_results('jadwal');
		if ($total_jadwal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Guru '{$guru->nama}' tidak dapat dihapus karena masih tercatat dalam {$total_jadwal} jam jadwal pelajaran. Silakan hapus atau alihkan jadwal terlebih dahulu.",
			);
		}

		// 3. Cek jurnal KBM
		$total_jurnal = $this->db->group_start()
			->where('guru_id', (int)$id)
			->or_where('guru_asli_id', (int)$id)
			->group_end()
			->count_all_results('jurnal');
		if ($total_jurnal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Guru '{$guru->nama}' tidak dapat dihapus karena tercatat dalam {$total_jurnal} data riwayat jurnal KBM. Silakan nonaktifkan status guru.",
			);
		}

		// 4. Cek guru pengganti
		$total_pengganti = $this->db->group_start()
			->where('guru_asli_id', (int)$id)
			->or_where('guru_pengganti_id', (int)$id)
			->group_end()
			->count_all_results('guru_pengganti');
		if ($total_pengganti > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Guru '{$guru->nama}' tidak dapat dihapus karena tercatat dalam riwayat guru pengganti ({$total_pengganti} data). Silakan nonaktifkan status guru.",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}

