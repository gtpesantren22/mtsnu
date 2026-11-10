<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kode_harian_model
 *
 * Model untuk mengelola kode QR harian sekali pakai (tabel kode_harian).
 * Sesuai DATABASE.md dan ATURAN_INDUK.md:
 * - Menampilkan satu kode berstatus 'belum_dipakai' di layar sekolah.
 * - Kode adalah string acak 10 karakter huruf dan angka dari random_bytes.
 * - Begitu kode dipakai, QR langsung berganti ke QR baru.
 * - Perubahan status dilakukan secara atomik (UPDATE ... WHERE status = 'belum_dipakai').
 */
#[\AllowDynamicProperties]
class Kode_harian_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->_ensure_table();
	}

	/**
	 * Pastikan tabel kode_harian tersedia
	 */
	private function _ensure_table()
	{
		if ( ! $this->db->table_exists('kode_harian'))
		{
			$sql = "CREATE TABLE IF NOT EXISTS `kode_harian` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`tanggal` date NOT NULL,
				`kode` varchar(10) NOT NULL,
				`status` enum('belum_dipakai','sudah_dipakai') NOT NULL DEFAULT 'belum_dipakai',
				`dipakai_oleh` int(11) unsigned DEFAULT NULL,
				`jenis_absen` enum('datang','pulang') DEFAULT NULL,
				`dipakai_pada` datetime DEFAULT NULL,
				`dibuat_pada` datetime NOT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uk_kode_harian` (`kode`),
				KEY `idx_kode_tanggal_status` (`tanggal`,`status`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
			$this->db->query($sql);
		}
	}

	/**
	 * Buat string acak 10 karakter unik menggunakan random_bytes
	 *
	 * @return string
	 */
	public function generate_unique_code()
	{
		$chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
		$char_len = strlen($chars);

		do {
			$bytes = random_bytes(10);
			$code = '';
			for ($i = 0; $i < 10; $i++)
			{
				$code .= $chars[ord($bytes[$i]) % $char_len];
			}

			$count = $this->db->where('kode', $code)->count_all_results('kode_harian');
		} while ($count > 0);

		return $code;
	}

	/**
	 * Ambil kode aktif hari ini yang belum terpakai, atau buatkan kode baru jika belum ada
	 *
	 * @param string|null $tanggal Format YYYY-MM-DD (default hari ini)
	 * @return object Data row kode_harian
	 */
	public function get_or_create_active_code($tanggal = NULL)
	{
		if ($tanggal === NULL)
		{
			$tanggal = date('Y-m-d');
		}

		// Cari kode yang masih berstatus 'belum_dipakai' pada tanggal tersebut
		$active = $this->db->where('tanggal', $tanggal)
						   ->where('status', 'belum_dipakai')
						   ->order_by('id', 'DESC')
						   ->limit(1)
						   ->get('kode_harian')
						   ->row();

		if ($active)
		{
			return $active;
		}

		// Jika belum ada yang aktif, buat kode baru
		$kode_baru = $this->generate_unique_code();
		$now = date('Y-m-d H:i:s');

		$data = array(
			'tanggal'      => $tanggal,
			'kode'         => $kode_baru,
			'status'       => 'belum_dipakai',
			'dipakai_oleh' => NULL,
			'jenis_absen'  => NULL,
			'dipakai_pada' => NULL,
			'dibuat_pada'  => $now,
		);

		$this->db->insert('kode_harian', $data);
		$new_id = $this->db->insert_id();

		return $this->db->where('id', $new_id)->get('kode_harian')->row();
	}

	/**
	 * Ambil informasi kode yang terakhir kali dipakai pada tanggal ini
	 *
	 * @param string|null $tanggal Format YYYY-MM-DD
	 * @return object|null
	 */
	public function get_last_used($tanggal = NULL)
	{
		if ($tanggal === NULL)
		{
			$tanggal = date('Y-m-d');
		}

		$this->db->select('kh.*, g.nama as guru_nama, g.nip as guru_nip');
		$this->db->from('kode_harian kh');
		$this->db->join('guru g', 'g.id = kh.dipakai_oleh', 'left');
		$this->db->where('kh.tanggal', $tanggal);
		$this->db->where('kh.status', 'sudah_dipakai');
		$this->db->where('kh.dipakai_pada IS NOT NULL', NULL, FALSE);
		$this->db->order_by('kh.dipakai_pada', 'DESC');
		$this->db->limit(1);

		return $this->db->get()->row();
	}

	/**
	 * Konsumsi / pakai kode secara atomik (Digunakan pada proses Absensi Guru)
	 *
	 * @param string $kode
	 * @param int $guru_id
	 * @param string $jenis_absen 'datang' | 'pulang'
	 * @return bool TRUE jika berhasil, FALSE jika sudah terpakai / tidak valid
	 */
	public function mark_as_used($kode, $guru_id, $jenis_absen)
	{
		$today = date('Y-m-d');
		$now   = date('Y-m-d H:i:s');

		$sql = "UPDATE kode_harian 
		        SET status = 'sudah_dipakai', 
		            dipakai_oleh = ?, 
		            jenis_absen = ?, 
		            dipakai_pada = ? 
		        WHERE kode = ? AND status = 'belum_dipakai' AND tanggal = ?";

		$this->db->query($sql, array((int)$guru_id, $jenis_absen, $now, $kode, $today));

		return ($this->db->affected_rows() > 0);
	}
}
