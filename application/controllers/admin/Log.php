<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Log (Riwayat Aktivitas)
 *
 * Halaman hanya baca (read-only) untuk meninjau tabel log_aktivitas.
 * Sesuai Bagian 4, 8, dan 11 ATURAN_INDUK.md:
 * - Hanya dapat diakses oleh Admin Utama (admin_utama).
 * - Pencarian berdasarkan keterangan, filter rentang tanggal, dan filter pengguna.
 * - Pagination di sisi server, diurutkan dari waktu terbaru.
 * - Tidak ada fitur ubah atau hapus log.
 */
#[\AllowDynamicProperties]
class Log extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard Ketat: Hanya Admin Utama (Aturan Induk Bagian 4 & 8)
		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Halaman Riwayat Aktivitas hanya dapat diakses oleh Admin Utama.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('activity_log_model');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Utama: Daftar Riwayat Aktivitas (Hanya Baca)
	 */
	public function index()
	{
		$q               = trim((string)($this->input->get('q', TRUE) ?? ''));
		$user_id_raw     = $this->input->get('user_id', TRUE);
		$user_id         = ($user_id_raw !== NULL && $user_id_raw !== '') ? (int)$user_id_raw : 0;
		$tgl_mulai_raw   = trim((string)($this->input->get('tgl_mulai', TRUE) ?? ''));
		$tgl_selesai_raw = trim((string)($this->input->get('tgl_selesai', TRUE) ?? ''));

		if ($user_id < -1)
		{
			$user_id = 0;
		}

		$tgl_mulai   = $this->_is_valid_date($tgl_mulai_raw) ? $tgl_mulai_raw : '';
		$tgl_selesai = $this->_is_valid_date($tgl_selesai_raw) ? $tgl_selesai_raw : '';

		if ($tgl_mulai !== '' && $tgl_selesai !== '' && $tgl_mulai > $tgl_selesai)
		{
			$tmp         = $tgl_mulai;
			$tgl_mulai   = $tgl_selesai;
			$tgl_selesai = $tmp;
		}

		$per_page    = 20;
		$page        = max(1, (int)$this->input->get('page', TRUE));
		$total_rows  = $this->activity_log_model->count_filtered($q, $user_id, $tgl_mulai, $tgl_selesai);
		$total_pages = max(1, (int)ceil($total_rows / $per_page));
		if ($page > $total_pages)
		{
			$page = $total_pages;
		}
		$offset   = ($page - 1) * $per_page;
		$list_log = $this->activity_log_model->get_paginated($per_page, $offset, $q, $user_id, $tgl_mulai, $tgl_selesai);

		$query_params = array();
		if ($q !== '')
		{
			$query_params['q'] = $q;
		}
		if ($user_id !== 0)
		{
			$query_params['user_id'] = $user_id;
		}
		if ($tgl_mulai !== '')
		{
			$query_params['tgl_mulai'] = $tgl_mulai;
		}
		if ($tgl_selesai !== '')
		{
			$query_params['tgl_selesai'] = $tgl_selesai;
		}

		$this->data['title']        = 'Riwayat Aktivitas';
		$this->data['active_url']   = 'admin/log';
		$this->data['q']            = $q;
		$this->data['user_id']      = $user_id;
		$this->data['tgl_mulai']    = $tgl_mulai;
		$this->data['tgl_selesai']  = $tgl_selesai;
		$this->data['has_filter']   = ($q !== '' || $user_id !== 0 || $tgl_mulai !== '' || $tgl_selesai !== '');
		$this->data['user_options'] = $this->activity_log_model->get_user_filter_options();
		$this->data['list_log']     = $list_log;
		$this->data['page']         = $page;
		$this->data['per_page']     = $per_page;
		$this->data['total_rows']   = $total_rows;
		$this->data['total_pages']  = $total_pages;
		$this->data['query_params'] = $query_params;

		$this->render('admin/log/index', $this->data);
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD dan keabsahan kalender
	 *
	 * @param string $date_str
	 * @return bool
	 */
	private function _is_valid_date($date_str)
	{
		if ( ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$date_str, $m))
		{
			return FALSE;
		}
		return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
	}
}

