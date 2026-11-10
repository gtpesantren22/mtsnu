<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Daftar Kehadiran Guru & Kepala Sekolah (Admin)
 * Sesuai ATURAN_INDUK.md Bagian 10, 11, 12 dan DATABASE.md:
 * - Satu pemilih tanggal, satu pencarian.
 * - Menampilkan semua guru & kepsek pada tanggal terpilih: status, jam datang, jam pulang.
 * - Aksi per baris: Izin / Sakit / Dinas (rentang tanggal) & Koreksi Absen (keterangan wajib).
 * - Modal standar ui_modal() dengan CSRF pada semua form.
 */

$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$today_str = date('Y-m-d');
$tanggal_indo = tanggal_indonesia($tanggal, TRUE);
$jam_masuk_display = html_escape($jam_masuk_cfg);
$toleransi_display = (int)$toleransi_menit_cfg;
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

<!-- Informasi Status Hari Jika Libur / Bukan Hari Kerja -->
<?php if (empty($cek_hari['is_hari_kerja'])): ?>
	<?php echo ui_alert('Tanggal ' . $tanggal_indo . ' berstatus ' . $cek_hari['keterangan'] . '.', 'warning'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar: Satu Pencarian + Satu Pemilih Tanggal -->
	<form method="get" action="<?php echo site_url('admin/absensi'); ?>" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-4 w-full">
		<!-- Satu Kolom Pencarian -->
		<div class="flex-1 min-w-0">
			<?php echo ui_input_icon('q', 'Cari nama atau NIP guru...', $q, 'search'); ?>
		</div>

		<!-- Satu Pemilih Tanggal -->
		<div class="flex-shrink-0">
			<label for="filter-tanggal" class="sr-only">Tanggal Kehadiran</label>
			<input type="date"
				   id="filter-tanggal"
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

		<?php if ($q !== '' || $tanggal !== $today_str): ?>
			<div class="flex-shrink-0">
				<a href="<?php echo site_url('admin/absensi'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Kembali ke Hari Ini">
					Reset
				</a>
			</div>
		<?php endif; ?>
	</form>

	<!-- Baris Info Tanggal Terpilih -->
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 text-xs text-[#475569]">
		<p>
			Menampilkan daftar kehadiran untuk <strong class="text-[#0F172A]"><?php echo html_escape($tanggal_indo); ?></strong>
		</p>
		<p>
			Total terdaftar: <strong class="text-[#0F172A]"><?php echo (int)$total_rows; ?></strong> pegawai
		</p>
	</div>

	<!-- Tabel Daftar Kehadiran -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Guru &amp; Kepala Sekolah</th>
					<th class="py-3 px-4 w-32">Status</th>
					<th class="py-3 px-4 w-28 text-center">Jam Datang</th>
					<th class="py-3 px-4 w-28 text-center">Jam Pulang</th>
					<th class="py-3 px-4">Keterangan</th>
					<th class="py-3 px-4 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_kehadiran)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Tidak ada data guru atau kepala sekolah yang ditemukan.', '', 'users'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_kehadiran as $row): ?>
						<?php
							$has_absen   = ! empty($row->absen_id);
							$jam_datang  = ($has_absen && ! empty($row->jam_datang)) ? date('H:i', strtotime($row->jam_datang)) : '';
							$jam_pulang  = ($has_absen && ! empty($row->jam_pulang)) ? date('H:i', strtotime($row->jam_pulang)) : '';
							$jabatan_lbl = ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru';

							if ($has_absen)
							{
								$status_badge = ui_badge($row->absen_status, ucfirst($row->absen_status));
							}
							elseif (empty($cek_hari['is_hari_kerja']))
							{
								$status_badge = ! empty($cek_hari['is_libur'])
									? ui_badge('libur', 'Hari libur')
									: ui_badge('non_kerja', 'Bukan hari kerja');
							}
							elseif ($tanggal < $today_str)
							{
								$status_badge = ui_badge('alpa', 'Alpa');
							}
							else
							{
								$status_badge = ui_badge('belum_absen', 'Belum absen');
							}
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-3">
									<?php echo ui_avatar($row->guru_foto, $row->guru_nama, 32); ?>
									<div class="min-w-0">
										<p class="font-bold text-[#0F172A] leading-snug truncate"><?php echo html_escape($row->guru_nama); ?></p>
										<p class="text-xs text-[#475569] mt-1">
											<?php echo html_escape($jabatan_lbl); ?>
											<?php if ( ! empty($row->guru_nip)): ?>
												&middot; NIP <?php echo html_escape($row->guru_nip); ?>
											<?php endif; ?>
											<?php if ((int)$row->guru_is_active === 0): ?>
												<span class="text-red-600 font-semibold">(Nonaktif)</span>
											<?php endif; ?>
										</p>
									</div>
								</div>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<?php echo $status_badge; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap font-semibold text-sm <?php echo $jam_datang ? 'text-[#006CA8]' : 'text-[#64748B]'; ?>">
								<?php echo $jam_datang ? html_escape($jam_datang . ' WIB') : '-'; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap font-semibold text-sm <?php echo $jam_pulang ? 'text-emerald-700' : 'text-[#64748B]'; ?>">
								<?php echo $jam_pulang ? html_escape($jam_pulang . ' WIB') : '-'; ?>
							</td>
							<td class="py-3.5 px-4">
								<?php if ($has_absen && ( ! empty($row->keterangan) || $row->sumber === 'admin')): ?>
									<?php if ( ! empty($row->keterangan)): ?>
										<p class="text-xs text-[#0F172A] leading-snug"><?php echo html_escape($row->keterangan); ?></p>
									<?php endif; ?>
									<?php if ($row->sumber === 'admin'): ?>
										<p class="text-xs text-[#0C4A6E] font-medium mt-1">
											Sumber: Admin<?php echo ! empty($row->dikoreksi_oleh_nama) ? ' (' . html_escape($row->dikoreksi_oleh_nama) . ')' : ''; ?>
										</p>
									<?php endif; ?>
								<?php else: ?>
									<span class="text-xs text-[#64748B]">-</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
								<button type="button"
										onclick="openModalIzin(this)"
										data-guru-id="<?php echo (int)$row->guru_id; ?>"
										data-guru-nama="<?php echo html_escape($row->guru_nama); ?>"
										data-guru-jabatan="<?php echo html_escape($jabatan_lbl); ?>"
										data-status="<?php echo html_escape($has_absen ? $row->absen_status : ''); ?>"
										data-keterangan="<?php echo html_escape($has_absen && $row->keterangan ? $row->keterangan : ''); ?>"
										class="inline-flex items-center text-[#78350F] bg-[#FEF3C7] border border-[#FDE68A] hover:bg-[#FFFBEB] font-semibold text-xs py-1.5 px-2.5 rounded-lg transition"
										title="Input Izin, Sakit, atau Dinas">
									Izin / Sakit
								</button>

								<button type="button"
										onclick="openModalKoreksi(this)"
										data-guru-id="<?php echo (int)$row->guru_id; ?>"
										data-guru-nama="<?php echo html_escape($row->guru_nama); ?>"
										data-guru-jabatan="<?php echo html_escape($jabatan_lbl); ?>"
										data-jam-datang="<?php echo html_escape($jam_datang); ?>"
										data-jam-pulang="<?php echo html_escape($jam_pulang); ?>"
										data-sumber="<?php echo html_escape($has_absen ? $row->sumber : ''); ?>"
										data-keterangan="<?php echo html_escape($has_absen && $row->sumber === 'admin' && $row->keterangan ? $row->keterangan : ''); ?>"
										class="inline-flex items-center text-[#006CA8] font-medium text-xs py-1.5 px-2.5 rounded-lg hover:bg-[#E0F2FE]/50 border border-transparent hover:border-[#006CA8] transition"
										title="Koreksi Jam Datang / Jam Pulang">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Koreksi
								</button>

								<?php if ($has_absen && $row->sumber === 'admin'): ?>
									<button type="button"
											onclick="openModalHapusAbsensi(this)"
											data-absen-id="<?php echo (int)$row->absen_id; ?>"
											data-label="<?php echo html_escape($row->guru_nama . ' - ' . ucfirst($row->absen_status) . ' (' . $tanggal_indo . ')'); ?>"
											class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1.5 px-2 rounded-lg hover:bg-red-50 transition"
											title="Batalkan Catatan Admin">
										<?php echo ui_icon('trash', 'w-3.5 h-3.5'); ?>
									</button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Terstandar Server-Side -->
	<?php
		$query_params = array('tanggal' => $tanggal);
		if ($q !== '')
		{
			$query_params['q'] = $q;
		}

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/absensi'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: INPUT IZIN, SAKIT, ATAU DINAS (Rentang Tanggal) - md
     ============================================================== -->
<?php
	$hidden_redirect = '
		<input type="hidden" name="' . $csrf_name . '" value="' . $csrf_hash . '">
		<input type="hidden" name="redirect_tanggal" value="' . html_escape($tanggal) . '">
		<input type="hidden" name="redirect_q" value="' . html_escape($q) . '">
		<input type="hidden" name="redirect_page" value="' . (int)$page . '">
	';

	$body_izin = '
	<form id="form-izin" method="post" action="' . site_url('admin/absensi/simpan-izin') . '">
		' . $hidden_redirect . '
		<input type="hidden" name="guru_id" id="izin-guru-id" value="">

		<div class="space-y-4">
			<!-- Info Pegawai -->
			<div class="p-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl">
				<span class="block text-xs text-[#475569]">Pegawai Terpilih</span>
				<p class="font-bold text-sm text-[#0F172A] mt-1" id="izin-guru-nama">-</p>
				<span class="text-xs text-[#006CA8] font-medium" id="izin-guru-jabatan">-</span>
			</div>

			<!-- Jenis Status -->
			<div>
				<label for="izin-status" class="block text-sm font-medium text-[#0F172A] mb-1.5">Status Kehadiran <span class="text-red-600">*</span></label>
				<select id="izin-status" name="status" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					<option value="izin">Izin</option>
					<option value="sakit">Sakit</option>
					<option value="dinas">Dinas</option>
				</select>
			</div>

			<!-- Rentang Tanggal -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="izin-tgl-mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai <span class="text-red-600">*</span></label>
					<input type="date" id="izin-tgl-mulai" name="tgl_mulai" required value="' . html_escape($tanggal) . '" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
				</div>
				<div>
					<label for="izin-tgl-selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai <span class="text-red-600">*</span></label>
					<input type="date" id="izin-tgl-selesai" name="tgl_selesai" required value="' . html_escape($tanggal) . '" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
				</div>
			</div>
			<p class="text-xs text-[#475569] leading-relaxed">
				Untuk 1 hari, samakan Tanggal Selesai dengan Tanggal Mulai. Hari libur dan hari non-kerja di dalam rentang otomatis dilewati.
			</p>

			<!-- Keterangan -->
			<div>
				<label for="izin-keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan <span class="text-red-600">*</span></label>
				<textarea id="izin-keterangan" name="keterangan" rows="3" required maxlength="255" placeholder="Contoh: Sakit demam dengan surat dokter, atau Dinas rapat di Kemenag" class="w-full p-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition"></textarea>
			</div>
		</div>
	</form>';

	$footer_izin = '
		<button type="button" onclick="uiCloseModal(\'modal-izin\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-izin" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan Status</button>
	';

	echo ui_modal('modal-izin', 'Input Izin, Sakit, atau Dinas', $body_izin, $footer_izin, 'md');
?>


<!-- ==============================================================
     MODAL 2: KOREKSI ABSEN (Jam Datang, Jam Pulang, Keterangan Wajib) - md
     ============================================================== -->
<?php
	$body_koreksi = '
	<form id="form-koreksi" method="post" action="' . site_url('admin/absensi/simpan-koreksi') . '">
		' . $hidden_redirect . '
		<input type="hidden" name="guru_id" id="koreksi-guru-id" value="">
		<input type="hidden" name="tanggal" id="koreksi-tanggal" value="' . html_escape($tanggal) . '">

		<div class="space-y-4">
			<!-- Info Pegawai & Tanggal -->
			<div class="p-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl flex items-center justify-between gap-3">
				<div class="min-w-0">
					<span class="block text-xs text-[#475569]">Pegawai Terpilih</span>
					<p class="font-bold text-sm text-[#0F172A] truncate mt-1" id="koreksi-guru-nama">-</p>
					<span class="text-xs text-[#006CA8] font-medium" id="koreksi-guru-jabatan">-</span>
				</div>
				<div class="text-right flex-shrink-0">
					<span class="block text-xs text-[#475569]">Tanggal</span>
					<span class="text-xs font-bold text-[#0F172A] mt-1 block">' . html_escape($tanggal_indo) . '</span>
				</div>
			</div>

			<!-- Jam Datang & Jam Pulang -->
			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="koreksi-jam-datang" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jam Datang <span class="text-red-600">*</span></label>
					<input type="time" id="koreksi-jam-datang" name="jam_datang" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
				</div>
				<div>
					<label for="koreksi-jam-pulang" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jam Pulang (Opsional)</label>
					<input type="time" id="koreksi-jam-pulang" name="jam_pulang" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
				</div>
			</div>
			<p class="text-xs text-[#475569] leading-relaxed">
				Status Hadir atau Terlambat dihitung otomatis dari Jam Masuk (' . $jam_masuk_display . ' WIB, toleransi ' . $toleransi_display . ' menit). Kosongkan Jam Pulang jika belum pulang.
			</p>

			<!-- Keterangan Wajib -->
			<div>
				<label for="koreksi-keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan Koreksi <span class="text-red-600">*</span></label>
				<textarea id="koreksi-keterangan" name="keterangan" rows="3" required maxlength="255" placeholder="Wajib diisi, contoh: Lupa scan absen datang / kamera HP bermasalah" class="w-full p-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition"></textarea>
			</div>
		</div>
	</form>';

	$footer_koreksi = '
		<button type="button" onclick="uiCloseModal(\'modal-koreksi\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-koreksi" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan Koreksi</button>
	';

	echo ui_modal('modal-koreksi', 'Koreksi Absensi Guru', $body_koreksi, $footer_koreksi, 'md');
?>


<!-- ==============================================================
     MODAL 3: KONFIRMASI BATALKAN CATATAN ADMIN (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_absensi = '
	<form id="form-hapus-absensi" method="post" action="">
		' . $hidden_redirect . '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin membatalkan catatan kehadiran yang dibuat oleh admin ini?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-absensi-label">-</p>
		</div>
	</form>';

	$footer_hapus_absensi = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-absensi\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-hapus-absensi" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition">Hapus</button>
	';

	echo ui_modal('modal-hapus-absensi', 'Batalkan Catatan Kehadiran', $body_hapus_absensi, $footer_hapus_absensi, 'sm');
?>


<script>
const selectedDateStr = "<?php echo html_escape($tanggal); ?>";

function openModalIzin(btn) {
	const guruId   = btn.getAttribute('data-guru-id');
	const nama     = btn.getAttribute('data-guru-nama');
	const jabatan  = btn.getAttribute('data-guru-jabatan');
	const status   = btn.getAttribute('data-status');
	const ket      = btn.getAttribute('data-keterangan');

	document.getElementById('form-izin').reset();
	document.getElementById('izin-guru-id').value = guruId;
	document.getElementById('izin-guru-nama').textContent = nama;
	document.getElementById('izin-guru-jabatan').textContent = jabatan;
	document.getElementById('izin-tgl-mulai').value = selectedDateStr;
	document.getElementById('izin-tgl-selesai').value = selectedDateStr;

	if (status === 'izin' || status === 'sakit' || status === 'dinas') {
		document.getElementById('izin-status').value = status;
		document.getElementById('izin-keterangan').value = ket || '';
	} else {
		document.getElementById('izin-status').value = 'izin';
		document.getElementById('izin-keterangan').value = '';
	}

	uiOpenModal('modal-izin');
}

document.getElementById('izin-tgl-mulai').addEventListener('change', function() {
	const tglSelesai = document.getElementById('izin-tgl-selesai');
	if (!tglSelesai.value || tglSelesai.value < this.value) {
		tglSelesai.value = this.value;
	}
});

function openModalKoreksi(btn) {
	const guruId    = btn.getAttribute('data-guru-id');
	const nama      = btn.getAttribute('data-guru-nama');
	const jabatan   = btn.getAttribute('data-guru-jabatan');
	const jamDatang = btn.getAttribute('data-jam-datang');
	const jamPulang = btn.getAttribute('data-jam-pulang');
	const ket       = btn.getAttribute('data-keterangan');

	document.getElementById('form-koreksi').reset();
	document.getElementById('koreksi-guru-id').value = guruId;
	document.getElementById('koreksi-tanggal').value = selectedDateStr;
	document.getElementById('koreksi-guru-nama').textContent = nama;
	document.getElementById('koreksi-guru-jabatan').textContent = jabatan;
	document.getElementById('koreksi-jam-datang').value = jamDatang || '';
	document.getElementById('koreksi-jam-pulang').value = jamPulang || '';
	document.getElementById('koreksi-keterangan').value = ket || '';

	uiOpenModal('modal-koreksi');
}

function openModalHapusAbsensi(btn) {
	const absenId = btn.getAttribute('data-absen-id');
	const label   = btn.getAttribute('data-label');

	document.getElementById('hapus-absensi-label').textContent = label;
	document.getElementById('form-hapus-absensi').action = '<?php echo site_url("admin/absensi/hapus/"); ?>' + absenId;
	uiOpenModal('modal-hapus-absensi');
}
</script>
