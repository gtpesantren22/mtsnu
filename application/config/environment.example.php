<?php
/**
 * Konfigurasi Lingkungan Aplikasi (Contoh)
 *
 * Salin file ini menjadi application/config/environment.local.php
 * pada server produksi / shared hosting jika Anda tidak menggunakan
 * directive `SetEnv CI_ENV production` di Apache / cPanel.
 * File environment.local.php diabaikan oleh Git (.gitignore).
 *
 * Pilihan nilai:
 * - 'development' : Menampilkan error untuk pengembangan lokal
 * - 'testing'     : Menyembunyikan error di layar
 * - 'production'  : Mode produksi (error disembunyikan, ditulis ke storage/logs)
 */

$_SERVER['CI_ENV'] = 'production';

