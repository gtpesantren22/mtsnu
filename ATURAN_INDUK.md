# Aturan Induk: Aplikasi Absensi Guru & Jurnal KBM

Simpan dokumen ini di root proyek sebagai **ATURAN_INDUK.md**. Setiap prompt tahap meminta AI membacanya lebih dulu. Jika sebuah prompt tahap bertentangan dengan dokumen ini, ikuti dokumen ini dan laporkan pertentangannya.

## 1. Ringkasan Proyek

Aplikasi web untuk mencatat kehadiran guru dan kepala sekolah (datang dan pulang), serta jurnal KBM (absensi siswa dan materi per jam pelajaran). Skala awal sekitar 20 guru dan 100 siswa. Guru dan kepala sekolah memakai HP. Admin memakai komputer atau HP. Bahasa tampilan: Indonesia.

## 2. Teknologi

- **Backend:** CodeIgniter 3.1.x (pola MVC), PHP 7.4 sampai 8.1 (sesuaikan dengan hosting)
- **Database:** MySQL atau MariaDB, utf8mb4, terpusat, dikelola dengan Migration CI3
- **Tampilan:** Tailwind CSS lewat CLI. Hasil build (assets/css/app.css) ikut disimpan di proyek, **tanpa CDN di produksi**, jadi server tidak butuh Node.js
- **JavaScript:** vanilla JS seperlunya, tanpa framework. Pemindai QR (misalnya jsQR atau html5-qrcode) dan pembuat QR (misalnya qrcode.js) disimpan lokal di assets/js, tanpa CDN
- **Ikon:** Heroicons (garis) sebagai SVG inline. **Font:** Inter, disimpan lokal
- **Ekspor:** cetak lewat halaman siap print (bisa disimpan sebagai PDF dari browser) dan Excel. Pakai PhpSpreadsheet jika Composer tersedia, jika tidak pakai CSV UTF-8
- **Zona waktu:** Asia/Jakarta di PHP dan MySQL. Jam server adalah acuan, tidak pernah jam dari HP

## 3. Struktur Proyek

```text
application/
  core/         MY_Controller (Admin_Controller, Guru_Controller)
  controllers/  Auth.php, admin/..., guru/...
  models/       satu model per tabel utama
  libraries/    Auth_lib, Activity_log, Absensi_lib, Backup_lib
  helpers/      tanggal_helper, ui_helper
  views/        layouts/, partials/, auth/, admin/, guru/
  migrations/   satu file per perubahan skema
assets/         css/app.css (hasil build), js/, fonts/, img/
src/input.css, tailwind.config.js
storage/        backup/, logs/  (di luar akses publik)
```

Penamaan: snake_case untuk tabel, kolom, file, dan fungsi. Nama tabel mengikuti ERD (Bahasa Indonesia). Controller tipis, query hanya di model, view tanpa query.

## 4. Peran dan Hak Akses

Nilai `users.role`: `admin_utama`, `admin`, `guru`, `kepsek`. Hak akses dicek di base controller, bukan hanya dengan menyembunyikan menu.

| Fitur                                | Admin Utama | Admin                                                            | Guru          | Kepala Sekolah     |
| ------------------------------------ | ----------- | ---------------------------------------------------------------- | ------------- | ------------------ |
| Data pokok, jadwal                   | Ya          | Ya                                                               | Tidak         | Tidak              |
| Kehadiran (izin, pengganti, koreksi) | Ya          | Ya                                                               | Tidak         | Tidak              |
| Rekap kehadiran dan jurnal           | Semua       | Semua                                                            | Milik sendiri | Semua, hanya lihat |
| Absen datang dan pulang              | Tidak       | Tidak                                                            | Ya            | Ya                 |
| Jurnal dan absensi siswa             | Koreksi     | Koreksi                                                          | Ya            | Tidak              |
| Pengaturan dan hari libur            | Ya          | Tidak                                                            | Tidak         | Tidak              |
| Manajemen user                       | Semua akun  | Hanya reset password dan kunci perangkat guru dan kepala sekolah | Tidak         | Tidak              |
| Riwayat aktivitas                    | Ya          | Tidak                                                            | Tidak         | Tidak              |
| Backup dan restore                   | Ya          | Tidak                                                            | Tidak         | Tidak              |

Pembagian ini adalah asumsi awal dan bisa disesuaikan setelah dibahas dengan client.

## 5. Database

Gunakan ERD yang sudah disepakati (dokumen Rancangan Database), dengan tambahan:

- `users.role` bernilai admin_utama, admin, guru, kepsek
- `log_aktivitas`: id, user_id, aksi, modul, data_id, keterangan, ip, user_agent, dibuat_pada
- `login_attempt`: id, username, ip, waktu (untuk membatasi percobaan login)
- `siswa` ditambah alamat, nama_bapak, nama_ibu, no_hp_bapak, no_hp_ibu
- `kode_harian` menyimpan QR sekali pakai: kode unik 10 karakter huruf dan angka (isi QR), status belum_dipakai atau sudah_dipakai, dipakai_oleh, jenis_absen, dipakai_pada

Aturan: pakai foreign key dan indeks unik dari ERD. Data yang sudah dipakai tidak boleh dihapus (tolak dengan pesan jelas, atau nonaktifkan). Semua perubahan skema lewat file migrasi.

## 6. Aturan Bisnis

1. Satu semester berstatus aktif. Jadwal, absensi, dan jurnal mengacu ke semester aktif.
2. Absen datang dan pulang masing-masing satu kali per hari (indeks unik guru_id + tanggal).
3. Status Hadir atau Terlambat otomatis dari jam masuk dan toleransi di pengaturan. Alpa **dihitung saat rekap**, tidak disimpan: hari kerja, bukan hari libur, dan tidak ada data absensi.
4. Semua guru dan kepala sekolah wajib absen, termasuk yang tidak punya jadwal hari itu.
5. Hari libur dan hari non-kerja: tombol absen nonaktif, jadwal tidak tampil, tidak dihitung alpa.
6. **QR sekali pakai.** Layar sekolah menampilkan satu QR yang isinya string acak 10 karakter (huruf dan angka, dibuat dengan random_bytes). Satu QR hanya berlaku untuk satu kali absen, oleh guru atau kepala sekolah mana pun, untuk datang maupun pulang. Guru memindai QR dengan kamera dari dalam aplikasi, tanpa kolom isian kode manual. Begitu berhasil, QR langsung kedaluwarsa dan layar sekolah otomatis menampilkan QR baru. Pemakaian harus atomik: UPDATE ... WHERE status = 'belum_dipakai', lalu cek jumlah baris yang berubah.
7. **Kunci perangkat.** Satu akun guru atau kepala sekolah terikat ke satu perangkat. Login dari perangkat lain ditolak sampai di-reset.
8. Kedua pengaman di atas bisa diaktifkan atau dimatikan di pengaturan.
9. **Jurnal terkunci sebelum absen datang.** Jurnal bisa dibuat dan diubah guru sampai 23.59 pada tanggal yang sama. Setelah berganti tanggal, hanya admin yang bisa mengoreksi.
10. Jurnal menyimpan salinan kelas, mapel, dan jam ke- saat disimpan. Perubahan jadwal tidak mengubah jurnal lama.
11. Daftar siswa pada jurnal diambil dari kelas_siswa yang berlaku pada tanggal jurnal (tgl_masuk dan tgl_keluar). Siswa pindah atau keluar tidak dihapus, hanya diberi tanggal keluar dan status.
12. Guru pengganti diatur admin per tanggal dan per jam. Jadwal asli tidak berubah.
13. Izin, sakit, dan dinas guru diinput admin. Absen yang lupa, atau yang gagal karena kamera tidak bisa dipakai, dikoreksi admin dengan keterangan dan tercatat di log.
14. Jadwal tidak boleh bentrok: satu guru tidak di dua kelas pada jam yang sama, satu kelas tidak punya dua guru pada jam yang sama.
15. Kepala sekolah tidak punya jadwal dan jurnal.

## 7. Keamanan

- Login dengan username dan password. Password disimpan dengan password_hash (bcrypt). Ada logout, dan sesi dibuat ulang saat login.
- Batasi percobaan login: misalnya 5 kali gagal, tunggu 10 menit (pakai login_attempt).
- Aktifkan proteksi CSRF CI3 untuk semua form. Semua output di view memakai html_escape. Semua query lewat Query Builder atau binding.
- Validasi input dengan form_validation di server, bukan hanya di browser.
- Pengecekan peran di base controller untuk setiap halaman dan setiap aksi (tambah, ubah, hapus, ekspor).
- Folder storage (backup dan log) berada di luar akses publik. Tambahkan .htaccess untuk menutup application, system, dan storage.
- Mode produksi: tampilan error dimatikan, error ditulis ke log. Kredensial database tidak di-commit (gunakan file konfigurasi lokal yang diabaikan git).
- Jam datang dan pulang selalu dari server. Pesan error tidak membocorkan detail teknis.
- Pakai HTTPS di produksi. Ini wajib, karena browser hanya mengizinkan akses kamera lewat HTTPS.

## 8. Activity Log (Riwayat Aktivitas)

Satu fitur, satu menu: **Riwayat Aktivitas**. Pencatatan lewat satu library (Activity_log), dipanggil dari controller atau model, tidak ditulis ulang di tiap tempat.

Yang dicatat: login berhasil dan gagal, logout, tambah, ubah, dan hapus data, koreksi absen, koreksi jurnal, reset password dan kunci perangkat, ubah pengaturan, backup, restore.

Tidak dicatat: absen datang dan pulang serta pengisian jurnal biasa oleh guru (datanya sendiri sudah menjadi riwayat). Yang dicatat hanya koreksi oleh admin.

Halaman log: hanya Admin Utama, ada filter tanggal dan pengguna, satu kolom pencarian, dan tidak bisa diedit atau dihapus.

## 9. Backup dan Restore

Satu menu: **Backup & Restore**, hanya untuk Admin Utama.

- Backup manual: satu tombol, hasilnya file .sql (atau .sql.gz) di storage/backup dengan nama bertanggal. Pakai mysqldump jika tersedia, jika tidak pakai ekspor lewat PHP.
- Daftar file backup: nama, ukuran, tanggal, unduh, hapus.
- Restore: dari file di daftar atau unggahan, dengan konfirmasi dua langkah. Sebelum restore, sistem otomatis membuat backup baru.
- Backup otomatis: endpoint CLI atau URL ber-token untuk cron. Simpan N backup terakhir (default 14) dan hapus yang lebih lama. Jika hosting tidak mendukung cron, tampilkan petunjuk dan andalkan backup manual.
- Semua aksi dicatat di Activity Log.

## 10. Sistem Desain

Biru dan putih, gaya Tailwind: kartu membulat, bayangan halus, ikon garis, font Inter. Kecuali disebut lain, ukuran dan warna di bawah wajib dipakai dan dijadikan token di tailwind.config.js.

| Token        | Nilai                                                     | Pemakaian                                                                |
| ------------ | --------------------------------------------------------- | ------------------------------------------------------------------------ |
| primary      | #0083C6                                                   | Area besar dengan teks besar dan tebal (header halaman guru, angka kode) |
| primary-dark | #006CA8                                                   | Tombol, menu aktif, tautan, teks kecil di atas putih, sidebar admin      |
| primary-deep | #00598A                                                   | Label kecil di atas header biru                                          |
| primary-soft | #E0F2FE dengan teks #0C4A6E                               | Status berhasil, label, latar ikon                                       |
| page         | #F8FAFC                                                   | Latar halaman                                                            |
| text         | #0F172A                                                   | Teks utama                                                               |
| muted        | #475569                                                   | Teks pendukung                                                           |
| border       | #E2E8F0 (kartu), #64748B (kolom isian dan tombol pilihan) | Garis                                                                    |
| warning      | #FEF3C7 dengan teks #78350F                               | Menunggu, terlambat, sakit                                               |
| danger       | #FEE2E2 dengan teks #7F1D1D                               | Alpa, hapus, error                                                       |

Aturan kontras:

- Teks putih hanya di atas primary-dark atau primary-deep. Di atas primary (#0083C6) hanya teks besar (24px ke atas atau 19px tebal).
- Rasio kontras teks minimal 4,5:1.
- **Status selalu memakai tulisan**, bukan warna saja (Hadir, Terlambat, Sakit, Izin, Alpa).

Komponen: kartu rounded-2xl dengan bayangan halus, tombol tinggi minimal 48px di HP (40px di desktop), input tinggi 48px, tombol pilihan H/S/I/A 44px, label status berbentuk pil kecil.

## 11. Aturan Tampilan

**Tidak ramai.** Teks seperlunya, tanpa ornamen, ilustrasi, atau dekorasi. Hemat ruang: satu kolom di HP, jarak seperlunya, tidak ada penjelasan panjang di layar. Tidak memakai emoji.

**Satu fungsi satu tempat.** Dalam satu fitur tidak boleh ada fungsi yang sama di dua tempat. Contoh:

- Satu kolom pencarian per halaman daftar. Tidak ada pencarian global terpisah.
- Satu tombol Tambah, satu tombol Ekspor per halaman.
- Filter kelas dan tahun ajaran hanya di halaman yang membutuhkannya (siswa, kelas, jadwal, rekap jurnal), dan tidak diulang di halaman lain.
- Absen datang dan pulang hanya ada di Beranda guru. Beranda menampilkan jadwal hari ini, sedangkan menu Jadwal menampilkan jadwal satu minggu.

**Pola halaman daftar (admin):** judul halaman, satu baris alat (pencarian, filter bila perlu, tombol Tambah), tabel dengan pagination dari server, aksi per baris (ubah dan hapus). Tambah dan ubah memakai form yang sama, dengan modal sebagai pilihan utama (lihat aturan Modal di bawah).

**Pola form:** label di atas kolom, pesan error di bawah kolom, tombol Simpan di bawah (di HP menempel di bawah layar bila form panjang). Hapus selalu meminta konfirmasi. Pesan hasil (berhasil atau gagal) singkat, satu baris.

**Modal (utamakan untuk form pendek).** Form dengan sedikit isian (sekitar 6 kolom atau kurang, tanpa tabel atau daftar di dalamnya) memakai modal, bukan halaman terpisah. Contoh: tahun pelajaran, semester, mapel, hari libur, kelas, tambah siswa ke kelas, pindah kelas, izin atau sakit, koreksi absen, konfirmasi hapus. Form panjang atau yang berisi daftar (data siswa lengkap dengan orang tua, jadwal multi-jam, pengaturan, jurnal) tetap berupa halaman.

Satu komponen modal dipakai di semua tempat, dengan ukuran menyesuaikan isi:

- **Kecil** (konfirmasi, 1 sampai 2 kolom): lebar maksimal 384 px.
- **Sedang** (form 3 sampai 6 kolom): lebar maksimal 512 px. Kolom isian satu kolom, atau dua kolom di desktop jika lebih dari 4 isian.
- **Besar** (detail yang panjang, jarang dipakai): lebar maksimal 768 px.
- **Tinggi** mengikuti isi dan tidak melebihi 90% tinggi layar. Jika isi melebihi batas itu, hanya badan modal yang bergulir, sedangkan judul dan tombol tetap terlihat. Jangan membuat modal yang tinggi atau lebar tanpa kebutuhan.
- **Di HP**, modal selebar layar dengan tepi 16 px, atau menempel di bawah layar (bottom sheet) dengan tinggi mengikuti isi.
- **Susunan:** judul dan tombol tutup di atas, isian di tengah, tombol Batal dan Simpan di bawah.
- **Perilaku:** bisa ditutup dengan tombol tutup, tombol Esc, atau klik latar (kecuali ada isian yang belum disimpan, maka minta konfirmasi). Fokus pindah ke isian pertama dan tetap di dalam modal. Halaman di belakang tidak bergulir. Error validasi tampil di dalam modal tanpa menutupnya. Setelah berhasil, modal menutup dan daftar diperbarui.

**Menu sidebar bertingkat (dropdown).** Menu yang punya sub-menu tampil sebagai dropdown (akordeon). Menu tanpa sub-menu tetap menu biasa.

- **Contoh pengelompokan:** Data Pokok (Tahun Pelajaran, Semester, Guru, Siswa, Mapel, Kelas), Kehadiran (Kehadiran Guru, Guru Pengganti), Rekap (Rekap Kehadiran, Rekap Jurnal), Pengaturan (Pengaturan Umum, Hari Libur, Layar QR). Menu biasa: Dashboard, Jadwal, Manajemen User, Riwayat Aktivitas, Backup & Restore.
- **Perilaku:** klik menu induk membuka atau menutup sub-menu dengan animasi singkat (200 ms atau kurang). Panah kecil di kanan berputar saat terbuka. Hanya satu grup terbuka pada satu waktu. Grup yang berisi halaman aktif terbuka otomatis saat halaman dimuat.
- **Tampilan:** item setinggi 40 px, teks 14 px, jarak antar item 4 px. Sub-menu menjorok ke dalam, tanpa ikon, dengan garis vertikal tipis di kiri. Sub-menu aktif memakai pil putih bertulisan primary-dark. Induk yang berisi sub-menu aktif cukup ditebalkan, tidak diberi blok putih, supaya hanya ada satu penanda aktif. Tidak ada judul kelompok di sidebar.
- **Hak akses:** grup yang seluruh sub-menunya tidak boleh diakses suatu peran tidak ditampilkan untuk peran itu. Grup dengan satu sub-menu saja tampil sebagai menu biasa.
- **HP:** menu geser memakai perilaku yang sama dan menutup otomatis setelah satu halaman dipilih. Dapat dipakai dengan keyboard (Enter atau Spasi membuka dan menutup, atribut aria-expanded).
- **Satu definisi menu** (array di config atau helper) dipakai oleh sidebar desktop dan menu geser HP. Menu tidak ditulis dua kali.

**Struktur teknis modal (wajib, agar tidak terpotong).** Modal dengan banyak kolom (misalnya data siswa) harus tetap bisa digulir dan tombolnya tidak pernah tertutup.

- Susunan tiga bagian dalam satu wadah flex kolom dengan tinggi maksimal 90dvh (bukan vh, agar benar di browser HP): **header** (judul dan tombol tutup, tidak ikut menyusut), **isi** (flex-1, min-h-0, overflow-y-auto, di sinilah gulir terjadi), **footer** (tombol Batal dan Simpan, tidak ikut menyusut). Wadah memakai overflow-hidden, sedangkan overlay latar tidak menjadi tempat gulir.
- Isi yang panjang bergulir di dalam modal dengan scrollbar tipis yang terlihat. Header dan footer selalu tampak, sehingga Simpan dan Tutup tidak pernah keluar dari layar.
- Form banyak kolom disusun dalam grid 1 kolom di HP dan 2 kolom mulai lebar tablet, dengan modal ukuran lg. Kolom panjang (alamat) mengambil dua kolom penuh. Kolom yang mirip dikelompokkan dengan subjudul kecil (misalnya Data Siswa dan Data Orang Tua).
- Saat modal terbuka, gulir halaman di belakang dikunci. Di HP modal boleh menjadi bottom sheet dengan tinggi maksimal 92dvh dan tetap memakai struktur tiga bagian yang sama.
- Setelah dibuat, modal wajib diuji dengan form terpanjang di lebar 360 px dan tinggi layar rendah (misalnya 640 px), dan juga di desktop dengan jendela rendah.

**Pagination (standar).**

- Satu komponen pagination dipakai semua daftar. Letaknya di bawah tabel, kiri berisi keterangan Menampilkan 1 sampai 10 dari 120 data, kanan berisi tombol halaman.
- Setiap tombol (sebelumnya, sesudahnya, angka) berukuran minimal 40 x 40 px (44 px di HP), sudut rounded-xl, jarak antar tombol 4 sampai 8 px, teks 14 px. Halaman aktif berlatar primary-dark dengan teks putih. Tombol lain berlatar putih dengan garis border (#64748B) dan teks gelap. Tombol nonaktif berwarna abu dan jelas terlihat tidak bisa diklik.
- Angka halaman ditampilkan terbatas: halaman pertama, terakhir, halaman aktif dengan satu tetangga di kiri dan kanan, dan titik-titik di antaranya, sehingga tidak melebar.
- Di HP: tampilkan hanya tombol sebelumnya dan sesudahnya dengan teks Halaman 2 dari 10 di tengah. Keterangan jumlah data berada di atas atau sejajar, tidak memakan satu baris sendiri jika tidak muat.
- Pagination tidak tampil jika data hanya satu halaman.

**Header dan beranda guru (HP).**

- **Top bar** sama di semua halaman guru dan kepala sekolah: tinggi 56 px, latar primary-dark (#006CA8), menempel di atas (sticky, memperhitungkan safe area). Isi hanya logo kecil (32 px) dan nama lembaga satu baris (putih, 15 px, semi-tebal, dipotong dengan elipsis jika panjang). Di ujung kanan ada tombol Keluar (lihat aturan Logout di bawah). Tidak ada label peran dan tidak ada subjudul.
- Judul halaman (Jadwal, Riwayat, Profil) berada di area konten, bukan di top bar, dan tidak diulang.
- **Sapaan hanya ada di Beranda,** berada di atas latar halaman (bukan di dalam blok biru): baris kecil Selamat pagi atau siang atau sore atau malam (sesuai jam server) berwarna muted, nama pengguna 22 px tebal berwarna text, dan tanggal lengkap dalam Bahasa Indonesia berwarna muted 14 px. Nama panjang dipotong dengan elipsis.
- Tidak ada blok biru besar yang ditimpa kartu. Kartu tidak saling menimpa dan tidak ada sudut yang terpotong.
- Teks di atas warna primary (#0083C6) hanya boleh besar dan tebal. Semua teks kecil di atas latar biru memakai primary-dark atau lebih gelap.
- **Kartu Absensi hari ini** ringkas: judul dan satu pil status (Belum absen, Sudah datang, Selesai, Hari libur, atau Bukan hari kerja), satu baris jam (Datang dan Pulang berdampingan tanpa kotak terpisah), dua tombol Absen Masuk dan Absen Pulang. Status ditampilkan **sekali saja**: tidak ada pil dan kotak peringatan yang menyampaikan hal yang sama. Keterangan tambahan hanya jika perlu (misalnya nama hari libur) dalam satu baris kecil.
- Tombol nonaktif tetap terbaca: latar #E2E8F0, teks dan ikon #475569. Jangan memakai warna yang nyaris menyatu dengan latar.
- Kepala sekolah memakai top bar dan kartu absen yang sama.

**Logout (semua peran).**

- **Guru dan kepala sekolah:** tombol Keluar berada di ujung kanan top bar, berupa ikon saja (panah keluar, 24 px, putih) di dalam area sentuh minimal 44 px, dengan aria-label Keluar dan latar putih transparan tipis saat ditekan. Tombol ini satu-satunya tempat logout, jadi halaman Profil tidak memuat tombol Keluar lagi.
- **Admin:** tombol Keluar berada di bagian bawah sidebar, dan juga satu-satunya tempat logout.
- **Konfirmasi wajib.** Klik Keluar membuka modal konfirmasi ukuran sm memakai komponen modal yang sama (tidak membuat popup baru): judul Keluar dari aplikasi?, satu kalimat keterangan (Anda perlu login lagi untuk memakai aplikasi), tombol Batal bergaya garis, dan tombol Keluar bergaya primary-dark. Tombol Batal, Esc, dan tombol tutup menutup modal tanpa logout.
- Logout dijalankan lewat POST dengan CSRF dari tombol di dalam modal, bukan lewat tautan biasa. Sesi dihancurkan, perangkat tidak dilepas dari kunci perangkat, lalu pengguna diarahkan ke halaman login. Aksi dicatat di Activity_log.

**Foto guru dan kepala sekolah.**

- Tempat foto disediakan, isinya **opsional**. Guru dan kepala sekolah mengunggah sendiri dari halaman Profil: tombol Ganti foto membuka modal ukuran sm berisi pratinjau, pilihan file atau kamera, tombol Simpan, dan tombol Hapus foto. Admin boleh mengisi atau mengganti foto di form Data Guru, tetapi isian itu tidak wajib. Tidak ada tempat unggah lain.
- Foto disimpan di kolom guru.foto (VARCHAR 255, boleh kosong) berupa nama file.
- **Aturan unggah:** JPG, PNG, atau WebP, maksimal 2 MB. Cek tipe asli file di server, bukan hanya ekstensi. Potong bagian tengah menjadi persegi dan perkecil ke 400 x 400 px. Simpan dengan nama acak (nama asli tidak dipakai) di folder uploads/guru yang tidak bisa mengeksekusi script (.htaccess). Hapus file lama saat diganti atau dihapus.
- **Tampilan:** avatar bulat. Tanpa foto, tampil lingkaran berisi inisial (satu atau dua huruf nama) berlatar primary-soft dengan teks #0C4A6E. Ukuran: 48 px di sapaan Beranda (di kiri nama), 96 px di Profil, 32 px di daftar Data Guru. Foto tidak dipasang di top bar.
- Pengunggahan foto oleh guru sendiri tidak dicatat di Activity_log. Perubahan foto oleh admin dicatat.

**Tampilan per sesi (jam digabung).** Database tetap menyimpan satu baris per jam, baik untuk jadwal maupun jurnal. Penggabungan hanya berlaku pada tampilan dan pada satu kali proses input.

- **Pengertian sesi:** baris berurutan dengan guru, kelas, mapel, dan hari yang sama (pada jurnal ditambah tanggal yang sama). Hanya jam yang berurutan yang digabung, misalnya jam 1, 2, dan 4 menjadi dua sesi (Jam 1-2 dan Jam 4). Jadwal yang berbeda tidak digabung. Satu jam ditulis Jam 4, lebih dari satu ditulis Jam 1-3.
- **Jadwal (admin):** satu baris per sesi dengan kolom jam berisi rentang. Form tambah jadwal tidak berubah. Ubah dan hapus pada baris sesi berlaku untuk semua jam dalam sesi itu, dan konfirmasi hapus menyebut rentang jamnya.
- **Beranda guru:** daftar per sesi berisi rentang jam, kelas, mapel, dan status. Progres dihitung per sesi (misalnya 2 dari 4 sesi terisi).
- **Jurnal guru:** satu form per sesi, satu kali input absensi siswa dan materi. Saat disimpan, isinya disalin ke setiap jam dalam sesi (satu jurnal dan satu set jurnal_siswa per jam, isi sama) dengan logika simpan yang sudah ada. Skema database tidak berubah.
- **Status sesi:** Terisi (semua jam terisi), Sebagian (sebagian jam terisi, misalnya karena koreksi admin; form menampilkan isi yang ada dan menyimpan melengkapi semua jam), dan Isi jurnal (belum ada).
- **Guru pengganti:** jika hanya sebagian jam yang diganti, sesi terpecah. Bagian yang diganti tampil sebagai sesi tersendiri di beranda guru pengganti dengan keterangan Pengganti, dan hilang dari beranda guru asli.
- **Rekap jurnal (admin):** satu baris per sesi dengan jam digabung. Klik baris menampilkan rincian per jam dan nama siswa per status. Rekap kehadiran guru dan perhitungan alpa tidak berubah.
- **Satu fungsi pengelompok:** pengelompokan jam menjadi sesi dibuat di satu tempat (helper atau model) dan dipakai semua tampilan. Tidak ditulis ulang di tiap halaman.

**Kosong dan gagal:** keadaan kosong cukup satu kalimat pendek.

## 12. Responsif

- Mobile first. Uji pada lebar 360, 390, 768, dan 1280 px.
- Halaman guru dan kepala sekolah: header, kartu, dan **menu bawah** (Beranda, Jadwal, Riwayat, Profil).
- Halaman admin: sidebar di desktop, di HP menjadi menu geser yang dibuka dari tombol di bar atas.
- Tabel di HP boleh bergulir ke samping di dalam wadahnya, atau berubah menjadi kartu. Halaman tidak boleh bergulir ke samping.
- Area sentuh minimal 44px. Tidak ada hover sebagai satu-satunya cara melakukan sesuatu.

**Lebar konten admin (penuh).**

- Area konten admin memakai lebar penuh, dari tepi kanan sidebar sampai tepi kanan layar. Tidak ada batas lebar maksimum (max-w, mx-auto, container) pada pembungkus konten.
- Jarak tepi konten seragam: 16 px di HP, 24 px di tablet, 32 px di desktop. Tidak ada margin kiri atau kanan tambahan di luar itu.
- Kartu dan tabel mengisi lebar penuh. Form tidak boleh melebar satu baris penuh: susun dalam grid 1 kolom di HP, 2 kolom di tablet, dan 3 kolom di desktop lebar. Berlaku juga untuk kartu ringkasan.
- Halaman guru dan kepala sekolah tetap satu kolom. Jika dibuka di desktop, dibatasi sekitar 480 px dan diletakkan di tengah.

**Sidebar admin.**

- Latar sidebar primary-dark (#006CA8) dengan teks putih. Menu aktif berupa pil putih dengan teks dan ikon primary-dark, sudut rounded-xl, tebal. Menu tidak aktif berteks putih, hover berupa latar putih transparan tipis.
- Bagian atas: logo (jika ada) dan nama lembaga, tanpa label peran. Bagian bawah: nama pengguna, tautan Profil, dan tombol Keluar yang terbaca jelas di atas biru.
- Tanpa judul kelompok menu. Aturan dropdown mengikuti bagian Menu sidebar bertingkat di atas.

**Standar komponen.**

- Input, select, dan tombol memiliki tinggi sama: 48 px di HP dan 42 px di desktop, sudut rounded-xl, fokus berupa ring primary-dark.
- Input dengan ikon (misalnya pencarian) adalah satu komponen: pembungkus relative, ikon 20 px diposisikan absolut di kiri dan di tengah vertikal, input w-full dengan padding kiri yang cukup. Tidak ada garis atau kotak terpisah antara ikon dan input.
- Toolbar daftar: pencarian mengisi ruang sisa, filter dan tombol Tambah setinggi sama dan sejajar (items-center). Di HP menumpuk ke bawah dengan lebar penuh.
- Semua ikon SVG berukuran tetap dan memakai stroke currentColor. Pil status inline-flex dengan tinggi tetap dan teks tidak turun baris.
- Jarak memakai kelipatan 4 px dengan skala yang konsisten. Seluruh teks memakai Inter. Font monospace tidak dipakai di tampilan pengguna (waktu, nama, label).
- Pesan hasil (flash) berupa kartu kecil rounded-xl dengan ikon, teks 14 px.
- Tailwind: bagian content di tailwind.config.js harus mencakup application/views/\*\*/_.php, application/helpers/_.php, dan assets/js, supaya class yang dibuat di helper PHP ikut terkompilasi. Build ulang app.css setiap ada perubahan tampilan.

**Halaman login.**

- Satu blok judul di tengah: logo (jika ada), nama lembaga sebagai judul, dan teks kecil Absensi & Jurnal KBM. Tidak ada label atau pil ganda.
- Kartu login berada di tengah layar secara vertikal dan horizontal, lebar maksimal sekitar 400 px, tanpa ruang kosong besar di atas atau di bawah.
- Isi kartu: kolom Username, kolom Kata Sandi (dengan tombol tampilkan atau sembunyikan), tombol Masuk, dan satu baris pesan error. Tanpa tanda bintang dan tanpa teks tambahan.
- **Dilarang menampilkan kredensial, akun contoh, atau petunjuk password di halaman mana pun.** Akun awal hanya ada di README dan keluaran seeder.

**Routing dan dashboard.**

- Tidak ada halaman Welcome bawaan. Root URL diarahkan oleh controller Home: belum login ke halaman login, sudah login ke dashboard sesuai peran. Halaman galeri komponen hanya bisa dibuka di mode development dan tidak ditautkan dari mana pun.
- Dashboard admin ringkas: judul Dashboard dengan keterangan semester aktif di sampingnya (satu baris kecil), lalu kartu angka padat (angka besar dan label kecil, tanpa keterangan tambahan). Tidak ada kartu sambutan besar, tidak ada tabel riwayat aktivitas, dan tidak ada tautan ke halaman yang sudah ada di menu. Isi lengkap dashboard dibuat di tahap 14.
- Footer satu baris: nama aplikasi dan tahun.

## 13. Standar Kode

- Satu tanggung jawab per file. Kode yang dipakai lebih dari sekali dijadikan helper, library, atau partial view.
- Format tanggal di layar: hari, tanggal bulan tahun dalam Bahasa Indonesia. Di database: DATE, TIME, DATETIME standar.
- Daftar data memakai pagination dan pencarian di sisi server.
- Komentar singkat hanya untuk logika yang tidak jelas. Tidak ada kode mati atau fitur yang belum diminta.
- Sediakan seeder: akun Admin Utama awal (password wajib diganti saat login pertama), pengaturan awal, dan data contoh opsional untuk uji.

## 14. Aturan Kerja untuk AI

1. Kerjakan hanya tahap yang diminta. Jangan menambah fitur di luar prompt.
2. Sebelum menulis kode, tulis rencana singkat: daftar file yang akan dibuat atau diubah.
3. Jangan mengubah hasil tahap sebelumnya kecuali memperbaiki bug yang dilaporkan, dan sebutkan perubahannya.
4. Jika ada hal yang ambigu, ambil keputusan yang paling sederhana, tulis asumsinya, dan lanjutkan.
5. Gunakan data contoh yang jelas fiktif.
6. Setelah selesai, beri ringkasan: file yang dibuat atau diubah, cara menjalankan atau mengujinya, dan hal yang belum selesai.

## 15. Checklist Selesai Tiap Tahap

- Berjalan tanpa error di PHP dan MySQL yang dipakai.
- Hak akses peran sudah dicek (peran yang tidak berhak ditolak).
- Semua form punya CSRF, validasi server, dan pesan error yang jelas.
- Tampilan benar di lebar 360 dan 1280 px, tanpa gulir ke samping.
- Warna dan ukuran sesuai sistem desain, kontras terpenuhi.
- Tidak ada fungsi ganda dalam fitur yang dikerjakan.
- Aksi penting tercatat di Activity Log.
- Hanya hal yang diminta tahap ini yang dikerjakan.
