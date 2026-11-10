<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Contoh Konten Halaman Guru & Kepala Sekolah
 * Dimuat di dalam layouts/guru.php
 */
?>

<!-- Bar Pindah Layout Galeri -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-3 shadow-card flex items-center justify-between text-xs">
	<span class="font-bold text-[#006CA8]">Pratinjau Layout: <?php echo ($user_role === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?></span>
	<a href="<?php echo site_url('galeri?layout=admin'); ?>" class="text-[#006CA8] hover:underline font-semibold flex items-center gap-1">
		<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?> Kembali ke Admin
	</a>
</div>

<!-- Kartu 1: Status Kehadiran Hari Ini -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
	<div class="flex items-center justify-between mb-3">
		<h3 class="text-sm font-bold text-[#0F172A]">Presensi Kehadiran Hari Ini</h3>
		<?php echo ui_badge('hadir', 'Hadir Tepat Waktu'); ?>
	</div>

	<div class="grid grid-cols-2 gap-3 mb-4">
		<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center">
			<span class="text-[11px] text-[#475569] font-medium block">Jam Datang</span>
			<span class="text-base font-bold text-[#006CA8]">06:45 WIB</span>
		</div>
		<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-center">
			<span class="text-[11px] text-[#475569] font-medium block">Jam Pulang</span>
			<span class="text-base font-bold text-[#475569]">-- : --</span>
		</div>
	</div>

	<!-- Tombol Absen Pulang (Tinggi minimal 48px di HP) -->
	<?php echo ui_button('Pindai QR Absen Pulang', 'primary', array('class' => 'w-full'), 'qr'); ?>
</div>

<!-- Kartu 2: Jadwal Pelajaran Hari Ini -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
	<div class="flex items-center justify-between mb-3">
		<h3 class="text-sm font-bold text-[#0F172A]">Jadwal KBM Hari Ini</h3>
		<span class="text-xs text-[#475569] font-medium">Senin</span>
	</div>

	<div class="space-y-3">
		<!-- Jam 1 -->
		<div class="p-3.5 rounded-xl border border-[#E2E8F0] hover:border-[#006CA8] transition flex items-center justify-between gap-3">
			<div class="min-w-0">
				<div class="flex items-center gap-2 mb-1">
					<span class="text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] px-2 py-0.5 rounded-md">Jam 1 - 2</span>
					<span class="text-xs font-semibold text-[#0F172A]">Kelas 7A</span>
				</div>
				<p class="text-sm font-bold text-[#006CA8] truncate">Matematika</p>
				<p class="text-xs text-[#475569]">07:00 - 08:20 WIB</p>
			</div>
			<div class="flex-shrink-0">
				<?php echo ui_button('Isi Jurnal', 'outline', array('class' => '!h-9 !px-3 !text-xs'), 'edit'); ?>
			</div>
		</div>

		<!-- Jam 2 -->
		<div class="p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-3 opacity-90">
			<div class="min-w-0">
				<div class="flex items-center gap-2 mb-1">
					<span class="text-xs font-bold bg-gray-200 text-gray-700 px-2 py-0.5 rounded-md">Jam 3 - 4</span>
					<span class="text-xs font-semibold text-[#0F172A]">Kelas 8A</span>
				</div>
				<p class="text-sm font-bold text-[#0F172A] truncate">Matematika</p>
				<p class="text-xs text-[#475569]">08:35 - 09:55 WIB</p>
			</div>
			<div class="flex-shrink-0">
				<?php echo ui_badge('menunggu', 'Belum Waktunya'); ?>
			</div>
		</div>
	</div>
</div>

<!-- Kartu 3: Catatan Jurnal Ringkas -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
	<h3 class="text-sm font-bold text-[#0F172A] mb-2">Riwayat Jurnal Terakhir</h3>
	<p class="text-xs text-[#475569] leading-relaxed mb-3">Jurnal kelas 7A materi Operasi Aljabar berhasil disimpan pada 08:15 WIB.</p>
	<a href="<?php echo site_url('guru/riwayat'); ?>" class="text-xs text-[#006CA8] font-semibold hover:underline flex items-center gap-1">
		Lihat riwayat lengkap <?php echo ui_icon('chevron-right', 'w-3.5 h-3.5'); ?>
	</a>
</div>

