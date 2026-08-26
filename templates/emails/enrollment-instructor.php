<?php
/**
 * قالب بريد إشعار المدرس بتسجيل طالب جديد.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مرحباً الأستاذ <?php echo esc_html($data['instructor_name'] ?? ''); ?>،</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	نود إعلامك بانضمام طالب جديد إلى دورتك:
</p>

<div style="background-color:#f3f4f6;border-right:4px solid #10b981;padding:15px;border-radius:6px;margin:20px 0;">
	<p style="margin:0 0 8px 0;color:#111827;font-size:15px;"><strong>اسم الطالب:</strong> <?php echo esc_html($data['student_name'] ?? ''); ?></p>
	<p style="margin:0;color:#374151;font-size:14px;"><strong>الدورة:</strong> <?php echo esc_html($data['course_title'] ?? ''); ?></p>
</div>

<div style="text-align:center;margin:30px 0;">
	<a href="<?php echo esc_url($data['course_url'] ?? '#'); ?>" style="background-color:#10b981;color:#ffffff;padding:12px 25px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block;">
		عرض تفاصيل الدورة والطلاب
	</a>
</div>
