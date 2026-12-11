<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Pengaturan Aplikasi
 * Sesuai Bagian 4, 10, 11, dan 12 ATURAN_INDUK.md:
 * - Khusus Admin Utama
 * - Susunan formulir simetris, rapi, dan teratur dalam grid 2 kolom
 * - Sakelar ON/OFF dengan visual toggle yang kontras dan jelas
 * - Satu tombol Simpan
 */
?>

<!-- Style Sakelar ON/OFF Terstandar & Pasti Berfungsi -->
<style>
.switch-wrapper {
	display: inline-flex;
	align-items: center;
	gap: 0.75rem;
	cursor: pointer;
	user-select: none;
}
.switch-input {
	position: absolute;
	opacity: 0;
	width: 0;
	height: 0;
	pointer-events: none;
}
.switch-track {
	width: 52px;
	height: 28px;
	border-radius: 9999px;
	position: relative;
	transition: background-color 0.2s ease-in-out, border-color 0.2s ease-in-out;
	padding: 2px;
	background-color: #CBD5E1;
	border: 1px solid #94A3B8;
	flex-shrink: 0;
	display: flex;
	align-items: center;
}
.switch-knob {
	width: 22px;
	height: 22px;
	border-radius: 9999px;
	background-color: #FFFFFF;
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
	transition: transform 0.2s ease-in-out;
	transform: translateX(0);
}
.switch-input:checked + .switch-track {
	background-color: #006CA8 !important;
	border-color: #00598A !important;
}
.switch-input:checked + .switch-track .switch-knob {
	transform: translateX(24px) !important;
}

/* Sembunyikan Spinner Bawaan Browser untuk Kolom Angka Bertoleransi */
.no-spinner::-webkit-inner-spin-button,
.no-spinner::-webkit-outer-spin-button {
	-webkit-appearance: none;
	margin: 0;
}
.no-spinner {
	-moz-appearance: textfield;
}

/* Khusus Addon Input Toleransi agar Border & Ring Menempel di Wadah Luar */
.addon-input:focus {
	border-color: transparent !important;
	box-shadow: none !important;
	outline: none !important;
}
.input-addon-group:focus-within {
	border-color: #006CA8 !important;
	box-shadow: 0 0 0 3px rgba(0, 108, 168, 0.25) !important;
}
</style>

<!-- Flash Message Notifikasi -->
<?php if ($this->session->flashdata('success_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('success_msg'), 'success'); ?>
<?php endif; ?>
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<form method="post" action="<?php echo site_url('admin/pengaturan/simpan'); ?>" enctype="multipart/form-data" class="space-y-6">
	<!-- CSRF Token -->
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

	<!-- ==============================================================
	     BAGIAN 1: IDENTITAS LEMBAGA (Grid 2 Kolom Simetris & Rapi)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-5">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('book', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Identitas Lembaga</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Nama sekolah, kepala sekolah, alamat, dan logo resmi yang tampil di semua dokumen dan layout.</p>
		</div>

		<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
			<!-- Kolom Kiri: Nama Lembaga & Alamat -->
			<div class="space-y-4">
				<div>
					<label for="nama_lembaga" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Nama Lembaga / Sekolah <span class="text-red-500">*</span>
					</label>
					<input type="text"
						   id="nama_lembaga"
						   name="nama_lembaga"
						   required
						   value="<?php echo html_escape($settings['nama_lembaga']); ?>"
						   placeholder="Contoh: MTs Nahdlatul Ulama"
						   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>

				<div>
					<label for="alamat" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Alamat Lengkap Lembaga
					</label>
					<textarea id="alamat"
							  name="alamat"
							  rows="3"
							  placeholder="Contoh: Jl. Pendidikan No. 1, Kec. Sukamaju, Kab. Wonosobo"
							  class="w-full p-3 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition"><?php echo html_escape($settings['alamat']); ?></textarea>
				</div>
			</div>

			<!-- Kolom Kanan: Nama Kepala Sekolah & Logo -->
			<div class="space-y-4">
				<div>
					<label for="nama_kepala_sekolah" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Nama Kepala Sekolah <span class="text-red-500">*</span>
					</label>
					<input type="text"
						   id="nama_kepala_sekolah"
						   name="nama_kepala_sekolah"
						   required
						   value="<?php echo html_escape($settings['nama_kepala_sekolah']); ?>"
						   placeholder="Contoh: H. Ahmad Dahlan, M.Pd."
						   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>

				<div>
					<label class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Logo Resmi Lembaga
					</label>
					<div class="p-3.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]">
						<div class="flex items-center gap-4">
							<!-- Kotak Pratinjau Logo -->
							<div class="w-16 h-16 rounded-xl border border-[#CBD5E1] bg-white flex items-center justify-center p-1.5 overflow-hidden flex-shrink-0 shadow-xs">
								<?php if (!empty($settings['logo']) && file_exists(FCPATH . $settings['logo'])): ?>
									<img src="<?php echo base_url($settings['logo']); ?>?v=<?php echo time(); ?>" alt="Logo Lembaga" class="w-full h-full object-contain">
								<?php else: ?>
									<?php echo ui_icon('book', 'w-8 h-8 text-[#006CA8]'); ?>
								<?php endif; ?>
							</div>

							<!-- Upload & Keterangan Rapi -->
							<div class="flex-1 min-w-0 space-y-1.5">
								<input type="file"
									   id="logo"
									   name="logo"
									   accept="image/png,image/jpeg,image/webp"
									   class="block w-full text-xs text-[#475569] file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#64748B] file:text-xs file:font-medium file:bg-white file:text-[#0F172A] hover:file:bg-[#F8FAFC] cursor-pointer">
								<p class="text-[11px] text-[#64748B]">
									PNG, JPG, WEBP &bull; Maksimal 2 MB
								</p>

								<?php if (!empty($settings['logo'])): ?>
									<div class="pt-0.5">
										<label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-medium cursor-pointer">
											<input type="checkbox" id="hapus_logo" name="hapus_logo" value="1" class="w-3.5 h-3.5 rounded text-red-600 border-gray-300 focus:ring-red-500">
											<span>Hapus logo kustom</span>
										</label>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>


	<!-- ==============================================================
	     BAGIAN 2: JAM KERJA & TOLERANSI (Grid 3 Kolom Simetris & Rapi)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-5">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('history', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Jam Kerja & Toleransi</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Standar jam masuk, jam pulang, serta batas toleransi menit keterlambatan absensi guru.</p>
		</div>

		<div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
			<!-- Kolom 1: Jam Masuk -->
			<div>
				<label for="jam_masuk" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jam Masuk <span class="text-red-500">*</span>
				</label>
				<input type="time"
					   id="jam_masuk"
					   name="jam_masuk"
					   required
					   value="<?php echo html_escape($settings['jam_masuk']); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="text-xs text-[#475569] mt-1.5">Waktu mulai presensi kehadiran guru.</p>
			</div>

			<!-- Kolom 2: Jam Pulang -->
			<div>
				<label for="jam_pulang" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jam Pulang <span class="text-red-500">*</span>
				</label>
				<input type="time"
					   id="jam_pulang"
					   name="jam_pulang"
					   required
					   value="<?php echo html_escape($settings['jam_pulang']); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="text-xs text-[#475569] mt-1.5">Waktu presensi kepulangan guru.</p>
			</div>

			<!-- Kolom 3: Toleransi Keterlambatan -->
			<div>
				<label for="toleransi_menit" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Toleransi Keterlambatan <span class="text-red-500">*</span>
				</label>
				<div class="input-addon-group flex items-center rounded-xl border border-[#64748B] bg-white overflow-hidden h-12 sm:h-[42px] transition">
					<input type="number"
						   id="toleransi_menit"
						   name="toleransi_menit"
						   required
						   min="0"
						   max="120"
						   value="<?php echo (int)$settings['toleransi_menit']; ?>"
						   class="addon-input no-spinner w-full flex-1 h-full px-3.5 bg-transparent border-0 text-sm text-[#0F172A] focus:outline-none">
					<span class="h-full px-4 bg-[#F1F5F9] border-l border-[#CBD5E1] flex items-center text-xs font-semibold text-[#475569] select-none flex-shrink-0">
						Menit
					</span>
				</div>
				<p class="text-xs text-[#475569] mt-1.5">Batas kelonggaran sebelum ditandai Terlambat.</p>
			</div>
		</div>
	</div>


	<!-- ==============================================================
	     BAGIAN 3: HARI KERJA (Sederhana & Mudah Dipilih)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-4">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('calendar', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Hari Kerja Resmi</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Centang hari aktif kegiatan belajar mengajar. Hari yang tidak dicentang otomatis menjadi hari libur mingguan.</p>
		</div>

		<!-- Deretan Checkbox Hari Kerja Sederhana -->
		<div class="flex flex-wrap items-center gap-2.5 pt-1">
			<?php foreach ($daftar_hari as $hari_num => $nama_h): ?>
				<?php $is_checked = in_array((int)$hari_num, $hari_kerja_aktif, TRUE); ?>
				<label class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl border border-[#64748B] bg-white cursor-pointer hover:bg-[#F8FAFC] select-none transition">
					<input type="checkbox"
						   name="hari_kerja[]"
						   value="<?php echo (int)$hari_num; ?>"
						   <?php echo $is_checked ? 'checked' : ''; ?>
						   class="w-4 h-4 rounded text-[#006CA8] border-gray-400 focus:ring-[#006CA8]">
					<span class="text-sm font-medium text-[#0F172A]"><?php echo $nama_h; ?></span>
				</label>
			<?php endforeach; ?>
		</div>
	</div>


	<!-- ==============================================================
	     BAGIAN 4: SAKELAR VALIDASI ABSENSI (Sakelar ON/OFF Nyata)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-5">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('settings', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Sakelar Validasi Absensi</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Fitur pengaman kehadiran guru yang dapat diaktifkan atau dinonaktifkan sesuai kebijakan sekolah.</p>
		</div>

		<div class="divide-y divide-[#E2E8F0]">
			<!-- Sakelar 1: Kode Harian Sekali Pakai -->
			<div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
				<div class="space-y-0.5">
					<span class="font-bold text-sm text-[#0F172A] block">Kode QR Sekali Pakai</span>
					<p class="text-xs text-[#475569]">
						Layar sekolah menampilkan QR acak yang langsung kedaluwarsa setelah satu kali dipakai absen.
					</p>
				</div>
				<div class="flex items-center gap-3 flex-shrink-0">
					<label class="switch-wrapper">
						<input type="checkbox"
							   id="sw_kode_harian"
							   name="pakai_kode_harian"
							   value="1"
							   onchange="onToggleSwitch(this, 'badge-kode-harian')"
							   <?php echo ($settings['pakai_kode_harian'] == 1) ? 'checked' : ''; ?>
							   class="switch-input">
						<div class="switch-track">
							<div class="switch-knob"></div>
						</div>
					</label>
					<span id="badge-kode-harian" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo ($settings['pakai_kode_harian'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
						<?php echo ($settings['pakai_kode_harian'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
					</span>
				</div>
			</div>

			<!-- Sakelar 2: Kunci Perangkat (Device Lock) -->
			<div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
				<div class="space-y-0.5">
					<span class="font-bold text-sm text-[#0F172A] block">Kunci Perangkat Guru (Device Lock)</span>
					<p class="text-xs text-[#475569]">
						Satu akun guru terkunci pada satu perangkat HP. Login dari HP lain ditolak sampai di-reset oleh admin.
					</p>
				</div>
				<div class="flex items-center gap-3 flex-shrink-0">
					<label class="switch-wrapper">
						<input type="checkbox"
							   id="sw_kunci_perangkat"
							   name="pakai_kunci_perangkat"
							   value="1"
							   onchange="onToggleSwitch(this, 'badge-kunci-perangkat')"
							   <?php echo ($settings['pakai_kunci_perangkat'] == 1) ? 'checked' : ''; ?>
							   class="switch-input">
						<div class="switch-track">
							<div class="switch-knob"></div>
						</div>
					</label>
					<span id="badge-kunci-perangkat" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo ($settings['pakai_kunci_perangkat'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
						<?php echo ($settings['pakai_kunci_perangkat'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
					</span>
				</div>
			</div>
		</div>
	</div>


	<!-- ==============================================================
	     BAGIAN 5: KEHADIRAN SISWA (TERMINAL SCAN GERBANG)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-5">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('qr', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Kehadiran Siswa (Terminal Scan Gerbang)</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Konfigurasi presensi datang dan pulang peserta didik melalui terminal scan QR di gerbang sekolah.</p>
		</div>

		<!-- Sakelar Fitur Kehadiran Siswa -->
		<div class="py-4 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
			<div>
				<h4 class="text-sm font-semibold text-[#0F172A]">Sakelar Fitur Kehadiran Siswa</h4>
				<p class="text-xs text-[#475569] mt-0.5">Jika dinonaktifkan, terminal scan gerbang akan menampilkan pesan nonaktif dan tidak memindai.</p>
			</div>
			<div class="flex items-center gap-3">
				<label class="switch-wrapper">
					<input type="checkbox"
						   id="siswa_absensi_aktif"
						   name="siswa_absensi_aktif"
						   value="1"
						   onchange="onToggleSwitch(this, 'badge-siswa-absensi')"
						   <?php echo ($settings['siswa_absensi_aktif'] == 1) ? 'checked' : ''; ?>
						   class="switch-input">
					<div class="switch-track">
						<div class="switch-knob"></div>
					</div>
				</label>
				<span id="badge-siswa-absensi" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo ($settings['siswa_absensi_aktif'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
					<?php echo ($settings['siswa_absensi_aktif'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
				</span>
			</div>
		</div>

		<!-- Grid 4 Kolom: Jam Masuk, Jam Pulang, Toleransi, Jeda Scan -->
		<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pt-5">
			<!-- Jam Masuk Siswa -->
			<div>
				<label for="siswa_jam_masuk" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jam Masuk Siswa <span class="text-red-500">*</span>
				</label>
				<input type="time"
					   id="siswa_jam_masuk"
					   name="siswa_jam_masuk"
					   required
					   value="<?php echo html_escape($settings['siswa_jam_masuk']); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="text-xs text-[#475569] mt-1.5">Acuan batas waktu masuk siswa.</p>
			</div>

			<!-- Jam Pulang Siswa -->
			<div>
				<label for="siswa_jam_pulang" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jam Pulang Siswa <span class="text-red-500">*</span>
				</label>
				<input type="time"
					   id="siswa_jam_pulang"
					   name="siswa_jam_pulang"
					   required
					   value="<?php echo html_escape($settings['siswa_jam_pulang']); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="text-xs text-[#475569] mt-1.5">Waktu kepulangan siswa.</p>
			</div>

			<!-- Toleransi Keterlambatan -->
			<div>
				<label for="siswa_toleransi_menit" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Toleransi Keterlambatan <span class="text-red-500">*</span>
				</label>
				<div class="input-addon-group flex items-center rounded-xl border border-[#64748B] bg-white overflow-hidden h-12 sm:h-[42px] transition">
					<input type="number"
						   id="siswa_toleransi_menit"
						   name="siswa_toleransi_menit"
						   required
						   min="0"
						   max="120"
						   value="<?php echo (int)$settings['siswa_toleransi_menit']; ?>"
						   class="addon-input no-spinner w-full flex-1 h-full px-3.5 bg-transparent border-0 text-sm text-[#0F172A] focus:outline-none">
					<span class="h-full px-4 bg-[#F1F5F9] border-l border-[#CBD5E1] flex items-center text-xs font-semibold text-[#475569] select-none flex-shrink-0">
						Menit
					</span>
				</div>
				<p class="text-xs text-[#475569] mt-1.5">Batas waktu sebelum ditandai Terlambat.</p>
			</div>

			<!-- Jeda Minimal Scan Pulang -->
			<div>
				<label for="siswa_jeda_scan_menit" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jeda Minimal Scan Pulang <span class="text-red-500">*</span>
				</label>
				<div class="input-addon-group flex items-center rounded-xl border border-[#64748B] bg-white overflow-hidden h-12 sm:h-[42px] transition">
					<input type="number"
						   id="siswa_jeda_scan_menit"
						   name="siswa_jeda_scan_menit"
						   required
						   min="1"
						   max="480"
						   value="<?php echo (int)$settings['siswa_jeda_scan_menit']; ?>"
						   class="addon-input no-spinner w-full flex-1 h-full px-3.5 bg-transparent border-0 text-sm text-[#0F172A] focus:outline-none">
					<span class="h-full px-4 bg-[#F1F5F9] border-l border-[#CBD5E1] flex items-center text-xs font-semibold text-[#475569] select-none flex-shrink-0">
						Menit
					</span>
				</div>
				<p class="text-xs text-[#475569] mt-1.5">Jeda minimal sejak datang (default 60 mnt).</p>
			</div>
		</div>
	</div>


	<!-- ==============================================================
	     BAGIAN 6: NOTIFIKASI WHATSAPP (FONNTE)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="border-b border-[#E2E8F0] pb-4 mb-5">
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('chat', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Notifikasi WhatsApp</span>
			</h3>
			<p class="text-xs text-[#475569] mt-1">Koneksi gateway Fonnte untuk pemberitahuan kehadiran siswa ke wali murid.</p>
		</div>

		<!-- Sakelar Aktif -->
		<div class="py-4 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
			<div class="min-w-0">
				<h4 class="text-sm font-semibold text-[#0F172A]">Aktifkan Notifikasi WhatsApp</h4>
				<p class="text-xs text-[#475569] mt-0.5">Jika diaktifkan, pesan dikirim otomatis ke wali murid saat siswa scan datang dan pulang.</p>
			</div>
			<div class="flex items-center gap-3 flex-shrink-0">
				<label class="switch-wrapper">
					<input type="checkbox"
						   id="wa_aktif"
						   name="wa_aktif"
						   value="1"
						   onchange="onToggleSwitch(this, 'badge-wa-aktif')"
						   <?php echo ($settings['wa_aktif'] == 1) ? 'checked' : ''; ?>
						   class="switch-input">
					<div class="switch-track">
						<div class="switch-knob"></div>
					</div>
				</label>
				<span id="badge-wa-aktif" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap <?php echo ($settings['wa_aktif'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
					<?php echo ($settings['wa_aktif'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
				</span>
			</div>
		</div>

		<!-- Status Koneksi & Tombol Hubungkan -->
		<div class="py-4 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
			<div class="min-w-0 space-y-1">
				<div class="flex flex-wrap items-center gap-2">
					<span class="text-sm font-semibold text-[#0F172A]">Status Koneksi:</span>
					<span id="wa-conn-badge" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold leading-none whitespace-nowrap bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]">
						<?php echo ! empty($settings['has_wa_token']) ? 'Memeriksa koneksi...' : 'Token belum diisi'; ?>
					</span>
				</div>
				<p id="wa-conn-detail" class="text-xs text-[#475569]">
					<?php echo ! empty($settings['has_wa_token']) ? 'Menghubungi layanan Fonnte...' : 'Masukkan token Fonnte lalu simpan pengaturan untuk menghubungkan perangkat.'; ?>
				</p>
			</div>
			<div class="flex-shrink-0">
				<button type="button"
						id="btn-hubungkan-wa"
						onclick="openWaQrModal()"
						class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8] whitespace-nowrap">
					<?php echo ui_icon('qr', 'w-5 h-5 mr-2 text-[#006CA8]'); ?>
					<span>Hubungkan WhatsApp</span>
				</button>
			</div>
		</div>

		<!-- Grid 2 Kolom: Token Fonnte & Jeda Antarpesan -->
		<div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-5">
			<!-- Token Fonnte -->
			<div class="min-w-0">
				<label for="wa_token" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Token Fonnte
				</label>
				<input type="password"
					   id="wa_token"
					   name="wa_token"
					   value=""
					   autocomplete="new-password"
					   placeholder="<?php echo ! empty($settings['has_wa_token']) ? '•••••••••••••••• (tersimpan, kosongkan jika tidak diubah)' : 'Masukkan token device dari akun Fonnte'; ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<p class="text-xs text-[#475569] mt-1.5">
					<?php echo ! empty($settings['has_wa_token']) ? 'Token tersimpan terenkripsi. Kosongkan jika tidak ingin mengubah token.' : 'Token disimpan terenkripsi dan tidak ditampilkan kembali.'; ?>
				</p>
			</div>

			<!-- Jeda Antarpesan -->
			<div class="min-w-0">
				<label for="wa_jeda_detik" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					Jeda Antarpesan <span class="text-red-500">*</span>
				</label>
				<div class="input-addon-group flex items-center rounded-xl border border-[#64748B] bg-white overflow-hidden h-12 sm:h-[42px] transition">
					<input type="number"
						   id="wa_jeda_detik"
						   name="wa_jeda_detik"
						   required
						   min="1"
						   max="300"
						   value="<?php echo (int)$settings['wa_jeda_detik']; ?>"
						   class="addon-input no-spinner w-full flex-1 h-full px-3.5 bg-transparent border-0 text-sm text-[#0F172A] focus:outline-none">
					<span class="h-full px-4 bg-[#F1F5F9] border-l border-[#CBD5E1] flex items-center text-xs font-semibold text-[#475569] select-none flex-shrink-0">
						Detik
					</span>
				</div>
				<p class="text-xs text-[#475569] mt-1.5">Jeda minimal antar pengiriman pesan antrean (default 8 detik).</p>
			</div>
		</div>

		<!-- Kirim Pesan Uji -->
		<div class="border-t border-[#E2E8F0] pt-5 mt-5">
			<label for="wa_test_nomor" class="block text-sm font-medium text-[#0F172A] mb-1.5">
				Kirim Pesan Uji
			</label>
			<div class="flex flex-col sm:flex-row sm:items-center gap-3">
				<input type="text"
					   id="wa_test_nomor"
					   inputmode="tel"
					   placeholder="Contoh: 081234567890"
					   class="w-full flex-1 min-w-0 h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				<button type="button"
						id="btn-wa-test"
						onclick="sendWaTestMessage()"
						class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8] flex-shrink-0 whitespace-nowrap">
					<?php echo ui_icon('send', 'w-4 h-4 mr-2 text-[#006CA8]'); ?>
					<span>Kirim Pesan Uji</span>
				</button>
			</div>
			<p id="wa-test-result" class="hidden text-xs font-medium mt-2 truncate"></p>
		</div>

		<!-- Pengaturan Rekap Kehadiran Guru ke Grup WhatsApp -->
		<div class="border-t border-[#E2E8F0] pt-5 mt-5">
			<div class="mb-4">
				<h4 class="text-sm font-bold text-[#0F172A]">Rekap Kehadiran Guru ke Grup WhatsApp</h4>
				<p class="text-xs text-[#475569] mt-0.5">Ringkasan otomatis kehadiran guru dan kepala sekolah dikirim ke satu grup WhatsApp pada jam yang ditentukan.</p>
			</div>

			<!-- Sakelar Rekap Guru & Rekap Pagi -->
			<div class="divide-y divide-[#E2E8F0] border-y border-[#E2E8F0]">
				<div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
					<div class="min-w-0">
						<h5 class="text-sm font-semibold text-[#0F172A]">Aktifkan Rekap Kehadiran Guru ke Grup</h5>
						<p class="text-xs text-[#475569] mt-0.5">Mengaktifkan pengiriman rekap sore otomatis pada hari kerja (selain hari libur).</p>
					</div>
					<div class="flex items-center gap-3 flex-shrink-0">
						<label class="switch-wrapper">
							<input type="checkbox"
								   id="wa_rekap_guru_aktif"
								   name="wa_rekap_guru_aktif"
								   value="1"
								   onchange="onToggleSwitch(this, 'badge-wa-rekap-guru')"
								   <?php echo ($settings['wa_rekap_guru_aktif'] == 1) ? 'checked' : ''; ?>
								   class="switch-input">
							<div class="switch-track">
								<div class="switch-knob"></div>
							</div>
						</label>
						<span id="badge-wa-rekap-guru" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap <?php echo ($settings['wa_rekap_guru_aktif'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
							<?php echo ($settings['wa_rekap_guru_aktif'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
						</span>
					</div>
				</div>

				<div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
					<div class="min-w-0">
						<h5 class="text-sm font-semibold text-[#0F172A]">Aktifkan Rekap Pagi</h5>
						<p class="text-xs text-[#475569] mt-0.5">Jika aktif, rekap pagi dikirim otomatis antara jam rekap pagi dan jam rekap sore.</p>
					</div>
					<div class="flex items-center gap-3 flex-shrink-0">
						<label class="switch-wrapper">
							<input type="checkbox"
								   id="wa_rekap_pagi_aktif"
								   name="wa_rekap_pagi_aktif"
								   value="1"
								   onchange="onToggleSwitch(this, 'badge-wa-rekap-pagi')"
								   <?php echo ($settings['wa_rekap_pagi_aktif'] == 1) ? 'checked' : ''; ?>
								   class="switch-input">
							<div class="switch-track">
								<div class="switch-knob"></div>
							</div>
						</label>
						<span id="badge-wa-rekap-pagi" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap <?php echo ($settings['wa_rekap_pagi_aktif'] == 1) ? 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]' : 'bg-gray-100 text-gray-600 border border-gray-300'; ?>">
							<?php echo ($settings['wa_rekap_pagi_aktif'] == 1) ? 'Aktif' : 'Nonaktif'; ?>
						</span>
					</div>
				</div>
			</div>

			<!-- Jam Rekap Pagi & Sore -->
			<div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-5">
				<div class="min-w-0">
					<label for="wa_rekap_pagi_jam" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Jam Rekap Pagi <span class="text-red-500">*</span>
					</label>
					<input type="time"
						   id="wa_rekap_pagi_jam"
						   name="wa_rekap_pagi_jam"
						   required
						   value="<?php echo html_escape($settings['wa_rekap_pagi_jam']); ?>"
						   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<p class="text-xs text-[#475569] mt-1.5">Bawaan 08:00 WIB (harus lebih awal dari jam rekap sore).</p>
				</div>

				<div class="min-w-0">
					<label for="wa_rekap_sore_jam" class="block text-sm font-medium text-[#0F172A] mb-1.5">
						Jam Rekap Sore <span class="text-red-500">*</span>
					</label>
					<input type="time"
						   id="wa_rekap_sore_jam"
						   name="wa_rekap_sore_jam"
						   required
						   value="<?php echo html_escape($settings['wa_rekap_sore_jam']); ?>"
						   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<p class="text-xs text-[#475569] mt-1.5">Bawaan 15:30 WIB (rekap harian final s.d. 23:59).</p>
				</div>
			</div>

			<!-- ID Grup WhatsApp (Terenkripsi & Tersimpan) -->
			<div class="pt-5">
				<label for="wa_grup_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">
					ID Grup WhatsApp
				</label>

				<?php if (!empty($settings['has_wa_grup_id'])): ?>
					<div id="wa-grup-saved-box" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl">
						<div class="flex flex-wrap items-center gap-2 min-w-0">
							<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold leading-none whitespace-nowrap bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
								<?php echo ui_icon('check', 'w-3.5 h-3.5 mr-1'); ?>
								<span>Tersimpan</span>
							</span>
							<span class="text-xs text-[#475569]">ID grup disimpan terenkripsi dan tidak ditampilkan kembali.</span>
						</div>
						<button type="button"
								onclick="toggleWaGrupEdit(true)"
								class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F1F5F9] focus:ring-[#006CA8] flex-shrink-0 whitespace-nowrap">
							Ganti
						</button>
					</div>

					<div id="wa-grup-input-box" class="hidden space-y-2">
						<div class="flex flex-col sm:flex-row sm:items-center gap-3">
							<input type="password"
								   id="wa_grup_id"
								   name="wa_grup_id"
								   value=""
								   autocomplete="off"
								   placeholder="Contoh: 120363012345678901@g.us"
								   class="w-full flex-1 min-w-0 h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
							<button type="button"
									onclick="toggleWaGrupEdit(false)"
									class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8] flex-shrink-0 whitespace-nowrap">
								Batal
							</button>
						</div>
						<p class="text-xs text-[#475569]">Masukkan ID grup baru berakhiran @g.us, atau klik Batal/kosongkan jika tidak ingin mengubah.</p>
					</div>
				<?php else: ?>
					<input type="password"
						   id="wa_grup_id"
						   name="wa_grup_id"
						   value=""
						   autocomplete="off"
						   placeholder="Contoh: 120363012345678901@g.us"
						   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<p class="text-xs text-[#475569] mt-1.5">Format ID grup berupa angka dan tanda hubung diakhiri @g.us. Disimpan terenkripsi.</p>
				<?php endif; ?>
			</div>

			<!-- Aksi Grup: Pesan Uji & Rekap Manual -->
			<div class="pt-5">
				<div class="flex flex-col sm:flex-row sm:items-center gap-3">
					<button type="button"
							id="btn-wa-test-grup"
							onclick="sendWaGroupTestMessage()"
							class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8] whitespace-nowrap">
						<?php echo ui_icon('send', 'w-4 h-4 mr-2 text-[#006CA8]'); ?>
						<span>Kirim Pesan Uji ke Grup</span>
					</button>
					<button type="button"
							id="btn-wa-rekap-manual"
							onclick="openWaRekapModal()"
							class="w-full sm:w-auto inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8] whitespace-nowrap">
						<?php echo ui_icon('refresh', 'w-4 h-4 mr-2 text-[#006CA8]'); ?>
						<span>Kirim Rekap Sekarang</span>
					</button>
				</div>
				<p id="wa-grup-test-result" class="hidden text-xs font-medium mt-2 truncate"></p>
			</div>
		</div>
	</div>


	<!-- ==============================================================
	     TOMBOL SIMPAN TUNGGAL
	     ============================================================== -->
	<div class="flex items-center justify-end gap-3 pt-2">
		<?php echo ui_button('Simpan Pengaturan', 'primary', array('type' => 'submit'), 'check'); ?>
	</div>

</form>

<?php
$wa_modal_body = '
<div id="wa-qr-modal-content" class="text-center space-y-4">
	<div id="wa-qr-loading" class="py-8 space-y-3">
		<div class="w-10 h-10 border-4 border-[#E0F2FE] border-t-[#006CA8] rounded-full animate-spin mx-auto"></div>
		<p class="text-sm font-medium text-[#475569]">Meminta QR Code dari Fonnte...</p>
	</div>

	<div id="wa-qr-box" class="hidden space-y-4">
		<div class="inline-flex items-center justify-center p-3 bg-white border border-[#E2E8F0] rounded-2xl shadow-xs">
			<img id="wa-qr-img" src="" alt="QR Code WhatsApp" class="w-52 h-52 sm:w-56 sm:h-56 object-contain">
		</div>
		<div class="text-xs text-[#475569] space-y-1 text-left bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl p-3.5">
			<p>1. Buka WhatsApp di HP sekolah, lalu buka menu <strong class="text-[#0F172A]">Perangkat tertaut</strong>.</p>
			<p>2. Ketuk <strong class="text-[#0F172A]">Tautkan perangkat</strong> dan arahkan kamera ke QR di atas.</p>
		</div>
		<p class="text-[11px] text-[#64748B]">QR diperbarui otomatis secara berkala. Status diperiksa setiap 3 detik.</p>
	</div>

	<div id="wa-qr-connected" class="hidden py-6 space-y-3">
		<div class="w-14 h-14 rounded-full bg-[#E0F2FE] text-[#0C4A6E] flex items-center justify-center mx-auto">
			' . ui_icon('check', 'w-7 h-7') . '
		</div>
		<div class="space-y-1">
			<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">Terhubung</span>
			<p class="text-sm font-medium text-[#0F172A] pt-1">Perangkat WhatsApp sudah terhubung.</p>
		</div>
	</div>

	<div id="wa-qr-error" class="hidden py-6 space-y-3">
		<div class="w-12 h-12 rounded-full bg-[#FEE2E2] text-[#7F1D1D] flex items-center justify-center mx-auto">
			' . ui_icon('alert-circle', 'w-6 h-6') . '
		</div>
		<p id="wa-qr-error-text" class="text-sm font-medium text-[#7F1D1D]"></p>
	</div>
</div>';

$wa_modal_footer = ui_button('Tutup', 'outline', array('onclick' => 'closeWaQrModal()'))
	. ' '
	. ui_button('Muat Ulang', 'primary', array('id' => 'btn-wa-qr-reload', 'onclick' => 'loadWaQr(true)'), 'refresh');

echo ui_modal('modal-wa-qr', 'Hubungkan WhatsApp', $wa_modal_body, $wa_modal_footer, 'md');

$rekap_default_pagi = ((int)date('H') < 12);
$rekap_modal_body = '
<form id="form-wa-rekap-manual" method="post" action="' . site_url('admin/pengaturan/wa-rekap-manual') . '" class="space-y-4">
	<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">
	<p class="text-sm text-[#475569]">Pilih jenis rekap kehadiran guru untuk dimasukkan ke antrean pengiriman grup WhatsApp saat ini.</p>
	<div class="space-y-2.5">
		<label class="flex items-start gap-3 p-3.5 rounded-xl border border-[#CBD5E1] hover:border-[#006CA8] bg-white cursor-pointer transition">
			<input type="radio" name="jenis" value="rekap_pagi" ' . ($rekap_default_pagi ? 'checked' : '') . ' class="mt-0.5 w-4 h-4 text-[#006CA8] border-[#64748B] focus:ring-[#006CA8]">
			<div class="min-w-0">
				<span class="block text-sm font-semibold text-[#0F172A]">Rekap Pagi</span>
				<span class="block text-xs text-[#475569] mt-0.5">Menampilkan daftar hadir, terlambat, izin, sakit, dinas, dan belum absen.</span>
			</div>
		</label>
		<label class="flex items-start gap-3 p-3.5 rounded-xl border border-[#CBD5E1] hover:border-[#006CA8] bg-white cursor-pointer transition">
			<input type="radio" name="jenis" value="rekap_sore" ' . (!$rekap_default_pagi ? 'checked' : '') . ' class="mt-0.5 w-4 h-4 text-[#006CA8] border-[#64748B] focus:ring-[#006CA8]">
			<div class="min-w-0">
				<span class="block text-sm font-semibold text-[#0F172A]">Rekap Sore</span>
				<span class="block text-xs text-[#475569] mt-0.5">Menampilkan jam datang dan pulang, tanpa keterangan, serta ringkasan jumlah.</span>
			</div>
		</label>
	</div>
	<p id="wa-rekap-manual-warn" class="hidden text-xs font-medium text-[#7F1D1D]"></p>
</form>';

$rekap_modal_footer = ui_button('Batal', 'outline', array('type' => 'button', 'onclick' => "uiCloseModal('modal-wa-rekap-manual')"))
	. ' '
	. ui_button('Kirim ke Antrean', 'primary', array('id' => 'btn-submit-rekap-manual', 'type' => 'button', 'onclick' => 'submitWaRekapManual()'), 'send');

echo ui_modal('modal-wa-rekap-manual', 'Kirim Rekap Sekarang', $rekap_modal_body, $rekap_modal_footer, 'sm');
?>

<script>
const waStatusUrl   = '<?php echo site_url("admin/pengaturan/wa-status"); ?>';
const waQrUrl       = '<?php echo site_url("admin/pengaturan/wa-qr"); ?>';
const waTestUrl     = '<?php echo site_url("admin/pengaturan/wa-test"); ?>';
const waTestGrupUrl = '<?php echo site_url("admin/pengaturan/wa-test-grup"); ?>';
const hasWaToken    = <?php echo ! empty($settings['has_wa_token']) ? 'true' : 'false'; ?>;
const hasWaGrupId   = <?php echo ! empty($settings['has_wa_grup_id']) ? 'true' : 'false'; ?>;
const csrfName      = '<?php echo $this->security->get_csrf_token_name(); ?>';
let csrfHash        = '<?php echo $this->security->get_csrf_hash(); ?>';

let waStatusTimer  = null;
let waQrTimer      = null;
let waQrAbortCtrl  = null;
let isWaModalOpen  = false;
let waWasQrShown   = false;

function syncCsrfToken(newToken) {
	if (!newToken) return;
	csrfHash = newToken;
	document.querySelectorAll('form input[name="' + csrfName + '"]').forEach(function(input) {
		input.value = newToken;
	});
}

/**
 * Handler pembaruan badge status saat sakelar ON/OFF ditekan
 */
function onToggleSwitch(checkbox, badgeId) {
	const badge = document.getElementById(badgeId);
	if (!badge) return;

	if (checkbox.checked) {
		badge.textContent = 'Aktif';
		badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
	} else {
		badge.textContent = 'Nonaktif';
		badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap bg-gray-100 text-gray-600 border border-gray-300';
	}
}

function updateWaStatusIndicator(data) {
	const badge  = document.getElementById('wa-conn-badge');
	const detail = document.getElementById('wa-conn-detail');
	if (!badge || !detail) return;

	const key = data.status_key || 'disconnected';
	let badgeClass = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold leading-none whitespace-nowrap ';

	if (key === 'connected') {
		badgeClass += 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
	} else if (key === 'no_token') {
		badgeClass += 'bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]';
	} else if (key === 'unreachable') {
		badgeClass += 'bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]';
	} else {
		badgeClass += 'bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]';
	}

	badge.className = badgeClass;
	badge.textContent = data.status_label || 'Terputus';

	if (key === 'connected') {
		const infoParts = [];
		if (data.device_name) infoParts.push(data.device_name);
		if (data.device_number) infoParts.push(data.device_number);
		detail.textContent = infoParts.length > 0
			? 'Perangkat aktif: ' + infoParts.join(' - ')
			: 'Perangkat WhatsApp siap mengirim notifikasi.';
	} else {
		detail.textContent = data.reason || '';
	}
}

function fetchWaStatus(isModalPoll) {
	return fetch(waStatusUrl, {
		method: 'GET',
		headers: { 'Accept': 'application/json' },
		cache: 'no-store'
	})
	.then(function(r) { return r.json(); })
	.then(function(data) {
		updateWaStatusIndicator(data);
		if (isModalPoll && isWaModalOpen && data.connected) {
			if (waWasQrShown) {
				closeWaQrModal();
			} else {
				showWaModalState('connected');
				stopWaQrRefreshOnly();
			}
		}
		return data;
	})
	.catch(function() {
		updateWaStatusIndicator({
			status_key: 'unreachable',
			status_label: 'Tidak bisa dihubungi',
			connected: false,
			reason: 'Gagal memeriksa status koneksi ke server.'
		});
	});
}

function showWaModalState(state, payloadText) {
	const loadingEl   = document.getElementById('wa-qr-loading');
	const qrBoxEl     = document.getElementById('wa-qr-box');
	const connEl      = document.getElementById('wa-qr-connected');
	const errEl       = document.getElementById('wa-qr-error');
	const errTextEl   = document.getElementById('wa-qr-error-text');
	const qrImgEl     = document.getElementById('wa-qr-img');
	const reloadBtnEl = document.getElementById('btn-wa-qr-reload');

	loadingEl.classList.add('hidden');
	qrBoxEl.classList.add('hidden');
	connEl.classList.add('hidden');
	errEl.classList.add('hidden');

	if (state === 'loading') {
		loadingEl.classList.remove('hidden');
		if (reloadBtnEl) reloadBtnEl.disabled = true;
	} else if (state === 'qr') {
		qrImgEl.src = payloadText || '';
		qrBoxEl.classList.remove('hidden');
		if (reloadBtnEl) reloadBtnEl.disabled = false;
	} else if (state === 'connected') {
		qrImgEl.src = '';
		connEl.classList.remove('hidden');
		if (reloadBtnEl) reloadBtnEl.disabled = false;
	} else {
		qrImgEl.src = '';
		errTextEl.textContent = payloadText || 'Gagal memuat QR Code.';
		errEl.classList.remove('hidden');
		if (reloadBtnEl) reloadBtnEl.disabled = false;
	}
}

function stopWaQrRefreshOnly() {
	if (waQrTimer) {
		clearInterval(waQrTimer);
		waQrTimer = null;
	}
}

function stopWaModalTimers() {
	isWaModalOpen = false;
	waWasQrShown  = false;
	if (waStatusTimer) {
		clearInterval(waStatusTimer);
		waStatusTimer = null;
	}
	stopWaQrRefreshOnly();
	if (waQrAbortCtrl) {
		waQrAbortCtrl.abort();
		waQrAbortCtrl = null;
	}
}

function loadWaQr(showSpinner) {
	if (!isWaModalOpen) return;

	if (showSpinner) {
		showWaModalState('loading');
	}

	if (waQrAbortCtrl) {
		waQrAbortCtrl.abort();
	}
	waQrAbortCtrl = new AbortController();

	const body = new URLSearchParams();
	body.append(csrfName, csrfHash);

	fetch(waQrUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
		body: body.toString(),
		signal: waQrAbortCtrl.signal
	})
	.then(function(r) { return r.json(); })
	.then(function(res) {
		if (res.csrf_token) syncCsrfToken(res.csrf_token);
		if (!isWaModalOpen) return;

		if (res.connected) {
			showWaModalState('connected');
			if (waStatusTimer) {
				clearInterval(waStatusTimer);
				waStatusTimer = null;
			}
			stopWaQrRefreshOnly();
			updateWaStatusIndicator({
				status_key: 'connected',
				status_label: 'Terhubung',
				connected: true,
				reason: 'Perangkat WhatsApp terhubung.'
			});
			return;
		}

		if (res.success && res.qr_base64) {
			waWasQrShown = true;
			showWaModalState('qr', res.qr_base64);
		} else {
			showWaModalState('error', res.message || res.reason || 'Gagal mengambil QR Code dari Fonnte.');
			if (res.unreachable) {
				updateWaStatusIndicator({
					status_key: 'unreachable',
					status_label: 'Tidak bisa dihubungi',
					connected: false,
					reason: res.message || res.reason
				});
			}
		}
	})
	.catch(function(err) {
		if (err && err.name === 'AbortError') return;
		if (!isWaModalOpen) return;
		showWaModalState('error', 'Server tidak bisa menghubungi api.fonnte.com.');
	});
}

function openWaQrModal() {
	stopWaModalTimers();
	isWaModalOpen = true;
	waWasQrShown  = false;
	uiOpenModal('modal-wa-qr');

	const unsavedToken = (document.getElementById('wa_token').value || '').trim();
	if (!hasWaToken && unsavedToken === '') {
		showWaModalState('error', 'Token Fonnte belum diisi. Masukkan token dan klik Simpan Pengaturan terlebih dahulu.');
		return;
	}
	if (unsavedToken !== '') {
		showWaModalState('error', 'Token baru di kolom isian belum disimpan. Klik Simpan Pengaturan terlebih dahulu.');
		return;
	}

	loadWaQr(true);
	waStatusTimer = setInterval(function() {
		fetchWaStatus(true);
	}, 3000);
	waQrTimer = setInterval(function() {
		loadWaQr(false);
	}, 25000);
}

function closeWaQrModal() {
	stopWaModalTimers();
	uiCloseModal('modal-wa-qr');
}

function sendWaTestMessage() {
	const inputEl  = document.getElementById('wa_test_nomor');
	const btnEl    = document.getElementById('btn-wa-test');
	const resultEl = document.getElementById('wa-test-result');
	const nomor    = (inputEl.value || '').trim();

	resultEl.classList.remove('hidden', 'text-emerald-700', 'text-[#7F1D1D]');
	if (!nomor) {
		resultEl.classList.add('text-[#7F1D1D]');
		resultEl.textContent = 'Masukkan nomor WhatsApp tujuan terlebih dahulu.';
		inputEl.focus();
		return;
	}

	btnEl.disabled = true;
	resultEl.className = 'text-xs font-medium mt-2 text-[#475569]';
	resultEl.textContent = 'Mengirim pesan uji...';

	const body = new URLSearchParams();
	body.append(csrfName, csrfHash);
	body.append('nomor', nomor);

	fetch(waTestUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
		body: body.toString()
	})
	.then(function(r) { return r.json(); })
	.then(function(res) {
		if (res.csrf_token) syncCsrfToken(res.csrf_token);
		resultEl.classList.remove('hidden', 'text-[#475569]', 'text-emerald-700', 'text-[#7F1D1D]');
		if (res.success) {
			resultEl.classList.add('text-emerald-700');
		} else {
			resultEl.classList.add('text-[#7F1D1D]');
		}
		resultEl.textContent = res.message || (res.success ? 'Pesan uji terkirim.' : 'Gagal mengirim pesan uji.');
	})
	.catch(function() {
		resultEl.classList.remove('hidden', 'text-[#475569]');
		resultEl.classList.add('text-[#7F1D1D]');
		resultEl.textContent = 'Gagal menghubungi server saat mengirim pesan uji.';
	})
	.finally(function() {
		btnEl.disabled = false;
	});
}

function toggleWaGrupEdit(editing) {
	const savedBox = document.getElementById('wa-grup-saved-box');
	const inputBox = document.getElementById('wa-grup-input-box');
	const inputEl  = document.getElementById('wa_grup_id');
	if (!savedBox || !inputBox || !inputEl) return;

	if (editing) {
		savedBox.classList.add('hidden');
		inputBox.classList.remove('hidden');
		inputEl.value = '';
		inputEl.focus();
	} else {
		inputEl.value = '';
		inputBox.classList.add('hidden');
		savedBox.classList.remove('hidden');
	}
}

function sendWaGroupTestMessage() {
	const btnEl    = document.getElementById('btn-wa-test-grup');
	const resultEl = document.getElementById('wa-grup-test-result');
	const grupInp  = document.getElementById('wa_grup_id');
	const pendingGrup = grupInp ? (grupInp.value || '').trim() : '';

	resultEl.classList.remove('hidden', 'text-emerald-700', 'text-[#7F1D1D]');
	if (!hasWaGrupId && pendingGrup === '') {
		resultEl.classList.add('text-[#7F1D1D]');
		resultEl.textContent = 'ID Grup WhatsApp belum diisi. Simpan ID grup terlebih dahulu.';
		return;
	}
	if (pendingGrup !== '') {
		resultEl.classList.add('text-[#7F1D1D]');
		resultEl.textContent = 'ID Grup baru belum disimpan. Klik Simpan Pengaturan terlebih dahulu.';
		return;
	}

	btnEl.disabled = true;
	resultEl.className = 'text-xs font-medium mt-2 text-[#475569]';
	resultEl.textContent = 'Mengirim pesan uji ke grup...';

	const body = new URLSearchParams();
	body.append(csrfName, csrfHash);

	fetch(waTestGrupUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
		body: body.toString()
	})
	.then(function(r) { return r.json(); })
	.then(function(res) {
		if (res.csrf_token) syncCsrfToken(res.csrf_token);
		resultEl.classList.remove('hidden', 'text-[#475569]', 'text-emerald-700', 'text-[#7F1D1D]');
		if (res.success) {
			resultEl.classList.add('text-emerald-700');
		} else {
			resultEl.classList.add('text-[#7F1D1D]');
		}
		resultEl.textContent = res.message || (res.success ? 'Pesan uji grup terkirim.' : 'Gagal mengirim pesan uji grup.');
	})
	.catch(function() {
		resultEl.classList.remove('hidden', 'text-[#475569]');
		resultEl.classList.add('text-[#7F1D1D]');
		resultEl.textContent = 'Gagal menghubungi server saat mengirim pesan uji grup.';
	})
	.finally(function() {
		btnEl.disabled = false;
	});
}

function openWaRekapModal() {
	const warnEl   = document.getElementById('wa-rekap-manual-warn');
	const submitEl = document.getElementById('btn-submit-rekap-manual');
	if (warnEl && submitEl) {
		if (!hasWaGrupId) {
			warnEl.textContent = 'ID Grup WhatsApp belum tersimpan. Simpan ID grup terlebih dahulu.';
			warnEl.classList.remove('hidden');
			submitEl.disabled = true;
		} else {
			warnEl.textContent = '';
			warnEl.classList.add('hidden');
			submitEl.disabled = false;
		}
	}
	uiOpenModal('modal-wa-rekap-manual');
}

function submitWaRekapManual() {
	const formEl   = document.getElementById('form-wa-rekap-manual');
	const submitEl = document.getElementById('btn-submit-rekap-manual');
	if (!formEl || !hasWaGrupId) return;
	if (submitEl) submitEl.disabled = true;
	formEl.submit();
}

document.addEventListener('DOMContentLoaded', function() {
	if (hasWaToken) {
		fetchWaStatus(false);
	}

	// Izinkan tombol Enter di kolom nomor uji mengirim pesan uji tanpa submit form utama
	const testInput = document.getElementById('wa_test_nomor');
	if (testInput) {
		testInput.addEventListener('keydown', function(e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				sendWaTestMessage();
			}
		});
	}

	// Hentikan seluruh pemeriksaan berkala saat modal ditutup lewat Esc, klik latar, atau tombol X
	const waModalEl = document.getElementById('modal-wa-qr');
	if (waModalEl && typeof MutationObserver !== 'undefined') {
		const observer = new MutationObserver(function() {
			if (!waModalEl.classList.contains('opacity-100') && isWaModalOpen) {
				stopWaModalTimers();
			}
		});
		observer.observe(waModalEl, { attributes: true, attributeFilter: ['class'] });
	}
});
</script>
