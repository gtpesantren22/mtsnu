<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth_lib Library
 *
 * Mengelola proses autentikasi, hak akses, pembatasan brute force login,
 * penguncian perangkat (device lock), dan pengelolaan sesi login.
 * Sesuai ATURAN_INDUK.md (Bagian 4, 6, 7).
 */
#[\AllowDynamicProperties]
class Auth_lib {

	protected $CI;

	const MAX_LOGIN_ATTEMPTS = 5;
	const THROTTLE_MINUTES   = 10;
	const DEVICE_COOKIE_NAME = 'mtsnu_device_token';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->database();
		$this->CI->load->library('session');
		$this->CI->load->library('activity_log');
		$this->CI->load->model('user_model');
		$this->CI->load->model('pengaturan_model');
		$this->CI->load->model('login_attempt_model');
	}

	/**
	 * Proses autentikasi login pengguna
	 *
	 * @param string $username
	 * @param string $password
	 * @return array ['success' => bool, 'error' => string, 'role' => string, 'wajib_ganti_password' => int]
	 */
	public function login($username, $password)
	{
		$ip = $this->CI->input->ip_address();
		$username = trim($username);

		// 1. Cek Throttle / Pembatasan Percobaan Login Gagal
		if ($this->is_throttled($ip, $username))
		{
			$remaining = $this->get_throttle_remaining_minutes($ip, $username);
			$this->CI->activity_log->log('login_gagal', 'auth', "Percobaan login ditolak: throttled (IP: {$ip}, Username: {$username})");
			return array(
				'success' => FALSE,
				'error'   => "Terlalu banyak percobaan login gagal. Silakan tunggu {$remaining} menit lagi.",
			);
		}

		// 2. Ambil Data Pengguna
		$user = $this->CI->user_model->get_by_username($username);

		if ( ! $user || (int)$user->is_active !== 1)
		{
			$this->record_failed_attempt($username, $ip);
			$this->CI->activity_log->log('login_gagal', 'auth', "Login gagal: username tidak ditemukan atau nonaktif ({$username})");
			return array(
				'success' => FALSE,
				'error'   => 'Username atau kata sandi tidak cocok.',
			);
		}

		// 3. Verifikasi Password (Bcrypt)
		if ( ! password_verify($password, $user->password))
		{
			$this->record_failed_attempt($username, $ip);
			$this->CI->activity_log->log('login_gagal', 'auth', "Login gagal: kata sandi salah ({$username})", $user->id, $user->id);
			return array(
				'success' => FALSE,
				'error'   => 'Username atau kata sandi tidak cocok.',
			);
		}

		// 4. Kunci Perangkat (Hanya untuk Guru & Kepsek jika pengaturan aktif)
		if (in_array($user->role, array('guru', 'kepsek')) && $this->is_device_lock_enabled())
		{
			$device_check = $this->handle_device_lock($user);
			if ( ! $device_check['allowed'])
			{
				$this->record_failed_attempt($username, $ip);
				$this->CI->activity_log->log('login_gagal', 'auth', "Login ditolak: kunci perangkat tidak cocok ({$username})", $user->id, $user->id);
				return array(
					'success' => FALSE,
					'error'   => 'Akun ini telah terikat pada perangkat lain. Silakan hubungi Administrator untuk mereset kunci perangkat.',
				);
			}
		}

		// 5. Login Berhasil: Bersihkan Attempt & Perbarui Sesi
		$this->CI->login_attempt_model->clear_attempts($ip, $username);
		$this->CI->user_model->update_last_login($user->id);

		// Buat ulang Session ID untuk mencegah Session Fixation
		$this->CI->session->sess_regenerate(TRUE);

		// Dapatkan data profil guru jika relevan
		$guru = NULL;
		if (in_array($user->role, array('guru', 'kepsek')))
		{
			$guru = $this->CI->user_model->get_guru_by_user_id($user->id);
		}

		$session_data = array(
			'user_id'              => (int)$user->id,
			'username'             => $user->username,
			'nama'                 => $user->nama,
			'role'                 => $user->role,
			'wajib_ganti_password' => (int)$user->wajib_ganti_password,
			'guru_id'              => $guru ? (int)$guru->id : NULL,
			'jabatan'              => $guru ? $guru->jabatan : NULL,
			'foto'                 => ($guru && ! empty($guru->foto)) ? $guru->foto : NULL,
			'logged_in'            => TRUE,
		);

		$this->CI->session->set_userdata($session_data);

		// Catat Log Aktivitas Login Berhasil
		$this->CI->activity_log->log('login', 'auth', "Login berhasil sebagai {$user->role} ({$user->nama})", $user->id, $user->id);

		return array(
			'success'              => TRUE,
			'error'                => '',
			'role'                 => $user->role,
			'wajib_ganti_password' => (int)$user->wajib_ganti_password,
		);
	}

	/**
	 * Logout pengguna dan hapus sesi
	 */
	public function logout()
	{
		$user_id = $this->CI->session->userdata('user_id');
		$nama = $this->CI->session->userdata('nama');

		if ($user_id)
		{
			$this->CI->activity_log->log('logout', 'auth', "Pengguna {$nama} berhasil keluar (logout)", $user_id, $user_id);
		}

		$this->CI->session->sess_destroy();
	}

	/**
	 * Cek apakah user sedang login
	 *
	 * @return bool
	 */
	public function is_logged_in()
	{
		return (bool)$this->CI->session->userdata('logged_in');
	}

	/**
	 * Ambil role user login saat ini
	 *
	 * @return string|null
	 */
	public function get_role()
	{
		return $this->CI->session->userdata('role');
	}

	/**
	 * Ambil ID user login saat ini
	 *
	 * @return int|null
	 */
	public function get_user_id()
	{
		return $this->CI->session->userdata('user_id');
	}

	/**
	 * Cek apakah user wajib ganti password
	 *
	 * @return bool
	 */
	public function is_password_change_required()
	{
		return (int)$this->CI->session->userdata('wajib_ganti_password') === 1;
	}

	/**
	 * Proses ubah password oleh pengguna login
	 *
	 * @param int $user_id
	 * @param string $current_password
	 * @param string $new_password
	 * @return array ['success' => bool, 'error' => string]
	 */
	public function change_password($user_id, $current_password, $new_password)
	{
		$user = $this->CI->user_model->get_by_id($user_id);
		if ( ! $user)
		{
			return array('success' => FALSE, 'error' => 'Pengguna tidak ditemukan.');
		}

		if ( ! password_verify($current_password, $user->password))
		{
			return array('success' => FALSE, 'error' => 'Kata sandi saat ini tidak cocok.');
		}

		if (strlen($new_password) < 6)
		{
			return array('success' => FALSE, 'error' => 'Kata sandi baru minimal 6 karakter.');
		}

		$hashed = password_hash($new_password, PASSWORD_BCRYPT);
		$this->CI->user_model->update_password($user_id, $hashed);

		// Update status di session
		$this->CI->session->set_userdata('wajib_ganti_password', 0);

		// Catat Log
		$this->CI->activity_log->log('ubah_password', 'profil', "Kata sandi berhasil diperbarui untuk akun {$user->username}", $user_id, $user_id);

		return array('success' => TRUE, 'error' => '');
	}

	// =========================================================================
	// HELPER THROTTLE & BRUTE FORCE PROTECTION
	// =========================================================================

	/**
	 * Cek apakah percobaan login dibatasi (throttled)
	 *
	 * @param string $ip
	 * @param string $username
	 * @return bool
	 */
	public function is_throttled($ip, $username)
	{
		$attempts = $this->CI->login_attempt_model->count_recent_attempts($ip, $username, self::THROTTLE_MINUTES);
		return $attempts >= self::MAX_LOGIN_ATTEMPTS;
	}

	/**
	 * Dapatkan sisa menit masa tunggu throttle
	 *
	 * @param string $ip
	 * @param string $username
	 * @return int
	 */
	public function get_throttle_remaining_minutes($ip, $username)
	{
		$oldest_time = $this->CI->login_attempt_model->get_oldest_attempt_time($ip, $username, self::THROTTLE_MINUTES);
		if ( ! $oldest_time)
		{
			return self::THROTTLE_MINUTES;
		}

		$elapsed_seconds = time() - strtotime($oldest_time);
		$remaining_seconds = (self::THROTTLE_MINUTES * 60) - $elapsed_seconds;
		$remaining_minutes = (int)ceil($remaining_seconds / 60);

		return max(1, $remaining_minutes);
	}

	/**
	 * Catat satu kegagalan login
	 *
	 * @param string $username
	 * @param string $ip
	 */
	public function record_failed_attempt($username, $ip)
	{
		$this->CI->login_attempt_model->add_attempt($username, $ip);
	}

	// =========================================================================
	// HELPER KUNCI PERANGKAT (DEVICE LOCK)
	// =========================================================================

	/**
	 * Periksa apakah fitur kunci perangkat aktif di pengaturan
	 *
	 * @return bool
	 */
	public function is_device_lock_enabled()
	{
		$val = $this->CI->pengaturan_model->get('pakai_kunci_perangkat', '0');
		return (string)$val === '1';
	}

	/**
	 * Verifikasi atau buat kunci perangkat untuk guru/kepsek
	 *
	 * @param object $user
	 * @return array ['allowed' => bool]
	 */
	protected function handle_device_lock($user)
	{
		$cookie_token = $this->CI->input->cookie(self::DEVICE_COOKIE_NAME, TRUE);
		$user_agent = $this->CI->input->user_agent();
		$device_info = substr($user_agent, 0, 255);

		// KASUS 1: Akun belum memiliki kunci perangkat (Login Pertama Kali)
		if (empty($user->device_id))
		{
			// Buat token baru yang aman (64 karakter hex)
			$raw_token = bin2hex(random_bytes(32));
			$token_hash = hash('sha256', $raw_token);

			// Simpan hash token ke database
			$this->CI->user_model->lock_device($user->id, $token_hash, $device_info);

			// Set cookie berumur panjang (1 tahun / 365 hari) dengan atribut HttpOnly & SameSite
			$is_https = (
				(isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off' && $_SERVER['HTTPS'] !== '') ||
				(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
				(isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') ||
				(isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
				(stripos((string)config_item('base_url'), 'https://') === 0)
			);
			$cookie_options = array(
				'name'     => self::DEVICE_COOKIE_NAME,
				'value'    => $raw_token,
				'expire'   => 86400 * 365,
				'path'     => '/',
				'secure'   => $is_https,
				'httponly' => TRUE,
				'samesite' => 'Lax',
			);
			$this->CI->input->set_cookie($cookie_options);

			return array('allowed' => TRUE);
		}

		// KASUS 2: Akun sudah terkunci pada suatu perangkat
		if (empty($cookie_token))
		{
			// Tidak ada cookie token di browser ini
			return array('allowed' => FALSE);
		}

		// Cocokkan hash dari cookie dengan hash di database
		$cookie_hash = hash('sha256', $cookie_token);
		if (hash_equals($user->device_id, $cookie_hash))
		{
			return array('allowed' => TRUE);
		}

		// Token tidak cocok (berbeda perangkat)
		return array('allowed' => FALSE);
	}
}

