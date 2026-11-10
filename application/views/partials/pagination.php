<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Pagination Terstandar
 * Sesuai Bagian 10, 11, dan 12 ATURAN_INDUK.md
 * 
 * Aturan:
 * - Tidak tampil jika data hanya satu halaman ($total_pages <= 1)
 * - Tombol sebelumnya, sesudahnya, dan angka: minimal 40 x 40 px (44 px di HP), rounded-xl, jarak 4 - 8 px, teks 14 px.
 * - Halaman aktif: bg-[#006CA8] (primary-dark), teks putih, border-[#006CA8].
 * - Tombol lain: bg-white, border-[#64748B], text-[#0F172A], hover:bg-[#F8FAFC].
 * - Tombol nonaktif: bg-gray-100, border-gray-200, text-gray-400, cursor-not-allowed.
 * - Angka halaman dibatasi: pertama, terakhir, aktif dengan satu tetangga kiri dan kanan, serta titik-titik di antaranya.
 * - Kiri: "Menampilkan 1 sampai 10 dari 120 data". Kanan: tombol halaman.
 * - Di HP: hanya sebelumnya dan sesudahnya dengan teks "Halaman X dari Y" di tengah.
 */

$current_page = isset($current_page) ? (int)$current_page : 1;
$total_pages  = isset($total_pages) ? (int)$total_pages : 1;
$total_rows   = isset($total_rows) ? (int)$total_rows : 0;
$per_page     = isset($per_page) ? (int)$per_page : 10;
$base_url     = isset($base_url) ? $base_url : current_url();
$page_param   = isset($page_param) ? $page_param : 'page';
$query_params = isset($query_params) && is_array($query_params) ? $query_params : array();

// Aturan: Tidak tampil jika data hanya satu halaman atau kosong
if ($total_pages <= 1) {
	return;
}

$start = ($current_page - 1) * $per_page + 1;
$end = min($current_page * $per_page, $total_rows);
if ($total_rows === 0) {
	$start = 0;
	$end = 0;
}

// Fungsi pembantu pembuatan URL halaman
$get_page_link = function($page) use ($base_url, $page_param, $query_params) {
	$params = $query_params;
	$params[$page_param] = $page;
	$query_str = http_build_query($params);
	return $base_url . ($query_str ? '?' . $query_str : '');
};

// Hitung window angka halaman: pertama, terakhir, aktif dengan satu tetangga kiri dan kanan
$pages = array();
for ($i = 1; $i <= $total_pages; $i++) {
	if ($i === 1 || $i === $total_pages || abs($i - $current_page) <= 1) {
		$pages[] = $i;
	}
}
$pages = array_unique($pages);
sort($pages);
?>

<div class="pt-5 mt-4 border-t border-[#E2E8F0] select-none">

	<!-- 1. Tampilan Desktop & Tablet (lebar >= 640px) -->
	<div class="hidden sm:flex items-center justify-between gap-4">
		<!-- Kiri: Keterangan Jumlah Data -->
		<div class="text-sm text-[#475569]">
			Menampilkan <span class="font-semibold text-[#0F172A]"><?php echo $start; ?></span> sampai <span class="font-semibold text-[#0F172A]"><?php echo $end; ?></span> dari <span class="font-semibold text-[#0F172A]"><?php echo $total_rows; ?></span> data
		</div>

		<!-- Kanan: Tombol Halaman (minimal 40x40px, rounded-xl, gap-1.5, teks 14px) -->
		<div class="flex items-center gap-1.5">
			<!-- Tombol Sebelumnya -->
			<?php if ($current_page > 1): ?>
				<a href="<?php echo $get_page_link($current_page - 1); ?>"
				   class="min-w-[40px] h-10 px-3.5 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-center font-medium text-sm transition"
				   aria-label="Halaman Sebelumnya">
					Sebelumnya
				</a>
			<?php else: ?>
				<span class="min-w-[40px] h-10 px-3.5 rounded-xl border border-gray-200 bg-gray-100 text-gray-400 flex items-center justify-center font-medium text-sm cursor-not-allowed pointer-events-none"
					  aria-disabled="true">
					Sebelumnya
				</span>
			<?php endif; ?>

			<!-- Angka Halaman Dibatasi dengan Titik-titik (...) -->
			<?php
				$prev_page_num = 0;
				foreach ($pages as $p):
					if ($prev_page_num > 0 && $p > ($prev_page_num + 1)):
			?>
						<span class="flex items-center justify-center min-w-[32px] h-10 text-sm font-semibold text-[#64748B] tracking-widest px-1">
							&hellip;
						</span>
			<?php
					endif;
					$prev_page_num = $p;

					if ($p === $current_page):
			?>
						<span class="min-w-[40px] h-10 px-3 rounded-xl bg-[#006CA8] border border-[#006CA8] text-white flex items-center justify-center font-bold text-sm shadow-sm"
							  aria-current="page">
							<?php echo $p; ?>
						</span>
			<?php
					else:
			?>
						<a href="<?php echo $get_page_link($p); ?>"
						   class="min-w-[40px] h-10 px-3 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-center font-medium text-sm transition">
							<?php echo $p; ?>
						</a>
			<?php
					endif;
				endforeach;
			?>

			<!-- Tombol Selanjutnya -->
			<?php if ($current_page < $total_pages): ?>
				<a href="<?php echo $get_page_link($current_page + 1); ?>"
				   class="min-w-[40px] h-10 px-3.5 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-center font-medium text-sm transition"
				   aria-label="Halaman Selanjutnya">
					Selanjutnya
				</a>
			<?php else: ?>
				<span class="min-w-[40px] h-10 px-3.5 rounded-xl border border-gray-200 bg-gray-100 text-gray-400 flex items-center justify-center font-medium text-sm cursor-not-allowed pointer-events-none"
					  aria-disabled="true">
					Selanjutnya
				</span>
			<?php endif; ?>
		</div>
	</div>

	<!-- 2. Tampilan HP (lebar < 640px) -->
	<div class="flex sm:hidden flex-col gap-2.5 w-full">
		<!-- Keterangan Data -->
		<div class="text-xs text-[#475569] text-center">
			Menampilkan <span class="font-semibold text-[#0F172A]"><?php echo $start; ?></span> sampai <span class="font-semibold text-[#0F172A]"><?php echo $end; ?></span> dari <span class="font-semibold text-[#0F172A]"><?php echo $total_rows; ?></span> data
		</div>

		<!-- Tombol Sebelumnya, Teks Tengah Halaman X dari Y, Tombol Selanjutnya (Tinggi 44px di HP) -->
		<div class="flex items-center justify-between gap-2 w-full">
			<!-- Tombol Sebelumnya di HP -->
			<?php if ($current_page > 1): ?>
				<a href="<?php echo $get_page_link($current_page - 1); ?>"
				   class="flex-1 min-w-[44px] h-11 px-3 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-center font-medium text-sm transition">
					Sebelumnya
				</a>
			<?php else: ?>
				<span class="flex-1 min-w-[44px] h-11 px-3 rounded-xl border border-gray-200 bg-gray-100 text-gray-400 flex items-center justify-center font-medium text-sm cursor-not-allowed pointer-events-none">
					Sebelumnya
				</span>
			<?php endif; ?>

			<!-- Teks Halaman X dari Y di Tengah -->
			<div class="px-2 text-center text-sm font-semibold text-[#0F172A] whitespace-nowrap">
				Halaman <?php echo $current_page; ?> dari <?php echo $total_pages; ?>
			</div>

			<!-- Tombol Selanjutnya di HP -->
			<?php if ($current_page < $total_pages): ?>
				<a href="<?php echo $get_page_link($current_page + 1); ?>"
				   class="flex-1 min-w-[44px] h-11 px-3 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-center font-medium text-sm transition">
					Selanjutnya
				</a>
			<?php else: ?>
				<span class="flex-1 min-w-[44px] h-11 px-3 rounded-xl border border-gray-200 bg-gray-100 text-gray-400 flex items-center justify-center font-medium text-sm cursor-not-allowed pointer-events-none">
					Selanjutnya
				</span>
			<?php endif; ?>
		</div>
	</div>

</div>
