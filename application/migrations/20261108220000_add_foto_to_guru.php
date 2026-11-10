<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Add_foto_to_guru
 *
 * Menambahkan kolom foto (VARCHAR 255, boleh kosong/NULL) di tabel guru
 * untuk menyimpan path/nama berkas foto profil resmi guru dan kepala sekolah.
 * Sesuai ATURAN_INDUK.md Bagian 12 dan DATABASE.md.
 */
class Migration_Add_foto_to_guru extends CI_Migration {

	public function up()
	{
		if ( ! $this->db->field_exists('foto', 'guru'))
		{
			$fields = array(
				'foto' => array(
					'type'       => 'VARCHAR',
					'constraint' => 255,
					'null'       => TRUE,
					'default'    => NULL,
					'after'      => 'jabatan',
				),
			);

			$this->dbforge->add_column('guru', $fields);
		}
	}

	public function down()
	{
		if ($this->db->field_exists('foto', 'guru'))
		{
			$this->dbforge->drop_column('guru', 'foto');
		}
	}
}

