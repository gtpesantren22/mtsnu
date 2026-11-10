<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Riwayat Kehadiran & Jurnal KBM Pribadi
 * Dimuat di dalam layouts/guru.php
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Judul Halaman di Area Konten (Sesuai Bagian 12 Aturan Induk) -->
<div class="pt-1">
	<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Riwayat Presensi</h2>
	<p class="text-xs text-[#475569] mt-0.5">Catatan presensi pribadi dan jurnal KBM</p>
</div>

<!-- ==============================================================
     NAVIGASI TAB: KEHADIRAN & JURNAL KBM
     ============================================================== -->
<?php if ($user_role === 'guru'): ?>
	<div class="flex items-center gap-2 p-1 bg-white border border-[#E2E8F0] rounded-2xl shadow-xs select-none">
		<a href="<?php echo site_url('guru/riwayat?tab=kehadiran&bulan=' . $bulan . '&tahun=' . $tahun); ?>"
		   class="flex-1 py-2 px-3 rounded-xl text-center text-xs font-bold transition flex items-center justify-center gap-1.5 <?php echo ($tab === 'kehadiran') ? 'bg-[#006CA8] text-white shadow-xs' : 'text-[#475569] hover:text-[#0F172A] hover:bg-[#F8FAFC]'; ?>">
			<?php echo ui_icon('history', 'w-4 h-4'); ?>
			<span>Kehadiran</span>
		</a>
		<a href="<?php echo site_url('guru/riwayat?tab=jurnal&bulan=' . $bulan . '&tahun=' . $tahun); ?>"
		   class="flex-1 py-2 px-3 rounded-xl text-center text-xs font-bold transition flex items-center justify-center gap-1.5 <?php echo ($tab === 'jurnal') ? 'bg-[#006CA8] text-white shadow-xs' : 'text-[#475569] hover:text-[#0F172A] hover:bg-[#F8FAFC]'; ?>">
			<?php echo ui_icon('book', 'w-4 h-4'); ?>
			<span>Jurnal KBM</span>
		</a>
	</div>
<?php endif; ?>


<!-- ==============================================================
     PILIHAN BULAN & TAHUN (Sederhana Tanpa Pencarian Tambahan)
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
	<form method="get" action="<?php echo site_url('guru/riwayat'); ?>" class="flex items-center gap-2.5">
		<input type="hidden" name="tab" value="<?php echo html_escape($tab); ?>">
		
		<div class="flex-1">
			<label for="select-bulan" class="sr-only">Bulan</label>
			<select id="select-bulan"
					name="bulan"
					onchange="this.form.submit()"
					class="w-full h-11 px-3 bg-[#F8FAFC] border border-[#64748B] rounded-xl text-xs sm:text-sm font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				<?php for ($m = 1; $m <= 12; $m++): ?>
					<option value="<?php echo $m; ?>" <?php echo ($m === $bulan) ? 'selected' : ''; ?>>
						<?php echo nama_bulan($m); ?>
					</option>
				<?php endfor; ?>
			</select>
		</div>

		<div class="w-28">
			<label for="select-tahun" class="sr-only">Tahun</label>
			<select id="select-tahun"
					name="tahun"
					onchange="this.form.submit()"
					class="w-full h-11 px-3 bg-[#F8FAFC] border border-[#64748B] rounded-xl text-xs sm:text-sm font-semibold text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				<?php 
					$cur_y = (int)date('Y');
					for ($y = $cur_y - 2; $y <= $cur_y + 1; $y++): 
				?>
					<option value="<?php echo $y; ?>" <?php echo ($y === $tahun) ? 'selected' : ''; ?>>
						<?php echo $y; ?>
					</option>
				<?php endfor; ?>
			</select>
		</div>
	</form>
</div>


<!-- ==============================================================
     KONTEN TAB 1: RIWAYAT KEHADIRAN PRIBADI
     ============================================================== -->
<?php if ($tab === 'kehadiran'): ?>

	<!-- Kartu Ringkasan Statistik Kehadiran Bulan Ini -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between mb-3">
			<h4 class="text-xs font-bold text-[#475569] uppercase tracking-wide">
				Rekap Kehadiran
			</h4>
			<span class="text-xs font-bold text-[#006CA8]">
				<?php echo (int)$rekap['total']; ?> Hari Tercatat
			</span>
		</div>

		<div class="grid grid-cols-3 gap-2 text-center select-none">
			<div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200">
				<span class="text-[10px] text-emerald-800 font-semibold block">Tepat Waktu</span>
				<span class="text-lg font-bold text-emerald-700 leading-tight"><?php echo (int)$rekap['hadir']; ?></span>
			</div>
			<div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200">
				<span class="text-[10px] text-amber-800 font-semibold block">Terlambat</span>
				<span class="text-lg font-bold text-amber-700 leading-tight"><?php echo (int)$rekap['terlambat']; ?></span>
			</div>
			<div class="p-2.5 rounded-xl bg-[#F1F5F9] border border-[#E2E8F0]">
				<span class="text-[10px] text-[#475569] font-semibold block">Izin/Sakit</span>
				<span class="text-lg font-bold text-[#0F172A] leading-tight">
					<?php echo (int)($rekap['izin'] + $rekap['sakit'] + $rekap['dinas']); ?>
				</span>
			</div>
		</div>
	</div>

	<!-- Daftar Riwayat Harian Kehadiran -->
	<div class="space-y-2.5">
		<?php if (empty($riwayat_list)): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 text-center shadow-card">
				<div class="w-10 h-10 rounded-full bg-gray-100 text-[#475569] flex items-center justify-center mx-auto mb-2">
					<?php echo ui_icon('calendar', 'w-5 h-5'); ?>
				</div>
				<p class="text-xs font-semibold text-[#0F172A]">Belum Ada Catatan Kehadiran</p>
				<p class="text-[11px] text-[#475569] mt-0.5">Catatan presensi Anda pada <?php echo html_escape($periode_label); ?> akan tampil di sini.</p>
			</div>
		<?php else: ?>
			<?php foreach ($riwayat_list as $row): ?>
				<div class="bg-white border border-[#E2E8F0] rounded-2xl p-3.5 shadow-card flex items-start justify-between gap-3">
					<div class="min-w-0 flex-1">
						<span class="text-xs font-bold text-[#0F172A] block leading-tight">
							<?php echo tanggal_indonesia($row->tanggal, TRUE); ?>
						</span>
						
						<div class="text-[11px] text-[#475569] mt-1 space-y-0.5">
							<?php if (!empty($row->jam_datang) || !empty($row->jam_pulang)): ?>
								<p>
									Datang: <strong class="text-[#0F172A]"><?php echo $row->jam_datang ? date('H:i', strtotime($row->jam_datang)) . ' WIB' : '--:--'; ?></strong>
									&bull; 
									Pulang: <strong class="text-[#0F172A]"><?php echo $row->jam_pulang ? date('H:i', strtotime($row->jam_pulang)) . ' WIB' : '--:--'; ?></strong>
								</p>
							<?php endif; ?>

							<?php if (!empty($row->keterangan)): ?>
								<p class="text-[10px] text-[#64748B] italic">
									<?php echo html_escape($row->keterangan); ?>
								</p>
							<?php endif; ?>
						</div>
					</div>

					<div class="flex-shrink-0">
						<?php
							$b_type = 'menunggu';
							if ($row->status === 'hadir') {
								$b_type = 'hadir';
							} elseif ($row->status === 'terlambat' || in_array($row->status, array('izin', 'sakit', 'dinas'))) {
								$b_type = 'terlambat';
							}
							echo ui_badge($b_type, ucfirst($row->status));
						?>
					</div>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>


<!-- ==============================================================
     KONTEN TAB 2: RIWAYAT JURNAL KBM MILIK SENDIRI
     Sesuai Spesifikasi Tahap: Daftar Jurnal dengan Ringkasan H, S, I, A
     ============================================================== -->
<?php else: ?>

	<div class="space-y-2.5">
		<?php if (empty($jurnal_list)): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 text-center shadow-card">
				<div class="w-10 h-10 rounded-full bg-gray-100 text-[#475569] flex items-center justify-center mx-auto mb-2">
					<?php echo ui_icon('book', 'w-5 h-5'); ?>
				</div>
				<p class="text-xs font-semibold text-[#0F172A]">Belum Ada Jurnal KBM</p>
				<p class="text-[11px] text-[#475569] mt-0.5">Jurnal pembelajaran Anda pada <?php echo html_escape($periode_label); ?> akan tampil di sini.</p>
			</div>
		<?php else: ?>
			<?php foreach ($jurnal_list as $jnl): ?>
				<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card space-y-2.5">
					
					<!-- Baris Atas: Tanggal & Rentang Jam Sesi -->
					<div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E2E8F0]">
						<div class="flex items-center gap-1.5">
							<span class="px-2 py-0.5 rounded-md bg-[#006CA8] text-white font-bold text-[10px] whitespace-nowrap">
								<?php echo html_escape($jnl->jam_label); ?>
							</span>
							<span class="text-xs font-bold text-[#0F172A]">
								Kelas <?php echo html_escape($jnl->kelas_nama); ?>
							</span>
							<?php if (!empty($jnl->guru_asli_id)): ?>
								<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
									Pengganti
								</span>
							<?php endif; ?>
						</div>
						<span class="text-[11px] text-[#475569] font-medium">
							<?php echo tanggal_indonesia($jnl->tanggal, FALSE); ?>
						</span>
					</div>

					<!-- Mata Pelajaran -->
					<div>
						<h5 class="text-xs font-bold text-[#0F172A] leading-tight">
							<?php echo html_escape($jnl->mapel_nama); ?>
						</h5>
					</div>

					<!-- Ringkasan Kehadiran Siswa H, S, I, A -->
					<div class="flex items-center gap-1.5 text-[11px] font-bold select-none pt-0.5">
						<span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200" title="Hadir">
							H: <?php echo (int)$jnl->total_h; ?>
						</span>
						<span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200" title="Sakit">
							S: <?php echo (int)$jnl->total_s; ?>
						</span>
						<span class="px-2 py-0.5 rounded-md bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]" title="Izin">
							I: <?php echo (int)$jnl->total_i; ?>
						</span>
						<span class="px-2 py-0.5 rounded-md bg-red-50 text-red-700 border border-red-200" title="Alpa">
							A: <?php echo (int)$jnl->total_a; ?>
						</span>
					</div>

					<!-- Cuplikan Materi Pembelajaran -->
					<div class="pt-1 text-xs text-[#475569] leading-relaxed line-clamp-2">
						<strong class="text-[#0F172A]">Materi:</strong> <?php echo html_escape($jnl->materi); ?>
					</div>

					<!-- Tombol Aksi: Lihat Detail -->
					<div class="pt-1 flex items-center justify-between">
						<?php if (!empty($jnl->guru_asli_nama)): ?>
							<span class="text-[10px] text-amber-700 italic">
								Pengganti <?php echo html_escape($jnl->guru_asli_nama); ?>
							</span>
						<?php else: ?>
							<span></span>
						<?php endif; ?>

						<a href="<?php echo site_url('guru/jurnal/lihat/' . $jnl->id); ?>"
						   class="inline-flex items-center text-xs font-bold text-[#006CA8] hover:text-[#00598A] transition py-1 px-2 rounded-lg hover:bg-[#E0F2FE]">
							<span>Lihat Detail</span>
							<?php echo ui_icon('chevron-right', 'w-3.5 h-3.5 ml-0.5'); ?>
						</a>
					</div>

				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

<?php endif; ?>
