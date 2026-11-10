<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Rekap Kehadiran Guru (Area Admin)
 * Menampilkan:
 * - Filter rentang tanggal & guru (plus Kepala Sekolah)
 * - Kartu angka ringkasan di atas tabel (Hari Kerja Efektif, Hadir, Terlambat, Izin/Sakit/Dinas, Alpa)
 * - SATU kontrol Ekspor (Cetak & Excel)
 * - Tabel ringkasan per guru (klik nama guru untuk melihat rincian per tanggal)
 */

$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
$guru_id     = (int)$filters['guru_id'];
$qs_detail_base = http_build_query(array(
	'tgl_mulai'   => $tgl_mulai,
	'tgl_selesai' => $tgl_selesai,
));
?>

<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Header Mobile -->
<div class="lg:hidden pb-4 mb-4 border-b border-[#E2E8F0]">
	<h2 class="text-lg font-bold text-[#0F172A]">Rekap Kehadiran Guru</h2>
	<p class="text-xs text-[#475569] mt-1">
		Periode <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
	</p>
</div>

<!-- Kartu Filter + Satu Kontrol Ekspor -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm mb-6">
	<form method="get" action="<?php echo site_url('admin/rekap-kehadiran'); ?>" class="space-y-4">
		<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
			<div>
				<label for="filter-tgl-mulai" class="block text-xs font-semibold text-[#475569] mb-1.5">Dari Tanggal</label>
				<input type="date"
					   id="filter-tgl-mulai"
					   name="tgl_mulai"
					   value="<?php echo html_escape($tgl_mulai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>
			<div>
				<label for="filter-tgl-selesai" class="block text-xs font-semibold text-[#475569] mb-1.5">Sampai Tanggal</label>
				<input type="date"
					   id="filter-tgl-selesai"
					   name="tgl_selesai"
					   value="<?php echo html_escape($tgl_selesai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>
			<div>
				<label for="filter-guru-id" class="block text-xs font-semibold text-[#475569] mb-1.5">Guru / Kepsek</label>
				<select id="filter-guru-id"
						name="guru_id"
						class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="0">Semua Guru &amp; Kepsek</option>
					<?php foreach ($guru_options as $opt): ?>
						<option value="<?php echo (int)$opt->id; ?>" <?php echo ((int)$opt->id === $guru_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($opt->nama); ?><?php echo ($opt->jabatan === 'kepsek') ? ' (Kepsek)' : ''; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="flex flex-wrap items-center justify-between gap-3 pt-1">
			<p class="text-xs text-[#475569]">
				Klik nama guru atau kepala sekolah pada tabel untuk melihat rincian kehadiran per tanggal.
			</p>

			<div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
				<button type="submit"
						class="h-12 sm:h-[42px] px-5 bg-[#006CA8] hover:bg-[#00598A] text-white text-sm font-medium rounded-xl inline-flex items-center justify-center gap-2 shadow-sm transition">
					<?php echo ui_icon('filter', 'w-4 h-4 text-white'); ?>
					<span>Tampilkan</span>
				</button>

				<?php if ($guru_id > 0 || $tgl_mulai !== date('Y-m-01') || $tgl_selesai !== date('Y-m-d')): ?>
					<a href="<?php echo site_url('admin/rekap-kehadiran'); ?>"
					   class="h-12 sm:h-[42px] px-4 bg-gray-100 hover:bg-gray-200 text-[#475569] text-sm font-medium rounded-xl inline-flex items-center justify-center transition">
						Reset
					</a>
				<?php endif; ?>

				<?php $this->load->view('partials/ekspor_menu', array(
					'cetak_url' => $cetak_url,
					'excel_url' => $excel_url,
					'id_prefix' => 'ekspor-kehadiran-admin',
				)); ?>
			</div>
		</div>
	</form>
</div>

<!-- Kartu Angka Ringkasan di Atas Tabel -->
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4 mb-6">
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Hari Kerja Efektif</span>
		<p class="text-2xl font-bold text-[#0F172A] mt-1"><?php echo (int)$summary['hari_kerja_efektif']; ?></p>
		<span class="text-[11px] text-[#475569] block mt-1"><?php echo (int)$summary['hari_kerja_selesai']; ?> hari sudah selesai</span>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Total Hadir</span>
		<p class="text-2xl font-bold text-[#006CA8] mt-1"><?php echo (int)$summary['hadir']; ?></p>
		<span class="text-[11px] text-[#475569] block mt-1">Tepat waktu</span>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Total Terlambat</span>
		<p class="text-2xl font-bold text-amber-700 mt-1"><?php echo (int)$summary['terlambat']; ?></p>
		<span class="text-[11px] text-[#475569] block mt-1">Melewati batas masuk</span>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Izin / Sakit / Dinas</span>
		<p class="text-2xl font-bold text-[#0C4A6E] mt-1"><?php echo (int)$summary['izin_sakit_dinas']; ?></p>
		<span class="text-[11px] text-[#475569] block mt-1">Tercatat resmi</span>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Total Alpa</span>
		<p class="text-2xl font-bold text-red-700 mt-1"><?php echo (int)$summary['alpa']; ?></p>
		<span class="text-[11px] text-[#475569] block mt-1">Hari kerja tanpa absen</span>
	</div>
</div>

<!-- Tabel Ringkasan per Guru -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
		<div>
			<h3 class="text-base font-bold text-[#0F172A]">Ringkasan Kehadiran per Guru</h3>
			<p class="text-xs text-[#475569] mt-1">
				Klik nama guru atau kepala sekolah untuk melihat rincian per tanggal. Hari libur nasional dan non-hari kerja otomatis dikecualikan dari Alpa.
			</p>
		</div>
		<span class="text-xs text-[#475569] font-medium whitespace-nowrap">
			<?php echo (int)$total_rows; ?> pegawai
		</span>
	</div>

	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Guru &amp; Kepala Sekolah</th>
					<th class="py-3 px-4 text-center">Hadir</th>
					<th class="py-3 px-4 text-center">Terlambat</th>
					<th class="py-3 px-4 text-center">Izin / Sakit / Dinas</th>
					<th class="py-3 px-4 text-center">Alpa</th>
					<th class="py-3 px-4 text-right">Rincian</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada data kehadiran guru untuk periode yang dipilih.', '', 'users'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $per_page + 1; ?>
					<?php foreach ($rows as $row): ?>
						<?php $detail_link = site_url('admin/rekap-kehadiran/detail/' . (int)$row->guru_id . '?' . $qs_detail_base); ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-3 min-w-0">
									<?php echo ui_avatar($row->guru_foto, $row->guru_nama, 32); ?>
									<div class="min-w-0">
										<a href="<?php echo html_escape($detail_link); ?>"
										   class="font-bold text-[#006CA8] hover:underline block truncate">
											<?php echo html_escape($row->guru_nama); ?>
										</a>
										<div class="flex items-center gap-2 mt-1">
											<span class="text-xs text-[#475569]">
												<?php echo ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
												<?php if ( ! empty($row->guru_nip)): ?>
													&bull; NIP: <?php echo html_escape($row->guru_nip); ?>
												<?php endif; ?>
											</span>
											<?php if ((int)$row->guru_is_active === 0): ?>
												<?php echo ui_badge('nonaktif', 'Nonaktif'); ?>
											<?php endif; ?>
										</div>
									</div>
								</div>
							</td>
							<td class="py-3.5 px-4 text-center">
								<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
									<?php echo (int)$row->hadir; ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-center">
								<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold <?php echo ((int)$row->terlambat > 0) ? 'bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]' : 'bg-gray-100 text-[#475569] border border-gray-200'; ?>">
									<?php echo (int)$row->terlambat; ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-center">
								<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold <?php echo ((int)$row->izin_sakit_dinas > 0) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-[#475569] border border-gray-200'; ?>">
									<?php echo (int)$row->izin_sakit_dinas; ?>
								</span>
								<?php if ((int)$row->izin_sakit_dinas > 0): ?>
									<span class="block text-[10px] text-[#475569] mt-1">
										I: <?php echo (int)$row->izin; ?> &bull; S: <?php echo (int)$row->sakit; ?> &bull; D: <?php echo (int)$row->dinas; ?>
									</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center">
								<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold <?php echo ((int)$row->alpa > 0) ? 'bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]' : 'bg-gray-100 text-[#475569] border border-gray-200'; ?>">
									<?php echo (int)$row->alpa; ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap">
								<a href="<?php echo html_escape($detail_link); ?>"
								   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#E0F2FE] hover:border-[#006CA8] text-xs font-semibold text-[#006CA8] transition">
									<span>Detail</span>
									<?php echo ui_icon('chevron-right', 'w-3.5 h-3.5'); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<?php $this->load->view('partials/pagination', array(
		'current_page' => $page,
		'total_pages'  => $total_pages,
		'total_rows'   => $total_rows,
		'per_page'     => $per_page,
		'base_url'     => site_url('admin/rekap-kehadiran'),
		'query_params' => $query_params,
	)); ?>
</div>
