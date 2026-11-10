<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Home Controller
 *
 * Mengarahkan root URL (/) sesuai status login dan peran pengguna:
 * - Belum login -> diarahkan ke auth/login
 * - Sudah login (admin_utama / admin) -> diarahkan ke admin/dashboard
 * - Sudah login (guru / kepsek) -> diarahkan ke guru/beranda
 * Sesuai Bagian 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Home extends MY_Controller {

	public function index()
	{
		if ( ! $this->auth_lib->is_logged_in())
		{
			redirect('auth/login');
			return;
		}

		$role = $this->auth_lib->get_role();

		if (in_array($role, array('admin_utama', 'admin')))
		{
			redirect('admin/dashboard');
			return;
		}
		elseif (in_array($role, array('guru', 'kepsek')))
		{
			redirect('guru/beranda');
			return;
		}

		// Fallback
		redirect('auth/login');
	}
}

