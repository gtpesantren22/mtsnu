<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Activity_log Library
 *
 * Mengelola pencatatan riwayat aktivitas pengguna ke tabel log_aktivitas.
 * Sesuai Bagian 8 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Activity_log {

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('activity_log_model');
	}

	/**
	 * Catat aksi ke tabel log_aktivitas
	 *
	 * @param string $aksi Contoh: 'login', 'login_gagal', 'logout', 'ubah_password'
	 * @param string $modul Contoh: 'auth', 'profil', 'absensi', 'jurnal', dsb.
	 * @param string $keterangan Detail deskriptif singkat
	 * @param string|int|null $data_id ID data terkait (opsional)
	 * @param int|null $user_id ID pengguna (jika NULL otomatis ambil dari session)
	 * @return bool
	 */
	public function log($aksi, $modul, $keterangan = '', $data_id = NULL, $user_id = NULL)
	{
		// Toleransi urutan parameter: jika argumen tertukar log($aksi, $modul, $data_id, $keterangan)
		if (is_numeric($keterangan) && is_string($data_id) && ! is_numeric($data_id))
		{
			$temp = $keterangan;
			$keterangan = $data_id;
			$data_id = $temp;
		}

		if ($user_id === NULL && isset($this->CI->session))
		{
			$user_id = $this->CI->session->userdata('user_id');
		}

		$ip = $this->CI->input->ip_address();
		$user_agent = substr($this->CI->input->user_agent(), 0, 255);

		$log_data = array(
			'user_id'     => $user_id ? (int)$user_id : NULL,
			'aksi'        => substr($aksi, 0, 50),
			'modul'       => substr($modul, 0, 50),
			'data_id'     => $data_id !== NULL ? substr((string)$data_id, 0, 50) : NULL,
			'keterangan'  => $keterangan,
			'ip'          => $ip ? substr($ip, 0, 45) : NULL,
			'user_agent'  => $user_agent ? $user_agent : NULL,
			'dibuat_pada' => date('Y-m-d H:i:s'),
		);

		return $this->CI->activity_log_model->insert_log($log_data);
	}
}

