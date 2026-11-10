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
	     TOMBOL SIMPAN TUNGGAL
	     ============================================================== -->
	<div class="flex items-center justify-end gap-3 pt-2">
		<?php echo ui_button('Simpan Pengaturan', 'primary', array('type' => 'submit'), 'check'); ?>
	</div>

</form>

<script>
/**
 * Handler pembaruan badge status saat sakelar ON/OFF ditekan
 */
function onToggleSwitch(checkbox, badgeId) {
	const badge = document.getElementById(badgeId);
	if (!badge) return;

	if (checkbox.checked) {
		badge.textContent = 'Aktif';
		badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
	} else {
		badge.textContent = 'Nonaktif';
		badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-300';
	}
}
</script>
