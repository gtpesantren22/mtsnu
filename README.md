# Aplikasi Absensi Guru & Jurnal KBM MTs NU

Aplikasi sistem informasi terpadu untuk pencatatan presensi kehadiran guru dan kepala sekolah (datang dan pulang dengan kode QR harian dan kunci perangkat) serta pengelolaan jurnal Kegiatan Belajar Mengajar (KBM) per sesi dan absensi siswa per jam pelajaran pada madrasah.

Dibangun dengan kerangka kerja **CodeIgniter 3.1.13**, antarmuka terstandar **Tailwind CSS**, tipografi lokal mandiri **Inter**, dan kompatibel dengan **PHP 7.4 hingga PHP 8.1**.

---

## 1. Kebutuhan Server & Lingkungan

Aplikasi dirancang agar dapat berjalan lancar pada server lokal (**Laragon / XAMPP**) maupun **Shared Hosting** (cPanel, DirectAdmin, Plesk) serta **VPS** (Ubuntu / Debian / CentOS / Rocky Linux):

- **PHP Runtime:** Versi **7.4**, **8.0**, atau **8.1** (direkomendasikan PHP 8.0 atau 8.1).
- **Ekstensi PHP Wajib:**
  - `mysqli` (Koneksi database MySQL/MariaDB)
  - `mbstring` (Manipulasi string multibyte dan nama)
  - `gd` (Pengolahan foto profil guru & penyesuaian ukuran berkas)
  - `json` (Dukungan API lokal dan decoding QR)
  - `fileinfo` (Validasi MIME-type berkas unggahan)
- **Web Server:**
  - **Apache:** Modul `mod_rewrite` dan `mod_headers` aktif (untuk URL ramah tanpa `index.php` dan proteksi header).
  - **Nginx:** Memerlukan konfigurasi `try_files $uri $uri/ /index.php?$query_string;`.
- **Database Engine:** MySQL **5.7+** atau MariaDB **10.3+** dengan kolasi `utf8mb4_unicode_ci` / `utf8mb4_general_ci`.
- **Protokol HTTPS (Sangat Penting):**
  - **Wajib HTTPS** pada server produksi karena browser modern (Chrome Android, Safari iOS) **hanya mengizinkan akses kamera HP untuk pemindaian QR melalui koneksi aman HTTPS**. Pada lingkungan lokal Laragon (`localhost`), akses kamera diizinkan sebagai pengecualian browser standar.

---

## 2. Struktur Konfigurasi Terisolasi

Konfigurasi aplikasi mengadopsi prinsip isolasi penuh (*12-Factor App*). File konfigurasi sensitif tidak dimasukkan ke repositori Git (`.gitignore`):

| File Template | File Aktif Lokal | Keterangan |
|---|---|---|
| `environment.example.php` | `environment.local.php` | Menentukan lingkungan: `'production'`, `'development'`, atau `'testing'` |
| `application/config/config.example.php` | `application/config/config.local.php` | Menentukan `base_url`, nama sesi, dan pengaturan proxy reverse SSL |
| `application/config/database.example.php` | `application/config/database.local.php` | Menentukan koneksi MySQL: hostname, username, password, dan nama database |

Jika file `.local.php` belum ada, sistem akan membaca nilai default bawaan. Di server produksi, selalu buat file-file `.local.php` tersebut.

---

## 3. Panduan Instalasi di Shared Hosting (cPanel / DirectAdmin)

1. **Unggah Berkas Aplikasi:**
   - Ekstrak seluruh isi repositori ke folder target di hosting (misalnya `public_html/` atau subdomain `absensi.mtsnu.sch.id`).
2. **Buat Database MySQL:**
   - Buka cPanel / DirectAdmin -> **MySQL Databases**.
   - Buat database baru (contoh: `u1234567_mtsnu`).
   - Buat user database baru dan berikan seluruh hak akses (*ALL PRIVILEGES*) ke database tersebut.
3. **Konfigurasi Lingkungan (`environment.local.php`):**
   - Buat file `environment.local.php` pada folder root (sejajar dengan `index.php`):
     ```php
     <?php
     defined('ENVIRONMENT') OR define('ENVIRONMENT', 'production');
     ```
   - *Pada mode `production`, rute migrasi publik dan halaman percontohan otomatis dimatikan demi keamanan.*
4. **Konfigurasi Database (`application/config/database.local.php`):**
   - Buat file `application/config/database.local.php`:
     ```php
     <?php
     defined('BASEPATH') OR exit('No direct script access allowed');

     $db['default']['hostname'] = 'localhost';
     $db['default']['username'] = 'u1234567_dbuser';
     $db['default']['password'] = 'PasswordKuatDatabase2026!';
     $db['default']['database'] = 'u1234567_mtsnu';
     ```
5. **Konfigurasi Base URL (`application/config/config.local.php`):**
   - Buat file `application/config/config.local.php`:
     ```php
     <?php
     defined('BASEPATH') OR exit('No direct script access allowed');

     $config['base_url'] = 'https://absensi.mtsnu.sch.id/';
     ```
6. **Izin Akses Folder (*Folder Permissions*):**
   - Pastikan folder berikut memiliki hak tulis (CHMOD `755` atau `775`):
     - `storage/backup/`
     - `storage/logs/`
     - `storage/sessions/`
     - `uploads/guru/`
     - `uploads/logo/`

---

## 4. Eksekusi Migrasi & Seeder Utama

Database dikelola penuh melalui migrasi CodeIgniter 3 (`application/migrations/`):
- `20261108000001_init_schema.php` (18 tabel inti, foreign keys, indeks unik anti-bentrok).
- `20261109000002_production_indexes_and_foto.php` (17 indeks performa query rekap & kolom foto profil guru).

### Cara Menjalankan di Server Lokal (Laragon / Terminal VPS):
Buka terminal pada direktori proyek (`c:\laragon\www\mtsnu`), jalankan perintah:

1. **Jalankan Migrasi Database:**
   ```bash
   php index.php migrate
   ```
2. **Jalankan Seeder Utama (HANYA INI UNTUK SERVER PRODUKSI):**
   ```bash
   php index.php migrate seed
   ```
   *Perintah ini akan membuat akun Admin Utama pertama (`admin`) dan pengaturan awal lembaga.*

### Cara Menjalankan di Shared Hosting (Melalui Browser Sementara):
Jika tidak memiliki akses terminal SSH di cPanel:
1. Pastikan `environment.local.php` disetel ke `'development'` untuk sementara.
2. Buka browser: `https://domain-anda.sch.id/migrate`
3. Jalankan Seeder Utama: `https://domain-anda.sch.id/migrate/seed`
4. **KEMBALIKAN** isi `environment.local.php` menjadi `'production'` agar URL `/migrate` langsung tertutup rapat (`404 Not Found`).

> [!WARNING]
> **PERINGATAN KERAS UNTUK SERVER PRODUKSI:**
> 1. **JANGAN PERNAH** menjalankan `php index.php migrate seed_dummy` di server produksi sekolah! Perintah tersebut hanya untuk demonstrasi lokal dan akan mengotori database dengan akun fiktif.
> 2. **JANGAN PERNAH** menjalankan `php index.php migrate reset` di server produksi! Perintah tersebut akan menghapus (*drop*) seluruh tabel dan melenyapkan data madrasah.

---

## 5. Akun Awal & Prosedur Login Pertama

Setelah Seeder Utama dijalankan, sistem memiliki satu akun Admin Utama:

- **Username:** `admin`
- **Kata Sandi Awal:** `AdminMtsNU2026!`
- **Peran Akses:** `admin_utama` (Akses penuh ke seluruh menu administratif)

### Prosedur Wajib Ganti Password:
Akun awal ini ditandai secara permanen dengan bendera `wajib_ganti_password = 1`. 
1. Saat Admin Utama login pertama kali di `https://domain-anda.sch.id/login`, sistem akan memverifikasi kredensial dan **langsung mengarahkan ke halaman Ubah Kata Sandi** (`/profil`).
2. Admin Utama **wajib mengganti kata sandi awal dengan kata sandi baru yang kuat dan rahasia** (minimal 6 karakter).
3. Seluruh navigasi ke menu lain akan diblokir hingga kata sandi berhasil diperbarui.
4. Setelah berhasil disimpan, bendera `wajib_ganti_password` dicabut dan Admin Utama dapat mengakses Dashboard.

---

## 6. Kompilasi Aset Tailwind CSS (Offline Ready)

Seluruh komponen tampilan telah dikompilasi secara mandiri ke dalam berkas [`assets/css/app.css`](file:///c:/laragon/www/mtsnu/assets/css/app.css). Server produksi **TIDAK MEMERLUKAN Node.js, npm, atau koneksi internet**.

Jika pengembang ingin memodifikasi token desain pada [`tailwind.config.js`](file:///c:/laragon/www/mtsnu/tailwind.config.js) atau stylesheet [`src/input.css`](file:///c:/laragon/www/mtsnu/src/input.css):

```bash
# Instalasi dependensi Tailwind CLI (khusus komputer pengembang)
npm install

# Kompilasi minifikasi untuk rilis produksi
npm run build:css

# Mode pantau otomatis saat pengkodean tampilan
npm run watch:css
```

---

## 7. Konfigurasi Cadangan Otomatis (Cron Backup)

Sistem dilengkapi pustaka cadangan otomatis [`Backup_lib`](file:///c:/laragon/www/mtsnu/application/libraries/Backup_lib.php) yang mendukung ekspor terkompresi `.sql` / `.sql.gz` dengan rotasi retensi **14 berkas cadangan otomatis terbaru**:

### Metode A: Melalui CLI Server (VPS / Crontab Hosting)
Jadwalkan perintah berikut pada crontab server (dijalankan setiap hari pukul 02.00 dini hari):
```bash
0 2 * * * php /home/u1234567/public_html/index.php cron_backup >/dev/null 2>&1
```

### Metode B: Melalui URL Ber-Token Rahasia (cPanel Cron Jobs)
Pada cPanel menu **Cron Jobs**, tambahkan tugas cron harian menggunakan perintah `curl`:
```bash
0 2 * * * curl -sS "https://absensi.mtsnu.sch.id/cron/backup?token=TOKEN_RAHASIA_ANDA" >/dev/null 2>&1
```
*Token rahasia acak dapat dilihat atau diperbarui kapan saja oleh Admin Utama di menu **Backup & Restore** (`/admin/backup`).*

---

## 8. Panduan Memperbarui Aplikasi (*Update*)

Untuk memperbarui kode aplikasi di kemudian hari tanpa risiko kehilangan data atau konfigurasi sekolah:

1. **Lakukan Backup Database:**
   - Masuk sebagai Admin Utama -> Buka menu **Backup & Restore** -> Klik **Backup Sekarang** dan unduh salinan `.sql`-nya ke komputer Anda.
2. **Unduh Salinan Cadangan Berkas Unggahan:**
   - Salin (*backup*) folder `uploads/` dan `storage/backup/`.
3. **Perbarui Berkas Kode:**
   - Timpa folder `application/`, `system/`, `assets/`, dan file `index.php`.
   - **JANGAN MENIMPA FILE BERIKUT:**
     - `environment.local.php`
     - `application/config/config.local.php`
     - `application/config/database.local.php`
     - Folder `uploads/` (berisi foto profil guru dan logo sekolah)
     - Folder `storage/` (berisi cadangan database dan log)
4. **Jalankan Migrasi Database Tambahan:**
   - Jalankan terminal: `php index.php migrate` (akan menerapkan migrasi baru secara idempoten tanpa merusak data lama).
5. **Periksa Status Sistem:**
   - Masuk ke aplikasi dan pastikan seluruh fitur berjalan normal.

---

## 9. Ringkasan Fitur Utama Berdasarkan Peran

- **Admin Utama:** Akses penuh seluruh sistem, manajemen pengguna, penugasan peran admin, reset kunci perangkat, pengaturan jam masuk/pulang/toleransi, hari libur kalender, layar presensi QR TU, log riwayat aktivitas audit, serta backup & restore database.
- **Admin (Staf TU):** Manajemen data pokok (tahun ajaran, guru, siswa, rombel kelas, jadwal), input izin/sakit/dinas, koreksi absensi guru, penunjukan guru pengganti, rekapitulasi kehadiran dan jurnal KBM, ekspor cetak & Excel, dan layar presensi QR.
- **Guru Pengajar:** Presensi mandiri (pindai QR datang dan pulang dari layar madrasah), penguncian satu perangkat (*device lock*), jurnal mengajar per sesi jam pelajaran (terpadu dengan absensi siswa H/S/I/A), pemantauan jadwal mengajar mingguan, riwayat kehadiran pribadi, dan profil akun.
- **Kepala Sekolah:** Dashboard ringkasan presensi harian guru madrasah, presensi mandiri datang/pulang, rekap kehadiran dan jurnal KBM seluruh guru (hanya lihat / tanpa koreksi), dan riwayat pribadi.

---

&copy; 2026 MTs Nahdlatul Ulama. Hak cipta dilindungi undang-undang.
