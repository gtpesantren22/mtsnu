<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Manajemen User & Reset Akun
 * Sesuai Sistem Desain Bagian 10, 11, dan 12 ATURAN_INDUK.md.
 * Akses:
 * - Admin Utama: Kelola admin, ubah peran, dan reset password/perangkat SEMUA akun.
 * - Admin Biasa: Hanya boleh reset password dan kunci perangkat akun guru & kepsek.
 */
$kredensial_baru  = $this->session->flashdata('kredensial_baru');
$kredensial_reset = $this->session->flashdata('kredensial_reset');
?>

<!-- Header Halaman -->
<div class="mb-6">
	<h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] leading-tight">
		<?php echo ($current_role === 'admin_utama') ? 'Manajemen User' : 'Reset Akun Guru & Kepala Sekolah'; ?>
	</h1>
	<p class="text-xs sm:text-sm text-[#475569] mt-1">
		<?php if ($current_role === 'admin_utama'): ?>
			Kelola seluruh akun pengguna sistem, tambah administrator, atur peran, serta reset kata sandi dan kunci perangkat.
		<?php else: ?>
			Reset kata sandi dan kunci perangkat untuk akun Guru dan Kepala Sekolah yang terkendala login.
		<?php endif; ?>
	</p>
</div>

<!-- Banner Khusus: Kredensial Akun Baru Dibuat -->
<?php if ($kredensial_baru): ?>
	<div class="bg-[#E0F2FE] border-2 border-[#006CA8] rounded-2xl p-5 sm:p-6 mb-6 shadow-md">
		<div class="flex items-start gap-4">
			<div class="w-10 h-10 rounded-xl bg-[#006CA8] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
				<?php echo ui_icon('check', 'w-6 h-6'); ?>
			</div>
			<div class="flex-1 min-w-0">
				<h3 class="text-base font-bold text-[#0C4A6E] leading-tight">Akun Admin Baru Berhasil Dibuat!</h3>
				<p class="text-xs sm:text-sm text-[#0C4A6E]/90 mt-1 leading-relaxed">
					Harap salin informasi akun ini sekarang. Demi keamanan, kata sandi awal ini <strong>hanya ditampilkan sekali ini saja</strong>.
				</p>
				<div class="mt-4 p-4 bg-white rounded-xl border border-[#BAE6FD] grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-sm">
					<div>
						<span class="block text-xs text-[#475569]">Nama</span>
						<span class="font-bold text-[#0F172A]"><?php echo html_escape($kredensial_baru['nama']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Peran</span>
						<span class="font-bold text-[#006CA8]"><?php echo html_escape($kredensial_baru['jabatan']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Username</span>
						<span class="font-mono font-bold text-[#0F172A]"><?php echo html_escape($kredensial_baru['username']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Kata Sandi Awal</span>
						<span class="font-mono font-bold text-base text-[#006CA8] bg-[#F8FAFC] px-2 py-0.5 rounded border border-[#CBD5E1] inline-block"><?php echo html_escape($kredensial_baru['plain_password']); ?></span>
					</div>
				</div>
				<div class="mt-3 text-right">
					<button type="button" onclick="copyKredensial('<?php echo html_escape($kredensial_baru['username']); ?>', '<?php echo html_escape($kredensial_baru['plain_password']); ?>')" class="inline-flex items-center text-xs font-semibold text-[#006CA8] hover:text-[#00598A] bg-white px-3 py-1.5 rounded-lg border border-[#006CA8] hover:bg-[#F8FAFC] transition">
						Salin Username & Password
					</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- Banner Khusus: Kredensial Password Baru Hasil Reset -->
<?php if ($kredensial_reset): ?>
	<div class="bg-[#FEF3C7] border-2 border-[#D97706] rounded-2xl p-5 sm:p-6 mb-6 shadow-md">
		<div class="flex items-start gap-4">
			<div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
				<?php echo ui_icon('alert-circle', 'w-6 h-6'); ?>
			</div>
			<div class="flex-1 min-w-0">
				<h3 class="text-base font-bold text-[#78350F] leading-tight">Kata Sandi Berhasil Di-Reset!</h3>
				<p class="text-xs sm:text-sm text-[#78350F]/90 mt-1 leading-relaxed">
					Kata sandi baru telah dibuat. Berikan kata sandi ini kepada pemilik akun. Pengguna wajib mengganti kata sandinya saat pertama kali masuk kembali.
				</p>
				<div class="mt-4 p-4 bg-white rounded-xl border border-[#FDE68A] grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
					<div>
						<span class="block text-xs text-[#475569]">Nama Pengguna</span>
						<span class="font-bold text-[#0F172A]"><?php echo html_escape($kredensial_reset['nama']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Username</span>
						<span class="font-mono font-bold text-[#0F172A]"><?php echo html_escape($kredensial_reset['username']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Kata Sandi Baru</span>
						<span class="font-mono font-bold text-base text-[#D97706] bg-[#FFFBEB] px-2.5 py-0.5 rounded border border-[#FDE68A] inline-block"><?php echo html_escape($kredensial_reset['plain_password']); ?></span>
					</div>
				</div>
				<div class="mt-3 text-right">
					<button type="button" onclick="copyKredensial('<?php echo html_escape($kredensial_reset['username']); ?>', '<?php echo html_escape($kredensial_reset['plain_password']); ?>')" class="inline-flex items-center text-xs font-semibold text-[#78350F] hover:text-[#92400E] bg-white px-3 py-1.5 rounded-lg border border-[#D97706] hover:bg-[#FFFBEB] transition">
						Salin Username & Password Baru
					</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- Flash Message Umum -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('warning_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('warning_msg'), 'warning'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Pencarian + Filter + Tombol Tambah Admin) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian & Filter Peran -->
		<form method="get" action="<?php echo site_url('admin/users'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari username atau nama pengguna...', $q, 'search'); ?>
			</div>

			<!-- Filter Kategori Akun (Khusus Admin Utama) -->
			<?php if ($current_role === 'admin_utama'): ?>
				<div class="flex-shrink-0">
					<select name="filter" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<option value="">Semua Peran</option>
						<option value="admin_only" <?php echo ($role_filter === 'admin_only') ? 'selected' : ''; ?>>Hanya Akun Admin</option>
						<option value="guru_only" <?php echo ($role_filter === 'guru_only') ? 'selected' : ''; ?>>Hanya Akun Guru & Kepsek</option>
					</select>
				</div>
			<?php endif; ?>

			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<?php if ($q || $role_filter): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/users'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Admin (HANYA untuk Admin Utama) -->
		<?php if ($current_role === 'admin_utama'): ?>
			<div class="flex-shrink-0">
				<?php echo ui_button('Tambah Admin', 'primary', array('onclick' => 'openModalTambahAdmin()'), 'plus'); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Tabel Responsif Pengguna -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569]">
					<th class="py-3 px-4 w-14 text-center">No</th>
					<th class="py-3 px-4 w-40">Username</th>
					<th class="py-3 px-4">Nama Pengguna</th>
					<th class="py-3 px-4 w-36">Peran</th>
					<th class="py-3 px-4 w-28">Status</th>
					<th class="py-3 px-4 w-44">Kunci Perangkat</th>
					<th class="py-3 px-4 w-52 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_users)): ?>
					<tr>
						<td colspan="7" class="py-8">
							<?php echo ui_empty_state('Tidak ada data akun pengguna yang ditemukan.', '', 'user'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($list_users as $idx => $u): ?>
						<?php
							$is_self = ((int)$u->id === $current_user_id);
							$is_admin_account = in_array($u->role, array('admin', 'admin_utama'));
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3 px-4 text-center text-xs text-[#475569]">
								<?php echo ($page - 1) * $limit + $idx + 1; ?>
							</td>
							<td class="py-3 px-4 font-mono font-bold text-xs text-[#006CA8]">
								@<?php echo html_escape($u->username); ?>
								<?php if ($is_self): ?>
									<span class="block text-[10px] text-emerald-600 font-sans font-semibold mt-0.5">(Akun Anda)</span>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 font-medium text-[#0F172A]">
								<?php echo html_escape($u->nama); ?>
							</td>
							<td class="py-3 px-4">
								<?php if ($u->role === 'admin_utama'): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-[#006CA8] text-white">
										Admin Utama
									</span>
								<?php elseif ($u->role === 'admin'): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
										Admin
									</span>
								<?php elseif ($u->role === 'kepsek'): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
										Kepala Sekolah
									</span>
								<?php else: ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-[#475569] border border-gray-200">
										Guru
									</span>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4">
								<?php if ((int)$u->is_active === 1): ?>
									<?php echo ui_badge('aktif', 'Aktif'); ?>
								<?php else: ?>
									<?php echo ui_badge('nonaktif', 'Nonaktif'); ?>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 text-xs">
								<?php if (in_array($u->role, array('guru', 'kepsek'))): ?>
									<?php if ( ! empty($u->device_id)): ?>
										<span class="inline-flex items-center px-2 py-0.5 text-[11px] font-bold rounded bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">
											Terkunci
										</span>
										<?php if ( ! empty($u->device_info)): ?>
											<span class="block text-[10px] text-[#475569] truncate max-w-[140px] mt-0.5" title="<?php echo html_escape($u->device_info); ?>">
												<?php echo html_escape($u->device_info); ?>
											</span>
										<?php endif; ?>
									<?php else: ?>
										<span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
											Belum Terkunci
										</span>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-gray-400 italic text-[11px]">-</span>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">

								<!-- 1. Tombol Reset Password -->
								<?php
									$can_reset_pw = ($current_role === 'admin_utama') || ($current_role === 'admin' && ! $is_admin_account);
								?>
								<?php if ($can_reset_pw): ?>
									<button type="button"
									   onclick="submitUserAction('<?php echo site_url('admin/users/reset-password/' . (int)$u->id); ?>', 'Reset kata sandi untuk akun @<?php echo html_escape(addslashes($u->username)); ?> (<?php echo html_escape(addslashes($u->nama)); ?>)? Kata sandi baru akan dibuatkan secara acak dan ditampilkan kepada Anda.')"
									   class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition cursor-pointer"
									   title="Reset Kata Sandi">
										Reset Sandi
									</button>
								<?php endif; ?>

								<!-- 2. Tombol Reset Perangkat (Hanya jika Guru/Kepsek dan sedang terkunci) -->
								<?php if (in_array($u->role, array('guru', 'kepsek')) && ! empty($u->device_id)): ?>
									<button type="button"
									   onclick="submitUserAction('<?php echo site_url('admin/users/reset-perangkat/' . (int)$u->id); ?>', 'Buka kunci perangkat untuk akun @<?php echo html_escape(addslashes($u->username)); ?>? Guru akan dapat login kembali dari perangkat baru.')"
									   class="inline-flex items-center text-amber-700 hover:text-amber-900 font-medium text-xs py-1 px-2 rounded hover:bg-[#FEF3C7] transition cursor-pointer"
									   title="Buka Kunci Perangkat">
										Buka Kunci
									</button>
								<?php endif; ?>

								<!-- 3. Tombol Ubah Peran (Hanya Admin Utama untuk Akun Admin Lain) -->
								<?php if ($current_role === 'admin_utama' && $is_admin_account && ! $is_self): ?>
									<?php $target_next_role = ($u->role === 'admin_utama') ? 'Admin' : 'Admin Utama'; ?>
									<button type="button"
									   onclick="submitUserAction('<?php echo site_url('admin/users/ubah-role/' . (int)$u->id); ?>', 'Ubah peran akun @<?php echo html_escape(addslashes($u->username)); ?> menjadi <?php echo $target_next_role; ?>?')"
									   class="inline-flex items-center text-[#475569] hover:text-[#0F172A] font-medium text-xs py-1 px-2 rounded hover:bg-gray-100 transition cursor-pointer"
									   title="Ubah Peran Pengelola">
										Peran: <?php echo $target_next_role; ?>
									</button>
								<?php endif; ?>

								<!-- 4. Tombol Nonaktifkan/Aktifkan (Hanya Admin Utama untuk Akun Admin Lain) -->
								<?php if ($current_role === 'admin_utama' && $is_admin_account && ! $is_self): ?>
									<?php if ((int)$u->is_active === 1): ?>
										<button type="button"
										   onclick="submitUserAction('<?php echo site_url('admin/users/toggle-status/' . (int)$u->id); ?>', 'Nonaktifkan akun admin @<?php echo html_escape(addslashes($u->username)); ?>?')"
										   class="inline-flex items-center text-[#78350F] hover:text-[#B45309] font-medium text-xs py-1 px-2 rounded hover:bg-[#FEF3C7] transition cursor-pointer"
										   title="Nonaktifkan Akun">
											Nonaktifkan
										</button>
									<?php else: ?>
										<button type="button"
										   onclick="submitUserAction('<?php echo site_url('admin/users/toggle-status/' . (int)$u->id); ?>', 'Aktifkan kembali akun admin @<?php echo html_escape(addslashes($u->username)); ?>?')"
										   class="inline-flex items-center text-[#0C4A6E] hover:text-[#006CA8] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE] transition cursor-pointer"
										   title="Aktifkan Akun">
											Aktifkan
										</button>
									<?php endif; ?>
								<?php endif; ?>

								<!-- 5. Tombol Hapus Admin (Hanya Admin Utama untuk Akun Admin Lain) -->
								<?php if ($current_role === 'admin_utama' && $is_admin_account && ! $is_self): ?>
									<button type="button"
											onclick="openModalHapusAdmin(<?php echo (int)$u->id; ?>, '<?php echo html_escape(addslashes($u->username)); ?> (<?php echo html_escape(addslashes($u->nama)); ?>)')"
											class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
											title="Hapus Akun Admin">
										<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?> Hapus
									</button>
								<?php endif; ?>

							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Pengguna -->
	<?php
		$query_params = array();
		if ($q) $query_params['q'] = $q;
		if ($role_filter) $query_params['filter'] = $role_filter;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/users'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL: TAMBAH ADMIN BARU (Hanya untuk Admin Utama, Ukuran Sedang - md)
     ============================================================== -->
<?php if ($current_role === 'admin_utama'): ?>
	<?php
		$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

		$body_form_admin = '
		<form id="form-tambah-admin" method="post" action="' . site_url('admin/users/simpan-admin') . '">
			' . $csrf_field . '
			<div class="space-y-4">
				<div>
					<label for="admin-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap</label>
					<input type="text" id="admin-nama" name="nama" required maxlength="100" placeholder="Contoh: Muhammad Yusuf" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>

				<div>
					<label for="admin-username" class="block text-sm font-medium text-[#0F172A] mb-1.5">Username Login</label>
					<input type="text" id="admin-username" name="username" required maxlength="50" placeholder="Contoh: admin_yusuf" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm font-mono text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>

				<div>
					<label for="admin-role" class="block text-sm font-medium text-[#0F172A] mb-1.5">Peran Akses</label>
					<select id="admin-role" name="role" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<option value="admin">Admin Biasa (Tanpa menu Pengaturan, Log, & Backup)</option>
						<option value="admin_utama">Admin Utama (Akses Penuh Seluruh Sistem)</option>
					</select>
					<p class="mt-1 text-xs text-[#475569]">Kata sandi awal akan dibuat secara acak oleh sistem dan ditampilkan kepada Anda setelah data disimpan.</p>
				</div>
			</div>
		</form>';

		$footer_form_admin = '
			<button type="button" onclick="uiCloseModal(\'modal-tambah-admin\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
			<button type="submit" form="form-tambah-admin" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
		';

		echo ui_modal('modal-tambah-admin', 'Tambah Administrator Baru', $body_form_admin, $footer_form_admin, 'md');
	?>

	<!-- Modal Konfirmasi Hapus Admin (Ukuran Kecil - sm) -->
	<?php
		$body_hapus_admin = '
			<p class="text-sm text-[#475569] leading-relaxed mb-1">Apakah Anda yakin ingin menghapus akun admin ini?</p>
			<p class="text-sm font-bold text-[#0F172A] bg-gray-50 p-2.5 rounded-lg border border-[#E2E8F0]" id="hapus-admin-label"></p>
			<p class="text-xs text-red-600 mt-2 font-medium">Tindakan ini tidak dapat dibatalkan.</p>
		';

		$footer_hapus_admin = '
			<button type="button" onclick="uiCloseModal(\'modal-hapus-admin\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
			<form id="form-hapus-admin" action="" method="POST" class="inline m-0 p-0">
				' . $csrf_field . '
				<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
			</form>
		';

		echo ui_modal('modal-hapus-admin', 'Konfirmasi Hapus Admin', $body_hapus_admin, $footer_hapus_admin, 'sm');
	?>
<?php endif; ?>

<!-- Form Tersembunyi Aksi Pengguna (POST + CSRF) -->
<form id="form-user-action" action="" method="POST" class="hidden">
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
</form>

<!-- ==============================================================
     JAVASCRIPT KONTROL MODAL CLIENT-SIDE
     ============================================================== -->
<script>
function copyKredensial(username, password) {
	const text = "Akun MTs NU:\nUsername: " + username + "\nPassword: " + password;
	if (navigator.clipboard) {
		navigator.clipboard.writeText(text).then(() => {
			alert('Informasi akun berhasil disalin ke clipboard!');
		});
	} else {
		prompt('Salin teks berikut:', text);
	}
}

function submitUserAction(url, confirmMsg) {
	if (confirm(confirmMsg)) {
		const form = document.getElementById('form-user-action');
		form.action = url;
		form.submit();
	}
}

<?php if ($current_role === 'admin_utama'): ?>
function openModalTambahAdmin() {
	document.getElementById('form-tambah-admin').reset();
	uiOpenModal('modal-tambah-admin');
}

function openModalHapusAdmin(id, label) {
	document.getElementById('hapus-admin-label').textContent = label;
	document.getElementById('form-hapus-admin').action = '<?php echo site_url("admin/users/hapus-admin/"); ?>' + id;
	uiOpenModal('modal-hapus-admin');
}
<?php endif; ?>
</script>

