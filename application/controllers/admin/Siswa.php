<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Siswa
 *
 * Mengelola Data Induk Siswa (CRUD, pola daftar, filter tahun pelajaran & kelas, detail lengkap).
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 * Akses: Admin Utama dan Admin.
 */
#[\AllowDynamicProperties]
class Siswa extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('siswa_model');
		$this->load->model('kelas_model');
		$this->load->model('tahun_pelajaran_model');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Data Siswa
	 * Menampilkan kolom ringkas (NIS, nama, kelas saat ini, status).
	 * Satu pencarian (nama atau NIS). Filter: tahun pelajaran dan kelas.
	 */
	public function index()
	{
		$this->data['title']      = 'Data Siswa';
		$this->data['active_url'] = 'admin/siswa';

		$q        = trim((string)$this->input->get('q', TRUE));
		$tp_flt   = (int)$this->input->get('tp', TRUE);
		$kelas_flt = (int)$this->input->get('kelas', TRUE);
		$page     = max(1, (int)$this->input->get('page'));
		$limit    = 10;
		$offset   = ($page - 1) * $limit;

		$total_rows = $this->siswa_model->count_all($q, $tp_flt, $kelas_flt);
		$list_siswa = $this->siswa_model->get_paginated($limit, $offset, $q, $tp_flt, $kelas_flt);

		$all_tp    = $this->tahun_pelajaran_model->get_all();
		$all_kelas = $this->kelas_model->get_all($tp_flt);

		$this->data['q']          = $q;
		$this->data['tp_filter']  = $tp_flt;
		$this->data['kelas_filter'] = $kelas_flt;
		$this->data['all_tp']     = $all_tp;
		$this->data['all_kelas']  = $all_kelas;

		$this->data['page']       = $page;
		$this->data['total_rows'] = $total_rows;
		$this->data['list_siswa'] = $list_siswa;
		$this->data['limit']      = $limit;
		$this->data['total_pages']= ceil($total_rows / $limit);

		$this->render_layout('admin', 'admin/siswa/index', $this->data);
	}

	/**
	 * Simpan atau Perbarui Data Siswa (CRUD)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/siswa');
			return;
		}

		$id   = (int)$this->input->post('id');
		$nama = trim((string)$this->input->post('nama', TRUE));
		$nis  = trim((string)$this->input->post('nis', TRUE));
		$nisn = trim((string)$this->input->post('nisn', TRUE));
		$jk   = trim((string)$this->input->post('jk', TRUE));
		$tempat_lahir = trim((string)$this->input->post('tempat_lahir', TRUE));
		$tgl_lahir    = trim((string)$this->input->post('tgl_lahir', TRUE));
		$alamat       = trim((string)$this->input->post('alamat', TRUE));
		$nama_bapak   = trim((string)$this->input->post('nama_bapak', TRUE));
		$nama_ibu     = trim((string)$this->input->post('nama_ibu', TRUE));
		$no_hp_bapak  = trim((string)$this->input->post('no_hp_bapak', TRUE));
		$no_hp_ibu    = trim((string)$this->input->post('no_hp_ibu', TRUE));
		$status       = trim((string)$this->input->post('status', TRUE));

		// Aturan Validasi Form Server-Side
		$this->form_validation->set_rules('nama', 'Nama Lengkap Siswa', 'required|max_length[100]', array(
			'required'   => 'Nama Lengkap Siswa wajib diisi.',
			'max_length' => 'Nama Lengkap Siswa maksimal 100 karakter.',
		));
		$this->form_validation->set_rules('nis', 'Nomor Induk Siswa (NIS)', 'required|max_length[30]', array(
			'required'   => 'NIS wajib diisi.',
			'max_length' => 'NIS maksimal 30 karakter.',
		));
		$this->form_validation->set_rules('jk', 'Jenis Kelamin', 'required|in_list[L,P]', array(
			'required' => 'Jenis Kelamin wajib dipilih.',
			'in_list'  => 'Jenis Kelamin tidak valid.',
		));
		$this->form_validation->set_rules('status', 'Status Siswa', 'required|in_list[aktif,lulus,keluar]', array(
			'required' => 'Status Siswa wajib dipilih.',
			'in_list'  => 'Status Siswa harus bernilai aktif, lulus, atau keluar.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/siswa');
			return;
		}

		// Validasi format tanggal lahir jika diisi
		if ($tgl_lahir !== '' && ! $this->_is_valid_date($tgl_lahir))
		{
			$this->session->set_flashdata('error_msg', 'Format Tanggal Lahir tidak valid.');
			redirect('admin/siswa');
			return;
		}

		// Validasi Keunikan NIS
		if ( ! $this->siswa_model->is_nis_unique($nis, $id))
		{
			$this->session->set_flashdata('error_msg', "NIS '{$nis}' sudah terdaftar pada siswa lain. NIS harus unik.");
			redirect('admin/siswa');
			return;
		}

		$data = array(
			'nama'         => $nama,
			'nis'          => $nis,
			'nisn'         => $nisn ? $nisn : NULL,
			'jk'           => $jk,
			'tempat_lahir' => $tempat_lahir ? $tempat_lahir : NULL,
			'tgl_lahir'    => $tgl_lahir ? $tgl_lahir : NULL,
			'alamat'       => $alamat ? $alamat : NULL,
			'nama_bapak'   => $nama_bapak ? $nama_bapak : NULL,
			'nama_ibu'     => $nama_ibu ? $nama_ibu : NULL,
			'no_hp_bapak'  => $no_hp_bapak ? $no_hp_bapak : NULL,
			'no_hp_ibu'    => $no_hp_ibu ? $no_hp_ibu : NULL,
			'status'       => $status,
		);

		if ($id > 0)
		{
			// Mode Update Data Siswa
			$old_siswa = $this->siswa_model->get_by_id($id);
			if ( ! $old_siswa)
			{
				$this->session->set_flashdata('error_msg', 'Data siswa yang akan diubah tidak ditemukan.');
				redirect('admin/siswa');
				return;
			}

			$this->siswa_model->update($id, $data);
			$this->activity_log->log('ubah', 'siswa', "Memperbarui data siswa: {$nama} (NIS: {$nis}, Status: {$status})", $id);
			$this->session->set_flashdata('success_msg', "Data siswa '{$nama}' berhasil diperbarui.");
		}
		else
		{
			// Mode Tambah Data Siswa Baru
			$new_id = $this->siswa_model->insert($data);
			$this->activity_log->log('tambah', 'siswa', "Menambahkan data siswa baru: {$nama} (NIS: {$nis}, Status: {$status})", $new_id);
			$this->session->set_flashdata('success_msg', "Data siswa '{$nama}' berhasil ditambahkan.");
		}

		redirect('admin/siswa');
	}

	/**
	 * Ambil Data Siswa dalam format JSON untuk pre-fill Modal Ubah
	 *
	 * @param int $id
	 */
	public function get_json($id)
	{
		$siswa = $this->siswa_model->get_by_id($id);
		if ( ! $siswa)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data siswa tidak ditemukan.')));
			return;
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('success' => TRUE, 'data' => $siswa)));
	}

	/**
	 * Ambil Detail Lengkap Siswa beserta Riwayat Kelas untuk Panel Detail
	 *
	 * @param int $id
	 */
	public function detail_json($id)
	{
		$siswa = $this->siswa_model->get_by_id($id);
		if ( ! $siswa)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data siswa tidak ditemukan.')));
			return;
		}

		$riwayat = $this->siswa_model->get_riwayat_kelas($id);

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array(
				'success' => TRUE,
				'data'    => $siswa,
				'riwayat' => $riwayat,
			)));
	}

	/**
	 * Hapus Data Siswa dengan Proteksi Integritas Database
	 * "NIS unik. Siswa yang sudah punya riwayat kelas atau jurnal tidak bisa dihapus, hanya diubah statusnya."
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/siswa');
			return;
		}

		$id    = (int)$id;
		$siswa = $this->siswa_model->get_by_id($id);
		if ( ! $siswa)
		{
			$this->session->set_flashdata('error_msg', 'Data siswa tidak ditemukan.');
			redirect('admin/siswa');
			return;
		}

		$cek = $this->siswa_model->can_delete($id);
		if ( ! $cek['can_delete'])
		{
			$this->session->set_flashdata('error_msg', $cek['reason']);
			redirect('admin/siswa');
			return;
		}

		$nama = $siswa->nama;
		$nis  = $siswa->nis;

		$this->siswa_model->delete($id);
		$this->activity_log->log('hapus', 'siswa', "Menghapus data siswa: {$nama} (NIS: {$nis})", $id);
		$this->session->set_flashdata('success_msg', "Data siswa '{$nama}' (NIS: {$nis}) berhasil dihapus.");

		redirect('admin/siswa');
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

