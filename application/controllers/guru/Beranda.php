<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Beranda Controller (Area Guru & Kepala Sekolah)
 *
 * Mengelola beranda guru dan kepala sekolah:
 * Sesuai Bagian 4, 6, 8, 11, dan 12 ATURAN_INDUK.md serta DATABASE.md:
 * - Kartu Absensi hari ini: status kehadiran, jam datang, jam pulang, tombol Absen Masuk & Absen Pulang.
 * - Tombol membuka pemindai kamera QR (atau langsung simpan jika validasi QR dimatikan).
 * - Validasi berurutan: role guru/kepsek, hari kerja bukan libur, status absen, kunci perangkat, QR atomik.
 * - Simpan absensi_guru dengan jam server (status Hadir / Terlambat otomatis).
 * - Buat QR baru setelah kode dipakai (layar sekolah otomatis berganti).
 * - Jadwal KBM hari ini (khusus guru) dengan status Terisi / Isi Jurnal dan label progres.
 * - Tombol Isi Jurnal terkunci sebelum absen datang.
 * - Kepala sekolah tidak punya bagian jadwal & jurnal.
 * - Absen harian TIDAK dicatat di Activity_log.
 */
#[\AllowDynamicProperties]
class Beranda extends Guru_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('absensi_guru_model');
		$this->load->model('kode_harian_model');
		$this->load->model('jadwal_model');
		$this->load->model('guru_model');
		$this->load->model('pengaturan_model');
		$this->load->model('guru_pengganti_model');
		$this->load->model('jurnal_model');
		$this->load->library('absensi_lib');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Halaman Beranda Utama Guru & Kepala Sekolah
	 */
	public function index()
	{
		$user_id   = (int)$this->session->userdata('user_id');
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		// Fallback jika guru_id belum tersimpan di sesi
		if ( ! $guru_id)
		{
			$guru_row = $this->guru_model->get_by_user_id($user_id);
			if ($guru_row)
			{
				$guru_id = (int)$guru_row->id;
				$this->session->set_userdata('guru_id', $guru_id);
				$this->session->set_userdata('jabatan', $guru_row->jabatan);
			}
		}

		$today = date('Y-m-d');

		// 1. Periksa status kalender kerja (hari kerja atau libur)
		$cek_hari = $this->absensi_lib->cek_hari($today);
		$is_hari_kerja = $cek_hari['is_hari_kerja'];

		// 2. Ambil rekaman absensi hari ini milik guru
		$absensi_today = $guru_id ? $this->absensi_guru_model->get_by_guru_tanggal($guru_id, $today) : NULL;

		// 3. Evaluasi status absensi dan ketersediaan tombol (Sesuai Aturan Induk Bagian 12)
		$can_absen_masuk  = FALSE;
		$can_absen_pulang = FALSE;
		$status_kehadiran = 'belum_absen';
		$status_label     = 'Belum absen';
		$status_keterangan = '';

		if ( ! $is_hari_kerja)
		{
			// Hari libur atau non-kerja: kedua tombol nonaktif
			$can_absen_masuk  = FALSE;
			$can_absen_pulang = FALSE;
			if ($cek_hari['is_libur'])
			{
				$status_kehadiran = 'libur';
				$status_label     = 'Hari libur';
				$status_keterangan = !empty($cek_hari['keterangan']) ? $cek_hari['keterangan'] : '';
			}
			else
			{
				$status_kehadiran = 'non_kerja';
				$status_label     = 'Bukan hari kerja';
				$status_keterangan = !empty($cek_hari['keterangan']) ? $cek_hari['keterangan'] : '';
			}
		}
		else
		{
			// Hari kerja aktif
			if ($absensi_today && in_array($absensi_today->status, array('izin', 'sakit', 'dinas'), TRUE))
			{
				// Izin/Sakit/Dinas yang diinput admin
				$can_absen_masuk   = FALSE;
				$can_absen_pulang  = FALSE;
				$status_kehadiran  = $absensi_today->status;
				$status_label      = ucfirst($absensi_today->status);
				$status_keterangan = ! empty($absensi_today->keterangan) ? $absensi_today->keterangan : '';
			}
			elseif ( ! $absensi_today || empty($absensi_today->jam_datang))
			{
				// Belum absen masuk
				$can_absen_masuk  = TRUE;
				$can_absen_pulang = FALSE;
				$status_kehadiran = 'belum_absen';
				$status_label     = 'Belum absen';
			}
			elseif ( ! empty($absensi_today->jam_datang) && empty($absensi_today->jam_pulang))
			{
				// Sudah absen masuk, belum absen pulang
				$can_absen_masuk  = FALSE;
				$can_absen_pulang = TRUE;
				$status_kehadiran = 'sudah_datang';
				$status_label     = 'Sudah datang';
				if ($absensi_today->sumber === 'admin' && ! empty($absensi_today->keterangan))
				{
					$status_keterangan = 'Dikoreksi admin: ' . $absensi_today->keterangan;
				}
			}
			else
			{
				// Sudah selesai absen datang dan pulang
				$can_absen_masuk  = FALSE;
				$can_absen_pulang = FALSE;
				$status_kehadiran = 'selesai';
				$status_label     = 'Selesai';
				if ($absensi_today->sumber === 'admin' && ! empty($absensi_today->keterangan))
				{
					$status_keterangan = 'Dikoreksi admin: ' . $absensi_today->keterangan;
				}
			}
		}

		// 4. Konfigurasi pengaturan absensi
		$pakai_kode_harian     = (int)$this->pengaturan_model->get('pakai_kode_harian', 1);
		$jam_masuk_cfg         = $this->pengaturan_model->get('jam_masuk', '07:00');
		$jam_pulang_cfg        = $this->pengaturan_model->get('jam_pulang', '14:00');
		$toleransi_menit_cfg   = (int)$this->pengaturan_model->get('toleransi_menit', 0);

		// 5. Data Jadwal Hari Ini per Sesi (Khusus Guru, jika hari kerja)
		$jadwal_today          = array();
		$progres_jurnal        = array('terisi' => 0, 'total' => 0, 'label' => '0 dari 0 sesi terisi');
		$has_absen_datang      = ($absensi_today && ! empty($absensi_today->jam_datang));
		$kepsek_kehadiran_hari = array();
		$kepsek_jurnal_hari    = array();

		if ($user_role === 'guru' && $is_hari_kerja && $guru_id)
		{
			$sem_aktif = $this->db->get_where('semester', array('is_active' => 1))->row();
			$semester_id = $sem_aktif ? (int)$sem_aktif->id : 0;

			$jadwal_today = $this->jadwal_model->get_sesi_mengajar_guru_tanggal($guru_id, $today, $semester_id);

			$terisi_count = 0;
			foreach ($jadwal_today as $sesi)
			{
				if ($sesi->status_sesi === 'terisi')
				{
					$terisi_count++;
				}
			}

			$total_sesi = count($jadwal_today);
			$progres_jurnal = array(
				'terisi' => $terisi_count,
				'total'  => $total_sesi,
				'label'  => "{$terisi_count} dari {$total_sesi} sesi terisi",
			);
		}
		elseif ($user_role === 'kepsek')
		{
			$kepsek_kehadiran_hari = $this->absensi_guru_model->get_dashboard_kehadiran_hari_ini($today, $is_hari_kerja);
			$kepsek_jurnal_hari    = $this->jurnal_model->get_dashboard_jurnal_hari_ini($today, $is_hari_kerja);
		}

		$data = array(
			'title'                 => 'Beranda',
			'active_tab'            => 'beranda',
			'user_role'             => $user_role,
			'guru_id'               => $guru_id,
			'user_photo'            => isset($this->data['user_photo']) ? $this->data['user_photo'] : '',
			'today'                 => $today,
			'cek_hari'              => $cek_hari,
			'is_hari_kerja'         => $is_hari_kerja,
			'absensi_today'         => $absensi_today,
			'can_absen_masuk'       => $can_absen_masuk,
			'can_absen_pulang'      => $can_absen_pulang,
			'status_kehadiran'      => $status_kehadiran,
			'status_label'          => $status_label,
			'status_keterangan'     => $status_keterangan,
			'has_absen_datang'      => $has_absen_datang,
			'pakai_kode_harian'     => $pakai_kode_harian,
			'jam_masuk_cfg'         => $jam_masuk_cfg,
			'jam_pulang_cfg'        => $jam_pulang_cfg,
			'toleransi_menit_cfg'   => $toleransi_menit_cfg,
			'jadwal_today'          => $jadwal_today,
			'progres_jurnal'        => $progres_jurnal,
			'kepsek_kehadiran_hari' => $kepsek_kehadiran_hari,
			'kepsek_jurnal_hari'    => $kepsek_jurnal_hari,
			'success_msg'           => $this->session->flashdata('success_msg'),
			'error_msg'             => $this->session->flashdata('error_msg'),
		);

		return $this->render('guru/beranda', $data);
	}

	/**
	 * Endpoint AJAX / Form POST: Pemrosesan Absensi Datang & Pulang
	 * Memvalidasi berurutan: role guru/kepsek, hari kerja, status absen, kunci perangkat, dan QR atomik.
	 */
	public function absen()
	{
		// Set header JSON
		$this->output->set_content_type('application/json');

		if ($this->input->method(TRUE) !== 'POST')
		{
			$this->output->set_status_header(405)->set_output(json_encode(array(
				'success'    => FALSE,
				'message'    => 'Metode tidak diizinkan.',
				'csrf_token' => $this->security->get_csrf_hash(),
			)));
			return;
		}

		$user_id   = (int)$this->session->userdata('user_id');
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		// 1. Validasi Peran (Role Guard Ketat)
		if ( ! in_array($user_role, array('guru', 'kepsek')))
		{
			$this->output->set_output(json_encode(array(
				'success'    => FALSE,
				'message'    => 'Akses ditolak: Hanya Guru dan Kepala Sekolah yang dapat melakukan absensi.',
				'csrf_token' => $this->security->get_csrf_hash(),
			)));
			return;
		}

		if ( ! $guru_id)
		{
			$guru_row = $this->guru_model->get_by_user_id($user_id);
			if ($guru_row)
			{
				$guru_id = (int)$guru_row->id;
				$this->session->set_userdata('guru_id', $guru_id);
			}
			else
			{
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => 'Data profil guru tidak ditemukan. Silakan hubungi Administrator.',
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}
		}

		$jenis_absen     = trim((string)$this->input->post('jenis_absen', TRUE));
		$kode            = trim((string)$this->input->post('kode', TRUE));
		$device_info_raw = trim((string)$this->input->post('device_info', TRUE));
		$device_info     = substr(($device_info_raw !== '') ? $device_info_raw : (string)$this->input->user_agent(), 0, 255);

		if ( ! in_array($jenis_absen, array('datang', 'pulang'), TRUE))
		{
			$this->output->set_output(json_encode(array(
				'success'    => FALSE,
				'message'    => 'Jenis presensi tidak valid.',
				'csrf_token' => $this->security->get_csrf_hash(),
			)));
			return;
		}

		$today = date('Y-m-d');

		// 2. Validasi Kalender Kerja (Bukan hari libur / non-kerja)
		$cek_hari = $this->absensi_lib->cek_hari($today);
		if ( ! $cek_hari['is_hari_kerja'])
		{
			$this->output->set_output(json_encode(array(
				'success'    => FALSE,
				'message'    => 'Absensi tidak dapat dilakukan karena hari ini adalah ' . $cek_hari['keterangan'] . '.',
				'csrf_token' => $this->security->get_csrf_hash(),
			)));
			return;
		}

		// 3. Validasi Status Absen Sesuai Jenis (Pulang hanya setelah datang, cegah absen ganda)
		$absen_now = $this->absensi_guru_model->get_by_guru_tanggal($guru_id, $today);

		if ($jenis_absen === 'datang')
		{
			if ($absen_now && ! empty($absen_now->jam_datang))
			{
				$jam_str = date('H:i', strtotime($absen_now->jam_datang));
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => "Anda sudah melakukan absen datang hari ini pada pukul {$jam_str} WIB.",
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}

			if ($absen_now && in_array($absen_now->status, array('izin', 'sakit', 'dinas')))
			{
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => 'Anda tercatat ' . $absen_now->status . ' pada hari ini.',
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}
		}
		elseif ($jenis_absen === 'pulang')
		{
			if ( ! $absen_now || empty($absen_now->jam_datang))
			{
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => 'Absen pulang ditolak: Anda belum melakukan absen datang pada hari ini.',
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}

			if ( ! empty($absen_now->jam_pulang))
			{
				$jam_str = date('H:i', strtotime($absen_now->jam_pulang));
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => "Anda sudah melakukan absen pulang hari ini pada pukul {$jam_str} WIB.",
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}
		}

		// 4. Validasi Kunci Perangkat jika Fitur Aktif
		$pakai_kunci_perangkat = (int)$this->pengaturan_model->get('pakai_kunci_perangkat', 0);
		if ($pakai_kunci_perangkat === 1)
		{
			$user_data = $this->db->where('id', $user_id)->get('users')->row();
			if ($user_data && ! empty($user_data->device_id))
			{
				// Verifikasi kecocokan perangkat
				$cookie_token = $this->input->cookie('mtsnu_device_token');
				$token_match = FALSE;
				if ($cookie_token)
				{
					$cookie_hash = hash('sha256', $cookie_token);
					if (hash_equals($user_data->device_id, $cookie_hash))
					{
						$token_match = TRUE;
					}
				}

				if ( ! $token_match)
				{
					$this->output->set_output(json_encode(array(
						'success'    => FALSE,
						'message'    => 'Perangkat tidak cocok dengan kunci perangkat akun Anda. Silakan hubungi Administrator untuk mereset kunci perangkat.',
						'csrf_token' => $this->security->get_csrf_hash(),
					)));
					return;
				}
			}
		}

		// 5. Validasi Kode QR jika Fitur Aktif (UPDATE Atomik)
		$pakai_kode_harian = (int)$this->pengaturan_model->get('pakai_kode_harian', 1);
		if ($pakai_kode_harian === 1)
		{
			if (empty($kode) || strlen($kode) !== 10)
			{
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => 'Kode QR tidak valid. Silakan arahkan kamera tepat pada QR di layar sekolah.',
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}

			// Pemakaian atomik: UPDATE ... WHERE status = 'belum_dipakai'
			$used_success = $this->kode_harian_model->mark_as_used($kode, $guru_id, $jenis_absen);
			if ( ! $used_success)
			{
				$this->output->set_output(json_encode(array(
					'success'    => FALSE,
					'message'    => 'Kode QR tidak berlaku atau sudah dipakai oleh pengguna lain. Silakan pindai kode QR terbaru di layar sekolah.',
					'csrf_token' => $this->security->get_csrf_hash(),
				)));
				return;
			}

			// Buat QR baru untuk layar sekolah sehingga langsung siap untuk pengguna berikutnya
			$this->kode_harian_model->get_or_create_active_code($today);
		}

		// 6. Simpan / Perbarui Data Absensi Menggunakan Jam Server
		$now_time = date('H:i:s');
		$status_result = 'hadir';

		if ($jenis_absen === 'datang')
		{
			// Tentukan status Hadir atau Terlambat berdasarkan jam masuk & toleransi
			$jam_masuk_cfg = trim((string)$this->pengaturan_model->get('jam_masuk', '07:00'));
			if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $jam_masuk_cfg, $jm))
			{
				$jam_masuk_full = "{$jm[1]}:{$jm[2]}:" . (isset($jm[3]) && $jm[3] !== '' ? $jm[3] : '00');
			}
			else
			{
				$jam_masuk_full = '07:00:00';
			}
			$toleransi_menit_cfg = max(0, (int)$this->pengaturan_model->get('toleransi_menit', 0));

			$limit_time_str = date('H:i:s', strtotime("{$today} {$jam_masuk_full}") + ($toleransi_menit_cfg * 60));
			if ($now_time > $limit_time_str)
			{
				$status_result = 'terlambat';
			}
			else
			{
				$status_result = 'hadir';
			}

			if ($absen_now)
			{
				// Baris sudah ada (misal baris placeholder dibuat admin), perbarui
				$data_update = array(
					'jam_datang'  => $now_time,
					'status'      => $status_result,
					'sumber'      => 'guru',
					'device_info' => $device_info,
				);
				$this->absensi_guru_model->update_pulang($guru_id, $today, $data_update);
			}
			else
			{
				// Sisipkan baris absensi baru
				$data_insert = array(
					'guru_id'     => $guru_id,
					'tanggal'     => $today,
					'jam_datang'  => $now_time,
					'jam_pulang'  => NULL,
					'status'      => $status_result,
					'keterangan'  => NULL,
					'sumber'      => 'guru',
					'device_info' => $device_info,
				);
				$this->absensi_guru_model->insert($data_insert);
			}

			$status_text = ($status_result === 'terlambat') ? 'Terlambat' : 'Hadir';
			$jam_formatted = date('H:i', strtotime($now_time));
			$success_msg = "Berhasil absen datang pukul {$jam_formatted} WIB (Status: {$status_text}).";
		}
		else
		{
			// Absen Pulang
			$data_update = array(
				'jam_pulang'  => $now_time,
				'device_info' => $device_info,
			);
			$this->absensi_guru_model->update_pulang($guru_id, $today, $data_update);

			$jam_formatted = date('H:i', strtotime($now_time));
			$success_msg = "Berhasil absen pulang pukul {$jam_formatted} WIB.";
			$status_result = $absen_now->status;
		}

		// 7. TIDAK dicatat di Activity_log (Sesuai Bagian 8 ATURAN_INDUK.md)

		// 8. Kembalikan respons JSON lengkap
		$this->output->set_output(json_encode(array(
			'success'     => TRUE,
			'message'     => $success_msg,
			'jenis_absen' => $jenis_absen,
			'jam'         => date('H:i', strtotime($now_time)),
			'status'      => $status_result,
			'csrf_token'  => $this->security->get_csrf_hash(),
		)));
	}
}
