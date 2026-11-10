<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Galeri Komponen Sistem Desain
 * Menampilkan dan menguji seluruh komponen di layout Admin.
 */
?>

<!-- Bar Pemilih Mode Layout Galeri -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 mb-6 shadow-card flex flex-wrap items-center justify-between gap-3">
	<div class="flex items-center gap-2">
		<span class="text-xs font-bold text-[#006CA8] bg-[#E0F2FE] px-2.5 py-1 rounded-lg">Mode Development</span>
		<span class="text-sm font-semibold text-[#0F172A]">Pilih Pratinjau Layout:</span>
	</div>
	<div class="flex flex-wrap items-center gap-2">
		<a href="<?php echo site_url('galeri?layout=admin'); ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?php echo ($layout_mode === 'admin') ? 'bg-[#006CA8] text-white shadow-sm' : 'bg-gray-100 text-[#475569] hover:bg-gray-200'; ?>">
			Layout Admin (Desktop & Menu Geser HP)
		</a>
		<a href="<?php echo site_url('galeri?layout=guru'); ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?php echo ($layout_mode === 'guru') ? 'bg-[#006CA8] text-white shadow-sm' : 'bg-gray-100 text-[#475569] hover:bg-gray-200'; ?>">
			Layout Guru (HP & Menu Bawah)
		</a>
		<a href="<?php echo site_url('galeri?layout=kepsek'); ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?php echo ($layout_mode === 'kepsek') ? 'bg-[#006CA8] text-white shadow-sm' : 'bg-gray-100 text-[#475569] hover:bg-gray-200'; ?>">
			Layout Kepsek (Menu Rekap)
		</a>
		<a href="<?php echo site_url('galeri?layout=auth'); ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?php echo ($layout_mode === 'auth') ? 'bg-[#006CA8] text-white shadow-sm' : 'bg-gray-100 text-[#475569] hover:bg-gray-200'; ?>">
			Layout Auth (Login)
		</a>
		<a href="<?php echo site_url('galeri?layout=standalone'); ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?php echo ($layout_mode === 'standalone') ? 'bg-[#006CA8] text-white shadow-sm' : 'bg-gray-100 text-[#475569] hover:bg-gray-200'; ?>">
			Simulator 360px & 1280px
		</a>
	</div>
</div>

<!-- Grid Komponen Utama -->
<div class="space-y-6">

	<!-- 1. Sistem Warna & Kontras (Bagian 10 Aturan Induk) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">1. Sistem Warna & Token Desain</h3>
		<p class="text-xs text-[#475569] mb-4">Sesuai Bagian 10 Aturan Induk. Rasio kontras teks minimal 4,5:1.</p>

		<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
			<div class="p-3 rounded-xl bg-[#0083C6] text-white">
				<p class="text-xs font-bold leading-tight">primary</p>
				<p class="text-[11px] opacity-90">#0083C6</p>
				<p class="text-[10px] opacity-75 mt-2">Area besar & tebal</p>
			</div>
			<div class="p-3 rounded-xl bg-[#006CA8] text-white">
				<p class="text-xs font-bold leading-tight">primary-dark</p>
				<p class="text-[11px] opacity-90">#006CA8</p>
				<p class="text-[10px] opacity-75 mt-2">Tombol, sidebar</p>
			</div>
			<div class="p-3 rounded-xl bg-[#00598A] text-white">
				<p class="text-xs font-bold leading-tight">primary-deep</p>
				<p class="text-[11px] opacity-90">#00598A</p>
				<p class="text-[10px] opacity-75 mt-2">Label di atas biru</p>
			</div>
			<div class="p-3 rounded-xl bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
				<p class="text-xs font-bold leading-tight">primary-soft</p>
				<p class="text-[11px] opacity-90">#E0F2FE</p>
				<p class="text-[10px] opacity-75 mt-2">Status berhasil</p>
			</div>
			<div class="p-3 rounded-xl bg-[#F8FAFC] text-[#0F172A] border border-[#E2E8F0]">
				<p class="text-xs font-bold leading-tight">page</p>
				<p class="text-[11px] text-[#475569]">#F8FAFC</p>
				<p class="text-[10px] text-[#475569] mt-2">Latar halaman</p>
			</div>
			<div class="p-3 rounded-xl bg-[#0F172A] text-white">
				<p class="text-xs font-bold leading-tight">text</p>
				<p class="text-[11px] opacity-90">#0F172A</p>
				<p class="text-[10px] opacity-75 mt-2">Teks utama</p>
			</div>
			<div class="p-3 rounded-xl bg-[#475569] text-white">
				<p class="text-xs font-bold leading-tight">muted</p>
				<p class="text-[11px] opacity-90">#475569</p>
				<p class="text-[10px] opacity-75 mt-2">Teks pendukung</p>
			</div>
			<div class="p-3 rounded-xl bg-white border border-[#E2E8F0]">
				<p class="text-xs font-bold text-[#0F172A] leading-tight">border</p>
				<p class="text-[11px] text-[#475569]">#E2E8F0</p>
				<p class="text-[10px] text-[#475569] mt-2">Garis kartu</p>
			</div>
			<div class="p-3 rounded-xl bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
				<p class="text-xs font-bold leading-tight">warning</p>
				<p class="text-[11px] opacity-90">#FEF3C7</p>
				<p class="text-[10px] opacity-75 mt-2">Menunggu/Terlambat</p>
			</div>
			<div class="p-3 rounded-xl bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]">
				<p class="text-xs font-bold leading-tight">danger</p>
				<p class="text-[11px] opacity-90">#FEE2E2</p>
				<p class="text-[10px] opacity-75 mt-2">Alpa / Hapus</p>
			</div>
		</div>
	</div>

	<!-- 2. Tombol & Pil Status -->
	<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

		<!-- Tombol -->
		<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
			<h3 class="text-base font-bold text-[#0F172A] mb-1">2. Komponen Tombol</h3>
			<p class="text-xs text-[#475569] mb-4">Tinggi seragam 48px di HP dan 42px di desktop, sudut rounded-xl.</p>

			<div class="flex flex-wrap items-center gap-3">
				<?php echo ui_button('Tombol Utama', 'primary', array(), 'plus'); ?>
				<?php echo ui_button('Tombol Garis', 'outline', array(), 'filter'); ?>
				<?php echo ui_button('Tombol Bahaya', 'danger', array(), 'trash'); ?>
				<?php echo ui_button('Nonaktif', 'disabled', array()); ?>
			</div>
		</div>

		<!-- Pil Status -->
		<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
			<h3 class="text-base font-bold text-[#0F172A] mb-1">3. Pil Status (Berisi Teks)</h3>
			<p class="text-xs text-[#475569] mb-4">Status selalu memakai tulisan, bukan warna saja (Bagian 10).</p>

			<div class="flex flex-wrap items-center gap-3">
				<?php echo ui_badge('hadir'); ?>
				<?php echo ui_badge('terlambat'); ?>
				<?php echo ui_badge('sakit'); ?>
				<?php echo ui_badge('izin'); ?>
				<?php echo ui_badge('alpa'); ?>
				<?php echo ui_badge('belum_dipakai'); ?>
				<?php echo ui_badge('sudah_dipakai'); ?>
			</div>
		</div>

	</div>

	<!-- 3. Form Input & Toolbar Daftar -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">4. Input, Label & Toolbar Daftar</h3>
		<p class="text-xs text-[#475569] mb-4">Input dan tombol setinggi sama. Input pencarian dengan icon adalah satu komponen terpadu.</p>

		<!-- Toolbar Daftar -->
		<div class="mb-6">
			<p class="text-xs font-semibold text-[#0F172A] mb-2">Contoh Toolbar Daftar (Pencarian + Filter + Tombol Tambah):</p>
			<?php
				$filter_sample = '<select class="h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8]"><option>Semua Kelas</option><option>Kelas 7A</option><option>Kelas 8A</option></select>';
				$btn_sample = ui_button('Tambah Data', 'primary', array('onclick' => "uiOpenModal('modal-form-sample')"), 'plus');
				echo ui_toolbar('q', '', 'Cari nama siswa, guru, atau NIS...', $filter_sample, $btn_sample);
			?>
		</div>

		<!-- Contoh Form Input Grid -->
		<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
			<?php echo ui_input('sample_text', 'Nama Lengkap', 'Budi Santoso', 'text', array('placeholder' => 'Masukkan nama')); ?>
			<?php echo ui_input('sample_date', 'Tanggal Mulai', '2026-07-15', 'date'); ?>
			<?php echo ui_input('sample_error', 'Nomor HP (Contoh Error)', '08123', 'text', array('error' => 'Nomor HP minimal 10 digit angka.')); ?>
		</div>
	</div>

	<!-- 4. Pesan Hasil (Flash Alert) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">5. Pesan Hasil (Flash Alert)</h3>
		<p class="text-xs text-[#475569] mb-4">Kartu kecil rounded-xl dengan icon dan teks 14px, ringkas satu baris (Bagian 12).</p>

		<div class="space-y-3">
			<?php echo ui_alert('Data guru berhasil disimpan dan diperbarui.', 'success'); ?>
			<?php echo ui_alert('Toleransi keterlambatan telah melewati batas waktu yang ditentukan.', 'warning'); ?>
			<?php echo ui_alert('Gagal menghapus data: data siswa ini masih terkait dengan absensi aktif.', 'danger'); ?>
		</div>
	</div>

	<!-- 5. Modal Terstandar (Kecil, Sedang, Besar) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">6. Komponen Modal (Bagian 11 Aturan Induk)</h3>
		<p class="text-xs text-[#475569] mb-4">Satu komponen modal fleksibel dengan ukuran menyesuaikan isi: Kecil (konfirmasi hapus), Sedang (form pendek 3-6 kolom), Besar (detail panjang).</p>

		<div class="flex flex-wrap items-center gap-3">
			<?php echo ui_button('Buka Modal Kecil (Hapus)', 'danger', array('onclick' => "uiOpenModal('modal-hapus-sample')"), 'trash'); ?>
			<?php echo ui_button('Buka Modal Sedang (Form)', 'primary', array('onclick' => "uiOpenModal('modal-form-sample')"), 'edit'); ?>
			<?php echo ui_button('Buka Modal Besar (Detail)', 'outline', array('onclick' => "uiOpenModal('modal-detail-sample')"), 'clipboard'); ?>
		</div>
	</div>

	<!-- 6. Tabel Responsif & Pagination -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">7. Tabel Responsif & Pagination</h3>
		<p class="text-xs text-[#475569] mb-4">Di HP tabel bergulir secara horizontal di dalam kontainernya tanpa menyebabkan halaman terpotong atau bergulir ke samping.</p>

		<!-- Wadah Tabel Responsif -->
		<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
			<table class="w-full text-left border-collapse text-sm">
				<thead>
					<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569]">
						<th class="py-3 px-4">No</th>
						<th class="py-3 px-4">Nama Guru</th>
						<th class="py-3 px-4">Mata Pelajaran</th>
						<th class="py-3 px-4">Hari / Jam</th>
						<th class="py-3 px-4">Status</th>
						<th class="py-3 px-4 text-right">Aksi</th>
					</tr>
				</thead>
				<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
					<tr class="hover:bg-[#F8FAFC] transition">
						<td class="py-3 px-4">1</td>
						<td class="py-3 px-4 font-semibold text-[#006CA8]">Budi Santoso, S.Pd.</td>
						<td class="py-3 px-4">Matematika</td>
						<td class="py-3 px-4">Senin, Jam ke-1 (07:00 - 07:40)</td>
						<td class="py-3 px-4"><?php echo ui_badge('hadir'); ?></td>
						<td class="py-3 px-4 text-right space-x-2">
							<button type="button" class="text-[#006CA8] hover:underline font-medium text-xs">Ubah</button>
							<button type="button" onclick="uiOpenModal('modal-hapus-sample')" class="text-red-600 hover:underline font-medium text-xs">Hapus</button>
						</td>
					</tr>
					<tr class="hover:bg-[#F8FAFC] transition">
						<td class="py-3 px-4">2</td>
						<td class="py-3 px-4 font-semibold text-[#006CA8]">Siti Aminah, S.Pd.</td>
						<td class="py-3 px-4">Bahasa Indonesia</td>
						<td class="py-3 px-4">Senin, Jam ke-2 (07:40 - 08:20)</td>
						<td class="py-3 px-4"><?php echo ui_badge('terlambat'); ?></td>
						<td class="py-3 px-4 text-right space-x-2">
							<button type="button" class="text-[#006CA8] hover:underline font-medium text-xs">Ubah</button>
							<button type="button" onclick="uiOpenModal('modal-hapus-sample')" class="text-red-600 hover:underline font-medium text-xs">Hapus</button>
						</td>
					</tr>
					<tr class="hover:bg-[#F8FAFC] transition">
						<td class="py-3 px-4">3</td>
						<td class="py-3 px-4 font-semibold text-[#006CA8]">Agus Setiawan, S.Pd.</td>
						<td class="py-3 px-4">Ilmu Pengetahuan Alam</td>
						<td class="py-3 px-4">Selasa, Jam ke-1 (07:00 - 07:40)</td>
						<td class="py-3 px-4"><?php echo ui_badge('izin'); ?></td>
						<td class="py-3 px-4 text-right space-x-2">
							<button type="button" class="text-[#006CA8] hover:underline font-medium text-xs">Ubah</button>
							<button type="button" onclick="uiOpenModal('modal-hapus-sample')" class="text-red-600 hover:underline font-medium text-xs">Hapus</button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- Pagination -->
		<?php $this->load->view('partials/pagination', array(
			'current_page' => 1,
			'total_pages'  => 3,
			'total_rows'   => 25,
			'per_page'     => 10,
		)); ?>
	</div>

	<!-- 7. Keadaan Kosong (Empty State) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-6 shadow-card">
		<h3 class="text-base font-bold text-[#0F172A] mb-1">8. Keadaan Kosong (Empty State)</h3>
		<p class="text-xs text-[#475569] mb-4">Cukup satu kalimat pendek dan tombol aksi jika relevan.</p>

		<?php echo ui_empty_state('Belum ada jadwal mengajar yang terdaftar untuk semester aktif ini.', ui_button('Tambah Jadwal Baru', 'primary', array(), 'plus'), 'calendar'); ?>
	</div>

</div>

<!-- ==============================================================
     DEFINISI MODAL CONTOH (KECIL, SEDANG, BESAR)
     ============================================================== -->

<!-- Modal Kecil: Konfirmasi Hapus -->
<?php
	$modal_hapus_body = '<p class="text-sm text-[#475569]">Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.</p>';
	$modal_hapus_footer = ui_button('Batal', 'outline', array('onclick' => "uiCloseModal('modal-hapus-sample')")) .
						  ui_button('Ya, Hapus Data', 'danger', array('onclick' => "uiCloseModal('modal-hapus-sample')"));
	echo ui_modal('modal-hapus-sample', 'Konfirmasi Hapus Data', $modal_hapus_body, $modal_hapus_footer, 'sm');
?>

<!-- Modal Sedang: Form Pendek -->
<?php
	$modal_form_body = '
		<div class="space-y-4">
			' . ui_input('modal_nama', 'Nama Lengkap', '', 'text', array('placeholder' => 'Contoh: Dewi Lestari, S.Pd.')) . '
			' . ui_input('modal_nip', 'NIP / NUPTK', '', 'text', array('placeholder' => '18 digit angka')) . '
			<div class="w-full">
				<label class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Kelamin</label>
				<select class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8]">
					<option value="L">Laki-laki</option>
					<option value="P">Perempuan</option>
				</select>
			</div>
			' . ui_input('modal_hp', 'Nomor Handphone (WhatsApp)', '', 'text', array('placeholder' => '08xxxxxxxxxx')) . '
		</div>
	';
	$modal_form_footer = ui_button('Batal', 'outline', array('onclick' => "uiCloseModal('modal-form-sample')")) .
						 ui_button('Simpan Data', 'primary', array('onclick' => "uiCloseModal('modal-form-sample')"), 'check');
	echo ui_modal('modal-form-sample', 'Tambah Data Guru', $modal_form_body, $modal_form_footer, 'md');
?>

<!-- Modal Besar: Detail Informasi -->
<?php
	$modal_detail_body = '
		<div class="space-y-4 text-sm text-[#0F172A]">
			<div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
				<h4 class="font-bold text-[#006CA8] mb-1">Informasi Rombongan Belajar Kelas 7A</h4>
				<p class="text-xs text-[#475569]">Wali Kelas: Budi Santoso, S.Pd. | Jumlah Siswa: 30 Siswa Aktif</p>
			</div>
			<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
				<table class="w-full text-left text-xs">
					<thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] font-bold text-[#475569]">
						<tr>
							<th class="py-2.5 px-3">NIS</th>
							<th class="py-2.5 px-3">Nama Siswa</th>
							<th class="py-2.5 px-3">JK</th>
							<th class="py-2.5 px-3">Nama Orang Tua</th>
							<th class="py-2.5 px-3">Status</th>
						</tr>
					</thead>
					<tbody class="divide-y divide-[#E2E8F0]">
						<tr><td class="py-2 px-3 font-semibold">2026001</td><td class="py-2 px-3">Muhammad Rizky</td><td class="py-2 px-3">L</td><td class="py-2 px-3">Bpk. Ahmad Fauzi</td><td class="py-2 px-3">' . ui_badge('hadir', 'Aktif') . '</td></tr>
						<tr><td class="py-2 px-3 font-semibold">2026002</td><td class="py-2 px-3">Ahmad Fauzan</td><td class="py-2 px-3">L</td><td class="py-2 px-3">Bpk. Ridwan</td><td class="py-2 px-3">' . ui_badge('hadir', 'Aktif') . '</td></tr>
						<tr><td class="py-2 px-3 font-semibold">2026003</td><td class="py-2 px-3">Fatimah Zahra</td><td class="py-2 px-3">P</td><td class="py-2 px-3">Bpk. Hasan Basri</td><td class="py-2 px-3">' . ui_badge('hadir', 'Aktif') . '</td></tr>
					</tbody>
				</table>
			</div>
		</div>
	';
	$modal_detail_footer = ui_button('Tutup', 'outline', array('onclick' => "uiCloseModal('modal-detail-sample')"));
	echo ui_modal('modal-detail-sample', 'Detail Rombongan Belajar', $modal_detail_body, $modal_detail_footer, 'lg');
?>

