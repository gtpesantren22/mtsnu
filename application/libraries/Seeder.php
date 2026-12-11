<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Seeder Library
 *
 * Mengelola pengisian data awal aplikasi (Seeder Utama)
 * dan data contoh fiktif untuk pengujian (Seeder Dummy).
 */
#[\AllowDynamicProperties]
class Seeder {

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->database();
	}

	/**
	 * Seeder Utama: Akun Admin Utama dan Pengaturan Awal
	 * Sesuai ATURAN_INDUK dan arahan prompt.
	 *
	 * @return array Hasil eksekusi seeder
	 */
	public function run_main_seeder()
	{
		$messages = array();
		$now = date('Y-m-d H:i:s');

		// 1. Akun Admin Utama
		$admin_username = 'admin';
		$admin_plain_pass = 'AdminMtsNU2026!'; // Kredensial awal, wajib diganti saat login pertama

		$existing_admin = $this->CI->db->get_where('users', array('username' => $admin_username))->row();
		if ( ! $existing_admin)
		{
			$this->CI->db->insert('users', array(
				'username'             => $admin_username,
				'password'             => password_hash($admin_plain_pass, PASSWORD_BCRYPT),
				'nama'                 => 'Administrator Utama',
				'role'                 => 'admin_utama',
				'is_active'            => 1,
				'wajib_ganti_password' => 1, // Wajib ganti password saat login pertama
				'dibuat_pada'          => $now,
			));
			$messages[] = "Akun Admin Utama berhasil dibuat: username '{$admin_username}'.";
		}
		else
		{
			$messages[] = "Akun Admin Utama '{$admin_username}' sudah ada (dilewati).";
		}

		// 2. Pengaturan Awal
		$pengaturan_awal = array(
			'nama_lembaga'          => 'MTs Nahdlatul Ulama',
			'alamat'                => 'Jl. Pendidikan No. 1',
			'nama_kepala_sekolah'   => 'H. Ahmad Dahlan, M.Pd.',
			'jam_masuk'             => '07:00',
			'jam_pulang'            => '14:00',
			'toleransi_menit'       => '0',
			'hari_kerja'            => '1,2,3,4,5',
			'pakai_kode_harian'     => '1',
			'pakai_kunci_perangkat' => '1',
		);

		foreach ($pengaturan_awal as $kunci => $nilai)
		{
			$row = $this->CI->db->get_where('pengaturan', array('kunci' => $kunci))->row();
			if ( ! $row)
			{
				$this->CI->db->insert('pengaturan', array(
					'kunci'       => $kunci,
					'nilai'       => $nilai,
					'dibuat_pada' => $now,
				));
			}
		}
		$messages[] = "Pengaturan awal (jam_masuk, jam_pulang, toleransi, hari_kerja, kode_harian, kunci_perangkat) berhasil disimpan.";

		return $messages;
	}

	/**
	 * Seeder Dummy: Data Contoh Fiktif untuk Pengujian
	 * Berisi: 1 TP, 1 Semester, 4 Mapel, 3 Kelas, 5 Guru (termasuk Kepsek), 30 Siswa, dan Jadwal.
	 *
	 * @return array Hasil eksekusi seeder dummy
	 */
	public function run_dummy_seeder()
	{
		$messages = array();
		$now = date('Y-m-d H:i:s');
		$default_guru_pass = password_hash('GuruMtsNU2026!', PASSWORD_BCRYPT);

		// 1. Tahun Pelajaran 2026/2027
		$tp_nama = '2026/2027';
		$tp = $this->CI->db->get_where('tahun_pelajaran', array('nama' => $tp_nama))->row();
		if ( ! $tp)
		{
			$this->CI->db->insert('tahun_pelajaran', array(
				'nama'        => $tp_nama,
				'is_active'   => 1,
				'dibuat_pada' => $now,
			));
			$tp_id = $this->CI->db->insert_id();
		}
		else
		{
			$tp_id = $tp->id;
		}

		// 2. Semester Ganjil
		$semester = $this->CI->db->get_where('semester', array(
			'tahun_pelajaran_id' => $tp_id,
			'nama'               => 'Ganjil',
		))->row();
		if ( ! $semester)
		{
			$this->CI->db->insert('semester', array(
				'tahun_pelajaran_id' => $tp_id,
				'nama'               => 'Ganjil',
				'tgl_mulai'          => '2026-07-15',
				'tgl_selesai'        => '2026-12-20',
				'is_active'          => 1,
				'dibuat_pada'        => $now,
			));
			$semester_id = $this->CI->db->insert_id();
		}
		else
		{
			$semester_id = $semester->id;
		}

		// 3. 4 Mata Pelajaran
		$mapel_data = array(
			array('kode' => 'MAT', 'nama' => 'Matematika'),
			array('kode' => 'BIN', 'nama' => 'Bahasa Indonesia'),
			array('kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam'),
			array('kode' => 'BIG', 'nama' => 'Bahasa Inggris'),
		);

		$mapel_ids = array();
		foreach ($mapel_data as $m)
		{
			$row = $this->CI->db->get_where('mapel', array('kode' => $m['kode']))->row();
			if ( ! $row)
			{
				$this->CI->db->insert('mapel', array(
					'kode'        => $m['kode'],
					'nama'        => $m['nama'],
					'dibuat_pada' => $now,
				));
				$mapel_ids[$m['kode']] = $this->CI->db->insert_id();
			}
			else
			{
				$mapel_ids[$m['kode']] = $row->id;
			}
		}

		// 4. 3 Kelas (7A, 8A, 9A)
		$kelas_data = array(
			array('nama' => '7A', 'tingkat' => '7'),
			array('nama' => '8A', 'tingkat' => '8'),
			array('nama' => '9A', 'tingkat' => '9'),
		);

		$kelas_ids = array();
		foreach ($kelas_data as $k)
		{
			$row = $this->CI->db->get_where('kelas', array(
				'tahun_pelajaran_id' => $tp_id,
				'nama'               => $k['nama'],
			))->row();
			if ( ! $row)
			{
				$this->CI->db->insert('kelas', array(
					'tahun_pelajaran_id' => $tp_id,
					'nama'               => $k['nama'],
					'tingkat'            => $k['tingkat'],
					'dibuat_pada'        => $now,
				));
				$kelas_ids[$k['nama']] = $this->CI->db->insert_id();
			}
			else
			{
				$kelas_ids[$k['nama']] = $row->id;
			}
		}

		// 5. 5 Guru (termasuk 1 Kepala Sekolah)
		$guru_list = array(
			array(
				'username' => 'kepsek',
				'nama'     => 'H. Ahmad Dahlan, M.Pd.',
				'role'     => 'kepsek',
				'jabatan'  => 'kepsek',
				'nip'      => '197501012000031001',
				'jk'       => 'L',
				'no_hp'    => '081234567890',
			),
			array(
				'username' => 'guru_budi',
				'nama'     => 'Budi Santoso, S.Pd.',
				'role'     => 'guru',
				'jabatan'  => 'guru',
				'nip'      => '198002022005011002',
				'jk'       => 'L',
				'no_hp'    => '081234567891',
			),
			array(
				'username' => 'guru_siti',
				'nama'     => 'Siti Aminah, S.Pd.',
				'role'     => 'guru',
				'jabatan'  => 'guru',
				'nip'      => '198503032010012003',
				'jk'       => 'P',
				'no_hp'    => '081234567892',
			),
			array(
				'username' => 'guru_agus',
				'nama'     => 'Agus Setiawan, S.Pd.',
				'role'     => 'guru',
				'jabatan'  => 'guru',
				'nip'      => '198804042015011004',
				'jk'       => 'L',
				'no_hp'    => '081234567893',
			),
			array(
				'username' => 'guru_dewi',
				'nama'     => 'Dewi Lestari, S.Pd.',
				'role'     => 'guru',
				'jabatan'  => 'guru',
				'nip'      => '199005052019032005',
				'jk'       => 'P',
				'no_hp'    => '081234567894',
			),
		);

		$guru_ids = array();
		foreach ($guru_list as $g)
		{
			$u = $this->CI->db->get_where('users', array('username' => $g['username']))->row();
			if ( ! $u)
			{
				$this->CI->db->insert('users', array(
					'username'             => $g['username'],
					'password'             => $default_guru_pass,
					'nama'                 => $g['nama'],
					'role'                 => $g['role'],
					'is_active'            => 1,
					'wajib_ganti_password' => 0,
					'dibuat_pada'          => $now,
				));
				$user_id = $this->CI->db->insert_id();
			}
			else
			{
				$user_id = $u->id;
			}

			$guru_row = $this->CI->db->get_where('guru', array('user_id' => $user_id))->row();
			if ( ! $guru_row)
			{
				$this->CI->db->insert('guru', array(
					'user_id'     => $user_id,
					'nip'         => $g['nip'],
					'nama'        => $g['nama'],
					'jk'          => $g['jk'],
					'no_hp'       => $g['no_hp'],
					'jabatan'     => $g['jabatan'],
					'is_active'   => 1,
					'dibuat_pada' => $now,
				));
				$guru_ids[$g['username']] = $this->CI->db->insert_id();
			}
			else
			{
				$guru_ids[$g['username']] = $guru_row->id;
			}
		}

		// 6. 30 Siswa Fiktif (10 siswa per kelas)
		$daftar_nama = array(
			// Kelas 7A (1-10)
			array('Muhammad Rizky', 'L', 'Bpk. Ahmad Fauzi', 'Ibu Nurhayati'),
			array('Ahmad Fauzan', 'L', 'Bpk. Ridwan', 'Ibu Aminah'),
			array('Fatimah Zahra', 'P', 'Bpk. Hasan Basri', 'Ibu Khadijah'),
			array('Aisyah Putri', 'P', 'Bpk. Subhan', 'Ibu Maryam'),
			array('Bambang Pamungkas', 'L', 'Bpk. Sumardi', 'Ibu Sri Wahyuni'),
			array('Dewi Sartika', 'P', 'Bpk. Sastro', 'Ibu Warsini'),
			array('Dimas Anggara', 'L', 'Bpk. Hadi Purnomo', 'Ibu Retno'),
			array('Eka Prasetya', 'L', 'Bpk. Joko Susilo', 'Ibu Siti'),
			array('Fitri Handayani', 'P', 'Bpk. Marwan', 'Ibu Sulastri'),
			array('Gilang Ramadhan', 'L', 'Bpk. Anwar', 'Ibu Rohimah'),

			// Kelas 8A (11-20)
			array('Hafiz Maulana', 'L', 'Bpk. Zainal', 'Ibu Fatmawati'),
			array('Indah Permatasari', 'P', 'Bpk. Hidayat', 'Ibu Masitoh'),
			array('Kurniawan Dwi', 'L', 'Bpk. Supriyanto', 'Ibu Rukmini'),
			array('Laila Majnun', 'P', 'Bpk. Syukron', 'Ibu Salmah'),
			array('Mochammad Ali', 'L', 'Bpk. Mansur', 'Ibu Aisyah'),
			array('Nadia Safitri', 'P', 'Bpk. Syarif', 'Ibu Juwita'),
			array('Oki Setiana', 'P', 'Bpk. Rustam', 'Ibu Jamilah'),
			array('Panji Wicaksono', 'L', 'Bpk. Kuswanto', 'Ibu Ningsih'),
			array('Qoriatul Husna', 'P', 'Bpk. Badawi', 'Ibu Asiyah'),
			array('Rian Ardiansyah', 'L', 'Bpk. Sugeng', 'Ibu Yuliani'),

			// Kelas 9A (21-30)
			array('Surya Saputra', 'L', 'Bpk. Harun', 'Ibu Endang'),
			array('Taufiq Hidayat', 'L', 'Bpk. Dedi Supardi', 'Ibu Rohani'),
			array('Ulfah Marwah', 'P', 'Bpk. Wahyu', 'Ibu Rosidah'),
			array('Vina Panduwinata', 'P', 'Bpk. Teguh', 'Ibu Sunarti'),
			array('Wahyu Pratama', 'L', 'Bpk. Suherman', 'Ibu Rina'),
			array('Yusuf Mansur', 'L', 'Bpk. Muhaimin', 'Ibu Hanifah'),
			array('Zahra Alifah', 'P', 'Bpk. Zulkifli', 'Ibu Maryati'),
			array('Arif Budiman', 'L', 'Bpk. Tarsono', 'Ibu Dartik'),
			array('Bella Novita', 'P', 'Bpk. Slamet', 'Ibu Mulyati'),
			array('Cahyo Nugroho', 'L', 'Bpk. Wibowo', 'Ibu Sumirah'),
		);

		$siswa_count = 0;
		foreach ($daftar_nama as $idx => $s)
		{
			$nomor = sprintf('%03d', $idx + 1);
			$nis = '2026' . $nomor;
			$nisn = '0089' . $nomor . '12';

			// Tentukan kelas
			if ($idx < 10)
			{
				$kelas_target_id = $kelas_ids['7A'];
			}
			elseif ($idx < 20)
			{
				$kelas_target_id = $kelas_ids['8A'];
			}
			else
			{
				$kelas_target_id = $kelas_ids['9A'];
			}

			$siswa_row = $this->CI->db->get_where('siswa', array('nis' => $nis))->row();
			if ( ! $siswa_row)
			{
				$qr_uuid = function_exists('generate_uuid_v4') ? generate_uuid_v4() : sprintf(
					'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
					mt_rand(0, 0xffff), mt_rand(0, 0xffff),
					mt_rand(0, 0xffff),
					mt_rand(0, 0x0fff) | 0x4000,
					mt_rand(0, 0x3fff) | 0x8000,
					mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
				);

				$this->CI->db->insert('siswa', array(
					'nis'          => $nis,
					'nisn'         => $nisn,
					'qr_id'        => $qr_uuid,
					'nama'         => $s[0],
					'jk'           => $s[1],
					'tempat_lahir' => 'Semarang',
					'tgl_lahir'    => '2012-05-10',
					'alamat'       => 'Desa Sukamaju RT 0' . (($idx % 5) + 1) . ' RW 01',
					'nama_bapak'   => $s[2],
					'nama_ibu'     => $s[3],
					'no_hp_bapak'  => '08571000' . $nomor,
					'no_hp_ibu'    => '08581000' . $nomor,
					'status'       => 'aktif',
					'dibuat_pada'  => $now,
				));
				$siswa_id = $this->CI->db->insert_id();
				$siswa_count++;

				// Daftarkan ke kelas_siswa
				$this->CI->db->insert('kelas_siswa', array(
					'kelas_id'    => $kelas_target_id,
					'siswa_id'    => $siswa_id,
					'tgl_masuk'   => '2026-07-15',
					'status'      => 'aktif',
					'dibuat_pada' => $now,
				));
			}
		}

		// 7. Jadwal Sederhana (Senin s.d. Rabu, jam ke 1 s.d. 3)
		// Pastikan tidak bentrok guru_id dan kelas_id
		$jadwal_sample = array(
			// Senin (hari = 1)
			array('hari' => 1, 'jam_ke' => 1, 'kelas' => '7A', 'guru' => 'guru_budi', 'mapel' => 'MAT'),
			array('hari' => 1, 'jam_ke' => 1, 'kelas' => '8A', 'guru' => 'guru_siti', 'mapel' => 'BIN'),
			array('hari' => 1, 'jam_ke' => 1, 'kelas' => '9A', 'guru' => 'guru_agus', 'mapel' => 'IPA'),

			array('hari' => 1, 'jam_ke' => 2, 'kelas' => '7A', 'guru' => 'guru_budi', 'mapel' => 'MAT'),
			array('hari' => 1, 'jam_ke' => 2, 'kelas' => '8A', 'guru' => 'guru_siti', 'mapel' => 'BIN'),
			array('hari' => 1, 'jam_ke' => 2, 'kelas' => '9A', 'guru' => 'guru_agus', 'mapel' => 'IPA'),

			array('hari' => 1, 'jam_ke' => 3, 'kelas' => '7A', 'guru' => 'guru_dewi', 'mapel' => 'BIG'),
			array('hari' => 1, 'jam_ke' => 3, 'kelas' => '8A', 'guru' => 'guru_budi', 'mapel' => 'MAT'),
			array('hari' => 1, 'jam_ke' => 3, 'kelas' => '9A', 'guru' => 'guru_siti', 'mapel' => 'BIN'),

			// Selasa (hari = 2)
			array('hari' => 2, 'jam_ke' => 1, 'kelas' => '7A', 'guru' => 'guru_agus', 'mapel' => 'IPA'),
			array('hari' => 2, 'jam_ke' => 1, 'kelas' => '8A', 'guru' => 'guru_dewi', 'mapel' => 'BIG'),
			array('hari' => 2, 'jam_ke' => 1, 'kelas' => '9A', 'guru' => 'guru_budi', 'mapel' => 'MAT'),

			array('hari' => 2, 'jam_ke' => 2, 'kelas' => '7A', 'guru' => 'guru_agus', 'mapel' => 'IPA'),
			array('hari' => 2, 'jam_ke' => 2, 'kelas' => '8A', 'guru' => 'guru_dewi', 'mapel' => 'BIG'),
			array('hari' => 2, 'jam_ke' => 2, 'kelas' => '9A', 'guru' => 'guru_budi', 'mapel' => 'MAT'),
		);

		$jadwal_count = 0;
		foreach ($jadwal_sample as $js)
		{
			$gid = $guru_ids[$js['guru']];
			$kid = $kelas_ids[$js['kelas']];
			$mid = $mapel_ids[$js['mapel']];

			$exists = $this->CI->db->get_where('jadwal', array(
				'semester_id' => $semester_id,
				'kelas_id'    => $kid,
				'hari'        => $js['hari'],
				'jam_ke'      => $js['jam_ke'],
			))->row();

			if ( ! $exists)
			{
				$this->CI->db->insert('jadwal', array(
					'semester_id' => $semester_id,
					'guru_id'     => $gid,
					'mapel_id'    => $mid,
					'kelas_id'    => $kid,
					'hari'        => $js['hari'],
					'jam_ke'      => $js['jam_ke'],
					'dibuat_pada' => $now,
				));
				$jadwal_count++;
			}
		}

		$messages[] = "Data contoh berhasil dibuat: 1 Tahun Pelajaran (2026/2027), 1 Semester (Ganjil).";
		$messages[] = "Data contoh guru: 5 guru fiktif (termasuk Kepala Sekolah).";
		$messages[] = "Data contoh kelas: 3 kelas (7A, 8A, 9A) dan 4 mapel.";
		$messages[] = "Data contoh siswa: 30 siswa fiktif terdaftar di kelas_siswa.";
		$messages[] = "Data contoh jadwal: {$jadwal_count} jam pelajaran tanpa bentrok.";

		return $messages;
	}
}

