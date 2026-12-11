<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Cron_notifikasi (Pembuat Rekap Guru & Pemroses Antrean WhatsApp via CLI)
 *
 * Hanya dapat dijalankan melalui command line (CLI) untuk cron job server (setiap menit):
 *   php index.php cron_notifikasi
 *
 * Menjalankan dua langkah berurutan:
 * 1. Membuat antrean rekap kehadiran guru (pagi/sore) yang sudah jatuh tempo.
 * 2. Memproses antrean pengiriman notifikasi WhatsApp (siswa dan rekap guru).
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
	 * Jalankan satu siklus cron: buat rekap jatuh tempo lalu proses antrean notifikasi WA.
	 */
	public function index()
	{
		$rekap_res = $this->notifikasi_lib->buat_rekap_jatuh_tempo();
		$res       = $this->notifikasi_lib->proses();

		$rekap_info = sprintf(
			'RekapPagi=%d, RekapSore=%d',
			(int)$rekap_res['created_pagi'],
			(int)$rekap_res['created_sore']
		);

		if ( ! empty($res['locked']))
		{
			echo "SKIP ({$rekap_info}): " . $res['stopped'] . "\n";
			return;
		}

		if ( ! empty($res['stopped']) && (int)$res['processed'] === 0)
		{
			echo "INFO ({$rekap_info}): " . $res['stopped'] . "\n";
			return;
		}

		echo sprintf(
			"OK (%s): Diproses=%d, Terkirim=%d, CobaUlang=%d, Gagal=%d\n",
			$rekap_info,
			(int)$res['processed'],
			(int)$res['sent'],
			(int)$res['retried'],
			(int)$res['failed']
		);
	}
}
