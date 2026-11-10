<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Layar Kode QR Presensi Sekolah
 * Sesuai Bagian 6 & 11 ATURAN_INDUK.md:
 * - Halaman penuh untuk komputer TU (100% viewport, responsive tanpa scroll)
 * - Header dan footer selalu terlihat penuh pada berbagai resolusi layar
 * - Satu QR code besar dari kode belum_dipakai
 * - String kode TIDAK ditulis di layar
 * - Polling AJAX 3 detik: berganti otomatis begitu dipakai
 * - Logo dan nama sekolah memiliki jarak yang rapi dan lapang
 */
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
?><!DOCTYPE html>
<html lang="id" class="h-full">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo html_escape($title); ?> - <?php echo html_escape($institution); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.1')); ?>">
	<!-- Pustaka QR Code Lokal Tanpa CDN -->
	<script src="<?php echo base_url('assets/js/qrcode.min.js'); ?>"></script>
	<style>
		html, body {
			height: 100%;
			height: 100dvh;
			overflow: hidden;
		}
	</style>
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] font-sans antialiased h-full flex flex-col justify-between selection:bg-[#E0F2FE]">

	<!-- ==========================================
	     HEADER LAYAR TU (Selalu Tampak Penuh)
	     ========================================== -->
	<header class="flex-shrink-0 w-full bg-white border-b border-[#E2E8F0] px-4 sm:px-8 py-3 sm:py-3.5 flex items-center justify-between shadow-xs z-10">
		<!-- Kiri: Logo & Nama Lembaga (Jarak Lapang & Teratur) -->
		<div class="flex items-center gap-4 sm:gap-5 min-w-0">
			<div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-white border border-[#CBD5E1] flex items-center justify-center p-1.5 shadow-xs flex-shrink-0">
				<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
					<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="w-full h-full object-contain">
				<?php else: ?>
					<?php echo ui_icon('book', 'w-7 h-7 text-[#006CA8]'); ?>
				<?php endif; ?>
			</div>
			<div class="min-w-0">
				<h1 class="text-base sm:text-lg font-bold text-[#0F172A] tracking-tight leading-snug truncate">
					<?php echo html_escape($institution); ?>
				</h1>
				<p class="text-xs text-[#475569] truncate">Layar Presensi Guru & Kepala Sekolah</p>
			</div>
		</div>

		<!-- Kanan: Jam Digital & Tombol Dashboard -->
		<div class="flex items-center gap-3 sm:gap-4 flex-shrink-0">
			<div class="text-right hidden sm:block">
				<div id="live-clock" class="text-base sm:text-lg font-bold font-mono text-[#006CA8] leading-none">
					<?php echo date('H:i:s'); ?> WIB
				</div>
				<div class="text-xs text-[#475569] mt-0.5">
					<?php echo html_escape($today_indonesia); ?>
				</div>
			</div>

			<a href="<?php echo site_url('admin/dashboard'); ?>"
			   class="h-9 sm:h-10 px-3 sm:px-4 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-xs font-semibold flex items-center gap-1.5 transition"
			   title="Kembali ke Dashboard Admin">
				<?php echo ui_icon('home', 'w-4 h-4'); ?>
				<span class="hidden md:inline">Dashboard</span>
			</a>
		</div>
	</header>


	<!-- ==========================================
	     KONTEN UTAMA: KARTU QR RESPONSIF (Tinggi Menyesuaikan Device)
	     ========================================== -->
	<main class="flex-1 min-h-0 flex items-center justify-center p-3 sm:p-5 overflow-hidden">
		<div class="w-full max-w-sm sm:max-w-md bg-white border border-[#E2E8F0] rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm text-center flex flex-col items-center justify-center max-h-full">
			
			<!-- Judul & Instruksi Singkat -->
			<div class="mb-2.5">
				<h2 class="text-lg sm:text-xl font-bold text-[#0F172A] tracking-tight">
					Pindai QR Presensi
				</h2>
				<p class="text-xs text-[#475569] mt-0.5 leading-relaxed">
					Buka kamera presensi dari HP Anda untuk absen datang atau pulang.
				</p>
			</div>

			<!-- Wadah QR Code (Ukurannya Menyesuaikan Tinggi Device) -->
			<div class="p-3 sm:p-3.5 bg-white rounded-2xl border-2 border-[#006CA8]/25 shadow-xs inline-flex items-center justify-center transition-all duration-300" id="qr-container">
				<div id="qrcode" class="flex items-center justify-center"></div>
			</div>

			<!-- Indikator Status Aktif & Siap Pindai -->
			<div class="mt-2.5 flex items-center justify-center gap-2">
				<span class="relative flex h-2.5 w-2.5">
					<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
					<span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
				</span>
				<span class="text-xs font-semibold text-emerald-700">
					QR Code Siap Dipindai
				</span>
			</div>
			<p class="text-[11px] text-[#475569] mt-0.5">
				QR berlaku sekali pakai & berganti otomatis begitu berhasil dipindai.
			</p>

		</div>
	</main>


	<!-- ==========================================
	     FOOTER LAYAR TU (Selalu Tampak Penuh di Bawah)
	     ========================================== -->
	<footer class="flex-shrink-0 w-full bg-white border-t border-[#E2E8F0] px-4 sm:px-8 py-2.5 sm:py-3 z-10">
		<div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2.5 text-xs">
			<!-- Info Pemakaian Terakhir -->
			<div class="flex items-center gap-2.5 w-full sm:w-auto min-w-0">
				<span class="px-2.5 py-1 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] font-bold text-[11px] flex-shrink-0">
					Aktivitas Terakhir
				</span>
				<div id="last-used-container" class="text-[#0F172A] truncate font-medium">
					<?php if ($last_used): ?>
						<span id="last-used-text">
							<strong><?php echo html_escape($last_used->guru_nama); ?></strong> &bull; 
							Absen <?php echo ucfirst((string)$last_used->jenis_absen); ?> pukul 
							<?php echo date('H:i:s', strtotime($last_used->dipakai_pada)); ?> WIB
						</span>
					<?php else: ?>
						<span id="last-used-text" class="text-[#475569] italic">
							Belum ada aktivitas presensi pada hari ini.
						</span>
					<?php endif; ?>
				</div>
			</div>

			<!-- Status Sinkronisasi Real-time -->
			<div class="text-[11px] text-[#475569] flex items-center gap-2 flex-shrink-0">
				<span>Pemeriksaan otomatis tiap 3 detik</span>
				<span id="sync-dot" class="w-1.5 h-1.5 rounded-full bg-[#006CA8]"></span>
			</div>
		</div>
	</footer>


	<!-- JavaScript Logika Pembuat QR Dinamis & Polling 3 Detik -->
	<script>
		let currentCode = "<?php echo addslashes($active_code); ?>";
		let qrGenerator = null;
		let currentQrSize = 240;

		/**
		 * Hitung ukuran QR optimal berdasarkan tinggi dan lebar viewport pembuka
		 */
		function calculateOptimalQrSize() {
			const vh = window.innerHeight;
			const vw = window.innerWidth;
			// Overhead: header (~60px) + footer (~50px) + padding (~30px) + teks kartu (~140px) = ~280px
			let available = Math.min(vh - 280, vw - 80);
			if (available > 280) available = 280;
			if (available < 170) available = 170;
			return Math.floor(available);
		}

		/**
		 * Render atau re-render QR Code di layar
		 */
		function renderQrCode(size) {
			const qrTarget = document.getElementById("qrcode");
			if (!qrTarget) return;

			qrTarget.innerHTML = "";
			currentQrSize = size;

			qrGenerator = new QRCode(qrTarget, {
				text: currentCode,
				width: size,
				height: size,
				colorDark: "#0F172A",
				colorLight: "#FFFFFF",
				correctLevel: QRCode.CorrectLevel.M
			});
		}

		// Inisialisasi saat DOM siap
		document.addEventListener('DOMContentLoaded', function() {
			renderQrCode(calculateOptimalQrSize());

			// Polling status kode setiap 3 detik (3000 ms)
			setInterval(checkActiveCode, 3000);

			// Jam Digital
			setInterval(updateLiveClock, 1000);
		});

		// Respon dinamis saat ukuran jendela browser diubah
		window.addEventListener('resize', function() {
			const optimalSize = calculateOptimalQrSize();
			if (Math.abs(optimalSize - currentQrSize) > 20) {
				renderQrCode(optimalSize);
			}
		});

		/**
		 * Periksa status kode aktif dan aktivitas terakhir ke server
		 */
		function checkActiveCode() {
			const syncDot = document.getElementById('sync-dot');
			if (syncDot) syncDot.classList.add('opacity-30');

			fetch("<?php echo site_url('admin/layar-qr/status'); ?>")
				.then(response => {
					if (!response.ok) throw new Error('Gagal menghubungi server');
					return response.json();
				})
				.then(data => {
					if (syncDot) syncDot.classList.remove('opacity-30');

					if (data.success && data.kode) {
						// Jika kode berganti (karena sudah dipakai absen oleh guru)
						if (data.kode !== currentCode) {
							currentCode = data.kode;
							
							if (qrGenerator) {
								qrGenerator.makeCode(currentCode);
							} else {
								renderQrCode(calculateOptimalQrSize());
							}

							// Animasi transisi visual halus
							const container = document.getElementById('qr-container');
							if (container) {
								container.classList.add('scale-105', 'border-emerald-500');
								setTimeout(() => {
									container.classList.remove('scale-105', 'border-emerald-500');
								}, 400);
							}
						}

						// Perbarui keterangan aktivitas terakhir
						const lastUsedEl = document.getElementById('last-used-text');
						if (lastUsedEl) {
							if (data.last_used) {
								lastUsedEl.innerHTML = `<strong>${escapeHtml(data.last_used.guru_nama)}</strong> &bull; Absen ${escapeHtml(data.last_used.jenis_absen)} pukul ${escapeHtml(data.last_used.jam)} WIB`;
								lastUsedEl.classList.remove('text-[#475569]', 'italic');
							} else {
								lastUsedEl.innerHTML = 'Belum ada aktivitas presensi pada hari ini.';
								lastUsedEl.classList.add('text-[#475569]', 'italic');
							}
						}
					}
				})
				.catch(err => {
					if (syncDot) syncDot.classList.remove('opacity-30');
					console.error("Gagal memeriksa kode:", err);
				});
		}

		/**
		 * Pembaruan Jam Digital di Header
		 */
		function updateLiveClock() {
			const now = new Date();
			const h = String(now.getHours()).padStart(2, '0');
			const m = String(now.getMinutes()).padStart(2, '0');
			const s = String(now.getSeconds()).padStart(2, '0');
			const clockEl = document.getElementById('live-clock');
			if (clockEl) {
				clockEl.textContent = `${h}:${m}:${s} WIB`;
			}
		}

		/**
		 * Helper escape HTML string untuk keamanan XSS di browser
		 */
		function escapeHtml(text) {
			if (!text) return '';
			const div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		}
	</script>
</body>
</html>
