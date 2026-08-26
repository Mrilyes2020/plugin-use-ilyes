<?php
/**
 * قالب بريد نتائج الاختبار للطالب.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
$passed = !empty($data['passed']);
$badge_color = $passed ? '#059669' : '#dc2626';
$bg_color    = $passed ? '#ecfdf5' : '#fef2f2';
$border_color= $passed ? '#10b981' : '#ef4444';
$status_text = $passed ? 'ناجح' : 'لم تجتز الاختبار';
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مرحباً <?php echo esc_html($data['student_name'] ?? ''); ?>،</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	لقد أنهيت محاولة الاختبار: <strong><?php echo esc_html($data['quiz_title'] ?? ''); ?></strong>
</p>

<div style="background-color:<?php echo esc_attr($bg_color); ?>;border-right:4px solid <?php echo esc_attr($border_color); ?>;padding:15px;border-radius:6px;margin:20px 0;">
	<p style="margin:0 0 8px 0;color:#111827;font-size:15px;">
		<strong>الحالة:</strong> 
		<span style="color:<?php echo esc_attr($badge_color); ?>;font-weight:bold;">
			<?php echo esc_html($status_text); ?>
		</span>
	</p>
	<p style="margin:0 0 8px 0;color:#374151;font-size:14px;">
		<strong>النسبة المئوية:</strong> <?php echo esc_html((string) ($data['score'] ?? 0)); ?>%
	</p>
	<p style="margin:0;color:#4b5563;font-size:13px;">
		<strong>الدرجات:</strong> <?php echo esc_html((string) ($data['earned_marks'] ?? 0)); ?> / <?php echo esc_html((string) ($data['total_marks'] ?? 0)); ?>
	</p>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يمكنك مراجعة تفاصيل المحاولة وإجاباتك داخل صفحة الدورة في حسابك.
</p>
