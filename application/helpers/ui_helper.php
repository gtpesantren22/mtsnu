<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * UI Helper: Komponen Tampilan Terstandar
 * Sesuai Sistem Desain Bagian 10, 11, dan 12 ATURAN_INDUK.md
 */

if ( ! function_exists('ui_icon'))
{
	/**
	 * Mengembalikan SVG inline Heroicons garis (outline) dengan stroke currentColor
	 *
	 * @param string $name Nama icon
	 * @param string $class CSS class tambahan (default: w-5 h-5)
	 * @return string HTML SVG
	 */
	function ui_icon($name, $class = 'w-5 h-5')
	{
		$icons = array(
			'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />',
			'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
			'history' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
			'user' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />',
			'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />',
			'search' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />',
			'plus' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />',
			'check' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />',
			'x' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />',
			'chevron-down' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />',
			'chevron-right' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />',
			'chevron-left' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />',
			'menu' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />',
			'logout' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />',
			'database' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z" /><path stroke-linecap="round" stroke-linejoin="round" d="M4 12c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3" />',
			'settings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
			'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />',
			'qr' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />',
			'clipboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />',
			'alert-circle' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
			'filter' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />',
			'trash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />',
			'edit' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />',
			'printer' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />',
			'download' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />',
			'refresh' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />',
			'chat' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />',
			'send' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />',
		);

		$path = isset($icons[$name]) ? $icons[$name] : $icons['alert-circle'];
		return '<svg class="' . html_escape($class) . '" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">' . $path . '</svg>';
	}
}

if ( ! function_exists('ui_button'))
{
	/**
	 * Komponen Tombol Terstandar
	 * Tinggi: 48px di HP, 42px di desktop. Sudut: rounded-xl.
	 *
	 * @param string $text Label tombol
	 * @param string $type primary | outline | danger | disabled
	 * @param array $attrs Atribut HTML tambahan (type, id, onclick, href, dll.)
	 * @param string $icon Nama icon ui_icon()
	 * @return string HTML button atau link
	 */
	function ui_button($text, $type = 'primary', $attrs = array(), $icon = '')
	{
		$base_class = 'inline-flex items-center justify-center font-medium text-sm rounded-xl transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-offset-2 h-12 sm:h-[42px] px-5 select-none ';

		switch ($type)
		{
			case 'primary':
				$btn_class = $base_class . 'bg-[#006CA8] text-white hover:bg-[#00598A] focus:ring-[#006CA8] shadow-sm';
				break;
			case 'outline':
				$btn_class = $base_class . 'border border-[#64748B] text-[#0F172A] bg-white hover:bg-[#F8FAFC] focus:ring-[#006CA8]';
				break;
			case 'danger':
				$btn_class = $base_class . 'bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA] hover:bg-[#FCD2D2] focus:ring-red-500';
				break;
			case 'disabled':
				$btn_class = $base_class . 'bg-[#E2E8F0] text-[#475569] border border-[#CBD5E1] cursor-not-allowed';
				$attrs['disabled'] = 'disabled';
				break;
			default:
				$btn_class = $base_class . 'bg-[#006CA8] text-white hover:bg-[#00598A]';
				break;
		}

		if (isset($attrs['class']))
		{
			$btn_class .= ' ' . $attrs['class'];
			unset($attrs['class']);
		}

		$attr_str = '';
		foreach ($attrs as $k => $v)
		{
			$attr_str .= ' ' . html_escape($k) . '="' . html_escape($v) . '"';
		}

		$icon_html = $icon ? ui_icon($icon, 'w-5 h-5 mr-2') : '';
		$tag = isset($attrs['href']) ? 'a' : 'button';

		if ($tag === 'button' && ! isset($attrs['type']))
		{
			$attr_str .= ' type="button"';
		}

		return "<{$tag} class=\"{$btn_class}\"{$attr_str}>{$icon_html}<span>{$text}</span></{$tag}>";
	}
}

if ( ! function_exists('ui_badge'))
{
	/**
	 * Pil Status Terstandar
	 * Status selalu memakai tulisan (Hadir, Terlambat, Sakit, Izin, Alpa)
	 *
	 * @param string $status hadir | terlambat | sakit | izin | alpa | success | warning | danger
	 * @param string $label Label tulisan (opsional jika ingin menimpa default)
	 * @return string HTML pil status
	 */
	function ui_badge($status, $label = '')
	{
		$status_lower = strtolower($status);
		$text = $label ? $label : ucfirst($status);

		switch ($status_lower)
		{
			case 'hadir':
			case 'success':
			case 'aktif':
			case 'belum_dipakai':
				$class = 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
				$text = $label ? $label : ($status_lower === 'belum_dipakai' ? 'Belum Dipakai' : ($status_lower === 'aktif' ? 'Aktif' : 'Hadir'));
				break;
			case 'dinas':
				$class = 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
				$text = $label ? $label : 'Dinas';
				break;
			case 'lulus':
				$class = 'bg-[#E0F2FE] text-[#0C4A6E] border border-[#BAE6FD]';
				$text = $label ? $label : 'Lulus';
				break;
			case 'terlambat':
			case 'sakit':
			case 'izin':
			case 'warning':
			case 'menunggu':
			case 'libur':
				$class = 'bg-[#FEF3C7] text-[#78350F] border border-[#FDE68A]';
				$text = $label ? $label : ucfirst($status_lower);
				break;
			case 'belum_absen':
			case 'non_kerja':
				$class = 'bg-[#F1F5F9] text-[#475569] border border-[#CBD5E1]';
				$text = $label ? $label : ($status_lower === 'belum_absen' ? 'Belum absen' : 'Bukan hari kerja');
				break;
			case 'alpa':
			case 'danger':
			case 'nonaktif':
			case 'keluar':
			case 'sudah_dipakai':
				$class = 'bg-[#FEE2E2] text-[#7F1D1D] border border-[#FECACA]';
				$text = $label ? $label : ($status_lower === 'sudah_dipakai' ? 'Sudah Dipakai' : ($status_lower === 'keluar' ? 'Keluar' : ($status_lower === 'nonaktif' ? 'Nonaktif' : 'Alpa')));
				break;
			default:
				$class = 'bg-[#F1F5F9] text-[#334155] border border-[#CBD5E1]';
				break;
		}

		return '<span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full leading-none whitespace-nowrap ' . $class . '">' . html_escape($text) . '</span>';
	}
}

if ( ! function_exists('ui_input'))
{
	/**
	 * Input Form dengan Label di atasnya
	 * Standar tinggi 48px HP, 42px desktop, rounded-xl.
	 *
	 * @param string $name Nama input
	 * @param string $label Label teks
	 * @param string $value Nilai default
	 * @param string $type text | password | email | number | date | time
	 * @param array $options error, placeholder, required, attrs
	 * @return string HTML input group
	 */
	function ui_input($name, $label = '', $value = '', $type = 'text', $options = array())
	{
		$placeholder = isset($options['placeholder']) ? $options['placeholder'] : '';
		$required = isset($options['required']) && $options['required'] ? ' required' : '';
		$error = isset($options['error']) ? $options['error'] : '';
		$attrs = isset($options['attrs']) ? $options['attrs'] : '';

		$border_color = $error ? 'border-[#EF4444] focus:ring-[#EF4444]' : 'border-[#64748B] focus:border-[#006CA8] focus:ring-[#006CA8]';

		$html = '<div class="w-full mb-4">';
		if ($label)
		{
			$html .= '<label for="' . html_escape($name) . '" class="block text-sm font-medium text-[#0F172A] mb-1.5">' . html_escape($label) . '</label>';
		}
		$html .= '<input type="' . html_escape($type) . '" id="' . html_escape($name) . '" name="' . html_escape($name) . '" value="' . html_escape($value) . '" placeholder="' . html_escape($placeholder) . '" class="w-full h-12 sm:h-[42px] px-3.5 bg-white border ' . $border_color . ' rounded-xl text-sm text-[#0F172A] placeholder-[#64748B] focus:outline-none focus:ring-2 transition"' . $required . ' ' . $attrs . '>';
		if ($error)
		{
			$html .= '<p class="mt-1.5 text-xs text-[#7F1D1D] font-medium">' . html_escape($error) . '</p>';
		}
		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists('ui_input_icon'))
{
	/**
	 * Input dengan icon satu komponen (Bagian 12 Aturan Induk)
	 * Pembungkus relative, icon 20px diposisikan absolut, input w-full padding kiri cukup.
	 *
	 * @param string $name
	 * @param string $placeholder
	 * @param string $value
	 * @param string $icon_name
	 * @param array $attrs
	 * @return string HTML
	 */
	function ui_input_icon($name, $placeholder = '', $value = '', $icon_name = 'search', $attrs = array())
	{
		$attr_str = '';
		foreach ($attrs as $k => $v)
		{
			$attr_str .= ' ' . html_escape($k) . '="' . html_escape($v) . '"';
		}

		$html = '<div class="relative w-full">';
		$html .= '<div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">';
		$html .= ui_icon($icon_name, 'w-5 h-5');
		$html .= '</div>';
		$html .= '<input type="text" name="' . html_escape($name) . '" id="' . html_escape($name) . '" value="' . html_escape($value) . '" placeholder="' . html_escape($placeholder) . '" class="w-full h-12 sm:h-[42px] pl-10 pr-3.5 bg-white border border-[#64748B] rounded-xl text-sm text-[#0F172A] placeholder-[#64748B] focus:outline-none focus:ring-2 focus:ring-[#006CA8] focus:border-[#006CA8] transition"' . $attr_str . '>';
		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists('ui_toolbar'))
{
	/**
	 * Toolbar Daftar Data (Satu fungsi satu tempat)
	 * Pencarian mengisi ruang sisa, filter dan tombol Tambah setinggi sama dan sejajar.
	 * Di HP menumpuk ke bawah dengan lebar penuh.
	 *
	 * @param string $search_name Nama input pencarian
	 * @param string $search_value Nilai input pencarian
	 * @param string $placeholder Placeholder pencarian
	 * @param string $filters_html HTML filter tambahan (select dsb)
	 * @param string $add_btn_html Tombol aksi tambah (ui_button)
	 * @return string HTML toolbar
	 */
	function ui_toolbar($search_name = 'q', $search_value = '', $placeholder = 'Cari data...', $filters_html = '', $add_btn_html = '')
	{
		$html = '<div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-6 w-full">';
		$html .= '<div class="flex-1 min-w-0">';
		$html .= ui_input_icon($search_name, $placeholder, $search_value, 'search');
		$html .= '</div>';

		if ($filters_html)
		{
			$html .= '<div class="flex items-center gap-3 flex-shrink-0">';
			$html .= $filters_html;
			$html .= '</div>';
		}

		if ($add_btn_html)
		{
			$html .= '<div class="flex-shrink-0">';
			$html .= $add_btn_html;
			$html .= '</div>';
		}

		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists('ui_alert'))
{
	/**
	 * Pesan Hasil (Flash alert)
	 * Kartu kecil rounded-xl dengan icon dan teks 14px (Bagian 12 Aturan Induk)
	 *
	 * @param string $message Pesan
	 * @param string $type success | danger | warning | info
	 * @return string HTML alert
	 */
	function ui_alert($message, $type = 'success')
	{
		switch ($type)
		{
			case 'success':
				$bg = 'bg-[#E0F2FE] border-[#BAE6FD] text-[#0C4A6E]';
				$icon = 'check';
				break;
			case 'danger':
				$bg = 'bg-[#FEE2E2] border-[#FECACA] text-[#7F1D1D]';
				$icon = 'alert-circle';
				break;
			case 'warning':
				$bg = 'bg-[#FEF3C7] border-[#FDE68A] text-[#78350F]';
				$icon = 'alert-circle';
				break;
			default:
				$bg = 'bg-[#E0F2FE] border-[#BAE6FD] text-[#0C4A6E]';
				$icon = 'alert-circle';
				break;
		}

		return '<div class="flex items-center gap-3 p-4 rounded-xl border text-sm font-medium mb-4 shadow-sm ' . $bg . '">' .
			   ui_icon($icon, 'w-5 h-5 flex-shrink-0') .
			   '<div class="flex-1">' . html_escape($message) . '</div>' .
			   '</div>';
	}
}

if ( ! function_exists('ui_empty_state'))
{
	/**
	 * Keadaan Kosong (Bagian 11: cukup satu kalimat pendek)
	 *
	 * @param string $message
	 * @param string $action_html
	 * @param string $icon_name
	 * @return string HTML
	 */
	function ui_empty_state($message = 'Belum ada data.', $action_html = '', $icon_name = 'clipboard')
	{
		$html = '<div class="py-12 px-4 text-center">';
		$html .= '<div class="w-12 h-12 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-center mx-auto text-[#64748B] mb-3">';
		$html .= ui_icon($icon_name, 'w-6 h-6');
		$html .= '</div>';
		$html .= '<p class="text-sm text-[#475569] mb-4 max-w-sm mx-auto leading-relaxed">' . html_escape($message) . '</p>';
		if ($action_html)
		{
			$html .= '<div>' . $action_html . '</div>';
		}
		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists('ui_modal'))
{
	/**
	 * Komponen Modal Fleksibel (Bagian 11 & 12 Aturan Induk)
	 * Satu komponen modal dipakai di semua tempat dengan ukuran menyesuaikan isi:
	 * sm (max-w-[384px]), md (max-w-[512px]), lg (max-w-[768px]).
	 *
	 * Struktur Teknis:
	 * - Wadah: flex flex-col, max-h-[92dvh] sm:max-h-[90dvh], overflow-hidden, rounded-t-2xl sm:rounded-2xl.
	 * - Header (judul & tutup): flex-shrink-0 shrink-0, selalu terlihat.
	 * - Badan (isi): flex-1 min-h-0 overflow-y-auto modal-scrollbar, scroll terjadi di sini.
	 * - Footer (Batal & Simpan): flex-shrink-0 shrink-0, selalu terlihat.
	 * - Di HP: bottom sheet menempel di bawah layar dengan max-h-[92dvh].
	 *
	 * @param string $id ID modal unik
	 * @param string $title Judul modal
	 * @param string $body_html Isi badan modal
	 * @param string $footer_html Tombol Batal & Simpan
	 * @param string $size sm | md | lg
	 * @return string HTML modal
	 */
	function ui_modal($id, $title, $body_html, $footer_html = '', $size = 'md')
	{
		$max_width = 'sm:max-w-md'; // 512px (md)
		if ($size === 'sm') $max_width = 'sm:max-w-xs'; // 384px (sm)
		if ($size === 'lg') $max_width = 'sm:max-w-2xl'; // 768px (lg)

		$close_icon = ui_icon('x', 'w-5 h-5');
		$html  = '<div id="' . html_escape($id) . '" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-200" aria-modal="true" role="dialog">';
		$html .= '  <div class="modal-card w-full ' . $max_width . ' bg-white rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] shadow-2xl transform translate-y-4 sm:translate-y-0 sm:scale-95 transition-all duration-200 max-h-[92dvh] sm:max-h-[90dvh] flex flex-col overflow-hidden">';
		$html .= '    <!-- Header Modal (shrink-0, selalu tampak) -->';
		$html .= '    <div class="flex items-center justify-between px-6 py-4 border-b border-[#E2E8F0] flex-shrink-0 shrink-0 bg-white select-none">';
		$html .= '      <h3 class="text-base font-bold text-[#0F172A] tracking-tight">' . html_escape($title) . '</h3>';
		$html .= '      <button type="button" class="text-[#64748B] hover:text-[#0F172A] p-1.5 rounded-lg focus:outline-none hover:bg-[#F1F5F9] transition" onclick="uiCloseModal(\'' . html_escape($id) . '\')" aria-label="Tutup">';
		$html .= '        ' . $close_icon;
		$html .= '      </button>';
		$html .= '    </div>';
		$html .= '    <!-- Badan Modal (flex-1 min-h-0 overflow-y-auto, scrollbar tipis) -->';
		$html .= '    <div class="px-6 py-5 overflow-y-auto flex-1 min-h-0 modal-scrollbar">';
		$html .= '      ' . $body_html;
		$html .= '    </div>';
		$html .= '    <!-- Footer Modal (shrink-0, selalu tampak) -->';
		$html .= '    <div class="px-6 py-4 bg-[#F8FAFC] border-t border-[#E2E8F0] flex items-center justify-end gap-3 flex-shrink-0 shrink-0">';
		$html .= '      ' . $footer_html;
		$html .= '    </div>';
		$html .= '  </div>';
		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists('ui_get_admin_menu'))
{
	/**
	 * Definisi Tunggal Menu Admin & Hak Akses (Bagian 4 & 11 Aturan Induk)
	 *
	 * @param string $role admin_utama | admin
	 * @return array Struktur hierarki menu
	 */
	function ui_get_admin_menu($role = 'admin_utama')
	{
		$menu = array(
			array(
				'title' => 'Dashboard',
				'url'   => 'admin/dashboard',
				'icon'  => 'home',
			),
			array(
				'title' => 'Data Pokok',
				'icon'  => 'book',
				'children' => array(
					array('title' => 'Tahun Pelajaran & Semester', 'url' => 'admin/tahun-pelajaran'),
					array('title' => 'Guru & Pegawai',  'url' => 'admin/guru'),
					array('title' => 'Data Siswa',      'url' => 'admin/siswa'),
					array('title' => 'Mata Pelajaran',  'url' => 'admin/mapel'),
					array('title' => 'Rombongan Belajar','url' => 'admin/kelas'),
				),
			),
			array(
				'title' => 'Jadwal Pelajaran',
				'url'   => 'admin/jadwal',
				'icon'  => 'calendar',
			),
			array(
				'title' => 'Kehadiran',
				'icon'  => 'clipboard',
				'children' => array(
					array('title' => 'Kehadiran Guru',  'url' => 'admin/absensi'),
					array('title' => 'Guru Pengganti',  'url' => 'admin/pengganti'),
				),
			),
			array(
				'title' => 'Kehadiran Siswa',
				'icon'  => 'qr',
				'children' => array(
					array('title' => 'Terminal Scan',      'url' => 'admin/terminal-scan'),
					array('title' => 'Harian',             'url' => 'admin/kehadiran-siswa'),
					array('title' => 'Rekapitulasi',       'url' => 'admin/rekap-siswa'),
					array('title' => 'Riwayat Notifikasi', 'url' => 'admin/notifikasi-wa'),
				),
			),
			array(
				'title' => 'Rekapitulasi',
				'icon'  => 'history',
				'children' => array(
					array('title' => 'Rekap Kehadiran', 'url' => 'admin/rekap-kehadiran'),
					array('title' => 'Rekap Jurnal KBM','url' => 'admin/rekap-jurnal'),
				),
			),
		);

		// Menu Khusus Hak Akses
		if ($role === 'admin_utama')
		{
			$menu[] = array(
				'title' => 'Manajemen User',
				'url'   => 'admin/users',
				'icon'  => 'users',
			);
			$menu[] = array(
				'title' => 'Riwayat Aktivitas',
				'url'   => 'admin/log',
				'icon'  => 'history',
			);
			$menu[] = array(
				'title' => 'Backup & Restore',
				'url'   => 'admin/backup',
				'icon'  => 'database',
			);
			$menu[] = array(
				'title' => 'Pengaturan',
				'icon'  => 'settings',
				'children' => array(
					array('title' => 'Pengaturan Umum', 'url' => 'admin/pengaturan'),
					array('title' => 'Hari Libur',      'url' => 'admin/libur'),
					array('title' => 'Layar QR Absen',  'url' => 'admin/layar-qr'),
				),
			);
		}
		elseif ($role === 'admin')
		{
			// Admin biasa: manajemen reset password user guru dan akses layar presensi QR TU
			$menu[] = array(
				'title' => 'Reset Akun Guru',
				'url'   => 'admin/users',
				'icon'  => 'users',
			);
			$menu[] = array(
				'title' => 'Layar QR Absen',
				'url'   => 'admin/layar-qr',
				'icon'  => 'qr',
			);
		}

		return $menu;
	}
}

if ( ! function_exists('ui_get_guru_menu'))
{
	/**
	 * Definisi Tunggal Menu Bawah Guru & Kepala Sekolah
	 *
	 * @param string $role guru | kepsek
	 * @return array
	 */
	function ui_get_guru_menu($role = 'guru')
	{
		if ($role === 'kepsek')
		{
			return array(
				array('tab' => 'beranda', 'title' => 'Beranda', 'url' => 'guru/beranda', 'icon' => 'home'),
				array('tab' => 'rekap',   'title' => 'Rekap',   'url' => 'guru/rekap',   'icon' => 'clipboard'),
				array('tab' => 'riwayat', 'title' => 'Riwayat', 'url' => 'guru/riwayat', 'icon' => 'history'),
				array('tab' => 'profil',  'title' => 'Profil',  'url' => 'profil',       'icon' => 'user'),
			);
		}

		return array(
			array('tab' => 'beranda', 'title' => 'Beranda', 'url' => 'guru/beranda', 'icon' => 'home'),
			array('tab' => 'jadwal',  'title' => 'Jadwal',  'url' => 'guru/jadwal',  'icon' => 'calendar'),
			array('tab' => 'riwayat', 'title' => 'Riwayat', 'url' => 'guru/riwayat', 'icon' => 'history'),
			array('tab' => 'profil',  'title' => 'Profil',  'url' => 'profil',       'icon' => 'user'),
		);
	}
}

if ( ! function_exists('ui_avatar'))
{
	/**
	 * Komponen Avatar Terstandar (Foto Bulat atau Lingkaran Inisial #E0F2FE / #0C4A6E)
	 * Ukuran terstandar: 32, 48, 96 px
	 *
	 * @param string $foto Path atau nama berkas foto
	 * @param string $nama Nama pengguna/guru
	 * @param int $size 32 | 48 | 96 (default: 48)
	 * @param string $class Class CSS tambahan
	 * @return string HTML avatar
	 */
	function ui_avatar($foto = '', $nama = '', $size = 48, $class = '')
	{
		$CI =& get_instance();
		return $CI->load->view('partials/avatar', array(
			'foto'  => $foto,
			'nama'  => $nama,
			'size'  => $size,
			'class' => $class,
		), TRUE);
	}
}

if ( ! function_exists('generate_uuid_v4'))
{
	/**
	 * Menghasilkan UUID v4 acak berbasis kriptografi aman (random_bytes)
	 * Format: xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx (36 karakter)
	 * Sesuai RFC 4122
	 *
	 * @return string
	 */
	function generate_uuid_v4()
	{
		$data = random_bytes(16);
		$data[6] = chr(ord($data[6]) & 0x0f | 0x40); // versi 4
		$data[8] = chr(ord($data[8]) & 0x3f | 0x80); // varian RFC 4122
		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
	}
}

if ( ! function_exists('format_qr_siswa_filename'))
{
	/**
	 * Format nama berkas QR Siswa: nama_nisn.png
	 * Aturan: huruf kecil, spasi menjadi garis bawah, karakter selain huruf, angka,
	 * dan garis bawah dibuang. Pakai NIS jika NISN kosong.
	 *
	 * @param string $nama
	 * @param string|null $nisn
	 * @param string|null $nis
	 * @return string Nama berkas tanpa ekstensi
	 */
	function format_qr_siswa_filename($nama, $nisn = '', $nis = '')
	{
		$identifier = ! empty($nisn) ? trim((string)$nisn) : trim((string)$nis);
		$combined = trim((string)$nama) . '_' . $identifier;

		// 1. Ubah ke huruf kecil
		$clean = function_exists('mb_strtolower') ? mb_strtolower($combined, 'UTF-8') : strtolower($combined);

		// 2. Ubah spasi dan tanda minus menjadi garis bawah
		$clean = str_replace(array(' ', '-'), '_', $clean);

		// 3. Buang semua karakter selain huruf a-z, angka 0-9, dan garis bawah (_)
		$clean = preg_replace('/[^a-z0-9_]/', '', $clean);

		// 4. Bersihkan garis bawah ganda berurutan
		$clean = preg_replace('/_+/', '_', $clean);
		$clean = trim($clean, '_');

		return $clean ? $clean : 'siswa_' . time();
	}
}

if ( ! function_exists('ui_pagination'))
{
	/**
	 * Komponen Pagination Terstandar (Memanggil partials/pagination)
	 *
	 * @param int $current_page Halaman saat ini
	 * @param int $total_pages Total halaman
	 * @param int $total_rows Total data
	 * @param int $per_page Data per halaman
	 * @param string $base_url URL dasar
	 * @param array $query_params Parameter GET tambahan
	 * @return string HTML pagination
	 */
	function ui_pagination($current_page, $total_pages, $total_rows, $per_page, $base_url = '', $query_params = array())
	{
		$CI =& get_instance();
		return $CI->load->view('partials/pagination', array(
			'current_page' => $current_page,
			'total_pages'  => $total_pages,
			'total_rows'   => $total_rows,
			'per_page'     => $per_page,
			'base_url'     => $base_url ?: current_url(),
			'page_param'   => 'page',
			'query_params' => $query_params,
		), TRUE);
	}
}

