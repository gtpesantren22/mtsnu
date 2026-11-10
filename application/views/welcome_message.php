<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo html_escape($title); ?> - <?php echo html_escape($app_name); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css'); ?>">
</head>
<body class="bg-page text-text font-sans min-h-screen">

	<!-- Header Area -->
	<header class="bg-primary-dark text-white border-b border-primary-deep">
		<div class="max-w-5xl mx-auto px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-3">
			<div class="flex items-center gap-3">
				<div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center border border-white/20">
					<svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
					</svg>
				</div>
				<div>
					<h1 class="text-lg font-bold leading-tight"><?php echo html_escape($app_name); ?></h1>
					<p class="text-xs text-white/80">Kerangka Kerja Aplikasi & Migrasi Database</p>
				</div>
			</div>
			<div class="text-right">
				<span class="badge-status badge-success">Tahap 2: Skema Siap</span>
			</div>
		</div>
	</header>

	<!-- Main Content Area -->
	<main class="max-w-5xl mx-auto px-4 py-8">

		<!-- Welcome Card -->
		<div class="card-clean p-6 sm:p-8 mb-6">
			<div class="flex items-start justify-between flex-wrap gap-4 mb-4">
				<div>
					<h2 class="text-2xl font-bold text-text mb-1">Skema Database & Seeder Siap Digunakan</h2>
					<p class="text-sm text-muted">Seluruh 18 tabel dari DATABASE.md beserta penyesuaian Aturan Induk (Bagian 5), foreign key, dan indeks unik telah disiapkan dalam file migrasi.</p>
				</div>
				<div class="badge-status badge-success">
					Tahap 2 Selesai
				</div>
			</div>

			<!-- Quick Status Grid -->
			<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 mt-6">
				<!-- Item 1: Database Status -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Koneksi Database</span>
						<span class="badge-status badge-success">Terkonfigurasi</span>
					</div>
					<div class="text-base font-bold text-primary-dark"><?php echo html_escape($db_status); ?></div>
					<div class="text-xs text-muted mt-1"><?php echo $table_count; ?> tabel terdaftar</div>
				</div>

				<!-- Item 2: Migration Version -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Versi Migrasi</span>
						<span class="badge-status badge-success">20261108000001</span>
					</div>
					<div class="text-base font-bold text-primary-dark"><?php echo html_escape($migration_version); ?></div>
					<div class="text-xs text-muted mt-1">18 Tabel & Foreign Keys</div>
				</div>

				<!-- Item 3: Timezone -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Zona Waktu</span>
						<span class="badge-status badge-success">Tepat</span>
					</div>
					<div class="text-base font-bold text-primary-dark"><?php echo html_escape($timezone); ?></div>
					<div class="text-xs text-muted mt-1"><?php echo html_escape($server_time); ?></div>
				</div>

				<!-- Item 4: CSRF -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Proteksi CSRF</span>
						<span class="badge-status badge-success"><?php echo html_escape($csrf_status); ?></span>
					</div>
					<div class="text-base font-bold text-primary-dark">Token: <?php echo html_escape($csrf_token_name); ?></div>
					<div class="text-xs text-muted mt-1">Perlindungan form aktif</div>
				</div>

				<!-- Item 5: Session Storage -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Session Storage</span>
						<span class="badge-status badge-success">Aman</span>
					</div>
					<div class="text-base font-bold text-primary-dark">storage/sessions/</div>
					<div class="text-xs text-muted mt-1">Di luar akses publik via URL</div>
				</div>

				<!-- Item 6: Framework & PHP -->
				<div class="p-4 rounded-xl border border-border-card bg-page">
					<div class="flex items-center justify-between mb-2">
						<span class="text-xs font-semibold text-muted">Platform</span>
						<span class="badge-status badge-success">Aktif</span>
					</div>
					<div class="text-base font-bold text-primary-dark">CodeIgniter <?php echo html_escape($ci_version); ?></div>
					<div class="text-xs text-muted mt-1">PHP <?php echo html_escape($php_version); ?></div>
				</div>
			</div>
		</div>

		<!-- Migration & Seeder Action Panel -->
		<div class="card-clean p-6 sm:p-8 mb-6">
			<h3 class="text-lg font-bold text-text mb-2">Operasi Database & Seeder</h3>
			<p class="text-sm text-muted mb-4">Gunakan tombol di bawah ini atau jalankan melalui CLI terminal (`php index.php migrate ...`) untuk mengelola skema dan data database.</p>

			<div class="flex flex-wrap items-center gap-3">
				<a href="<?php echo site_url('migrate'); ?>" class="btn-primary" target="_blank">
					<svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z" />
						<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
					</svg>
					1. Jalankan Migrasi
				</a>

				<a href="<?php echo site_url('migrate/seed'); ?>" class="btn-primary" style="background-color: #0083C6;" target="_blank">
					<svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
					</svg>
					2. Jalankan Seeder Utama
				</a>

				<a href="<?php echo site_url('migrate/seed_dummy'); ?>" class="btn-primary" style="background-color: #0C4A6E;" target="_blank">
					<svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
					</svg>
					3. Isi Data Contoh Fiktif
				</a>

				<a href="<?php echo site_url('migrate/status'); ?>" class="btn-primary" style="background-color: #475569;" target="_blank">
					<svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
					</svg>
					Lihat Status Tabel
				</a>
			</div>
		</div>

		<!-- Detail Checklist Section -->
		<div class="card-clean p-6 sm:p-8 mb-6">
			<h3 class="text-lg font-bold text-text mb-4">Verifikasi 18 Tabel & Struktur Relasi</h3>

			<div class="divide-y divide-border-card">
				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Pengguna & Guru</div>
						<div class="text-xs text-muted">users (role: admin_utama, admin, guru, kepsek; wajib_ganti_password), guru (user_id FK unik)</div>
					</div>
					<span class="badge-status badge-success">Sesuai ERD</span>
				</div>

				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Data Pokok & Riwayat Kelas</div>
						<div class="text-xs text-muted">tahun_pelajaran, semester, siswa (lengkap data ortu), mapel, kelas, kelas_siswa</div>
					</div>
					<span class="badge-status badge-success">Sesuai ERD</span>
				</div>

				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Jadwal & Indeks Anti-Bentrok</div>
						<div class="text-xs text-muted">jadwal (unik guru+jam dan unik kelas+jam), guru_pengganti (unik tgl+jadwal)</div>
					</div>
					<span class="badge-status badge-success">Anti-Bentrok</span>
				</div>

				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Kehadiran & Kode Harian QR</div>
						<div class="text-xs text-muted">absensi_guru (unik guru+tgl), kode_harian (kode acak unik 10 karakter, status atomik)</div>
					</div>
					<span class="badge-status badge-success">Sesuai ERD</span>
				</div>

				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Jurnal & Absensi Siswa</div>
						<div class="text-xs text-muted">jurnal (snapshot jadwal, unik tgl+jadwal), jurnal_siswa (unik jurnal+siswa, status H/S/I/A)</div>
					</div>
					<span class="badge-status badge-success">Snapshot Aman</span>
				</div>

				<div class="py-3 flex items-center justify-between gap-3">
					<div>
						<div class="text-sm font-semibold text-text">Tabel Pendukung & Keamanan</div>
						<div class="text-xs text-muted">hari_libur, pengaturan (kunci unik), log_aktivitas (audit trail), login_attempt (brute-force defense)</div>
					</div>
					<span class="badge-status badge-success">Lengkap</span>
				</div>
			</div>
		</div>

	</main>

	<!-- Footer -->
	<footer class="border-t border-border-card py-6 text-center text-xs text-muted">
		<div class="max-w-5xl mx-auto px-4">
			&copy; <?php echo html_escape($current_year); ?> <?php echo html_escape($app_name); ?>. Hak cipta dilindungi.
		</div>
	</footer>

</body>
</html>
