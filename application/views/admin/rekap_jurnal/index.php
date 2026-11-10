<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Rekap Jurnal KBM (Area Admin)
 * Menampilkan:
 * - Filter rentang tanggal, guru, kelas, dan mapel
 * - Kartu angka ringkasan sesi (Total Sesi, Terisi, Sebagian, Jurnal Kosong)
 * - SATU kontrol Ekspor (Cetak & Excel)
 * - Tabel per sesi (tanggal, jam digabung, kelas, mapel, guru, materi, H/S/I/A, status, pengganti)
 * - Klik baris menampilkan modal 'lg' berisi rincian per jam & daftar nama siswa per status H/S/I/A
 * - Tombol aksi Koreksi jurnal per baris untuk tanggal <= hari ini
 */

$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
$guru_id     = (int)$filters['guru_id'];
$kelas_id    = (int)$filters['kelas_id'];
$mapel_id    = (int)$filters['mapel_id'];
?>

<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Header Mobile -->
<div class="lg:hidden pb-4 mb-4 border-b border-[#E2E8F0]">
	<h2 class="text-lg font-bold text-[#0F172A]">Rekap Jurnal KBM</h2>
	<p class="text-xs text-[#475569] mt-1">
		Periode <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
	</p>
</div>

<!-- Kartu Filter Multi-Kriteria + Satu Kontrol Ekspor -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm mb-6">
	<form method="get" action="<?php echo site_url('admin/rekap-jurnal'); ?>" class="space-y-4">
		<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
			<div>
				<label for="rj-tgl-mulai" class="block text-xs font-semibold text-[#475569] mb-1.5">Dari Tanggal</label>
				<input type="date"
					   id="rj-tgl-mulai"
					   name="tgl_mulai"
					   value="<?php echo html_escape($tgl_mulai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div>
				<label for="rj-tgl-selesai" class="block text-xs font-semibold text-[#475569] mb-1.5">Sampai Tanggal</label>
				<input type="date"
					   id="rj-tgl-selesai"
					   name="tgl_selesai"
					   value="<?php echo html_escape($tgl_selesai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div>
				<label for="rj-guru-id" class="block text-xs font-semibold text-[#475569] mb-1.5">Guru</label>
				<select id="rj-guru-id"
						name="guru_id"
						class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="0">Semua Guru</option>
					<?php foreach ($guru_options as $g): ?>
						<option value="<?php echo (int)$g->id; ?>" <?php echo ((int)$g->id === $guru_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($g->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div>
				<label for="rj-kelas-id" class="block text-xs font-semibold text-[#475569] mb-1.5">Kelas</label>
				<select id="rj-kelas-id"
						name="kelas_id"
						class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="0">Semua Kelas</option>
					<?php foreach ($kelas_options as $k): ?>
						<option value="<?php echo (int)$k->id; ?>" <?php echo ((int)$k->id === $kelas_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($k->nama); ?><?php echo ! empty($k->tahun_pelajaran_nama) ? ' (' . html_escape($k->tahun_pelajaran_nama) . ')' : ''; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div>
				<label for="rj-mapel-id" class="block text-xs font-semibold text-[#475569] mb-1.5">Mata Pelajaran</label>
				<select id="rj-mapel-id"
						name="mapel_id"
						class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="0">Semua Mapel</option>
					<?php foreach ($mapel_options as $m): ?>
						<option value="<?php echo (int)$m->id; ?>" <?php echo ((int)$m->id === $mapel_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($m->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="flex flex-wrap items-center justify-between gap-3 pt-1">
			<p class="text-xs text-[#475569]">
				Klik baris pada tabel untuk melihat rincian per jam dan nama siswa per status kehadiran.
			</p>

			<div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
				<button type="submit"
						class="h-12 sm:h-[42px] px-5 bg-[#006CA8] hover:bg-[#00598A] text-white text-sm font-medium rounded-xl inline-flex items-center justify-center gap-2 shadow-sm transition">
					<?php echo ui_icon('filter', 'w-4 h-4 text-white'); ?>
					<span>Tampilkan</span>
				</button>

				<?php if ($guru_id > 0 || $kelas_id > 0 || $mapel_id > 0 || $tgl_mulai !== date('Y-m-01') || $tgl_selesai !== date('Y-m-d')): ?>
					<a href="<?php echo site_url('admin/rekap-jurnal'); ?>"
					   class="h-12 sm:h-[42px] px-4 bg-gray-100 hover:bg-gray-200 text-[#475569] text-sm font-medium rounded-xl inline-flex items-center justify-center transition">
						Reset
					</a>
				<?php endif; ?>

				<?php $this->load->view('partials/ekspor_menu', array(
					'cetak_url' => $cetak_url,
					'excel_url' => $excel_url,
					'id_prefix' => 'ekspor-jurnal-admin',
				)); ?>
			</div>
		</div>
	</form>
</div>

<!-- Kartu Ringkasan Sesi -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Total Sesi Mengajar</span>
		<p class="text-2xl font-bold text-[#0F172A] mt-1"><?php echo (int)$summary['total_sesi']; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Jurnal Terisi</span>
		<p class="text-2xl font-bold text-emerald-700 mt-1"><?php echo (int)$summary['terisi']; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Terisi Sebagian</span>
		<p class="text-2xl font-bold text-amber-700 mt-1"><?php echo (int)$summary['sebagian']; ?></p>
	</div>

	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-card">
		<span class="text-xs font-semibold text-[#475569] block">Jurnal Kosong</span>
		<p class="text-2xl font-bold text-red-700 mt-1"><?php echo (int)$summary['kosong']; ?></p>
		<?php if ((int)$summary['belum_hari_ini'] > 0): ?>
			<span class="text-[11px] text-[#475569] block mt-1">+ <?php echo (int)$summary['belum_hari_ini']; ?> sesi hari ini belum diisi</span>
		<?php endif; ?>
	</div>
</div>

<!-- Tabel Rekap Jurnal KBM Per Sesi -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
		<div>
			<h3 class="text-base font-bold text-[#0F172A]">Daftar Jurnal KBM per Sesi</h3>
			<p class="text-xs text-[#475569] mt-1">
				Jam pelajaran berurutan untuk guru, kelas, dan mapel yang sama digabung dalam satu baris sesi.
			</p>
		</div>
		<span class="text-xs text-[#475569] font-medium whitespace-nowrap">
			<?php echo (int)$total_rows; ?> sesi
		</span>
	</div>

	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4">Tanggal &amp; Jam</th>
					<th class="py-3 px-4">Kelas &amp; Mapel</th>
					<th class="py-3 px-4">Guru</th>
					<th class="py-3 px-4">Materi &amp; Status</th>
					<th class="py-3 px-4 text-center">H / S / I / A</th>
					<th class="py-3 px-4 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($sessions)): ?>
					<tr>
						<td colspan="6" class="p-0">
							<?php echo ui_empty_state('Tidak ada data sesi jurnal KBM untuk filter yang dipilih.', '', 'book'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($sessions as $sesi): ?>
						<?php
							$koreksi_qs = http_build_query(array(
								'tanggal'      => $sesi->tanggal,
								'jadwal_ids'   => $sesi->jadwal_ids_csv,
								'return_query' => $return_query,
							));
							$koreksi_url = site_url('admin/rekap-jurnal/koreksi?' . $koreksi_qs);

							if ($sesi->rekap_status === 'terisi')
							{
								$status_badge = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Terisi</span>';
							}
							elseif ($sesi->rekap_status === 'sebagian')
							{
								$status_badge = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A] whitespace-nowrap">Sebagian (' . (int)$sesi->jumlah_terisi . '/' . (int)$sesi->jumlah_jam . ')</span>';
							}
							elseif ($sesi->rekap_status === 'kosong')
							{
								$status_badge = ui_badge('alpa', 'Jurnal kosong');
							}
							else
							{
								$status_badge = ui_badge('belum_absen', 'Belum diisi');
							}
						?>
						<tr class="hover:bg-[#E0F2FE]/50 transition cursor-pointer"
							onclick="bukaDetailSesiJurnal('<?php echo html_escape($sesi->tanggal); ?>', '<?php echo html_escape($sesi->jadwal_ids_csv); ?>')">
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="font-bold text-[#0F172A] block text-xs sm:text-sm">
									<?php echo html_escape(tanggal_indonesia($sesi->tanggal, FALSE)); ?>
								</span>
								<span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-[#006CA8] text-white text-[11px] font-bold">
									<?php echo html_escape($sesi->jam_label); ?>
								</span>
							</td>
							<td class="py-3.5 px-4">
								<span class="font-bold text-[#0F172A] block">
									Kelas <?php echo html_escape($sesi->kelas_nama); ?>
								</span>
								<span class="text-xs text-[#475569] block mt-1">
									<?php echo html_escape($sesi->mapel_nama); ?>
								</span>
							</td>
							<td class="py-3.5 px-4">
								<span class="font-semibold text-[#0F172A] block">
									<?php echo html_escape($sesi->guru_nama); ?>
								</span>
								<?php if ( ! empty($sesi->is_pengganti)): ?>
									<span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
										Pengganti <?php echo ! empty($sesi->guru_asli_nama) ? html_escape($sesi->guru_asli_nama) : ''; ?>
									</span>
									<?php if ( ! empty($sesi->keterangan_pengganti)): ?>
										<span class="block text-[11px] text-[#475569] mt-1">
											<?php echo html_escape($sesi->keterangan_pengganti); ?>
										</span>
									<?php endif; ?>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 max-w-[240px]">
								<div class="flex flex-wrap items-center gap-1.5 mb-1">
									<?php echo $status_badge; ?>
									<?php if ( ! empty($sesi->diubah_oleh_admin)): ?>
										<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
											Koreksi Admin
										</span>
									<?php endif; ?>
								</div>
								<?php if ($sesi->jumlah_terisi > 0 && trim((string)$sesi->materi) !== ''): ?>
									<p class="text-xs text-[#475569] line-clamp-2">
										<?php echo html_escape($sesi->materi); ?>
									</p>
								<?php else: ?>
									<p class="text-xs text-[#64748B]">
										Tidak ada catatan materi.
									</p>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php if ($sesi->jumlah_terisi > 0): ?>
									<div class="inline-flex items-center gap-1 text-[11px] font-bold">
										<span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">H: <?php echo (int)$sesi->total_h; ?></span>
										<span class="px-2 py-0.5 rounded-md bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">S: <?php echo (int)$sesi->total_s; ?></span>
										<span class="px-2 py-0.5 rounded-md bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">I: <?php echo (int)$sesi->total_i; ?></span>
										<span class="px-2 py-0.5 rounded-md bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">A: <?php echo (int)$sesi->total_a; ?></span>
									</div>
								<?php else: ?>
									<span class="text-xs text-[#64748B]">-</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap">
								<div class="inline-flex items-center gap-1.5" onclick="event.stopPropagation();">
									<button type="button"
											onclick="bukaDetailSesiJurnal('<?php echo html_escape($sesi->tanggal); ?>', '<?php echo html_escape($sesi->jadwal_ids_csv); ?>')"
											class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] transition">
										Rincian
									</button>
									<?php if ($sesi->tanggal <= date('Y-m-d')): ?>
										<a href="<?php echo html_escape($koreksi_url); ?>"
										   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-[#BAE6FD] bg-[#E0F2FE] hover:bg-[#BAE6FD] text-xs font-semibold text-[#0C4A6E] transition">
											<?php echo ui_icon('edit', 'w-3.5 h-3.5'); ?>
											<span>Koreksi</span>
										</a>
									<?php endif; ?>
								</div>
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
		'base_url'     => site_url('admin/rekap-jurnal'),
		'query_params' => $query_params,
	)); ?>
</div>

<?php
$detail_modal_body = '
<div id="rj-detail-loading" class="py-8 text-center">
	<div class="w-8 h-8 rounded-full border-2 border-[#006CA8] border-t-white animate-spin mx-auto mb-3"></div>
	<p class="text-xs text-[#475569]">Memuat rincian sesi jurnal...</p>
</div>
<div id="rj-detail-content" class="hidden space-y-5"></div>';

$detail_modal_footer = '
<div class="w-full flex items-center justify-between gap-2">
	<a id="rj-modal-koreksi-btn" href="#" class="hidden h-10 px-4 rounded-xl bg-[#006CA8] hover:bg-[#00598A] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
		' . ui_icon('edit', 'w-4 h-4 text-white') . '
		<span>Koreksi Jurnal</span>
	</a>
	<button type="button" onclick="uiCloseModal(\'modal-detail-jurnal\')" class="ml-auto h-10 px-4 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] transition">
		Tutup
	</button>
</div>';

echo ui_modal('modal-detail-jurnal', 'Rincian Sesi Jurnal KBM', $detail_modal_body, $detail_modal_footer, 'lg');
?>

<script>
const rjReturnQuery = "<?php echo addslashes($return_query); ?>";
const rjToday = "<?php echo date('Y-m-d'); ?>";

function rjEscapeHtml(str) {
	if (str === null || str === undefined) return '';
	var div = document.createElement('div');
	div.textContent = String(str);
	return div.innerHTML;
}

function rjStatusPil(statusCode, label) {
	if (statusCode === 'terisi') {
		return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">' + rjEscapeHtml(label) + '</span>';
	}
	if (statusCode === 'sebagian') {
		return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">' + rjEscapeHtml(label) + '</span>';
	}
	if (statusCode === 'kosong') {
		return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">' + rjEscapeHtml(label) + '</span>';
	}
	return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-[#475569] border border-gray-200">' + rjEscapeHtml(label) + '</span>';
}

function renderStatusStudentsCard(title, items, badgeClass, emptyText) {
	var html = '<div class="border border-[#E2E8F0] rounded-xl p-3.5 bg-white">';
	html += '<div class="flex items-center justify-between gap-2 mb-2">';
	html += '<span class="text-xs font-bold text-[#0F172A]">' + rjEscapeHtml(title) + '</span>';
	html += '<span class="px-2 py-0.5 rounded-full text-xs font-bold border ' + badgeClass + '">' + items.length + ' siswa</span>';
	html += '</div>';

	if (!items.length) {
		html += '<p class="text-xs text-[#64748B]">' + rjEscapeHtml(emptyText) + '</p>';
	} else {
		html += '<div class="flex flex-wrap gap-1.5">';
		for (var i = 0; i < items.length; i++) {
			var ket = items[i].keterangan ? ' (' + items[i].keterangan + ')' : '';
			html += '<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A]">' + rjEscapeHtml(items[i].nama + ket) + '</span>';
		}
		html += '</div>';
	}
	html += '</div>';
	return html;
}

function bukaDetailSesiJurnal(tanggal, jadwalIdsCsv) {
	var loadingEl = document.getElementById('rj-detail-loading');
	var contentEl = document.getElementById('rj-detail-content');
	var koreksiBtn = document.getElementById('rj-modal-koreksi-btn');

	if (loadingEl) loadingEl.classList.remove('hidden');
	if (contentEl) {
		contentEl.classList.add('hidden');
		contentEl.innerHTML = '';
	}
	if (koreksiBtn) {
		koreksiBtn.classList.add('hidden');
	}

	uiOpenModal('modal-detail-jurnal');

	var url = "<?php echo site_url('admin/rekap-jurnal/detail'); ?>?tanggal=" + encodeURIComponent(tanggal) + "&jadwal_ids=" + encodeURIComponent(jadwalIdsCsv);

	fetch(url, {
		headers: { 'X-Requested-With': 'XMLHttpRequest' }
	})
	.then(function(res) { return res.json(); })
	.then(function(resp) {
		if (loadingEl) loadingEl.classList.add('hidden');
		if (!resp || !resp.success) {
			contentEl.innerHTML = '<div class="p-4 rounded-xl bg-[#FEE2E2] border border-[#FECACA] text-sm text-[#7F1D1D]">' + rjEscapeHtml(resp && resp.message ? resp.message : 'Gagal memuat detail jurnal.') + '</div>';
			contentEl.classList.remove('hidden');
			return;
		}

		var d = resp.data;
		if (koreksiBtn && d.tanggal <= rjToday) {
			var kUrl = "<?php echo site_url('admin/rekap-jurnal/koreksi'); ?>?tanggal=" + encodeURIComponent(d.tanggal) + "&jadwal_ids=" + encodeURIComponent(d.jadwal_ids_csv);
			if (rjReturnQuery) kUrl += "&return_query=" + encodeURIComponent(rjReturnQuery);
			koreksiBtn.setAttribute('href', kUrl);
			koreksiBtn.classList.remove('hidden');
		}

		var html = '';

		// Ringkasan Sesi
		html += '<div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2">';
		html += '  <div class="flex flex-wrap items-center justify-between gap-2">';
		html += '    <div class="flex flex-wrap items-center gap-2">';
		html += '      <span class="px-2.5 py-1 rounded-md bg-[#006CA8] text-white text-xs font-bold">' + rjEscapeHtml(d.jam_label) + '</span>';
		html += '      <span class="text-sm font-bold text-[#0F172A]">Kelas ' + rjEscapeHtml(d.kelas_nama) + '</span>';
		html += '      <span class="text-xs text-[#475569]">&bull; ' + rjEscapeHtml(d.tanggal_indo) + '</span>';
		html += '    </div>';
		html += '    <div class="flex items-center gap-1.5">' + rjStatusPil(d.status_sesi, d.status_sesi_label) + '</div>';
		html += '  </div>';
		html += '  <div>';
		html += '    <p class="text-sm font-bold text-[#0F172A]">' + rjEscapeHtml(d.mapel_nama) + '</p>';
		html += '    <p class="text-xs text-[#475569] mt-1">Guru: <strong class="text-[#0F172A]">' + rjEscapeHtml(d.guru_nama) + '</strong></p>';
		if (d.is_pengganti) {
			html += '<p class="text-xs text-[#78350F] mt-1">Menggantikan: <strong>' + rjEscapeHtml(d.guru_asli_nama || '-') + '</strong>' + (d.keterangan_pengganti ? ' (' + rjEscapeHtml(d.keterangan_pengganti) + ')' : '') + '</p>';
		}
		if (d.diubah_oleh_admin) {
			html += '<span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">Sudah Dikoreksi Admin</span>';
		}
		html += '  </div>';
		html += '</div>';

		// Materi & Catatan
		if (d.materi) {
			html += '<div class="border border-[#E2E8F0] rounded-xl p-4 bg-white space-y-2">';
			html += '  <div><span class="text-xs font-bold text-[#475569] uppercase">Materi Pembelajaran</span><p class="text-sm text-[#0F172A] mt-1 whitespace-pre-wrap">' + rjEscapeHtml(d.materi) + '</p></div>';
			if (d.catatan) {
				html += '  <div class="pt-2 border-t border-[#E2E8F0]"><span class="text-xs font-bold text-[#475569] uppercase">Catatan KBM</span><p class="text-xs text-[#475569] mt-1 whitespace-pre-wrap">' + rjEscapeHtml(d.catatan) + '</p></div>';
			}
			html += '</div>';
		}

		// Rincian Per Jam
		html += '<div>';
		html += '  <h4 class="text-xs font-bold text-[#475569] uppercase mb-2">Rincian Per Jam Pelajaran</h4>';
		html += '  <div class="border border-[#E2E8F0] rounded-xl divide-y divide-[#E2E8F0] bg-white">';
		for (var i = 0; i < d.slots.length; i++) {
			var sl = d.slots[i];
			html += '<div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">';
			html += '  <div class="min-w-0">';
			html += '    <div class="flex items-center gap-2 flex-wrap">';
			html += '      <span class="text-xs font-bold text-[#0F172A]">Jam ke-' + sl.jam_ke + '</span>';
			html += sl.is_filled
				? '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Terisi</span>'
				: '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">' + rjEscapeHtml(sl.status_label) + '</span>';
			if (sl.diubah_oleh_admin) {
				html += '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">Koreksi Admin</span>';
			}
			html += '    </div>';
			if (sl.is_filled && sl.materi) {
				html += '<p class="text-xs text-[#475569] mt-1">' + rjEscapeHtml(sl.materi) + '</p>';
			}
			html += '  </div>';
			html += '  <div class="text-[11px] text-[#64748B] whitespace-nowrap">';
			if (sl.diubah_pada) {
				html += 'Diubah: ' + rjEscapeHtml(sl.diubah_pada);
			} else if (sl.dibuat_pada) {
				html += 'Diisi: ' + rjEscapeHtml(sl.dibuat_pada);
			} else {
				html += 'Belum ada jurnal';
			}
			html += '  </div>';
			html += '</div>';
		}
		html += '  </div>';
		html += '</div>';

		// Kehadiran Siswa per Status
		html += '<div>';
		html += '  <h4 class="text-xs font-bold text-[#475569] uppercase mb-2">Daftar Nama Siswa per Status Kehadiran</h4>';
		if (d.counts.total > 0) {
			html += '  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">';
			html += renderStatusStudentsCard('Hadir (H)', d.siswa_grouped.H, 'bg-emerald-50 text-emerald-700 border-emerald-200', 'Tidak ada siswa berstatus Hadir.');
			html += renderStatusStudentsCard('Sakit (S)', d.siswa_grouped.S, 'bg-[#FEF3C7] text-[#78350F] border-[#FDE68A]', 'Tidak ada siswa yang Sakit.');
			html += renderStatusStudentsCard('Izin (I)', d.siswa_grouped.I, 'bg-[#E0F2FE] text-[#0C4A6E] border-[#BAE6FD]', 'Tidak ada siswa yang Izin.');
			html += renderStatusStudentsCard('Alpa (A)', d.siswa_grouped.A, 'bg-[#FEE2E2] text-[#7F1D1D] border-[#FECACA]', 'Tidak ada siswa yang Alpa.');
			html += '  </div>';
		} else {
			html += '<div class="border border-[#E2E8F0] rounded-xl p-4 bg-[#F8FAFC]">';
			html += '<p class="text-xs font-medium text-[#475569] mb-2">Belum ada catatan absensi siswa pada jurnal ini. Daftar siswa terdaftar pada tanggal tersebut (' + d.siswa_terdaftar.length + ' siswa):</p>';
			if (d.siswa_terdaftar.length) {
				html += '<div class="flex flex-wrap gap-1.5">';
				for (var sIdx = 0; sIdx < d.siswa_terdaftar.length; sIdx++) {
					html += '<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs bg-white border border-[#E2E8F0] text-[#0F172A]">' + rjEscapeHtml(d.siswa_terdaftar[sIdx].nama) + '</span>';
				}
				html += '</div>';
			} else {
				html += '<p class="text-xs text-[#64748B]">Tidak ada siswa tercatat di kelas pada tanggal ini.</p>';
			}
			html += '</div>';
		}
		html += '</div>';

		contentEl.innerHTML = html;
		contentEl.classList.remove('hidden');
	})
	.catch(function() {
		if (loadingEl) loadingEl.classList.add('hidden');
		contentEl.innerHTML = '<div class="p-4 rounded-xl bg-[#FEE2E2] border border-[#FECACA] text-sm text-[#7F1D1D]">Gagal terhubung ke server saat memuat rincian sesi.</div>';
		contentEl.classList.remove('hidden');
	});
}
</script>
