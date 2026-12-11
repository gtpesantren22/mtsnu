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
		$this->load->helper('nomor');
		$this->load->library('form_validation');
		$this->load->library('fonnte_lib');
	}

	/**
	 * Halaman Utama Pengaturan Aplikasi
	 */
	public function index()
	{
		// Ambil seluruh data konfigurasi saat ini
		$settings = $this->pengaturan_model->get_all();

		// Default values jika belum ada di database
		$logo_val = ltrim((string)($settings['logo'] ?? ''), '/\\');
		if ($logo_val !== '' && ! file_exists(FCPATH . $logo_val) && file_exists(FCPATH . 'uploads/logo/' . $logo_val))
		{
			$logo_val = 'uploads/logo/' . $logo_val;
		}

		$data_pengaturan = array(
			'nama_lembaga'          => $settings['nama_lembaga'] ?? 'MTs Nahdlatul Ulama',
			'alamat'                => $settings['alamat'] ?? 'Jl. Pendidikan No. 1',
			'logo'                  => $logo_val,
			'nama_kepala_sekolah'   => $settings['nama_kepala_sekolah'] ?? 'H. Ahmad Dahlan, M.Pd.',
			'jam_masuk'             => $settings['jam_masuk'] ?? '07:00',
			'jam_pulang'            => $settings['jam_pulang'] ?? '14:00',
			'toleransi_menit'       => isset($settings['toleransi_menit']) ? (int)$settings['toleransi_menit'] : 0,
			'hari_kerja'            => $settings['hari_kerja'] ?? '1,2,3,4,5,6',
			'pakai_kode_harian'     => isset($settings['pakai_kode_harian']) ? (int)$settings['pakai_kode_harian'] : 1,
			'pakai_kunci_perangkat' => isset($settings['pakai_kunci_perangkat']) ? (int)$settings['pakai_kunci_perangkat'] : 1,
			'siswa_absensi_aktif'   => isset($settings['siswa_absensi_aktif']) ? (int)$settings['siswa_absensi_aktif'] : 1,
			'siswa_jam_masuk'       => $settings['siswa_jam_masuk'] ?? '07:00',
			'siswa_jam_pulang'      => $settings['siswa_jam_pulang'] ?? '13:00',
			'siswa_toleransi_menit' => isset($settings['siswa_toleransi_menit']) ? (int)$settings['siswa_toleransi_menit'] : 0,
			'siswa_jeda_scan_menit' => isset($settings['siswa_jeda_scan_menit']) ? (int)$settings['siswa_jeda_scan_menit'] : 60,
			'wa_aktif'              => isset($settings['wa_aktif']) ? (int)$settings['wa_aktif'] : 0,
			'wa_jeda_detik'         => isset($settings['wa_jeda_detik']) ? max(1, (int)$settings['wa_jeda_detik']) : 8,
			'has_wa_token'          => $this->fonnte_lib->has_saved_token(),
			'wa_rekap_guru_aktif'   => isset($settings['wa_rekap_guru_aktif']) ? (int)$settings['wa_rekap_guru_aktif'] : 0,
			'wa_rekap_pagi_aktif'   => isset($settings['wa_rekap_pagi_aktif']) ? (int)$settings['wa_rekap_pagi_aktif'] : 0,
			'wa_rekap_pagi_jam'     => $settings['wa_rekap_pagi_jam'] ?? '08:00',
			'wa_rekap_sore_jam'     => $settings['wa_rekap_sore_jam'] ?? '15:30',
			'has_wa_grup_id'        => $this->fonnte_lib->has_saved_group_id(),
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
		$this->form_validation->set_rules('siswa_jam_masuk', 'Jam Masuk Siswa', 'trim|required');
		$this->form_validation->set_rules('siswa_jam_pulang', 'Jam Pulang Siswa', 'trim|required');
		$this->form_validation->set_rules('siswa_toleransi_menit', 'Toleransi Keterlambatan Siswa', 'trim|required|is_natural');
		$this->form_validation->set_rules('siswa_jeda_scan_menit', 'Jeda Minimal Scan Pulang Siswa', 'trim|required|greater_than_equal_to[1]');
		$this->form_validation->set_rules('wa_jeda_detik', 'Jeda Antarpesan WhatsApp', 'trim|required|greater_than_equal_to[1]|less_than_equal_to[300]');
		$this->form_validation->set_rules('wa_rekap_pagi_jam', 'Jam Rekap Pagi Guru', 'trim|required');
		$this->form_validation->set_rules('wa_rekap_sore_jam', 'Jam Rekap Sore Guru', 'trim|required');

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
			$this->session->set_flashdata('error_msg', 'Format Jam Masuk dan Jam Pulang Guru harus JJ:MM yang valid.');
			redirect('admin/pengaturan');
			return;
		}
		$jam_masuk  = "{$m_masuk[1]}:{$m_masuk[2]}";
		$jam_pulang = "{$m_pulang[1]}:{$m_pulang[2]}";

		// Pengaturan Kehadiran Siswa (Terminal Gerbang)
		$siswa_absensi_aktif   = $this->input->post('siswa_absensi_aktif') ? 1 : 0;
		$siswa_jam_masuk_raw   = trim((string)$this->input->post('siswa_jam_masuk', TRUE));
		$siswa_jam_pulang_raw  = trim((string)$this->input->post('siswa_jam_pulang', TRUE));
		$siswa_toleransi_menit = (int)$this->input->post('siswa_toleransi_menit', TRUE);
		$siswa_jeda_scan_menit = max(1, (int)$this->input->post('siswa_jeda_scan_menit', TRUE));

		if ( ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $siswa_jam_masuk_raw, $m_sm) || ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $siswa_jam_pulang_raw, $m_sp))
		{
			$this->session->set_flashdata('error_msg', 'Format Jam Masuk dan Jam Pulang Siswa harus JJ:MM yang valid.');
			redirect('admin/pengaturan');
			return;
		}
		$siswa_jam_masuk  = "{$m_sm[1]}:{$m_sm[2]}";
		$siswa_jam_pulang = "{$m_sp[1]}:{$m_sp[2]}";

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

		// Pengaturan Notifikasi WhatsApp (Fonnte)
		$old_wa_aktif            = (int)$this->pengaturan_model->get('wa_aktif', 0);
		$old_wa_jeda             = (int)$this->pengaturan_model->get('wa_jeda_detik', 8);
		$old_wa_rekap_guru_aktif = (int)$this->pengaturan_model->get('wa_rekap_guru_aktif', 0);
		$old_wa_rekap_pagi_aktif = (int)$this->pengaturan_model->get('wa_rekap_pagi_aktif', 0);
		$old_wa_rekap_pagi_jam   = (string)$this->pengaturan_model->get('wa_rekap_pagi_jam', '08:00');
		$old_wa_rekap_sore_jam   = (string)$this->pengaturan_model->get('wa_rekap_sore_jam', '15:30');

		$wa_aktif            = $this->input->post('wa_aktif') ? 1 : 0;
		$wa_jeda_detik       = max(1, min(300, (int)$this->input->post('wa_jeda_detik', TRUE)));
		$wa_rekap_guru_aktif = $this->input->post('wa_rekap_guru_aktif') ? 1 : 0;
		$wa_rekap_pagi_aktif = $this->input->post('wa_rekap_pagi_aktif') ? 1 : 0;
		$wa_pagi_jam_raw     = trim((string)$this->input->post('wa_rekap_pagi_jam', TRUE));
		$wa_sore_jam_raw     = trim((string)$this->input->post('wa_rekap_sore_jam', TRUE));

		if ( ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $wa_pagi_jam_raw, $m_rpagi) || ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $wa_sore_jam_raw, $m_rsore))
		{
			$this->session->set_flashdata('error_msg', 'Format Jam Rekap Pagi dan Jam Rekap Sore harus JJ:MM yang valid.');
			redirect('admin/pengaturan');
			return;
		}
		$wa_rekap_pagi_jam = "{$m_rpagi[1]}:{$m_rpagi[2]}";
		$wa_rekap_sore_jam = "{$m_rsore[1]}:{$m_rsore[2]}";

		if ($wa_rekap_pagi_jam >= $wa_rekap_sore_jam)
		{
			$this->session->set_flashdata('error_msg', 'Jam Rekap Pagi harus lebih awal daripada Jam Rekap Sore.');
			redirect('admin/pengaturan');
			return;
		}

		$wa_token_raw  = trim((string)$this->input->post('wa_token', FALSE));
		$wa_token_upd  = FALSE;
		$wa_grup_raw   = trim((string)$this->input->post('wa_grup_id', FALSE));
		$wa_grup_upd   = FALSE;

		$encrypted_token = NULL;
		if ($wa_token_raw !== '')
		{
			$encrypted_token = $this->fonnte_lib->encrypt_token($wa_token_raw);
			if ($encrypted_token === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Gagal mengenkripsi token Fonnte. Periksa encryption_key di konfigurasi.');
				redirect('admin/pengaturan');
				return;
			}
			$wa_token_upd = TRUE;
		}

		$encrypted_grup = NULL;
		if ($wa_grup_raw !== '')
		{
			if ( ! validasi_grup_wa_id($wa_grup_raw))
			{
				$this->session->set_flashdata('error_msg', 'Format ID Grup WhatsApp tidak valid. Gunakan angka dan tanda hubung yang diakhiri @g.us.');
				redirect('admin/pengaturan');
				return;
			}

			$encrypted_grup = $this->fonnte_lib->encrypt_group_id($wa_grup_raw);
			if ($encrypted_grup === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Gagal mengenkripsi ID Grup WhatsApp. Periksa encryption_key di konfigurasi.');
				redirect('admin/pengaturan');
				return;
			}
			$wa_grup_upd = TRUE;
		}

		if ($wa_token_upd && $encrypted_token !== NULL)
		{
			$this->pengaturan_model->set('wa_token', $encrypted_token);
		}
		if ($wa_grup_upd && $encrypted_grup !== NULL)
		{
			$this->pengaturan_model->set('wa_grup_id', $encrypted_grup);
		}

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
		$this->pengaturan_model->set('siswa_absensi_aktif', (string)$siswa_absensi_aktif);
		$this->pengaturan_model->set('siswa_jam_masuk', $siswa_jam_masuk);
		$this->pengaturan_model->set('siswa_jam_pulang', $siswa_jam_pulang);
		$this->pengaturan_model->set('siswa_toleransi_menit', (string)$siswa_toleransi_menit);
		$this->pengaturan_model->set('siswa_jeda_scan_menit', (string)$siswa_jeda_scan_menit);
		$this->pengaturan_model->set('wa_aktif', (string)$wa_aktif);
		$this->pengaturan_model->set('wa_jeda_detik', (string)$wa_jeda_detik);
		$this->pengaturan_model->set('wa_rekap_guru_aktif', (string)$wa_rekap_guru_aktif);
		$this->pengaturan_model->set('wa_rekap_pagi_aktif', (string)$wa_rekap_pagi_aktif);
		$this->pengaturan_model->set('wa_rekap_pagi_jam', $wa_rekap_pagi_jam);
		$this->pengaturan_model->set('wa_rekap_sore_jam', $wa_rekap_sore_jam);

		// 4. Catat ke Activity_log
		$this->activity_log->log(
			'ubah',
			'pengaturan',
			"Memperbarui pengaturan umum aplikasi dan identitas sekolah: {$nama_lembaga} (Kepsek: {$nama_kepala_sekolah})"
		);

		if ($wa_token_upd || $wa_aktif !== $old_wa_aktif || $wa_jeda_detik !== $old_wa_jeda)
		{
			$wa_status_str = $wa_aktif ? 'Aktif' : 'Nonaktif';
			$token_note    = $wa_token_upd ? ', Token diperbarui' : '';
			$this->activity_log->log(
				'ubah_notifikasi_wa',
				'pengaturan',
				"Memperbarui pengaturan Notifikasi WhatsApp (Status: {$wa_status_str}, Jeda: {$wa_jeda_detik} detik{$token_note})"
			);
		}

		if (
			$wa_grup_upd
			|| $wa_rekap_guru_aktif !== $old_wa_rekap_guru_aktif
			|| $wa_rekap_pagi_aktif !== $old_wa_rekap_pagi_aktif
			|| $wa_rekap_pagi_jam !== $old_wa_rekap_pagi_jam
			|| $wa_rekap_sore_jam !== $old_wa_rekap_sore_jam
		)
		{
			$rekap_guru_str = $wa_rekap_guru_aktif ? 'Aktif' : 'Nonaktif';
			$rekap_pagi_str = $wa_rekap_pagi_aktif ? 'Aktif' : 'Nonaktif';
			$grup_note      = $wa_grup_upd ? ', ID grup diperbarui' : '';
			$this->activity_log->log(
				'ubah_rekap_wa_guru',
				'pengaturan',
				"Memperbarui pengaturan Rekap Grup WhatsApp (Rekap Guru: {$rekap_guru_str}, Rekap Pagi: {$rekap_pagi_str} {$wa_rekap_pagi_jam}, Sore: {$wa_rekap_sore_jam}{$grup_note})"
			);
		}

		$this->session->set_flashdata('success_msg', 'Pengaturan aplikasi berhasil disimpan.');
		redirect('admin/pengaturan');
	}

	/**
	 * Endpoint AJAX GET: Cek status koneksi perangkat WhatsApp di Fonnte (Admin Utama)
	 */
	public function wa_status()
	{
		$res = $this->fonnte_lib->check_device();

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array(
				'success'       => (bool)$res['success'],
				'connected'     => (bool)$res['connected'],
				'unreachable'   => (bool)$res['unreachable'],
				'status_key'    => $res['status_key'],
				'status_label'  => $res['status_label'],
				'device_name'   => $res['device_name'],
				'device_number' => $res['device_number'],
				'reason'        => $res['reason'],
			)));
	}

	/**
	 * Endpoint AJAX POST: Minta QR Code koneksi WhatsApp dari Fonnte (Admin Utama)
	 */
	public function wa_qr()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->_json_csrf_response(FALSE, 'Metode HTTP tidak diizinkan.');
			return;
		}

		$res = $this->fonnte_lib->get_qr();

		$this->_json_csrf_response($res['success'], $res['reason'], array(
			'connected'   => (bool)$res['connected'],
			'unreachable' => (bool)$res['unreachable'],
			'qr_base64'   => $res['qr_base64'],
			'reason'      => $res['reason'],
		));
	}

	/**
	 * Endpoint AJAX POST: Kirim langsung satu pesan uji WhatsApp via Fonnte (Admin Utama)
	 */
	public function wa_test()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->_json_csrf_response(FALSE, 'Metode HTTP tidak diizinkan.');
			return;
		}

		$nomor_raw   = trim((string)$this->input->post('nomor', TRUE));
		$nomor_valid = parse_nomor_wa($nomor_raw);

		if ($nomor_valid === NULL)
		{
			$this->_json_csrf_response(FALSE, 'Nomor tidak valid. Gunakan format 08... atau 628... (8-13 angka setelah 62).');
			return;
		}

		$token = $this->fonnte_lib->get_saved_token();
		if ($token === '')
		{
			$this->_json_csrf_response(FALSE, 'Token Fonnte belum diisi. Simpan token terlebih dahulu.');
			return;
		}

		$nama_lembaga = (string)$this->pengaturan_model->get('nama_lembaga', 'MTs Nahdlatul Ulama');
		$pesan        = "Uji koneksi WhatsApp {$nama_lembaga} berhasil dikirim pada " . date('d/m/Y H:i') . " WIB.";

		$send_res = $this->fonnte_lib->send_message($token, $nomor_valid, $pesan);

		// Catat ke Activity_log tanpa nilai token
		$log_status = $send_res['success'] ? 'berhasil' : 'gagal (' . $send_res['reason'] . ')';
		$this->activity_log->log(
			'kirim_pesan_uji',
			'pengaturan',
			"Kirim pesan uji WhatsApp ke {$nomor_valid}: {$log_status}"
		);

		$msg = $send_res['success']
			? "Pesan uji berhasil dikirim ke {$nomor_valid}."
			: $send_res['reason'];

		$this->_json_csrf_response($send_res['success'], $msg, array(
			'target' => $nomor_valid,
		));
	}

	/**
	 * Endpoint AJAX POST: Kirim langsung satu pesan uji ke Grup WhatsApp via Fonnte (Admin Utama)
	 */
	public function wa_test_grup()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->_json_csrf_response(FALSE, 'Metode HTTP tidak diizinkan.');
			return;
		}

		$token = $this->fonnte_lib->get_saved_token();
		if ($token === '')
		{
			$this->_json_csrf_response(FALSE, 'Token Fonnte belum diisi. Simpan token terlebih dahulu.');
			return;
		}

		$grup_id = $this->fonnte_lib->get_saved_group_id();
		if ($grup_id === '')
		{
			$this->_json_csrf_response(FALSE, 'ID Grup WhatsApp belum diisi. Simpan ID grup terlebih dahulu.');
			return;
		}

		$nama_lembaga = (string)$this->pengaturan_model->get('nama_lembaga', 'MTs Nahdlatul Ulama');
		$pesan        = "Uji koneksi rekap grup WhatsApp {$nama_lembaga} berhasil dikirim pada " . date('d/m/Y H:i') . " WIB.";

		$send_res = $this->fonnte_lib->send_message($token, $grup_id, $pesan);

		// Catat ke Activity_log tanpa nilai ID grup maupun token
		$log_status = $send_res['success'] ? 'berhasil' : 'gagal (' . $send_res['reason'] . ')';
		$this->activity_log->log(
			'kirim_pesan_uji_grup',
			'pengaturan',
			"Kirim pesan uji WhatsApp ke grup guru: {$log_status}"
		);

		$msg = $send_res['success']
			? 'Pesan uji berhasil dikirim ke grup WhatsApp.'
			: $send_res['reason'];

		$this->_json_csrf_response($send_res['success'], $msg);
	}

	/**
	 * Endpoint POST: Masukkan rekap kehadiran guru manual (Pagi/Sore) ke antrean grup (Admin Utama)
	 */
	public function wa_rekap_manual()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/pengaturan');
			return;
		}

		$jenis = trim((string)$this->input->post('jenis', TRUE));
		if ( ! in_array($jenis, array('rekap_pagi', 'rekap_sore'), TRUE))
		{
			$this->session->set_flashdata('error_msg', 'Pilih jenis rekap Pagi atau Sore yang valid.');
			redirect('admin/pengaturan');
			return;
		}

		if ( ! $this->fonnte_lib->has_saved_group_id())
		{
			$this->session->set_flashdata('error_msg', 'ID Grup WhatsApp belum disimpan. Simpan ID grup pada Pengaturan WhatsApp terlebih dahulu.');
			redirect('admin/pengaturan');
			return;
		}

		$this->load->library('notifikasi_lib');
		$res         = $this->notifikasi_lib->antre_rekap($jenis, date('Y-m-d'), TRUE);
		$label_jenis = ($jenis === 'rekap_pagi') ? 'Rekap Pagi' : 'Rekap Sore';

		if ( ! empty($res['success']) && (int)($res['inserted'] ?? 0) > 0)
		{
			$bagian = (int)$res['inserted'];
			$this->activity_log->log(
				'kirim_rekap_manual',
				'pengaturan',
				"Memasukkan {$label_jenis} manual guru ke antrean pengiriman grup WhatsApp ({$bagian} bagian)"
			);
			$this->session->set_flashdata('success_msg', "{$label_jenis} manual berhasil dimasukkan ke antrean pengiriman grup ({$bagian} bagian).");
		}
		else
		{
			$alasan = ! empty($res['reason']) ? $res['reason'] : 'Gagal memasukkan rekap manual ke antrean.';
			$this->session->set_flashdata('error_msg', $alasan);
		}

		redirect('admin/pengaturan');
	}

	/**
	 * Helper keluaran JSON dengan token CSRF terbaru
	 */
	private function _json_csrf_response($success, $message, $extra = array())
	{
		$payload = array(
			'success'    => (bool)$success,
			'message'    => (string)$message,
			'csrf_name'  => $this->security->get_csrf_token_name(),
			'csrf_token' => $this->security->get_csrf_hash(),
		);

		if ( ! empty($extra) && is_array($extra))
		{
			$payload = array_merge($payload, $extra);
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($payload));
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
				. "<IfModule !authz_core_module>\n"
				. "    <FilesMatch \"(?i:\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|py|jsp|asp|sh|exe|shtml))$\">\n"
				. "        Order Allow,Deny\n"
				. "        Deny from all\n"
				. "    </FilesMatch>\n"
				. "</IfModule>\n";
			@file_put_contents($htaccess_file, $content);
		}

		$index_file = rtrim($upload_dir, '/\\') . DIRECTORY_SEPARATOR . 'index.html';
		if ( ! file_exists($index_file))
		{
			@file_put_contents($index_file, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
		}
	}
}

