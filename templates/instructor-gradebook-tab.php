<?php
/**
 * قالب عرض سجل الدرجات والتقارير في لوحة تحكم الأستاذ.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$export_url = wp_nonce_url(admin_url('admin-post.php?action=use_ilyes_export_gradebook'), 'use_ilyes_export_gradebook_action', 'export_nonce');

?>
<div class="tutor-dashboard-content-inner use-ilyes-gradebook-tab">
	<div class="tutor-dashboard-inline-links" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
		<h3 style="margin: 0;"><?php esc_html_e('سجل الدرجات ومتابعة الطلاب (Gradebook & Reports)', 'use-ilyes'); ?></h3>
		<a href="<?php echo esc_url($export_url); ?>" class="tutor-btn tutor-btn-outline-primary tutor-btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; text-decoration: none;">
			<span class="dashicons dashicons-download" style="font-size: 16px; width: 16px; height: 16px;"></span>
			<?php esc_html_e('تصدير التقرير كـ CSV', 'use-ilyes'); ?>
		</a>
	</div>

	<?php if (empty($records)) : ?>
		<div class="tutor-empty-state" style="text-align: center; padding: 40px; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0;">
			<span class="dashicons dashicons-chart-bar" style="font-size: 48px; width: 48px; height: 48px; color: #94a3b8; margin-bottom: 12px;"></span>
			<h4><?php esc_html_e('لا توجد بيانات طلاب مسجلين بعد', 'use-ilyes'); ?></h4>
			<p class="description"><?php esc_html_e('عند تسجيل الطلاب في دوراتك وإنجازهم للمحتوى والاختبارات، ستظهر إحصائياتهم وسجل درجاتهم هنا.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow-x: auto;">
			<table class="tutor-table" style="width: 100%; border-collapse: collapse;">
				<thead>
					<tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
						<th style="padding: 12px 15px; text-align: right;"><?php esc_html_e('اسم الطالب', 'use-ilyes'); ?></th>
						<th style="padding: 12px 15px; text-align: right;"><?php esc_html_e('الدورة التدريبية', 'use-ilyes'); ?></th>
						<th style="padding: 12px 15px; text-align: right;"><?php esc_html_e('تاريخ التسجيل', 'use-ilyes'); ?></th>
						<th style="padding: 12px 15px; text-align: center;"><?php esc_html_e('نسبة الإكمال', 'use-ilyes'); ?></th>
						<th style="padding: 12px 15px; text-align: center;"><?php esc_html_e('متوسط الواجبات', 'use-ilyes'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($records as $r) : ?>
						<tr style="border-bottom: 1px solid #f1f5f9;">
							<td style="padding: 12px 15px;">
								<strong><?php echo esc_html($r['student_name']); ?></strong><br />
								<small style="color: #64748b;"><?php echo esc_html($r['student_email']); ?></small>
							</td>
							<td style="padding: 12px 15px;"><?php echo esc_html($r['course_title']); ?></td>
							<td style="padding: 12px 15px;"><?php echo esc_html(wp_date('Y-m-d', strtotime($r['enrolled_at']))); ?></td>
							<td style="padding: 12px 15px; text-align: center;">
								<div style="display: flex; align-items: center; justify-content: center; gap: 8px;">
									<div style="width: 80px; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
										<div style="width: <?php echo esc_attr((string)$r['progress']); ?>%; height: 100%; background: #22c55e;"></div>
									</div>
									<span style="font-weight: 600; font-size: 0.85rem;"><?php echo esc_html((string)$r['progress']); ?>%</span>
								</div>
							</td>
							<td style="padding: 12px 15px; text-align: center;">
								<?php if (null !== $r['avg_assignment']) : ?>
									<span style="background: #f0fdf4; color: #16a34a; padding: 4px 10px; border-radius: 12px; font-weight: 700; font-size: 0.9rem;">
										<?php echo esc_html((string)$r['avg_assignment']); ?> / 100
									</span>
								<?php else : ?>
									<span class="description">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
