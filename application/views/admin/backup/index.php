<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Backup & Restore Database (Khusus Admin Utama)
 * Sesuai Bagian 9, 10, 11, dan 12 ATURAN_INDUK.md:
 * - Satu tombol Backup Sekarang.
 * - Daftar berkas backup (nama, tanggal, ukuran) dengan aksi Unduh, Restore, dan Hapus.
 * - Restore dari berkas di daftar maupun unggahan berkas SQL dengan konfirmasi dua langkah (ketik KONFIRMASI).
 * - Informasi backup otomatis (cron CLI & URL ber-token) beserta retensi 14 berkas otomatis.
 */

$backups       = isset($backups) && is_array($backups) ? $backups : array();
$cron_token    = isset($cron_token) ? $cron_token : '';
$cron_url      = isset($cron_url) ? $cron_url : '';
$cron_cli_cmd  = isset($cron_cli_cmd) ? $cron_cli_cmd : '';
$retention_max = isset($retention_max) ? (int)$retention_max : 14;
$max_upload_mb = isset($max_upload_mb) ? (int)$max_upload_mb : 20;
?>

<!-- Header Mobile -->
<div class="lg:hidden pb-4 mb-4 border-b border-[#E2E8F0]">
	<h2 class="text-lg font-bold text-[#0F172A]">Backup &amp; Restore</h2>
	<p class="text-xs text-[#475569] mt-1">Cadangkan dan pulihkan database aplikasi dengan aman.</p>
</div>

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

<!-- Baris 1: Backup Manual & Restore dari Unggahan -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
	<!-- Kartu Backup Manual -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-4">
		<div>
			<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
				<?php echo ui_icon('database', 'w-5 h-5 text-[#006CA8]'); ?>
				<span>Backup Database Manual</span>
			</h3>
			<p class="text-sm text-[#475569] mt-2 leading-relaxed">
				Buat salinan cadangan seluruh data dan struktur tabel database ke penyimpanan aman di server saat ini juga.
			</p>
		</div>

		<form method="post" action="<?php echo site_url('admin/backup/buat'); ?>" class="pt-2">
			<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
			<?php echo ui_button('Backup Sekarang', 'primary', array('type' => 'submit', 'class' => 'w-full sm:w-auto'), 'database'); ?>
		</form>
	</div>

	<!-- Kartu Restore dari Unggahan File -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
		<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
			<?php echo ui_icon('history', 'w-5 h-5 text-[#006CA8]'); ?>
			<span>Restore dari Unggahan File</span>
		</h3>
		<p class="text-sm text-[#475569] mt-2 leading-relaxed">
			Unggah berkas <span class="font-semibold text-[#0F172A]">.sql</span> atau <span class="font-semibold text-[#0F172A]">.sql.gz</span> (maks. <?php echo (int)$max_upload_mb; ?> MB). Sistem otomatis membuat backup sebelum restore.
		</p>

		<form id="form-restore-upload" method="post" action="<?php echo site_url('admin/backup/restore'); ?>" enctype="multipart/form-data" class="mt-4 space-y-3">
			<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
			<input type="hidden" name="mode" value="unggah">
			<input type="hidden" name="konfirmasi" id="upload-konfirmasi-input" value="">

			<div>
				<label for="upload-sql-file" class="block text-xs font-semibold text-[#475569] mb-1.5">Pilih Berkas SQL</label>
				<input type="file"
					   id="upload-sql-file"
					   name="sql_file"
					   accept=".sql,.gz,.sql.gz"
					   class="w-full min-w-0 px-3 py-2 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none">
				<p id="upload-client-error" class="hidden mt-1.5 text-xs text-red-600 font-medium"></p>
			</div>

			<div>
				<?php echo ui_button('Restore File Ini', 'outline', array('type' => 'button', 'onclick' => 'triggerUploadRestore()', 'class' => 'w-full sm:w-auto'), 'history'); ?>
			</div>
		</form>
	</div>
</div>

<!-- Baris 2: Daftar Berkas Backup -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm mb-6">
	<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
		<div>
			<h3 class="text-base font-bold text-[#0F172A]">Daftar Berkas Backup</h3>
			<p class="text-xs text-[#475569] mt-1">Berkas tersimpan di folder terlindungi dan tidak dapat diakses langsung melalui URL.</p>
		</div>
		<span class="text-xs text-[#475569] font-medium whitespace-nowrap">
			<?php echo count($backups); ?> berkas tersimpan
		</span>
	</div>

	<div class="overflow-x-auto rounded-xl border border-[#E2E8F0]">
		<table class="w-full text-left border-collapse text-sm">
			<thead>
				<tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-xs font-bold text-[#475569] select-none">
					<th class="py-3 px-4 whitespace-nowrap">Nama Berkas</th>
					<th class="py-3 px-4 whitespace-nowrap">Tanggal Backup</th>
					<th class="py-3 px-4 whitespace-nowrap">Ukuran</th>
					<th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
				</tr>
			</thead>
			<tbody class="divide-y divide-[#E2E8F0] text-[#0F172A]">
				<?php if (empty($backups)): ?>
					<tr>
						<td colspan="4" class="p-0">
							<?php echo ui_empty_state('Belum ada berkas backup database.', '', 'database'); ?>
						</td>
					</tr>
				<?php else: ?>
					<?php foreach ($backups as $b): ?>
						<?php
							if ($b['type'] === 'auto')
							{
								$type_label = 'Otomatis';
								$type_cls   = 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
							}
							elseif ($b['type'] === 'pra_restore')
							{
								$type_label = 'Pra-Restore';
								$type_cls   = 'bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]';
							}
							else
							{
								$type_label = 'Manual';
								$type_cls   = 'bg-gray-100 text-[#475569] border border-gray-200';
							}
						?>
						<tr class="hover:bg-[#F8FAFC] transition">
							<td class="py-3.5 px-4 whitespace-nowrap">
								<div class="flex items-center gap-2">
									<span class="font-semibold text-[#0F172A]"><?php echo html_escape($b['name']); ?></span>
									<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold leading-none whitespace-nowrap <?php echo $type_cls; ?>">
										<?php echo html_escape($type_label); ?>
									</span>
								</div>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap">
								<span class="text-sm font-medium text-[#0F172A] block">
									<?php echo html_escape(tanggal_indonesia($b['modified_date'], TRUE)); ?>
								</span>
								<span class="text-xs text-[#475569] block mt-1">
									<?php echo html_escape($b['modified_time'] . ' WIB'); ?>
								</span>
							</td>
							<td class="py-3.5 px-4 whitespace-nowrap text-[#475569] font-medium">
								<?php echo html_escape($b['size_formatted']); ?>
							</td>
							<td class="py-3.5 px-4 text-right whitespace-nowrap">
								<div class="inline-flex items-center justify-end gap-2">
									<a href="<?php echo site_url('admin/backup/unduh?file=' . rawurlencode($b['name'])); ?>"
									   class="min-h-[40px] px-3 rounded-xl bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD] hover:bg-[#BAE6FD] text-xs font-semibold inline-flex items-center gap-1.5 transition">
										<?php echo ui_icon('download', 'w-4 h-4'); ?>
										<span>Unduh</span>
									</a>

									<button type="button"
											data-file="<?php echo html_escape($b['name']); ?>"
											onclick="openRestoreDaftarModal(this.getAttribute('data-file'))"
											class="min-h-[40px] px-3 rounded-xl bg-[#FFFBEB] text-[#78350F] border border-[#FDE68A] hover:bg-[#FEF3C7] text-xs font-semibold inline-flex items-center gap-1.5 transition">
										<?php echo ui_icon('history', 'w-4 h-4'); ?>
										<span>Restore</span>
									</button>

									<button type="button"
											data-file="<?php echo html_escape($b['name']); ?>"
											onclick="openDeleteBackupModal(this.getAttribute('data-file'))"
											class="min-h-[40px] px-3 rounded-xl bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] text-xs font-semibold inline-flex items-center gap-1.5 transition">
										<?php echo ui_icon('trash', 'w-4 h-4'); ?>
										<span>Hapus</span>
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<!-- Baris 3: Backup Otomatis & Petunjuk Cron -->
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-sm">
	<div class="border-b border-[#E2E8F0] pb-4 mb-5">
		<h3 class="text-base font-bold text-[#0F172A] flex items-center gap-2">
			<?php echo ui_icon('settings', 'w-5 h-5 text-[#006CA8]'); ?>
			<span>Backup Otomatis &amp; Petunjuk Cron</span>
		</h3>
		<p class="text-xs text-[#475569] mt-1 leading-relaxed">
			Jalankan salah satu perintah di bawah secara terjadwal (misalnya setiap pukul 02.00 WIB). Sistem menyimpan maksimal <?php echo (int)$retention_max; ?> berkas backup otomatis terbaru dan menghapus yang lebih lama.
		</p>
	</div>

	<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
		<!-- Petunjuk CLI -->
		<div class="space-y-3 min-w-0">
			<h4 class="text-sm font-bold text-[#0F172A]">1. Jalankan via CLI (VPS / Terminal Server)</h4>
			<p class="text-xs text-[#475569] leading-relaxed">
				Gunakan perintah berikut di crontab server atau Task Scheduler Windows tanpa memerlukan token HTTP:
			</p>
			<pre class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs text-[#0F172A] font-mono overflow-x-auto whitespace-nowrap">0 2 * * * <?php echo html_escape($cron_cli_cmd); ?> &gt;/dev/null 2&gt;&amp;1</pre>
			<p class="text-xs text-[#475569]">
				Uji langsung di terminal dengan: <code class="px-2 py-0.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-md font-mono text-[#0F172A]">php index.php cron_backup</code>
			</p>
		</div>

		<!-- Petunjuk HTTP URL Ber-Token -->
		<div class="space-y-3 min-w-0">
			<h4 class="text-sm font-bold text-[#0F172A]">2. Jalankan via URL Terproteksi Token (Cron Shared Hosting)</h4>
			<p class="text-xs text-[#475569] leading-relaxed">
				Jaga kerahasiaan URL ini. Token diverifikasi di server sebelum backup otomatis dijalankan.
			</p>

			<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
				<input type="text"
					   id="cron-url-input"
					   readonly
					   value="<?php echo html_escape($cron_url); ?>"
					   class="w-full min-w-0 flex-1 h-12 sm:h-[42px] px-3.5 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs font-mono text-[#0F172A]">
				<button type="button"
						onclick="copyCronUrl()"
						class="h-12 sm:h-[42px] px-4 rounded-xl border border-[#64748B] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#0F172A] flex-shrink-0 transition">
					Salin URL
				</button>
			</div>

			<div class="flex flex-wrap items-center justify-between gap-2">
				<span id="copy-cron-status" class="text-xs text-emerald-700 font-medium hidden">URL cron berhasil disalin.</span>
				<button type="button"
						onclick="uiOpenModal('modal-reset-token')"
						class="text-xs font-semibold text-[#006CA8] hover:underline ml-auto">
					Buat Ulang Token Rahasia
				</button>
			</div>

			<pre class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs text-[#0F172A] font-mono overflow-x-auto whitespace-nowrap">0 2 * * * curl -sS "<?php echo html_escape($cron_url); ?>" &gt;/dev/null 2&gt;&amp;1</pre>
		</div>
	</div>
</div>

<!-- Form Tersembunyi Restore dari Daftar -->
<form id="form-restore-daftar" method="post" action="<?php echo site_url('admin/backup/restore'); ?>" class="hidden">
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
	<input type="hidden" name="mode" value="daftar">
	<input type="hidden" name="file" id="daftar-restore-file" value="">
	<input type="hidden" name="konfirmasi" id="daftar-restore-konfirmasi" value="">
</form>

<!-- Modal Konfirmasi Dua Langkah Restore (Ukuran sm) -->
<?php
$restore_modal_body = '
	<div class="space-y-4">
		<div class="p-3.5 bg-[#FEE2E2] border border-[#FECACA] text-[#7F1D1D] rounded-xl text-xs leading-relaxed">
			<strong>Perhatian:</strong> Seluruh data database saat ini akan diganti dengan isi berkas cadangan. Sebelum restore dijalankan, sistem akan otomatis membuat backup pengaman terlebih dahulu.
		</div>
		<div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl text-xs text-[#475569]">
			Sumber restore: <strong id="restore-source-label" class="text-[#0F172A]">-</strong>
		</div>
		<div>
			<label for="restore-confirm-input" class="block text-xs font-semibold text-[#0F172A] mb-1.5">
				Ketik tepat kata <span class="text-[#7F1D1D]">KONFIRMASI</span> untuk melanjutkan
			</label>
			<input type="text"
				   id="restore-confirm-input"
				   autocomplete="off"
				   placeholder="KONFIRMASI"
				   class="w-full h-12 sm:h-[42px] px-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] focus:outline-none">
			<p id="restore-confirm-error" class="hidden mt-1.5 text-xs text-red-600 font-medium"></p>
		</div>
	</div>
';
$restore_modal_footer =
	ui_button('Batal', 'outline', array('onclick' => "uiCloseModal('modal-restore-confirm')")) .
	ui_button('Ya, Restore Database', 'danger', array('id' => 'btn-submit-restore', 'onclick' => 'submitRestoreModal()'));

echo ui_modal('modal-restore-confirm', 'Konfirmasi Restore Database', $restore_modal_body, $restore_modal_footer, 'sm');
?>

<!-- Modal Konfirmasi Hapus Backup (Ukuran sm) -->
<?php
$delete_modal_body = '
	<form id="form-delete-backup" method="post" action="' . site_url('admin/backup/hapus') . '" class="space-y-3">
		<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">
		<input type="hidden" name="file" id="delete-backup-file" value="">
		<p class="text-sm text-[#475569] leading-relaxed">
			Hapus berkas backup <strong id="delete-backup-label" class="text-[#0F172A]"></strong>? Berkas yang dihapus tidak dapat dikembalikan.
		</p>
	</form>
';
$delete_modal_footer =
	ui_button('Batal', 'outline', array('onclick' => "uiCloseModal('modal-delete-backup')")) .
	ui_button('Hapus', 'danger', array('type' => 'submit', 'form' => 'form-delete-backup'));

echo ui_modal('modal-delete-backup', 'Hapus Berkas Backup', $delete_modal_body, $delete_modal_footer, 'sm');
?>

<!-- Modal Konfirmasi Buat Ulang Token Cron (Ukuran sm) -->
<?php
$token_modal_body = '
	<form id="form-reset-token" method="post" action="' . site_url('admin/backup/reset-token') . '" class="space-y-3">
		<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">
		<p class="text-sm text-[#475569] leading-relaxed">
			Buat ulang token rahasia cron? URL cron lama akan langsung ditolak sehingga Anda perlu memperbarui konfigurasi cron yang memakai URL sebelumnya.
		</p>
	</form>
';
$token_modal_footer =
	ui_button('Batal', 'outline', array('onclick' => "uiCloseModal('modal-reset-token')")) .
	ui_button('Buat Ulang Token', 'primary', array('type' => 'submit', 'form' => 'form-reset-token'));

echo ui_modal('modal-reset-token', 'Buat Ulang Token Cron?', $token_modal_body, $token_modal_footer, 'sm');
?>

<script>
(function() {
	var restoreMode = '';
	var restoreTargetFile = '';
	var maxUploadBytes = <?php echo (int)$max_upload_mb * 1048576; ?>;

	window.openRestoreDaftarModal = function(fileName) {
		if (!fileName) return;
		restoreMode = 'daftar';
		restoreTargetFile = fileName;

		document.getElementById('restore-source-label').textContent = fileName;
		document.getElementById('restore-confirm-input').value = '';
		var errEl = document.getElementById('restore-confirm-error');
		errEl.textContent = '';
		errEl.classList.add('hidden');

		uiOpenModal('modal-restore-confirm');
	};

	window.triggerUploadRestore = function() {
		var fileInput = document.getElementById('upload-sql-file');
		var clientErr = document.getElementById('upload-client-error');
		clientErr.textContent = '';
		clientErr.classList.add('hidden');

		if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
			clientErr.textContent = 'Pilih berkas .sql atau .sql.gz terlebih dahulu.';
			clientErr.classList.remove('hidden');
			return;
		}

		var file = fileInput.files[0];
		var lowerName = (file.name || '').toLowerCase();
		if (!lowerName.endsWith('.sql') && !lowerName.endsWith('.sql.gz')) {
			clientErr.textContent = 'Format berkas harus .sql atau .sql.gz.';
			clientErr.classList.remove('hidden');
			return;
		}

		if (file.size <= 0) {
			clientErr.textContent = 'Berkas SQL kosong dan tidak dapat direstore.';
			clientErr.classList.remove('hidden');
			return;
		}

		if (file.size > maxUploadBytes) {
			clientErr.textContent = 'Ukuran berkas melebihi batas maksimal <?php echo (int)$max_upload_mb; ?> MB.';
			clientErr.classList.remove('hidden');
			return;
		}

		restoreMode = 'unggah';
		restoreTargetFile = file.name;

		document.getElementById('restore-source-label').textContent = 'Unggahan: ' + file.name;
		document.getElementById('restore-confirm-input').value = '';
		var modalErr = document.getElementById('restore-confirm-error');
		modalErr.textContent = '';
		modalErr.classList.add('hidden');

		uiOpenModal('modal-restore-confirm');
	};

	window.submitRestoreModal = function() {
		var inputEl = document.getElementById('restore-confirm-input');
		var errEl   = document.getElementById('restore-confirm-error');
		var btnEl   = document.getElementById('btn-submit-restore');
		var typed   = (inputEl ? inputEl.value : '').trim().toUpperCase();

		if (typed !== 'KONFIRMASI') {
			errEl.textContent = 'Ketik kata KONFIRMASI dengan tepat terlebih dahulu.';
			errEl.classList.remove('hidden');
			if (inputEl) inputEl.focus();
			return;
		}

		errEl.textContent = '';
		errEl.classList.add('hidden');

		if (btnEl) {
			btnEl.disabled = true;
		}

		if (restoreMode === 'daftar') {
			document.getElementById('daftar-restore-file').value = restoreTargetFile;
			document.getElementById('daftar-restore-konfirmasi').value = 'KONFIRMASI';
			document.getElementById('form-restore-daftar').submit();
		} else if (restoreMode === 'unggah') {
			document.getElementById('upload-konfirmasi-input').value = 'KONFIRMASI';
			document.getElementById('form-restore-upload').submit();
		}
	};

	window.openDeleteBackupModal = function(fileName) {
		if (!fileName) return;
		document.getElementById('delete-backup-file').value = fileName;
		document.getElementById('delete-backup-label').textContent = fileName;
		uiOpenModal('modal-delete-backup');
	};

	window.copyCronUrl = function() {
		var inputEl  = document.getElementById('cron-url-input');
		var statusEl = document.getElementById('copy-cron-status');
		if (!inputEl) return;

		var showCopied = function() {
			if (!statusEl) return;
			statusEl.classList.remove('hidden');
			setTimeout(function() {
				statusEl.classList.add('hidden');
			}, 3000);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(inputEl.value).then(showCopied, function() {
				inputEl.select();
				document.execCommand('copy');
				showCopied();
			});
		} else {
			inputEl.select();
			document.execCommand('copy');
			showCopied();
		}
	};

	document.addEventListener('DOMContentLoaded', function() {
		var confirmInput = document.getElementById('restore-confirm-input');
		if (confirmInput) {
			confirmInput.addEventListener('keydown', function(e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					submitRestoreModal();
				}
			});
		}
	});
})();
</script>

