<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth Controller
 *
 * Mengelola proses masuk (login) dan keluar (logout) pengguna.
 * Sesuai Bagian 7 & 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Auth extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Masuk (Login)
	 */
	public function login()
	{
		// Jika sudah login, langsung arahkan ke halaman utama masing-masing
		if ($this->auth_lib->is_logged_in())
		{
			$role = $this->auth_lib->get_role();
			if (in_array($role, array('admin_utama', 'admin')))
			{
				redirect('admin/dashboard');
				return;
			}
			else
			{
				redirect('guru/beranda');
				return;
			}
		}

		$data = array(
			'title'       => 'Masuk',
			'error_msg'   => $this->session->flashdata('error_msg'),
			'success_msg' => $this->session->flashdata('success_msg'),
		);

		// Proses Submit Form Login
		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('username', 'Username', 'required|trim', array(
				'required' => 'Kolom Username wajib diisi.',
			));
			$this->form_validation->set_rules('password', 'Kata Sandi', 'required', array(
				'required' => 'Kolom Kata Sandi wajib diisi.',
			));

			if ($this->form_validation->run() === TRUE)
			{
				$username = $this->input->post('username', TRUE);
				$password = $this->input->post('password');

				$result = $this->auth_lib->login($username, $password);

				if ($result['success'])
				{
					// Jika wajib ganti kata sandi awal
					if ($result['wajib_ganti_password'] === 1)
					{
						$this->session->set_flashdata('warning_msg', 'Anda wajib mengganti kata sandi awal sebelum dapat melanjutkan.');
						redirect('profil/ubah_password');
						return;
					}

					// Pengalihan berdasarkan peran
					if (in_array($result['role'], array('admin_utama', 'admin')))
					{
						redirect('admin/dashboard');
						return;
					}
					else
					{
						redirect('guru/beranda');
						return;
					}
				}
				else
				{
					$data['error_msg'] = $result['error'];
				}
			}
			else
			{
				// Tampilkan pesan error validasi pertama secara ringkas (satu baris)
				$data['error_msg'] = validation_errors(' ', ' ');
			}
		}

		return $this->render_layout('auth', 'auth/login', $data);
	}

	/**
	 * Keluar dari aplikasi (Logout via POST + CSRF)
	 */
	public function logout()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			if ($this->auth_lib->is_logged_in())
			{
				$role = $this->auth_lib->get_role();
				redirect(in_array($role, array('admin_utama', 'admin'), TRUE) ? 'admin/dashboard' : 'guru/beranda');
			}
			else
			{
				redirect('auth/login');
			}
			return;
		}

		$this->auth_lib->logout();
		$this->session->set_flashdata('success_msg', 'Anda telah berhasil keluar dari aplikasi.');
		redirect('auth/login');
	}
}

