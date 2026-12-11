<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_wa_pengaturan
 *
 * Menambahkan kunci-kunci pengaturan integrasi WhatsApp (Fonnte)
 * di tabel pengaturan: wa_aktif, wa_token, wa_jeda_detik (default 8), wa_terakhir_kirim.
 * Tabel notifikasi_wa dibuat pada tahap 21 sesuai ATURAN_INDUK.md & DATABASE.md.
 */
class Migration_Add_wa_pengaturan extends CI_Migration {

	public function up()
	{
		if ( ! $this->db->table_exists('pengaturan'))
		{
			return;
		}

		$default_settings = array(
			'wa_aktif'          => '0',
			'wa_token'          => '',
			'wa_jeda_detik'     => '8',
			'wa_terakhir_kirim' => '',
		);

		$now = date('Y-m-d H:i:s');
		foreach ($default_settings as $k => $v)
		{
			$cek = $this->db->get_where('pengaturan', array('kunci' => $k))->row();
			if ( ! $cek)
			{
				$this->db->insert('pengaturan', array(
					'kunci'       => $k,
					'nilai'       => $v,
					'dibuat_pada' => $now,
				));
			}
		}
	}

	public function down()
	{
		if ($this->db->table_exists('pengaturan'))
		{
			$this->db->where_in('kunci', array(
				'wa_aktif',
				'wa_token',
				'wa_jeda_detik',
				'wa_terakhir_kirim',
			))->delete('pengaturan');
		}
	}
}
