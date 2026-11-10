<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Data Pokok - Mata Pelajaran
 * Sesuai Sistem Desain Bagian 10, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Header Halaman -->
<!-- <div class="mb-6">
	<h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] leading-tight">Mata Pelajaran</h1>
	<p class="text-xs sm:text-sm text-[#475569] mt-1">Kelola data kurikulum dan mata pelajaran yang diajarkan di madrasah.</p>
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

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Baris Alat: Pencarian + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian -->
		<form method="get" action="<?php echo site_url('admin/mapel'); ?>" class="flex-1 flex gap-2">
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari kode atau nama mata pelajaran...', $q, 'search'); ?>
			</div>
			<div class="flex-shrink-0">
				<button type="submit" class="h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>
			<?php if ($q): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/mapel'); ?>" class="h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Data -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Mata Pelajaran', 'primary', array('onclick' => 'openModalTambahMapel()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Mata Pelajaran -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569]">
					<th class="py-3 px-4 w-16 text-center">No</th>
					<th class="py-3 px-4 w-32">Kode</th>
					<th class="py-3 px-4">Nama Mata Pelajaran</th>
					<th class="py-3 px-4 w-36 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_mapel)): ?>
					<tr>
						<td colspan="4" class="py-6">
							<?php echo ui_empty_state('Tidak ada data mata pelajaran yang ditemukan.', '', 'book'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($list_mapel as $idx => $m): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3 px-4 text-center text-xs text-[#475569]">
								<?php echo ($page - 1) * $limit + $idx + 1; ?>
							</td>
							<td class="py-3 px-4">
								<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
									<?php echo html_escape($m->kode); ?>
								</span>
							</td>
							<td class="py-3 px-4 font-semibold text-[#0F172A]">
								<?php echo html_escape($m->nama); ?>
							</td>
							<td class="py-3 px-4 text-right space-x-2 whitespace-nowrap">
								<button type="button"
										onclick="openModalUbahMapel(<?php echo (int)$m->id; ?>, '<?php echo html_escape(addslashes($m->kode)); ?>', '<?php echo html_escape(addslashes($m->nama)); ?>')"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>
								<button type="button"
										onclick="openModalHapusMapel(<?php echo (int)$m->id; ?>, '<?php echo html_escape(addslashes($m->nama)); ?> (<?php echo html_escape(addslashes($m->kode)); ?>)')"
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

	<!-- Pagination Mata Pelajaran -->
	<?php
		$mapel_query_params = array();
		if ($q) $mapel_query_params['q'] = $q;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/mapel'),
			'page_param'   => 'page',
			'query_params' => $mapel_query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: FORM MATA PELAJARAN (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$body_form_mapel = '
	<form id="form-mapel" method="post" action="' . site_url('admin/mapel/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="mapel-id" value="">

		<div class="space-y-4">
			<div>
				<label for="mapel-kode" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kode Mata Pelajaran</label>
				<input type="text" id="mapel-kode" name="kode" required maxlength="20" placeholder="Contoh: MAT" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm uppercase text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="mt-1 text-xs text-[#475569]">Gunakan singkatan huruf kapital yang unik, contoh: MAT, BIN, IPA.</p>
			</div>

			<div>
				<label for="mapel-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Mata Pelajaran</label>
				<input type="text" id="mapel-nama" name="nama" required maxlength="100" placeholder="Contoh: Matematika" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>
		</div>
	</form>';

	$footer_form_mapel = '
		<button type="button" onclick="uiCloseModal(\'modal-form-mapel\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-mapel" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
	';

	echo ui_modal('modal-form-mapel', 'Form Mata Pelajaran', $body_form_mapel, $footer_form_mapel, 'md');
?>


<!-- ==============================================================
     MODAL 2: KONFIRMASI HAPUS MATA PELAJARAN (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_mapel = '
		<p class="text-sm text-[#475569] leading-relaxed mb-1">Apakah Anda yakin ingin menghapus mata pelajaran ini?</p>
		<p class="text-sm font-bold text-[#0F172A] bg-gray-50 p-2.5 rounded-lg border border-[#E2E8F0]" id="hapus-mapel-label"></p>
		<p class="text-xs text-red-600 mt-2 font-medium">Mata pelajaran yang sudah digunakan dalam jadwal atau jurnal KBM tidak dapat dihapus.</p>
	';

	$footer_hapus_mapel = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-mapel\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-mapel" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus-mapel', 'Konfirmasi Hapus', $body_hapus_mapel, $footer_hapus_mapel, 'sm');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL MODAL CLIENT-SIDE
     ============================================================== -->
<script>
function openModalTambahMapel() {
	document.getElementById('form-mapel').reset();
	document.getElementById('mapel-id').value = '';
	const titleEl = document.querySelector('#modal-form-mapel h3');
	if (titleEl) titleEl.textContent = 'Tambah Mata Pelajaran';
	uiOpenModal('modal-form-mapel');
}

function openModalUbahMapel(id, kode, nama) {
	document.getElementById('form-mapel').reset();
	document.getElementById('mapel-id').value = id;
	document.getElementById('mapel-kode').value = kode;
	document.getElementById('mapel-nama').value = nama;
	const titleEl = document.querySelector('#modal-form-mapel h3');
	if (titleEl) titleEl.textContent = 'Ubah Mata Pelajaran';
	uiOpenModal('modal-form-mapel');
}

function openModalHapusMapel(id, label) {
	document.getElementById('hapus-mapel-label').textContent = label;
	document.getElementById('form-hapus-mapel').action = '<?php echo site_url("admin/mapel/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-mapel');
}
</script>

