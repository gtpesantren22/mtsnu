<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Pengaturan (Admin Utama)
 *
 * Mengelola konfigurasi umum aplikasi, identitas sekolah, jam kerja,
 * toleransi keterlambatan, hari kerja, dan sakelar validasi absensi.
 * Sesuai Bagian 4, 6, 8, 10, dan 11 ATURAN_INDUK.md:
 * - Hanya dapat diakses oleh Admin Utama (admin_utama)
 * - Satu halaman terpadu dengan satu tombol Simpan
 * - Unggah logo dengan validasi tipe dan ukuran
 * - Semua perubahan dicatat di Activity_log
 */
#[\AllowDynamicProperties]
class Pengaturan extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard Ketat: Hanya Admin Utama yang diizinkan (Aturan Induk Bagian 4)
		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Halaman pengaturan hanya dapat diakses oleh Admin Utama.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama Pengaturan Aplikasi
	 */
	public function index()
	{
		// Ambil seluruh data konfigurasi saat ini
		$settings = $this->pengaturan_model->get_all();

		// Default values jika belum ada di database
		$data_pengaturan = array(
			'nama_lembaga'          => $settings['nama_lembaga'] ?? 'MTs Nahdlatul Ulama',
			'alamat'                => $settings['alamat'] ?? 'Jl. Pendidikan No. 1',
			'logo'                  => $settings['logo'] ?? '',
			'nama_kepala_sekolah'   => $settings['nama_kepala_sekolah'] ?? 'H. Ahmad Dahlan, M.Pd.',
			'jam_masuk'             => $settings['jam_masuk'] ?? '07:00',
			'jam_pulang'            => $settings['jam_pulang'] ?? '14:00',
			'toleransi_menit'       => isset($settings['toleransi_menit']) ? (int)$settings['toleransi_menit'] : 0,
			'hari_kerja'            => $settings['hari_kerja'] ?? '1,2,3,4,5,6',
			'pakai_kode_harian'     => isset($settings['pakai_kode_harian']) ? (int)$settings['pakai_kode_harian'] : 1,
			'pakai_kunci_perangkat' => isset($settings['pakai_kunci_perangkat']) ? (int)$settings['pakai_kunci_perangkat'] : 1,
		);

		// Array hari kerja yang aktif (untuk centang checkbox)
		$hari_kerja_aktif = array_filter(explode(',', (string)$data_pengaturan['hari_kerja']), 'is_numeric');
		$hari_kerja_aktif = array_map('intval', $hari_kerja_aktif);

		$this->data['title']            = 'Pengaturan Aplikasi';
		$this->data['active_url']       = 'admin/pengaturan';
		$this->data['settings']         = $data_pengaturan;
		$this->data['hari_kerja_aktif'] = $hari_kerja_aktif;
		$this->data['daftar_hari']      = daftar_hari();

		$this->render('admin/pengaturan/index', $this->data);
	}

	/**
	 * Simpan Perubahan Pengaturan Aplikasi (POST)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/pengaturan');
			return;
		}

		// 1. Validasi Form Isian di Server
		$this->form_validation->set_rules('nama_lembaga', 'Nama Lembaga', 'trim|required|max_length[100]');
		$this->form_validation->set_rules('alamat', 'Alamat Lembaga', 'trim|max_length[255]');
		$this->form_validation->set_rules('nama_kepala_sekolah', 'Nama Kepala Sekolah', 'trim|required|max_length[100]');
		$this->form_validation->set_rules('jam_masuk', 'Jam Masuk', 'trim|required');
		$this->form_validation->set_rules('jam_pulang', 'Jam Pulang', 'trim|required');
		$this->form_validation->set_rules('toleransi_menit', 'Toleransi Keterlambatan', 'trim|required|is_natural');

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/pengaturan');
			return;
		}

		$nama_lembaga        = trim((string)$this->input->post('nama_lembaga', TRUE));
		$alamat              = trim((string)$this->input->post('alamat', TRUE));
		$nama_kepala_sekolah = trim((string)$this->input->post('nama_kepala_sekolah', TRUE));
		$jam_masuk_raw       = trim((string)$this->input->post('jam_masuk', TRUE));
		$jam_pulang_raw      = trim((string)$this->input->post('jam_pulang', TRUE));
		$toleransi_menit     = (int)$this->input->post('toleransi_menit', TRUE);

		if ( ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $jam_masuk_raw, $m_masuk) || ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $jam_pulang_raw, $m_pulang))
		{
			$this->session->set_flashdata('error_msg', 'Format Jam Masuk dan Jam Pulang harus JJ:MM yang valid.');
			redirect('admin/pengaturan');
			return;
		}
		$jam_masuk  = "{$m_masuk[1]}:{$m_masuk[2]}";
		$jam_pulang = "{$m_pulang[1]}:{$m_pulang[2]}";

		// Hari kerja (array centang 1..7 di-implode menjadi string)
		$hari_kerja_input = $this->input->post('hari_kerja', TRUE);
		$hari_kerja_clean = array();
		if (is_array($hari_kerja_input))
		{
			foreach ($hari_kerja_input as $hk)
			{
				if (is_numeric($hk))
				{
					$hk_int = (int)$hk;
					if ($hk_int >= 1 && $hk_int <= 7)
					{
						$hari_kerja_clean[] = $hk_int;
					}
				}
			}
		}
		$hari_kerja_clean = array_values(array_unique($hari_kerja_clean));
		sort($hari_kerja_clean);

		if (empty($hari_kerja_clean))
		{
			$this->session->set_flashdata('error_msg', 'Silakan pilih minimal satu hari kerja yang valid.');
			redirect('admin/pengaturan');
			return;
		}
		$hari_kerja_str = implode(',', $hari_kerja_clean);

		// Sakelar validasi absensi (0 atau 1)
		$pakai_kode_harian     = $this->input->post('pakai_kode_harian') ? 1 : 0;
		$pakai_kunci_perangkat = $this->input->post('pakai_kunci_perangkat') ? 1 : 0;

		// 2. Pemrosesan Unggah Logo Sekolah (Validasi Tipe dan Ukuran)
		$logo_saat_ini = (string)$this->pengaturan_model->get('logo', '');
		$logo_path     = $logo_saat_ini;

		// Opsi Hapus Logo (hanya hapus file di dalam uploads/logo/)
		if ($this->input->post('hapus_logo') == '1')
		{
			if (strpos($logo_saat_ini, 'uploads/logo/') === 0)
			{
				$old_logo_file = FCPATH . 'uploads/logo/' . basename($logo_saat_ini);
				if (file_exists($old_logo_file) && is_file($old_logo_file))
				{
					@unlink($old_logo_file);
				}
			}
			$logo_path = '';
		}

		if (isset($_FILES['logo']) && ! empty($_FILES['logo']['name']))
		{
			$upload_dir = FCPATH . 'uploads/logo/';
			if ( ! is_dir($upload_dir))
			{
				@mkdir($upload_dir, 0755, TRUE);
			}
			$this->_ensure_logo_dir_security($upload_dir);

			$config['upload_path']   = $upload_dir;
			$config['allowed_types'] = 'png|jpg|jpeg|webp';
			$config['max_size']      = 2048; // Maks 2MB
			$config['encrypt_name']  = TRUE;

			$this->load->library('upload', $config);

			if ( ! $this->upload->do_upload('logo'))
			{
				$this->session->set_flashdata('error_msg', 'Gagal mengunggah logo: ' . $this->upload->display_errors('', ''));
				redirect('admin/pengaturan');
				return;
			}
			else
			{
				$upload_data = $this->upload->data();
				$img_check   = @getimagesize($upload_data['full_path']);
				if ( ! $img_check || empty($img_check[0]) || empty($img_check[1]))
				{
					@unlink($upload_data['full_path']);
					$this->session->set_flashdata('error_msg', 'Berkas logo yang diunggah bukan gambar yang valid.');
					redirect('admin/pengaturan');
					return;
				}

				// Hapus logo lama jika ada dan berbeda
				if (strpos($logo_saat_ini, 'uploads/logo/') === 0)
				{
					$old_logo_file = FCPATH . 'uploads/logo/' . basename($logo_saat_ini);
					if (file_exists($old_logo_file) && is_file($old_logo_file) && $old_logo_file !== $upload_data['full_path'])
					{
						@unlink($old_logo_file);
					}
				}
				$logo_path = 'uploads/logo/' . $upload_data['file_name'];
			}
		}

		// 3. Simpan Seluruh Kunci ke Tabel pengaturan
		$this->pengaturan_model->set('nama_lembaga', $nama_lembaga);
		$this->pengaturan_model->set('alamat', $alamat);
		$this->pengaturan_model->set('logo', $logo_path);
		$this->pengaturan_model->set('nama_kepala_sekolah', $nama_kepala_sekolah);
		$this->pengaturan_model->set('jam_masuk', $jam_masuk);
		$this->pengaturan_model->set('jam_pulang', $jam_pulang);
		$this->pengaturan_model->set('toleransi_menit', (string)$toleransi_menit);
		$this->pengaturan_model->set('hari_kerja', $hari_kerja_str);
		$this->pengaturan_model->set('pakai_kode_harian', (string)$pakai_kode_harian);
		$this->pengaturan_model->set('pakai_kunci_perangkat', (string)$pakai_kunci_perangkat);

		// 4. Catat ke Activity_log
		$this->activity_log->log(
			'ubah',
			'pengaturan',
			"Memperbarui pengaturan umum aplikasi dan identitas sekolah: {$nama_lembaga} (Kepsek: {$nama_kepala_sekolah})"
		);

		$this->session->set_flashdata('success_msg', 'Pengaturan aplikasi berhasil disimpan.');
		redirect('admin/pengaturan');
	}

	/**
	 * Pastikan folder uploads/logo terlindungi dari eksekusi skrip dan listing direktori
	 *
	 * @param string $upload_dir
	 * @return void
	 */
	private function _ensure_logo_dir_security($upload_dir)
	{
		$htaccess_file = rtrim($upload_dir, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
		if ( ! file_exists($htaccess_file))
		{
			$content = "<IfModule authz_core_module>\n"
				. "    <FilesMatch \"(?i:\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|py|jsp|asp|sh|exe|shtml))$\">\n"
				. "        Require all denied\n"
				. "    </FilesMatch>\n"
				. "</IfModule>\n"
				. "Options -ExecCGI -Indexes\n";
			@file_put_contents($htaccess_file, $content);
		}

		$index_file = rtrim($upload_dir, '/\\') . DIRECTORY_SEPARATOR . 'index.html';
		if ( ! file_exists($index_file))
		{
			@file_put_contents($index_file, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
		}
	}
}

