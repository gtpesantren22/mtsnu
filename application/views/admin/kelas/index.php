<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Data Rombongan Belajar / Kelas
 * Sesuai Bagian 4, 11, dan 12 ATURAN_INDUK.md.
 */
?>

<!-- Baris Judul & Deskripsi Ringkas -->
<div class="mb-5">
	<h1 class="text-xl font-bold text-[#0F172A] tracking-tight">Rombongan Belajar</h1>
	<p class="text-xs text-[#475569] mt-1">Kelola data kelas per tahun pelajaran dan alokasi penempatan siswa.</p>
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

<!-- Kontainer Kartu Utama -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">

	<!-- Toolbar Daftar Data (Satu Pencarian + SATU Filter Tahun Pelajaran + Tombol Tambah Kelas) -->
	<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">
		<form method="get" action="<?php echo site_url('admin/kelas'); ?>" class="flex-1 flex flex-col sm:flex-row gap-2">
			<!-- Satu Kolom Pencarian -->
			<div class="flex-1 min-w-0">
				<?php echo ui_input_icon('q', 'Cari nama kelas atau tingkat...', $q, 'search'); ?>
			</div>

			<!-- SATU Filter: Tahun Pelajaran -->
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

			<div class="flex-shrink-0">
				<button type="submit" class="w-full sm:w-auto h-12 sm:h-[42px] px-4 bg-white border border-[#64748B] text-[#0F172A] rounded-xl text-sm font-medium hover:bg-[#F8FAFC] transition">
					Cari
				</button>
			</div>

			<?php if ($q || $tp_filter): ?>
				<div class="flex-shrink-0">
					<a href="<?php echo site_url('admin/kelas'); ?>" class="w-full sm:w-auto h-12 sm:h-[42px] px-3.5 bg-gray-100 hover:bg-gray-200 text-[#475569] rounded-xl text-sm font-medium flex items-center justify-center transition" title="Reset Pencarian & Filter">
						Reset
					</a>
				</div>
			<?php endif; ?>
		</form>

		<!-- Tombol Tambah Kelas -->
		<div class="flex-shrink-0">
			<?php echo ui_button('Tambah Kelas', 'primary', array('onclick' => 'openModalTambahKelas()'), 'plus'); ?>
		</div>
	</div>

	<!-- Tabel Responsif Daftar Kelas -->
	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0] mb-4">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 w-12 text-center">No</th>
					<th class="py-3 px-4">Nama Rombel / Kelas</th>
					<th class="py-3 px-4 w-28 text-center">Tingkat</th>
					<th class="py-3 px-4 w-44">Tahun Pelajaran</th>
					<th class="py-3 px-4 w-36 text-center">Siswa Aktif</th>
					<th class="py-3 px-4 w-52 text-right">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_kelas)): ?>
					<tr>
						<td colspan="6" class="p-0">
							<?php echo ui_empty_state('Belum ada data rombongan belajar yang cocok.'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php $no = ($page - 1) * $limit + 1; ?>
					<?php foreach ($list_kelas as $k): ?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 text-center text-xs text-[#475569] font-medium">
								<?php echo $no++; ?>
							</td>
							<td class="py-3.5 px-4">
								<a href="<?php echo site_url('admin/kelas/detail/' . (int)$k->id); ?>" class="font-bold text-sm text-[#006CA8] hover:underline flex items-center gap-1.5">
									Kelas <?php echo html_escape($k->nama); ?>
								</a>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-[#475569]">
									Kelas <?php echo html_escape($k->tingkat ? $k->tingkat : '-'); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="font-medium text-xs text-[#0F172A]">
									<?php echo html_escape($k->tahun_pelajaran_nama ? $k->tahun_pelajaran_nama : '-'); ?>
								</span>
								<?php if ($k->tp_active): ?>
									<span class="ml-1 text-[10px] text-[#0C4A6E] font-semibold bg-[#E0F2FE] px-1.5 py-0.5 rounded">Aktif</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 text-center whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]">
									<?php echo (int)$k->total_siswa_aktif; ?> Siswa
								</span>
							</td>
							<td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
								<!-- Tombol Kelola / Detail Siswa -->
								<a href="<?php echo site_url('admin/kelas/detail/' . (int)$k->id); ?>"
								   class="inline-flex items-center text-[#0C4A6E] hover:text-[#006CA8] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE] transition"
								   title="Kelola Siswa di Kelas Ini">
									<?php echo ui_icon('users', 'w-3.5 h-3.5 mr-1'); ?> Kelola Siswa
								</a>

								<!-- Tombol Ubah Kelas -->
								<button type="button"
										onclick="openModalUbahKelas(<?php echo (int)$k->id; ?>)"
										class="inline-flex items-center text-[#006CA8] hover:text-[#00598A] font-medium text-xs py-1 px-2 rounded hover:bg-[#E0F2FE]/50 transition"
										title="Ubah Data Kelas">
									<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1'); ?> Ubah
								</button>

								<!-- Tombol Hapus Kelas -->
								<button type="button"
										onclick="openModalHapusKelas(<?php echo (int)$k->id; ?>, 'Kelas <?php echo html_escape(addslashes($k->nama)); ?> (<?php echo html_escape(addslashes($k->tahun_pelajaran_nama)); ?>)')"
										class="inline-flex items-center text-red-600 hover:text-red-800 font-medium text-xs py-1 px-2 rounded hover:bg-red-50 transition"
										title="Hapus Kelas">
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

		$this->load->view('partials/pagination', array(
			'current_page' => $page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $limit,
			'base_url'     => site_url('admin/kelas'),
			'page_param'   => 'page',
			'query_params' => $query_params,
		));
	?>

</div>


<!-- ==============================================================
     MODAL: FORM TAMBAH / UBAH KELAS (Ukuran Sedang - md)
     ============================================================== -->
<?php
	$csrf_field = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

	$tp_options = '';
	foreach ($all_tp as $tp_item)
	{
		$tp_options .= '<option value="' . (int)$tp_item->id . '">' . html_escape($tp_item->nama) . ($tp_item->is_active ? ' (Aktif)' : '') . '</option>';
	}

	$body_form_kelas = '
	<form id="form-kelas" method="post" action="' . site_url('admin/kelas/simpan') . '">
		' . $csrf_field . '
		<input type="hidden" name="id" id="kelas-id" value="">

		<div class="space-y-4">
			<div>
				<label for="kelas-tp-id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tahun Pelajaran <span class="text-red-500">*</span></label>
				<select id="kelas-tp-id" name="tahun_pelajaran_id" required class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					' . $tp_options . '
				</select>
			</div>

			<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<div>
					<label for="kelas-tingkat" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tingkat / Jenjang</label>
					<select id="kelas-tingkat" name="tingkat" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
						<option value="7">Tingkat 7</option>
						<option value="8">Tingkat 8</option>
						<option value="9">Tingkat 9</option>
					</select>
				</div>
				<div>
					<label for="kelas-nama" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Rombel / Kelas <span class="text-red-500">*</span></label>
					<input type="text" id="kelas-nama" name="nama" required maxlength="30" placeholder="Contoh: 7A, 8B, 9C" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm font-bold text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
				</div>
			</div>
			<p class="text-xs text-[#475569]">Nama kelas harus unik dalam satu tahun ajaran yang sama.</p>
		</div>
	</form>';

	$footer_form_kelas = '
		<button type="button" onclick="uiCloseModal(\'modal-form-kelas\')" class="h-12 sm:h-[42px] px-5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<button type="submit" form="form-kelas" class="h-12 sm:h-[42px] px-5 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-sm font-medium transition shadow-sm">Simpan</button>
	';

	echo ui_modal('modal-form-kelas', 'Tambah Rombongan Belajar', $body_form_kelas, $footer_form_kelas, 'md');
?>


<!-- ==============================================================
     MODAL: KONFIRMASI HAPUS KELAS (Ukuran Kecil - sm)
     ============================================================== -->
<?php
	$body_hapus_kelas = '
		<p class="text-sm text-[#475569] leading-relaxed mb-2">Apakah Anda yakin ingin menghapus data rombongan belajar ini?</p>
		<div class="bg-gray-50 p-3 rounded-xl border border-[#E2E8F0] text-sm">
			<p class="font-bold text-[#0F172A]" id="hapus-kelas-label">-</p>
		</div>
		<p class="text-xs text-red-600 mt-2.5 font-medium leading-relaxed">
			Perhatian: Kelas yang sudah memiliki riwayat penempatan siswa atau tercatat di jadwal/jurnal KBM tidak dapat dihapus.
		</p>
	';

	$footer_hapus_kelas = '
		<button type="button" onclick="uiCloseModal(\'modal-hapus-kelas\')" class="h-10 px-4 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-sm font-medium transition">Batal</button>
		<form id="form-hapus-kelas" action="" method="POST" class="inline m-0 p-0">
			' . $csrf_field . '
			<button type="submit" class="h-10 px-4 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-sm font-medium flex items-center justify-center transition cursor-pointer">Hapus</button>
		</form>
	';

	echo ui_modal('modal-hapus-kelas', 'Konfirmasi Hapus Kelas', $body_hapus_kelas, $footer_hapus_kelas, 'sm');
?>


<!-- ==============================================================
     JAVASCRIPT KONTROL CLIENT-SIDE UNTUK KELAS
     ============================================================== -->
<script>
function openModalTambahKelas() {
	document.getElementById('form-kelas').reset();
	document.getElementById('kelas-id').value = '';

	const titleEl = document.querySelector('#modal-form-kelas h3');
	if (titleEl) titleEl.textContent = 'Tambah Rombongan Belajar Baru';

	uiOpenModal('modal-form-kelas');
}

function openModalUbahKelas(id) {
	fetch('<?php echo site_url("admin/kelas/get-json/"); ?>' + id)
		.then(response => {
			if (!response.ok) throw new Error('Gagal mengambil data kelas');
			return response.json();
		})
		.then(res => {
			if (!res.success || !res.data) {
				alert(res.message || 'Gagal memuat data kelas.');
				return;
			}

			const k = res.data;
			document.getElementById('form-kelas').reset();
			document.getElementById('kelas-id').value = k.id;
			document.getElementById('kelas-tp-id').value = k.tahun_pelajaran_id;
			document.getElementById('kelas-nama').value = k.nama || '';
			document.getElementById('kelas-tingkat').value = k.tingkat || '7';

			const titleEl = document.querySelector('#modal-form-kelas h3');
			if (titleEl) titleEl.textContent = 'Ubah Kelas ' + k.nama;

			uiOpenModal('modal-form-kelas');
		})
		.catch(err => {
			console.error(err);
			alert('Terjadi kesalahan saat mengambil data kelas.');
		});
}

function openModalHapusKelas(id, namaLabel) {
	document.getElementById('hapus-kelas-label').textContent = namaLabel;
	document.getElementById('form-hapus-kelas').action = '<?php echo site_url("admin/kelas/hapus/"); ?>' + id;
	uiOpenModal('modal-hapus-kelas');
}
</script>

