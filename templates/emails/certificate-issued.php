<?php
/**
 * قالب بريد إصدار شهادة جديدة للطالب.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">تهانينا الحارة يا <?php echo esc_html($data['student_name'] ?? ''); ?>! 🎓</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	تم إصدار شهادة إتمام رسمية وموثقة باسمك لإكمالك الدورة التدريبية:
</p>

<div style="background-color:#f0fdf4;border-right:4px solid #16a34a;padding:15px;border-radius:6px;margin:20px 0;">
	<h3 style="margin:0 0 8px 0;color:#15803d;font-size:16px;"><?php echo esc_html($data['course_title'] ?? ''); ?></h3>
	<p style="margin:0;color:#166534;font-size:13px;">الشهادة مسجلة وموثقة في النظام برقم مرجعي فريد.</p>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يمكنك الآن استعراض الشهادة، تحميلها وطباعتها مباشرة عبر حسابك على المنصة في تبويب "شهاداتي".
</p>
