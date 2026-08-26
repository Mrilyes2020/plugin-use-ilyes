<?php
/**
 * قالب بريد تسليم واجب جديد للمدرس.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مرحباً الأستاذ <?php echo esc_html($data['instructor_name'] ?? ''); ?>،</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	قام أحد الطلاب بتسليم حل الواجب وبانتظار المراجعة والتقييم:
</p>

<div style="background-color:#fef3c7;border-right:4px solid #f59e0b;padding:15px;border-radius:6px;margin:20px 0;">
	<p style="margin:0 0 8px 0;color:#92400e;font-size:15px;"><strong>اسم الطالب:</strong> <?php echo esc_html($data['student_name'] ?? ''); ?></p>
	<p style="margin:0 0 8px 0;color:#78350f;font-size:14px;"><strong>عنوان الواجب:</strong> <?php echo esc_html($data['assignment_title'] ?? ''); ?></p>
	<?php if (!empty($data['course_title'])) : ?>
		<p style="margin:0;color:#78350f;font-size:14px;"><strong>الدورة:</strong> <?php echo esc_html($data['course_title']); ?></p>
	<?php endif; ?>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يمكنك تقييم الواجب وإضافة الملاحظات للطالب من خلال لوحة التحكم الخاصة بك.
</p>
