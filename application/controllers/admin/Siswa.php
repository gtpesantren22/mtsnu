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
	 * Unduh gambar QR Code tunggal siswa dalam format PNG (400 x 400 px)
	 * Akses: Admin Utama dan Admin.
	 * Unduh satu siswa tidak dicatat di Activity_log.
	 *
	 * @param int $id ID siswa
	 */
	public function unduh_qr($id = 0)
	{
		$id = (int)$id;
		$siswa = $this->siswa_model->get_by_id($id);
		if ( ! $siswa)
		{
			$this->session->set_flashdata('error_msg', 'Data siswa tidak ditemukan.');
			redirect('admin/siswa');
			return;
		}

		// Pastikan qr_id terisi dengan UUID v4 unik
		if (empty($siswa->qr_id))
		{
			$this->load->helper('ui');
			$siswa->qr_id = function_exists('generate_uuid_v4') ? generate_uuid_v4() : bin2hex(random_bytes(16));
			$this->siswa_model->update($siswa->id, array('qr_id' => $siswa->qr_id));
		}

		$this->load->helper('ui');
		$filename = format_qr_siswa_filename($siswa->nama, $siswa->nisn, $siswa->nis) . '.png';

		$this->load->library('qr_lib');
		$this->qr_lib->download_png($siswa->qr_id, $filename);
	}

	/**
	 * Unduh arsip ZIP kolektif berisi gambar QR Code seluruh siswa aktif (atau sesuai filter).
	 * Akses: Admin Utama dan Admin.
	 * Unduh ZIP dicatat di Activity_log.
	 */
	public function unduh_qr_zip()
	{
		// 1. Validasi ketersediaan pustaka ZipArchive di PHP server hosting
		if ( ! class_exists('ZipArchive'))
		{
			$this->session->set_flashdata('error_msg', 'Ekstensi PHP ZipArchive tidak aktif pada server hosting ini. Silakan hubungi administrator hosting.');
			redirect('admin/siswa');
			return;
		}

		// 2. Baca filter tahun pelajaran dan kelas yang aktif saat ini
		$tp_flt    = (int)$this->input->get('tp', TRUE);
		$kelas_flt = (int)$this->input->get('kelas', TRUE);

		// 3. Ambil data siswa aktif berdasarkan filter
		$students = $this->siswa_model->get_active_students_for_qr($tp_flt, $kelas_flt);
		if (empty($students))
		{
			$this->session->set_flashdata('warning_msg', 'Tidak ada data siswa aktif yang ditemukan untuk filter yang dipilih.');
			$back_query = array();
			if ($tp_flt > 0) $back_query['tp'] = $tp_flt;
			if ($kelas_flt > 0) $back_query['kelas'] = $kelas_flt;
			redirect('admin/siswa' . ( ! empty($back_query) ? '?' . http_build_query($back_query) : ''));
			return;
		}

		// 4. Tentukan nama berkas ZIP: qr_siswa_[kelas atau semua]_[tanggal].zip
		$label_kelas = 'semua';
		if ($kelas_flt > 0)
		{
			$kelas_info = $this->kelas_model->get_by_id($kelas_flt);
			if ($kelas_info && ! empty($kelas_info->nama))
			{
				$label_kelas = strtolower(trim($kelas_info->nama));
				$label_kelas = preg_replace('/[^a-z0-9_]/', '_', str_replace(' ', '_', $label_kelas));
				$label_kelas = trim(preg_replace('/_+/', '_', $label_kelas), '_');
			}
		}
		$zip_filename = 'qr_siswa_' . $label_kelas . '_' . date('Y-m-d') . '.zip';

		// 5. Cegah timeout untuk proses kolektif
		@set_time_limit(300);

		// 6. Buat berkas sementara di storage/logs atau direktori sementara sistem
		$temp_dir = FCPATH . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
		if ( ! is_dir($temp_dir) || ! is_writable($temp_dir))
		{
			$temp_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
		}
		$temp_zip = $temp_dir . 'qr_zip_' . uniqid() . '.zip';

		$zip = new ZipArchive();
		if ($zip->open($temp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE)
		{
			$this->session->set_flashdata('error_msg', 'Gagal membuat arsip ZIP di penyimpanan sementara server.');
			redirect('admin/siswa');
			return;
		}

		$this->load->library('qr_lib');
		$this->load->helper('ui');

		$used_names = array();
		$success_count = 0;

		foreach ($students as $s)
		{
			// Pastikan siswa memiliki qr_id unik
			if (empty($s->qr_id))
			{
				$s->qr_id = function_exists('generate_uuid_v4') ? generate_uuid_v4() : bin2hex(random_bytes(16));
				$this->siswa_model->update($s->id, array('qr_id' => $s->qr_id));
			}

			// Format nama berkas: nama_nisn.png (pakai NIS jika NISN kosong)
			$base_name = format_qr_siswa_filename($s->nama, $s->nisn, $s->nis);

			// Berikan penomoran akhiran jika terdapat nama kembar di dalam ZIP
			if (isset($used_names[$base_name]))
			{
				$used_names[$base_name]++;
				$entry_name = $base_name . '_' . $used_names[$base_name] . '.png';
			}
			else
			{
				$used_names[$base_name] = 1;
				$entry_name = $base_name . '.png';
			}

			// Hasilkan binary PNG QR Code 400x400 px
			$png_data = $this->qr_lib->generate_png_binary($s->qr_id);
			if ($png_data !== FALSE)
			{
				$zip->addFromString($entry_name, $png_data);
				$success_count++;
			}
		}

		$zip->close();

		if ( ! file_exists($temp_zip) || filesize($temp_zip) === 0)
		{
			@unlink($temp_zip);
			$this->session->set_flashdata('error_msg', 'Berkas ZIP gagal disimpan atau tidak memiliki isi.');
			redirect('admin/siswa');
			return;
		}

		// 7. Catat aksi unduh ZIP ke Activity_log
		$this->activity_log->log('unduh_zip_qr', 'siswa', "Mengunduh arsip ZIP QR Siswa: {$zip_filename} ({$success_count} berkas QR).");

		// 8. Kirim file ZIP ke pengguna dan hapus berkas sementara setelah pengiriman
		$filesize = filesize($temp_zip);
		header('Content-Description: File Transfer');
		header('Content-Type: application/zip');
		header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
		header('Content-Transfer-Encoding: binary');
		header('Expires: 0');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Pragma: public');
		header('Content-Length: ' . $filesize);

		while (ob_get_level() > 0)
		{
			ob_end_clean();
		}

		readfile($temp_zip);
		@unlink($temp_zip);
		exit;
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

