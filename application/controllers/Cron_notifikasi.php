<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cron_notifikasi (Pemroses Antrean WhatsApp via CLI)
 *
 * Hanya dapat dijalankan melalui command line (CLI) untuk cron job server:
 *   php index.php cron_notifikasi
 *
 * Sesuai ATURAN_INDUK.md Bagian 11.
 */
#[\AllowDynamicProperties]
class Cron_notifikasi extends CI_Controller {

	public function __construct()
	{
		parent::__construct();

		if ( ! is_cli())
		{
			show_error('Akses ditolak: Perintah cron notifikasi hanya dapat dijalankan melalui command line (CLI).', 403, '403 Forbidden');
			exit;
		}

		$this->load->database();
		$this->load->library('notifikasi_lib');
	}

	/**
	 * Jalankan satu siklus pemrosesan antrean notifikasi WA (maksimal 3 pesan)
	 */
	public function index()
	{
		$res = $this->notifikasi_lib->proses();

		if ( ! empty($res['locked']))
		{
			echo "SKIP: " . $res['stopped'] . "\n";
			return;
		}

		if ( ! empty($res['stopped']) && (int)$res['processed'] === 0)
		{
			echo "INFO: " . $res['stopped'] . "\n";
			return;
		}

		echo sprintf(
			"OK: Diproses=%d, Terkirim=%d, CobaUlang=%d, Gagal=%d\n",
			(int)$res['processed'],
			(int)$res['sent'],
			(int)$res['retried'],
			(int)$res['failed']
		);
	}
}
