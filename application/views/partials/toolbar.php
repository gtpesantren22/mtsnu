<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Toolbar Daftar Data
 * Sesuai Bagian 11 & 12 Aturan Induk
 */
$search_name = isset($search_name) ? $search_name : 'q';
$search_value = isset($search_value) ? $search_value : '';
$placeholder = isset($placeholder) ? $placeholder : 'Cari data...';
$filters_html = isset($filters_html) ? $filters_html : '';
$add_btn_html = isset($add_btn_html) ? $add_btn_html : '';

echo ui_toolbar($search_name, $search_value, $placeholder, $filters_html, $add_btn_html);
?>

