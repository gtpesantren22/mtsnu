<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller: Jadwal Mengajar Guru (Area Guru)
 *
 * Menampilkan jadwal satu minggu milik guru pada semester aktif (hanya baca).
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Jadwal extends Guru_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('jadwal_model');
		$this->load->model('guru_model');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Halaman Utama: Jadwal Mengajar 1 Minggu
	 */
	public function index()
	{
		$user_id   = (int)$this->session->userdata('user_id');
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		// Kepala sekolah tidak memiliki jadwal mengajar (Aturan Bisnis #15)
		if ($user_role === 'kepsek')
		{
			$this->session->set_flashdata('warning_msg', 'Kepala sekolah tidak memiliki jadwal mengajar.');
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

		// Ambil semester aktif
		$sem_aktif = $this->db->select('s.*, tp.nama as tahun_pelajaran_nama')
		                      ->from('semester s')
		                      ->join('tahun_pelajaran tp', 'tp.id = s.tahun_pelajaran_id', 'left')
		                      ->where('s.is_active', 1)
		                      ->get()
		                      ->row();

		$semester_id = $sem_aktif ? (int)$sem_aktif->id : 0;
		$semester_label = $sem_aktif ? 'Semester ' . $sem_aktif->nama . ' ' . $sem_aktif->tahun_pelajaran_nama : 'Semester Aktif';

		// Ambil seluruh jadwal satu minggu guru lalu kelompokkan per sesi
		$jadwal_list = $guru_id ? $this->jadwal_model->get_jadwal_guru_minggu($guru_id, $semester_id) : array();
		$sesi_list   = kelompokkan_sesi($jadwal_list, array('mode' => 'jadwal'));

		// Kelompokkan berdasarkan hari (1 = Senin s.d. 6 = Sabtu)
		$jadwal_per_hari = array(
			1 => array('nama' => 'Senin',  'total_jam' => 0, 'jadwal' => array()),
			2 => array('nama' => 'Selasa', 'total_jam' => 0, 'jadwal' => array()),
			3 => array('nama' => 'Rabu',   'total_jam' => 0, 'jadwal' => array()),
			4 => array('nama' => 'Kamis',  'total_jam' => 0, 'jadwal' => array()),
			5 => array('nama' => 'Jumat',  'total_jam' => 0, 'jadwal' => array()),
			6 => array('nama' => 'Sabtu',  'total_jam' => 0, 'jadwal' => array()),
		);

		$total_jam = count($jadwal_list);
		foreach ($sesi_list as $sesi)
		{
			$h = (int)$sesi->hari;
			if (isset($jadwal_per_hari[$h]))
			{
				$jadwal_per_hari[$h]['jadwal'][]   = $sesi;
				$jadwal_per_hari[$h]['total_jam'] += (int)$sesi->jumlah_jam;
			}
		}

		$data = array(
			'title'           => 'Jadwal Mengajar',
			'active_tab'      => 'jadwal',
			'semester_label'  => $semester_label,
			'total_jam'       => $total_jam,
			'jadwal_per_hari' => $jadwal_per_hari,
		);

		return $this->render('guru/jadwal', $data);
	}
}

