<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Pesan Hasil (Flash Alert)
 * Sesuai Bagian 12: kartu kecil rounded-xl dengan icon dan teks 14px
 */
$type = isset($type) ? $type : 'success';
$message = isset($message) ? $message : '';
if ($message):
	echo ui_alert($message, $type);
endif;
?>

