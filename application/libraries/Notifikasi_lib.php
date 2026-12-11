<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notifikasi_lib
 *
 * Pengelola antrean dan pemroses pengiriman notifikasi WhatsApp kehadiran siswa.
 * Sesuai ATURAN_INDUK.md Bagian 11 & DATABASE.md:
 * - antre($absensi_siswa_id, $jenis): memilih nomor ibu (atau bapak), menyusun pesan
 *   sesuai format tetap di kode, menyimpan ke notifikasi_wa tanpa melempar error.
 * - proses(): berjalan dengan penguncian eksklusif (anti paralel), mengambil maksimal 3 pesan
 *   menunggu/gagal sementara yang siap dicoba ulang, menjaga jarak wa_jeda_detik sejak
 *   wa_terakhir_kirim, mengirim via Fonnte_lib, dan memperbarui status sesuai aturan.
 */
#[\AllowDynamicProperties]
class Notifikasi_lib {

	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('notifikasi_wa_model');
		$this->CI->load->model('pengaturan_model');
		$this->CI->load->library('fonnte_lib');
		$this->CI->load->helper('nomor');
		$this->CI->load->helper('tanggal');
	}

	/**
	 * Masukkan notifikasi scan datang atau pulang siswa ke antrean.
	 * Fungsi ini tidak pernah melempar exception; kegagalan hanya dicatat di error log.
	 *
	 * @param int $absensi_siswa_id
	 * @param string $jenis 'datang' | 'pulang'
	 * @return bool
	 */
	public function antre($absensi_siswa_id, $jenis)
	{
		try
		{
			$absensi_siswa_id = (int)$absensi_siswa_id;
			$jenis            = strtolower(trim((string)$jenis));

			if ($absensi_siswa_id <= 0 || ! in_array($jenis, array('datang', 'pulang'), TRUE))
			{
				return FALSE;
			}

			// 1. Jika notifikasi nonaktif, tidak membuat baris antrean
			$wa_aktif = (int)$this->CI->pengaturan_model->get('wa_aktif', 0);
			if ($wa_aktif !== 1)
			{
				return FALSE;
			}

			// 2. Jika baris untuk absensi dan jenis ini sudah ada, abaikan
			if ($this->CI->notifikasi_wa_model->exists_by_absensi_jenis($absensi_siswa_id, $jenis))
			{
				return FALSE;
			}

			// 3. Ambil data absensi, siswa, dan kelas
			$detail = $this->CI->notifikasi_wa_model->get_absensi_detail_for_notif($absensi_siswa_id);
			if ( ! $detail)
			{
				return FALSE;
			}

			// 4. Pilih penerima: nomor ibu jika valid, jika tidak nomor bapak
			$tujuan = parse_nomor_wa($detail->no_hp_ibu);
			if ($tujuan === NULL)
			{
				$tujuan = parse_nomor_wa($detail->no_hp_bapak);
			}

			// 5. Susun pesan final sesuai 3 format tetap di ATURAN_INDUK.md
			$nama_lembaga = trim((string)$this->CI->pengaturan_model->get('nama_lembaga', 'MTs Nahdlatul Ulama'));
			$isi_pesan    = $this->_susun_pesan($detail, $jenis, $nama_lembaga);

			$now    = date('Y-m-d H:i:s');
			$status = ($tujuan !== NULL) ? 'menunggu' : 'tanpa_nomor';
			$ket    = ($tujuan === NULL) ? 'Nomor WhatsApp ibu dan bapak kosong atau tidak valid.' : NULL;

			$row = array(
				'kategori'         => 'siswa',
				'penerima'         => 'wali',
				'absensi_siswa_id' => $absensi_siswa_id,
				'siswa_id'         => (int)$detail->siswa_id,
				'jenis'            => $jenis,
				'tanggal_rekap'    => NULL,
				'bagian'           => NULL,
				'tujuan'           => $tujuan,
				'isi_pesan'        => $isi_pesan,
				'status'           => $status,
				'percobaan'        => 0,
				'coba_lagi_pada'   => NULL,
				'keterangan'       => $ket,
				'dikirim_pada'     => NULL,
				'dibuat_pada'      => $now,
				'diubah_pada'      => NULL,
			);

			return $this->CI->notifikasi_wa_model->insert_antrean($row);
		}
		catch (\Throwable $e)
		{
			log_message('error', 'Notifikasi_lib::antre gagal: ' . $e->getMessage());
			return FALSE;
		}
	}

	/**
	 * Susun pesan rekap kehadiran guru lewat Rekap_lib dan masukkan ke antrean grup WhatsApp.
	 *
	 * @param string $jenis 'rekap_pagi' | 'rekap_sore'
	 * @param string|null $tanggal Format YYYY-MM-DD (default hari ini)
	 * @param bool $manual TRUE jika dikirim manual (tanggal_rekap dikosongkan / NULL)
	 * @return array ['success' => bool, 'inserted' => int, 'total_parts' => int]
	 */
	public function antre_rekap($jenis, $tanggal = NULL, $manual = FALSE)
	{
		$res = array('success' => FALSE, 'inserted' => 0, 'total_parts' => 0);

		try
		{
			$jenis = strtolower(trim((string)$jenis));
			if ( ! in_array($jenis, array('rekap_pagi', 'rekap_sore'), TRUE))
			{
				return $res;
			}

			if ($tanggal === NULL || $tanggal === '')
			{
				$tanggal = date('Y-m-d');
			}

			// Untuk rekap otomatis harian, cegah duplikasi sebelum menyusun teks
			if ( ! $manual && $this->CI->notifikasi_wa_model->exists_rekap($jenis, $tanggal))
			{
				return $res;
			}

			$this->CI->load->library('rekap_lib');
			$parts = $this->CI->rekap_lib->buat_pesan_rekap($jenis, $tanggal);
			if (empty($parts))
			{
				return $res;
			}

			$res['total_parts'] = count($parts);
			$now                = date('Y-m-d H:i:s');
			$tgl_rekap_col      = $manual ? NULL : $tanggal;

			foreach ($parts as $idx => $pesan)
			{
				$bagian = $idx + 1;
				$row    = array(
					'kategori'         => 'rekap_guru',
					'penerima'         => 'grup',
					'absensi_siswa_id' => NULL,
					'siswa_id'         => NULL,
					'jenis'            => $jenis,
					'tanggal_rekap'    => $tgl_rekap_col,
					'bagian'           => $bagian,
					'tujuan'           => NULL, // ID grup tidak disalin ke tabel antrean
					'isi_pesan'        => $pesan,
					'status'           => 'menunggu',
					'percobaan'        => 0,
					'coba_lagi_pada'   => NULL,
					'keterangan'       => NULL,
					'dikirim_pada'     => NULL,
					'dibuat_pada'      => $now,
					'diubah_pada'      => NULL,
				);

				if ($this->CI->notifikasi_wa_model->insert_antrean($row))
				{
					$res['inserted']++;
				}
			}

			$res['success'] = ($res['inserted'] > 0);
			return $res;
		}
		catch (\Throwable $e)
		{
			log_message('error', 'Notifikasi_lib::antre_rekap gagal: ' . $e->getMessage());
			return $res;
		}
	}

	/**
	 * Periksa dan buat rekap kehadiran guru yang sudah jatuh tempo untuk cron.
	 * Aturan:
	 * - Aktif bila wa_aktif=1, wa_rekap_guru_aktif=1, token dan grup ID terisi.
	 * - Tidak mengirim pada hari libur atau bukan hari kerja.
	 * - Rekap pagi: hanya jika wa_rekap_pagi_aktif=1 dan jam sekarang antara jam pagi dan jam sore.
	 * - Rekap sore: dari jam sore sampai 23.59.
	 * - Satu rekap per jenis per tanggal (indeks unik).
	 *
	 * @return array ['created_pagi' => int, 'created_sore' => int, 'skipped' => string]
	 */
	public function buat_rekap_jatuh_tempo()
	{
		$out = array('created_pagi' => 0, 'created_sore' => 0, 'skipped' => '');

		try
		{
			if ((int)$this->CI->pengaturan_model->get('wa_aktif', 0) !== 1)
			{
				$out['skipped'] = 'Notifikasi WhatsApp nonaktif.';
				return $out;
			}

			if ((int)$this->CI->pengaturan_model->get('wa_rekap_guru_aktif', 0) !== 1)
			{
				$out['skipped'] = 'Rekap guru ke grup nonaktif.';
				return $out;
			}

			if ($this->CI->fonnte_lib->get_saved_token() === '' || $this->CI->fonnte_lib->get_saved_group_id() === '')
			{
				$out['skipped'] = 'Token atau ID grup belum diisi.';
				return $out;
			}

			$today = date('Y-m-d');
			$this->CI->load->library('absensi_lib');
			$cek_hari = $this->CI->absensi_lib->cek_hari($today);
			if (empty($cek_hari['is_hari_kerja']))
			{
				$out['skipped'] = 'Hari libur atau bukan hari kerja.';
				return $out;
			}

			$now_hm     = date('H:i');
			$jam_pagi   = (string)$this->CI->pengaturan_model->get('wa_rekap_pagi_jam', '08:00');
			$jam_sore   = (string)$this->CI->pengaturan_model->get('wa_rekap_sore_jam', '15:30');
			$pagi_aktif = (int)$this->CI->pengaturan_model->get('wa_rekap_pagi_aktif', 0);

			if ($pagi_aktif === 1 && $now_hm >= $jam_pagi && $now_hm < $jam_sore)
			{
				if ( ! $this->CI->notifikasi_wa_model->exists_rekap('rekap_pagi', $today))
				{
					$r_pagi              = $this->antre_rekap('rekap_pagi', $today, FALSE);
					$out['created_pagi'] = (int)$r_pagi['inserted'];
				}
			}

			if ($now_hm >= $jam_sore && $now_hm <= '23:59')
			{
				if ( ! $this->CI->notifikasi_wa_model->exists_rekap('rekap_sore', $today))
				{
					$r_sore              = $this->antre_rekap('rekap_sore', $today, FALSE);
					$out['created_sore'] = (int)$r_sore['inserted'];
				}
			}

			return $out;
		}
		catch (\Throwable $e)
		{
			log_message('error', 'Notifikasi_lib::buat_rekap_jatuh_tempo gagal: ' . $e->getMessage());
			return $out;
		}
	}

	/**
	 * Proses pengiriman antrean notifikasi WA secara berurutan dengan lock eksklusif.
	 *
	 * @return array Ringkasan hasil pemrosesan
	 */
	public function proses()
	{
		$result = array(
			'success'   => TRUE,
			'locked'    => FALSE,
			'stopped'   => '',
			'processed' => 0,
			'sent'      => 0,
			'retried'   => 0,
			'failed'    => 0,
		);

		$lock_handle = $this->_acquire_lock();
		if ($lock_handle === FALSE)
		{
			$result['locked']  = TRUE;
			$result['stopped'] = 'Sedang diproses oleh proses lain.';
			return $result;
		}

		try
		{
			// 1. Pastikan fitur aktif
			$wa_aktif = (int)$this->CI->pengaturan_model->get('wa_aktif', 0);
			if ($wa_aktif !== 1)
			{
				$result['stopped'] = 'Notifikasi WhatsApp sedang nonaktif.';
				return $result;
			}

			// 2. Pastikan token tersedia
			$token = $this->CI->fonnte_lib->get_saved_token();
			if ($token === '')
			{
				$result['stopped'] = 'Token Fonnte belum diisi.';
				return $result;
			}

			// 3. Ambil maksimal 3 baris yang siap diproses
			$now   = date('Y-m-d H:i:s');
			$batch = $this->CI->notifikasi_wa_model->get_due_batch(3, $now);
			if (empty($batch))
			{
				$result['stopped'] = 'Tidak ada antrean siap kirim.';
				return $result;
			}

			$is_cli     = is_cli();
			$jeda_detik = max(1, (int)$this->CI->pengaturan_model->get('wa_jeda_detik', 8));

			// 4. Pada mode HTTP (background 5 detik), jika jarak minimal belum terlewati > 2 detik,
			//    tunggu panggilan berikutnya agar request HTTP tetap cepat dan tidak memblokir terminal.
			if ( ! $is_cli)
			{
				$remaining_initial = $this->_remaining_delay_seconds($jeda_detik);
				if ($remaining_initial > 2)
				{
					$result['stopped'] = 'Menunggu jeda antarpesan.';
					return $result;
				}
			}

			// 5. Pastikan perangkat terhubung di Fonnte sebelum mengubah status baris menunggu
			$device_check = $this->CI->fonnte_lib->check_device($token);
			if (empty($device_check['connected']))
			{
				$result['stopped'] = ! empty($device_check['reason']) ? $device_check['reason'] : 'Perangkat WhatsApp terputus.';
				return $result;
			}

			// 6. Proses satu per satu maksimal 3 pesan
			foreach ($batch as $item)
			{
				$remaining = $this->_remaining_delay_seconds($jeda_detik);
				if ($remaining > 0)
				{
					if ($is_cli || $remaining <= 2)
					{
						sleep($remaining);
					}
					else
					{
						// Biarkan sisa antrean menunggu pemicu berikutnya pada mode HTTP
						break;
					}
				}

				$now_item = date('Y-m-d H:i:s');
				$this->CI->notifikasi_wa_model->mark_diproses($item->id, $now_item);

				// Tentukan target: untuk penerima grup, dekripsi wa_grup_id hanya saat mengirim
				$is_grup = (isset($item->penerima) && $item->penerima === 'grup');
				$target  = $is_grup ? $this->CI->fonnte_lib->get_saved_group_id() : (string)$item->tujuan;

				if ($target === '')
				{
					$sent_at = date('Y-m-d H:i:s');
					$ket_err = $is_grup ? 'ID grup WhatsApp belum diisi.' : 'Nomor tujuan kosong.';
					$this->CI->notifikasi_wa_model->mark_gagal_tetap($item->id, (int)$item->percobaan + 1, $ket_err, $sent_at);
					$result['processed']++;
					$result['failed']++;
					continue;
				}

				$send_res = $this->CI->fonnte_lib->send_message($token, $target, $item->isi_pesan);
				$sent_at  = date('Y-m-d H:i:s');

				// Perbarui wa_terakhir_kirim setiap panggilan pengiriman ke Fonnte
				$this->CI->pengaturan_model->set('wa_terakhir_kirim', $sent_at);
				$result['processed']++;

				if ( ! empty($send_res['success']))
				{
					$this->CI->notifikasi_wa_model->mark_terkirim($item->id, $sent_at, $send_res['detail'] ?? NULL);
					$result['sent']++;
					continue;
				}

				$next_try = (int)$item->percobaan + 1;
				$reason   = ! empty($send_res['reason']) ? $send_res['reason'] : 'Gagal mengirim pesan.';

				if ( ! empty($send_res['permanent_failure']) || $next_try >= 3)
				{
					$this->CI->notifikasi_wa_model->mark_gagal_tetap($item->id, $next_try, $reason, $sent_at);
					$result['failed']++;
				}
				else
				{
					$retry_at = date('Y-m-d H:i:s', time() + 120); // Coba lagi 2 menit ke depan
					$this->CI->notifikasi_wa_model->mark_gagal_sementara($item->id, $next_try, $retry_at, $reason, $sent_at);
					$result['retried']++;
				}

				// Jika perangkat terputus di tengah batch, hentikan agar sisa baris menunggu tidak ikut gagal
				if (stripos($reason, 'terputus') !== FALSE || stripos($reason, 'token') !== FALSE)
				{
					$result['stopped'] = $reason;
					break;
				}
			}

			return $result;
		}
		catch (\Throwable $e)
		{
			log_message('error', 'Notifikasi_lib::proses gagal: ' . $e->getMessage());
			$result['success'] = FALSE;
			$result['stopped'] = 'Terjadi kesalahan internal saat memproses antrean.';
			return $result;
		}
		finally
		{
			$this->_release_lock($lock_handle);
		}
	}

	/**
	 * Hitung sisa detik tunggu sejak wa_terakhir_kirim.
	 *
	 * @param int $jeda_detik
	 * @return int
	 */
	private function _remaining_delay_seconds($jeda_detik)
	{
		$last_str = trim((string)$this->CI->pengaturan_model->get('wa_terakhir_kirim', ''));
		if ($last_str === '')
		{
			return 0;
		}

		$last_ts = strtotime($last_str);
		if ( ! $last_ts)
		{
			return 0;
		}

		$elapsed = time() - $last_ts;
		if ($elapsed < 0)
		{
			return 0;
		}

		return max(0, (int)$jeda_detik - $elapsed);
	}

	/**
	 * Susun pesan WhatsApp sesuai tiga format tetap di ATURAN_INDUK.md.
	 *
	 * @param object $detail
	 * @param string $jenis 'datang' | 'pulang'
	 * @param string $nama_lembaga
	 * @return string
	 */
	private function _susun_pesan($detail, $jenis, $nama_lembaga)
	{
		$nama  = trim((string)$detail->siswa_nama);
		$kelas = preg_replace('/^kelas\s+/i', '', trim((string)$detail->kelas_nama));
		$waktu = format_tanggal_indo($detail->tanggal, TRUE); // "{Hari}, {Tanggal} {Bulan} {Tahun}"

		if ($jenis === 'pulang')
		{
			$jam = substr((string)$detail->jam_pulang, 0, 5);
			return "Yth. Bapak/Ibu Wali Murid,\n\n"
				. "Ananda *{$nama}* (Kelas {$kelas}) telah *pulang dari sekolah*.\n\n"
				. "Waktu: {$waktu}, pukul {$jam} WIB\n\n"
				. "Terima kasih.\n"
				. "{$nama_lembaga}";
		}

		$jam         = substr((string)$detail->jam_datang, 0, 5);
		$status_teks = ($detail->status === 'terlambat') ? 'Terlambat' : 'Hadir';

		return "Yth. Bapak/Ibu Wali Murid,\n\n"
			. "Ananda *{$nama}* (Kelas {$kelas}) telah *tiba di sekolah*.\n\n"
			. "Waktu: {$waktu}, pukul {$jam} WIB\n"
			. "Status: {$status_teks}\n\n"
			. "Terima kasih.\n"
			. "{$nama_lembaga}";
	}

	/**
	 * Kunci file eksklusif non-blocking untuk mencegah dua proses berjalan bersamaan.
	 *
	 * @return resource|false
	 */
	private function _acquire_lock()
	{
		$lock_dir = FCPATH . 'storage/logs/';
		if ( ! is_dir($lock_dir))
		{
			@mkdir($lock_dir, 0755, TRUE);
		}

		$fp = @fopen($lock_dir . 'notifikasi_wa.lock', 'c+');
		if ( ! $fp)
		{
			return FALSE;
		}

		if ( ! @flock($fp, LOCK_EX | LOCK_NB))
		{
			@fclose($fp);
			return FALSE;
		}

		return $fp;
	}

	/**
	 * Lepas kunci file eksklusif.
	 *
	 * @param resource|false $fp
	 * @return void
	 */
	private function _release_lock($fp)
	{
		if (is_resource($fp))
		{
			@flock($fp, LOCK_UN);
			@fclose($fp);
		}
	}
}
