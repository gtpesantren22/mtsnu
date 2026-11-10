<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Partial: Kartu Bersih (Card)
 * Sesuai Bagian 10 Aturan Induk: rounded-2xl, bayangan halus, border E2E8F0
 */
$card_class = isset($class) ? $class : '';
$card_title = isset($title) ? $title : '';
$card_action = isset($action) ? $action : '';
?>
<div class="bg-white border border-[#E2E8F0] rounded-2xl p-5 sm:p-6 shadow-card <?php echo $card_class; ?>">
	<?php if ($card_title): ?>
		<div class="flex items-center justify-between pb-3.5 mb-4 border-b border-[#E2E8F0]">
			<h3 class="text-base font-bold text-[#0F172A] leading-tight"><?php echo html_escape($card_title); ?></h3>
			<?php if ($card_action): ?>
				<div><?php echo $card_action; ?></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php echo isset($content) ? $content : ''; ?>
</div>

