<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Guru Pengganti (Area Admin)
 *
 * Mengelola penugasan guru pengganti per tanggal dan per jam pelajaran (tabel guru_pengganti).
 * Sesuai ATURAN_INDUK.md dan DATABASE.md:
 * - Pola daftar: pencarian, filter tanggal opsional, pagination server-side, modal Tambah/Ubah & Hapus.
 * - Pilih tanggal, jam jadwal yang diganti, dan guru pengganti (kepsek dikecualikan).
 * - Tolak jika guru pengganti bentrok pada jam itu, atau jika pengganti sama dengan guru asli.
 * - Jadwal asli di tabel jadwal tidak berubah.
 * - Semua aksi dicatat di Activity_log dengan keterangan sebelum dan sesudah.
 */
#[\AllowDynamicProperties]
class Pengganti extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('guru_pengganti_model');
		$this->load->model('jadwal_model');
		$this->load->model('semester_model');
		$this->load->model('guru_model');
		$this->load->library('absensi_lib');
		$this->load->library('form_validation');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Halaman Utama: Daftar Penugasan Guru Pengganti
	 */
	public function index()
	{
		$semester_aktif = $this->semester_model->get_active();

		$q           = trim((string)($this->input->get('q', TRUE) ?? ''));
		$tanggal_raw = trim((string)($this->input->get('tanggal', TRUE) ?? ''));
		$tanggal     = $this->_is_valid_date($tanggal_raw) ? $tanggal_raw : '';
		$page        = max(1, (int)$this->input->get('page', TRUE));
		$limit       = 10;

		$total_rows  = $this->guru_pengganti_model->count_all($tanggal, $q);
		$total_pages = max(1, (int)ceil($total_rows / $limit));
		if ($page > $total_pages)
		{
			$page = $total_pages;
		}
		$offset = ($page - 1) * $limit;

		$list_pengganti    = $this->guru_pengganti_model->get_paginated($limit, $offset, $tanggal, $q);
		$all_guru_pengajar = $this->guru_model->get_guru_pengajar(TRUE);

		$this->data['title']             = 'Guru Pengganti';
		$this->data['active_url']        = 'admin/pengganti';
		$this->data['semester_aktif']    = $semester_aktif;
		$this->data['list_pengganti']    = $list_pengganti;
		$this->data['all_guru_pengajar'] = $all_guru_pengajar;
		$this->data['q']                 = $q;
		$this->data['tanggal']           = $tanggal;
		$this->data['page']              = $page;
		$this->data['limit']             = $limit;
		$this->data['total_rows']        = $total_rows;
		$this->data['total_pages']       = $total_pages;

		$this->render('admin/pengganti/index', $this->data);
	}

	/**
	 * Endpoint JSON: Ambil Daftar Jam Jadwal pada Tanggal Terpilih (GET)
	 */
	public function jadwal_tanggal()
	{
		$this->output->set_content_type('application/json');

		$tanggal = trim((string)($this->input->get('tanggal', TRUE) ?? ''));
		if ( ! $this->_is_valid_date($tanggal))
		{
			$this->output
				->set_status_header(400)
				->set_output(json_encode(array(
					'success' => FALSE,
					'message' => 'Format tanggal tidak valid.',
				)));
			return;
		}

		$semester_aktif = $this->semester_model->get_active();
		if ( ! $semester_aktif)
		{
			$this->output
				->set_output(json_encode(array(
					'success' => FALSE,
					'message' => 'Belum ada semester yang berstatus aktif.',
				)));
			return;
		}

		$cek_hari  = $this->absensi_lib->cek_hari($tanggal);
		$hari_ke   = (int)date('N', strtotime($tanggal));
		$hari_nama = nama_hari($hari_ke);
		$rows      = $this->guru_pengganti_model->get_jadwal_hari_untuk_pengganti($tanggal, $hari_ke, (int)$semester_aktif->id);

		$this->output->set_output(json_encode(array(
			'success'        => TRUE,
			'tanggal'        => $tanggal,
			'tanggal_indo'   => format_tanggal_indo($tanggal, TRUE),
			'hari_ke'        => $hari_ke,
			'hari_nama'      => $hari_nama,
			'is_hari_kerja'  => (bool)$cek_hari['is_hari_kerja'],
			'is_libur'       => (bool)$cek_hari['is_libur'],
			'day_keterangan' => $cek_hari['keterangan'],
			'jadwal_list'    => $this->_format_jadwal_options($rows),
		)));
	}

	/**
	 * Endpoint JSON: Ambil Detail Satu Penugasan Guru Pengganti Beserta Daftar Jadwal Tanggalnya (GET)
	 *
	 * @param int $id
	 */
	public function get_json($id)
	{
		$this->output->set_content_type('application/json');

		$id = (int)$id;
		$gp = $this->guru_pengganti_model->get_by_id($id);
		if ( ! $gp)
		{
			$this->output
				->set_status_header(404)
				->set_output(json_encode(array(
					'success' => FALSE,
					'message' => 'Data guru pengganti tidak ditemukan.',
				)));
			return;
		}

		$semester_aktif = $this->semester_model->get_active();
		$semester_id    = ! empty($gp->semester_id) ? (int)$gp->semester_id : ($semester_aktif ? (int)$semester_aktif->id : 0);
		$cek_hari       = $this->absensi_lib->cek_hari($gp->tanggal);
		$hari_ke        = (int)date('N', strtotime($gp->tanggal));
		$rows           = ($semester_id > 0) ? $this->guru_pengganti_model->get_jadwal_hari_untuk_pengganti($gp->tanggal, $hari_ke, $semester_id) : array();
		$has_jurnal     = $this->guru_pengganti_model->has_jurnal($gp->tanggal, (int)$gp->jadwal_id);

		$this->output->set_output(json_encode(array(
			'success'       => TRUE,
			'data'          => array(
				'id'                => (int)$gp->id,
				'tanggal'           => $gp->tanggal,
				'jadwal_id'         => (int)$gp->jadwal_id,
				'guru_asli_id'      => (int)$gp->guru_asli_id,
				'guru_asli_nama'    => $gp->guru_asli_nama,
				'guru_pengganti_id' => (int)$gp->guru_pengganti_id,
				'keterangan'        => $gp->keterangan ? $gp->keterangan : '',
			),
			'has_jurnal'    => $has_jurnal,
			'schedule_info' => array(
				'tanggal'        => $gp->tanggal,
				'tanggal_indo'   => format_tanggal_indo($gp->tanggal, TRUE),
				'hari_ke'        => $hari_ke,
				'hari_nama'      => nama_hari($hari_ke),
				'is_hari_kerja'  => (bool)$cek_hari['is_hari_kerja'],
				'is_libur'       => (bool)$cek_hari['is_libur'],
				'day_keterangan' => $cek_hari['keterangan'],
				'jadwal_list'    => $this->_format_jadwal_options($rows),
			),
		)));
	}

	/**
	 * Simpan Penugasan Guru Pengganti (Tambah Baru atau Ubah)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/pengganti');
			return;
		}

		$redirect_url   = $this->_build_redirect_url();
		$semester_aktif = $this->semester_model->get_active();

		if ( ! $semester_aktif)
		{
			$this->session->set_flashdata('error_msg', 'Tidak dapat menyimpan guru pengganti: Belum ada semester yang berstatus aktif.');
			redirect($redirect_url);
			return;
		}

		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required|trim', array(
			'required' => '%s wajib diisi.',
		));
		$this->form_validation->set_rules('jadwal_id', 'Jam Jadwal yang Diganti', 'required|is_natural_no_zero', array(
			'required'           => '%s wajib dipilih.',
			'is_natural_no_zero' => '%s tidak valid.',
		));
		$this->form_validation->set_rules('guru_pengganti_id', 'Guru Pengganti', 'required|is_natural_no_zero', array(
			'required'           => '%s wajib dipilih.',
			'is_natural_no_zero' => '%s tidak valid.',
		));
		$this->form_validation->set_rules('keterangan', 'Keterangan', 'trim|max_length[255]', array(
			'max_length' => '%s maksimal 255 karakter.',
		));

		if ($this->form_validation->run() === FALSE)
		{
			$this->session->set_flashdata('error_msg', trim(strip_tags(validation_errors(' ', ' '))));
			redirect($redirect_url);
			return;
		}

		$id                = (int)$this->input->post('id', TRUE);
		$tanggal           = trim((string)$this->input->post('tanggal', TRUE));
		$jadwal_id         = (int)$this->input->post('jadwal_id', TRUE);
		$guru_pengganti_id = (int)$this->input->post('guru_pengganti_id', TRUE);
		$keterangan        = trim((string)$this->input->post('keterangan', TRUE));
		$admin_user_id     = (int)$this->session->userdata('user_id');

		$old_gp = NULL;
		if ($id > 0)
		{
			$old_gp = $this->guru_pengganti_model->get_by_id($id);
			if ( ! $old_gp)
			{
				$this->session->set_flashdata('error_msg', 'Data penugasan guru pengganti tidak ditemukan.');
				redirect($redirect_url);
				return;
			}

			if ($this->guru_pengganti_model->has_jurnal($old_gp->tanggal, (int)$old_gp->jadwal_id))
			{
				$slot_or_teacher_changed = (
					$old_gp->tanggal !== $tanggal
					|| (int)$old_gp->jadwal_id !== $jadwal_id
					|| (int)$old_gp->guru_pengganti_id !== $guru_pengganti_id
				);
				if ($slot_or_teacher_changed)
				{
					$this->session->set_flashdata('error_msg', 'Tanggal, jam jadwal, dan guru pengganti tidak dapat diubah karena jurnal KBM untuk jam tersebut sudah diisi.');
					redirect($redirect_url);
					return;
				}
			}
		}

		// 1. Validasi tanggal dan kalender hari kerja
		if ( ! $this->_is_valid_date($tanggal))
		{
			$this->session->set_flashdata('error_msg', 'Format tanggal tidak valid.');
			redirect($redirect_url);
			return;
		}

		$cek_hari = $this->absensi_lib->cek_hari($tanggal);
		if ( ! $cek_hari['is_hari_kerja'])
		{
			$this->session->set_flashdata('error_msg', 'Tidak dapat menetapkan guru pengganti pada ' . format_tanggal_indo($tanggal, TRUE) . ' karena ' . $cek_hari['keterangan'] . '.');
			redirect($redirect_url);
			return;
		}

		// 2. Validasi jam jadwal & kesesuaian hari pada tanggal terpilih
		$jadwal = $this->jadwal_model->get_by_id($jadwal_id);
		if ( ! $jadwal)
		{
			$this->session->set_flashdata('error_msg', 'Jam jadwal yang dipilih tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ((int)$jadwal->semester_id !== (int)$semester_aktif->id)
		{
			$this->session->set_flashdata('error_msg', 'Jam jadwal yang dipilih tidak termasuk semester aktif.');
			redirect($redirect_url);
			return;
		}

		$hari_ke = (int)date('N', strtotime($tanggal));
		if ((int)$jadwal->hari !== $hari_ke)
		{
			$this->session->set_flashdata('error_msg', 'Jam jadwal yang dipilih (hari ' . nama_hari($jadwal->hari) . ') tidak sesuai dengan tanggal ' . format_tanggal_indo($tanggal, TRUE) . '.');
			redirect($redirect_url);
			return;
		}

		// 3. Validasi guru pengganti (harus guru aktif, bukan kepala sekolah)
		$pengganti = $this->guru_model->get_by_id($guru_pengganti_id);
		if ( ! $pengganti)
		{
			$this->session->set_flashdata('error_msg', 'Data guru pengganti tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ($pengganti->jabatan !== 'guru')
		{
			$this->session->set_flashdata('error_msg', 'Kepala sekolah tidak dapat ditunjuk sebagai guru pengganti.');
			redirect($redirect_url);
			return;
		}

		if ((int)$pengganti->is_active !== 1)
		{
			$this->session->set_flashdata('error_msg', 'Guru pengganti yang dipilih sedang nonaktif.');
			redirect($redirect_url);
			return;
		}

		// 4. Tolak jika guru pengganti sama dengan guru asli
		if ((int)$guru_pengganti_id === (int)$jadwal->guru_id)
		{
			$this->session->set_flashdata('error_msg', "Ditolak: Guru pengganti tidak boleh sama dengan guru asli ({$jadwal->guru_nama}).");
			redirect($redirect_url);
			return;
		}

		// 5. Cek duplikasi (tanggal, jadwal_id) sesuai indeks unik uk_gp_tanggal_jadwal
		$existing_slot = $this->guru_pengganti_model->get_by_tanggal_jadwal($tanggal, $jadwal_id);
		if ($existing_slot && (int)$existing_slot->id !== $id)
		{
			$this->session->set_flashdata('error_msg', "Jam ke-{$jadwal->jam_ke} ({$jadwal->mapel_nama}, Kelas {$jadwal->kelas_nama}) pada " . format_tanggal_indo($tanggal, FALSE) . " sudah memiliki guru pengganti ({$existing_slot->guru_pengganti_nama}).");
			redirect($redirect_url);
			return;
		}

		// 6. Tolak jika jam target pada tanggal ini sudah diisi jurnal KBM
		$is_target_slot_changed = ($id === 0 || $old_gp->tanggal !== $tanggal || (int)$old_gp->jadwal_id !== $jadwal_id);
		if ($is_target_slot_changed && $this->guru_pengganti_model->has_jurnal($tanggal, $jadwal_id))
		{
			$this->session->set_flashdata('error_msg', "Jam ke-{$jadwal->jam_ke} ({$jadwal->mapel_nama}, Kelas {$jadwal->kelas_nama}) pada " . format_tanggal_indo($tanggal, FALSE) . " sudah memiliki jurnal KBM terisi.");
			redirect($redirect_url);
			return;
		}

		// 7. Tolak jika guru pengganti bentrok pada jam pelajaran itu (jadwal tetap atau tugas pengganti lain)
		$cek_bentrok = $this->guru_pengganti_model->cek_bentrok_pengganti(
			$tanggal,
			$guru_pengganti_id,
			(int)$jadwal->hari,
			(int)$jadwal->jam_ke,
			(int)$semester_aktif->id,
			$id
		);

		if ($cek_bentrok['bentrok'])
		{
			$d = $cek_bentrok['detail'];
			if ($cek_bentrok['tipe'] === 'jadwal_reguler')
			{
				$msg = "Bentrok Jadwal: {$pengganti->nama} sudah memiliki jadwal mengajar tetap di Kelas {$d->kelas_nama} ({$d->mapel_nama}) pada hari " . nama_hari($jadwal->hari) . " Jam ke-{$jadwal->jam_ke}.";
			}
			else
			{
				$msg = "Bentrok Jadwal: {$pengganti->nama} sudah ditugaskan sebagai pengganti {$d->guru_asli_nama} di Kelas {$d->kelas_nama} ({$d->mapel_nama}) pada " . format_tanggal_indo($tanggal, FALSE) . " Jam ke-{$jadwal->jam_ke}.";
			}
			$this->session->set_flashdata('error_msg', $msg);
			redirect($redirect_url);
			return;
		}

		// 8. Simpan ke database & catat Activity_log dengan keterangan sebelum dan sesudah
		$ket_val = ($keterangan !== '') ? substr($keterangan, 0, 255) : NULL;
		$save_data = array(
			'tanggal'           => $tanggal,
			'jadwal_id'         => $jadwal_id,
			'guru_asli_id'      => (int)$jadwal->guru_id,
			'guru_pengganti_id' => $guru_pengganti_id,
			'keterangan'        => $ket_val,
		);

		$sesudah_obj = (object) array(
			'tanggal'             => $tanggal,
			'jam_ke'              => (int)$jadwal->jam_ke,
			'kelas_nama'          => $jadwal->kelas_nama,
			'mapel_nama'          => $jadwal->mapel_nama,
			'guru_asli_nama'      => $jadwal->guru_nama,
			'guru_pengganti_nama' => $pengganti->nama,
			'keterangan'          => $ket_val,
		);
		$sesudah = $this->_format_pengganti_state($sesudah_obj);

		if ($id > 0)
		{
			$sebelum = $this->_format_pengganti_state($old_gp);
			$this->guru_pengganti_model->update($id, $save_data);

			$this->activity_log->log(
				'ubah',
				'guru_pengganti',
				"Memperbarui guru pengganti tanggal " . format_tanggal_indo($tanggal, FALSE) . " ({$tanggal}). Sebelum: [{$sebelum}] -> Sesudah: [{$sesudah}]",
				$id
			);

			$this->session->set_flashdata('success_msg', "Penugasan {$pengganti->nama} menggantikan {$jadwal->guru_nama} (Jam ke-{$jadwal->jam_ke}, Kelas {$jadwal->kelas_nama}) berhasil diperbarui.");
		}
		else
		{
			$save_data['dibuat_oleh'] = $admin_user_id;
			$new_id = $this->guru_pengganti_model->insert($save_data);

			$this->activity_log->log(
				'tambah',
				'guru_pengganti',
				"Menunjuk guru pengganti tanggal " . format_tanggal_indo($tanggal, FALSE) . " ({$tanggal}). Sebelum: [belum ada guru pengganti] -> Sesudah: [{$sesudah}]",
				$new_id
			);

			$this->session->set_flashdata('success_msg', "{$pengganti->nama} berhasil ditunjuk menggantikan {$jadwal->guru_nama} pada " . format_tanggal_indo($tanggal, FALSE) . " (Jam ke-{$jadwal->jam_ke}, Kelas {$jadwal->kelas_nama}).");
		}

		redirect($redirect_url);
	}

	/**
	 * Hapus Penugasan Guru Pengganti (POST)
	 *
	 * @param int $id
	 */
	public function hapus($id)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/pengganti');
			return;
		}

		$id           = (int)$id;
		$redirect_url = $this->_build_redirect_url();
		$gp           = $this->guru_pengganti_model->get_by_id($id);

		if ( ! $gp)
		{
			$this->session->set_flashdata('error_msg', 'Data penugasan guru pengganti tidak ditemukan.');
			redirect($redirect_url);
			return;
		}

		if ($this->guru_pengganti_model->has_jurnal($gp->tanggal, (int)$gp->jadwal_id))
		{
			$this->session->set_flashdata('error_msg', 'Penugasan guru pengganti tidak dapat dihapus karena jurnal KBM pada jam tersebut sudah diisi.');
			redirect($redirect_url);
			return;
		}

		$sebelum = $this->_format_pengganti_state($gp);
		$this->guru_pengganti_model->delete($id);

		$this->activity_log->log(
			'hapus',
			'guru_pengganti',
			"Menghapus guru pengganti tanggal " . format_tanggal_indo($gp->tanggal, FALSE) . " ({$gp->tanggal}). Sebelum: [{$sebelum}] -> Sesudah: [(dihapus)]",
			$id
		);

		$this->session->set_flashdata('success_msg', "Penugasan {$gp->guru_pengganti_nama} (Jam ke-{$gp->jam_ke}, Kelas {$gp->kelas_nama}, " . format_tanggal_indo($gp->tanggal, FALSE) . ") berhasil dihapus.");
		redirect($redirect_url);
	}

	/**
	 * Format daftar baris jadwal untuk respons JSON dropdown modal
	 *
	 * @param array $rows
	 * @return array
	 */
	private function _format_jadwal_options($rows)
	{
		$result = array();
		foreach ($rows as $row)
		{
			$result[] = array(
				'id'                  => (int)$row->id,
				'hari'                => (int)$row->hari,
				'jam_ke'              => (int)$row->jam_ke,
				'guru_id'             => (int)$row->guru_id,
				'guru_nama'           => $row->guru_nama,
				'kelas_nama'          => $row->kelas_nama,
				'mapel_nama'          => $row->mapel_nama,
				'pengganti_id'        => ! empty($row->pengganti_id) ? (int)$row->pengganti_id : NULL,
				'guru_pengganti_nama' => ! empty($row->guru_pengganti_nama) ? $row->guru_pengganti_nama : NULL,
				'jurnal_id'           => ! empty($row->jurnal_id) ? (int)$row->jurnal_id : NULL,
			);
		}
		return $result;
	}

	/**
	 * Format ringkasan satu penugasan guru pengganti untuk Sebelum/Sesudah di Activity_log
	 *
	 * @param object|null $row
	 * @return string
	 */
	private function _format_pengganti_state($row)
	{
		if ( ! $row)
		{
			return 'belum ada guru pengganti';
		}

		$ket = ! empty($row->keterangan) ? $row->keterangan : '-';
		return "tanggal={$row->tanggal}, Jam ke-{$row->jam_ke}, Kelas={$row->kelas_nama}, Mapel={$row->mapel_nama}, guru_asli={$row->guru_asli_nama}, guru_pengganti={$row->guru_pengganti_nama}, keterangan={$ket}";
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
	 * Susun URL redirect agar kembali ke filter tanggal, pencarian, dan halaman aktif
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

		return 'admin/pengganti' . ( ! empty($params) ? '?' . http_build_query($params) : '');
	}
}

