<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Kehadiran_siswa (Harian Siswa - Area Admin)
 *
 * Mengelola pemantauan kehadiran harian siswa di sekolah (datang dan pulang):
 * - Pemilih tanggal (default hari ini), filter kelas, pencarian nama/NIS.
 * - Kartu angka ringkas: Hadir, Terlambat, Izin, Sakit, Alpa, Belum Datang.
 * - Menampilkan status Belum Datang (hari ini) atau Alpa (tanggal lampau) secara dinamis.
 * - Hari libur dan hari non-kerja tidak dihitung alpa dan tampil dengan keterangan.
 * - Modal Ubah (md): status, jam datang, jam pulang, keterangan.
 * - Perubahan manual disimpan dengan sumber 'admin' dan dikoreksi_oleh, dicatat di Activity_log.
 * Sesuai ATURAN_INDUK.md Bagian 11 & DATABASE.md.
 */
#[\AllowDynamicProperties]
class Kehadiran_siswa extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard: Admin Utama dan Admin diizinkan (Aturan Induk Bagian 4 & 11)
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Kehadiran Siswa hanya dapat diakses oleh Admin.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('absensi_siswa_model');
		$this->load->model('siswa_model');
		$this->load->model('kelas_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Kehadiran Siswa Harian
	 */
	public function index()
	{
		$tanggal_raw = trim((string)$this->input->get('tanggal', TRUE));
		$tanggal     = $this->_is_valid_date($tanggal_raw) ? $tanggal_raw : date('Y-m-d');
		$kelas_flt   = (int)$this->input->get('kelas', TRUE);
		$q           = trim((string)$this->input->get('q', TRUE));
		$page        = max(1, (int)$this->input->get('page', TRUE));
		$limit       = 10;

		$hari_kerja_cfg = $this->pengaturan_model->get('hari_kerja', '1,2,3,4,5,6');

		// 1. Ambil ringkasan angka kartu harian (agregasi SQL)
		$summary = $this->absensi_siswa_model->get_summary_harian($tanggal, $kelas_flt, $hari_kerja_cfg);

		// 2. Pagination daftar siswa
		$total_rows  = $this->absensi_siswa_model->count_harian($tanggal, $q, $kelas_flt);
		$total_pages = max(1, (int)ceil($total_rows / $limit));
		if ($page > $total_pages && $total_rows > 0)
		{
			$page = $total_pages;
		}
		$offset = ($page - 1) * $limit;

		$list_siswa = $this->absensi_siswa_model->get_harian_paginated($tanggal, $limit, $offset, $q, $kelas_flt);
		$all_kelas  = $this->kelas_model->get_all();

		$this->data['title']            = 'Kehadiran Siswa Harian';
		$this->data['active_url']       = 'admin/kehadiran-siswa';
		$this->data['tanggal']          = $tanggal;
		$this->data['kelas_filter']     = $kelas_flt;
		$this->data['q']                = $q;
		$this->data['page']             = $page;
		$this->data['limit']            = $limit;
		$this->data['total_rows']       = $total_rows;
		$this->data['total_pages']      = $total_pages;
		$this->data['summary']          = $summary;
		$this->data['list_siswa']       = $list_siswa;
		$this->data['all_kelas']        = $all_kelas;
		$this->data['today']            = date('Y-m-d');
		$this->data['today_indonesia']  = tanggal_indonesia($tanggal, TRUE);

		$this->render_layout('admin', 'admin/kehadiran_siswa/index', $this->data);
	}

	/**
	 * Endpoint AJAX: Ambil data rekaman kehadiran siswa untuk form Ubah (Modal md)
	 */
	public function get_json($siswa_id = 0)
	{
		$siswa_id = (int)$siswa_id;
		$tanggal  = trim((string)$this->input->get('tanggal', TRUE));
		if ( ! $this->_is_valid_date($tanggal))
		{
			$tanggal = date('Y-m-d');
		}

		$siswa = $this->siswa_model->get_by_id($siswa_id);
		if ( ! $siswa)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data siswa tidak ditemukan.')));
			return;
		}

		$kelas_info = $this->absensi_siswa_model->get_active_class_for_date($siswa_id, $tanggal);
		$absensi    = $this->absensi_siswa_model->get_by_siswa_tanggal($siswa_id, $tanggal);

		$data = array(
			'siswa_id'    => $siswa->id,
			'nama'        => $siswa->nama,
			'nis'         => $siswa->nis,
			'kelas_id'    => $kelas_info ? (int)$kelas_info->kelas_id : 0,
			'kelas_nama'  => $kelas_info ? 'Kelas ' . $kelas_info->kelas_nama : '-',
			'tanggal'     => $tanggal,
			'status'      => $absensi ? $absensi->status : 'hadir',
			'jam_datang'  => $absensi && $absensi->jam_datang ? substr($absensi->jam_datang, 0, 5) : '',
			'jam_pulang'  => $absensi && $absensi->jam_pulang ? substr($absensi->jam_pulang, 0, 5) : '',
			'keterangan'  => $absensi ? (string)$absensi->keterangan : '',
			'sumber'      => $absensi ? $absensi->sumber : '',
		);

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('success' => TRUE, 'data' => $data)));
	}

	/**
	 * Simpan Ubah Manual Kehadiran Siswa oleh Admin (POST)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/kehadiran-siswa');
			return;
		}

		$siswa_id   = (int)$this->input->post('siswa_id');
		$tanggal    = trim((string)$this->input->post('tanggal', TRUE));
		$kelas_id   = (int)$this->input->post('kelas_id');
		$status     = trim((string)$this->input->post('status', TRUE));
		$jam_datang = trim((string)$this->input->post('jam_datang', TRUE));
		$jam_pulang = trim((string)$this->input->post('jam_pulang', TRUE));
		$keterangan = trim((string)$this->input->post('keterangan', TRUE));

		// Filter query string untuk pengembalian halaman yang persis sama
		$back_query = array();
		if ($tanggal) $back_query['tanggal'] = $tanggal;
		if ($this->input->post('kelas_flt')) $back_query['kelas'] = (int)$this->input->post('kelas_flt');
		if ($this->input->post('q_flt')) $back_query['q'] = trim((string)$this->input->post('q_flt'));
		if ($this->input->post('page_flt')) $back_query['page'] = (int)$this->input->post('page_flt');
		$redirect_url = 'admin/kehadiran-siswa' . ( ! empty($back_query) ? '?' . http_build_query($back_query) : '');

		// Validasi
		if ($siswa_id <= 0 || ! $this->_is_valid_date($tanggal))
		{
			$this->session->set_flashdata('error_msg', 'Parameter data siswa atau tanggal tidak valid.');
			redirect($redirect_url);
			return;
		}

		if ( ! in_array($status, array('hadir', 'terlambat', 'izin', 'sakit'), TRUE))
		{
			$this->session->set_flashdata('error_msg', 'Status kehadiran harus Hadir, Terlambat, Izin, atau Sakit.');
			redirect($redirect_url);
			return;
		}

		$siswa = $this->siswa_model->get_by_id($siswa_id);
		if ( ! $siswa)
		{
			$this->session->set_flashdata('error_msg', 'Data siswa tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		// Jika kelas_id belum diisi, ambil kelas aktif siswa pada tanggal itu
		if ($kelas_id <= 0)
		{
			$kelas_info = $this->absensi_siswa_model->get_active_class_for_date($siswa_id, $tanggal);
			$kelas_id = $kelas_info ? (int)$kelas_info->kelas_id : 0;
		}

		if ($kelas_id <= 0)
		{
			$this->session->set_flashdata('error_msg', 'Siswa tidak terdaftar di kelas manapun pada tanggal ' . $tanggal . '.');
			redirect($redirect_url);
			return;
		}

		// Format jam JJ:MM:SS
		$jam_datang_val = NULL;
		if ($jam_datang !== '')
		{
			$jam_datang_val = (strlen($jam_datang) === 5) ? $jam_datang . ':00' : $jam_datang;
		}

		$jam_pulang_val = NULL;
		if ($jam_pulang !== '')
		{
			$jam_pulang_val = (strlen($jam_pulang) === 5) ? $jam_pulang . ':00' : $jam_pulang;
		}

		$current_user_id = (int)$this->session->userdata('user_id');

		$save_data = array(
			'siswa_id'       => $siswa_id,
			'kelas_id'       => $kelas_id,
			'tanggal'        => $tanggal,
			'status'         => $status,
			'jam_datang'     => $jam_datang_val,
			'jam_pulang'     => $jam_pulang_val,
			'keterangan'     => $keterangan,
			'dikoreksi_oleh' => $current_user_id,
		);

		$this->absensi_siswa_model->simpan_koreksi($save_data);

		// Catat ke Activity_log (wajib sesuai spesifikasi)
		$ket_log = "Mengubah kehadiran siswa: {$siswa->nama} (NIS: {$siswa->nis}) tgl {$tanggal}. Status: {$status}";
		if ($jam_datang_val) $ket_log .= ", datang: " . substr($jam_datang_val, 0, 5);
		if ($jam_pulang_val) $ket_log .= ", pulang: " . substr($jam_pulang_val, 0, 5);
		if ($keterangan) $ket_log .= " (Ket: {$keterangan})";

		$this->activity_log->log('koreksi', 'absensi_siswa', $ket_log, $siswa_id);

		$this->session->set_flashdata('success_msg', "Kehadiran siswa {$siswa->nama} pada tanggal {$tanggal} berhasil diperbarui.");
		redirect($redirect_url);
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
