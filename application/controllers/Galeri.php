<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller: Galeri Komponen
 *
 * Halaman pameran dan pengujian komponen UI terstandar.
 * Khusus mode development, tidak ditautkan dari menu mana pun.
 * Akses: http://localhost/mtsnu/galeri
 */
#[\AllowDynamicProperties]
class Galeri extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// Aturan Bagian 12: Halaman galeri hanya bisa dibuka di mode development
		if (ENVIRONMENT !== 'development')
		{
			show_404();
		}
	}

	public function index()
	{
		$layout = $this->input->get('layout', TRUE);
		if ( ! in_array($layout, array('admin', 'guru', 'kepsek', 'auth', 'standalone')))
		{
			$layout = 'admin';
		}

		$data = array(
			'title'           => 'Galeri Komponen Sistem Desain',
			'layout_mode'     => $layout,
			'active_url'      => 'galeri',
			'active_tab'      => 'beranda',
			'user_name'       => ($layout === 'kepsek') ? 'H. Ahmad Dahlan, M.Pd.' : (($layout === 'guru') ? 'Budi Santoso, S.Pd.' : 'Administrator Utama'),
			'user_role'       => ($layout === 'kepsek') ? 'kepsek' : 'guru',
			'role'            => 'admin_utama',
			'greeting'        => 'Selamat Pagi',
			'semester_aktif'  => 'Semester Ganjil 2026/2027',
		);

		if ($layout === 'auth')
		{
			$data['title'] = 'Contoh Halaman Masuk';
			return $this->render_layout('auth', 'galeri/auth_sample', $data);
		}
		elseif ($layout === 'guru' || $layout === 'kepsek')
		{
			return $this->render_layout('guru', 'galeri/guru_sample', $data);
		}
		elseif ($layout === 'standalone')
		{
			return $this->load->view('galeri/standalone', $data);
		}
		else
		{
			// Default: Layout Admin
			return $this->render_layout('admin', 'galeri/index', $data);
		}
	}
}

