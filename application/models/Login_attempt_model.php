<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Login_attempt_model
 *
 * Model untuk melacak dan membatasi percobaan login (brute force protection).
 * Aturan: 5 kali gagal, tunggu 10 menit.
 */
#[\AllowDynamicProperties]
class Login_attempt_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Hitung jumlah percobaan gagal dalam N menit terakhir
	 *
	 * @param string $ip
	 * @param string $username
	 * @param int $minutes
	 * @return int
	 */
	public function count_recent_attempts($ip, $username, $minutes = 10)
	{
		$threshold = date('Y-m-d H:i:s', time() - ($minutes * 60));

		$this->db->group_start();
		$this->db->where('ip', $ip);
		if ($username)
		{
			$this->db->or_where('username', $username);
		}
		$this->db->group_end();

		$this->db->where('waktu >=', $threshold);
		return $this->db->count_all_results('login_attempt');
	}

	/**
	 * Ambil waktu percobaan gagal paling awal dalam rentang throttle untuk menghitung sisa waktu tunggu
	 *
	 * @param string $ip
	 * @param string $username
	 * @param int $minutes
	 * @return string|null
	 */
	public function get_oldest_attempt_time($ip, $username, $minutes = 10)
	{
		$threshold = date('Y-m-d H:i:s', time() - ($minutes * 60));

		$this->db->group_start();
		$this->db->where('ip', $ip);
		if ($username)
		{
			$this->db->or_where('username', $username);
		}
		$this->db->group_end();

		$this->db->where('waktu >=', $threshold);
		$this->db->order_by('waktu', 'ASC');
		$this->db->limit(1);
		$row = $this->db->get('login_attempt')->row();

		return $row ? $row->waktu : NULL;
	}

	/**
	 * Catat satu kegagalan login
	 *
	 * @param string $username
	 * @param string $ip
	 * @return bool
	 */
	public function add_attempt($username, $ip)
	{
		return $this->db->insert('login_attempt', array(
			'username' => $username,
			'ip'       => $ip,
			'waktu'    => date('Y-m-d H:i:s'),
		));
	}

	/**
	 * Bersihkan catatan percobaan login setelah berhasil login
	 *
	 * @param string $ip
	 * @param string $username
	 * @return bool
	 */
	public function clear_attempts($ip, $username = '')
	{
		$this->db->group_start();
		$this->db->where('ip', $ip);
		if ($username)
		{
			$this->db->or_where('username', $username);
		}
		$this->db->group_end();

		return $this->db->delete('login_attempt');
	}

	/**
	 * Bersihkan data lama yang sudah lewat dari 24 jam untuk efisiensi
	 */
	public function prune_old_attempts()
	{
		$one_day_ago = date('Y-m-d H:i:s', time() - 86400);
		$this->db->where('waktu <', $one_day_ago)->delete('login_attempt');
	}
}

