<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Konfigurasi Database Lokal (Contoh)
 *
 * Salin file ini menjadi database.local.php dan sesuaikan dengan kredensial
 * MySQL / MariaDB lokal Anda.
 * File database.local.php masuk dalam .gitignore agar kredensial tidak bocor.
 */

$db['default']['hostname'] = 'localhost';
$db['default']['username'] = 'root';
$db['default']['password'] = '';
$db['default']['database'] = 'mtsnu';
$db['default']['dbdriver'] = 'mysqli';
$db['default']['dbprefix'] = '';
$db['default']['pconnect'] = FALSE;
$db['default']['db_debug'] = (ENVIRONMENT !== 'production');
$db['default']['cache_on'] = FALSE;
$db['default']['cachedir'] = '';
$db['default']['char_set'] = 'utf8mb4';
$db['default']['dbcollat'] = 'utf8mb4_unicode_ci';
$db['default']['swap_pre'] = '';
$db['default']['encrypt'] = FALSE;
$db['default']['compress'] = FALSE;
$db['default']['stricton'] = FALSE;
$db['default']['failover'] = array();
$db['default']['save_queries'] = TRUE;

