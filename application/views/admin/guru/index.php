<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Data Pokok - Guru & Pegawai
 * Sesuai Sistem Desain Bagian 10, 11, dan 12 ATURAN_INDUK.md.
 */
$kredensial = $this->session->flashdata('kredensial_baru');
?>

<!-- Header Halaman -->
<!-- <div class="mb-6">
	<h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] leading-tight">Guru & Pegawai</h1>
	<p class="text-xs sm:text-sm text-[#475569] mt-1">Kelola data tenaga pendidik dan kepala sekolah madrasah beserta akun loginnya.</p>
</div> -->

<!-- Banner Khusus: Kredensial Akun Guru Baru (Hanya Ditampilkan Sekali) -->
<?php if ($kredensial): ?>
	<div class="bg-[#E0F2FE] border-2 border-[#006CA8] rounded-2xl p-5 sm:p-6 mb-6 shadow-md">
		<div class="flex items-start gap-4">
			<div class="w-10 h-10 rounded-xl bg-[#006CA8] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
				<?php echo ui_icon('check', 'w-6 h-6'); ?>
			</div>
			<div class="flex-1 min-w-0">
				<h3 class="text-base font-bold text-[#0C4A6E] leading-tight">Akun Login Guru Berhasil Dibuat!</h3>
				<p class="text-xs sm:text-sm text-[#0C4A6E]/90 mt-1 leading-relaxed">
					Harap salin dan berikan informasi akun ini kepada guru bersangkutan. Demi alasan keamanan, kata sandi awal ini <strong>hanya ditampilkan sekali ini saja</strong>. Guru diwajibkan mengganti kata sandi saat pertama kali masuk.
				</p>

				<div class="mt-4 p-4 bg-white rounded-xl border border-[#BAE6FD] grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-sm">
					<div>
						<span class="block text-xs text-[#475569]">Nama Guru</span>
						<span class="font-bold text-[#0F172A]"><?php echo html_escape($kredensial['nama']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Jabatan</span>
						<span class="font-bold text-[#006CA8]"><?php echo html_escape($kredensial['jabatan']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Username</span>
						<span class="font-mono font-bold text-[#0F172A]"><?php echo html_escape($kredensial['username']); ?></span>
					</div>
					<div>
						<span class="block text-xs text-[#475569]">Kata Sandi Awal</span>
						<span class="font-mono font-bold text-base text-[#006CA8] bg-[#F8FAFC] px-2 py-0.5 rounded border border-[#CBD5E1] inline-block"><?php echo html_escape($kredensial['plain_password']); ?></span>
					</div>
				</div>

				<div class="mt-3 text-right">
					<button type="button" onclick="copyKredensial('<?php echo html_escape($kredensial['username']); ?>', '<?php echo html_escape($kredensial['plain_password']); ?>')" class="inline-flex items-center text-xs font-semibold text-[#006CA8] hover:text-[#00598A] bg-white px-3 py-1.5 rounded-lg border border-[#006CA8] hover:bg-[#F8FAFC] transition">
						Salin Username & Password
					</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- Flash Message (Hasil Aksi Lain) -->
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

	<!-- Toolbar Daftar Data (Satu Baris Alat: Pencarian + Filter + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian & Filter -->
		<form method="get" action="<?php echo site_url('admin/guru'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari nama, NIP, no HP, atau username...', $q, 'search'); ?>
			</div>

			<!-- Filter Jabatan -->
			<div class="flex-shrink-0">
				<select name="jabatan" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="">Semua Jabatan</option>
					<option value="guru" <?php echo ($jabatan_filter === 'guru') ? 'selected' : ''; ?>>Guru Saja</option>
					<option value="kepsek" <?php echo ($jabatan_filter === 'kepsek') ? 'selected' : ''; ?>>Kepala Sekolah Saja</option>
				</select>
			</div>

			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<?php if ($q || $jabatan_filter): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/guru'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Guru -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Guru', 'primary', array('onclick' => 'openModalTambah()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Guru & Pegawai -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569]">
					<th class="py-3 px-4 w-14 text-center">No</th>
					<th class="py-3 px-4">Nama Lengkap & NIP</th>
					<th class="py-3 px-4 w-36">Jabatan</th>
					<th class="py-3 px-4 w-16 text-center">L/P</th>
					<th class="py-3 px-4 w-36">No. HP</th>
					<th class="py-3 px-4 w-36">Akun Login</th>
					<th class="py-3 px-4 w-28">Status</th>
					<th class="py-3 px-4 w-44 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_guru)): ?>
					<tr>
						<td colspan="8" class="py-8">
							<?php echo ui_empty_state('Belum ada data guru atau pegawai yang ditemukan.', '', 'user'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($list_guru as $idx => $g): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3 px-4 text-center text-xs text-[#475569]">
								<?php echo ($page - 1) * $limit + $idx + 1; ?>
							</td>
							<td class="py-3 px-4">
								<div class="flex items-center gap-3">
									<?php echo ui_avatar($g->foto, $g->nama, 32); ?>
									<div class="min-w-0">
										<p class="font-bold text-[#0F172A] leading-snug truncate"><?php echo html_escape($g->nama); ?></p>
										<p class="text-xs text-[#475569] mt-0.5">NIP: <?php echo $g->nip ? html_escape($g->nip) : '-'; ?></p>
									</div>
								</div>
							</td>
							<td class="py-3 px-4">
								<?php if ($g->jabatan === 'kepsek'): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
										Kepala Sekolah
									</span>
								<?php else: ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
										Guru
									</span>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 text-center font-medium text-xs text-[#475569]">
								<?php echo html_escape($g->jk); ?>
							</td>
							<td class="py-3 px-4 text-xs text-[#475569]">
								<?php echo $g->no_hp ? html_escape($g->no_hp) : '-'; ?>
							</td>
							<td class="py-3 px-4">
								<?php if ($g->username): ?>
									<p class="font-mono text-xs font-bold text-[#006CA8]">@<?php echo html_escape($g->username); ?></p>
									<p class="text-[11px] text-[#475569]"><?php echo ((int)$g->user_active === 1) ? 'Akun Aktif' : 'Akun Nonaktif'; ?></p>
								<?php else: ?>
									<span class="text-xs text-gray-400 italic">Belum ada akun</span>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4">
								<?php if ((int)$g->is_active === 1): ?>
									<?php echo ui_badge('aktif', 'Aktif'); ?>
								<?php else: ?>
									<?php echo ui_badge('nonaktif', 'Nonaktif'); ?>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
								<!-- Tombol Ubah Data -->
								<button type="button"
										onclick="openModalUbah(<?php echo (int)$g->id; ?>, '<?php echo html_escape(addslashes($g->nama)); ?>', '<?php echo html_escape(addslashes($g->nip ? $g->nip : '')); ?>', '<?php echo html_escape($g->jk); ?>', '<?php echo html_escape(addslashes($g->no_hp ? $g->no_hp : '')); ?>', '<?php echo html_escape($g->jabatan); ?>', <?php echo (int)$g->is_active; ?>, '<?php echo html_escape(addslashes($g->foto ? $g->foto : '')); ?>')"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Data Guru">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>

								<!-- Tombol Toggle Aktif/Nonaktif -->
								<?php if ((int)$g->is_active === 1): ?>
									<button type="button"
									   onclick="submitGuruAction('<?php echo site_url('admin/guru/toggle-status/' . (int)$g->id); ?>', 'Nonaktifkan guru <?php echo html_escape(addslashes($g->nama)); ?>? Akun login terkait juga akan otomatis dinonaktifkan.')"
									   class="inline-flex items-center text-[#78350F] hover:text-[#B45309] font-medium text-xs py-1 px-2 rounded hover:bg-[#FEF3C7] transition cursor-pointer"
									   title="Nonaktifkan Guru & Akunnya">
										Nonaktifkan
									</button>
								<?php else: ?>
									<button type="button"
									   onclick="submitGuruAction('<?php echo site_url('admin/guru/toggle-status/' . (int)$g->id); ?>', 'Aktifkan kembali guru <?php echo html_escape(addslashes($g->nama)); ?> beserta akun loginnya?')"
									   class="inline-flex items-center text-[#0C4A6E] hover:text-[#006CA8] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE] transition cursor-pointer"
									   title="Aktifkan Guru & Akunnya">
										Aktifkan
									</button>
								<?php endif; ?>

								<!-- Tombol Hapus -->
								<button type="button"
										onclick="openModalHapus(<?php echo (int)$g->id; ?>, '<?php echo html_escape(addslashes($g->nama)); ?>')"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
										title="Hapus Data Guru">
									<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?> Hapus
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Guru -->
	<?php
		$query_params = array();
		if ($q) $query_params['q'] = $q;
		if ($jabatan_filter) $query_params['jabatan'] = $jabatan_filter;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/guru'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL: FORM TAMBAH / UBAH GURU (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$body_form = '
	<form id="form-guru" method="post" action="' . site_url('admin/guru/simpan') . '" enctype="multipart/form-data">
		' . $csrf_field . '
		<input type="hidden" name="id" id="guru-id" value="">

		<div class="space-y-5">
			<!-- Subjudul 1: Data Guru -->
			<div>
				<h4 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] mb-3">Data Guru</h4>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
					<!-- Baris 1: Nama Lengkap Mengambil 2 Kolom -->
					<div class="sm:col-span-2">
						<label for="guru-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap & Gelar <span class="text-red-500">*</span></label>
						<input type="text" id="guru-nama" name="nama" required maxlength="100" placeholder="Contoh: Budi Santoso, S.Pd." class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>

					<!-- Baris 2: Jabatan & Jenis Kelamin -->
					<div>
						<label for="guru-jabatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jabatan <span class="text-red-500">*</span></label>
						<select id="guru-jabatan" name="jabatan" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
							<option value="guru">Guru</option>
							<option value="kepsek">Kepala Sekolah</option>
						</select>
					</div>
					<div>
						<label for="guru-jk" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Kelamin <span class="text-red-500">*</span></label>
						<select id="guru-jk" name="jk" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
							<option value="L">Laki-laki</option>
							<option value="P">Perempuan</option>
						</select>
					</div>

					<!-- Baris 3: NIP & No. HP -->
					<div>
						<label for="guru-nip" class="block text-sm font-medium text-[#0F172A] mb-1.5">NIP (Opsional)</label>
						<input type="text" id="guru-nip" name="nip" maxlength="30" placeholder="18 digit NIP" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
					<div>
						<label for="guru-nohp" class="block text-sm font-medium text-[#0F172A] mb-1.5">No. Handphone (Opsional)</label>
						<input type="text" id="guru-nohp" name="no_hp" maxlength="20" placeholder="Contoh: 081234567890" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>

					<!-- Baris 4: Foto Guru (Opsional) Sesuai Bagian 12 ATURAN_INDUK -->
					<div class="sm:col-span-2 pt-2 border-t border-[#E2E8F0]">
						<label class="block text-sm font-medium text-[#0F172A] mb-1.5">Foto Guru (Opsional)</label>
						<div class="flex items-center gap-3.5">
							<div id="modal-guru-preview-wrap" class="w-12 h-12 rounded-full overflow-hidden border border-[#CBD5E1] bg-[#E0F2FE] flex items-center justify-center flex-shrink-0 shadow-2xs">
								<img id="modal-guru-preview-img" src="" alt="Pratinjau" class="w-full h-full object-cover hidden">
								<span id="modal-guru-preview-init" class="text-base font-bold text-[#0C4A6E]">?</span>
							</div>
							<div class="flex-1 min-w-0">
								<input type="file" id="guru-foto" name="foto" accept="image/jpeg,image/png,image/webp" onchange="previewGuruFoto(this)" class="w-full text-xs text-[#475569] file:mr-2.5 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#E0F2FE] file:text-[#0C4A6E] hover:file:bg-[#BAE6FD] border border-[#CBD5E1] rounded-xl p-1 bg-white cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
								<p class="text-[11px] text-[#475569] mt-1">Format JPG, PNG, atau WebP (maks 2 MB). Otomatis dipotong persegi 400 &times; 400 px.</p>
							</div>
						</div>
						<div id="wrap-hapus-foto-existing" class="hidden mt-2 pt-1">
							<label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-medium cursor-pointer">
								<input type="checkbox" id="check-hapus-foto" name="hapus_foto_existing" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
								<span>Hapus foto profil guru saat ini (gunakan inisial)</span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<!-- Subjudul 2: Akun & Keaktifan -->
			<div class="pt-4 border-t border-[#E2E8F0]">
				<h4 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] mb-3">Akun & Keaktifan</h4>

				<!-- Blok Khusus Tambah Guru Baru: Username Login -->
				<div id="wrap-tambah-akun">
					<label for="guru-username" class="block text-sm font-medium text-[#0F172A] mb-1.5">Username Login Baru <span class="text-red-500">*</span></label>
					<input type="text" id="guru-username" name="username" maxlength="50" placeholder="Contoh: budi_santoso" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm font-mono text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<p class="mt-1 text-xs text-[#475569]">Kata sandi awal akan dibuat secara acak oleh sistem dan ditampilkan kepada Anda setelah disimpan.</p>
				</div>

				<!-- Blok Khusus Ubah Guru: Pilihan Status -->
				<div id="wrap-ubah-status" class="hidden">
					<label for="guru-is-active" class="block text-sm font-medium text-[#0F172A] mb-1.5">Status Keaktifan</label>
					<select id="guru-is-active" name="is_active" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<option value="1">Aktif</option>
						<option value="0">Nonaktif</option>
					</select>
					<p class="mt-1 text-xs text-[#475569]">Menonaktifkan guru otomatis menonaktifkan akun loginnya.</p>
				</div>
			</div>
		</div>
	</form>';

	$footer_form = '
		<button type="button" onclick="uiCloseModal(\'modal-form-guru\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-guru" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
	';

	echo ui_modal('modal-form-guru', 'Form Guru & Pegawai', $body_form, $footer_form, 'lg');
?>


<!-- ==============================================================
     MODAL: KONFIRMASI HAPUS GURU (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus = '
		<p class="text-sm text-[#475569] leading-relaxed mb-1">Apakah Anda yakin ingin menghapus data guru ini beserta akunnya?</p>
		<p class="text-sm font-bold text-[#0F172A] bg-gray-50 p-2.5 rounded-lg border border-[#E2E8F0]" id="hapus-label"></p>
		<p class="text-xs text-red-600 mt-2 font-medium">Guru yang sudah memiliki riwayat absensi atau jadwal pelajaran tidak dapat dihapus.</p>
	';

	$footer_hapus = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-guru\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-guru" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus-guru', 'Konfirmasi Hapus', $body_hapus, $footer_hapus, 'sm');
?>

<!-- Form Tersembunyi Aksi Guru (POST + CSRF) -->
<form id="form-guru-action" action="" method="POST" class="hidden">
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
</form>

<!-- ==============================================================
     JAVASCRIPT KONTROL MODAL CLIENT-SIDE
     ============================================================== -->
<script>
function submitGuruAction(url, confirmMsg) {
	if (confirm(confirmMsg)) {
		const form = document.getElementById('form-guru-action');
		form.action = url;
		form.submit();
	}
}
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

function previewGuruFoto(input) {
	if (input.files && input.files[0]) {
		const file = input.files[0];
		if (file.size > 2097152) {
			alert('Ukuran file maksimal 2 MB!');
			input.value = '';
			return;
		}
		const reader = new FileReader();
		reader.onload = function(e) {
			const img = document.getElementById('modal-guru-preview-img');
			const init = document.getElementById('modal-guru-preview-init');
			if (img) {
				img.src = e.target.result;
				img.classList.remove('hidden');
			}
			if (init) {
				init.classList.add('hidden');
			}
		};
		reader.readAsDataURL(file);
	}
}

function openModalTambah() {
	document.getElementById('form-guru').reset();
	document.getElementById('guru-id').value = '';
	document.getElementById('wrap-tambah-akun').classList.remove('hidden');
	document.getElementById('guru-username').required = true;
	document.getElementById('wrap-ubah-status').classList.add('hidden');

	// Reset Pratinjau Foto
	const img = document.getElementById('modal-guru-preview-img');
	const init = document.getElementById('modal-guru-preview-init');
	const wrapHapus = document.getElementById('wrap-hapus-foto-existing');
	if (img) { img.src = ''; img.classList.add('hidden'); }
	if (init) { init.textContent = '?'; init.classList.remove('hidden'); }
	if (wrapHapus) { wrapHapus.classList.add('hidden'); }
	const checkHapus = document.getElementById('check-hapus-foto');
	if (checkHapus) checkHapus.checked = false;

	const titleEl = document.querySelector('#modal-form-guru h3');
	if (titleEl) titleEl.textContent = 'Tambah Guru Baru';
	uiOpenModal('modal-form-guru');
}

function openModalUbah(id, nama, nip, jk, noHp, jabatan, isActive, foto) {
	document.getElementById('form-guru').reset();
	document.getElementById('guru-id').value = id;
	document.getElementById('guru-nama').value = nama;
	document.getElementById('guru-nip').value = nip;
	document.getElementById('guru-jk').value = jk;
	document.getElementById('guru-nohp').value = noHp;
	document.getElementById('guru-jabatan').value = jabatan;

	// Sembunyikan username (tidak diedit di sini) dan tampilkan status aktif
	document.getElementById('wrap-tambah-akun').classList.add('hidden');
	document.getElementById('guru-username').required = false;
	document.getElementById('wrap-ubah-status').classList.remove('hidden');
	document.getElementById('guru-is-active').value = isActive;

	// Penanganan Pratinjau Foto
	const img = document.getElementById('modal-guru-preview-img');
	const init = document.getElementById('modal-guru-preview-init');
	const wrapHapus = document.getElementById('wrap-hapus-foto-existing');
	const checkHapus = document.getElementById('check-hapus-foto');
	if (checkHapus) checkHapus.checked = false;

	if (foto && foto.length > 0) {
		const photoUrl = '<?php echo base_url(); ?>' + (foto.indexOf('uploads/') === 0 ? foto : 'uploads/guru/' + foto);
		if (img) {
			img.src = photoUrl;
			img.classList.remove('hidden');
		}
		if (init) {
			init.classList.add('hidden');
		}
		if (wrapHapus) {
			wrapHapus.classList.remove('hidden');
		}
	} else {
		if (img) {
			img.src = '';
			img.classList.add('hidden');
		}
		if (init) {
			init.textContent = (nama && nama.length > 0) ? nama.charAt(0).toUpperCase() : '?';
			init.classList.remove('hidden');
		}
		if (wrapHapus) {
			wrapHapus.classList.add('hidden');
		}
	}

	const titleEl = document.querySelector('#modal-form-guru h3');
	if (titleEl) titleEl.textContent = 'Ubah Data Guru';
	uiOpenModal('modal-form-guru');
}

function openModalHapus(id, nama) {
	document.getElementById('hapus-label').textContent = nama;
	document.getElementById('form-hapus-guru').action = '<?php echo site_url("admin/guru/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-guru');
}
</script>

