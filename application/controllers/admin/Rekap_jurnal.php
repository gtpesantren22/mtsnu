<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rekap_jurnal Controller (Area Admin)
 *
 * Laporan Rekap Jurnal KBM & Koreksi Jurnal oleh Admin:
 * - Filter rentang tanggal, guru, kelas, dan mapel.
 * - Baris digabung per sesi memakai kelompokkan_sesi().
 * - Klik baris menampilkan rincian per jam dan nama siswa per status (H, S, I, A).
 * - Jam yang belum terisi sampai akhir hari lampau ditandai Jurnal kosong.
 * - Aksi Koreksi jurnal untuk tanggal <= hari ini, tercatat di Activity_log (sebelum & sesudah).
 * - Satu kontrol Ekspor: Cetak & Excel.
 */
#[\AllowDynamicProperties]
class Rekap_jurnal extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		$this->load->model('jurnal_model');
		$this->load->model('guru_model');
		$this->load->model('kelas_model');
		$this->load->model('mapel_model');
		$this->load->model('pengaturan_model');
		$this->load->library('activity_log');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
	}

	/**
	 * Ambil dan validasi filter rekap jurnal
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
		$kelas_id    = (int)$this->input->get('kelas_id', TRUE);
		$mapel_id    = (int)$this->input->get('mapel_id', TRUE);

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

		// Batasi rentang maksimal 366 hari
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
			'kelas_id'    => max(0, $kelas_id),
			'mapel_id'    => max(0, $mapel_id),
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
	 * Bangun array parameter query string non-kosong untuk pagination & ekspor
	 *
	 * @param array $filters
	 * @return array
	 */
	private function _build_query_params($filters)
	{
		$params = array(
			'tgl_mulai'   => $filters['tgl_mulai'],
			'tgl_selesai' => $filters['tgl_selesai'],
		);
		if ($filters['guru_id'] > 0)
		{
			$params['guru_id'] = $filters['guru_id'];
		}
		if ($filters['kelas_id'] > 0)
		{
			$params['kelas_id'] = $filters['kelas_id'];
		}
		if ($filters['mapel_id'] > 0)
		{
			$params['mapel_id'] = $filters['mapel_id'];
		}
		return $params;
	}

	/**
	 * Parse daftar jadwal_ids dari string CSV (misal "10,11,12")
	 *
	 * @param string $csv
	 * @return array
	 */
	private function _parse_jadwal_ids($csv)
	{
		$parts = explode(',', (string)$csv);
		$ids   = array();
		foreach ($parts as $p)
		{
			$v = (int)trim($p);
			if ($v > 0)
			{
				$ids[] = $v;
			}
		}
		return array_values(array_unique($ids));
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
	 * Halaman utama Rekap Jurnal KBM
	 */
	public function index()
	{
		$filters = $this->_resolve_filters();
		$rekap   = $this->jurnal_model->get_rekap_jurnal_sesi($filters);

		$all_sessions = $rekap['sessions'];
		$total_rows   = count($all_sessions);
		$per_page     = 20;
		$page         = max(1, (int)$this->input->get('page', TRUE));
		$total_pages  = max(1, (int)ceil($total_rows / $per_page));
		if ($page > $total_pages)
		{
			$page = $total_pages;
		}
		$offset         = ($page - 1) * $per_page;
		$paged_sessions = array_slice($all_sessions, $offset, $per_page);

		$query_params = $this->_build_query_params($filters);
		$qs           = http_build_query($query_params);

		$data = array(
			'title'         => 'Rekap Jurnal KBM',
			'active_url'    => 'admin/rekap-jurnal',
			'filters'       => $filters,
			'query_params'  => $query_params,
			'return_query'  => $qs,
			'cetak_url'     => site_url('admin/rekap-jurnal/cetak?' . $qs),
			'excel_url'     => site_url('admin/rekap-jurnal/excel?' . $qs),
			'sessions'      => $paged_sessions,
			'summary'       => $rekap['summary'],
			'guru_options'  => $this->guru_model->get_guru_pengajar(FALSE),
			'kelas_options' => $this->kelas_model->get_all(0),
			'mapel_options' => $this->mapel_model->get_all(),
			'page'          => $page,
			'per_page'      => $per_page,
			'total_rows'    => $total_rows,
			'total_pages'   => $total_pages,
		);

		return $this->render('admin/rekap_jurnal/index', $data);
	}

	/**
	 * Endpoint JSON untuk modal detail sesi (rincian per jam + nama siswa per status)
	 */
	public function detail()
	{
		$this->output->set_content_type('application/json');

		$tanggal    = trim((string)$this->input->get('tanggal', TRUE));
		$jadwal_csv = trim((string)$this->input->get('jadwal_ids', TRUE));
		$jadwal_ids = $this->_parse_jadwal_ids($jadwal_csv);

		if ( ! $this->_is_valid_date($tanggal) || empty($jadwal_ids))
		{
			$this->output->set_output(json_encode(array(
				'success' => FALSE,
				'message' => 'Parameter sesi jurnal tidak valid.',
			)));
			return;
		}

		$detail = $this->jurnal_model->get_rekap_jurnal_detail_sesi($tanggal, $jadwal_ids);
		if ( ! $detail)
		{
			$this->output->set_output(json_encode(array(
				'success' => FALSE,
				'message' => 'Data detail sesi jurnal tidak ditemukan.',
			)));
			return;
		}

		// Susun daftar siswa terdaftar jika seluruh jam dalam sesi belum memiliki jurnal_siswa
		$siswa_terdaftar = array();
		if ($detail['counts']['total'] === 0 && ! empty($detail['siswa_kelas']))
		{
			foreach ($detail['siswa_kelas'] as $sw)
			{
				$siswa_terdaftar[] = array(
					'siswa_id' => (int)$sw->siswa_id,
					'nama'     => $sw->siswa_nama,
					'nis'      => $sw->nis,
				);
			}
		}

		$slots_out = array();
		foreach ($detail['slots'] as $sl)
		{
			$slots_out[] = array(
				'jadwal_id'         => (int)$sl->jadwal_id,
				'jurnal_id'         => (int)$sl->jurnal_id,
				'jam_ke'            => (int)$sl->jam_ke,
				'is_filled'         => (bool)$sl->is_filled,
				'status_label'      => $sl->is_filled ? 'Terisi' : (($tanggal < date('Y-m-d')) ? 'Jurnal kosong' : 'Belum diisi'),
				'guru_nama'         => $sl->guru_nama,
				'guru_asli_nama'    => $sl->guru_asli_nama,
				'is_pengganti'      => (bool)$sl->is_pengganti,
				'materi'            => $sl->materi,
				'catatan'           => $sl->catatan,
				'diubah_oleh_admin' => (bool)$sl->diubah_oleh_admin,
				'dibuat_pada'       => $sl->dibuat_pada ? date('d/m/Y H:i', strtotime($sl->dibuat_pada)) : NULL,
				'diubah_pada'       => $sl->diubah_pada ? date('d/m/Y H:i', strtotime($sl->diubah_pada)) : NULL,
			);
		}

		$this->output->set_output(json_encode(array(
			'success' => TRUE,
			'data'    => array(
				'tanggal'              => $detail['tanggal'],
				'tanggal_indo'         => $detail['tanggal_indo'],
				'jam_label'            => $detail['jam_label'],
				'kelas_nama'           => $detail['kelas_nama'],
				'mapel_nama'           => $detail['mapel_nama'],
				'mapel_kode'           => $detail['mapel_kode'],
				'guru_nama'            => $detail['guru_nama'],
				'is_pengganti'         => (bool)$detail['is_pengganti'],
				'guru_asli_nama'       => $detail['guru_asli_nama'],
				'keterangan_pengganti' => $detail['keterangan_pengganti'],
				'status_sesi'          => $detail['status_sesi'],
				'status_sesi_label'    => $detail['status_sesi_label'],
				'diubah_oleh_admin'    => (bool)$detail['diubah_oleh_admin'],
				'materi'               => $detail['materi'],
				'catatan'              => $detail['catatan'],
				'jadwal_ids_csv'       => $detail['jadwal_ids_csv'],
				'counts'               => $detail['counts'],
				'slots'                => $slots_out,
				'siswa_grouped'        => $detail['siswa_grouped'],
				'siswa_terdaftar'      => $siswa_terdaftar,
			),
		)));
	}

	/**
	 * Halaman Form Koreksi Jurnal KBM oleh Admin
	 */
	public function koreksi()
	{
		$tanggal      = trim((string)$this->input->get('tanggal', TRUE));
		$jadwal_csv   = trim((string)$this->input->get('jadwal_ids', TRUE));
		$return_query = trim((string)$this->input->get('return_query', TRUE));
		$jadwal_ids   = $this->_parse_jadwal_ids($jadwal_csv);
		$today        = date('Y-m-d');

		if ( ! $this->_is_valid_date($tanggal) || empty($jadwal_ids))
		{
			$this->session->set_flashdata('error_msg', 'Parameter sesi untuk koreksi jurnal tidak valid.');
			redirect('admin/rekap-jurnal' . ($return_query !== '' ? '?' . $return_query : ''));
		}

		if ($tanggal > $today)
		{
			$this->session->set_flashdata('error_msg', 'Koreksi jurnal hanya berlaku untuk tanggal hari ini atau tanggal lampau.');
			redirect('admin/rekap-jurnal' . ($return_query !== '' ? '?' . $return_query : ''));
		}

		$detail = $this->jurnal_model->get_rekap_jurnal_detail_sesi($tanggal, $jadwal_ids);
		if ( ! $detail)
		{
			$this->session->set_flashdata('error_msg', 'Data sesi jurnal tidak ditemukan.');
			redirect('admin/rekap-jurnal' . ($return_query !== '' ? '?' . $return_query : ''));
		}

		$data = array(
			'title'        => 'Koreksi Jurnal KBM',
			'active_url'   => 'admin/rekap-jurnal',
			'detail'       => $detail,
			'return_query' => $return_query,
			'back_url'     => site_url('admin/rekap-jurnal' . ($return_query !== '' ? '?' . $return_query : '')),
		);

		return $this->render('admin/rekap_jurnal/koreksi', $data);
	}

	/**
	 * Proses POST simpan koreksi jurnal oleh Admin & catat ke Activity_log
	 */
	public function simpan_koreksi()
	{
		if (strtoupper($this->input->method()) !== 'POST')
		{
			redirect('admin/rekap-jurnal');
		}

		$tanggal        = trim((string)$this->input->post('tanggal', TRUE));
		$jadwal_csv     = trim((string)$this->input->post('jadwal_ids', TRUE));
		$materi         = trim((string)$this->input->post('materi', TRUE));
		$catatan        = trim((string)$this->input->post('catatan', TRUE));
		$alasan_koreksi = trim((string)$this->input->post('alasan_koreksi', TRUE));
		$return_query   = trim((string)$this->input->post('return_query', TRUE));
		$siswa_post     = $this->input->post('siswa', TRUE);
		$jadwal_ids     = $this->_parse_jadwal_ids($jadwal_csv);
		$today          = date('Y-m-d');

		$redirect_back = 'admin/rekap-jurnal' . ($return_query !== '' ? '?' . $return_query : '');
		$koreksi_qs    = http_build_query(array(
			'tanggal'      => $tanggal,
			'jadwal_ids'   => $jadwal_csv,
			'return_query' => $return_query,
		));

		if ( ! $this->_is_valid_date($tanggal) || empty($jadwal_ids) || $tanggal > $today)
		{
			$this->session->set_flashdata('error_msg', 'Data sesi koreksi jurnal tidak valid.');
			redirect($redirect_back);
		}

		if ($materi === '')
		{
			$this->session->set_flashdata('error_msg', 'Materi pembelajaran wajib diisi.');
			redirect('admin/rekap-jurnal/koreksi?' . $koreksi_qs);
		}

		if ($alasan_koreksi === '')
		{
			$this->session->set_flashdata('error_msg', 'Keterangan / alasan koreksi wajib diisi untuk pencatatan riwayat aktivitas.');
			redirect('admin/rekap-jurnal/koreksi?' . $koreksi_qs);
		}

		$detail_before = $this->jurnal_model->get_rekap_jurnal_detail_sesi($tanggal, $jadwal_ids);
		if ( ! $detail_before)
		{
			$this->session->set_flashdata('error_msg', 'Data sesi jurnal tidak ditemukan.');
			redirect($redirect_back);
		}

		// Susun daftar kehadiran siswa terotorisasi berdasarkan registrasi kelas pada tanggal tersebut
		$siswa_records = array();
		$cnt_after     = array('H' => 0, 'S' => 0, 'I' => 0, 'A' => 0);
		$seen_ids      = array();

		if ( ! empty($detail_before['siswa_kelas']))
		{
			foreach ($detail_before['siswa_kelas'] as $sw)
			{
				$sid = (int)$sw->siswa_id;
				$seen_ids[$sid] = TRUE;
				$st  = isset($siswa_post[$sid]['status']) ? strtoupper(trim((string)$siswa_post[$sid]['status'])) : 'H';
				if ( ! in_array($st, array('H', 'S', 'I', 'A'), TRUE))
				{
					$st = 'H';
				}
				$ket = isset($siswa_post[$sid]['keterangan']) ? trim((string)$siswa_post[$sid]['keterangan']) : '';

				$cnt_after[$st]++;
				$siswa_records[] = array(
					'siswa_id'   => $sid,
					'status'     => $st,
					'keterangan' => ($st === 'H') ? '' : $ket,
				);
			}
		}

		// Pastikan siswa historis yang sudah tercatat di jurnal sebelumnya tidak hilang jika ada mutasi batas
		if ( ! empty($detail_before['saved_status']))
		{
			foreach ($detail_before['saved_status'] as $old_sid => $old_st)
			{
				$old_sid = (int)$old_sid;
				if ( ! isset($seen_ids[$old_sid]))
				{
					$st = isset($siswa_post[$old_sid]['status']) ? strtoupper(trim((string)$siswa_post[$old_sid]['status'])) : $old_st;
					if ( ! in_array($st, array('H', 'S', 'I', 'A'), TRUE))
					{
						$st = 'H';
					}
					$ket = isset($siswa_post[$old_sid]['keterangan']) ? trim((string)$siswa_post[$old_sid]['keterangan']) : (isset($detail_before['saved_ket'][$old_sid]) ? $detail_before['saved_ket'][$old_sid] : '');

					$cnt_after[$st]++;
					$siswa_records[] = array(
						'siswa_id'   => $old_sid,
						'status'     => $st,
						'keterangan' => ($st === 'H') ? '' : $ket,
					);
				}
			}
		}

		$result = $this->jurnal_model->simpan_koreksi_admin(
			$tanggal,
			$detail_before['slots'],
			$materi,
			$catatan,
			$siswa_records
		);

		if ( ! $result['success'])
		{
			$this->session->set_flashdata('error_msg', 'Gagal menyimpan koreksi jurnal. Silakan coba lagi.');
			redirect('admin/rekap-jurnal/koreksi?' . $koreksi_qs);
		}

		// Susun keterangan log sebelum & sesudah yang informatif
		$before_materi_short = mb_strlen((string)$detail_before['materi']) > 60
			? mb_substr((string)$detail_before['materi'], 0, 57) . '...'
			: (string)$detail_before['materi'];
		$after_materi_short  = mb_strlen($materi) > 60
			? mb_substr($materi, 0, 57) . '...'
			: $materi;

		if ($detail_before['jumlah_terisi'] === 0)
		{
			$before_desc = 'Jurnal kosong (0/' . (int)$detail_before['jumlah_jam'] . ' jam)';
		}
		else
		{
			$c_b = $detail_before['counts'];
			$before_desc = "Status {$detail_before['status_sesi_label']}, Materi: \"{$before_materi_short}\", Siswa H:{$c_b['H']} S:{$c_b['S']} I:{$c_b['I']} A:{$c_b['A']}";
		}

		$after_desc = "Terisi penuh (" . (int)$detail_before['jumlah_jam'] . " jam), Materi: \"{$after_materi_short}\", Siswa H:{$cnt_after['H']} S:{$cnt_after['S']} I:{$cnt_after['I']} A:{$cnt_after['A']}";

		$ket_log = "Koreksi jurnal {$detail_before['tanggal_indo']} ({$detail_before['jam_label']} - {$detail_before['mapel_nama']} {$detail_before['kelas_nama']}, Guru: {$detail_before['guru_nama']}). Sebelum: {$before_desc} | Sesudah: {$after_desc} | Alasan: {$alasan_koreksi}";

		$this->activity_log->log('koreksi_jurnal', 'jurnal', $ket_log, (int)$result['primary_jurnal_id']);

		$this->session->set_flashdata('success_msg', "Koreksi jurnal {$detail_before['jam_label']} {$detail_before['mapel_nama']} ({$detail_before['kelas_nama']}) pada {$detail_before['tanggal_indo']} berhasil disimpan.");
		redirect($redirect_back);
	}

	/**
	 * Halaman cetak siap print Rekap Jurnal KBM
	 */
	public function cetak()
	{
		$filters  = $this->_resolve_filters();
		$rekap    = $this->jurnal_model->get_rekap_jurnal_sesi($filters);
		$settings = $this->pengaturan_model->get_all();

		$filter_labels = array();
		if ($filters['guru_id'] > 0)
		{
			$g = $this->guru_model->get_by_id($filters['guru_id']);
			if ($g) $filter_labels[] = 'Guru: ' . $g->nama;
		}
		if ($filters['kelas_id'] > 0)
		{
			$k = $this->kelas_model->get_by_id($filters['kelas_id']);
			if ($k) $filter_labels[] = 'Kelas: ' . $k->nama;
		}
		if ($filters['mapel_id'] > 0)
		{
			$m = $this->mapel_model->get_by_id($filters['mapel_id']);
			if ($m) $filter_labels[] = 'Mapel: ' . $m->nama;
		}

		$data = array(
			'filters'             => $filters,
			'filter_labels'       => $filter_labels,
			'sessions'            => $rekap['sessions'],
			'summary'             => $rekap['summary'],
			'institution'         => ! empty($settings['nama_lembaga']) ? $settings['nama_lembaga'] : 'MTs Nahdlatul Ulama',
			'institution_address' => ! empty($settings['alamat']) ? $settings['alamat'] : '',
			'institution_logo'    => ! empty($settings['logo']) ? $settings['logo'] : '',
			'kepala_sekolah'      => ! empty($settings['nama_kepala_sekolah']) ? $settings['nama_kepala_sekolah'] : '',
			'dicetak_pada'        => tanggal_indonesia(date('Y-m-d'), TRUE) . ' ' . date('H:i') . ' WIB',
		);

		$this->load->view('admin/rekap_jurnal/cetak', $data);
	}

	/**
	 * Unduh Excel (CSV UTF-8 BOM) Rekap Jurnal KBM
	 */
	public function excel()
	{
		$filters = $this->_resolve_filters();
		$rekap   = $this->jurnal_model->get_rekap_jurnal_sesi($filters);

		$filename = 'rekap-jurnal-kbm-' . $filters['tgl_mulai'] . '-sd-' . $filters['tgl_selesai'] . '.csv';

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$out = fopen('php://output', 'w');
		fwrite($out, "\xEF\xBB\xBF");

		fputcsv($out, array('Rekap Jurnal Kegiatan Belajar Mengajar (KBM)'));
		fputcsv($out, array('Periode: ' . tanggal_indonesia($filters['tgl_mulai'], FALSE) . ' s.d. ' . tanggal_indonesia($filters['tgl_selesai'], FALSE)));
		fputcsv($out, array());
		fputcsv($out, array(
			'No',
			'Tanggal',
			'Jam',
			'Kelas',
			'Mata Pelajaran',
			'Guru',
			'Status',
			'Materi Pembelajaran',
			'H',
			'S',
			'I',
			'A',
			'Keterangan Pengganti',
			'Koreksi Admin',
		));

		$no = 1;
		foreach ($rekap['sessions'] as $sesi)
		{
			$ket_pengganti = '';
			if ( ! empty($sesi->is_pengganti))
			{
				$ket_pengganti = 'Menggantikan ' . ($sesi->guru_asli_nama ? $sesi->guru_asli_nama : 'Guru Asli');
				if ( ! empty($sesi->keterangan_pengganti))
				{
					$ket_pengganti .= ' (' . $sesi->keterangan_pengganti . ')';
				}
			}

			$materi_str = ($sesi->jumlah_terisi > 0) ? (string)$sesi->materi : '';

			fputcsv($out, array(
				$no++,
				$this->_csv_cell(tanggal_indonesia($sesi->tanggal, TRUE)),
				$this->_csv_cell($sesi->jam_label),
				$this->_csv_cell($sesi->kelas_nama),
				$this->_csv_cell($sesi->mapel_nama),
				$this->_csv_cell($sesi->guru_nama),
				$this->_csv_cell($sesi->rekap_status_label),
				$this->_csv_cell($materi_str),
				(int)$sesi->total_h,
				(int)$sesi->total_s,
				(int)$sesi->total_i,
				(int)$sesi->total_a,
				$this->_csv_cell($ket_pengganti),
				! empty($sesi->diubah_oleh_admin) ? 'Ya' : 'Tidak',
			));
		}

		fclose($out);
	}
}

