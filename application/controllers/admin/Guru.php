<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Guru
 *
 * Mengelola data pokok Guru dan Kepala Sekolah beserta pembuatan akun otomatis.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 * Akses: Admin Utama dan Admin.
 */
#[\AllowDynamicProperties]
class Guru extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('guru_model');
		$this->load->model('user_model');
		$this->load->library('form_validation');
		$this->load->library('foto_lib');
	}

	/**
	 * Halaman Utama: Daftar Guru & Pegawai
	 */
	public function index()
	{
		$this->data['title']      = 'Guru & Pegawai';
		$this->data['active_url'] = 'admin/guru';

		$q              = trim((string)$this->input->get('q', TRUE));
		$jabatan_filter = trim((string)$this->input->get('jabatan', TRUE));
		$page           = max(1, (int)$this->input->get('page'));
		$limit          = 10;
		$offset         = ($page - 1) * $limit;

		$total_rows = $this->guru_model->count_all($q, $jabatan_filter);
		$list_guru  = $this->guru_model->get_paginated($limit, $offset, $q, $jabatan_filter);

		$this->data['q']              = $q;
		$this->data['jabatan_filter'] = $jabatan_filter;
		$this->data['page']           = $page;
		$this->data['total_rows']     = $total_rows;
		$this->data['list_guru']      = $list_guru;
		$this->data['limit']          = $limit;
		$this->data['total_pages']    = ceil($total_rows / $limit);

		$this->render_layout('admin', 'admin/guru/index', $this->data);
	}

	/**
	 * Simpan atau Perbarui Data Guru
	 * Saat tambah guru baru, akun users dibuat otomatis dengan password acak
	 * dan penanda wajib ganti password aktif.
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/guru');
			return;
		}

		$id      = (int)$this->input->post('id');
		$nama    = trim((string)$this->input->post('nama', TRUE));
		$nip     = trim((string)$this->input->post('nip', TRUE));
		$jk      = trim((string)$this->input->post('jk', TRUE));
		$no_hp   = trim((string)$this->input->post('no_hp', TRUE));
		$jabatan = trim((string)$this->input->post('jabatan', TRUE));

		// Aturan validasi umum
		$this->form_validation->set_rules('nama', 'Nama Lengkap', 'required|trim|max_length[100]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 100 karakter.',
		));
		$this->form_validation->set_rules('jk', 'Jenis Kelamin', 'required|in_list[L,P]', array(
			'required' => '%s wajib dipilih.',
			'in_list'  => '%s harus Laki-laki atau Perempuan.',
		));
		$this->form_validation->set_rules('jabatan', 'Jabatan', 'required|in_list[guru,kepsek]', array(
			'required' => '%s wajib dipilih.',
			'in_list'  => '%s harus Guru atau Kepala Sekolah.',
		));
		if ( ! empty($nip))
		{
			$this->form_validation->set_rules('nip', 'NIP', 'trim|max_length[30]');
		}
		if ( ! empty($no_hp))
		{
			$this->form_validation->set_rules('no_hp', 'No. HP', 'trim|max_length[20]');
		}

		if ($id === 0)
		{
			// Form tambah baru mewajibkan username akun login
			$username = trim((string)$this->input->post('username', TRUE));
			$this->form_validation->set_rules('username', 'Username Akun', 'required|trim|min_length[3]|max_length[50]|alpha_dash', array(
				'required'   => '%s untuk login wajib diisi.',
				'min_length' => '%s minimal 3 karakter.',
				'max_length' => '%s maksimal 50 karakter.',
				'alpha_dash' => '%s hanya boleh berisi huruf, angka, garis bawah, atau strip.',
			));
		}

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', validation_errors(' ', ' '));
			redirect('admin/guru');
			return;
		}

		if ($id > 0)
		{
			// ==========================================
			// PROSES PERBARUI DATA GURU
			// ==========================================
			$old = $this->guru_model->get_by_id($id);
			if ( ! $old)
			{
				$this->session->set_flashdata('error_msg', 'Data guru tidak ditemukan.');
				redirect('admin/guru');
				return;
			}

			// Cek duplikasi NIP jika diisi
			if ( ! empty($nip))
			{
				$duplicate_nip = $this->guru_model->get_by_nip($nip, $id);
				if ($duplicate_nip)
				{
					$this->session->set_flashdata('error_msg', "NIP '{$nip}' sudah digunakan oleh guru lain ({$duplicate_nip->nama}).");
					redirect('admin/guru');
					return;
				}
			}

			$is_active = $this->input->post('is_active') !== NULL ? (((int)$this->input->post('is_active') === 1) ? 1 : 0) : (int)$old->is_active;

			$data_guru = array(
				'nip'       => ! empty($nip) ? $nip : NULL,
				'nama'      => $nama,
				'jk'        => $jk,
				'no_hp'     => ! empty($no_hp) ? $no_hp : NULL,
				'jabatan'   => $jabatan,
				'is_active' => $is_active,
			);

			$foto_diubah = FALSE;
			$has_new_foto = isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE;
			$hapus_foto = $this->input->post('hapus_foto_existing') == '1';

			if ($has_new_foto)
			{
				$upload = $this->foto_lib->upload('foto', $old->foto);
				if ( ! $upload['success'])
				{
					$this->session->set_flashdata('error_msg', $upload['error']);
					redirect('admin/guru');
					return;
				}
				$data_guru['foto'] = $upload['file_path'];
				$foto_diubah = TRUE;
			}
			elseif ($hapus_foto && ! empty($old->foto))
			{
				$this->foto_lib->hapus_foto($old->foto);
				$data_guru['foto'] = NULL;
				$foto_diubah = TRUE;
			}

			$this->db->trans_start();

			// 1. Update data guru
			$this->guru_model->update($id, $data_guru);

			// 2. Sinkronkan data ke tabel users (nama, role sesuai jabatan, status aktif)
			if ($old->user_id)
			{
				$this->user_model->update($old->user_id, array(
					'nama'      => $nama,
					'role'      => $jabatan,
					'is_active' => $is_active,
				));
			}

			$this->db->trans_complete();

			if ($this->db->trans_status() === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Gagal memperbarui data guru.');
			}
			else
			{
				$log_msg = "Memperbarui data guru '{$nama}' ({$jabatan})" . ($foto_diubah ? " (termasuk foto profil)" : "");
				$this->activity_log->log('ubah', 'guru', $log_msg, $id);
				$this->session->set_flashdata('success_msg', "Data guru '{$nama}' berhasil diperbarui.");
			}
		}
		else
		{
			// ==========================================
			// PROSES TAMBAH GURU BARU BESERTA AKUN LOGIN
			// ==========================================
			$username = trim((string)$this->input->post('username', TRUE));

			// Cek keunikan username di tabel users
			$duplicate_user = $this->user_model->get_by_username($username);
			if ($duplicate_user)
			{
				$this->session->set_flashdata('error_msg', "Username '{$username}' sudah digunakan oleh akun lain. Silakan pilih username yang berbeda.");
				redirect('admin/guru');
				return;
			}

			// Cek duplikasi NIP jika diisi
			if ( ! empty($nip))
			{
				$duplicate_nip = $this->guru_model->get_by_nip($nip);
				if ($duplicate_nip)
				{
					$this->session->set_flashdata('error_msg', "NIP '{$nip}' sudah digunakan oleh guru lain ({$duplicate_nip->nama}).");
					redirect('admin/guru');
					return;
				}
			}

			// Unggah foto jika ada (opsional)
			$new_foto_path = NULL;
			if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE)
			{
				$upload = $this->foto_lib->upload('foto');
				if ( ! $upload['success'])
				{
					$this->session->set_flashdata('error_msg', $upload['error']);
					redirect('admin/guru');
					return;
				}
				$new_foto_path = $upload['file_path'];
			}

			// Buat password acak yang aman dan mudah dibaca (8 karakter)
			$plain_password = $this->_generate_random_password(8);
			$hashed_password = password_hash($plain_password, PASSWORD_BCRYPT);

			$this->db->trans_start();

			// 1. Buat akun users otomatis
			$user_data = array(
				'username'             => $username,
				'password'             => $hashed_password,
				'nama'                 => $nama,
				'role'                 => $jabatan, // guru atau kepsek
				'is_active'            => 1,
				'wajib_ganti_password' => 1, // Wajib ganti password saat login pertama
			);
			$new_user_id = $this->user_model->insert($user_data);

			// 2. Buat data guru yang terhubung ke user_id
			$guru_data = array(
				'user_id'   => $new_user_id,
				'nip'       => ! empty($nip) ? $nip : NULL,
				'nama'      => $nama,
				'jk'        => $jk,
				'no_hp'     => ! empty($no_hp) ? $no_hp : NULL,
				'jabatan'   => $jabatan,
				'foto'      => $new_foto_path,
				'is_active' => 1,
			);
			$new_guru_id = $this->guru_model->insert($guru_data);

			$this->db->trans_complete();

			if ($this->db->trans_status() === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Gagal menambahkan data guru.');
			}
			else
			{
				$log_msg = "Menambahkan guru baru '{$nama}' ({$jabatan}) dengan username '{$username}'" . ($new_foto_path ? " beserta foto profil" : "");
				$this->activity_log->log('tambah', 'guru', $log_msg, $new_guru_id);

				// Tampilkan kredensial awal SEKALI agar dapat disalin dan diberikan ke guru
				$this->session->set_flashdata('kredensial_baru', array(
					'nama'           => $nama,
					'username'       => $username,
					'plain_password' => $plain_password,
					'jabatan'        => ($jabatan === 'kepsek' ? 'Kepala Sekolah' : 'Guru'),
				));
				$this->session->set_flashdata('success_msg', "Data guru '{$nama}' dan akun login berhasil dibuat.");
			}
		}

		redirect('admin/guru');
	}

	/**
	 * Toggle Status Aktif / Nonaktif Guru
	 * Aturan: "Menonaktifkan guru menonaktifkan akunnya."
	 *
	 * @param int $id
	 */
	public function toggle_status($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/guru');
			return;
		}

		$id = (int)$id;
		$guru = $this->guru_model->get_by_id($id);
		if ( ! $guru)
		{
			$this->session->set_flashdata('error_msg', 'Data guru tidak ditemukan.');
			redirect('admin/guru');
			return;
		}

		$new_status = ((int)$guru->is_active === 1) ? 0 : 1;
		$status_label = ($new_status === 1) ? 'diaktifkan' : 'dinonaktifkan';

		$res = $this->guru_model->set_status($id, $new_status);
		if ($res)
		{
			$this->activity_log->log('ubah_status', 'guru', "Mengubah status guru '{$guru->nama}' dan akunnya menjadi {$status_label}", $id);
			$this->session->set_flashdata('success_msg', "Guru '{$guru->nama}' beserta akun loginnya berhasil {$status_label}.");
		}
		else
		{
			$this->session->set_flashdata('error_msg', "Gagal mengubah status guru.");
		}

		redirect('admin/guru');
	}

	/**
	 * Hapus Data Guru
	 * Aturan: "Guru yang sudah punya jadwal atau absensi tidak bisa dihapus."
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/guru');
			return;
		}

		$id = (int)$id;
		$guru = $this->guru_model->get_by_id($id);
		if ( ! $guru)
		{
			$this->session->set_flashdata('error_msg', 'Data guru tidak ditemukan.');
			redirect('admin/guru');
			return;
		}

		$check = $this->guru_model->can_delete($id);
		if ( ! $check['can_delete'])
		{
			$this->session->set_flashdata('error_msg', $check['reason']);
			redirect('admin/guru');
			return;
		}

		$nama      = $guru->nama;
		$guru_foto = ! empty($guru->foto) ? $guru->foto : '';
		$user_id   = (int)$guru->user_id;

		$this->db->trans_start();

		// 1. Hapus dari tabel guru
		$this->guru_model->delete($id);

		// 2. Hapus akun login terkait dari tabel users
		if ($user_id > 0)
		{
			$this->user_model->delete($user_id);
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data guru.');
		}
		else
		{
			// Hapus berkas foto fisik jika ada
			if ( ! empty($guru_foto))
			{
				$this->foto_lib->hapus_foto($guru_foto);
			}

			$this->activity_log->log('hapus', 'guru', "Menghapus data guru '{$nama}' dan akun loginnya", $id);
			$this->session->set_flashdata('success_msg', "Data guru '{$nama}' dan akun loginnya berhasil dihapus.");
		}

		redirect('admin/guru');
	}

	/**
	 * Hasilkan password acak alfanumerik 8 karakter yang mudah dibaca
	 *
	 * @param int $length
	 * @return string
	 */
	private function _generate_random_password($length = 8)
	{
		// Karakter yang aman dan mudah dibedakan (tanpa huruf/angka ambigu seperti 0, O, 1, l, I)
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

