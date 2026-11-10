<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller: Riwayat Kehadiran Pribadi (Area Guru & Kepala Sekolah)
 *
 * Menampilkan catatan absensi bulan berjalan milik pengguna sendiri.
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
#[\AllowDynamicProperties]
class Riwayat extends Guru_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('absensi_guru_model');
		$this->load->model('jurnal_model');
		$this->load->model('guru_model');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Halaman Riwayat Kehadiran Pribadi Bulan Berjalan
	 */
	public function index()
	{
		$user_id   = (int)$this->session->userdata('user_id');
		$user_role = $this->session->userdata('role');
		$guru_id   = (int)$this->session->userdata('guru_id');

		if ( ! $guru_id)
		{
			$guru_row = $this->guru_model->get_by_user_id($user_id);
			if ($guru_row)
			{
				$guru_id = (int)$guru_row->id;
				$this->session->set_userdata('guru_id', $guru_id);
			}
		}

		// Bulan & Tahun Berjalan (default bulan ini)
		$bulan = (int)$this->input->get('bulan', TRUE);
		if ($bulan < 1 || $bulan > 12)
		{
			$bulan = (int)date('n');
		}

		$tahun = (int)$this->input->get('tahun', TRUE);
		if ($tahun < 2020 || $tahun > 2050)
		{
			$tahun = (int)date('Y');
		}

		$tab = strtolower(trim((string)$this->input->get('tab', TRUE)));
		if ($tab !== 'jurnal')
		{
			$tab = 'kehadiran';
		}

		// Kepala sekolah tidak memiliki jurnal
		if ($user_role === 'kepsek')
		{
			$tab = 'kehadiran';
		}

		// Ambil data riwayat absensi dan rekap ringkas kehadiran
		$riwayat_list = $guru_id ? $this->absensi_guru_model->get_riwayat_bulan($guru_id, $bulan, $tahun) : array();
		$rekap        = $guru_id ? $this->absensi_guru_model->get_rekap_ringkas_bulan($guru_id, $bulan, $tahun) : array(
			'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'dinas' => 0, 'total' => 0
		);

		// Ambil data riwayat jurnal lalu kelompokkan per sesi
		$jurnal_raw  = ($guru_id && $user_role === 'guru') ? $this->jurnal_model->get_riwayat_guru_bulan($guru_id, $bulan, $tahun) : array();
		$jurnal_list = ! empty($jurnal_raw) ? kelompokkan_sesi($jurnal_raw, array('mode' => 'jurnal')) : array();

		$nama_bulan_str = nama_bulan($bulan);
		$periode_label  = "{$nama_bulan_str} {$tahun}";

		$data = array(
			'title'          => ($tab === 'jurnal') ? 'Riwayat Jurnal KBM' : 'Riwayat Kehadiran',
			'active_tab'     => 'riwayat',
			'tab'            => $tab,
			'user_role'      => $user_role,
			'bulan'          => $bulan,
			'tahun'          => $tahun,
			'periode_label'  => $periode_label,
			'riwayat_list'   => $riwayat_list,
			'rekap'          => $rekap,
			'jurnal_list'    => $jurnal_list,
		);

		return $this->render('guru/riwayat', $data);
	}
}

