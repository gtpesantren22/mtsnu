<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View: Contoh Form Halaman Login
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

<!-- Bar Kembali ke Galeri -->
<div class="mb-5 pb-3 border-b border-[#E2E8F0] flex items-center justify-between text-xs">
	<span class="font-bold text-[#006CA8]">Pratinjau Form Login</span>
	<a href="<?php echo site_url('galeri?layout=admin'); ?>" class="text-[#006CA8] hover:underline font-semibold flex items-center gap-1">
		<?php echo ui_icon('chevron-left', 'w-4 h-4'); ?> Kembali ke Admin
	</a>
</div>

<form action="#" method="POST" onsubmit="event.preventDefault();" class="space-y-4">
	<input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
	<!-- Kolom Username -->
	<?php echo ui_input('username', 'Username', '', 'text', array('placeholder' => 'Masukkan username Anda', 'required' => TRUE)); ?>

	<!-- Kolom Kata Sandi dengan Tombol Lihat Password -->
	<div class="w-full mb-4">
		<label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi</label>
		<div class="relative">
			<input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required class="w-full h-12 sm:h-[42px] pl-3.5 pr-11 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition">
			<button type="button" onclick="uiTogglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#64748B] hover:text-[#0F172A] focus:outline-none" aria-label="Tampilkan atau sembunyikan kata sandi">
				<span id="eye-icon">
					<?php echo ui_icon('user', 'w-5 h-5'); ?>
				</span>
			</button>
		</div>
	</div>

	<!-- Tombol Masuk (Tinggi minimal 48px di HP, 42px di desktop) -->
	<?php echo ui_button('Masuk ke Aplikasi', 'primary', array('type' => 'submit', 'class' => 'w-full'), 'logout'); ?>

	<!-- Contoh Satu Baris Pesan Error -->
	<div id="login-error-msg" class="pt-2 text-center text-xs text-red-600 font-medium">
		Username atau kata sandi tidak cocok.
	</div>
</form>

<script>
function uiTogglePasswordVisibility() {
	const pwd = document.getElementById('password');
	if (pwd.type === 'password') {
		pwd.type = 'text';
	} else {
		pwd.type = 'password';
	}
}
</script>

