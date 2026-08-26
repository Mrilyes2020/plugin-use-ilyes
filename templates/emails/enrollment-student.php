<?php
/**
 * قالب بريد تسجيل الطالب في دورة.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مرحباً <?php echo esc_html($data['student_name'] ?? ''); ?>،</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	تهانينا! لقد تم تسجيلك بنجاح في الدورة التدريبية:
</p>

<div style="background-color:#eff6ff;border-right:4px solid #3b82f6;padding:15px;border-radius:6px;margin:20px 0;">
	<h3 style="margin:0;color:#1e40af;font-size:16px;"><?php echo esc_html($data['course_title'] ?? ''); ?></h3>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يمكنك الآن البدء في مشاهدة الدروس وإكمال المهام مباشرة من خلال الرابط أدناه:
</p>

<div style="text-align:center;margin:30px 0;">
	<a href="<?php echo esc_url($data['course_url'] ?? '#'); ?>" style="background-color:#3b82f6;color:#ffffff;padding:12px 25px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block;">
		الانتقال إلى الدورة
	</a>
</div>

<p style="color:#6b7280;font-size:13px;margin-bottom:0;">
	نتمنى لك تجربة تعليمية ممتعة وموفقة!
</p>
