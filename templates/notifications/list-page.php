<?php
/**
 * قالب صفحة التنبيهات في لوحة تحكم Tutor LMS.
 *
 * @var array $notifications
 * @var int   $unread_count
 * @package UseIlyes\Templates\Notifications
 */

defined('ABSPATH') || exit;
?>
<div class="tutor-dashboard-content-inner use-ilyes-notifications-page" dir="rtl">
	<div class="tutor-mb-32 tutor-d-flex tutor-align-center tutor-justify-between">
		<div>
			<h3 class="tutor-dashboard-title" style="margin:0;"><?php esc_html_e('مركز التنبيهات', 'use-ilyes'); ?></h3>
			<p class="tutor-fs-7 tutor-color-muted" style="margin:5px 0 0 0;"><?php esc_html_e('سجل كافة الإشعارات والأنشطة المرتبطة بحسابك ودوراتك.', 'use-ilyes'); ?></p>
		</div>
		<?php if ($unread_count > 0) : ?>
			<button type="button" class="tutor-btn tutor-btn-outline-primary tutor-btn-sm" id="useIlyesPageMarkAllRead">
				<?php esc_html_e('تحديد الكل كمقروء', 'use-ilyes'); ?>
			</button>
		<?php endif; ?>
	</div>

	<?php if (!empty($notifications)) : ?>
		<div class="use-ilyes-notifications-full-list" id="useIlyesFullList">
			<?php foreach ($notifications as $item) : ?>
				<div class="use-ilyes-notif-card <?php echo empty($item['is_read']) ? 'is-unread' : ''; ?>" id="notif-card-<?php echo esc_attr((string) $item['id']); ?>" data-id="<?php echo esc_attr((string) $item['id']); ?>">
					<div class="use-ilyes-notif-icon-col">
						<span class="use-ilyes-notif-type-icon tutor-icon-notification"></span>
					</div>
					<div class="use-ilyes-notif-body">
						<div class="tutor-d-flex tutor-align-center tutor-justify-between tutor-mb-4">
							<h4 class="use-ilyes-notif-title"><?php echo esc_html($item['title']); ?></h4>
							<span class="use-ilyes-notif-date"><?php echo esc_html(human_time_diff(strtotime($item['created_at']), current_time('timestamp', true)) . ' ' . __('مضت', 'use-ilyes')); ?></span>
						</div>
						<p class="use-ilyes-notif-msg"><?php echo esc_html($item['message']); ?></p>
					</div>
					<div class="use-ilyes-notif-action-col">
						<?php if (empty($item['is_read'])) : ?>
							<button type="button" class="use-ilyes-btn-mark-read" data-id="<?php echo esc_attr((string) $item['id']); ?>" title="<?php esc_attr_e('تحديد كمقروء', 'use-ilyes'); ?>">
								<span class="tutor-icon-check"></span>
							</button>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="tutor-dashboard-empty-state tutor-text-center tutor-py-48">
			<div class="tutor-icon-notification tutor-fs-1 tutor-color-muted tutor-mb-16"></div>
			<h4 class="tutor-fs-6 tutor-color-secondary"><?php esc_html_e('لا توجد تنبيهات مسجلة', 'use-ilyes'); ?></h4>
			<p class="tutor-fs-7 tutor-color-muted"><?php esc_html_e('ستظهر هنا التنبيهات فور تسجيلك في دورات أو تسليم واجبات أو صدور شهادات.', 'use-ilyes'); ?></p>
		</div>
	<?php endif; ?>
</div>
