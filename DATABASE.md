# Rancangan Database: Absensi Guru & Jurnal KBM

Dokumen teknis untuk developer. Dirancang untuk MySQL dan CodeIgniter 3. Skala awal: sekitar 20 guru, 100 siswa.

## 1. Gambaran Relasi

```
users 1──0..1 guru

tahun_pelajaran 1──* semester
tahun_pelajaran 1──* kelas
kelas 1──* kelas_siswa *──1 siswa          (riwayat siswa di kelas)

semester + guru + mapel + kelas ──> jadwal
jadwal 1──* jurnal 1──* jurnal_siswa *──1 siswa
jadwal 1──* guru_pengganti                 (per tanggal)

guru 1──* absensi_guru                     (satu baris per guru per tanggal)

hari_libur, pengaturan, kode_harian        (tabel pendukung)
```

## 2. Prinsip Rancangan

1. **Satu semester aktif.** Jadwal, jurnal, dan rekap mengacu ke semester.
2. **Riwayat tidak dihapus.** Siswa yang pindah atau keluar kelas hanya diberi tanggal keluar dan status.
3. **Jurnal menyimpan salinan (snapshot).** Kelas, mapel, dan jam ke- disalin ke jurnal saat disimpan, jadi jika jadwal berubah di kemudian hari, jurnal lama tetap benar.
4. **Alpa dihitung, tidak disimpan.** Alpa ditentukan saat rekap: hari kerja, bukan hari libur, dan tidak ada data absensi. Cara ini menghindari kebutuhan cron job.
5. **Satu absensi per guru per hari**, dijaga dengan indeks unik di database.

## 3. Tabel Pengguna

### users

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| username | VARCHAR(50), unik | Untuk login |
| password | VARCHAR(255) | Hash (bcrypt) |
| nama | VARCHAR(100) |  |
| role | ENUM('admin','guru','kepsek') |  |
| is\_active | TINYINT | 1 aktif, 0 nonaktif |
| device\_id | VARCHAR(100), null | Kunci perangkat; kosong berarti belum terkunci |
| device\_info | VARCHAR(255), null | Info browser/HP untuk membantu admin |
| device\_locked\_at | DATETIME, null |  |
| last\_login | DATETIME, null |  |

### guru

Kepala sekolah juga dicatat di tabel ini (jabatan = kepsek) agar bisa absen, namun tidak memiliki jadwal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| user\_id | INT, FK ke users, unik | Satu guru satu akun |
| nip | VARCHAR(30), null |  |
| nama | VARCHAR(100) |  |
| jk | ENUM('L','P') |  |
| no\_hp | VARCHAR(20), null |  |
| jabatan | ENUM('guru','kepsek') |  |
| foto | VARCHAR(255), null | Path/nama berkas foto profil resmi |
| is\_active | TINYINT |  |

## 4. Tabel Data Pokok

### tahun\_pelajaran

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| nama | VARCHAR(20) | Contoh: 2026/2027 |
| is\_active | TINYINT |  |

### semester

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tahun\_pelajaran\_id | INT, FK |  |
| nama | ENUM('Ganjil','Genap') |  |
| tgl\_mulai | DATE |  |
| tgl\_selesai | DATE |  |
| is\_active | TINYINT | Hanya satu yang bernilai 1 |

### siswa

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| nis | VARCHAR(30), unik |  |
| nisn | VARCHAR(20), null |  |
| nama | VARCHAR(100) |  |
| jk | ENUM('L','P') |  |
| tempat\_lahir, tgl\_lahir | VARCHAR, DATE | Opsional |
| alamat | TEXT, null |  |
| nama\_bapak | VARCHAR(100), null |  |
| nama\_ibu | VARCHAR(100), null |  |
| no\_hp\_bapak | VARCHAR(20), null |  |
| no\_hp\_ibu | VARCHAR(20), null |  |
| status | ENUM('aktif','lulus','keluar') |  |

### mapel

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| kode | VARCHAR(20), unik |  |
| nama | VARCHAR(100) |  |

### kelas

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tahun\_pelajaran\_id | INT, FK | Kelas terikat tahun pelajaran |
| nama | VARCHAR(30) | Contoh: 7A |
| tingkat | VARCHAR(10), null | Contoh: 7 |

### kelas\_siswa (registrasi dan riwayat)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| kelas\_id | INT, FK |  |
| siswa\_id | INT, FK |  |
| tgl\_masuk | DATE | Mulai berada di kelas ini |
| tgl\_keluar | DATE, null | Kosong berarti masih di kelas ini |
| status | ENUM('aktif','pindah\_kelas','keluar') |  |
| keterangan | VARCHAR(255), null |  |

Contoh pindah kelas: baris Budi di 7A diisi tgl\_keluar dan status pindah\_kelas, lalu dibuat baris baru di 7B dengan tgl\_masuk yang sama. Daftar siswa pada jurnal tanggal tertentu diambil dari baris dengan tgl\_masuk kurang dari atau sama dengan tanggal itu, dan tgl\_keluar kosong atau lebih besar dari tanggal itu.

## 5. Tabel Jadwal

### jadwal

Satu baris mewakili satu jam pelajaran. Guru yang mengajar dua jam berturut-turut memiliki dua baris.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| semester\_id | INT, FK |  |
| guru\_id | INT, FK |  |
| mapel\_id | INT, FK |  |
| kelas\_id | INT, FK |  |
| hari | TINYINT | 1 = Senin sampai 7 = Minggu |
| jam\_ke | TINYINT | Angka bebas, tanpa batas tetap |

**Indeks unik pencegah bentrok:**

- (semester\_id, guru\_id, hari, jam\_ke): satu guru tidak bisa di dua kelas pada jam yang sama
- (semester\_id, kelas\_id, hari, jam\_ke): satu kelas tidak bisa punya dua guru pada jam yang sama

### guru\_pengganti

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tanggal | DATE | Berlaku hanya pada tanggal ini |
| jadwal\_id | INT, FK | Jam yang diganti |
| guru\_asli\_id | INT, FK |  |
| guru\_pengganti\_id | INT, FK |  |
| keterangan | VARCHAR(255), null |  |
| dibuat\_oleh | INT, FK ke users | Admin |

Indeks unik: (tanggal, jadwal\_id). Jadwal asli tidak diubah.

## 6. Tabel Kehadiran Guru

### absensi\_guru

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| guru\_id | INT, FK | Termasuk kepala sekolah |
| tanggal | DATE |  |
| jam\_datang | TIME, null |  |
| jam\_pulang | TIME, null |  |
| status | ENUM('hadir','terlambat','izin','sakit','dinas') | Alpa tidak disimpan |
| keterangan | VARCHAR(255), null |  |
| sumber | ENUM('guru','admin') | Siapa yang mencatat |
| dikoreksi\_oleh | INT, FK ke users, null | Terisi jika dikoreksi admin |
| device\_info | VARCHAR(255), null | Untuk pelacakan |

Indeks unik: (guru\_id, tanggal). Izin, sakit, dan dinas dicatat admin sebagai baris tanpa jam datang.

### kode\_harian

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tanggal | DATE | Tanggal kode dibuat |
| kode | VARCHAR(10), unik | Kode acak yang tampil di layar sekolah |
| status | ENUM('belum\_dipakai','sudah\_dipakai') | Awalnya belum\_dipakai |
| dipakai\_oleh | INT, FK ke guru, null | Guru yang memakai kode |
| jenis\_absen | ENUM('datang','pulang'), null | Dipakai untuk absen apa |
| dipakai\_pada | DATETIME, null |  |
| dibuat\_pada | DATETIME |  |

Setiap kode hanya bisa dipakai satu kali, baik untuk absen datang maupun pulang. Layar kode di sekolah selalu menampilkan satu kode berstatus belum\_dipakai. Begitu seorang guru memakainya, status berubah menjadi sudah\_dipakai, kode itu kedaluwarsa, dan layar otomatis menampilkan kode baru. Begitu seterusnya setiap hari.

Perubahan status dilakukan dengan satu perintah database (UPDATE ... WHERE status = 'belum\_dipakai'), sehingga jika dua guru memasukkan kode yang sama bersamaan, hanya satu yang berhasil. Kode yang sudah dipakai ditolak, dan tabel ini sekaligus menjadi riwayat siapa memakai kode apa.

## 7. Tabel Jurnal

### jurnal

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tanggal | DATE |  |
| jadwal\_id | INT, FK | Sumber jam yang diisi |
| semester\_id | INT, FK |  |
| kelas\_id | INT, FK | Salinan dari jadwal |
| mapel\_id | INT, FK | Salinan dari jadwal |
| jam\_ke | TINYINT | Salinan dari jadwal |
| guru\_id | INT, FK | Guru yang mengisi |
| guru\_asli\_id | INT, FK, null | Terisi jika ini jam pengganti |
| materi | TEXT |  |
| catatan | TEXT, null |  |
| dibuat\_pada, diubah\_pada | DATETIME |  |
| diubah\_oleh\_admin | TINYINT | Penanda koreksi admin |

Indeks unik: (tanggal, jadwal\_id).

### jurnal\_siswa

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| jurnal\_id | INT, FK |  |
| siswa\_id | INT, FK |  |
| status | ENUM('H','S','I','A') | Hadir, Sakit, Izin, Alpa |
| keterangan | VARCHAR(255), null |  |

Indeks unik: (jurnal\_id, siswa\_id). Dengan 100 siswa, menyimpan semua siswa (termasuk yang hadir) masih sangat ringan dan membuat rekap lebih mudah.

## 8. Tabel Pendukung

### hari\_libur

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK |  |
| tgl\_mulai | DATE |  |
| tgl\_selesai | DATE | Sama dengan tgl\_mulai jika satu hari |
| keterangan | VARCHAR(100) |  |

### pengaturan (kunci dan nilai)

| Kunci | Contoh Nilai |
| --- | --- |
| nama\_lembaga, alamat, logo | Identitas sekolah |
| nama\_kepala\_sekolah | Nama kepala sekolah |
| jam\_masuk, jam\_pulang | 07:00, 14:00 |
| toleransi\_menit | 0 |
| hari\_kerja | 1,2,3,4,5 |
| pakai\_kode\_harian | 1 atau 0 |
| pakai\_kunci\_perangkat | 1 atau 0 |

## 9. Aturan Bisnis dan Cara Penerapannya

| Aturan | Penerapan |
| --- | --- |
| Absen 1x per hari | Indeks unik (guru\_id, tanggal) |
| Terlambat otomatis | Bandingkan jam\_datang dengan jam\_masuk + toleransi di pengaturan |
| Jurnal terkunci sebelum absen datang | Cek ada baris absensi\_guru hari ini dengan jam\_datang terisi |
| Jurnal terkunci setelah ganti tanggal | Guru hanya boleh simpan atau ubah jika jurnal.tanggal sama dengan tanggal hari ini |
| Hari libur dan non-kerja | Cek hari\_kerja dan hari\_libur sebelum menampilkan tombol absen dan jadwal |
| Kunci perangkat | Cocokkan device\_id saat login; admin dapat mengosongkannya untuk reset |
| Kode harian | Kode sekali pakai: satu kode hanya untuk satu kali absen (datang atau pulang), lalu langsung kedaluwarsa |
| Guru pengganti | Jadwal hari ini = jadwal tetap guru + jam dari guru\_pengganti pada tanggal itu, dikurangi jam yang digantikan |
| Bentrok jadwal | Dua indeks unik di tabel jadwal, ditambah pesan error yang ramah |
| Alpa | Dihitung saat rekap, bukan disimpan |
| Kepala sekolah | role = kepsek, tidak punya baris di jadwal |

## 10. Catatan Teknis Tambahan

- **Zona waktu:** atur ke Asia/Jakarta (atau sesuai lokasi sekolah) di PHP dan MySQL agar jam absen tepat.
- **Jam server adalah acuan.** Jam datang tidak diambil dari HP guru.
- **Password** disimpan dengan hash (password\_hash), tidak pernah teks biasa.
- **Foto jurnal** tidak disertakan pada tahap awal. Jika nanti diperlukan, cukup ditambahkan tabel jurnal\_foto.
- **Log perubahan oleh admin** (koreksi absen dan jurnal) sebaiknya dicatat di tabel log sederhana agar bisa dilacak.

## 11. Langkah Berikutnya

1. Wireframe halaman guru (mobile) dan admin
2. Penentuan sistem desain: warna, font, komponen, dan tema responsif
3. Struktur proyek CodeIgniter 3 dan pembuatan migrasi database
4. Pengembangan modul berurutan: login dan user, data pokok, jadwal, absen guru, jurnal, rekap, pengaturan
