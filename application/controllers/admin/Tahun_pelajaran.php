<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Tahun_pelajaran
 *
 * Mengelola kalender akademik (Tahun Pelajaran & Semester) dalam satu fitur terpadu.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 * Akses: Admin Utama dan Admin.
 */
#[\AllowDynamicProperties]
class Tahun_pelajaran extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('tahun_pelajaran_model');
		$this->load->model('semester_model');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Tunggal Terpadu Tahun Pelajaran & Semester
	 */
	public function index()
	{
		$this->data['title']      = 'Tahun Pelajaran & Semester';
		$this->data['active_url'] = 'admin/tahun-pelajaran';

		// Parameter pencarian (satu pencarian tunggal sesuai prinsip Satu Fungsi Satu Tempat)
		$q = trim((string)$this->input->get('q', TRUE));
		if (empty($q))
		{
			// Toleransi jika ada parameter lama
			$q = trim((string)$this->input->get('q_sem', TRUE));
			if (empty($q))
			{
				$q = trim((string)$this->input->get('q_tp', TRUE));
			}
		}

		$page  = max(1, (int)$this->input->get('page'));
		$limit = 10;
		$offset = ($page - 1) * $limit;

		$total_rows = $this->semester_model->count_all($q);
		$list_data  = $this->semester_model->get_paginated($limit, $offset, $q);

		// Daftar tahun pelajaran yang sudah ada untuk opsi dropdown di modal
		$all_tp = $this->tahun_pelajaran_model->get_all();

		$this->data['q']           = $q;
		$this->data['page']        = $page;
		$this->data['total_rows']  = $total_rows;
		$this->data['list_data']   = $list_data;
		$this->data['limit']       = $limit;
		$this->data['total_pages'] = ceil($total_rows / $limit);
		$this->data['all_tp']      = $all_tp;

		$this->render_layout('admin', 'admin/tahun_pelajaran/index', $this->data);
	}

	/**
	 * Simpan atau Perbarui Data Tahun Pelajaran & Semester (Modal Form Tunggal)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/tahun-pelajaran');
			return;
		}

		$id                   = (int)$this->input->post('id');
		$tahun_pelajaran_id   = (int)$this->input->post('tahun_pelajaran_id');
		$tahun_pelajaran_baru = trim((string)$this->input->post('tahun_pelajaran_baru', TRUE));
		$nama                 = trim((string)$this->input->post('nama', TRUE));
		$tgl_mulai            = trim((string)$this->input->post('tgl_mulai', TRUE));
		$tgl_selesai          = trim((string)$this->input->post('tgl_selesai', TRUE));

		// Validasi Semester & Tanggal
		$this->form_validation->set_rules('nama', 'Semester', 'required|in_list[Ganjil,Genap]', array(
			'required' => '%s wajib dipilih (Ganjil atau Genap).',
			'in_list'  => '%s hanya boleh bernilai Ganjil atau Genap.',
		));
		$this->form_validation->set_rules('tgl_mulai', 'Tanggal Mulai', 'required', array(
			'required' => '%s wajib diisi.',
		));
		$this->form_validation->set_rules('tgl_selesai', 'Tanggal Selesai', 'required', array(
			'required' => '%s wajib diisi.',
		));

		// Validasi Tahun Pelajaran (pilih yang sudah ada atau ketik tahun baru)
		if ( ! empty($tahun_pelajaran_baru))
		{
			$this->form_validation->set_rules('tahun_pelajaran_baru', 'Tahun Pelajaran Baru', 'required|trim|max_length[20]', array(
				'required'   => '%s wajib diisi.',
				'max_length' => '%s maksimal 20 karakter.',
			));
		}
		else
		{
			$this->form_validation->set_rules('tahun_pelajaran_id', 'Tahun Pelajaran', 'required|is_natural_no_zero', array(
				'required'            => '%s wajib dipilih atau ketik tahun baru.',
				'is_natural_no_zero' => '%s wajib dipilih.',
			));
		}

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/tahun-pelajaran');
			return;
		}

		// Validasi format tanggal YYYY-MM-DD dan kalender
		if ( ! $this->_is_valid_date($tgl_mulai) || ! $this->_is_valid_date($tgl_selesai))
		{
			$this->session->set_flashdata('error_msg', 'Format tanggal mulai atau tanggal selesai tidak valid.');
			redirect('admin/tahun-pelajaran');
			return;
		}

		// Validasi tanggal mulai tidak boleh melebihi tanggal selesai
		if ($tgl_mulai > $tgl_selesai)
		{
			$this->session->set_flashdata('error_msg', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
			redirect('admin/tahun-pelajaran');
			return;
		}

		// Tentukan tahun_pelajaran_id (ambil yang ada atau buat baru jika diketik)
		if ( ! empty($tahun_pelajaran_baru))
		{
			$tp_row = $this->tahun_pelajaran_model->get_by_nama($tahun_pelajaran_baru);
			if ($tp_row)
			{
				$tahun_pelajaran_id = (int)$tp_row->id;
			}
			else
			{
				$tahun_pelajaran_id = $this->tahun_pelajaran_model->insert(array(
					'nama'      => $tahun_pelajaran_baru,
					'is_active' => 0,
				));
				$this->activity_log->log('tambah', 'tahun_pelajaran', "Menambahkan tahun pelajaran baru '{$tahun_pelajaran_baru}'", $tahun_pelajaran_id);
			}
		}

		// Cek duplikasi: semester Ganjil/Genap pada tahun pelajaran yang sama
		$duplicate = $this->semester_model->get_by_tp_and_nama($tahun_pelajaran_id, $nama, $id);
		if ($duplicate)
		{
			$tp = $this->tahun_pelajaran_model->get_by_id($tahun_pelajaran_id);
			$tp_nama = $tp ? $tp->nama : '';
			$this->session->set_flashdata('error_msg', "Semester {$nama} untuk tahun pelajaran {$tp_nama} sudah ada.");
			redirect('admin/tahun-pelajaran');
			return;
		}

		$data = array(
			'tahun_pelajaran_id' => $tahun_pelajaran_id,
			'nama'               => $nama,
			'tgl_mulai'          => $tgl_mulai,
			'tgl_selesai'        => $tgl_selesai,
		);

		$tp = $this->tahun_pelajaran_model->get_by_id($tahun_pelajaran_id);
		$tp_nama = $tp ? $tp->nama : '';

		if ($id > 0)
		{
			// Perbarui data yang ada
			$old = $this->semester_model->get_by_id($id);
			if ( ! $old)
			{
				$this->session->set_flashdata('error_msg', 'Data semester tidak ditemukan.');
				redirect('admin/tahun-pelajaran');
				return;
			}

			$this->semester_model->update($id, $data);
			$this->activity_log->log('ubah', 'semester', "Mengubah periode Semester {$nama} ({$tp_nama})", $id);
			$this->session->set_flashdata('success_msg', "Data Semester {$nama} ({$tp_nama}) berhasil diperbarui.");
		}
		else
		{
			// Tambah data baru
			$data['is_active'] = 0; // Default nonaktif
			$new_id = $this->semester_model->insert($data);
			$this->activity_log->log('tambah', 'semester', "Menambahkan periode baru Semester {$nama} ({$tp_nama})", $new_id);
			$this->session->set_flashdata('success_msg', "Data Semester {$nama} ({$tp_nama}) berhasil ditambahkan.");
		}

		redirect('admin/tahun-pelajaran');
	}

	/**
	 * Aktifkan Satu Semester Tertentu
	 * Aturan: hanya satu semester yang bisa berstatus aktif. Mengaktifkan satu otomatis
	 * menonaktifkan yang lain dan mengaktifkan tahun pelajaran induknya.
	 *
	 * @param int $id
	 */
	public function aktifkan($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/tahun-pelajaran');
			return;
		}

		$id = (int)$id;
		$sem = $this->semester_model->get_by_id($id);
		if ( ! $sem)
		{
			$this->session->set_flashdata('error_msg', 'Data semester tidak ditemukan.');
			redirect('admin/tahun-pelajaran');
			return;
		}

		$status = $this->semester_model->set_active($id);
		if ($status)
		{
			$this->activity_log->log('aktifkan', 'semester', "Mengaktifkan Semester {$sem->nama} ({$sem->tahun_pelajaran_nama}) sebagai semester aktif sistem", $id);
			$this->session->set_flashdata('success_msg', "Semester {$sem->nama} ({$sem->tahun_pelajaran_nama}) berhasil diaktifkan.");
		}
		else
		{
			$this->session->set_flashdata('error_msg', 'Gagal mengaktifkan semester.');
		}

		redirect('admin/tahun-pelajaran');
	}

	/**
	 * Hapus Data Semester & Bersihkan Tahun Pelajaran Terkait jika Kosong
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/tahun-pelajaran');
			return;
		}

		$id = (int)$id;
		$sem = $this->semester_model->get_by_id($id);
		if ( ! $sem)
		{
			$this->session->set_flashdata('error_msg', 'Data tidak ditemukan.');
			redirect('admin/tahun-pelajaran');
			return;
		}

		$check = $this->semester_model->can_delete($id);
		if ( ! $check['can_delete'])
		{
			$this->session->set_flashdata('error_msg', $check['reason']);
			redirect('admin/tahun-pelajaran');
			return;
		}

		$tp_id   = (int)$sem->tahun_pelajaran_id;
		$tp_nama = $sem->tahun_pelajaran_nama;
		$sem_nama = $sem->nama;

		$this->semester_model->delete($id);
		$this->activity_log->log('hapus', 'semester', "Menghapus Semester {$sem_nama} ({$tp_nama})", $id);

		// Periksa apakah tahun pelajaran induknya masih memiliki semester lain atau kelas
		$sisa_semester = $this->db->where('tahun_pelajaran_id', $tp_id)->count_all_results('semester');
		$total_kelas   = $this->db->where('tahun_pelajaran_id', $tp_id)->count_all_results('kelas');
		if ($sisa_semester === 0 && $total_kelas === 0)
		{
			// Bersihkan tahun pelajaran yang sudah tidak memiliki semester atau rombel
			$this->tahun_pelajaran_model->delete($tp_id);
			$this->activity_log->log('hapus', 'tahun_pelajaran', "Membersihkan tahun pelajaran '{$tp_nama}' karena sudah tidak memiliki semester dan kelas", $tp_id);
		}

		$this->session->set_flashdata('success_msg', "Data Semester {$sem_nama} ({$tp_nama}) berhasil dihapus.");
		redirect('admin/tahun-pelajaran');
	}

	// ==========================================
	// ALIAS METHOD UNTUK KOMPATIBILITAS SEBELUMNYA
	// ==========================================
	public function simpan_tp()    { $this->simpan(); }
	public function simpan_sem()   { $this->simpan(); }
	public function aktifkan_sem($id = 0) { $this->aktifkan($id); }
	public function hapus_tp($id = 0)     { $this->hapus($id); }
	public function hapus_sem($id = 0)    { $this->hapus($id); }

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
