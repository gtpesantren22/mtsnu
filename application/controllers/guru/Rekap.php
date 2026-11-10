<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rekap Controller (Area Kepala Sekolah)
 *
 * Menu Rekap khusus Kepala Sekolah (hanya lihat & ekspor, tanpa Koreksi):
 * - Tab Kehadiran: rekap per guru + klik nama untuk rincian per tanggal.
 * - Tab Jurnal KBM: rekap per sesi + klik baris/kartu untuk modal rincian per jam & nama siswa per status.
 * - Guru biasa ditolak dengan 403 Forbidden (guru memakai menu Riwayat).
 */
#[\AllowDynamicProperties]
class Rekap extends Guru_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard Ketat: Hanya Kepala Sekolah yang boleh mengakses menu Rekap
		if ($this->session->userdata('role') !== 'kepsek')
		{
			show_error('Akses Ditolak (403 Forbidden): Menu Rekap hanya dapat diakses oleh Kepala Sekolah.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('absensi_guru_model');
		$this->load->model('jurnal_model');
		$this->load->model('guru_model');
		$this->load->model('kelas_model');
		$this->load->model('mapel_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD
	 *
	 * @param string $date_str
	 * @return bool
	 */
	private function _is_valid_date($date_str)
	{
		if (empty($date_str) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_str))
		{
			return FALSE;
		}
		$dt = DateTime::createFromFormat('Y-m-d', $date_str);
		return ($dt && $dt->format('Y-m-d') === $date_str);
	}

	/**
	 * Ambil dan validasi filter umum
	 *
	 * @return array
	 */
	private function _resolve_filters()
	{
		$today       = date('Y-m-d');
		$default_mul = date('Y-m-01');

		$tgl_mulai   = trim((string)$this->input->get('tgl_mulai', TRUE));
		$tgl_selesai = trim((string)$this->input->get('tgl_selesai', TRUE));
		$guru_id     = (int)$this->input->get('guru_id', TRUE);
		$kelas_id    = (int)$this->input->get('kelas_id', TRUE);
		$mapel_id    = (int)$this->input->get('mapel_id', TRUE);

		if ( ! $this->_is_valid_date($tgl_mulai))
		{
			$tgl_mulai = $default_mul;
		}
		if ( ! $this->_is_valid_date($tgl_selesai))
		{
			$tgl_selesai = $today;
		}

		if ($tgl_mulai > $tgl_selesai)
		{
			$tmp         = $tgl_mulai;
			$tgl_mulai   = $tgl_selesai;
			$tgl_selesai = $tmp;
		}

		$dt_start = new DateTime($tgl_mulai);
		$dt_end   = new DateTime($tgl_selesai);
		if ((int)$dt_start->diff($dt_end)->days > 365)
		{
			$dt_clamped = clone $dt_end;
			$dt_clamped->modify('-365 days');
			$tgl_mulai  = $dt_clamped->format('Y-m-d');
		}

		return array(
			'tgl_mulai'   => $tgl_mulai,
			'tgl_selesai' => $tgl_selesai,
			'guru_id'     => max(0, $guru_id),
			'kelas_id'    => max(0, $kelas_id),
			'mapel_id'    => max(0, $mapel_id),
		);
	}

	/**
	 * Parse daftar jadwal_ids CSV
	 *
	 * @param string $csv
	 * @return array
	 */
	private function _parse_jadwal_ids($csv)
	{
		$parts = explode(',', (string)$csv);
		$ids   = array();
		foreach ($parts as $p)
		{
			$v = (int)trim($p);
			if ($v > 0)
			{
				$ids[] = $v;
			}
		}
		return array_values(array_unique($ids));
	}

	/**
	 * Lindungi sel CSV dari formula injection Excel
	 *
	 * @param mixed $val
	 * @return string
	 */
	private function _csv_cell($val)
	{
		$str = (string)$val;
		$str = str_replace(array("\r\n", "\r", "\n"), ' ', $str);
		if ($str !== '' && in_array($str[0], array('=', '+', '-', '@', "\t"), TRUE))
		{
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Ambil daftar opsi guru & kepsek
	 *
	 * @return array
	 */
	private function _get_guru_semua_options()
	{
		$all = $this->guru_model->get_all(FALSE);
		$ops = array();
		foreach ($all as $g)
		{
			if (in_array($g->jabatan, array('guru', 'kepsek'), TRUE))
			{
				$ops[] = $g;
			}
		}
		return $ops;
	}

	/**
	 * Halaman utama Menu Rekap Kepala Sekolah (Tab Kehadiran & Jurnal KBM)
	 */
	public function index()
	{
		$tab = trim((string)$this->input->get('tab', TRUE));
		if ( ! in_array($tab, array('kehadiran', 'jurnal'), TRUE))
		{
			$tab = 'kehadiran';
		}

		$filters  = $this->_resolve_filters();
		$per_page = 15;
		$page     = max(1, (int)$this->input->get('page', TRUE));

		$query_params = array(
			'tab'         => $tab,
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		);
		if ($filters['guru_id'] > 0)
		{
			$query_params['guru_id'] = $filters['guru_id'];
		}

		$data = array(
			'title'         => 'Rekapitulasi',
			'active_tab'    => 'rekap',
			'tab'           => $tab,
			'filters'       => $filters,
			'guru_options'  => ($tab === 'jurnal') ? $this->guru_model->get_guru_pengajar(FALSE) : $this->_get_guru_semua_options(),
			'kelas_options' => ($tab === 'jurnal') ? $this->kelas_model->get_all(0) : array(),
			'mapel_options' => ($tab === 'jurnal') ? $this->mapel_model->get_all() : array(),
			'per_page'      => $per_page,
		);

		if ($tab === 'kehadiran')
		{
			$rekap      = $this->absensi_guru_model->get_rekap_kehadiran($filters['tgl_mulai'], $filters['tgl_selesai'], $filters['guru_id']);
			$all_rows   = $rekap['rows'];
			$total_rows = count($all_rows);
			$total_pages = max(1, (int)ceil($total_rows / $per_page));
			if ($page > $total_pages)
			{
				$page = $total_pages;
			}
			$offset = ($page - 1) * $per_page;

			$qs_export = http_build_query(array_filter(array(
				'tgl_mulai'   => $filters['tgl_mulai'],
				'tgl_selesai' => $filters['tgl_selesai'],
				'guru_id'     => $filters['guru_id'] > 0 ? $filters['guru_id'] : NULL,
			)));

			$data['kehadiran_rows']    = array_slice($all_rows, $offset, $per_page);
			$data['kehadiran_summary'] = $rekap['summary'];
			$data['total_rows']        = $total_rows;
			$data['total_pages']       = $total_pages;
			$data['page']              = $page;
			$data['query_params']      = $query_params;
			$data['cetak_url']         = site_url('guru/rekap/kehadiran-cetak?' . $qs_export);
			$data['excel_url']         = site_url('guru/rekap/kehadiran-excel?' . $qs_export);
		}
		else
		{
			if ($filters['kelas_id'] > 0)
			{
				$query_params['kelas_id'] = $filters['kelas_id'];
			}
			if ($filters['mapel_id'] > 0)
			{
				$query_params['mapel_id'] = $filters['mapel_id'];
			}

			$rekap       = $this->jurnal_model->get_rekap_jurnal_sesi($filters);
			$all_sesi    = $rekap['sessions'];
			$total_rows  = count($all_sesi);
			$total_pages = max(1, (int)ceil($total_rows / $per_page));
			if ($page > $total_pages)
			{
				$page = $total_pages;
			}
			$offset = ($page - 1) * $per_page;

			$qs_export = http_build_query(array_filter(array(
				'tgl_mulai'   => $filters['tgl_mulai'],
				'tgl_selesai' => $filters['tgl_selesai'],
				'guru_id'     => $filters['guru_id'] > 0 ? $filters['guru_id'] : NULL,
				'kelas_id'    => $filters['kelas_id'] > 0 ? $filters['kelas_id'] : NULL,
				'mapel_id'    => $filters['mapel_id'] > 0 ? $filters['mapel_id'] : NULL,
			)));

			$data['jurnal_sessions'] = array_slice($all_sesi, $offset, $per_page);
			$data['jurnal_summary']  = $rekap['summary'];
			$data['total_rows']      = $total_rows;
			$data['total_pages']     = $total_pages;
			$data['page']            = $page;
			$data['query_params']    = $query_params;
			$data['cetak_url']       = site_url('guru/rekap/jurnal-cetak?' . $qs_export);
			$data['excel_url']       = site_url('guru/rekap/jurnal-excel?' . $qs_export);
		}

		return $this->render('guru/rekap/index', $data);
	}

	/**
	 * Pintasan route ke tab Jurnal KBM
	 */
	public function jurnal()
	{
		$params        = $this->input->get(NULL, TRUE);
		$params        = is_array($params) ? $params : array();
		$params['tab'] = 'jurnal';
		redirect('guru/rekap?' . http_build_query($params));
	}

	/**
	 * Detail kehadiran per tanggal untuk satu guru (hanya lihat)
	 *
	 * @param int $guru_id
	 */
	public function kehadiran_detail($guru_id = 0)
	{
		$guru_id = (int)$guru_id;
		$filters = $this->_resolve_filters();
		$detail  = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
			$guru_id,
			$filters['tgl_mulai'],
			$filters['tgl_selesai']
		);

		if ( ! $detail)
		{
			$this->session->set_flashdata('error_msg', 'Data guru tidak ditemukan.');
			redirect('guru/rekap?tab=kehadiran');
		}

		$qs_back = http_build_query(array(
			'tab'         => 'kehadiran',
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		));

		$qs_detail = http_build_query(array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
			'guru_id'     => $guru_id,
			'mode'        => 'detail',
		));

		$data = array(
			'title'      => 'Detail Kehadiran',
			'active_tab' => 'rekap',
			'filters'    => $filters,
			'detail'     => $detail,
			'back_url'   => site_url('guru/rekap?' . $qs_back),
			'cetak_url'  => site_url('guru/rekap/kehadiran-cetak?' . $qs_detail),
			'excel_url'  => site_url('guru/rekap/kehadiran-excel?' . $qs_detail),
		);

		return $this->render('guru/rekap/kehadiran_detail', $data);
	}

	/**
	 * Endpoint JSON rincian sesi jurnal (hanya lihat, tanpa Koreksi)
	 */
	public function jurnal_detail()
	{
		$this->output->set_content_type('application/json');

		$tanggal    = trim((string)$this->input->get('tanggal', TRUE));
		$jadwal_csv = trim((string)$this->input->get('jadwal_ids', TRUE));
		$jadwal_ids = $this->_parse_jadwal_ids($jadwal_csv);

		if ( ! $this->_is_valid_date($tanggal) || empty($jadwal_ids))
		{
			$this->output->set_output(json_encode(array(
				'success' => FALSE,
				'message' => 'Parameter sesi jurnal tidak valid.',
			)));
			return;
		}

		$detail = $this->jurnal_model->get_rekap_jurnal_detail_sesi($tanggal, $jadwal_ids);
		if ( ! $detail)
		{
			$this->output->set_output(json_encode(array(
				'success' => FALSE,
				'message' => 'Data detail sesi jurnal tidak ditemukan.',
			)));
			return;
		}

		$siswa_terdaftar = array();
		if ($detail['counts']['total'] === 0 && ! empty($detail['siswa_kelas']))
		{
			foreach ($detail['siswa_kelas'] as $sw)
			{
				$siswa_terdaftar[] = array(
					'siswa_id' => (int)$sw->siswa_id,
					'nama'     => $sw->siswa_nama,
					'nis'      => $sw->nis,
				);
			}
		}

		$slots_out = array();
		foreach ($detail['slots'] as $sl)
		{
			$slots_out[] = array(
				'jam_ke'            => (int)$sl->jam_ke,
				'is_filled'         => (bool)$sl->is_filled,
				'status_label'      => $sl->is_filled ? 'Terisi' : (($tanggal < date('Y-m-d')) ? 'Jurnal kosong' : 'Belum diisi'),
				'materi'            => $sl->materi,
				'diubah_oleh_admin' => (bool)$sl->diubah_oleh_admin,
				'dibuat_pada'       => $sl->dibuat_pada ? date('d/m/Y H:i', strtotime($sl->dibuat_pada)) : NULL,
				'diubah_pada'       => $sl->diubah_pada ? date('d/m/Y H:i', strtotime($sl->diubah_pada)) : NULL,
			);
		}

		$this->output->set_output(json_encode(array(
			'success' => TRUE,
			'data'    => array(
				'tanggal'              => $detail['tanggal'],
				'tanggal_indo'         => $detail['tanggal_indo'],
				'jam_label'            => $detail['jam_label'],
				'kelas_nama'           => $detail['kelas_nama'],
				'mapel_nama'           => $detail['mapel_nama'],
				'guru_nama'            => $detail['guru_nama'],
				'is_pengganti'         => (bool)$detail['is_pengganti'],
				'guru_asli_nama'       => $detail['guru_asli_nama'],
				'keterangan_pengganti' => $detail['keterangan_pengganti'],
				'status_sesi'          => $detail['status_sesi'],
				'status_sesi_label'    => $detail['status_sesi_label'],
				'diubah_oleh_admin'    => (bool)$detail['diubah_oleh_admin'],
				'materi'               => $detail['materi'],
				'catatan'              => $detail['catatan'],
				'counts'               => $detail['counts'],
				'slots'                => $slots_out,
				'siswa_grouped'        => $detail['siswa_grouped'],
				'siswa_terdaftar'      => $siswa_terdaftar,
			),
		)));
	}

	/**
	 * Cetak Rekap Kehadiran (menggunakan view cetak standar)
	 */
	public function kehadiran_cetak()
	{
		$filters  = $this->_resolve_filters();
		$mode     = trim((string)$this->input->get('mode', TRUE));
		$settings = $this->pengaturan_model->get_all();

		$view_data = array(
			'filters'             => $filters,
			'mode'                => $mode,
			'institution'         => ! empty($settings['nama_lembaga']) ? $settings['nama_lembaga'] : 'MTs Nahdlatul Ulama',
			'institution_address' => ! empty($settings['alamat']) ? $settings['alamat'] : '',
			'institution_logo'    => ! empty($settings['logo']) ? $settings['logo'] : '',
			'kepala_sekolah'      => ! empty($settings['nama_kepala_sekolah']) ? $settings['nama_kepala_sekolah'] : '',
			'dicetak_pada'        => tanggal_indonesia(date('Y-m-d'), TRUE) . ' ' . date('H:i') . ' WIB',
		);

		if ($mode === 'detail' && $filters['guru_id'] > 0)
		{
			$detail = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
				$filters['guru_id'],
				$filters['tgl_mulai'],
				$filters['tgl_selesai']
			);
			if ( ! $detail)
			{
				show_404();
				return;
			}
			$view_data['detail'] = $detail;
		}
		else
		{
			$view_data['rekap'] = $this->absensi_guru_model->get_rekap_kehadiran(
				$filters['tgl_mulai'],
				$filters['tgl_selesai'],
				$filters['guru_id']
			);
		}

		$this->load->view('admin/rekap_kehadiran/cetak', $view_data);
	}

	/**
	 * Ekspor Excel (CSV UTF-8 BOM) Rekap Kehadiran
	 */
	public function kehadiran_excel()
	{
		$filters = $this->_resolve_filters();
		$mode    = trim((string)$this->input->get('mode', TRUE));

		if ($mode === 'detail' && $filters['guru_id'] > 0)
		{
			$detail = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
				$filters['guru_id'],
				$filters['tgl_mulai'],
				$filters['tgl_selesai']
			);
			if ( ! $detail)
			{
				show_404();
				return;
			}

			$slug     = url_title($detail['guru']->nama, '-', TRUE);
			$filename = 'detail-kehadiran-' . ($slug ? $slug : $filters['guru_id']) . '-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';

			header('Content-Type: text/csv; charset=UTF-8');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Pragma: no-cache');
			header('Expires: 0');

			$out = fopen('php://output', 'w');
			fwrite($out, "\xEF\xBB\xBF");
			fputcsv($out, array('Detail Kehadiran: ' . $this->_csv_cell($detail['guru']->nama)));
			fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
			fputcsv($out, array());
			fputcsv($out, array('No', 'Tanggal', 'Status', 'Jam Datang', 'Jam Pulang', 'Keterangan'));

			$no = 1;
			foreach ($detail['details'] as $row)
			{
				fputcsv($out, array(
					$no++,
					$this->_csv_cell(tanggal_indonesia($row->tanggal, TRUE)),
					$this->_csv_cell($row->status_label),
					$row->jam_datang ? date('H:i', strtotime($row->jam_datang)) : '',
					$row->jam_pulang ? date('H:i', strtotime($row->jam_pulang)) : '',
					$this->_csv_cell((string)$row->keterangan),
				));
			}

			fclose($out);
			return;
		}

		$rekap    = $this->absensi_guru_model->get_rekap_kehadiran($filters['tgl_mulai'], $filters['tgl_selesai'], $filters['guru_id']);
		$filename = 'rekap-kehadiran-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF");
		fputcsv($out, array('Rekap Kehadiran Guru dan Kepala Sekolah'));
		fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
		fputcsv($out, array());
		fputcsv($out, array('No', 'Nama', 'NIP', 'Jabatan', 'Hadir', 'Terlambat', 'Izin/Sakit/Dinas', 'Alpa'));

		$no = 1;
		foreach ($rekap['rows'] as $row)
		{
			$jabatan = ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru';
			fputcsv($out, array(
				$no++,
				$this->_csv_cell($row->guru_nama),
				$this->_csv_cell((string)$row->guru_nip),
				$this->_csv_cell($jabatan),
				(int)$row->hadir,
				(int)$row->terlambat,
				(int)$row->izin_sakit_dinas,
				(int)$row->alpa,
			));
		}

		fclose($out);
	}

	/**
	 * Cetak Rekap Jurnal KBM (menggunakan view cetak standar)
	 */
	public function jurnal_cetak()
	{
		$filters  = $this->_resolve_filters();
		$rekap    = $this->jurnal_model->get_rekap_jurnal_sesi($filters);
		$settings = $this->pengaturan_model->get_all();

		$filter_labels = array();
		if ($filters['guru_id'] > 0)
		{
			$g = $this->guru_model->get_by_id($filters['guru_id']);
			if ($g) $filter_labels[] = 'Guru: ' . $g->nama;
		}
		if ($filters['kelas_id'] > 0)
		{
			$k = $this->kelas_model->get_by_id($filters['kelas_id']);
			if ($k) $filter_labels[] = 'Kelas: ' . $k->nama;
		}
		if ($filters['mapel_id'] > 0)
		{
			$m = $this->mapel_model->get_by_id($filters['mapel_id']);
			if ($m) $filter_labels[] = 'Mapel: ' . $m->nama;
		}

		$data = array(
			'filters'             => $filters,
			'filter_labels'       => $filter_labels,
			'sessions'            => $rekap['sessions'],
			'summary'             => $rekap['summary'],
			'institution'         => ! empty($settings['nama_lembaga']) ? $settings['nama_lembaga'] : 'MTs Nahdlatul Ulama',
			'institution_address' => ! empty($settings['alamat']) ? $settings['alamat'] : '',
			'institution_logo'    => ! empty($settings['logo']) ? $settings['logo'] : '',
			'kepala_sekolah'      => ! empty($settings['nama_kepala_sekolah']) ? $settings['nama_kepala_sekolah'] : '',
			'dicetak_pada'        => tanggal_indonesia(date('Y-m-d'), TRUE) . ' ' . date('H:i') . ' WIB',
		);

		$this->load->view('admin/rekap_jurnal/cetak', $data);
	}

	/**
	 * Ekspor Excel (CSV UTF-8 BOM) Rekap Jurnal KBM
	 */
	public function jurnal_excel()
	{
		$filters  = $this->_resolve_filters();
		$rekap    = $this->jurnal_model->get_rekap_jurnal_sesi($filters);
		$filename = 'rekap-jurnal-kbm-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF");

		fputcsv($out, array('Rekap Jurnal Kegiatan Belajar Mengajar (KBM)'));
		fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
		fputcsv($out, array());
		fputcsv($out, array('No', 'Tanggal', 'Jam', 'Kelas', 'Mata Pelajaran', 'Guru', 'Status', 'Materi Pembelajaran', 'H', 'S', 'I', 'A', 'Keterangan Pengganti'));

		$no = 1;
		foreach ($rekap['sessions'] as $sesi)
		{
			$ket_pengganti = '';
			if ( ! empty($sesi->is_pengganti))
			{
				$ket_pengganti = 'Menggantikan ' . ($sesi->guru_asli_nama ? $sesi->guru_asli_nama : 'Guru Asli');
				if ( ! empty($sesi->keterangan_pengganti))
				{
					$ket_pengganti .= ' (' . $sesi->keterangan_pengganti . ')';
				}
			}

			fputcsv($out, array(
				$no++,
				$this->_csv_cell(tanggal_indonesia($sesi->tanggal, TRUE)),
				$this->_csv_cell($sesi->jam_label),
				$this->_csv_cell($sesi->kelas_nama),
				$this->_csv_cell($sesi->mapel_nama),
				$this->_csv_cell($sesi->guru_nama),
				$this->_csv_cell($sesi->rekap_status_label),
				$this->_csv_cell(($sesi->jumlah_terisi > 0) ? (string)$sesi->materi : ''),
				(int)$sesi->total_h,
				(int)$sesi->total_s,
				(int)$sesi->total_i,
				(int)$sesi->total_a,
				$this->_csv_cell($ket_pengganti),
			));
		}

		fclose($out);
	}
}

