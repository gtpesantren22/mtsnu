<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Kehadiran Siswa Harian (Area Admin)
 * Sesuai ATURAN_INDUK.md Bagian 11 & 12 dan DATABASE.md:
 * - Pemilih tanggal (default hari ini), filter kelas, pencarian nama/NIS
 * - 6 Kartu angka ringkas: Hadir, Terlambat, Izin, Sakit, Alpa, Belum Datang
 * - Alpa dihitung pada tanggal lampau; hari ini berstatus Belum Datang
 * - Hari libur dan non-kerja tidak dihitung alpa dan tampil dengan keterangan
 * - Modal Ubah (md): status, jam datang, jam pulang, keterangan
 * - Dicatat di Activity_log
 */

$csrf_name    = $this->security->get_csrf_token_name();
$csrf_hash    = $this->security->get_csrf_hash();
$today_str    = date('Y-m-d');
$tanggal_indo = tanggal_indonesia($tanggal, TRUE);
?>

<!-- Flash Message Notifikasi -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('warning_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('warning_msg'), 'warning'); ?>
<?php endif; ?>

<!-- Informasi Status Hari Libur / Bukan Hari Kerja -->
<?php if (!empty($summary['is_holiday'])): ?>
	<?php echo ui_alert('Tanggal ' . $tanggal_indo . ' merupakan ' . $summary['keterangan_libur'] . '. Siswa tidak dihitung alpa pada hari ini.', 'warning'); ?>
<?php endif; ?>

<!-- ==============================================================
     1. KARTU ANGKA RINGKAS (6 Kartu: Hadir, Terlambat, Izin, Sakit, Alpa, Belum Datang)
     ============================================================== -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
	<!-- Hadir -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Hadir Tepat</span>
		<p class="text-2xl sm:text-3xl font-bold text-emerald-600"><?php echo (int)$summary['hadir']; ?></p>
	</div>

	<!-- Terlambat -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Terlambat</span>
		<p class="text-2xl sm:text-3xl font-bold <?php echo ((int)$summary['terlambat'] > 0) ? 'text-amber-600' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$summary['terlambat']; ?>
		</p>
	</div>

	<!-- Izin -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Izin</span>
		<p class="text-2xl sm:text-3xl font-bold <?php echo ((int)$summary['izin'] > 0) ? 'text-blue-600' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$summary['izin']; ?>
		</p>
	</div>

	<!-- Sakit -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Sakit</span>
		<p class="text-2xl sm:text-3xl font-bold <?php echo ((int)$summary['sakit'] > 0) ? 'text-purple-600' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$summary['sakit']; ?>
		</p>
	</div>

	<!-- Alpa (Tanggal Lampau) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Alpa</span>
		<p class="text-2xl sm:text-3xl font-bold <?php echo ((int)$summary['alpa'] > 0) ? 'text-rose-600' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$summary['alpa']; ?>
		</p>
	</div>

	<!-- Belum Datang (Hari Ini) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 shadow-sm text-center">
		<span class="text-xs font-semibold text-[#475569] block mb-1">Belum Datang</span>
		<p class="text-2xl sm:text-3xl font-bold <?php echo ((int)$summary['belum_datang'] > 0) ? 'text-slate-600' : 'text-[#0F172A]'; ?>">
			<?php echo (int)$summary['belum_datang']; ?>
		</p>
	</div>
</div>

<!-- ==============================================================
     2. KONTAINER UTAMA: TABEL DAN TOOLBAR FILTER
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar: Satu Baris (Pencarian + Tanggal + Kelas + Cari + Reset) -->
	<form method="get" action="<?php echo site_url('admin/kehadiran-siswa'); ?>" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Satu Pencarian Nama / NIS -->
		<div class="flex-1 min-w-0">
			<?php echo ui_input_icon('q', 'Cari nama atau NIS siswa...', $q, 'search'); ?>
		</div>

		<!-- Pemilih Tanggal (Default Hari Ini) -->
		<div class="flex-shrink-0">
			<label for="filter-tanggal" class="sr-only">Tanggal Kehadiran</label>
			<input type="date"
				   id="filter-tanggal"
				   name="tanggal"
				   value="<?php echo html_escape($tanggal); ?>"
				   onchange="this.form.submit()"
				   class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
		</div>

		<!-- Filter Kelas -->
		<div class="flex-shrink-0">
			<label for="filter-kelas" class="sr-only">Filter Kelas</label>
			<select id="filter-kelas"
					name="kelas"
					onchange="this.form.submit()"
					class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<option value="">Semua Kelas</option>
				<?php foreach ($all_kelas as $k): ?>
					<option value="<?php echo (int)$k->id; ?>" <?php echo ($kelas_filter == $k->id) ? 'selected' : ''; ?>>
						Kelas <?php echo html_escape($k->nama); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<!-- Tombol Cari -->
		<div class="flex-shrink-0">
			<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
				Cari
			</button>
		</div>

		<!-- Tombol Reset -->
		<?php if ($q !== '' || $kelas_filter > 0 || $tanggal !== $today_str): ?>
			<div class="flex-shrink-0">
				<a href="<?php echo site_url('admin/kehadiran-siswa'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Kembali ke Hari Ini & Semua Kelas">
					Reset
				</a>
			</div>
		<?php endif; ?>
	</form>

	<!-- Tabel Responsif Ringkas -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Nama Siswa</th>
					<th class="py-3 px-4 w-32">Kelas</th>
					<th class="py-3 px-4 w-36 text-center">Status</th>
					<th class="py-3 px-4 w-28 text-center">Jam Datang</th>
					<th class="py-3 px-4 w-28 text-center">Jam Pulang</th>
					<th class="py-3 px-4 w-24 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_siswa)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada data siswa aktif yang terdaftar di kelas pada tanggal ini.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_siswa as $s): ?>
						<?php
							// Tentukan status tampilan
							$status_badge = '';
							if (!empty($s->absensi_status))
							{
								$status_badge = ui_badge($s->absensi_status);
							}
							elseif (!empty($summary['is_holiday']))
							{
								$status_badge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">Libur / Non-Kerja</span>';
							}
							elseif ($tanggal === $today_str)
							{
								$status_badge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300">Belum Datang</span>';
							}
							elseif ($tanggal < $today_str)
							{
								$status_badge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">Alpa</span>';
							}
							else
							{
								$status_badge = '<span class="text-xs text-gray-400 italic">-</span>';
							}

							$jam_datang_disp = !empty($s->jam_datang) ? substr($s->jam_datang, 0, 5) : '-';
							$jam_pulang_disp = !empty($s->jam_pulang) ? substr($s->jam_pulang, 0, 5) : '-';
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-2">
									<span class="font-semibold text-sm text-[#0F172A]"><?php echo html_escape($s->nama); ?></span>
									<span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded bg-gray-100 text-[#475569]">
										<?php echo ($s->jk === 'P') ? 'P' : 'L'; ?>
									</span>
								</div>
								<div class="text-[11px] text-[#475569] mt-0.5">
									NIS: <?php echo html_escape($s->nis); ?>
									<?php if ($s->nisn): ?>
										&bull; NISN: <?php echo html_escape($s->nisn); ?>
									<?php endif; ?>
								</div>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
									Kelas <?php echo html_escape($s->kelas_nama); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php echo $status_badge; ?>
								<?php if (!empty($s->keterangan)): ?>
									<div class="text-[11px] text-[#64748B] mt-0.5 truncate max-w-xs mx-auto" title="<?php echo html_escape($s->keterangan); ?>">
										<?php echo html_escape($s->keterangan); ?>
									</div>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center text-xs font-semibold text-[#0F172A] whitespace-nowrap">
								<?php echo $jam_datang_disp; ?>
							</td>
							<td class="py-3.5 px-4 text-center text-xs font-semibold text-[#0F172A] whitespace-nowrap">
								<?php echo $jam_pulang_disp; ?>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap">
								<button type="button"
										onclick="openModalUbahSiswa(<?php echo (int)$s->id; ?>)"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2.5 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Status & Jam Kehadiran">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Terstandar -->
	<?php if ($total_pages > 1): ?>
		<div class="mt-4">
			<?php
				$query_params = array();
				if (!empty($tanggal) && $tanggal !== $today_str) $query_params['tanggal'] = $tanggal;
				if (!empty($kelas_filter)) $query_params['kelas'] = $kelas_filter;
				if (!empty($q)) $query_params['q'] = $q;

				$this->load->view('partials/pagination', array(
					'current_page' => $page,
					'total_pages'  => $total_pages,
					'total_rows'   => $total_rows,
					'per_page'     => $limit,
					'base_url'     => site_url('admin/kehadiran-siswa'),
					'page_param'   => 'page',
					'query_params' => $query_params,
				));
			?>
		</div>
	<?php endif; ?>

</div>


<!-- ==============================================================
     3. MODAL UBAH MANUAL KEHADIRAN SISWA (Ukuran md)
     ============================================================== -->
<div id="modal-ubah-siswa" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 hidden backdrop-blur-sm select-none">
	<div class="bg-white rounded-2xl w-full max-w-md flex flex-col max-h-[90dvh] overflow-hidden shadow-2xl border border-[#E2E8F0]">
		<!-- Header Modal -->
		<div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between shrink-0 bg-[#F8FAFC]">
			<div>
				<h3 class="text-base font-bold text-[#0F172A]">Ubah Kehadiran Siswa</h3>
				<p id="modal-siswa-subinfo" class="text-xs text-[#475569] mt-0.5">Memuat data siswa...</p>
			</div>
			<button type="button" onclick="closeModalUbahSiswa()" class="text-[#64748B] hover:text-[#0F172A] p-1 rounded-lg hover:bg-gray-200 transition">
				<?php echo ui_icon('x', 'w-5 h-5'); ?>
			</button>
		</div>

		<!-- Form Ubah -->
		<form method="post" action="<?php echo site_url('admin/kehadiran-siswa/simpan'); ?>" class="flex flex-col flex-1 min-h-0">
			<input type="hidden" name="<?php echo $csrf_name; ?>" value="<?php echo $csrf_hash; ?>">
			<input type="hidden" id="ubah-siswa-id" name="siswa_id" value="">
			<input type="hidden" id="ubah-kelas-id" name="kelas_id" value="">
			<input type="hidden" id="ubah-tanggal" name="tanggal" value="<?php echo html_escape($tanggal); ?>">
			<input type="hidden" name="kelas_flt" value="<?php echo (int)$kelas_filter; ?>">
			<input type="hidden" name="q_flt" value="<?php echo html_escape($q); ?>">
			<input type="hidden" name="page_flt" value="<?php echo (int)$page; ?>">

			<!-- Konten Form Bergulir -->
			<div class="p-6 space-y-4 flex-1 overflow-y-auto">
				<!-- Pilihan Status Kehadiran -->
				<div>
					<label for="ubah-status" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Status Kehadiran <span class="text-red-500">*</span>
					</label>
					<select id="ubah-status"
							name="status"
							required
							class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<option value="hadir">Hadir (Tepat Waktu)</option>
						<option value="terlambat">Terlambat</option>
						<option value="izin">Izin</option>
						<option value="sakit">Sakit</option>
					</select>
				</div>

				<!-- Jam Datang & Jam Pulang (Grid 2 Kolom) -->
				<div class="grid grid-cols-2 gap-3">
					<div>
						<label for="ubah-jam-datang" class="block text-sm font-medium text-[#0F172A] mb-1.5">
							Jam Datang
						</label>
						<input type="time"
							   id="ubah-jam-datang"
							   name="jam_datang"
							   class="w-full h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					</div>
					<div>
						<label for="ubah-jam-pulang" class="block text-sm font-medium text-[#0F172A] mb-1.5">
							Jam Pulang
						</label>
						<input type="time"
							   id="ubah-jam-pulang"
							   name="jam_pulang"
							   class="w-full h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
					</div>
				</div>

				<!-- Keterangan Tambahan -->
				<div>
					<label for="ubah-keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Keterangan (Opsional)
					</label>
					<textarea id="ubah-keterangan"
							  name="keterangan"
							  rows="2"
							  placeholder="Catatan izin, surat dokter, atau alasan koreksi..."
							  class="w-full p-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition"></textarea>
				</div>
			</div>

			<!-- Footer Modal -->
			<div class="px-6 py-3.5 bg-[#F8FAFC] border-t border-[#E2E8F0] flex items-center justify-end gap-3 shrink-0">
				<button type="button"
						onclick="closeModalUbahSiswa()"
						class="h-12 sm:h-[42px] px-4 rounded-xl border border-[#64748B] text-sm font-medium text-[#0F172A] hover:bg-gray-100 transition">
					Batal
				</button>
				<button type="submit"
						class="h-12 sm:h-[42px] px-5 rounded-xl bg-[#006CA8] hover:bg-[#00598A] text-white text-sm font-medium shadow-sm transition">
					Simpan Perubahan
				</button>
			</div>
		</form>
	</div>
</div>

<script>
/**
 * Buka modal ubah kehadiran siswa dengan fetch JSON data siswa
 */
function openModalUbahSiswa(siswaId) {
	const tanggal = document.getElementById('ubah-tanggal').value;
	const modal = document.getElementById('modal-ubah-siswa');
	const subinfo = document.getElementById('modal-siswa-subinfo');

	modal.classList.remove('hidden');
	document.body.classList.add('overflow-hidden');
	subinfo.textContent = 'Memuat data...';

	fetch(`<?php echo site_url('admin/kehadiran-siswa/get-json/'); ?>${siswaId}?tanggal=${tanggal}`)
		.then(res => res.json())
		.then(res => {
			if (res.success && res.data) {
				const d = res.data;
				document.getElementById('ubah-siswa-id').value = d.siswa_id;
				document.getElementById('ubah-kelas-id').value = d.kelas_id;
				document.getElementById('ubah-status').value = d.status || 'hadir';
				document.getElementById('ubah-jam-datang').value = d.jam_datang || '';
				document.getElementById('ubah-jam-pulang').value = d.jam_pulang || '';
				document.getElementById('ubah-keterangan').value = d.keterangan || '';
				subinfo.textContent = `${d.nama} (${d.kelas_nama}) &bull; ${d.tanggal}`;
			} else {
				alert(res.message || 'Gagal memuat data siswa.');
				closeModalUbahSiswa();
			}
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan memuat data.');
			closeModalUbahSiswa();
		});
}

function closeModalUbahSiswa() {
	const modal = document.getElementById('modal-ubah-siswa');
	modal.classList.add('hidden');
	document.body.classList.remove('overflow-hidden');
}

// Tutup modal jika klik di luar box
document.getElementById('modal-ubah-siswa').addEventListener('click', function(e) {
	if (e.target === this) {
		closeModalUbahSiswa();
	}
});
</script>
