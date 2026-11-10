<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Welcome Controller
 * Controller halaman placeholder untuk memverifikasi kesiapan kerangka kerja:
 * CodeIgniter 3, MY_Controller, Tailwind CSS, Font Inter, dan Skema Database.
 */
#[\AllowDynamicProperties]
class Welcome extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// Halaman diagnostik kerangka hanya dapat diakses pada mode development
		if (ENVIRONMENT !== 'development')
		{
			show_404();
			exit;
		}
	}

	public function index()
	{
		// Cek status koneksi dan skema database secara aman
		$db_status = 'Belum Terhubung';
		$migration_version = 'Belum Ada';
		$table_count = 0;

		$db_file = APPPATH . 'config/database.local.php';
		if (file_exists($db_file))
		{
			// Suppress potential connection warnings gracefully if MySQL is not started yet
			$this->load->database('', FALSE, TRUE);
			if (isset($this->db) && $this->db->conn_id)
			{
				$db_status = 'Terhubung (' . $this->db->database . ')';
				$tables = $this->db->list_tables();
				$table_count = count($tables);
				if ($this->db->table_exists('migrations'))
				{
					$row = $this->db->select('version')->get('migrations')->row();
					if ($row && $row->version)
					{
						$migration_version = $row->version;
					}
				}
			}
		}

		$data = array(
			'title'                  => 'Kerangka Kerja Aplikasi Siap',
			'ci_version'             => CI_VERSION,
			'php_version'            => PHP_VERSION,
			'timezone'               => date_default_timezone_get(),
			'server_time'            => date('d-m-Y H:i:s T'),
			'base_url'               => config_item('base_url'),
			'csrf_status'            => config_item('csrf_protection') ? 'Aktif' : 'Nonaktif',
			'csrf_token_name'        => config_item('csrf_token_name'),
			'session_driver'         => config_item('sess_driver'),
			'session_save_path'      => config_item('sess_save_path'),
			'config_local_exists'    => file_exists(APPPATH . 'config/config.local.php'),
			'database_local_exists'  => file_exists(APPPATH . 'config/database.local.php'),
			'storage_protected'      => file_exists(FCPATH . 'storage/.htaccess'),
			'css_built'              => file_exists(FCPATH . 'assets/css/app.css'),
			'db_status'              => $db_status,
			'migration_version'      => $migration_version,
			'table_count'            => $table_count,
		);

		$this->render('welcome_message', $data);
	}
}
