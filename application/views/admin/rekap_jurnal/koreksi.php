<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Koreksi Jurnal KBM oleh Admin
 * Memungkinkan admin mengisi jurnal kosong tanggal lampau atau memperbarui jurnal yang sudah diisi.
 * Perubahan disimpan ke semua jam dalam sesi dengan penanda diubah_oleh_admin = 1 dan dicatat ke Activity_log.
 */

$csrf_name    = $this->security->get_csrf_token_name();
$csrf_hash    = $this->security->get_csrf_hash();
$siswa_kelas  = $detail['siswa_kelas'];
$saved_status = $detail['saved_status'];
$saved_ket    = $detail['saved_ket'];
?>

<?php if ($this->session->flashdata('error_msg')): ?>
	<?php echo ui_alert($this->session->flashdata('error_msg'), 'danger'); ?>
<?php endif; ?>

<!-- Navigasi Kembali & Judul -->
<div class="flex items-center gap-3 mb-6">
	<a href="<?php echo html_escape($back_url); ?>"
	   class="h-11 px-4 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-sm font-medium text-[#0F172A] inline-flex items-center gap-2 transition">
		<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?>
		<span>Kembali</span>
	</a>
	<div>
		<h2 class="text-lg font-bold text-[#0F172A]">Koreksi Jurnal KBM</h2>
		<p class="text-xs text-[#475569]">Perubahan diterapkan ke seluruh jam dalam sesi dan dicatat pada riwayat aktivitas.</p>
	</div>
</div>

<form method="post" action="<?php echo site_url('admin/rekap-jurnal/simpan-koreksi'); ?>" class="space-y-6">
	<input type="hidden" name="<?php echo html_escape($csrf_name); ?>" value="<?php echo html_escape($csrf_hash); ?>">
	<input type="hidden" name="tanggal" value="<?php echo html_escape($detail['tanggal']); ?>">
	<input type="hidden" name="jadwal_ids" value="<?php echo html_escape($detail['jadwal_ids_csv']); ?>">
	<input type="hidden" name="return_query" value="<?php echo html_escape($return_query); ?>">

	<!-- Info Sesi Jurnal -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0] mb-4">
			<div class="flex flex-wrap items-center gap-2">
				<span class="px-2.5 py-1 rounded-md bg-[#006CA8] text-white text-xs font-bold">
					<?php echo html_escape($detail['jam_label']); ?>
				</span>
				<span class="text-sm font-bold text-[#0F172A]">
					Kelas <?php echo html_escape($detail['kelas_nama']); ?>
				</span>
				<?php if ( ! empty($detail['is_pengganti'])): ?>
					<span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">
						Guru Pengganti
					</span>
				<?php endif; ?>
			</div>
			<span class="text-xs font-semibold text-[#475569]">
				<?php echo html_escape($detail['tanggal_indo']); ?>
			</span>
		</div>

		<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
			<div>
				<span class="text-xs text-[#475569] block">Mata Pelajaran</span>
				<strong class="text-[#0F172A]"><?php echo html_escape($detail['mapel_nama']); ?></strong>
			</div>
			<div>
				<span class="text-xs text-[#475569] block">Guru Pengajar</span>
				<strong class="text-[#0F172A]"><?php echo html_escape($detail['guru_nama']); ?></strong>
				<?php if ( ! empty($detail['is_pengganti']) && ! empty($detail['guru_asli_nama'])): ?>
					<span class="block text-xs text-[#78350F] mt-1">Menggantikan <?php echo html_escape($detail['guru_asli_nama']); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<span class="text-xs text-[#475569] block">Status Saat Ini</span>
				<strong class="text-[#0F172A]"><?php echo html_escape($detail['status_sesi_label']); ?></strong>
			</div>
		</div>
	</div>

	<!-- Daftar Kehadiran Siswa -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E2E8F0] mb-4">
			<div>
				<h3 class="text-base font-bold text-[#0F172A]">Kehadiran Siswa pada Tanggal Tersebut</h3>
				<p class="text-xs text-[#475569] mt-1">Total <?php echo count($siswa_kelas); ?> siswa terdaftar di kelas ini.</p>
			</div>
			<div class="flex items-center gap-1.5 text-xs font-bold select-none">
				<span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200">H: <span id="kr-cnt-h">0</span></span>
				<span class="px-2.5 py-1 rounded-lg bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]">S: <span id="kr-cnt-s">0</span></span>
				<span class="px-2.5 py-1 rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">I: <span id="kr-cnt-i">0</span></span>
				<span class="px-2.5 py-1 rounded-lg bg-red-100 text-[#7F1D1D] border border-[#FECACA]">A: <span id="kr-cnt-a">0</span></span>
			</div>
		</div>

		<?php if (empty($siswa_kelas)): ?>
			<div class="py-6 text-center text-sm text-[#475569]">
				Tidak ada siswa terdaftar pada tanggal jurnal tersebut.
			</div>
		<?php else: ?>
			<div class="divide-y divide-[#E2E8F0]">
				<?php $no = 1; foreach ($siswa_kelas as $sw): ?>
					<?php
						$sid         = (int)$sw->siswa_id;
						$current_st  = isset($saved_status[$sid]) ? $saved_status[$sid] : 'H';
						$current_ket = isset($saved_ket[$sid]) ? $saved_ket[$sid] : '';
					?>
					<div class="py-3.5">
						<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
							<div class="min-w-0 flex-1">
								<div class="flex items-center gap-2.5">
									<span class="text-xs text-[#64748B] font-semibold w-6 flex-shrink-0"><?php echo $no++; ?>.</span>
									<div class="min-w-0">
										<span class="text-sm font-bold text-[#0F172A] block truncate"><?php echo html_escape($sw->siswa_nama); ?></span>
										<span class="text-xs text-[#475569] block">
											NIS: <?php echo html_escape($sw->nis); ?> &bull; <?php echo ($sw->jk === 'L') ? 'Laki-laki' : 'Perempuan'; ?>
										</span>
									</div>
								</div>
							</div>

							<div class="flex items-center gap-1.5 flex-shrink-0 select-none">
								<input type="hidden"
									   name="siswa[<?php echo $sid; ?>][status]"
									   id="kr-input-status-<?php echo $sid; ?>"
									   value="<?php echo html_escape($current_st); ?>"
									   class="kr-status-input">

								<button type="button"
										onclick="krPilihStatus(<?php echo $sid; ?>, 'H')"
										id="kr-btn-h-<?php echo $sid; ?>"
										class="w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'H') ? 'bg-emerald-600 text-white border-emerald-400 shadow-sm' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									H
								</button>
								<button type="button"
										onclick="krPilihStatus(<?php echo $sid; ?>, 'S')"
										id="kr-btn-s-<?php echo $sid; ?>"
										class="w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'S') ? 'bg-amber-500 text-white border-transparent shadow-sm' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									S
								</button>
								<button type="button"
										onclick="krPilihStatus(<?php echo $sid; ?>, 'I')"
										id="kr-btn-i-<?php echo $sid; ?>"
										class="w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'I') ? 'bg-[#006CA8] text-white border-[#006CA8] shadow-sm' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									I
								</button>
								<button type="button"
										onclick="krPilihStatus(<?php echo $sid; ?>, 'A')"
										id="kr-btn-a-<?php echo $sid; ?>"
										class="w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center <?php echo ($current_st === 'A') ? 'bg-red-600 text-white border-transparent shadow-sm' : 'bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]'; ?>">
									A
								</button>
							</div>
						</div>

						<div id="kr-ket-box-<?php echo $sid; ?>" class="mt-2 <?php echo ($current_st === 'H') ? 'hidden' : ''; ?> ml-8">
							<input type="text"
								   name="siswa[<?php echo $sid; ?>][keterangan]"
								   value="<?php echo html_escape($current_ket); ?>"
								   placeholder="Keterangan sakit / izin (opsional)"
								   class="w-full h-10 px-3 bg-[#F8FAFC] border border-[#CBD5E1] rounded-lg text-xs text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Materi, Catatan & Alasan Koreksi (Wajib) -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
		<div>
			<label for="kr-materi" class="block text-sm font-bold text-[#0F172A] mb-1.5">
				Materi Pembelajaran <span class="text-red-600">*</span>
			</label>
			<textarea id="kr-materi"
					  name="materi"
					  rows="3"
					  required
					  placeholder="Tuliskan pokok materi yang diajarkan pada sesi ini..."
					  class="w-full p-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition"><?php echo html_escape($detail['materi']); ?></textarea>
		</div>

		<div>
			<label for="kr-catatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">
				Catatan KBM (Opsional)
			</label>
			<textarea id="kr-catatan"
					  name="catatan"
					  rows="2"
					  placeholder="Catatan tambahan atau penugasan..."
					  class="w-full p-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition"><?php echo html_escape($detail['catatan']); ?></textarea>
		</div>

		<div>
			<label for="kr-alasan" class="block text-sm font-bold text-[#0F172A] mb-1.5">
				Keterangan / Alasan Koreksi <span class="text-red-600">*</span>
			</label>
			<input type="text"
				   id="kr-alasan"
				   name="alasan_koreksi"
				   required
				   placeholder="Contoh: Guru berhalangan mengisi karena kendala akun, dilengkapi sesuai laporan fisik."
				   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] transition">
			<p class="text-xs text-[#475569] mt-1">
				Alasan koreksi wajib diisi dan akan tercatat pada Riwayat Aktivitas Admin.
			</p>
		</div>

		<div class="pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
			<a href="<?php echo html_escape($back_url); ?>"
			   class="h-12 sm:h-[42px] px-5 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-sm font-medium text-[#0F172A] inline-flex items-center justify-center transition">
				Batal
			</a>
			<button type="submit"
					class="h-12 sm:h-[42px] px-6 rounded-xl bg-[#006CA8] hover:bg-[#00598A] text-white text-sm font-semibold inline-flex items-center justify-center gap-2 shadow-sm transition">
				<?php echo ui_icon('check', 'w-5 h-5 text-white'); ?>
				<span>Simpan Koreksi Jurnal</span>
			</button>
		</div>
	</div>
</form>

<script>
function krPilihStatus(siswaId, status) {
	var inputEl = document.getElementById('kr-input-status-' + siswaId);
	if (!inputEl) return;
	inputEl.value = status;

	var btns = {
		H: document.getElementById('kr-btn-h-' + siswaId),
		S: document.getElementById('kr-btn-s-' + siswaId),
		I: document.getElementById('kr-btn-i-' + siswaId),
		A: document.getElementById('kr-btn-a-' + siswaId)
	};

	var defCls = 'w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-white text-[#475569] border-[#CBD5E1] hover:bg-[#F8FAFC]';
	for (var k in btns) {
		if (btns[k]) btns[k].className = defCls;
	}

	if (status === 'H' && btns.H) btns.H.className = 'w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-emerald-600 text-white border-emerald-400 shadow-sm';
	if (status === 'S' && btns.S) btns.S.className = 'w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-amber-500 text-white border-transparent shadow-sm';
	if (status === 'I' && btns.I) btns.I.className = 'w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-[#006CA8] text-white border-[#006CA8] shadow-sm';
	if (status === 'A' && btns.A) btns.A.className = 'w-11 h-11 rounded-xl text-xs font-bold border transition flex items-center justify-center bg-red-600 text-white border-transparent shadow-sm';

	var ketBox = document.getElementById('kr-ket-box-' + siswaId);
	if (ketBox) {
		if (status === 'H') ketBox.classList.add('hidden');
		else ketBox.classList.remove('hidden');
	}

	krHitung();
}

function krHitung() {
	var h = 0, s = 0, i = 0, a = 0;
	var inputs = document.querySelectorAll('.kr-status-input');
	for (var idx = 0; idx < inputs.length; idx++) {
		var v = inputs[idx].value;
		if (v === 'H') h++;
		else if (v === 'S') s++;
		else if (v === 'I') i++;
		else if (v === 'A') a++;
	}
	document.getElementById('kr-cnt-h').textContent = h;
	document.getElementById('kr-cnt-s').textContent = s;
	document.getElementById('kr-cnt-i').textContent = i;
	document.getElementById('kr-cnt-a').textContent = a;
}

document.addEventListener('DOMContentLoaded', krHitung);
</script>
