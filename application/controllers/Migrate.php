<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migrate Controller
 *
 * Controller untuk menjalankan migrasi skema database dan seeder
 * baik melalui CLI (command line) maupun browser web (khusus development).
 *
 * Perintah CLI:
 *   php index.php migrate             -> Menjalankan migrasi ke versi terbaru
 *   php index.php migrate seed        -> Menjalankan Seeder Utama (Admin Utama & Pengaturan Awal)
 *   php index.php migrate seed_dummy  -> Menjalankan Seeder Data Contoh Fiktif
 *   php index.php migrate status      -> Menampilkan status tabel dan migrasi
 *   php index.php migrate reset       -> Rollback ke versi 0 lalu migrasi ulang
 */
#[\AllowDynamicProperties]
class Migrate extends CI_Controller {

	public function __construct()
	{
		parent::__construct();

		// Proteksi: Di produksi hanya izinkan via CLI
		if (ENVIRONMENT === 'production' && ! is_cli())
		{
			show_error('Perintah migrasi hanya dapat dijalankan melalui CLI di lingkungan produksi.', 403);
		}

		$this->_ensure_database_exists();
		$this->load->library('migration');
		$this->load->library('seeder');
	}

	/**
	 * Pastikan database sudah dibuat di MySQL sebelum menjalankan migrasi
	 */
	private function _ensure_database_exists()
	{
		// Baca kredensial langsung dari config database
		include(APPPATH . 'config/database.php');

		$hostname = isset($db['default']['hostname']) ? $db['default']['hostname'] : 'localhost';
		$username = isset($db['default']['username']) ? $db['default']['username'] : 'root';
		$password = isset($db['default']['password']) ? $db['default']['password'] : '';
		$database = isset($db['default']['database']) ? $db['default']['database'] : 'mtsnu';
		$port     = (isset($db['default']['port']) && is_numeric($db['default']['port'])) ? (int)$db['default']['port'] : (int)ini_get('mysqli.default_port');

		if (empty($database))
		{
			return;
		}

		// Coba koneksi ke MySQL server tanpa memilih database dulu (aman di PHP 8.1+ & shared hosting)
		try
		{
			$mysqli = ($port > 0)
				? @new mysqli($hostname, $username, $password, '', $port)
				: @new mysqli($hostname, $username, $password);
			if ($mysqli && ! $mysqli->connect_errno)
			{
				$safe_db = str_replace('`', '``', $database);
				@$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$safe_db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
				@$mysqli->close();
			}
		}
		catch (\Throwable $e)
		{
			// Di shared hosting, database biasanya sudah dibuat melalui panel hosting
		}
	}

	/**
	 * Output pesan baik ke CLI maupun ke Browser
	 *
	 * @param string $message
	 * @param string $type
	 */
	private function _output_response($title, $lines = array(), $type = 'success')
	{
		if (is_cli())
		{
			echo "\n========================================\n";
			echo " {$title}\n";
			echo "========================================\n";
			foreach ($lines as $line)
			{
				echo " * {$line}\n";
			}
			echo "\n";
			return;
		}

		// Tampilan Web Browser
		$badge_color = ($type === 'success') ? '#047857' : '#B91C1C';
		$badge_bg = ($type === 'success') ? '#D1FAE5' : '#FEE2E2';

		echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">';
		echo '<title>' . html_escape($title) . '</title>';
		echo '<style>';
		echo 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #F8FAFC; color: #0F172A; padding: 2rem; line-height: 1.6; }';
		echo '.card { max-width: 720px; margin: 0 auto; background: #FFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }';
		echo 'h1 { font-size: 1.25rem; font-weight: 700; margin: 0 0 1rem 0; color: #006CA8; }';
		echo '.badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: ' . $badge_bg . '; color: ' . $badge_color . '; margin-bottom: 1rem; }';
		echo 'ul { margin: 0 0 1.5rem 0; padding-left: 1.25rem; }';
		echo 'li { margin-bottom: 0.5rem; }';
		echo '.links a { display: inline-block; margin-right: 0.75rem; padding: 0.5rem 1rem; background: #006CA8; color: #FFF; text-decoration: none; border-radius: 0.5rem; font-size: 0.875rem; font-weight: 500; }';
		echo '.links a:hover { background: #00598A; }';
		echo '</style></head><body>';
		echo '<div class="card">';
		echo '<span class="badge">' . strtoupper($type) . '</span>';
		echo '<h1>' . html_escape($title) . '</h1>';
		echo '<ul>';
		foreach ($lines as $line)
		{
			echo '<li>' . html_escape($line) . '</li>';
		}
		echo '</ul>';
		echo '<div class="links">';
		echo '<a href="' . site_url('migrate') . '">Jalankan Migrasi</a>';
		echo '<a href="' . site_url('migrate/seed') . '">Jalankan Seeder Utama</a>';
		if (ENVIRONMENT !== 'production')
		{
			echo '<a href="' . site_url('migrate/seed_dummy') . '">Isi Data Contoh</a>';
		}
		echo '<a href="' . site_url('migrate/status') . '">Lihat Status</a>';
		echo '<a href="' . base_url() . '" style="background:#475569;">Kembali ke Beranda</a>';
		echo '</div>';
		echo '</div></body></html>';
	}

	/**
	 * Jalankan migrasi ke versi terbaru (up)
	 */
	public function index()
	{
		$res = $this->migration->latest();

		if ($res === FALSE)
		{
			$this->_output_response('Migrasi Gagal', array($this->migration->error_string()), 'error');
		}
		else
		{
			$tables = $this->db->list_tables();
			$table_count = count($tables);

			$lines = array(
				"Migrasi berhasil dijalankan ke versi terbaru: {$res}",
				"Total tabel di database saat ini: {$table_count} tabel.",
				"Seluruh skema tabel, tipe data, foreign key, dan indeks unik dari DATABASE.md berhasil dibuat.",
				"Langkah berikutnya: jalankan seeder utama melalui menu 'migrate/seed'."
			);

			$this->_output_response('Migrasi Database Berhasil', $lines, 'success');
		}
	}

	/**
	 * Jalankan Seeder Utama: Akun Admin Utama dan Pengaturan Awal
	 */
	public function seed()
	{
		// Pastikan migrasi sudah dijalankan
		if ( ! $this->db->table_exists('users') || ! $this->db->table_exists('pengaturan'))
		{
			$this->_output_response('Tabel Belum Siap', array('Tabel users atau pengaturan belum ada. Jalankan migrasi terlebih dahulu (php index.php migrate).'), 'error');
			return;
		}

		$messages = $this->seeder->run_main_seeder();
		$lines = array_merge(array('Seeder Utama selesai dieksekusi.'), $messages);
		$this->_output_response('Seeder Utama Berhasil', $lines, 'success');
	}

	/**
	 * Jalankan Seeder Data Contoh Fiktif (5 guru, 30 siswa, 3 kelas, jadwal)
	 */
	public function seed_dummy()
	{
		if (ENVIRONMENT === 'production')
		{
			show_error('Seeder data contoh fiktif dilarang dijalankan di lingkungan produksi!', 403);
			return;
		}

		if ( ! $this->db->table_exists('guru') || ! $this->db->table_exists('siswa') || ! $this->db->table_exists('jadwal'))
		{
			$this->_output_response('Tabel Belum Siap', array('Tabel data pokok belum ada. Jalankan migrasi terlebih dahulu.'), 'error');
			return;
		}

		$messages = $this->seeder->run_dummy_seeder();
		$lines = array_merge(array('Data contoh fiktif berhasil dimasukkan untuk keperluan pengujian.'), $messages);
		$this->_output_response('Seeder Data Contoh Fiktif Berhasil', $lines, 'success');
	}

	/**
	 * Tampilkan status tabel database dan jumlah baris data
	 */
	public function status()
	{
		$tables = $this->db->list_tables();
		$lines = array();

		if (empty($tables))
		{
			$lines[] = 'Belum ada tabel yang terdaftar di database. Silakan jalankan migrasi.';
		}
		else
		{
			foreach ($tables as $t)
			{
				$count = $this->db->count_all($t);
				$lines[] = "Tabel `{$t}`: {$count} baris data.";
			}
		}

		$this->_output_response('Status Skema & Data Database', $lines, 'success');
	}

	/**
	 * Rollback ke versi 0 lalu migrasi ulang ke versi terbaru (hanya untuk development)
	 */
	public function reset()
	{
		if (ENVIRONMENT === 'production')
		{
			show_error('Perintah reset dilarang di lingkungan produksi!', 403);
		}

		// Rollback ke versi 0
		$this->migration->version(0);
		// Migrasi ulang ke latest
		$res = $this->migration->latest();

		if ($res === FALSE)
		{
			$this->_output_response('Reset Gagal', array($this->migration->error_string()), 'error');
		}
		else
		{
			$this->_output_response('Reset Database Berhasil', array(
				'Seluruh tabel berhasil di-drop dan dibangun kembali dari nol.',
				"Versi migrasi saat ini: {$res}."
			), 'success');
		}
	}
}

