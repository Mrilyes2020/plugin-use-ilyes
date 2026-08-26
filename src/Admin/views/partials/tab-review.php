<?php
/**
 * تبويب مركز المراجعة وتصحيح الواجبات بنمط (Inbox Zero).
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

global $wpdb;
$table = $wpdb->prefix . 'use_ilyes_assignment_submissions';

// جلب آخر التسليمات
$submissions = $wpdb->get_results(
	"SELECT * FROM {$table} ORDER BY id DESC LIMIT 30",
	ARRAY_A
);

$pending_count   = 0;
$overdue_count   = 0;
$completed_count = 0;

if (!empty($submissions)) {
	foreach ($submissions as $sub) {
		if ('submitted' === $sub['status']) {
			$pending_count++;
			$submitted_time = strtotime($sub['submitted_at']);
			if (time() - $submitted_time > (48 * 3600)) {
				$overdue_count++;
			}
		} elseif ('evaluated' === $sub['status']) {
			$completed_count++;
		}
	}
}
?>

<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#eff6ff; color:#2563eb;">
				<span class="dashicons dashicons-inbox"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('مركز المراجعة والتقييم (Inbox Zero)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('مساحة عمل مركزية للمدرسين والمدراء لمراجعة تسليمات الواجبات والتصحيح السريع.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action" style="display:flex; gap:8px;">
			<span class="ui-badge" style="background:<?php echo $pending_count > 0 ? '#fef3c7; color:#d97706;' : '#dcfce7; color:#16a34a;'; ?>">
				<?php printf(esc_html__('%d تسليم معلق', 'use-ilyes'), $pending_count); ?>
			</span>
			<?php if ($overdue_count > 0) : ?>
				<span class="ui-tag-urgent">
					<?php printf(esc_html__('%d متأخر (+48h)', 'use-ilyes'), $overdue_count); ?>
				</span>
			<?php endif; ?>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- Filter Tabs Bar -->
		<div class="ui-filter-tabs">
			<button type="button" class="ui-filter-pill is-active" data-filter="all">
				<?php esc_html_e('الكل', 'use-ilyes'); ?> (<?php echo count($submissions); ?>)
			</button>
			<button type="button" class="ui-filter-pill" data-filter="needs_action">
				<?php esc_html_e('يحتاج إجراءً', 'use-ilyes'); ?> (<?php echo $pending_count; ?>)
			</button>
			<button type="button" class="ui-filter-pill" data-filter="overdue">
				<?php esc_html_e('متأخر', 'use-ilyes'); ?> (<?php echo $overdue_count; ?>)
			</button>
			<button type="button" class="ui-filter-pill" data-filter="completed">
				<?php esc_html_e('مكتمل ومصحح', 'use-ilyes'); ?> (<?php echo $completed_count; ?>)
			</button>
		</div>

		<?php if (empty($submissions)) : ?>
			<!-- Empty State Inbox Zero -->
			<div class="ui-empty-state">
				<div class="ui-empty-icon" style="background:#dcfce7; color:#16a34a;">
					<span class="dashicons dashicons-yes-alt"></span>
				</div>
				<h3 class="ui-empty-title"><?php esc_html_e('رائع! لقد أنجزت جميع المراجعات (Inbox Zero)', 'use-ilyes'); ?></h3>
				<p class="ui-empty-text"><?php esc_html_e('لا توجد أي تسليمات أو واجبات معلقة بانتظار التقييم حالياً.', 'use-ilyes'); ?></p>
			</div>
		<?php else : ?>
			<!-- Review Items List -->
			<div style="display: grid; gap: 12px;" id="ui-review-list">
				<?php foreach ($submissions as $sub) : 
					$student = get_userdata((int) $sub['student_id']);
					$course  = get_post((int) $sub['course_id']);
					$is_submitted = 'submitted' === $sub['status'];
					$is_overdue   = $is_submitted && (time() - strtotime($sub['submitted_at']) > 48 * 3600);
					
					$filter_type = 'completed';
					if ($is_overdue) {
						$filter_type = 'overdue';
					} elseif ($is_submitted) {
						$filter_type = 'needs_action';
					}
				?>
					<div class="ui-review-item" data-status="<?php echo esc_attr($filter_type); ?>" style="display:flex; align-items:center; justify-content:space-between; padding:16px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">
						<div style="display:flex; align-items:center; gap:14px;">
							<div style="width:40px; height:40px; border-radius:50%; background:#e0e7ff; color:#4338ca; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:16px;">
								<?php echo esc_html(mb_substr($student ? $student->display_name : 'U', 0, 1)); ?>
							</div>
							<div>
								<div style="display:flex; align-items:center; gap:8px;">
									<strong style="font-size:14px; color:var(--ui-text-main);">
										<?php echo esc_html($student ? $student->display_name : __('طالب غير معروف', 'use-ilyes')); ?>
									</strong>
									<?php if ($is_overdue) : ?>
										<span class="ui-tag-urgent"><?php esc_html_e('متأخر > 48h', 'use-ilyes'); ?></span>
									<?php elseif ($is_submitted) : ?>
										<span class="ui-tag-new"><?php esc_html_e('جديد بانتظار التقييم', 'use-ilyes'); ?></span>
									<?php else : ?>
										<span class="ui-badge" style="background:#dcfce7; color:#16a34a; font-size:11px;">
											<?php printf(esc_html__('تم التقييم (%s/%s)', 'use-ilyes'), $sub['grade'], $sub['max_grade']); ?>
										</span>
									<?php endif; ?>
								</div>
								<div style="font-size:12px; color:var(--ui-text-secondary); margin-top:3px;">
									📚 <?php echo esc_html($course ? $course->post_title : __('دورة تدريبية', 'use-ilyes')); ?>
									• ⏰ <?php echo esc_html(human_time_diff(strtotime($sub['submitted_at']), time()) . ' ' . __('مضت', 'use-ilyes')); ?>
								</div>
							</div>
						</div>

						<div style="display:flex; align-items:center; gap:10px;">
							<?php if (!empty($sub['file_url'])) : ?>
								<a href="<?php echo esc_url($sub['file_url']); ?>" target="_blank" class="button button-small" style="display:inline-flex; align-items:center; gap:4px;">
									<span class="dashicons dashicons-paperclip"></span>
									<span><?php esc_html_e('تحميل الحل', 'use-ilyes'); ?></span>
								</a>
							<?php endif; ?>

							<button type="button" class="button button-primary button-small" data-ui-open-drawer="ui-drawer-grade-<?php echo esc_attr((string) $sub['id']); ?>" style="display:inline-flex; align-items:center; gap:4px;">
								<span class="dashicons dashicons-edit"></span>
								<span><?php echo $is_submitted ? esc_html__('تصحيح الواجب', 'use-ilyes') : esc_html__('تعديل الدرجة', 'use-ilyes'); ?></span>
							</button>
						</div>
					</div>

					<!-- Side Slide-over Drawer for Grading this submission -->
					<div id="ui-drawer-grade-<?php echo esc_attr((string) $sub['id']); ?>" class="ui-drawer">
						<div class="ui-drawer-backdrop"></div>
						<div class="ui-drawer-panel">
							<div class="ui-drawer-header">
								<h3><?php esc_html_e('تصحيح وتقييم الواجب', 'use-ilyes'); ?></h3>
								<button type="button" class="ui-modal-close" data-ui-close-drawer aria-label="<?php esc_attr_e('إغلاق', 'use-ilyes'); ?>">
									<span class="dashicons dashicons-no-alt"></span>
								</button>
							</div>

							<div class="ui-drawer-body">
								<div style="padding:14px; background:#f1f5f9; border-radius:8px; margin-bottom:20px;">
									<div><strong><?php esc_html_e('الطالب:', 'use-ilyes'); ?></strong> <?php echo esc_html($student ? $student->display_name : ''); ?></div>
									<div style="margin-top:4px;"><strong><?php esc_html_e('الدورة:', 'use-ilyes'); ?></strong> <?php echo esc_html($course ? $course->post_title : ''); ?></div>
									<div style="margin-top:4px;"><strong><?php esc_html_e('تاريخ التسليم:', 'use-ilyes'); ?></strong> <?php echo esc_html($sub['submitted_at']); ?></div>
								</div>

								<?php if (!empty($sub['content'])) : ?>
									<div style="margin-bottom:20px;">
										<label style="display:block; font-weight:600; margin-bottom:6px;"><?php esc_html_e('إجابة الطالب النصية:', 'use-ilyes'); ?></label>
										<div style="padding:12px; background:#fff; border:1px solid #cbd5e1; border-radius:6px; font-size:13px; line-height:1.6;">
											<?php echo nl2br(esc_html($sub['content'])); ?>
										</div>
									</div>
								<?php endif; ?>

								<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
									<?php wp_nonce_field('use_ilyes_eval_action', 'eval_nonce'); ?>
									<input type="hidden" name="action" value="use_ilyes_evaluate_assignment" />
									<input type="hidden" name="submission_id" value="<?php echo esc_attr((string) $sub['id']); ?>" />

									<div style="margin-bottom:16px;">
										<label style="display:block; font-weight:600; margin-bottom:6px;">
											<?php printf(esc_html__('الدرجة المستحقة (من %s):', 'use-ilyes'), esc_html((string) $sub['max_grade'])); ?>
										</label>
										<input type="number" step="0.5" min="0" max="<?php echo esc_attr((string) $sub['max_grade']); ?>" name="grade" value="<?php echo esc_attr((string) $sub['grade']); ?>" required class="regular-text" style="width:100%;" />
									</div>

									<div style="margin-bottom:16px;">
										<label style="display:block; font-weight:600; margin-bottom:6px;">
											<?php esc_html_e('ملاحظات وتوجيهات الأستاذ للطالب:', 'use-ilyes'); ?>
										</label>
										<textarea name="feedback" rows="5" class="large-text" style="width:100%;" placeholder="<?php esc_attr_e('اكتب تعليقك وتوجيهك للطالب هنا...', 'use-ilyes'); ?>"><?php echo esc_textarea($sub['feedback'] ?? ''); ?></textarea>
									</div>

									<div style="margin-bottom:20px;">
										<label style="display:block; font-weight:600; margin-bottom:6px;">
											<?php esc_html_e('حالة التقييم:', 'use-ilyes'); ?>
										</label>
										<select name="status" style="width:100%;">
											<option value="evaluated" <?php selected($sub['status'], 'evaluated'); ?>><?php esc_html_e('تم التقييم والاعتماد (Evaluated)', 'use-ilyes'); ?></option>
											<option value="needs_revision" <?php selected($sub['status'], 'needs_revision'); ?>><?php esc_html_e('إعادة التسليم مطلوبة (Needs Revision)', 'use-ilyes'); ?></option>
										</select>
									</div>

									<div class="ui-drawer-footer" style="padding:0; background:transparent; border:none; margin-top:24px;">
										<button type="button" class="ui-btn ui-btn-secondary" data-ui-close-drawer><?php esc_html_e('إلغاء', 'use-ilyes'); ?></button>
										<button type="submit" class="ui-btn ui-btn-primary">
											<span class="dashicons dashicons-saved"></span>
											<span class="ui-btn-text"><?php esc_html_e('اعتماد التقييم وإرسال إشعار للطالب', 'use-ilyes'); ?></span>
										</button>
									</div>
								</form>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
