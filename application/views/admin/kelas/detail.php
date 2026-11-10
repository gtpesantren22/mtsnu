<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Halaman Detail Kelas & Pengelolaan Siswa (Penempatan, Pindah Kelas, Keluarkan Siswa, & Riwayat)
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Tombol Kembali ke Daftar Kelas -->
<div class="mb-4">
	<a href="<?php echo site_url('admin/kelas'); ?>" class="inline-flex items-center text-xs font-semibold text-[#006CA8] hover:text-[#00598A] transition">
		<?php echo ui_icon('chevron-left', 'w-4 h-4 mr-1'); ?> Kembali ke Daftar Rombongan Belajar
	</a>
</div>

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

<!-- Header Informasi Kelas & Kartu Ringkasan -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 mb-6 shadow-sm">
	<!-- Baris Utama: Info Kelas di Kiri, Tombol Aksi di Kanan -->
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E2E8F0]">
		<div>
			<div class="flex flex-wrap items-center gap-2 mb-1.5">
				<h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">Kelas <?php echo html_escape($kelas->nama); ?></h1>
				<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-[#475569]">
					Tingkat <?php echo html_escape($kelas->tingkat ? $kelas->tingkat : '-'); ?>
				</span>
				<?php if ($kelas->tp_active): ?>
					<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
						Tahun Ajaran Aktif
					</span>
				<?php endif; ?>
			</div>
			<p class="text-xs sm:text-sm text-[#475569]">
				Tahun Pelajaran: <strong class="text-[#0F172A] font-semibold"><?php echo html_escape($kelas->tahun_pelajaran_nama); ?></strong>
			</p>
		</div>

		<!-- Tombol Tambah Siswa (Jelas di kanan, tidak berdesakan dengan statistik) -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Siswa ke Kelas', 'primary', array('onclick' => 'openModalTambahSiswaKelas()', 'class' => 'w-full sm:w-auto'), 'plus'); ?>
		</div>
	</div>

	<!-- Baris Statistik Ringkasan yang Lega & Terpisah Rapi -->
	<div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 pt-4">
		<div class="p-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl">
			<span class="block text-xs text-[#475569] font-medium">Siswa Aktif</span>
			<div class="flex items-baseline gap-1 mt-1">
				<span class="text-2xl font-bold text-[#006CA8]"><?php echo count($siswa_aktif); ?></span>
				<span class="text-xs text-[#475569]">peserta didik</span>
			</div>
		</div>

		<div class="p-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl">
			<span class="block text-xs text-[#475569] font-medium">Total Riwayat</span>
			<div class="flex items-baseline gap-1 mt-1">
				<span class="text-2xl font-bold text-[#0F172A]"><?php echo count($riwayat_siswa); ?></span>
				<span class="text-xs text-[#475569]">catatan</span>
			</div>
		</div>
	</div>
</div>


<!-- ==============================================================
     BAGIAN 1: DAFTAR SISWA AKTIF DI KELAS INI
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 mb-6 shadow-sm">
	<div class="flex items-center justify-between gap-3 mb-4 border-b border-[#E2E8F0] pb-3">
		<div>
			<h2 class="text-base font-bold text-[#0F172A]">Daftar Siswa Aktif</h2>
			<p class="text-xs text-[#475569] mt-0.5">Siswa yang saat ini aktif mengikuti proses KBM di Kelas <?php echo html_escape($kelas->nama); ?>.</p>
		</div>
		<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
			<?php echo count($siswa_aktif); ?> Siswa
		</span>
	</div>

	<!-- Tabel Siswa Aktif -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4 w-32">NIS</th>
					<th class="py-3 px-4">Nama Siswa</th>
					<th class="py-3 px-4 w-44">Tanggal Masuk</th>
					<th class="py-3 px-4 w-40">Kontak Orang Tua</th>
					<th class="py-3 px-4 w-28 text-center">Status</th>
					<th class="py-3 px-4 w-48 text-right">Kelola</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($siswa_aktif)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada siswa aktif di kelas ini. Klik tombol Tambah Siswa ke Kelas di atas untuk menempatkan siswa.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = 1; ?>
					<?php foreach ($siswa_aktif as $sa): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4 font-mono font-semibold text-xs text-[#006CA8] whitespace-nowrap">
								<?php echo html_escape($sa->nis); ?>
							</td>
							<td class="py-3.5 px-4">
								<div class="flex items-center gap-2">
									<span class="font-semibold text-sm text-[#0F172A]"><?php echo html_escape($sa->siswa_nama); ?></span>
									<span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded bg-gray-100 text-[#475569]">
										<?php echo ($sa->jk === 'P') ? 'P' : 'L'; ?>
									</span>
								</div>
								<?php if ($sa->keterangan && $sa->keterangan !== 'Masuk kelas'): ?>
									<p class="text-[11px] text-[#475569] mt-0.5 italic"><?php echo html_escape($sa->keterangan); ?></p>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#0F172A]">
								<?php echo format_tanggal_indo($sa->tgl_masuk, FALSE); ?>
							</td>
							<td class="py-3.5 px-4 text-xs font-mono text-[#475569] whitespace-nowrap">
								<?php if ($sa->no_hp_bapak): ?>
									<div>Bpk: <?php echo html_escape($sa->no_hp_bapak); ?></div>
								<?php elseif ($sa->no_hp_ibu): ?>
									<div>Ibu: <?php echo html_escape($sa->no_hp_ibu); ?></div>
								<?php else: ?>
									<span class="text-gray-400 italic">-</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php echo ui_badge('aktif'); ?>
							</td>
							<td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
								<!-- Tombol Pindah Kelas -->
								<button type="button"
										onclick="openModalPindahKelas(<?php echo (int)$sa->kelas_siswa_id; ?>, '<?php echo html_escape(addslashes($sa->siswa_nama)); ?>', '<?php echo html_escape(addslashes($sa->nis)); ?>')"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2.5 rounded-lg border border-[#006CA8] hover:bg-[#F8FAFC] transition"
										title="Pindahkan siswa ini ke kelas lain">
									Pindah Kelas
								</button>

								<!-- Tombol Keluarkan Siswa -->
								<button type="button"
										onclick="openModalKeluarkanSiswa(<?php echo (int)$sa->kelas_siswa_id; ?>, '<?php echo html_escape(addslashes($sa->siswa_nama)); ?>', '<?php echo html_escape(addslashes($sa->nis)); ?>')"
										class="inline-flex items-center text-[#7F1D1D] hover:text-red-900 font-medium text-xs py-1 px-2.5 rounded-lg bg-[#FEE2E2] hover:bg-[#FCD2D2] border border-[#FECACA] transition"
										title="Keluarkan siswa dari rombongan belajar ini">
									Keluarkan
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>


<!-- ==============================================================
     BAGIAN 2: RIWAYAT MUTASI SISWA DI KELAS INI
     "Riwayat siswa di kelas ini ditampilkan sebagai bagian halaman yang sama. Riwayat tidak pernah dihapus."
     ============================================================== -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<div class="flex items-center justify-between gap-3 mb-4 border-b border-[#E2E8F0] pb-3">
		<div>
			<h2 class="text-base font-bold text-[#0F172A]">Riwayat Siswa di Kelas Ini</h2>
			<p class="text-xs text-[#475569] mt-0.5">Catatan historis seluruh siswa yang pernah terdaftar, pindah kelas, atau keluar dari Kelas <?php echo html_escape($kelas->nama); ?>.</p>
		</div>
		<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-[#475569]">
			<?php echo count($riwayat_siswa); ?> Catatan
		</span>
	</div>

	<!-- Tabel Riwayat Mutasi -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4 w-32">NIS</th>
					<th class="py-3 px-4">Nama Siswa</th>
					<th class="py-3 px-4 w-40">Tanggal Masuk</th>
					<th class="py-3 px-4 w-40">Tanggal Keluar</th>
					<th class="py-3 px-4 w-36 text-center">Status</th>
					<th class="py-3 px-4">Keterangan Riwayat</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($riwayat_siswa)): ?>
					<tr>
						<td colspan="7" class="p-0">
							<?php echo ui_empty_state('Belum ada riwayat mutasi siswa di kelas ini.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no_riw = 1; ?>
					<?php foreach ($riwayat_siswa as $rw): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no_riw++; ?>
							</td>
							<td class="py-3.5 px-4 font-mono font-semibold text-xs text-[#006CA8] whitespace-nowrap">
								<?php echo html_escape($rw->nis); ?>
							</td>
							<td class="py-3.5 px-4 font-semibold text-sm">
								<?php echo html_escape($rw->siswa_nama); ?>
								<span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold rounded bg-gray-100 text-[#475569] ml-1">
									<?php echo ($rw->jk === 'P') ? 'P' : 'L'; ?>
								</span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#0F172A]">
								<?php echo format_tanggal_indo($rw->tgl_masuk, FALSE); ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#0F172A]">
								<?php echo $rw->tgl_keluar ? format_tanggal_indo($rw->tgl_keluar, FALSE) : '<span class="text-gray-400 italic">Masih Aktif</span>'; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<?php if ($rw->status_kelas === 'aktif'): ?>
									<?php echo ui_badge('aktif'); ?>
								<?php elseif ($rw->status_kelas === 'pindah_kelas'): ?>
									<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">Pindah Kelas</span>
								<?php else: ?>
									<?php echo ui_badge('keluar'); ?>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-xs text-[#475569]">
								<?php echo html_escape($rw->keterangan ? $rw->keterangan : '-'); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>


<!-- ==============================================================
     MODAL 1: FORM TAMBAH SISWA KE KELAS (Ukuran Sedang - md)
     "Tambah siswa: pilih dari siswa yang belum punya kelas aktif di tahun pelajaran itu, dengan tanggal masuk."
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$options_siswa = '<option value="">-- Pilih Siswa yang Tersedia --</option>';
	if (empty($siswa_tersedia))
	{
		$options_siswa = '<option value="">(Semua siswa aktif sudah memiliki kelas di tahun ajaran ini)</option>';
	}
	else
	{
		foreach ($siswa_tersedia as $st)
		{
			$options_siswa .= '<option value="' . (int)$st->id . '">';
			$options_siswa .= html_escape($st->nis) . ' - ' . html_escape($st->nama) . ' (' . $st->jk . ')';
			$options_siswa .= '</option>';
		}
	}

	$today = date('Y-m-d');

	$body_tambah_siswa = '
	<form id="form-tambah-siswa-kelas" method="post" action="' . site_url('admin/kelas/tambah-siswa') . '">
		' . $csrf_field . '
		<input type="hidden" name="kelas_id" value="' . (int)$kelas->id . '">

		<div class="space-y-4">
			<div>
				<label for="pilih-siswa-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pilih Siswa <span class="text-red-500">*</span></label>
				<select id="pilih-siswa-id" name="siswa_id" required ' . (empty($siswa_tersedia) ? 'disabled' : '') . ' class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $options_siswa . '
				</select>
				<p class="mt-1 text-xs text-[#475569]">Hanya menampilkan siswa yang belum terdaftar di kelas mana pun pada Tahun Ajaran ' . html_escape($kelas->tahun_pelajaran_nama) . '.</p>
			</div>

			<div>
				<label for="tgl-masuk" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Masuk Kelas <span class="text-red-500">*</span></label>
				<input type="date" id="tgl-masuk" name="tgl_masuk" value="' . $today . '" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div>
				<label for="ket-masuk" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan / Catatan (Opsional)</label>
				<input type="text" id="ket-masuk" name="keterangan" placeholder="Contoh: Siswa baru / registrasi awal" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>
		</div>
	</form>';

	$footer_tambah_siswa = '
		<button type="button" onclick="uiCloseModal(\'modal-tambah-siswa-kelas\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-tambah-siswa-kelas" ' . (empty($siswa_tersedia) ? 'disabled' : '') . ' class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm ' . (empty($siswa_tersedia) ? 'opacity-50 cursor-not-allowed' : '') . '">Simpan ke Kelas</button>
	';

	echo ui_modal('modal-tambah-siswa-kelas', 'Tambah Siswa ke Kelas ' . $kelas->nama, $body_tambah_siswa, $footer_tambah_siswa, 'md');
?>


<!-- ==============================================================
     MODAL 2: FORM PINDAH KELAS SISWA (Ukuran Sedang - md)
     "Pindah kelas: pilih kelas tujuan dan tanggal. Baris lama diberi tgl_keluar dan status pindah_kelas,
      baris baru dibuat dengan tgl_masuk yang sama."
     ============================================================== -->
<?php
	$options_kelas_tujuan = '<option value="">-- Pilih Kelas Tujuan --</option>';
	if (empty($kelas_tujuan))
	{
		$options_kelas_tujuan = '<option value="">(Belum ada kelas lain di tahun ajaran ini)</option>';
	}
	else
	{
		foreach ($kelas_tujuan as $kt)
		{
			$options_kelas_tujuan .= '<option value="' . (int)$kt->id . '">';
			$options_kelas_tujuan .= 'Kelas ' . html_escape($kt->nama) . ' (Tingkat ' . html_escape($kt->tingkat ? $kt->tingkat : '-') . ')';
			$options_kelas_tujuan .= '</option>';
		}
	}

	$body_pindah_kelas = '
	<form id="form-pindah-kelas" method="post" action="' . site_url('admin/kelas/pindah-siswa') . '">
		' . $csrf_field . '
		<input type="hidden" name="kelas_id" value="' . (int)$kelas->id . '">
		<input type="hidden" name="kelas_siswa_id" id="pindah-kelas-siswa-id" value="">

		<div class="space-y-4">
			<!-- Info Siswa -->
			<div class="p-3 bg-gray-50 border border-[#E2E8F0] rounded-xl">
				<span class="text-xs text-[#475569] block">Siswa yang akan dipindahkan:</span>
				<span class="text-sm font-bold text-[#0F172A]" id="pindah-label-siswa">-</span>
			</div>

			<!-- Pilihan Kelas Tujuan -->
			<div>
				<label for="pilih-kelas-tujuan-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kelas Tujuan (Tahun Ajaran ' . html_escape($kelas->tahun_pelajaran_nama) . ') <span class="text-red-500">*</span></label>
				<select id="pilih-kelas-tujuan-id" name="kelas_tujuan_id" required ' . (empty($kelas_tujuan) ? 'disabled' : '') . ' class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $options_kelas_tujuan . '
				</select>
			</div>

			<!-- Tanggal Pindah / Mutasi -->
			<div>
				<label for="tanggal-pindah" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Pindah / Masuk Kelas Baru <span class="text-red-500">*</span></label>
				<input type="date" id="tanggal-pindah" name="tanggal_pindah" value="' . $today . '" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<!-- Alasan Pindah -->
			<div>
				<label for="pindah-alasan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alasan / Catatan Pemindahan</label>
				<input type="text" id="pindah-alasan" name="keterangan" placeholder="Contoh: Penyesuaian kapasitas rombel" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<p class="text-xs text-[#475569] leading-relaxed">
				Sistem akan menandai tanggal keluar pada Kelas ' . html_escape($kelas->nama) . ' dan secara otomatis membuat catatan penempatan aktif baru di kelas tujuan pada tanggal yang sama. Riwayat mutasi tetap tersimpan utuh.
			</p>
		</div>
	</form>';

	$footer_pindah_kelas = '
		<button type="button" onclick="uiCloseModal(\'modal-pindah-kelas\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-pindah-kelas" ' . (empty($kelas_tujuan) ? 'disabled' : '') . ' class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm ' . (empty($kelas_tujuan) ? 'opacity-50 cursor-not-allowed' : '') . '">Simpan Pindah Kelas</button>
	';

	echo ui_modal('modal-pindah-kelas', 'Pindah Kelas Siswa', $body_pindah_kelas, $footer_pindah_kelas, 'md');
?>


<!-- ==============================================================
     MODAL 3: FORM KELUARKAN SISWA DARI KELAS (Ukuran Sedang - md)
     "Keluarkan: tanggal dan status keluar. Riwayat tidak pernah dihapus."
     ============================================================== -->
<?php
	$body_keluarkan_siswa = '
	<form id="form-keluarkan-siswa" method="post" action="' . site_url('admin/kelas/keluarkan-siswa') . '">
		' . $csrf_field . '
		<input type="hidden" name="kelas_id" value="' . (int)$kelas->id . '">
		<input type="hidden" name="kelas_siswa_id" id="keluar-kelas-siswa-id" value="">

		<div class="space-y-4">
			<!-- Info Siswa -->
			<div class="p-3 bg-red-50 border border-[#FECACA] rounded-xl">
				<span class="text-xs text-[#7F1D1D] block">Siswa yang akan dikeluarkan dari Kelas ' . html_escape($kelas->nama) . ':</span>
				<span class="text-sm font-bold text-[#7F1D1D]" id="keluar-label-siswa">-</span>
			</div>

			<!-- Tanggal Keluar -->
			<div>
				<label for="tgl-keluar" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Keluar dari Kelas <span class="text-red-500">*</span></label>
				<input type="date" id="tgl-keluar" name="tgl_keluar" value="' . $today . '" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<!-- Alasan Keluar -->
			<div>
				<label for="keluar-alasan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alasan / Keterangan Keluar</label>
				<input type="text" id="keluar-alasan" name="keterangan" placeholder="Contoh: Pindah domisili / pengunduran diri" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<p class="text-xs text-red-600 leading-relaxed font-medium">
				Perhatian: Siswa tidak lagi tercatat sebagai peserta aktif di kelas ini per tanggal keluar. Seluruh data historis tetap tersimpan utuh di sistem.
			</p>
		</div>
	</form>';

	$footer_keluarkan_siswa = '
		<button type="button" onclick="uiCloseModal(\'modal-keluarkan-siswa\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-keluarkan-siswa" class="h-12 sm:h-[42px] px-5 bg-[#FEE2E2] text-[#7F1D1D] hover:bg-[#FCD2D2] border border-[#FECACA] rounded-xl text-sm font-medium transition">Keluarkan Siswa</button>
	';

	echo ui_modal('modal-keluarkan-siswa', 'Keluarkan Siswa dari Kelas', $body_keluarkan_siswa, $footer_keluarkan_siswa, 'md');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL CLIENT-SIDE UNTUK DETAIL KELAS
     ============================================================== -->
<script>
function openModalTambahSiswaKelas() {
	document.getElementById('form-tambah-siswa-kelas').reset();
	document.getElementById('tgl-masuk').value = '<?php echo $today; ?>';
	uiOpenModal('modal-tambah-siswa-kelas');
}

function openModalPindahKelas(kelasSiswaId, namaSiswa, nis) {
	document.getElementById('form-pindah-kelas').reset();
	document.getElementById('pindah-kelas-siswa-id').value = kelasSiswaId;
	document.getElementById('pindah-label-siswa').textContent = namaSiswa + ' (NIS: ' + nis + ')';
	document.getElementById('tanggal-pindah').value = '<?php echo $today; ?>';
	uiOpenModal('modal-pindah-kelas');
}

function openModalKeluarkanSiswa(kelasSiswaId, namaSiswa, nis) {
	document.getElementById('form-keluarkan-siswa').reset();
	document.getElementById('keluar-kelas-siswa-id').value = kelasSiswaId;
	document.getElementById('keluar-label-siswa').textContent = namaSiswa + ' (NIS: ' + nis + ')';
	document.getElementById('tgl-keluar').value = '<?php echo $today; ?>';
	uiOpenModal('modal-keluarkan-siswa');
}
</script>

