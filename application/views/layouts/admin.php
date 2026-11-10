<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Layout: Admin (Admin Utama & Admin)
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md
 *
 * Sidebar di desktop (w-64), menu geser di HP, area konten admin LEBAR PENUH tanpa max-w.
 */

$title = isset($title) ? $title : 'Dashboard';
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
$role = isset($role) ? $role : 'admin_utama';
$user_name = isset($user_name) ? $user_name : 'Administrator';
$active_url = isset($active_url) ? $active_url : 'admin/dashboard';
$semester_aktif = isset($semester_aktif) ? $semester_aktif : 'Semester Ganjil 2026/2027';
$current_year = date('Y');
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo html_escape($title); ?> - Admin <?php echo html_escape($institution); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.1')); ?>">
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] font-sans antialiased min-h-screen flex flex-col">

	<!-- Sidebar Desktop & Menu Geser Mobile -->
	<?php $this->load->view('partials/sidebar_admin', array(
		'active_url'       => $active_url,
		'role'             => $role,
		'user_name'        => $user_name,
		'institution'      => $institution,
		'institution_logo' => $institution_logo,
	)); ?>

	<!-- Pembungkus Konten Utama: Dimulai dari tepi kanan sidebar (lg:pl-64) -->
	<div class="lg:pl-64 flex-1 flex flex-col min-w-0">

		<!-- Top Header Desktop (Hanya di layar Desktop Besar untuk status info) -->
		<header class="hidden lg:flex items-center justify-between px-8 py-4 bg-white border-b border-[#E2E8F0] sticky top-0 z-20">
			<div class="flex items-center gap-3">
				<h2 class="text-lg font-bold text-[#0F172A] leading-tight"><?php echo html_escape($title); ?></h2>
				<span class="text-xs text-[#475569] bg-[#F8FAFC] border border-[#E2E8F0] px-2.5 py-1 rounded-md font-medium">
					<?php 
						if (is_object($semester_aktif)) {
							echo html_escape('Semester ' . ($semester_aktif->nama ?? '') . ' ' . ($semester_aktif->tahun_pelajaran_nama ?? ''));
						} else {
							echo html_escape($semester_aktif ? $semester_aktif : 'Belum Ada Semester Aktif');
						}
					?>
				</span>
			</div>
			<div class="flex items-center gap-3">
				<span class="text-xs text-[#475569] font-medium"><?php echo html_escape($user_name); ?></span>
				<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-[#E0F2FE] text-[#0C4A6E]">
					<?php echo ($role === 'admin_utama') ? 'Admin Utama' : 'Admin'; ?>
				</span>
			</div>
		</header>

		<!-- Area Konten Lebar Penuh (Aturan Bagian 12: Tanpa max-w, container, atau mx-auto) -->
		<main class="flex-1 p-4 sm:p-6 lg:p-8 min-w-0">
			<?php
				if (isset($content)) {
					echo $content;
				} elseif (isset($view_content)) {
					echo $view_content;
				}
			?>
		</main>

		<!-- Footer Satu Baris Admin -->
		<footer class="px-4 sm:px-6 lg:px-8 py-4 border-t border-[#E2E8F0] bg-white text-xs text-[#475569] flex flex-col sm:flex-row items-center justify-between gap-2">
			<p>&copy; <?php echo html_escape($current_year); ?> <?php echo html_escape($institution); ?>. Absensi & Jurnal KBM.</p>
			<p class="text-[11px] text-gray-400">CodeIgniter 3 + Tailwind CSS</p>
		</footer>

	</div>

	<!-- Modal Handler Global -->
	<?php $this->load->view('partials/modal'); ?>

</body>
</html>
