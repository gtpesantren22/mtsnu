<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller: Jurnal KBM Guru (Area Guru)
 *
 * Mengelola pengisian dan peninjauan jurnal KBM serta absensi siswa per jam pelajaran.
 * Sesuai Bagian 4, 6, 8, 11, dan 12 ATURAN_INDUK.md serta DATABASE.md:
 * - Terkunci jika belum absen datang.
 * - Bisa dibuat dan diubah sampai 23:59 hari yang sama. Setelah ganti tanggal, tampil hanya baca.
 * - Menyimpan snapshot: kelas_id, mapel_id, jam_ke disalin saat disimpan.
 * - Satu jurnal per jadwal per tanggal (simpan ulang berarti memperbarui).
 * - Mendukung jam pengganti: guru_id terisi guru pengganti, guru_asli_id terisi guru asli.
 * - Daftar siswa diambil dari kelas_siswa yang berlaku pada tanggal jurnal.
 * - Pengisian jurnal biasa TIDAK dicatat di Activity_log.
 */
#[\AllowDynamicProperties]
class Jurnal extends Guru_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('jurnal_model');
		$this->load->model('jadwal_model');
		$this->load->model('guru_pengganti_model');
		$this->load->model('kelas_model');
		$this->load->model('absensi_guru_model');
		$this->load->model('guru_model');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Default: Arahkan ke Beranda
	 */
	public function index()
	{
		redirect('guru/beranda');
	}

	/**
	 * Validasi akses jadwal dan selesaikan objek sesi aktif hari ini untuk guru login.
	 * Menggunakan helper tunggal kelompokkan_sesi melalui Jadwal_model.
	 *
	 * @param int $guru_id
	 * @param int $jadwal_id
	 * @param string $today YYYY-MM-DD
	 * @return object Objek sesi
	 */
	private function _resolve_sesi_hari_ini($guru_id, $jadwal_id, $today)
	{
		$jadwal = $this->jadwal_model->get_by_id($jadwal_id);
		if ( ! $jadwal)
		{
			show_404();
			exit;
		}

		// Verifikasi Hak Akses: Pemilik jadwal asli ATAU guru pengganti pada hari ini
		$penugasan_gp = $this->guru_pengganti_model->get_by_tanggal_jadwal($today, $jadwal_id);

		if ($penugasan_gp)
		{
			if ((int)$penugasan_gp->guru_asli_id === (int)$guru_id)
			{
				$this->session->set_flashdata('error_msg', 'Jam mengajar ini telah dialihkan kepada guru pengganti pada hari ini.');
				redirect('guru/beranda');
				exit;
			}
			elseif ((int)$penugasan_gp->guru_pengganti_id !== (int)$guru_id)
			{
				show_error('Akses Ditolak: Anda tidak memiliki wewenang mengajar pada jam ini.', 403, '403 Forbidden');
				exit;
			}
		}
		else
		{
			if ((int)$jadwal->guru_id !== (int)$guru_id)
			{
				show_error('Akses Ditolak: Jadwal ini bukan milik Anda.', 403, '403 Forbidden');
				exit;
			}
		}

		// Pastikan jadwal termasuk semester aktif dan hari ini
		$sem_aktif   = $this->db->get_where('semester', array('is_active' => 1))->row();
		$semester_id = $sem_aktif ? (int)$sem_aktif->id : 0;
		$hari_ke     = (int)date('N', strtotime($today));

		if ( ! $semester_id || (int)$jadwal->semester_id !== $semester_id || (int)$jadwal->hari !== $hari_ke)
		{
			$this->session->set_flashdata('error_msg', 'Jadwal ini tidak termasuk jadwal mengajar hari ini.');
			redirect('guru/beranda');
			exit;
		}

		$sesi_list = $this->jadwal_model->get_sesi_mengajar_guru_tanggal($guru_id, $today, $semester_id);
		foreach ($sesi_list as $item)
		{
			if (in_array((int)$jadwal_id, $item->ids, TRUE))
			{
				return $item;
			}
		}

		$this->session->set_flashdata('error_msg', 'Sesi jadwal mengajar tidak ditemukan untuk hari ini.');
		redirect('guru/beranda');
		exit;
	}

	/**
	 * Form Pengisian / Pengubahan Jurnal untuk Satu Sesi Pelajaran Hari Ini
	 *
	 * @param int $jadwal_id ID Jadwal (salah satu jam di dalam sesi)
	 */
	public function isi($jadwal_id)
	{
		$jadwal_id = (int)$jadwal_id;
		$user_id   = (int)$this->session->userdata('user_id');
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		if ($user_role === 'kepsek')
		{
			$this->session->set_flashdata('warning_msg', 'Kepala sekolah tidak memiliki jadwal dan pengisian jurnal.');
			redirect('guru/beranda');
			exit;
		}

		if ( ! $guru_id)
		{
			$guru_row = $this->guru_model->get_by_user_id($user_id);
			if ($guru_row)
			{
				$guru_id = (int)$guru_row->id;
				$this->session->set_userdata('guru_id', $guru_id);
			}
		}

		$today = date('Y-m-d');

		// 1. Aturan Bisnis #9: Jurnal terkunci sebelum absen datang
		$absensi_today = $guru_id ? $this->absensi_guru_model->get_by_guru_tanggal($guru_id, $today) : NULL;
		if ( ! $absensi_today || empty($absensi_today->jam_datang))
		{
			$this->session->set_flashdata('error_msg', 'Pengisian jurnal terkunci karena Anda belum melakukan absen datang pada hari ini.');
			redirect('guru/beranda');
			exit;
		}

		// 2. Selesaikan sesi jadwal hari ini yang sah untuk guru ini
		$sesi = $this->_resolve_sesi_hari_ini($guru_id, $jadwal_id, $today);

		// 3. Ambil daftar siswa yang aktif di kelas ini pada tanggal jurnal (Aturan Bisnis #11)
		$siswa_list = $this->kelas_model->get_siswa_kelas_pada_tanggal($sesi->kelas_id, $today);

		// 4. Cek apakah sudah ada jam di sesi ini yang tersimpan hari ini (pengubahan atau melengkapi status Sebagian)
		$existing_jurnals = $this->jurnal_model->get_by_ids_tanggal($sesi->ids, $today);
		$existing_jurnal  = NULL;
		$saved_status     = array();
		$saved_ket        = array();

		if ( ! empty($existing_jurnals))
		{
			usort($existing_jurnals, function($a, $b) {
				$ta = ! empty($a->diubah_pada) ? $a->diubah_pada : $a->dibuat_pada;
				$tb = ! empty($b->diubah_pada) ? $b->diubah_pada : $b->dibuat_pada;
				$cmp = strcmp((string)$tb, (string)$ta);
				if ($cmp !== 0)
				{
					return $cmp;
				}
				return (int)$a->jam_ke - (int)$b->jam_ke;
			});

			$existing_jurnal = $existing_jurnals[0];
			$materi          = $existing_jurnal->materi;
			$catatan         = $existing_jurnal->catatan;

			$siswa_jurnal_saved = $this->jurnal_model->get_siswa_jurnal($existing_jurnal->id);
			foreach ($siswa_jurnal_saved as $sjs)
			{
				$saved_status[$sjs->siswa_id] = $sjs->status;
				$saved_ket[$sjs->siswa_id]    = $sjs->keterangan;
			}
		}
		else
		{
			$materi  = '';
			$catatan = '';
		}

		$data = array(
			'title'           => 'Form Jurnal KBM',
			'active_tab'      => 'beranda',
			'hide_bottom_nav' => TRUE,
			'jadwal'          => $sesi,
			'sesi'            => $sesi,
			'jadwal_id'       => (int)$sesi->id,
			'today'           => $today,
			'is_pengganti'    => $sesi->is_pengganti,
			'guru_asli_id'    => $sesi->guru_asli_id,
			'guru_asli_nama'  => $sesi->guru_asli_nama,
			'siswa_list'      => $siswa_list,
			'existing_jurnal' => $existing_jurnal,
			'materi'          => $materi,
			'catatan'         => $catatan,
			'saved_status'    => $saved_status,
			'saved_ket'       => $saved_ket,
		);

		return $this->render('guru/jurnal_form', $data);
	}

	/**
	 * Simpan / Perbarui Jurnal KBM per Sesi (Menyalin isi ke setiap jam dalam sesi)
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('guru/beranda');
			return;
		}

		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		if ($user_role !== 'guru' || ! $guru_id)
		{
			show_error('Akses Ditolak: Hanya Guru yang dapat menyimpan jurnal KBM.', 403, '403 Forbidden');
			exit;
		}

		$jadwal_id = (int)$this->input->post('jadwal_id', TRUE);
		$today     = date('Y-m-d');

		// 1. Aturan Bisnis #9: Terkunci jika belum absen datang
		$absensi_today = $this->absensi_guru_model->get_by_guru_tanggal($guru_id, $today);
		if ( ! $absensi_today || empty($absensi_today->jam_datang))
		{
			$this->session->set_flashdata('error_msg', 'Penyimpanan jurnal ditolak karena Anda belum absen datang hari ini.');
			redirect('guru/beranda');
			exit;
		}

		// 2. Selesaikan sesi jadwal hari ini yang sah untuk guru ini
		$sesi = $this->_resolve_sesi_hari_ini($guru_id, $jadwal_id, $today);

		// 3. Validasi Materi
		$materi  = trim((string)$this->input->post('materi', TRUE));
		$catatan = trim((string)$this->input->post('catatan', TRUE));

		if (empty($materi))
		{
			$this->session->set_flashdata('error_msg', 'Kolom Materi Pembelajaran wajib diisi.');
			redirect('guru/jurnal/isi/' . (int)$sesi->id);
			exit;
		}

		// 4. Ambil data siswa yang sah pada tanggal ini
		$siswa_kelas = $this->kelas_model->get_siswa_kelas_pada_tanggal($sesi->kelas_id, $today);
		$siswa_post  = $this->input->post('siswa', TRUE);

		$siswa_records = array();
		foreach ($siswa_kelas as $sk)
		{
			$sid    = (int)$sk->siswa_id;
			$status = 'H'; // Default H
			$ket    = NULL;

			if (isset($siswa_post[$sid]))
			{
				if (isset($siswa_post[$sid]['status']) && in_array($siswa_post[$sid]['status'], array('H','S','I','A'), TRUE))
				{
					$status = $siswa_post[$sid]['status'];
				}
				if (isset($siswa_post[$sid]['keterangan']))
				{
					$ket = trim((string)$siswa_post[$sid]['keterangan']);
				}
			}

			$siswa_records[] = array(
				'siswa_id'   => $sid,
				'status'     => $status,
				'keterangan' => ! empty($ket) ? $ket : NULL,
			);
		}

		// 5. Simpan ke setiap jam dalam sesi memakai fungsi simpan yang sudah ada secara atomik
		$guru_asli_id = $sesi->is_pengganti ? (int)$sesi->guru_asli_id : NULL;

		$this->db->trans_start();
		foreach ($sesi->rows as $row)
		{
			$jurnal_data = array(
				'tanggal'           => $today,
				'jadwal_id'         => (int)$row->id,
				'semester_id'       => (int)$row->semester_id,
				'kelas_id'          => (int)$row->kelas_id,
				'mapel_id'          => (int)$row->mapel_id,
				'jam_ke'            => (int)$row->jam_ke,
				'guru_id'           => $guru_id,
				'guru_asli_id'      => $guru_asli_id,
				'materi'            => $materi,
				'catatan'           => ! empty($catatan) ? $catatan : NULL,
				'diubah_oleh_admin' => 0,
			);

			$this->jurnal_model->simpan_jurnal($jurnal_data, $siswa_records);
		}
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Gagal menyimpan jurnal KBM. Silakan coba lagi.');
			redirect('guru/jurnal/isi/' . (int)$sesi->id);
			exit;
		}

		// 6. Aturan Bagian 8: Pengisian jurnal biasa TIDAK dicatat di Activity_log

		$this->session->set_flashdata('success_msg', "Jurnal KBM {$sesi->jam_label} ({$sesi->kelas_nama} - {$sesi->mapel_nama}) berhasil disimpan.");
		redirect('guru/beranda');
	}

	/**
	 * Tampilan Detail Jurnal (Hanya Baca) untuk Jurnal Lampau atau Peninjauan Riwayat
	 *
	 * @param int $id ID Jurnal
	 */
	public function lihat($id)
	{
		$id        = (int)$id;
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		$jurnal = $this->jurnal_model->get_detail($id);
		if ( ! $jurnal)
		{
			show_404();
			return;
		}

		// Guru hanya boleh melihat jurnal miliknya sendiri (atau kepsek boleh melihat semua)
		if ($user_role === 'guru' && (int)$jurnal->guru_id !== $guru_id)
		{
			show_error('Akses Ditolak: Anda hanya dapat melihat jurnal milik Anda sendiri.', 403, '403 Forbidden');
			exit;
		}

		// Kelompokkan jurnal guru di tanggal yang sama agar rentang jam sesi tampil konsisten
		$sesi          = NULL;
		$same_day_rows = $this->jurnal_model->get_by_guru_tanggal((int)$jurnal->guru_id, $jurnal->tanggal);
		if ( ! empty($same_day_rows))
		{
			$sesi_list = kelompokkan_sesi($same_day_rows, array('mode' => 'jurnal'));
			foreach ($sesi_list as $item)
			{
				if (in_array($id, $item->ids, TRUE))
				{
					$sesi = $item;
					break;
				}
			}
		}

		$siswa_list = $this->jurnal_model->get_siswa_jurnal($id);

		// Hitung statistik kehadiran siswa pada jurnal ini
		$stat = array('H' => 0, 'S' => 0, 'I' => 0, 'A' => 0, 'total' => count($siswa_list));
		foreach ($siswa_list as $s)
		{
			if (isset($stat[$s->status]))
			{
				$stat[$s->status]++;
			}
		}

		$data = array(
			'title'      => 'Detail Jurnal KBM',
			'active_tab' => 'riwayat',
			'jurnal'     => $jurnal,
			'sesi'       => $sesi,
			'siswa_list' => $siswa_list,
			'stat'       => $stat,
		);

		return $this->render('guru/jurnal_detail', $data);
	}
}
