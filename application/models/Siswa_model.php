<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Siswa_model
 *
 * Model untuk mengelola data induk siswa (tabel siswa), riwayat kelas (kelas_siswa),
 * serta proteksi integritas data riwayat jurnal (jurnal_siswa).
 */
#[\AllowDynamicProperties]
class Siswa_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Terapkan filter query pencarian, tahun pelajaran, dan kelas
	 *
	 * @param string $search Satu pencarian (nama atau NIS)
	 * @param int $tp_id Filter tahun pelajaran
	 * @param int $kelas_id Filter kelas
	 */
	private function _apply_filters($search = '', $tp_id = 0, $kelas_id = 0)
	{
		if ( ! empty($search))
		{
			$this->db->group_start();
			$this->db->like('s.nama', $search);
			$this->db->or_like('s.nis', $search);
			$this->db->group_end();
		}

		if ($kelas_id > 0)
		{
			$this->db->where("EXISTS (
				SELECT 1 FROM kelas_siswa ks_flt
				WHERE ks_flt.siswa_id = s.id
				  AND ks_flt.kelas_id = " . (int)$kelas_id . "
				  AND ks_flt.status = 'aktif'
				  AND (ks_flt.tgl_keluar IS NULL OR ks_flt.tgl_keluar >= CURDATE())
			)", NULL, FALSE);
		}
		elseif ($tp_id > 0)
		{
			$this->db->where("EXISTS (
				SELECT 1 FROM kelas_siswa ks_tp
				JOIN kelas k_tp ON k_tp.id = ks_tp.kelas_id
				WHERE ks_tp.siswa_id = s.id
				  AND k_tp.tahun_pelajaran_id = " . (int)$tp_id . "
				  AND ks_tp.status = 'aktif'
				  AND (ks_tp.tgl_keluar IS NULL OR ks_tp.tgl_keluar >= CURDATE())
			)", NULL, FALSE);
		}
	}

	/**
	 * Ambil daftar siswa dengan pagination, pencarian, dan filter kelas/TP
	 *
	 * @param int $limit
	 * @param int $offset
	 * @param string $search
	 * @param int $tp_id
	 * @param int $kelas_id
	 * @return array
	 */
	public function get_paginated($limit = 10, $offset = 0, $search = '', $tp_id = 0, $kelas_id = 0)
	{
		$this->db->select("
			s.*,
			(SELECT k.nama
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS kelas_nama,
			(SELECT k.id
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS kelas_id,
			(SELECT tp.nama
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 JOIN tahun_pelajaran tp ON tp.id = k.tahun_pelajaran_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS tahun_pelajaran_nama
		", FALSE);

		$this->db->from('siswa s');
		$this->_apply_filters($search, $tp_id, $kelas_id);

		$this->db->order_by('s.nama', 'ASC');
		$this->db->limit((int)$limit, (int)$offset);

		return $this->db->get()->result();
	}

	/**
	 * Hitung total baris siswa berdasarkan filter pencarian, TP, dan kelas
	 *
	 * @param string $search
	 * @param int $tp_id
	 * @param int $kelas_id
	 * @return int
	 */
	public function count_all($search = '', $tp_id = 0, $kelas_id = 0)
	{
		$this->db->from('siswa s');
		$this->_apply_filters($search, $tp_id, $kelas_id);
		return $this->db->count_all_results();
	}

	/**
	 * Ambil data siswa lengkap berdasarkan ID beserta informasi kelas saat ini
	 *
	 * @param int $id
	 * @return object|null
	 */
	public function get_by_id($id)
	{
		$this->db->select("
			s.*,
			(SELECT k.nama
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS kelas_nama,
			(SELECT k.id
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS kelas_id,
			(SELECT tp.nama
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 JOIN tahun_pelajaran tp ON tp.id = k.tahun_pelajaran_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS tahun_pelajaran_nama
		", FALSE);

		$this->db->from('siswa s');
		$this->db->where('s.id', (int)$id);
		return $this->db->get()->row();
	}

	/**
	 * Ambil data siswa berdasarkan NIS (untuk validasi unik)
	 *
	 * @param string $nis
	 * @return object|null
	 */
	public function get_by_nis($nis)
	{
		return $this->db->get_where('siswa', array('nis' => trim($nis)))->row();
	}

	/**
	 * Cek apakah NIS unik (tidak dipakai oleh siswa lain)
	 *
	 * @param string $nis
	 * @param int $exclude_id ID siswa yang dikecualikan (saat edit)
	 * @return bool
	 */
	public function is_nis_unique($nis, $exclude_id = 0)
	{
		$this->db->where('nis', trim($nis));
		if ($exclude_id > 0)
		{
			$this->db->where('id !=', (int)$exclude_id);
		}
		return ($this->db->count_all_results('siswa') === 0);
	}

	/**
	 * Ambil riwayat rombongan belajar seorang siswa
	 *
	 * @param int $siswa_id
	 * @return array
	 */
	public function get_riwayat_kelas($siswa_id)
	{
		$this->db->select('ks.*, k.nama as kelas_nama, k.tingkat, tp.nama as tahun_pelajaran_nama');
		$this->db->from('kelas_siswa ks');
		$this->db->join('kelas k', 'k.id = ks.kelas_id');
		$this->db->join('tahun_pelajaran tp', 'tp.id = k.tahun_pelajaran_id');
		$this->db->where('ks.siswa_id', (int)$siswa_id);
		$this->db->order_by('ks.tgl_masuk', 'DESC');
		$this->db->order_by('ks.id', 'DESC');
		return $this->db->get()->result();
	}

	/**
	 * Tambah data siswa baru (otomatis menghasilkan qr_id UUID v4 jika belum diisi)
	 *
	 * @param array $data
	 * @return int ID siswa baru
	 */
	public function insert($data)
	{
		if (empty($data['qr_id']))
		{
			if (function_exists('generate_uuid_v4'))
			{
				$data['qr_id'] = generate_uuid_v4();
			}
			else
			{
				$uuid_bytes = random_bytes(16);
				$uuid_bytes[6] = chr(ord($uuid_bytes[6]) & 0x0f | 0x40);
				$uuid_bytes[8] = chr(ord($uuid_bytes[8]) & 0x3f | 0x80);
				$data['qr_id'] = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($uuid_bytes), 4));
			}
		}

		if ( ! isset($data['dibuat_pada']))
		{
			$data['dibuat_pada'] = date('Y-m-d H:i:s');
		}

		$this->db->insert('siswa', $data);
		return $this->db->insert_id();
	}

	/**
	 * Ambil daftar siswa aktif untuk pembuatan kode QR kolektif (ZIP)
	 * Mengikuti filter kelas dan tahun pelajaran yang aktif.
	 * Jika tanpa filter, ambil seluruh siswa dengan status = 'aktif'.
	 *
	 * @param int $tp_id
	 * @param int $kelas_id
	 * @return array
	 */
	public function get_active_students_for_qr($tp_id = 0, $kelas_id = 0)
	{
		$this->db->select("
			s.id,
			s.nama,
			s.nis,
			s.nisn,
			s.qr_id,
			s.status,
			(SELECT k.nama
			 FROM kelas_siswa ks
			 JOIN kelas k ON k.id = ks.kelas_id
			 WHERE ks.siswa_id = s.id
			   AND ks.status = 'aktif'
			   AND (ks.tgl_keluar IS NULL OR ks.tgl_keluar >= CURDATE())
			 ORDER BY ks.id DESC LIMIT 1) AS kelas_nama
		", FALSE);

		$this->db->from('siswa s');
		$this->db->where('s.status', 'aktif');

		if ($kelas_id > 0)
		{
			$this->db->where("EXISTS (
				SELECT 1 FROM kelas_siswa ks_flt
				WHERE ks_flt.siswa_id = s.id
				  AND ks_flt.kelas_id = " . (int)$kelas_id . "
				  AND ks_flt.status = 'aktif'
				  AND (ks_flt.tgl_keluar IS NULL OR ks_flt.tgl_keluar >= CURDATE())
			)", NULL, FALSE);
		}
		elseif ($tp_id > 0)
		{
			$this->db->where("EXISTS (
				SELECT 1 FROM kelas_siswa ks_tp
				JOIN kelas k_tp ON k_tp.id = ks_tp.kelas_id
				WHERE ks_tp.siswa_id = s.id
				  AND k_tp.tahun_pelajaran_id = " . (int)$tp_id . "
				  AND ks_tp.status = 'aktif'
				  AND (ks_tp.tgl_keluar IS NULL OR ks_tp.tgl_keluar >= CURDATE())
			)", NULL, FALSE);
		}

		$this->db->order_by('s.nama', 'ASC');
		return $this->db->get()->result();
	}

	/**
	 * Perbarui data siswa
	 *
	 * @param int $id
	 * @param array $data
	 * @return bool
	 */
	public function update($id, $data)
	{
		$data['diubah_pada'] = date('Y-m-d H:i:s');
		$this->db->where('id', (int)$id);
		return $this->db->update('siswa', $data);
	}

	/**
	 * Hapus data siswa
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete($id)
	{
		$this->db->where('id', (int)$id);
		return $this->db->delete('siswa');
	}

	/**
	 * Periksa apakah siswa dapat dihapus
	 * Aturan: "NIS unik. Siswa yang sudah punya riwayat kelas atau jurnal tidak bisa dihapus, hanya diubah statusnya."
	 *
	 * @param int $id
	 * @return array ['can_delete' => bool, 'reason' => string]
	 */
	public function can_delete($id)
	{
		$siswa = $this->get_by_id($id);
		if ( ! $siswa)
		{
			return array('can_delete' => FALSE, 'reason' => 'Data siswa tidak ditemukan.');
		}

		// 1. Periksa riwayat kelas siswa (kelas_siswa)
		$count_kelas = $this->db->where('siswa_id', (int)$id)->count_all_results('kelas_siswa');
		if ($count_kelas > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Siswa '{$siswa->nama}' (NIS: {$siswa->nis}) tidak dapat dihapus karena sudah memiliki {$count_kelas} riwayat kelas/rombongan belajar. Anda hanya dapat mengubah status siswa menjadi 'lulus' atau 'keluar'.",
			);
		}

		// 2. Periksa riwayat absensi jurnal siswa (jurnal_siswa)
		$count_jurnal = $this->db->where('siswa_id', (int)$id)->count_all_results('jurnal_siswa');
		if ($count_jurnal > 0)
		{
			return array(
				'can_delete' => FALSE,
				'reason'     => "Siswa '{$siswa->nama}' (NIS: {$siswa->nis}) tidak dapat dihapus karena tercatat dalam {$count_jurnal} data kehadiran jurnal KBM. Anda hanya dapat mengubah status siswa menjadi 'lulus' atau 'keluar'.",
			);
		}

		return array('can_delete' => TRUE, 'reason' => '');
	}
}

