<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pengaturan_model
 *
 * Model untuk membaca dan mengelola data pengaturan aplikasi (tabel pengaturan).
 */
#[\AllowDynamicProperties]
class Pengaturan_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	/**
	 * Ambil satu nilai pengaturan berdasarkan kunci
	 *
	 * @param string $kunci
	 * @param mixed $default
	 * @return string|null
	 */
	public function get($kunci, $default = NULL)
	{
		$row = $this->db->get_where('pengaturan', array('kunci' => $kunci))->row();
		return $row ? $row->nilai : $default;
	}

	/**
	 * Ambil semua pengaturan dalam bentuk array asosiatif [kunci => nilai]
	 *
	 * @return array
	 */
	public function get_all()
	{
		$rows = $this->db->get('pengaturan')->result();
		$data = array();
		foreach ($rows as $r)
		{
			$data[$r->kunci] = $r->nilai;
		}
		return $data;
	}

	/**
	 * Simpan atau perbarui nilai pengaturan
	 *
	 * @param string $kunci
	 * @param string $nilai
	 * @return bool
	 */
	public function set($kunci, $nilai)
	{
		$now = date('Y-m-d H:i:s');
		$existing = $this->db->get_where('pengaturan', array('kunci' => $kunci))->row();
		if ($existing)
		{
			return $this->db->where('kunci', $kunci)->update('pengaturan', array(
				'nilai'       => $nilai,
				'diubah_pada' => $now,
			));
		}
		else
		{
			return $this->db->insert('pengaturan', array(
				'kunci'       => $kunci,
				'nilai'       => $nilai,
				'dibuat_pada' => $now,
			));
		}
	}
}

