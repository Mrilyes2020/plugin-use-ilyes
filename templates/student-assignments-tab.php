<?php
/**
 * قالب عرض تبويب واجبات الطالب في لوحة تحكم Tutor LMS.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="tutor-dashboard-content-inner use-ilyes-assignments-tab">
	<div class="tutor-dashboard-inline-links" style="margin-bottom: 20px;">
		<h3><?php esc_html_e('واجباتي المسلّمة', 'use-ilyes'); ?></h3>
	</div>

	<?php if (empty($submissions)) : ?>
		<div class="tutor-empty-state" style="text-align: center; padding: 40px; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0;">
			<span class="dashicons dashicons-clipboard" style="font-size: 48px; width: 48px; height: 48px; color: #94a3b8; margin-bottom: 12px;"></span>
			<h4><?php esc_html_e('لم تقم بتسليم أي واجبات بعد', 'use-ilyes'); ?></h4>
			<p class="description"><?php esc_html_e('عند تسليمك لواجبات الدروس في الدورات المسجل بها، ستظهر تفاصيل وحالة التصحيح هنا.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<table class="tutor-table" style="width: 100%; background: #fff; border-radius: 8px;">
			<thead>
				<tr>
					<th><?php esc_html_e('الواجب / الدرس', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الدورة', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('تاريخ التسليم', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الحالة', 'use-ilyes'); ?></th>
					<th><?php esc_html_e('الدرجة', 'use-ilyes'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($submissions as $sub) : 
					$assignment_title = get_the_title($sub['assignment_id']) ?: __('واجب عملي', 'use-ilyes');
					$course_title     = get_the_title($sub['course_id']) ?: __('دورة تدريبية', 'use-ilyes');
				?>
					<tr>
						<td><strong><?php echo esc_html($assignment_title); ?></strong></td>
						<td><?php echo esc_html($course_title); ?></td>
						<td><?php echo esc_html(wp_date('Y-m-d H:i', strtotime($sub['submitted_at']))); ?></td>
						<td>
							<?php if ('evaluated' === $sub['status']) : ?>
								<span style="color: #16a34a; font-weight: 600;"><?php esc_html_e('تم التصحيح ✅', 'use-ilyes'); ?></span>
							<?php else : ?>
								<span style="color: #d97706; font-weight: 600;"><?php esc_html_e('قيد المراجعة ⏳', 'use-ilyes'); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ('evaluated' === $sub['status']) : ?>
								<strong><?php printf(esc_html__('%s / %s', 'use-ilyes'), esc_html((string)$sub['grade']), esc_html((string)$sub['max_grade'])); ?></strong>
							<?php else : ?>
								<span class="description">—</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
