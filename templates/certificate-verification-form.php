<?php
/**
 * قالب نموذج التحقق من الشهادات (Verification Form).
 *
 * المتغيرات المتوقعة من CertificateService::render_verification_shortcode():
 *
 * @var string                    $state       valid | revoked | not_found | throttled
 * @var array<string, mixed>|null $certificate الإسقاط العام للشهادة (للحالتين valid و revoked).
 * @var array<string, mixed>|null $result      متوافق رجعياً: غير فارغ للشهادة الصحيحة فقط.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use UseIlyes\Services\CertificateService;

$submitted_code = sanitize_text_field(wp_unslash((string) ($_GET['cert_code'] ?? '')));
$has_submission = isset($_GET['cert_code']);
?>
<div class="use-ilyes-verification-wrap">
	<span class="dashicons dashicons-shield-alt use-ilyes-verify-icon"></span>
	<h2><?php esc_html_e('التحقق من صحة الشهادة التدريبية', 'use-ilyes'); ?></h2>
	<p class="description">
		<?php esc_html_e('أدخل رمز الشهادة الفريد (المطبوع أسفل الشهادة) للتحقق من مصداقيتها وبيانات حاملها.', 'use-ilyes'); ?>
	</p>

	<form method="get" action="" class="use-ilyes-verify-form">
		<input
			type="text"
			name="cert_code"
			value="<?php echo esc_attr($submitted_code); ?>"
			placeholder="<?php esc_attr_e('مثال: CERT-202608-7K9MQ2WXYZ34', 'use-ilyes'); ?>"
			required
		/>
		<button type="submit" class="button button-primary">
			<?php esc_html_e('تحقق الآن', 'use-ilyes'); ?>
		</button>
	</form>

	<?php if ($has_submission) : ?>

		<?php if (CertificateService::STATE_VALID === $state && null !== $certificate) : ?>

			<div class="use-ilyes-result-success">
				<div class="use-ilyes-result-title">
					<span class="dashicons dashicons-yes-alt"></span>
					<?php esc_html_e('الشهادة معتمدة وصحيحة رسمياً ✅', 'use-ilyes'); ?>
				</div>
				<p><strong><?php esc_html_e('اسم الطالب:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['student_name']); ?></p>
				<p><strong><?php esc_html_e('الدورة التدريبية:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['course_title']); ?></p>
				<p><strong><?php esc_html_e('تاريخ الإصدار:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['issued_date']); ?></p>
				<p><strong><?php esc_html_e('رقم الشهادة:', 'use-ilyes'); ?></strong> <code><?php echo esc_html((string) $certificate['certificate_number']); ?></code></p>

				<a href="<?php echo esc_url((string) $certificate['view_url']); ?>" target="_blank" rel="noopener" class="use-ilyes-view-link">
					<?php esc_html_e('عرض نسخة الشهادة الأصلية', 'use-ilyes'); ?>
				</a>
			</div>

		<?php elseif (CertificateService::STATE_REVOKED === $state && null !== $certificate) : ?>

			<?php // «سُحبت» و«غير موجودة» رسالتان مختلفتان تماماً في نظام موثوقية. ?>
			<div class="use-ilyes-result-revoked">
				<div class="use-ilyes-result-title">
					<span class="dashicons dashicons-warning"></span>
					<?php esc_html_e('هذا الرمز يخص شهادة تم سحبها ⚠️', 'use-ilyes'); ?>
				</div>
				<p><?php esc_html_e('الشهادة صدرت فعلاً من هذه المنصة، لكن اعتمادها أُلغي ولم تعد صالحة للاستخدام.', 'use-ilyes'); ?></p>
				<p><strong><?php esc_html_e('الدورة التدريبية:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['course_title']); ?></p>
				<p><strong><?php esc_html_e('تاريخ الإصدار:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['issued_date']); ?></p>

				<?php if (!empty($certificate['revoked_date'])) : ?>
					<p><strong><?php esc_html_e('تاريخ السحب:', 'use-ilyes'); ?></strong> <?php echo esc_html((string) $certificate['revoked_date']); ?></p>
				<?php endif; ?>
			</div>

		<?php elseif (CertificateService::STATE_THROTTLED === $state) : ?>

			<div class="use-ilyes-result-error">
				<span class="dashicons dashicons-clock"></span>
				<p><?php esc_html_e('⏳ عدد محاولات كبير في وقت قصير. يرجى الانتظار قليلاً ثم إعادة المحاولة.', 'use-ilyes'); ?></p>
			</div>

		<?php else : ?>

			<div class="use-ilyes-result-error">
				<span class="dashicons dashicons-dismiss"></span>
				<p><?php esc_html_e('❌ لم يتم العثور على شهادة مطابقة لهذا الرمز. يرجى التأكد من كتابة الرمز بالشكل الصحيح.', 'use-ilyes'); ?></p>
			</div>

		<?php endif; ?>

	<?php endif; ?>
</div>
