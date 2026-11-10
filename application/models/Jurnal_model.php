<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Jurnal_model
 *
 * Model untuk mengelola jurnal KBM guru dan absensi siswa per jam pelajaran.
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Menyimpan snapshot: kelas_id, mapel_id, jam_ke disalin saat disimpan.
 * - Satu jurnal per jadwal per tanggal (indeks unik tanggal + jadwal_id). Simpan ulang berarti memperbarui.
 * - Jurnal guru pengganti tercatat atas nama guru_id pengganti dan guru_asli_id terisi.
 * - jurnal_siswa mencatat kehadiran siswa (H, S, I, A).
 * - Pengisian jurnal biasa TIDAK dicatat di Activity_log.
 */
#[\AllowDynamicProperties]
class Jurnal_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel jurnal dan jurnal_siswa tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('jurnal'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `jurnal` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`tanggal` date NOT NULL,
				`jadwal_id` int(11) NOT NULL,
				`semester_id` int(11) NOT NULL,
				`kelas_id` int(11) NOT NULL,
				`mapel_id` int(11) NOT NULL,
				`jam_ke` tinyint(4) NOT NULL,
				`guru_id` int(11) NOT NULL,
				`guru_asli_id` int(11) DEFAULT NULL,
				`materi` text NOT NULL,
				`catatan` text DEFAULT NULL,
				`dibuat_pada` datetime NOT NULL,
				`diubah_pada` datetime DEFAULT NULL,
				`diubah_oleh_admin` tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_jurnal_tanggal_jadwal` (`tanggal`,`jadwal_id`),
				KEY `idx_jurnal_guru_tanggal` (`guru_id`,`tanggal`),
				KEY `idx_jurnal_kelas_tanggal` (`kelas_id`,`tanggal`),
				KEY `idx_jurnal_semester_tanggal` (`semester_id`,`tanggal`),
				KEY `idx_jurnal_tanggal` (`tanggal`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}

		if ( ! $this->db->table_exists('jurnal_siswa'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `jurnal_siswa` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`jurnal_id` int(11) unsigned NOT NULL,
				`siswa_id` int(11) NOT NULL,
				`status` enum('H','S','I','A') NOT NULL DEFAULT 'H',
				`keterangan` varchar(255) DEFAULT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_jurnal_siswa` (`jurnal_id`,`siswa_id`),
				KEY `idx_jurnal_status` (`status`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Cek apakah jadwal tertentu pada tanggal tertentu sudah memiliki jurnal
	 *
	 * @param int $jadwal_id
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return bool
	 */
	public function is_filled($jadwal_id, $tanggal)
	{
		$count = $this->db->where('jadwal_id', (int)$jadwal_id)
		                  ->where('tanggal', $tanggal)
		                  ->count_all_results('jurnal');

		return ($count > 0);
	}

	/**
	 * Ambil data jurnal berdasarkan jadwal_id dan tanggal
	 *
	 * @param int $jadwal_id
	 * @param string $tanggal
	 * @return object|null
	 */
	public function get_by_jadwal_tanggal($jadwal_id, $tanggal)
	{
		return $this->db->where('jadwal_id', (int)$jadwal_id)
		                ->where('tanggal', $tanggal)
		                ->get('jurnal')
		                ->row();
	}

	/**
	 * Ambil daftar jurnal berdasarkan kumpulan jadwal_id pada tanggal tertentu
	 *
	 * @param array $jadwal_ids
	 * @param string $tanggal
	 * @return array
	 */
	public function get_by_ids_tanggal($jadwal_ids, $tanggal)
	{
		if (empty($jadwal_ids) || ! is_array($jadwal_ids))
		{
			return array();
		}

		$clean_ids = array_values(array_unique(array_filter(array_map('intval', $jadwal_ids), function($v) {
			return $v > 0;
		})));

		if (empty($clean_ids))
		{
			return array();
		}

		return $this->db->where_in('jadwal_id', $clean_ids)
		                ->where('tanggal', $tanggal)
		                ->order_by('jam_ke', 'ASC')
		                ->get('jurnal')
		                ->result();
	}

	/**
	 * Ambil seluruh jurnal milik seorang guru pada tanggal tertentu (untuk pengelompokan sesi detail)
	 *
	 * @param int $guru_id
	 * @param string $tanggal
	 * @return array
	 */
	public function get_by_guru_tanggal($guru_id, $tanggal)
	{
		$this->db->select('
			j.*,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			ga.nama as guru_asli_nama
		');
		$this->db->from('jurnal j');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru ga', 'ga.id = j.guru_asli_id', 'left');
		$this->db->where('j.guru_id', (int)$guru_id);
		$this->db->where('j.tanggal', $tanggal);
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil detail lengkap jurnal beserta nama kelas, mapel, dan guru
	 *
	 * @param int $id ID Jurnal
	 * @return object|null
	 */
	public function get_detail($id)
	{
		$this->db->select('
			j.*,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			g.nama as guru_nama,
			ga.nama as guru_asli_nama
		');
		$this->db->from('jurnal j');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('guru ga', 'ga.id = j.guru_asli_id', 'left');
		$this->db->where('j.id', (int)$id);

		return $this->db->get()->row();
	}

	/**
	 * Ambil daftar kehadiran siswa pada satu jurnal
	 *
	 * @param int $jurnal_id
	 * @return array
	 */
	public function get_siswa_jurnal($jurnal_id)
	{
		$this->db->select('
			js.*,
			s.nis,
			s.nisn,
			s.nama as siswa_nama,
			s.jk
		');
		$this->db->from('jurnal_siswa js');
		$this->db->join('siswa s', 's.id = js.siswa_id', 'left');
		$this->db->where('js.jurnal_id', (int)$jurnal_id);
		$this->db->order_by('s.nama', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Simpan atau perbarui jurnal beserta data absensi siswa
	 * Menggunakan transaksi database atomik
	 *
	 * @param array $jurnal_data
	 * @param array $siswa_records Array of ['siswa_id' => int, 'status' => 'H'|'S'|'I'|'A', 'keterangan' => string]
	 * @return int ID Jurnal
	 */
	public function simpan_jurnal($jurnal_data, $siswa_records)
	{
		$this->db->trans_start();

		$jadwal_id = (int)$jurnal_data['jadwal_id'];
		$tanggal   = $jurnal_data['tanggal'];

		// Cek apakah jurnal untuk jadwal dan tanggal ini sudah ada
		$existing = $this->get_by_jadwal_tanggal($jadwal_id, $tanggal);

		if ($existing)
		{
			// Simpan ulang berarti memperbarui
			$jurnal_id = (int)$existing->id;
			$update_data = array(
				'materi'      => $jurnal_data['materi'],
				'catatan'     => isset($jurnal_data['catatan']) ? $jurnal_data['catatan'] : NULL,
				'diubah_pada' => date('Y-m-d H:i:s'),
			);
			if (isset($jurnal_data['diubah_oleh_admin']))
			{
				$update_data['diubah_oleh_admin'] = (int)$jurnal_data['diubah_oleh_admin'];
			}

			$this->db->where('id', $jurnal_id)->update('jurnal', $update_data);
		}
		else
		{
			// Buat jurnal baru dengan snapshot data jadwal
			$jurnal_data['dibuat_pada'] = date('Y-m-d H:i:s');
			$this->db->insert('jurnal', $jurnal_data);
			$jurnal_id = $this->db->insert_id();
		}

		// Simpan atau perbarui absensi tiap siswa
		foreach ($siswa_records as $sr)
		{
			$siswa_id   = (int)$sr['siswa_id'];
			$status     = in_array($sr['status'], array('H','S','I','A'), TRUE) ? $sr['status'] : 'H';
			$keterangan = ! empty($sr['keterangan']) ? trim($sr['keterangan']) : NULL;

			$cek_js = $this->db->where('jurnal_id', $jurnal_id)
			                   ->where('siswa_id', $siswa_id)
			                   ->get('jurnal_siswa')
			                   ->row();

			if ($cek_js)
			{
				$this->db->where('id', (int)$cek_js->id)->update('jurnal_siswa', array(
					'status'     => $status,
					'keterangan' => $keterangan,
				));
			}
			else
			{
				$this->db->insert('jurnal_siswa', array(
					'jurnal_id'  => $jurnal_id,
					'siswa_id'   => $siswa_id,
					'status'     => $status,
					'keterangan' => $keterangan,
				));
			}
		}

		$this->db->trans_complete();

		return $jurnal_id;
	}

	/**
	 * Ambil daftar jurnal milik guru pada bulan dan tahun tertentu beserta ringkasan H, S, I, A
	 * (Digunakan pada Menu Riwayat bagian Jurnal)
	 *
	 * @param int $guru_id
	 * @param int $bulan
	 * @param int $tahun
	 * @return array
	 */
	public function get_riwayat_guru_bulan($guru_id, $bulan, $tahun)
	{
		$bulan      = (int)$bulan;
		$tahun      = (int)$tahun;
		$start_date = sprintf('%04d-%02d-01', $tahun, $bulan);
		$end_date   = date('Y-m-t', strtotime($start_date));

		$this->db->select('
			j.*,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			ga.nama as guru_asli_nama,
			SUM(CASE WHEN js.status = \'H\' THEN 1 ELSE 0 END) as total_h,
			SUM(CASE WHEN js.status = \'S\' THEN 1 ELSE 0 END) as total_s,
			SUM(CASE WHEN js.status = \'I\' THEN 1 ELSE 0 END) as total_i,
			SUM(CASE WHEN js.status = \'A\' THEN 1 ELSE 0 END) as total_a,
			COUNT(js.id) as total_siswa
		');
		$this->db->from('jurnal j');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru ga', 'ga.id = j.guru_asli_id', 'left');
		$this->db->join('jurnal_siswa js', 'js.jurnal_id = j.id', 'left');
		$this->db->where('j.guru_id', (int)$guru_id);
		$this->db->where('j.tanggal >=', $start_date);
		$this->db->where('j.tanggal <=', $end_date);
		$this->db->group_by('j.id');
		$this->db->order_by('j.tanggal', 'DESC');
		$this->db->order_by('j.jam_ke', 'ASC');

		return $this->db->get()->result();
	}

	/**
	 * Ambil daftar jurnal KBM terkelompok per sesi untuk Rekap Jurnal (Admin & Kepala Sekolah).
	 * Menggunakan agregasi SQL (SUM CASE WHEN + GROUP BY) dan menyertakan slot jadwal yang belum terisi
	 * sebagai 'Jurnal kosong' (tanggal lampau) atau 'Belum diisi' (hari ini).
	 *
	 * @param array $filters ['tgl_mulai', 'tgl_selesai', 'guru_id', 'kelas_id', 'mapel_id']
	 * @return array ['sessions' => array, 'summary' => array, 'kalender' => array]
	 */
	public function get_rekap_jurnal_sesi($filters = array())
	{
		$CI =& get_instance();
		$CI->load->model('absensi_guru_model');
		$CI->load->helper('jadwal');

		$today       = date('Y-m-d');
		$tgl_mulai   = ! empty($filters['tgl_mulai']) ? $filters['tgl_mulai'] : date('Y-m-01');
		$tgl_selesai = ! empty($filters['tgl_selesai']) ? $filters['tgl_selesai'] : $today;
		$guru_id     = ! empty($filters['guru_id']) ? (int)$filters['guru_id'] : 0;
		$kelas_id    = ! empty($filters['kelas_id']) ? (int)$filters['kelas_id'] : 0;
		$mapel_id    = ! empty($filters['mapel_id']) ? (int)$filters['mapel_id'] : 0;

		// 1. Ambil jurnal yang sudah terisi dalam rentang tanggal beserta agregasi H, S, I, A
		$this->db->select("
			j.id,
			j.id as jurnal_id,
			j.jadwal_id,
			j.tanggal,
			j.semester_id,
			j.kelas_id,
			j.mapel_id,
			j.jam_ke,
			j.guru_id,
			j.guru_asli_id,
			j.materi,
			j.catatan,
			j.dibuat_pada,
			j.diubah_pada,
			j.diubah_oleh_admin,
			k.nama as kelas_nama,
			k.tingkat as kelas_tingkat,
			m.nama as mapel_nama,
			m.kode as mapel_kode,
			g.nama as guru_nama,
			g.nip as guru_nip,
			g.foto as guru_foto,
			ga.nama as guru_asli_nama,
			gp.keterangan as keterangan_pengganti,
			COALESCE(SUM(CASE WHEN js.status = 'H' THEN 1 ELSE 0 END), 0) as total_h,
			COALESCE(SUM(CASE WHEN js.status = 'S' THEN 1 ELSE 0 END), 0) as total_s,
			COALESCE(SUM(CASE WHEN js.status = 'I' THEN 1 ELSE 0 END), 0) as total_i,
			COALESCE(SUM(CASE WHEN js.status = 'A' THEN 1 ELSE 0 END), 0) as total_a,
			COUNT(js.id) as total_siswa
		", FALSE);
		$this->db->from('jurnal j');
		$this->db->join('kelas k', 'k.id = j.kelas_id', 'left');
		$this->db->join('mapel m', 'm.id = j.mapel_id', 'left');
		$this->db->join('guru g', 'g.id = j.guru_id', 'left');
		$this->db->join('guru ga', 'ga.id = j.guru_asli_id', 'left');
		$this->db->join('guru_pengganti gp', 'gp.jadwal_id = j.jadwal_id AND gp.tanggal = j.tanggal', 'left');
		$this->db->join('jurnal_siswa js', 'js.jurnal_id = j.id', 'left');
		$this->db->where('j.tanggal >=', $tgl_mulai);
		$this->db->where('j.tanggal <=', $tgl_selesai);

		if ($guru_id > 0)
		{
			$this->db->where('j.guru_id', $guru_id);
		}
		if ($kelas_id > 0)
		{
			$this->db->where('j.kelas_id', $kelas_id);
		}
		if ($mapel_id > 0)
		{
			$this->db->where('j.mapel_id', $mapel_id);
		}

		$this->db->group_by(array(
			'j.id', 'j.jadwal_id', 'j.tanggal', 'j.semester_id', 'j.kelas_id', 'j.mapel_id',
			'j.jam_ke', 'j.guru_id', 'j.guru_asli_id', 'j.materi', 'j.catatan',
			'j.dibuat_pada', 'j.diubah_pada', 'j.diubah_oleh_admin',
			'k.nama', 'k.tingkat', 'm.nama', 'm.kode',
			'g.nama', 'g.nip', 'g.foto', 'ga.nama', 'gp.keterangan',
		));
		$this->db->order_by('j.tanggal', 'DESC');
		$this->db->order_by('j.jam_ke', 'ASC');

		$filled_rows = $this->db->get()->result();

		$all_rows = array();
		foreach ($filled_rows as $fr)
		{
			$fr->hari         = (int)date('N', strtotime($fr->tanggal));
			$fr->is_filled    = 1;
			$fr->is_pengganti = ! empty($fr->guru_asli_id);
			$all_rows[]       = $fr;
		}

		// 2. Ambil seluruh pasangan (tanggal, jadwal_id) yang sudah terisi (tanpa filter guru agar substitusi tidak memunculkan Jurnal kosong palsu)
		$filled_key_rows = $this->db->select('tanggal, jadwal_id')
		                            ->from('jurnal')
		                            ->where('tanggal >=', $tgl_mulai)
		                            ->where('tanggal <=', $tgl_selesai)
		                            ->get()
		                            ->result();

		$filled_keys = array();
		foreach ($filled_key_rows as $fkr)
		{
			$filled_keys[$fkr->tanggal . '|' . (int)$fkr->jadwal_id] = TRUE;
		}

		// 3. Kalender hari kerja efektif & semester aktif untuk slot yang belum diisi (Jurnal kosong)
		$cal       = $CI->absensi_guru_model->get_kalender_kerja_rentang($tgl_mulai, $tgl_selesai);
		$sem_aktif = $this->db->get_where('semester', array('is_active' => 1))->row();

		if ($sem_aktif && ! empty($cal['all_work_dates']))
		{
			$sem_id    = (int)$sem_aktif->id;
			$sem_start = ! empty($sem_aktif->tgl_mulai) ? $sem_aktif->tgl_mulai : '0000-01-01';
			$sem_end   = ! empty($sem_aktif->tgl_selesai) ? $sem_aktif->tgl_selesai : $today;

			// Ambil jadwal semester aktif (filter kelas & mapel saja dahulu; filter guru diterapkan setelah cek pengganti)
			$this->db->select('
				jdw.id as jadwal_id,
				jdw.semester_id,
				jdw.guru_id,
				jdw.kelas_id,
				jdw.mapel_id,
				jdw.hari,
				jdw.jam_ke,
				g.nama as guru_nama,
				g.nip as guru_nip,
				g.foto as guru_foto,
				k.nama as kelas_nama,
				k.tingkat as kelas_tingkat,
				m.nama as mapel_nama,
				m.kode as mapel_kode
			');
			$this->db->from('jadwal jdw');
			$this->db->join('guru g', 'g.id = jdw.guru_id', 'left');
			$this->db->join('kelas k', 'k.id = jdw.kelas_id', 'left');
			$this->db->join('mapel m', 'm.id = jdw.mapel_id', 'left');
			$this->db->where('jdw.semester_id', $sem_id);
			if ($kelas_id > 0)
			{
				$this->db->where('jdw.kelas_id', $kelas_id);
			}
			if ($mapel_id > 0)
			{
				$this->db->where('jdw.mapel_id', $mapel_id);
			}
			$this->db->order_by('jdw.hari', 'ASC');
			$this->db->order_by('jdw.jam_ke', 'ASC');
			$jadwal_aktif = $this->db->get()->result();

			if ( ! empty($jadwal_aktif))
			{
				$jadwal_by_hari = array();
				foreach ($jadwal_aktif as $ja)
				{
					$h = (int)$ja->hari;
					if ( ! isset($jadwal_by_hari[$h]))
					{
						$jadwal_by_hari[$h] = array();
					}
					$jadwal_by_hari[$h][] = $ja;
				}

				// Ambil daftar guru pengganti pada rentang tanggal ini
				$gp_map = array();
				if ($this->db->table_exists('guru_pengganti'))
				{
					$gp_rows = $this->db->select('
						gp.tanggal,
						gp.jadwal_id,
						gp.guru_asli_id,
						gp.guru_pengganti_id,
						gp.keterangan,
						ga.nama as guru_asli_nama,
						gpn.nama as guru_pengganti_nama,
						gpn.nip as guru_pengganti_nip,
						gpn.foto as guru_pengganti_foto
					')
					->from('guru_pengganti gp')
					->join('guru ga', 'ga.id = gp.guru_asli_id', 'left')
					->join('guru gpn', 'gpn.id = gp.guru_pengganti_id', 'left')
					->where('gp.tanggal >=', $tgl_mulai)
					->where('gp.tanggal <=', $tgl_selesai)
					->get()
					->result();

					foreach ($gp_rows as $gpr)
					{
						$gp_map[$gpr->tanggal . '|' . (int)$gpr->jadwal_id] = $gpr;
					}
				}

				foreach ($cal['all_work_dates'] as $dt_str)
				{
					// Hanya slot tanggal <= hari ini dan berada di dalam masa semester aktif
					if ($dt_str > $today || $dt_str < $sem_start || $dt_str > $sem_end)
					{
						continue;
					}

					$hari_ke = (int)date('N', strtotime($dt_str));
					if (empty($jadwal_by_hari[$hari_ke]))
					{
						continue;
					}

					foreach ($jadwal_by_hari[$hari_ke] as $jdw)
					{
						$slot_key = $dt_str . '|' . (int)$jdw->jadwal_id;
						if (isset($filled_keys[$slot_key]))
						{
							continue;
						}

						$gp = isset($gp_map[$slot_key]) ? $gp_map[$slot_key] : NULL;
						if ($gp)
						{
							$eff_guru_id   = (int)$gp->guru_pengganti_id;
							$eff_guru_nama = $gp->guru_pengganti_nama;
							$eff_guru_nip  = $gp->guru_pengganti_nip;
							$eff_guru_foto = $gp->guru_pengganti_foto;
							$guru_asli_id  = (int)$gp->guru_asli_id;
							$guru_asli_nm  = $gp->guru_asli_nama;
							$ket_pengganti = $gp->keterangan;
							$is_pengganti  = TRUE;
						}
						else
						{
							$eff_guru_id   = (int)$jdw->guru_id;
							$eff_guru_nama = $jdw->guru_nama;
							$eff_guru_nip  = $jdw->guru_nip;
							$eff_guru_foto = $jdw->guru_foto;
							$guru_asli_id  = NULL;
							$guru_asli_nm  = NULL;
							$ket_pengganti = NULL;
							$is_pengganti  = FALSE;
						}

						if ($guru_id > 0 && $eff_guru_id !== $guru_id)
						{
							continue;
						}

						$all_rows[] = (object) array(
							'id'                   => (int)$jdw->jadwal_id,
							'jurnal_id'            => 0,
							'jadwal_id'            => (int)$jdw->jadwal_id,
							'tanggal'              => $dt_str,
							'hari'                 => $hari_ke,
							'semester_id'          => (int)$jdw->semester_id,
							'kelas_id'             => (int)$jdw->kelas_id,
							'kelas_nama'           => $jdw->kelas_nama,
							'kelas_tingkat'        => $jdw->kelas_tingkat,
							'mapel_id'             => (int)$jdw->mapel_id,
							'mapel_nama'           => $jdw->mapel_nama,
							'mapel_kode'           => $jdw->mapel_kode,
							'jam_ke'               => (int)$jdw->jam_ke,
							'guru_id'              => $eff_guru_id,
							'guru_nama'            => $eff_guru_nama,
							'guru_nip'             => $eff_guru_nip,
							'guru_foto'            => $eff_guru_foto,
							'guru_asli_id'         => $guru_asli_id,
							'guru_asli_nama'       => $guru_asli_nm,
							'keterangan_pengganti' => $ket_pengganti,
							'is_pengganti'         => $is_pengganti,
							'is_filled'            => 0,
							'materi'               => '',
							'catatan'              => '',
							'diubah_oleh_admin'    => 0,
							'diubah_pada'          => NULL,
							'total_h'              => 0,
							'total_s'              => 0,
							'total_i'              => 0,
							'total_a'              => 0,
							'total_siswa'          => 0,
						);
					}
				}
			}
		}

		// 4. Kelompokkan menjadi daftar sesi memakai fungsi terstandar
		$sessions = kelompokkan_sesi($all_rows, array('mode' => 'jurnal'));

		$sum_terisi         = 0;
		$sum_sebagian       = 0;
		$sum_kosong         = 0;
		$sum_belum_hari_ini = 0;

		foreach ($sessions as $sesi)
		{
			if ($sesi->status_sesi === 'terisi')
			{
				$sesi->rekap_status       = 'terisi';
				$sesi->rekap_status_label = 'Terisi';
				$sum_terisi++;
			}
			elseif ($sesi->status_sesi === 'sebagian')
			{
				$sesi->rekap_status       = 'sebagian';
				$sesi->rekap_status_label = 'Sebagian';
				$sum_sebagian++;
			}
			else
			{
				if ($sesi->tanggal < $today)
				{
					$sesi->rekap_status       = 'kosong';
					$sesi->rekap_status_label = 'Jurnal kosong';
					$sum_kosong++;
				}
				else
				{
					$sesi->rekap_status       = 'belum';
					$sesi->rekap_status_label = 'Belum diisi';
					$sum_belum_hari_ini++;
				}
			}
		}

		return array(
			'sessions' => $sessions,
			'kalender' => $cal,
			'summary'  => array(
				'total_sesi'     => count($sessions),
				'terisi'         => $sum_terisi,
				'sebagian'       => $sum_sebagian,
				'kosong'         => $sum_kosong,
				'belum_hari_ini' => $sum_belum_hari_ini,
				'total_kosong'   => $sum_kosong + $sum_belum_hari_ini,
			),
		);
	}

	/**
	 * Ambil rincian lengkap satu sesi jurnal (rincian per jam dan daftar nama siswa per status H/S/I/A).
	 * Digunakan oleh modal detail Rekap Jurnal maupun form Koreksi Jurnal Admin.
	 *
	 * @param string $tanggal YYYY-MM-DD
	 * @param array $jadwal_ids Daftar ID jadwal dalam sesi
	 * @return array|null
	 */
	public function get_rekap_jurnal_detail_sesi($tanggal, $jadwal_ids)
	{
		$CI =& get_instance();
		$CI->load->model('jadwal_model');
		$CI->load->model('kelas_model');
		$CI->load->helper('jadwal');
		$CI->load->helper('tanggal');

		$clean_ids = array_values(array_unique(array_filter(array_map('intval', (array)$jadwal_ids), function($v) {
			return $v > 0;
		})));

		if (empty($clean_ids) || empty($tanggal))
		{
			return NULL;
		}

		$jadwal_rows = $CI->jadwal_model->get_by_ids($clean_ids);
		$jurnal_rows = $this->get_by_ids_tanggal($clean_ids, $tanggal);

		$jurnal_map = array();
		foreach ($jurnal_rows as $jr)
		{
			$jurnal_map[(int)$jr->jadwal_id] = $jr;
		}

		$gp_map = array();
		if ($this->db->table_exists('guru_pengganti'))
		{
			$gp_rows = $this->db->select('
				gp.*,
				ga.nama as guru_asli_nama,
				gpn.nama as guru_pengganti_nama
			')
			->from('guru_pengganti gp')
			->join('guru ga', 'ga.id = gp.guru_asli_id', 'left')
			->join('guru gpn', 'gpn.id = gp.guru_pengganti_id', 'left')
			->where('gp.tanggal', $tanggal)
			->where_in('gp.jadwal_id', $clean_ids)
			->get()
			->result();

			foreach ($gp_rows as $gpr)
			{
				$gp_map[(int)$gpr->jadwal_id] = $gpr;
			}
		}

		if (empty($jadwal_rows) && empty($jurnal_rows))
		{
			return NULL;
		}

		// Bangun slot terurut per jam dalam sesi
		$slots      = array();
		$rep_jurnal = NULL;
		$diubah_admin = FALSE;

		if ( ! empty($jadwal_rows))
		{
			foreach ($jadwal_rows as $jdw)
			{
				$jid    = (int)$jdw->id;
				$jrn    = isset($jurnal_map[$jid]) ? $jurnal_map[$jid] : NULL;
				$gp     = isset($gp_map[$jid]) ? $gp_map[$jid] : NULL;

				if ($jrn && $rep_jurnal === NULL)
				{
					$rep_jurnal = $jrn;
				}
				if ($jrn && ! empty($jrn->diubah_oleh_admin))
				{
					$diubah_admin = TRUE;
				}

				if ($jrn)
				{
					$eff_guru_id   = (int)$jrn->guru_id;
					$eff_guru_asli = ! empty($jrn->guru_asli_id) ? (int)$jrn->guru_asli_id : NULL;
				}
				elseif ($gp)
				{
					$eff_guru_id   = (int)$gp->guru_pengganti_id;
					$eff_guru_asli = (int)$gp->guru_asli_id;
				}
				else
				{
					$eff_guru_id   = (int)$jdw->guru_id;
					$eff_guru_asli = NULL;
				}

				$slots[] = (object) array(
					'jadwal_id'            => $jid,
					'semester_id'          => (int)$jdw->semester_id,
					'kelas_id'             => (int)$jdw->kelas_id,
					'kelas_nama'           => $jdw->kelas_nama,
					'mapel_id'             => (int)$jdw->mapel_id,
					'mapel_nama'           => $jdw->mapel_nama,
					'mapel_kode'           => $jdw->mapel_kode,
					'jam_ke'               => (int)$jdw->jam_ke,
					'guru_id'              => $eff_guru_id,
					'guru_nama'            => $gp ? $gp->guru_pengganti_nama : $jdw->guru_nama,
					'guru_asli_id'         => $eff_guru_asli,
					'guru_asli_nama'       => $gp ? $gp->guru_asli_nama : NULL,
					'keterangan_pengganti' => $gp ? $gp->keterangan : NULL,
					'is_pengganti'         => ($eff_guru_asli !== NULL),
					'jurnal_id'            => $jrn ? (int)$jrn->id : 0,
					'is_filled'            => ($jrn !== NULL),
					'materi'               => $jrn ? $jrn->materi : '',
					'catatan'              => $jrn ? (string)$jrn->catatan : '',
					'dibuat_pada'          => $jrn ? $jrn->dibuat_pada : NULL,
					'diubah_pada'          => $jrn ? $jrn->diubah_pada : NULL,
					'diubah_oleh_admin'    => ($jrn && ! empty($jrn->diubah_oleh_admin)),
				);
			}
		}
		else
		{
			foreach ($jurnal_rows as $jrn)
			{
				$det = $this->get_detail($jrn->id);
				if ($det)
				{
					if ($rep_jurnal === NULL)
					{
						$rep_jurnal = $det;
					}
					if ( ! empty($det->diubah_oleh_admin))
					{
						$diubah_admin = TRUE;
					}

					$slots[] = (object) array(
						'jadwal_id'            => (int)$det->jadwal_id,
						'semester_id'          => (int)$det->semester_id,
						'kelas_id'             => (int)$det->kelas_id,
						'kelas_nama'           => $det->kelas_nama,
						'mapel_id'             => (int)$det->mapel_id,
						'mapel_nama'           => $det->mapel_nama,
						'mapel_kode'           => $det->mapel_kode,
						'jam_ke'               => (int)$det->jam_ke,
						'guru_id'              => (int)$det->guru_id,
						'guru_nama'            => $det->guru_nama,
						'guru_asli_id'         => ! empty($det->guru_asli_id) ? (int)$det->guru_asli_id : NULL,
						'guru_asli_nama'       => $det->guru_asli_nama,
						'keterangan_pengganti' => isset($gp_map[(int)$det->jadwal_id]) ? $gp_map[(int)$det->jadwal_id]->keterangan : NULL,
						'is_pengganti'         => ! empty($det->guru_asli_id),
						'jurnal_id'            => (int)$det->id,
						'is_filled'            => TRUE,
						'materi'               => $det->materi,
						'catatan'              => (string)$det->catatan,
						'dibuat_pada'          => $det->dibuat_pada,
						'diubah_pada'          => $det->diubah_pada,
						'diubah_oleh_admin'    => ! empty($det->diubah_oleh_admin),
					);
				}
			}
		}

		if (empty($slots))
		{
			return NULL;
		}

		usort($slots, function($a, $b) {
			return (int)$a->jam_ke - (int)$b->jam_ke;
		});

		$first_slot    = $slots[0];
		$last_slot     = $slots[count($slots) - 1];
		$jam_label     = format_rentang_jam($first_slot->jam_ke, $last_slot->jam_ke);
		$total_jam     = count($slots);
		$filled_count  = 0;

		foreach ($slots as $sl)
		{
			if ($sl->is_filled)
			{
				$filled_count++;
			}
		}

		$today = date('Y-m-d');
		if ($filled_count === 0)
		{
			$status_sesi        = ($tanggal < $today) ? 'kosong' : 'belum';
			$status_sesi_label  = ($tanggal < $today) ? 'Jurnal kosong' : 'Belum diisi';
		}
		elseif ($filled_count < $total_jam)
		{
			$status_sesi        = 'sebagian';
			$status_sesi_label  = "Sebagian ({$filled_count}/{$total_jam} jam)";
		}
		else
		{
			$status_sesi        = 'terisi';
			$status_sesi_label  = 'Terisi';
		}

		// Pastikan guru_nama terisi jika $rep_jurnal punya guru yang berbeda dari jadwal (misal historis)
		if ($rep_jurnal)
		{
			$g_row = $this->db->select('nama')->get_where('guru', array('id' => (int)$rep_jurnal->guru_id))->row();
			if ($g_row)
			{
				$guru_nama_sesi = $g_row->nama;
			}
			else
			{
				$guru_nama_sesi = $first_slot->guru_nama;
			}
		}
		else
		{
			$guru_nama_sesi = $first_slot->guru_nama;
		}

		// Ambil kehadiran siswa untuk sesi ini (dari jurnal perwakilan jika ada, plus daftar siswa kelas pada tanggal tsb)
		$siswa_kelas_pada_tanggal = $CI->kelas_model->get_siswa_kelas_pada_tanggal($first_slot->kelas_id, $tanggal);
		if ( ! is_array($siswa_kelas_pada_tanggal))
		{
			$siswa_kelas_pada_tanggal = array();
		}
		$kelas_siswa_map = array();
		foreach ($siswa_kelas_pada_tanggal as $sk)
		{
			$kelas_siswa_map[(int)$sk->siswa_id] = TRUE;
		}

		$siswa_jurnal_rows = $rep_jurnal ? $this->get_siswa_jurnal((int)$rep_jurnal->id) : array();

		$siswa_grouped = array(
			'H' => array(),
			'S' => array(),
			'I' => array(),
			'A' => array(),
		);
		$saved_status = array();
		$saved_ket    = array();

		foreach ($siswa_jurnal_rows as $sjr)
		{
			$st  = in_array($sjr->status, array('H', 'S', 'I', 'A'), TRUE) ? $sjr->status : 'H';
			$sid = (int)$sjr->siswa_id;
			$saved_status[$sid] = $st;
			$saved_ket[$sid]    = (string)$sjr->keterangan;

			if ( ! isset($kelas_siswa_map[$sid]) && $sid > 0)
			{
				$siswa_kelas_pada_tanggal[] = (object)array(
					'siswa_id'   => $sid,
					'nis'        => $sjr->nis,
					'siswa_nama' => $sjr->siswa_nama,
					'jk'         => isset($sjr->jk) ? $sjr->jk : 'L',
				);
				$kelas_siswa_map[$sid] = TRUE;
			}

			$siswa_grouped[$st][] = array(
				'siswa_id'   => $sid,
				'nama'       => $sjr->siswa_nama,
				'nis'        => $sjr->nis,
				'keterangan' => (string)$sjr->keterangan,
			);
		}

		return array(
			'tanggal'              => $tanggal,
			'tanggal_indo'         => tanggal_indonesia($tanggal, TRUE),
			'jam_label'            => $jam_label,
			'kelas_id'             => (int)$first_slot->kelas_id,
			'kelas_nama'           => $first_slot->kelas_nama,
			'mapel_id'             => (int)$first_slot->mapel_id,
			'mapel_nama'           => $first_slot->mapel_nama,
			'mapel_kode'           => $first_slot->mapel_kode,
			'guru_id'              => $rep_jurnal ? (int)$rep_jurnal->guru_id : (int)$first_slot->guru_id,
			'guru_nama'            => $guru_nama_sesi,
			'is_pengganti'         => $first_slot->is_pengganti,
			'guru_asli_id'         => $first_slot->guru_asli_id,
			'guru_asli_nama'       => $first_slot->guru_asli_nama,
			'keterangan_pengganti' => $first_slot->keterangan_pengganti,
			'jadwal_ids'           => $clean_ids,
			'jadwal_ids_csv'       => implode(',', $clean_ids),
			'status_sesi'          => $status_sesi,
			'status_sesi_label'    => $status_sesi_label,
			'jumlah_jam'           => $total_jam,
			'jumlah_terisi'        => $filled_count,
			'diubah_oleh_admin'    => $diubah_admin,
			'materi'               => $rep_jurnal ? $rep_jurnal->materi : '',
			'catatan'              => $rep_jurnal ? (string)$rep_jurnal->catatan : '',
			'slots'                => $slots,
			'siswa_grouped'        => $siswa_grouped,
			'counts'               => array(
				'H'     => count($siswa_grouped['H']),
				'S'     => count($siswa_grouped['S']),
				'I'     => count($siswa_grouped['I']),
				'A'     => count($siswa_grouped['A']),
				'total' => count($siswa_jurnal_rows),
			),
			'siswa_kelas'          => $siswa_kelas_pada_tanggal,
			'saved_status'         => $saved_status,
			'saved_ket'            => $saved_ket,
		);
	}

	/**
	 * Simpan koreksi atau pengisian jurnal oleh Admin ke semua jam dalam sesi secara atomik.
	 * Menandai setiap baris dengan diubah_oleh_admin = 1.
	 *
	 * @param string $tanggal YYYY-MM-DD
	 * @param array $slots Array objek slot dari get_rekap_jurnal_detail_sesi()
	 * @param string $materi
	 * @param string $catatan
	 * @param array $siswa_records
	 * @return array ['success' => bool, 'primary_jurnal_id' => int, 'jurnal_ids' => array]
	 */
	public function simpan_koreksi_admin($tanggal, $slots, $materi, $catatan, $siswa_records)
	{
		if (empty($slots))
		{
			return array('success' => FALSE, 'primary_jurnal_id' => 0, 'jurnal_ids' => array());
		}

		$this->db->trans_start();
		$saved_ids = array();

		foreach ($slots as $slot)
		{
			$jurnal_data = array(
				'tanggal'           => $tanggal,
				'jadwal_id'         => (int)$slot->jadwal_id,
				'semester_id'       => (int)$slot->semester_id,
				'kelas_id'          => (int)$slot->kelas_id,
				'mapel_id'          => (int)$slot->mapel_id,
				'jam_ke'            => (int)$slot->jam_ke,
				'guru_id'           => (int)$slot->guru_id,
				'guru_asli_id'      => ! empty($slot->guru_asli_id) ? (int)$slot->guru_asli_id : NULL,
				'materi'            => $materi,
				'catatan'           => ($catatan !== '') ? $catatan : NULL,
				'diubah_oleh_admin' => 1,
			);

			$saved_ids[] = (int)$this->simpan_jurnal($jurnal_data, $siswa_records);
		}

		$this->db->trans_complete();

		return array(
			'success'           => $this->db->trans_status(),
			'primary_jurnal_id' => ! empty($saved_ids) ? $saved_ids[0] : 0,
			'jurnal_ids'        => $saved_ids,
		);
	}

	/**
	 * Ambil ringkasan jurnal KBM hari ini untuk Dashboard Admin & Kepala Sekolah.
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @param bool $is_hari_kerja
	 * @return array
	 */
	public function get_dashboard_jurnal_hari_ini($tanggal, $is_hari_kerja = TRUE)
	{
		if ( ! $is_hari_kerja)
		{
			return array(
				'total_sesi'      => 0,
				'jurnal_terisi'   => 0,
				'jurnal_kosong'   => 0,
				'jurnal_sebagian' => 0,
			);
		}

		$rekap = $this->get_rekap_jurnal_sesi(array(
			'tgl_mulai'   => $tanggal,
			'tgl_selesai' => $tanggal,
		));

		$summary = $rekap['summary'];

		return array(
			'total_sesi'      => (int)$summary['total_sesi'],
			'jurnal_terisi'   => (int)$summary['terisi'],
			'jurnal_kosong'   => (int)($summary['total_kosong'] + $summary['sebagian']),
			'jurnal_sebagian' => (int)$summary['sebagian'],
		);
	}
}

