<?php
/**
 * قالب الشهادة القابلة للطباعة والتحميل مع دعم أنماط متعددة (Classic / Modern / Elegant).
 *
 * المتغيرات المتوقعة من CertificateService::handle_certificate_view_request():
 *
 * @var array<string, mixed>                                              $certificate   الإسقاط العام للشهادة.
 * @var string                                                            $active_style  النمط المعروض.
 * @var list<array{slug: string, label: string, url: string, active: bool}> $style_options روابط مبدّل الأنماط.
 *
 * @package UseIlyes\Templates
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Templates;

defined('ABSPATH') || exit;

// القيم تبقى خاماً هنا وتُهرَّب عند الإخراج فقط. التهريب المسبق كان يمرّ
// عبر printf(esc_html__(...)) فيُهرَّب مرتين، واسم فيه "&" يظهر "&amp;amp;".
$student_name = (string) ($certificate['student_name'] ?? '');
$course_title = (string) ($certificate['course_title'] ?? '');
$cert_number  = (string) ($certificate['certificate_number'] ?? '');
$site_name    = (string) get_bloginfo('name');

// issued_at محفوظ بتوقيت GMT — format_issued_date تحوّله لتوقيت الموقع
// بلا إزاحة مزدوجة، وتُعرّب اسم الشهر عبر wp_date.
$issued_date = \UseIlyes\Services\CertificateService::format_issued_date(
	(string) ($certificate['issued_at'] ?? ''),
	'd F Y'
);
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="robots" content="noindex, nofollow, noarchive">
	<title>
		<?php
		printf(
			/* translators: %s: Student name */
			esc_html__('شهادة إتمام - %s', 'use-ilyes'),
			esc_html($student_name)
		);
		?>
	</title>
	<?php // مستند مستقل بلا wp_head()، فلا يعمل فيه wp_enqueue_style. ?>
	<link rel="stylesheet" href="<?php echo esc_url(USE_ILYES_URL . 'assets/css/certificate.css?ver=' . USE_ILYES_VERSION); ?>">
</head>
<body class="use-ilyes-certificate-page">
	<div class="action-bar">
		<button class="btn btn-print" onclick="window.print();"><?php esc_html_e('🖨️ طباعة / حفظ كـ PDF', 'use-ilyes'); ?></button>

		<div class="style-selector">
			<?php foreach ($style_options as $style_option) : ?>
				<a
					href="<?php echo esc_url($style_option['url']); ?>"
					class="<?php echo $style_option['active'] ? 'active' : ''; ?>"
				><?php echo esc_html($style_option['label']); ?></a>
			<?php endforeach; ?>
		</div>

		<a href="<?php echo esc_url(home_url('/')); ?>" class="btn"><?php esc_html_e('العودة للموقع', 'use-ilyes'); ?></a>
	</div>

	<div class="certificate-container cert-style-<?php echo esc_attr($active_style); ?>">
		<div class="cert-inner-border">
			<div class="cert-header">
				<h1><?php esc_html_e('شهادة إتمام دورة', 'use-ilyes'); ?></h1>
				<p>
					<?php
					printf(
						/* translators: %s: Site name */
						esc_html__('صادرة عن منصة %s', 'use-ilyes'),
						esc_html($site_name)
					);
					?>
				</p>
			</div>

			<div class="cert-recipient">
				<p><?php esc_html_e('تشهد إدارة المنصة بأن الطالب / الطالبة:', 'use-ilyes'); ?></p>
				<h2><?php echo esc_html($student_name); ?></h2>
			</div>

			<div class="cert-body">
				<p>
					<?php esc_html_e('قد أتم بنجاح وبكفاءة متطلبات واختبارات الدورة التدريبية المعتمدة:', 'use-ilyes'); ?><br />
					<strong><?php echo esc_html($course_title); ?></strong>
				</p>
			</div>

			<div class="cert-footer">
				<div class="cert-signature">
					<div class="signature-line"></div>
					<p><?php esc_html_e('توقيع المدرب / المشرف', 'use-ilyes'); ?></p>
				</div>

				<div class="cert-badge">
					<?php
					printf(
						/* translators: %s: Certificate verification number */
						esc_html__('رقم التحقق: %s', 'use-ilyes'),
						esc_html($cert_number)
					);
					?>
				</div>

				<div class="cert-meta">
					<p><strong><?php esc_html_e('تاريخ الإصدار:', 'use-ilyes'); ?></strong> <?php echo esc_html($issued_date); ?></p>
					<p><strong><?php esc_html_e('الحالة:', 'use-ilyes'); ?></strong> <?php esc_html_e('معتمدة رسمياً', 'use-ilyes'); ?></p>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
