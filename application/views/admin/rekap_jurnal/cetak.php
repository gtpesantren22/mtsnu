<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View Cetak: Rekap Jurnal KBM (Siap Print)
 */

$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Cetak Rekap Jurnal KBM - <?php echo html_escape($institution); ?></title>
	<style>
		* { box-sizing: border-box; }
		body {
			font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
			color: #0F172A;
			background: #F8FAFC;
			margin: 0;
			padding: 20px;
			font-size: 11px;
			line-height: 1.45;
		}
		.sheet {
			max-width: 1080px;
			margin: 0 auto;
			background: #FFFFFF;
			border: 1px solid #E2E8F0;
			border-radius: 12px;
			padding: 24px 28px;
		}
		.toolbar {
			max-width: 1080px;
			margin: 0 auto 14px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
		}
		.btn {
			display: inline-flex;
			align-items: center;
			padding: 9px 16px;
			border-radius: 8px;
			font-size: 13px;
			font-weight: 600;
			cursor: pointer;
			border: 1px solid #64748B;
			background: #FFFFFF;
			color: #0F172A;
		}
		.btn-primary {
			background: #006CA8;
			border-color: #006CA8;
			color: #FFFFFF;
		}
		.kop {
			display: flex;
			align-items: center;
			gap: 16px;
			border-bottom: 3px double #0F172A;
			padding-bottom: 12px;
			margin-bottom: 16px;
		}
		.kop img {
			width: 54px;
			height: 54px;
			object-fit: contain;
		}
		.kop-text h1 {
			margin: 0;
			font-size: 17px;
			font-weight: 700;
			text-transform: uppercase;
		}
		.kop-text p {
			margin: 2px 0 0;
			font-size: 12px;
			color: #475569;
		}
		.report-title {
			text-align: center;
			margin-bottom: 16px;
		}
		.report-title h2 {
			margin: 0;
			font-size: 15px;
			font-weight: 700;
			text-transform: uppercase;
		}
		.report-title p {
			margin: 4px 0 0;
			font-size: 12px;
			color: #475569;
		}
		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 8px;
		}
		th, td {
			border: 1px solid #CBD5E1;
			padding: 6px 8px;
			text-align: left;
			vertical-align: top;
		}
		th {
			background: #F1F5F9;
			font-weight: 700;
			font-size: 11px;
			text-transform: uppercase;
		}
		.text-center { text-align: center; }
		.ttd-wrap {
			margin-top: 24px;
			display: flex;
			justify-content: flex-end;
		}
		.ttd-box {
			width: 240px;
			text-align: left;
		}
		.ttd-space { height: 60px; }
		@media print {
			body { background: #FFFFFF; padding: 0; }
			.toolbar { display: none !important; }
			.sheet { border: none; border-radius: 0; padding: 0; max-width: 100%; }
		}
	</style>
</head>
<body>

	<div class="toolbar">
		<span style="font-size:12px; color:#475569;">Pratinjau Cetak Rekap Jurnal KBM</span>
		<div style="display:flex; gap:8px;">
			<button type="button" class="btn" onclick="window.close()">Tutup</button>
			<button type="button" class="btn btn-primary" onclick="window.print()">Cetak Sekarang</button>
		</div>
	</div>

	<div class="sheet">
		<div class="kop">
			<?php if ( ! empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
				<img src="<?php echo base_url($institution_logo); ?>" alt="Logo">
			<?php endif; ?>
			<div class="kop-text">
				<h1><?php echo html_escape($institution); ?></h1>
				<?php if ( ! empty($institution_address)): ?>
					<p><?php echo html_escape($institution_address); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<div class="report-title">
			<h2>Laporan Rekapitulasi Jurnal KBM</h2>
			<p>
				Periode: <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
				<?php if ( ! empty($filter_labels)): ?>
					&bull; <?php echo html_escape(implode(' | ', $filter_labels)); ?>
				<?php endif; ?>
			</p>
			<p>
				Total Sesi: <?php echo (int)$summary['total_sesi']; ?> &bull;
				Terisi: <?php echo (int)$summary['terisi']; ?> &bull;
				Sebagian: <?php echo (int)$summary['sebagian']; ?> &bull;
				Jurnal Kosong: <?php echo (int)$summary['kosong']; ?>
			</p>
		</div>

		<table>
			<thead>
				<tr>
					<th class="text-center" style="width:30px;">No</th>
					<th>Tanggal</th>
					<th>Jam</th>
					<th>Kelas</th>
					<th>Mapel</th>
					<th>Guru</th>
					<th>Materi</th>
					<th class="text-center" style="width:26px;">H</th>
					<th class="text-center" style="width:26px;">S</th>
					<th class="text-center" style="width:26px;">I</th>
					<th class="text-center" style="width:26px;">A</th>
					<th>Keterangan</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($sessions)): ?>
					<tr>
						<td colspan="12" class="text-center">Tidak ada data jurnal pada periode yang dipilih.</td>
					</tr>
				<?php else: ?>
					<?php $no = 1; foreach ($sessions as $sesi): ?>
						<?php
							$ket_parts = array();
							if ($sesi->rekap_status !== 'terisi')
							{
								$ket_parts[] = $sesi->rekap_status_label;
							}
							if ( ! empty($sesi->is_pengganti))
							{
								$ket_parts[] = 'Pengganti ' . ($sesi->guru_asli_nama ? $sesi->guru_asli_nama : 'Guru Asli') . (! empty($sesi->keterangan_pengganti) ? ' (' . $sesi->keterangan_pengganti . ')' : '');
							}
							if ( ! empty($sesi->diubah_oleh_admin))
							{
								$ket_parts[] = 'Koreksi Admin';
							}
						?>
						<tr>
							<td class="text-center"><?php echo $no++; ?></td>
							<td style="white-space:nowrap;"><?php echo html_escape(tanggal_indonesia($sesi->tanggal, FALSE)); ?></td>
							<td style="white-space:nowrap;"><?php echo html_escape($sesi->jam_label); ?></td>
							<td><?php echo html_escape($sesi->kelas_nama); ?></td>
							<td><?php echo html_escape($sesi->mapel_nama); ?></td>
							<td><?php echo html_escape($sesi->guru_nama); ?></td>
							<td><?php echo ($sesi->jumlah_terisi > 0 && trim((string)$sesi->materi) !== '') ? html_escape($sesi->materi) : '<em>-</em>'; ?></td>
							<td class="text-center"><?php echo ($sesi->jumlah_terisi > 0) ? (int)$sesi->total_h : '-'; ?></td>
							<td class="text-center"><?php echo ($sesi->jumlah_terisi > 0) ? (int)$sesi->total_s : '-'; ?></td>
							<td class="text-center"><?php echo ($sesi->jumlah_terisi > 0) ? (int)$sesi->total_i : '-'; ?></td>
							<td class="text-center"><?php echo ($sesi->jumlah_terisi > 0) ? (int)$sesi->total_a : '-'; ?></td>
							<td><?php echo ! empty($ket_parts) ? html_escape(implode('; ', $ket_parts)) : 'Terisi'; ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<div class="ttd-wrap">
			<div class="ttd-box">
				<p style="margin:0;">Dicetak: <?php echo html_escape($dicetak_pada); ?></p>
				<p style="margin:4px 0 0;">Kepala Sekolah,</p>
				<div class="ttd-space"></div>
				<p style="margin:0; font-weight:700; text-decoration:underline;">
					<?php echo ! empty($kepala_sekolah) ? html_escape($kepala_sekolah) : '_______________________'; ?>
				</p>
			</div>
		</div>
	</div>

</body>
</html>

