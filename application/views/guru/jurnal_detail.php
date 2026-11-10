<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Detail Jurnal KBM (Hanya Baca)
 * Dimuat di dalam layouts/guru.php
 * Sesuai Bagian 4, 6, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Judul Halaman di Area Konten (Sesuai Bagian 12 Aturan Induk) -->
<div class="pt-1 flex items-center justify-between">
	<div>
		<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Detail Jurnal KBM</h2>
		<p class="text-xs text-[#475569] mt-0.5">Peninjauan catatan pembelajaran dan presensi siswa</p>
	</div>
	<a href="<?php echo site_url('guru/riwayat?tab=jurnal'); ?>" class="p-2 rounded-xl border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] transition shadow-xs" title="Kembali ke Riwayat">
		<?php echo ui_icon('chevron-left', 'w-5 h-5'); ?>
	</a>
</div>

<!-- ==============================================================
     KARTU 1: INFORMASI JADWAL & MATERI PEMBELAJARAN
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card space-y-3">
	<div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
		<div class="flex items-center gap-2">
			<span class="px-2.5 py-1 rounded-md bg-[#006CA8] text-white font-bold text-xs whitespace-nowrap">
				<?php echo html_escape(isset($sesi) && $sesi ? $sesi->jam_label : format_rentang_jam($jurnal->jam_ke)); ?>
			</span>
			<span class="text-sm font-bold text-[#0F172A]">
				Kelas <?php echo html_escape($jurnal->kelas_nama); ?>
			</span>
		</div>
		<span class="text-xs text-[#475569] font-medium">
			<?php echo tanggal_indonesia($jurnal->tanggal, TRUE); ?>
		</span>
	</div>

	<div>
		<h3 class="text-base font-bold text-[#0F172A] leading-tight">
			<?php echo html_escape($jurnal->mapel_nama); ?>
		</h3>
		<p class="text-xs text-[#475569] mt-0.5">
			Kode: <span class="font-mono"><?php echo html_escape($jurnal->mapel_kode); ?></span>
		</p>
	</div>

	<?php if (!empty($jurnal->guru_asli_id) && !empty($jurnal->guru_asli_nama)): ?>
		<div class="p-2.5 rounded-xl bg-[#FEF3C7] border border-[#FDE68A] text-xs text-[#78350F] flex items-center gap-2">
			<?php echo ui_icon('alert-circle', 'w-4 h-4 text-[#78350F] flex-shrink-0'); ?>
			<span>Diajarkan sebagai Guru Pengganti (Menggantikan: <strong><?php echo html_escape($jurnal->guru_asli_nama); ?></strong>).</span>
		</div>
	<?php endif; ?>

	<!-- Materi Pembelajaran -->
	<div class="pt-2 border-t border-[#E2E8F0]">
		<span class="text-[11px] font-bold text-[#475569] uppercase tracking-wide block mb-1">Materi Pembelajaran</span>
		<div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs sm:text-sm text-[#0F172A] leading-relaxed whitespace-pre-wrap">
			<?php echo html_escape($jurnal->materi); ?>
		</div>
	</div>

	<!-- Catatan KBM bila ada -->
	<?php if (!empty($jurnal->catatan)): ?>
		<div>
			<span class="text-[11px] font-bold text-[#475569] uppercase tracking-wide block mb-1">Catatan KBM</span>
			<div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs text-[#475569] leading-relaxed whitespace-pre-wrap">
				<?php echo html_escape($jurnal->catatan); ?>
			</div>
		</div>
	<?php endif; ?>
</div>


<!-- ==============================================================
     KARTU 2: REKAP & DAFTAR PRESENSI SISWA (HANYA BACA)
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
	
	<!-- Header Presensi Siswa -->
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-[#E2E8F0] mb-3">
		<div>
			<h4 class="text-sm font-bold text-[#0F172A] flex items-center gap-1.5">
				<?php echo ui_icon('users', 'w-4 h-4 text-[#006CA8]'); ?>
				<span>Kehadiran Siswa</span>
			</h4>
			<p class="text-[11px] text-[#475569] mt-0.5">Total <?php echo (int)$stat['total']; ?> siswa terdaftar.</p>
		</div>

		<!-- Statistik Kehadiran Siswa -->
		<div class="flex items-center gap-1.5 text-xs font-bold select-none">
			<span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">
				H: <?php echo (int)$stat['H']; ?>
			</span>
			<span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 border border-amber-200">
				S: <?php echo (int)$stat['S']; ?>
			</span>
			<span class="px-2 py-0.5 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
				I: <?php echo (int)$stat['I']; ?>
			</span>
			<span class="px-2 py-0.5 rounded-lg bg-red-100 text-red-800 border border-red-200">
				A: <?php echo (int)$stat['A']; ?>
			</span>
		</div>
	</div>

	<!-- Daftar Nama & Status Siswa -->
	<?php if (empty($siswa_list)): ?>
		<p class="text-xs text-[#64748B] italic py-2 text-center">Tidak ada data kehadiran siswa tercatat.</p>
	<?php else: ?>
		<div class="divide-y divide-[#E2E8F0]">
			<?php 
				$no = 1;
				foreach ($siswa_list as $sw): 
			?>
				<div class="py-2.5 flex items-center justify-between gap-2.5 first:pt-0 last:pb-0">
					<div class="min-w-0 flex-1">
						<div class="flex items-center gap-2">
							<span class="text-xs text-[#64748B] font-mono w-5 flex-shrink-0"><?php echo $no++; ?>.</span>
							<div class="min-w-0">
								<span class="text-xs font-bold text-[#0F172A] block truncate leading-tight">
									<?php echo html_escape($sw->siswa_nama); ?>
								</span>
								<?php if (!empty($sw->keterangan)): ?>
									<span class="text-[10px] text-[#64748B] italic block">
										Ket: <?php echo html_escape($sw->keterangan); ?>
									</span>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="flex-shrink-0">
						<?php if ($sw->status === 'H'): ?>
							<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
								Hadir
							</span>
						<?php elseif ($sw->status === 'S'): ?>
							<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
								Sakit
							</span>
						<?php elseif ($sw->status === 'I'): ?>
							<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
								Izin
							</span>
						<?php else: ?>
							<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-red-100 text-red-800 border border-red-300">
								Alpa
							</span>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</div>


<!-- Tombol Kembali -->
<div class="pt-2 flex items-center justify-center">
	<a href="<?php echo site_url('guru/riwayat?tab=jurnal'); ?>"
	   class="h-11 px-6 rounded-xl border border-[#64748B] bg-white text-[#0F172A] hover:bg-[#F8FAFC] text-xs font-semibold flex items-center gap-1.5 transition">
		<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?>
		<span>Kembali ke Riwayat Jurnal</span>
	</a>
</div>

