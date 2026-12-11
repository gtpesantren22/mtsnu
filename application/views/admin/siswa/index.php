<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Data Induk Siswa (Daftar, Filter TP & Kelas, Form Modal Tambah/Ubah, Panel Detail, Hapus)
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Baris Judul & Deskripsi Ringkas -->
<!-- <div class="mb-5">
	<h1 class="text-xl font-bold text-[#0F172A] tracking-tight">Data Siswa</h1>
	<p class="text-xs text-[#475569] mt-1">Kelola data induk siswa, orang tua/wali, serta status keaktifan peserta didik.</p>
</div> -->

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

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Baris: Satu Pencarian + Filter TP + Filter Kelas + Tombol Tambah) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<!-- Form Pencarian & Filter -->
		<form method="get" action="<?php echo site_url('admin/siswa'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<!-- Satu Kolom Pencarian (Nama atau NIS) -->
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari nama atau NIS siswa...', $q, 'search'); ?>
			</div>

			<!-- Filter Tahun Pelajaran -->
			<div class="flex-shrink-0">
				<select name="tp" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="">Semua Tahun Ajaran</option>
					<?php foreach ($all_tp as $tp): ?>
						<option value="<?php echo (int)$tp->id; ?>" <?php echo ($tp_filter == $tp->id) ? 'selected' : ''; ?>>
							<?php echo html_escape($tp->nama); ?><?php echo ($tp->is_active ? ' (Aktif)' : ''); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Filter Kelas -->
			<div class="flex-shrink-0">
				<select name="kelas" onchange="this.form.submit()" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="">Semua Kelas</option>
					<?php foreach ($all_kelas as $kls): ?>
						<option value="<?php echo (int)$kls->id; ?>" <?php echo ($kelas_filter == $kls->id) ? 'selected' : ''; ?>>
							Kelas <?php echo html_escape($kls->nama); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Tombol Submit Pencarian -->
			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<!-- Tombol Reset Filter -->
			<?php if ($q || $tp_filter || $kelas_filter): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/siswa'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian & Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- SATU Kontrol QR di Toolbar: Tombol dengan Menu Unduh ZIP -->
		<div class="relative flex-shrink-0" id="qrDropdownWrapper">
			<button type="button"
					id="btnQrDropdown"
					onclick="toggleQrDropdown(event)"
					class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] hover:bg-[#F8FAFC] text-[#0F172A] rounded-xl text-sm font-medium inline-flex items-center justify-center gap-2 focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition select-none"
					aria-expanded="false"
					aria-haspopup="true">
				<?php echo ui_icon('qr', 'w-4 h-4 text-[#006CA8]'); ?>
				<span>QR Siswa</span>
				<?php echo ui_icon('chevron-down', 'w-4 h-4 text-[#64748B]'); ?>
			</button>

			<!-- Menu Dropdown Unduh ZIP -->
			<div id="qrDropdownMenu"
				 class="hidden absolute right-0 mt-1.5 w-64 bg-white border border-[#E2E8F0] rounded-xl shadow-lg py-1.5 z-30 transition-all">
				<?php
					$zip_params = array();
					if ($tp_filter > 0) $zip_params['tp'] = $tp_filter;
					if ($kelas_filter > 0) $zip_params['kelas'] = $kelas_filter;
					$zip_url = site_url('admin/siswa/unduh-qr-zip') . ( ! empty($zip_params) ? '?' . http_build_query($zip_params) : '');

					$label_zip = 'Unduh ZIP (Semua Siswa Aktif)';
					if ($kelas_filter > 0) {
						$label_zip = 'Unduh ZIP (Siswa Kelas Ini)';
					} elseif ($tp_filter > 0) {
						$label_zip = 'Unduh ZIP (Tahun Ajaran Ini)';
					}
				?>
				<a href="<?php echo $zip_url; ?>"
				   onclick="document.getElementById('qrDropdownMenu').classList.add('hidden')"
				   class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-[#0F172A] hover:bg-[#F8FAFC] transition">
					<?php echo ui_icon('download', 'w-4 h-4 text-[#006CA8] flex-shrink-0'); ?>
					<div class="text-left">
						<div class="font-medium text-xs text-[#0F172A]"><?php echo $label_zip; ?></div>
						<div class="text-[11px] text-[#64748B]">Format arsip ZIP (PNG 400x400 px)</div>
					</div>
				</a>
			</div>
		</div>

		<!-- Tombol Tambah Siswa -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Siswa', 'primary', array('onclick' => 'openModalTambahSiswa()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Ringkas (NIS, Nama, Kelas Saat Ini, Status) -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4 w-32">NIS</th>
					<th class="py-3 px-4">Nama Siswa</th>
					<th class="py-3 px-4 w-36">Kelas Saat Ini</th>
					<th class="py-3 px-4 w-28 text-center">Status</th>
					<th class="py-3 px-4 w-48 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_siswa)): ?>
					<tr>
						<td colspan="6" class="p-0">
							<?php echo ui_empty_state('Belum ada data siswa yang cocok dengan filter atau pencarian.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_siswa as $s): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 font-semibold text-xs text-[#006CA8] whitespace-nowrap">
								<?php echo html_escape($s->nis); ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-2">
									<span class="font-semibold text-sm text-[#0F172A]"><?php echo html_escape($s->nama); ?></span>
									<span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded bg-gray-100 text-[#475569]">
										<?php echo ($s->jk === 'P') ? 'P' : 'L'; ?>
									</span>
								</div>
								<?php if ($s->nisn): ?>
									<div class="text-[11px] text-[#475569] mt-0.5">NISN: <?php echo html_escape($s->nisn); ?></div>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<?php if ( ! empty($s->kelas_nama)): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
										Kelas <?php echo html_escape($s->kelas_nama); ?>
									</span>
								<?php else: ?>
									<span class="text-xs text-gray-400 italic">Belum terdaftar</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php echo ui_badge($s->status); ?>
							</td>
							<td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
								<!-- Tombol Unduh QR Siswa (PNG) -->
								<a href="<?php echo site_url('admin/siswa/unduh-qr/' . (int)$s->id); ?>"
								   class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
								   title="Unduh Gambar QR Code Siswa (PNG)">
									<?php echo ui_icon('qr', 'w-3.5 h-3.5 mr-1'); ?> QR
								</a>

								<!-- Tombol Detail Lengkap -->
								<button type="button"
										onclick="openModalDetailSiswa(<?php echo (int)$s->id; ?>)"
										class="inline-flex items-center text-[#0C4A6E] hover:text-[#006CA8] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE] transition"
										title="Lihat Detail Lengkap Siswa & Orang Tua">
									<?php echo ui_icon('clipboard', 'w-3.5 h-3.5 mr-1'); ?> Detail
								</button>

								<!-- Tombol Ubah Data -->
								<button type="button"
										onclick="openModalUbahSiswa(<?php echo (int)$s->id; ?>)"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Data Siswa">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>

								<!-- Tombol Hapus -->
								<button type="button"
										onclick="openModalHapusSiswa(<?php echo (int)$s->id; ?>, '<?php echo html_escape(addslashes($s->nama)); ?>', '<?php echo html_escape(addslashes($s->nis)); ?>')"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
										title="Hapus Data Siswa">
									<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?> Hapus
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Pagination Terstandar Server-Side -->
	<?php
		$query_params = array();
		if ($q) $query_params['q'] = $q;
		if ($tp_filter) $query_params['tp'] = $tp_filter;
		if ($kelas_filter) $query_params['kelas'] = $kelas_filter;

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/siswa'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL 1: FORM TAMBAH / UBAH SISWA (Ukuran Besar - lg: 768px)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$body_form_siswa = '
	<form id="form-siswa" method="post" action="' . site_url('admin/siswa/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="siswa-id" value="">

		<div class="space-y-5">

			<!-- Bagian 1: Data Siswa -->
			<div>
				<h4 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] mb-3">Data Siswa</h4>
				
				<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
					<!-- NIS & NISN -->
					<div>
						<label for="siswa-nis" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nomor Induk Siswa (NIS) <span class="text-red-500">*</span></label>
						<input type="text" id="siswa-nis" name="nis" required maxlength="30" placeholder="Contoh: 2026001" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<p class="mt-1 text-[11px] text-[#475569]">NIS bersifat unik untuk setiap siswa.</p>
					</div>
					<div>
						<label for="siswa-nisn" class="block text-sm font-medium text-[#0F172A] mb-1.5">NISN (Opsional)</label>
						<input type="text" id="siswa-nisn" name="nisn" maxlength="20" placeholder="10 digit NISN nasional" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>

					<!-- Nama Lengkap & Jenis Kelamin -->
					<div>
						<label for="siswa-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap Siswa <span class="text-red-500">*</span></label>
						<input type="text" id="siswa-nama" name="nama" required maxlength="100" placeholder="Contoh: Muhammad Rizky" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
					<div>
						<label for="siswa-jk" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Kelamin <span class="text-red-500">*</span></label>
						<select id="siswa-jk" name="jk" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
							<option value="L">Laki-laki</option>
							<option value="P">Perempuan</option>
						</select>
					</div>

					<!-- Tempat & Tanggal Lahir -->
					<div>
						<label for="siswa-tempat-lahir" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tempat Lahir</label>
						<input type="text" id="siswa-tempat-lahir" name="tempat_lahir" maxlength="50" placeholder="Contoh: Semarang" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
					<div>
						<label for="siswa-tgl-lahir" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Lahir</label>
						<input type="date" id="siswa-tgl-lahir" name="tgl_lahir" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>

					<!-- Status Siswa -->
					<div class="sm:col-span-2">
						<label for="siswa-status" class="block text-sm font-medium text-[#0F172A] mb-1.5">Status Siswa <span class="text-red-500">*</span></label>
						<select id="siswa-status" name="status" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
							<option value="aktif">Aktif</option>
							<option value="lulus">Lulus</option>
							<option value="keluar">Keluar / Pindah</option>
						</select>
					</div>

					<!-- Alamat Mengambil 2 Kolom Penuh -->
					<div class="sm:col-span-2">
						<label for="siswa-alamat" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Tempat Tinggal</label>
						<input type="text" id="siswa-alamat" name="alamat" placeholder="Nama dusun/desa, RT/RW, kecamatan" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
				</div>
			</div>

			<!-- Bagian 2: Data Orang Tua -->
			<div class="pt-4 border-t border-[#E2E8F0]">
				<h4 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] mb-3">Data Orang Tua</h4>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
					<div>
						<label for="siswa-nama-bapak" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Bapak</label>
						<input type="text" id="siswa-nama-bapak" name="nama_bapak" maxlength="100" placeholder="Nama lengkap ayah kandung/wali" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
					<div>
						<label for="siswa-hp-bapak" class="block text-sm font-medium text-[#0F172A] mb-1.5">No. HP Bapak (WhatsApp)</label>
						<input type="text" id="siswa-hp-bapak" name="no_hp_bapak" maxlength="20" placeholder="Contoh: 081234567890" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>

					<div>
						<label for="siswa-nama-ibu" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Ibu</label>
						<input type="text" id="siswa-nama-ibu" name="nama_ibu" maxlength="100" placeholder="Nama lengkap ibu kandung" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
					<div>
						<label for="siswa-hp-ibu" class="block text-sm font-medium text-[#0F172A] mb-1.5">No. HP Ibu (WhatsApp)</label>
						<input type="text" id="siswa-hp-ibu" name="no_hp_ibu" maxlength="20" placeholder="Contoh: 081234567891" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					</div>
				</div>
			</div>

		</div>
	</form>';

	$footer_form_siswa = '
		<button type="button" onclick="uiCloseModal(\'modal-form-siswa\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-siswa" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan Data</button>
	';

	echo ui_modal('modal-form-siswa', 'Tambah Siswa Baru', $body_form_siswa, $footer_form_siswa, 'lg');
?>


<!-- ==============================================================
     MODAL 2: PANEL DETAIL LENGKAP SISWA (Ukuran Besar - lg: 768px)
     ============================================================== -->
<?php
	$body_detail_siswa = '
	<div id="detail-loading" class="py-10 text-center text-[#475569] text-sm">
		<div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-[#006CA8] mb-2"></div>
		<p>Memuat rincian data siswa...</p>
	</div>

	<div id="detail-content" class="hidden space-y-4 text-sm text-[#0F172A]">

		<!-- Header Ringkas Siswa di Dalam Modal -->
		<div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
			<div>
				<div class="flex items-center gap-2">
					<h4 class="text-base font-bold text-[#0F172A]" id="detail-nama">-</h4>
					<span id="detail-badge-jk" class="px-2 py-0.5 text-xs font-bold rounded bg-gray-200 text-[#475569]">-</span>
				</div>
				<div class="text-xs text-[#475569] mt-0.5 flex flex-wrap gap-x-3">
					<span>NIS: <strong class="text-[#006CA8]" id="detail-nis">-</strong></span>
					<span id="wrap-detail-nisn">NISN: <strong class="" id="detail-nisn">-</strong></span>
				</div>
			</div>
			<div>
				<span id="detail-badge-status"></span>
			</div>
		</div>

		<!-- Grid 2 Kolom Informasi: Data Pribadi & Kontak Orang Tua -->
		<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
			<!-- Kolom Kiri: Data Siswa & Akademik -->
			<div class="p-4 rounded-xl border border-[#E2E8F0] bg-white space-y-2.5">
				<h5 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] border-b border-[#E2E8F0] pb-1.5">Data Diri & Akademik</h5>
				<div>
					<span class="text-xs text-[#475569] block">Kelas Saat Ini:</span>
					<span class="text-sm font-semibold" id="detail-kelas-saat-ini">-</span>
				</div>
				<div>
					<span class="text-xs text-[#475569] block">Tempat, Tanggal Lahir:</span>
					<span class="text-sm" id="detail-ttl">-</span>
				</div>
				<div>
					<span class="text-xs text-[#475569] block">Alamat Tinggal:</span>
					<span class="text-sm" id="detail-alamat">-</span>
				</div>
			</div>

			<!-- Kolom Kanan: Data Orang Tua / Wali -->
			<div class="p-4 rounded-xl border border-[#E2E8F0] bg-white space-y-2.5">
				<h5 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] border-b border-[#E2E8F0] pb-1.5">Orang Tua / Wali</h5>
				<div>
					<span class="text-xs text-[#475569] block">Nama Bapak:</span>
					<span class="text-sm font-semibold" id="detail-bapak">-</span>
					<div class="text-xs mt-0.5" id="detail-hp-bapak-wrap">
						<span class="text-[#475569]">No HP:</span> <span class="" id="detail-hp-bapak">-</span>
					</div>
				</div>
				<div class="pt-1.5 border-t border-[#F1F5F9]">
					<span class="text-xs text-[#475569] block">Nama Ibu:</span>
					<span class="text-sm font-semibold" id="detail-ibu">-</span>
					<div class="text-xs mt-0.5" id="detail-hp-ibu-wrap">
						<span class="text-[#475569]">No HP:</span> <span class="" id="detail-hp-ibu">-</span>
					</div>
				</div>
			</div>
		</div>

		<!-- Bagian Riwayat Rombongan Belajar (Kelas) -->
		<div class="p-4 rounded-xl border border-[#E2E8F0] bg-white">
			<h5 class="text-xs font-bold uppercase tracking-wider text-[#006CA8] mb-2.5">Riwayat Rombongan Belajar</h5>
			<div class="overflow-x-auto rounded-lg border border-[#E2E8F0]">
				<table class="w-full text-left text-xs">
					<thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#475569]">
						<tr>
							<th class="py-2 px-3">Tahun Pelajaran</th>
							<th class="py-2 px-3">Kelas</th>
							<th class="py-2 px-3">Tanggal Masuk</th>
							<th class="py-2 px-3">Tanggal Keluar</th>
							<th class="py-2 px-3">Status Kelas</th>
						</tr>
					</thead>
					<tbody id="detail-riwayat-kelas-body" class="divide-y divide-[#E2E8F0]">
						<!-- Diisi secara dinamis oleh JavaScript -->
					</tbody>
				</table>
			</div>
		</div>

	</div>';

	$footer_detail_siswa = '
		<button type="button" onclick="uiCloseModal(\'modal-detail-siswa\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Tutup</button>
		<button type="button" id="btn-edit-from-detail" onclick="editFromCurrentDetail()" class="h-10 px-4 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition flex items-center gap-1.5 shadow-sm">
			' . ui_icon('edit', 'w-4 h-4') . ' Ubah Data Ini
		</button>
	';

	echo ui_modal('modal-detail-siswa', 'Detail Lengkap Siswa', $body_detail_siswa, $footer_detail_siswa, 'lg');
?>


<!-- ==============================================================
     MODAL 3: KONFIRMASI HAPUS SISWA (Ukuran Kecil - sm: 384px)
     ============================================================== -->
<?php
	$body_hapus_siswa = '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin menghapus data siswa ini?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-siswa-nama">-</p>
			<p class="text-xs text-[#475569] mt-0.5" id="hapus-siswa-nis">-</p>
		</div>
		<p class="text-xs text-red-600 mt-2.5 font-medium leading-relaxed">
			Perhatian: Siswa yang sudah memiliki riwayat kelas atau absensi jurnal tidak dapat dihapus, hanya dapat diubah statusnya menjadi lulus atau keluar.
		</p>
	';

	$footer_hapus_siswa = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-siswa\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-siswa" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus-siswa', 'Konfirmasi Hapus Siswa', $body_hapus_siswa, $footer_hapus_siswa, 'sm');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL CLIENT-SIDE UNTUK DATA SISWA
     ============================================================== -->
<script>
let currentDetailSiswaId = 0;

/**
 * Buka Modal Tambah Siswa Baru
 */
function openModalTambahSiswa() {
	document.getElementById('form-siswa').reset();
	document.getElementById('siswa-id').value = '';
	document.getElementById('siswa-status').value = 'aktif';

	const titleEl = document.querySelector('#modal-form-siswa h3');
	if (titleEl) titleEl.textContent = 'Tambah Siswa Baru';

	uiOpenModal('modal-form-siswa');
}

/**
 * Buka Modal Ubah Data Siswa via AJAX fetch
 */
function openModalUbahSiswa(id) {
	fetch('<?php echo site_url("admin/siswa/get-json/"); ?>' + id)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil data siswa');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Gagal mengambil data siswa.');
				return;
			}

			const s = res.data;
			document.getElementById('form-siswa').reset();
			document.getElementById('siswa-id').value = s.id;
			document.getElementById('siswa-nis').value = s.nis || '';
			document.getElementById('siswa-nisn').value = s.nisn || '';
			document.getElementById('siswa-nama').value = s.nama || '';
			document.getElementById('siswa-jk').value = s.jk || 'L';
			document.getElementById('siswa-tempat-lahir').value = s.tempat_lahir || '';
			document.getElementById('siswa-tgl-lahir').value = s.tgl_lahir || '';
			document.getElementById('siswa-alamat').value = s.alamat || '';
			document.getElementById('siswa-status').value = s.status || 'aktif';
			document.getElementById('siswa-nama-bapak').value = s.nama_bapak || '';
			document.getElementById('siswa-hp-bapak').value = s.no_hp_bapak || '';
			document.getElementById('siswa-nama-ibu').value = s.nama_ibu || '';
			document.getElementById('siswa-hp-ibu').value = s.no_hp_ibu || '';

			const titleEl = document.querySelector('#modal-form-siswa h3');
			if (titleEl) titleEl.textContent = 'Ubah Data Siswa: ' + s.nama;

			uiOpenModal('modal-form-siswa');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat memuat data siswa.');
		});
}

/**
 * Buka Modal Detail Lengkap Siswa via AJAX
 */
function openModalDetailSiswa(id) {
	currentDetailSiswaId = id;

	const loadingEl = document.getElementById('detail-loading');
	const contentEl = document.getElementById('detail-content');
	loadingEl.classList.remove('hidden');
	contentEl.classList.add('hidden');

	uiOpenModal('modal-detail-siswa');

	fetch('<?php echo site_url("admin/siswa/detail-json/"); ?>' + id)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil detail siswa');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Data tidak ditemukan.');
				uiCloseModal('modal-detail-siswa');
				return;
			}

			const s = res.data;
			const riwayat = res.riwayat || [];

			document.getElementById('detail-nama').textContent = s.nama || '-';
			document.getElementById('detail-nis').textContent = s.nis || '-';

			if (s.nisn) {
				document.getElementById('wrap-detail-nisn').classList.remove('hidden');
				document.getElementById('detail-nisn').textContent = s.nisn;
			} else {
				document.getElementById('wrap-detail-nisn').classList.add('hidden');
			}

			// Jenis Kelamin
			const badgeJk = document.getElementById('detail-badge-jk');
			badgeJk.textContent = (s.jk === 'P') ? 'Perempuan (P)' : 'Laki-laki (L)';

			// Status Siswa Badge
			const statusWrap = document.getElementById('detail-badge-status');
			let statusBadgeHtml = '';
			if (s.status === 'aktif') {
				statusBadgeHtml = '<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">Aktif</span>';
			} else if (s.status === 'lulus') {
				statusBadgeHtml = '<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">Lulus</span>';
			} else {
				statusBadgeHtml = '<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">Keluar</span>';
			}
			statusWrap.innerHTML = statusBadgeHtml;

			// Kelas Saat Ini
			if (s.kelas_nama) {
				document.getElementById('detail-kelas-saat-ini').textContent = 'Kelas ' + s.kelas_nama + (s.tahun_pelajaran_nama ? ' (' + s.tahun_pelajaran_nama + ')' : '');
			} else {
				document.getElementById('detail-kelas-saat-ini').textContent = 'Belum terdaftar di kelas';
			}

			// TTL
			let ttlStr = '';
			if (s.tempat_lahir) ttlStr += s.tempat_lahir;
			if (s.tgl_lahir) ttlStr += (ttlStr ? ', ' : '') + formatTanggalIndo(s.tgl_lahir);
			document.getElementById('detail-ttl').textContent = ttlStr || '-';

			// Alamat
			document.getElementById('detail-alamat').textContent = s.alamat || '-';

			// Data Orang Tua
			document.getElementById('detail-bapak').textContent = s.nama_bapak || '-';
			document.getElementById('detail-hp-bapak').textContent = s.no_hp_bapak || '-';

			document.getElementById('detail-ibu').textContent = s.nama_ibu || '-';
			document.getElementById('detail-hp-ibu').textContent = s.no_hp_ibu || '-';

			// Render Riwayat Rombongan Belajar (Kelas)
			const tbodyRiwayat = document.getElementById('detail-riwayat-kelas-body');
			if (riwayat.length === 0) {
				tbodyRiwayat.innerHTML = '<tr><td colspan="5" class="py-3 px-3 text-center text-gray-400 italic">Belum ada riwayat rombongan belajar.</td></tr>';
			} else {
				let htmlRows = '';
				riwayat.forEach(r => {
					let badgeSt = '<span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-[#E0F2FE] text-[#0C4A6E]">Aktif</span>';
					if (r.status === 'pindah_kelas') {
						badgeSt = '<span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-yellow-100 text-yellow-800">Pindah Kelas</span>';
					} else if (r.status === 'keluar') {
						badgeSt = '<span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-red-100 text-red-800">Keluar</span>';
					}

					htmlRows += `
						<tr class="hover:bg-[#F8FAFC]">
							<td class="py-2.5 px-3 font-medium">${escapeHtml(r.tahun_pelajaran_nama || '-')}</td>
							<td class="py-2.5 px-3 font-semibold text-[#006CA8]">Kelas ${escapeHtml(r.kelas_nama || '-')}</td>
							<td class="py-2.5 px-3">${escapeHtml(r.tgl_masuk || '-')}</td>
							<td class="py-2.5 px-3">${escapeHtml(r.tgl_keluar || '-')}</td>
							<td class="py-2.5 px-3">${badgeSt}</td>
						</tr>
					`;
				});
				tbodyRiwayat.innerHTML = htmlRows;
			}

			loadingEl.classList.add('hidden');
			contentEl.classList.remove('hidden');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat memuat detail siswa.');
			uiCloseModal('modal-detail-siswa');
		});
}

/**
 * Alihkan dari modal detail ke modal form ubah
 */
function editFromCurrentDetail() {
	if (currentDetailSiswaId > 0) {
		uiCloseModal('modal-detail-siswa');
		setTimeout(() => {
			openModalUbahSiswa(currentDetailSiswaId);
		}, 250);
	}
}

/**
 * Buka Modal Konfirmasi Hapus Siswa
 */
function openModalHapusSiswa(id, nama, nis) {
	document.getElementById('hapus-siswa-nama').textContent = nama;
	document.getElementById('hapus-siswa-nis').textContent = 'NIS: ' + nis;
	document.getElementById('form-hapus-siswa').action = '<?php echo site_url("admin/siswa/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-siswa');
}

/**
 * Helper utilitas format tanggal YYYY-MM-DD ke format Indonesia
 */
function formatTanggalIndo(dateStr) {
	if (!dateStr) return '-';
	const parts = dateStr.split('-');
	if (parts.length !== 3) return dateStr;
	const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
	const day = parseInt(parts[2], 10);
	const month = months[parseInt(parts[1], 10) - 1];
	const year = parts[0];
	return day + ' ' + month + ' ' + year;
}

/**
 * Helper escape teks HTML
 */
function escapeHtml(text) {
	if (!text) return '';
	return String(text)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;')
		.replace(/'/g, '&#039;');
}

/**
 * Kontrol Dropdown QR Siswa pada Toolbar
 */
function toggleQrDropdown(e) {
	e.stopPropagation();
	const menu = document.getElementById('qrDropdownMenu');
	const btn = document.getElementById('btnQrDropdown');
	if (!menu) return;
	const isHidden = menu.classList.contains('hidden');
	if (isHidden) {
		menu.classList.remove('hidden');
		if (btn) btn.setAttribute('aria-expanded', 'true');
	} else {
		menu.classList.add('hidden');
		if (btn) btn.setAttribute('aria-expanded', 'false');
	}
}

document.addEventListener('click', function(e) {
	const wrapper = document.getElementById('qrDropdownWrapper');
	const menu = document.getElementById('qrDropdownMenu');
	const btn = document.getElementById('btnQrDropdown');
	if (wrapper && !wrapper.contains(e.target) && menu && !menu.classList.contains('hidden')) {
		menu.classList.add('hidden');
		if (btn) btn.setAttribute('aria-expanded', 'false');
	}
});
</script>

