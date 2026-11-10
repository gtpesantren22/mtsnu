<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Detail Kehadiran per Tanggal Satu Guru (Area Kepala Sekolah, Hanya Lihat)
 */

$guru        = $detail['guru'];
$details     = $detail['details'];
$summary     = $detail['summary'];
$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
?>

<div class="flex items-center justify-between gap-2 pt-1">
	<a href="<?php echo html_escape($back_url); ?>"
	   class="h-11 px-3.5 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] inline-flex items-center gap-1.5 transition">
		<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?>
		<span>Kembali</span>
	</a>

	<?php $this->load->view('partials/ekspor_menu', array(
		'cetak_url'     => $cetak_url,
		'excel_url'     => $excel_url,
		'id_prefix'     => 'ekspor-kepsek-detail',
		'button_height' => 'h-11',
		'button_text'   => 'text-xs',
	)); ?>
</div>

<!-- Identitas & Ringkasan Guru -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card space-y-3">
	<div class="flex items-center gap-3 min-w-0">
		<?php echo ui_avatar($guru->foto, $guru->nama, 48); ?>
		<div class="min-w-0 flex-1">
			<h3 class="text-base font-bold text-[#0F172A] truncate"><?php echo html_escape($guru->nama); ?></h3>
			<p class="text-xs text-[#475569] mt-1">
				<?php echo ($guru->jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
				&bull; <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
			</p>
		</div>
	</div>

	<div class="grid grid-cols-4 gap-1.5 text-center">
		<div class="px-2 py-2 rounded-xl bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
			<span class="text-[10px] font-semibold block">Hadir</span>
			<strong class="text-sm font-bold"><?php echo (int)$summary['hadir']; ?></strong>
		</div>
		<div class="px-2 py-2 rounded-xl bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
			<span class="text-[10px] font-semibold block">Telat</span>
			<strong class="text-sm font-bold"><?php echo (int)$summary['terlambat']; ?></strong>
		</div>
		<div class="px-2 py-2 rounded-xl bg-[#F8FAFC] text-[#0F172A] border border-[#E2E8F0]">
			<span class="text-[10px] font-semibold block">I/S/D</span>
			<strong class="text-sm font-bold"><?php echo (int)$summary['izin_sakit_dinas']; ?></strong>
		</div>
		<div class="px-2 py-2 rounded-xl bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">
			<span class="text-[10px] font-semibold block">Alpa</span>
			<strong class="text-sm font-bold"><?php echo (int)$summary['alpa']; ?></strong>
		</div>
	</div>
</div>

<!-- Daftar Harian Kehadiran -->
<div class="space-y-3">
	<?php if (empty($details)): ?>
		<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
			<?php echo ui_empty_state('Tidak ada data presensi maupun hari kerja efektif pada rentang tanggal ini.', '', 'calendar'); ?>
		</div>
	<?php else: ?>
		<?php foreach ($details as $row): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-3.5 shadow-card flex items-start justify-between gap-3">
				<div class="min-w-0 flex-1">
					<span class="text-xs font-bold text-[#0F172A] block">
						<?php echo html_escape(tanggal_indonesia($row->tanggal, TRUE)); ?>
					</span>
					<div class="text-[11px] text-[#475569] mt-1 space-y-1">
						<?php if ( ! empty($row->jam_datang) || ! empty($row->jam_pulang)): ?>
							<p>
								Datang: <strong class="text-[#0F172A]"><?php echo $row->jam_datang ? html_escape(date('H:i', strtotime($row->jam_datang)) . ' WIB') : '--:--'; ?></strong>
								&bull;
								Pulang: <strong class="text-[#0F172A]"><?php echo $row->jam_pulang ? html_escape(date('H:i', strtotime($row->jam_pulang)) . ' WIB') : '--:--'; ?></strong>
							</p>
						<?php endif; ?>
						<?php if ( ! empty($row->keterangan)): ?>
							<p class="text-[11px] text-[#475569]"><?php echo html_escape($row->keterangan); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<div class="flex-shrink-0">
					<?php echo ui_badge($row->status, $row->status_label); ?>
				</div>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
