<?php
/**
 * قالب بطاقة الاجتماع المعروضة للطالب أو في الواجهة الأمامية.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-card">
	<div class="use-ilyes-card-header">
		<span class="dashicons dashicons-video-alt2 use-ilyes-card-icon"></span>
		<h3 class="use-ilyes-card-title"><?php echo esc_html($meeting['title']); ?></h3>
	</div>

	<?php if (!empty($meeting['description'])) : ?>
		<div class="use-ilyes-card-desc">
			<?php echo wp_kses_post(wpautop($meeting['description'])); ?>
		</div>
	<?php endif; ?>

	<div class="use-ilyes-card-meta">
		<div class="use-ilyes-meta-item">
			<strong><?php esc_html_e('📅 الموعد:', 'use-ilyes'); ?></strong>
			<span class="use-ilyes-local-time" data-utc="<?php echo esc_attr(gmdate('c', strtotime($meeting['start_time']))); ?>">
				<?php echo esc_html(wp_date('Y-m-d H:i', strtotime($meeting['start_time']))); ?>
			</span>
		</div>
		<div class="use-ilyes-meta-item">
			<strong><?php esc_html_e('⏱️ المدة:', 'use-ilyes'); ?></strong>
			<span><?php printf(esc_html__('%d دقيقة', 'use-ilyes'), absint($meeting['duration'])); ?></span>
		</div>
		<?php if (!empty($meeting['plain_password']) && $is_enrolled) : ?>
			<div class="use-ilyes-meta-item">
				<strong><?php esc_html_e('🔑 كلمة المرور:', 'use-ilyes'); ?></strong>
				<code><?php echo esc_html($meeting['plain_password']); ?></code>
			</div>
		<?php endif; ?>
	</div>

	<div class="use-ilyes-card-action">
		<?php if (!$is_enrolled) : ?>
			<div class="use-ilyes-notice info">
				<?php esc_html_e('🔒 هذا الاجتماع متاح فقط للطلاب المسجلين في هذا المقرر.', 'use-ilyes'); ?>
			</div>
		<?php elseif (!empty($meeting['can_join_now']) && !empty($meeting['join_url'])) : ?>
			<a href="<?php echo esc_url($meeting['join_url']); ?>" target="_blank" rel="noopener noreferrer" class="use-ilyes-join-btn">
				<?php esc_html_e('🚀 الانضمام إلى الاجتماع المباشر الآن', 'use-ilyes'); ?>
			</a>
		<?php else : ?>
			<div class="use-ilyes-notice warning">
				<?php esc_html_e('⏳ يفتح زر الانضمام قبل موعد بدء الاجتماع بـ 15 دقيقة.', 'use-ilyes'); ?>
			</div>
		<?php endif; ?>

		<?php if (!empty($meeting['start_url'])) : ?>
			<div style="margin-top: 10px;">
				<a href="<?php echo esc_url($meeting['start_url']); ?>" target="_blank" class="use-ilyes-host-btn">
					<?php esc_html_e('👑 بدء الجلسة بصفتك المدرس (Host)', 'use-ilyes'); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</div>
