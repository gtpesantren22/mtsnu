<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Fonnte_lib
 *
 * Pembungkus API gateway WhatsApp Fonnte memakai cURL (timeout 15 detik).
 * Mendukung:
 * - Enkripsi dan dekripsi token menggunakan CI3 Encryption library.
 * - Ambil QR koneksi perangkat (POST https://api.fonnte.com/qr).
 * - Cek status perangkat (POST https://api.fonnte.com/device).
 * - Kirim pesan WhatsApp (POST https://api.fonnte.com/send).
 *
 * Keamanan:
 * - Token tidak pernah ditulis ke log, HTML, atau respons JSON.
 * - Semua kegagalan jaringan/API dikembalikan sebagai array terstruktur, bukan error fatal.
 */
#[\AllowDynamicProperties]
class Fonnte_lib {

	const URL_QR     = 'https://api.fonnte.com/qr';
	const URL_DEVICE = 'https://api.fonnte.com/device';
	const URL_SEND   = 'https://api.fonnte.com/send';
	const TIMEOUT    = 15;

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('pengaturan_model');
	}

	/**
	 * Pastikan library Encryption CI3 termuat dan memiliki encryption_key.
	 *
	 * @return bool
	 */
	private function _init_encryption()
	{
		$key = trim((string)$this->CI->config->item('encryption_key'));
		if ($key === '')
		{
			return FALSE;
		}

		if ( ! isset($this->CI->encryption))
		{
			$this->CI->load->library('encryption');
		}

		return TRUE;
	}

	/**
	 * Enkripsi token Fonnte sebelum disimpan ke database.
	 *
	 * @param string $plain_token
	 * @return string|false Ciphertext base64 atau FALSE jika gagal
	 */
	public function encrypt_token($plain_token)
	{
		$plain_token = trim((string)$plain_token);
		if ($plain_token === '' || ! $this->_init_encryption())
		{
			return FALSE;
		}

		$encrypted = $this->CI->encryption->encrypt($plain_token);
		return ($encrypted !== FALSE && $encrypted !== '') ? $encrypted : FALSE;
	}

	/**
	 * Dekripsi token Fonnte dari database.
	 *
	 * @param string $encrypted_token
	 * @return string Plain token (atau string kosong jika kosong/gagal dekripsi)
	 */
	public function decrypt_token($encrypted_token)
	{
		$encrypted_token = trim((string)$encrypted_token);
		if ($encrypted_token === '' || ! $this->_init_encryption())
		{
			return '';
		}

		$decrypted = $this->CI->encryption->decrypt($encrypted_token);
		return ($decrypted !== FALSE) ? trim((string)$decrypted) : '';
	}

	/**
	 * Ambil dan dekripsi token Fonnte yang tersimpan di tabel pengaturan.
	 *
	 * @return string
	 */
	public function get_saved_token()
	{
		$raw = (string)$this->CI->pengaturan_model->get('wa_token', '');
		return $this->decrypt_token($raw);
	}

	/**
	 * Periksa apakah token sudah tersimpan dan valid didekripsi tanpa membocorkan nilainya.
	 *
	 * @return bool
	 */
	public function has_saved_token()
	{
		return ($this->get_saved_token() !== '');
	}

	/**
	 * Enkripsi ID grup WhatsApp sebelum disimpan ke tabel pengaturan.
	 *
	 * @param string $grup_id
	 * @return string|false
	 */
	public function encrypt_group_id($grup_id)
	{
		return $this->encrypt_token($grup_id);
	}

	/**
	 * Dekripsi ID grup WhatsApp dari tabel pengaturan.
	 *
	 * @param string $encrypted_grup_id
	 * @return string
	 */
	public function decrypt_group_id($encrypted_grup_id)
	{
		return $this->decrypt_token($encrypted_grup_id);
	}

	/**
	 * Ambil dan dekripsi ID grup WhatsApp yang tersimpan di tabel pengaturan.
	 *
	 * @return string
	 */
	public function get_saved_group_id()
	{
		$raw = (string)$this->CI->pengaturan_model->get('wa_grup_id', '');
		return $this->decrypt_token($raw);
	}

	/**
	 * Periksa apakah ID grup WhatsApp sudah tersimpan tanpa membocorkan nilainya.
	 *
	 * @return bool
	 */
	public function has_saved_group_id()
	{
		return ($this->get_saved_group_id() !== '');
	}

	/**
	 * Eksekusi request POST ke endpoint Fonnte dengan cURL timeout 15 detik.
	 *
	 * @param string $url
	 * @param string $token
	 * @param array $post_fields
	 * @return array ['ok' => bool, 'unreachable' => bool, 'http_code' => int, 'data' => array|null, 'error' => string]
	 */
	protected function _request($url, $token, $post_fields = array())
	{
		if ( ! function_exists('curl_init'))
		{
			return array(
				'ok'          => FALSE,
				'unreachable' => TRUE,
				'http_code'   => 0,
				'data'        => NULL,
				'error'       => 'Ekstensi PHP cURL tidak aktif di server.',
			);
		}

		$ch = curl_init();
		$opts = array(
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => TRUE,
			CURLOPT_ENCODING       => '',
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => self::TIMEOUT,
			CURLOPT_FOLLOWLOCATION => TRUE,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => 'POST',
			CURLOPT_HTTPHEADER     => array(
				'Authorization: ' . $token,
			),
			CURLOPT_SSL_VERIFYPEER => TRUE,
			CURLOPT_SSL_VERIFYHOST => 2,
		);

		if ( ! empty($post_fields))
		{
			$opts[CURLOPT_POSTFIELDS] = $post_fields;
		}

		curl_setopt_array($ch, $opts);
		$raw_response = curl_exec($ch);
		$curl_errno   = curl_errno($ch);
		$http_code    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($raw_response === FALSE || $curl_errno !== 0)
		{
			return array(
				'ok'          => FALSE,
				'unreachable' => TRUE,
				'http_code'   => $http_code,
				'data'        => NULL,
				'error'       => 'Server tidak dapat menghubungi api.fonnte.com (koneksi terputus atau timeout).',
			);
		}

		$decoded = json_decode((string)$raw_response, TRUE);
		if ( ! is_array($decoded))
		{
			return array(
				'ok'          => FALSE,
				'unreachable' => ($http_code >= 500 || $http_code === 0),
				'http_code'   => $http_code,
				'data'        => NULL,
				'error'       => 'Respons dari server Fonnte tidak dapat dibaca.',
			);
		}

		return array(
			'ok'          => TRUE,
			'unreachable' => FALSE,
			'http_code'   => $http_code,
			'data'        => $decoded,
			'error'       => '',
		);
	}

	/**
	 * Cek status perangkat Fonnte (POST https://api.fonnte.com/device).
	 *
	 * @param string|null $token Jika NULL, ambil dari pengaturan tersimpan
	 * @return array
	 */
	public function check_device($token = NULL)
	{
		if ($token === NULL)
		{
			$token = $this->get_saved_token();
		}
		$token = trim((string)$token);

		if ($token === '')
		{
			return array(
				'success'       => TRUE,
				'connected'     => FALSE,
				'unreachable'   => FALSE,
				'status_key'    => 'no_token',
				'status_label'  => 'Token belum diisi',
				'device_name'   => '',
				'device_number' => '',
				'reason'        => 'Token Fonnte belum diisi.',
			);
		}

		$res = $this->_request(self::URL_DEVICE, $token);
		if ( ! $res['ok'])
		{
			return array(
				'success'       => FALSE,
				'connected'     => FALSE,
				'unreachable'   => TRUE,
				'status_key'    => 'unreachable',
				'status_label'  => 'Tidak bisa dihubungi',
				'device_name'   => '',
				'device_number' => '',
				'reason'        => $res['error'],
			);
		}

		$data = $res['data'];

		// Sesuai dokumentasi Fonnte /device:
		// Sukses: {"status": true, "device": "628...", "device_status": "connect"|"disconnect", "name": "..."}
		// Gagal : {"status": false, "reason": "token invalid"|"unknown user"}
		if ( ! empty($data['status']))
		{
			$dev_status   = strtolower(trim((string)($data['device_status'] ?? '')));
			$is_connected = ($dev_status === 'connect');

			return array(
				'success'       => TRUE,
				'connected'     => $is_connected,
				'unreachable'   => FALSE,
				'status_key'    => $is_connected ? 'connected' : 'disconnected',
				'status_label'  => $is_connected ? 'Terhubung' : 'Terputus',
				'device_name'   => (string)($data['name'] ?? ''),
				'device_number' => (string)($data['device'] ?? ''),
				'reason'        => $is_connected ? 'Perangkat WhatsApp terhubung.' : 'Perangkat WhatsApp belum terhubung atau terputus.',
			);
		}

		$raw_reason = strtolower(trim((string)($data['reason'] ?? '')));
		$reason_msg = 'Perangkat terputus atau token tidak valid.';
		if (strpos($raw_reason, 'token') !== FALSE || strpos($raw_reason, 'unknown user') !== FALSE)
		{
			$reason_msg = 'Token Fonnte tidak valid atau perangkat tidak ditemukan.';
		}
		elseif ($raw_reason !== '')
		{
			$reason_msg = 'Gagal memeriksa perangkat (' . strip_tags((string)$data['reason']) . ').';
		}

		return array(
			'success'       => FALSE,
			'connected'     => FALSE,
			'unreachable'   => FALSE,
			'status_key'    => 'disconnected',
			'status_label'  => 'Terputus',
			'device_name'   => '',
			'device_number' => '',
			'reason'        => $reason_msg,
		);
	}

	/**
	 * Meminta QR Code pairing ke API Fonnte (POST https://api.fonnte.com/qr).
	 *
	 * @param string|null $token Jika NULL, ambil dari pengaturan tersimpan
	 * @return array
	 */
	public function get_qr($token = NULL)
	{
		if ($token === NULL)
		{
			$token = $this->get_saved_token();
		}
		$token = trim((string)$token);

		if ($token === '')
		{
			return array(
				'success'     => FALSE,
				'connected'   => FALSE,
				'unreachable' => FALSE,
				'qr_base64'   => '',
				'reason'      => 'Token Fonnte belum diisi. Simpan token terlebih dahulu.',
			);
		}

		$device = $this->check_device($token);
		if ( ! empty($device['unreachable']))
		{
			return array(
				'success'     => FALSE,
				'connected'   => FALSE,
				'unreachable' => TRUE,
				'qr_base64'   => '',
				'reason'      => $device['reason'],
			);
		}

		if (empty($device['success']))
		{
			return array(
				'success'     => FALSE,
				'connected'   => FALSE,
				'unreachable' => FALSE,
				'qr_base64'   => '',
				'reason'      => $device['reason'],
			);
		}

		if ( ! empty($device['connected']))
		{
			return array(
				'success'     => TRUE,
				'connected'   => TRUE,
				'unreachable' => FALSE,
				'qr_base64'   => '',
				'reason'      => 'Perangkat WhatsApp sudah terhubung.',
			);
		}

		$device_number = trim((string)($device['device_number'] ?? ''));

		$res = $this->_request(self::URL_QR, $token, array('type' => 'qr'));
		if ( ! $res['ok'])
		{
			return array(
				'success'     => FALSE,
				'connected'   => FALSE,
				'unreachable' => TRUE,
				'qr_base64'   => '',
				'reason'      => $res['error'],
			);
		}

		$data = is_array($res['data']) ? $res['data'] : array();

		// Sebagian endpoint Fonnte mewajibkan parameter whatsapp saat meminta QR
		if (empty($data['url']) && $device_number !== '')
		{
			$retry_res = $this->_request(self::URL_QR, $token, array(
				'type'     => 'qr',
				'whatsapp' => $device_number,
			));
			if ($retry_res['ok'] && is_array($retry_res['data']) && ( ! empty($retry_res['data']['url']) || ! empty($retry_res['data']['reason'])))
			{
				$data = $retry_res['data'];
			}
		}

		// Sesuai dokumentasi Fonnte /qr:
		// Belum terhubung: {"status": true, "url": "<base64_png>"}
		// Sudah terhubung: {"status": false, "reason": "device already connect"}
		if ( ! empty($data['url']))
		{
			$qr_raw = trim((string)$data['url']);
			if (strpos($qr_raw, 'data:image/') !== 0 && ! preg_match('#^https?://#i', $qr_raw))
			{
				$qr_raw = 'data:image/png;base64,' . $qr_raw;
			}

			return array(
				'success'     => TRUE,
				'connected'   => FALSE,
				'unreachable' => FALSE,
				'qr_base64'   => $qr_raw,
				'reason'      => '',
			);
		}

		$raw_reason = strtolower(trim((string)($data['reason'] ?? '')));
		if (
			strpos($raw_reason, 'already connect') !== FALSE
			&& strpos($raw_reason, 'disconnect') === FALSE
			&& strpos($raw_reason, 'not connect') === FALSE
		)
		{
			$recheck = $this->check_device($token);
			if ( ! empty($recheck['connected']))
			{
				return array(
					'success'     => TRUE,
					'connected'   => TRUE,
					'unreachable' => FALSE,
					'qr_base64'   => '',
					'reason'      => 'Perangkat WhatsApp sudah terhubung.',
				);
			}
		}

		$reason_msg = 'Gagal mengambil QR Code dari Fonnte.';
		if (strpos($raw_reason, 'token') !== FALSE || strpos($raw_reason, 'unknown user') !== FALSE)
		{
			$reason_msg = 'Token Fonnte tidak valid atau kedaluwarsa.';
		}
		elseif ($raw_reason !== '')
		{
			$reason_msg = 'Fonnte: ' . strip_tags((string)$data['reason']);
		}

		return array(
			'success'     => FALSE,
			'connected'   => FALSE,
			'unreachable' => FALSE,
			'qr_base64'   => '',
			'reason'      => $reason_msg,
		);
	}

	/**
	 * Kirim pesan WhatsApp langsung via API Fonnte (POST https://api.fonnte.com/send).
	 *
	 * @param string|null $token Jika NULL, ambil dari pengaturan tersimpan
	 * @param string $target Nomor tujuan format 62xxx
	 * @param string $message Isi pesan teks
	 * @return array
	 */
	public function send_message($token, $target, $message)
	{
		if ($token === NULL)
		{
			$token = $this->get_saved_token();
		}
		$token   = trim((string)$token);
		$target  = trim((string)$target);
		$message = (string)$message;

		if ($token === '')
		{
			return array(
				'success'           => FALSE,
				'unreachable'       => FALSE,
				'temporary_failure' => FALSE,
				'permanent_failure' => FALSE,
				'message_id'        => '',
				'reason'            => 'Token Fonnte belum diisi.',
			);
		}

		if ($target === '' || $message === '')
		{
			return array(
				'success'           => FALSE,
				'unreachable'       => FALSE,
				'temporary_failure' => FALSE,
				'permanent_failure' => TRUE,
				'message_id'        => '',
				'reason'            => 'Nomor tujuan atau isi pesan tidak boleh kosong.',
			);
		}

		$res = $this->_request(self::URL_SEND, $token, array(
			'target'  => $target,
			'message' => $message,
		));

		if ( ! $res['ok'])
		{
			return array(
				'success'           => FALSE,
				'unreachable'       => TRUE,
				'temporary_failure' => TRUE,
				'permanent_failure' => FALSE,
				'message_id'        => '',
				'reason'            => $res['error'],
			);
		}

		$data = $res['data'];

		// Sesuai dokumentasi Fonnte /send:
		// Sukses: {"status": true, "process": "pending", "id": ["..."], "target": ["..."], "detail": "success! message in queue"}
		// Gagal : {"status": false, "reason": "..."}
		if ( ! empty($data['status']))
		{
			$msg_id = '';
			if (isset($data['id']) && is_array($data['id']) && isset($data['id'][0]))
			{
				$msg_id = (string)$data['id'][0];
			}
			elseif (isset($data['id']))
			{
				$msg_id = (string)$data['id'];
			}

			return array(
				'success'           => TRUE,
				'unreachable'       => FALSE,
				'temporary_failure' => FALSE,
				'permanent_failure' => FALSE,
				'message_id'        => $msg_id,
				'detail'            => (string)($data['detail'] ?? 'Pesan berhasil dikirim.'),
				'reason'            => '',
			);
		}

		$raw_reason = strtolower(trim((string)($data['reason'] ?? '')));
		$is_permanent = FALSE;
		$is_temporary = TRUE;
		$reason_msg   = 'Gagal mengirim pesan melalui Fonnte.';

		if (strpos($raw_reason, 'token') !== FALSE || strpos($raw_reason, 'unknown user') !== FALSE)
		{
			$reason_msg   = 'Token Fonnte tidak valid.';
			$is_temporary = FALSE;
		}
		elseif (strpos($raw_reason, 'disconnect') !== FALSE)
		{
			$reason_msg   = 'Perangkat WhatsApp terputus. Silakan hubungkan kembali lewat QR.';
			$is_temporary = TRUE;
		}
		elseif (strpos($raw_reason, 'not registered') !== FALSE || strpos($raw_reason, 'invalid') !== FALSE)
		{
			$reason_msg   = 'Nomor tidak terdaftar di WhatsApp atau format tujuan tidak valid.';
			$is_permanent = TRUE;
			$is_temporary = FALSE;
		}
		elseif ($raw_reason !== '')
		{
			$reason_msg = 'Fonnte: ' . (string)$data['reason'];
		}

		return array(
			'success'           => FALSE,
			'unreachable'       => FALSE,
			'temporary_failure' => $is_temporary,
			'permanent_failure' => $is_permanent,
			'message_id'        => '',
			'reason'            => $reason_msg,
		);
	}
}
