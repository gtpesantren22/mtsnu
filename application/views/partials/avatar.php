<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Komponen Avatar Terstandar
 * Sesuai ATURAN_INDUK.md Bagian 10, 11, & 12:
 * - Foto bulat (object-cover) atau lingkaran inisial berlatar #E0F2FE dengan teks #0C4A6E font-bold.
 * - Ukuran terstandar: 32 px (w-8 h-8), 48 px (w-12 h-12), dan 96 px (w-24 h-24).
 *
 * Variabel:
 * - $foto  (string) Path atau nama berkas foto (opsional)
 * - $nama  (string) Nama pengguna/guru untuk inisial dan atribut alt
 * - $size  (int|string) 32 | 48 | 96 (default: 48)
 * - $class (string) Class CSS tambahan (opsional)
 */

$foto  = isset($foto) ? trim((string)$foto) : '';
$nama  = isset($nama) ? trim((string)$nama) : 'Guru';
$size  = isset($size) ? (int)$size : 48;
$class = isset($class) ? trim((string)$class) : '';

// Pemetaan ukuran container dan font inisial
switch ($size)
{
	case 32:
		$dim_class  = 'w-8 h-8';
		$text_class = 'text-xs font-bold';
		break;
	case 96:
		$dim_class  = 'w-24 h-24';
		$text_class = 'text-3xl font-bold';
		break;
	case 48:
	default:
		$dim_class  = 'w-12 h-12';
		$text_class = 'text-base font-bold';
		break;
}

// Periksa apakah berkas foto benar-benar ada di filesystem
$valid_photo_url = '';
if ( ! empty($foto))
{
	$clean_filename = basename($foto);
	if (file_exists(FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'guru' . DIRECTORY_SEPARATOR . $clean_filename))
	{
		$valid_photo_url = base_url('uploads/guru/' . $clean_filename);
	}
	elseif (file_exists(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $foto)))
	{
		$valid_photo_url = base_url($foto);
	}
}

// Inisial nama jika foto tidak ada
$initial = '?';
if ( ! empty($nama))
{
	if (function_exists('mb_substr') && function_exists('mb_strtoupper'))
	{
		$initial = mb_strtoupper(mb_substr($nama, 0, 1, 'UTF-8'), 'UTF-8');
	}
	else
	{
		$initial = strtoupper(substr($nama, 0, 1));
	}
}
?>

<?php if ( ! empty($valid_photo_url)): ?>
	<div class="<?php echo $dim_class; ?> rounded-full overflow-hidden flex items-center justify-center flex-shrink-0 select-none shadow-xs border border-[#E2E8F0] bg-white <?php echo html_escape($class); ?>">
		<img src="<?php echo $valid_photo_url; ?>" alt="<?php echo html_escape($nama); ?>" class="w-full h-full object-cover">
	</div>
<?php else: ?>
	<div class="<?php echo $dim_class; ?> rounded-full bg-[#E0F2FE] text-[#0C4A6E] flex items-center justify-center flex-shrink-0 select-none border border-[#BAE6FD] shadow-xs <?php echo $text_class; ?> <?php echo html_escape($class); ?>" aria-label="<?php echo html_escape($nama); ?>">
		<?php echo html_escape($initial); ?>
	</div>
<?php endif; ?>

