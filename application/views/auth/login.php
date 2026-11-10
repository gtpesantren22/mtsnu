<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Halaman Masuk (Login)
 * Dimuat di dalam layouts/auth.php
 * Sesuai Bagian 11 & 12 ATURAN_INDUK.md:
 * - Kolom Username
 * - Kolom Kata Sandi (dengan tombol tampilkan/sembunyikan)
 * - Tombol Masuk
 * - Satu baris pesan error
 * - Tanpa tanda bintang dan tanpa teks tambahan
 * - DILARANG menampilkan kredensial atau akun contoh di halaman mana pun.
 */
?>

<!-- Pesan Notifikasi Sukses / Peringatan (bila ada) -->
<?php if ( ! empty($success_msg)): ?>
	<div class="mb-4 text-xs font-semibold text-[#0C4A6E] bg-[#E0F2FE] border border-[#BAE6FD] p-2.5 rounded-xl text-center">
		<?php echo html_escape($success_msg); ?>
	</div>
<?php endif; ?>

<!-- Form Login Utama -->
<form action="<?php echo site_url('auth/login'); ?>" method="POST" class="space-y-4">
	<!-- CSRF Token CI3 -->
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

	<!-- Kolom Username -->
	<?php echo ui_input('username', 'Username', set_value('username'), 'text', array('placeholder' => 'Masukkan username Anda', 'required' => TRUE)); ?>

	<!-- Kolom Kata Sandi dengan Tombol Lihat / Sembunyikan Password -->
	<div class="w-full mb-4">
		<label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi</label>
		<div class="relative">
			<input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required class="w-full h-12 sm:h-[42px] pl-3.5 pr-11 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			<button type="button" onclick="uiTogglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#64748B] hover:text-[#0F172A] focus:outline-none" aria-label="Tampilkan atau sembunyikan kata sandi">
				<span id="eye-icon">
					<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
						<path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
					</svg>
				</span>
			</button>
		</div>
	</div>

	<!-- Tombol Masuk (Tinggi 48px di HP, 42px di desktop) -->
	<?php echo ui_button('Masuk ke Aplikasi', 'primary', array('type' => 'submit', 'class' => 'w-full'), 'logout'); ?>

	<!-- Satu Baris Pesan Error -->
	<?php if ( ! empty($error_msg)): ?>
		<div class="pt-2 text-center text-xs text-red-600 font-medium leading-relaxed">
			<?php echo html_escape(trim(strip_tags($error_msg))); ?>
		</div>
	<?php endif; ?>
</form>

<script>
function uiTogglePasswordVisibility() {
	const pwd = document.getElementById('password');
	const iconContainer = document.getElementById('eye-icon');
	if (pwd.type === 'password') {
		pwd.type = 'text';
		iconContainer.innerHTML = '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" /></svg>';
	} else {
		pwd.type = 'password';
		iconContainer.innerHTML = '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';
	}
}
</script>

