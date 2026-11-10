<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Daftar Jadwal Pelajaran Semester Aktif
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md serta DATABASE.md:
 * - Mengacu ke semester aktif
 * - Toolbar: satu pencarian dan dua filter (kelas & guru)
 * - Kolom: hari, jam ke-, kelas, mapel, guru, aksi
 * - Form modal tambah (mendukung rentang jam) & ubah
 * - Modal konfirmasi hapus
 */
?>

<!-- Flash Message Notifikasi -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('warning_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('warning_msg'), 'warning'); ?>
<?php endif; ?>

<!-- Informasi Semester Aktif -->
<?php if ( ! $semester_aktif): ?>
	<div class="mb-6 p-4 rounded-xl border border-[#FDE68A] bg-[#FEF3C7] text-[#78350F] flex items-center gap-3">
		<?php echo ui_icon('alert-circle', 'w-5 h-5 flex-shrink-0'); ?>
		<div class="text-sm">
			<strong>Perhatian:</strong> Belum ada semester yang berstatus aktif. Silakan aktifkan salah satu semester terlebih dahulu di menu <a href="<?php echo site_url('admin/tahun-pelajaran'); ?>" class="font-bold underline">Tahun Pelajaran & Semester</a> untuk dapat mengelola jadwal pelajaran.
		</div>
	</div>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Baris: Satu Pencarian + Dua Filter + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian & Filter -->
		<form method="get" action="<?php echo site_url('admin/jadwal'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<!-- Satu Kolom Pencarian -->
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari guru, mapel, atau kelas...', $q, 'search'); ?>
			</div>

			<!-- Filter 1: Kelas -->
			<div class="flex-shrink-0">
				<select name="kelas" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="">Semua Kelas</option>
					<?php foreach ($all_kelas as $k): ?>
						<option value="<?php echo (int)$k->id; ?>" <?php echo ($kelas_filter == $k->id) ? 'selected' : ''; ?>>
							Kelas <?php echo html_escape($k->nama); ?> (Tingkat <?php echo html_escape($k->tingkat ? $k->tingkat : '-'); ?>)
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Filter 2: Guru Pengajar (Dua Filter Itu Saja) -->
			<div class="flex-shrink-0">
				<select name="guru" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="">Semua Guru</option>
					<?php foreach ($all_guru as $g): ?>
						<option value="<?php echo (int)$g->id; ?>" <?php echo ($guru_filter == $g->id) ? 'selected' : ''; ?>>
							<?php echo html_escape($g->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Tombol Submit Pencarian -->
			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<!-- Tombol Reset Filter -->
			<?php if ($q || $kelas_filter || $guru_filter): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/jadwal'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian & Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Jadwal -->
		<?php if ($semester_aktif): ?>
			<div class="flex-shrink-0">
				<?php echo ui_button('Tambah Jadwal', 'primary', array('onclick' => 'openModalTambahJadwal()'), 'plus'); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Tabel Responsif Jadwal Pelajaran -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4 w-28">Hari</th>
					<th class="py-3 px-4 w-28 text-center">Jam Ke-</th>
					<th class="py-3 px-4 w-32">Kelas</th>
					<th class="py-3 px-4">Mata Pelajaran</th>
					<th class="py-3 px-4">Guru Pengajar</th>
					<th class="py-3 px-4 w-36 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_jadwal)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada data jadwal pelajaran yang sesuai dengan filter atau pencarian.', '', 'calendar'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_jadwal as $j): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="font-bold text-sm text-[#0F172A]">
									<?php echo nama_hari($j->hari); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD] whitespace-nowrap">
									<?php echo html_escape($j->jam_label); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="font-semibold text-sm text-[#006CA8]">
									Kelas <?php echo html_escape($j->kelas_nama); ?>
								</span>
								<?php if ($j->kelas_tingkat): ?>
									<span class="block text-[11px] text-[#475569]">Tingkat <?php echo html_escape($j->kelas_tingkat); ?></span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="font-medium text-sm text-[#0F172A]"><?php echo html_escape($j->mapel_nama); ?></div>
								<?php if ($j->mapel_kode): ?>
									<span class="inline-block text-[11px] font-mono text-[#475569] bg-gray-100 px-1.5 py-0.5 rounded mt-0.5">
										<?php echo html_escape($j->mapel_kode); ?>
									</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="font-medium text-sm text-[#0F172A]"><?php echo html_escape($j->guru_nama); ?></div>
								<?php if ($j->guru_nip): ?>
									<div class="text-[11px] font-mono text-[#475569]">NIP: <?php echo html_escape($j->guru_nip); ?></div>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
								<!-- Tombol Ubah Jadwal -->
								<button type="button"
										onclick="openModalUbahJadwal(<?php echo (int)$j->id; ?>, '<?php echo html_escape($j->ids_csv); ?>')"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Sesi Jadwal Pelajaran">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>

								<!-- Tombol Hapus Jadwal -->
								<?php
									$hapus_label = 'Hapus ' . $j->jam_label . ' ' . $j->mapel_nama . ' ' . $j->kelas_nama . ', ' . nama_hari($j->hari) . '?';
								?>
								<button type="button"
										onclick="openModalHapusJadwal(this)"
										data-id="<?php echo (int)$j->id; ?>"
										data-ids="<?php echo html_escape($j->ids_csv); ?>"
										data-label="<?php echo html_escape($hapus_label); ?>"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
										title="Hapus Sesi Jadwal Pelajaran">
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
		if ($kelas_filter) $query_params['kelas'] = $kelas_filter;
		if ($guru_filter) $query_params['guru'] = $guru_filter;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/jadwal'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: FORM TAMBAH / UBAH JADWAL (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	// Opsi Guru Pengajar
	$options_guru = '<option value="">-- Pilih Guru Pengajar --</option>';
	foreach ($all_guru as $gr)
	{
		$options_guru .= '<option value="' . (int)$gr->id . '">' . html_escape($gr->nama) . ($gr->nip ? ' (' . html_escape($gr->nip) . ')' : '') . '</option>';
	}

	// Opsi Mapel
	$options_mapel = '<option value="">-- Pilih Mata Pelajaran --</option>';
	foreach ($all_mapel as $mp)
	{
		$options_mapel .= '<option value="' . (int)$mp->id . '">' . html_escape($mp->nama) . ' (' . html_escape($mp->kode) . ')</option>';
	}

	// Opsi Kelas
	$options_kelas = '<option value="">-- Pilih Kelas --</option>';
	foreach ($all_kelas as $kl)
	{
		$options_kelas .= '<option value="' . (int)$kl->id . '">Kelas ' . html_escape($kl->nama) . ' (Tingkat ' . html_escape($kl->tingkat ? $kl->tingkat : '-') . ')</option>';
	}

	// Opsi Hari
	$options_hari = '<option value="">-- Pilih Hari --</option>';
	foreach (daftar_hari() as $num_hari => $nama_h)
	{
		$options_hari .= '<option value="' . $num_hari . '">' . $nama_h . '</option>';
	}

	$sem_label = $semester_aktif ? html_escape('Semester ' . $semester_aktif->nama . ' ' . $semester_aktif->tahun_pelajaran_nama) : '-';

	$body_form_jadwal = '
	<form id="form-jadwal" method="post" action="' . site_url('admin/jadwal/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="jadwal-id" value="">
		<input type="hidden" name="ids" id="jadwal-ids" value="">

		<div class="space-y-4">
			<!-- Info Semester Aktif Terkunci -->
			<div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl flex items-center justify-between text-xs">
				<span class="text-[#475569]">Semester Berlaku:</span>
				<span class="font-bold text-[#006CA8]">' . $sem_label . '</span>
			</div>

			<!-- Pilihan Guru Pengajar (Kepsek Dikecualikan) -->
			<div>
				<label for="jadwal-guru-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Guru Pengajar <span class="text-red-500">*</span></label>
				<select id="jadwal-guru-id" name="guru_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $options_guru . '
				</select>
			</div>

			<!-- Pilihan Mata Pelajaran -->
			<div>
				<label for="jadwal-mapel-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Mata Pelajaran <span class="text-red-500">*</span></label>
				<select id="jadwal-mapel-id" name="mapel_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $options_mapel . '
				</select>
			</div>

			<!-- Pilihan Kelas & Hari (Grid 2 Kolom) -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="jadwal-kelas-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kelas <span class="text-red-500">*</span></label>
					<select id="jadwal-kelas-id" name="kelas_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						' . $options_kelas . '
					</select>
				</div>
				<div>
					<label for="jadwal-hari" class="block text-sm font-medium text-[#0F172A] mb-1.5">Hari <span class="text-red-500">*</span></label>
					<select id="jadwal-hari" name="hari" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						' . $options_hari . '
					</select>
				</div>
			</div>

			<!-- Jam Pelajaran: Mendukung Rentang Jam -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="jadwal-jam-mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jam Ke- <span class="text-red-500">*</span></label>
					<input type="number" id="jadwal-jam-mulai" name="jam_mulai" required min="1" max="20" placeholder="Contoh: 3" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
				<div id="wrap-jam-selesai">
					<label for="jadwal-jam-selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Sampai Jam Ke- (Opsional)</label>
					<input type="number" id="jadwal-jam-selesai" name="jam_selesai" min="1" max="20" placeholder="Kosongkan jika hanya 1 jam" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
			</div>
			<p class="text-xs text-[#475569] leading-relaxed">
				Untuk jadwal beberapa jam berturut-turut, masukkan jam mulai dan jam selesai (misal jam 3 sampai 4). Sistem akan otomatis membuat dua baris jadwal sekaligus.
			</p>
		</div>
	</form>';

	$footer_form_jadwal = '
		<button type="button" onclick="uiCloseModal(\'modal-form-jadwal\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-jadwal" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan Jadwal</button>
	';

	echo ui_modal('modal-form-jadwal', 'Tambah Jadwal Pelajaran', $body_form_jadwal, $footer_form_jadwal, 'md');
?>


<!-- ==============================================================
     MODAL 2: KONFIRMASI HAPUS JADWAL (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_jadwal = '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin menghapus data jadwal pelajaran ini?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-jadwal-label">-</p>
		</div>
		<p class="text-xs text-red-600 mt-2.5 font-medium leading-relaxed">
			Perhatian: Jadwal yang sudah memiliki data riwayat jurnal KBM atau guru pengganti tidak dapat dihapus.
		</p>
	';

	$footer_hapus_jadwal = '
		<div class="flex items-center justify-end gap-2 w-full">
			<button type="button" onclick="uiCloseModal(\'modal-hapus-jadwal\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
			<form id="form-hapus-jadwal" action="' . site_url('admin/jadwal/hapus') . '" method="POST" class="inline m-0 p-0">
				' . $csrf_field . '
				<input type="hidden" name="id" id="hapus-jadwal-id" value="">
				<input type="hidden" name="ids" id="hapus-jadwal-ids" value="">
				<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition">Hapus</button>
			</form>
		</div>
	';

	echo ui_modal('modal-hapus-jadwal', 'Konfirmasi Hapus Jadwal', $body_hapus_jadwal, $footer_hapus_jadwal, 'sm');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL CLIENT-SIDE UNTUK JADWAL
     ============================================================== -->
<script>
/**
 * Buka Modal Tambah Jadwal Pelajaran
 */
function openModalTambahJadwal() {
	document.getElementById('form-jadwal').reset();
	document.getElementById('jadwal-id').value = '';
	document.getElementById('jadwal-ids').value = '';

	const wrapSelesai = document.getElementById('wrap-jam-selesai');
	if (wrapSelesai) wrapSelesai.classList.remove('hidden');

	const titleEl = document.querySelector('#modal-form-jadwal h3');
	if (titleEl) titleEl.textContent = 'Tambah Jadwal Pelajaran';

	uiOpenModal('modal-form-jadwal');
}

/**
 * Buka Modal Ubah Sesi Jadwal Pelajaran (Pre-fill via JSON)
 */
function openModalUbahJadwal(id, idsCsv) {
	const query = idsCsv ? '?ids=' + encodeURIComponent(idsCsv) : '';
	fetch('<?php echo site_url("admin/jadwal/get-json/"); ?>' + id + query)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil data jadwal');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Gagal memuat data jadwal.');
				return;
			}

			const j = res.data;
			document.getElementById('form-jadwal').reset();
			document.getElementById('jadwal-id').value = j.id;
			document.getElementById('jadwal-ids').value = j.ids_csv || j.id;
			document.getElementById('jadwal-guru-id').value = j.guru_id;
			document.getElementById('jadwal-mapel-id').value = j.mapel_id;
			document.getElementById('jadwal-kelas-id').value = j.kelas_id;
			document.getElementById('jadwal-hari').value = j.hari;
			document.getElementById('jadwal-jam-mulai').value = j.jam_mulai || j.jam_ke;
			document.getElementById('jadwal-jam-selesai').value = j.jam_selesai || '';

			const wrapSelesai = document.getElementById('wrap-jam-selesai');
			if (wrapSelesai) wrapSelesai.classList.remove('hidden');

			const titleEl = document.querySelector('#modal-form-jadwal h3');
			if (titleEl) titleEl.textContent = 'Ubah Jadwal Pelajaran';

			uiOpenModal('modal-form-jadwal');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat mengambil data jadwal.');
		});
}

/**
 * Buka Modal Konfirmasi Hapus Sesi Jadwal
 */
function openModalHapusJadwal(btnEl) {
	const id    = btnEl.getAttribute('data-id');
	const ids   = btnEl.getAttribute('data-ids');
	const label = btnEl.getAttribute('data-label');

	document.getElementById('hapus-jadwal-label').textContent = label;
	document.getElementById('hapus-jadwal-id').value = id;
	document.getElementById('hapus-jadwal-ids').value = ids || id;
	document.getElementById('form-hapus-jadwal').action = '<?php echo site_url("admin/jadwal/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-jadwal');
}
</script>

