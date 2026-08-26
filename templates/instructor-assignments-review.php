<?php
/**
 * قالب تصحيح ومراجعة الواجبات للأستاذ والمدير.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$items = $submissions['items'] ?? [];

?>
<div class="tutor-dashboard-content-inner use-ilyes-instructor-eval-tab">
	<div class="tutor-dashboard-inline-links" style="margin-bottom: 20px;">
		<h3><?php esc_html_e('تصحيح ومراجعة واجبات الطلاب', 'use-ilyes'); ?></h3>
	</div>

	<?php if (isset($_GET['evaluated'])) : ?>
		<div class="notice notice-success" style="padding: 12px; background: #dcfce7; border: 1px solid #bbf7d0; border-radius: 6px; color: #166534; margin-bottom: 20px;">
			<?php esc_html_e('تم حفظ التقييم والدرجة بنجاح وإشعار الطالب.', 'use-ilyes'); ?>
		</div>
	<?php endif; ?>

	<?php if (empty($items)) : ?>
		<div class="tutor-empty-state" style="text-align: center; padding: 40px; background: #ffffff; border-radius: 8px; border: 1px solid #e2e8f0;">
			<p><?php esc_html_e('لا توجد تسليمات واجبات بحاجة للتصحيح حالياً.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div class="use-ilyes-submissions-list" style="display: flex; flex-direction: column; gap: 20px;">
			<?php foreach ($items as $sub) : 
				$student = get_userdata($sub['student_id']);
				$student_name = $student ? $student->display_name : __('طالب', 'use-ilyes');
				$assignment_title = get_the_title($sub['assignment_id']) ?: __('واجب', 'use-ilyes');
				$course_title = get_the_title($sub['course_id']) ?: __('دورة', 'use-ilyes');
			?>
				<div class="use-ilyes-sub-item" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
					<div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 12px;">
						<div>
							<h4 style="margin: 0; font-size: 1.15rem; color: #0f172a;">
								<?php echo esc_html($student_name); ?> - <small style="color: #64748b;"><?php echo esc_html($course_title . ' / ' . $assignment_title); ?></small>
							</h4>
							<span style="font-size: 0.85rem; color: #94a3b8;"><?php echo esc_html(wp_date('Y-m-d H:i', strtotime($sub['submitted_at']))); ?></span>
						</div>
						<div>
							<?php if ('evaluated' === $sub['status']) : ?>
								<span style="background: #dcfce7; color: #15803d; padding: 4px 12px; border-radius: 12px; font-weight: 600; font-size: 0.85rem;">
									<?php printf(esc_html__('تم التقييم: %s/%s', 'use-ilyes'), esc_html((string)$sub['grade']), esc_html((string)$sub['max_grade'])); ?>
								</span>
							<?php else : ?>
								<span style="background: #fef3c7; color: #b45309; padding: 4px 12px; border-radius: 12px; font-weight: 600; font-size: 0.85rem;">
									<?php esc_html_e('بحاجة لتصحيح', 'use-ilyes'); ?>
								</span>
							<?php endif; ?>
						</div>
					</div>

					<?php if (!empty($sub['content'])) : ?>
						<p style="background: #f8fafc; padding: 12px; border-radius: 6px; color: #334155; margin-bottom: 12px;">
							<strong><?php esc_html_e('إجابة الطالب:', 'use-ilyes'); ?></strong><br />
							<?php echo nl2br(esc_html($sub['content'])); ?>
						</p>
					<?php endif; ?>

					<?php if (!empty($sub['file_url'])) : ?>
						<p style="margin-bottom: 15px;">
							<strong><?php esc_html_e('الملف المرفق:', 'use-ilyes'); ?></strong>
							<a href="<?php echo esc_url($sub['file_url']); ?>" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">
								📥 <?php echo esc_html($sub['file_name'] ?: __('تحميل ملف الحل', 'use-ilyes')); ?>
							</a>
						</p>
					<?php endif; ?>

					<!-- نموذج تصحيح الأستاذ -->
					<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px;">
						<input type="hidden" name="action" value="use_ilyes_evaluate_assignment" />
						<input type="hidden" name="submission_id" value="<?php echo esc_attr($sub['id']); ?>" />
						<?php wp_nonce_field('use_ilyes_eval_action', 'eval_nonce'); ?>

						<div style="display: flex; gap: 15px; margin-bottom: 10px; align-items: center;">
							<div>
								<label><strong><?php esc_html_e('الدرجة الممنوحة:', 'use-ilyes'); ?></strong></label><br />
								<input type="number" name="grade" value="<?php echo esc_attr($sub['grade']); ?>" min="0" max="<?php echo esc_attr($sub['max_grade']); ?>" step="0.5" style="padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 4px; width: 100px;" required />
								<span> / <?php echo esc_html((string)$sub['max_grade']); ?></span>
							</div>

							<div>
								<label><strong><?php esc_html_e('الحالة:', 'use-ilyes'); ?></strong></label><br />
								<select name="status" style="padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 4px;">
									<option value="evaluated" <?php selected($sub['status'], 'evaluated'); ?>><?php esc_html_e('مقبول / تم التقييم', 'use-ilyes'); ?></option>
									<option value="resubmit_required" <?php selected($sub['status'], 'resubmit_required'); ?>><?php esc_html_e('إعادة التسليم مطلوبة', 'use-ilyes'); ?></option>
								</select>
							</div>
						</div>

						<div style="margin-bottom: 12px;">
							<label><strong><?php esc_html_e('ملاحظات وتغذية راجعة للطالب:', 'use-ilyes'); ?></strong></label>
							<textarea name="feedback" rows="2" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; margin-top: 4px;"><?php echo esc_textarea($sub['feedback']); ?></textarea>
						</div>

						<button type="submit" class="tutor-btn tutor-btn-primary tutor-btn-sm" style="padding: 6px 16px; background: #2563eb; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
							<?php esc_html_e('حفظ التقييم', 'use-ilyes'); ?>
						</button>
					</form>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
