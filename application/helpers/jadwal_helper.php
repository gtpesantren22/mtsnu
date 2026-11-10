<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Jadwal Helper: Pengelompokan Jam Pelajaran Menjadi Sesi
 *
 * Satu sumber logika untuk mengelompokkan baris jadwal/jurnal per jam
 * menjadi daftar sesi (jam berurutan dengan guru, kelas, mapel, dan hari/tanggal yang sama).
 * Sesuai ATURAN_INDUK.md Bagian 11 (Tampilan per sesi).
 */

if ( ! function_exists('format_rentang_jam'))
{
	/**
	 * Format label rentang jam pelajaran.
	 * Satu jam ditulis "Jam 4", lebih dari satu ditulis "Jam 1-3".
	 *
	 * @param int $jam_mulai
	 * @param int|null $jam_selesai
	 * @return string
	 */
	function format_rentang_jam($jam_mulai, $jam_selesai = NULL)
	{
		$mulai   = (int)$jam_mulai;
		$selesai = ($jam_selesai !== NULL) ? (int)$jam_selesai : $mulai;

		if ($selesai <= $mulai)
		{
			return 'Jam ' . $mulai;
		}

		return 'Jam ' . $mulai . '-' . $selesai;
	}
}

if ( ! function_exists('kelompokkan_sesi'))
{
	/**
	 * Mengubah daftar baris per jam (jadwal atau jurnal) menjadi daftar sesi.
	 *
	 * Definisi sesi:
	 * - Baris berurutan dengan guru, kelas, mapel, dan hari yang sama
	 *   (pada jurnal ditambah tanggal yang sama, serta status pengganti/guru_asli_id yang sama).
	 * - Hanya jam yang berurutan (jam_ke === prev_jam + 1) yang digabung.
	 *
	 * @param array $rows Daftar objek baris per jam
	 * @param array $options ['mode' => 'jadwal'|'jurnal']
	 * @return array Daftar objek sesi
	 */
	function kelompokkan_sesi($rows, $options = array())
	{
		if (empty($rows) || ! is_array($rows))
		{
			return array();
		}

		$mode = isset($options['mode']) ? $options['mode'] : 'jadwal';

		// 1. Kelompokkan baris ke dalam ember berdasarkan kunci identitas sesi
		$buckets = array();
		foreach ($rows as $row)
		{
			if ( ! is_object($row))
			{
				continue;
			}

			$guru_id      = isset($row->guru_id) ? (int)$row->guru_id : (isset($row->guru_jadwal_id) ? (int)$row->guru_jadwal_id : 0);
			$kelas_id     = isset($row->kelas_id) ? (int)$row->kelas_id : 0;
			$mapel_id     = isset($row->mapel_id) ? (int)$row->mapel_id : 0;
			$tanggal      = ($mode === 'jurnal' && isset($row->tanggal)) ? (string)$row->tanggal : '';
			$hari         = isset($row->hari) ? (int)$row->hari : ($tanggal !== '' ? (int)date('N', strtotime($tanggal)) : 0);
			$guru_asli_id = ! empty($row->guru_asli_id) ? (int)$row->guru_asli_id : 0;
			$is_pengganti = ( ! empty($row->is_pengganti) || $guru_asli_id > 0) ? 1 : 0;

			$bucket_key = ($mode === 'jurnal' ? $tanggal . '|' : '')
				. $hari . '|'
				. $guru_id . '|'
				. $kelas_id . '|'
				. $mapel_id . '|'
				. $is_pengganti . '|'
				. $guru_asli_id;

			if ( ! isset($buckets[$bucket_key]))
			{
				$buckets[$bucket_key] = array();
			}

			$buckets[$bucket_key][] = $row;
		}

		// 2. Urutkan tiap ember berdasarkan jam_ke menaik dan pecah bila ada jeda jam
		$sessions = array();
		foreach ($buckets as $bucket_rows)
		{
			usort($bucket_rows, function($a, $b) {
				$cmp = (int)$a->jam_ke - (int)$b->jam_ke;
				if ($cmp !== 0)
				{
					return $cmp;
				}
				return (int)$a->id - (int)$b->id;
			});

			$runs        = array();
			$current_run = array();
			$prev_jam    = NULL;

			foreach ($bucket_rows as $r)
			{
				$jam_now = (int)$r->jam_ke;

				if ($prev_jam === NULL || $jam_now === ($prev_jam + 1))
				{
					$current_run[] = $r;
				}
				else
				{
					if ( ! empty($current_run))
					{
						$runs[] = $current_run;
					}
					$current_run = array($r);
				}

				$prev_jam = $jam_now;
			}

			if ( ! empty($current_run))
			{
				$runs[] = $current_run;
			}

			// 3. Bentuk objek sesi standar untuk tiap run yang berurutan
			foreach ($runs as $run)
			{
				$first = $run[0];
				$last  = $run[count($run) - 1];

				$ids               = array();
				$jadwal_ids        = array();
				$jurnal_ids        = array();
				$jumlah_terisi     = 0;
				$rep               = $first;
				$rep_found         = FALSE;
				$diubah_oleh_admin = FALSE;
				$diubah_pada       = NULL;

				foreach ($run as $r)
				{
					$ids[]        = (int)$r->id;
					$jadwal_ids[] = ($mode === 'jurnal' && isset($r->jadwal_id)) ? (int)$r->jadwal_id : (int)$r->id;

					$row_is_filled = ! empty($r->is_filled);
					if ($row_is_filled)
					{
						$jumlah_terisi++;
						if ( ! $rep_found)
						{
							$rep       = $r;
							$rep_found = TRUE;
						}
					}

					if ($mode === 'jurnal')
					{
						if (isset($r->jurnal_id) && (int)$r->jurnal_id > 0)
						{
							$jurnal_ids[] = (int)$r->jurnal_id;
						}
						elseif ( ! isset($r->is_filled) && (int)$r->id > 0)
						{
							$jurnal_ids[] = (int)$r->id;
						}
					}

					if ( ! empty($r->diubah_oleh_admin))
					{
						$diubah_oleh_admin = TRUE;
					}

					if ( ! empty($r->diubah_pada) && ($diubah_pada === NULL || strcmp((string)$r->diubah_pada, (string)$diubah_pada) > 0))
					{
						$diubah_pada = $r->diubah_pada;
					}
				}

				$jumlah_jam  = count($run);
				$jam_mulai   = (int)$first->jam_ke;
				$jam_selesai = (int)$last->jam_ke;
				$jam_label   = format_rentang_jam($jam_mulai, $jam_selesai);

				if ($jumlah_terisi === 0)
				{
					$status_sesi = 'belum';
					$is_filled   = FALSE;
				}
				elseif ($jumlah_terisi < $jumlah_jam)
				{
					$status_sesi = 'sebagian';
					$is_filled   = FALSE;
				}
				else
				{
					$status_sesi = 'terisi';
					$is_filled   = TRUE;
				}

				$tanggal_val      = isset($first->tanggal) ? (string)$first->tanggal : '';
				$hari_val         = isset($first->hari) ? (int)$first->hari : ($tanggal_val !== '' ? (int)date('N', strtotime($tanggal_val)) : 0);
				$guru_asli_id_val = ! empty($first->guru_asli_id) ? (int)$first->guru_asli_id : NULL;
				$is_pengganti_val = ( ! empty($first->is_pengganti) || $guru_asli_id_val !== NULL);

				$sessions[] = (object) array(
					'id'                   => (int)$rep->id,
					'ids'                  => $ids,
					'ids_csv'              => implode(',', $ids),
					'jadwal_ids'           => $jadwal_ids,
					'jadwal_ids_csv'       => implode(',', $jadwal_ids),
					'jurnal_ids'           => $jurnal_ids,
					'rows'                 => $run,
					'semester_id'          => isset($first->semester_id) ? (int)$first->semester_id : 0,
					'semester_nama'        => isset($first->semester_nama) ? $first->semester_nama : '',
					'tahun_pelajaran_nama' => isset($first->tahun_pelajaran_nama) ? $first->tahun_pelajaran_nama : '',
					'guru_id'              => isset($first->guru_id) ? (int)$first->guru_id : (isset($first->guru_jadwal_id) ? (int)$first->guru_jadwal_id : 0),
					'guru_nama'            => isset($first->guru_nama) ? $first->guru_nama : '',
					'guru_nip'             => isset($first->guru_nip) ? $first->guru_nip : '',
					'guru_jabatan'         => isset($first->guru_jabatan) ? $first->guru_jabatan : '',
					'guru_foto'            => isset($first->guru_foto) ? $first->guru_foto : '',
					'kelas_id'             => isset($first->kelas_id) ? (int)$first->kelas_id : 0,
					'kelas_nama'           => isset($first->kelas_nama) ? $first->kelas_nama : '',
					'kelas_tingkat'        => isset($first->kelas_tingkat) ? $first->kelas_tingkat : '',
					'mapel_id'             => isset($first->mapel_id) ? (int)$first->mapel_id : 0,
					'mapel_nama'           => isset($first->mapel_nama) ? $first->mapel_nama : '',
					'mapel_kode'           => isset($first->mapel_kode) ? $first->mapel_kode : '',
					'hari'                 => $hari_val,
					'tanggal'              => $tanggal_val,
					'jam_ke'               => $jam_mulai,
					'jam_mulai'            => $jam_mulai,
					'jam_selesai'          => $jam_selesai,
					'jumlah_jam'           => $jumlah_jam,
					'jam_label'            => $jam_label,
					'is_filled'            => $is_filled,
					'jumlah_terisi'        => $jumlah_terisi,
					'status_sesi'          => $status_sesi,
					'is_pengganti'         => $is_pengganti_val,
					'guru_asli_id'         => $guru_asli_id_val,
					'guru_asli_nama'       => isset($first->guru_asli_nama) ? $first->guru_asli_nama : NULL,
					'keterangan_pengganti' => isset($first->keterangan_pengganti) ? $first->keterangan_pengganti : NULL,
					'materi'               => isset($rep->materi) ? $rep->materi : '',
					'catatan'              => isset($rep->catatan) ? $rep->catatan : '',
					'total_h'              => isset($rep->total_h) ? (int)$rep->total_h : 0,
					'total_s'              => isset($rep->total_s) ? (int)$rep->total_s : 0,
					'total_i'              => isset($rep->total_i) ? (int)$rep->total_i : 0,
					'total_a'              => isset($rep->total_a) ? (int)$rep->total_a : 0,
					'total_siswa'          => isset($rep->total_siswa) ? (int)$rep->total_siswa : 0,
					'diubah_oleh_admin'    => $diubah_oleh_admin,
					'diubah_pada'          => $diubah_pada,
				);
			}
		}

		// 4. Urutkan daftar sesi sesuai konteks tampilan
		if ($mode === 'jurnal')
		{
			usort($sessions, function($a, $b) {
				$tgl_cmp = strcmp($b->tanggal, $a->tanggal);
				if ($tgl_cmp !== 0)
				{
					return $tgl_cmp;
				}
				$jam_cmp = $a->jam_mulai - $b->jam_mulai;
				if ($jam_cmp !== 0)
				{
					return $jam_cmp;
				}
				return strcmp($a->kelas_nama, $b->kelas_nama);
			});
		}
		else
		{
			usort($sessions, function($a, $b) {
				$hari_cmp = $a->hari - $b->hari;
				if ($hari_cmp !== 0)
				{
					return $hari_cmp;
				}
				$jam_cmp = $a->jam_mulai - $b->jam_mulai;
				if ($jam_cmp !== 0)
				{
					return $jam_cmp;
				}
				return strcmp($a->kelas_nama, $b->kelas_nama);
			});
		}

		return $sessions;
	}
}

