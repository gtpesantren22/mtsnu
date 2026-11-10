<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Absensi_lib
 *
 * Library untuk logika bisnis kehadiran dan verifikasi kalender kerja.
 * Sesuai Bagian 6 & 11 ATURAN_INDUK.md dan DATABASE.md:
 * - Cek hari: apakah tanggal tertentu merupakan hari kerja, hari libur, atau hari non-kerja (hari biasa di luar hari kerja).
 * - Tombol absen nonaktif dan jadwal tidak tampil pada hari libur / non-kerja.
 * - Alpa dihitung saat rekap hanya pada hari kerja resmi.
 */
#[\AllowDynamicProperties]
class Absensi_lib {

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('pengaturan_model');
		$this->CI->load->model('hari_libur_model');
		$this->CI->load->helper('tanggal');
	}

	/**
	 * Periksa status hari pada tanggal tertentu
	 *
	 * @param string|null $tanggal Format YYYY-MM-DD (default hari ini)
	 * @return array Detail status hari
	 */
	public function cek_hari($tanggal = NULL)
	{
		if ($tanggal === NULL)
		{
			$tanggal = date('Y-m-d');
		}

		$timestamp = strtotime($tanggal);
		// 1 = Senin, 2 = Selasa, ..., 7 = Minggu
		$hari_ke   = (int)date('N', $timestamp);
		$nama_hari = nama_hari($hari_ke);

		// 1. Ambil konfigurasi hari kerja dari pengaturan (misal: "1,2,3,4,5,6")
		$hari_kerja_cfg = $this->CI->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');
		$hari_kerja_arr = array_filter(explode(',', (string)$hari_kerja_cfg), 'is_numeric');
		$hari_kerja_arr = array_map('intval', $hari_kerja_arr);

		// A. Periksa apakah hari ini termasuk dalam konfigurasi hari kerja
		if ( ! in_array($hari_ke, $hari_kerja_arr, TRUE))
		{
			return array(
				'tanggal'       => $tanggal,
				'hari_ke'       => $hari_ke,
				'nama_hari'     => $nama_hari,
				'is_hari_kerja' => FALSE,
				'is_libur'      => FALSE,
				'status'        => 'non_kerja', // Hari non-kerja (misal: Minggu)
				'keterangan'    => 'Bukan hari kerja (' . $nama_hari . ')',
				'detail_libur'  => NULL,
			);
		}

		// B. Periksa apakah tanggal ini jatuh pada hari libur di tabel hari_libur
		$libur = $this->CI->hari_libur_model->get_libur_tanggal($tanggal);
		if ($libur)
		{
			return array(
				'tanggal'       => $tanggal,
				'hari_ke'       => $hari_ke,
				'nama_hari'     => $nama_hari,
				'is_hari_kerja' => FALSE,
				'is_libur'      => TRUE,
				'status'        => 'libur', // Hari libur khusus / nasional
				'keterangan'    => 'Hari Libur: ' . $libur->keterangan,
				'detail_libur'  => $libur,
			);
		}

		// C. Hari kerja aktif normal
		return array(
			'tanggal'       => $tanggal,
			'hari_ke'       => $hari_ke,
			'nama_hari'     => $nama_hari,
			'is_hari_kerja' => TRUE,
			'is_libur'      => FALSE,
			'status'        => 'kerja', // Hari kerja normal
			'keterangan'    => 'Hari kerja normal',
			'detail_libur'  => NULL,
		);
	}

	/**
	 * Apakah tanggal ini merupakan hari kerja aktif (bukan libur & sesuai jadwal kerja)
	 *
	 * @param string|null $tanggal
	 * @return bool
	 */
	public function is_hari_kerja($tanggal = NULL)
	{
		$res = $this->cek_hari($tanggal);
		return $res['is_hari_kerja'];
	}

	/**
	 * Apakah tanggal ini merupakan hari libur kalender khusus
	 *
	 * @param string|null $tanggal
	 * @return bool
	 */
	public function is_hari_libur($tanggal = NULL)
	{
		$res = $this->cek_hari($tanggal);
		return $res['is_libur'];
	}

	/**
	 * Dapatkan keterangan ringkas status hari
	 *
	 * @param string|null $tanggal
	 * @return string
	 */
	public function get_keterangan_hari($tanggal = NULL)
	{
		$res = $this->cek_hari($tanggal);
		return $res['keterangan'];
	}
}

