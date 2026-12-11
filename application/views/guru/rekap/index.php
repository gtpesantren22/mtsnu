<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Menu Rekap Kepala Sekolah (Hanya Lihat, Tanpa Koreksi)
 * Dimuat di dalam layouts/guru.php (maksimal ~480px, single-column ramah HP 360px).
 */

$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
$guru_id     = (int)$filters['guru_id'];
$kelas_id    = (int)$filters['kelas_id'];
$mapel_id    = (int)$filters['mapel_id'];

$qs_tab_base = http_build_query(array(
	'tgl_mulai'   => $tgl_mulai,
	'tgl_selesai' => $tgl_selesai,
));
?>

<!-- Judul Halaman di Area Konten -->
<div class="pt-1">
	<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Rekapitulasi Sekolah</h2>
	<p class="text-xs text-[#475569] mt-1">Laporan kehadiran guru, jurnal KBM, dan kehadiran siswa (mode pantau Kepala Sekolah)</p>
</div>

<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Navigasi Tab: Guru, Jurnal, Siswa -->
<div class="flex items-center gap-1.5 p-1 bg-white border border-[#E2E8F0] rounded-2xl shadow-card select-none">
	<a href="<?php echo site_url('guru/rekap?tab=kehadiran&' . $qs_tab_base); ?>"
	   class="flex-1 py-2 px-2 rounded-xl text-center text-xs font-bold transition flex items-center justify-center gap-1 <?php echo ($tab === 'kehadiran') ? 'bg-[#006CA8] text-white shadow-sm' : 'text-[#475569] hover:text-[#0F172A] hover:bg-[#F8FAFC]'; ?>">
		<?php echo ui_icon('users', 'w-4 h-4'); ?>
		<span>Guru</span>
	</a>
	<a href="<?php echo site_url('guru/rekap?tab=jurnal&' . $qs_tab_base); ?>"
	   class="flex-1 py-2 px-2 rounded-xl text-center text-xs font-bold transition flex items-center justify-center gap-1 <?php echo ($tab === 'jurnal') ? 'bg-[#006CA8] text-white shadow-sm' : 'text-[#475569] hover:text-[#0F172A] hover:bg-[#F8FAFC]'; ?>">
		<?php echo ui_icon('book', 'w-4 h-4'); ?>
		<span>Jurnal</span>
	</a>
	<a href="<?php echo site_url('guru/rekap?tab=siswa&' . $qs_tab_base); ?>"
	   class="flex-1 py-2 px-2 rounded-xl text-center text-xs font-bold transition flex items-center justify-center gap-1 <?php echo ($tab === 'siswa') ? 'bg-[#006CA8] text-white shadow-sm' : 'text-[#475569] hover:text-[#0F172A] hover:bg-[#F8FAFC]'; ?>">
		<?php echo ui_icon('user', 'w-4 h-4'); ?>
		<span>Siswa</span>
	</a>
</div>

<!-- Kartu Filter & Satu Kontrol Ekspor -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
	<form method="get" action="<?php echo site_url('guru/rekap'); ?>" class="space-y-3">
		<input type="hidden" name="tab" value="<?php echo html_escape($tab); ?>">

		<div class="grid grid-cols-2 gap-2.5">
			<div>
				<label for="kp-tgl-mulai" class="block text-[11px] font-semibold text-[#475569] mb-1">Dari Tanggal</label>
				<input type="date"
					   id="kp-tgl-mulai"
					   name="tgl_mulai"
					   value="<?php echo html_escape($tgl_mulai); ?>"
					   class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
			</div>
			<div>
				<label for="kp-tgl-selesai" class="block text-[11px] font-semibold text-[#475569] mb-1">Sampai Tanggal</label>
				<input type="date"
					   id="kp-tgl-selesai"
					   name="tgl_selesai"
					   value="<?php echo html_escape($tgl_selesai); ?>"
					   class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
			</div>
		</div>

		<?php if ($tab === 'kehadiran'): ?>
			<div>
				<label for="kp-guru-id" class="block text-[11px] font-semibold text-[#475569] mb-1">Guru / Kepala Sekolah</label>
				<select id="kp-guru-id"
						name="guru_id"
						class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
					<option value="0">Semua Guru &amp; Kepsek</option>
					<?php foreach ($guru_options as $opt): ?>
						<option value="<?php echo (int)$opt->id; ?>" <?php echo ((int)$opt->id === $guru_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($opt->nama); ?><?php echo ($opt->jabatan === 'kepsek') ? ' (Kepsek)' : ''; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php elseif ($tab === 'jurnal'): ?>
			<div>
				<label for="kp-guru-jurnal" class="block text-[11px] font-semibold text-[#475569] mb-1">Guru Pengajar</label>
				<select id="kp-guru-jurnal"
						name="guru_id"
						class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
					<option value="0">Semua Guru</option>
					<?php foreach ($guru_options as $opt): ?>
						<option value="<?php echo (int)$opt->id; ?>" <?php echo ((int)$opt->id === $guru_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($opt->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="grid grid-cols-2 gap-2.5">
				<div>
					<label for="kp-kelas-id" class="block text-[11px] font-semibold text-[#475569] mb-1">Kelas</label>
					<select id="kp-kelas-id"
							name="kelas_id"
							class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
						<option value="0">Semua Kelas</option>
						<?php foreach ($kelas_options as $k): ?>
							<option value="<?php echo (int)$k->id; ?>" <?php echo ((int)$k->id === $kelas_id) ? 'selected' : ''; ?>>
								<?php echo html_escape($k->nama); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="kp-mapel-id" class="block text-[11px] font-semibold text-[#475569] mb-1">Mata Pelajaran</label>
					<select id="kp-mapel-id"
							name="mapel_id"
							class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
						<option value="0">Semua Mapel</option>
						<?php foreach ($mapel_options as $m): ?>
							<option value="<?php echo (int)$m->id; ?>" <?php echo ((int)$m->id === $mapel_id) ? 'selected' : ''; ?>>
								<?php echo html_escape($m->nama); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		<?php else: ?>
			<div class="grid grid-cols-2 gap-2.5">
				<div>
					<label for="kp-kelas-siswa" class="block text-[11px] font-semibold text-[#475569] mb-1">Kelas</label>
					<select id="kp-kelas-siswa"
							name="kelas_id"
							class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
						<option value="0">Semua Kelas</option>
						<?php foreach ($all_kelas as $k): ?>
							<option value="<?php echo (int)$k->id; ?>" <?php echo ((int)$k->id === $kelas_id) ? 'selected' : ''; ?>>
								Kelas <?php echo html_escape($k->nama); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div>
					<label for="kp-q-siswa" class="block text-[11px] font-semibold text-[#475569] mb-1">Cari Nama / NIS</label>
					<input type="text"
						   id="kp-q-siswa"
						   name="q"
						   value="<?php echo html_escape($filters['q']); ?>"
						   placeholder="Nama atau NIS..."
						   class="w-full h-11 px-3 bg-white border border-[#64748B] rounded-xl text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				</div>
			</div>
		<?php endif; ?>

		<div class="flex items-center justify-between gap-2 pt-1">
			<button type="submit"
					class="flex-1 h-11 px-4 bg-[#006CA8] hover:bg-[#00598A] text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 shadow-sm transition">
				<?php echo ui_icon('filter', 'w-4 h-4 text-white'); ?>
				<span>Tampilkan</span>
			</button>

			<?php $this->load->view('partials/ekspor_menu', array(
				'cetak_url'     => $cetak_url,
				'excel_url'     => $excel_url,
				'id_prefix'     => 'ekspor-kepsek-' . $tab,
				'button_height' => 'h-11',
				'button_text'   => 'text-xs',
			)); ?>
		</div>
	</form>
</div>

<?php if ($tab === 'kehadiran'): ?>

	<!-- Kartu Ringkasan Kehadiran -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card space-y-3">
		<div class="flex items-center justify-between">
			<span class="text-xs font-bold text-[#475569] uppercase">Ringkasan Periode</span>
			<span class="text-xs font-bold text-[#006CA8]"><?php echo (int)$kehadiran_summary['hari_kerja_efektif']; ?> Hari Efektif</span>
		</div>
		<div class="grid grid-cols-2 gap-2">
			<div class="p-3 rounded-xl bg-[#E0F2FE] border border-[#BAE6FD]">
				<span class="text-[11px] font-semibold text-[#0C4A6E] block">Hadir</span>
				<strong class="text-lg font-bold text-[#0C4A6E]"><?php echo (int)$kehadiran_summary['hadir']; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#FEF3C7] border border-[#FDE68A]">
				<span class="text-[11px] font-semibold text-[#78350F] block">Terlambat</span>
				<strong class="text-lg font-bold text-[#78350F]"><?php echo (int)$kehadiran_summary['terlambat']; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<span class="text-[11px] font-semibold text-[#475569] block">Izin / Sakit / Dinas</span>
				<strong class="text-lg font-bold text-[#0F172A]"><?php echo (int)$kehadiran_summary['izin_sakit_dinas']; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#FEE2E2] border border-[#FECACA]">
				<span class="text-[11px] font-semibold text-[#7F1D1D] block">Alpa</span>
				<strong class="text-lg font-bold text-[#7F1D1D]"><?php echo (int)$kehadiran_summary['alpa']; ?></strong>
			</div>
		</div>
	</div>

	<!-- Daftar Rekap per Guru (Klik untuk Detail Per Tanggal) -->
	<div class="space-y-3">
		<?php if (empty($kehadiran_rows)): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
				<?php echo ui_empty_state('Belum ada data kehadiran guru untuk periode yang dipilih.', '', 'users'); ?>
			</div>
		<?php else: ?>
			<?php foreach ($kehadiran_rows as $row): ?>
				<?php $detail_href = site_url('guru/rekap/kehadiran-detail/' . (int)$row->guru_id . '?' . $qs_tab_base); ?>
				<a href="<?php echo html_escape($detail_href); ?>"
				   class="block bg-white border border-[#E2E8F0] hover:border-[#006CA8] rounded-2xl p-4 shadow-card transition">
					<div class="flex items-center justify-between gap-3">
						<div class="flex items-center gap-3 min-w-0 flex-1">
							<?php echo ui_avatar($row->guru_foto, $row->guru_nama, 32); ?>
							<div class="min-w-0 flex-1">
								<p class="text-sm font-bold text-[#0F172A] truncate"><?php echo html_escape($row->guru_nama); ?></p>
								<span class="text-[11px] text-[#475569] block">
									<?php echo ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>
								</span>
							</div>
						</div>
						<?php echo ui_icon('chevron-right', 'w-4 h-4 text-[#64748B] flex-shrink-0'); ?>
					</div>

					<div class="grid grid-cols-4 gap-1.5 mt-3 text-center">
						<div class="px-2 py-1.5 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
							<span class="text-[10px] block font-medium">Hadir</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->hadir; ?></strong>
						</div>
						<div class="px-2 py-1.5 rounded-lg bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
							<span class="text-[10px] block font-medium">Telat</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->terlambat; ?></strong>
						</div>
						<div class="px-2 py-1.5 rounded-lg bg-[#F8FAFC] text-[#0F172A] border border-[#E2E8F0]">
							<span class="text-[10px] block font-medium">I/S/D</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->izin_sakit_dinas; ?></strong>
						</div>
						<div class="px-2 py-1.5 rounded-lg bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">
							<span class="text-[10px] block font-medium">Alpa</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->alpa; ?></strong>
						</div>
					</div>
				</a>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

<?php elseif ($tab === 'jurnal'): ?>

	<!-- Kartu Ringkasan Jurnal KBM -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card space-y-3">
		<div class="flex items-center justify-between">
			<span class="text-xs font-bold text-[#475569] uppercase">Ringkasan Jurnal KBM</span>
			<span class="text-xs font-bold text-[#006CA8]"><?php echo (int)$jurnal_summary['total_sesi']; ?> Total Sesi</span>
		</div>
		<div class="grid grid-cols-3 gap-2">
			<div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
				<span class="text-[11px] font-semibold text-emerald-800 block">Terisi</span>
				<strong class="text-lg font-bold text-emerald-700"><?php echo (int)$jurnal_summary['terisi']; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#FEF3C7] border border-[#FDE68A]">
				<span class="text-[11px] font-semibold text-[#78350F] block">Sebagian</span>
				<strong class="text-lg font-bold text-[#78350F]"><?php echo (int)$jurnal_summary['sebagian']; ?></strong>
			</div>
			<div class="p-3 rounded-xl bg-[#FEE2E2] border border-[#FECACA]">
				<span class="text-[11px] font-semibold text-[#7F1D1D] block">Kosong</span>
				<strong class="text-lg font-bold text-[#7F1D1D]"><?php echo (int)$jurnal_summary['kosong']; ?></strong>
			</div>
		</div>
	</div>

	<!-- Daftar Sesi Jurnal KBM (Hanya Lihat, Klik untuk Modal Rincian) -->
	<div class="space-y-3">
		<?php if (empty($jurnal_sessions)): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
				<?php echo ui_empty_state('Tidak ada sesi jurnal KBM untuk filter yang dipilih.', '', 'book'); ?>
			</div>
		<?php else: ?>
			<?php foreach ($jurnal_sessions as $sesi): ?>
				<?php
					if ($sesi->rekap_status === 'terisi')
					{
						$status_badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Terisi</span>';
					}
					elseif ($sesi->rekap_status === 'sebagian')
					{
						$status_badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A] whitespace-nowrap">Sebagian</span>';
					}
					elseif ($sesi->rekap_status === 'kosong')
					{
						$status_badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] whitespace-nowrap">Jurnal kosong</span>';
					}
					else
					{
						$status_badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-[#475569] border border-gray-200 whitespace-nowrap">Belum diisi</span>';
					}
				?>
				<button type="button"
						onclick="kpBukaDetailJurnal('<?php echo html_escape($sesi->tanggal); ?>', '<?php echo html_escape($sesi->jadwal_ids_csv); ?>')"
						class="w-full text-left bg-white border border-[#E2E8F0] hover:border-[#006CA8] rounded-2xl p-4 shadow-card space-y-3 transition">
					<div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E2E8F0]">
						<div class="flex items-center gap-1.5 min-w-0">
							<span class="px-2 py-0.5 rounded-md bg-[#006CA8] text-white font-bold text-[10px] whitespace-nowrap">
								<?php echo html_escape($sesi->jam_label); ?>
							</span>
							<span class="text-xs font-bold text-[#0F172A] truncate">
								Kelas <?php echo html_escape($sesi->kelas_nama); ?>
							</span>
						</div>
						<div class="flex items-center gap-1.5 flex-shrink-0">
							<?php echo $status_badge; ?>
						</div>
					</div>

					<div class="flex items-start justify-between gap-2">
						<div class="min-w-0 flex-1">
							<h4 class="text-xs font-bold text-[#0F172A] truncate"><?php echo html_escape($sesi->mapel_nama); ?></h4>
							<p class="text-[11px] text-[#475569] mt-1 truncate">
								<?php echo html_escape($sesi->guru_nama); ?> &bull; <?php echo html_escape(tanggal_indonesia($sesi->tanggal, FALSE)); ?>
							</p>
							<?php if ( ! empty($sesi->is_pengganti)): ?>
								<span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
									Pengganti <?php echo ! empty($sesi->guru_asli_nama) ? html_escape($sesi->guru_asli_nama) : ''; ?>
								</span>
							<?php endif; ?>
						</div>
						<?php echo ui_icon('chevron-right', 'w-4 h-4 text-[#64748B] flex-shrink-0 mt-1'); ?>
					</div>

					<?php if ($sesi->jumlah_terisi > 0): ?>
						<p class="text-xs text-[#475569] line-clamp-2">
							<?php echo html_escape($sesi->materi); ?>
						</p>
						<div class="flex items-center gap-1.5 text-[11px] font-bold">
							<span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">H: <?php echo (int)$sesi->total_h; ?></span>
							<span class="px-2 py-0.5 rounded-md bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">S: <?php echo (int)$sesi->total_s; ?></span>
							<span class="px-2 py-0.5 rounded-md bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">I: <?php echo (int)$sesi->total_i; ?></span>
							<span class="px-2 py-0.5 rounded-md bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">A: <?php echo (int)$sesi->total_a; ?></span>
						</div>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

<?php else: ?>

	<!-- Daftar Rekap Kehadiran Siswa (Hanya Lihat, Klik untuk Detail Per Tanggal) -->
	<div class="space-y-3">
		<?php if (empty($siswa_rows)): ?>
			<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
				<?php echo ui_empty_state('Belum ada data kehadiran siswa untuk periode yang dipilih.', '', 'users'); ?>
			</div>
		<?php else: ?>
			<?php foreach ($siswa_rows as $row): ?>
				<button type="button"
						onclick="kpBukaDetailSiswa(<?php echo (int)$row->id; ?>, '<?php echo html_escape(addslashes($row->nama)); ?>', '<?php echo html_escape(addslashes($row->kelas_nama)); ?>')"
						class="w-full text-left bg-white border border-[#E2E8F0] hover:border-[#006CA8] rounded-2xl p-4 shadow-card transition">
					<div class="flex items-center justify-between gap-3">
						<div class="min-w-0 flex-1">
							<p class="text-sm font-bold text-[#0F172A] truncate"><?php echo html_escape($row->nama); ?></p>
							<div class="flex items-center gap-2 mt-0.5">
								<span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-md bg-[#E0F2FE] text-[#0C4A6E]">
									Kelas <?php echo html_escape($row->kelas_nama); ?>
								</span>
								<span class="text-[11px] text-[#475569]">
									NIS: <?php echo html_escape($row->nis); ?>
								</span>
							</div>
						</div>
						<?php echo ui_icon('chevron-right', 'w-4 h-4 text-[#64748B] flex-shrink-0'); ?>
					</div>

					<div class="grid grid-cols-5 gap-1 mt-3 text-center">
						<div class="px-1 py-1.5 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
							<span class="text-[10px] block font-medium">Hadir</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->hadir; ?></strong>
						</div>
						<div class="px-1 py-1.5 rounded-lg bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
							<span class="text-[10px] block font-medium">Telat</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->terlambat; ?></strong>
						</div>
						<div class="px-1 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200">
							<span class="text-[10px] block font-medium">Izin</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->izin; ?></strong>
						</div>
						<div class="px-1 py-1.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-200">
							<span class="text-[10px] block font-medium">Sakit</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->sakit; ?></strong>
						</div>
						<div class="px-1 py-1.5 rounded-lg bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">
							<span class="text-[10px] block font-medium">Alpa</span>
							<strong class="text-xs font-bold"><?php echo (int)$row->alpa; ?></strong>
						</div>
					</div>
					<div class="mt-2 text-right">
						<span class="text-[10px] text-[#64748B]">Total: <?php echo (int)$row->total_hari_kerja; ?> hari kerja</span>
					</div>
				</button>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

<?php endif; ?>

<?php $this->load->view('partials/pagination', array(
	'current_page' => $page,
	'total_pages'  => $total_pages,
	'total_rows'   => $total_rows,
	'per_page'     => $per_page,
	'base_url'     => site_url('guru/rekap'),
	'query_params' => $query_params,
)); ?>

<?php if ($tab === 'jurnal'): ?>
	<?php
		$kp_modal_body = '
		<div id="kp-detail-loading" class="py-8 text-center">
			<div class="w-8 h-8 rounded-full border-2 border-[#006CA8] border-t-white animate-spin mx-auto mb-3"></div>
			<p class="text-xs text-[#475569]">Memuat rincian jurnal...</p>
		</div>
		<div id="kp-detail-content" class="hidden space-y-4"></div>';

		$kp_modal_footer = '
		<button type="button" onclick="uiCloseModal(\'modal-kp-detail-jurnal\')" class="h-11 px-5 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] transition">
			Tutup
		</button>';

		echo ui_modal('modal-kp-detail-jurnal', 'Rincian Sesi Jurnal KBM', $kp_modal_body, $kp_modal_footer, 'lg');
	?>
	<script>
	function kpEscapeHtml(str) {
		if (str === null || str === undefined) return '';
		var div = document.createElement('div');
		div.textContent = String(str);
		return div.innerHTML;
	}

	function kpRenderStudentStatus(title, items, badgeClass, emptyText) {
		var html = '<div class="border border-[#E2E8F0] rounded-xl p-3 bg-white">';
		html += '<div class="flex items-center justify-between gap-2 mb-2">';
		html += '<span class="text-xs font-bold text-[#0F172A]">' + kpEscapeHtml(title) + '</span>';
		html += '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold border ' + badgeClass + '">' + items.length + '</span>';
		html += '</div>';
		if (!items.length) {
			html += '<p class="text-[11px] text-[#64748B]">' + kpEscapeHtml(emptyText) + '</p>';
		} else {
			html += '<div class="flex flex-wrap gap-1">';
			for (var i = 0; i < items.length; i++) {
				var ket = items[i].keterangan ? ' (' + items[i].keterangan + ')' : '';
				html += '<span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A]">' + kpEscapeHtml(items[i].nama + ket) + '</span>';
			}
			html += '</div>';
		}
		html += '</div>';
		return html;
	}

	function kpBukaDetailJurnal(tanggal, jadwalIdsCsv) {
		var loadEl = document.getElementById('kp-detail-loading');
		var contEl = document.getElementById('kp-detail-content');
		if (loadEl) loadEl.classList.remove('hidden');
		if (contEl) {
			contEl.classList.add('hidden');
			contEl.innerHTML = '';
		}
		uiOpenModal('modal-kp-detail-jurnal');

		var url = "<?php echo site_url('guru/rekap/jurnal-detail'); ?>?tanggal=" + encodeURIComponent(tanggal) + "&jadwal_ids=" + encodeURIComponent(jadwalIdsCsv);
		fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
		.then(function(r) { return r.json(); })
		.then(function(resp) {
			if (loadEl) loadEl.classList.add('hidden');
			if (!resp || !resp.success) {
				contEl.innerHTML = '<div class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FECACA] text-xs text-[#7F1D1D]">' + kpEscapeHtml(resp && resp.message ? resp.message : 'Gagal memuat rincian jurnal.') + '</div>';
				contEl.classList.remove('hidden');
				return;
			}

			var d = resp.data;
			var html = '';

			html += '<div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2">';
			html += '  <div class="flex items-center justify-between gap-2 flex-wrap">';
			html += '    <div class="flex items-center gap-2"><span class="px-2 py-0.5 rounded-md bg-[#006CA8] text-white text-[11px] font-bold">' + kpEscapeHtml(d.jam_label) + '</span><span class="text-xs font-bold text-[#0F172A]">Kelas ' + kpEscapeHtml(d.kelas_nama) + '</span></div>';
			html += '    <span class="text-[11px] font-semibold text-[#475569]">' + kpEscapeHtml(d.status_sesi_label) + '</span>';
			html += '  </div>';
			html += '  <p class="text-xs font-bold text-[#0F172A]">' + kpEscapeHtml(d.mapel_nama) + '</p>';
			html += '  <p class="text-[11px] text-[#475569]">' + kpEscapeHtml(d.guru_nama) + ' &bull; ' + kpEscapeHtml(d.tanggal_indo) + '</p>';
			if (d.is_pengganti) {
				html += '  <p class="text-[11px] text-[#78350F]">Menggantikan: ' + kpEscapeHtml(d.guru_asli_nama || '-') + (d.keterangan_pengganti ? ' (' + kpEscapeHtml(d.keterangan_pengganti) + ')' : '') + '</p>';
			}
			html += '</div>';

			if (d.materi) {
				html += '<div class="p-3.5 rounded-xl border border-[#E2E8F0] bg-white space-y-2">';
				html += '  <div><span class="text-[11px] font-bold text-[#475569] uppercase">Materi</span><p class="text-xs text-[#0F172A] mt-1 whitespace-pre-wrap">' + kpEscapeHtml(d.materi) + '</p></div>';
				if (d.catatan) {
					html += '  <div class="pt-2 border-t border-[#E2E8F0]"><span class="text-[11px] font-bold text-[#475569] uppercase">Catatan</span><p class="text-xs text-[#475569] mt-1 whitespace-pre-wrap">' + kpEscapeHtml(d.catatan) + '</p></div>';
				}
				html += '</div>';
			}

			html += '<div>';
			html += '  <h5 class="text-[11px] font-bold text-[#475569] uppercase mb-1.5">Rincian Per Jam</h5>';
			html += '  <div class="border border-[#E2E8F0] rounded-xl divide-y divide-[#E2E8F0] bg-white">';
			for (var i = 0; i < d.slots.length; i++) {
				var sl = d.slots[i];
				html += '  <div class="p-3 flex items-center justify-between gap-2">';
				html += '    <span class="text-xs font-bold text-[#0F172A]">Jam ke-' + sl.jam_ke + '</span>';
				html += '    <span class="text-[11px] font-semibold ' + (sl.is_filled ? 'text-emerald-700' : 'text-red-700') + '">' + kpEscapeHtml(sl.status_label) + (sl.diubah_oleh_admin ? ' (Koreksi Admin)' : '') + '</span>';
				html += '  </div>';
			}
			html += '  </div>';
			html += '</div>';

			html += '<div>';
			html += '  <h5 class="text-[11px] font-bold text-[#475569] uppercase mb-1.5">Nama Siswa per Status</h5>';
			if (d.counts.total > 0) {
				html += '  <div class="space-y-2">';
				html += kpRenderStudentStatus('Hadir (H)', d.siswa_grouped.H, 'bg-emerald-50 text-emerald-700 border-emerald-200', 'Tidak ada.');
				html += kpRenderStudentStatus('Sakit (S)', d.siswa_grouped.S, 'bg-[#FEF3C7] text-[#78350F] border-[#FDE68A]', 'Tidak ada.');
				html += kpRenderStudentStatus('Izin (I)', d.siswa_grouped.I, 'bg-[#E0F2FE] text-[#0C4A6E] border-[#BAE6FD]', 'Tidak ada.');
				html += kpRenderStudentStatus('Alpa (A)', d.siswa_grouped.A, 'bg-[#FEE2E2] text-[#7F1D1D] border-[#FECACA]', 'Tidak ada.');
				html += '  </div>';
			} else {
				html += '  <div class="p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-xs text-[#475569]">Belum ada catatan kehadiran siswa pada jurnal ini.</div>';
			}
			html += '</div>';

			contEl.innerHTML = html;
			contEl.classList.remove('hidden');
		})
		.catch(function() {
			if (loadEl) loadEl.classList.add('hidden');
			contEl.innerHTML = '<div class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FECACA] text-xs text-[#7F1D1D]">Gagal terhubung ke server.</div>';
			contEl.classList.remove('hidden');
		});
	}
	</script>
<?php endif; ?>

<?php if ($tab === 'siswa'): ?>
	<?php
		$kp_sw_body = '
		<div id="kp-sw-loading" class="py-8 text-center">
			<div class="w-8 h-8 rounded-full border-2 border-[#006CA8] border-t-white animate-spin mx-auto mb-3"></div>
			<p class="text-xs text-[#475569]">Memuat rincian tanggal...</p>
		</div>
		<div id="kp-sw-content" class="hidden">
			<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
				<table class="w-full text-left border-collapse text-xs">
					<thead>
						<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] font-bold text-[#475569]">
							<th class="py-2.5 px-3 w-10 text-center">No</th>
							<th class="py-2.5 px-3">Tanggal</th>
							<th class="py-2.5 px-3 text-center">Status</th>
							<th class="py-2.5 px-3 text-center">Datang</th>
							<th class="py-2.5 px-3 text-center">Pulang</th>
							<th class="py-2.5 px-3">Keterangan</th>
						</tr>
					</thead>
					<tbody id="kp-sw-tbody" class="divide-y divide-[#E2E8F0] text-[#0F172A]"></tbody>
				</table>
			</div>
		</div>';

		$kp_sw_footer = '
		<button type="button" onclick="uiCloseModal(\'modal-kp-detail-siswa\')" class="h-11 px-5 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] transition">
			Tutup
		</button>';

		echo ui_modal('modal-kp-detail-siswa', 'Rincian Kehadiran Siswa', $kp_sw_body, $kp_sw_footer, 'lg');
	?>
	<script>
	function kpEscapeHtml(str) {
		if (str === null || str === undefined) return '';
		var div = document.createElement('div');
		div.textContent = String(str);
		return div.innerHTML;
	}

	function kpBukaDetailSiswa(siswaId, nama, kelasNama) {
		var loadEl = document.getElementById('kp-sw-loading');
		var contEl = document.getElementById('kp-sw-content');
		var tbody = document.getElementById('kp-sw-tbody');

		if (loadEl) loadEl.classList.remove('hidden');
		if (contEl) contEl.classList.add('hidden');
		if (tbody) tbody.innerHTML = '';

		var titleEl = document.querySelector('#modal-kp-detail-siswa h3');
		if (titleEl) {
			titleEl.innerHTML = kpEscapeHtml(nama) + ' <span class="text-xs font-normal text-[#475569]">(Kelas ' + kpEscapeHtml(kelasNama) + ')</span>';
		}

		uiOpenModal('modal-kp-detail-siswa');

		var url = "<?php echo site_url('guru/rekap/siswa-detail/'); ?>" + siswaId + "?tgl_mulai=<?php echo urlencode($tgl_mulai); ?>&tgl_selesai=<?php echo urlencode($tgl_selesai); ?>";
		fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
		.then(function(r) { return r.json(); })
		.then(function(resp) {
			if (loadEl) loadEl.classList.add('hidden');
			if (!resp || !resp.success || !resp.detail || !resp.detail.length) {
				tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-[#64748B]">Tidak ada catatan kehadiran untuk periode ini.</td></tr>';
				contEl.classList.remove('hidden');
				return;
			}

			var html = '';
			for (var i = 0; i < resp.detail.length; i++) {
				var d = resp.detail[i];
				var badgeClass = 'bg-gray-100 text-gray-700';
				var badgeLabel = d.status.toUpperCase();

				if (d.status === 'hadir') {
					badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
					badgeLabel = 'Hadir';
				} else if (d.status === 'terlambat') {
					badgeClass = 'bg-amber-50 text-amber-700 border border-amber-200';
					badgeLabel = 'Terlambat';
				} else if (d.status === 'izin') {
					badgeClass = 'bg-blue-50 text-blue-700 border border-blue-200';
					badgeLabel = 'Izin';
				} else if (d.status === 'sakit') {
					badgeClass = 'bg-purple-50 text-purple-700 border border-purple-200';
					badgeLabel = 'Sakit';
				} else if (d.status === 'alpa') {
					badgeClass = 'bg-rose-50 text-rose-700 border border-rose-200';
					badgeLabel = 'Alpa';
				} else if (d.status === 'libur' || d.status === 'non_kerja') {
					badgeClass = 'bg-gray-100 text-gray-500 border border-gray-200';
					badgeLabel = (d.status === 'libur') ? 'Libur' : 'Non-Kerja';
				} else if (d.status === 'belum_datang') {
					badgeClass = 'bg-slate-100 text-slate-700 border border-slate-300';
					badgeLabel = 'Belum Datang';
				}

				var jamD = d.jam_datang ? d.jam_datang.substring(0, 5) : '-';
				var jamP = d.jam_pulang ? d.jam_pulang.substring(0, 5) : '-';

				html += '<tr class="hover:bg-[#F8FAFC]">';
				html += '<td class="py-2.5 px-3 text-center text-[#475569] font-medium">' + (i + 1) + '</td>';
				html += '<td class="py-2.5 px-3 font-medium whitespace-nowrap">' + kpEscapeHtml(d.tanggal) + '</td>';
				html += '<td class="py-2.5 px-3 text-center"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold ' + badgeClass + '">' + badgeLabel + '</span></td>';
				html += '<td class="py-2.5 px-3 text-center">' + jamD + '</td>';
				html += '<td class="py-2.5 px-3 text-center">' + jamP + '</td>';
				html += '<td class="py-2.5 px-3 text-[#475569]">' + kpEscapeHtml(d.keterangan || '-') + '</td>';
				html += '</tr>';
			}

			tbody.innerHTML = html;
			contEl.classList.remove('hidden');
		})
		.catch(function() {
			if (loadEl) loadEl.classList.add('hidden');
			tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-red-500">Gagal terhubung ke server.</td></tr>';
			contEl.classList.remove('hidden');
		});
	}
	</script>
<?php endif; ?>
