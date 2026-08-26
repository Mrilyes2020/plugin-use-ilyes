<?php
/**
 * قالب أيقونة الجرس والقائمة المنسدلة للتنبيهات.
 *
 * @var int   $unread_count
 * @var array $recent
 * @package UseIlyes\Templates\Notifications
 */

defined('ABSPATH') || exit;
?>
<div class="use-ilyes-bell-wrapper" id="useIlyesBellWrapper">
	<button type="button" class="use-ilyes-bell-btn" id="useIlyesBellBtn" aria-label="<?php esc_attr_e('التنبيهات', 'use-ilyes'); ?>">
		<span class="tutor-icon-notification"></span>
		<span class="use-ilyes-bell-badge <?php echo $unread_count > 0 ? 'has-unread' : ''; ?>" id="useIlyesBellBadge">
			<?php echo esc_html((string) $unread_count); ?>
		</span>
	</button>

	<div class="use-ilyes-bell-dropdown" id="useIlyesBellDropdown">
		<div class="use-ilyes-bell-header">
			<h4><?php esc_html_e('التنبيهات الأخيرة', 'use-ilyes'); ?></h4>
			<?php if ($unread_count > 0) : ?>
				<button type="button" class="use-ilyes-mark-all-read-btn" id="useIlyesMarkAllRead">
					<?php esc_html_e('تحديد الكل كمقروء', 'use-ilyes'); ?>
				</button>
			<?php endif; ?>
		</div>

		<div class="use-ilyes-bell-list" id="useIlyesBellList">
			<?php if (!empty($recent)) : ?>
				<?php foreach ($recent as $item) : ?>
					<div class="use-ilyes-bell-item <?php echo empty($item['is_read']) ? 'is-unread' : ''; ?>" data-id="<?php echo esc_attr((string) $item['id']); ?>">
						<div class="use-ilyes-bell-item-content">
							<p class="use-ilyes-bell-item-title"><?php echo esc_html($item['title']); ?></p>
							<p class="use-ilyes-bell-item-desc"><?php echo esc_html($item['message']); ?></p>
							<span class="use-ilyes-bell-item-time">
								<?php echo esc_html(human_time_diff(strtotime($item['created_at']), current_time('timestamp', true)) . ' ' . __('مضت', 'use-ilyes')); ?>
							</span>
						</div>
						<?php if (empty($item['is_read'])) : ?>
							<button type="button" class="use-ilyes-mark-read-dot" title="<?php esc_attr_e('تحديد كمقروء', 'use-ilyes'); ?>" data-id="<?php echo esc_attr((string) $item['id']); ?>"></button>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="use-ilyes-bell-empty">
					<p><?php esc_html_e('لا توجد تنبيهات حالياً.', 'use-ilyes'); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<div class="use-ilyes-bell-footer">
			<a href="<?php echo esc_url(function_exists('tutor_utils') ? tutor_utils()->tutor_dashboard_url('use_ilyes_notifications') : '#'); ?>">
				<?php esc_html_e('عرض كافة التنبيهات &larr;', 'use-ilyes'); ?>
			</a>
		</div>
	</div>
</div>
