<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Foto_lib
 *
 * Library untuk mengelola unggah, validasi, pemrosesan (center crop & resize ke 400x400 px),
 * dan penghapusan foto profil guru dan kepala sekolah.
 * Sesuai aturan "Foto guru dan kepala sekolah" di ATURAN_INDUK.md Bagian 12.
 */
#[\AllowDynamicProperties]
class Foto_lib {

	protected $CI;
	protected $upload_dir;
	protected $max_size = 2097152; // 2 MB (2 * 1024 * 1024 bytes)
	protected $allowed_mimes = array(
		'image/jpeg' => 'jpg',
		'image/pjpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	);

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->upload_dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'guru' . DIRECTORY_SEPARATOR;
		$this->_ensure_upload_directory();
	}

	/**
	 * Pastikan direktori uploads/guru tersedia lengkap dengan .htaccess dan index.html
	 */
	protected function _ensure_upload_directory()
	{
		if ( ! is_dir($this->upload_dir))
		{
			@mkdir($this->upload_dir, 0755, TRUE);
		}

		// Buat .htaccess jika belum ada (melarang eksekusi skrip apa pun)
		$htaccess_file = $this->upload_dir . '.htaccess';
		if ( ! file_exists($htaccess_file))
		{
			$htaccess_content = "# Proteksi Keamanan Folder Upload Foto Guru\n"
				. "# Sesuai Bagian 7 & 12 ATURAN_INDUK.md (melarang eksekusi skrip)\n"
				. "<IfModule authz_core_module>\n"
				. "    <FilesMatch \"(?i:\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|py|jsp|asp|sh|exe|shtml))$\">\n"
				. "        Require all denied\n"
				. "    </FilesMatch>\n"
				. "</IfModule>\n"
				. "<IfModule !authz_core_module>\n"
				. "    <FilesMatch \"(?i:\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|py|jsp|asp|sh|exe|shtml))$\">\n"
				. "        Order Allow,Deny\n"
				. "        Deny from all\n"
				. "    </FilesMatch>\n"
				. "</IfModule>\n\n"
				. "Options -ExecCGI -Indexes\n"
				. "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phps .cgi .pl .py .jsp .asp\n"
				. "RemoveType .php .phtml .php3 .php4 .php5 .php7 .php8 .phps .cgi .pl .py .jsp .asp\n"
				. "<IfModule mod_php7.c>\n"
				. "    php_flag engine off\n"
				. "</IfModule>\n"
				. "<IfModule mod_php8.c>\n"
				. "    php_flag engine off\n"
				. "</IfModule>\n";
			@file_put_contents($htaccess_file, $htaccess_content);
		}

		// Buat index.html pengaman direktori
		$index_file = $this->upload_dir . 'index.html';
		if ( ! file_exists($index_file))
		{
			@file_put_contents($index_file, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
		}
	}

	/**
	 * Unggah, validasi, potong tengah (center crop) persegi, dan ubah ukuran foto ke 400x400 px
	 *
	 * @param string $field_name Nama input file form
	 * @param string $old_foto Path atau nama berkas foto lama (untuk dihapus jika ada)
	 * @return array ['success' => bool, 'file_name' => string, 'file_path' => string, 'error' => string]
	 */
	public function upload($field_name = 'foto', $old_foto = '')
	{
		if ( ! isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] === UPLOAD_ERR_NO_FILE)
		{
			return array(
				'success' => FALSE,
				'error'   => 'Silakan pilih file foto terlebih dahulu.',
			);
		}

		$file = $_FILES[$field_name];

		// Cek error upload dasar
		if ($file['error'] !== UPLOAD_ERR_OK)
		{
			return array(
				'success' => FALSE,
				'error'   => 'Terjadi kesalahan saat mengunggah berkas foto (kode: ' . $file['error'] . ').',
			);
		}

		// 1. Cek ukuran file (maksimal 2 MB)
		if ($file['size'] > $this->max_size)
		{
			return array(
				'success' => FALSE,
				'error'   => 'Ukuran berkas foto melebihi batas maksimal 2 MB.',
			);
		}

		// 2. Cek tipe MIME asli berkas (bukan sekadar ekstensi)
		$tmp_path = $file['tmp_name'];
		$real_mime = '';

		if (function_exists('finfo_open'))
		{
			$finfo = finfo_open(FILEINFO_MIME_TYPE);
			if ($finfo)
			{
				$real_mime = finfo_file($finfo, $tmp_path);
				finfo_close($finfo);
			}
		}

		if (empty($real_mime) && function_exists('mime_content_type'))
		{
			$real_mime = mime_content_type($tmp_path);
		}

		if ( ! isset($this->allowed_mimes[$real_mime]))
		{
			return array(
				'success' => FALSE,
				'error'   => 'Tipe berkas tidak didukung. Harap unggah foto dengan format JPG, PNG, atau WebP.',
			);
		}

		$ext = $this->allowed_mimes[$real_mime];

		// 3. Verifikasi dengan getimagesize
		$img_info = @getimagesize($tmp_path);
		if ( ! $img_info || empty($img_info[0]) || empty($img_info[1]))
		{
			return array(
				'success' => FALSE,
				'error'   => 'Berkas yang diunggah bukan gambar yang valid atau rusak.',
			);
		}

		$orig_w = (int)$img_info[0];
		$orig_h = (int)$img_info[1];

		// 4. Buka resource gambar sumber menggunakan GD
		$src_img = NULL;
		switch ($real_mime)
		{
			case 'image/jpeg':
			case 'image/pjpeg':
				$src_img = @imagecreatefromjpeg($tmp_path);
				break;
			case 'image/png':
				$src_img = @imagecreatefrompng($tmp_path);
				break;
			case 'image/webp':
				if (function_exists('imagecreatefromwebp'))
				{
					$src_img = @imagecreatefromwebp($tmp_path);
				}
				break;
		}

		if ( ! $src_img)
		{
			return array(
				'success' => FALSE,
				'error'   => 'Gagal memproses gambar foto. Pastikan format gambar sesuai.',
			);
		}

		// 5. Potong tengah jadi persegi (center crop)
		// Ukuran persegi adalah dimensi terkecil antara lebar dan tinggi
		$crop_size = min($orig_w, $orig_h);
		$crop_x    = (int)(($orig_w - $crop_size) / 2);
		$crop_y    = (int)(($orig_h - $crop_size) / 2);

		// 6. Buat canvas target persegi ukuran 400 x 400 px
		$target_size = 400;
		$dst_img     = imagecreatetruecolor($target_size, $target_size);

		if ( ! $dst_img)
		{
			imagedestroy($src_img);
			return array(
				'success' => FALSE,
				'error'   => 'Gagal menyiapkan canvas gambar baru.',
			);
		}

		// Pertahankan transparansi untuk PNG dan WebP
		if ($ext === 'png' || $ext === 'webp')
		{
			imagealphablending($dst_img, FALSE);
			imagesavealpha($dst_img, TRUE);
			$transparent = imagecolorallocatealpha($dst_img, 255, 255, 255, 127);
			imagefilledrectangle($dst_img, 0, 0, $target_size, $target_size, $transparent);
		}
		else
		{
			// Untuk JPEG, isi latar putih bersih bila ada margin
			$white = imagecolorallocate($dst_img, 255, 255, 255);
			imagefilledrectangle($dst_img, 0, 0, $target_size, $target_size, $white);
		}

		// Salin dan resample dengan potongan persegi tengah
		imagecopyresampled(
			$dst_img,
			$src_img,
			0, 0,
			$crop_x, $crop_y,
			$target_size, $target_size,
			$crop_size, $crop_size
		);

		// 7. Nama file acak yang aman (random_bytes)
		try {
			$random_hex = bin2hex(random_bytes(16));
		} catch (\Exception $e) {
			$random_hex = md5(uniqid(mt_rand(), TRUE));
		}
		$new_filename = $random_hex . '.' . $ext;
		$destination  = $this->upload_dir . $new_filename;

		// 8. Simpan gambar ke tujuan
		$saved = FALSE;
		if ($ext === 'jpg')
		{
			$saved = @imagejpeg($dst_img, $destination, 90);
		}
		elseif ($ext === 'png')
		{
			$saved = @imagepng($dst_img, $destination, 8);
		}
		elseif ($ext === 'webp')
		{
			if (function_exists('imagewebp'))
			{
				$saved = @imagewebp($dst_img, $destination, 90);
			}
			else
			{
				// Fallback ke JPG bila PHP belum kompilasi libwebp
				$new_filename = $random_hex . '.jpg';
				$destination  = $this->upload_dir . $new_filename;
				$saved = @imagejpeg($dst_img, $destination, 90);
			}
		}

		// Bebaskan memory GD
		imagedestroy($src_img);
		imagedestroy($dst_img);

		if ( ! $saved || ! file_exists($destination))
		{
			return array(
				'success' => FALSE,
				'error'   => 'Gagal menyimpan berkas foto ke server.',
			);
		}

		// 9. Hapus file lama saat diganti
		if ( ! empty($old_foto))
		{
			$this->hapus_foto($old_foto);
		}

		$relative_path = 'uploads/guru/' . $new_filename;

		return array(
			'success'   => TRUE,
			'file_name' => $new_filename,
			'file_path' => $relative_path,
		);
	}

	/**
	 * Hapus berkas foto guru jika ada di direktori uploads/guru
	 *
	 * @param string $foto Path atau nama berkas foto
	 * @return bool
	 */
	public function hapus_foto($foto)
	{
		if (empty($foto))
		{
			return FALSE;
		}

		// Ambil hanya nama berkas murni (mencegah directory traversal)
		$filename = basename($foto);
		$path     = $this->upload_dir . $filename;

		if (file_exists($path) && is_file($path))
		{
			return @unlink($path);
		}

		return FALSE;
	}
}

