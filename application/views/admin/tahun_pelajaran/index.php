<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Data Pokok - Tahun Pelajaran & Semester (Fitur Tunggal Terpadu)
 * Sesuai Sistem Desain Bagian 10, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Header Halaman -->
<!-- <div class="mb-6">
	<h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] leading-tight">Tahun Pelajaran & Semester</h1>
	<p class="text-xs sm:text-sm text-[#475569] mt-1">Kelola kalender akademik madrasah. Hanya satu semester yang dapat berstatus aktif sebagai acuan kehadiran dan jadwal.</p>
</div> -->

<!-- Flash Message (Hasil Aksi) -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('warning_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('warning_msg'), 'warning'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama Tunggal -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Baris Alat: Pencarian + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian Tunggal -->
		<form method="get" action="<?php echo site_url('admin/tahun-pelajaran'); ?>" class="flex-1 flex gap-2">
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari tahun ajaran atau semester (contoh: 2026/2027 atau Ganjil)...', $q, 'search'); ?>
			</div>
			<div class="flex-shrink-0">
				<button type="submit" class="h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>
			<?php if ($q): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/tahun-pelajaran'); ?>" class="h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Data -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Tahun & Semester', 'primary', array('onclick' => 'openModalTambah()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Tunggal Terpadu -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569]">
					<th class="py-3 px-4 w-16 text-center">No</th>
					<th class="py-3 px-4">Tahun Pelajaran</th>
					<th class="py-3 px-4">Semester</th>
					<th class="py-3 px-4">Rentang Waktu</th>
					<th class="py-3 px-4 w-32">Status</th>
					<th class="py-3 px-4 w-44 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_data)): ?>
					<tr>
						<td colspan="6" class="py-8">
							<?php echo ui_empty_state('Belum ada data tahun pelajaran dan semester yang ditemukan.', '', 'calendar'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($list_data as $idx => $row): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3 px-4 text-center text-xs text-[#475569]">
								<?php echo ($page - 1) * $limit + $idx + 1; ?>
							</td>
							<td class="py-3 px-4 font-bold text-[#0F172A]">
								<?php echo html_escape($row->tahun_pelajaran_nama); ?>
							</td>
							<td class="py-3 px-4 font-semibold text-[#006CA8]">
								Semester <?php echo html_escape($row->nama); ?>
							</td>
							<td class="py-3 px-4 text-xs text-[#475569]">
								<?php echo format_rentang_tanggal($row->tgl_mulai, $row->tgl_selesai); ?>
							</td>
							<td class="py-3 px-4">
								<?php if ((int)$row->is_active === 1): ?>
									<?php echo ui_badge('aktif', 'Aktif'); ?>
								<?php else: ?>
									<?php echo ui_badge('nonaktif', 'Nonaktif'); ?>
								<?php endif; ?>
							</td>
							<td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
								<?php if ((int)$row->is_active === 0): ?>
									<button type="button"
									   onclick="submitTpAction('<?php echo site_url('admin/tahun-pelajaran/aktifkan/' . (int)$row->id); ?>', 'Aktifkan Semester <?php echo html_escape(addslashes($row->nama)); ?> (<?php echo html_escape(addslashes($row->tahun_pelajaran_nama)); ?>)? Semester lain yang sedang aktif akan otomatis dinonaktifkan.')"
									   class="inline-flex items-center text-[#0C4A6E] bg-[#E0F2FE] hover:bg-[#BAE6FD] font-semibold text-xs py-1 px-2.5 rounded-lg transition cursor-pointer"
									   title="Aktifkan Semester Ini">
										<?php echo ui_icon('check', 'w-3.5 h-3.5 mr-1'); ?> Aktifkan
									</button>
								<?php endif; ?>

								<button type="button"
										onclick="openModalUbah(<?php echo (int)$row->id; ?>, <?php echo (int)$row->tahun_pelajaran_id; ?>, '<?php echo html_escape(addslashes($row->tahun_pelajaran_nama)); ?>', '<?php echo html_escape(addslashes($row->nama)); ?>', '<?php echo html_escape($row->tgl_mulai); ?>', '<?php echo html_escape($row->tgl_selesai); ?>')"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>
								<button type="button"
										onclick="openModalHapus(<?php echo (int)$row->id; ?>, 'Semester <?php echo html_escape(addslashes($row->nama)); ?> (<?php echo html_escape(addslashes($row->tahun_pelajaran_nama)); ?>)')"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition">
									<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?> Hapus
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Tunggal -->
	<?php
		$query_params = array();
		if ($q) $query_params['q'] = $q;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/tahun-pelajaran'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL: FORM TAHUN PELAJARAN & SEMESTER (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$tp_options_html = '<option value="">-- Pilih Tahun Pelajaran --</option>';
	foreach ($all_tp as $item_tp)
	{
		$tp_options_html .= '<option value="' . (int)$item_tp->id . '">' . html_escape($item_tp->nama) . '</option>';
	}
	$tp_options_html .= '<option value="new">+ Tambah Tahun Ajaran Baru...</option>';

	$body_form = '
	<form id="form-periode" method="post" action="' . site_url('admin/tahun-pelajaran/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="periode-id" value="">

		<div class="space-y-4">
			<!-- Pilihan Tahun Pelajaran -->
			<div>
				<label for="periode-tp-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tahun Pelajaran</label>
				<select id="periode-tp-id" name="tahun_pelajaran_id" onchange="toggleTpBaru(this.value)" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $tp_options_html . '
				</select>
			</div>

			<!-- Input Tahun Pelajaran Baru (Tampil saat dipilih + Tambah Tahun Baru) -->
			<div id="wrap-tp-baru" class="hidden">
				<label for="periode-tp-baru" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ketik Tahun Pelajaran Baru</label>
				<input type="text" id="periode-tp-baru" name="tahun_pelajaran_baru" maxlength="20" placeholder="Contoh: 2027/2028" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="mt-1 text-xs text-[#475569]">Gunakan format tahun akademik, contoh: 2027/2028.</p>
			</div>

			<!-- Pilihan Semester -->
			<div>
				<label for="periode-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Semester</label>
				<select id="periode-nama" name="nama" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="Ganjil">Semester Ganjil</option>
					<option value="Genap">Semester Genap</option>
				</select>
			</div>

			<!-- Rentang Tanggal -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="periode-tgl-mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai</label>
					<input type="date" id="periode-tgl-mulai" name="tgl_mulai" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
				<div>
					<label for="periode-tgl-selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai</label>
					<input type="date" id="periode-tgl-selesai" name="tgl_selesai" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
			</div>
		</div>
	</form>';

	$footer_form = '
		<button type="button" onclick="uiCloseModal(\'modal-form-periode\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-periode" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
	';

	echo ui_modal('modal-form-periode', 'Form Tahun Pelajaran & Semester', $body_form, $footer_form, 'md');
?>


<!-- ==============================================================
     MODAL: KONFIRMASI HAPUS (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus = '
		<p class="text-sm text-[#475569] leading-relaxed mb-1">Apakah Anda yakin ingin menghapus data kalender akademik ini?</p>
		<p class="text-sm font-bold text-[#0F172A] bg-gray-50 p-2.5 rounded-lg border border-[#E2E8F0]" id="hapus-label"></p>
		<p class="text-xs text-red-600 mt-2 font-medium">Semester yang sedang aktif atau sudah memiliki jadwal/jurnal tidak dapat dihapus.</p>
	';

	$footer_hapus = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-tp" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus', 'Konfirmasi Hapus', $body_hapus, $footer_hapus, 'sm');
?>

<!-- Form Tersembunyi Aksi Tahun Pelajaran (POST + CSRF) -->
<form id="form-tp-action" action="" method="POST" class="hidden">
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
</form>

<!-- ==============================================================
     JAVASCRIPT KONTROL MODAL CLIENT-SIDE
     ============================================================== -->
<script>
function submitTpAction(url, confirmMsg) {
	if (confirm(confirmMsg)) {
		const form = document.getElementById('form-tp-action');
		form.action = url;
		form.submit();
	}
}
function toggleTpBaru(val) {
	const wrap = document.getElementById('wrap-tp-baru');
	const inputBaru = document.getElementById('periode-tp-baru');
	if (val === 'new') {
		wrap.classList.remove('hidden');
		inputBaru.required = true;
		inputBaru.focus();
	} else {
		wrap.classList.add('hidden');
		inputBaru.required = false;
		inputBaru.value = '';
	}
}

function openModalTambah() {
	document.getElementById('form-periode').reset();
	document.getElementById('periode-id').value = '';
	toggleTpBaru('');
	const titleEl = document.querySelector('#modal-form-periode h3');
	if (titleEl) titleEl.textContent = 'Tambah Tahun Pelajaran & Semester';
	uiOpenModal('modal-form-periode');
}

function openModalUbah(id, tpId, tpNama, semNama, tglMulai, tglSelesai) {
	document.getElementById('form-periode').reset();
	document.getElementById('periode-id').value = id;
	document.getElementById('periode-tp-id').value = tpId;
	toggleTpBaru(tpId);
	document.getElementById('periode-nama').value = semNama;
	document.getElementById('periode-tgl-mulai').value = tglMulai;
	document.getElementById('periode-tgl-selesai').value = tglSelesai;
	const titleEl = document.querySelector('#modal-form-periode h3');
	if (titleEl) titleEl.textContent = 'Ubah Tahun Pelajaran & Semester';
	uiOpenModal('modal-form-periode');
}

function openModalHapus(id, label) {
	document.getElementById('hapus-label').textContent = label;
	document.getElementById('form-hapus-tp').action = '<?php echo site_url("admin/tahun-pelajaran/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus');
}
</script>
