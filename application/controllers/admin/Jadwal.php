<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Jadwal Pelajaran (Admin)
 *
 * Mengelola jadwal mengajar pada semester aktif.
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Pola daftar dengan dua filter (kelas & guru) dan satu pencarian
 * - Validasi pencegah bentrok sesuai aturan bisnis nomor 14:
 *   1. Guru tidak di dua kelas pada jam yang sama
 *   2. Kelas tidak punya dua guru pada jam yang sama
 * - Kepala sekolah tidak bisa dipilih sebagai guru pengajar
 * - Form tambah mendukung rentang jam (misal 3 sampai 4 membuat dua baris sekaligus)
 * - Semua aksi dicatat di Activity_log
 */
#[\AllowDynamicProperties]
class Jadwal extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();

		// Muat dependensi model dan helper
		$this->load->model('jadwal_model');
		$this->load->model('semester_model');
		$this->load->model('guru_model');
		$this->load->model('mapel_model');
		$this->load->model('kelas_model');
		$this->load->helper('tanggal');
		$this->load->helper('jadwal');
		$this->load->library('form_validation');
	}

	/**
	 * Halaman Utama: Daftar Jadwal Pelajaran Semester Aktif (Tampil per Sesi)
	 */
	public function index()
	{
		// 1. Ambil semester aktif saat ini
		$semester_aktif = $this->semester_model->get_active();

		$q            = trim($this->input->get('q', TRUE) ?? '');
		$kelas_filter = (int)$this->input->get('kelas', TRUE);
		$guru_filter  = (int)$this->input->get('guru', TRUE);
		$page         = max(1, (int)$this->input->get('page', TRUE));
		$limit        = 10;
		$offset       = ($page - 1) * $limit;

		$list_jadwal  = array();
		$total_rows   = 0;
		$total_pages  = 1;
		$all_kelas    = array();

		if ($semester_aktif)
		{
			// Ambil daftar kelas pada tahun pelajaran semester aktif
			$all_kelas   = $this->kelas_model->get_all_by_tp($semester_aktif->tahun_pelajaran_id);
			$all_rows    = $this->jadwal_model->get_all_filtered($semester_aktif->id, $q, $kelas_filter, $guru_filter);
			$all_sesi    = kelompokkan_sesi($all_rows, array('mode' => 'jadwal'));
			$total_rows  = count($all_sesi);
			$total_pages = max(1, (int)ceil($total_rows / $limit));
			if ($page > $total_pages)
			{
				$page   = $total_pages;
				$offset = ($page - 1) * $limit;
			}
			$list_jadwal = array_slice($all_sesi, $offset, $limit);
		}

		// 2. Data master untuk filter dan form modal
		// Kepala sekolah dikecualikan dari pilihan guru pengajar
		$all_guru  = $this->guru_model->get_guru_pengajar(TRUE);
		$all_mapel = $this->mapel_model->get_all();

		$this->data['title']          = 'Jadwal Pelajaran';
		$this->data['active_url']     = 'admin/jadwal';
		$this->data['semester_aktif'] = $semester_aktif;
		$this->data['list_jadwal']    = $list_jadwal;
		$this->data['all_guru']       = $all_guru;
		$this->data['all_mapel']      = $all_mapel;
		$this->data['all_kelas']      = $all_kelas;
		$this->data['q']              = $q;
		$this->data['kelas_filter']   = $kelas_filter;
		$this->data['guru_filter']    = $guru_filter;
		$this->data['page']           = $page;
		$this->data['limit']          = $limit;
		$this->data['total_rows']     = $total_rows;
		$this->data['total_pages']    = $total_pages;

		$this->render('admin/jadwal/index', $this->data);
	}

	/**
	 * Simpan Data Jadwal (Tambah Baru atau Ubah)
	 *
	 * Aturan:
	 * - Guru yang dipilih harus berjabatan 'guru' (bukan kepsek)
	 * - Jam ke- boleh rentang (jam_mulai s.d. jam_selesai membuat baris terpisah per jam)
	 * - Validasi bentrok (aturan bisnis 14): tolak jika salah satu saja bentrok
	 */
	public function simpan()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/jadwal');
			return;
		}

		$semester_aktif = $this->semester_model->get_active();
		if ( ! $semester_aktif)
		{
			$this->session->set_flashdata('error_msg', 'Tidak dapat menyimpan jadwal: Belum ada semester yang berstatus aktif.');
			redirect('admin/jadwal');
			return;
		}

		$id              = (int)$this->input->post('id', TRUE);
		$ids_raw         = trim((string)$this->input->post('ids', TRUE));
		$guru_id         = (int)$this->input->post('guru_id', TRUE);
		$mapel_id        = (int)$this->input->post('mapel_id', TRUE);
		$kelas_id        = (int)$this->input->post('kelas_id', TRUE);
		$hari            = (int)$this->input->post('hari', TRUE);
		$jam_mulai       = (int)$this->input->post('jam_mulai', TRUE);
		$jam_selesai_raw = $this->input->post('jam_selesai', TRUE);
		$jam_selesai     = ( ! empty($jam_selesai_raw) && (int)$jam_selesai_raw > 0) ? (int)$jam_selesai_raw : $jam_mulai;

		// Kumpulkan ID baris lama jika sedang mode ubah sesi
		$existing_ids = array();
		if ($ids_raw !== '')
		{
			foreach (explode(',', $ids_raw) as $part)
			{
				$val = (int)trim($part);
				if ($val > 0)
				{
					$existing_ids[] = $val;
				}
			}
		}
		if ($id > 0 && ! in_array($id, $existing_ids, TRUE))
		{
			array_unshift($existing_ids, $id);
		}
		$existing_ids = array_values(array_unique($existing_ids));
		$is_edit      = ! empty($existing_ids);
		$existing_rows = array();

		if ($is_edit)
		{
			$existing_rows = $this->jadwal_model->get_by_ids($existing_ids);
			if (count($existing_rows) !== count($existing_ids))
			{
				$this->session->set_flashdata('error_msg', 'Data sesi jadwal tidak ditemukan.');
				redirect('admin/jadwal');
				return;
			}
			foreach ($existing_rows as $er)
			{
				if ((int)$er->semester_id !== (int)$semester_aktif->id)
				{
					$this->session->set_flashdata('error_msg', 'Sesi jadwal tidak sesuai dengan semester aktif.');
					redirect('admin/jadwal');
					return;
				}
			}
		}

		// 1. Validasi Keberadaan Data Pokok
		$guru = $this->guru_model->get_by_id($guru_id);
		if ( ! $guru)
		{
			$this->session->set_flashdata('error_msg', 'Silakan pilih guru pengajar yang valid.');
			redirect('admin/jadwal');
			return;
		}

		// Aturan: "Kepala sekolah tidak bisa dipilih sebagai guru pengajar."
		if ($guru->jabatan === 'kepsek')
		{
			$this->session->set_flashdata('error_msg', 'Kepala sekolah tidak dapat dipilih sebagai guru pengajar dalam jadwal.');
			redirect('admin/jadwal');
			return;
		}

		$mapel = $this->mapel_model->get_by_id($mapel_id);
		if ( ! $mapel)
		{
			$this->session->set_flashdata('error_msg', 'Silakan pilih mata pelajaran yang valid.');
			redirect('admin/jadwal');
			return;
		}

		$kelas = $this->kelas_model->get_by_id($kelas_id);
		if ( ! $kelas)
		{
			$this->session->set_flashdata('error_msg', 'Silakan pilih kelas yang valid.');
			redirect('admin/jadwal');
			return;
		}

		if ($hari < 1 || $hari > 7)
		{
			$this->session->set_flashdata('error_msg', 'Hari yang dipilih tidak valid.');
			redirect('admin/jadwal');
			return;
		}

		if ($jam_mulai < 1)
		{
			$this->session->set_flashdata('error_msg', 'Jam Ke- harus berupa angka positif minimal 1.');
			redirect('admin/jadwal');
			return;
		}

		// Kedua mode (tambah dan ubah sesi) mendukung rentang jam
		if ($jam_selesai < $jam_mulai)
		{
			$this->session->set_flashdata('error_msg', 'Sampai Jam Ke- (' . $jam_selesai . ') tidak boleh lebih kecil dari Jam Ke- mulai (' . $jam_mulai . ').');
			redirect('admin/jadwal');
			return;
		}

		// Batasi rentang maksimal dalam satu sesi penginputan agar wajar
		if (($jam_selesai - $jam_mulai) > 10)
		{
			$this->session->set_flashdata('error_msg', 'Rentang jam pelajaran terlalu panjang (maksimal 10 jam sekali input).');
			redirect('admin/jadwal');
			return;
		}

		$jam_list    = range($jam_mulai, $jam_selesai);
		$nama_hari   = nama_hari($hari);
		$exclude_ids = $is_edit ? $existing_ids : 0;

		// 2. Validasi Bentrok Jadwal Sesuai Aturan Bisnis Nomor 14
		// "Validasi bentrok sesuai aturan bisnis nomor 14, dengan pesan yang menyebut guru atau kelas yang bentrok dan jamnya. Tolak penyimpanan jika ada satu saja yang bentrok."
		foreach ($jam_list as $jam)
		{
			// A. Cek apakah Guru sudah mengajar di kelas lain pada hari dan jam yang sama
			$bentrok_guru = $this->jadwal_model->check_bentrok_guru($semester_aktif->id, $guru_id, $hari, $jam, $exclude_ids);
			if ($bentrok_guru)
			{
				$pesan = "Bentrok Jadwal: Guru {$guru->nama} sudah memiliki jadwal mengajar di Kelas {$bentrok_guru->kelas_nama} ({$bentrok_guru->mapel_nama}) pada hari {$nama_hari} jam ke-{$jam}. Penyimpanan dibatalkan.";
				$this->session->set_flashdata('error_msg', $pesan);
				redirect('admin/jadwal');
				return;
			}

			// B. Cek apakah Kelas sudah diisi oleh guru lain pada hari dan jam yang sama
			$bentrok_kelas = $this->jadwal_model->check_bentrok_kelas($semester_aktif->id, $kelas_id, $hari, $jam, $exclude_ids);
			if ($bentrok_kelas)
			{
				$pesan = "Bentrok Jadwal: Kelas {$kelas->nama} sudah memiliki jadwal pelajaran {$bentrok_kelas->mapel_nama} bersama {$bentrok_kelas->guru_nama} pada hari {$nama_hari} jam ke-{$jam}. Penyimpanan dibatalkan.";
				$this->session->set_flashdata('error_msg', $pesan);
				redirect('admin/jadwal');
				return;
			}
		}

		// 3. Eksekusi Simpan ke Database
		$rentang_label = format_rentang_jam($jam_mulai, $jam_selesai);

		if ($is_edit)
		{
			// Mode Ubah Sesi: pasangkan jam yang sama dulu agar bebas bentrok indeks unik intra-sesi
			$matched_pairs = array();
			$used_old_ids  = array();
			$unmatched_new = array();

			foreach ($jam_list as $target_jam)
			{
				$found = NULL;
				foreach ($existing_rows as $er)
				{
					if ( ! in_array((int)$er->id, $used_old_ids, TRUE) && (int)$er->jam_ke === (int)$target_jam)
					{
						$found = $er;
						break;
					}
				}

				if ($found)
				{
					$matched_pairs[] = array('row' => $found, 'jam' => (int)$target_jam);
					$used_old_ids[]  = (int)$found->id;
				}
				else
				{
					$unmatched_new[] = (int)$target_jam;
				}
			}

			$unmatched_old = array();
			foreach ($existing_rows as $er)
			{
				if ( ! in_array((int)$er->id, $used_old_ids, TRUE))
				{
					$unmatched_old[] = $er;
				}
			}

			$reassigned_pairs = array();
			$to_insert_jams   = array();
			foreach ($unmatched_new as $new_jam)
			{
				if ( ! empty($unmatched_old))
				{
					$old_row            = array_shift($unmatched_old);
					$reassigned_pairs[] = array('row' => $old_row, 'jam' => $new_jam);
				}
				else
				{
					$to_insert_jams[] = $new_jam;
				}
			}

			$to_delete_rows = $unmatched_old;

			// Jika rentang dikurangi, pastikan jam berlebih boleh dihapus
			foreach ($to_delete_rows as $del_row)
			{
				$cek = $this->jadwal_model->can_delete((int)$del_row->id);
				if ( ! $cek['can_delete'])
				{
					$this->session->set_flashdata('error_msg', "Tidak dapat mengurangi Jam {$del_row->jam_ke} pada sesi ini: " . $cek['reason']);
					redirect('admin/jadwal');
					return;
				}
			}

			$this->db->trans_start();

			foreach ($to_delete_rows as $del_row)
			{
				$this->jadwal_model->delete((int)$del_row->id);
			}

			foreach ($reassigned_pairs as $pair)
			{
				$this->jadwal_model->update((int)$pair['row']->id, array(
					'guru_id'  => $guru_id,
					'mapel_id' => $mapel_id,
					'kelas_id' => $kelas_id,
					'hari'     => $hari,
					'jam_ke'   => $pair['jam'],
				));
			}

			foreach ($matched_pairs as $pair)
			{
				$this->jadwal_model->update((int)$pair['row']->id, array(
					'guru_id'  => $guru_id,
					'mapel_id' => $mapel_id,
					'kelas_id' => $kelas_id,
					'hari'     => $hari,
					'jam_ke'   => $pair['jam'],
				));
			}

			foreach ($to_insert_jams as $new_jam)
			{
				$this->jadwal_model->insert(array(
					'semester_id' => $semester_aktif->id,
					'guru_id'     => $guru_id,
					'mapel_id'    => $mapel_id,
					'kelas_id'    => $kelas_id,
					'hari'        => $hari,
					'jam_ke'      => $new_jam,
				));
			}

			$this->db->trans_complete();

			if ($this->db->trans_status() === FALSE)
			{
				$this->session->set_flashdata('error_msg', 'Gagal memperbarui sesi jadwal pelajaran. Silakan coba lagi.');
				redirect('admin/jadwal');
				return;
			}

			$primary_id = (int)$existing_ids[0];
			$ids_text   = implode(',', $existing_ids);
			$this->activity_log->log('ubah', 'jadwal', "Memperbarui sesi jadwal [{$ids_text}]: {$guru->nama} ({$mapel->nama}) di Kelas {$kelas->nama} hari {$nama_hari} {$rentang_label}", $primary_id);
			$this->session->set_flashdata('success_msg', "Jadwal pelajaran {$guru->nama} ({$mapel->nama}) di Kelas {$kelas->nama} hari {$nama_hari} {$rentang_label} berhasil diperbarui.");
		}
		else
		{
			// Mode Tambah (bisa single jam atau rentang jam berturut-turut)
			$inserted_count = 0;
			$last_new_id    = 0;

			$this->db->trans_start();
			foreach ($jam_list as $jam)
			{
				$data_insert = array(
					'semester_id' => $semester_aktif->id,
					'guru_id'     => $guru_id,
					'mapel_id'    => $mapel_id,
					'kelas_id'    => $kelas_id,
					'hari'        => $hari,
					'jam_ke'      => $jam,
				);
				$last_new_id = $this->jadwal_model->insert($data_insert);
				$inserted_count++;
			}
			$this->db->trans_complete();

			$this->activity_log->log('tambah', 'jadwal', "Menambahkan jadwal pelajaran ({$inserted_count} jam): {$guru->nama} ({$mapel->nama}) di Kelas {$kelas->nama} hari {$nama_hari} {$rentang_label}", $last_new_id);
			$this->session->set_flashdata('success_msg', "Jadwal {$guru->nama} ({$mapel->nama}) di Kelas {$kelas->nama} hari {$nama_hari} {$rentang_label} berhasil disimpan ({$inserted_count} jam pelajaran).");
		}

		redirect('admin/jadwal');
	}

	/**
	 * Endpoint JSON untuk Membaca Data Sesi Jadwal (Pre-fill Modal Ubah)
	 *
	 * @param int $id
	 */
	public function get_json($id)
	{
		$id      = (int)$id;
		$ids_raw = trim((string)$this->input->get('ids', TRUE));

		$ids = array();
		if ($ids_raw !== '')
		{
			foreach (explode(',', $ids_raw) as $part)
			{
				$val = (int)trim($part);
				if ($val > 0)
				{
					$ids[] = $val;
				}
			}
		}
		if ($id > 0 && ! in_array($id, $ids, TRUE))
		{
			array_unshift($ids, $id);
		}
		$ids = array_values(array_unique($ids));

		$rows = $this->jadwal_model->get_by_ids($ids);
		if (empty($rows))
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data jadwal tidak ditemukan.')));
			return;
		}

		$sesi_list = kelompokkan_sesi($rows, array('mode' => 'jadwal'));
		$sesi      = ! empty($sesi_list) ? $sesi_list[0] : NULL;
		if ( ! $sesi)
		{
			$this->output
				->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(array('success' => FALSE, 'message' => 'Data sesi jadwal tidak ditemukan.')));
			return;
		}

		$payload = array(
			'id'          => (int)$sesi->id,
			'ids_csv'     => $sesi->ids_csv,
			'guru_id'     => (int)$sesi->guru_id,
			'mapel_id'    => (int)$sesi->mapel_id,
			'kelas_id'    => (int)$sesi->kelas_id,
			'hari'        => (int)$sesi->hari,
			'jam_ke'      => (int)$sesi->jam_mulai,
			'jam_mulai'   => (int)$sesi->jam_mulai,
			'jam_selesai' => ($sesi->jumlah_jam > 1) ? (int)$sesi->jam_selesai : '',
			'jam_label'   => $sesi->jam_label,
		);

		$this->output
			->set_content_type('application/json')
			->set_output(json_encode(array('success' => TRUE, 'data' => $payload)));
	}

	/**
	 * Hapus Sesi Jadwal Pelajaran dengan Proteksi Integritas per Jam
	 *
	 * @param int $id
	 */
	public function hapus($id = 0)
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/jadwal');
			return;
		}

		$id      = (int)$id;
		$ids_raw = trim((string)$this->input->post('ids', TRUE));

		$ids = array();
		if ($ids_raw !== '')
		{
			foreach (explode(',', $ids_raw) as $part)
			{
				$val = (int)trim($part);
				if ($val > 0)
				{
					$ids[] = $val;
				}
			}
		}
		if ($id > 0 && ! in_array($id, $ids, TRUE))
		{
			array_unshift($ids, $id);
		}
		$ids = array_values(array_unique($ids));

		$rows = $this->jadwal_model->get_by_ids($ids);
		if (empty($rows) || count($rows) !== count($ids))
		{
			$this->session->set_flashdata('error_msg', 'Data jadwal tidak ditemukan.');
			redirect('admin/jadwal');
			return;
		}

		// Cek proteksi integritas untuk setiap jam dalam sesi sebelum menghapus satu pun
		foreach ($rows as $row)
		{
			$cek = $this->jadwal_model->can_delete((int)$row->id);
			if ( ! $cek['can_delete'])
			{
				$this->session->set_flashdata('error_msg', "Jam {$row->jam_ke}: " . $cek['reason']);
				redirect('admin/jadwal');
				return;
			}
		}

		$sesi_list  = kelompokkan_sesi($rows, array('mode' => 'jadwal'));
		$first_sesi = ! empty($sesi_list) ? $sesi_list[0] : NULL;
		$first_row  = $rows[0];
		$nama_hari  = nama_hari($first_row->hari);
		$jam_label  = $first_sesi ? $first_sesi->jam_label : format_rentang_jam($first_row->jam_ke);

		$this->db->trans_start();
		foreach ($rows as $row)
		{
			$this->jadwal_model->delete((int)$row->id);
		}
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE)
		{
			$this->session->set_flashdata('error_msg', 'Gagal menghapus jadwal pelajaran. Silakan coba lagi.');
			redirect('admin/jadwal');
			return;
		}

		$ids_text       = implode(',', $ids);
		$keterangan_log = "Menghapus sesi jadwal pelajaran [{$ids_text}]: {$first_row->guru_nama} ({$first_row->mapel_nama}) di Kelas {$first_row->kelas_nama} hari {$nama_hari} {$jam_label}";

		$this->activity_log->log('hapus', 'jadwal', $keterangan_log, $first_row->id);
		$this->session->set_flashdata('success_msg', "Jadwal {$jam_label} {$first_row->mapel_nama} Kelas {$first_row->kelas_nama}, {$nama_hari} berhasil dihapus.");

		redirect('admin/jadwal');
	}
}
