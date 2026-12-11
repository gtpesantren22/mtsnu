<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Qr_lib
 *
 * Pustaka mandiri PHP untuk menghasilkan kode QR dalam format gambar PNG
 * berukuran presisi 400 x 400 px dengan margin putih yang cukup dan
 * tingkat koreksi kesalahan menengah (Error Correction Level M).
 * Berjalan pada lingkungan shared hosting standar tanpa dependensi CDN.
 * Sesuai ATURAN_INDUK.md Bagian 11 & petunjuk tahap ini.
 */
#[\AllowDynamicProperties]
class Qr_lib {

	protected $CI;

	public function __construct()
	{
		if (function_exists('get_instance'))
		{
			$this->CI = get_instance();
		}

		// Muat pustaka PHP QR Code lokal dari application/third_party/phpqrcode
		if ( ! class_exists('QRcode', FALSE))
		{
			require_once APPPATH . 'third_party/phpqrcode/qrlib.php';
		}
	}

	/**
	 * Hasilkan gambar QR Code dalam format binary PNG (presisi 400 x 400 px)
	 *
	 * @param string $data Teks atau qr_id yang akan dikodekan
	 * @param int $target_size Ukuran kanvas akhir (default: 400 px)
	 * @return string|false Binary string PNG atau FALSE jika gagal
	 */
	public function generate_png_binary($data, $target_size = 400)
	{
		$data = trim((string)$data);
		if ($data === '')
		{
			return FALSE;
		}

		// 1. Buat berkas sementara di storage/logs atau direktori temp sistem
		$temp_dir = FCPATH . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
		if ( ! is_dir($temp_dir) || ! is_writable($temp_dir))
		{
			$temp_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
		}
		$temp_file = $temp_dir . 'qr_tmp_' . bin2hex(random_bytes(8)) . '.png';

		// 2. Hasilkan QR dengan Level M, ukuran modul 8, margin frame 4
		QRcode::png($data, $temp_file, QR_ECLEVEL_M, 8, 4);

		if ( ! file_exists($temp_file))
		{
			return FALSE;
		}

		// 3. Baca dan sesuaikan ke ukuran kanvas 400 x 400 px dengan GD
		$raw_img = @imagecreatefrompng($temp_file);
		@unlink($temp_file);

		if ( ! $raw_img)
		{
			return FALSE;
		}

		$raw_w = imagesx($raw_img);
		$raw_h = imagesy($raw_img);

		$final_img = imagecreatetruecolor($target_size, $target_size);
		$white = imagecolorallocate($final_img, 255, 255, 255);
		imagefilledrectangle($final_img, 0, 0, $target_size, $target_size, $white);

		// Resample dengan presisi tinggi dan warna tajam
		imagecopyresampled($final_img, $raw_img, 0, 0, 0, 0, $target_size, $target_size, $raw_w, $raw_h);

		// 4. Tangkap output ke buffer memory
		ob_start();
		imagepng($final_img, NULL, 9);
		$png_data = ob_get_clean();

		imagedestroy($raw_img);
		imagedestroy($final_img);

		return $png_data;
	}

	/**
	 * Simpan gambar QR Code (400 x 400 px) ke sebuah berkas file di server
	 *
	 * @param string $data
	 * @param string $file_path Lokasi penyimpanan berkas PNG
	 * @param int $target_size
	 * @return bool
	 */
	public function save_png_file($data, $file_path, $target_size = 400)
	{
		$png_binary = $this->generate_png_binary($data, $target_size);
		if ($png_binary === FALSE)
		{
			return FALSE;
		}

		return (bool)@file_put_contents($file_path, $png_binary);
	}

	/**
	 * Langsung kirimkan stream unduhan PNG ke browser pengguna
	 *
	 * @param string $data
	 * @param string $download_filename Nama berkas untuk unduhan
	 * @param int $target_size
	 * @return void
	 */
	public function download_png($data, $download_filename = 'qr.png', $target_size = 400)
	{
		$png_binary = $this->generate_png_binary($data, $target_size);
		if ($png_binary === FALSE)
		{
			show_error('Gagal menghasilkan gambar QR code.', 500);
			return;
		}

		$this->CI->load->helper('download');
		force_download($download_filename, $png_binary, TRUE);
	}
}
