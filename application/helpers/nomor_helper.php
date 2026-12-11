<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Nomor Helper
 *
 * Normalisasi dan validasi nomor WhatsApp sesuai ATURAN_INDUK.md:
 * - Buang semua karakter selain angka.
 * - Awalan 0 menjadi 62.
 * - Awalan 8 menjadi 628.
 * - Awalan 62 dibiarkan.
 * - Nomor yang tidak cocok dengan pola 62 diikuti 8 sampai 13 angka dianggap tidak valid.
 */

if ( ! function_exists('normalisasi_nomor_wa'))
{
	/**
	 * Menormalisasi nomor telepon menjadi format 62xxx.
	 *
	 * @param string|null $nomor
	 * @return string Nomor ternormalisasi (atau string kosong jika tidak ada angka)
	 */
	function normalisasi_nomor_wa($nomor)
	{
		$digits = preg_replace('/\D+/', '', (string)$nomor);
		if ($digits === '' || $digits === NULL)
		{
			return '';
		}

		if (strpos($digits, '0') === 0)
		{
			$digits = '62' . substr($digits, 1);
		}
		elseif (strpos($digits, '8') === 0)
		{
			$digits = '62' . $digits;
		}

		return $digits;
	}
}

if ( ! function_exists('validasi_nomor_wa'))
{
	/**
	 * Memeriksa apakah nomor cocok dengan pola 62 diikuti 8 sampai 13 angka.
	 *
	 * @param string|null $nomor
	 * @param bool $normalize TRUE jika perlu dinormalisasi dulu sebelum divalidasi
	 * @return bool
	 */
	function validasi_nomor_wa($nomor, $normalize = TRUE)
	{
		$target = $normalize ? normalisasi_nomor_wa($nomor) : preg_replace('/\D+/', '', (string)$nomor);
		if ($target === '')
		{
			return FALSE;
		}

		return (preg_match('/^62[0-9]{8,13}$/', $target) === 1);
	}
}

if ( ! function_exists('parse_nomor_wa'))
{
	/**
	 * Menormalisasi sekaligus memvalidasi nomor WhatsApp.
	 *
	 * @param string|null $nomor
	 * @return string|null Nomor format 62xxx jika valid, NULL jika tidak valid
	 */
	function parse_nomor_wa($nomor)
	{
		$normalized = normalisasi_nomor_wa($nomor);
		if ( ! validasi_nomor_wa($normalized, FALSE))
		{
			return NULL;
		}

		return $normalized;
	}
}

if ( ! function_exists('samarkan_nomor_wa'))
{
	/**
	 * Menyamarkan sebagian nomor tujuan agar privasi wali murid terjaga di tampilan daftar.
	 * Contoh: 6281234567890 -> 62812****890
	 *
	 * @param string|null $nomor
	 * @return string
	 */
	function samarkan_nomor_wa($nomor)
	{
		$clean = trim((string)$nomor);
		if ($clean === '')
		{
			return '-';
		}

		$len = strlen($clean);
		if ($len <= 7)
		{
			return substr($clean, 0, 2) . '****';
		}

		return substr($clean, 0, 5) . '****' . substr($clean, -3);
	}
}

if ( ! function_exists('validasi_grup_wa_id'))
{
	/**
	 * Validasi pola ID grup WhatsApp (angka dan tanda hubung diakhiri @g.us).
	 * Contoh valid: 120363025849281726@g.us atau 628123456789-1612345678@g.us
	 *
	 * @param string|null $grup_id
	 * @return bool
	 */
	function validasi_grup_wa_id($grup_id)
	{
		$val = trim((string)$grup_id);
		if ($val === '')
		{
			return FALSE;
		}

		return (preg_match('/^[0-9]+(?:-[0-9]+)*@g\.us$/', $val) === 1);
	}
}

