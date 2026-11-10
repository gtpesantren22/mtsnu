<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Beranda Guru & Kepala Sekolah
 * Dimuat di dalam layouts/guru.php
 * Sesuai Bagian 4, 6, 8, 11, dan 12 ATURAN_INDUK.md:
 * - Sapaan pengguna di atas latar halaman (bukan di dalam blok biru).
 * - Kartu Absensi hari ini ringkas: judul, satu pil status, jam datang & pulang berdampingan 1 baris, tombol absen.
 * - Tombol nonaktif: latar #E2E8F0, teks & ikon #475569 (terbaca jelas).
 * - Jadwal KBM hari ini dengan progres pengisian jurnal (khusus guru).
 * - Kepala sekolah memakai top bar dan kartu absen yang sama (tanpa bagian jadwal).
 */

$jam_server = (int)date('H');
if ($jam_server >= 5 && $jam_server < 11) {
	$salam = 'Selamat pagi';
} elseif ($jam_server >= 11 && $jam_server < 15) {
	$salam = 'Selamat siang';
} elseif ($jam_server >= 15 && $jam_server < 18) {
	$salam = 'Selamat sore';
} else {
	$salam = 'Selamat malam';
}
?>

<!-- ==============================================================
     HEADER IDENTITAS GURU / KEPALA SEKOLAH DENGAN AVATAR 48 PX
     Avatar 48 px di kiri nama pada sapaan (bulat / inisial #E0F2FE / #0C4A6E)
     ============================================================== -->
<div class="flex items-center gap-4 pt-1.5 pb-1">
	<!-- Avatar 48 px di Kiri Nama pada Sapaan -->
	<?php echo ui_avatar($user_photo, $user_name, 48); ?>

	<!-- Teks Sapaan, Peran, Nama, dan Tanggal -->
	<div class="min-w-0 flex-1">
		<div class="flex items-center gap-2">
			<p class="text-xs text-[#475569] font-medium leading-none"><?php echo $salam; ?>,</p>
			<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#F1F5F9] text-[#475569] border border-[#E2E8F0] leading-none">
				<?php echo ($user_role === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
			</span>
		</div>
		<h2 class="text-[20px] sm:text-[22px] font-bold text-[#0F172A] truncate leading-tight mt-1.5"><?php echo html_escape($user_name); ?></h2>
		<p class="text-xs sm:text-sm text-[#475569] mt-1"><?php echo function_exists('tanggal_indonesia') ? tanggal_indonesia(date('Y-m-d'), TRUE) : date('d F Y'); ?></p>
	</div>
</div>

<!-- Pesan Flash Notifikasi -->
<?php if ( ! empty($success_msg)): ?>
	<?php echo ui_alert(html_escape($success_msg), 'success'); ?>
<?php endif; ?>
<?php if ( ! empty($error_msg)): ?>
	<?php echo ui_alert(html_escape($error_msg), 'danger'); ?>
<?php endif; ?>

<!-- ==============================================================
     KARTU 1: PRESENSI / ABSENSI HARI INI RINGKAS & ELEGAN
     Sesuai Bagian 12: Judul + 1 Pil Status, 1 Baris Jam, 2 Tombol
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
	<!-- Header Kartu: Judul dan 1 Pil Status -->
	<div class="flex items-center justify-between">
		<div class="flex items-center gap-2.5">
			<div class="w-8 h-8 rounded-xl bg-[#E0F2FE] text-[#006CA8] flex items-center justify-center flex-shrink-0 shadow-2xs">
				<?php echo ui_icon('history', 'w-4 h-4 text-[#006CA8]'); ?>
			</div>
			<div>
				<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Absensi hari ini</h3>
				<span class="text-[11px] text-[#475569] block mt-0.5">Presensi harian</span>
			</div>
		</div>
		<div>
			<?php
				$badge_class = 'bg-gray-100 text-[#475569] border-gray-200';
				if ($status_kehadiran === 'selesai') {
					$badge_class = 'bg-emerald-50 text-emerald-700 border-emerald-200';
				} elseif ($status_kehadiran === 'sudah_datang') {
					$badge_class = 'bg-[#E0F2FE] text-[#006CA8] border-[#BAE6FD]';
				} elseif ($status_kehadiran === 'dinas') {
					$badge_class = 'bg-[#E0F2FE] text-[#0C4A6E] border-[#BAE6FD]';
				} elseif ($status_kehadiran === 'libur' || in_array($status_kehadiran, array('izin', 'sakit'), TRUE)) {
					$badge_class = 'bg-[#FEF3C7] text-[#78350F] border-[#FDE68A]';
				}
			?>
			<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap <?php echo $badge_class; ?>">
				<?php echo html_escape($status_label); ?>
			</span>
		</div>
	</div>

	<!-- Baris Waktu Jam Datang & Jam Pulang Berdampingan dalam Satu Baris -->
	<div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl p-3.5 mt-4 mb-4 flex items-center justify-between text-xs sm:text-sm select-none">
		<div class="flex items-center gap-3 min-w-0">
			<div class="w-8 h-8 rounded-lg bg-white border border-[#E2E8F0] flex items-center justify-center text-[#006CA8] shadow-2xs flex-shrink-0">
				<?php echo ui_icon('history', 'w-4 h-4'); ?>
			</div>
			<div class="min-w-0">
				<span class="text-[11px] text-[#475569] block leading-none font-medium">Jam Datang</span>
				<span class="font-bold <?php echo ($absensi_today && !empty($absensi_today->jam_datang)) ? 'text-[#006CA8]' : 'text-[#64748B]'; ?> text-sm mt-1 block truncate">
					<?php echo ($absensi_today && !empty($absensi_today->jam_datang)) ? date('H:i', strtotime($absensi_today->jam_datang)) . ' WIB' : '-- : --'; ?>
				</span>
			</div>
		</div>

		<div class="h-9 w-px bg-[#E2E8F0] mx-2.5 sm:mx-3"></div>

		<div class="flex items-center gap-3 min-w-0 text-right justify-end">
			<div class="min-w-0">
				<span class="text-[11px] text-[#475569] block leading-none font-medium">Jam Pulang</span>
				<span class="font-bold <?php echo ($absensi_today && !empty($absensi_today->jam_pulang)) ? 'text-emerald-700' : 'text-[#64748B]'; ?> text-sm mt-1 block truncate">
					<?php echo ($absensi_today && !empty($absensi_today->jam_pulang)) ? date('H:i', strtotime($absensi_today->jam_pulang)) . ' WIB' : '-- : --'; ?>
				</span>
			</div>
			<div class="w-8 h-8 rounded-lg bg-white border border-[#E2E8F0] flex items-center justify-center text-emerald-600 shadow-2xs flex-shrink-0">
				<?php echo ui_icon('check', 'w-4 h-4'); ?>
			</div>
		</div>
	</div>

	<!-- Keterangan Tambahan Hanya Satu Baris Kecil Jika Perlu (Misalnya Nama Hari Libur, Keterangan Izin, atau Koreksi Admin) -->
	<?php if (!empty($status_keterangan) && ($status_kehadiran === 'libur' || !in_array($status_kehadiran, array('belum_absen', 'sudah_datang', 'selesai')) || ($absensi_today && $absensi_today->sumber === 'admin'))): ?>
		<p class="text-xs text-[#475569] mb-4 leading-relaxed">
			<?php echo html_escape($status_keterangan); ?>
		</p>
	<?php endif; ?>

	<!-- Dua Tombol: Absen Masuk dan Absen Pulang (Tombol Nonaktif: Latar #E2E8F0, Teks & Ikon #475569) -->
	<div class="grid grid-cols-2 gap-3">
		<!-- Tombol 1: Absen Masuk -->
		<?php if ($can_absen_masuk): ?>
			<button type="button"
					onclick="handleTombolAbsen('datang')"
					class="w-full h-12 inline-flex items-center justify-center font-bold text-xs sm:text-sm rounded-xl transition duration-150 bg-[#006CA8] hover:bg-[#00598A] text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				<?php echo ui_icon('qr', 'w-4 h-4 mr-1.5 text-white'); ?>
				<span>Absen Masuk</span>
			</button>
		<?php else: ?>
			<button type="button"
					disabled
					class="w-full h-12 inline-flex items-center justify-center font-semibold text-xs sm:text-sm rounded-xl bg-[#E2E8F0] text-[#475569] border border-[#CBD5E1] cursor-not-allowed select-none">
				<?php echo ($absensi_today && !empty($absensi_today->jam_datang)) ? ui_icon('check', 'w-4 h-4 mr-1.5 text-[#475569]') : ui_icon('qr', 'w-4 h-4 mr-1.5 text-[#475569]'); ?>
				<span><?php echo ($absensi_today && !empty($absensi_today->jam_datang)) ? 'Sudah Masuk' : 'Absen Masuk'; ?></span>
			</button>
		<?php endif; ?>

		<!-- Tombol 2: Absen Pulang -->
		<?php if ($can_absen_pulang): ?>
			<button type="button"
					onclick="handleTombolAbsen('pulang')"
					class="w-full h-12 inline-flex items-center justify-center font-bold text-xs sm:text-sm rounded-xl transition duration-150 bg-[#006CA8] hover:bg-[#00598A] text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				<?php echo ui_icon('qr', 'w-4 h-4 mr-1.5 text-white'); ?>
				<span>Absen Pulang</span>
			</button>
		<?php else: ?>
			<button type="button"
					disabled
					class="w-full h-12 inline-flex items-center justify-center font-semibold text-xs sm:text-sm rounded-xl bg-[#E2E8F0] text-[#475569] border border-[#CBD5E1] cursor-not-allowed select-none">
				<?php echo ($absensi_today && !empty($absensi_today->jam_pulang)) ? ui_icon('check', 'w-4 h-4 mr-1.5 text-[#475569]') : ui_icon('qr', 'w-4 h-4 mr-1.5 text-[#475569]'); ?>
				<span><?php echo ($absensi_today && !empty($absensi_today->jam_pulang)) ? 'Sudah Pulang' : 'Absen Pulang'; ?></span>
			</button>
		<?php endif; ?>
	</div>
</div>


<!-- ==============================================================
     KARTU 2: JADWAL KBM HARI INI (KHUSUS GURU)
     Aturan Bisnis #5 & #15: Hari libur jadwal tidak tampil, Kepsek tidak punya jadwal
     ============================================================== -->
<?php if ($user_role === 'guru'): ?>
	<?php if ($is_hari_kerja): ?>
		<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
			<!-- Header Kartu Jadwal & Progres Jurnal -->
			<div class="flex items-center justify-between mb-4 pb-4 border-b border-[#E2E8F0]">
				<div>
					<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Jadwal KBM Hari Ini</h3>
					<p class="text-[11px] text-[#475569] mt-1"><?php echo tanggal_indonesia($today, TRUE); ?></p>
				</div>
				<div>
					<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
						<?php echo html_escape($progres_jurnal['label']); ?>
					</span>
				</div>
			</div>

			<?php if (empty($jadwal_today)): ?>
				<!-- Keadaan Kosong: Tidak Ada Jadwal Mengajar Hari Ini -->
				<div class="py-6 text-center">
					<div class="w-10 h-10 rounded-full bg-gray-100 text-[#475569] flex items-center justify-center mx-auto mb-2.5">
						<?php echo ui_icon('calendar', 'w-5 h-5'); ?>
					</div>
					<p class="text-xs font-semibold text-[#0F172A]">Tidak Ada Jadwal Mengajar Hari Ini</p>
					<p class="text-[11px] text-[#475569] mt-1.5 max-w-xs mx-auto">
						Semua guru tetap wajib melakukan presensi kehadiran harian.
					</p>
				</div>
			<?php else: ?>
				<!-- Daftar Sesi Pelajaran Hari Ini -->
				<div class="space-y-3">
					<?php foreach ($jadwal_today as $jdw): ?>
						<div class="p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-3">
							<!-- Info Rentang Jam, Kelas, dan Mapel -->
							<div class="min-w-0 flex-1">
								<div class="flex items-center gap-2 flex-wrap">
									<span class="inline-block px-2 py-0.5 rounded-md bg-[#006CA8] text-white font-bold text-[10px] whitespace-nowrap">
										<?php echo html_escape($jdw->jam_label); ?>
									</span>
									<span class="text-xs font-bold text-[#0F172A] truncate">
										Kelas <?php echo html_escape($jdw->kelas_nama); ?>
									</span>
									<?php if ( ! empty($jdw->is_pengganti)): ?>
										<span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
											Pengganti
										</span>
									<?php endif; ?>
								</div>
								<p class="text-xs text-[#475569] font-medium mt-1.5 truncate">
									<?php echo html_escape($jdw->mapel_nama); ?>
									<?php if ( ! empty($jdw->is_pengganti) && ! empty($jdw->guru_asli_nama)): ?>
										<span class="text-[10px] text-[#78350F] font-normal block mt-1">
											(Menggantikan: <?php echo html_escape($jdw->guru_asli_nama); ?>)
										</span>
									<?php endif; ?>
								</p>
							</div>

							<!-- Aksi / Status Pengisian Jurnal per Sesi -->
							<div class="flex-shrink-0">
								<?php if ($jdw->status_sesi === 'terisi'): ?>
									<!-- Semua jam dalam sesi sudah terisi (bisa diubah sampai 23:59 hari ini) -->
									<div class="flex items-center gap-1.5">
										<span class="inline-flex items-center px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
											<?php echo ui_icon('check', 'w-3.5 h-3.5 mr-1 text-emerald-600'); ?>
											<span>Terisi</span>
										</span>
										<?php if ($has_absen_datang): ?>
											<a href="<?php echo site_url('guru/jurnal/isi/' . (int)$jdw->id); ?>"
											   class="p-1 rounded-lg text-[#006CA8] hover:bg-[#E0F2FE] transition"
											   title="Ubah Jurnal">
												<?php echo ui_icon('edit', 'w-4 h-4'); ?>
											</a>
										<?php endif; ?>
									</div>
								<?php elseif ($jdw->status_sesi === 'sebagian'): ?>
									<!-- Sebagian jam terisi (misal karena koreksi admin): klik untuk melengkapi -->
									<?php if ($has_absen_datang): ?>
										<a href="<?php echo site_url('guru/jurnal/isi/' . (int)$jdw->id); ?>"
										   title="Sebagian jam terisi (<?php echo (int)$jdw->jumlah_terisi; ?> dari <?php echo (int)$jdw->jumlah_jam; ?> jam)"
										   class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A] hover:bg-[#FFFBEB] text-xs font-bold shadow-2xs transition">
											<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1 text-[#78350F]'); ?>
											<span>Sebagian</span>
										</a>
									<?php else: ?>
										<button type="button"
												disabled
												title="Jurnal terkunci sebelum absen datang"
												class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-[#E2E8F0] text-[#475569] border border-[#CBD5E1] text-xs font-semibold cursor-not-allowed">
											<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1 text-[#475569]'); ?>
											<span>Sebagian</span>
										</button>
									<?php endif; ?>
								<?php else: ?>
									<!-- Belum Diisi: Periksa apakah sudah absen datang -->
									<?php if ($has_absen_datang): ?>
										<a href="<?php echo site_url('guru/jurnal/isi/' . (int)$jdw->id); ?>"
										   class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-[#64748B] hover:border-[#006CA8] text-[#006CA8] hover:bg-[#E0F2FE] text-xs font-semibold shadow-2xs transition">
											<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?>
											<span>Isi Jurnal</span>
										</a>
									<?php else: ?>
										<button type="button"
												disabled
												title="Jurnal terkunci sebelum absen datang"
												class="inline-flex items-center px-2.5 py-1.5 rounded-xl bg-[#E2E8F0] text-[#475569] border border-[#CBD5E1] text-xs font-semibold cursor-not-allowed">
											<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1 text-[#475569]'); ?>
											<span>Isi Jurnal</span>
										</button>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( ! $has_absen_datang): ?>
					<p class="text-[11px] text-[#78350F] bg-[#FEF3C7] border border-[#FDE68A] rounded-xl p-3 mt-4 leading-relaxed flex items-center gap-2">
						<?php echo ui_icon('alert-circle', 'w-4 h-4 flex-shrink-0 text-[#78350F]'); ?>
						<span>Pengisian jurnal KBM terkunci dan akan aktif otomatis setelah Anda melakukan absen datang.</span>
					</p>
				<?php endif; ?>

			<?php endif; ?>
		</div>
	<?php endif; ?>
<?php else: ?>
	<!-- Ringkasan Hari Ini Khusus Kepala Sekolah (Sama dengan Dashboard Admin) -->
	<?php
		$kp_sudah        = isset($kepsek_kehadiran_hari['sudah_absen']) ? (int)$kepsek_kehadiran_hari['sudah_absen'] : 0;
		$kp_belum        = isset($kepsek_kehadiran_hari['belum_absen']) ? (int)$kepsek_kehadiran_hari['belum_absen'] : 0;
		$kp_terlambat    = isset($kepsek_kehadiran_hari['terlambat']) ? (int)$kepsek_kehadiran_hari['terlambat'] : 0;
		$kp_belum_list   = isset($kepsek_kehadiran_hari['daftar_belum_absen']) ? $kepsek_kehadiran_hari['daftar_belum_absen'] : array();
		$kp_belum_short  = array_slice($kp_belum_list, 0, 10);
		$kp_sisa_belum   = max(0, count($kp_belum_list) - count($kp_belum_short));
		$kp_jurnal_isi   = isset($kepsek_jurnal_hari['jurnal_terisi']) ? (int)$kepsek_jurnal_hari['jurnal_terisi'] : 0;
		$kp_jurnal_ksg   = isset($kepsek_jurnal_hari['jurnal_kosong']) ? (int)$kepsek_jurnal_hari['jurnal_kosong'] : 0;
	?>
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card space-y-4">
		<div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
			<div>
				<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Ringkasan Hari Ini</h3>
				<span class="text-[11px] text-[#475569] block mt-1"><?php echo html_escape(tanggal_indonesia($today, TRUE)); ?></span>
			</div>
			<?php if ( ! $is_hari_kerja): ?>
				<?php echo ui_badge(! empty($cek_hari['is_libur']) ? 'libur' : 'non_kerja', $cek_hari['keterangan']); ?>
			<?php endif; ?>
		</div>

		<!-- Angka Kehadiran Guru -->
		<div class="grid grid-cols-3 gap-2">
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-medium text-[#475569] block">Sudah Absen</span>
				<strong class="text-lg font-bold text-[#006CA8] block mt-1"><?php echo $kp_sudah; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-medium text-[#475569] block">Belum Absen</span>
				<strong class="text-lg font-bold <?php echo ($kp_belum > 0) ? 'text-red-700' : 'text-[#0F172A]'; ?> block mt-1"><?php echo $kp_belum; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-medium text-[#475569] block">Terlambat</span>
				<strong class="text-lg font-bold <?php echo ($kp_terlambat > 0) ? 'text-amber-700' : 'text-[#0F172A]'; ?> block mt-1"><?php echo $kp_terlambat; ?></strong>
			</div>
		</div>

		<!-- Angka Jurnal KBM -->
		<div class="grid grid-cols-2 gap-2">
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-medium text-[#475569] block">Jurnal Terisi</span>
				<strong class="text-lg font-bold text-emerald-700 block mt-1"><?php echo $kp_jurnal_isi; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-medium text-[#475569] block">Jurnal Kosong</span>
				<strong class="text-lg font-bold <?php echo ($kp_jurnal_ksg > 0) ? 'text-red-700' : 'text-[#0F172A]'; ?> block mt-1"><?php echo $kp_jurnal_ksg; ?></strong>
			</div>
		</div>
	</div>

	<!-- Daftar Singkat Belum Absen Hari Ini -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0] mb-3">
			<h3 class="text-sm font-bold text-[#0F172A]">Belum Absen Hari Ini</h3>
			<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?php echo ($kp_belum > 0) ? 'bg-[#FEE2E2] text-[#7F1D1D] border-[#FECACA]' : 'bg-[#E0F2FE] text-[#0C4A6E] border-[#BAE6FD]'; ?>">
				<?php echo $kp_belum; ?> orang
			</span>
		</div>

		<?php if ( ! $is_hari_kerja): ?>
			<p class="text-xs text-[#475569] leading-relaxed">
				Hari ini berstatus <?php echo html_escape($cek_hari['keterangan']); ?>, sehingga tidak ada kewajiban absensi harian.
			</p>
		<?php elseif (empty($kp_belum_short)): ?>
			<p class="text-xs text-emerald-700 font-medium">
				Semua guru dan kepala sekolah aktif sudah mencatat kehadiran hari ini.
			</p>
		<?php else: ?>
			<div class="space-y-2">
				<?php foreach ($kp_belum_short as $g): ?>
					<div class="flex items-center gap-3 p-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
						<?php echo ui_avatar($g->foto, $g->nama, 32); ?>
						<div class="min-w-0 flex-1">
							<p class="text-xs font-bold text-[#0F172A] truncate"><?php echo html_escape($g->nama); ?></p>
							<span class="text-[11px] text-[#475569] block">
								<?php echo ($g->jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ($kp_sisa_belum > 0): ?>
				<p class="text-[11px] text-[#475569] mt-3">
					Dan <?php echo (int)$kp_sisa_belum; ?> pegawai lainnya belum absen.
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
<?php endif; ?>


<!-- ==============================================================
     MODAL PEMINDAI KAMERA QR KODE (Pustaka JS Lokal Tanpa CDN)
     ============================================================== -->
<div id="scanner-modal" class="fixed inset-0 z-50 bg-black/85 flex flex-col items-center justify-center p-4 hidden select-none backdrop-blur-xs">
	
	<!-- Wadah Utama Pemindai (Maks 420px di Tengah) -->
	<div class="w-full max-w-sm bg-white rounded-2xl sm:rounded-3xl p-5 shadow-xl flex flex-col items-center relative overflow-hidden">
		
		<!-- Header Pemindai -->
		<div class="w-full text-center mb-3">
			<span id="scan-target-badge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E0F2FE] text-[#0C4A6E] mb-1.5 border border-[#BAE6FD]">
				Pindai QR Presensi
			</span>
			<h4 id="scanner-title" class="text-base font-bold text-[#0F172A] leading-tight">
				Arahkan ke Layar Sekolah
			</h4>
			<p class="text-[11px] text-[#475569] mt-0.5">
				Posisikan kode QR di dalam bingkai pemindai.
			</p>
		</div>

		<!-- Area Video Kamera & Bingkai Pemindai -->
		<div class="w-full aspect-square bg-black rounded-2xl overflow-hidden relative border border-[#E2E8F0] flex items-center justify-center shadow-inner" id="video-wrapper">
			<video id="scanner-video" class="w-full h-full object-cover" autoplay playsinline muted></video>
			
			<!-- Bingkai Persegi Target Pemindai -->
			<div class="absolute inset-8 sm:inset-10 border-2 border-dashed border-white/60 rounded-xl pointer-events-none flex items-center justify-center">
				<!-- Sudut-Sudut Penegas Target -->
				<div class="absolute -top-1 -left-1 w-5 h-5 border-t-4 border-l-4 border-[#0083C6] rounded-tl"></div>
				<div class="absolute -top-1 -right-1 w-5 h-5 border-t-4 border-r-4 border-[#0083C6] rounded-tr"></div>
				<div class="absolute -bottom-1 -left-1 w-5 h-5 border-b-4 border-l-4 border-[#0083C6] rounded-bl"></div>
				<div class="absolute -bottom-1 -right-1 w-5 h-5 border-b-4 border-r-4 border-[#0083C6] rounded-br"></div>
				
				<!-- Animasi Garis Laser Pemindai -->
				<div class="w-full h-0.5 bg-[#0083C6] shadow-[0_0_10px_#0083C6] animate-pulse"></div>
			</div>

			<!-- Indikator Loading / Verifikasi Server -->
			<div id="scanner-loading" class="absolute inset-0 bg-black/60 flex flex-col items-center justify-center text-white p-4 text-center hidden">
				<div class="w-9 h-9 border-3 border-white/30 border-t-white rounded-full animate-spin mb-2"></div>
				<span class="text-xs font-semibold">Memverifikasi kode...</span>
			</div>
		</div>

		<!-- Kotak Pesan Error / Status Pemindai -->
		<div id="scanner-msg-box" class="w-full mt-3 min-h-[42px] flex items-center justify-center">
			<p id="scanner-msg-text" class="text-xs text-center text-[#475569] leading-snug">
				Mencari kode QR...
			</p>
		</div>

		<!-- Tombol Batal & Tutup Kamera -->
		<div class="w-full mt-3 pt-2 border-t border-[#E2E8F0]">
			<button type="button"
					onclick="tutupPemindai()"
					class="w-full h-11 inline-flex items-center justify-center rounded-xl font-bold text-xs bg-gray-100 hover:bg-gray-200 text-[#0F172A] transition">
				Batal
			</button>
		</div>

	</div>
</div>


<!-- Script Logika Pemindai Kamera & Komunikasi Server (AJAX + CSRF) -->
<script src="<?php echo base_url('assets/js/qr-scanner.js?v=1.2'); ?>"></script>
<script>
let currentJenisAbsen = 'datang';
let qrScanner = null;
let isScanLocked = false;
let csrfTokenName = "<?php echo $this->security->get_csrf_token_name(); ?>";
let csrfTokenHash = "<?php echo $this->security->get_csrf_hash(); ?>";
const pakaiKodeHarian = <?php echo (int)$pakai_kode_harian; ?>;

/**
 * Handler Tombol Absen (Pindai QR atau Simpan Langsung)
 */
function handleTombolAbsen(jenis) {
	currentJenisAbsen = jenis;

	if (pakaiKodeHarian === 1) {
		// Validasi QR aktif: Buka kamera pemindai QR
		bukaPemindai(jenis);
	} else {
		// Validasi QR dimatikan di pengaturan: Tombol langsung mencatat absen tanpa kamera
		if (confirm('Konfirmasi presensi ' + (jenis === 'datang' ? 'masuk' : 'pulang') + ' hari ini?')) {
			kirimDataAbsen('', jenis);
		}
	}
}

/**
 * Buka tampilan pemindai kamera
 */
function bukaPemindai(jenis) {
	const modal = document.getElementById('scanner-modal');
	const titleEl = document.getElementById('scanner-title');
	const badgeEl = document.getElementById('scan-target-badge');
	const msgEl = document.getElementById('scanner-msg-text');
	const videoEl = document.getElementById('scanner-video');

	currentJenisAbsen = jenis;
	isScanLocked = false;

	if (jenis === 'datang') {
		badgeEl.textContent = 'Presensi Masuk';
		titleEl.textContent = 'Pindai QR Absen Datang';
	} else {
		badgeEl.textContent = 'Presensi Pulang';
		titleEl.textContent = 'Pindai QR Absen Pulang';
	}

	msgEl.textContent = 'Arahkan kamera ke layar presensi sekolah...';
	msgEl.className = 'text-xs text-center text-[#475569] leading-snug';
	modal.classList.remove('hidden');

	// Inisialisasi QrCameraScanner
	if (!qrScanner) {
		qrScanner = new QrCameraScanner({
			video: videoEl,
			onScan: function(decodedText) {
				onQrScanned(decodedText);
			},
			onError: function(err) {
				handleCameraError(err);
			}
		});
	}

	qrScanner.start();
}

/**
 * Tutup pemindai kamera
 */
function tutupPemindai() {
	if (qrScanner) {
		qrScanner.stop();
	}
	const modal = document.getElementById('scanner-modal');
	if (modal) {
		modal.classList.add('hidden');
	}
	hideLoadingIndicator();
}

/**
 * Handler saat kode QR berhasil terbaca dari kamera
 */
function onQrScanned(rawCode) {
	if (isScanLocked) return;
	isScanLocked = true; // Cegah pemindaian ganda

	showLoadingIndicator();

	// Kirim data ke server lewat AJAX
	kirimDataAbsen(rawCode, currentJenisAbsen);
}

/**
 * Kirim data absen ke server (POST, CSRF)
 */
function kirimDataAbsen(kodeStr, jenis) {
	const formData = new FormData();
	formData.append(csrfTokenName, csrfTokenHash);
	formData.append('jenis_absen', jenis);
	formData.append('kode', kodeStr);
	formData.append('device_info', navigator.userAgent);

	fetch("<?php echo site_url('guru/beranda/absen'); ?>", {
		method: 'POST',
		body: formData,
		headers: {
			'X-Requested-With': 'XMLHttpRequest'
		}
	})
	.then(response => {
		if (!response.ok) {
			throw new Error('Terjadi kesalahan jaringan (Status: ' + response.status + ')');
		}
		return response.json();
	})
	.then(data => {
		hideLoadingIndicator();

		// Selalu perbarui CSRF token untuk permintaan berikutnya
		if (data.csrf_token) {
			csrfTokenHash = data.csrf_token;
		}

		if (data.success) {
			// Berhasil: Tutup kamera, tampilkan konfirmasi, perbarui beranda
			tutupPemindai();
			alert(data.message);
			window.location.reload();
		} else {
			// Gagal (kode tidak berlaku / sudah dipakai):
			// Tampilkan pesan singkat agar memindai QR terbaru di layar sekolah, kamera tetap terbuka
			const msgEl = document.getElementById('scanner-msg-text');
			if (msgEl) {
				msgEl.innerHTML = '<span class="font-bold text-red-600 block mb-0.5">Kode Ditolak</span>' + escapeHtml(data.message);
				msgEl.className = 'text-xs text-center text-red-600 leading-snug bg-red-50 p-2 rounded-xl border border-red-200';
			}

			// Buka kembali pemindaian setelah 2 detik agar kamera siap membaca QR baru di layar
			setTimeout(() => {
				isScanLocked = false;
				if (qrScanner) {
					qrScanner.resume();
				}
			}, 2000);
		}
	})
	.catch(err => {
		hideLoadingIndicator();
		console.error("Gagal mengirim presensi:", err);

		const msgEl = document.getElementById('scanner-msg-text');
		if (msgEl) {
			msgEl.innerHTML = '<span class="font-bold text-red-600">Gagal terhubung ke server.</span> Periksa koneksi internet Anda.';
			msgEl.className = 'text-xs text-center text-red-600 leading-snug bg-red-50 p-2 rounded-xl border border-red-200';
		}

		setTimeout(() => {
			isScanLocked = false;
			if (qrScanner) {
				qrScanner.resume();
			}
		}, 2500);
	});
}

/**
 * Tangani kesalahan kamera
 */
function handleCameraError(err) {
	console.warn("Camera Error:", err);
	const msgEl = document.getElementById('scanner-msg-text');
	if (msgEl) {
		msgEl.innerHTML = '<span class="font-bold text-[#78350F] block mb-1">Akses Kamera Terkendala</span>Kamera tidak dapat diakses (izin kamera ditolak atau koneksi belum aman). Silakan melapor ke admin sekolah untuk koreksi absensi.';
		msgEl.className = 'text-xs text-center text-[#78350F] leading-snug bg-[#FEF3C7] p-3 rounded-xl border border-[#FDE68A]';
	}
}

function showLoadingIndicator() {
	const el = document.getElementById('scanner-loading');
	if (el) el.classList.remove('hidden');
}

function hideLoadingIndicator() {
	const el = document.getElementById('scanner-loading');
	if (el) el.classList.add('hidden');
}

function escapeHtml(text) {
	if (!text) return '';
	const div = document.createElement('div');
	div.textContent = text;
	return div.innerHTML;
}
</script>
