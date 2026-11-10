<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Backup_lib
 *
 * Library untuk manajemen backup dan restore database MySQL/MariaDB.
 * Sesuai Bagian 7 & 9 ATURAN_INDUK.md serta kebutuhan Tahap 16:
 * - Membuat backup .sql ke storage/backup dengan nama bertanggal.
 * - Memakai mysqldump jika tersedia, jika tidak otomatis fallback ekspor PHP.
 * - Validasi berkas SQL (ekstensi, ukuran wajar, struktur SQL valid).
 * - Membuat backup otomatis sebelum restore (pra-restore) dan menjalankan restore.
 * - Retensi backup otomatis (simpan N backup terakhir, hapus yang lebih lama).
 * - Mengelola token acak untuk endpoint cron backup otomatis.
 * - Memproteksi folder storage/backup dari akses HTTP langsung (.htaccess & index.html).
 */
#[\AllowDynamicProperties]
class Backup_lib {

	protected $CI;
	protected $backup_dir;
	protected $max_upload_size = 20971520;       // 20 MB batas berkas backup / unggahan
	protected $max_decompressed_size = 33554432; // 32 MB batas hasil dekompresi .sql.gz
	protected $default_retention = 14;
	protected $token_key = 'backup_cron_token';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->database();
		$this->CI->load->model('pengaturan_model');

		$this->backup_dir = FCPATH . 'storage' . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR;
		$this->_ensure_backup_directory();
	}

	/**
	 * Pastikan folder storage/backup tersedia dan tertutup rapat dari akses URL publik
	 *
	 * @return void
	 */
	protected function _ensure_backup_directory()
	{
		if ( ! is_dir($this->backup_dir))
		{
			@mkdir($this->backup_dir, 0755, TRUE);
		}

		// .htaccess defensif di dalam storage/backup/
		$htaccess_file = $this->backup_dir . '.htaccess';
		if ( ! file_exists($htaccess_file))
		{
			$htaccess_content = "# Proteksi Folder Backup Database\n"
				. "# Dilarang diakses langsung melalui URL publik\n"
				. "<IfModule authz_core_module>\n"
				. "    Require all denied\n"
				. "</IfModule>\n"
				. "<IfModule !authz_core_module>\n"
				. "    Order Allow,Deny\n"
				. "    Deny from all\n"
				. "</IfModule>\n";
			@file_put_contents($htaccess_file, $htaccess_content);
		}

		// index.html pengaman directory listing
		$index_file = $this->backup_dir . 'index.html';
		if ( ! file_exists($index_file))
		{
			@file_put_contents($index_file, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
		}
	}

	/**
	 * Ambil path absolut direktori backup
	 *
	 * @return string
	 */
	public function get_backup_dir()
	{
		return $this->backup_dir;
	}

	/**
	 * Ambil batas ukuran unggahan maksimum (byte)
	 *
	 * @return int
	 */
	public function get_max_upload_size()
	{
		return $this->max_upload_size;
	}

	/**
	 * Ambil retensi bawaan backup otomatis
	 *
	 * @return int
	 */
	public function get_default_retention()
	{
		return $this->default_retention;
	}

	/**
	 * Ambil token cron yang aktif, atau buat otomatis bila belum tersedia
	 *
	 * @return string
	 */
	public function get_or_create_cron_token()
	{
		$token = (string)$this->CI->pengaturan_model->get($this->token_key, '');
		if (preg_match('/^[a-f0-9]{32,128}$/', $token))
		{
			return $token;
		}

		return $this->regenerate_cron_token();
	}

	/**
	 * Buat ulang token acak cron menggunakan random_bytes dan simpan ke pengaturan
	 *
	 * @return string
	 */
	public function regenerate_cron_token()
	{
		try
		{
			$token = bin2hex(random_bytes(24)); // 48 karakter heksadesimal
		}
		catch (\Throwable $e)
		{
			$token = hash('sha256', uniqid('mtsnu_cron_', TRUE) . microtime(TRUE) . mt_rand());
		}

		$this->CI->pengaturan_model->set($this->token_key, $token);
		return $token;
	}

	/**
	 * Verifikasi token cron secara constant-time
	 *
	 * @param string $provided_token
	 * @return bool
	 */
	public function verify_cron_token($provided_token)
	{
		if ( ! is_string($provided_token) || $provided_token === '')
		{
			return FALSE;
		}

		$stored_token = (string)$this->CI->pengaturan_model->get($this->token_key, '');
		if ($stored_token === '' || ! preg_match('/^[a-f0-9]{32,128}$/', $stored_token))
		{
			return FALSE;
		}

		return hash_equals($stored_token, $provided_token);
	}

	/**
	 * Buat berkas backup database baru ke folder storage/backup
	 *
	 * @param string $prefix manual | auto | pra_restore
	 * @param int $keep_limit Jika > 0, simpan maksimal N berkas untuk prefix tersebut
	 * @return array
	 */
	public function create_backup($prefix = 'manual', $keep_limit = 0)
	{
		$this->_ensure_backup_directory();

		if ( ! is_dir($this->backup_dir) || ! is_writable($this->backup_dir))
		{
			return array(
				'success'        => FALSE,
				'file_name'      => '',
				'file_path'      => '',
				'size'           => 0,
				'size_formatted' => '0 B',
				'method'         => '',
				'pruned'         => array(),
				'error'          => 'Direktori penyimpanan backup tidak dapat ditulisi.',
			);
		}

		$allowed_prefixes = array('manual', 'auto', 'pra_restore');
		if ( ! in_array($prefix, $allowed_prefixes, TRUE))
		{
			$prefix = 'manual';
		}

		$base_stamp = date('Ymd_His');
		$filename   = 'backup_' . $prefix . '_' . $base_stamp . '.sql';
		$filepath   = $this->backup_dir . $filename;
		$seq        = 2;

		// Hindari tabrakan nama berkas bila dieksekusi lebih dari sekali dalam detik yang sama
		while (file_exists($filepath))
		{
			$filename = 'backup_' . $prefix . '_' . $base_stamp . '_' . $seq . '.sql';
			$filepath = $this->backup_dir . $filename;
			$seq++;
		}

		$method          = 'mysqldump';
		$mysqldump_error = '';
		$exported        = $this->_export_via_mysqldump($filepath, $mysqldump_error);

		if ( ! $exported)
		{
			if (file_exists($filepath))
			{
				@unlink($filepath);
			}

			$method    = 'php';
			$php_error = '';
			$exported  = $this->_export_via_php($filepath, $php_error);

			if ( ! $exported)
			{
				if (file_exists($filepath))
				{
					@unlink($filepath);
				}

				return array(
					'success'        => FALSE,
					'file_name'      => '',
					'file_path'      => '',
					'size'           => 0,
					'size_formatted' => '0 B',
					'method'         => '',
					'pruned'         => array(),
					'error'          => $php_error !== '' ? $php_error : 'Gagal membuat berkas backup database.',
				);
			}
		}

		$validation_error = '';
		if ( ! $this->validate_sql_file($filepath, $validation_error))
		{
			@unlink($filepath);
			return array(
				'success'        => FALSE,
				'file_name'      => '',
				'file_path'      => '',
				'size'           => 0,
				'size_formatted' => '0 B',
				'method'         => $method,
				'pruned'         => array(),
				'error'          => 'Hasil backup gagal lolos validasi SQL: ' . $validation_error,
			);
		}

		clearstatcache(TRUE, $filepath);
		$size = (int)@filesize($filepath);

		$pruned_files = array();
		if ((int)$keep_limit > 0)
		{
			$pruned_files = $this->prune_backups((int)$keep_limit, 'backup_' . $prefix . '_');
		}

		return array(
			'success'        => TRUE,
			'file_name'      => $filename,
			'file_path'      => $filepath,
			'size'           => $size,
			'size_formatted' => $this->format_bytes($size),
			'method'         => $method,
			'pruned'         => $pruned_files,
			'error'          => '',
		);
	}

	/**
	 * Ekspor database memakai binary mysqldump jika tersedia dan diizinkan server
	 *
	 * @param string $filepath
	 * @param string $error
	 * @return bool
	 */
	protected function _export_via_mysqldump($filepath, &$error = '')
	{
		if ( ! $this->_is_function_enabled('proc_open'))
		{
			$error = 'Fungsi proc_open dinonaktifkan.';
			return FALSE;
		}

		$binary = $this->_find_mysqldump_binary();
		if ($binary === '')
		{
			$error = 'Binary mysqldump tidak ditemukan.';
			return FALSE;
		}

		$hostname = (string)$this->CI->db->hostname;
		$username = (string)$this->CI->db->username;
		$password = (string)$this->CI->db->password;
		$database = (string)$this->CI->db->database;
		$port     = isset($this->CI->db->port) ? (int)$this->CI->db->port : 0;

		if ($database === '' || $username === '')
		{
			$error = 'Konfigurasi koneksi database tidak lengkap.';
			return FALSE;
		}

		if ($port <= 0 && strpos($hostname, ':') !== FALSE)
		{
			list($host_part, $port_part) = explode(':', $hostname, 2);
			$hostname = $host_part;
			if (ctype_digit($port_part))
			{
				$port = (int)$port_part;
			}
		}

		// File konfigurasi sementara agar password tidak terekspos di parameter command line
		$tmp_dir  = sys_get_temp_dir();
		$tmp_cnf  = @tempnam($tmp_dir, 'mycnf_');
		if ($tmp_cnf === FALSE)
		{
			$error = 'Tidak dapat membuat berkas konfigurasi sementara.';
			return FALSE;
		}

		$escape_ini = function($val) {
			$val = str_replace('\\', '\\\\', (string)$val);
			$val = str_replace('"', '\\"', $val);
			return '"' . $val . '"';
		};

		$cnf_lines = array(
			'[client]',
			'host=' . $escape_ini($hostname),
			'user=' . $escape_ini($username),
			'password=' . $escape_ini($password),
		);
		if ($port > 0)
		{
			$cnf_lines[] = 'port=' . (int)$port;
		}

		@file_put_contents($tmp_cnf, implode("\n", $cnf_lines) . "\n");
		@chmod($tmp_cnf, 0600);

		$exit_code = 1;
		$stderr    = '';

		try
		{
			$args = array(
				$binary,
				'--defaults-extra-file=' . $tmp_cnf,
				'--single-transaction',
				'--quick',
				'--skip-lock-tables',
				'--add-drop-table',
				'--default-character-set=utf8mb4',
				'--no-tablespaces',
				'--result-file=' . $filepath,
				$database,
			);

			$descriptors = array(
				0 => array('pipe', 'r'),
				1 => array('pipe', 'w'),
				2 => array('pipe', 'w'),
			);

			// PHP 7.4+ mendukung array argumen langsung tanpa shell escaping
			$proc = @proc_open($args, $descriptors, $pipes);
			if ( ! is_resource($proc))
			{
				$error = 'Gagal menjalankan proses mysqldump.';
				return FALSE;
			}

			if (isset($pipes[0]) && is_resource($pipes[0]))
			{
				@fclose($pipes[0]);
			}
			if (isset($pipes[1]) && is_resource($pipes[1]))
			{
				@stream_get_contents($pipes[1]);
				@fclose($pipes[1]);
			}
			if (isset($pipes[2]) && is_resource($pipes[2]))
			{
				$stderr = (string)@stream_get_contents($pipes[2]);
				@fclose($pipes[2]);
			}

			$exit_code = (int)proc_close($proc);
		}
		catch (\Throwable $e)
		{
			$error = $e->getMessage();
			return FALSE;
		}
		finally
		{
			if (file_exists($tmp_cnf))
			{
				@unlink($tmp_cnf);
			}
		}

		clearstatcache(TRUE, $filepath);
		if ($exit_code !== 0 || ! file_exists($filepath) || (int)@filesize($filepath) <= 0)
		{
			$error = $stderr !== '' ? trim($stderr) : 'mysqldump berhenti dengan kode ' . $exit_code;
			return FALSE;
		}

		// Pastikan hasil dump benar-benar memuat struktur tabel SQL
		$sample = (string)@file_get_contents($filepath, FALSE, NULL, 0, 8192);
		if (stripos($sample, 'CREATE TABLE') === FALSE && stripos($sample, 'MySQL dump') === FALSE)
		{
			$error = 'Keluaran mysqldump tidak berisi struktur tabel yang lengkap.';
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Ekspor seluruh tabel database menggunakan PHP mysqli secara streaming
	 *
	 * @param string $filepath
	 * @param string $error
	 * @return bool
	 */
	protected function _export_via_php($filepath, &$error = '')
	{
		$mysqli = isset($this->CI->db->conn_id) ? $this->CI->db->conn_id : NULL;
		if ( ! ($mysqli instanceof \mysqli))
		{
			$error = 'Koneksi database aktif tidak mendukung ekspor mysqli.';
			return FALSE;
		}

		if (function_exists('set_time_limit'))
		{
			@set_time_limit(0);
		}

		$fp = @fopen($filepath, 'wb');
		if ( ! $fp)
		{
			$error = 'Tidak dapat membuka berkas tujuan backup untuk penulisan.';
			return FALSE;
		}

		try
		{
			@$mysqli->set_charset('utf8mb4');

			$header  = "-- Backup Database Aplikasi Absensi & Jurnal KBM\n";
			$header .= "-- Waktu: " . date('Y-m-d H:i:s') . " WIB\n";
			$header .= "-- Metode: PHP Export\n\n";
			$header .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
			$header .= "SET time_zone = \"+07:00\";\n";
			$header .= "SET NAMES utf8mb4;\n";
			$header .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
			fwrite($fp, $header);

			$tables_res = $mysqli->query('SHOW FULL TABLES');
			if ( ! $tables_res)
			{
				throw new \RuntimeException('Gagal membaca daftar tabel database.');
			}

			$base_tables = array();
			$views       = array();

			while ($row = $tables_res->fetch_array(MYSQLI_NUM))
			{
				$tbl_name = (string)$row[0];
				$tbl_type = isset($row[1]) ? strtoupper((string)$row[1]) : 'BASE TABLE';
				if ($tbl_type === 'VIEW')
				{
					$views[] = $tbl_name;
				}
				else
				{
					$base_tables[] = $tbl_name;
				}
			}
			$tables_res->free();

			sort($base_tables, SORT_STRING);
			sort($views, SORT_STRING);

			$int_types = array();
			foreach (array('MYSQLI_TYPE_TINY', 'MYSQLI_TYPE_SHORT', 'MYSQLI_TYPE_LONG', 'MYSQLI_TYPE_INT24', 'MYSQLI_TYPE_LONGLONG') as $const_name)
			{
				if (defined($const_name))
				{
					$int_types[] = constant($const_name);
				}
			}

			foreach ($base_tables as $table)
			{
				$safe_table = str_replace('`', '``', $table);

				$create_res = $mysqli->query("SHOW CREATE TABLE `{$safe_table}`");
				if ( ! $create_res)
				{
					throw new \RuntimeException("Gagal membaca definisi tabel {$table}.");
				}
				$create_row = $create_res->fetch_array(MYSQLI_NUM);
				$create_res->free();

				if ( ! $create_row || empty($create_row[1]))
				{
					throw new \RuntimeException("Struktur tabel {$table} tidak ditemukan.");
				}

				fwrite($fp, "-- --------------------------------------------------------\n");
				fwrite($fp, "-- Struktur tabel `{$safe_table}`\n");
				fwrite($fp, "-- --------------------------------------------------------\n\n");
				fwrite($fp, "DROP TABLE IF EXISTS `{$safe_table}`;\n");
				fwrite($fp, $create_row[1] . ";\n\n");

				$data_res = $mysqli->query("SELECT * FROM `{$safe_table}`", MYSQLI_USE_RESULT);
				if ( ! $data_res)
				{
					throw new \RuntimeException("Gagal mengekspor data tabel {$table}.");
				}

				$fields       = $data_res->fetch_fields();
				$col_names    = array();
				$is_int_col   = array();

				foreach ($fields as $idx => $field)
				{
					$col_names[]      = '`' . str_replace('`', '``', $field->name) . '`';
					$is_int_col[$idx] = in_array($field->type, $int_types, TRUE);
				}

				$insert_prefix = "INSERT INTO `{$safe_table}` (" . implode(', ', $col_names) . ") VALUES\n";
				$batch_rows    = array();
				$has_rows      = FALSE;

				while ($data_row = $data_res->fetch_array(MYSQLI_NUM))
				{
					$has_rows = TRUE;
					$vals     = array();

					foreach ($data_row as $idx => $val)
					{
						if ($val === NULL)
						{
							$vals[] = 'NULL';
						}
						elseif ( ! empty($is_int_col[$idx]) && preg_match('/^-?\d+$/', (string)$val))
						{
							$vals[] = (string)$val;
						}
						else
						{
							$vals[] = "'" . $mysqli->real_escape_string((string)$val) . "'";
						}
					}

					$batch_rows[] = '(' . implode(', ', $vals) . ')';

					if (count($batch_rows) >= 100)
					{
						fwrite($fp, $insert_prefix . implode(",\n", $batch_rows) . ";\n");
						$batch_rows = array();
					}
				}

				if ( ! empty($batch_rows))
				{
					fwrite($fp, $insert_prefix . implode(",\n", $batch_rows) . ";\n");
				}

				if ($has_rows)
				{
					fwrite($fp, "\n");
				}

				$data_res->free();
			}

			foreach ($views as $view)
			{
				$safe_view = str_replace('`', '``', $view);
				$view_res  = $mysqli->query("SHOW CREATE VIEW `{$safe_view}`");
				if ($view_res)
				{
					$view_row = $view_res->fetch_array(MYSQLI_NUM);
					$view_res->free();
					if ($view_row && ! empty($view_row[1]))
					{
						fwrite($fp, "DROP VIEW IF EXISTS `{$safe_view}`;\n");
						fwrite($fp, $view_row[1] . ";\n\n");
					}
				}
			}

			fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
			fclose($fp);
			return TRUE;
		}
		catch (\Throwable $e)
		{
			if (is_resource($fp))
			{
				fclose($fp);
			}
			$error = $e->getMessage();
			return FALSE;
		}
	}

	/**
	 * Ambil daftar berkas backup yang tersedia di storage/backup, diurutkan dari terbaru
	 *
	 * @return array
	 */
	public function list_backups()
	{
		$this->_ensure_backup_directory();
		$items = array();

		if ( ! is_dir($this->backup_dir))
		{
			return $items;
		}

		$entries = @scandir($this->backup_dir);
		if ( ! is_array($entries))
		{
			return $items;
		}

		foreach ($entries as $entry)
		{
			if ($entry === '.' || $entry === '..')
			{
				continue;
			}

			if ( ! preg_match('/^[A-Za-z0-9._-]+\.sql(\.gz)?$/i', $entry))
			{
				continue;
			}

			$full_path = $this->backup_dir . $entry;
			if ( ! is_file($full_path))
			{
				continue;
			}

			$size = (int)@filesize($full_path);
			$ts   = (int)@filemtime($full_path);

			$type = 'manual';
			if (stripos($entry, 'backup_auto_') === 0 || stripos($entry, 'auto_') === 0)
			{
				$type = 'auto';
			}
			elseif (stripos($entry, 'backup_pra_restore_') === 0 || stripos($entry, 'pra_restore_') === 0)
			{
				$type = 'pra_restore';
			}

			$items[] = array(
				'name'           => $entry,
				'path'           => $full_path,
				'size'           => $size,
				'size_formatted' => $this->format_bytes($size),
				'modified_ts'    => $ts,
				'modified_date'  => date('Y-m-d', $ts),
				'modified_time'  => date('H:i:s', $ts),
				'type'           => $type,
			);
		}

		usort($items, function($a, $b) {
			if ($a['modified_ts'] !== $b['modified_ts'])
			{
				return ($b['modified_ts'] > $a['modified_ts']) ? 1 : -1;
			}
			return strnatcmp($b['name'], $a['name']);
		});

		return $items;
	}

	/**
	 * Validasi dan resolve path berkas backup di dalam storage/backup secara aman
	 *
	 * @param string $filename
	 * @return string|false Path absolut atau FALSE jika tidak valid / keluar direktori
	 */
	public function resolve_backup_path($filename)
	{
		if ( ! is_string($filename) || $filename === '')
		{
			return FALSE;
		}

		$clean_name = basename($filename);
		if ($clean_name !== $filename)
		{
			return FALSE;
		}

		if ( ! preg_match('/^[A-Za-z0-9._-]+\.sql(\.gz)?$/i', $clean_name))
		{
			return FALSE;
		}

		$base_real   = realpath($this->backup_dir);
		$target_real = realpath($this->backup_dir . $clean_name);

		if ($base_real === FALSE || $target_real === FALSE)
		{
			return FALSE;
		}

		$base_prefix = rtrim($base_real, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
		if (strpos($target_real, $base_prefix) !== 0 || ! is_file($target_real) || ! is_readable($target_real))
		{
			return FALSE;
		}

		return $target_real;
	}

	/**
	 * Hapus satu berkas backup dari storage/backup
	 *
	 * @param string $filename
	 * @return array ['success' => bool, 'error' => string]
	 */
	public function delete_backup($filename)
	{
		$path = $this->resolve_backup_path($filename);
		if ($path === FALSE)
		{
			return array(
				'success' => FALSE,
				'error'   => 'Berkas backup tidak ditemukan atau tidak valid.',
			);
		}

		if ( ! @unlink($path))
		{
			return array(
				'success' => FALSE,
				'error'   => 'Gagal menghapus berkas backup dari server.',
			);
		}

		return array(
			'success' => TRUE,
			'error'   => '',
		);
	}

	/**
	 * Pertahankan maksimal $keep_limit berkas terbaru dengan awalan nama tertentu dan hapus sisanya
	 *
	 * @param int $keep_limit
	 * @param string $prefix_filter
	 * @return array Daftar nama berkas yang dihapus
	 */
	public function prune_backups($keep_limit = 14, $prefix_filter = 'backup_auto_')
	{
		$keep_limit = max(1, (int)$keep_limit);
		$all_items  = $this->list_backups();
		$matching   = array();

		foreach ($all_items as $item)
		{
			if ($prefix_filter === '' || stripos($item['name'], $prefix_filter) === 0)
			{
				$matching[] = $item;
			}
		}

		$deleted = array();
		if (count($matching) <= $keep_limit)
		{
			return $deleted;
		}

		$to_delete = array_slice($matching, $keep_limit);
		foreach ($to_delete as $old_item)
		{
			if (@unlink($old_item['path']))
			{
				$deleted[] = $old_item['name'];
			}
		}

		return $deleted;
	}

	/**
	 * Validasi berkas SQL (.sql atau .sql.gz) baik dari daftar maupun unggahan sementara
	 *
	 * @param string $filepath
	 * @param string $error
	 * @param string $original_name Opsional nama asli untuk validasi ekstensi unggahan temp
	 * @return bool
	 */
	public function validate_sql_file($filepath, &$error = '', $original_name = '')
	{
		$sql_content = $this->_read_validated_sql_content($filepath, $error, $original_name);
		if ($sql_content === FALSE)
		{
			return FALSE;
		}

		$statements = $this->_split_sql_statements($sql_content);
		return $this->_validate_parsed_statements($statements, $error);
	}

	/**
	 * Jalankan restore database dari berkas SQL yang sudah ada
	 * Otomatis membuat backup pra-restore sebelum eksekusi SQL.
	 *
	 * @param string $filepath Path absolut berkas .sql atau .sql.gz
	 * @param bool $create_pre_backup Buat backup otomatis sebelum restore
	 * @param string $original_name Opsional nama asli jika berkas berasal dari $_FILES['tmp_name']
	 * @return array
	 */
	public function restore_from_file($filepath, $create_pre_backup = TRUE, $original_name = '')
	{
		$error       = '';
		$sql_content = $this->_read_validated_sql_content($filepath, $error, $original_name);
		if ($sql_content === FALSE)
		{
			return array(
				'success'          => FALSE,
				'pre_backup'       => '',
				'statements_count' => 0,
				'error'            => $error,
			);
		}

		$statements = $this->_split_sql_statements($sql_content);
		if ( ! $this->_validate_parsed_statements($statements, $error))
		{
			return array(
				'success'          => FALSE,
				'pre_backup'       => '',
				'statements_count' => 0,
				'error'            => $error,
			);
		}

		// Lepas isi mentah yang besar dari memori segera setelah dipecah menjadi statements
		$sql_content = '';

		$pre_backup_name = '';
		if ($create_pre_backup)
		{
			$pre_res = $this->create_backup('pra_restore', 0);
			if (empty($pre_res['success']))
			{
				return array(
					'success'          => FALSE,
					'pre_backup'       => '',
					'statements_count' => 0,
					'error'            => 'Proses restore dibatalkan karena backup otomatis sebelum restore gagal dibuat: ' . $pre_res['error'],
				);
			}
			$pre_backup_name = $pre_res['file_name'];
		}

		$mysqli = isset($this->CI->db->conn_id) ? $this->CI->db->conn_id : NULL;
		if ( ! ($mysqli instanceof \mysqli))
		{
			return array(
				'success'          => FALSE,
				'pre_backup'       => $pre_backup_name,
				'statements_count' => 0,
				'error'            => 'Koneksi database aktif tidak tersedia untuk proses restore.',
			);
		}

		if (function_exists('set_time_limit'))
		{
			@set_time_limit(0);
		}

		$executed = 0;

		try
		{
			@$mysqli->set_charset('utf8mb4');
			$mysqli->query('SET NAMES utf8mb4');
			$mysqli->query('SET FOREIGN_KEY_CHECKS = 0');

			foreach ($statements as $stmt)
			{
				$res = $mysqli->query($stmt);
				if ($res === FALSE)
				{
					throw new \RuntimeException($mysqli->error ? $mysqli->error : 'Perintah SQL gagal dijalankan.');
				}

				if ($res instanceof \mysqli_result)
				{
					$res->free();
				}

				// Bersihkan multi-result sisa bila ada
				while ($mysqli->more_results() && $mysqli->next_result())
				{
					$extra = $mysqli->store_result();
					if ($extra instanceof \mysqli_result)
					{
						$extra->free();
					}
				}

				$executed++;
			}

			$mysqli->query('SET FOREIGN_KEY_CHECKS = 1');

			return array(
				'success'          => TRUE,
				'pre_backup'       => $pre_backup_name,
				'statements_count' => $executed,
				'error'            => '',
			);
		}
		catch (\Throwable $e)
		{
			try
			{
				$mysqli->query('SET FOREIGN_KEY_CHECKS = 1');
			}
			catch (\Throwable $ignored)
			{
			}

			$err_msg = 'Restore database gagal pada perintah ke-' . ($executed + 1) . '.';
			if ($pre_backup_name !== '')
			{
				$err_msg .= ' Data sebelumnya telah diamankan dalam berkas pra-restore: ' . $pre_backup_name . '.';
			}

			log_message('error', 'Backup_lib restore error: ' . $e->getMessage());

			return array(
				'success'          => FALSE,
				'pre_backup'       => $pre_backup_name,
				'statements_count' => $executed,
				'error'            => $err_msg,
			);
		}
	}

	/**
	 * Baca konten berkas .sql atau .sql.gz dan lakukan pengecekan keamanan awal
	 *
	 * @param string $filepath
	 * @param string $error
	 * @param string $original_name
	 * @return string|false
	 */
	protected function _read_validated_sql_content($filepath, &$error = '', $original_name = '')
	{
		if ( ! is_string($filepath) || $filepath === '' || ! is_file($filepath) || ! is_readable($filepath))
		{
			$error = 'Berkas SQL tidak ditemukan atau tidak dapat dibaca.';
			return FALSE;
		}

		$name_for_ext = $original_name !== '' ? basename($original_name) : basename($filepath);
		if ( ! preg_match('/\.(sql|sql\.gz)$/i', $name_for_ext))
		{
			$error = 'Format berkas harus berupa .sql atau .sql.gz.';
			return FALSE;
		}

		clearstatcache(TRUE, $filepath);
		$filesize = (int)@filesize($filepath);
		if ($filesize <= 0)
		{
			$error = 'Berkas SQL kosong dan tidak dapat diproses.';
			return FALSE;
		}

		if ($filesize > $this->max_upload_size)
		{
			$error = 'Ukuran berkas melebihi batas wajar maksimal (' . $this->format_bytes($this->max_upload_size) . ').';
			return FALSE;
		}

		$is_gzip = (substr(strtolower($name_for_ext), -3) === '.gz');

		if ($is_gzip)
		{
			if ( ! function_exists('gzopen'))
			{
				$error = 'Ekstensi zlib PHP tidak tersedia untuk membaca berkas .sql.gz.';
				return FALSE;
			}

			$fp_raw = @fopen($filepath, 'rb');
			$magic  = $fp_raw ? fread($fp_raw, 2) : '';
			if ($fp_raw)
			{
				fclose($fp_raw);
			}

			if ($magic !== "\x1f\x8b")
			{
				$error = 'Berkas .sql.gz tidak memiliki header arsip gzip yang valid.';
				return FALSE;
			}

			$gz = @gzopen($filepath, 'rb');
			if ( ! $gz)
			{
				$error = 'Gagal membuka arsip .sql.gz.';
				return FALSE;
			}

			$content = '';
			while ( ! gzeof($gz))
			{
				$chunk = gzread($gz, 65536);
				if ($chunk === FALSE)
				{
					gzclose($gz);
					$error = 'Gagal mengekstrak isi berkas .sql.gz.';
					return FALSE;
				}
				$content .= $chunk;

				if (strlen($content) > $this->max_decompressed_size)
				{
					gzclose($gz);
					$error = 'Ukuran isi SQL terdekompresi melebihi batas wajar (' . $this->format_bytes($this->max_decompressed_size) . ').';
					return FALSE;
				}
			}
			gzclose($gz);
		}
		else
		{
			$content = @file_get_contents($filepath);
			if ($content === FALSE)
			{
				$error = 'Gagal membaca isi berkas SQL.';
				return FALSE;
			}
		}

		// Hapus UTF-8 BOM di awal berkas jika ada
		$content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

		if (trim($content) === '')
		{
			$error = 'Berkas SQL tidak mengandung perintah apa pun.';
			return FALSE;
		}

		if (strpos($content, "\0") !== FALSE)
		{
			$error = 'Berkas terdeteksi berisi data biner dan bukan teks SQL yang valid.';
			return FALSE;
		}

		if (function_exists('mb_check_encoding') && ! mb_check_encoding($content, 'UTF-8'))
		{
			$error = 'Pengkodean karakter berkas SQL tidak valid (harus UTF-8).';
			return FALSE;
		}

		return $content;
	}

	/**
	 * Validasi daftar statement SQL hasil parsing
	 *
	 * @param array $statements
	 * @param string $error
	 * @return bool
	 */
	protected function _validate_parsed_statements($statements, &$error = '')
	{
		if (empty($statements))
		{
			$error = 'Berkas tidak berisi perintah SQL yang valid.';
			return FALSE;
		}

		$allowed_prefixes = array(
			'SET',
			'DROP',
			'CREATE',
			'INSERT',
			'REPLACE',
			'ALTER',
			'LOCK',
			'UNLOCK',
			'TRUNCATE',
			'DELETE',
			'UPDATE',
			'START',
			'COMMIT',
			'ROLLBACK',
		);

		$has_structure_or_data = FALSE;

		foreach ($statements as $stmt)
		{
			$trimmed = ltrim($stmt);
			if ($trimmed === '')
			{
				continue;
			}

			// Izinkan komentar kondisional MySQL dari mysqldump (/*!40101 ... */)
			if (strpos($trimmed, '/*!') === 0)
			{
				$upper_unquoted = strtoupper($this->_strip_quoted_literals($trimmed));
				if (preg_match('/\b(CREATE\s+DATABASE|DROP\s+DATABASE|INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD\s+DATA)\b/i', $upper_unquoted))
				{
					$error = 'Berkas SQL mengandung perintah berisiko tinggi yang tidak diizinkan.';
					return FALSE;
				}
				continue;
			}

			if ( ! preg_match('/^([A-Z_]+)/i', $trimmed, $m))
			{
				$error = 'Terdapat sintaks bukan SQL yang valid di dalam berkas.';
				return FALSE;
			}

			$first_keyword = strtoupper($m[1]);
			if ( ! in_array($first_keyword, $allowed_prefixes, TRUE))
			{
				$error = 'Berkas memuat perintah yang tidak dikenali sebagai skrip backup SQL (' . html_escape($first_keyword) . ').';
				return FALSE;
			}

			$unquoted = strtoupper($this->_strip_quoted_literals($trimmed));
			if (preg_match('/\b(CREATE\s+DATABASE|DROP\s+DATABASE|CREATE\s+USER|ALTER\s+USER|DROP\s+USER|GRANT\s+|REVOKE\s+|INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD\s+DATA)\b/i', $unquoted) || preg_match('/^USE\s+/i', trim($unquoted)))
			{
				$error = 'Berkas SQL mengandung perintah lintas database atau sistem yang tidak diizinkan saat restore.';
				return FALSE;
			}

			if (preg_match('/^(CREATE\s+TABLE|CREATE\s+VIEW|DROP\s+TABLE|INSERT\s+INTO|REPLACE\s+INTO)\b/i', $trimmed))
			{
				$has_structure_or_data = TRUE;
			}
		}

		if ( ! $has_structure_or_data)
		{
			$error = 'Berkas tidak berisi struktur tabel (CREATE TABLE) atau data (INSERT INTO) yang valid.';
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Pecah teks SQL menjadi daftar statement dengan menghormati tanda kutip dan komentar
	 *
	 * @param string $sql
	 * @return array
	 */
	protected function _split_sql_statements($sql)
	{
		$statements  = array();
		$len         = strlen($sql);
		$current     = '';
		$in_single   = FALSE;
		$in_double   = FALSE;
		$in_backtick = FALSE;

		for ($i = 0; $i < $len; $i++)
		{
			$ch   = $sql[$i];
			$next = ($i + 1 < $len) ? $sql[$i + 1] : '';

			if ($in_single)
			{
				$current .= $ch;
				if ($ch === '\\' && $next !== '')
				{
					$current .= $next;
					$i++;
				}
				elseif ($ch === "'")
				{
					if ($next === "'")
					{
						$current .= $next;
						$i++;
					}
					else
					{
						$in_single = FALSE;
					}
				}
				continue;
			}

			if ($in_double)
			{
				$current .= $ch;
				if ($ch === '\\' && $next !== '')
				{
					$current .= $next;
					$i++;
				}
				elseif ($ch === '"')
				{
					if ($next === '"')
					{
						$current .= $next;
						$i++;
					}
					else
					{
						$in_double = FALSE;
					}
				}
				continue;
			}

			if ($in_backtick)
			{
				$current .= $ch;
				if ($ch === '`')
				{
					if ($next === '`')
					{
						$current .= $next;
						$i++;
					}
					else
					{
						$in_backtick = FALSE;
					}
				}
				continue;
			}

			// Komentar baris "-- " atau "--\t" atau "--\r\n" atau "--" di EOF
			if ($ch === '-' && $next === '-')
			{
				$after = ($i + 2 < $len) ? $sql[$i + 2] : '';
				if ($after === '' || $after === ' ' || $after === "\t" || $after === "\r" || $after === "\n")
				{
					while ($i < $len && $sql[$i] !== "\n")
					{
						$i++;
					}
					if ($current !== '')
					{
						$current .= ' ';
					}
					continue;
				}
			}

			// Komentar baris "#"
			if ($ch === '#')
			{
				while ($i < $len && $sql[$i] !== "\n")
				{
					$i++;
				}
				if ($current !== '')
				{
					$current .= ' ';
				}
				continue;
			}

			// Komentar blok /* ... */ (kecuali komentar kondisional /*! ... */)
			if ($ch === '/' && $next === '*')
			{
				$third = ($i + 2 < $len) ? $sql[$i + 2] : '';
				if ($third === '!')
				{
					// Pertahankan komentar kondisional /*! ... */ sampai penutup */
					$end_pos = strpos($sql, '*/', $i + 3);
					if ($end_pos === FALSE)
					{
						$current .= substr($sql, $i);
						$i = $len;
					}
					else
					{
						$current .= substr($sql, $i, ($end_pos + 2) - $i);
						$i = $end_pos + 1;
					}
					continue;
				}
				else
				{
					$end_pos = strpos($sql, '*/', $i + 2);
					if ($end_pos === FALSE)
					{
						$i = $len;
					}
					else
					{
						$i = $end_pos + 1;
					}
					if ($current !== '')
					{
						$current .= ' ';
					}
					continue;
				}
			}

			// Pembuka tanda kutip
			if ($ch === "'")
			{
				$in_single = TRUE;
				$current  .= $ch;
				continue;
			}

			if ($ch === '"')
			{
				$in_double = TRUE;
				$current  .= $ch;
				continue;
			}

			if ($ch === '`')
			{
				$in_backtick = TRUE;
				$current    .= $ch;
				continue;
			}

			// Pemisah statement ";"
			if ($ch === ';')
			{
				$trimmed = trim($current);
				if ($trimmed !== '')
				{
					$statements[] = $trimmed;
				}
				$current = '';
				continue;
			}

			$current .= $ch;
		}

		$trimmed = trim($current);
		if ($trimmed !== '')
		{
			$statements[] = $trimmed;
		}

		return $statements;
	}

	/**
	 * Hilangkan isi string dalam tanda kutip agar pemeriksaan kata kunci berbahaya tidak memicu false positive pada data teks
	 *
	 * @param string $stmt
	 * @return string
	 */
	protected function _strip_quoted_literals($stmt)
	{
		$len       = strlen($stmt);
		$out       = '';
		$in_single = FALSE;
		$in_double = FALSE;

		for ($i = 0; $i < $len; $i++)
		{
			$ch   = $stmt[$i];
			$next = ($i + 1 < $len) ? $stmt[$i + 1] : '';

			if ($in_single)
			{
				if ($ch === '\\' && $next !== '')
				{
					$i++;
				}
				elseif ($ch === "'")
				{
					if ($next === "'")
					{
						$i++;
					}
					else
					{
						$in_single = FALSE;
					}
				}
				continue;
			}

			if ($in_double)
			{
				if ($ch === '\\' && $next !== '')
				{
					$i++;
				}
				elseif ($ch === '"')
				{
					if ($next === '"')
					{
						$i++;
					}
					else
					{
						$in_double = FALSE;
					}
				}
				continue;
			}

			if ($ch === "'")
			{
				$in_single = TRUE;
				$out      .= ' ';
				continue;
			}

			if ($ch === '"')
			{
				$in_double = TRUE;
				$out      .= ' ';
				continue;
			}

			$out .= $ch;
		}

		return $out;
	}

	/**
	 * Cari lokasi executable mysqldump di Windows maupun Linux
	 *
	 * @return string
	 */
	protected function _find_mysqldump_binary()
	{
		$is_windows = (DIRECTORY_SEPARATOR === '\\');
		$finder_cmd = $is_windows ? 'where mysqldump 2>NUL' : 'command -v mysqldump 2>/dev/null';

		if ($this->_is_function_enabled('exec'))
		{
			$output = array();
			$code   = 1;
			@exec($finder_cmd, $output, $code);
			if ($code === 0 && ! empty($output[0]))
			{
				$candidate = trim((string)$output[0]);
				if ($candidate !== '' && @is_file($candidate))
				{
					return $candidate;
				}
			}
		}

		// Lokasi umum pada Linux atau Laragon Windows bila tidak masuk PATH Webserver
		$candidates = array();
		if ($is_windows)
		{
			$glob_laragon = @glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe');
			if (is_array($glob_laragon) && ! empty($glob_laragon))
			{
				$candidates = array_merge($candidates, $glob_laragon);
			}
		}
		else
		{
			$candidates = array(
				'/usr/bin/mysqldump',
				'/usr/local/bin/mysqldump',
				'/usr/local/mysql/bin/mysqldump',
				'/opt/homebrew/bin/mysqldump',
			);
		}

		foreach ($candidates as $path)
		{
			if (@is_file($path))
			{
				return $path;
			}
		}

		return '';
	}

	/**
	 * Cek apakah fungsi PHP tertentu tersedia dan tidak diblokir di disable_functions
	 *
	 * @param string $func_name
	 * @return bool
	 */
	protected function _is_function_enabled($func_name)
	{
		if ( ! function_exists($func_name))
		{
			return FALSE;
		}

		$disabled = (string)@ini_get('disable_functions');
		if ($disabled === '')
		{
			return TRUE;
		}

		$list = array_map('trim', explode(',', strtolower($disabled)));
		return ! in_array(strtolower($func_name), $list, TRUE);
	}

	/**
	 * Format ukuran byte menjadi teks yang mudah dibaca (B, KB, MB)
	 *
	 * @param int $bytes
	 * @return string
	 */
	public function format_bytes($bytes)
	{
		$bytes = max(0, (int)$bytes);
		if ($bytes >= 1048576)
		{
			return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
		}
		if ($bytes >= 1024)
		{
			return number_format($bytes / 1024, 1, ',', '.') . ' KB';
		}
		return $bytes . ' B';
	}
}
