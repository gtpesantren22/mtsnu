<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Modal Global JavaScript Handler
 * Sesuai Bagian 11 & 12 Aturan Induk:
 * - Ukuran: sm (max-w 384px), md (max-w 512px), lg (max-w 768px).
 * - Tinggi: mengikuti isi, maksimal 90dvh (92dvh di HP sebagai bottom sheet).
 * - Tiga bagian: header (shrink-0), isi (flex-1 min-h-0 overflow-y-auto), footer (shrink-0).
 * - Kunci gulir body saat modal terbuka (overflow-hidden).
 * - Perilaku: tombol tutup, Esc, klik latar, fokus otomatis.
 */
?>
<script>
function uiOpenModal(modalId) {
	const modal = document.getElementById(modalId);
	if (!modal) return;

	modal.classList.remove('opacity-0', 'pointer-events-none');
	modal.classList.add('opacity-100', 'pointer-events-auto');

	const card = modal.querySelector('.modal-card');
	if (card) {
		card.classList.remove('translate-y-4', 'sm:scale-95');
		card.classList.add('translate-y-0', 'sm:scale-100');
	}

	document.body.classList.add('overflow-hidden');

	// Fokus ke input atau kontrol pertama
	setTimeout(function() {
		const firstInput = modal.querySelector('input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([aria-label=Tutup]):not([disabled])');
		if (firstInput) {
			firstInput.focus();
		}
	}, 60);
}

function uiCloseModal(modalId) {
	const modal = document.getElementById(modalId);
	if (!modal) return;

	const card = modal.querySelector('.modal-card');
	if (card) {
		card.classList.remove('translate-y-0', 'sm:scale-100');
		card.classList.add('translate-y-4', 'sm:scale-95');
	}

	modal.classList.remove('opacity-100', 'pointer-events-auto');
	modal.classList.add('opacity-0', 'pointer-events-none');

	// Hanya hilangkan overflow-hidden jika sudah tidak ada modal lain yang terbuka
	const remainingOpenModals = document.querySelectorAll('.modal-backdrop.opacity-100');
	if (remainingOpenModals.length <= 1) {
		document.body.classList.remove('overflow-hidden');
	}
}

// Handler klik latar belakang modal & tombol Esc
document.addEventListener('DOMContentLoaded', function() {
	document.addEventListener('click', function(e) {
		if (e.target && e.target.classList && e.target.classList.contains('modal-backdrop')) {
			uiCloseModal(e.target.id);
		}
	});

	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape') {
			const activeModals = document.querySelectorAll('.modal-backdrop.opacity-100');
			if (activeModals.length > 0) {
				const lastModal = activeModals[activeModals.length - 1];
				uiCloseModal(lastModal.id);
			}
		}
	});
});
</script>

