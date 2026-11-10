<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Sidebar Admin & Menu Geser HP
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md
 *
 * Variabel yang diterima:
 * - $active_url (string) URL halaman saat ini untuk penanda aktif
 * - $role (string) 'admin_utama' | 'admin'
 * - $user_name (string) Nama pengguna login
 */

$role = isset($role) ? $role : 'admin_utama';
$user_name = isset($user_name) ? $user_name : 'Administrator';
$active_url = isset($active_url) ? $active_url : 'admin/dashboard';
$institution = isset($institution) ? $institution : 'MTs Nahdlatul Ulama';
$institution_logo = isset($institution_logo) ? $institution_logo : '';
$menu_items = ui_get_admin_menu($role);
?>

<!-- ==========================================
     Top Bar untuk Mobile (HP / Tablet)
     ========================================== -->
<header class="lg:hidden bg-[#006CA8] text-white px-4 py-3 flex items-center justify-between border-b border-[#00598A] sticky top-0 z-30 shadow-sm">
	<div class="flex items-center gap-3">
		<button type="button" onclick="uiToggleAdminDrawer()" class="p-2 -ml-2 rounded-xl hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/50" aria-label="Buka Menu">
			<?php echo ui_icon('menu', 'w-6 h-6'); ?>
		</button>
		<div class="flex items-center gap-3">
			<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
				<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="w-8 h-8 object-contain rounded-lg bg-white p-0.5 shadow-xs">
			<?php endif; ?>
			<div>
				<h1 class="text-sm font-bold leading-tight"><?php echo html_escape($institution); ?></h1>
				<p class="text-[11px] text-white/80">Absensi & Jurnal KBM</p>
			</div>
		</div>
	</div>
	<div class="flex items-center gap-2">
		<span class="text-xs bg-white/15 px-2.5 py-1 rounded-full font-medium text-white"><?php echo html_escape(ucwords(str_replace('_', ' ', $role))); ?></span>
	</div>
</header>

<!-- Backdrop Overlay untuk Mobile Slide-over Drawer -->
<div id="admin-drawer-backdrop" onclick="uiToggleAdminDrawer()" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-200 lg:hidden" aria-hidden="true"></div>

<!-- ==========================================
     Sidebar Utama (Desktop Fixed & Mobile Drawer)
     ========================================== -->
<style>
@media (min-width: 1024px) {
	#admin-sidebar {
		transform: translateX(0) !important;
		box-shadow: none !important;
	}
}

/* Custom Scrollbar Minimalis & Halus untuk Menu Sidebar */
#admin-menu-nav {
	scrollbar-width: thin;
	scrollbar-color: rgba(255, 255, 255, 0.25) transparent;
}
#admin-menu-nav::-webkit-scrollbar {
	width: 4px;
}
#admin-menu-nav::-webkit-scrollbar-track {
	background: transparent;
}
#admin-menu-nav::-webkit-scrollbar-thumb {
	background-color: rgba(255, 255, 255, 0.2);
	border-radius: 9999px;
}
#admin-menu-nav::-webkit-scrollbar-thumb:hover {
	background-color: rgba(255, 255, 255, 0.35);
}
</style>
<aside id="admin-sidebar" class="fixed top-0 bottom-0 left-0 z-50 w-64 bg-[#006CA8] text-white flex flex-col justify-between transition-transform duration-200 ease-in-out -translate-x-full lg:translate-x-0 shadow-lg lg:shadow-none">

	<!-- Bagian Atas: Identitas Sekolah (Tanpa Label Peran) -->
	<div class="p-5 border-b border-[#00598A] flex items-center justify-between flex-shrink-0">
		<div class="flex items-center gap-3 min-w-0">
			<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
				<div class="w-9 h-9 rounded-xl bg-white flex items-center justify-center p-1 flex-shrink-0 shadow-xs">
					<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="w-full h-full object-contain">
				</div>
			<?php else: ?>
				<div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center border border-white/20 flex-shrink-0">
					<?php echo ui_icon('book', 'w-5 h-5 text-white'); ?>
				</div>
			<?php endif; ?>
			<div class="min-w-0">
				<h2 class="text-sm font-bold truncate leading-tight tracking-wide"><?php echo html_escape($institution); ?></h2>
				<p class="text-[11px] text-white/80 truncate">Absensi & Jurnal KBM</p>
			</div>
		</div>
		<!-- Tombol Tutup di Mobile -->
		<button type="button" onclick="uiToggleAdminDrawer()" class="lg:hidden p-1.5 -mr-1 rounded-lg hover:bg-white/10 focus:outline-none" aria-label="Tutup Menu">
			<?php echo ui_icon('x', 'w-5 h-5'); ?>
		</button>
	</div>

	<!-- Bagian Tengah: Menu Bertingkat (Dropdown / Akordeon) -->
	<nav class="p-3 overflow-y-auto flex-1 space-y-1 select-none" id="admin-menu-nav">
		<?php foreach ($menu_items as $idx => $item): ?>
			<?php if (isset($item['children']) && ! empty($item['children'])): ?>
				<?php
					// Periksa apakah ada sub-menu yang sedang aktif
					$is_parent_active = FALSE;
					foreach ($item['children'] as $child) {
						if ($active_url === $child['url']) {
							$is_parent_active = TRUE;
							break;
						}
					}
					$group_id = 'menu-group-' . $idx;
				?>
				<div class="menu-group" data-group-id="<?php echo $group_id; ?>">
					<!-- Tombol Induk Grup Dropdown -->
					<button type="button"
							onclick="uiToggleAdminSubmenu('<?php echo $group_id; ?>')"
							aria-expanded="<?php echo $is_parent_active ? 'true' : 'false'; ?>"
							class="w-full h-10 px-3 rounded-xl flex items-center justify-between text-sm transition duration-150 ease-in-out hover:bg-white/10 <?php echo $is_parent_active ? 'font-bold text-white' : 'font-medium text-white/90'; ?>">
						<div class="flex items-center gap-3 min-w-0">
							<?php echo ui_icon($item['icon'], 'w-5 h-5 flex-shrink-0 text-white/90'); ?>
							<span class="truncate"><?php echo html_escape($item['title']); ?></span>
						</div>
						<span class="submenu-arrow transition-transform duration-200 <?php echo $is_parent_active ? 'rotate-180' : ''; ?>">
							<?php echo ui_icon('chevron-down', 'w-4 h-4 text-white/70'); ?>
						</span>
					</button>

					<!-- Sub-menu Container: Menjorok ke dalam dengan garis pembimbing vertikal yang jelas -->
					<div id="<?php echo $group_id; ?>" class="submenu-container ml-7 pl-3.5 pr-1 my-1.5 space-y-1 border-l-2 border-white/25 <?php echo $is_parent_active ? 'block' : 'hidden'; ?>">
						<?php foreach ($item['children'] as $child): ?>
							<?php $is_child_active = ($active_url === $child['url']); ?>
							<?php if ($is_child_active): ?>
								<!-- Sub-menu Aktif: Pil Putih bertulisan primary-dark, rounded-lg, semi-bold text-[13px] -->
								<a href="<?php echo site_url($child['url']); ?>" class="h-[34px] px-3 rounded-lg bg-white text-[#006CA8] font-semibold text-[13px] flex items-center shadow-sm">
									<span class="truncate"><?php echo html_escape($child['title']); ?></span>
								</a>
							<?php else: ?>
								<!-- Sub-menu Tidak Aktif: Teks putih lembut, hover putih transparan tipis -->
								<a href="<?php echo site_url($child['url']); ?>" class="h-[34px] px-3 rounded-lg text-white/80 hover:text-white hover:bg-white/10 text-[13px] font-medium flex items-center transition duration-150">
									<span class="truncate"><?php echo html_escape($child['title']); ?></span>
								</a>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php else: ?>
				<?php $is_active = ($active_url === $item['url']); ?>
				<?php if ($is_active): ?>
					<!-- Menu Biasa Aktif: Pil Putih dengan teks dan icon primary-dark -->
					<a href="<?php echo site_url($item['url']); ?>" class="h-10 px-3 rounded-xl bg-white text-[#006CA8] font-bold text-sm flex items-center gap-3 shadow-sm">
						<?php echo ui_icon($item['icon'], 'w-5 h-5 flex-shrink-0 text-[#006CA8]'); ?>
						<span class="truncate"><?php echo html_escape($item['title']); ?></span>
					</a>
				<?php else: ?>
					<!-- Menu Biasa Tidak Aktif: Teks putih, hover putih transparan tipis -->
					<a href="<?php echo site_url($item['url']); ?>" class="h-10 px-3 rounded-xl text-white/90 hover:text-white hover:bg-white/10 font-medium text-sm flex items-center gap-3 transition duration-150">
						<?php echo ui_icon($item['icon'], 'w-5 h-5 flex-shrink-0 text-white/80'); ?>
						<span class="truncate"><?php echo html_escape($item['title']); ?></span>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>

	<!-- Bagian Bawah: Profil Pengguna & Keluar -->
	<div class="p-4 border-t border-[#00598A] bg-[#00598A]/40 flex-shrink-0">
		<div class="flex items-center justify-between gap-3">
			<a href="<?php echo site_url('profil'); ?>" class="flex items-center gap-2.5 min-w-0 text-white hover:text-white/80 group">
				<?php echo ui_avatar(isset($user_photo) ? $user_photo : '', $user_name, 32); ?>
				<div class="min-w-0">
					<p class="text-xs font-semibold truncate leading-tight group-hover:underline"><?php echo html_escape($user_name); ?></p>
					<p class="text-[10px] text-white/70">Profil Akun</p>
				</div>
			</a>
			<button type="button" onclick="uiOpenModal('modal-konfirmasi-logout-admin')" class="p-2 text-white/80 hover:text-white hover:bg-white/10 rounded-lg transition focus:outline-none" title="Keluar" aria-label="Keluar">
				<?php echo ui_icon('logout', 'w-5 h-5'); ?>
			</button>
		</div>
	</div>

</aside>

<!-- Modal Konfirmasi Logout Admin (POST + CSRF) -->
<?php
	$body_logout_admin = '
	<div class="text-center py-2">
		<div class="w-14 h-14 mx-auto rounded-full bg-red-50 text-red-600 flex items-center justify-center mb-3.5 border border-red-100 shadow-2xs">
			' . ui_icon('logout', 'w-7 h-7 text-red-600') . '
		</div>
		<h4 class="text-base font-bold text-[#0F172A] mb-1.5">Keluar dari Akun Admin?</h4>
		<p class="text-xs text-[#475569] leading-relaxed">
			Sesi administratif Anda akan diakhiri. Anda perlu login kembali untuk mengakses panel kontrol.
		</p>
	</div>';

	$footer_logout_admin = '
	<div class="w-full flex items-center justify-end gap-2.5">
		<button type="button"
				onclick="uiCloseModal(\'modal-konfirmasi-logout-admin\')"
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

	echo ui_modal('modal-konfirmasi-logout-admin', 'Konfirmasi Keluar', $body_logout_admin, $footer_logout_admin, 'sm');
?>

<script>
// Script Interaksi Sidebar & Menu Geser (Vanilla JS)
function uiToggleAdminDrawer() {
	const sidebar = document.getElementById('admin-sidebar');
	const backdrop = document.getElementById('admin-drawer-backdrop');
	const isOpen = !sidebar.classList.contains('-translate-x-full');

	if (isOpen) {
		sidebar.classList.add('-translate-x-full');
		backdrop.classList.add('opacity-0', 'pointer-events-none');
		document.body.classList.remove('overflow-hidden');
	} else {
		sidebar.classList.remove('-translate-x-full');
		backdrop.classList.remove('opacity-0', 'pointer-events-none');
		document.body.classList.add('overflow-hidden');
	}
}

function uiToggleAdminSubmenu(groupId) {
	const targetContainer = document.getElementById(groupId);
	const targetGroup = document.querySelector('[data-group-id="' + groupId + '"]');
	const targetButton = targetGroup.querySelector('button');
	const targetArrow = targetGroup.querySelector('.submenu-arrow');
	const isCurrentlyOpen = !targetContainer.classList.contains('hidden');

	// Aturan Bagian 11: Hanya satu grup terbuka pada satu waktu (Accordion)
	document.querySelectorAll('.submenu-container').forEach(container => {
		if (container.id !== groupId) {
			container.classList.add('hidden');
			const group = container.closest('.menu-group');
			if (group) {
				const btn = group.querySelector('button');
				const arrow = group.querySelector('.submenu-arrow');
				if (btn) btn.setAttribute('aria-expanded', 'false');
				if (arrow) arrow.classList.remove('rotate-180');
			}
		}
	});

	if (isCurrentlyOpen) {
		targetContainer.classList.add('hidden');
		targetButton.setAttribute('aria-expanded', 'false');
		targetArrow.classList.remove('rotate-180');
	} else {
		targetContainer.classList.remove('hidden');
		targetButton.setAttribute('aria-expanded', 'true');
		targetArrow.classList.add('rotate-180');
	}
}
</script>

