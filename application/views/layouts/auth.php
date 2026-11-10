<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Layout: Auth (Halaman Login)
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md
 */

$title = isset($title) ? $title : 'Masuk';
$app_name = isset($app_name) ? $app_name : 'Absensi & Jurnal KBM';
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
$current_year = date('Y');
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo html_escape($title); ?> - <?php echo html_escape($institution); ?></title>
	<link rel="stylesheet" href="<?php echo base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1.1')); ?>">
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] font-sans antialiased min-h-screen flex flex-col justify-between">

	<div class="flex-1 flex items-center justify-center p-4 sm:p-6">
		<div class="w-full max-w-[400px]">
			<!-- Blok Judul Tunggal di Tengah -->
			<div class="text-center mb-6">
				<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
					<div class="w-16 h-16 rounded-2xl bg-white border border-[#E2E8F0] p-1.5 flex items-center justify-center mx-auto mb-3 shadow-xs">
						<img src="<?php echo base_url($institution_logo); ?>" alt="Logo <?php echo html_escape($institution); ?>" class="w-full h-full object-contain">
					</div>
				<?php else: ?>
					<div class="w-12 h-12 rounded-2xl bg-[#006CA8] text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
						<?php echo ui_icon('book', 'w-6 h-6'); ?>
					</div>
				<?php endif; ?>
				<h1 class="text-xl font-bold text-[#0F172A] tracking-tight"><?php echo html_escape($institution); ?></h1>
				<p class="text-xs text-[#475569] mt-0.5"><?php echo html_escape($app_name); ?></p>
			</div>

			<!-- Slot Konten Kartu Auth -->
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 sm:p-8 shadow-card">
				<?php
					if (isset($content)) {
						echo $content;
					} elseif (isset($view_content)) {
						echo $view_content;
					}
				?>
			</div>
		</div>
	</div>

	<!-- Footer Satu Baris -->
	<footer class="py-4 text-center text-xs text-[#475569]">
		&copy; <?php echo html_escape($current_year); ?> <?php echo html_escape($institution); ?>.
	</footer>

</body>
</html>

