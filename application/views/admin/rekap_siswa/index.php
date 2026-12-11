<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Rekapitulasi Kehadiran Siswa (Area Admin)
 * Sesuai ATURAN_INDUK.md Bagian 11 & 12 dan DATABASE.md:
 * - Rentang tanggal, filter kelas, satu pencarian nama/NIS
 * - Tabel ringkasan per siswa: Hadir, Terlambat, Izin, Sakit, Alpa, Total Hari Kerja
 * - Klik nama untuk melihat modal detail kehadiran per tanggal
 * - Satu kontrol Ekspor (Cetak dan Excel)
 */

$tgl_mulai   = html_escape($filters['tgl_mulai']);
$tgl_selesai = html_escape($filters['tgl_selesai']);
$kelas_id    = (int)$filters['kelas_id'];
$q           = html_escape($filters['q']);
?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar: Form Rentang Tanggal + Filter Kelas + Pencarian + Satu Kontrol Ekspor -->
	<div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 mb-6 w-full">
		<form method="get" action="<?php echo site_url('admin/rekap-siswa'); ?>" class="flex-1 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
			<!-- Rentang Tanggal: Dari -->
			<div class="flex items-center gap-1.5">
				<span class="text-xs font-semibold text-[#475569] whitespace-nowrap">Dari:</span>
				<input type="date"
					   name="tgl_mulai"
					   value="<?php echo $tgl_mulai; ?>"
					   class="h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
			</div>

			<!-- Rentang Tanggal: Sampai -->
			<div class="flex items-center gap-1.5">
				<span class="text-xs font-semibold text-[#475569] whitespace-nowrap">Sampai:</span>
				<input type="date"
					   name="tgl_selesai"
					   value="<?php echo $tgl_selesai; ?>"
					   class="h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
			</div>

			<!-- Filter Kelas -->
			<div>
				<select name="kelas" class="h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					<option value="">Semua Kelas</option>
					<?php foreach ($all_kelas as $k): ?>
						<option value="<?php echo (int)$k->id; ?>" <?php echo ($kelas_id == $k->id) ? 'selected' : ''; ?>>
							Kelas <?php echo html_escape($k->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Satu Kolom Pencarian -->
			<div class="flex-1 min-w-[180px]">
				<?php echo ui_input_icon('q', 'Cari nama atau NIS siswa...', $q, 'search'); ?>
			</div>

			<div class="flex items-center gap-2 flex-shrink-0">
				<button type="submit" class="h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Terapkan
				</button>
				<?php if ($kelas_id > 0 || $q !== '' || $tgl_mulai !== date('Y-m-01') || $tgl_selesai !== date('Y-m-d')): ?>
					<a href="<?php echo site_url('admin/rekap-siswa'); ?>" class="h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Filter">
						Reset
					</a>
				<?php endif; ?>
			</div>
		</form>

		<!-- Satu Kontrol Ekspor (Cetak & Excel) -->
		<div class="flex items-center gap-2 flex-shrink-0">
			<a href="<?php echo $cetak_url; ?>"
			   target="_blank"
			   class="h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] hover:bg-[#F8FAFC] text-[#0F172A] rounded-xl text-sm font-medium inline-flex items-center gap-2 transition"
			   title="Cetak Laporan Siap Print">
				<?php echo ui_icon('printer', 'w-4 h-4 text-[#006CA8]'); ?>
				<span>Cetak</span>
			</a>

			<a href="<?php echo $excel_url; ?>"
			   class="h-12 sm:h-[42px] px-4 bg-[#006CA8] hover:bg-[#00598A] text-white rounded-xl text-sm font-medium inline-flex items-center gap-2 shadow-sm transition"
			   title="Ekspor ke Excel (CSV)">
				<?php echo ui_icon('download', 'w-4 h-4'); ?>
				<span>Excel</span>
			</a>
		</div>
	</div>

	<!-- Tabel Ringkasan per Siswa -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Nama Siswa</th>
					<th class="py-3 px-4 w-28">Kelas</th>
					<th class="py-3 px-3 w-20 text-center">Hadir</th>
					<th class="py-3 px-3 w-24 text-center">Terlambat</th>
					<th class="py-3 px-3 w-20 text-center">Izin</th>
					<th class="py-3 px-3 w-20 text-center">Sakit</th>
					<th class="py-3 px-3 w-20 text-center">Alpa</th>
					<th class="py-3 px-4 w-28 text-center">Total Hari Kerja</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="9" class="p-0">
							<?php echo ui_empty_state('Tidak ada data rekapitulasi siswa yang cocok dengan filter.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($rows as $r): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4">
								<button type="button"
										onclick="openDetailModal(<?php echo (int)$r->id; ?>, '<?php echo html_escape(addslashes($r->nama)); ?>', '<?php echo html_escape(addslashes($r->kelas_nama)); ?>')"
										class="font-semibold text-sm text-[#006CA8] hover:text-[#00598A] hover:underline text-left"
										title="Klik untuk melihat rincian kehadiran per tanggal">
									<?php echo html_escape($r->nama); ?>
								</button>
								<div class="text-[11px] text-[#475569] mt-0.5">
									NIS: <?php echo html_escape($r->nis); ?>
								</div>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
									Kelas <?php echo html_escape($r->kelas_nama); ?>
								</span>
							</td>
							<td class="py-3.5 px-3 text-center font-bold text-emerald-600">
								<?php echo (int)$r->hadir; ?>
							</td>
							<td class="py-3.5 px-3 text-center font-bold <?php echo ((int)$r->terlambat > 0) ? 'text-amber-600' : 'text-[#475569]'; ?>">
								<?php echo (int)$r->terlambat; ?>
							</td>
							<td class="py-3.5 px-3 text-center font-bold <?php echo ((int)$r->izin > 0) ? 'text-blue-600' : 'text-[#475569]'; ?>">
								<?php echo (int)$r->izin; ?>
							</td>
							<td class="py-3.5 px-3 text-center font-bold <?php echo ((int)$r->sakit > 0) ? 'text-purple-600' : 'text-[#475569]'; ?>">
								<?php echo (int)$r->sakit; ?>
							</td>
							<td class="py-3.5 px-3 text-center font-bold <?php echo ((int)$r->alpa > 0) ? 'text-rose-600' : 'text-[#475569]'; ?>">
								<?php echo (int)$r->alpa; ?>
							</td>
							<td class="py-3.5 px-4 text-center text-xs font-semibold text-[#0F172A]">
								<?php echo (int)$r->total_hari_kerja; ?> hari
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination -->
	<?php if ($total_pages > 1): ?>
		<div class="mt-4">
			<?php
				$query_params = array(
					'tgl_mulai'   => $filters['tgl_mulai'],
					'tgl_selesai' => $filters['tgl_selesai'],
				);
				if ($filters['kelas_id'] > 0) $query_params['kelas'] = $filters['kelas_id'];
				if (!empty($filters['q'])) $query_params['q'] = $filters['q'];

				$this->load->view('partials/pagination', array(
					'current_page' => $page,
					'total_pages'  => $total_pages,
					'total_rows'   => $total_rows,
					'per_page'     => $limit,
					'base_url'     => site_url('admin/rekap-siswa'),
					'page_param'   => 'page',
					'query_params' => $query_params,
				));
			?>
		</div>
	<?php endif; ?>

</div>


<!-- ==============================================================
     MODAL DETAIL KEHADIRAN SISWA PER TANGGAL (Ukuran lg)
     ============================================================== -->
<div id="modal-detail-siswa" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 hidden backdrop-blur-sm select-none">
	<div class="bg-white rounded-2xl w-full max-w-2xl flex flex-col max-h-[90dvh] overflow-hidden shadow-2xl border border-[#E2E8F0]">
		<!-- Header Modal -->
		<div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between shrink-0 bg-[#F8FAFC]">
			<div>
				<h3 id="modal-detail-nama" class="text-base font-bold text-[#0F172A]">Rincian Kehadiran Siswa</h3>
				<p id="modal-detail-subinfo" class="text-xs text-[#475569] mt-0.5">Memuat data...</p>
			</div>
			<button type="button" onclick="closeDetailModal()" class="text-[#64748B] hover:text-[#0F172A] p-1 rounded-lg hover:bg-gray-200 transition">
				<?php echo ui_icon('x', 'w-5 h-5'); ?>
			</button>
		</div>

		<!-- Tabel Detail Bergulir -->
		<div class="p-6 flex-1 overflow-y-auto min-h-0">
			<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
				<table class="w-full text-left border-collapse text-xs">
					<thead>
						<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] font-bold text-[#475569]">
							<th class="py-2.5 px-3 w-10 text-center">No</th>
							<th class="py-2.5 px-3 w-32">Tanggal</th>
							<th class="py-2.5 px-3 w-28 text-center">Status</th>
							<th class="py-2.5 px-3 w-20 text-center">Datang</th>
							<th class="py-2.5 px-3 w-20 text-center">Pulang</th>
							<th class="py-2.5 px-3">Keterangan</th>
						</tr>
					</thead>
					<tbody id="modal-detail-tbody" class="divide-y divide-[#E2E8F0] text-[#0F172A]">
						<tr>
							<td colspan="6" class="py-6 text-center text-gray-400">Memuat rincian tanggal...</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Footer Modal -->
		<div class="px-6 py-3.5 bg-[#F8FAFC] border-t border-[#E2E8F0] flex items-center justify-end shrink-0">
			<button type="button"
					onclick="closeDetailModal()"
					class="h-10 px-4 rounded-xl border border-[#64748B] text-xs font-semibold text-[#0F172A] hover:bg-gray-100 transition">
				Tutup
			</button>
		</div>
	</div>
</div>

<script>
function openDetailModal(siswaId, nama, kelasNama) {
	const modal = document.getElementById('modal-detail-siswa');
	const namaEl = document.getElementById('modal-detail-nama');
	const subEl = document.getElementById('modal-detail-subinfo');
	const tbody = document.getElementById('modal-detail-tbody');

	namaEl.textContent = nama;
	subEl.textContent = `Kelas ${kelasNama} &bull; Periode: <?php echo $tgl_mulai; ?> s.d. <?php echo $tgl_selesai; ?>`;
	tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-gray-400">Memuat rincian tanggal...</td></tr>';

	modal.classList.remove('hidden');
	document.body.classList.add('overflow-hidden');

	fetch(`<?php echo site_url('admin/rekap-siswa/detail/'); ?>${siswaId}?tgl_mulai=<?php echo $tgl_mulai; ?>&tgl_selesai=<?php echo $tgl_selesai; ?>`)
		.then(res => res.json())
		.then(res => {
			if (res.success && res.detail && res.detail.length > 0) {
				let html = '';
				let no = 1;
				res.detail.forEach(d => {
					let badgeClass = 'bg-gray-100 text-gray-700';
					let badgeLabel = d.status.toUpperCase();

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

					const jamD = d.jam_datang ? d.jam_datang.substring(0, 5) : '-';
					const jamP = d.jam_pulang ? d.jam_pulang.substring(0, 5) : '-';

					html += `
						<tr class="hover:bg-[#F8FAFC]">
							<td class="py-2.5 px-3 text-center text-[#475569] font-medium">${no++}</td>
							<td class="py-2.5 px-3 font-medium whitespace-nowrap">${d.tanggal}</td>
							<td class="py-2.5 px-3 text-center">
								<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold ${badgeClass}">
									${badgeLabel}
								</span>
							</td>
							<td class="py-2.5 px-3 text-center">${jamD}</td>
							<td class="py-2.5 px-3 text-center">${jamP}</td>
							<td class="py-2.5 px-3 text-[#475569]">${d.keterangan || '-'}</td>
						</tr>
					`;
				});
				tbody.innerHTML = html;
			} else {
				tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-gray-400">Tidak ada rincian data.</td></tr>';
			}
		})
		.catch(err => {
			console.error(err);
			tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-red-500">Gagal memuat rincian data.</td></tr>';
		});
}

function closeDetailModal() {
	const modal = document.getElementById('modal-detail-siswa');
	modal.classList.add('hidden');
	document.body.classList.remove('overflow-hidden');
}

document.getElementById('modal-detail-siswa').addEventListener('click', function(e) {
	if (e.target === this) {
		closeDetailModal();
	}
});
</script>
