<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Layar QR Presensi Sekolah
 *
 * Menampilkan layar penuh QR Code sekali pakai untuk komputer Tata Usaha (TU).
 * Sesuai Bagian 6 & 11 ATURAN_INDUK.md dan DATABASE.md:
 * - Dibuka setelah login sebagai Admin Utama atau Admin
 * - Menampilkan satu QR code besar (string 10 karakter dari kode belum_dipakai)
 * - QR dibuat di browser via qrcode.min.js lokal, string kode TIDAK ditulis di layar
 * - Halaman polling status setiap 3 detik via AJAX
 * - Begitu kode dipakai, QR langsung berganti ke kode baru
 * - Menampilkan nama lembaga dan keterangan pemakaian terakhir
 */
#[\AllowDynamicProperties]
class Layar_qr extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard: Admin Utama dan Admin diizinkan (Aturan Induk Bagian 4 & 6)
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Layar QR hanya dapat diakses oleh Admin.', 403, '403 Forbidden');
			exit;
		}

		$this->load->model('kode_harian_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Penuh Layar QR Sekolah
	 */
	public function index()
	{
		$today = date('Y-m-d');

		// Dapatkan kode aktif (buat baru jika belum ada yang belum_dipakai)
		$active_code = $this->kode_harian_model->get_or_create_active_code($today);
		$last_used   = $this->kode_harian_model->get_last_used($today);

		$this->data['title']            = 'Layar Presensi QR Sekolah';
		$this->data['active_code']      = $active_code ? $active_code->kode : '';
		$this->data['active_id']        = $active_code ? (int)$active_code->id : 0;
		$this->data['last_used']        = $last_used;
		$this->data['today_indonesia']  = tanggal_indonesia($today, TRUE);

		// Render langsung view mandiri (tanpa sidebar admin agar tampilan bersih di layar TU)
		$this->load->view('admin/layar_qr/index', $this->data);
	}

	/**
	 * Endpoint AJAX: Periksa status kode aktif dan pemakaian terakhir (Polling 3 detik)
	 */
	public function status()
	{
		$today = date('Y-m-d');

		// Ambil kode aktif (otomatis menghasilkan baru jika semua kode sudah_dipakai)
		$active    = $this->kode_harian_model->get_or_create_active_code($today);
		$last_used = $this->kode_harian_model->get_last_used($today);

		$last_used_data = NULL;
		if ($last_used)
		{
			$jam = ! empty($last_used->dipakai_pada) ? date('H:i:s', strtotime($last_used->dipakai_pada)) : '';
			$last_used_data = array(
				'guru_nama'   => $last_used->guru_nama,
				'jenis_absen' => ucfirst((string)$last_used->jenis_absen),
				'jam'         => $jam,
				'keterangan'  => $last_used->guru_nama . ' - Absen ' . ucfirst((string)$last_used->jenis_absen) . ' pukul ' . $jam . ' WIB',
			);
		}

		$response = array(
			'success'   => TRUE,
			'kode'      => $active ? $active->kode : '',
			'id'        => $active ? (int)$active->id : 0,
			'last_used' => $last_used_data,
			'server_time' => date('H:i:s'),
		);

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}
}

