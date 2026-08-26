<?php
/**
 * قالب عرض قائمة الاجتماعات عبر Shortcode.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-shortcode-wrap">
	<?php if (empty($items)) : ?>
		<div class="use-ilyes-notice info">
			<p><?php esc_html_e('لا توجد اجتماعات Zoom مجدولة حالياً.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div class="use-ilyes-cards-grid">
			<?php foreach ($items as $meeting) : 
				$meeting = $this->service->get_meeting_for_user($meeting['id']);
				$is_enrolled = true;
				require USE_ILYES_PATH . 'templates/single-meeting-card.php';
			endforeach; ?>
		</div>
	<?php endif; ?>
</div>
