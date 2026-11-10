<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Absensi_guru_model
 *
 * Model untuk mencatat dan mengelola kehadiran guru dan kepala sekolah (tabel absensi_guru).
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Satu baris per guru per hari (indeks unik guru_id + tanggal).
 * - Datang dan pulang dicatat pada baris yang sama.
 * - Status: hadir, terlambat, izin, sakit, dinas.
 * - Alpa tidak disimpan, melainkan dihitung saat rekap.
 * - Absen harian guru TIDAK dicatat di activity_log.
 */
#[\AllowDynamicProperties]
class Absensi_guru_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel absensi_guru tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('absensi_guru'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `absensi_guru` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`guru_id` int(11) unsigned NOT NULL,
				`tanggal` date NOT NULL,
				`jam_datang` time DEFAULT NULL,
				`jam_pulang` time DEFAULT NULL,
				`status` enum('hadir','terlambat','izin','sakit','dinas') NOT NULL DEFAULT 'hadir',
				`keterangan` varchar(255) DEFAULT NULL,
				`sumber` enum('guru','admin') NOT NULL DEFAULT 'guru',
				`dikoreksi_oleh` int(11) unsigned DEFAULT NULL,
				`device_info` varchar(255) DEFAULT NULL,
				`dibuat_pada` datetime NOT NULL,
				`diubah_pada` datetime DEFAULT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_guru_tanggal` (`guru_id`,`tanggal`),
				KEY `idx_absensi_tanggal` (`tanggal`),
				KEY `idx_absensi_status` (`status`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Ambil rekaman absensi guru pada tanggal tertentu
	 *
	 * @param int $guru_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return object|null
	 */
	public function get_by_guru_tanggal($guru_id, $tanggal)
	{
		return $this->db->where('guru_id', (int)$guru_id)
		                ->where('tanggal', $tanggal)
		                ->get('absensi_guru')
		                ->row();
	}

	/**
	 * Simpan rekaman baru (biasanya saat absen datang)
	 *
	 * @param array $data
	 * @return int ID yang disisipkan
	 */
	public function insert($data)
	{
		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}

		$this->db->insert('absensi_guru', $data);
		return $this->db->insert_id();
	}

	/**
	 * Perbarui absensi pulang guru pada tanggal tertentu
	 *
	 * @param int $guru_id
	 * @param string $tanggal
	 * @param array $data Data yang diperbarui (misal: jam_pulang, device_info)
	 * @return bool
	 */
	public function update_pulang($guru_id, $tanggal, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');

		$this->db->where('guru_id', (int)$guru_id)
		         ->where('tanggal', $tanggal);

		return $this->db->update('absensi_guru', $data);
	}

	/**
	 * Ambil daftar riwayat kehadiran guru pada bulan tertentu
	 *
	 * @param int $guru_id
	 * @param int $bulan
	 * @param int $tahun
	 * @return array
	 */
	public function get_riwayat_bulan($guru_id, $bulan, $tahun)
	{
		$bulan      = (int)$bulan;
		$tahun      = (int)$tahun;
		$start_date = sprintf('%04d-%02d-01', $tahun, $bulan);
		$end_date   = date('Y-m-t', strtotime($start_date));

		$this->db->where('guru_id', (int)$guru_id)
		         ->where('tanggal >=', $start_date)
		         ->where('tanggal <=', $end_date)
		         ->order_by('tanggal', 'DESC');

		return $this->db->get('absensi_guru')->result();
	}

	/**
	 * Hitung rekap kehadiran ringkas satu guru dalam satu bulan
	 *
	 * @param int $guru_id
	 * @param int $bulan
	 * @param int $tahun
	 * @return array
	 */
	public function get_rekap_ringkas_bulan($guru_id, $bulan, $tahun)
	{
		$bulan      = (int)$bulan;
		$tahun      = (int)$tahun;
		$start_date = sprintf('%04d-%02d-01', $tahun, $bulan);
		$end_date   = date('Y-m-t', strtotime($start_date));

		$records = $this->db->select('status, count(*) as total')
		                    ->where('guru_id', (int)$guru_id)
		                    ->where('tanggal >=', $start_date)
		                    ->where('tanggal <=', $end_date)
		                    ->group_by('status')
		                    ->get('absensi_guru')
		                    ->result();

		$rekap = array(
			'hadir'     => 0,
			'terlambat' => 0,
			'izin'      => 0,
			'sakit'     => 0,
			'dinas'     => 0,
			'total'     => 0,
		);

		foreach ($records as $r)
		{
			if (isset($rekap[$r->status]))
			{
				$rekap[$r->status] = (int)$r->total;
			}
			$rekap['total'] += (int)$r->total;
		}

		return $rekap;
	}

	/**
	 * Terapkan query filter daftar kehadiran guru & kepala sekolah pada tanggal tertentu
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param string $search Kata kunci pencarian (nama/NIP)
	 */
	private function _apply_kehadiran_tanggal_filters($tanggal, $search = '')
	{
		$escaped_tanggal = $this->db->escape($tanggal);

		$this->db->from('guru g');
		$this->db->join('absensi_guru ag', "ag.guru_id = g.id AND ag.tanggal = {$escaped_tanggal}", 'left', FALSE);
		$this->db->join('users uk', 'uk.id = ag.dikoreksi_oleh', 'left');
		$this->db->where_in('g.jabatan', array('guru', 'kepsek'));

		$this->db->group_start();
		$this->db->where('g.is_active', 1);
		$this->db->or_where('ag.id IS NOT NULL', NULL, FALSE);
		$this->db->group_end();

		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('g.nama', $search);
			$this->db->or_like('g.nip', $search);
			$this->db->group_end();
		}
	}

	/**
	 * Ambil daftar kehadiran semua guru dan kepala sekolah pada tanggal terpilih (paginated)
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @return array
	 */
	public function get_kehadiran_tanggal_paginated($tanggal, $limit = 10, $offset = 0, $search = '')
	{
		$this->db->select('
			g.id as guru_id,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.jabatan as guru_jabatan,
			g.foto as guru_foto,
			g.is_active as guru_is_active,
			ag.id as absen_id,
			ag.tanggal as absen_tanggal,
			ag.jam_datang,
			ag.jam_pulang,
			ag.status as absen_status,
			ag.keterangan,
			ag.sumber,
			ag.dikoreksi_oleh,
			uk.nama as dikoreksi_oleh_nama
		');

		$this->_apply_kehadiran_tanggal_filters($tanggal, $search);

		$this->db->order_by("CASE WHEN g.jabatan = 'kepsek' THEN 1 ELSE 2 END", 'ASC', FALSE);
		$this->db->order_by('g.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total guru dan kepala sekolah pada daftar kehadiran tanggal terpilih
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param string $search
	 * @return int
	 */
	public function count_kehadiran_tanggal($tanggal, $search = '')
	{
		$this->_apply_kehadiran_tanggal_filters($tanggal, $search);
		return $this->db->count_all_results();
	}

	/**
	 * Ambil satu baris absensi berdasarkan ID beserta info guru dan admin pengoreksi
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select('ag.*, g.nama as guru_nama, g.jabatan as guru_jabatan, uk.nama as dikoreksi_oleh_nama');
		$this->db->from('absensi_guru ag');
		$this->db->join('guru g', 'g.id = ag.guru_id', 'left');
		$this->db->join('users uk', 'uk.id = ag.dikoreksi_oleh', 'left');
		$this->db->where('ag.id', (int)$id);

		return $this->db->get()->row();
	}

	/**
	 * Ambil rekaman absensi guru dalam rentang tanggal (terindeks berdasarkan tanggal)
	 *
	 * @param int $guru_id
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @return array Associative array [tanggal => object]
	 */
	public function get_by_guru_rentang($guru_id, $tgl_mulai, $tgl_selesai)
	{
		$rows = $this->db->where('guru_id', (int)$guru_id)
		                 ->where('tanggal >=', $tgl_mulai)
		                 ->where('tanggal <=', $tgl_selesai)
		                 ->get('absensi_guru')
		                 ->result();

		$indexed = array();
		foreach ($rows as $r)
		{
			$indexed[$r->tanggal] = $r;
		}
		return $indexed;
	}

	/**
	 * Simpan atau perbarui rekaman kehadiran oleh Admin (izin/sakit/dinas/koreksi absen)
	 *
	 * @param int $guru_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param array $data
	 * @return int ID baris absensi_guru
	 */
	public function upsert_admin($guru_id, $tanggal, $data)
	{
		$guru_id  = (int)$guru_id;
		$existing = $this->get_by_guru_tanggal($guru_id, $tanggal);
		$now      = date('Y-m-d H:i:s');

		if ($existing)
		{
			$data['diubah_pada'] = $now;
			$this->db->where('id', (int)$existing->id)->update('absensi_guru', $data);
			return (int)$existing->id;
		}

		$data['guru_id']     = $guru_id;
		$data['tanggal']     = $tanggal;
		$data['dibuat_pada'] = $now;
		$this->db->insert('absensi_guru', $data);

		return (int)$this->db->insert_id();
	}

	/**
	 * Cek apakah guru sudah mengisi jurnal pada tanggal tertentu
	 *
	 * @param int $guru_id
	 * @param string $tanggal
	 * @return bool
	 */
	public function has_jurnal_guru_tanggal($guru_id, $tanggal)
	{
		if ( ! $this->db->table_exists('jurnal'))
		{
			return FALSE;
		}

		$count = $this->db->where('guru_id', (int)$guru_id)
		                  ->where('tanggal', $tanggal)
		                  ->count_all_results('jurnal');

		return ($count > 0);
	}

	/**
	 * Hapus satu baris absensi berdasarkan ID
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete_by_id($id)
	{
		return $this->db->where('id', (int)$id)->delete('absensi_guru');
	}

	/**
	 * Bangun kalender hari kerja efektif dan peta hari libur dalam rentang tanggal.
	 * Sesuai Aturan Bisnis #3 dan #5:
	 * - Hari kerja mengikuti pengaturan.hari_kerja (1 = Senin .. 7 = Minggu).
	 * - Tanggal yang masuk tabel hari_libur dikeluarkan dari hari kerja efektif.
	 * - past_work_dates hanya mencakup hari kerja efektif yang sudah selesai (< hari ini) untuk perhitungan Alpa.
	 *
	 * @param string $tgl_mulai Format YYYY-MM-DD
	 * @param string $tgl_selesai Format YYYY-MM-DD
	 * @return array
	 */
	public function get_kalender_kerja_rentang($tgl_mulai, $tgl_selesai)
	{
		$cfg_row        = $this->db->get_where('pengaturan', array('kunci' => 'hari_kerja'))->row();
		$hari_kerja_cfg = ($cfg_row && isset($cfg_row->nilai)) ? (string)$cfg_row->nilai : '1,2,3,4,5,6';
		$hari_kerja_arr = array_map('intval', array_filter(explode(',', $hari_kerja_cfg), 'is_numeric'));

		$holiday_map = array();
		if ($this->db->table_exists('hari_libur'))
		{
			$libur_rows = $this->db->where('tgl_mulai <=', $tgl_selesai)
			                       ->where('tgl_selesai >=', $tgl_mulai)
			                       ->order_by('tgl_mulai', 'ASC')
			                       ->get('hari_libur')
			                       ->result();

			foreach ($libur_rows as $lb)
			{
				$lb_start = ($lb->tgl_mulai > $tgl_mulai) ? $lb->tgl_mulai : $tgl_mulai;
				$lb_end   = ($lb->tgl_selesai < $tgl_selesai) ? $lb->tgl_selesai : $tgl_selesai;

				$cur_lb = new DateTime($lb_start);
				$end_lb = new DateTime($lb_end);
				while ($cur_lb <= $end_lb)
				{
					$d_key = $cur_lb->format('Y-m-d');
					if ( ! isset($holiday_map[$d_key]))
					{
						$holiday_map[$d_key] = $lb->keterangan;
					}
					$cur_lb->modify('+1 day');
				}
			}
		}

		$today           = date('Y-m-d');
		$all_work_dates  = array();
		$past_work_dates = array();

		$cursor = new DateTime($tgl_mulai);
		$end_dt = new DateTime($tgl_selesai);
		while ($cursor <= $end_dt)
		{
			$dt_str  = $cursor->format('Y-m-d');
			$hari_ke = (int)$cursor->format('N');

			if (in_array($hari_ke, $hari_kerja_arr, TRUE) && ! isset($holiday_map[$dt_str]))
			{
				$all_work_dates[] = $dt_str;
				if ($dt_str < $today)
				{
					$past_work_dates[] = $dt_str;
				}
			}

			$cursor->modify('+1 day');
		}

		return array(
			'hari_kerja_weekdays' => $hari_kerja_arr,
			'holiday_map'         => $holiday_map,
			'all_work_dates'      => $all_work_dates,
			'past_work_dates'     => $past_work_dates,
			'today'               => $today,
		);
	}

	/**
	 * Rekap Kehadiran Guru & Kepala Sekolah dengan agregasi SQL GROUP BY.
	 * Alpa dihitung sesuai Aturan Bisnis #3 dan #5: hari kerja selesai (< hari ini), bukan hari libur, tidak ada data absensi.
	 *
	 * @param string $tgl_mulai Format YYYY-MM-DD
	 * @param string $tgl_selesai Format YYYY-MM-DD
	 * @param int $guru_id Filter opsional guru
	 * @return array ['rows' => array, 'kalender' => array, 'summary' => array]
	 */
	public function get_rekap_kehadiran($tgl_mulai, $tgl_selesai, $guru_id = 0)
	{
		$cal                 = $this->get_kalender_kerja_rentang($tgl_mulai, $tgl_selesai);
		$past_work_dates     = $cal['past_work_dates'];
		$jumlah_hari_selesai = count($past_work_dates);

		if ( ! empty($past_work_dates))
		{
			$escaped_dates = array();
			foreach ($past_work_dates as $wd)
			{
				$escaped_dates[] = $this->db->escape($wd);
			}
			$in_past_work            = implode(',', $escaped_dates);
			$select_tercatat_selesai = "SUM(CASE WHEN ag.tanggal IN ({$in_past_work}) THEN 1 ELSE 0 END) as tercatat_hari_kerja_selesai";
		}
		else
		{
			$select_tercatat_selesai = "0 as tercatat_hari_kerja_selesai";
		}

		$esc_mulai   = $this->db->escape($tgl_mulai);
		$esc_selesai = $this->db->escape($tgl_selesai);

		$this->db->select("
			g.id as guru_id,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.jabatan as guru_jabatan,
			g.foto as guru_foto,
			g.is_active as guru_is_active,
			COALESCE(SUM(CASE WHEN ag.status = 'hadir' THEN 1 ELSE 0 END), 0) as total_hadir,
			COALESCE(SUM(CASE WHEN ag.status = 'terlambat' THEN 1 ELSE 0 END), 0) as total_terlambat,
			COALESCE(SUM(CASE WHEN ag.status = 'izin' THEN 1 ELSE 0 END), 0) as total_izin,
			COALESCE(SUM(CASE WHEN ag.status = 'sakit' THEN 1 ELSE 0 END), 0) as total_sakit,
			COALESCE(SUM(CASE WHEN ag.status = 'dinas' THEN 1 ELSE 0 END), 0) as total_dinas,
			COALESCE(SUM(CASE WHEN ag.status IN ('izin','sakit','dinas') THEN 1 ELSE 0 END), 0) as total_izin_sakit_dinas,
			COUNT(ag.id) as total_tercatat,
			{$select_tercatat_selesai}
		", FALSE);

		$this->db->from('guru g');
		$this->db->join('absensi_guru ag', "ag.guru_id = g.id AND ag.tanggal >= {$esc_mulai} AND ag.tanggal <= {$esc_selesai}", 'left', FALSE);
		$this->db->where_in('g.jabatan', array('guru', 'kepsek'));

		if ((int)$guru_id > 0)
		{
			$this->db->where('g.id', (int)$guru_id);
		}
		else
		{
			$this->db->group_start();
			$this->db->where('g.is_active', 1);
			$this->db->or_where('ag.id IS NOT NULL', NULL, FALSE);
			$this->db->group_end();
		}

		$this->db->group_by(array('g.id', 'g.nama', 'g.nip', 'g.jabatan', 'g.foto', 'g.is_active'));
		$this->db->order_by("CASE WHEN g.jabatan = 'kepsek' THEN 1 ELSE 2 END", 'ASC', FALSE);
		$this->db->order_by('g.nama', 'ASC');

		$raw_rows = $this->db->get()->result();

		$rows          = array();
		$sum_hadir     = 0;
		$sum_terlambat = 0;
		$sum_isd       = 0;
		$sum_alpa      = 0;

		foreach ($raw_rows as $r)
		{
			$hadir     = (int)$r->total_hadir;
			$terlambat = (int)$r->total_terlambat;
			$izin      = (int)$r->total_izin;
			$sakit     = (int)$r->total_sakit;
			$dinas     = (int)$r->total_dinas;
			$isd       = (int)$r->total_izin_sakit_dinas;
			$selesai   = (int)$r->tercatat_hari_kerja_selesai;

			// Pegawai nonaktif tidak dihitung alpa berjalan; cukup tampilkan catatan yang ada
			$alpa = ((int)$r->guru_is_active === 1) ? max(0, $jumlah_hari_selesai - $selesai) : 0;

			$sum_hadir     += $hadir;
			$sum_terlambat += $terlambat;
			$sum_isd       += $isd;
			$sum_alpa      += $alpa;

			$rows[] = (object) array(
				'guru_id'              => (int)$r->guru_id,
				'guru_nama'            => $r->guru_nama,
				'guru_nip'             => $r->guru_nip,
				'guru_jabatan'         => $r->guru_jabatan,
				'guru_foto'            => $r->guru_foto,
				'guru_is_active'       => (int)$r->guru_is_active,
				'hadir'                => $hadir,
				'terlambat'            => $terlambat,
				'izin'                 => $izin,
				'sakit'                => $sakit,
				'dinas'                => $dinas,
				'izin_sakit_dinas'     => $isd,
				'alpa'                 => $alpa,
				'total_tercatat'       => (int)$r->total_tercatat,
				'hari_kerja_selesai'   => $jumlah_hari_selesai,
			);
		}

		return array(
			'rows'     => $rows,
			'kalender' => $cal,
			'summary'  => array(
				'total_guru'         => count($rows),
				'hari_kerja_efektif' => count($cal['all_work_dates']),
				'hari_kerja_selesai' => $jumlah_hari_selesai,
				'hadir'              => $sum_hadir,
				'terlambat'          => $sum_terlambat,
				'izin_sakit_dinas'   => $sum_isd,
				'alpa'               => $sum_alpa,
			),
		);
	}

	/**
	 * Ambil rincian kehadiran per tanggal untuk satu guru/kepala sekolah dalam rentang tanggal
	 * Mencakup hari kerja efektif (termasuk Alpa jika tidak hadir sebelum hari ini), hari libur, dan baris absensi tercatat.
	 *
	 * @param int $guru_id
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @return array|null
	 */
	public function get_detail_kehadiran_guru_rentang($guru_id, $tgl_mulai, $tgl_selesai)
	{
		$guru = $this->db->select('id, nama, nip, jabatan, foto, is_active')
		                 ->from('guru')
		                 ->where('id', (int)$guru_id)
		                 ->where_in('jabatan', array('guru', 'kepsek'))
		                 ->get()
		                 ->row();

		if ( ! $guru)
		{
			return NULL;
		}

		$cal         = $this->get_kalender_kerja_rentang($tgl_mulai, $tgl_selesai);
		$work_set    = array_flip($cal['all_work_dates']);
		$holiday_map = $cal['holiday_map'];
		$today       = $cal['today'];

		$absen_rows = $this->db->select('ag.*, uk.nama as dikoreksi_oleh_nama')
		                       ->from('absensi_guru ag')
		                       ->join('users uk', 'uk.id = ag.dikoreksi_oleh', 'left')
		                       ->where('ag.guru_id', (int)$guru_id)
		                       ->where('ag.tanggal >=', $tgl_mulai)
		                       ->where('ag.tanggal <=', $tgl_selesai)
		                       ->get()
		                       ->result();

		$absen_map = array();
		foreach ($absen_rows as $ar)
		{
			$absen_map[$ar->tanggal] = $ar;
		}

		$details = array();
		$summary = array(
			'hadir'            => 0,
			'terlambat'        => 0,
			'izin_sakit_dinas' => 0,
			'alpa'             => 0,
			'belum_absen'      => 0,
			'libur'            => 0,
		);

		$cursor = new DateTime($tgl_selesai);
		$start  = new DateTime($tgl_mulai);
		while ($cursor >= $start)
		{
			$dt_str     = $cursor->format('Y-m-d');
			$is_work    = isset($work_set[$dt_str]);
			$is_holiday = isset($holiday_map[$dt_str]);
			$abs        = isset($absen_map[$dt_str]) ? $absen_map[$dt_str] : NULL;

			if ($abs)
			{
				if ($abs->status === 'hadir')
				{
					$summary['hadir']++;
				}
				elseif ($abs->status === 'terlambat')
				{
					$summary['terlambat']++;
				}
				elseif (in_array($abs->status, array('izin', 'sakit', 'dinas'), TRUE))
				{
					$summary['izin_sakit_dinas']++;
				}

				$details[] = (object) array(
					'tanggal'             => $dt_str,
					'status'              => $abs->status,
					'status_label'        => ucfirst($abs->status),
					'jam_datang'          => $abs->jam_datang,
					'jam_pulang'          => $abs->jam_pulang,
					'keterangan'          => $abs->keterangan,
					'sumber'              => $abs->sumber,
					'dikoreksi_oleh_nama' => $abs->dikoreksi_oleh_nama,
					'is_libur'            => FALSE,
				);
			}
			elseif ($is_holiday)
			{
				$summary['libur']++;
				$details[] = (object) array(
					'tanggal'             => $dt_str,
					'status'              => 'libur',
					'status_label'        => 'Hari libur',
					'jam_datang'          => NULL,
					'jam_pulang'          => NULL,
					'keterangan'          => $holiday_map[$dt_str],
					'sumber'              => NULL,
					'dikoreksi_oleh_nama' => NULL,
					'is_libur'            => TRUE,
				);
			}
			elseif ($is_work)
			{
				if ($dt_str < $today)
				{
					if ((int)$guru->is_active === 1)
					{
						$summary['alpa']++;
						$details[] = (object) array(
							'tanggal'             => $dt_str,
							'status'              => 'alpa',
							'status_label'        => 'Alpa',
							'jam_datang'          => NULL,
							'jam_pulang'          => NULL,
							'keterangan'          => 'Tidak ada catatan kehadiran pada hari kerja efektif',
							'sumber'              => NULL,
							'dikoreksi_oleh_nama' => NULL,
							'is_libur'            => FALSE,
						);
					}
				}
				elseif ($dt_str === $today)
				{
					if ((int)$guru->is_active === 1)
					{
						$summary['belum_absen']++;
						$details[] = (object) array(
							'tanggal'             => $dt_str,
							'status'              => 'belum_absen',
							'status_label'        => 'Belum absen',
							'jam_datang'          => NULL,
							'jam_pulang'          => NULL,
							'keterangan'          => 'Hari ini belum melakukan presensi',
							'sumber'              => NULL,
							'dikoreksi_oleh_nama' => NULL,
							'is_libur'            => FALSE,
						);
					}
				}
			}

			$cursor->modify('-1 day');
		}

		return array(
			'guru'     => $guru,
			'details'  => $details,
			'summary'  => $summary,
			'kalender' => $cal,
		);
	}

	/**
	 * Ambil ringkasan kehadiran hari ini dan daftar singkat pegawai aktif yang belum absen.
	 * Digunakan oleh Dashboard Admin dan Beranda Kepala Sekolah.
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param bool $is_hari_kerja
	 * @return array
	 */
	public function get_dashboard_kehadiran_hari_ini($tanggal, $is_hari_kerja = TRUE)
	{
		$total_aktif = (int)$this->db->where('is_active', 1)
		                             ->where_in('jabatan', array('guru', 'kepsek'))
		                             ->count_all_results('guru');

		$agg = $this->db->select("
			COALESCE(SUM(CASE WHEN ag.status IN ('hadir','terlambat') OR ag.jam_datang IS NOT NULL THEN 1 ELSE 0 END), 0) as sudah_absen,
			COALESCE(SUM(CASE WHEN ag.status = 'terlambat' THEN 1 ELSE 0 END), 0) as terlambat,
			COALESCE(SUM(CASE WHEN ag.status IN ('izin','sakit','dinas') THEN 1 ELSE 0 END), 0) as izin_sakit_dinas
		", FALSE)
		->from('absensi_guru ag')
		->join('guru g', 'g.id = ag.guru_id', 'inner')
		->where('g.is_active', 1)
		->where_in('g.jabatan', array('guru', 'kepsek'))
		->where('ag.tanggal', $tanggal)
		->get()
		->row();

		$sudah_absen      = $agg ? (int)$agg->sudah_absen : 0;
		$terlambat        = $agg ? (int)$agg->terlambat : 0;
		$izin_sakit_dinas = $agg ? (int)$agg->izin_sakit_dinas : 0;
		$daftar_belum     = array();
		$belum_absen      = 0;

		if ($is_hari_kerja)
		{
			$esc_tgl = $this->db->escape($tanggal);
			$daftar_belum = $this->db->select('g.id, g.nama, g.nip, g.jabatan, g.foto')
			                         ->from('guru g')
			                         ->join('absensi_guru ag', "ag.guru_id = g.id AND ag.tanggal = {$esc_tgl}", 'left', FALSE)
			                         ->where('g.is_active', 1)
			                         ->where_in('g.jabatan', array('guru', 'kepsek'))
			                         ->group_start()
			                             ->where('ag.id IS NULL', NULL, FALSE)
			                             ->or_group_start()
			                                 ->where('ag.jam_datang IS NULL', NULL, FALSE)
			                                 ->where_not_in('ag.status', array('izin', 'sakit', 'dinas'))
			                             ->group_end()
			                         ->group_end()
			                         ->order_by("CASE WHEN g.jabatan = 'kepsek' THEN 1 ELSE 2 END", 'ASC', FALSE)
			                         ->order_by('g.nama', 'ASC')
			                         ->get()
			                         ->result();

			$belum_absen = count($daftar_belum);
		}

		return array(
			'total_aktif'        => $total_aktif,
			'sudah_absen'        => $sudah_absen,
			'belum_absen'        => $belum_absen,
			'terlambat'          => $terlambat,
			'izin_sakit_dinas'   => $izin_sakit_dinas,
			'daftar_belum_absen' => $daftar_belum,
		);
	}
}

