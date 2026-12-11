<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Notifikasi_wa (Riwayat Notifikasi WhatsApp - Area Admin)
 *
 * Menampilkan antrean dan riwayat pengiriman notifikasi WhatsApp kehadiran siswa:
 * - Akses: Admin Utama dan Admin (Kepala Sekolah dan Guru ditolak 403).
 * - Filter rentang tanggal, filter status, pencarian nama/NIS siswa, pagination standar.
 * - Tujuan disamarkan sebagian (misal 62812****678).
 * - Aksi Kirim ulang untuk status Gagal dan Tanpa nomor (hitung ulang nomor siswa,
 *   reset status ke menunggu dan percobaan = 0, dicatat di Activity_log).
 */
#[\AllowDynamicProperties]
class Notifikasi_wa extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Riwayat Notifikasi hanya dapat diakses oleh Admin.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('notifikasi_wa_model');
		$this->load->helper('nomor');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Utama: Daftar Riwayat Notifikasi WhatsApp
	 */
	public function index()
	{
		$tgl_mulai_raw   = trim((string)($this->input->get('tgl_mulai', TRUE) ?? ''));
		$tgl_selesai_raw = trim((string)($this->input->get('tgl_selesai', TRUE) ?? ''));
		$status          = trim((string)($this->input->get('status', TRUE) ?? ''));
		$q               = trim((string)($this->input->get('q', TRUE) ?? ''));

		$default_mulai   = date('Y-m-01');
		$default_selesai = date('Y-m-d');

		$tgl_mulai   = $this->_is_valid_date($tgl_mulai_raw) ? $tgl_mulai_raw : $default_mulai;
		$tgl_selesai = $this->_is_valid_date($tgl_selesai_raw) ? $tgl_selesai_raw : $default_selesai;

		if ($tgl_mulai > $tgl_selesai)
		{
			$tmp         = $tgl_mulai;
			$tgl_mulai   = $tgl_selesai;
			$tgl_selesai = $tmp;
		}

		$allowed_status = array('menunggu', 'terkirim', 'gagal', 'tanpa_nomor');
		if ( ! in_array($status, $allowed_status, TRUE))
		{
			$status = '';
		}

		$per_page    = 10;
		$page        = max(1, (int)$this->input->get('page', TRUE));
		$total_rows  = $this->notifikasi_wa_model->count_riwayat($tgl_mulai, $tgl_selesai, $status, $q);
		$total_pages = max(1, (int)ceil($total_rows / $per_page));
		if ($page > $total_pages && $total_rows > 0)
		{
			$page = $total_pages;
		}
		$offset = ($page - 1) * $per_page;

		$rows = $this->notifikasi_wa_model->get_riwayat_paginated($tgl_mulai, $tgl_selesai, $per_page, $offset, $status, $q);

		$this->data['title']           = 'Riwayat Notifikasi WhatsApp';
		$this->data['active_url']      = 'admin/notifikasi-wa';
		$this->data['tgl_mulai']       = $tgl_mulai;
		$this->data['tgl_selesai']     = $tgl_selesai;
		$this->data['default_mulai']   = $default_mulai;
		$this->data['default_selesai'] = $default_selesai;
		$this->data['status_filter']   = $status;
		$this->data['q']               = $q;
		$this->data['rows']            = $rows;
		$this->data['page']            = $page;
		$this->data['limit']           = $per_page;
		$this->data['total_rows']      = $total_rows;
		$this->data['total_pages']     = $total_pages;

		$this->render_layout('admin', 'admin/notifikasi_wa/index', $this->data);
	}

	/**
	 * Kirim ulang satu notifikasi berstatus Gagal atau Tanpa nomor (POST dengan CSRF)
	 *
	 * @param int $id
	 */
	public function kirim_ulang($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/notifikasi-wa');
			return;
		}

		$redirect_url = $this->_build_redirect_url();
		$id           = (int)$id;
		$row          = $this->notifikasi_wa_model->get_by_id_with_siswa($id);

		if ( ! $row)
		{
			$this->session->set_flashdata('error_msg', 'Data notifikasi tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ( ! in_array($row->status, array('gagal', 'tanpa_nomor'), TRUE))
		{
			$this->session->set_flashdata('warning_msg', 'Hanya notifikasi berstatus Gagal atau Tanpa nomor yang dapat dikirim ulang.');
			redirect($redirect_url);
			return;
		}

		$now = date('Y-m-d H:i:s');

		// Cabang untuk rekap kehadiran guru ke grup (pakai pesan tersimpan, jangan susun ulang)
		if (
			(isset($row->kategori) && $row->kategori === 'rekap_guru')
			|| (isset($row->penerima) && $row->penerima === 'grup')
		)
		{
			$this->load->library('fonnte_lib');
			if ( ! $this->fonnte_lib->has_saved_group_id())
			{
				$this->session->set_flashdata('warning_msg', 'ID Grup WhatsApp belum disimpan di Pengaturan Umum.');
				redirect($redirect_url);
				return;
			}

			$this->notifikasi_wa_model->reset_for_resend($row->id, NULL, 'menunggu', NULL, $now);

			$jenis_label = ($row->jenis === 'rekap_pagi') ? 'Rekap pagi' : 'Rekap sore';
			$this->activity_log->log(
				'kirim_ulang_wa',
				'notifikasi_wa',
				"Kirim ulang notifikasi WhatsApp grup ({$jenis_label}) menggunakan isi pesan tersimpan",
				$row->id
			);

			$this->session->set_flashdata('success_msg', "Notifikasi {$jenis_label} ke Grup dijadwalkan untuk dikirim ulang.");
			redirect($redirect_url);
			return;
		}

		// Hitung ulang nomor tujuan dari data siswa saat ini (ibu lalu bapak)
		$tujuan_baru = parse_nomor_wa($row->no_hp_ibu);
		if ($tujuan_baru === NULL)
		{
			$tujuan_baru = parse_nomor_wa($row->no_hp_bapak);
		}

		if ($tujuan_baru !== NULL)
		{
			$this->notifikasi_wa_model->reset_for_resend($row->id, $tujuan_baru, 'menunggu', NULL, $now);

			$this->activity_log->log(
				'kirim_ulang_wa',
				'notifikasi_wa',
				"Kirim ulang notifikasi WhatsApp ({$row->jenis}) untuk siswa {$row->siswa_nama} ke " . samarkan_nomor_wa($tujuan_baru),
				$row->id
			);

			$this->session->set_flashdata('success_msg', "Notifikasi untuk {$row->siswa_nama} dijadwalkan untuk dikirim ulang.");
		}
		else
		{
			$ket = 'Nomor WhatsApp ibu dan bapak masih kosong atau tidak valid.';
			$this->notifikasi_wa_model->reset_for_resend($row->id, NULL, 'tanpa_nomor', $ket, $now);

			$this->activity_log->log(
				'kirim_ulang_wa',
				'notifikasi_wa',
				"Percobaan kirim ulang notifikasi WhatsApp ({$row->jenis}) untuk siswa {$row->siswa_nama}: belum ada nomor valid",
				$row->id
			);

			$this->session->set_flashdata('warning_msg', "Nomor HP ibu maupun bapak {$row->siswa_nama} masih kosong atau tidak valid. Perbarui di Data Siswa terlebih dahulu.");
		}

		redirect($redirect_url);
	}

	/**
	 * Susun URL redirect kembali dengan mempertahankan filter daftar aktif.
	 */
	private function _build_redirect_url()
	{
		$params = array();
		$tgl_mulai   = trim((string)($this->input->post('tgl_mulai_flt', TRUE) ?? ''));
		$tgl_selesai = trim((string)($this->input->post('tgl_selesai_flt', TRUE) ?? ''));
		$status      = trim((string)($this->input->post('status_flt', TRUE) ?? ''));
		$q           = trim((string)($this->input->post('q_flt', TRUE) ?? ''));
		$page        = (int)$this->input->post('page_flt', TRUE);

		if ($this->_is_valid_date($tgl_mulai)) $params['tgl_mulai'] = $tgl_mulai;
		if ($this->_is_valid_date($tgl_selesai)) $params['tgl_selesai'] = $tgl_selesai;
		if ($status !== '') $params['status'] = $status;
		if ($q !== '') $params['q'] = $q;
		if ($page > 1) $params['page'] = $page;

		$qs = ! empty($params) ? '?' . http_build_query($params) : '';
		return 'admin/notifikasi-wa' . $qs;
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD.
	 */
	private function _is_valid_date($str)
	{
		if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$str))
		{
			return FALSE;
		}

		$parts = explode('-', $str);
		return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
	}
}
