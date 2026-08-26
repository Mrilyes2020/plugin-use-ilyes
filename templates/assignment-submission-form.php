<?php
/**
 * قالب صندوق تسليم الواجب في صفحة الدرس / الواجب.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$max_grade = (float) get_post_meta($post_id, '_max_grade', true) ?: 100.00;

?>
<div class="use-ilyes-assignment-box" style="margin-top: 30px; padding: 25px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
	<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
		<span class="dashicons dashicons-clipboard" style="font-size: 26px; width: 26px; height: 26px; color: #2563eb;"></span>
		<h3 style="margin: 0; font-size: 1.25rem; color: #0f172a;"><?php esc_html_e('واجب الدرس العملي', 'use-ilyes'); ?></h3>
		<span style="margin-right: auto; background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 12px; font-size: 0.85rem; font-weight: 600;">
			<?php printf(esc_html__('الدرجة العظمى: %d', 'use-ilyes'), (int) $max_grade); ?>
		</span>
	</div>

	<?php if (!$is_enrolled) : ?>
		<div class="use-ilyes-notice info">
			<p><?php esc_html_e('🔒 هذا الواجب متاح للطلاب المسجلين فقط في هذه الدورة.', 'use-ilyes'); ?></p>
		</div>
	<?php elseif ($submission) : ?>
		<div class="use-ilyes-submission-status" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px;">
			<h4 style="margin-top: 0; color: #0f172a;"><?php esc_html_e('حالة تسليم الواجب:', 'use-ilyes'); ?></h4>
			
			<p>
				<strong><?php esc_html_e('الحالة:', 'use-ilyes'); ?></strong>
				<?php if ('evaluated' === $submission['status']) : ?>
					<span style="color: #16a34a; font-weight: 700;"><?php esc_html_e('تم التقييم والتصحيح ✅', 'use-ilyes'); ?></span>
				<?php else : ?>
					<span style="color: #d97706; font-weight: 700;"><?php esc_html_e('قيد المراجعة والتدقيق ⏳', 'use-ilyes'); ?></span>
				<?php endif; ?>
			</p>

			<p><strong><?php esc_html_e('تاريخ التسليم:', 'use-ilyes'); ?></strong> <?php echo esc_html(wp_date('Y-m-d H:i', strtotime($submission['submitted_at']))); ?></p>

			<?php if (!empty($submission['file_url'])) : ?>
				<p>
					<strong><?php esc_html_e('الملف المسلّم:', 'use-ilyes'); ?></strong>
					<a href="<?php echo esc_url($submission['file_url']); ?>" target="_blank" style="color: #2563eb; text-decoration: underline;">
						<?php echo esc_html($submission['file_name'] ?: __('تحميل الملف', 'use-ilyes')); ?>
					</a>
				</p>
			<?php endif; ?>

			<?php if (!empty($submission['content'])) : ?>
				<div style="margin-top: 10px; padding: 10px; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px;">
					<strong><?php esc_html_e('إجابتك / ملاحظاتك:', 'use-ilyes'); ?></strong>
					<p style="margin-top: 5px; color: #475569;"><?php echo nl2br(esc_html($submission['content'])); ?></p>
				</div>
			<?php endif; ?>

			<?php if ('evaluated' === $submission['status']) : ?>
				<div style="margin-top: 15px; padding: 15px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px;">
					<h4 style="margin-top: 0; color: #166534;"><?php esc_html_e('نتيجة التقييم وملاحظات الأستاذ:', 'use-ilyes'); ?></h4>
					<p style="font-size: 1.1rem; font-weight: 700; color: #15803d;">
						<?php printf(esc_html__('الدرجة: %s من %s', 'use-ilyes'), esc_html((string)$submission['grade']), esc_html((string)$submission['max_grade'])); ?>
					</p>
					<?php if (!empty($submission['feedback'])) : ?>
						<p style="margin-top: 8px; color: #166534;"><?php echo nl2br(esc_html($submission['feedback'])); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" style="margin-top: 15px;">
			<input type="hidden" name="action" value="use_ilyes_submit_assignment" />
			<input type="hidden" name="assignment_id" value="<?php echo esc_attr($post_id); ?>" />
			<input type="hidden" name="course_id" value="<?php echo esc_attr($course_id); ?>" />
			<?php wp_nonce_field('use_ilyes_submit_assignment_action', 'assignment_nonce'); ?>

			<p>
				<label for="submission_content"><strong><?php esc_html_e('اكتب نص الإجابة أو ملخص الحل:', 'use-ilyes'); ?></strong></label>
				<textarea id="submission_content" name="submission_content" rows="4" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; margin-top: 5px;"></textarea>
			</p>

			<p style="margin-top: 15px;">
				<label for="assignment_file"><strong><?php esc_html_e('أرفق ملف الحل (PDF, ZIP, Word, صور):', 'use-ilyes'); ?></strong></label><br />
				<input type="file" id="assignment_file" name="assignment_file" style="margin-top: 6px;" />
			</p>

			<p style="margin-top: 20px;">
				<button type="submit" class="tutor-btn tutor-btn-primary" style="padding: 10px 24px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-weight: 600; cursor: pointer;">
					<?php esc_html_e('تسليم الواجب الآن 📤', 'use-ilyes'); ?>
				</button>
			</p>
		</form>
	<?php endif; ?>
</div>
