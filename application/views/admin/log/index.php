<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Riwayat Aktivitas (Admin Utama)
 * Hanya baca (tanpa ubah/hapus):
 * - Satu pencarian keterangan
 * - Filter rentang tanggal dan pengguna
 * - Pagination server, urut terbaru
 * - Kolom: waktu, pengguna, aksi, modul, keterangan, IP
 */

$q            = isset($q) ? $q : '';
$user_id      = isset($user_id) ? (int)$user_id : 0;
$tgl_mulai    = isset($tgl_mulai) ? $tgl_mulai : '';
$tgl_selesai  = isset($tgl_selesai) ? $tgl_selesai : '';
$has_filter   = isset($has_filter) ? (bool)$has_filter : FALSE;
$user_options = isset($user_options) ? $user_options : array();
$list_log     = isset($list_log) ? $list_log : array();

$role_labels = array(
	'admin_utama' => 'Admin Utama',
	'admin'       => 'Admin',
	'kepsek'      => 'Kepala Sekolah',
	'guru'        => 'Guru',
);

$modul_labels = array(
	'auth'            => 'Autentikasi',
	'profil'          => 'Profil',
	'tahun_pelajaran' => 'Tahun Pelajaran',
	'semester'        => 'Semester',
	'guru'            => 'Guru',
	'siswa'           => 'Siswa',
	'mapel'           => 'Mata Pelajaran',
	'kelas'           => 'Kelas',
	'kelas_siswa'     => 'Kelas Siswa',
	'jadwal'          => 'Jadwal',
	'absensi'         => 'Kehadiran',
	'guru_pengganti'  => 'Guru Pengganti',
	'jurnal'          => 'Jurnal KBM',
	'user'            => 'User',
	'pengaturan'      => 'Pengaturan',
	'hari_libur'      => 'Hari Libur',
	'backup'          => 'Backup & Restore',
);

$format_aksi_badge = function($aksi) {
	$aksi_key = strtolower(trim((string)$aksi));
	$label    = ucwords(str_replace('_', ' ', $aksi_key));

	$custom_labels = array(
		'login'           => 'Login',
		'login_gagal'     => 'Login Gagal',
		'logout'          => 'Logout',
		'tambah'          => 'Tambah',
		'ubah'            => 'Ubah',
		'hapus'           => 'Hapus',
		'aktifkan'        => 'Aktifkan',
		'ubah_password'   => 'Ubah Password',
		'ubah_role'       => 'Ubah Peran',
		'ubah_status'     => 'Ubah Status',
		'reset_password'  => 'Reset Password',
		'reset_perangkat' => 'Reset Perangkat',
		'input_izin'      => 'Input Izin',
		'input_sakit'     => 'Input Sakit',
		'input_dinas'     => 'Input Dinas',
		'koreksi_absen'   => 'Koreksi Absen',
		'hapus_absensi'   => 'Hapus Absensi',
		'koreksi_jurnal'  => 'Koreksi Jurnal',
		'backup'          => 'Backup',
		'restore'         => 'Restore',
	);

	if (isset($custom_labels[$aksi_key]))
	{
		$label = $custom_labels[$aksi_key];
	}

	if (in_array($aksi_key, array('login', 'aktifkan'), TRUE))
	{
		$cls = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
	}
	elseif (in_array($aksi_key, array('tambah', 'backup'), TRUE))
	{
		$cls = 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
	}
	elseif (in_array($aksi_key, array('hapus', 'hapus_absensi', 'login_gagal'), TRUE))
	{
		$cls = 'bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]';
	}
	elseif ($aksi_key === 'logout')
	{
		$cls = 'bg-gray-100 text-[#475569] border border-gray-200';
	}
	else
	{
		$cls = 'bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]';
	}

	return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold leading-none whitespace-nowrap ' . $cls . '">' . html_escape($label) . '</span>';
};
?>

<!-- Header Mobile -->
<div class="lg:hidden pb-4 mb-4 border-b border-[#E2E8F0]">
	<h2 class="text-lg font-bold text-[#0F172A]">Riwayat Aktivitas</h2>
	<p class="text-xs text-[#475569] mt-1">Catatan aktivitas penting sistem (hanya baca).</p>
</div>

<!-- Kartu Filter & Pencarian Tunggal -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm mb-6">
	<form method="get" action="<?php echo site_url('admin/log'); ?>" class="space-y-4">
		<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
			<div>
				<label for="q" class="block text-xs font-semibold text-[#475569] mb-1.5">Cari Keterangan</label>
				<?php echo ui_input_icon('q', 'Cari keterangan aktivitas...', $q, 'search'); ?>
			</div>

			<div>
				<label for="filter-tgl-mulai" class="block text-xs font-semibold text-[#475569] mb-1.5">Dari Tanggal</label>
				<input type="date"
					   id="filter-tgl-mulai"
					   name="tgl_mulai"
					   value="<?php echo html_escape($tgl_mulai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div>
				<label for="filter-tgl-selesai" class="block text-xs font-semibold text-[#475569] mb-1.5">Sampai Tanggal</label>
				<input type="date"
					   id="filter-tgl-selesai"
					   name="tgl_selesai"
					   value="<?php echo html_escape($tgl_selesai); ?>"
					   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			</div>

			<div>
				<label for="filter-user-id" class="block text-xs font-semibold text-[#475569] mb-1.5">Pengguna</label>
				<select id="filter-user-id"
						name="user_id"
						class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
					<option value="0">Semua Pengguna</option>
					<option value="-1" <?php echo ($user_id === -1) ? 'selected' : ''; ?>>Sistem / Tanpa Akun</option>
					<?php foreach ($user_options as $u): ?>
						<?php $u_role_text = isset($role_labels[$u->role]) ? $role_labels[$u->role] : ucfirst((string)$u->role); ?>
						<option value="<?php echo (int)$u->id; ?>" <?php echo ((int)$u->id === $user_id) ? 'selected' : ''; ?>>
							<?php echo html_escape($u->nama); ?> (@<?php echo html_escape($u->username); ?> &ndash; <?php echo html_escape($u_role_text); ?>)<?php echo ((int)$u->is_active === 0) ? ' [Nonaktif]' : ''; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="flex flex-wrap items-center justify-between gap-3 pt-1">
			<p class="text-xs text-[#475569]">
				Log aktivitas bersifat hanya baca dan diurutkan dari waktu terbaru.
			</p>

			<div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
				<button type="submit"
						class="h-12 sm:h-[42px] px-5 bg-[#006CA8] hover:bg-[#00598A] text-white text-sm font-medium rounded-xl inline-flex items-center justify-center gap-2 shadow-sm transition">
					<?php echo ui_icon('filter', 'w-4 h-4 text-white'); ?>
					<span>Tampilkan</span>
				</button>

				<?php if ($has_filter): ?>
					<a href="<?php echo site_url('admin/log'); ?>"
					   class="h-12 sm:h-[42px] px-4 bg-gray-100 hover:bg-gray-200 text-[#475569] text-sm font-medium rounded-xl inline-flex items-center justify-center transition">
						Reset
					</a>
				<?php endif; ?>
			</div>
		</div>
	</form>
</div>

<!-- Kartu Daftar Log Aktivitas -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
		<h3 class="text-base font-bold text-[#0F172A]">Daftar Riwayat Aktivitas</h3>
		<span class="text-xs text-[#475569] font-medium whitespace-nowrap">
			<?php echo number_format((int)$total_rows, 0, ',', '.'); ?> aktivitas tercatat
		</span>
	</div>

	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 whitespace-nowrap">Waktu</th>
					<th class="py-3 px-4 whitespace-nowrap">Pengguna</th>
					<th class="py-3 px-4 whitespace-nowrap">Aksi</th>
					<th class="py-3 px-4 whitespace-nowrap">Modul</th>
					<th class="py-3 px-4">Keterangan</th>
					<th class="py-3 px-4 whitespace-nowrap">IP</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($list_log)): ?>
					<tr>
						<td colspan="6" class="p-0">
							<?php echo ui_empty_state('Belum ada catatan aktivitas yang sesuai dengan filter.', '', 'history'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($list_log as $row): ?>
						<?php
							$modul_key   = strtolower(trim((string)$row->modul));
							$modul_label = isset($modul_labels[$modul_key]) ? $modul_labels[$modul_key] : ucwords(str_replace('_', ' ', $modul_key));
							$jam_wib     = ! empty($row->dibuat_pada) ? date('H:i:s', strtotime($row->dibuat_pada)) . ' WIB' : '-';
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="text-xs font-semibold text-[#0F172A] block">
									<?php echo html_escape(tanggal_indonesia($row->dibuat_pada, TRUE)); ?>
								</span>
								<span class="text-xs text-[#475569] block mt-1">
									<?php echo html_escape($jam_wib); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<?php if ( ! empty($row->user_nama)): ?>
									<?php $user_role_label = isset($role_labels[$row->user_role]) ? $role_labels[$row->user_role] : ucfirst((string)$row->user_role); ?>
									<span class="font-semibold text-[#0F172A] block">
										<?php echo html_escape($row->user_nama); ?>
									</span>
									<span class="text-xs text-[#475569] block mt-1">
										@<?php echo html_escape($row->user_username); ?> &bull; <?php echo html_escape($user_role_label); ?>
									</span>
								<?php elseif ( ! empty($row->user_id)): ?>
									<span class="text-xs font-medium text-[#475569] block">
										Pengguna #<?php echo (int)$row->user_id; ?>
									</span>
									<span class="text-xs text-[#64748B] block mt-1">
										Akun telah dihapus
									</span>
								<?php else: ?>
									<span class="text-xs font-medium text-[#475569] block">
										Sistem / Tanpa Akun
									</span>
								<?php endif; ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<?php echo $format_aksi_badge($row->aksi); ?>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-[#F8FAFC] text-[#475569] border border-[#E2E8F0] leading-none">
									<?php echo html_escape($modul_label); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 text-sm text-[#0F172A]">
								<div class="w-64 sm:w-auto leading-relaxed">
									<?php echo html_escape($row->keterangan ?: '-'); ?>
								</div>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#475569]">
								<?php echo html_escape( ! empty($row->ip) ? $row->ip : '-'); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<?php $this->load->view('partials/pagination', array(
		'current_page' => $page,
		'total_pages'  => $total_pages,
		'total_rows'   => $total_rows,
		'per_page'     => $per_page,
		'base_url'     => site_url('admin/log'),
		'query_params' => $query_params,
	)); ?>
</div>

