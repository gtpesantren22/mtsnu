<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View Cetak: Rekap Kehadiran Siswa (Siap Print)
 */
$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Cetak Rekap Kehadiran Siswa - <?php echo html_escape($institution); ?></title>
	<style>
		* { box-sizing: border-box; }
		body {
			font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
			color: #0F172A;
			background: #F8FAFC;
			margin: 0;
			padding: 20px;
			font-size: 12px;
			line-height: 1.5;
		}
		.sheet {
			max-width: 960px;
			margin: 0 auto;
			background: #FFFFFF;
			border: 1px solid #E2E8F0;
			border-radius: 12px;
			padding: 28px 32px;
		}
		.toolbar {
			max-width: 960px;
			margin: 0 auto 14px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
		}
		.btn {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 9px 16px;
			border-radius: 8px;
			font-size: 13px;
			font-weight: 600;
			cursor: pointer;
			text-decoration: none;
			border: 1px solid #64748B;
			background: #FFFFFF;
			color: #0F172A;
		}
		.btn-primary {
			background: #006CA8;
			border-color: #006CA8;
			color: #FFFFFF;
		}
		.header-kop {
			display: flex;
			align-items: center;
			gap: 16px;
			border-bottom: 2px solid #0F172A;
			padding-bottom: 12px;
			margin-bottom: 16px;
		}
		.kop-logo {
			width: 60px;
			height: 60px;
			object-contain: contain;
			flex-shrink: 0;
		}
		.kop-text h1 {
			margin: 0;
			font-size: 18px;
			font-weight: 800;
			color: #006CA8;
			text-transform: uppercase;
		}
		.kop-text p {
			margin: 2px 0 0;
			color: #475569;
			font-size: 11px;
		}
		.title-block {
			text-align: center;
			margin-bottom: 16px;
		}
		.title-block h2 {
			margin: 0;
			font-size: 15px;
			font-weight: 700;
			text-transform: uppercase;
			color: #0F172A;
		}
		.title-block p {
			margin: 3px 0 0;
			color: #475569;
			font-size: 11px;
		}
		table.data-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 24px;
			font-size: 11px;
		}
		table.data-table th, table.data-table td {
			border: 1px solid #CBD5E1;
			padding: 6px 8px;
		}
		table.data-table th {
			background: #F1F5F9;
			color: #0F172A;
			font-weight: 700;
			text-align: center;
		}
		table.data-table td.text-center { text-align: center; }
		table.data-table td.text-right { text-align: right; }
		table.data-table tr:nth-child(even) td { background: #FAFAFA; }
		.sig-block {
			display: flex;
			justify-content: flex-end;
			margin-top: 32px;
		}
		.sig-box {
			text-align: center;
			width: 240px;
		}
		.sig-space { height: 60px; }
		@media print {
			body { padding: 0; background: #FFF; font-size: 10.5pt; }
			.sheet { border: none; padding: 0; max-width: 100%; border-radius: 0; }
			.toolbar { display: none !important; }
			@page { margin: 15mm; size: portrait; }
		}
	</style>
</head>
<body>

	<div class="toolbar">
		<button type="button" onclick="window.history.back()" class="btn">
			&larr; Kembali
		</button>
		<button type="button" onclick="window.print()" class="btn btn-primary">
			&#128424; Cetak Dokumen
		</button>
	</div>

	<div class="sheet">
		<!-- Kop Surat Lembaga -->
		<div class="header-kop">
			<?php if (!empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
				<img src="<?php echo base_url($institution_logo); ?>" alt="Logo" class="kop-logo">
			<?php endif; ?>
			<div class="kop-text">
				<h1><?php echo html_escape($institution); ?></h1>
				<?php if (!empty($institution_address)): ?>
					<p><?php echo html_escape($institution_address); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<!-- Judul Laporan -->
		<div class="title-block">
			<h2>Laporan Rekapitulasi Kehadiran Siswa</h2>
			<p>
				Periode: <strong><?php echo tanggal_indonesia($tgl_mulai, FALSE); ?></strong> s.d. <strong><?php echo tanggal_indonesia($tgl_selesai, FALSE); ?></strong>
				&bull; Filter: <strong><?php echo html_escape($kelas_nama); ?></strong>
			</p>
		</div>

		<!-- Tabel Data Rekapitulasi -->
		<table class="data-table">
			<thead>
				<tr>
					<th style="width: 30px;">No</th>
					<th>Nama Siswa</th>
					<th style="width: 80px;">NIS</th>
					<th style="width: 70px;">Kelas</th>
					<th style="width: 50px;">Hadir</th>
					<th style="width: 60px;">Terlambat</th>
					<th style="width: 50px;">Izin</th>
					<th style="width: 50px;">Sakit</th>
					<th style="width: 50px;">Alpa</th>
					<th style="width: 80px;">Hari Kerja</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($rows)): ?>
					<tr>
						<td colspan="10" class="text-center" style="padding: 16px;">Tidak ada data siswa yang cocok dengan filter.</td>
					</tr>
				<?php else: ?>
					<?php
						$no = 1;
						$tot_hadir = 0;
						$tot_terlambat = 0;
						$tot_izin = 0;
						$tot_sakit = 0;
						$tot_alpa = 0;
					?>
					<?php foreach ($rows as $r): ?>
						<?php
							$tot_hadir += (int)$r->hadir;
							$tot_terlambat += (int)$r->terlambat;
							$tot_izin += (int)$r->izin;
							$tot_sakit += (int)$r->sakit;
							$tot_alpa += (int)$r->alpa;
						?>
						<tr>
							<td class="text-center"><?php echo $no++; ?></td>
							<td><strong><?php echo html_escape($r->nama); ?></strong></td>
							<td class="text-center"><?php echo html_escape($r->nis); ?></td>
							<td class="text-center">Kelas <?php echo html_escape($r->kelas_nama); ?></td>
							<td class="text-center"><?php echo (int)$r->hadir; ?></td>
							<td class="text-center"><?php echo (int)$r->terlambat; ?></td>
							<td class="text-center"><?php echo (int)$r->izin; ?></td>
							<td class="text-center"><?php echo (int)$r->sakit; ?></td>
							<td class="text-center"><?php echo (int)$r->alpa; ?></td>
							<td class="text-center"><?php echo (int)$r->total_hari_kerja; ?></td>
						</tr>
					<?php endforeach; ?>
					<!-- Baris Total -->
					<tr style="font-weight: 700; background: #F1F5F9;">
						<td colspan="4" class="text-right" style="padding-right: 12px;">Total Keseluruhan</td>
						<td class="text-center"><?php echo $tot_hadir; ?></td>
						<td class="text-center"><?php echo $tot_terlambat; ?></td>
						<td class="text-center"><?php echo $tot_izin; ?></td>
						<td class="text-center"><?php echo $tot_sakit; ?></td>
						<td class="text-center"><?php echo $tot_alpa; ?></td>
						<td class="text-center">-</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- Tanda Tangan Kepala Sekolah -->
		<div class="sig-block">
			<div class="sig-box">
				<p style="margin: 0 0 4px;"><?php echo tanggal_indonesia(date('Y-m-d'), FALSE); ?></p>
				<p style="margin: 0; font-weight: 600;">Kepala Sekolah</p>
				<div class="sig-space"></div>
				<p style="margin: 0; font-weight: 700; text-decoration: underline;">
					<?php echo html_escape($kepala_sekolah ? $kepala_sekolah : '...........................................'); ?>
				</p>
			</div>
		</div>

	</div>

</body>
</html>
