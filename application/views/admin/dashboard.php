<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Dashboard Admin
 * Sesuai Bagian 12 ATURAN_INDUK.md & Tahap 14:
 * - Judul Dashboard + keterangan semester aktif
 * - Ringkasan hari ini: sudah absen, belum absen, terlambat, jurnal terisi, jurnal kosong + daftar singkat belum absen
 * - Kartu angka padat data pokok
 * - Tanpa kartu sambutan besar, tanpa tabel riwayat aktivitas, tanpa tautan duplikat menu.
 */

$daftar_belum_all   = ! empty($kehadiran_hari_ini['daftar_belum_absen']) ? $kehadiran_hari_ini['daftar_belum_absen'] : array();
$maks_tampil        = 12;
$daftar_belum_short = array_slice($daftar_belum_all, 0, $maks_tampil);
$sisa_belum         = max(0, count($daftar_belum_all) - count($daftar_belum_short));
?>

<?php if ( ! empty($success_msg)): ?>
	<?php echo ui_alert(html_escape($success_msg), 'success'); ?>
<?php endif; ?>

<!-- Header Mobile -->
<div class="lg:hidden flex items-center justify-between gap-3 pb-4 mb-5 border-b border-[#E2E8F0]">
	<h2 class="text-lg font-bold text-[#0F172A]">Dashboard</h2>
	<span class="text-xs text-[#0C4A6E] bg-[#E0F2FE] border border-[#BAE6FD] px-2.5 py-1 rounded-lg font-semibold">
		<?php echo html_escape($semester_aktif); ?>
	</span>
</div>

<!-- Keterangan Hari Ini -->
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
	<h3 class="text-sm font-bold text-[#0F172A]">Ringkasan Hari Ini &bull; <?php echo html_escape(tanggal_indonesia($today, TRUE)); ?></h3>
	<?php if ( ! $is_hari_kerja): ?>
		<?php echo ui_badge(! empty($cek_hari['is_libur']) ? 'libur' : 'non_kerja', $cek_hari['keterangan']); ?>
	<?php endif; ?>
</div>

<!-- 6 Kartu Ringkasan Hari Ini -->
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-4 mb-6">
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Sudah Absen</span>
		<p class="text-3xl font-bold text-[#006CA8]"><?php echo (int)$kehadiran_hari_ini['sudah_absen']; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Belum Absen</span>
		<p class="text-3xl font-bold <?php echo ((int)$kehadiran_hari_ini['belum_absen'] > 0) ? 'text-red-700' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$kehadiran_hari_ini['belum_absen']; ?>
		</p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Terlambat</span>
		<p class="text-3xl font-bold <?php echo ((int)$kehadiran_hari_ini['terlambat'] > 0) ? 'text-amber-700' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$kehadiran_hari_ini['terlambat']; ?>
		</p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Siswa Hadir</span>
		<p class="text-3xl font-bold text-sky-700"><?php echo (int)$siswa_hadir_hari_ini; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Jurnal Terisi</span>
		<p class="text-3xl font-bold text-emerald-700"><?php echo (int)$jurnal_hari_ini['jurnal_terisi']; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block mb-2">Jurnal Kosong</span>
		<p class="text-3xl font-bold <?php echo ((int)$jurnal_hari_ini['jurnal_kosong'] > 0) ? 'text-red-700' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$jurnal_hari_ini['jurnal_kosong']; ?>
		</p>
	</div>
</div>

<!-- Daftar Singkat Guru & Kepala Sekolah yang Belum Absen Hari Ini -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card mb-6">
	<div class="flex items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0] mb-4">
		<h3 class="text-sm font-bold text-[#0F172A]">Daftar Belum Absen Hari Ini</h3>
		<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?php echo ((int)$kehadiran_hari_ini['belum_absen'] > 0) ? 'bg-[#FEE2E2] text-[#7F1D1D] border-[#FECACA]' : 'bg-[#E0F2FE] text-[#0C4A6E] border-[#BAE6FD]'; ?>">
			<?php echo (int)$kehadiran_hari_ini['belum_absen']; ?> orang
		</span>
	</div>

	<?php if ( ! $is_hari_kerja): ?>
		<p class="text-sm text-[#475569]">
			Hari ini berstatus <?php echo html_escape($cek_hari['keterangan']); ?>, sehingga tidak ada daftar kewajiban absensi.
		</p>
	<?php elseif (empty($daftar_belum_short)): ?>
		<p class="text-sm text-emerald-700 font-medium">
			Semua guru dan kepala sekolah aktif sudah mencatat kehadiran hari ini.
		</p>
	<?php else: ?>
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
			<?php foreach ($daftar_belum_short as $g): ?>
				<div class="flex items-center gap-3 p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] min-w-0">
					<?php echo ui_avatar($g->foto, $g->nama, 32); ?>
					<div class="min-w-0 flex-1">
						<p class="text-sm font-semibold text-[#0F172A] truncate"><?php echo html_escape($g->nama); ?></p>
						<span class="text-xs text-[#475569] block truncate">
							<?php echo ($g->jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
						</span>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ($sisa_belum > 0): ?>
			<p class="text-xs text-[#475569] mt-3">
				Dan <?php echo (int)$sisa_belum; ?> guru atau pegawai lainnya belum absen.
			</p>
		<?php endif; ?>
	<?php endif; ?>
</div>

<!-- Kartu Angka Padat Data Pokok -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between mb-2">
			<span class="text-xs font-semibold text-[#475569]">Guru &amp; Pegawai</span>
			<div class="w-8 h-8 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center">
				<?php echo ui_icon('users', 'w-4 h-4'); ?>
			</div>
		</div>
		<p class="text-3xl font-bold text-[#0F172A]"><?php echo (int)$total_guru; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between mb-2">
			<span class="text-xs font-semibold text-[#475569]">Siswa Aktif</span>
			<div class="w-8 h-8 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center">
				<?php echo ui_icon('user', 'w-4 h-4'); ?>
			</div>
		</div>
		<p class="text-3xl font-bold text-[#0F172A]"><?php echo (int)$total_siswa; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between mb-2">
			<span class="text-xs font-semibold text-[#475569]">Rombongan Belajar</span>
			<div class="w-8 h-8 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center">
				<?php echo ui_icon('book', 'w-4 h-4'); ?>
			</div>
		</div>
		<p class="text-3xl font-bold text-[#0F172A]"><?php echo (int)$total_kelas; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between mb-2">
			<span class="text-xs font-semibold text-[#475569]">Pengguna Aktif</span>
			<div class="w-8 h-8 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center">
				<?php echo ui_icon('check', 'w-4 h-4'); ?>
			</div>
		</div>
		<p class="text-3xl font-bold text-[#0F172A]"><?php echo (int)$total_user; ?></p>
	</div>
</div>
<!-- Terminal OK -->