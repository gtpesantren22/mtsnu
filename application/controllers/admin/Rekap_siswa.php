<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Rekap_siswa (Area Admin)
 *
 * Laporan rekapitulasi kehadiran siswa gerbang (datang & pulang):
 * - Filter rentang tanggal, filter kelas, dan pencarian nama/NIS.
 * - Ringkasan per siswa: Hadir, Terlambat, Izin, Sakit, Alpa, Total Hari Kerja.
 * - Query agregasi SQL efisien & cepat berbasis indeks.
 * - Klik nama siswa untuk detail riwayat kehadiran per tanggal (Modal).
 * - Satu kontrol Ekspor: Cetak (halaman siap print) dan Excel (CSV UTF-8 BOM).
 * - Akses penuh untuk Admin Utama dan Admin.
 * Sesuai ATURAN_INDUK.md Bagian 11 & DATABASE.md.
 */
#[\AllowDynamicProperties]
class Rekap_siswa extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard: Admin Utama dan Admin diizinkan (Aturan Induk Bagian 4 & 11)
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Rekap Kehadiran Siswa hanya dapat diakses oleh Admin.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('absensi_siswa_model');
		$this->load->model('siswa_model');
		$this->load->model('kelas_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Utama: Tabel Ringkasan Rekap Kehadiran Siswa
	 */
	public function index()
	{
		$filters = $this->_resolve_filters();

		$page     = max(1, (int)$this->input->get('page', TRUE));
		$per_page = 10;

		$hari_kerja_cfg = $this->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');

		$total_rows  = $this->absensi_siswa_model->count_rekap_siswa(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$filters['q'],
			$filters['kelas_id']
		);

		$total_pages = max(1, (int)ceil($total_rows / $per_page));
		if ($page > $total_pages && $total_rows > 0)
		{
			$page = $total_pages;
		}
		$offset = ($page - 1) * $per_page;

		$rows = $this->absensi_siswa_model->get_rekap_siswa_paginated(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$per_page,
			$offset,
			$filters['q'],
			$filters['kelas_id'],
			$hari_kerja_cfg
		);

		$all_kelas = $this->kelas_model->get_all();

		$query_params = array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		);
		if ($filters['kelas_id'] > 0)
		{
			$query_params['kelas'] = $filters['kelas_id'];
		}
		if ($filters['q'] !== '')
		{
			$query_params['q'] = $filters['q'];
		}
		$qs = http_build_query($query_params);

		$this->data['title']        = 'Rekap Kehadiran Siswa';
		$this->data['active_url']   = 'admin/rekap-siswa';
		$this->data['filters']      = $filters;
		$this->data['rows']         = $rows;
		$this->data['all_kelas']    = $all_kelas;
		$this->data['page']         = $page;
		$this->data['limit']        = $per_page;
		$this->data['total_rows']   = $total_rows;
		$this->data['total_pages']  = $total_pages;
		$this->data['cetak_url']    = site_url('admin/rekap-siswa/cetak?' . $qs);
		$this->data['excel_url']    = site_url('admin/rekap-siswa/excel?' . $qs);

		$this->render_layout('admin', 'admin/rekap_siswa/index', $this->data);
	}

	/**
	 * Endpoint AJAX: Detail Kehadiran Siswa per Tanggal (Modal)
	 */
	public function detail($siswa_id = 0)
	{
		$siswa_id = (int)$siswa_id;
		$filters  = $this->_resolve_filters();

		$hari_kerja_cfg = $this->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');

		$result = $this->absensi_siswa_model->get_detail_siswa_per_tanggal(
			$siswa_id,
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$hari_kerja_cfg
		);

		if ( ! $result['siswa'])
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data siswa tidak ditemukan.')));
			return;
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array(
				'success' => TRUE,
				'siswa'   => $result['siswa'],
				'detail'  => $result['detail'],
			)));
	}

	/**
	 * Halaman Siap Print: Cetak Rekap Kehadiran Siswa
	 */
	public function cetak()
	{
		$filters        = $this->_resolve_filters();
		$hari_kerja_cfg = $this->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');

		$rows = $this->absensi_siswa_model->get_rekap_siswa_all(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$filters['q'],
			$filters['kelas_id'],
			$hari_kerja_cfg
		);

		$settings = $this->pengaturan_model->get_all();

		$kelas_nama = 'Semua Kelas';
		if ($filters['kelas_id'] > 0)
		{
			$k_info = $this->kelas_model->get_by_id($filters['kelas_id']);
			if ($k_info) $kelas_nama = 'Kelas ' . $k_info->nama;
		}

		$this->data['filters']             = $filters;
		$this->data['rows']                = $rows;
		$this->data['kelas_nama']          = $kelas_nama;
		$this->data['institution']         = $settings['nama_lembaga'] ?? 'MTs Nahdlatul Ulama';
		$this->data['institution_address'] = $settings['alamat'] ?? '';
		$this->data['institution_logo']    = $settings['logo'] ?? '';
		$this->data['kepala_sekolah']      = $settings['nama_kepala_sekolah'] ?? '';
		$this->data['dicetak_pada']        = tanggal_indonesia(date('Y-m-d'), TRUE) . ' ' . date('H:i') . ' WIB';

		$this->load->view('admin/rekap_siswa/cetak', $this->data);
	}

	/**
	 * Ekspor Excel / CSV (UTF-8 BOM agar terbaca sempurna di Microsoft Excel)
	 */
	public function excel()
	{
		$filters        = $this->_resolve_filters();
		$hari_kerja_cfg = $this->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');

		$rows = $this->absensi_siswa_model->get_rekap_siswa_all(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$filters['q'],
			$filters['kelas_id'],
			$hari_kerja_cfg
		);

		$kelas_slug = 'semua_kelas';
		if ($filters['kelas_id'] > 0)
		{
			$k_info = $this->kelas_model->get_by_id($filters['kelas_id']);
			if ($k_info) $kelas_slug = 'kelas_' . strtolower(trim($k_info->nama));
		}

		$filename = 'rekap_kehadiran_siswa_' . $kelas_slug . '_' . $filters['tgl_mulai'] . '_sd_' . $filters['tgl_selesai'] . '.csv';

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		// Tulis UTF-8 BOM
		fwrite($out, "\xEF\xBB\xBF");

		fputcsv($out, array('Laporan Rekapitulasi Kehadiran Siswa'));
		fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
		fputcsv($out, array('Filter Kelas: ' . ($filters['kelas_id'] > 0 ? $kelas_slug : 'Semua Kelas')));
		fputcsv($out, array());
		fputcsv($out, array('No', 'Nama Siswa', 'NIS', 'NISN', 'Kelas', 'Hadir Tepat', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Total Hari Kerja'));

		$no = 1;
		foreach ($rows as $r)
		{
			fputcsv($out, array(
				$no++,
				$r->nama,
				"'" . $r->nis,
				$r->nisn ? "'" . $r->nisn : '',
				'Kelas ' . $r->kelas_nama,
				(int)$r->hadir,
				(int)$r->terlambat,
				(int)$r->izin,
				(int)$r->sakit,
				(int)$r->alpa,
				(int)$r->total_hari_kerja,
			));
		}

		fclose($out);
	}

	/**
	 * Helper filter umum
	 */
	private function _resolve_filters()
	{
		$today       = date('Y-m-d');
		$default_mul = date('Y-m-01');

		$tgl_mulai   = trim((string)$this->input->get('tgl_mulai', TRUE));
		$tgl_selesai = trim((string)$this->input->get('tgl_selesai', TRUE));
		$kelas_id    = (int)$this->input->get('kelas', TRUE);
		$q           = trim((string)$this->input->get('q', TRUE));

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
			$temp = $tgl_mulai;
			$tgl_mulai = $tgl_selesai;
			$tgl_selesai = $temp;
		}

		return array(
			'tgl_mulai'   => $tgl_mulai,
			'tgl_selesai' => $tgl_selesai,
			'kelas_id'    => $kelas_id,
			'q'           => $q,
		);
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD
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
}
