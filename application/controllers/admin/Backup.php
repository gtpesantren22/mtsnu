<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Backup (Backup & Restore Database)
 *
 * Sesuai Bagian 4, 7, 8, dan 9 ATURAN_INDUK.md:
 * - Hanya dapat diakses oleh Admin Utama (admin_utama).
 * - Backup manual ke storage/backup dengan nama bertanggal.
 * - Daftar berkas backup lengkap dengan aksi unduh, restore, dan hapus.
 * - Restore dari daftar atau unggahan dengan konfirmasi dua langkah (ketik KONFIRMASI)
 *   serta backup otomatis sebelum restore dijalankan.
 * - Pengelolaan token acak dan petunjuk perintah cron backup otomatis.
 * - Seluruh aksi dicatat di Activity_log.
 */
#[\AllowDynamicProperties]
class Backup extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Role Guard Ketat: Hanya Admin Utama (Aturan Induk Bagian 4 & 9)
		if ($this->auth_lib->get_role() !== 'admin_utama')
		{
			show_error('Akses Ditolak (403 Forbidden): Halaman Backup & Restore hanya dapat diakses oleh Admin Utama.', 403, '403 Forbidden');
			exit;
		}

		$this->load->library('backup_lib');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Utama Backup & Restore
	 */
	public function index()
	{
		$cron_token = $this->backup_lib->get_or_create_cron_token();
		$index_file = FCPATH . 'index.php';
		$cli_path   = (strpos($index_file, ' ') !== FALSE) ? '"' . $index_file . '"' : $index_file;

		$this->data['title']          = 'Backup & Restore';
		$this->data['active_url']     = 'admin/backup';
		$this->data['backups']        = $this->backup_lib->list_backups();
		$this->data['cron_token']     = $cron_token;
		$this->data['cron_url']       = site_url('cron/backup?token=' . rawurlencode($cron_token));
		$this->data['cron_cli_cmd']   = 'php ' . $cli_path . ' cron_backup';
		$this->data['retention_max']  = $this->backup_lib->get_default_retention();
		$this->data['max_upload_mb']  = (int)round($this->backup_lib->get_max_upload_size() / 1048576);

		$this->render('admin/backup/index', $this->data);
	}

	/**
	 * Buat backup manual sekarang (POST)
	 */
	public function buat()
	{
		if ($this->input->method() !== 'post')
		{
			redirect('admin/backup');
			return;
		}

		$res = $this->backup_lib->create_backup('manual', 0);

		if ( ! empty($res['success']))
		{
			$metode_label = ($res['method'] === 'mysqldump') ? 'mysqldump' : 'ekspor PHP';
			$this->activity_log->log(
				'backup',
				'backup',
				"Membuat backup database manual: {$res['file_name']} ({$res['size_formatted']}, metode {$metode_label})."
			);
			$this->session->set_flashdata('success_msg', "Backup database berhasil dibuat: {$res['file_name']} ({$res['size_formatted']}).");
		}
		else
		{
			$this->session->set_flashdata('error_msg', ! empty($res['error']) ? $res['error'] : 'Gagal membuat backup database.');
		}

		redirect('admin/backup');
	}

	/**
	 * Unduh berkas backup dari storage/backup (hanya Admin Utama)
	 */
	public function unduh()
	{
		$filename = trim((string)($this->input->get('file', TRUE) ?? ''));
		$filepath = $this->backup_lib->resolve_backup_path($filename);

		if ($filepath === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Berkas backup tidak ditemukan atau nama berkas tidak valid.');
			redirect('admin/backup');
			return;
		}

		$safe_name = basename($filepath);
		$filesize  = (int)@filesize($filepath);

		$this->activity_log->log(
			'unduh',
			'backup',
			"Mengunduh berkas backup database: {$safe_name} (" . $this->backup_lib->format_bytes($filesize) . ")."
		);

		while (ob_get_level() > 0)
		{
			ob_end_clean();
		}

		header('Content-Description: File Transfer');
		header('Content-Type: application/octet-stream');
		header('Content-Disposition: attachment; filename="' . str_replace('"', '', $safe_name) . '"');
		header('Content-Transfer-Encoding: binary');
		header('Content-Length: ' . $filesize);
		header('X-Content-Type-Options: nosniff');
		header('Cache-Control: no-store, no-cache, must-revalidate');
		header('Pragma: no-cache');
		header('Expires: 0');

		readfile($filepath);
		exit;
	}

	/**
	 * Hapus satu berkas backup dari daftar (POST)
	 */
	public function hapus()
	{
		if ($this->input->method() !== 'post')
		{
			redirect('admin/backup');
			return;
		}

		$filename = trim((string)($this->input->post('file', TRUE) ?? ''));
		$filepath = $this->backup_lib->resolve_backup_path($filename);

		if ($filepath === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Berkas backup tidak ditemukan atau tidak valid.');
			redirect('admin/backup');
			return;
		}

		$safe_name  = basename($filepath);
		$size_label = $this->backup_lib->format_bytes((int)@filesize($filepath));
		$del        = $this->backup_lib->delete_backup($safe_name);

		if ( ! empty($del['success']))
		{
			$this->activity_log->log(
				'hapus',
				'backup',
				"Menghapus berkas backup database: {$safe_name} ({$size_label})."
			);
			$this->session->set_flashdata('success_msg', "Berkas backup {$safe_name} berhasil dihapus.");
		}
		else
		{
			$this->session->set_flashdata('error_msg', ! empty($del['error']) ? $del['error'] : 'Gagal menghapus berkas backup.');
		}

		redirect('admin/backup');
	}

	/**
	 * Jalankan restore database dari file di daftar atau unggahan (POST + konfirmasi KONFIRMASI)
	 */
	public function restore()
	{
		if ($this->input->method() !== 'post')
		{
			redirect('admin/backup');
			return;
		}

		$konfirmasi = strtoupper(trim((string)($this->input->post('konfirmasi', TRUE) ?? '')));
		if ($konfirmasi !== 'KONFIRMASI')
		{
			$this->session->set_flashdata('error_msg', 'Konfirmasi restore ditolak. Anda harus mengetik kata KONFIRMASI dengan benar.');
			redirect('admin/backup');
			return;
		}

		$mode              = trim((string)($this->input->post('mode', TRUE) ?? ''));
		$operator_id       = (int)$this->session->userdata('user_id');
		$operator_nama     = (string)$this->session->userdata('nama');
		$operator_username = (string)$this->session->userdata('username');

		$filepath      = '';
		$original_name = '';
		$source_desc   = '';
		$is_upload     = FALSE;

		if ($mode === 'daftar')
		{
			$filename = trim((string)($this->input->post('file', TRUE) ?? ''));
			$resolved = $this->backup_lib->resolve_backup_path($filename);
			if ($resolved === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Berkas backup yang dipilih dari daftar tidak ditemukan.');
				redirect('admin/backup');
				return;
			}
			$filepath    = $resolved;
			$source_desc = 'daftar (' . basename($resolved) . ')';
		}
		elseif ($mode === 'unggah')
		{
			if ( ! isset($_FILES['sql_file']) || $_FILES['sql_file']['error'] === UPLOAD_ERR_NO_FILE)
			{
				$this->session->set_flashdata('error_msg', 'Silakan pilih berkas SQL (.sql atau .sql.gz) terlebih dahulu.');
				redirect('admin/backup');
				return;
			}

			$upload = $_FILES['sql_file'];
			if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE)
			{
				$this->session->set_flashdata('error_msg', 'Ukuran berkas melebihi batas unggahan yang diizinkan server.');
				redirect('admin/backup');
				return;
			}

			if ($upload['error'] !== UPLOAD_ERR_OK)
			{
				$this->session->set_flashdata('error_msg', 'Terjadi kegagalan saat mengunggah berkas SQL (kode: ' . (int)$upload['error'] . ').');
				redirect('admin/backup');
				return;
			}

			if (empty($upload['tmp_name']) || ! is_uploaded_file($upload['tmp_name']))
			{
				$this->session->set_flashdata('error_msg', 'Berkas unggahan tidak valid.');
				redirect('admin/backup');
				return;
			}

			$original_name = basename((string)$upload['name']);
			$filepath      = $upload['tmp_name'];
			$source_desc   = 'unggahan (' . $original_name . ')';
			$is_upload     = TRUE;
		}
		else
		{
			$this->session->set_flashdata('error_msg', 'Sumber restore tidak dikenali.');
			redirect('admin/backup');
			return;
		}

		$res = $this->backup_lib->restore_from_file($filepath, TRUE, $original_name);

		if ($is_upload && $filepath !== '' && file_exists($filepath))
		{
			@unlink($filepath);
		}

		// Pastikan user_id yang dicatat ke Activity_log masih valid di snapshot database hasil restore
		$existing_user = NULL;
		if ($operator_id > 0)
		{
			$existing_user = $this->db->select('id, nama, username, role, is_active, wajib_ganti_password')
									  ->get_where('users', array('id' => $operator_id))
									  ->row();
		}

		$log_user_id = $existing_user ? (int)$existing_user->id : NULL;
		$actor_note  = $existing_user ? '' : " (operator sebelum restore: {$operator_nama} / @{$operator_username})";

		if ( ! empty($res['pre_backup']))
		{
			$this->activity_log->log(
				'backup',
				'backup',
				"Backup otomatis sebelum restore dibuat: {$res['pre_backup']}{$actor_note}.",
				NULL,
				$log_user_id
			);
		}

		if ( ! empty($res['success']))
		{
			$this->activity_log->log(
				'restore',
				'backup',
				"Restore database berhasil dari {$source_desc} ({$res['statements_count']} perintah SQL dijalankan; backup pra-restore: {$res['pre_backup']}){$actor_note}.",
				NULL,
				$log_user_id
			);

			// Bila akun operator tetap aktif sebagai admin_utama pada database hasil restore, lanjutkan sesi secara mulus
			if ($existing_user && (int)$existing_user->is_active === 1 && $existing_user->role === 'admin_utama')
			{
				$this->session->set_userdata(array(
					'nama'                 => $existing_user->nama,
					'wajib_ganti_password' => (int)$existing_user->wajib_ganti_password,
				));

				$this->session->set_flashdata(
					'success_msg',
					"Restore database berhasil dari {$source_desc}. Backup otomatis sebelum restore tersimpan sebagai {$res['pre_backup']}."
				);
				redirect('admin/backup');
				return;
			}

			// Jika akun operator tidak ada atau tidak lagi aktif sebagai Admin Utama di snapshot yang dipulihkan
			$this->session->unset_userdata(array('logged_in', 'user_id', 'username', 'nama', 'role', 'wajib_ganti_password', 'guru_id', 'jabatan', 'foto'));
			$this->session->sess_regenerate(TRUE);
			$this->session->set_flashdata('warning_msg', 'Database berhasil direstore. Silakan login ulang sesuai data akun pada snapshot.');
			redirect('auth/login');
			return;
		}

		$this->activity_log->log(
			'restore',
			'backup',
			"Restore database gagal dari {$source_desc}: {$res['error']}{$actor_note}",
			NULL,
			$log_user_id
		);

		$this->session->set_flashdata('error_msg', ! empty($res['error']) ? $res['error'] : 'Proses restore database gagal.');
		redirect('admin/backup');
	}

	/**
	 * Buat ulang token acak rahasia untuk endpoint cron URL (POST)
	 */
	public function reset_token()
	{
		if ($this->input->method() !== 'post')
		{
			redirect('admin/backup');
			return;
		}

		$this->backup_lib->regenerate_cron_token();

		$this->activity_log->log(
			'ubah',
			'backup',
			'Membuat ulang token rahasia endpoint cron backup otomatis.'
		);

		$this->session->set_flashdata('success_msg', 'Token rahasia cron berhasil dibuat ulang. Perbarui URL cron Anda agar tetap berjalan.');
		redirect('admin/backup');
	}
}
