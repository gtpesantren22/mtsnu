<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard Controller (Area Admin)
 *
 * Menampilkan ringkasan hari ini (sudah absen, belum absen, terlambat,
 * jurnal terisi, jurnal kosong, daftar singkat yang belum absen)
 * serta kartu angka ringkas data pokok sekolah.
 * Sesuai Bagian 12 ATURAN_INDUK.md & Tahap 14.
 */
#[\AllowDynamicProperties]
class Dashboard extends Admin_Controller {

	public function index()
	{
		$this->load->database();
		$this->load->model('absensi_guru_model');
		$this->load->model('jurnal_model');
		$this->load->library('absensi_lib');
		$this->load->helper('tanggal');

		$today         = date('Y-m-d');
		$cek_hari      = $this->absensi_lib->cek_hari($today);
		$is_hari_kerja = ! empty($cek_hari['is_hari_kerja']);

		$kehadiran_hari_ini = $this->absensi_guru_model->get_dashboard_kehadiran_hari_ini($today, $is_hari_kerja);
		$jurnal_hari_ini    = $this->jurnal_model->get_dashboard_jurnal_hari_ini($today, $is_hari_kerja);

		// Kehadiran Siswa Hari Ini (status hadir dan terlambat)
		$siswa_hadir_hari_ini = (int)$this->db
			->where('tanggal', $today)
			->where_in('status', array('hadir', 'terlambat'))
			->count_all_results('absensi_siswa');

		// Ringkasan data pokok
		$total_guru  = (int)$this->db->where('is_active', 1)->count_all_results('guru');
		$total_siswa = (int)$this->db->where('status', 'aktif')->count_all_results('siswa');
		$total_kelas = (int)$this->db->count_all_results('kelas');
		$total_user  = (int)$this->db->where('is_active', 1)->count_all_results('users');

		$data = array(
			'title'                => 'Dashboard',
			'active_url'           => 'admin/dashboard',
			'today'                => $today,
			'cek_hari'             => $cek_hari,
			'is_hari_kerja'        => $is_hari_kerja,
			'kehadiran_hari_ini'   => $kehadiran_hari_ini,
			'jurnal_hari_ini'      => $jurnal_hari_ini,
			'siswa_hadir_hari_ini' => $siswa_hadir_hari_ini,
			'total_guru'           => $total_guru,
			'total_siswa'          => $total_siswa,
			'total_kelas'          => $total_kelas,
			'total_user'           => $total_user,
			'success_msg'          => $this->session->flashdata('success_msg'),
		);

		return $this->render('admin/dashboard', $data);
	}
}
