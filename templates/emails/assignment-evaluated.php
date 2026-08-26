<?php
/**
 * قالب بريد تقييم الواجب للطالب.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مرحباً <?php echo esc_html($data['student_name'] ?? ''); ?>،</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	تمت مراجعة وتقييم الواجب الذي قمت بتسليمه:
</p>

<div style="background-color:#fdf4ff;border-right:4px solid #c026d3;padding:15px;border-radius:6px;margin:20px 0;">
	<p style="margin:0 0 8px 0;color:#86198f;font-size:15px;"><strong>عنوان الواجب:</strong> <?php echo esc_html($data['assignment_title'] ?? ''); ?></p>
	<p style="margin:0;color:#701a75;font-size:16px;"><strong>الدرجة المستحقة:</strong> <span style="font-weight:bold;color:#c026d3;"><?php echo esc_html((string) ($data['grade'] ?? 0)); ?></span></p>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يمكنك الدخول إلى حسابك للاطلاع على ملاحظات الأستاذ وتفاصيل التقييم الكاملة.
</p>
