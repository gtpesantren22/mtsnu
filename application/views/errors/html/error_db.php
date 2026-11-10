<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$is_prod = defined('ENVIRONMENT') && ENVIRONMENT === 'production';
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $is_prod ? 'Gangguan Sistem' : html_escape($heading); ?></title>
	<style>
		body {
			background-color: #F8FAFC;
			color: #0F172A;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			margin: 0;
			padding: 1.5rem;
			display: flex;
			align-items: center;
			justify-content: center;
			min-height: 100vh;
			box-sizing: border-box;
		}
		.card {
			background: #FFFFFF;
			border: 1px solid #E2E8F0;
			border-radius: 1rem;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
			max-width: 480px;
			width: 100%;
			padding: 2rem;
			text-align: center;
		}
		.icon-box {
			width: 48px;
			height: 48px;
			border-radius: 1rem;
			background-color: #FEE2E2;
			color: #7F1D1D;
			display: flex;
			align-items: center;
			justify-content: center;
			margin: 0 auto 1rem auto;
		}
		h1 {
			font-size: 1.25rem;
			font-weight: 700;
			margin: 0 0 0.5rem 0;
			color: #0F172A;
		}
		p, .msg {
			font-size: 0.875rem;
			color: #475569;
			line-height: 1.5;
			margin: 0 0 1.5rem 0;
			word-break: break-word;
		}
		.btn {
			display: inline-block;
			background-color: #006CA8;
			color: #FFFFFF;
			font-size: 0.875rem;
			font-weight: 600;
			padding: 0.625rem 1.25rem;
			border-radius: 0.75rem;
			text-decoration: none;
			transition: background-color 150ms;
		}
		.btn:hover {
			background-color: #00598A;
		}
	</style>
</head>
<body>
	<div class="card">
		<div class="icon-box">
			<svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
				<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
			</svg>
		</div>
		<?php if ($is_prod): ?>
			<h1>Gangguan Pemrosesan Data</h1>
			<p>Maaf, permintaan Anda belum dapat diproses saat ini. Silakan coba beberapa saat lagi atau hubungi administrator sekolah.</p>
		<?php else: ?>
			<h1><?php echo html_escape($heading); ?></h1>
			<div class="msg"><?php echo $message; ?></div>
		<?php endif; ?>
		<a href="javascript:history.back()" class="btn">Kembali ke Halaman Sebelumnya</a>
	</div>
</body>
</html>
