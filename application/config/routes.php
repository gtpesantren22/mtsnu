<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'home';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

/* Rute Autentikasi & Profil */
$route['login']  = 'auth/login';
$route['logout'] = 'auth/logout';
$route['profil'] = 'profil/index';
$route['profil/ubah_password'] = 'profil/ubah_password';
$route['profil/simpan_password'] = 'profil/simpan_password';

/* Rute Area Admin & Guru */
$route['admin']               = 'admin/dashboard';
$route['guru']                = 'guru/beranda';
$route['guru/beranda']        = 'guru/beranda/index';
$route['guru/beranda/absen']  = 'guru/beranda/absen';
$route['guru/absen']          = 'guru/beranda/absen';
$route['guru/jadwal']         = 'guru/jadwal/index';
$route['guru/riwayat']        = 'guru/riwayat/index';
$route['guru/jurnal']                 = 'guru/jurnal/index';
$route['guru/jurnal/isi/(:num)']      = 'guru/jurnal/isi/$1';
$route['guru/jurnal/simpan']          = 'guru/jurnal/simpan';
$route['guru/jurnal/lihat/(:num)']    = 'guru/jurnal/lihat/$1';

/* Rute Menu Rekap Kepala Sekolah (Hanya Lihat, Tanpa Koreksi) */
$route['guru/rekap']                         = 'guru/rekap/index';
$route['guru/rekap/jurnal']                  = 'guru/rekap/jurnal';
$route['guru/rekap/siswa']                   = 'guru/rekap/siswa';
$route['guru/rekap/kehadiran-detail/(:num)'] = 'guru/rekap/kehadiran_detail/$1';
$route['guru/rekap/jurnal-detail']           = 'guru/rekap/jurnal_detail';
$route['guru/rekap/siswa-detail/(:num)']     = 'guru/rekap/siswa_detail/$1';
$route['guru/rekap/kehadiran-cetak']         = 'guru/rekap/kehadiran_cetak';
$route['guru/rekap/kehadiran-excel']         = 'guru/rekap/kehadiran_excel';
$route['guru/rekap/jurnal-cetak']            = 'guru/rekap/jurnal_cetak';
$route['guru/rekap/jurnal-excel']            = 'guru/rekap/jurnal_excel';
$route['guru/rekap/siswa-cetak']             = 'guru/rekap/siswa_cetak';
$route['guru/rekap/siswa-excel']             = 'guru/rekap/siswa_excel';

/* Rute Data Pokok: Tahun Pelajaran & Semester (Fitur Tunggal Terpadu) */
$route['admin/tahun-pelajaran']                   = 'admin/tahun_pelajaran/index';
$route['admin/tahun-pelajaran/simpan']            = 'admin/tahun_pelajaran/simpan';
$route['admin/tahun-pelajaran/hapus/(:num)']      = 'admin/tahun_pelajaran/hapus/$1';
$route['admin/tahun-pelajaran/aktifkan/(:num)']   = 'admin/tahun_pelajaran/aktifkan/$1';
$route['admin/semester']                          = 'admin/tahun_pelajaran/index';
$route['admin/tahun-pelajaran/simpan-tp']         = 'admin/tahun_pelajaran/simpan';
$route['admin/tahun-pelajaran/simpan-sem']        = 'admin/tahun_pelajaran/simpan';
$route['admin/tahun-pelajaran/hapus-tp/(:num)']   = 'admin/tahun_pelajaran/hapus/$1';
$route['admin/tahun-pelajaran/hapus-sem/(:num)']  = 'admin/tahun_pelajaran/hapus/$1';
$route['admin/tahun-pelajaran/aktifkan-sem/(:num)']= 'admin/tahun_pelajaran/aktifkan/$1';

/* Rute Data Pokok: Mata Pelajaran */
$route['admin/mapel']               = 'admin/mapel/index';
$route['admin/mapel/simpan']        = 'admin/mapel/simpan';
$route['admin/mapel/hapus/(:num)']  = 'admin/mapel/hapus/$1';

/* Rute Data Pokok: Guru & Pegawai */
$route['admin/guru']                      = 'admin/guru/index';
$route['admin/guru/simpan']               = 'admin/guru/simpan';
$route['admin/guru/toggle-status/(:num)'] = 'admin/guru/toggle_status/$1';
$route['admin/guru/hapus/(:num)']         = 'admin/guru/hapus/$1';

/* Rute Data Pokok: Siswa */
$route['admin/siswa']                    = 'admin/siswa/index';
$route['admin/siswa/simpan']             = 'admin/siswa/simpan';
$route['admin/siswa/get-json/(:num)']    = 'admin/siswa/get_json/$1';
$route['admin/siswa/detail-json/(:num)'] = 'admin/siswa/detail_json/$1';
$route['admin/siswa/hapus/(:num)']       = 'admin/siswa/hapus/$1';
$route['admin/siswa/unduh-qr/(:num)']    = 'admin/siswa/unduh_qr/$1';
$route['admin/siswa/unduh-qr-zip']       = 'admin/siswa/unduh_qr_zip';

/* Rute Kehadiran Siswa (Terminal Scan Gerbang & Pemantauan Harian + Rekap) */
$route['admin/terminal-scan']                    = 'admin/terminal_scan/index';
$route['admin/terminal-scan/proses']             = 'admin/terminal_scan/proses';
$route['admin/terminal-scan/proses-notifikasi']  = 'admin/terminal_scan/proses_notifikasi';
$route['admin/kehadiran-siswa']                  = 'admin/kehadiran_siswa/index';
$route['admin/kehadiran-siswa/get-json/(:num)']  = 'admin/kehadiran_siswa/get_json/$1';
$route['admin/kehadiran-siswa/simpan']           = 'admin/kehadiran_siswa/simpan';
$route['admin/rekap-siswa']                      = 'admin/rekap_siswa/index';
$route['admin/rekap-siswa/detail/(:num)']        = 'admin/rekap_siswa/detail/$1';
$route['admin/rekap-siswa/cetak']                = 'admin/rekap_siswa/cetak';
$route['admin/rekap-siswa/excel']                = 'admin/rekap_siswa/excel';
$route['admin/notifikasi-wa']                    = 'admin/notifikasi_wa/index';
$route['admin/notifikasi-wa/kirim-ulang/(:num)'] = 'admin/notifikasi_wa/kirim_ulang/$1';

/* Rute Data Pokok: Rombongan Belajar (Kelas) & Penempatan Siswa */
$route['admin/kelas']                          = 'admin/kelas/index';
$route['admin/kelas/simpan']                   = 'admin/kelas/simpan';
$route['admin/kelas/get-json/(:num)']          = 'admin/kelas/get_json/$1';
$route['admin/kelas/hapus/(:num)']             = 'admin/kelas/hapus/$1';
$route['admin/kelas/detail/(:num)']            = 'admin/kelas/detail/$1';
$route['admin/kelas/tambah-siswa']             = 'admin/kelas/tambah_siswa';
$route['admin/kelas/pindah-siswa']             = 'admin/kelas/pindah_siswa';
$route['admin/kelas/keluarkan-siswa']          = 'admin/kelas/keluarkan_siswa';

/* Rute Manajemen User & Reset Akun */
$route['admin/users']                          = 'admin/users/index';
$route['admin/users/simpan-admin']             = 'admin/users/simpan_admin';
$route['admin/users/ubah-role/(:num)']         = 'admin/users/ubah_role/$1';
$route['admin/users/toggle-status/(:num)']     = 'admin/users/toggle_status/$1';
$route['admin/users/reset-password/(:num)']    = 'admin/users/reset_password/$1';
$route['admin/users/reset-perangkat/(:num)']   = 'admin/users/reset_perangkat/$1';
$route['admin/users/hapus-admin/(:num)']       = 'admin/users/hapus_admin/$1';

/* Rute Jadwal Pelajaran (Semester Aktif) */
$route['admin/jadwal']                         = 'admin/jadwal/index';
$route['admin/jadwal/simpan']                  = 'admin/jadwal/simpan';
$route['admin/jadwal/get-json/(:num)']         = 'admin/jadwal/get_json/$1';
$route['admin/jadwal/hapus/(:num)']            = 'admin/jadwal/hapus/$1';

/* Rute Kehadiran: Izin, Sakit, Dinas, Koreksi Absen & Guru Pengganti */
$route['admin/absensi']                        = 'admin/absensi/index';
$route['admin/absensi/simpan-izin']            = 'admin/absensi/simpan_izin';
$route['admin/absensi/simpan-koreksi']         = 'admin/absensi/simpan_koreksi';
$route['admin/absensi/hapus/(:num)']           = 'admin/absensi/hapus/$1';

$route['admin/pengganti']                      = 'admin/pengganti/index';
$route['admin/pengganti/jadwal-tanggal']       = 'admin/pengganti/jadwal_tanggal';
$route['admin/pengganti/get-json/(:num)']      = 'admin/pengganti/get_json/$1';
$route['admin/pengganti/simpan']               = 'admin/pengganti/simpan';
$route['admin/pengganti/hapus/(:num)']         = 'admin/pengganti/hapus/$1';

/* Rute Rekapitulasi (Kehadiran Guru & Jurnal KBM + Koreksi Admin + Ekspor) */
$route['admin/rekap-kehadiran']                = 'admin/rekap_kehadiran/index';
$route['admin/rekap-kehadiran/detail/(:num)']  = 'admin/rekap_kehadiran/detail/$1';
$route['admin/rekap-kehadiran/cetak']          = 'admin/rekap_kehadiran/cetak';
$route['admin/rekap-kehadiran/excel']          = 'admin/rekap_kehadiran/excel';

$route['admin/rekap-jurnal']                   = 'admin/rekap_jurnal/index';
$route['admin/rekap-jurnal/detail']            = 'admin/rekap_jurnal/detail';
$route['admin/rekap-jurnal/koreksi']           = 'admin/rekap_jurnal/koreksi';
$route['admin/rekap-jurnal/simpan-koreksi']    = 'admin/rekap_jurnal/simpan_koreksi';
$route['admin/rekap-jurnal/cetak']             = 'admin/rekap_jurnal/cetak';
$route['admin/rekap-jurnal/excel']             = 'admin/rekap_jurnal/excel';

/* Rute Riwayat Aktivitas / Log (Khusus Admin Utama) */
$route['admin/log']                            = 'admin/log/index';

/* Rute Backup & Restore Database (Khusus Admin Utama & Endpoint Cron) */
$route['admin/backup']                         = 'admin/backup/index';
$route['admin/backup/buat']                    = 'admin/backup/buat';
$route['admin/backup/unduh']                   = 'admin/backup/unduh';
$route['admin/backup/hapus']                   = 'admin/backup/hapus';
$route['admin/backup/restore']                 = 'admin/backup/restore';
$route['admin/backup/reset-token']             = 'admin/backup/reset_token';
$route['cron/backup']                          = 'cron_backup/index';

/* Rute Pengaturan Aplikasi (Khusus Admin Utama) */
$route['admin/pengaturan']                     = 'admin/pengaturan/index';
$route['admin/pengaturan/simpan']              = 'admin/pengaturan/simpan';
$route['admin/pengaturan/wa-status']           = 'admin/pengaturan/wa_status';
$route['admin/pengaturan/wa-qr']               = 'admin/pengaturan/wa_qr';
$route['admin/pengaturan/wa-test']             = 'admin/pengaturan/wa_test';
$route['admin/pengaturan/wa-test-grup']        = 'admin/pengaturan/wa_test_grup';
$route['admin/pengaturan/wa-rekap-manual']     = 'admin/pengaturan/wa_rekap_manual';

/* Rute Kalender Hari Libur (Khusus Admin Utama) */
$route['admin/libur']                          = 'admin/hari_libur/index';
$route['admin/libur/simpan']                   = 'admin/hari_libur/simpan';
$route['admin/libur/get-json/(:num)']          = 'admin/hari_libur/get_json/$1';
$route['admin/libur/hapus/(:num)']             = 'admin/hari_libur/hapus/$1';

/* Rute Layar Presensi QR Sekolah (Admin Utama & Admin) */
$route['admin/layar-qr']                       = 'admin/layar_qr/index';
$route['admin/layar-qr/status']                = 'admin/layar_qr/status';
$route['admin/layar-kode']                     = 'admin/layar_qr/index';
$route['admin/layar-kode/status']              = 'admin/layar_qr/status';

/* Rute Pengujian Mode Development */
$route['galeri'] = 'galeri/index';
