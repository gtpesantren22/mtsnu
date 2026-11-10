<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Daftar Guru Pengganti (Admin)
 * Sesuai ATURAN_INDUK.md Bagian 10, 11, 12 dan DATABASE.md:
 * - Pola daftar: satu baris alat (pencarian, filter tanggal opsional, tombol Tambah Pengganti), tabel pagination server, aksi Ubah & Hapus.
 * - Modal tambah/ubah memuat jam jadwal pada tanggal terpilih secara dinamis.
 * - Semua form POST dilengkapi token CSRF.
 */

$csrf_name       = $this->security->get_csrf_token_name();
$csrf_hash       = $this->security->get_csrf_hash();
$default_form_dt = ($tanggal !== '') ? $tanggal : date('Y-m-d');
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

<!-- Peringatan Jika Belum Ada Semester Aktif -->
<?php if ( ! $semester_aktif): ?>
	<?php echo ui_alert('Belum ada semester yang berstatus aktif. Silakan aktifkan salah satu semester di menu Tahun Pelajaran & Semester untuk menunjuk guru pengganti.', 'warning'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data: Pencarian, Filter Tanggal Opsional, Tombol Tambah -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<form method="get" action="<?php echo site_url('admin/pengganti'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<!-- Satu Kolom Pencarian -->
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari nama guru asli, pengganti, kelas, atau mapel...', $q, 'search'); ?>
			</div>

			<!-- Filter Tanggal Opsional -->
			<div class="flex-shrink-0">
				<label for="filter-tanggal-pengganti" class="sr-only">Filter Tanggal</label>
				<input type="date"
					   id="filter-tanggal-pengganti"
					   name="tanggal"
					   value="<?php echo html_escape($tanggal); ?>"
					   onchange="this.form.submit()"
					   class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<?php if ($q !== '' || $tanggal !== ''): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/pengganti'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian & Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Satu Tombol Tambah Pengganti -->
		<?php if ($semester_aktif): ?>
			<div class="flex-shrink-0">
				<?php echo ui_button('Tambah Pengganti', 'primary', array('onclick' => 'openModalTambahPengganti()'), 'plus'); ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Tabel Daftar Guru Pengganti -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Tanggal</th>
					<th class="py-3 px-4">Jam &amp; Kelas</th>
					<th class="py-3 px-4">Mata Pelajaran</th>
					<th class="py-3 px-4">Guru Asli</th>
					<th class="py-3 px-4">Guru Pengganti</th>
					<th class="py-3 px-4">Keterangan</th>
					<th class="py-3 px-4 text-right w-36">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_pengganti)): ?>
					<tr>
						<td colspan="8" class="p-0">
							<?php echo ui_empty_state('Belum ada data penugasan guru pengganti.', '', 'users'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_pengganti as $row): ?>
						<?php
							$tgl_indo = format_tanggal_indo($row->tanggal, TRUE);
							$hapus_label = $row->guru_pengganti_nama . ' menggantikan ' . $row->guru_asli_nama . ' (' . format_rentang_jam($row->jam_ke) . ' ' . $row->mapel_nama . ' Kelas ' . $row->kelas_nama . ', ' . format_tanggal_indo($row->tanggal, FALSE) . ')';
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="font-semibold text-sm text-[#0F172A]"><?php echo html_escape($tgl_indo); ?></span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<div class="flex items-center gap-2">
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD] whitespace-nowrap">
										<?php echo html_escape(format_rentang_jam($row->jam_ke)); ?>
									</span>
									<span class="font-semibold text-sm text-[#006CA8]">
										Kelas <?php echo html_escape($row->kelas_nama); ?>
									</span>
								</div>
							</td>
							<td class="py-3.5 px-4">
								<span class="font-medium text-sm text-[#0F172A]"><?php echo html_escape($row->mapel_nama); ?></span>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-2.5">
									<?php echo ui_avatar($row->guru_asli_foto, $row->guru_asli_nama, 32); ?>
									<span class="text-sm text-[#475569] font-medium truncate"><?php echo html_escape($row->guru_asli_nama); ?></span>
								</div>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-2.5">
									<?php echo ui_avatar($row->guru_pengganti_foto, $row->guru_pengganti_nama, 32); ?>
									<span class="text-sm text-[#0F172A] font-bold truncate"><?php echo html_escape($row->guru_pengganti_nama); ?></span>
								</div>
							</td>
							<td class="py-3.5 px-4">
								<?php if ( ! empty($row->keterangan)): ?>
									<span class="text-xs text-[#475569] leading-snug"><?php echo html_escape($row->keterangan); ?></span>
								<?php else: ?>
									<span class="text-xs text-[#64748B]">-</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
								<button type="button"
										onclick="openModalUbahPengganti(<?php echo (int)$row->id; ?>)"
										class="inline-flex items-center text-[#006CA8] font-medium text-xs py-1 px-2 rounded-lg hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Penugasan Guru Pengganti">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>

								<button type="button"
										onclick="openModalHapusPengganti(this)"
										data-id="<?php echo (int)$row->id; ?>"
										data-label="<?php echo html_escape($hapus_label); ?>"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded-lg hover:bg-red-50 transition"
										title="Hapus Penugasan Guru Pengganti">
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
		if ($q !== '')
		{
			$query_params['q'] = $q;
		}
		if ($tanggal !== '')
		{
			$query_params['tanggal'] = $tanggal;
		}

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/pengganti'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: FORM TAMBAH / UBAH GURU PENGGANTI (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$hidden_redirect = '
		<input type="hidden" name="' . $csrf_name . '" value="' . $csrf_hash . '">
		<input type="hidden" name="redirect_tanggal" value="' . html_escape($tanggal) . '">
		<input type="hidden" name="redirect_q" value="' . html_escape($q) . '">
		<input type="hidden" name="redirect_page" value="' . (int)$page . '">
	';

	$options_guru = '<option value="">-- Pilih Guru Pengganti --</option>';
	foreach ($all_guru_pengajar as $gp_guru)
	{
		$nip_suffix = ! empty($gp_guru->nip) ? ' (' . html_escape($gp_guru->nip) . ')' : '';
		$options_guru .= '<option value="' . (int)$gp_guru->id . '">' . html_escape($gp_guru->nama) . $nip_suffix . '</option>';
	}

	$body_form_pengganti = '
	<form id="form-pengganti" method="post" action="' . site_url('admin/pengganti/simpan') . '">
		' . $hidden_redirect . '
		<input type="hidden" name="id" id="pengganti-id" value="">

		<div class="space-y-4">
			<!-- Pilihan Tanggal -->
			<div>
				<label for="pengganti-tanggal" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal <span class="text-red-600">*</span></label>
				<input type="date" id="pengganti-tanggal" name="tanggal" required value="' . html_escape($default_form_dt) . '" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
			</div>

			<!-- Peringatan Dinamis Status Hari / Jurnal -->
			<div id="pengganti-day-alert" class="hidden p-3 rounded-xl border text-xs leading-relaxed"></div>

			<!-- Pilihan Jam Jadwal pada Tanggal Terpilih -->
			<div>
				<label for="pengganti-jadwal-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jam Jadwal yang Diganti <span class="text-red-600">*</span></label>
				<select id="pengganti-jadwal-id" name="jadwal_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					<option value="">-- Memuat jadwal... --</option>
				</select>
				<p id="pengganti-guru-asli-hint" class="hidden text-xs text-[#0C4A6E] bg-[#E0F2FE] border border-[#BAE6FD] rounded-lg px-2.5 py-1.5 mt-2"></p>
			</div>

			<!-- Pilihan Guru Pengganti (Hanya Guru Aktif, Kepsek Dikecualikan) -->
			<div>
				<label for="pengganti-guru-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Guru Pengganti <span class="text-red-600">*</span></label>
				<select id="pengganti-guru-id" name="guru_pengganti_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					' . $options_guru . '
				</select>
				<p class="text-xs text-[#475569] mt-1">
					Sistem menolak otomatis jika guru pengganti bentrok pada jam ini atau sama dengan guru asli.
				</p>
			</div>

			<!-- Keterangan (Opsional) -->
			<div>
				<label for="pengganti-keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan (Opsional)</label>
				<input type="text" id="pengganti-keterangan" name="keterangan" maxlength="255" placeholder="Contoh: Guru asli sedang sakit / dinas luar" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
			</div>
		</div>
	</form>';

	$footer_form_pengganti = '
		<button type="button" onclick="uiCloseModal(\'modal-form-pengganti\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-pengganti" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan Pengganti</button>
	';

	echo ui_modal('modal-form-pengganti', 'Tambah Guru Pengganti', $body_form_pengganti, $footer_form_pengganti, 'md');
?>


<!-- ==============================================================
     MODAL 2: KONFIRMASI HAPUS GURU PENGGANTI (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_pengganti = '
	<form id="form-hapus-pengganti" method="post" action="">
		' . $hidden_redirect . '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin menghapus penugasan guru pengganti ini?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-pengganti-label">-</p>
		</div>
		<p class="text-xs text-red-600 mt-2 font-medium leading-relaxed">
			Catatan: Penugasan yang sudah diisi jurnal KBM-nya tidak dapat dihapus.
		</p>
	</form>';

	$footer_hapus_pengganti = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-pengganti\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-hapus-pengganti" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition">Hapus</button>
	';

	echo ui_modal('modal-hapus-pengganti', 'Hapus Guru Pengganti', $body_hapus_pengganti, $footer_hapus_pengganti, 'sm');
?>


<script>
const defaultFormTanggal = "<?php echo html_escape($default_form_dt); ?>";
let currentEditingPenggantiId = 0;

function showModalAlert(message, type) {
	const alertEl = document.getElementById('pengganti-day-alert');
	if (!alertEl) return;

	if (!message) {
		alertEl.className = 'hidden p-3 rounded-xl border text-xs leading-relaxed';
		alertEl.textContent = '';
		return;
	}

	if (type === 'danger') {
		alertEl.className = 'p-3 rounded-xl border text-xs leading-relaxed bg-[#FEE2E2] border-[#FECACA] text-[#7F1D1D] font-medium';
	} else {
		alertEl.className = 'p-3 rounded-xl border text-xs leading-relaxed bg-[#FEF3C7] border-[#FDE68A] text-[#78350F] font-medium';
	}
	alertEl.textContent = message;
}

function updateGuruAsliHint() {
	const selectEl = document.getElementById('pengganti-jadwal-id');
	const hintEl   = document.getElementById('pengganti-guru-asli-hint');
	if (!selectEl || !hintEl) return;

	const opt = selectEl.options[selectEl.selectedIndex];
	if (!opt || !opt.value) {
		hintEl.classList.add('hidden');
		hintEl.textContent = '';
		return;
	}

	const guruAsliNama = opt.getAttribute('data-guru-nama');
	if (guruAsliNama) {
		hintEl.textContent = 'Guru asli yang digantikan: ' + guruAsliNama;
		hintEl.classList.remove('hidden');
	} else {
		hintEl.classList.add('hidden');
		hintEl.textContent = '';
	}
}

function renderJadwalOptions(scheduleInfo, selectedJadwalId, editingId, hasJurnal) {
	const selectEl = document.getElementById('pengganti-jadwal-id');
	selectEl.innerHTML = '';

	if (!scheduleInfo || !scheduleInfo.is_hari_kerja) {
		const msg = (scheduleInfo && scheduleInfo.day_keterangan)
			? 'Tanggal ' + (scheduleInfo.tanggal_indo || '') + ' berstatus ' + scheduleInfo.day_keterangan + '.'
			: 'Tanggal yang dipilih bukan hari kerja.';
		showModalAlert(msg, 'warning');
	} else if (hasJurnal) {
		showModalAlert('Jurnal KBM untuk jam ini sudah diisi. Tanggal, jam jadwal, dan guru pengganti tidak dapat diubah.', 'warning');
	} else {
		showModalAlert('', 'warning');
	}

	const list = (scheduleInfo && Array.isArray(scheduleInfo.jadwal_list)) ? scheduleInfo.jadwal_list : [];
	const placeholder = document.createElement('option');
	placeholder.value = '';
	placeholder.textContent = list.length > 0
		? '-- Pilih Jam Jadwal (' + (scheduleInfo.hari_nama || '') + ') --'
		: '-- Tidak ada jadwal pelajaran pada hari ini --';
	selectEl.appendChild(placeholder);

	list.forEach(item => {
		const opt = document.createElement('option');
		opt.value = String(item.id);
		opt.setAttribute('data-guru-id', String(item.guru_id));
		opt.setAttribute('data-guru-nama', item.guru_nama || '');

		let label = 'Jam ke-' + item.jam_ke + ' - Kelas ' + (item.kelas_nama || '-') + ' - ' + (item.mapel_nama || '-') + ' (' + (item.guru_nama || '-') + ')';
		const isCurrentEditSlot = (editingId > 0 && item.pengganti_id && Number(item.pengganti_id) === Number(editingId));

		if (item.jurnal_id && !isCurrentEditSlot) {
			label += ' [Jurnal sudah terisi]';
			opt.disabled = true;
		} else if (item.pengganti_id && !isCurrentEditSlot) {
			label += ' [Sudah digantikan: ' + (item.guru_pengganti_nama || '-') + ']';
		}

		opt.textContent = label;

		if (selectedJadwalId && Number(selectedJadwalId) === Number(item.id)) {
			opt.selected = true;
		}

		selectEl.appendChild(opt);
	});

	updateGuruAsliHint();
}

function loadJadwalTanggal(tanggalStr, selectedJadwalId) {
	const selectEl = document.getElementById('pengganti-jadwal-id');
	selectEl.innerHTML = '<option value="">-- Memuat jadwal pelajaran... --</option>';
	showModalAlert('', 'warning');
	updateGuruAsliHint();

	if (!tanggalStr) {
		selectEl.innerHTML = '<option value="">-- Pilih tanggal terlebih dahulu --</option>';
		return;
	}

	fetch('<?php echo site_url("admin/pengganti/jadwal-tanggal"); ?>?tanggal=' + encodeURIComponent(tanggalStr))
		.then(response => response.json().then(data => ({ ok: response.ok, data })))
		.then(res => {
			if (!res.ok || !res.data || !res.data.success) {
				selectEl.innerHTML = '<option value="">-- Gagal memuat jadwal --</option>';
				showModalAlert((res.data && res.data.message) ? res.data.message : 'Gagal memuat daftar jadwal pada tanggal tersebut.', 'danger');
				return;
			}
			renderJadwalOptions(res.data, selectedJadwalId, currentEditingPenggantiId, false);
		})
		.catch(err => {
			console.error(err);
			selectEl.innerHTML = '<option value="">-- Gagal memuat jadwal --</option>';
			showModalAlert('Terjadi kesalahan jaringan saat memuat jadwal pelajaran.', 'danger');
		});
}

function openModalTambahPengganti() {
	currentEditingPenggantiId = 0;
	document.getElementById('form-pengganti').reset();
	document.getElementById('pengganti-id').value = '';
	document.getElementById('pengganti-tanggal').value = defaultFormTanggal;

	const titleEl = document.querySelector('#modal-form-pengganti h3');
	if (titleEl) titleEl.textContent = 'Tambah Guru Pengganti';

	uiOpenModal('modal-form-pengganti');
	loadJadwalTanggal(defaultFormTanggal, null);
}

function openModalUbahPengganti(id) {
	fetch('<?php echo site_url("admin/pengganti/get-json/"); ?>' + id)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil data guru pengganti');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Gagal memuat data guru pengganti.');
				return;
			}

			const d = res.data;
			currentEditingPenggantiId = Number(d.id);

			document.getElementById('form-pengganti').reset();
			document.getElementById('pengganti-id').value = d.id;
			document.getElementById('pengganti-tanggal').value = d.tanggal;
			document.getElementById('pengganti-guru-id').value = d.guru_pengganti_id;
			document.getElementById('pengganti-keterangan').value = d.keterangan || '';

			renderJadwalOptions(res.schedule_info, d.jadwal_id, currentEditingPenggantiId, !!res.has_jurnal);

			const titleEl = document.querySelector('#modal-form-pengganti h3');
			if (titleEl) titleEl.textContent = 'Ubah Guru Pengganti';

			uiOpenModal('modal-form-pengganti');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat mengambil data guru pengganti.');
		});
}

function openModalHapusPengganti(btn) {
	const id    = btn.getAttribute('data-id');
	const label = btn.getAttribute('data-label');

	document.getElementById('hapus-pengganti-label').textContent = label;
	document.getElementById('form-hapus-pengganti').action = '<?php echo site_url("admin/pengganti/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-pengganti');
}

document.getElementById('pengganti-tanggal').addEventListener('change', function() {
	loadJadwalTanggal(this.value, null);
});

document.getElementById('pengganti-jadwal-id').addEventListener('change', function() {
	updateGuruAsliHint();
});
</script>

