<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rekap_kehadiran Controller (Area Admin)
 *
 * Laporan rekapitulasi kehadiran guru dan kepala sekolah:
 * - Filter rentang tanggal dan guru (termasuk kepala sekolah).
 * - Menghitung Alpa secara dinamis sesuai Aturan Bisnis #3 & #5.
 * - Detail per tanggal ketika nama guru diklik.
 * - Satu kontrol Ekspor: Cetak (halaman siap print) & Excel (CSV UTF-8 BOM).
 */
#[\AllowDynamicProperties]
class Rekap_kehadiran extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('absensi_guru_model');
		$this->load->model('guru_model');
		$this->load->model('pengaturan_model');
		$this->load->helper('tanggal');
	}

	/**
	 * Ambil dan validasi filter rentang tanggal & guru
	 *
	 * @return array
	 */
	private function _resolve_filters()
	{
		$today       = date('Y-m-d');
		$default_mul = date('Y-m-01');

		$tgl_mulai   = trim((string)$this->input->get('tgl_mulai', TRUE));
		$tgl_selesai = trim((string)$this->input->get('tgl_selesai', TRUE));
		$guru_id     = (int)$this->input->get('guru_id', TRUE);

		if ( ! $this->_is_valid_date($tgl_mulai))
		{
			$tgl_mulai = $default_mul;
		}
		if ( ! $this->_is_valid_date($tgl_selesai))
		{
			$tgl_selesai = $today;
		}

		if ($tgl_mulai > $tgl_selesai)
		{
			$tmp         = $tgl_mulai;
			$tgl_mulai   = $tgl_selesai;
			$tgl_selesai = $tmp;
		}

		// Batasi rentang maksimal 366 hari untuk menjaga performa server
		$dt_start = new DateTime($tgl_mulai);
		$dt_end   = new DateTime($tgl_selesai);
		if ((int)$dt_start->diff($dt_end)->days > 365)
		{
			$dt_clamped = clone $dt_end;
			$dt_clamped->modify('-365 days');
			$tgl_mulai  = $dt_clamped->format('Y-m-d');
		}

		return array(
			'tgl_mulai'   => $tgl_mulai,
			'tgl_selesai' => $tgl_selesai,
			'guru_id'     => max(0, $guru_id),
		);
	}

	/**
	 * Validasi format tanggal YYYY-MM-DD
	 *
	 * @param string $date_str
	 * @return bool
	 */
	private function _is_valid_date($date_str)
	{
		if (empty($date_str) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_str))
		{
			return FALSE;
		}
		$dt = DateTime::createFromFormat('Y-m-d', $date_str);
		return ($dt && $dt->format('Y-m-d') === $date_str);
	}

	/**
	 * Ambil daftar dropdown guru & kepala sekolah
	 *
	 * @return array
	 */
	private function _get_guru_options()
	{
		$all = $this->guru_model->get_all(FALSE);
		$ops = array();
		foreach ($all as $g)
		{
			if (in_array($g->jabatan, array('guru', 'kepsek'), TRUE))
			{
				$ops[] = $g;
			}
		}
		return $ops;
	}

	/**
	 * Lindungi sel CSV dari formula injection Excel
	 *
	 * @param mixed $val
	 * @return string
	 */
	private function _csv_cell($val)
	{
		$str = (string)$val;
		$str = str_replace(array("\r\n", "\r", "\n"), ' ', $str);
		if ($str !== '' && in_array($str[0], array('=', '+', '-', '@', "\t"), TRUE))
		{
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Halaman utama Rekap Kehadiran Guru
	 */
	public function index()
	{
		$filters = $this->_resolve_filters();
		$rekap   = $this->absensi_guru_model->get_rekap_kehadiran(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$filters['guru_id']
		);

		$all_rows   = $rekap['rows'];
		$total_rows = count($all_rows);
		$per_page   = 20;
		$page       = max(1, (int)$this->input->get('page', TRUE));
		$total_pages = max(1, (int)ceil($total_rows / $per_page));
		if ($page > $total_pages)
		{
			$page = $total_pages;
		}
		$offset    = ($page - 1) * $per_page;
		$paged_rows = array_slice($all_rows, $offset, $per_page);

		$query_params = array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		);
		if ($filters['guru_id'] > 0)
		{
			$query_params['guru_id'] = $filters['guru_id'];
		}
		$qs = http_build_query($query_params);

		$data = array(
			'title'        => 'Rekap Kehadiran Guru',
			'active_url'   => 'admin/rekap-kehadiran',
			'filters'      => $filters,
			'query_params' => $query_params,
			'cetak_url'    => site_url('admin/rekap-kehadiran/cetak?' . $qs),
			'excel_url'    => site_url('admin/rekap-kehadiran/excel?' . $qs),
			'rows'         => $paged_rows,
			'summary'      => $rekap['summary'],
			'kalender'     => $rekap['kalender'],
			'guru_options' => $this->_get_guru_options(),
			'page'         => $page,
			'per_page'     => $per_page,
			'total_rows'   => $total_rows,
			'total_pages'  => $total_pages,
		);

		return $this->render('admin/rekap_kehadiran/index', $data);
	}

	/**
	 * Detail kehadiran per tanggal untuk satu guru/kepala sekolah
	 *
	 * @param int $guru_id
	 */
	public function detail($guru_id = 0)
	{
		$guru_id = (int)$guru_id;
		$filters = $this->_resolve_filters();

		$detail = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
			$guru_id,
			$filters['tgl_mulai'],
			$filters['tgl_selesai']
		);

		if ( ! $detail)
		{
			$this->session->set_flashdata('error_msg', 'Data guru atau kepala sekolah tidak ditemukan.');
			redirect('admin/rekap-kehadiran');
		}

		$qs_back = http_build_query(array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		));

		$qs_detail = http_build_query(array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
			'guru_id'     => $guru_id,
			'mode'        => 'detail',
		));

		$data = array(
			'title'      => 'Detail Kehadiran: ' . $detail['guru']->nama,
			'active_url' => 'admin/rekap-kehadiran',
			'filters'    => $filters,
			'detail'     => $detail,
			'back_url'   => site_url('admin/rekap-kehadiran?' . $qs_back),
			'cetak_url'  => site_url('admin/rekap-kehadiran/cetak?' . $qs_detail),
			'excel_url'  => site_url('admin/rekap-kehadiran/excel?' . $qs_detail),
		);

		return $this->render('admin/rekap_kehadiran/detail', $data);
	}

	/**
	 * Halaman cetak siap print (rekap ringkasan atau detail per tanggal satu guru)
	 */
	public function cetak()
	{
		$filters = $this->_resolve_filters();
		$mode    = trim((string)$this->input->get('mode', TRUE));

		$settings = $this->pengaturan_model->get_all();
		$view_data = array(
			'filters'             => $filters,
			'mode'                => $mode,
			'institution'         => ! empty($settings['nama_lembaga']) ? $settings['nama_lembaga'] : 'MTs Nahdlatul Ulama',
			'institution_address' => ! empty($settings['alamat']) ? $settings['alamat'] : '',
			'institution_logo'    => ! empty($settings['logo']) ? $settings['logo'] : '',
			'kepala_sekolah'      => ! empty($settings['nama_kepala_sekolah']) ? $settings['nama_kepala_sekolah'] : '',
			'dicetak_pada'        => tanggal_indonesia(date('Y-m-d'), TRUE) . ' ' . date('H:i') . ' WIB',
		);

		if ($mode === 'detail' && $filters['guru_id'] > 0)
		{
			$detail = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
				$filters['guru_id'],
				$filters['tgl_mulai'],
				$filters['tgl_selesai']
			);
			if ( ! $detail)
			{
				show_404();
				return;
			}
			$view_data['detail'] = $detail;
		}
		else
		{
			$rekap = $this->absensi_guru_model->get_rekap_kehadiran(
				$filters['tgl_mulai'],
				$filters['tgl_selesai'],
				$filters['guru_id']
			);
			$view_data['rekap'] = $rekap;
		}

		$this->load->view('admin/rekap_kehadiran/cetak', $view_data);
	}

	/**
	 * Unduh Excel (CSV UTF-8 BOM)
	 */
	public function excel()
	{
		$filters = $this->_resolve_filters();
		$mode    = trim((string)$this->input->get('mode', TRUE));

		$filename = 'rekap-kehadiran-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';
		if ($mode === 'detail' && $filters['guru_id'] > 0)
		{
			$detail = $this->absensi_guru_model->get_detail_kehadiran_guru_rentang(
				$filters['guru_id'],
				$filters['tgl_mulai'],
				$filters['tgl_selesai']
			);
			if ( ! $detail)
			{
				show_404();
				return;
			}

			$slug     = url_title($detail['guru']->nama, '-', TRUE);
			$filename = 'detail-kehadiran-' . ($slug ? $slug : $filters['guru_id']) . '-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';

			header('Content-Type: text/csv; charset=UTF-8');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Pragma: no-cache');
			header('Expires: 0');

			$out = fopen('php://output', 'w');
			fwrite($out, "\xEF\xBB\xBF");

			fputcsv($out, array('Detail Kehadiran: ' . $this->_csv_cell($detail['guru']->nama)));
			fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
			fputcsv($out, array());
			fputcsv($out, array('No', 'Tanggal', 'Status', 'Jam Datang', 'Jam Pulang', 'Keterangan', 'Sumber'));

			$no = 1;
			foreach ($detail['details'] as $row)
			{
				$sumber_str = ($row->sumber === 'admin') ? 'Koreksi Admin' : (($row->sumber === 'guru') ? 'Presensi Mandiri' : '');
				fputcsv($out, array(
					$no++,
					$this->_csv_cell(tanggal_indonesia($row->tanggal, TRUE)),
					$this->_csv_cell($row->status_label),
					$row->jam_datang ? date('H:i', strtotime($row->jam_datang)) : '',
					$row->jam_pulang ? date('H:i', strtotime($row->jam_pulang)) : '',
					$this->_csv_cell((string)$row->keterangan),
					$this->_csv_cell($sumber_str),
				));
			}

			fclose($out);
			return;
		}

		$rekap = $this->absensi_guru_model->get_rekap_kehadiran(
			$filters['tgl_mulai'],
			$filters['tgl_selesai'],
			$filters['guru_id']
		);

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF");

		fputcsv($out, array('Rekap Kehadiran Guru dan Kepala Sekolah'));
		fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
		fputcsv($out, array());
		fputcsv($out, array('No', 'Nama', 'NIP', 'Jabatan', 'Hadir', 'Terlambat', 'Izin/Sakit/Dinas', 'Izin', 'Sakit', 'Dinas', 'Alpa'));

		$no = 1;
		foreach ($rekap['rows'] as $row)
		{
			$jabatan = ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru';
			fputcsv($out, array(
				$no++,
				$this->_csv_cell($row->guru_nama),
				$this->_csv_cell((string)$row->guru_nip),
				$this->_csv_cell($jabatan),
				(int)$row->hadir,
				(int)$row->terlambat,
				(int)$row->izin_sakit_dinas,
				(int)$row->izin,
				(int)$row->sakit,
				(int)$row->dinas,
				(int)$row->alpa,
			));
		}

		fclose($out);
	}
}

