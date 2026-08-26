<?php
/**
 * قالب بطاقة جلسة Google Meet المعروضة للطلاب المسجلين.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-card use-ilyes-meet-card" style="border-right: 4px solid #ea4335;">
	<div class="use-ilyes-card-header">
		<span class="dashicons dashicons-video-alt3" style="font-size: 26px; width: 26px; height: 26px; color: #ea4335;"></span>
		<h3 class="use-ilyes-card-title"><?php esc_html_e('جلسة تفاعلية مباشرة عبر Google Meet', 'use-ilyes'); ?></h3>
	</div>

	<?php if (!empty($meet_time)) : ?>
		<div class="use-ilyes-card-meta">
			<div class="use-ilyes-meta-item">
				<strong><?php esc_html_e('📅 الموعد:', 'use-ilyes'); ?></strong>
				<span><?php echo esc_html(wp_date('Y-m-d H:i', strtotime($meet_time))); ?></span>
			</div>
			<?php if (!empty($meet_note)) : ?>
				<div class="use-ilyes-meta-item">
					<strong><?php esc_html_e('📝 ملاحظة:', 'use-ilyes'); ?></strong>
					<span><?php echo esc_html($meet_note); ?></span>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="use-ilyes-card-action" style="margin-top: 15px;">
		<?php if ($is_enrolled) : ?>
			<a href="<?php echo esc_url($meet_url); ?>" target="_blank" rel="noopener noreferrer" class="use-ilyes-join-btn" style="background-color: #ea4335;">
				<?php esc_html_e('🟢 الانضمام إلى Google Meet الآن', 'use-ilyes'); ?>
			</a>
		<?php else : ?>
			<div class="use-ilyes-notice info">
				<?php esc_html_e('🔒 رابط جلسة Google Meet متاح فقط للطلاب المسجلين في هذا المقرر.', 'use-ilyes'); ?>
			</div>
		<?php endif; ?>
	</div>
</div>
