<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Kelas
 *
 * Mengelola data rombongan belajar / kelas per tahun pelajaran (CRUD, pola daftar)
 * serta pengelolaan penempatan siswa, mutasi pindah kelas, dan pengeluaran siswa dengan riwayat utuh.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 * Akses: Admin Utama dan Admin.
 */
#[\AllowDynamicProperties]
class Kelas extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('kelas_model');
		$this->load->model('tahun_pelajaran_model');
		$this->load->model('siswa_model');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Rombongan Belajar / Kelas
	 * Menampilkan daftar kelas dengan satu filter tahun pelajaran & pencarian.
	 */
	public function index()
	{
		$this->data['title']      = 'Rombongan Belajar';
		$this->data['active_url'] = 'admin/kelas';

		$q      = trim((string)$this->input->get('q', TRUE));
		$tp_flt = (int)$this->input->get('tp', TRUE);
		$page   = max(1, (int)$this->input->get('page'));
		$limit  = 10;
		$offset = ($page - 1) * $limit;

		$total_rows = $this->kelas_model->count_all($q, $tp_flt);
		$list_kelas = $this->kelas_model->get_paginated($limit, $offset, $q, $tp_flt);

		$all_tp = $this->tahun_pelajaran_model->get_all();

		$this->data['q']          = $q;
		$this->data['tp_filter']  = $tp_flt;
		$this->data['all_tp']     = $all_tp;
		$this->data['page']       = $page;
		$this->data['total_rows'] = $total_rows;
		$this->data['list_kelas'] = $list_kelas;
		$this->data['limit']      = $limit;
		$this->data['total_pages']= ceil($total_rows / $limit);

		$this->render_layout('admin', 'admin/kelas/index', $this->data);
	}

	/**
	 * Simpan atau Perbarui Data Kelas (CRUD)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kelas');
			return;
		}

		$id                 = (int)$this->input->post('id');
		$tahun_pelajaran_id = (int)$this->input->post('tahun_pelajaran_id');
		$nama               = trim((string)$this->input->post('nama', TRUE));
		$tingkat            = trim((string)$this->input->post('tingkat', TRUE));

		$this->form_validation->set_rules('tahun_pelajaran_id', 'Tahun Pelajaran', 'required|numeric', array(
			'required' => 'Tahun Pelajaran wajib dipilih.',
		));
		$this->form_validation->set_rules('nama', 'Nama Kelas', 'required|max_length[30]', array(
			'required'   => 'Nama Kelas wajib diisi.',
			'max_length' => 'Nama Kelas maksimal 30 karakter.',
		));
		$this->form_validation->set_rules('tingkat', 'Tingkat / Jenjang', 'max_length[10]', array(
			'max_length' => 'Tingkat maksimal 10 karakter.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/kelas');
			return;
		}

		// Validasi: Nama kelas tidak boleh kembar di tahun pelajaran yang sama
		if ( ! $this->kelas_model->is_nama_unique($nama, $tahun_pelajaran_id, $id))
		{
			$tp = $this->tahun_pelajaran_model->get_by_id($tahun_pelajaran_id);
			$tp_nama = $tp ? $tp->nama : '';
			$this->session->set_flashdata('error_msg', "Nama kelas '{$nama}' sudah ada pada Tahun Pelajaran {$tp_nama}. Nama kelas harus unik dalam satu tahun ajaran.");
			redirect('admin/kelas');
			return;
		}

		$data = array(
			'tahun_pelajaran_id' => $tahun_pelajaran_id,
			'nama'               => $nama,
			'tingkat'            => $tingkat ? $tingkat : NULL,
		);

		if ($id > 0)
		{
			$old_kelas = $this->kelas_model->get_by_id($id);
			if ( ! $old_kelas)
			{
				$this->session->set_flashdata('error_msg', 'Data kelas tidak ditemukan.');
				redirect('admin/kelas');
				return;
			}

			$this->kelas_model->update($id, $data);
			$this->activity_log->log('ubah', 'kelas', "Memperbarui rombongan belajar: Kelas {$nama} (Tingkat: {$tingkat})", $id);
			$this->session->set_flashdata('success_msg', "Data Kelas '{$nama}' berhasil diperbarui.");
		}
		else
		{
			$new_id = $this->kelas_model->insert($data);
			$this->activity_log->log('tambah', 'kelas', "Menambahkan rombongan belajar baru: Kelas {$nama} (Tingkat: {$tingkat})", $new_id);
			$this->session->set_flashdata('success_msg', "Data Kelas '{$nama}' berhasil ditambahkan.");
		}

		redirect('admin/kelas');
	}

	/**
	 * Endpoint JSON untuk pre-fill Form Ubah Kelas Modal
	 *
	 * @param int $id
	 */
	public function get_json($id)
	{
		$kelas = $this->kelas_model->get_by_id($id);
		if ( ! $kelas)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data kelas tidak ditemukan.')));
			return;
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('success' => TRUE, 'data' => $kelas)));
	}

	/**
	 * Hapus Data Kelas dengan Proteksi Integritas
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kelas');
			return;
		}

		$id    = (int)$id;
		$kelas = $this->kelas_model->get_by_id($id);
		if ( ! $kelas)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas tidak ditemukan.');
			redirect('admin/kelas');
			return;
		}

		$cek = $this->kelas_model->can_delete($id);
		if ( ! $cek['can_delete'])
		{
			$this->session->set_flashdata('error_msg', $cek['reason']);
			redirect('admin/kelas');
			return;
		}

		$nama = $kelas->nama;
		$this->kelas_model->delete($id);
		$this->activity_log->log('hapus', 'kelas', "Menghapus rombongan belajar: Kelas {$nama}", $id);
		$this->session->set_flashdata('success_msg', "Kelas '{$nama}' berhasil dihapus.");

		redirect('admin/kelas');
	}

	/**
	 * Halaman Detail Kelas & Pengelolaan Siswa
	 * "Halaman detail kelas berisi daftar siswa aktif, dan di sinilah semua pengelolaan penghuni kelas dilakukan:
	 *  - Tambah siswa: pilih dari siswa yang belum punya kelas aktif di tahun pelajaran itu, dengan tanggal masuk.
	 *  - Pindah kelas: pilih kelas tujuan dan tanggal. Baris lama diberi tgl_keluar dan status pindah_kelas, baris baru dibuat dengan tgl_masuk yang sama.
	 *  - Keluarkan: tanggal dan status keluar.
	 *  - Riwayat siswa di kelas ini ditampilkan sebagai bagian halaman yang sama.
	 *  Aturan: satu siswa hanya punya satu kelas aktif per tahun pelajaran. Riwayat tidak pernah dihapus."
	 *
	 * @param int $id ID kelas
	 */
	public function detail($id)
	{
		$kelas = $this->kelas_model->get_by_id($id);
		if ( ! $kelas)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas tidak ditemukan.');
			redirect('admin/kelas');
			return;
		}

		$this->data['title']       = 'Detail Kelas ' . $kelas->nama;
		$this->data['active_url']  = 'admin/kelas';
		$this->data['kelas']       = $kelas;

		// 1. Daftar siswa yang saat ini aktif di kelas ini
		$this->data['siswa_aktif'] = $this->kelas_model->get_siswa_aktif_kelas($id);

		// 2. Seluruh riwayat mutasi siswa di kelas ini
		$this->data['riwayat_siswa'] = $this->kelas_model->get_riwayat_siswa_kelas($id);

		// 3. Siswa yang tersedia untuk ditambahkan (belum punya kelas aktif di TP ini)
		$this->data['siswa_tersedia'] = $this->kelas_model->get_siswa_tersedia($kelas->tahun_pelajaran_id);

		// 4. Daftar kelas lain dalam tahun pelajaran yang sama untuk tujuan mutasi pindah kelas
		$this->data['kelas_tujuan'] = $this->kelas_model->get_kelas_tujuan_pindah($id, $kelas->tahun_pelajaran_id);

		$this->render_layout('admin', 'admin/kelas/detail', $this->data);
	}

	/**
	 * Aksi: Tambah Siswa ke Kelas
	 */
	public function tambah_siswa()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kelas');
			return;
		}

		$kelas_id   = (int)$this->input->post('kelas_id');
		$siswa_id   = (int)$this->input->post('siswa_id');
		$tgl_masuk  = trim((string)$this->input->post('tgl_masuk', TRUE));
		$keterangan = trim((string)$this->input->post('keterangan', TRUE));

		if ($kelas_id <= 0)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas tidak valid.');
			redirect('admin/kelas');
			return;
		}

		$this->form_validation->set_rules('kelas_id', 'Kelas', 'required|numeric');
		$this->form_validation->set_rules('siswa_id', 'Siswa', 'required|numeric', array(
			'required' => 'Pilih siswa yang akan ditambahkan ke kelas.',
		));
		$this->form_validation->set_rules('tgl_masuk', 'Tanggal Masuk', 'required', array(
			'required' => 'Tanggal masuk wajib diisi.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		if ( ! $this->_is_valid_date($tgl_masuk))
		{
			$this->session->set_flashdata('error_msg', 'Format Tanggal Masuk tidak valid.');
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		$kelas = $this->kelas_model->get_by_id($kelas_id);
		$siswa = $this->siswa_model->get_by_id($siswa_id);

		if ( ! $kelas || ! $siswa)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas atau siswa tidak valid.');
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		$res = $this->kelas_model->tambah_siswa_ke_kelas($kelas_id, $siswa_id, $tgl_masuk, $keterangan);

		if ( ! $res['success'])
		{
			$this->session->set_flashdata('error_msg', $res['message']);
		}
		else
		{
			$this->activity_log->log(
				'tambah',
				'kelas_siswa',
				"Menambahkan siswa {$siswa->nama} (NIS: {$siswa->nis}) ke Kelas {$kelas->nama} (Tgl Masuk: {$tgl_masuk})",
				$res['insert_id']
			);
			$this->session->set_flashdata('success_msg', "Siswa '{$siswa->nama}' berhasil ditambahkan ke Kelas {$kelas->nama}.");
		}

		redirect('admin/kelas/detail/' . $kelas_id);
	}

	/**
	 * Aksi: Pindah Kelas Siswa
	 * "Pindah kelas: pilih kelas tujuan dan tanggal. Baris lama diberi tgl_keluar dan status pindah_kelas,
	 *  baris baru dibuat dengan tgl_masuk yang sama. Riwayat tidak pernah dihapus."
	 */
	public function pindah_siswa()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kelas');
			return;
		}

		$kelas_id        = (int)$this->input->post('kelas_id');
		$kelas_siswa_id  = (int)$this->input->post('kelas_siswa_id');
		$kelas_tujuan_id = (int)$this->input->post('kelas_tujuan_id');
		$tanggal_pindah  = trim((string)$this->input->post('tanggal_pindah', TRUE));
		$keterangan      = trim((string)$this->input->post('keterangan', TRUE));

		if ($kelas_id <= 0)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas tidak valid.');
			redirect('admin/kelas');
			return;
		}

		$this->form_validation->set_rules('kelas_siswa_id', 'Penempatan Siswa', 'required|numeric');
		$this->form_validation->set_rules('kelas_tujuan_id', 'Kelas Tujuan', 'required|numeric', array(
			'required' => 'Pilih kelas tujuan pemindahan.',
		));
		$this->form_validation->set_rules('tanggal_pindah', 'Tanggal Pindah', 'required', array(
			'required' => 'Tanggal pindah wajib diisi.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		if ( ! $this->_is_valid_date($tanggal_pindah))
		{
			$this->session->set_flashdata('error_msg', 'Format Tanggal Pindah tidak valid.');
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		$res = $this->kelas_model->pindah_kelas($kelas_siswa_id, $kelas_tujuan_id, $tanggal_pindah, $keterangan);

		if ( ! $res['success'])
		{
			$this->session->set_flashdata('error_msg', $res['message']);
		}
		else
		{
			$siswa = $this->siswa_model->get_by_id($res['siswa_id']);
			$nama_siswa = $siswa ? $siswa->nama : 'Siswa';
			$nis_siswa  = $siswa ? $siswa->nis : '-';

			$this->activity_log->log(
				'ubah',
				'kelas_siswa',
				"Memindahkan siswa {$nama_siswa} (NIS: {$nis_siswa}) dari Kelas {$res['kelas_lama_nama']} ke Kelas {$res['kelas_tujuan_nama']} pada tanggal {$tanggal_pindah}",
				$kelas_siswa_id
			);

			$this->session->set_flashdata('success_msg', "Siswa '{$nama_siswa}' berhasil dipindahkan ke Kelas {$res['kelas_tujuan_nama']}. Riwayat mutasi berhasil dicatat.");
		}

		redirect('admin/kelas/detail/' . $kelas_id);
	}

	/**
	 * Aksi: Keluarkan Siswa dari Kelas
	 * "Keluarkan: tanggal dan status keluar. Riwayat tidak pernah dihapus."
	 */
	public function keluarkan_siswa()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kelas');
			return;
		}

		$kelas_id       = (int)$this->input->post('kelas_id');
		$kelas_siswa_id = (int)$this->input->post('kelas_siswa_id');
		$tgl_keluar     = trim((string)$this->input->post('tgl_keluar', TRUE));
		$keterangan     = trim((string)$this->input->post('keterangan', TRUE));

		if ($kelas_id <= 0)
		{
			$this->session->set_flashdata('error_msg', 'Data kelas tidak valid.');
			redirect('admin/kelas');
			return;
		}

		$this->form_validation->set_rules('kelas_siswa_id', 'Penempatan Siswa', 'required|numeric');
		$this->form_validation->set_rules('tgl_keluar', 'Tanggal Keluar', 'required', array(
			'required' => 'Tanggal keluar wajib diisi.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		if ( ! $this->_is_valid_date($tgl_keluar))
		{
			$this->session->set_flashdata('error_msg', 'Format Tanggal Keluar tidak valid.');
			redirect('admin/kelas/detail/' . $kelas_id);
			return;
		}

		$res = $this->kelas_model->keluarkan_siswa($kelas_siswa_id, $tgl_keluar, $keterangan);

		if ( ! $res['success'])
		{
			$this->session->set_flashdata('error_msg', $res['message']);
		}
		else
		{
			$kelas = $this->kelas_model->get_by_id($kelas_id);
			$siswa = $this->siswa_model->get_by_id($res['siswa_id']);
			$nama_siswa = $siswa ? $siswa->nama : 'Siswa';
			$nama_kelas = $kelas ? $kelas->nama : 'Kelas';

			$this->activity_log->log(
				'ubah',
				'kelas_siswa',
				"Mengeluarkan siswa {$nama_siswa} dari Kelas {$nama_kelas} pada tanggal {$tgl_keluar}" . ($keterangan ? " (Keterangan: {$keterangan})" : ''),
				$kelas_siswa_id
			);

			$this->session->set_flashdata('success_msg', "Siswa '{$nama_siswa}' telah dikeluarkan dari Kelas {$nama_kelas}. Riwayat siswa tersimpan secara utuh.");
		}

		redirect('admin/kelas/detail/' . $kelas_id);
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

