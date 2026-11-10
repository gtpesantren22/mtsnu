<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Halaman Profil & Ubah Kata Sandi
 * Dipakai oleh seluruh peran (Admin Utama, Admin, Guru, Kepala Sekolah).
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md:
 * - Avatar 96 px dan tombol Ganti Foto yang membuka modal sm (untuk Guru & Kepala Sekolah).
 * - Modal sm berisi: pratinjau, pilih file atau kamera, Simpan, Hapus foto.
 * - Tombol Keluar untuk Guru dan Kepala Sekolah.
 */
?>

<div class="max-w-xl mx-auto space-y-4">

	<!-- Judul Halaman di Area Konten (Sesuai Bagian 12 Aturan Induk) -->
	<div class="pt-1">
		<h2 class="text-xl font-bold text-[#0F172A] leading-tight">Profil Pengguna</h2>
		<p class="text-xs text-[#475569] mt-0.5">Kelola identitas profil dan kata sandi akun Anda</p>
	</div>

	<!-- Peringatan Wajib Ganti Password (jika aktif) -->
	<?php if ($wajib_ganti_password): ?>
		<?php echo ui_alert('Perhatian: Anda wajib mengganti kata sandi awal sebelum dapat melanjutkan ke menu lainnya demi keamanan akun.', 'warning'); ?>
	<?php endif; ?>

	<!-- Pesan Error / Sukses Flash -->
	<?php if ( ! empty($error_msg)): ?>
		<?php echo ui_alert(trim(strip_tags($error_msg)), 'danger'); ?>
	<?php endif; ?>

	<?php if ( ! empty($success_msg)): ?>
		<?php echo ui_alert(trim(strip_tags($success_msg)), 'success'); ?>
	<?php endif; ?>

	<?php if ( ! empty($warning_msg)): ?>
		<?php echo ui_alert(trim(strip_tags($warning_msg)), 'warning'); ?>
	<?php endif; ?>

	<!-- Kartu 1: Ringkasan Akun Pengguna & Avatar 96 px -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-card">
		<div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 sm:gap-5 text-center sm:text-left">
			<!-- Komponen Avatar 96 px (w-24 h-24) -->
			<div class="flex-shrink-0">
				<?php echo ui_avatar($user_photo, $user_name, 96); ?>
			</div>

			<!-- Informasi Akun & Tombol Ganti Foto -->
			<div class="min-w-0 flex-1">
				<h3 class="text-lg font-bold text-[#0F172A] truncate leading-tight"><?php echo html_escape($user_name); ?></h3>
				<div class="flex items-center justify-center sm:justify-start gap-2 mt-1.5">
					<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#F1F5F9] text-[#475569] border border-[#E2E8F0]">
						<?php echo ($role === 'kepsek') ? 'Kepala Sekolah' : (($role === 'guru') ? 'Guru Pengajar' : ucwords(str_replace('_', ' ', $role))); ?>
					</span>
				</div>

				<?php if (in_array($role, array('guru', 'kepsek'))): ?>
					<div class="mt-3.5 flex items-center justify-center sm:justify-start gap-2">
						<button type="button"
								onclick="openModalGantiFoto()"
								class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded-xl border border-[#006CA8] text-[#006CA8] bg-white hover:bg-[#E0F2FE]/60 transition shadow-2xs">
							<?php echo ui_icon('edit', 'w-3.5 h-3.5 mr-1.5'); ?>
							Ganti Foto
						</button>
						<?php if ( ! empty($user_photo)): ?>
							<button type="button"
							   onclick="submitHapusFoto()"
							   class="inline-flex items-center text-xs font-semibold px-2.5 py-1.5 rounded-xl border border-[#FECACA] text-[#7F1D1D] bg-[#FEE2E2] hover:bg-[#FCD2D2] transition shadow-2xs cursor-pointer">
								<?php echo ui_icon('trash', 'w-3.5 h-3.5 mr-1'); ?>
								Hapus
							</button>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Kartu 2: Form Ubah Kata Sandi -->
	<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-7 shadow-card">
		<div class="border-b border-[#E2E8F0] pb-3.5 mb-5">
			<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Ubah Kata Sandi</h3>
			<p class="text-xs text-[#475569] mt-1">Perbarui kata sandi akun Anda secara berkala. Minimal 6 karakter.</p>
		</div>

		<form action="<?php echo site_url('profil/simpan_password'); ?>" method="POST" class="space-y-4">
			<!-- CSRF Protection -->
			<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

			<!-- Kolom Kata Sandi Saat Ini -->
			<?php echo ui_input('current_password', 'Kata Sandi Saat Ini', '', 'password', array('placeholder' => 'Masukkan kata sandi lama', 'required' => TRUE)); ?>

			<!-- Kolom Kata Sandi Baru -->
			<?php echo ui_input('new_password', 'Kata Sandi Baru', '', 'password', array('placeholder' => 'Minimal 6 karakter', 'required' => TRUE)); ?>

			<!-- Kolom Konfirmasi Kata Sandi Baru -->
			<?php echo ui_input('confirm_password', 'Konfirmasi Kata Sandi Baru', '', 'password', array('placeholder' => 'Ulangi kata sandi baru', 'required' => TRUE)); ?>

			<!-- Tombol Simpan -->
			<div class="pt-2 flex items-center justify-end gap-3">
				<?php if ( ! $wajib_ganti_password): ?>
					<?php
						$back_url = in_array($role, array('admin_utama', 'admin')) ? site_url('admin/dashboard') : site_url('guru/beranda');
					?>
					<a href="<?php echo $back_url; ?>" class="inline-flex items-center justify-center font-medium text-sm rounded-xl border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] h-12 sm:h-[42px] px-5 transition">
						Batal
					</a>
				<?php endif; ?>
				<?php echo ui_button('Simpan Kata Sandi', 'primary', array('type' => 'submit'), 'check'); ?>
			</div>
		</form>
	</div>

	<!-- Kartu 3: Tombol Keluar (Dipindahkan ke Halaman Profil Sesuai Aturan Induk) -->
	<?php if (in_array($role, array('guru', 'kepsek'))): ?>
		<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 shadow-card">
			<div class="flex items-center justify-between gap-3">
				<div>
					<h3 class="text-sm font-bold text-[#0F172A] leading-tight">Keluar Aplikasi</h3>
					<p class="text-xs text-[#475569] mt-0.5">Akhiri sesi penggunaan pada perangkat ini</p>
				</div>
				<button type="button"
				   onclick="uiOpenModal('modal-konfirmasi-logout')"
				   class="h-11 px-4 inline-flex items-center justify-center font-bold text-xs sm:text-sm rounded-xl bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition focus:outline-none focus:ring-2 focus:ring-red-500 flex-shrink-0 cursor-pointer">
					<?php echo ui_icon('logout', 'w-4 h-4 mr-1.5 text-red-600'); ?>
					<span>Keluar</span>
				</button>
			</div>
		</div>
	<?php endif; ?>

</div>

<!-- ==============================================================
     MODAL GANTI FOTO PROFIL (Ukuran sm - Lebar maks 384 px)
     Sesuai aturan: pratinjau, pilih file atau kamera, Simpan, Hapus foto
     ============================================================== -->
<?php if (in_array($role, array('guru', 'kepsek'))): ?>
	<?php
		$initial_user = !empty($user_name) ? (function_exists('mb_substr') ? mb_strtoupper(mb_substr($user_name, 0, 1, 'UTF-8')) : strtoupper(substr($user_name, 0, 1))) : '?';
		$has_valid_photo = (!empty($user_photo) && (file_exists(FCPATH . 'uploads/guru/' . basename($user_photo)) || file_exists(FCPATH . $user_photo)));
		$current_photo_url = $has_valid_photo ? base_url('uploads/guru/' . basename($user_photo)) : '';

		$body_modal_foto = '
		<div class="flex flex-col items-center justify-center text-center space-y-4 py-1">
			<!-- Wadah Pratinjau Foto 96 px -->
			<div class="relative">
				<div id="preview-avatar-wrap" class="w-24 h-24 rounded-full overflow-hidden border-2 border-[#006CA8] bg-[#E0F2FE] flex items-center justify-center shadow-sm">
					<img id="preview-avatar-img" src="' . html_escape($current_photo_url) . '" data-orig-src="' . html_escape($current_photo_url) . '" alt="Pratinjau Foto" class="w-full h-full object-cover ' . ($has_valid_photo ? '' : 'hidden') . '">
					<span id="preview-avatar-init" class="text-3xl font-bold text-[#0C4A6E] select-none ' . ($has_valid_photo ? 'hidden' : '') . '">' . html_escape($initial_user) . '</span>
				</div>
			</div>

			<!-- Form Unggah Foto -->
			<form id="form-upload-foto" action="' . site_url('profil/upload_foto') . '" method="POST" enctype="multipart/form-data" class="w-full space-y-3">
				<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">

				<div class="text-left">
					<label for="input-foto-profil" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Pilih Foto (Galeri, Berkas, atau Kamera) <span class="text-red-500">*</span></label>
					<input type="file"
						   id="input-foto-profil"
						   name="foto"
						   accept="image/*"
						   required
						   onchange="handlePreviewFoto(this)"
						   class="w-full text-xs text-[#475569] file:mr-2.5 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#E0F2FE] file:text-[#0C4A6E] hover:file:bg-[#BAE6FD] border border-[#CBD5E1] rounded-xl p-1 bg-white cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#006CA8]">
					<p id="foto-status-msg" class="text-[11px] font-medium mt-1.5 hidden"></p>
					<p class="text-[11px] text-[#475569] mt-2 leading-relaxed">
						Format JPG, PNG, atau WebP (maks. 2 MB; foto besar otomatis diperkecil sebelum dikirim).<br>
						Sistem otomatis memotong tengah (1:1) dan memperkecil ke ukuran 400 &times; 400 px.
					</p>
				</div>
			</form>
		</div>
		';

		$footer_modal_foto = '
		<div class="w-full flex items-center justify-between gap-2">
			' . ($has_valid_photo ? '<button type="button" onclick="submitHapusFoto()" class="h-11 px-3 bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] rounded-xl text-xs font-semibold inline-flex items-center transition cursor-pointer">Hapus Foto</button>' : '<span></span>') . '

			<div class="flex items-center gap-2">
				<button type="button" onclick="uiCloseModal(\'modal-ganti-foto\')" class="h-11 px-3.5 border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] rounded-xl text-xs font-medium transition">
					Batal
				</button>
				<button type="submit" id="btn-simpan-foto" form="form-upload-foto" class="h-11 px-4 bg-[#006CA8] text-white hover:bg-[#00598A] rounded-xl text-xs font-semibold transition shadow-sm inline-flex items-center">
					' . ui_icon('check', 'w-3.5 h-3.5 mr-1') . ' Simpan Foto
				</button>
			</div>
		</div>
		';

		echo ui_modal('modal-ganti-foto', 'Ganti Foto Profil', $body_modal_foto, $footer_modal_foto, 'sm');
	?>

	<!-- Form Tersembunyi untuk Hapus Foto Profil (POST + CSRF) -->
	<form id="form-hapus-foto" action="<?php echo site_url('profil/hapus_foto'); ?>" method="POST" class="hidden">
		<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
	</form>

	<script>
	function submitHapusFoto() {
		if (confirm('Apakah Anda yakin ingin menghapus foto profil?')) {
			document.getElementById('form-hapus-foto').submit();
		}
	}
	function setFotoStatusMsg(text, tone) {
		const el = document.getElementById('foto-status-msg');
		if (!el) return;
		if (!text) {
			el.textContent = '';
			el.className = 'text-[11px] font-medium mt-1.5 hidden';
			return;
		}
		const colorClass = tone === 'error'
			? 'text-red-600'
			: (tone === 'info' ? 'text-[#006CA8]' : 'text-[#475569]');
		el.textContent = text;
		el.className = 'text-[11px] font-medium mt-1.5 ' + colorClass;
	}

	function setFotoSubmitBusy(isBusy) {
		const btn = document.getElementById('btn-simpan-foto');
		if (!btn) return;
		btn.disabled = !!isBusy;
		if (isBusy) {
			btn.classList.add('opacity-50', 'cursor-not-allowed');
		} else {
			btn.classList.remove('opacity-50', 'cursor-not-allowed');
		}
	}

	function resetPreviewFotoState() {
		const form = document.getElementById('form-upload-foto');
		if (form) form.reset();

		const imgEl = document.getElementById('preview-avatar-img');
		const initEl = document.getElementById('preview-avatar-init');
		const origSrc = imgEl ? (imgEl.getAttribute('data-orig-src') || '') : '';

		if (imgEl) {
			imgEl.src = origSrc;
			if (origSrc) {
				imgEl.classList.remove('hidden');
			} else {
				imgEl.classList.add('hidden');
			}
		}
		if (initEl) {
			if (origSrc) {
				initEl.classList.add('hidden');
			} else {
				initEl.classList.remove('hidden');
			}
		}

		setFotoSubmitBusy(false);
		setFotoStatusMsg('', 'muted');
	}

	function openModalGantiFoto() {
		resetPreviewFotoState();
		uiOpenModal('modal-ganti-foto');
	}

	function showAvatarPreview(dataUrl) {
		const imgEl = document.getElementById('preview-avatar-img');
		const initEl = document.getElementById('preview-avatar-init');
		if (imgEl) {
			imgEl.src = dataUrl;
			imgEl.classList.remove('hidden');
		}
		if (initEl) {
			initEl.classList.add('hidden');
		}
	}

	function perkecilFotoClient(file, maxBytes, maxDim) {
		return new Promise(function(resolve, reject) {
			const objUrl = URL.createObjectURL(file);
			const img = new Image();

			img.onload = function() {
				URL.revokeObjectURL(objUrl);

				let w = img.naturalWidth || img.width;
				let h = img.naturalHeight || img.height;
				if (!w || !h) {
					reject(new Error('Dimensi gambar tidak valid.'));
					return;
				}

				const renderWith = function(dimLimit, quality) {
					let tw = w;
					let th = h;
					const largest = Math.max(tw, th);
					if (largest > dimLimit) {
						const ratio = dimLimit / largest;
						tw = Math.max(1, Math.round(tw * ratio));
						th = Math.max(1, Math.round(th * ratio));
					}

					const canvas = document.createElement('canvas');
					canvas.width = tw;
					canvas.height = th;
					const ctx = canvas.getContext('2d');
					if (!ctx) {
						return Promise.reject(new Error('Canvas tidak tersedia.'));
					}

					ctx.fillStyle = '#FFFFFF';
					ctx.fillRect(0, 0, tw, th);
					ctx.drawImage(img, 0, 0, tw, th);

					return new Promise(function(resBlob, rejBlob) {
						if (!canvas.toBlob) {
							rejBlob(new Error('Konversi gambar tidak didukung browser.'));
							return;
						}
						canvas.toBlob(function(blob) {
							if (!blob) {
								rejBlob(new Error('Gagal memproses gambar.'));
								return;
							}
							resBlob({ blob: blob, dataUrl: canvas.toDataURL('image/jpeg', quality) });
						}, 'image/jpeg', quality);
					});
				};

				const attempts = [
					{ dim: maxDim, q: 0.85 },
					{ dim: maxDim, q: 0.72 },
					{ dim: 800, q: 0.75 },
					{ dim: 600, q: 0.7 }
				];

				let idx = 0;
				const nextAttempt = function() {
					if (idx >= attempts.length) {
						reject(new Error('Ukuran berkas foto masih melebihi 2 MB.'));
						return;
					}
					const cfg = attempts[idx++];
					renderWith(cfg.dim, cfg.q).then(function(res) {
						if (res.blob.size <= maxBytes) {
							const cleanBase = ((file.name || '').replace(/\.[^/.]+$/, '')) || 'foto-profil';
							const outFile = new File([res.blob], cleanBase + '.jpg', {
								type: 'image/jpeg',
								lastModified: Date.now()
							});
							resolve({ file: outFile, dataUrl: res.dataUrl });
						} else {
							nextAttempt();
						}
					}).catch(reject);
				};

				nextAttempt();
			};

			img.onerror = function() {
				URL.revokeObjectURL(objUrl);
				reject(new Error('Berkas gambar tidak dapat dibaca.'));
			};

			img.src = objUrl;
		});
	}

	function handlePreviewFoto(input) {
		if (!input || input.dataset.processing === '1') return;
		if (!input.files || !input.files[0]) {
			resetPreviewFotoState();
			return;
		}

		const file = input.files[0];
		const maxBytes = 2097152; // 2 MB
		const allowedTypes = ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'];
		const fileType = (file.type || '').toLowerCase();
		const hasValidExt = /\.(jpe?g|png|webp)$/i.test(file.name || '');

		if (fileType ? !allowedTypes.includes(fileType) : !hasValidExt) {
			alert('Format file tidak didukung. Harap pilih foto JPG, PNG, atau WebP.');
			input.value = '';
			setFotoStatusMsg('Format harus JPG, PNG, atau WebP.', 'error');
			return;
		}

		if (file.size <= maxBytes) {
			const kb = Math.max(1, Math.round(file.size / 1024));
			setFotoStatusMsg('Foto siap disimpan (' + kb + ' KB). Klik Simpan Foto di bawah.', 'info');
			const reader = new FileReader();
			reader.onload = function(e) {
				showAvatarPreview(e.target.result);
			};
			reader.readAsDataURL(file);
			return;
		}

		// Foto di atas 2 MB (misal hasil kamera HP): perkecil otomatis di browser agar lolos batas 2 MB
		if (typeof DataTransfer === 'undefined') {
			alert('Ukuran berkas melebihi 2 MB. Silakan pilih foto lain.');
			input.value = '';
			setFotoStatusMsg('Ukuran file maksimal 2 MB.', 'error');
			return;
		}

		setFotoSubmitBusy(true);
		setFotoStatusMsg('Memperkecil ukuran foto agar sesuai batas 2 MB...', 'info');

		perkecilFotoClient(file, maxBytes, 1200)
			.then(function(result) {
				const dt = new DataTransfer();
				dt.items.add(result.file);
				input.dataset.processing = '1';
				input.files = dt.files;
				input.dataset.processing = '0';

				if (!input.files || !input.files[0] || input.files[0].size > maxBytes) {
					throw new Error('Browser tidak dapat mengganti berkas terkompresi.');
				}

				const kb = Math.max(1, Math.round(input.files[0].size / 1024));
				showAvatarPreview(result.dataUrl);
				setFotoStatusMsg('Foto diperkecil ke ' + kb + ' KB. Klik Simpan Foto di bawah.', 'info');
				setFotoSubmitBusy(false);
			})
			.catch(function(err) {
				console.warn('Gagal memperkecil foto:', err);
				input.dataset.processing = '0';
				input.value = '';
				setFotoSubmitBusy(false);
				alert('Ukuran berkas melebihi 2 MB. Silakan pilih foto lain dari galeri.');
				setFotoStatusMsg('Ukuran file melebihi batas 2 MB.', 'error');
			});
	}

	document.addEventListener('DOMContentLoaded', function() {
		const modalFoto = document.getElementById('modal-ganti-foto');
		const inputFoto = document.getElementById('input-foto-profil');
		if (modalFoto && inputFoto) {
			modalFoto.addEventListener('click', function(e) {
				if (e.target === modalFoto && inputFoto.files && inputFoto.files.length > 0) {
					if (!confirm('Foto yang baru dipilih belum disimpan. Tutup jendela ini?')) {
						e.stopPropagation();
					}
				}
			}, true);
		}
	});
	</script>
<?php endif; ?>
