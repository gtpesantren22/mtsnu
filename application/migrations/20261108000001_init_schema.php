<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration_Init_schema
 *
 * Membangun seluruh skema database aplikasi Absensi Guru & Jurnal KBM MTs NU
 * sesuai DATABASE.md dan ATURAN_INDUK.md (Bagian 5).
 * Engine: InnoDB, Charset: utf8mb4, Collation: utf8mb4_unicode_ci.
 */
class Migration_Init_schema extends CI_Migration {

	public function up()
	{
		// Nonaktifkan pemeriksaan foreign key sementara untuk eksekusi pembuatan tabel
		$this->db->query('SET FOREIGN_KEY_CHECKS = 0');

		/* -------------------------------------------------------------
		 * 1. TABEL: users
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'username' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
			),
			'password' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
			),
			'role' => array(
				'type'       => 'ENUM("admin_utama","admin","guru","kepsek")',
				'default'    => 'guru',
			),
			'is_active' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 1,
			),
			'wajib_ganti_password' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 0,
			),
			'device_id' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
				'null'       => TRUE,
			),
			'device_info' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'device_locked_at' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'last_login' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('username', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->create_table('users', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 2. TABEL: guru
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'user_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'nip' => array(
				'type'       => 'VARCHAR',
				'constraint' => 30,
				'null'       => TRUE,
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
			),
			'jk' => array(
				'type' => 'ENUM("L","P")',
			),
			'no_hp' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
				'null'       => TRUE,
			),
			'jabatan' => array(
				'type'    => 'ENUM("guru","kepsek")',
				'default' => 'guru',
			),
			'is_active' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 1,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('user_id', FALSE, TRUE); // UNIQUE KEY (satu guru satu akun)
		$this->dbforge->create_table('guru', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 3. TABEL: tahun_pelajaran
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
			),
			'is_active' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 0,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('nama', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->create_table('tahun_pelajaran', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 4. TABEL: semester
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tahun_pelajaran_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'nama' => array(
				'type' => 'ENUM("Ganjil","Genap")',
			),
			'tgl_mulai' => array(
				'type' => 'DATE',
			),
			'tgl_selesai' => array(
				'type' => 'DATE',
			),
			'is_active' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 0,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('semester', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 5. TABEL: siswa
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'nis' => array(
				'type'       => 'VARCHAR',
				'constraint' => 30,
			),
			'nisn' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
				'null'       => TRUE,
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
			),
			'jk' => array(
				'type' => 'ENUM("L","P")',
			),
			'tempat_lahir' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
				'null'       => TRUE,
			),
			'tgl_lahir' => array(
				'type' => 'DATE',
				'null' => TRUE,
			),
			'alamat' => array(
				'type' => 'TEXT',
				'null' => TRUE,
			),
			'nama_bapak' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
				'null'       => TRUE,
			),
			'nama_ibu' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
				'null'       => TRUE,
			),
			'no_hp_bapak' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
				'null'       => TRUE,
			),
			'no_hp_ibu' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
				'null'       => TRUE,
			),
			'status' => array(
				'type'    => 'ENUM("aktif","lulus","keluar")',
				'default' => 'aktif',
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('nis', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->create_table('siswa', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 6. TABEL: mapel
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'kode' => array(
				'type'       => 'VARCHAR',
				'constraint' => 20,
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('kode', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->create_table('mapel', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 7. TABEL: kelas
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tahun_pelajaran_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'nama' => array(
				'type'       => 'VARCHAR',
				'constraint' => 30,
			),
			'tingkat' => array(
				'type'       => 'VARCHAR',
				'constraint' => 10,
				'null'       => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('kelas', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 8. TABEL: kelas_siswa
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'kelas_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'siswa_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'tgl_masuk' => array(
				'type' => 'DATE',
			),
			'tgl_keluar' => array(
				'type' => 'DATE',
				'null' => TRUE,
			),
			'status' => array(
				'type'    => 'ENUM("aktif","pindah_kelas","keluar")',
				'default' => 'aktif',
			),
			'keterangan' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key(array('kelas_id', 'siswa_id'), FALSE);
		$this->dbforge->create_table('kelas_siswa', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 9. TABEL: jadwal
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'semester_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'guru_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'mapel_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'kelas_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'hari' => array(
				'type'       => 'TINYINT',
				'constraint' => 4,
				'comment'    => '1=Senin s.d. 7=Minggu'
			),
			'jam_ke' => array(
				'type'       => 'TINYINT',
				'constraint' => 4,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('jadwal', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 10. TABEL: guru_pengganti
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tanggal' => array(
				'type' => 'DATE',
			),
			'jadwal_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'guru_asli_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'guru_pengganti_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'keterangan' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'dibuat_oleh' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('guru_pengganti', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 11. TABEL: absensi_guru
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'guru_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'tanggal' => array(
				'type' => 'DATE',
			),
			'jam_datang' => array(
				'type' => 'TIME',
				'null' => TRUE,
			),
			'jam_pulang' => array(
				'type' => 'TIME',
				'null' => TRUE,
			),
			'status' => array(
				'type' => 'ENUM("hadir","terlambat","izin","sakit","dinas")',
			),
			'keterangan' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'sumber' => array(
				'type'    => 'ENUM("guru","admin")',
				'default' => 'guru',
			),
			'dikoreksi_oleh' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
				'null'       => TRUE,
			),
			'device_info' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('absensi_guru', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 12. TABEL: kode_harian
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tanggal' => array(
				'type' => 'DATE',
			),
			'kode' => array(
				'type'       => 'VARCHAR',
				'constraint' => 10,
			),
			'status' => array(
				'type'    => 'ENUM("belum_dipakai","sudah_dipakai")',
				'default' => 'belum_dipakai',
			),
			'dipakai_oleh' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
				'null'       => TRUE,
			),
			'jenis_absen' => array(
				'type' => 'ENUM("datang","pulang")',
				'null' => TRUE,
			),
			'dipakai_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('kode', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->add_key(array('tanggal', 'status'), FALSE);
		$this->dbforge->create_table('kode_harian', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 13. TABEL: jurnal
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tanggal' => array(
				'type' => 'DATE',
			),
			'jadwal_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'semester_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'kelas_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'mapel_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'jam_ke' => array(
				'type'       => 'TINYINT',
				'constraint' => 4,
			),
			'guru_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'guru_asli_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
				'null'       => TRUE,
			),
			'materi' => array(
				'type' => 'TEXT',
			),
			'catatan' => array(
				'type' => 'TEXT',
				'null' => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_oleh_admin' => array(
				'type'       => 'TINYINT',
				'constraint' => 1,
				'default'    => 0,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('jurnal', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 14. TABEL: jurnal_siswa
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'jurnal_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'siswa_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
			),
			'status' => array(
				'type'    => 'ENUM("H","S","I","A")',
				'default' => 'H',
			),
			'keterangan' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('jurnal_siswa', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 15. TABEL: hari_libur
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'tgl_mulai' => array(
				'type' => 'DATE',
			),
			'tgl_selesai' => array(
				'type' => 'DATE',
			),
			'keterangan' => array(
				'type'       => 'VARCHAR',
				'constraint' => 100,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key(array('tgl_mulai', 'tgl_selesai'), FALSE);
		$this->dbforge->create_table('hari_libur', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 16. TABEL: pengaturan
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'kunci' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
			),
			'nilai' => array(
				'type' => 'TEXT',
				'null' => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
			'diubah_pada' => array(
				'type' => 'DATETIME',
				'null' => TRUE,
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('kunci', FALSE, TRUE); // UNIQUE KEY
		$this->dbforge->create_table('pengaturan', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 17. TABEL: log_aktivitas
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'user_id' => array(
				'type'       => 'INT',
				'constraint' => 11,
				'unsigned'   => TRUE,
				'null'       => TRUE,
			),
			'aksi' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
			),
			'modul' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
			),
			'data_id' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
				'null'       => TRUE,
			),
			'keterangan' => array(
				'type' => 'TEXT',
				'null' => TRUE,
			),
			'ip' => array(
				'type'       => 'VARCHAR',
				'constraint' => 45,
				'null'       => TRUE,
			),
			'user_agent' => array(
				'type'       => 'VARCHAR',
				'constraint' => 255,
				'null'       => TRUE,
			),
			'dibuat_pada' => array(
				'type' => 'DATETIME',
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('dibuat_pada', FALSE);
		$this->dbforge->add_key('user_id', FALSE);
		$this->dbforge->create_table('log_aktivitas', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* -------------------------------------------------------------
		 * 18. TABEL: login_attempt
		 * ------------------------------------------------------------- */
		$this->dbforge->add_field(array(
			'id' => array(
				'type'           => 'INT',
				'constraint'     => 11,
				'unsigned'       => TRUE,
				'auto_increment' => TRUE
			),
			'username' => array(
				'type'       => 'VARCHAR',
				'constraint' => 50,
			),
			'ip' => array(
				'type'       => 'VARCHAR',
				'constraint' => 45,
			),
			'waktu' => array(
				'type' => 'DATETIME',
			),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key(array('ip', 'waktu'), FALSE);
		$this->dbforge->add_key('username', FALSE);
		$this->dbforge->create_table('login_attempt', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		/* =============================================================
		 * DEFINISI INDEKS UNIK GABUNGAN & FOREIGN KEY CONSTRAINTS
		 * ============================================================= */

		// 1. Foreign Key pada tabel: guru
		$this->db->query('ALTER TABLE `guru`
			ADD CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');

		// 2. Foreign Key & Unique pada tabel: semester
		$this->db->query('ALTER TABLE `semester`
			ADD CONSTRAINT `fk_semester_tp` FOREIGN KEY (`tahun_pelajaran_id`)
			REFERENCES `tahun_pelajaran` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD UNIQUE KEY `uk_semester_tp_nama` (`tahun_pelajaran_id`, `nama`)');

		// 3. Foreign Key & Unique pada tabel: kelas
		$this->db->query('ALTER TABLE `kelas`
			ADD CONSTRAINT `fk_kelas_tp` FOREIGN KEY (`tahun_pelajaran_id`)
			REFERENCES `tahun_pelajaran` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD UNIQUE KEY `uk_kelas_tp_nama` (`tahun_pelajaran_id`, `nama`)');

		// 4. Foreign Key pada tabel: kelas_siswa
		$this->db->query('ALTER TABLE `kelas_siswa`
			ADD CONSTRAINT `fk_ks_kelas` FOREIGN KEY (`kelas_id`)
			REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_ks_siswa` FOREIGN KEY (`siswa_id`)
			REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT');

		// 5. Foreign Key & Unique Indeks Anti-Bentrok pada tabel: jadwal (DATABASE.md Bagian 5)
		$this->db->query('ALTER TABLE `jadwal`
			ADD CONSTRAINT `fk_jadwal_semester` FOREIGN KEY (`semester_id`)
			REFERENCES `semester` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jadwal_guru` FOREIGN KEY (`guru_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jadwal_mapel` FOREIGN KEY (`mapel_id`)
			REFERENCES `mapel` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jadwal_kelas` FOREIGN KEY (`kelas_id`)
			REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD UNIQUE KEY `uk_jadwal_guru_bentrok` (`semester_id`, `guru_id`, `hari`, `jam_ke`),
			ADD UNIQUE KEY `uk_jadwal_kelas_bentrok` (`semester_id`, `kelas_id`, `hari`, `jam_ke`)');

		// 6. Foreign Key & Unique pada tabel: guru_pengganti (DATABASE.md Bagian 5)
		$this->db->query('ALTER TABLE `guru_pengganti`
			ADD CONSTRAINT `fk_gp_jadwal` FOREIGN KEY (`jadwal_id`)
			REFERENCES `jadwal` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_gp_guru_asli` FOREIGN KEY (`guru_asli_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_gp_guru_pengganti` FOREIGN KEY (`guru_pengganti_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_gp_dibuat_oleh` FOREIGN KEY (`dibuat_oleh`)
			REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD UNIQUE KEY `uk_gp_tanggal_jadwal` (`tanggal`, `jadwal_id`)');

		// 7. Foreign Key & Unique pada tabel: absensi_guru (DATABASE.md Bagian 6)
		$this->db->query('ALTER TABLE `absensi_guru`
			ADD CONSTRAINT `fk_ag_guru` FOREIGN KEY (`guru_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_ag_dikoreksi_oleh` FOREIGN KEY (`dikoreksi_oleh`)
			REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
			ADD UNIQUE KEY `uk_ag_guru_tanggal` (`guru_id`, `tanggal`)');

		// 8. Foreign Key pada tabel: kode_harian
		$this->db->query('ALTER TABLE `kode_harian`
			ADD CONSTRAINT `fk_kh_guru` FOREIGN KEY (`dipakai_oleh`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE SET NULL');

		// 9. Foreign Key & Unique pada tabel: jurnal (DATABASE.md Bagian 7)
		$this->db->query('ALTER TABLE `jurnal`
			ADD CONSTRAINT `fk_jurnal_jadwal` FOREIGN KEY (`jadwal_id`)
			REFERENCES `jadwal` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jurnal_semester` FOREIGN KEY (`semester_id`)
			REFERENCES `semester` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jurnal_kelas` FOREIGN KEY (`kelas_id`)
			REFERENCES `kelas` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jurnal_mapel` FOREIGN KEY (`mapel_id`)
			REFERENCES `mapel` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jurnal_guru` FOREIGN KEY (`guru_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD CONSTRAINT `fk_jurnal_guru_asli` FOREIGN KEY (`guru_asli_id`)
			REFERENCES `guru` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
			ADD UNIQUE KEY `uk_jurnal_tanggal_jadwal` (`tanggal`, `jadwal_id`)');

		// 10. Foreign Key & Unique pada tabel: jurnal_siswa (DATABASE.md Bagian 7)
		$this->db->query('ALTER TABLE `jurnal_siswa`
			ADD CONSTRAINT `fk_js_jurnal` FOREIGN KEY (`jurnal_id`)
			REFERENCES `jurnal` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
			ADD CONSTRAINT `fk_js_siswa` FOREIGN KEY (`siswa_id`)
			REFERENCES `siswa` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
			ADD UNIQUE KEY `uk_js_jurnal_siswa` (`jurnal_id`, `siswa_id`)');

		// 11. Foreign Key pada tabel: log_aktivitas
		$this->db->query('ALTER TABLE `log_aktivitas`
			ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL');

		// Aktifkan kembali pemeriksaan foreign key
		$this->db->query('SET FOREIGN_KEY_CHECKS = 1');
	}

	public function down()
	{
		$this->db->query('SET FOREIGN_KEY_CHECKS = 0');

		$tables = array(
			'jurnal_siswa',
			'jurnal',
			'kode_harian',
			'absensi_guru',
			'guru_pengganti',
			'jadwal',
			'kelas_siswa',
			'kelas',
			'mapel',
			'siswa',
			'guru',
			'semester',
			'tahun_pelajaran',
			'users',
			'hari_libur',
			'pengaturan',
			'log_aktivitas',
			'login_attempt',
		);

		foreach ($tables as $table)
		{
			$this->dbforge->drop_table($table, TRUE);
		}

		$this->db->query('SET FOREIGN_KEY_CHECKS = 1');
	}
}

