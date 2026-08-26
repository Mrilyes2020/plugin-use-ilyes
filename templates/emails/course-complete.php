<?php
/**
 * قالب بريد إكمال الدورة للطالب.
 *
 * @var array $data
 * @package UseIlyes\Templates\Emails
 */

defined('ABSPATH') || exit;
?>
<h2 style="color:#1f2937;margin-top:0;font-size:18px;">مبارك لك يا <?php echo esc_html($data['student_name'] ?? ''); ?>! 🎉</h2>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	يسعدنا جداً إعلامك بأنك أكملت جميع متطلبات الدورة بنجاح:
</p>

<div style="background-color:#ecfdf5;border-right:4px solid #059669;padding:15px;border-radius:6px;margin:20px 0;">
	<h3 style="margin:0;color:#065f46;font-size:16px;"><?php echo esc_html($data['course_title'] ?? ''); ?></h3>
</div>

<p style="color:#4b5563;font-size:14px;line-height:1.6;">
	نشكر لك التزامك واجتهادك ونتمنى لك دوام التقدم والنجاح في مسيرتك التعليمية. يمكنك مراجعة الدورة والحصول على شهادتك من حسابك.
</p>

<div style="text-align:center;margin:30px 0;">
	<a href="<?php echo esc_url($data['course_url'] ?? '#'); ?>" style="background-color:#059669;color:#ffffff;padding:12px 25px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block;">
		الذهاب إلى لوحة التحكم
	</a>
</div>
