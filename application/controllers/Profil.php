<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Profil Controller
 *
 * Mengelola profil pengguna dan perubahan kata sandi untuk semua peran:
 * Admin Utama, Admin, Guru, dan Kepala Sekolah.
 * Sesuai Bagian 4 & 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Profil extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// Wajib Login untuk mengakses Profil
		if ( ! $this->auth_lib->is_logged_in())
		{
			$this->session->set_flashdata('error_msg', 'Silakan masuk terlebih dahulu.');
			redirect('auth/login');
			exit;
		}

		$this->load->library('form_validation');
		$this->load->model('guru_model');
		$this->load->library('foto_lib');
	}

	/**
	 * Default: Arahkan ke Ubah Password
	 */
	public function index()
	{
		$this->ubah_password();
	}

	/**
	 * Halaman Ubah Password & Profil
	 */
	public function ubah_password()
	{
		$user_id = $this->auth_lib->get_user_id();
		$role    = $this->auth_lib->get_role();

		$guru = $this->guru_model->get_by_user_id($user_id);
		$user_photo = ($guru && ! empty($guru->foto)) ? $guru->foto : (string)$this->session->userdata('foto');

		$data = array(
			'title'                 => 'Profil Pengguna',
			'role'                  => $role,
			'user_name'             => $this->session->userdata('nama'),
			'guru'                  => $guru,
			'user_photo'            => $user_photo,
			'wajib_ganti_password'  => $this->auth_lib->is_password_change_required(),
			'active_url'            => 'profil',
			'active_tab'            => 'profil',
			'error_msg'             => $this->session->flashdata('error_msg'),
			'success_msg'           => $this->session->flashdata('success_msg'),
			'warning_msg'           => $this->session->flashdata('warning_msg'),
		);

		// Layout disesuaikan dengan peran: admin memakai layout admin, guru memakai layout guru
		$layout = in_array($role, array('admin_utama', 'admin')) ? 'admin' : 'guru';

		return $this->render_layout($layout, 'profil/ubah_password', $data);
	}

	/**
	 * Unggah Foto Profil (Khusus Guru & Kepala Sekolah)
	 * Sesuai aturan: "Ini satu-satunya tempat unggah bagi guru. Unggah oleh guru sendiri tidak dicatat di Activity_log."
	 */
	public function upload_foto()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('profil/ubah_password');
			return;
		}

		if ( ! in_array($this->auth_lib->get_role(), array('guru', 'kepsek'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Fitur unggah foto profil di halaman ini hanya untuk Guru dan Kepala Sekolah.', 403, '403 Forbidden');
			return;
		}

		$user_id = $this->auth_lib->get_user_id();
		$guru    = $this->guru_model->get_by_user_id($user_id);

		if ( ! $guru)
		{
			$this->session->set_flashdata('error_msg', 'Data profil guru tidak ditemukan.');
			redirect('profil/ubah_password');
			return;
		}

		$upload = $this->foto_lib->upload('foto', $guru->foto);

		if ( ! $upload['success'])
		{
			$this->session->set_flashdata('error_msg', $upload['error']);
			redirect('profil/ubah_password');
			return;
		}

		// Simpan perubahan ke database
		$this->guru_model->update($guru->id, array(
			'foto'        => $upload['file_path'],
			'diubah_pada' => date('Y-m-d H:i:s'),
		));

		// Perbarui data sesi
		$this->session->set_userdata('foto', $upload['file_path']);

		// Sesuai ATURAN_INDUK: unggah oleh guru sendiri TIDAK dicatat di Activity_log
		$this->session->set_flashdata('success_msg', 'Foto profil berhasil diperbarui.');
		redirect('profil/ubah_password');
	}

	/**
	 * Hapus Foto Profil (Khusus Guru & Kepala Sekolah)
	 * Sesuai aturan: Unggah/hapus oleh guru sendiri tidak dicatat di Activity_log.
	 */
	public function hapus_foto()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('profil/ubah_password');
			return;
		}

		if ( ! in_array($this->auth_lib->get_role(), array('guru', 'kepsek'), TRUE))
		{
			show_error('Akses Ditolak (403 Forbidden): Fitur hapus foto profil di halaman ini hanya untuk Guru dan Kepala Sekolah.', 403, '403 Forbidden');
			return;
		}

		$user_id = $this->auth_lib->get_user_id();
		$guru    = $this->guru_model->get_by_user_id($user_id);

		if ($guru && ! empty($guru->foto))
		{
			$this->foto_lib->hapus_foto($guru->foto);

			$this->guru_model->update($guru->id, array(
				'foto'        => NULL,
				'diubah_pada' => date('Y-m-d H:i:s'),
			));

			$this->session->unset_userdata('foto');

			// Tidak dicatat di Activity_log
			$this->session->set_flashdata('success_msg', 'Foto profil berhasil dihapus.');
		}

		redirect('profil/ubah_password');
	}

	/**
	 * Simpan Perubahan Password
	 */
	public function simpan_password()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('profil/ubah_password');
			return;
		}

		$user_id = $this->auth_lib->get_user_id();
		$role    = $this->auth_lib->get_role();

		$this->form_validation->set_rules('current_password', 'Kata Sandi Saat Ini', 'required', array(
			'required' => 'Kata Sandi Saat Ini wajib diisi.',
		));
		$this->form_validation->set_rules('new_password', 'Kata Sandi Baru', 'required|min_length[6]', array(
			'required'   => 'Kata Sandi Baru wajib diisi.',
			'min_length' => 'Kata Sandi Baru minimal 6 karakter.',
		));
		$this->form_validation->set_rules('confirm_password', 'Konfirmasi Kata Sandi Baru', 'required|matches[new_password]', array(
			'required' => 'Konfirmasi Kata Sandi Baru wajib diisi.',
			'matches'  => 'Konfirmasi Kata Sandi tidak cocok dengan Kata Sandi Baru.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('profil/ubah_password');
			return;
		}

		$current_password = $this->input->post('current_password');
		$new_password     = $this->input->post('new_password');

		$result = $this->auth_lib->change_password($user_id, $current_password, $new_password);

		if ( ! $result['success'])
		{
			$this->session->set_flashdata('error_msg', $result['error']);
			redirect('profil/ubah_password');
			return;
		}

		$this->session->set_flashdata('success_msg', 'Kata sandi berhasil diperbarui.');

		// Redirect ke dashboard atau beranda sesuai peran
		if (in_array($role, array('admin_utama', 'admin')))
		{
			redirect('admin/dashboard');
		}
		else
		{
			redirect('guru/beranda');
		}
	}
}

