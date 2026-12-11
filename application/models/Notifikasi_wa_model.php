<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notifikasi_wa_model
 *
 * Model untuk mengelola antrean dan riwayat pengiriman notifikasi WhatsApp
 * pada tabel notifikasi_wa.
 */
#[\AllowDynamicProperties]
class Notifikasi_wa_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil detail absensi siswa beserta data siswa (nomor HP orang tua) dan kelasnya.
	 *
	 * @param int $absensi_siswa_id
	 * @return object|null
	 */
	public function get_absensi_detail_for_notif($absensi_siswa_id)
	{
		$this->db->select('a.id, a.siswa_id, a.kelas_id, a.tanggal, a.jam_datang, a.jam_pulang, a.status, s.nama AS siswa_nama, s.no_hp_ibu, s.no_hp_bapak, k.nama AS kelas_nama');
		$this->db->from('absensi_siswa a');
		$this->db->join('siswa s', 's.id = a.siswa_id');
		$this->db->join('kelas k', 'k.id = a.kelas_id');
		$this->db->where('a.id', (int)$absensi_siswa_id);
		return $this->db->get()->row();
	}

	/**
	 * Periksa apakah antrean untuk absensi_siswa_id dan jenis tertentu sudah ada.
	 *
	 * @param int $absensi_siswa_id
	 * @param string $jenis 'datang' | 'pulang'
	 * @return bool
	 */
	public function exists_by_absensi_jenis($absensi_siswa_id, $jenis)
	{
		$row = $this->db->select('id')
		                ->from('notifikasi_wa')
		                ->where('absensi_siswa_id', (int)$absensi_siswa_id)
		                ->where('jenis', $jenis)
		                ->limit(1)
		                ->get()
		                ->row();
		return (bool)$row;
	}

	/**
	 * Masukkan satu baris baru ke tabel notifikasi_wa (aman terhadap duplikat).
	 *
	 * @param array $data
	 * @return bool
	 */
	public function insert_antrean($data)
	{
		$prev_debug         = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		$ok                 = $this->db->insert('notifikasi_wa', $data);
		$this->db->db_debug = $prev_debug;
		return (bool)$ok;
	}

	/**
	 * Ambil maksimal N baris yang siap diproses:
	 * - berstatus 'menunggu'
	 * - atau berstatus 'gagal' sementara (percobaan < 3 dan coba_lagi_pada <= sekarang)
	 *
	 * @param int $limit
	 * @param string $now Format Y-m-d H:i:s
	 * @return array
	 */
	public function get_due_batch($limit = 3, $now = '')
	{
		if ($now === '')
		{
			$now = date('Y-m-d H:i:s');
		}

		$this->db->from('notifikasi_wa');
		$this->db->group_start();
		$this->db->where('status', 'menunggu');
		$this->db->or_group_start();
		$this->db->where('status', 'gagal');
		$this->db->where('percobaan <', 3);
		$this->db->where('coba_lagi_pada IS NOT NULL', NULL, FALSE);
		$this->db->where('coba_lagi_pada <=', $now);
		$this->db->group_end();
		$this->db->group_end();
		$this->db->order_by('dibuat_pada', 'ASC');
		$this->db->order_by('id', 'ASC');
		$this->db->limit((int)$limit);

		return $this->db->get()->result();
	}

	/**
	 * Tandai satu baris sedang diproses.
	 *
	 * @param int $id
	 * @param string $now
	 * @return bool
	 */
	public function mark_diproses($id, $now)
	{
		return $this->db->where('id', (int)$id)->update('notifikasi_wa', array(
			'status'      => 'diproses',
			'diubah_pada' => $now,
		));
	}

	/**
	 * Perbarui status menjadi terkirim.
	 *
	 * @param int $id
	 * @param string $now
	 * @param string|null $keterangan
	 * @return bool
	 */
	public function mark_terkirim($id, $now, $keterangan = NULL)
	{
		return $this->db->where('id', (int)$id)->update('notifikasi_wa', array(
			'status'         => 'terkirim',
			'dikirim_pada'   => $now,
			'coba_lagi_pada' => NULL,
			'keterangan'     => $keterangan ? substr((string)$keterangan, 0, 255) : NULL,
			'diubah_pada'    => $now,
		));
	}

	/**
	 * Perbarui status gagal sementara (percobaan naik, dijadwalkan ulang 2 menit ke depan).
	 *
	 * @param int $id
	 * @param int $percobaan
	 * @param string $coba_lagi_pada
	 * @param string $keterangan
	 * @param string $now
	 * @return bool
	 */
	public function mark_gagal_sementara($id, $percobaan, $coba_lagi_pada, $keterangan, $now)
	{
		return $this->db->where('id', (int)$id)->update('notifikasi_wa', array(
			'status'         => 'gagal',
			'percobaan'      => (int)$percobaan,
			'coba_lagi_pada' => $coba_lagi_pada,
			'keterangan'     => substr((string)$keterangan, 0, 255),
			'diubah_pada'    => $now,
		));
	}

	/**
	 * Perbarui status gagal tetap (tidak dicoba ulang otomatis).
	 *
	 * @param int $id
	 * @param int $percobaan
	 * @param string $keterangan
	 * @param string $now
	 * @return bool
	 */
	public function mark_gagal_tetap($id, $percobaan, $keterangan, $now)
	{
		return $this->db->where('id', (int)$id)->update('notifikasi_wa', array(
			'status'         => 'gagal',
			'percobaan'      => (int)$percobaan,
			'coba_lagi_pada' => NULL,
			'keterangan'     => substr((string)$keterangan, 0, 255),
			'diubah_pada'    => $now,
		));
	}

	/**
	 * Ambil daftar seluruh guru dan kepala sekolah yang aktif untuk penyusunan rekap grup WA.
	 *
	 * @return array
	 */
	public function get_active_guru_for_rekap()
	{
		return $this->db->select('id, nama, jabatan')
		                ->from('guru')
		                ->where('is_active', 1)
		                ->order_by('nama', 'ASC')
		                ->get()
		                ->result();
	}

	/**
	 * Ambil seluruh data absensi guru pada tanggal tertentu.
	 *
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return array
	 */
	public function get_absensi_guru_by_tanggal($tanggal)
	{
		return $this->db->select('guru_id, jam_datang, jam_pulang, status')
		                ->from('absensi_guru')
		                ->where('tanggal', $tanggal)
		                ->get()
		                ->result();
	}

	/**
	 * Periksa apakah antrean rekap untuk jenis dan tanggal_rekap tertentu sudah ada.
	 *
	 * @param string $jenis 'rekap_pagi' | 'rekap_sore'
	 * @param string $tanggal Format YYYY-MM-DD
	 * @return bool
	 */
	public function exists_rekap($jenis, $tanggal)
	{
		$row = $this->db->select('id')
		                ->from('notifikasi_wa')
		                ->where('jenis', $jenis)
		                ->where('tanggal_rekap', $tanggal)
		                ->limit(1)
		                ->get()
		                ->row();
		return (bool)$row;
	}

	/**
	 * Ambil satu data notifikasi beserta data siswa terbaru untuk Kirim ulang.
	 * Menggunakan LEFT JOIN agar baris rekap_guru (siswa_id NULL) tetap terbaca.
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id_with_siswa($id)
	{
		$this->db->select('nw.*, s.nama AS siswa_nama, s.no_hp_ibu, s.no_hp_bapak');
		$this->db->from('notifikasi_wa nw');
		$this->db->join('siswa s', 's.id = nw.siswa_id', 'left');
		$this->db->where('nw.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Reset antrean untuk kirim ulang manual.
	 *
	 * @param int $id
	 * @param string|null $tujuan
	 * @param string $status 'menunggu' | 'tanpa_nomor'
	 * @param string|null $keterangan
	 * @param string $now
	 * @return bool
	 */
	public function reset_for_resend($id, $tujuan, $status, $keterangan, $now)
	{
		return $this->db->where('id', (int)$id)->update('notifikasi_wa', array(
			'tujuan'         => $tujuan,
			'status'         => $status,
			'percobaan'      => 0,
			'coba_lagi_pada' => NULL,
			'keterangan'     => $keterangan ? substr((string)$keterangan, 0, 255) : NULL,
			'diubah_pada'    => $now,
		));
	}

	/**
	 * Terapkan kondisi filter untuk halaman Riwayat Notifikasi.
	 */
	private function _apply_riwayat_filters($tgl_mulai, $tgl_selesai, $status, $q)
	{
		if ($tgl_mulai !== '')
		{
			$this->db->where('nw.dibuat_pada >=', $tgl_mulai . ' 00:00:00');
		}
		if ($tgl_selesai !== '')
		{
			$this->db->where('nw.dibuat_pada <=', $tgl_selesai . ' 23:59:59');
		}
		if ($status !== '' && in_array($status, array('menunggu', 'diproses', 'terkirim', 'gagal', 'tanpa_nomor'), TRUE))
		{
			$this->db->where('nw.status', $status);
		}
		if ($q !== '')
		{
			$this->db->group_start();
			$this->db->like('s.nama', $q);
			$this->db->or_like('s.nis', $q);
			if (stripos('grup guru', $q) !== FALSE)
			{
				$this->db->or_where('nw.kategori', 'rekap_guru');
			}
			$this->db->group_end();
		}
	}

	/**
	 * Hitung total data Riwayat Notifikasi sesuai filter.
	 *
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @param string $status
	 * @param string $q
	 * @return int
	 */
	public function count_riwayat($tgl_mulai = '', $tgl_selesai = '', $status = '', $q = '')
	{
		$this->db->from('notifikasi_wa nw');
		$this->db->join('siswa s', 's.id = nw.siswa_id', 'left');
		$this->_apply_riwayat_filters($tgl_mulai, $tgl_selesai, $status, $q);
		return (int)$this->db->count_all_results();
	}

	/**
	 * Ambil daftar Riwayat Notifikasi berpaginasi.
	 *
	 * @param string $tgl_mulai
	 * @param string $tgl_selesai
	 * @param int $limit
	 * @param int $offset
	 * @param string $status
	 * @param string $q
	 * @return array
	 */
	public function get_riwayat_paginated($tgl_mulai, $tgl_selesai, $limit, $offset, $status = '', $q = '')
	{
		$this->db->select('nw.*, s.nama AS siswa_nama, s.nis AS siswa_nis, k.nama AS kelas_nama');
		$this->db->from('notifikasi_wa nw');
		$this->db->join('siswa s', 's.id = nw.siswa_id', 'left');
		$this->db->join('absensi_siswa a', 'a.id = nw.absensi_siswa_id', 'left');
		$this->db->join('kelas k', 'k.id = a.kelas_id', 'left');
		$this->_apply_riwayat_filters($tgl_mulai, $tgl_selesai, $status, $q);
		$this->db->order_by('nw.dibuat_pada', 'DESC');
		$this->db->order_by('nw.id', 'DESC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}
}
