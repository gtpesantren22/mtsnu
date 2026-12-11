<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * View: Terminal Scan Kehadiran Siswa
 * Sesuai DATABASE.md dan Bagian 11 & 12 ATURAN_INDUK.md:
 * - Layar penuh kamera aktif terus, memindai otomatis tanpa tombol
 * - Satu ikon kecil untuk ganti kamera (kamera depan / belakang)
 * - Nama lembaga, tanggal, dan jam di bagian atas
 * - Wajib HTTPS, jika izin ditolak tampilkan pesan satu baris
 * - Panel hijau untuk sukses (nama besar, kelas, Datang/Pulang, jam, label Terlambat)
 * - Panel merah untuk gagal dengan pesan singkat
 * - Panel kembali ke mode siaga setelah sekitar 2 detik
 * - QR yang sama tidak diproses ulang dalam 5 detik di klien
 * - Hanya menampilkan nama dan kelas, tanpa riwayat panjang di layar
 * - Nonaktif pada hari libur / non-kerja / fitur mati
 */
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
?>
<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
	<title><?php echo html_escape($title); ?> - <?php echo html_escape($institution); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.2')); ?>">

	<!-- Pustaka QR Scanner Mandiri (Zero CDN) -->
	<script src="<?php echo base_url('assets/js/jsqr.min.js'); ?>"></script>
	<script src="<?php echo base_url('assets/js/qr-scanner.js?v=2.0'); ?>"></script>

	<style>
		html,
		body {
			height: 100%;
			height: 100dvh;
			overflow: hidden;
			background-color: #0F172A;
			color: #F8FAFC;
		}

		/* Bingkai Bidik Scanner */
		.scanner-frame {
			box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.72);
		}

		/* Garis laser pemindai */
		@keyframes scanLaser {
			0% {
				top: 6%;
				opacity: 0.3;
			}

			50% {
				opacity: 1;
			}

			100% {
				top: 94%;
				opacity: 0.3;
			}
		}

		.scan-laser-line {
			animation: scanLaser 2.2s ease-in-out infinite alternate;
		}

		/* Animasi Transisi Halus */
		.panel-pop {
			animation: panelPop 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
		}

		@keyframes panelPop {
			0% {
				opacity: 0;
				transform: scale(0.92);
			}

			100% {
				opacity: 1;
				transform: scale(1);
			}
		}
	</style>
</head>

<body class="relative flex flex-col justify-between font-sans antialiased select-none">

	<!-- ==============================================================
	     1. HEADER TERMINAL (Nama Lembaga, Tanggal, Jam Digital)
	     ============================================================== -->
	<header class="relative z-20 flex-shrink-0 w-full bg-slate-900/90 backdrop-blur-md border-b border-slate-800 px-4 sm:px-6 py-2.5 sm:py-3 flex items-center justify-between shadow-md">
		<!-- Kiri: Logo & Nama Lembaga -->
		<div class="flex items-center gap-3 sm:gap-4 min-w-0">
			<div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-slate-700 flex items-center justify-center p-1 shadow-xs flex-shrink-0">
				<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
					<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="w-full h-full object-contain">
				<?php else: ?>
					<?php echo ui_icon('book', 'w-6 h-6 text-[#006CA8]'); ?>
				<?php endif; ?>
			</div>
			<div class="min-w-0">
				<h1 class="text-sm sm:text-base font-bold text-white tracking-tight truncate leading-tight">
					<?php echo html_escape($institution); ?>
				</h1>
				<p class="text-[11px] sm:text-xs text-slate-400 truncate">Terminal Presensi Siswa (Gerbang)</p>
			</div>
		</div>

		<!-- Kanan: Tanggal, Jam Digital, Ikon Ganti Kamera & Tombol Keluar -->
		<div class="flex items-center gap-3 sm:gap-4 flex-shrink-0">
			<div class="text-right hidden sm:block">
				<div id="live-clock" class="text-base sm:text-lg font-bold text-sky-400 leading-none">
					<?php echo date('H:i:s'); ?> WIB
				</div>
				<div class="text-[11px] text-slate-400 mt-0.5">
					<?php echo html_escape($today_indonesia); ?>
				</div>
			</div>

			<!-- Tombol Ikon Kecil: Ganti Kamera (Depan / Belakang) -->
			<?php if ($can_scan): ?>
				<button type="button"
					id="btn-switch-cam"
					onclick="handleSwitchCamera()"
					class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-800 hover:bg-slate-700 active:bg-slate-600 text-slate-200 border border-slate-700 flex items-center justify-center transition shadow-xs focus:outline-none focus:ring-2 focus:ring-sky-500"
					title="Ganti Kamera (Kamera Depan / Belakang)">
					<!-- Ikon Ganti Kamera -->
					<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
					</svg>
				</button>
			<?php endif; ?>

			<!-- Tombol Dashboard Admin -->
			<a href="<?php echo site_url('admin/dashboard'); ?>"
				class="h-9 sm:h-10 px-3 sm:px-3.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold flex items-center gap-1.5 border border-slate-700 transition"
				title="Kembali ke Dashboard Admin">
				<?php echo ui_icon('home', 'w-4 h-4'); ?>
				<span class="hidden md:inline">Dashboard</span>
			</a>
		</div>
	</header>


	<!-- ==============================================================
	     2. AREA VIDEO SCANNER & VIEWFINDER
	     ============================================================== -->
	<main class="relative flex-1 w-full h-full overflow-hidden flex items-center justify-center bg-black">

		<?php if ($can_scan): ?>
			<!-- Elemen Video Kamera Aktif -->
			<video id="scanner-video" class="absolute inset-0 w-full h-full object-cover" autoplay playsinline muted></video>

			<!-- Overlay Bidik Scanner Presisi -->
			<div class="relative z-10 flex flex-col items-center justify-center pointer-events-none p-4">
				<div class="relative w-64 h-64 sm:w-72 sm:h-72 md:w-80 md:h-80 rounded-3xl scanner-frame border-2 border-sky-400/80 overflow-hidden flex items-center justify-center">
					<!-- Garis Laser Pemindai -->
					<div class="scan-laser-line absolute left-3 right-3 h-0.5 bg-sky-400 shadow-[0_0_12px_#38bdf8]"></div>

					<!-- Sudut Dekoratif Bingkai -->
					<div class="absolute top-2 left-2 w-5 h-5 border-t-4 border-l-4 border-sky-300 rounded-tl-lg"></div>
					<div class="absolute top-2 right-2 w-5 h-5 border-t-4 border-r-4 border-sky-300 rounded-tr-lg"></div>
					<div class="absolute bottom-2 left-2 w-5 h-5 border-b-4 border-l-4 border-sky-300 rounded-bl-lg"></div>
					<div class="absolute bottom-2 right-2 w-5 h-5 border-b-4 border-r-4 border-sky-300 rounded-br-lg"></div>
				</div>
			</div>

			<!-- Pesan Satu Baris Jika Izin Kamera Ditolak / Gagal -->
			<div id="camera-error-banner" class="hidden absolute top-4 left-4 right-4 mx-auto max-w-lg z-30 bg-red-600/95 border border-red-400 text-white text-xs sm:text-sm font-medium px-4 py-2.5 rounded-xl shadow-xl text-center">
				Akses kamera tidak diizinkan atau perangkat belum menggunakan koneksi aman (HTTPS).
			</div>

		<?php else: ?>
			<!-- Tampilan Khusus: Hari Libur / Non-Kerja / Fitur Dimatikan -->
			<div class="z-20 max-w-md w-11/12 bg-slate-900 border border-slate-700 rounded-3xl p-6 sm:p-8 text-center shadow-2xl">
				<div class="w-16 h-16 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-400 flex items-center justify-center mx-auto mb-4">
					<?php echo ui_icon('alert-circle', 'w-8 h-8'); ?>
				</div>
				<h2 class="text-lg sm:text-xl font-bold text-white mb-2">Terminal Sedang Nonaktif</h2>
				<p class="text-sm text-slate-300 leading-relaxed">
					<?php echo html_escape($pesan_terminal); ?>
				</p>
			</div>
		<?php endif; ?>


		<!-- ==============================================================
		     3. PANEL HASIL SCAN (Hijau untuk Sukses, Merah untuk Gagal)
		     ============================================================== -->
		<!-- Panel Sukses (Hijau, Kontras Tinggi & Terbaca Dari Jarak) -->
		<div id="panel-sukses" class="hidden absolute inset-0 z-40 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
			<div class="panel-pop w-full max-w-lg bg-emerald-600 border-2 border-emerald-300 text-white rounded-3xl p-6 sm:p-8 shadow-2xl text-center">
				<!-- Label Jenis Presensi & Terlambat -->
				<div class="flex items-center justify-center gap-2 mb-3">
					<span id="res-badge-tipe" class="inline-flex items-center px-4 py-1 rounded-full text-sm font-black tracking-wider bg-white text-emerald-800 shadow-sm uppercase">
						PRESENSI DATANG
					</span>
					<span id="res-badge-terlambat" class="hidden inline-flex items-center px-3.5 py-1 rounded-full text-xs font-black tracking-wide bg-amber-300 text-amber-950 border border-amber-400 shadow-sm uppercase">
						TERLAMBAT
					</span>
				</div>

				<!-- Nama Siswa Besar (Terbaca Dari Jarak) -->
				<h2 id="res-nama" class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white mb-1 leading-tight break-words">
					Muhammad Rizky
				</h2>

				<!-- Rombel / Kelas -->
				<p id="res-kelas" class="text-base sm:text-xl font-bold text-emerald-100 mb-3">
					Kelas 7A
				</p>

				<!-- Waktu Server Tercatat -->
				<div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-xl bg-emerald-700/80 border border-emerald-400/50 text-white text-lg sm:text-xl font-bold">
					<?php echo ui_icon('history', 'w-5 h-5 text-emerald-200'); ?>
					<span id="res-jam">07:05</span>
					<span class="text-xs font-sans text-emerald-200 font-semibold">WIB</span>
				</div>
			</div>
		</div>

		<!-- Panel Gagal (Merah, Pesan Singkat & Jelas) -->
		<div id="panel-gagal" class="hidden absolute inset-0 z-40 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
			<div class="panel-pop w-full max-w-md bg-rose-700 border-2 border-rose-300 text-white rounded-3xl p-6 sm:p-7 shadow-2xl text-center">
				<div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/20 text-white flex items-center justify-center mx-auto mb-3">
					<?php echo ui_icon('x', 'w-7 h-7 text-white'); ?>
				</div>
				<h3 class="text-lg sm:text-xl font-black uppercase tracking-wide text-white mb-1.5">
					Presensi Ditolak
				</h3>
				<p id="res-gagal-pesan" class="text-sm sm:text-base font-semibold text-rose-100 leading-snug">
					QR Code tidak dikenal.
				</p>
			</div>
		</div>

	</main>


	<!-- ==============================================================
	     4. FOOTER STATUS MODE SIAGA
	     ============================================================== -->
	<footer class="relative z-20 flex-shrink-0 w-full bg-slate-900/90 backdrop-blur-md border-t border-slate-800 px-4 py-2.5 flex items-center justify-center text-center">
		<?php if ($can_scan): ?>
			<div class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-300">
				<span class="relative flex h-2.5 w-2.5">
					<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
					<span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
				</span>
				<span>Mode Siaga: Arahkan QR Kartu Siswa ke Kamera</span>
			</div>
		<?php else: ?>
			<div class="text-xs text-amber-400 font-medium">
				Terminal dinonaktifkan sementara sesuai jadwal kalender sekolah.
			</div>
		<?php endif; ?>
	</footer>


	<!-- ==============================================================
	     5. LOGIKA SCRIPT CLIENT-SIDE
	     ============================================================== -->
	<script>
		// Konfigurasi CSRF Token
		let csrfName = '<?php echo $this->security->get_csrf_token_name(); ?>';
		let csrfHash = '<?php echo $this->security->get_csrf_hash(); ?>';
		const endpointProses = '<?php echo site_url("admin/terminal-scan/proses"); ?>';
		const endpointNotif = '<?php echo site_url("admin/terminal-scan/proses-notifikasi"); ?>';

		// Pelacak scan berulang (QR sama tidak diproses ulang dalam 5 detik di klien)
		const recentScans = {};
		let scannerInstance = null;
		let isProcessing = false;
		let isNotifProcessing = false;
		let activeNotifPromise = null;
		let panelTimer = null;

		// Inisialisasi Audio Chime Web Audio API (Zero File Eksternal)
		function playChime(isSuccess) {
			try {
				const AudioContext = window.AudioContext || window.webkitAudioContext;
				if (!AudioContext) return;
				const ctx = new AudioContext();

				if (isSuccess) {
					// Dua nada tinggi harmonis untuk sukses
					const now = ctx.currentTime;
					const osc1 = ctx.createOscillator();
					const gain1 = ctx.createGain();
					osc1.type = 'sine';
					osc1.frequency.setValueAtTime(587.33, now); // D5
					osc1.frequency.setValueAtTime(880, now + 0.1); // A5
					gain1.gain.setValueAtTime(0.15, now);
					gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
					osc1.connect(gain1);
					gain1.connect(ctx.destination);
					osc1.start(now);
					osc1.stop(now + 0.35);
				} else {
					// Nada rendah pendek untuk penolakan
					const now = ctx.currentTime;
					const osc = ctx.createOscillator();
					const gain = ctx.createGain();
					osc.type = 'sawtooth';
					osc.frequency.setValueAtTime(220, now);
					osc.frequency.linearRampToValueAtTime(160, now + 0.25);
					gain.gain.setValueAtTime(0.2, now);
					gain.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
					osc.connect(gain);
					gain.connect(ctx.destination);
					osc.start(now);
					osc.stop(now + 0.25);
				}
			} catch (e) {
				// AudioContext opsional
			}
		}

		// Jam Digital Header
		function updateLiveClock() {
			const clockEl = document.getElementById('live-clock');
			if (!clockEl) return;
			const now = new Date();
			const h = String(now.getHours()).padStart(2, '0');
			const m = String(now.getMinutes()).padStart(2, '0');
			const s = String(now.getSeconds()).padStart(2, '0');
			clockEl.textContent = `${h}:${m}:${s} WIB`;
		}
		setInterval(updateLiveClock, 1000);

		// Ganti Kamera
		function handleSwitchCamera() {
			if (scannerInstance) {
				scannerInstance.switchCamera();
			}
		}

		// Tampilkan Panel Hasil Sukses
		function showSuccessPanel(data) {
			const panel = document.getElementById('panel-sukses');
			const badgeTipe = document.getElementById('res-badge-tipe');
			const badgeTerlambat = document.getElementById('res-badge-terlambat');
			const namaEl = document.getElementById('res-nama');
			const kelasEl = document.getElementById('res-kelas');
			const jamEl = document.getElementById('res-jam');

			badgeTipe.textContent = (data.tipe === 'Pulang') ? 'PRESENSI PULANG' : 'PRESENSI DATANG';
			if (data.is_terlambat) {
				badgeTerlambat.classList.remove('hidden');
			} else {
				badgeTerlambat.classList.add('hidden');
			}

			namaEl.textContent = data.nama || '-';
			kelasEl.textContent = data.kelas || '-';
			jamEl.textContent = data.jam || '--:--';

			panel.classList.remove('hidden');
			playChime(true);

			clearTimeout(panelTimer);
			panelTimer = setTimeout(() => {
				panel.classList.add('hidden');
				isProcessing = false;
				if (scannerInstance) scannerInstance.resume();
			}, 2000);
		}

		// Tampilkan Panel Hasil Gagal
		function showErrorPanel(message) {
			const panel = document.getElementById('panel-gagal');
			const pesanEl = document.getElementById('res-gagal-pesan');

			pesanEl.textContent = message || 'Pemindaian ditolak.';
			panel.classList.remove('hidden');
			playChime(false);

			clearTimeout(panelTimer);
			panelTimer = setTimeout(() => {
				panel.classList.add('hidden');
				isProcessing = false;
				if (scannerInstance) scannerInstance.resume();
			}, 2000);
		}

		// Pemrosesan QR Code yang Terpindai
		async function handleScan(qrString) {
			if (isProcessing) return;

			const trimmedQr = (qrString || '').trim();
			if (!trimmedQr) return;

			// 1. Batasi QR yang sama agar tidak diproses ulang dalam 5 detik di sisi klien
			const now = Date.now();
			if (recentScans[trimmedQr] && (now - recentScans[trimmedQr] < 5000)) {
				return;
			}
			recentScans[trimmedQr] = now;

			isProcessing = true;
			if (scannerInstance) scannerInstance.pause();

			try {
				// Tunggu sebentar bila pemroses antrean latar sedang berjalan agar CSRF token selalu sinkron
				if (isNotifProcessing && activeNotifPromise) {
					try {
						await activeNotifPromise;
					} catch (e) {}
				}

				// Siapkan payload POST dengan CSRF token
				const formData = new FormData();
				formData.append(csrfName, csrfHash);
				formData.append('qr_code', trimmedQr);

				const response = await fetch(endpointProses, {
					method: 'POST',
					headers: {
						'X-Requested-With': 'XMLHttpRequest'
					},
					body: formData
				});

				const result = await response.json();

				// Perbarui CSRF Token dari balasan server
				if (result.csrf_token) {
					csrfHash = result.csrf_token;
				}
				if (result.csrf_name) {
					csrfName = result.csrf_name;
				}

				if (result.success) {
					showSuccessPanel(result);
				} else {
					showErrorPanel(result.message || 'Presensi gagal dicatat.');
				}
			} catch (err) {
				console.error('Kesalahan kirim scan:', err);
				showErrorPanel('Gagal terhubung ke server terminal.');
			}
		}

		// Inisialisasi Scanner Kamera saat Halaman Dimuat
		<?php if ($can_scan): ?>
			document.addEventListener('DOMContentLoaded', function() {
				const videoEl = document.getElementById('scanner-video');
				const errorBanner = document.getElementById('camera-error-banner');

				// Validasi Protokol HTTPS
				if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
					if (errorBanner) {
						errorBanner.textContent = 'Akses kamera wajib menggunakan koneksi aman (HTTPS).';
						errorBanner.classList.remove('hidden');
					}
					return;
				}

				if (typeof QrCameraScanner === 'function' && videoEl) {
					scannerInstance = new QrCameraScanner({
						video: videoEl,
						facingMode: 'environment',
						onScan: function(code) {
							handleScan(code);
						},
						onError: function(err) {
							console.warn('Camera scanner error:', err);
							if (errorBanner) {
								errorBanner.textContent = 'Akses kamera tidak diizinkan atau tidak ditemukan pada perangkat ini.';
								errorBanner.classList.remove('hidden');
							}
						}
					});

					scannerInstance.start();
				}
			});
		<?php endif; ?>

		// Pemicu latar belakang pemroses antrean notifikasi WA setiap 5 detik tanpa mengubah tampilan terminal
		function triggerBackgroundNotif() {
			if (isProcessing || isNotifProcessing) return;

			isNotifProcessing = true;
			const formData = new FormData();
			formData.append(csrfName, csrfHash);

			activeNotifPromise = fetch(endpointNotif, {
					method: 'POST',
					headers: {
						'X-Requested-With': 'XMLHttpRequest'
					},
					body: formData
				})
				.then(function(r) {
					return r.json();
				})
				.then(function(result) {
					if (result && result.csrf_token) csrfHash = result.csrf_token;
					if (result && result.csrf_name) csrfName = result.csrf_name;
				})
				.catch(function() {
					// Abaikan kegagalan jaringan latar agar terminal tetap berjalan normal
				})
				.finally(function() {
					isNotifProcessing = false;
					activeNotifPromise = null;
				});
		}
		setInterval(triggerBackgroundNotif, 5000);
	</script>
</body>

</html>
<!-- terminal OK -->