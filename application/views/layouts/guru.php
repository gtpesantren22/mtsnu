<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Layout: Guru & Kepala Sekolah
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md:
 * - Top bar 56px, latar #006CA8, sticky dengan safe area, logo 32px + nama lembaga 15px semi-tebal.
 * - Tanpa label peran, tanpa tombol keluar di top bar, tanpa subjudul.
 * - Konten 1 kolom dibatasi ~480px di desktop, menu bawah tetap.
 */

$title = isset($title) ? $title : 'Beranda';
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
$user_name = isset($user_name) ? $user_name : 'Bapak/Ibu Guru';
$user_role = isset($user_role) ? $user_role : 'guru'; // 'guru' | 'kepsek'
$active_tab = isset($active_tab) ? $active_tab : 'beranda';
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
	<title><?php echo html_escape($title); ?> - <?php echo html_escape($institution); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.2')); ?>">
	<!-- Pustaka QR Decoder Lokal Mandiri -->
	<script src="<?php echo base_url('assets/js/jsqr.min.js'); ?>"></script>
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] font-sans antialiased min-h-screen">

	<!-- Kontainer Pembungkus Mobile First (Maksimal ~480px di Tengah saat di Desktop) -->
	<div class="max-w-md mx-auto md:max-w-lg min-h-screen bg-[#F8FAFC] flex flex-col relative shadow-sm border-x border-gray-100/50 pb-24">

		<!-- Top Bar Ringkas (56 px, Latar #006CA8, Sticky dengan Safe Area) -->
		<header class="sticky top-0 z-30 bg-[#006CA8] text-white shadow-sm select-none" style="padding-top: env(safe-area-inset-top, 0px);">
			<div class="h-14 px-4 flex items-center justify-between gap-3">
				<div class="flex items-center gap-3 min-w-0 flex-1">
					<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
						<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="w-8 h-8 rounded-lg object-contain bg-white p-0.5 shadow-xs flex-shrink-0">
					<?php else: ?>
						<div class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center border border-white/20 flex-shrink-0">
							<?php echo ui_icon('book', 'w-4 h-4 text-white'); ?>
						</div>
					<?php endif; ?>
					<h1 class="text-[15px] font-semibold text-white truncate leading-none">
						<?php echo html_escape($institution); ?>
					</h1>
				</div>

				<!-- Tombol Icon Logout di sebelah kanan (end) -->
				<button type="button"
						onclick="uiOpenModal('modal-konfirmasi-logout')"
						class="w-9 h-9 rounded-xl flex items-center justify-center text-white/90 hover:text-white hover:bg-white/15 active:bg-white/20 transition flex-shrink-0 focus:outline-none"
						title="Keluar dari Aplikasi"
						aria-label="Keluar dari Aplikasi">
					<?php echo ui_icon('logout', 'w-5 h-5 text-white'); ?>
				</button>
			</div>
		</header>

		<!-- Main Content Slot (Tidak ada kartu yang saling menimpa, margin normal) -->
		<main class="px-4 py-4 sm:py-5 flex-1 space-y-5">
			<?php
				if (isset($content)) {
					echo $content;
				} elseif (isset($view_content)) {
					echo $view_content;
				}
			?>
		</main>

		<!-- Menu Bawah (Bottom Navigation) -->
		<?php if (empty($hide_bottom_nav)): ?>
			<?php $this->load->view('partials/bottom_nav_guru', array('active_tab' => $active_tab, 'role' => $user_role)); ?>
		<?php endif; ?>

	</div>

	<!-- Modal Handler Global -->
	<?php $this->load->view('partials/modal'); ?>

	<!-- Modal Konfirmasi Logout yang Ramah Pengguna (Tersedia di Setiap Halaman Guru & Kepsek) -->
	<?php
		$body_logout = '
		<div class="text-center py-2">
			<div class="w-14 h-14 mx-auto rounded-full bg-red-50 text-red-600 flex items-center justify-center mb-3.5 border border-red-100 shadow-2xs">
				' . ui_icon('logout', 'w-7 h-7 text-red-600') . '
			</div>
			<h4 class="text-base font-bold text-[#0F172A] mb-1.5">Ingin Keluar dari Aplikasi?</h4>
			<p class="text-xs text-[#475569] leading-relaxed">
				Sesi penggunaan akun Anda akan diakhiri. Pastikan presensi dan pengisian jurnal mengajar Anda hari ini telah tersimpan.
			</p>
		</div>';

		$footer_logout = '
		<div class="w-full flex items-center justify-end gap-2.5">
			<button type="button"
					onclick="uiCloseModal(\'modal-konfirmasi-logout\')"
					class="h-11 px-4 rounded-xl border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] text-xs font-semibold transition flex-1 sm:flex-initial">
				Batal
			</button>
			<form action="' . site_url('auth/logout') . '" method="POST" class="inline-flex flex-1 sm:flex-initial m-0 p-0">
				<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">
				<button type="submit"
				   class="w-full h-11 px-5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition shadow-sm inline-flex items-center justify-center gap-1.5">
					' . ui_icon('logout', 'w-4 h-4 text-white') . '
					<span>Ya, Keluar</span>
				</button>
			</form>
		</div>';

		echo ui_modal('modal-konfirmasi-logout', 'Konfirmasi Keluar', $body_logout, $footer_logout, 'sm');
	?>

</body>
</html>