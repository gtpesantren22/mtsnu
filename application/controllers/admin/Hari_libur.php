<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Hari Libur (Admin Utama)
 *
 * Mengelola kalender hari libur sekolah (tabel hari_libur).
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md serta DATABASE.md:
 * - Hanya dapat diakses oleh Admin Utama
 * - Pola daftar dengan pagination server dan pencarian
 * - Modal form tambah dan ubah (tgl_mulai, tgl_selesai, keterangan)
 * - Semua aksi dicatat di Activity_log
 */
#[\AllowDynamicProperties]
class Hari_libur extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard Ketat: Hanya Admin Utama (Aturan Induk Bagian 4)
		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Halaman hari libur hanya dapat diakses oleh Admin Utama.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('hari_libur_model');
		$this->load->helper('tanggal');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Hari Libur
	 */
	public function index()
	{
		$q      = trim((string)($this->input->get('q', TRUE) ?? ''));
		$page   = max(1, (int)$this->input->get('page', TRUE));
		$limit  = 10;
		$offset = ($page - 1) * $limit;

		$total_rows  = $this->hari_libur_model->count_all($q);
		$list_libur  = $this->hari_libur_model->get_paginated($limit, $offset, $q);
		$total_pages = ceil($total_rows / $limit);

		$this->data['title']       = 'Hari Libur Sekolah';
		$this->data['active_url']  = 'admin/libur';
		$this->data['list_libur']  = $list_libur;
		$this->data['q']           = $q;
		$this->data['page']        = $page;
		$this->data['limit']       = $limit;
		$this->data['total_rows']  = $total_rows;
		$this->data['total_pages'] = $total_pages;

		$this->render('admin/hari_libur/index', $this->data);
	}

	/**
	 * Simpan Data Hari Libur (Tambah Baru atau Ubah)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/libur');
			return;
		}

		$id          = (int)$this->input->post('id', TRUE);
		$tgl_mulai   = trim((string)$this->input->post('tgl_mulai', TRUE));
		$tgl_selesai = trim((string)$this->input->post('tgl_selesai', TRUE));
		$keterangan  = trim((string)$this->input->post('keterangan', TRUE));

		if (empty($tgl_selesai))
		{
			$tgl_selesai = $tgl_mulai;
		}

		// Validasi dasar
		if (empty($tgl_mulai) || empty($keterangan))
		{
			$this->session->set_flashdata('error_msg', 'Tanggal mulai dan keterangan hari libur wajib diisi.');
			redirect('admin/libur');
			return;
		}

		// Validasi format tanggal YYYY-MM-DD
		if ( ! $this->_is_valid_date($tgl_mulai) || ! $this->_is_valid_date($tgl_selesai))
		{
			$this->session->set_flashdata('error_msg', 'Format tanggal tidak valid.');
			redirect('admin/libur');
			return;
		}

		// Validasi urutan tanggal
		if ($tgl_selesai < $tgl_mulai)
		{
			$this->session->set_flashdata('error_msg', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
			redirect('admin/libur');
			return;
		}

		$data = array(
			'tgl_mulai'   => $tgl_mulai,
			'tgl_selesai' => $tgl_selesai,
			'keterangan'  => substr($keterangan, 0, 100),
		);

		if ($id > 0)
		{
			$old = $this->hari_libur_model->get_by_id($id);
			if ( ! $old)
			{
				$this->session->set_flashdata('error_msg', 'Data hari libur tidak ditemukan.');
				redirect('admin/libur');
				return;
			}

			// Mode Ubah
			$this->hari_libur_model->update($id, $data);
			$this->activity_log->log(
				'ubah',
				'hari_libur',
				"Memperbarui hari libur: {$keterangan} ({$tgl_mulai} s.d. {$tgl_selesai})",
				$id
			);
			$this->session->set_flashdata('success_msg', "Data hari libur '{$keterangan}' berhasil diperbarui.");
		}
		else
		{
			// Mode Tambah
			$new_id = $this->hari_libur_model->insert($data);
			$this->activity_log->log(
				'tambah',
				'hari_libur',
				"Menambahkan hari libur: {$keterangan} ({$tgl_mulai} s.d. {$tgl_selesai})",
				$new_id
			);
			$this->session->set_flashdata('success_msg', "Hari libur '{$keterangan}' berhasil ditambahkan.");
		}

		redirect('admin/libur');
	}

	/**
	 * Endpoint JSON untuk Pre-fill Modal Ubah
	 *
	 * @param int $id
	 */
	public function get_json($id)
	{
		$libur = $this->hari_libur_model->get_by_id($id);
		if ( ! $libur)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data hari libur tidak ditemukan.')));
			return;
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('success' => TRUE, 'data' => $libur)));
	}

	/**
	 * Hapus Data Hari Libur
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/libur');
			return;
		}

		$id    = (int)$id;
		$libur = $this->hari_libur_model->get_by_id($id);
		if ( ! $libur)
		{
			$this->session->set_flashdata('error_msg', 'Data hari libur tidak ditemukan.');
			redirect('admin/libur');
			return;
		}

		$keterangan_log = "Menghapus data hari libur: {$libur->keterangan} ({$libur->tgl_mulai} s.d. {$libur->tgl_selesai})";
		$this->hari_libur_model->delete($id);
		$this->activity_log->log('hapus', 'hari_libur', $keterangan_log, $id);

		$this->session->set_flashdata('success_msg', "Hari libur '{$libur->keterangan}' berhasil dihapus.");
		redirect('admin/libur');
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

