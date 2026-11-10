<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Keadaan Kosong (Empty State)
 * Sesuai Bagian 11: cukup satu kalimat pendek
 */
$message = isset($message) ? $message : 'Belum ada data.';
$action_html = isset($action_html) ? $action_html : '';
$icon_name = isset($icon_name) ? $icon_name : 'clipboard';

echo ui_empty_state($message, $action_html, $icon_name);
?>

