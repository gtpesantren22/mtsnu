<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Mapel
 *
 * Mengelola data pokok Mata Pelajaran.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 * Akses: Admin Utama dan Admin.
 */
#[\AllowDynamicProperties]
class Mapel extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('mapel_model');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Mata Pelajaran
	 */
	public function index()
	{
		$this->data['title']      = 'Mata Pelajaran';
		$this->data['active_url'] = 'admin/mapel';

		$q        = trim((string)$this->input->get('q', TRUE));
		$page     = max(1, (int)$this->input->get('page'));
		$limit    = 10;
		$offset   = ($page - 1) * $limit;

		$total_rows = $this->mapel_model->count_all($q);
		$list_mapel = $this->mapel_model->get_paginated($limit, $offset, $q);

		$this->data['q']           = $q;
		$this->data['page']        = $page;
		$this->data['total_rows']  = $total_rows;
		$this->data['list_mapel']  = $list_mapel;
		$this->data['limit']       = $limit;
		$this->data['total_pages'] = ceil($total_rows / $limit);

		$this->render_layout('admin', 'admin/mapel/index', $this->data);
	}

	/**
	 * Simpan atau Perbarui Data Mata Pelajaran (via Modal Form)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/mapel');
			return;
		}

		$id   = (int)$this->input->post('id');
		$kode = strtoupper(trim((string)$this->input->post('kode', TRUE)));
		$nama = trim((string)$this->input->post('nama', TRUE));

		$this->form_validation->set_rules('kode', 'Kode Mapel', 'required|trim|max_length[20]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 20 karakter.',
		));
		$this->form_validation->set_rules('nama', 'Nama Mata Pelajaran', 'required|trim|max_length[100]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 100 karakter.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/mapel');
			return;
		}

		// Cek keunikan kode mapel
		$duplicate = $this->mapel_model->get_by_kode($kode, $id);
		if ($duplicate)
		{
			$this->session->set_flashdata('error_msg', "Kode mata pelajaran '{$kode}' sudah digunakan oleh mata pelajaran '{$duplicate->nama}'.");
			redirect('admin/mapel');
			return;
		}

		$data = array(
			'kode' => $kode,
			'nama' => $nama,
		);

		if ($id > 0)
		{
			// Perbarui data
			$old = $this->mapel_model->get_by_id($id);
			if ( ! $old)
			{
				$this->session->set_flashdata('error_msg', 'Data mata pelajaran tidak ditemukan.');
				redirect('admin/mapel');
				return;
			}

			$this->mapel_model->update($id, $data);
			$this->activity_log->log('ubah', 'mapel', "Mengubah mata pelajaran dari '{$old->nama}' ({$old->kode}) menjadi '{$nama}' ({$kode})", $id);
			$this->session->set_flashdata('success_msg', "Mata pelajaran '{$nama}' berhasil diperbarui.");
		}
		else
		{
			// Tambah data baru
			$new_id = $this->mapel_model->insert($data);
			$this->activity_log->log('tambah', 'mapel', "Menambahkan mata pelajaran baru '{$nama}' ({$kode})", $new_id);
			$this->session->set_flashdata('success_msg', "Mata pelajaran '{$nama}' berhasil ditambahkan.");
		}

		redirect('admin/mapel');
	}

	/**
	 * Hapus Data Mata Pelajaran
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/mapel');
			return;
		}

		$id = (int)$id;
		$mapel = $this->mapel_model->get_by_id($id);
		if ( ! $mapel)
		{
			$this->session->set_flashdata('error_msg', 'Data mata pelajaran tidak ditemukan.');
			redirect('admin/mapel');
			return;
		}

		$check = $this->mapel_model->can_delete($id);
		if ( ! $check['can_delete'])
		{
			$this->session->set_flashdata('error_msg', $check['reason']);
			redirect('admin/mapel');
			return;
		}

		$this->mapel_model->delete($id);
		$this->activity_log->log('hapus', 'mapel', "Menghapus mata pelajaran '{$mapel->nama}' ({$mapel->kode})", $id);
		$this->session->set_flashdata('success_msg', "Mata pelajaran '{$mapel->nama}' ({$mapel->kode}) berhasil dihapus.");

		redirect('admin/mapel');
	}
}

