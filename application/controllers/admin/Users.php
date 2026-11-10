<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Users
 *
 * Mengelola akun pengguna (tabel users):
 * - Admin Utama: Menambah akun admin, ubah peran, nonaktifkan, serta reset password & perangkat SEMUA akun.
 * - Admin Biasa: Hanya boleh mereset password dan kunci perangkat akun guru & kepsek.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Users extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('user_model');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama Manajemen User / Reset Akun Guru
	 */
	public function index()
	{
		$current_role    = $this->auth_lib->get_role();
		$current_user_id = (int)$this->session->userdata('user_id');

		$this->data['active_url']       = 'admin/users';
		$this->data['current_role']     = $current_role;
		$this->data['current_user_id']  = $current_user_id;

		if ($current_role === 'admin_utama')
		{
			$this->data['title'] = 'Manajemen User';
			$allowed_roles = array(); // Admin utama boleh melihat semua role
		}
		else
		{
			$this->data['title'] = 'Reset Akun Guru & Kepala Sekolah';
			$allowed_roles = array('guru', 'kepsek'); // Admin biasa hanya melihat guru dan kepsek
		}

		$q           = trim((string)$this->input->get('q', TRUE));
		$role_filter = trim((string)$this->input->get('filter', TRUE));
		$page        = max(1, (int)$this->input->get('page'));
		$limit       = 10;
		$offset      = ($page - 1) * $limit;

		$total_rows = $this->user_model->count_all($q, $role_filter, $allowed_roles);
		$list_users = $this->user_model->get_paginated($limit, $offset, $q, $role_filter, $allowed_roles);

		$this->data['q']           = $q;
		$this->data['role_filter'] = $role_filter;
		$this->data['page']        = $page;
		$this->data['total_rows']  = $total_rows;
		$this->data['list_users']  = $list_users;
		$this->data['limit']       = $limit;
		$this->data['total_pages'] = ceil($total_rows / $limit);

		$this->render_layout('admin', 'admin/users/index', $this->data);
	}

	/**
	 * Tambah Akun Administrator Baru
	 * HANYA untuk Admin Utama.
	 */
	public function simpan_admin()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Anda tidak memiliki hak akses untuk menambah akun admin.', 403);
			return;
		}

		$nama     = trim((string)$this->input->post('nama', TRUE));
		$username = trim((string)$this->input->post('username', TRUE));
		$role     = trim((string)$this->input->post('role', TRUE));

		$this->form_validation->set_rules('nama', 'Nama Lengkap', 'required|trim|max_length[100]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 100 karakter.',
		));
		$this->form_validation->set_rules('username', 'Username', 'required|trim|min_length[3]|max_length[50]|alpha_dash', array(
			'required'   => '%s wajib diisi.',
			'min_length' => '%s minimal 3 karakter.',
			'max_length' => '%s maksimal 50 karakter.',
			'alpha_dash' => '%s hanya boleh berisi huruf, angka, garis bawah, atau strip.',
		));
		$this->form_validation->set_rules('role', 'Peran Akun', 'required|in_list[admin,admin_utama]', array(
			'required' => '%s wajib dipilih.',
			'in_list'  => '%s harus Admin atau Admin Utama.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/users');
			return;
		}

		// Cek keunikan username
		$existing = $this->user_model->get_by_username($username);
		if ($existing)
		{
			$this->session->set_flashdata('error_msg', "Username '{$username}' sudah digunakan.");
			redirect('admin/users');
			return;
		}

		// Hasilkan password acak yang aman (8 karakter)
		$plain_password  = $this->_generate_random_password(8);
		$hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);

		$data = array(
			'username'             => $username,
			'password'             => $hashed_password,
			'nama'                 => $nama,
			'role'                 => $role,
			'is_active'            => 1,
			'wajib_ganti_password' => 1,
		);

		$new_id = $this->user_model->insert($data);
		$this->activity_log->log('tambah', 'user', "Menambahkan akun admin baru '{$username}' dengan peran '{$role}'", $new_id);

		$role_label = ($role === 'admin_utama') ? 'Admin Utama' : 'Admin';
		$this->session->set_flashdata('kredensial_baru', array(
			'nama'           => $nama,
			'username'       => $username,
			'plain_password' => $plain_password,
			'jabatan'        => $role_label,
		));
		$this->session->set_flashdata('success_msg', "Akun {$role_label} '{$username}' berhasil dibuat.");

		redirect('admin/users');
	}

	/**
	 * Ubah Peran Akun Admin (Admin Utama <-> Admin)
	 * HANYA untuk Admin Utama, dan tidak boleh mengubah peran akun sendiri.
	 *
	 * @param int $id
	 */
	public function ubah_role($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Hanya Admin Utama yang dapat mengubah peran akun.', 403);
			return;
		}

		$id = (int)$id;
		$current_user_id = (int)$this->session->userdata('user_id');

		if ($id === $current_user_id)
		{
			$this->session->set_flashdata('error_msg', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
			redirect('admin/users');
			return;
		}

		$target = $this->user_model->get_by_id($id);
		if ( ! $target || ! in_array($target->role, array('admin', 'admin_utama')))
		{
			$this->session->set_flashdata('error_msg', 'Akun target tidak ditemukan atau bukan akun pengelola.');
			redirect('admin/users');
			return;
		}

		// Toggle role
		$new_role = ($target->role === 'admin_utama') ? 'admin' : 'admin_utama';

		// Jika menurunkan admin_utama ke admin, pastikan masih ada minimal satu admin_utama lain
		if ($target->role === 'admin_utama' && $new_role === 'admin')
		{
			$total_admin_utama = $this->user_model->count_by_role('admin_utama');
			if ($total_admin_utama <= 1)
			{
				$this->session->set_flashdata('error_msg', 'Tidak dapat mengubah peran. Sistem harus memiliki minimal satu Admin Utama.');
				redirect('admin/users');
				return;
			}
		}

		$this->user_model->update($id, array('role' => $new_role));
		$new_role_label = ($new_role === 'admin_utama') ? 'Admin Utama' : 'Admin';
		$this->activity_log->log('ubah_role', 'user', "Mengubah peran user '{$target->username}' dari '{$target->role}' menjadi '{$new_role}'", $id);
		$this->session->set_flashdata('success_msg', "Peran akun '{$target->username}' berhasil diubah menjadi {$new_role_label}.");

		redirect('admin/users');
	}

	/**
	 * Toggle Status Aktif / Nonaktif Akun Admin
	 * HANYA untuk Admin Utama (akun guru dinonaktifkan lewat Data Guru).
	 *
	 * @param int $id
	 */
	public function toggle_status($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Hanya Admin Utama yang dapat menonaktifkan akun admin.', 403);
			return;
		}

		$id = (int)$id;
		$current_user_id = (int)$this->session->userdata('user_id');

		if ($id === $current_user_id)
		{
			$this->session->set_flashdata('error_msg', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
			redirect('admin/users');
			return;
		}

		$target = $this->user_model->get_by_id($id);
		if ( ! $target || ! in_array($target->role, array('admin', 'admin_utama')))
		{
			$this->session->set_flashdata('error_msg', 'Akun target tidak ditemukan atau bukan akun pengelola.');
			redirect('admin/users');
			return;
		}

		$new_status = ((int)$target->is_active === 1) ? 0 : 1;
		$status_label = ($new_status === 1) ? 'diaktifkan' : 'dinonaktifkan';

		$this->user_model->update($id, array('is_active' => $new_status));
		$this->activity_log->log('ubah_status', 'user', "Mengubah status akun '{$target->username}' menjadi {$status_label}", $id);
		$this->session->set_flashdata('success_msg', "Akun '{$target->username}' berhasil {$status_label}.");

		redirect('admin/users');
	}

	/**
	 * Reset Password Akun Pengguna
	 * - Admin Utama: Boleh untuk SEMUA akun.
	 * - Admin Biasa: HANYA boleh untuk akun guru dan kepsek.
	 *
	 * @param int $id
	 */
	public function reset_password($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		$id = (int)$id;
		$target = $this->user_model->get_by_id($id);
		if ( ! $target)
		{
			$this->session->set_flashdata('error_msg', 'Akun pengguna tidak ditemukan.');
			redirect('admin/users');
			return;
		}

		$current_role = $this->auth_lib->get_role();

		// Role guard untuk Admin Biasa: hanya boleh mereset akun guru dan kepsek
		if ($current_role === 'admin' && ! in_array($target->role, array('guru', 'kepsek')))
		{
			show_error('Akses Ditolak (403 Forbidden): Anda hanya diizinkan mereset password akun Guru dan Kepala Sekolah.', 403);
			return;
		}

		// Hasilkan password acak baru 8 karakter
		$plain_password  = $this->_generate_random_password(8);
		$hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);

		// Update password dan aktifkan penanda wajib ganti password
		$this->user_model->update_password($id, $hashed_password, 1);

		$this->activity_log->log('reset_password', 'user', "Mereset password akun '{$target->username}' ({$target->role})", $id);

		// Tampilkan password baru SEKALI ke admin
		$this->session->set_flashdata('kredensial_reset', array(
			'nama'           => $target->nama,
			'username'       => $target->username,
			'plain_password' => $plain_password,
			'role'           => $target->role,
		));
		$this->session->set_flashdata('success_msg', "Password akun '{$target->username}' berhasil di-reset.");

		redirect('admin/users');
	}

	/**
	 * Reset Kunci Perangkat Pengguna (Hanya berlaku untuk Guru & Kepsek)
	 * - Admin Utama: Boleh mereset kunci perangkat guru & kepsek.
	 * - Admin Biasa: Boleh mereset kunci perangkat guru & kepsek.
	 *
	 * @param int $id
	 */
	public function reset_perangkat($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		$id = (int)$id;
		$target = $this->user_model->get_by_id($id);
		if ( ! $target)
		{
			$this->session->set_flashdata('error_msg', 'Akun pengguna tidak ditemukan.');
			redirect('admin/users');
			return;
		}

		// Kunci perangkat hanya untuk guru dan kepsek
		if ( ! in_array($target->role, array('guru', 'kepsek')))
		{
			$this->session->set_flashdata('error_msg', 'Kunci perangkat hanya diterapkan pada akun Guru dan Kepala Sekolah.');
			redirect('admin/users');
			return;
		}

		$this->user_model->reset_device_lock($id);
		$this->activity_log->log('reset_perangkat', 'user', "Mereset kunci perangkat akun '{$target->username}'", $id);
		$this->session->set_flashdata('success_msg', "Kunci perangkat untuk akun '{$target->username}' berhasil di-reset. Pengguna dapat masuk dari perangkat baru.");

		redirect('admin/users');
	}

	/**
	 * Hapus Akun Admin
	 * HANYA untuk Admin Utama dan hanya untuk akun admin lain.
	 *
	 * @param int $id
	 */
	public function hapus_admin($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/users');
			return;
		}

		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Hanya Admin Utama yang dapat menghapus akun admin.', 403);
			return;
		}

		$id = (int)$id;
		$current_user_id = (int)$this->session->userdata('user_id');

		if ($id === $current_user_id)
		{
			$this->session->set_flashdata('error_msg', 'Anda tidak dapat menghapus akun Anda sendiri.');
			redirect('admin/users');
			return;
		}

		$target = $this->user_model->get_by_id($id);
		if ( ! $target || ! in_array($target->role, array('admin', 'admin_utama')))
		{
			$this->session->set_flashdata('error_msg', 'Akun target tidak ditemukan atau bukan akun admin.');
			redirect('admin/users');
			return;
		}

		// Jika menghapus admin_utama, pastikan masih ada minimal satu admin_utama lain
		if ($target->role === 'admin_utama')
		{
			$total_admin_utama = $this->user_model->count_by_role('admin_utama');
			if ($total_admin_utama <= 1)
			{
				$this->session->set_flashdata('error_msg', 'Tidak dapat menghapus. Sistem harus memiliki minimal satu Admin Utama.');
				redirect('admin/users');
				return;
			}
		}

		$username = $target->username;
		$this->user_model->delete($id);
		$this->activity_log->log('hapus', 'user', "Menghapus akun admin '{$username}'", $id);
		$this->session->set_flashdata('success_msg', "Akun admin '{$username}' berhasil dihapus.");

		redirect('admin/users');
	}

	/**
	 * Hasilkan password acak alfanumerik 8 karakter
	 *
	 * @param int $length
	 * @return string
	 */
	private function _generate_random_password($length = 8)
	{
		$chars = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
		$password = '';
		$max = strlen($chars) - 1;
		for ($i = 0; $i < $length; $i++)
		{
			$password .= $chars[random_int(0, $max)];
		}
		return $password;
	}
}

