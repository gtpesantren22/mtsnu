<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Terminal_scan (Admin Utama & Admin)
 *
 * Mengelola terminal pemindai QR Code kehadiran siswa di gerbang sekolah.
 * Sesuai DATABASE.md bagian "Tabel Kehadiran Siswa (Gerbang)" dan ATURAN_INDUK.md:
 * - Dibuka lewat akun Admin Utama atau Admin
 * - Kamera menyala terus dan memindai otomatis tanpa tombol
 * - Wajib HTTPS, jika izin kamera ditolak tampilkan pesan satu baris
 * - Validasi berurutan: fitur aktif, hari kerja dan bukan libur, cari siswa dari qr_id,
 *   siswa aktif, siswa punya kelas aktif pada hari itu.
 * - Scan pertama = Datang (status Hadir / Terlambat dari jam masuk + toleransi)
 * - Scan berikutnya = Pulang (jika sudah lewat jeda minimal). Jika belum, tolak dengan info kapan bisa pulang.
 * - Scan setelah pulang = Tolak ("Sudah pulang").
 * - Scan biasa tidak dicatat di Activity_log.
 * - Tahan race condition dengan transaksi database.
 */
#[\AllowDynamicProperties]
class Terminal_scan extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard: Admin Utama dan Admin diizinkan (Aturan Induk Bagian 4 & 11)
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Terminal Scan hanya dapat diakses oleh Admin.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('absensi_siswa_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Penuh Terminal Scan Gerbang Siswa
	 */
	public function index()
	{
		$today = date('Y-m-d');
		$settings = $this->pengaturan_model->get_all();

		// Cek apakah fitur diaktifkan
		$fitur_aktif = isset($settings['siswa_absensi_aktif']) ? ((int)$settings['siswa_absensi_aktif'] === 1) : TRUE;

		// Cek apakah hari ini adalah hari kerja
		$hari_kerja_str = isset($settings['hari_kerja']) ? (string)$settings['hari_kerja'] : '1,2,3,4,5,6';
		$is_hari_kerja  = $this->absensi_siswa_model->is_hari_kerja($today, $hari_kerja_str);

		// Cek apakah hari ini adalah hari libur
		$hari_libur = $this->absensi_siswa_model->get_hari_libur($today);

		$status_terminal = 'siaga';
		$pesan_terminal  = '';

		if ( ! $fitur_aktif)
		{
			$status_terminal = 'nonaktif';
			$pesan_terminal  = 'Fitur Kehadiran Siswa saat ini sedang dinonaktifkan di Pengaturan Umum.';
		}
		elseif ($hari_libur)
		{
			$status_terminal = 'libur';
			$pesan_terminal  = 'Hari ini adalah hari libur sekolah: ' . html_escape($hari_libur->keterangan);
		}
		elseif ( ! $is_hari_kerja)
		{
			$status_terminal = 'non_kerja';
			$pesan_terminal  = 'Hari ini bukan hari kerja aktif sekolah.';
		}

		$institution = $settings['nama_lembaga'] ?? 'MTs Nahdlatul Ulama';
		$logo_val    = ltrim((string)($settings['logo'] ?? ''), '/\\');
		if ($logo_val !== '' && ! file_exists(FCPATH . $logo_val) && file_exists(FCPATH . 'uploads/logo/' . $logo_val))
		{
			$logo_val = 'uploads/logo/' . $logo_val;
		}

		$this->data['title']            = 'Terminal Scan Kehadiran Siswa';
		$this->data['institution']      = $institution;
		$this->data['institution_logo'] = $logo_val;
		$this->data['today_indonesia']  = tanggal_indonesia($today, TRUE);
		$this->data['status_terminal']  = $status_terminal;
		$this->data['pesan_terminal']   = $pesan_terminal;
		$this->data['can_scan']         = ($status_terminal === 'siaga');

		// Render tampilan terminal layar penuh mandiri
		$this->load->view('admin/terminal_scan/index', $this->data);
	}

	/**
	 * Endpoint AJAX: Proses Pemindaian QR Code Siswa (POST dengan CSRF)
	 */
	public function proses()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->_json_response(FALSE, 'Metode HTTP tidak diizinkan.');
			return;
		}

		$today = date('Y-m-d');
		$settings = $this->pengaturan_model->get_all();

		// 1. Validasi Status Fitur Aktif
		$fitur_aktif = isset($settings['siswa_absensi_aktif']) ? ((int)$settings['siswa_absensi_aktif'] === 1) : TRUE;
		if ( ! $fitur_aktif)
		{
			$this->_json_response(FALSE, 'Fitur Kehadiran Siswa sedang dinonaktifkan di Pengaturan.');
			return;
		}

		// 2. Validasi Hari Kerja dan Bukan Hari Libur
		$hari_kerja_str = isset($settings['hari_kerja']) ? (string)$settings['hari_kerja'] : '1,2,3,4,5,6';
		if ( ! $this->absensi_siswa_model->is_hari_kerja($today, $hari_kerja_str))
		{
			$this->_json_response(FALSE, 'Hari ini bukan hari kerja efektif sekolah.');
			return;
		}

		$hari_libur = $this->absensi_siswa_model->get_hari_libur($today);
		if ($hari_libur)
		{
			$this->_json_response(FALSE, 'Hari ini libur: ' . $hari_libur->keterangan);
			return;
		}

		// 3. Validasi Input QR Code
		$qr_code = trim((string)$this->input->post('qr_code', TRUE));
		if ($qr_code === '')
		{
			$this->_json_response(FALSE, 'Kode QR siswa tidak terdeteksi.');
			return;
		}

		// 4. Cari Siswa Berdasarkan qr_id
		$siswa = $this->absensi_siswa_model->find_siswa_by_qr($qr_code);
		if ( ! $siswa)
		{
			$this->_json_response(FALSE, 'QR Code tidak dikenal.');
			return;
		}

		// 5. Validasi Status Siswa Aktif
		if ($siswa->status !== 'aktif')
		{
			$this->_json_response(FALSE, "Siswa tidak aktif (status: {$siswa->status}).");
			return;
		}

		// 6. Validasi Siswa Terdaftar di Rombel / Kelas Aktif pada Hari Ini
		$kelas_info = $this->absensi_siswa_model->get_active_class_for_date($siswa->id, $today);
		if ( ! $kelas_info)
		{
			$this->_json_response(FALSE, 'Siswa belum terdaftar di kelas aktif pada hari ini.');
			return;
		}

		$kelas_nama = 'Kelas ' . $kelas_info->kelas_nama;

		// 7. Periksa Rekaman Kehadiran Hari Ini
		$absensi = $this->absensi_siswa_model->get_by_siswa_tanggal($siswa->id, $today);

		// ==============================================================
		// KASUS A: Belum Ada Baris Hari Ini -> Catat Presensi Datang
		// ==============================================================
		if ( ! $absensi)
		{
			$jam_sekarang = date('H:i:s');
			$jam_masuk    = $settings['siswa_jam_masuk'] ?? '07:00';
			$toleransi    = isset($settings['siswa_toleransi_menit']) ? (int)$settings['siswa_toleransi_menit'] : 0;

			// Batas keterlambatan = jam_masuk + toleransi
			$batas_masuk_ts = strtotime($jam_masuk) + ($toleransi * 60);
			$jam_datang_ts  = strtotime($jam_sekarang);

			$status = ($jam_datang_ts > $batas_masuk_ts) ? 'terlambat' : 'hadir';

			// Simpan dengan penanganan transaksi database untuk mencegah race condition
			$res = $this->absensi_siswa_model->catat_datang($siswa->id, $kelas_info->kelas_id, $today, $jam_sekarang, $status);
			if ( ! $res['success'])
			{
				$this->_json_response(FALSE, $res['message']);
				return;
			}

			// Masukkan notifikasi WhatsApp datang ke antrean tanpa memperlambat scan
			try
			{
				$this->load->library('notifikasi_lib');
				$this->notifikasi_lib->antre((int)$res['id'], 'datang');
			}
			catch (\Throwable $e)
			{
				log_message('error', 'Antre notifikasi datang gagal: ' . $e->getMessage());
			}

			// Scan biasa tidak dicatat di Activity_log (sesuai spesifikasi)
			$this->_json_response(TRUE, 'Presensi Datang Berhasil', array(
				'tipe'         => 'Datang',
				'nama'         => $siswa->nama,
				'kelas'        => $kelas_nama,
				'jam'          => substr($jam_sekarang, 0, 5),
				'status'       => $status,
				'is_terlambat' => ($status === 'terlambat'),
			));
			return;
		}

		// ==============================================================
		// KASUS B: Sudah Datang dan Belum Pulang -> Catat Pulang / Cek Jeda
		// ==============================================================
		if (empty($absensi->jam_pulang))
		{
			$jam_sekarang = date('H:i:s');
			$jeda_menit   = isset($settings['siswa_jeda_scan_menit']) ? max(1, (int)$settings['siswa_jeda_scan_menit']) : 60;

			$waktu_datang_ts = strtotime($absensi->jam_datang);
			$sekarang_ts     = time();
			$selisih_menit   = ($sekarang_ts - $waktu_datang_ts) / 60;

			// Jika belum melewati jeda minimal
			if ($selisih_menit < $jeda_menit)
			{
				$waktu_bisa_pulang = date('H:i', $waktu_datang_ts + ($jeda_menit * 60));
				$this->_json_response(FALSE, "Presensi pulang baru dapat dicatat mulai pukul {$waktu_bisa_pulang} (jeda minimal {$jeda_menit} menit).");
				return;
			}

			// Catat presensi pulang
			$this->absensi_siswa_model->catat_pulang($absensi->id, $jam_sekarang);

			// Masukkan notifikasi WhatsApp pulang ke antrean tanpa memperlambat scan
			try
			{
				$this->load->library('notifikasi_lib');
				$this->notifikasi_lib->antre((int)$absensi->id, 'pulang');
			}
			catch (\Throwable $e)
			{
				log_message('error', 'Antre notifikasi pulang gagal: ' . $e->getMessage());
			}

			// Scan biasa tidak dicatat di Activity_log (sesuai spesifikasi)
			$this->_json_response(TRUE, 'Presensi Pulang Berhasil', array(
				'tipe'         => 'Pulang',
				'nama'         => $siswa->nama,
				'kelas'        => $kelas_nama,
				'jam'          => substr($jam_sekarang, 0, 5),
				'status'       => $absensi->status,
				'is_terlambat' => ($absensi->status === 'terlambat'),
			));
			return;
		}

		// ==============================================================
		// KASUS C: Sudah Pulang -> Tolak dengan pesan Sudah Pulang
		// ==============================================================
		$jam_pulang_str = substr((string)$absensi->jam_pulang, 0, 5);
		$this->_json_response(FALSE, "Sudah pulang (tercatat pukul {$jam_pulang_str}).");
	}

	/**
	 * Endpoint AJAX POST latar belakang: proses antrean notifikasi WA setiap 5 detik
	 * Hanya Admin Utama dan Admin (dijaga __construct), wajib POST dengan CSRF.
	 */
	public function proses_notifikasi()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->_json_response(FALSE, 'Metode HTTP tidak diizinkan.');
			return;
		}

		// Lepaskan kunci session PHP agar permintaan scan di tab yang sama tidak terblokir
		if (session_status() === PHP_SESSION_ACTIVE)
		{
			session_write_close();
		}

		$this->load->library('notifikasi_lib');
		$res = $this->notifikasi_lib->proses();

		$this->_json_response( ! empty($res['success']), $res['stopped'] ?: 'Selesai', array(
			'processed' => (int)$res['processed'],
			'sent'      => (int)$res['sent'],
			'retried'   => (int)$res['retried'],
			'failed'    => (int)$res['failed'],
			'locked'    => ! empty($res['locked']),
		));
	}

	/**
	 * Helper keluaran JSON terstandar dengan token CSRF baru
	 */
	private function _json_response($success, $message, $data = array())
	{
		$response = array(
			'success'    => (bool)$success,
			'message'    => $message,
			'csrf_name'  => $this->security->get_csrf_token_name(),
			'csrf_token' => $this->security->get_csrf_hash(),
		);

		if ( ! empty($data) && is_array($data))
		{
			$response = array_merge($response, $data);
		}

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}
}
