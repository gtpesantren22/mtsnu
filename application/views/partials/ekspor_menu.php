<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Satu Kontrol Ekspor (Cetak & Excel)
 * Sesuai spesifikasi Tahap 14:
 * Setiap rekap punya SATU kontrol Ekspor dengan pilihan Cetak (halaman siap print) dan Excel.
 *
 * Parameter yang diterima:
 * - $cetak_url (string) URL halaman cetak siap print
 * - $excel_url (string) URL unduhan Excel (.xls/.csv UTF-8)
 * - $id_prefix (string, opsional) ID unik jika ada lebih dari satu instance di DOM
 * - $button_height (string, opsional) Utility tinggi tombol (default h-12 sm:h-[42px])
 * - $button_text (string, opsional) Utility ukuran teks tombol (default text-sm)
 * - $button_class (string, opsional) Class tambahan pada tombol utama
 */

$id_prefix    = ! empty($id_prefix) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $id_prefix) : 'ekspor-menu';
$cetak_url    = ! empty($cetak_url) ? $cetak_url : '#';
$excel_url    = ! empty($excel_url) ? $excel_url : '#';
$btn_height   = ! empty($button_height) ? $button_height : 'h-12 sm:h-[42px]';
$btn_text     = ! empty($button_text) ? $button_text : 'text-sm';
$btn_extra    = ! empty($button_class) ? ' ' . $button_class : '';
$menu_id      = $id_prefix . '-panel';
$wrap_id      = $id_prefix . '-wrap';
?>
<div class="relative inline-block text-left ekspor-dropdown-wrap" id="<?php echo html_escape($wrap_id); ?>">
	<button type="button"
			onclick="toggleEksporMenu('<?php echo html_escape($menu_id); ?>')"
			aria-haspopup="true"
			aria-expanded="false"
			aria-controls="<?php echo html_escape($menu_id); ?>"
			class="<?php echo html_escape($btn_height . ' ' . $btn_text); ?> px-4 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-[#0F172A] font-medium inline-flex items-center justify-center gap-2 transition focus:outline-none focus:ring-2 focus:ring-[#006CA8] select-none<?php echo html_escape($btn_extra); ?>">
		<?php echo ui_icon('download', 'w-4 h-4 text-[#006CA8]'); ?>
		<span>Ekspor</span>
		<?php echo ui_icon('chevron-down', 'w-4 h-4 text-[#475569]'); ?>
	</button>

	<div id="<?php echo html_escape($menu_id); ?>"
		 role="menu"
		 class="ekspor-dropdown-panel hidden absolute z-30 bg-white border border-[#E2E8F0] rounded-xl shadow-lg py-1.5"
		 style="top: calc(100% + 6px); right: 0; min-width: 180px;">
		<a href="<?php echo html_escape($cetak_url); ?>"
		   target="_blank"
		   rel="noopener"
		   role="menuitem"
		   onclick="closeAllEksporMenus()"
		   class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] hover:text-[#006CA8] transition">
			<?php echo ui_icon('printer', 'w-4 h-4 text-[#475569]'); ?>
			<span>Cetak</span>
		</a>
		<a href="<?php echo html_escape($excel_url); ?>"
		   role="menuitem"
		   onclick="closeAllEksporMenus()"
		   class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-[#F8FAFC] hover:text-[#006CA8] transition">
			<?php echo ui_icon('download', 'w-4 h-4 text-emerald-600'); ?>
			<span>Excel</span>
		</a>
	</div>
</div>

<?php if ( ! defined('EKSPOR_MENU_SCRIPT_LOADED')): define('EKSPOR_MENU_SCRIPT_LOADED', TRUE); ?>
<script>
function closeAllEksporMenus(exceptId) {
	var panels = document.querySelectorAll('.ekspor-dropdown-panel');
	for (var i = 0; i < panels.length; i++) {
		if (!exceptId || panels[i].id !== exceptId) {
			panels[i].classList.add('hidden');
		}
	}
	var wraps = document.querySelectorAll('.ekspor-dropdown-wrap button');
	for (var j = 0; j < wraps.length; j++) {
		var ctrl = wraps[j].getAttribute('aria-controls');
		if (!exceptId || ctrl !== exceptId) {
			wraps[j].setAttribute('aria-expanded', 'false');
		}
	}
}

function toggleEksporMenu(panelId) {
	var panel = document.getElementById(panelId);
	if (!panel) return;
	var willOpen = panel.classList.contains('hidden');
	closeAllEksporMenus(willOpen ? panelId : null);
	if (willOpen) {
		panel.classList.remove('hidden');
		var btn = document.querySelector('[aria-controls="' + panelId + '"]');
		if (btn) btn.setAttribute('aria-expanded', 'true');
	} else {
		panel.classList.add('hidden');
		var btn2 = document.querySelector('[aria-controls="' + panelId + '"]');
		if (btn2) btn2.setAttribute('aria-expanded', 'false');
	}
}

document.addEventListener('click', function(e) {
	if (!e.target.closest || !e.target.closest('.ekspor-dropdown-wrap')) {
		closeAllEksporMenus();
	}
});

document.addEventListener('keydown', function(e) {
	if (e.key === 'Escape') {
		closeAllEksporMenus();
	}
});
</script>
<?php endif; ?>
