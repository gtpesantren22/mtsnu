<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Detail Kehadiran per Tanggal Satu Guru (Area Admin)
 */

$guru        = $detail['guru'];
$details     = $detail['details'];
$summary     = $detail['summary'];
$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
?>

<!-- Baris Navigasi Kembali & Satu Kontrol Ekspor -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
	<div class="flex items-center gap-3">
		<a href="<?php echo html_escape($back_url); ?>"
		   class="h-11 px-4 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-sm font-medium text-[#0F172A] inline-flex items-center gap-2 transition">
			<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?>
			<span>Kembali</span>
		</a>
		<div class="min-w-0">
			<h2 class="text-lg font-bold text-[#0F172A] truncate">Rincian Kehadiran Guru</h2>
			<p class="text-xs text-[#475569]">
				Periode <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
			</p>
		</div>
	</div>

	<div class="flex-shrink-0">
		<?php $this->load->view('partials/ekspor_menu', array(
			'cetak_url' => $cetak_url,
			'excel_url' => $excel_url,
			'id_prefix' => 'ekspor-kehadiran-detail-admin',
		)); ?>
	</div>
</div>

<!-- Identitas Guru & Ringkasan Status -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm mb-6">
	<div class="space-y-4">
		<div class="flex items-center gap-4 min-w-0">
			<?php echo ui_avatar($guru->foto, $guru->nama, 48); ?>
			<div class="min-w-0">
				<h3 class="text-base sm:text-lg font-bold text-[#0F172A] truncate">
					<?php echo html_escape($guru->nama); ?>
				</h3>
				<p class="text-xs text-[#475569] mt-1">
					<?php echo ($guru->jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
					<?php if ( ! empty($guru->nip)): ?>
						&bull; NIP: <?php echo html_escape($guru->nip); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>

		<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
			<div class="px-3.5 py-2.5 rounded-xl bg-[#E0F2FE] border border-[#BAE6FD]">
				<span class="text-[11px] font-semibold text-[#0C4A6E] block">Hadir</span>
				<strong class="text-lg font-bold text-[#0C4A6E]"><?php echo (int)$summary['hadir']; ?></strong>
			</div>
			<div class="px-3.5 py-2.5 rounded-xl bg-[#FEF3C7] border border-[#FDE68A]">
				<span class="text-[11px] font-semibold text-[#78350F] block">Terlambat</span>
				<strong class="text-lg font-bold text-[#78350F]"><?php echo (int)$summary['terlambat']; ?></strong>
			</div>
			<div class="px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-semibold text-[#475569] block">Izin/Sakit/Dinas</span>
				<strong class="text-lg font-bold text-[#0F172A]"><?php echo (int)$summary['izin_sakit_dinas']; ?></strong>
			</div>
			<div class="px-3.5 py-2.5 rounded-xl bg-[#FEE2E2] border border-[#FECACA]">
				<span class="text-[11px] font-semibold text-[#7F1D1D] block">Alpa</span>
				<strong class="text-lg font-bold text-[#7F1D1D]"><?php echo (int)$summary['alpa']; ?></strong>
			</div>
		</div>
	</div>
</div>

<!-- Tabel Detail Per Tanggal -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<h4 class="text-base font-bold text-[#0F172A] mb-4">Daftar Kehadiran Harian</h4>

	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Tanggal</th>
					<th class="py-3 px-4">Status</th>
					<th class="py-3 px-4 text-center">Jam Datang</th>
					<th class="py-3 px-4 text-center">Jam Pulang</th>
					<th class="py-3 px-4">Keterangan</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($details)): ?>
					<tr>
						<td colspan="6" class="p-0">
							<?php echo ui_empty_state('Tidak ada hari kerja aktif maupun catatan presensi pada rentang tanggal ini.', '', 'calendar'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = 1; ?>
					<?php foreach ($details as $row): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569]">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 font-medium whitespace-nowrap">
								<?php echo html_escape(tanggal_indonesia($row->tanggal, TRUE)); ?>
							</td>
							<td class="py-3.5 px-4">
								<?php echo ui_badge($row->status, $row->status_label); ?>
							</td>
							<td class="py-3.5 px-4 text-center text-xs font-semibold">
								<?php echo $row->jam_datang ? html_escape(date('H:i', strtotime($row->jam_datang)) . ' WIB') : '--:--'; ?>
							</td>
							<td class="py-3.5 px-4 text-center text-xs font-semibold">
								<?php echo $row->jam_pulang ? html_escape(date('H:i', strtotime($row->jam_pulang)) . ' WIB') : '--:--'; ?>
							</td>
							<td class="py-3.5 px-4 text-xs text-[#475569]">
								<?php if ( ! empty($row->keterangan)): ?>
									<span><?php echo html_escape($row->keterangan); ?></span>
								<?php else: ?>
									<span>-</span>
								<?php endif; ?>
								<?php if ($row->sumber === 'admin'): ?>
									<span class="block text-[11px] text-[#0C4A6E] mt-1 font-medium">
										Dicatat admin<?php echo ! empty($row->dikoreksi_oleh_nama) ? ' (' . html_escape($row->dikoreksi_oleh_nama) . ')' : ''; ?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
