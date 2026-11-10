<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cron_backup (Backup Otomatis Terjadwal)
 *
 * Dapat dipanggil melalui:
 * 1. CLI: php index.php cron_backup
 * 2. HTTP URL ber-token acak: GET /cron/backup?token=...
 *
 * Sesuai Bagian 9 ATURAN_INDUK.md & Tahap 16:
 * - Membuat backup otomatis berkala ke storage/backup dengan nama bertanggal.
 * - Menyimpan 14 backup otomatis terakhir dan menghapus yang lebih lama.
 * - Mencatat hasil eksekusi cron di Activity_log.
 */
#[\AllowDynamicProperties]
class Cron_backup extends CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->load->library('activity_log');
		$this->load->library('backup_lib');
	}

	/**
	 * Jalankan proses backup otomatis terjadwal (CLI atau URL bertoken)
	 */
	public function index()
	{
		$is_cli = is_cli();

		if ( ! $is_cli)
		{
			$token = trim((string)($this->input->get('token', TRUE) ?? ''));
			if ($token === '')
			{
				$header_token = $this->input->get_request_header('X-Cron-Token', TRUE);
				$token        = trim((string)($header_token ?? ''));
			}

			if ( ! $this->backup_lib->verify_cron_token($token))
			{
				log_message('warning', 'Cron_backup: Percobaan akses endpoint cron HTTP dengan token tidak valid dari IP ' . $this->input->ip_address());
				$this->_send_json(403, array(
					'status'  => 'error',
					'message' => 'Akses ditolak: token cron tidak valid.',
				));
				return;
			}
		}

		$keep_limit = $this->backup_lib->get_default_retention(); // 14 backup otomatis terakhir
		$res        = $this->backup_lib->create_backup('auto', $keep_limit);

		if ( ! empty($res['success']))
		{
			$pruned_list  = ! empty($res['pruned']) ? $res['pruned'] : array();
			$pruned_count = count($pruned_list);
			$sumber       = $is_cli ? 'CLI' : 'URL Cron';
			$metode       = ($res['method'] === 'mysqldump') ? 'mysqldump' : 'ekspor PHP';

			$this->activity_log->log(
				'backup',
				'backup',
				"Backup otomatis ({$sumber}) berhasil: {$res['file_name']} ({$res['size_formatted']}, metode {$metode}). Retensi maksimal {$keep_limit} backup otomatis ({$pruned_count} file lama dihapus).",
				NULL,
				NULL
			);

			if ($is_cli)
			{
				echo "OK: Backup otomatis berhasil dibuat: {$res['file_name']} ({$res['size_formatted']}, metode: {$metode}).\n";
				if ($pruned_count > 0)
				{
					echo "Retensi: {$pruned_count} berkas backup otomatis lama dihapus (maks {$keep_limit} tersimpan).\n";
				}
				return;
			}

			$this->_send_json(200, array(
				'status'         => 'success',
				'message'        => 'Backup otomatis berhasil dibuat.',
				'file_name'      => $res['file_name'],
				'size'           => $res['size'],
				'size_formatted' => $res['size_formatted'],
				'method'         => $res['method'],
				'retention_max'  => $keep_limit,
				'pruned_count'   => $pruned_count,
				'pruned_files'   => $pruned_list,
				'timestamp'      => date('Y-m-d H:i:s') . ' WIB',
			));
			return;
		}

		$err_msg = ! empty($res['error']) ? $res['error'] : 'Gagal membuat backup otomatis.';
		$sumber  = $is_cli ? 'CLI' : 'URL Cron';

		$this->activity_log->log(
			'backup',
			'backup',
			"Backup otomatis ({$sumber}) gagal: {$err_msg}",
			NULL,
			NULL
		);

		if ($is_cli)
		{
			fwrite(STDERR, "ERROR: {$err_msg}\n");
			exit(1);
		}

		$public_err = (ENVIRONMENT === 'production')
			? 'Gagal membuat backup otomatis. Periksa log aplikasi di server.'
			: $err_msg;

		$this->_send_json(500, array(
			'status'  => 'error',
			'message' => $public_err,
		));
	}

	/**
	 * Kirim respons JSON tanpa cache
	 *
	 * @param int $status_code
	 * @param array $payload
	 * @return void
	 */
	protected function _send_json($status_code, $payload)
	{
		$this->output
			->set_status_header((int)$status_code)
			->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
			->set_header('Pragma: no-cache')
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
	}
}

