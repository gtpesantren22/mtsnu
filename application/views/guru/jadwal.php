<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Jadwal Mengajar Satu Minggu Guru (Hanya Baca)
 * Dimuat di dalam layouts/guru.php
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md.
 */
?>

<!-- Judul Halaman di Area Konten (Sesuai Bagian 12 Aturan Induk) -->
<div class="pt-1">
	<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Jadwal Mengajar</h2>
	<p class="text-xs text-[#475569] mt-0.5">Jadwal pelajaran mingguan pada <?php echo html_escape($semester_label); ?></p>
</div>

<!-- Kartu Header Ringkasan Jadwal Mingguan -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 sm:p-5 shadow-card">
	<div class="flex items-center justify-between">
		<div class="flex items-center gap-2.5">
			<div class="w-9 h-9 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center flex-shrink-0">
				<?php echo ui_icon('calendar', 'w-5 h-5'); ?>
			</div>
			<div>
				<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Beban Mengajar</h3>
				<p class="text-[11px] text-[#475569] mt-0.5">Semester aktif</p>
			</div>
		</div>
		<div>
			<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
				<?php echo (int)$total_jam; ?> Jam / Minggu
			</span>
		</div>
	</div>
</div>

<!-- Daftar Hari & Jam Pelajaran (Senin s.d. Sabtu) -->
<div class="space-y-3">
	<?php foreach ($jadwal_per_hari as $hari_num => $hari_data): ?>
		<?php 
			$jumlah_jam_hari = (int)$hari_data['total_jam'];
			$is_today = ((int)date('N') === (int)$hari_num);
		?>
		<div class="bg-white border <?php echo $is_today ? 'border-[#006CA8]' : 'border-[#E2E8F0]'; ?> rounded-2xl p-4 shadow-card">
			
			<!-- Header Hari -->
			<div class="flex items-center justify-between pb-3 mb-2.5 border-b border-[#E2E8F0]">
				<div class="flex items-center gap-2">
					<span class="text-sm font-bold <?php echo $is_today ? 'text-[#006CA8]' : 'text-[#0F172A]'; ?>">
						<?php echo html_escape($hari_data['nama']); ?>
					</span>
					<?php if ($is_today): ?>
						<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#006CA8] text-white">
							Hari Ini
						</span>
					<?php endif; ?>
				</div>
				<span class="text-[11px] text-[#475569] font-medium">
					<?php echo $jumlah_jam_hari > 0 ? $jumlah_jam_hari . ' Jam' : 'Libur / Kosong'; ?>
				</span>
			</div>

			<!-- Daftar Baris Jadwal pada Hari Ini -->
			<?php if (empty($hari_data['jadwal'])): ?>
				<p class="text-xs text-[#64748B] italic py-1">
					Tidak ada jam mengajar.
				</p>
			<?php else: ?>
				<div class="divide-y divide-[#E2E8F0]">
					<?php foreach ($hari_data['jadwal'] as $item): ?>
						<div class="py-2.5 flex items-center justify-between gap-3 first:pt-0 last:pb-0">
							<div class="min-w-0 flex-1">
								<div class="flex items-center gap-2">
									<span class="inline-block px-2 py-0.5 rounded bg-gray-100 text-[#0F172A] font-bold text-[10px] border border-gray-200 whitespace-nowrap">
										<?php echo html_escape($item->jam_label); ?>
									</span>
									<span class="text-xs font-bold text-[#0F172A] truncate">
										Kelas <?php echo html_escape($item->kelas_nama); ?>
									</span>
								</div>
								<p class="text-xs text-[#475569] mt-0.5 truncate">
									<?php echo html_escape($item->mapel_nama); ?>
								</p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

		</div>
	<?php endforeach; ?>
</div>

