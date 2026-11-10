<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * View: Form Pengisian / Pengubahan Jurnal KBM Guru
 * Dimuat di dalam layouts/guru.php
 * Sesuai Bagian 4, 6, 10, 11, dan 12 ATURAN_INDUK.md:
 * - Judul (jam ke-, kelas, mapel, tanggal)
 * - Daftar siswa dengan tombol pilihan H, S, I, A (44px, default H semua)
 * - Kolom materi (wajib) dan catatan (opsional)
 * - Tombol Simpan yang menempel di bawah layar
 */
?>

<!-- Pesan Flash Notifikasi bila ada -->
<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Judul Halaman di Area Konten (Sesuai Bagian 12 Aturan Induk) -->
<div class="pt-1">
	<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Form Jurnal KBM</h2>
	<p class="text-xs text-[#475569] mt-0.5">Pengisian presensi siswa dan materi pembelajaran</p>
</div>

<form method="post" action="<?php echo site_url('guru/jurnal/simpan'); ?>" id="form-jurnal" class="pb-28 space-y-4">
	<!-- CSRF Token & Hidden Jadwal ID -->
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
	<input type="hidden" name="jadwal_id" value="<?php echo (int)$jadwal_id; ?>">

	<!-- ==============================================================
	     KARTU 1: INFORMASI JADWAL & MATA PELAJARAN
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
		<div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] mb-3">
			<div class="flex items-center gap-2">
				<span class="px-2.5 py-1 rounded-md bg-[#006CA8] text-white font-bold text-xs whitespace-nowrap">
					<?php echo html_escape(isset($sesi) ? $sesi->jam_label : format_rentang_jam($jadwal->jam_ke)); ?>
				</span>
				<span class="text-sm font-bold text-[#0F172A]">
					Kelas <?php echo html_escape($jadwal->kelas_nama); ?>
				</span>
			</div>
			<span class="text-xs text-[#475569] font-medium">
				<?php echo tanggal_indonesia($today, FALSE); ?>
			</span>
		</div>

		<div>
			<h3 class="text-base font-bold text-[#0F172A] leading-tight">
				<?php echo html_escape($jadwal->mapel_nama); ?>
			</h3>
			<p class="text-xs text-[#475569] mt-0.5">
				Kode Mapel: <span class="font-mono"><?php echo html_escape($jadwal->mapel_kode); ?></span>
			</p>
		</div>

		<?php if ($is_pengganti): ?>
			<div class="mt-3 p-3 rounded-xl bg-[#FEF3C7] border border-[#FDE68A] text-xs text-[#78350F] flex items-center gap-2">
				<?php echo ui_icon('alert-circle', 'w-4 h-4 flex-shrink-0 text-[#78350F]'); ?>
				<span>Anda mengajar sesi ini sebagai <strong>Guru Pengganti</strong> (Menggantikan <?php echo html_escape($guru_asli_nama); ?>).</span>
			</div>
		<?php endif; ?>

		<?php if (isset($sesi) && $sesi->status_sesi === 'sebagian'): ?>
			<div class="mt-3 p-3 rounded-xl bg-[#FEF3C7] border border-[#FDE68A] text-xs text-[#78350F] flex items-center gap-2">
				<?php echo ui_icon('alert-circle', 'w-4 h-4 flex-shrink-0 text-[#78350F]'); ?>
				<span>Sebagian jam pada sesi ini sudah terisi (<?php echo (int)$sesi->jumlah_terisi; ?> dari <?php echo (int)$sesi->jumlah_jam; ?> jam). Simpan untuk melengkapi seluruh sesi.</span>
			</div>
		<?php endif; ?>
	</div>


	<!-- ==============================================================
	     KARTU 2: DAFTAR ABSENSI SISWA (Tombol Pilihan 44px H, S, I, A)
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-4 sm:p-5 shadow-card">

		<!-- Header Daftar & Ringkasan Realtime -->
		<div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E2E8F0] mb-3.5">
			<div>
				<h4 class="text-sm font-bold text-[#0F172A] leading-tight flex items-center gap-1.5">
					<?php echo ui_icon('users', 'w-4 h-4 text-[#006CA8]'); ?>
					<span>Absensi Siswa</span>
				</h4>
				<p class="text-[11px] text-[#475569] mt-0.5">
					Total <?php echo count($siswa_list); ?> siswa di kelas ini.
				</p>
			</div>

			<!-- Live Counter Pil Status -->
			<div class="flex items-center gap-1.5 text-xs font-bold select-none">
				<span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200" title="Hadir">
					H: <span id="cnt-h">0</span>
				</span>
				<span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 border border-amber-200" title="Sakit">
					S: <span id="cnt-s">0</span>
				</span>
				<span class="px-2 py-0.5 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]" title="Izin">
					I: <span id="cnt-i">0</span>
				</span>
				<span class="px-2 py-0.5 rounded-lg bg-red-100 text-red-800 border border-red-200" title="Alpa">
					A: <span id="cnt-a">0</span>
				</span>
			</div>
		</div>

		<?php if (empty($siswa_list)): ?>
			<div class="py-6 text-center text-xs text-[#64748B]">
				Belum ada data siswa aktif di kelas ini pada tanggal jurnal.
			</div>
		<?php else: ?>
			<div class="divide-y divide-[#E2E8F0]">
				<?php
				$no = 1;
				foreach ($siswa_list as $sw):
					$sid = (int)$sw->siswa_id;
					// Nilai bawaan H semua jika belum disimpan
					$current_st = isset($saved_status[$sid]) ? $saved_status[$sid] : 'H';
					$current_ket = isset($saved_ket[$sid]) ? $saved_ket[$sid] : '';
				?>
					<div class="py-3 first:pt-0 last:pb-0" id="row-siswa-<?php echo $sid; ?>">
						<div class="flex items-center justify-between gap-2.5">

							<!-- Nomor & Nama Siswa -->
							<div class="min-w-0 flex-1">
								<div class="flex items-center gap-2">
									<span class="text-xs text-[#64748B] font-mono w-5 flex-shrink-0">
										<?php echo $no++; ?>.
									</span>
									<div class="min-w-0">
										<span class="text-xs font-bold text-[#0F172A] block truncate leading-tight">
											<?php echo html_escape($sw->siswa_nama); ?>
										</span>
										<span class="text-[10px] text-[#64748B] block truncate">
											NIS: <?php echo html_escape($sw->nis); ?> &bull; <?php echo ($sw->jk === 'L') ? 'Laki-laki' : 'Perempuan'; ?>
										</span>
									</div>
								</div>
							</div>

							<!-- 4 Tombol Pilihan H, S, I, A (Ukuran Standar 44 x 44 px Sesuai Desain Sistem) -->
							<div class="flex items-center gap-1 flex-shrink-0 select-none">
								<!-- Input Tersembunyi Penyimpan Nilai Status -->
								<input type="hidden"
									name="siswa[<?php echo $sid; ?>][status]"
									id="input-status-<?php echo $sid; ?>"
									value="<?php echo html_escape($current_st); ?>"
									class="status-siswa-input"
									data-siswa-id="<?php echo $sid; ?>">

								<!-- Tombol H (Hadir) -->
								<button type="button"
									onclick="pilihStatusSiswa(<?php echo $sid; ?>, 'H')"
									id="btn-h-<?php echo $sid; ?>"
									class="btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'H') ? 'bg-emerald-600 text-white border-emerald-700 shadow-xs ring-2 ring-emerald-500/30' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									H
								</button>

								<!-- Tombol S (Sakit) -->
								<button type="button"
									onclick="pilihStatusSiswa(<?php echo $sid; ?>, 'S')"
									id="btn-s-<?php echo $sid; ?>"
									class="btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'S') ? 'bg-amber-500 text-white border-amber-600 shadow-xs ring-2 ring-amber-400/30' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									S
								</button>

								<!-- Tombol I (Izin) -->
								<button type="button"
									onclick="pilihStatusSiswa(<?php echo $sid; ?>, 'I')"
									id="btn-i-<?php echo $sid; ?>"
									class="btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'I') ? 'bg-[#006CA8] text-white border-[#00598A] shadow-xs ring-2 ring-[#006CA8]/30' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									I
								</button>

								<!-- Tombol A (Alpa) -->
								<button type="button"
									onclick="pilihStatusSiswa(<?php echo $sid; ?>, 'A')"
									id="btn-a-<?php echo $sid; ?>"
									class="btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'A') ? 'bg-red-600 text-white border-red-700 shadow-xs ring-2 ring-red-500/30' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									A
								</button>
							</div>

						</div>

						<!-- Kolom Keterangan Tambahan untuk Siswa jika S / I / A -->
						<div id="ket-box-<?php echo $sid; ?>" class="mt-2 <?php echo ($current_st === 'H') ? 'hidden' : ''; ?> pl-7">
							<input type="text"
								name="siswa[<?php echo $sid; ?>][keterangan]"
								id="input-ket-<?php echo $sid; ?>"
								value="<?php echo html_escape($current_ket); ?>"
								placeholder="Keterangan sakit / izin / surat (opsional)"
								class="w-full h-9 px-3 bg-[#F8FAFC] border border-[#CBD5E1] rounded-lg text-xs text-[#0F172A] focus:outline-none focus:ring-1 focus:ring-[#006CA8]">
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	</div>


	<!-- ==============================================================
	     KARTU 3: MATERI PEMBELAJARAN & CATATAN KBM
	     ============================================================== -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card space-y-4">
		<div>
			<label for="materi" class="block text-sm font-bold text-[#0F172A] mb-1.5">
				Materi Pembelajaran <span class="text-red-500">*</span>
			</label>
			<textarea id="materi"
				name="materi"
				rows="3"
				required
				placeholder="Tuliskan pokok materi / kompetensi yang disampaikan pada jam ini..."
				class="w-full p-3.5 bg-white border border-[#64748B] rounded-xl text-xs sm:text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition"><?php echo html_escape($materi); ?></textarea>
			<p class="text-[11px] text-[#475569] mt-1">
				Wajib diisi sesuai kegiatan pembelajaran nyata di kelas.
			</p>
		</div>

		<div>
			<label for="catatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">
				Catatan KBM (Opsional)
			</label>
			<textarea id="catatan"
				name="catatan"
				rows="2"
				placeholder="Catatan kendala, penugasan PR, atau kejadian khusus selama KBM..."
				class="w-full p-3 bg-white border border-[#64748B] rounded-xl text-xs sm:text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition"><?php echo html_escape($catatan); ?></textarea>
		</div>
	</div>


	<!-- ==============================================================
	     BOTTOM STICKY BAR: TOMBOL SIMPAN YANG MENEMPEL DI BAWAH LAYAR
	     Sesuai Aturan Bagian 11 & Spesifikasi Tahap
	     ============================================================== -->
	<div class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-sm border-t border-[#E2E8F0] p-3 shadow-lg select-none">
		<div class="max-w-md md:max-w-lg mx-auto flex items-center gap-2.5">
			<a href="<?php echo site_url('guru/beranda'); ?>"
				class="h-12 px-4 rounded-xl border border-[#64748B] text-[#0F172A] hover:bg-[#F8FAFC] text-xs font-semibold flex items-center justify-center transition flex-shrink-0">
				Batal
			</a>
			<button type="submit"
				class="flex-1 h-12 bg-[#006CA8] hover:bg-[#00598A] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm flex items-center justify-center gap-2 transition focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
				<?php echo ui_icon('check', 'w-5 h-5'); ?>
				<span>Simpan Jurnal KBM</span>
			</button>
		</div>
	</div>

</form>


<!-- Logika JavaScript Interaktif Pilihan H, S, I, A & Live Counter -->
<script>
	/**
	 * Ubah status kehadiran siswa saat tombol H / S / I / A diklik
	 */
	function pilihStatusSiswa(siswaId, status) {
		const inputEl = document.getElementById('input-status-' + siswaId);
		if (!inputEl) return;

		inputEl.value = status;

		// Reset semua tombol baris ini
		const buttons = {
			'H': document.getElementById('btn-h-' + siswaId),
			'S': document.getElementById('btn-s-' + siswaId),
			'I': document.getElementById('btn-i-' + siswaId),
			'A': document.getElementById('btn-a-' + siswaId)
		};

		const defaultStyle = 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]';

		for (const key in buttons) {
			if (buttons[key]) {
				buttons[key].className = 'btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center ' + defaultStyle;
			}
		}

		// Terapkan style aktif sesuai tombol yang dipilih
		if (status === 'H' && buttons['H']) {
			buttons['H'].className = 'btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-emerald-600 text-white border-emerald-700 shadow-xs ring-2 ring-emerald-500/30';
		} else if (status === 'S' && buttons['S']) {
			buttons['S'].className = 'btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-amber-500 text-white border-amber-600 shadow-xs ring-2 ring-amber-400/30';
		} else if (status === 'I' && buttons['I']) {
			buttons['I'].className = 'btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-[#006CA8] text-white border-[#00598A] shadow-xs ring-2 ring-[#006CA8]/30';
		} else if (status === 'A' && buttons['A']) {
			buttons['A'].className = 'btn-hsia w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-red-600 text-white border-red-700 shadow-xs ring-2 ring-red-500/30';
		}

		// Tampilkan atau sembunyikan kolom keterangan opsional
		const ketBox = document.getElementById('ket-box-' + siswaId);
		if (ketBox) {
			if (status === 'H') {
				ketBox.classList.add('hidden');
			} else {
				ketBox.classList.remove('hidden');
			}
		}

		// Perbarui hitungan ringkasan
		hitungStatistikPresensi();
	}

	/**
	 * Hitung jumlah H, S, I, A secara realtime
	 */
	function hitungStatistikPresensi() {
		let h = 0,
			s = 0,
			i = 0,
			a = 0;
		const inputs = document.querySelectorAll('.status-siswa-input');

		inputs.forEach(input => {
			const val = input.value;
			if (val === 'H') h++;
			else if (val === 'S') s++;
			else if (val === 'I') i++;
			else if (val === 'A') a++;
		});

		const elH = document.getElementById('cnt-h');
		const elS = document.getElementById('cnt-s');
		const elI = document.getElementById('cnt-i');
		const elA = document.getElementById('cnt-a');

		if (elH) elH.textContent = h;
		if (elS) elS.textContent = s;
		if (elI) elI.textContent = i;
		if (elA) elA.textContent = a;
	}

	// Inisialisasi hitungan saat DOM siap
	document.addEventListener('DOMContentLoaded', function() {
		hitungStatistikPresensi();
	});
</script>