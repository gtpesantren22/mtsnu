<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * File Konfigurasi Lokal (Contoh)
 *
 * Salin file ini menjadi config.local.php dan sesuaikan base_url dengan
 * alamat domain/virtualhost atau folder di web server Anda.
 * Pada server produksi, wajib gunakan HTTPS agar kamera pemindai QR berfungsi,
 * serta isi encryption_key dengan string acak panjang yang aman.
 * File config.local.php diabaikan oleh git (.gitignore).
 */

$config['base_url'] = 'http://localhost/mtsnu/';
// Di produksi, aktifkan dan sesuaikan baris di bawah ini:
// $config['base_url'] = 'https://absensi.sekolah.sch.id/';
// $config['encryption_key'] = 'ganti-dengan-string-acak-minimal-32-karakter-unik';


