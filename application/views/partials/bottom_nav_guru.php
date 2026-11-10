<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Menu Bawah (Bottom Navigation) Halaman Guru & Kepala Sekolah
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md
 *
 * Variabel:
 * - $active_tab (string) 'beranda' | 'jadwal' | 'rekap' | 'riwayat' | 'profil'
 * - $role (string) 'guru' | 'kepsek'
 */

$role = isset($role) ? $role : 'guru';
$active_tab = isset($active_tab) ? $active_tab : 'beranda';
$menu_items = ui_get_guru_menu($role);
?>

<nav class="fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-[#E2E8F0] shadow-sm select-none" aria-label="Menu Utama Bawah">
	<div class="max-w-md mx-auto md:max-w-lg h-16 px-2 flex items-center justify-around">
		<?php foreach ($menu_items as $item): ?>
			<?php $is_active = ($active_tab === $item['tab']); ?>
			<a href="<?php echo site_url($item['url']); ?>"
			   class="flex-1 min-h-[48px] py-1.5 flex flex-col items-center justify-center rounded-xl transition duration-150 focus:outline-none <?php echo $is_active ? 'text-[#006CA8]' : 'text-[#475569] hover:text-[#0F172A]'; ?>"
			   aria-current="<?php echo $is_active ? 'page' : 'false'; ?>">
				<div class="<?php echo $is_active ? 'text-[#006CA8]' : 'text-[#475569]'; ?>">
					<?php echo ui_icon($item['icon'], 'w-6 h-6'); ?>
				</div>
				<span class="text-[11px] mt-1 <?php echo $is_active ? 'font-bold' : 'font-medium'; ?> leading-none truncate max-w-[64px]">
					<?php echo html_escape($item['title']); ?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
</nav>

