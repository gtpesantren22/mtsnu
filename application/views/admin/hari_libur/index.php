<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Daftar Hari Libur Sekolah
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md:
 * - Pola daftar standar (toolbar, tabel, pagination)
 * - Modal form tambah & ubah berukuran sedang (md)
 * - Modal konfirmasi hapus berukuran kecil (sm)
 */
?>

<!-- Flash Message Notifikasi -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Pencarian + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-6 w-full">
		<form method="get" action="<?php echo site_url('admin/libur'); ?>" class="flex-1 flex gap-2">
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari keterangan atau tanggal libur...', $q, 'search'); ?>
			</div>
			<div class="flex-shrink-0">
				<button type="submit" class="h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>
			<?php if ($q): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/libur'); ?>" class="h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Hari Libur', 'primary', array('onclick' => 'openModalTambahLibur()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Hari Libur -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4 w-60">Rentang Tanggal</th>
					<th class="py-3 px-4 w-28 text-center">Durasi</th>
					<th class="py-3 px-4">Keterangan</th>
					<th class="py-3 px-4 w-36 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_libur)): ?>
					<tr>
						<td colspan="5" class="p-0">
							<?php echo ui_empty_state('Belum ada data hari libur yang tercatat.', '', 'calendar'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php 
						$no = ($page - 1) * $limit + 1;
						foreach ($list_libur as $lb): 
							$tgl_mulai_ts = strtotime($lb->tgl_mulai);
							$tgl_selesai_ts = strtotime($lb->tgl_selesai);
							$durasi = round(($tgl_selesai_ts - $tgl_mulai_ts) / 86400) + 1;
					?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<div class="font-bold text-sm text-[#0F172A]">
									<?php if ($lb->tgl_mulai === $lb->tgl_selesai): ?>
										<?php echo tanggal_indonesia($lb->tgl_mulai, FALSE); ?>
									<?php else: ?>
										<?php echo tanggal_indonesia($lb->tgl_mulai, FALSE); ?> &ndash; <?php echo tanggal_indonesia($lb->tgl_selesai, FALSE); ?>
									<?php endif; ?>
								</div>
								<div class="text-[11px] text-[#475569] font-mono mt-0.5">
									<?php echo html_escape($lb->tgl_mulai); ?> <?php echo ($lb->tgl_mulai !== $lb->tgl_selesai) ? 's.d. ' . html_escape($lb->tgl_selesai) : ''; ?>
								</div>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
									<?php echo $durasi; ?> Hari
								</span>
							</td>
							<td class="py-3.5 px-4">
								<span class="font-medium text-sm text-[#0F172A]">
									<?php echo html_escape($lb->keterangan); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
								<button type="button"
										onclick="openModalUbahLibur(<?php echo (int)$lb->id; ?>)"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Hari Libur">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>
								<button type="button"
										onclick="openModalHapusLibur(<?php echo (int)$lb->id; ?>, '<?php echo html_escape(addslashes($lb->keterangan)); ?> (<?php echo html_escape($lb->tgl_mulai); ?>)')"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
										title="Hapus Hari Libur">
									<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?> Hapus
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Terstandar Server-Side -->
	<?php
		$query_params = array();
		if ($q) $query_params['q'] = $q;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/libur'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: FORM TAMBAH / UBAH HARI LIBUR (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$body_form_libur = '
	<form id="form-libur" method="post" action="' . site_url('admin/libur/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="libur-id" value="">

		<div class="space-y-4">
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<!-- Tanggal Mulai -->
				<div>
					<label for="libur-tgl-mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai <span class="text-red-500">*</span></label>
					<input type="date" id="libur-tgl-mulai" name="tgl_mulai" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>

				<!-- Tanggal Selesai -->
				<div>
					<label for="libur-tgl-selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai <span class="text-red-500">*</span></label>
					<input type="date" id="libur-tgl-selesai" name="tgl_selesai" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
			</div>
			<p class="text-xs text-[#475569]">
				Untuk libur satu hari saja, biarkan tanggal selesai sama dengan tanggal mulai.
			</p>

			<!-- Keterangan Libur -->
			<div>
				<label for="libur-keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan Hari Libur <span class="text-red-500">*</span></label>
				<input type="text" id="libur-keterangan" name="keterangan" required maxlength="100" placeholder="Contoh: Libur Hari Raya Idul Fitri" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>
		</div>
	</form>';

	$footer_form_libur = '
		<button type="button" onclick="uiCloseModal(\'modal-form-libur\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-libur" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
	';

	echo ui_modal('modal-form-libur', 'Tambah Hari Libur', $body_form_libur, $footer_form_libur, 'md');
?>


<!-- ==============================================================
     MODAL 2: KONFIRMASI HAPUS HARI LIBUR (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_libur = '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin menghapus data hari libur berikut?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-libur-label">-</p>
		</div>
	';

	$footer_hapus_libur = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-libur\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-libur" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus-libur', 'Konfirmasi Hapus Hari Libur', $body_hapus_libur, $footer_hapus_libur, 'sm');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL CLIENT-SIDE UNTUK HARI LIBUR
     ============================================================== -->
<script>
/**
 * Buka Modal Tambah Hari Libur
 */
function openModalTambahLibur() {
	document.getElementById('form-libur').reset();
	document.getElementById('libur-id').value = '';

	const titleEl = document.querySelector('#modal-form-libur h3');
	if (titleEl) titleEl.textContent = 'Tambah Hari Libur';

	uiOpenModal('modal-form-libur');
}

// Sinkronisasi otomatis tanggal selesai saat tanggal mulai diisi
document.getElementById('libur-tgl-mulai').addEventListener('change', function() {
	const tglSelesai = document.getElementById('libur-tgl-selesai');
	if (!tglSelesai.value || tglSelesai.value < this.value) {
		tglSelesai.value = this.value;
	}
});

/**
 * Buka Modal Ubah Hari Libur (Pre-fill via JSON)
 */
function openModalUbahLibur(id) {
	fetch('<?php echo site_url("admin/libur/get-json/"); ?>' + id)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil data hari libur');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Gagal memuat data hari libur.');
				return;
			}

			const lb = res.data;
			document.getElementById('form-libur').reset();
			document.getElementById('libur-id').value = lb.id;
			document.getElementById('libur-tgl-mulai').value = lb.tgl_mulai;
			document.getElementById('libur-tgl-selesai').value = lb.tgl_selesai;
			document.getElementById('libur-keterangan').value = lb.keterangan;

			const titleEl = document.querySelector('#modal-form-libur h3');
			if (titleEl) titleEl.textContent = 'Ubah Hari Libur';

			uiOpenModal('modal-form-libur');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat memuat data hari libur.');
		});
}

/**
 * Buka Modal Konfirmasi Hapus Hari Libur
 */
function openModalHapusLibur(id, label) {
	document.getElementById('hapus-libur-label').textContent = label;
	document.getElementById('form-hapus-libur').action = '<?php echo site_url("admin/libur/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-libur');
}
</script>

