<?php
/**
 * قالب صفحة اجتماعات المدرس في لوحة تحكم Tutor LMS.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$items = $meetings['items'] ?? [];

?>
<div class="tutor-dashboard-content-inner">
	<div class="tutor-dashboard-inline-links" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
		<h3><?php esc_html_e('اجتماعات Zoom الخاصة بي', 'use-ilyes'); ?></h3>
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=new')); ?>" target="_blank" class="tutor-btn tutor-btn-primary tutor-btn-sm">
			<?php esc_html_e('+ جدولة اجتماع جديد', 'use-ilyes'); ?>
		</a>
	</div>

	<?php if (empty($items)) : ?>
		<div class="tutor-empty-state" style="text-align: center; padding: 40px;">
			<p><?php esc_html_e('لم تقم بجدولة أي اجتماعات Zoom بعد.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<table class="tutor-table" style="width: 100%;">
			<thead>
				<tr>
					<th><?php esc_html_e('عنوان الجلسة', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الموعد', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('المدة', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الحالة', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الإجراءات', 'use-ilyes'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($items as $m) : ?>
					<tr>
						<td><strong><?php echo esc_html($m['title']); ?></strong></td>
						<td><?php echo esc_html(wp_date('Y-m-d H:i', strtotime($m['start_time']))); ?></td>
						<td><?php printf(esc_html__('%d دقيقة', 'use-ilyes'), absint($m['duration'])); ?></td>
						<td><span class="use-ilyes-meeting-status <?php echo esc_attr($m['status']); ?>"><?php echo esc_html($m['status']); ?></span></td>
						<td>
							<?php if (!empty($m['start_url'])) : ?>
								<a href="<?php echo esc_url($m['start_url']); ?>" target="_blank" class="tutor-btn tutor-btn-outline-primary tutor-btn-sm">
									<?php esc_html_e('بدء الاجتماع', 'use-ilyes'); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
