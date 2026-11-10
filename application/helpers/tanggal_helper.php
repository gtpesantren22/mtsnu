<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tanggal Helper
 *
 * Format tanggal dalam Bahasa Indonesia sesuai Bagian 13 ATURAN_INDUK.md:
 * "Format tanggal di layar: hari, tanggal bulan tahun dalam Bahasa Indonesia."
 */

if ( ! function_exists('nama_hari'))
{
	/**
	 * Konversi nomor hari (1-7 atau format w php 0-6) ke nama hari Indonesia
	 * 1 = Senin ... 7 = Minggu
	 *
	 * @param int $day_num
	 * @return string
	 */
	function nama_hari($day_num)
	{
		$hari = array(
			1 => 'Senin',
			2 => 'Selasa',
			3 => 'Rabu',
			4 => 'Kamis',
			5 => 'Jumat',
			6 => 'Sabtu',
			7 => 'Minggu',
		);

		return isset($hari[(int)$day_num]) ? $hari[(int)$day_num] : '';
	}
}

if ( ! function_exists('nama_bulan'))
{
	/**
	 * Konversi nomor bulan (1-12) ke nama bulan Indonesia
	 *
	 * @param int $month_num
	 * @return string
	 */
	function nama_bulan($month_num)
	{
		$bulan = array(
			1  => 'Januari',
			2  => 'Februari',
			3  => 'Maret',
			4  => 'April',
			5  => 'Mei',
			6  => 'Juni',
			7  => 'Juli',
			8  => 'Agustus',
			9  => 'September',
			10 => 'Oktober',
			11 => 'November',
			12 => 'Desember',
		);

		return isset($bulan[(int)$month_num]) ? $bulan[(int)$month_num] : '';
	}
}

if ( ! function_exists('format_tanggal_indo'))
{
	/**
	 * Format tanggal YYYY-MM-DD menjadi format teks Indonesia
	 * Contoh: 2026-07-15 -> Rabu, 15 Juli 2026 (atau 15 Juli 2026 jika $with_day = FALSE)
	 *
	 * @param string $date_str Format Y-m-d atau Y-m-d H:i:s
	 * @param bool $with_day Tampilkan nama hari
	 * @return string
	 */
	function format_tanggal_indo($date_str, $with_day = TRUE)
	{
		if (empty($date_str) || $date_str === '0000-00-00' || $date_str === '0000-00-00 00:00:00')
		{
			return '-';
		}

		$timestamp = strtotime($date_str);
		if ( ! $timestamp)
		{
			return '-';
		}

		$tgl   = date('j', $timestamp);
		$bln   = nama_bulan((int)date('n', $timestamp));
		$thn   = date('Y', $timestamp);
		$hasil = "{$tgl} {$bln} {$thn}";

		if ($with_day)
		{
			$day_num = (int)date('N', $timestamp); // 1 = Senin .. 7 = Minggu
			$hari    = nama_hari($day_num);
			$hasil   = "{$hari}, {$hasil}";
		}

		return $hasil;
	}
}

if ( ! function_exists('tanggal_indonesia'))
{
	/**
	 * Alias untuk format_tanggal_indo
	 *
	 * @param string $date_str
	 * @param bool $with_day
	 * @return string
	 */
	function tanggal_indonesia($date_str, $with_day = TRUE)
	{
		return format_tanggal_indo($date_str, $with_day);
	}
}

if ( ! function_exists('format_rentang_tanggal'))
{
	/**
	 * Format rentang dua tanggal (mulai - selesai)
	 * Contoh: 15 Juli 2026 s.d. 20 Desember 2026
	 *
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @return string
	 */
	function format_rentang_tanggal($tgl_mulai, $tgl_selesai)
	{
		$mulai = format_tanggal_indo($tgl_mulai, FALSE);
		$selesai = format_tanggal_indo($tgl_selesai, FALSE);

		if ($mulai === '-' && $selesai === '-')
		{
			return '-';
		}

		return "{$mulai} s.d. {$selesai}";
	}
}

if ( ! function_exists('daftar_hari'))
{
	/**
	 * Kembalikan array daftar hari lengkap 1 (Senin) s.d. 7 (Minggu)
	 *
	 * @return array
	 */
	function daftar_hari()
	{
		return array(
			1 => 'Senin',
			2 => 'Selasa',
			3 => 'Rabu',
			4 => 'Kamis',
			5 => 'Jumat',
			6 => 'Sabtu',
			7 => 'Minggu',
		);
	}
}

