<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Simulator Viewport Galeri (360px & 1280px)
 * Digunakan untuk menguji responsiveness layout di 360px (mobile) dan 1280px (desktop)
 * sesuai Bagian 11 & 12 ATURAN_INDUK.md.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Simulator Viewport Galeri - MTs Darul Ulum</title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.1')); ?>">
	<style>
		body {
			background-color: #0F172A;
			color: #F8FAFC;
			font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
			margin: 0;
			padding: 0;
			overflow-x: hidden;
		}
		.sim-wrapper {
			transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
		}
	</style>
</head>
<body class="min-h-screen flex flex-col">

	<!-- Top Toolbar Simulator -->
	<header class="bg-[#1E293B] border-b border-[#334155] px-4 py-3 sticky top-0 z-50 shadow-md">
		<div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
			<!-- Title & Logo -->
			<div class="flex items-center gap-3">
				<div class="w-8 h-8 rounded-lg bg-[#0083C6] flex items-center justify-center font-bold text-white text-sm">
					DU
				</div>
				<div>
					<h1 class="text-sm font-bold text-white leading-tight">Simulator Viewport Desain</h1>
					<p class="text-[11px] text-[#94A3B8]">Validasi Responsivitas 360px &amp; 1280px</p>
				</div>
			</div>

			<!-- Presets Lebar Layar -->
			<div class="flex items-center gap-1.5 bg-[#0F172A] p-1 rounded-xl border border-[#334155]">
				<span class="text-[11px] text-[#94A3B8] font-semibold px-2">Ukuran:</span>
				<button type="button" onclick="setViewport('360px', 'HP (360px)')" class="vp-btn px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#006CA8] text-white hover:bg-[#0083C6] transition active" data-width="360px">
					360px (HP)
				</button>
				<button type="button" onclick="setViewport('412px', 'HP Besar (412px)')" class="vp-btn px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#1E293B] text-[#94A3B8] hover:text-white hover:bg-[#334155] transition" data-width="412px">
					412px
				</button>
				<button type="button" onclick="setViewport('768px', 'Tablet (768px)')" class="vp-btn px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#1E293B] text-[#94A3B8] hover:text-white hover:bg-[#334155] transition" data-width="768px">
					768px (Tablet)
				</button>
				<button type="button" onclick="setViewport('1280px', 'Desktop (1280px)')" class="vp-btn px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#1E293B] text-[#94A3B8] hover:text-white hover:bg-[#334155] transition" data-width="1280px">
					1280px (Desktop)
				</button>
				<button type="button" onclick="setViewport('100%', 'Penuh (100%)')" class="vp-btn px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#1E293B] text-[#94A3B8] hover:text-white hover:bg-[#334155] transition" data-width="100%">
					100%
				</button>
			</div>

			<!-- Pemilih Layout Target -->
			<div class="flex items-center gap-2">
				<label for="layoutSelector" class="text-[11px] text-[#94A3B8] font-semibold">Layout:</label>
				<select id="layoutSelector" onchange="changeLayout(this.value)" class="bg-[#0F172A] border border-[#334155] text-white text-xs rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-1 focus:ring-[#0083C6]">
					<option value="admin">Layout Admin (Desktop &amp; Drawer)</option>
					<option value="guru">Layout Guru (Mobile &amp; Menu Bawah)</option>
					<option value="kepsek">Layout Kepsek (Rekap)</option>
					<option value="auth">Layout Auth (Login)</option>
				</select>

				<button type="button" onclick="reloadFrame()" class="p-1.5 rounded-lg bg-[#334155] hover:bg-[#475569] text-white transition" title="Muat Ulang Frame">
					<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
				</button>
				<a id="btnOpenDirect" href="<?php echo site_url('galeri?layout=admin'); ?>" target="_blank" class="p-1.5 rounded-lg bg-[#006CA8] hover:bg-[#0083C6] text-white transition" title="Buka Langsung di Tab Baru">
					<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
				</a>
			</div>
		</div>
	</header>

	<!-- Informasi & Checklist Aturan Induk -->
	<aside class="bg-[#1E293B]/70 border-b border-[#334155] px-4 py-2 text-xs text-[#94A3B8]">
		<div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
			<div class="flex items-center gap-2">
				<span class="inline-block w-2 h-2 rounded-full bg-emerald-400"></span>
				<span>Viewport Aktif: <strong id="lblActiveWidth" class="text-white">360px (HP)</strong></span>
				<span class="text-[#475569]">|</span>
				<span class="hidden sm:inline">Patuhi Aturan Induk Bagian 11 &amp; 12: Tanpa horizontal scroll di 360px, lebar penuh di 1280px.</span>
			</div>
			<div class="flex items-center gap-2">
				<a href="<?php echo site_url('galeri?layout=admin'); ?>" class="text-[#0083C6] hover:underline">Galeri Admin</a>
				<span class="text-[#475569]">&bull;</span>
				<a href="<?php echo site_url('galeri?layout=guru'); ?>" class="text-[#0083C6] hover:underline">Galeri Guru</a>
				<span class="text-[#475569]">&bull;</span>
				<a href="<?php echo site_url('galeri?layout=auth'); ?>" class="text-[#0083C6] hover:underline">Galeri Auth</a>
			</div>
		</div>
	</aside>

	<!-- Main Canvas Simulator -->
	<main class="flex-1 flex justify-center items-start p-4 md:p-6 overflow-auto bg-[#0B1120]">
		<div id="simWrapper" class="sim-wrapper w-[360px] max-w-full bg-white rounded-2xl shadow-2xl overflow-hidden border border-[#334155] flex flex-col" style="height: 840px;">
			<!-- Header Bingkai Frame -->
			<div class="bg-[#E2E8F0] px-4 py-2 border-b border-[#CBD5E1] flex items-center justify-between select-none">
				<div class="flex items-center gap-1.5">
					<span class="w-3 h-3 rounded-full bg-red-400 inline-block"></span>
					<span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span>
					<span class="w-3 h-3 rounded-full bg-emerald-400 inline-block"></span>
				</div>
				<div id="frameUrlLabel" class="text-[11px] font-mono text-[#475569] bg-white px-3 py-0.5 rounded-md border border-[#CBD5E1] truncate max-w-[240px] sm:max-w-md">
					/galeri?layout=admin
				</div>
				<div class="text-[11px] font-bold text-[#64748B]" id="frameDimensionLabel">
					360 &times; 840
				</div>
			</div>

			<!-- Iframe Simulator -->
			<iframe id="previewFrame" src="<?php echo site_url('galeri?layout=admin'); ?>" class="w-full flex-1 border-0 bg-[#F8FAFC]" title="Pratinjau Komponen"></iframe>
		</div>
	</main>

	<script>
		const baseUrl = "<?php echo site_url('galeri'); ?>";
		const simWrapper = document.getElementById('simWrapper');
		const previewFrame = document.getElementById('previewFrame');
		const lblActiveWidth = document.getElementById('lblActiveWidth');
		const frameUrlLabel = document.getElementById('frameUrlLabel');
		const frameDimensionLabel = document.getElementById('frameDimensionLabel');
		const btnOpenDirect = document.getElementById('btnOpenDirect');
		const layoutSelector = document.getElementById('layoutSelector');
		let currentWidth = '360px';
		let currentLayout = 'admin';

		function setViewport(width, label) {
			currentWidth = width;
			simWrapper.style.width = width;
			lblActiveWidth.textContent = label;
			frameDimensionLabel.textContent = (width === '100%' ? '100%' : width) + ' × 840';

			document.querySelectorAll('.vp-btn').forEach(btn => {
				if (btn.getAttribute('data-width') === width) {
					btn.classList.add('bg-[#006CA8]', 'text-white', 'active');
					btn.classList.remove('bg-[#1E293B]', 'text-[#94A3B8]');
				} else {
					btn.classList.remove('bg-[#006CA8]', 'text-white', 'active');
					btn.classList.add('bg-[#1E293B]', 'text-[#94A3B8]');
				}
			});
		}

		function changeLayout(layout) {
			currentLayout = layout;
			const targetUrl = baseUrl + '?layout=' + layout;
			previewFrame.src = targetUrl;
			frameUrlLabel.textContent = '/galeri?layout=' + layout;
			btnOpenDirect.href = targetUrl;
		}

		function reloadFrame() {
			previewFrame.contentWindow.location.reload();
		}
	</script>
</body>
</html>

