<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Riwayat Notifikasi WhatsApp (Area Admin)
 * Sesuai ATURAN_INDUK.md Bagian 11 & 12:
 * - Filter rentang tanggal, filter status, dan satu pencarian nama siswa
 * - Kolom: Waktu, Siswa, Kelas, Tujuan (disamarkan sebagian), Jenis, Status, Aksi
 * - Keterangan gagal tampil saat baris dibuka atau pada tooltip, bukan kolom tambahan
 * - Aksi Kirim ulang hanya untuk status Gagal dan Tanpa nomor
 * - Tanpa font monospace di tampilan pengguna
 * - Pagination standar
 */

$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
?>

<!-- Flash Message Notifikasi -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('warning_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('warning_msg'), 'warning'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Filter: Rentang Tanggal + Status + Pencarian Nama Siswa -->
	<form method="get" action="<?php echo site_url('admin/notifikasi-wa'); ?>" class="flex flex-col lg:flex-row flex-wrap items-stretch lg:items-center gap-3 mb-6 w-full">
		<!-- Dari Tanggal -->
		<div class="flex items-center gap-1.5">
			<label for="filter-tgl-mulai" class="text-xs font-semibold text-[#475569] whitespace-nowrap">Dari:</label>
			<input type="date"
				   id="filter-tgl-mulai"
				   name="tgl_mulai"
				   value="<?php echo html_escape($tgl_mulai); ?>"
				   class="w-full sm:w-auto h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
		</div>

		<!-- Sampai Tanggal -->
		<div class="flex items-center gap-1.5">
			<label for="filter-tgl-selesai" class="text-xs font-semibold text-[#475569] whitespace-nowrap">Sampai:</label>
			<input type="date"
				   id="filter-tgl-selesai"
				   name="tgl_selesai"
				   value="<?php echo html_escape($tgl_selesai); ?>"
				   class="w-full sm:w-auto h-12 sm:h-[42px] px-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
		</div>

		<!-- Filter Status -->
		<div class="flex-shrink-0">
			<label for="filter-status" class="sr-only">Filter Status</label>
			<select id="filter-status"
					name="status"
					onchange="this.form.submit()"
					class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<option value="">Semua Status</option>
				<option value="menunggu" <?php echo ($status_filter === 'menunggu') ? 'selected' : ''; ?>>Menunggu</option>
				<option value="terkirim" <?php echo ($status_filter === 'terkirim') ? 'selected' : ''; ?>>Terkirim</option>
				<option value="gagal" <?php echo ($status_filter === 'gagal') ? 'selected' : ''; ?>>Gagal</option>
				<option value="tanpa_nomor" <?php echo ($status_filter === 'tanpa_nomor') ? 'selected' : ''; ?>>Tanpa nomor</option>
			</select>
		</div>

		<!-- Satu Kolom Pencarian Nama Siswa -->
		<div class="flex-1 min-w-0 sm:min-w-[200px]">
			<?php echo ui_input_icon('q', 'Cari nama siswa...', $q, 'search'); ?>
		</div>

		<!-- Tombol Terapkan & Reset -->
		<div class="flex items-center gap-2 flex-shrink-0">
			<button type="submit" class="flex-1 sm:flex-initial h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
				Terapkan
			</button>
			<?php if ($status_filter !== '' || $q !== '' || $tgl_mulai !== $default_mulai || $tgl_selesai !== $default_selesai): ?>
				<a href="<?php echo site_url('admin/notifikasi-wa'); ?>" class="flex-1 sm:flex-initial h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium inline-flex items-center justify-center transition">
					Reset
				</a>
			<?php endif; ?>
		</div>
	</form>

	<!-- Tabel Riwayat Notifikasi -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 whitespace-nowrap">Waktu</th>
					<th class="py-3 px-4">Siswa</th>
					<th class="py-3 px-4 whitespace-nowrap">Kelas</th>
					<th class="py-3 px-4 whitespace-nowrap">Tujuan</th>
					<th class="py-3 px-4 text-center whitespace-nowrap">Jenis</th>
					<th class="py-3 px-4 text-center whitespace-nowrap">Status</th>
					<th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada riwayat notifikasi WhatsApp yang cocok dengan filter.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($rows as $r): ?>
						<?php
							$is_rekap_grup = (
								(isset($r->kategori) && $r->kategori === 'rekap_guru')
								|| (isset($r->penerima) && $r->penerima === 'grup')
							);

							$waktu_sumber = ($r->status === 'terkirim' && ! empty($r->dikirim_pada)) ? $r->dikirim_pada : $r->dibuat_pada;
							$waktu_tgl    = $waktu_sumber ? tanggal_indonesia($waktu_sumber, FALSE) : '-';
							$waktu_jam    = $waktu_sumber ? date('H:i', strtotime($waktu_sumber)) . ' WIB' : '';

							if ($r->jenis === 'rekap_pagi')
							{
								$jenis_label = 'Rekap pagi';
							}
							elseif ($r->jenis === 'rekap_sore')
							{
								$jenis_label = 'Rekap sore';
							}
							elseif ($r->jenis === 'pulang')
							{
								$jenis_label = 'Pulang';
							}
							else
							{
								$jenis_label = 'Datang';
							}

							$tujuan_disp = $is_rekap_grup ? 'Grup' : samarkan_nomor_wa($r->tujuan);
							$can_resend  = in_array($r->status, array('gagal', 'tanpa_nomor'), TRUE);
							$has_ket     = ! empty($r->keterangan);

							if ($r->status === 'terkirim')
							{
								$status_pill = ui_badge('success', 'Terkirim');
							}
							elseif ($r->status === 'menunggu' || $r->status === 'diproses')
							{
								$status_label = ($r->status === 'diproses') ? 'Diproses' : 'Menunggu';
								$status_pill  = ui_badge('menunggu', $status_label);
							}
							elseif ($r->status === 'tanpa_nomor')
							{
								$status_pill = ui_badge('non_kerja', 'Tanpa nomor');
							}
							else
							{
								$status_pill = ui_badge('danger', 'Gagal');
							}
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<!-- Waktu -->
							<td class="py-3.5 px-4 whitespace-nowrap">
								<div class="text-xs font-medium text-[#0F172A]"><?php echo html_escape($waktu_tgl); ?></div>
								<?php if ($waktu_jam !== ''): ?>
									<div class="text-[11px] text-[#475569] mt-0.5"><?php echo html_escape($waktu_jam); ?></div>
								<?php endif; ?>
							</td>

							<!-- Siswa / Grup -->
							<td class="py-3.5 px-4">
								<?php if ($is_rekap_grup): ?>
									<div class="font-semibold text-sm text-[#0F172A]">Grup guru</div>
									<?php if (!empty($r->bagian)): ?>
										<div class="text-[11px] text-[#475569] mt-0.5">Bagian <?php echo (int)$r->bagian; ?></div>
									<?php endif; ?>
								<?php else: ?>
									<div class="font-semibold text-sm text-[#0F172A]"><?php echo html_escape($r->siswa_nama); ?></div>
									<div class="text-[11px] text-[#475569] mt-0.5">NIS: <?php echo html_escape($r->siswa_nis); ?></div>
								<?php endif; ?>
							</td>

							<!-- Kelas -->
							<td class="py-3.5 px-4 whitespace-nowrap">
								<?php if (!$is_rekap_grup && !empty($r->kelas_nama)): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
										Kelas <?php echo html_escape($r->kelas_nama); ?>
									</span>
								<?php else: ?>
									<span class="text-xs text-[#475569]">-</span>
								<?php endif; ?>
							</td>

							<!-- Tujuan (Nomor disamarkan / Grup) -->
							<td class="py-3.5 px-4 whitespace-nowrap text-xs font-medium text-[#0F172A]">
								<?php echo html_escape($tujuan_disp); ?>
							</td>

							<!-- Jenis -->
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full leading-none <?php echo in_array($r->jenis, array('pulang', 'rekap_sore'), TRUE) ? 'bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]' : 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]'; ?>">
									<?php echo html_escape($jenis_label); ?>
								</span>
							</td>

							<!-- Status (klik untuk membuka keterangan gagal tanpa menambah kolom) -->
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php if ($has_ket): ?>
									<button type="button"
											onclick="toggleNotifDetail(<?php echo (int)$r->id; ?>)"
											title="<?php echo html_escape($r->keterangan); ?>"
											aria-expanded="false"
											aria-controls="notif-detail-<?php echo (int)$r->id; ?>"
											class="inline-flex items-center gap-1 focus:outline-none cursor-pointer group">
										<?php echo $status_pill; ?>
										<span class="text-[#475569] group-hover:text-[#006CA8] transition">
											<?php echo ui_icon('chevron-down', 'w-3.5 h-3.5'); ?>
										</span>
									</button>
								<?php else: ?>
									<?php echo $status_pill; ?>
								<?php endif; ?>
							</td>

							<!-- Aksi Kirim ulang (hanya Gagal & Tanpa nomor) -->
							<td class="py-3.5 px-4 text-right whitespace-nowrap">
								<?php if ($can_resend): ?>
									<form method="post" action="<?php echo site_url('admin/notifikasi-wa/kirim-ulang/' . (int)$r->id); ?>" class="inline-block">
										<input type="hidden" name="<?php echo $csrf_name; ?>" value="<?php echo $csrf_hash; ?>">
										<input type="hidden" name="tgl_mulai_flt" value="<?php echo html_escape($tgl_mulai); ?>">
										<input type="hidden" name="tgl_selesai_flt" value="<?php echo html_escape($tgl_selesai); ?>">
										<input type="hidden" name="status_flt" value="<?php echo html_escape($status_filter); ?>">
										<input type="hidden" name="q_flt" value="<?php echo html_escape($q); ?>">
										<input type="hidden" name="page_flt" value="<?php echo (int)$page; ?>">
										<button type="submit"
												class="inline-flex items-center h-9 px-3 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-medium text-[#006CA8] hover:text-[#00598A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
											<?php echo ui_icon('refresh', 'w-3.5 h-3.5 mr-1.5'); ?>
											<span>Kirim ulang</span>
										</button>
									</form>
								<?php else: ?>
									<span class="text-xs text-[#475569]">-</span>
								<?php endif; ?>
							</td>
						</tr>

						<?php if ($has_ket): ?>
							<tr id="notif-detail-<?php echo (int)$r->id; ?>" class="hidden bg-[#F8FAFC]">
								<td colspan="7" class="px-4 py-3 text-xs text-[#475569] border-t border-[#E2E8F0]">
									<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
										<div>
											<span class="font-semibold text-[#0F172A]">Keterangan:</span>
											<span><?php echo html_escape($r->keterangan); ?></span>
										</div>
										<?php if ($r->status === 'gagal'): ?>
											<div class="text-[11px] text-[#475569] whitespace-nowrap">
												Percobaan: <?php echo (int)$r->percobaan; ?> dari 3
												<?php if (!empty($r->coba_lagi_pada)): ?>
													&bull; Coba ulang: <?php echo html_escape(date('d/m/Y H:i', strtotime($r->coba_lagi_pada))); ?> WIB
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Terstandar -->
	<?php
		$query_params = array(
			'tgl_mulai'   => $tgl_mulai,
			'tgl_selesai' => $tgl_selesai,
		);
		if ($status_filter !== '') $query_params['status'] = $status_filter;
		if ($q !== '') $query_params['q'] = $q;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => isset($limit) ? (int)$limit : 10,
			'base_url'     => site_url('admin/notifikasi-wa'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>

<script>
function toggleNotifDetail(id) {
	const detailRow = document.getElementById('notif-detail-' + id);
	if (!detailRow) return;

	const isHidden = detailRow.classList.contains('hidden');
	detailRow.classList.toggle('hidden');

	const btn = document.querySelector('[aria-controls="notif-detail-' + id + '"]');
	if (btn) {
		btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
	}
}
</script>
