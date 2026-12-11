<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rekap_lib
 *
 * Menyusun teks rekap kehadiran guru (pagi dan sore) untuk dikirim ke grup WhatsApp
 * sesuai format tetap di ATURAN_INDUK.md Bagian 11.
 *
 * Ketentuan:
 * - Sumber data: seluruh guru & kepala sekolah aktif (is_active = 1) + absensi_guru tanggal tsb.
 * - Status: Hadir, Terlambat, Izin, Sakit, Dinas; tanpa data = Belum absen (pagi) / Tanpa keterangan (sore).
 * - Tidak pernah memakai kata Alpa, tidak memakai emoji atau tautan.
 * - Jam ditulis HH.MM; jam pulang belum tercatat ditulis "pulang belum tercatat".
 * - Nama diurutkan abjad di tiap kelompok; kelompok kosong tidak ditampilkan.
 * - Ringkasan rekap sore hanya memuat status yang jumlahnya > 0.
 * - Jika teks > ~3500 karakter, dipecah di batas kelompok atau baris dengan keterangan Bagian x dari y.
 */
#[\AllowDynamicProperties]
class Rekap_lib {

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('notifikasi_wa_model');
		$this->CI->load->model('pengaturan_model');
		$this->CI->load->helper('tanggal');
	}

	/**
	 * Susun pesan rekap dengan mengambil data guru aktif dan absensi dari database.
	 *
	 * @param string $jenis 'rekap_pagi' | 'rekap_sore' (atau 'pagi' | 'sore')
	 * @param string|null $tanggal Format YYYY-MM-DD (default hari ini)
	 * @param string|null $jam_per Jam patokan HH.MM untuk rekap pagi (default jam server saat ini)
	 * @param int $max_chars Batas karakter per bagian (default 3500)
	 * @return array Array string bagian pesan
	 */
	public function buat_pesan_rekap($jenis, $tanggal = NULL, $jam_per = NULL, $max_chars = 3500)
	{
		if ($tanggal === NULL || $tanggal === '')
		{
			$tanggal = date('Y-m-d');
		}

		$nama_lembaga = trim((string)$this->CI->pengaturan_model->get('nama_lembaga', 'MTs Nahdlatul Ulama'));
		$daftar_guru  = $this->CI->notifikasi_wa_model->get_active_guru_for_rekap();
		$absensi_rows = $this->CI->notifikasi_wa_model->get_absensi_guru_by_tanggal($tanggal);

		$absensi_map = array();
		foreach ($absensi_rows as $row)
		{
			$absensi_map[(int)$row->guru_id] = $row;
		}

		return $this->susun_teks_rekap($jenis, $tanggal, $nama_lembaga, $daftar_guru, $absensi_map, $jam_per, $max_chars);
	}

	/**
	 * Fungsi murni penyusun teks rekap pagi dan rekap sore untuk satu tanggal.
	 * Dapat dipanggil langsung pada pengujian unit tanpa ketergantungan query DB.
	 *
	 * @param string $jenis 'rekap_pagi' | 'rekap_sore' | 'pagi' | 'sore'
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param string $nama_lembaga
	 * @param array $daftar_guru Array objek guru (id, nama)
	 * @param array $absensi_map Map [guru_id => object(jam_datang, jam_pulang, status)]
	 * @param string|null $jam_per Format HH.MM (opsional untuk rekap pagi)
	 * @param int $max_chars Batas maksimal karakter per bagian (default 3500)
	 * @return array Array string pesan (1 bagian atau lebih jika > $max_chars)
	 */
	public function susun_teks_rekap($jenis, $tanggal, $nama_lembaga, $daftar_guru, $absensi_map, $jam_per = NULL, $max_chars = 3500)
	{
		$is_pagi = ($jenis === 'rekap_pagi' || $jenis === 'pagi');
		$jam_per = ($jam_per !== NULL && $jam_per !== '') ? $this->_format_jam($jam_per) : date('H.i');
		$max_chars = max(500, (int)$max_chars);

		// Kelompokkan seluruh guru & kepala sekolah aktif
		$groups = array(
			'hadir'     => array(),
			'terlambat' => array(),
			'izin_dll'  => array(),
			'kosong'    => array(),
		);
		$counts = array(
			'hadir'     => 0,
			'terlambat' => 0,
			'izin'      => 0,
			'sakit'     => 0,
			'dinas'     => 0,
			'kosong'    => 0,
		);

		foreach ($daftar_guru as $g)
		{
			$gid  = (int)$g->id;
			$nama = trim((string)$g->nama);
			$abs  = isset($absensi_map[$gid]) ? $absensi_map[$gid] : NULL;

			if ( ! $abs)
			{
				$groups['kosong'][] = array('nama' => $nama);
				$counts['kosong']++;
				continue;
			}

			$st = strtolower(trim((string)$abs->status));
			if ($st === 'hadir')
			{
				$groups['hadir'][] = array(
					'nama'       => $nama,
					'jam_datang' => $this->_format_jam($abs->jam_datang),
					'jam_pulang' => $this->_format_jam($abs->jam_pulang),
				);
				$counts['hadir']++;
			}
			elseif ($st === 'terlambat')
			{
				$groups['terlambat'][] = array(
					'nama'       => $nama,
					'jam_datang' => $this->_format_jam($abs->jam_datang),
					'jam_pulang' => $this->_format_jam($abs->jam_pulang),
				);
				$counts['terlambat']++;
			}
			elseif (in_array($st, array('izin', 'sakit', 'dinas'), TRUE))
			{
				$groups['izin_dll'][] = array(
					'nama'   => $nama,
					'status' => ucfirst($st),
				);
				$counts[$st]++;
			}
			else
			{
				$groups['kosong'][] = array('nama' => $nama);
				$counts['kosong']++;
			}
		}

		// Urutkan nama berdasarkan abjad pada tiap kelompok
		$sort_fn = function($a, $b) {
			return strcasecmp($a['nama'], $b['nama']);
		};
		foreach ($groups as &$list)
		{
			usort($list, $sort_fn);
		}
		unset($list);

		$total_guru = count($daftar_guru);
		$tgl_indo   = format_tanggal_indo($tanggal, TRUE);

		// Susun Header
		$header_lines = array(
			'*REKAP KEHADIRAN GURU*',
			$nama_lembaga,
		);

		if ($is_pagi)
		{
			$header_lines[] = "{$tgl_indo} (per pukul {$jam_per} WIB)";
		}
		else
		{
			$header_lines[] = $tgl_indo;

			// Ringkasan satu baris rekap sore: hanya memuat status dengan jumlah > 0
			$summary_parts = array();
			if ($counts['hadir'] > 0)     $summary_parts[] = 'Hadir ' . $counts['hadir'];
			if ($counts['terlambat'] > 0) $summary_parts[] = 'Terlambat ' . $counts['terlambat'];
			if ($counts['izin'] > 0)      $summary_parts[] = 'Izin ' . $counts['izin'];
			if ($counts['sakit'] > 0)     $summary_parts[] = 'Sakit ' . $counts['sakit'];
			if ($counts['dinas'] > 0)     $summary_parts[] = 'Dinas ' . $counts['dinas'];
			if ($counts['kosong'] > 0)    $summary_parts[] = 'Tanpa keterangan ' . $counts['kosong'];
			$summary_parts[] = 'Total ' . $total_guru;

			$header_lines[] = '';
			$header_lines[] = implode(' | ', $summary_parts);
		}
		$header_base = implode("\n", $header_lines);

		// Susun Blok Kelompok (abaikan kelompok yang kosong)
		$sections = array();

		if ( ! empty($groups['hadir']))
		{
			$lines = array($is_pagi ? '*Hadir (' . count($groups['hadir']) . ')*' : '*Hadir*');
			foreach ($groups['hadir'] as $idx => $item)
			{
				$no = $idx + 1;
				if ($is_pagi)
				{
					$lines[] = "{$no}. {$item['nama']} - {$item['jam_datang']}";
				}
				else
				{
					$pulang = ($item['jam_pulang'] !== '') ? "pulang {$item['jam_pulang']}" : 'pulang belum tercatat';
					$lines[] = "{$no}. {$item['nama']} - masuk {$item['jam_datang']}, {$pulang}";
				}
			}
			$sections[] = array('heading' => $lines[0], 'lines' => $lines);
		}

		if ( ! empty($groups['terlambat']))
		{
			$lines = array($is_pagi ? '*Terlambat (' . count($groups['terlambat']) . ')*' : '*Terlambat*');
			foreach ($groups['terlambat'] as $idx => $item)
			{
				$no = $idx + 1;
				if ($is_pagi)
				{
					$lines[] = "{$no}. {$item['nama']} - {$item['jam_datang']}";
				}
				else
				{
					$pulang = ($item['jam_pulang'] !== '') ? "pulang {$item['jam_pulang']}" : 'pulang belum tercatat';
					$lines[] = "{$no}. {$item['nama']} - masuk {$item['jam_datang']}, {$pulang}";
				}
			}
			$sections[] = array('heading' => $lines[0], 'lines' => $lines);
		}

		if ( ! empty($groups['izin_dll']))
		{
			$lines = array($is_pagi ? '*Izin / Sakit / Dinas (' . count($groups['izin_dll']) . ')*' : '*Izin / Sakit / Dinas*');
			foreach ($groups['izin_dll'] as $idx => $item)
			{
				$no = $idx + 1;
				$lines[] = "{$no}. {$item['nama']} - {$item['status']}";
			}
			$sections[] = array('heading' => $lines[0], 'lines' => $lines);
		}

		if ( ! empty($groups['kosong']))
		{
			$label_kosong = $is_pagi
				? '*Belum absen (' . count($groups['kosong']) . ')*'
				: '*Tanpa keterangan*';
			$lines = array($label_kosong);
			foreach ($groups['kosong'] as $idx => $item)
			{
				$no = $idx + 1;
				$lines[] = "{$no}. {$item['nama']}";
			}
			$sections[] = array('heading' => $lines[0], 'lines' => $lines);
		}

		$footer = $is_pagi ? "Total: {$total_guru} guru" : '';

		// Gabungkan utuh terlebih dahulu
		$full_blocks = array($header_base);
		foreach ($sections as $sec)
		{
			$full_blocks[] = implode("\n", $sec['lines']);
		}
		if ($footer !== '')
		{
			$full_blocks[] = $footer;
		}

		$full_text = implode("\n\n", $full_blocks);
		if ($this->_strlen($full_text) <= $max_chars)
		{
			return array($full_text);
		}

		// Pecah di batas kelompok atau baris jika melebihi ~$max_chars
		return $this->_split_into_parts($header_base, $sections, $footer, $max_chars);
	}

	/**
	 * Pecah teks rekap menjadi beberapa bagian dengan menjaga keutuhan kelompok/baris
	 * dan menyisipkan keterangan "Bagian x dari y".
	 */
	private function _split_into_parts($header_base, $sections, $footer, $max_chars)
	{
		$bagian_placeholder = 'Bagian 99 dari 99';
		$header_with_tag    = $header_base . "\n" . $bagian_placeholder;

		$parts        = array();
		$current_body = '';

		$flush_part = function() use (&$parts, &$current_body, $header_with_tag) {
			if ($current_body !== '')
			{
				$parts[]      = $header_with_tag . "\n\n" . $current_body;
				$current_body = '';
			}
		};

		foreach ($sections as $sec)
		{
			$sec_text  = implode("\n", $sec['lines']);
			$candidate = ($current_body === '') ? $sec_text : ($current_body . "\n\n" . $sec_text);

			if ($this->_strlen($header_with_tag . "\n\n" . $candidate) <= $max_chars)
			{
				$current_body = $candidate;
				continue;
			}

			// Jika bagian saat ini sudah terisi, tutup dulu agar pemecahan di batas kelompok
			if ($current_body !== '')
			{
				$flush_part();
				if ($this->_strlen($header_with_tag . "\n\n" . $sec_text) <= $max_chars)
				{
					$current_body = $sec_text;
					continue;
				}
			}

			// Satu kelompok sendiri melebihi batas: pecah per baris
			$heading = $sec['lines'][0];
			$items   = array_slice($sec['lines'], 1);
			$chunk   = $heading;

			foreach ($items as $line)
			{
				$test_chunk = $chunk . "\n" . $line;
				if ($this->_strlen($header_with_tag . "\n\n" . $test_chunk) <= $max_chars)
				{
					$chunk = $test_chunk;
				}
				else
				{
					if ($chunk !== $heading)
					{
						$current_body = $chunk;
						$flush_part();
						$chunk = $heading . ' (lanjutan)' . "\n" . $line;
					}
					else
					{
						// Baris tunggal sangat panjang
						$current_body = $test_chunk;
						$flush_part();
						$chunk = $heading . ' (lanjutan)';
					}
				}
			}

			if ($chunk !== '' && $chunk !== ($heading . ' (lanjutan)'))
			{
				$current_body = $chunk;
			}
		}

		// Tambahkan footer jika ada (Total: N guru untuk rekap pagi)
		if ($footer !== '')
		{
			$candidate = ($current_body === '') ? $footer : ($current_body . "\n\n" . $footer);
			if ($this->_strlen($header_with_tag . "\n\n" . $candidate) <= $max_chars)
			{
				$current_body = $candidate;
			}
			else
			{
				$flush_part();
				$current_body = $footer;
			}
		}

		$flush_part();

		$total_parts = count($parts);
		if ($total_parts === 0)
		{
			return array($header_base);
		}

		$final_parts = array();
		foreach ($parts as $idx => $p_text)
		{
			$tag           = 'Bagian ' . ($idx + 1) . ' dari ' . $total_parts;
			$final_parts[] = str_replace($bagian_placeholder, $tag, $p_text);
		}

		return $final_parts;
	}

	/**
	 * Format TIME database (HH:MM:SS atau HH:MM) menjadi HH.MM
	 */
	private function _format_jam($time_str)
	{
		$clean = trim((string)$time_str);
		if ($clean === '')
		{
			return '';
		}

		if (preg_match('/^(\d{2})[:.](\d{2})/', $clean, $m))
		{
			return $m[1] . '.' . $m[2];
		}

		return $clean;
	}

	/**
	 * Hitung panjang karakter multibyte secara aman.
	 */
	private function _strlen($str)
	{
		return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
	}
}
