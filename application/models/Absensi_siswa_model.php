<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Absensi_siswa_model
 *
 * Model untuk mencatat dan mengelola kehadiran gerbang siswa (tabel absensi_siswa).
 * Sesuai DATABASE.md bagian "Tabel Kehadiran Siswa (Gerbang)" & ATURAN_INDUK.md:
 * - Satu baris per siswa per hari (indeks unik siswa_id + tanggal).
 * - Datang dan pulang dicatat pada baris yang sama.
 * - Status: hadir, terlambat, izin, sakit.
 * - Alpa tidak disimpan, melainkan dihitung saat rekap.
 * - Scan biasa tidak dicatat di Activity_log.
 * - Menangani race condition dua scan bersamaan.
 */
#[\AllowDynamicProperties]
class Absensi_siswa_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Cari data siswa aktif berdasarkan qr_id (UUID v4)
	 *
	 * @param string $qr_id
	 * @return object|null
	 */
	public function find_siswa_by_qr($qr_id)
	{
		$qr_id = trim((string)$qr_id);
		if ($qr_id === '')
		{
			return NULL;
		}

		return $this->db->get_where('siswa', array('qr_id' => $qr_id))->row();
	}

	/**
	 * Ambil kelas aktif siswa pada tanggal tertentu
	 *
	 * @param int $siswa_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return object|null Objek berisi kelas_id dan kelas_nama
	 */
	public function get_active_class_for_date($siswa_id, $tanggal)
	{
		$this->db->select('ks.kelas_id, k.nama AS kelas_nama');
		$this->db->from('kelas_siswa ks');
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->where('ks.siswa_id', (int)$siswa_id);
		$this->db->where('ks.status', 'aktif');
		$this->db->where('ks.tgl_masuk <=', $tanggal);
		$this->db->group_start();
		$this->db->where('ks.tgl_keluar IS NULL', NULL, FALSE);
		$this->db->or_where('ks.tgl_keluar >=', $tanggal);
		$this->db->group_end();
		$this->db->order_by('ks.id', 'DESC');
		$this->db->limit(1);

		return $this->db->get()->row();
	}

	/**
	 * Ambil catatan absensi siswa pada tanggal tertentu
	 *
	 * @param int $siswa_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return object|null
	 */
	public function get_by_siswa_tanggal($siswa_id, $tanggal)
	{
		return $this->db->where('siswa_id', (int)$siswa_id)
		                ->where('tanggal', $tanggal)
		                ->get('absensi_siswa')
		                ->row();
	}

	/**
	 * Catat presensi datang siswa baru (dengan proteksi transaksi dan race condition)
	 *
	 * @param int $siswa_id
	 * @param int $kelas_id
	 * @param string $tanggal
	 * @param string $jam_datang Format HH:MM:SS
	 * @param string $status 'hadir' atau 'terlambat'
	 * @return array ['success' => bool, 'id' => int, 'message' => string]
	 */
	public function catat_datang($siswa_id, $kelas_id, $tanggal, $jam_datang, $status)
	{
		$this->db->trans_start();

		// Cek ulang dalam transaksi untuk mencegah race condition scan simultan
		$existing = $this->db->query("SELECT id FROM absensi_siswa WHERE siswa_id = ? AND tanggal = ? FOR UPDATE", array((int)$siswa_id, $tanggal))->row();
		if ($existing)
		{
			$this->db->trans_rollback();
			return array(
				'success' => FALSE,
				'id'      => $existing->id,
				'message' => 'Presensi datang siswa ini sudah tercatat sebelumnya.',
			);
		}

		$data = array(
			'siswa_id'    => (int)$siswa_id,
			'kelas_id'    => (int)$kelas_id,
			'tanggal'     => $tanggal,
			'jam_datang'  => $jam_datang,
			'jam_pulang'  => NULL,
			'status'      => $status,
			'keterangan'  => NULL,
			'sumber'      => 'scan',
			'dibuat_pada' => date('Y-m-d H:i:s'),
		);

		$this->db->insert('absensi_siswa', $data);
		$insert_id = $this->db->insert_id();

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			return array(
				'success' => FALSE,
				'id'      => 0,
				'message' => 'Gagal mencatat presensi datang ke database.',
			);
		}

		return array(
			'success' => TRUE,
			'id'      => $insert_id,
			'message' => 'Presensi datang berhasil dicatat.',
		);
	}

	/**
	 * Catat presensi pulang siswa (mengisi jam_pulang)
	 *
	 * @param int $id ID absensi_siswa
	 * @param string $jam_pulang Format HH:MM:SS
	 * @return bool
	 */
	public function catat_pulang($id, $jam_pulang)
	{
		$this->db->where('id', (int)$id);
		return $this->db->update('absensi_siswa', array(
			'jam_pulang' => $jam_pulang,
		));
	}

	/**
	 * Periksa apakah tanggal tertentu adalah hari libur di tabel hari_libur
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return object|null Objek hari libur atau NULL jika bukan libur
	 */
	public function get_hari_libur($tanggal)
	{
		$this->db->where('tgl_mulai <=', $tanggal);
		$this->db->where('tgl_selesai >=', $tanggal);
		return $this->db->get('hari_libur')->row();
	}

	/**
	 * Periksa apakah tanggal tertentu merupakan hari kerja aktif
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param string $hari_kerja_str Daftar hari kerja dipisah koma (contoh: "1,2,3,4,5,6")
	 * @return bool
	 */
	public function is_hari_kerja($tanggal, $hari_kerja_str = '1,2,3,4,5,6')
	{
		$day_of_week = (int)date('N', strtotime($tanggal)); // 1 = Senin, 7 = Minggu
		$hari_aktif = array_filter(explode(',', (string)$hari_kerja_str), 'is_numeric');
		$hari_aktif = array_map('intval', $hari_aktif);

		return in_array($day_of_week, $hari_aktif, TRUE);
	}

	/**
	 * Ambil daftar tanggal kerja efektif (hari kerja dan bukan hari libur) dalam rentang tanggal
	 *
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @param string $hari_kerja_str
	 * @return array Array string tanggal YYYY-MM-DD
	 */
	public function get_effective_working_dates($tgl_mulai, $tgl_selesai, $hari_kerja_str = '1,2,3,4,5,6')
	{
		$holidays = $this->db->query("
			SELECT tgl_mulai, tgl_selesai, keterangan
			FROM hari_libur
			WHERE tgl_selesai >= ? AND tgl_mulai <= ?
		", array($tgl_mulai, $tgl_selesai))->result();

		$working_dates = array();
		$cur_ts = strtotime($tgl_mulai);
		$end_ts = strtotime($tgl_selesai);

		while ($cur_ts <= $end_ts)
		{
			$d_str = date('Y-m-d', $cur_ts);
			if ($this->is_hari_kerja($d_str, $hari_kerja_str))
			{
				$is_libur = FALSE;
				foreach ($holidays as $h)
				{
					if ($d_str >= $h->tgl_mulai && $d_str <= $h->tgl_selesai)
					{
						$is_libur = TRUE;
						break;
					}
				}
				if ( ! $is_libur)
				{
					$working_dates[] = $d_str;
				}
			}
			$cur_ts = strtotime('+1 day', $cur_ts);
		}

		return $working_dates;
	}

	/**
	 * Terapkan filter tanggal, pencarian, dan kelas pada query daftar harian siswa
	 */
	private function _apply_filters_harian($tanggal, $search = '', $kelas_id = 0)
	{
		$tgl_esc = $this->db->escape($tanggal);
		$this->db->from('siswa s');
		$this->db->join('kelas_siswa ks', "ks.siswa_id = s.id AND ks.status = 'aktif' AND ks.tgl_masuk <= {$tgl_esc} AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= {$tgl_esc})");
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->where('s.status', 'aktif');

		if ($kelas_id > 0)
		{
			$this->db->where('k.id', (int)$kelas_id);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('s.nama', $search);
			$this->db->or_like('s.nis', $search);
			$this->db->group_end();
		}
	}

	/**
	 * Hitung total siswa yang terdaftar aktif pada tanggal tertentu
	 */
	public function count_harian($tanggal, $search = '', $kelas_id = 0)
	{
		$this->_apply_filters_harian($tanggal, $search, $kelas_id);
		return (int)$this->db->count_all_results();
	}

	/**
	 * Ambil daftar siswa aktif pada tanggal tertentu beserta rekaman absensi gerbang
	 */
	public function get_harian_paginated($tanggal, $limit = 10, $offset = 0, $search = '', $kelas_id = 0)
	{
		$this->db->select("
			s.id,
			s.nama,
			s.nis,
			s.nisn,
			s.jk,
			k.id AS kelas_id,
			k.nama AS kelas_nama,
			ast.id AS absensi_id,
			ast.jam_datang,
			ast.jam_pulang,
			ast.status AS absensi_status,
			ast.keterangan,
			ast.sumber,
			ast.dikoreksi_oleh
		", FALSE);

		$tgl_esc = $this->db->escape($tanggal);
		$this->_apply_filters_harian($tanggal, $search, $kelas_id);
		$this->db->join('absensi_siswa ast', "ast.siswa_id = s.id AND ast.tanggal = {$tgl_esc}", 'left');

		$this->db->order_by('k.nama', 'ASC');
		$this->db->order_by('s.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Ringkasan angka harian (hadir, terlambat, izin, sakit, alpa, belum datang) dalam satu query agregasi
	 */
	public function get_summary_harian($tanggal, $kelas_id = 0, $hari_kerja_str = '1,2,3,4,5,6')
	{
		$hari_libur = $this->get_hari_libur($tanggal);
		$is_kerja   = $this->is_hari_kerja($tanggal, $hari_kerja_str);
		$is_holiday = ($hari_libur !== NULL) || (! $is_kerja);

		// 1. Total seluruh siswa aktif di kelas pada tanggal ini
		$tgl_esc = $this->db->escape($tanggal);
		$this->db->from('siswa s');
		$this->db->join('kelas_siswa ks', "ks.siswa_id = s.id AND ks.status = 'aktif' AND ks.tgl_masuk <= {$tgl_esc} AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= {$tgl_esc})");
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->where('s.status', 'aktif');
		if ($kelas_id > 0)
		{
			$this->db->where('k.id', (int)$kelas_id);
		}
		$total_siswa = (int)$this->db->count_all_results();

		// 2. Agregasi status tersimpan di absensi_siswa
		$this->db->select("
			COALESCE(SUM(CASE WHEN ast.status = 'hadir' THEN 1 ELSE 0 END), 0) AS hadir,
			COALESCE(SUM(CASE WHEN ast.status = 'terlambat' THEN 1 ELSE 0 END), 0) AS terlambat,
			COALESCE(SUM(CASE WHEN ast.status = 'izin' THEN 1 ELSE 0 END), 0) AS izin,
			COALESCE(SUM(CASE WHEN ast.status = 'sakit' THEN 1 ELSE 0 END), 0) AS sakit
		", FALSE);
		$this->db->from('absensi_siswa ast');
		$this->db->join('siswa s', 's.id = ast.siswa_id');
		$this->db->join('kelas_siswa ks', "ks.siswa_id = s.id AND ks.status = 'aktif' AND ks.tgl_masuk <= {$tgl_esc} AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= {$tgl_esc})");
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->where('ast.tanggal', $tanggal);
		$this->db->where('s.status', 'aktif');
		if ($kelas_id > 0)
		{
			$this->db->where('k.id', (int)$kelas_id);
		}
		$agg = $this->db->get()->row();

		$hadir     = (int)($agg->hadir ?? 0);
		$terlambat = (int)($agg->terlambat ?? 0);
		$izin      = (int)($agg->izin ?? 0);
		$sakit     = (int)($agg->sakit ?? 0);

		$tercatat  = $hadir + $terlambat + $izin + $sakit;
		$sisa      = max(0, $total_siswa - $tercatat);

		$today = date('Y-m-d');
		$alpa = 0;
		$belum_datang = 0;

		if ($is_holiday)
		{
			// Hari libur / non-kerja: tidak ada alpa dan belum datang
			$alpa = 0;
			$belum_datang = 0;
		}
		elseif ($tanggal === $today)
		{
			// Hari ini: sisa adalah belum datang
			$belum_datang = $sisa;
			$alpa = 0;
		}
		elseif ($tanggal < $today)
		{
			// Tanggal lampau: sisa adalah Alpa (dihitung dinamis)
			$alpa = $sisa;
			$belum_datang = 0;
		}

		return array(
			'total_siswa'  => $total_siswa,
			'hadir'        => $hadir,
			'terlambat'    => $terlambat,
			'izin'         => $izin,
			'sakit'        => $sakit,
			'alpa'         => $alpa,
			'belum_datang' => $belum_datang,
			'is_holiday'   => $is_holiday,
			'keterangan_libur' => $hari_libur ? $hari_libur->keterangan : (! $is_kerja ? 'Hari non-kerja efektif' : ''),
		);
	}

	/**
	 * Simpan atau perbarui data absensi siswa secara manual oleh Admin
	 *
	 * @param array $data
	 * @return bool
	 */
	public function simpan_koreksi($data)
	{
		$siswa_id = (int)$data['siswa_id'];
		$tanggal  = $data['tanggal'];

		$existing = $this->get_by_siswa_tanggal($siswa_id, $tanggal);

		if ($existing)
		{
			$update_data = array(
				'status'         => $data['status'],
				'jam_datang'     => ! empty($data['jam_datang']) ? $data['jam_datang'] : NULL,
				'jam_pulang'     => ! empty($data['jam_pulang']) ? $data['jam_pulang'] : NULL,
				'keterangan'     => ! empty($data['keterangan']) ? $data['keterangan'] : NULL,
				'sumber'         => 'admin',
				'dikoreksi_oleh' => (int)$data['dikoreksi_oleh'],
			);
			$this->db->where('id', $existing->id);
			return $this->db->update('absensi_siswa', $update_data);
		}
		else
		{
			$insert_data = array(
				'siswa_id'       => $siswa_id,
				'kelas_id'       => (int)$data['kelas_id'],
				'tanggal'        => $tanggal,
				'status'         => $data['status'],
				'jam_datang'     => ! empty($data['jam_datang']) ? $data['jam_datang'] : NULL,
				'jam_pulang'     => ! empty($data['jam_pulang']) ? $data['jam_pulang'] : NULL,
				'keterangan'     => ! empty($data['keterangan']) ? $data['keterangan'] : NULL,
				'sumber'         => 'admin',
				'dikoreksi_oleh' => (int)$data['dikoreksi_oleh'],
				'dibuat_pada'    => date('Y-m-d H:i:s'),
			);
			return $this->db->insert('absensi_siswa', $insert_data);
		}
	}

	/**
	 * Hitung total siswa untuk rekapitulasi kehadiran
	 */
	public function count_rekap_siswa($tgl_mulai, $tgl_selesai, $search = '', $kelas_id = 0)
	{
		$this->db->from('siswa s');
		$this->db->join('kelas_siswa ks', "ks.siswa_id = s.id AND ks.status = 'aktif' AND ks.tgl_masuk <= '{$tgl_selesai}' AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= '{$tgl_mulai}')");
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->where('s.status', 'aktif');

		if ($kelas_id > 0)
		{
			$this->db->where('k.id', (int)$kelas_id);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('s.nama', $search);
			$this->db->or_like('s.nis', $search);
			$this->db->group_end();
		}

		return (int)$this->db->count_all_results();
	}

	/**
	 * Ambil rekapitulasi kehadiran siswa dengan agregasi SQL langsung (efisien & cepat)
	 */
	public function get_rekap_siswa_paginated($tgl_mulai, $tgl_selesai, $limit = 10, $offset = 0, $search = '', $kelas_id = 0, $hari_kerja_str = '1,2,3,4,5,6')
	{
		return $this->_get_rekap_siswa_internal($tgl_mulai, $tgl_selesai, $limit, $offset, $search, $kelas_id, $hari_kerja_str);
	}

	/**
	 * Ambil seluruh rekapitulasi kehadiran siswa untuk keperluan Ekspor Cetak dan Excel
	 */
	public function get_rekap_siswa_all($tgl_mulai, $tgl_selesai, $search = '', $kelas_id = 0, $hari_kerja_str = '1,2,3,4,5,6')
	{
		return $this->_get_rekap_siswa_internal($tgl_mulai, $tgl_selesai, 0, 0, $search, $kelas_id, $hari_kerja_str);
	}

	/**
	 * Query inti rekapitulasi siswa agregat berbasis indeks
	 */
	private function _get_rekap_siswa_internal($tgl_mulai, $tgl_selesai, $limit = 0, $offset = 0, $search = '', $kelas_id = 0, $hari_kerja_str = '1,2,3,4,5,6')
	{
		$working_dates = $this->get_effective_working_dates($tgl_mulai, $tgl_selesai, $hari_kerja_str);
		$total_hari_kerja = count($working_dates);

		$today = date('Y-m-d');
		// Hari kerja efektif lampau yang bisa menghasilkan alpa
		$past_working_dates = array();
		foreach ($working_dates as $d)
		{
			if ($d < $today)
			{
				$past_working_dates[] = $d;
			}
		}
		$past_working_count = count($past_working_dates);

		$this->db->select("
			s.id,
			s.nama,
			s.nis,
			s.nisn,
			k.id AS kelas_id,
			k.nama AS kelas_nama,
			COALESCE(SUM(CASE WHEN ast.status = 'hadir' THEN 1 ELSE 0 END), 0) AS hadir,
			COALESCE(SUM(CASE WHEN ast.status = 'terlambat' THEN 1 ELSE 0 END), 0) AS terlambat,
			COALESCE(SUM(CASE WHEN ast.status = 'izin' THEN 1 ELSE 0 END), 0) AS izin,
			COALESCE(SUM(CASE WHEN ast.status = 'sakit' THEN 1 ELSE 0 END), 0) AS sakit,
			COALESCE(SUM(CASE WHEN ast.status IN ('hadir', 'terlambat', 'izin', 'sakit') AND ast.tanggal < '{$today}' THEN 1 ELSE 0 END), 0) AS hadir_lampau
		", FALSE);

		$this->db->from('siswa s');
		$this->db->join('kelas_siswa ks', "ks.siswa_id = s.id AND ks.status = 'aktif' AND ks.tgl_masuk <= '{$tgl_selesai}' AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= '{$tgl_mulai}')");
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->join('absensi_siswa ast', "ast.siswa_id = s.id AND ast.tanggal >= '{$tgl_mulai}' AND ast.tanggal <= '{$tgl_selesai}'", 'left');
		$this->db->where('s.status', 'aktif');

		if ($kelas_id > 0)
		{
			$this->db->where('k.id', (int)$kelas_id);
		}

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('s.nama', $search);
			$this->db->or_like('s.nis', $search);
			$this->db->group_end();
		}

		$this->db->group_by(array('s.id', 'k.id', 'k.nama'));
		$this->db->order_by('k.nama', 'ASC');
		$this->db->order_by('s.nama', 'ASC');

		if ($limit > 0)
		{
			$this->db->limit($limit, $offset);
		}

		$rows = $this->db->get()->result();

		// Hitung alpa per siswa secara agregat
		foreach ($rows as $r)
		{
			$r->total_hari_kerja = $total_hari_kerja;
			// Alpa = total hari kerja lampau dikurangi rekaman kehadiran lampau
			$r->alpa = max(0, $past_working_count - (int)$r->hadir_lampau);
		}

		return $rows;
	}

	/**
	 * Ambil rincian absensi seorang siswa per tanggal dalam rentang tertentu
	 */
	public function get_detail_siswa_per_tanggal($siswa_id, $tgl_mulai, $tgl_selesai, $hari_kerja_str = '1,2,3,4,5,6')
	{
		$siswa = $this->db->get_where('siswa', array('id' => (int)$siswa_id))->row();
		if ( ! $siswa) return array('siswa' => NULL, 'detail' => array());

		// Dapatkan seluruh rekaman absensi siswa dalam rentang
		$records = $this->db->query("
			SELECT tanggal, jam_datang, jam_pulang, status, keterangan, sumber
			FROM absensi_siswa
			WHERE siswa_id = ? AND tanggal >= ? AND tanggal <= ?
		", array((int)$siswa_id, $tgl_mulai, $tgl_selesai))->result();

		$rec_map = array();
		foreach ($records as $rc)
		{
			$rec_map[$rc->tanggal] = $rc;
		}

		$holidays = $this->db->query("
			SELECT tgl_mulai, tgl_selesai, keterangan
			FROM hari_libur
			WHERE tgl_selesai >= ? AND tgl_mulai <= ?
		", array($tgl_mulai, $tgl_selesai))->result();

		$today = date('Y-m-d');
		$cur_ts = strtotime($tgl_mulai);
		$end_ts = strtotime($tgl_selesai);
		$detail = array();

		while ($cur_ts <= $end_ts)
		{
			$d_str = date('Y-m-d', $cur_ts);
			$is_kerja = $this->is_hari_kerja($d_str, $hari_kerja_str);
			$libur_ket = '';

			foreach ($holidays as $h)
			{
				if ($d_str >= $h->tgl_mulai && $d_str <= $h->tgl_selesai)
				{
					$libur_ket = $h->keterangan;
					break;
				}
			}

			if (isset($rec_map[$d_str]))
			{
				$r = $rec_map[$d_str];
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => $r->status,
					'jam_datang' => $r->jam_datang,
					'jam_pulang' => $r->jam_pulang,
					'keterangan' => $r->keterangan,
					'sumber'     => $r->sumber,
				);
			}
			elseif ($libur_ket !== '')
			{
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => 'libur',
					'jam_datang' => NULL,
					'jam_pulang' => NULL,
					'keterangan' => 'Libur: ' . $libur_ket,
					'sumber'     => 'sistem',
				);
			}
			elseif ( ! $is_kerja)
			{
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => 'non_kerja',
					'jam_datang' => NULL,
					'jam_pulang' => NULL,
					'keterangan' => 'Hari non-kerja efektif',
					'sumber'     => 'sistem',
				);
			}
			elseif ($d_str === $today)
			{
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => 'belum_datang',
					'jam_datang' => NULL,
					'jam_pulang' => NULL,
					'keterangan' => 'Belum scan datang hari ini',
					'sumber'     => 'sistem',
				);
			}
			elseif ($d_str < $today)
			{
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => 'alpa',
					'jam_datang' => NULL,
					'jam_pulang' => NULL,
					'keterangan' => 'Tidak hadir tanpa keterangan (Alpa)',
					'sumber'     => 'sistem',
				);
			}
			else
			{
				$detail[] = array(
					'tanggal'    => $d_str,
					'status'     => 'mendatang',
					'jam_datang' => NULL,
					'jam_pulang' => NULL,
					'keterangan' => 'Belum terlaksana',
					'sumber'     => 'sistem',
				);
			}

			$cur_ts = strtotime('+1 day', $cur_ts);
		}

		return array(
			'siswa'  => $siswa,
			'detail' => $detail,
		);
	}
}
