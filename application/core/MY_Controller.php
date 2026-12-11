<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller
 *
 * Kelas dasar aplikasi yang mewarisi CI_Controller.
 * Berisi konfigurasi sesi, identitas lembaga, autentikasi dasar, dan penegakan wajib ganti password.
 */
#[\AllowDynamicProperties]
class MY_Controller extends CI_Controller {

	/**
	 * Data bersama yang diteruskan ke view
	 *
	 * @var array
	 */
	protected $data = array();

	public function __construct()
	{
		parent::__construct();

		// Muat dependensi dasar
		$this->load->library('session');
		$this->load->library('auth_lib');
		$this->load->library('activity_log');
		$this->load->model('pengaturan_model');

		// Set default data bersama dari tabel pengaturan
		$nama_lembaga = $this->pengaturan_model->get('nama_lembaga', 'MTs Nahdlatul Ulama');
		$logo         = ltrim((string)$this->pengaturan_model->get('logo', ''), '/\\');
		if ($logo !== '' && ! file_exists(FCPATH . $logo))
		{
			// Fallback cerdas: jika di database hanya tertulis nama berkas tanpa direktori uploads/logo/
			if (file_exists(FCPATH . 'uploads/logo/' . $logo))
			{
				$logo = 'uploads/logo/' . $logo;
			}
		}
		$this->data['app_name']         = 'Absensi & Jurnal KBM';
		$this->data['institution']      = $nama_lembaga;
		$this->data['institution_logo'] = $logo;
		$this->data['current_year']     = date('Y');

		// Data pengguna dari sesi login jika tersedia
		$this->data['is_logged_in'] = $this->auth_lib->is_logged_in();
		$this->data['user_id']      = $this->session->userdata('user_id');
		$this->data['user_name']    = $this->session->userdata('nama');
		$this->data['user_role']    = $this->session->userdata('role');
		$this->data['role']         = $this->session->userdata('role');
		$this->data['wajib_ganti_password'] = (int)$this->session->userdata('wajib_ganti_password');

		// Ambil data foto profil pengguna jika ada
		$user_photo = (string)$this->session->userdata('foto');
		if (empty($user_photo) && ! empty($this->data['user_id']))
		{
			$guru_db = $this->db->get_where('guru', array('user_id' => (int)$this->data['user_id']))->row();
			if ($guru_db && ! empty($guru_db->foto))
			{
				$user_photo = $guru_db->foto;
				$this->session->set_userdata('foto', $user_photo);
			}
		}
		$this->data['user_photo'] = $user_photo;

		// Penegakan Wajib Ganti Password (jika flag aktif)
		$this->_enforce_mandatory_password_change();
	}

	/**
	 * Paksa pengguna mengganti kata sandi awal jika penanda wajib_ganti_password aktif
	 */
	protected function _enforce_mandatory_password_change()
	{
		if ($this->auth_lib->is_logged_in() && $this->auth_lib->is_password_change_required())
		{
			$current_class  = strtolower($this->router->fetch_class());
			$current_method = strtolower($this->router->fetch_method());

			// Pengecualian: Bolehkan hanya halaman profil/ubah_password dan aksi logout
			$allowed_routes = array(
				'profil' => array('index', 'ubah_password', 'simpan_password', 'upload_foto', 'hapus_foto'),
				'auth'   => array('logout'),
			);

			if ( ! isset($allowed_routes[$current_class]) || ! in_array($current_method, $allowed_routes[$current_class]))
			{
				$this->session->set_flashdata('warning_msg', 'Anda wajib mengganti kata sandi awal sebelum dapat mengakses halaman lain.');
				redirect('profil/ubah_password');
				exit;
			}
		}
	}

	/**
	 * Render view dengan layout pembungkus
	 *
	 * @param string $layout Nama file layout (auth, admin, guru)
	 * @param string $view Nama file view konten
	 * @param array $data Data tambahan
	 * @param bool $return_html Jika TRUE mengembalikan output string
	 * @return string|void
	 */
	protected function render_layout($layout, $view, $data = array(), $return_html = FALSE)
	{
		$merged_data = array_merge($this->data, $data);
		if ($view)
		{
			$merged_data['content'] = $this->load->view($view, $merged_data, TRUE);
		}
		return $this->load->view('layouts/' . $layout, $merged_data, $return_html);
	}

	/**
	 * Render view langsung tanpa layout atau dengan layout bawaan
	 *
	 * @param string $view Nama file view
	 * @param array $data Data tambahan
	 * @param bool $return_html Jika TRUE mengembalikan output string
	 * @return string|void
	 */
	protected function render($view, $data = array(), $return_html = FALSE)
	{
		$merged_data = array_merge($this->data, $data);
		return $this->load->view($view, $merged_data, $return_html);
	}
}

/**
 * Admin_Controller
 *
 * Kelas dasar khusus untuk controller di area Admin (Admin Utama dan Admin).
 * Menerapkan role guard: hanya admin_utama dan admin yang diizinkan.
 */
#[\AllowDynamicProperties]
class Admin_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// 1. Cek Login
		if ( ! $this->auth_lib->is_logged_in())
		{
			$this->session->set_flashdata('error_msg', 'Silakan masuk terlebih dahulu untuk mengakses area Admin.');
			redirect('auth/login');
			exit;
		}

		// 2. Role Guard: Hanya admin_utama dan admin yang berhak
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('admin_utama', 'admin')))
		{
			show_error('Akses Ditolak (403 Forbidden): Anda tidak memiliki hak akses ke area Administrator.', 403, '403 Forbidden');
			exit;
		}

		// Data spesifik Admin
		$this->data['role']           = $role;
		$this->data['user_name']      = $this->session->userdata('nama');
		$this->data['semester_aktif'] = $this->_get_active_semester_label();
	}

	/**
	 * Dapatkan label semester aktif
	 *
	 * @return string
	 */
	protected function _get_active_semester_label()
	{
		$this->load->database();
		$row = $this->db->select('s.nama as semester_nama, tp.nama as tp_nama')
						->from('semester s')
						->join('tahun_pelajaran tp', 'tp.id = s.tahun_pelajaran_id', 'left')
						->where('s.is_active', 1)
						->get()
						->row();

		if ($row)
		{
			return 'Semester ' . $row->semester_nama . ' ' . $row->tp_nama;
		}

		return 'Semester Ganjil 2026/2027';
	}

	/**
	 * Otomatis membungkus view dengan layouts/admin
	 */
	protected function render($view, $data = array(), $return_html = FALSE)
	{
		return $this->render_layout('admin', $view, $data, $return_html);
	}
}

/**
 * Guru_Controller
 *
 * Kelas dasar khusus untuk controller di area Guru dan Kepala Sekolah.
 * Menerapkan role guard: hanya guru dan kepsek yang diizinkan.
 */
#[\AllowDynamicProperties]
class Guru_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// 1. Cek Login
		if ( ! $this->auth_lib->is_logged_in())
		{
			$this->session->set_flashdata('error_msg', 'Silakan masuk terlebih dahulu untuk mengakses area Guru.');
			redirect('auth/login');
			exit;
		}

		// 2. Role Guard: Hanya guru dan kepsek yang berhak
		$role = $this->auth_lib->get_role();
		if ( ! in_array($role, array('guru', 'kepsek')))
		{
			show_error('Akses Ditolak (403 Forbidden): Area ini khusus untuk Guru dan Kepala Sekolah.', 403, '403 Forbidden');
			exit;
		}

		// Data spesifik Guru & Kepsek
		$this->data['user_role']  = $role;
		$this->data['user_name']  = $this->session->userdata('nama');
		$this->data['guru_id']    = $this->session->userdata('guru_id');
		$this->data['jabatan']    = $this->session->userdata('jabatan');
		$this->data['greeting']   = $this->_get_time_greeting();
		$this->data['active_tab'] = 'beranda';

		// Data foto profil (dari sesi, tabel guru, atau users jika ada)
		$user_photo = (string)$this->session->userdata('foto');
		if (empty($user_photo) && ! empty($this->data['guru_id']))
		{
			$guru_db = $this->db->get_where('guru', array('id' => (int)$this->data['guru_id']))->row();
			if ($guru_db && ! empty($guru_db->foto))
			{
				$user_photo = $guru_db->foto;
				$this->session->set_userdata('foto', $user_photo);
			}
		}
		if (empty($user_photo) && ! empty($this->data['user_id']))
		{
			$user_db = $this->db->get_where('users', array('id' => (int)$this->data['user_id']))->row();
			if ($user_db && ! empty($user_db->foto))
			{
				$user_photo = $user_db->foto;
				$this->session->set_userdata('foto', $user_photo);
			}
		}
		$this->data['user_photo'] = $user_photo;
	}

	/**
	 * Sapaan dinamis berdasarkan jam server
	 *
	 * @return string
	 */
	protected function _get_time_greeting()
	{
		$hour = (int)date('H');
		if ($hour >= 5 && $hour < 11)
		{
			return 'Selamat Pagi';
		}
		elseif ($hour >= 11 && $hour < 15)
		{
			return 'Selamat Siang';
		}
		elseif ($hour >= 15 && $hour < 18)
		{
			return 'Selamat Sore';
		}
		else
		{
			return 'Selamat Malam';
		}
	}

	/**
	 * Otomatis membungkus view dengan layouts/guru
	 */
	protected function render($view, $data = array(), $return_html = FALSE)
	{
		return $this->render_layout('guru', $view, $data, $return_html);
	}
}
