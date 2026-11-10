<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Absensi / Kehadiran Guru (Area Admin)
 *
 * Mengelola kehadiran harian guru dan kepala sekolah pada tanggal terpilih:
 * - Input izin, sakit, atau dinas (mendukung rentang tanggal, dengan keterangan).
 * - Koreksi absen (isi/ubah jam datang dan jam pulang, keterangan wajib, sumber = 'admin', dikoreksi_oleh).
 * - Semua aksi dicatat di Activity_log dengan keterangan sebelum dan sesudah.
 * Sesuai ATURAN_INDUK.md dan DATABASE.md.
 */
#[\AllowDynamicProperties]
class Absensi extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('absensi_guru_model');
		$this->load->model('guru_model');
		$this->load->model('pengaturan_model');
		$this->load->library('absensi_lib');
		$this->load->library('form_validation');
		$this->load->helper('tanggal');
	}

	/**
	 * Halaman Utama: Daftar Kehadiran Semua Guru & Kepala Sekolah pada Tanggal Terpilih
	 */
	public function index()
	{
		$tanggal_raw = trim((string)($this->input->get('tanggal', TRUE) ?? ''));
		$tanggal     = $this->_is_valid_date($tanggal_raw) ? $tanggal_raw : date('Y-m-d');
		$q           = trim((string)($this->input->get('q', TRUE) ?? ''));
		$page        = max(1, (int)$this->input->get('page', TRUE));
		$limit       = 10;

		$total_rows  = $this->absensi_guru_model->count_kehadiran_tanggal($tanggal, $q);
		$total_pages = max(1, (int)ceil($total_rows / $limit));
		if ($page > $total_pages)
		{
			$page = $total_pages;
		}
		$offset = ($page - 1) * $limit;

		$list_kehadiran      = $this->absensi_guru_model->get_kehadiran_tanggal_paginated($tanggal, $limit, $offset, $q);
		$cek_hari            = $this->absensi_lib->cek_hari($tanggal);
		$jam_masuk_cfg       = $this->pengaturan_model->get('jam_masuk', '07:00');
		$toleransi_menit_cfg = (int)$this->pengaturan_model->get('toleransi_menit', 0);

		$this->data['title']               = 'Kehadiran Guru';
		$this->data['active_url']          = 'admin/absensi';
		$this->data['tanggal']             = $tanggal;
		$this->data['q']                   = $q;
		$this->data['page']                = $page;
		$this->data['limit']               = $limit;
		$this->data['total_rows']          = $total_rows;
		$this->data['total_pages']         = $total_pages;
		$this->data['list_kehadiran']      = $list_kehadiran;
		$this->data['cek_hari']            = $cek_hari;
		$this->data['jam_masuk_cfg']       = $jam_masuk_cfg;
		$this->data['toleransi_menit_cfg'] = $toleransi_menit_cfg;

		$this->render('admin/absensi/index', $this->data);
	}

	/**
	 * Simpan Input Izin, Sakit, atau Dinas (Mendukung Rentang Tanggal)
	 */
	public function simpan_izin()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/absensi');
			return;
		}

		$redirect_url  = $this->_build_redirect_url();
		$admin_user_id = (int)$this->session->userdata('user_id');

		$this->form_validation->set_rules('guru_id', 'Guru / Kepala Sekolah', 'required|is_natural_no_zero', array(
			'required'           => '%s wajib dipilih.',
			'is_natural_no_zero' => '%s tidak valid.',
		));
		$this->form_validation->set_rules('status', 'Jenis Status', 'required|in_list[izin,sakit,dinas]', array(
			'required' => '%s wajib dipilih.',
			'in_list'  => '%s harus Izin, Sakit, atau Dinas.',
		));
		$this->form_validation->set_rules('tgl_mulai', 'Tanggal Mulai', 'required|trim', array(
			'required' => '%s wajib diisi.',
		));
		$this->form_validation->set_rules('keterangan', 'Keterangan', 'required|trim|max_length[255]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 255 karakter.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', trim(strip_tags(validation_errors(' ', ' '))));
			redirect($redirect_url);
			return;
		}

		$guru_id     = (int)$this->input->post('guru_id', TRUE);
		$status      = trim((string)$this->input->post('status', TRUE));
		$tgl_mulai   = trim((string)$this->input->post('tgl_mulai', TRUE));
		$tgl_selesai = trim((string)$this->input->post('tgl_selesai', TRUE));
		$keterangan  = trim((string)$this->input->post('keterangan', TRUE));

		if ($tgl_selesai === '')
		{
			$tgl_selesai = $tgl_mulai;
		}

		$guru = $this->guru_model->get_by_id($guru_id);
		if ( ! $guru || ! in_array($guru->jabatan, array('guru', 'kepsek'), TRUE))
		{
			$this->session->set_flashdata('error_msg', 'Data guru atau kepala sekolah tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ( ! $this->_is_valid_date($tgl_mulai) || ! $this->_is_valid_date($tgl_selesai))
		{
			$this->session->set_flashdata('error_msg', 'Format tanggal tidak valid.');
			redirect($redirect_url);
			return;
		}

		if ($tgl_selesai < $tgl_mulai)
		{
			$this->session->set_flashdata('error_msg', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
			redirect($redirect_url);
			return;
		}

		$start_dt  = new DateTime($tgl_mulai);
		$end_dt    = new DateTime($tgl_selesai);
		$diff_days = (int)$start_dt->diff($end_dt)->days + 1;

		if ($diff_days > 31)
		{
			$this->session->set_flashdata('error_msg', 'Rentang tanggal izin/sakit/dinas maksimal 31 hari dalam satu kali input.');
			redirect($redirect_url);
			return;
		}

		// Kumpulkan hanya hari kerja aktif dalam rentang tanggal (lewati libur / non-kerja)
		$work_dates    = array();
		$skipped_dates = array();
		$last_cek      = NULL;

		$cursor = clone $start_dt;
		while ($cursor <= $end_dt)
		{
			$dt_str   = $cursor->format('Y-m-d');
			$cek_hari = $this->absensi_lib->cek_hari($dt_str);
			$last_cek = $cek_hari;

			if ($cek_hari['is_hari_kerja'])
			{
				$work_dates[] = $dt_str;
			}
			else
			{
				$skipped_dates[] = $dt_str;
			}

			$cursor->modify('+1 day');
		}

		if (empty($work_dates))
		{
			if ($tgl_mulai === $tgl_selesai && $last_cek)
			{
				$msg = 'Tidak dapat mencatat status kehadiran pada ' . format_tanggal_indo($tgl_mulai, TRUE) . ' karena ' . $last_cek['keterangan'] . '.';
			}
			else
			{
				$msg = 'Penyimpanan dibatalkan: seluruh tanggal pada rentang ' . format_rentang_tanggal($tgl_mulai, $tgl_selesai) . ' adalah hari libur atau bukan hari kerja.';
			}
			$this->session->set_flashdata('error_msg', $msg);
			redirect($redirect_url);
			return;
		}

		$existing_map = $this->absensi_guru_model->get_by_guru_rentang($guru_id, $tgl_mulai, $tgl_selesai);
		$before_parts = array();
		$after_parts  = array();
		$first_id     = 0;

		$this->db->trans_start();
		foreach ($work_dates as $dt_str)
		{
			$old_row        = isset($existing_map[$dt_str]) ? $existing_map[$dt_str] : NULL;
			$before_parts[] = $dt_str . ' (' . $this->_format_absen_state($old_row) . ')';

			$row_data = array(
				'jam_datang'     => NULL,
				'jam_pulang'     => NULL,
				'status'         => $status,
				'keterangan'     => substr($keterangan, 0, 255),
				'sumber'         => 'admin',
				'dikoreksi_oleh' => $admin_user_id,
			);

			$saved_id = $this->absensi_guru_model->upsert_admin($guru_id, $dt_str, $row_data);
			if ($first_id === 0)
			{
				$first_id = $saved_id;
			}

			$after_parts[] = $dt_str . " (status={$status}, jam_datang=-, jam_pulang=-, sumber=admin, keterangan={$keterangan})";
		}
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Gagal menyimpan status kehadiran. Silakan coba lagi.');
			redirect($redirect_url);
			return;
		}

		$status_label  = ucfirst($status);
		$rentang_label = ($tgl_mulai === $tgl_selesai)
			? format_tanggal_indo($tgl_mulai, FALSE)
			: format_rentang_tanggal($tgl_mulai, $tgl_selesai);

		$this->activity_log->log(
			'input_' . $status,
			'absensi',
			"Input {$status_label} untuk {$guru->nama} ({$rentang_label}). Keterangan: {$keterangan}. Sebelum: [" . implode('; ', $before_parts) . "] -> Sesudah: [" . implode('; ', $after_parts) . "]",
			$first_id
		);

		$total_saved = count($work_dates);
		$msg_success = "Status {$status_label} untuk {$guru->nama} berhasil disimpan ({$total_saved} hari kerja).";
		if ( ! empty($skipped_dates))
		{
			$msg_success .= ' ' . count($skipped_dates) . ' hari libur/non-kerja dilewati.';
		}
		$this->session->set_flashdata('success_msg', $msg_success);

		redirect($redirect_url);
	}

	/**
	 * Simpan Koreksi Absen (Isi atau Ubah Jam Datang & Jam Pulang)
	 */
	public function simpan_koreksi()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/absensi');
			return;
		}

		$redirect_url  = $this->_build_redirect_url();
		$admin_user_id = (int)$this->session->userdata('user_id');

		$this->form_validation->set_rules('guru_id', 'Guru / Kepala Sekolah', 'required|is_natural_no_zero', array(
			'required'           => '%s wajib dipilih.',
			'is_natural_no_zero' => '%s tidak valid.',
		));
		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required|trim', array(
			'required' => '%s wajib diisi.',
		));
		$this->form_validation->set_rules('jam_datang', 'Jam Datang', 'required|trim', array(
			'required' => '%s wajib diisi.',
		));
		$this->form_validation->set_rules('keterangan', 'Keterangan Koreksi', 'required|trim|max_length[255]', array(
			'required'   => '%s wajib diisi.',
			'max_length' => '%s maksimal 255 karakter.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', trim(strip_tags(validation_errors(' ', ' '))));
			redirect($redirect_url);
			return;
		}

		$guru_id        = (int)$this->input->post('guru_id', TRUE);
		$tanggal        = trim((string)$this->input->post('tanggal', TRUE));
		$jam_datang_raw = trim((string)$this->input->post('jam_datang', TRUE));
		$jam_pulang_raw = trim((string)$this->input->post('jam_pulang', TRUE));
		$keterangan     = trim((string)$this->input->post('keterangan', TRUE));

		$guru = $this->guru_model->get_by_id($guru_id);
		if ( ! $guru || ! in_array($guru->jabatan, array('guru', 'kepsek'), TRUE))
		{
			$this->session->set_flashdata('error_msg', 'Data guru atau kepala sekolah tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ( ! $this->_is_valid_date($tanggal))
		{
			$this->session->set_flashdata('error_msg', 'Tanggal koreksi tidak valid.');
			redirect($redirect_url);
			return;
		}

		$cek_hari = $this->absensi_lib->cek_hari($tanggal);
		if ( ! $cek_hari['is_hari_kerja'])
		{
			$this->session->set_flashdata('error_msg', 'Koreksi absensi ditolak: ' . format_tanggal_indo($tanggal, TRUE) . ' berstatus ' . $cek_hari['keterangan'] . '.');
			redirect($redirect_url);
			return;
		}

		$jam_datang_full = $this->_normalize_time($jam_datang_raw);
		if ($jam_datang_full === NULL)
		{
			$this->session->set_flashdata('error_msg', 'Format Jam Datang tidak valid (gunakan format JJ:MM).');
			redirect($redirect_url);
			return;
		}

		$jam_pulang_full = NULL;
		if ($jam_pulang_raw !== '')
		{
			$jam_pulang_full = $this->_normalize_time($jam_pulang_raw);
			if ($jam_pulang_full === NULL)
			{
				$this->session->set_flashdata('error_msg', 'Format Jam Pulang tidak valid (gunakan format JJ:MM).');
				redirect($redirect_url);
				return;
			}

			if (strtotime("{$tanggal} {$jam_pulang_full}") < strtotime("{$tanggal} {$jam_datang_full}"))
			{
				$this->session->set_flashdata('error_msg', 'Jam Pulang tidak boleh lebih awal dari Jam Datang.');
				redirect($redirect_url);
				return;
			}
		}

		// Hitung status Hadir / Terlambat otomatis dari jam masuk & toleransi di pengaturan
		$jam_masuk_cfg       = $this->pengaturan_model->get('jam_masuk', '07:00');
		$jam_masuk_full      = $this->_normalize_time($jam_masuk_cfg) ?: '07:00:00';
		$toleransi_menit_cfg = (int)$this->pengaturan_model->get('toleransi_menit', 0);
		$limit_time_str      = date('H:i:s', strtotime("{$tanggal} {$jam_masuk_full}") + ($toleransi_menit_cfg * 60));
		$status_result       = ($jam_datang_full > $limit_time_str) ? 'terlambat' : 'hadir';

		$old_row = $this->absensi_guru_model->get_by_guru_tanggal($guru_id, $tanggal);
		$sebelum = $this->_format_absen_state($old_row);

		$save_data = array(
			'jam_datang'     => $jam_datang_full,
			'jam_pulang'     => $jam_pulang_full,
			'status'         => $status_result,
			'keterangan'     => substr($keterangan, 0, 255),
			'sumber'         => 'admin',
			'dikoreksi_oleh' => $admin_user_id,
		);

		$absen_id = $this->absensi_guru_model->upsert_admin($guru_id, $tanggal, $save_data);

		$jam_datang_hm = substr($jam_datang_full, 0, 5);
		$jam_pulang_hm = $jam_pulang_full ? substr($jam_pulang_full, 0, 5) : '-';
		$sesudah       = "status={$status_result}, jam_datang={$jam_datang_hm}, jam_pulang={$jam_pulang_hm}, sumber=admin, keterangan={$keterangan}";

		$this->activity_log->log(
			'koreksi_absen',
			'absensi',
			"Koreksi absensi {$guru->nama} tanggal " . format_tanggal_indo($tanggal, FALSE) . " ({$tanggal}). Sebelum: [{$sebelum}] -> Sesudah: [{$sesudah}]",
			$absen_id
		);

		$this->session->set_flashdata('success_msg', "Koreksi absensi {$guru->nama} pada " . format_tanggal_indo($tanggal, FALSE) . " berhasil disimpan (Status: " . ucfirst($status_result) . ").");
		redirect($redirect_url);
	}

	/**
	 * Batalkan / Hapus Catatan Kehadiran yang Dibuat oleh Admin (misal salah pilih guru saat input izin)
	 *
	 * @param int $id ID absensi_guru
	 */
	public function hapus($id)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/absensi');
			return;
		}

		$id           = (int)$id;
		$redirect_url = $this->_build_redirect_url();
		$row          = $this->absensi_guru_model->get_by_id($id);

		if ( ! $row)
		{
			$this->session->set_flashdata('error_msg', 'Data kehadiran tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ($row->sumber !== 'admin')
		{
			$this->session->set_flashdata('error_msg', 'Hanya catatan kehadiran yang diinput/dikoreksi oleh admin yang dapat dibatalkan.');
			redirect($redirect_url);
			return;
		}

		if ($this->absensi_guru_model->has_jurnal_guru_tanggal((int)$row->guru_id, $row->tanggal))
		{
			$this->session->set_flashdata('error_msg', 'Catatan absensi ini tidak dapat dibatalkan karena guru sudah mengisi jurnal KBM pada tanggal tersebut.');
			redirect($redirect_url);
			return;
		}

		$sebelum = $this->_format_absen_state($row);
		$this->absensi_guru_model->delete_by_id($id);

		$this->activity_log->log(
			'hapus_absensi',
			'absensi',
			"Membatalkan catatan absensi {$row->guru_nama} tanggal " . format_tanggal_indo($row->tanggal, FALSE) . " ({$row->tanggal}). Sebelum: [{$sebelum}] -> Sesudah: [(dihapus)]",
			$id
		);

		$this->session->set_flashdata('success_msg', "Catatan kehadiran {$row->guru_nama} pada " . format_tanggal_indo($row->tanggal, FALSE) . " berhasil dibatalkan.");
		redirect($redirect_url);
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD dan keabsahan kalender
	 *
	 * @param string $date_str
	 * @return bool
	 */
	private function _is_valid_date($date_str)
	{
		if ( ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$date_str, $m))
		{
			return FALSE;
		}
		return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
	}

	/**
	 * Normalisasi input waktu (HH:MM atau HH:MM:SS) menjadi HH:MM:SS
	 *
	 * @param string $time_str
	 * @return string|null
	 */
	private function _normalize_time($time_str)
	{
		if ( ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', (string)$time_str, $m))
		{
			return NULL;
		}
		$sec = isset($m[3]) && $m[3] !== '' ? $m[3] : '00';
		return "{$m[1]}:{$m[2]}:{$sec}";
	}

	/**
	 * Format kondisi baris absensi untuk keterangan Sebelum/Sesudah Activity_log
	 *
	 * @param object|null $row
	 * @return string
	 */
	private function _format_absen_state($row)
	{
		if ( ! $row)
		{
			return 'belum ada data absensi';
		}

		$datang = ! empty($row->jam_datang) ? substr($row->jam_datang, 0, 5) : '-';
		$pulang = ! empty($row->jam_pulang) ? substr($row->jam_pulang, 0, 5) : '-';
		$ket    = ! empty($row->keterangan) ? $row->keterangan : '-';

		return "status={$row->status}, jam_datang={$datang}, jam_pulang={$pulang}, sumber={$row->sumber}, keterangan={$ket}";
	}

	/**
	 * Susun URL redirect agar kembali ke tanggal, pencarian, dan halaman aktif
	 *
	 * @return string
	 */
	private function _build_redirect_url()
	{
		$tanggal = trim((string)($this->input->post('redirect_tanggal', TRUE) ?? ''));
		$q       = trim((string)($this->input->post('redirect_q', TRUE) ?? ''));
		$page    = (int)$this->input->post('redirect_page', TRUE);

		$params = array();
		if ($this->_is_valid_date($tanggal))
		{
			$params['tanggal'] = $tanggal;
		}
		if ($q !== '')
		{
			$params['q'] = $q;
		}
		if ($page > 1)
		{
			$params['page'] = $page;
		}

		return 'admin/absensi' . ( ! empty($params) ? '?' . http_build_query($params) : '');
	}
}
