<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * View Cetak: Rekap Kehadiran Guru & Kepala Sekolah (Siap Print)
 */

$tgl_mulai   = $filters['tgl_mulai'];
$tgl_selesai = $filters['tgl_selesai'];
$is_detail   = ($mode === 'detail' && ! empty($detail));
?><!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $is_detail ? 'Cetak Detail Kehadiran - ' . html_escape($detail['guru']->nama) : 'Cetak Rekap Kehadiran Guru'; ?> - <?php echo html_escape($institution); ?></title>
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
		.kop {
			display: flex;
			align-items: center;
			gap: 16px;
			border-bottom: 3px double #0F172A;
			padding-bottom: 14px;
			margin-bottom: 18px;
		}
		.kop img {
			width: 58px;
			height: 58px;
			object-fit: contain;
		}
		.kop-text h1 {
			margin: 0;
			font-size: 18px;
			font-weight: 700;
			text-transform: uppercase;
		}
		.kop-text p {
			margin: 3px 0 0;
			font-size: 12px;
			color: #475569;
		}
		.report-title {
			text-align: center;
			margin-bottom: 18px;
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
		.meta-grid {
			display: grid;
			grid-template-columns: repeat(4, 1fr);
			gap: 10px;
			margin-bottom: 16px;
		}
		.meta-box {
			border: 1px solid #CBD5E1;
			border-radius: 8px;
			padding: 8px 12px;
			background: #F8FAFC;
		}
		.meta-box span {
			display: block;
			font-size: 11px;
			color: #475569;
		}
		.meta-box strong {
			display: block;
			font-size: 15px;
			color: #0F172A;
			margin-top: 2px;
		}
		table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 8px;
		}
		th, td {
			border: 1px solid #CBD5E1;
			padding: 7px 9px;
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
			margin-top: 28px;
			display: flex;
			justify-content: flex-end;
		}
		.ttd-box {
			width: 240px;
			text-align: left;
		}
		.ttd-space {
			height: 64px;
		}
		@media print {
			body { background: #FFFFFF; padding: 0; }
			.toolbar { display: none !important; }
			.sheet { border: none; border-radius: 0; padding: 0; max-width: 100%; }
		}
	</style>
</head>
<body>

	<div class="toolbar">
		<span style="font-size:12px; color:#475569;">Pratinjau Cetak Laporan Kehadiran</span>
		<div style="display:flex; gap:8px;">
			<button type="button" class="btn" onclick="window.close()">Tutup</button>
			<button type="button" class="btn btn-primary" onclick="window.print()">Cetak Sekarang</button>
		</div>
	</div>

	<div class="sheet">
		<!-- Kop Lembaga -->
		<div class="kop">
			<?php if ( ! empty($institution_logo) && file_exists(FCPATH . $institution_logo)): ?>
				<img src="<?php echo base_url($institution_logo); ?>" alt="Logo Lembaga">
			<?php endif; ?>
			<div class="kop-text">
				<h1><?php echo html_escape($institution); ?></h1>
				<?php if ( ! empty($institution_address)): ?>
					<p><?php echo html_escape($institution_address); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ($is_detail): ?>
			<?php
				$guru    = $detail['guru'];
				$details = $detail['details'];
				$summary = $detail['summary'];
			?>
			<div class="report-title">
				<h2>Rincian Kehadiran Harian</h2>
				<p>
					<strong><?php echo html_escape($guru->nama); ?></strong>
					(<?php echo ($guru->jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?>)
					&bull; Periode <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
				</p>
			</div>

			<div class="meta-grid">
				<div class="meta-box"><span>Hadir</span><strong><?php echo (int)$summary['hadir']; ?></strong></div>
				<div class="meta-box"><span>Terlambat</span><strong><?php echo (int)$summary['terlambat']; ?></strong></div>
				<div class="meta-box"><span>Izin / Sakit / Dinas</span><strong><?php echo (int)$summary['izin_sakit_dinas']; ?></strong></div>
				<div class="meta-box"><span>Alpa</span><strong><?php echo (int)$summary['alpa']; ?></strong></div>
			</div>

			<table>
				<thead>
					<tr>
						<th class="text-center" style="width:36px;">No</th>
						<th>Tanggal</th>
						<th>Status</th>
						<th class="text-center">Jam Datang</th>
						<th class="text-center">Jam Pulang</th>
						<th>Keterangan</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($details)): ?>
						<tr>
							<td colspan="6" class="text-center">Tidak ada data pada rentang tanggal ini.</td>
						</tr>
					<?php else: ?>
						<?php $no = 1; foreach ($details as $row): ?>
							<tr>
								<td class="text-center"><?php echo $no++; ?></td>
								<td><?php echo html_escape(tanggal_indonesia($row->tanggal, TRUE)); ?></td>
								<td><strong><?php echo html_escape($row->status_label); ?></strong></td>
								<td class="text-center"><?php echo $row->jam_datang ? html_escape(date('H:i', strtotime($row->jam_datang)) . ' WIB') : '-'; ?></td>
								<td class="text-center"><?php echo $row->jam_pulang ? html_escape(date('H:i', strtotime($row->jam_pulang)) . ' WIB') : '-'; ?></td>
								<td><?php echo ! empty($row->keterangan) ? html_escape($row->keterangan) : '-'; ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		<?php else: ?>
			<?php
				$rows    = $rekap['rows'];
				$summary = $rekap['summary'];
			?>
			<div class="report-title">
				<h2>Laporan Rekap Kehadiran Guru dan Kepala Sekolah</h2>
				<p>
					Periode: <?php echo html_escape(tanggal_indonesia($tgl_mulai, FALSE)); ?> s.d. <?php echo html_escape(tanggal_indonesia($tgl_selesai, FALSE)); ?>
					&bull; Hari Kerja Efektif: <?php echo (int)$summary['hari_kerja_efektif']; ?> Hari
				</p>
			</div>

			<table>
				<thead>
					<tr>
						<th class="text-center" style="width:36px;">No</th>
						<th>Nama Guru / Kepsek</th>
						<th>NIP</th>
						<th>Jabatan</th>
						<th class="text-center">Hadir</th>
						<th class="text-center">Terlambat</th>
						<th class="text-center">Izin/Sakit/Dinas</th>
						<th class="text-center">Alpa</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr>
							<td colspan="8" class="text-center">Belum ada data kehadiran guru untuk periode yang dipilih.</td>
						</tr>
					<?php else: ?>
						<?php $no = 1; foreach ($rows as $row): ?>
							<tr>
								<td class="text-center"><?php echo $no++; ?></td>
								<td><strong><?php echo html_escape($row->guru_nama); ?></strong></td>
								<td><?php echo ! empty($row->guru_nip) ? html_escape($row->guru_nip) : '-'; ?></td>
								<td><?php echo ($row->guru_jabatan === 'kepsek') ? 'Kepala Sekolah' : 'Guru'; ?></td>
								<td class="text-center"><?php echo (int)$row->hadir; ?></td>
								<td class="text-center"><?php echo (int)$row->terlambat; ?></td>
								<td class="text-center">
									<?php echo (int)$row->izin_sakit_dinas; ?>
									<?php if ((int)$row->izin_sakit_dinas > 0): ?>
										<div style="font-size:10px; color:#475569;">(I:<?php echo (int)$row->izin; ?> S:<?php echo (int)$row->sakit; ?> D:<?php echo (int)$row->dinas; ?>)</div>
									<?php endif; ?>
								</td>
								<td class="text-center"><strong><?php echo (int)$row->alpa; ?></strong></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		<?php endif; ?>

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

