<?php
/**
 * تبويب إعدادات وتخصيص إشعارات البريد الإلكتروني.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

/** @var \UseIlyes\Admin\Settings $this */
$email_settings = (array) get_option('use_ilyes_email_settings', []);
$enabled        = !empty($email_settings['enabled']);
$from_name      = (string) ($email_settings['from_name'] ?? get_bloginfo('name'));
$from_email     = (string) ($email_settings['from_email'] ?? get_bloginfo('admin_email'));
$footer_note    = (string) ($email_settings['footer_note'] ?? '');
?>

<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge">
				<span class="dashicons dashicons-email-alt2"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إشعارات البريد الإلكتروني التلقائية', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('إرسال تنبيهات ورسائل بريد إلكتروني تلقائية للطلاب والأساتذة عند مختلف أحداث التعلم.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_email_settings[enabled]" value="1" <?php checked($enabled, true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- مرسل البريد -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('بيانات المرسل', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('الاسم والبريد الذي يظهر في رسائل التنبيه', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: flex; gap: 15px; flex-wrap: wrap;">
				<div style="flex: 1; min-width: 200px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('اسم المرسل', 'use-ilyes'); ?></label>
					<input type="text" name="use_ilyes_email_settings[from_name]" value="<?php echo esc_attr($from_name); ?>" placeholder="<?php echo esc_attr(get_bloginfo('name')); ?>" class="regular-text" />
				</div>
				<div style="flex: 1; min-width: 200px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('بريد المرسل', 'use-ilyes'); ?></label>
					<input type="email" name="use_ilyes_email_settings[from_email]" value="<?php echo esc_attr($from_email); ?>" placeholder="<?php echo esc_attr(get_bloginfo('admin_email')); ?>" class="regular-text" />
				</div>
			</div>
		</div>

		<!-- أحداث الإشعارات -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('أحداث التنبيهات', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('اختر الأحداث التي ترغب بإرسال بريد تلقائي لها', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: grid; gap: 12px;">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[enrollment_student]" value="1" <?php checked(!empty($email_settings['enrollment_student']), true); ?> />
					<span><?php esc_html_e('إشعار الطالب عند التسجيل في دورة تدريبية', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[enrollment_instructor]" value="1" <?php checked(!empty($email_settings['enrollment_instructor']), true); ?> />
					<span><?php esc_html_e('إشعار المدرس بانضمام طالب جديد إلى دورتّه', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[course_complete]" value="1" <?php checked(!empty($email_settings['course_complete']), true); ?> />
					<span><?php esc_html_e('إشعار الطالب عند إكمال الدورة بنجاح', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[assignment_submitted]" value="1" <?php checked(!empty($email_settings['assignment_submitted']), true); ?> />
					<span><?php esc_html_e('إشعار المدرس عند تسليم حل واجب من طالب', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[assignment_evaluated]" value="1" <?php checked(!empty($email_settings['assignment_evaluated']), true); ?> />
					<span><?php esc_html_e('إشعار الطالب فور قيام المدرس بتقييم الواجب', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[certificate_issued]" value="1" <?php checked(!empty($email_settings['certificate_issued']), true); ?> />
					<span><?php esc_html_e('إشعار الطالب بصدور شهادة إتمام الدورة', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_email_settings[quiz_completed]" value="1" <?php checked(!empty($email_settings['quiz_completed']), true); ?> />
					<span><?php esc_html_e('إشعار الطالب بنتائج الاختبار والدرجات المحققة', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- تخصيص تذييل البريد -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تذييل البريد المخصص', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('ملاحظة أو روابط إضافية تظهر أسفل كافة الرسائل', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<textarea name="use_ilyes_email_settings[footer_note]" rows="3" style="width:100%; border-radius:6px; border:1px solid #d1d5db; padding:8px;" placeholder="<?php esc_attr_e('مثال: لأي استفسارات، تواصل معنا عبر الدعم الفني...', 'use-ilyes'); ?>"><?php echo esc_textarea($footer_note); ?></textarea>
			</div>
		</div>
	</div>
</div>
