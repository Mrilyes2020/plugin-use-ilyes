<?php
/**
 * قالب عرض تبويب شهادات الطالب في لوحة تحكم Tutor LMS.
 *
 * @var list<array<string, mixed>> $certificates صفوف الشهادات (نشطة ومسحوبة).
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use UseIlyes\Repositories\CertificateRepository;
use UseIlyes\Services\CertificateService;

?>
<div class="tutor-dashboard-content-inner use-ilyes-certificates-tab">
	<div class="tutor-dashboard-inline-links">
		<h3><?php esc_html_e('شهاداتي المعتمدة', 'use-ilyes'); ?></h3>
	</div>

	<?php if (empty($certificates)) : ?>
		<div class="tutor-empty-state">
			<span class="dashicons dashicons-awards"></span>
			<h4><?php esc_html_e('لا توجد شهادات صادرة بعد', 'use-ilyes'); ?></h4>
			<p class="description"><?php esc_html_e('عند إكمالك لجميع دروس واختبارات أي دورة تدريبية بنجاح، ستظهر شهادتك المعتمدة هنا تلقائياً.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div class="use-ilyes-certificates-grid">
			<?php
			foreach ($certificates as $cert) :
				$course_title = (string) ($cert['meta_data']['course_title'] ?? get_the_title((int) $cert['course_id']));
				$view_url     = CertificateService::get_certificate_view_url((string) $cert['certificate_number']);
				$is_revoked   = CertificateRepository::STATUS_ACTIVE !== ($cert['status'] ?? '');

				// issued_at محفوظ بتوقيت GMT — التحويل عبر الخدمة يمنع فرق اليوم.
				$issued_date = CertificateService::format_issued_date((string) ($cert['issued_at'] ?? ''));
				?>
				<div class="use-ilyes-cert-card<?php echo $is_revoked ? ' is-revoked' : ''; ?>">
					<div class="use-ilyes-cert-card-head">
						<span class="dashicons dashicons-awards"></span>
						<h4><?php echo esc_html($course_title); ?></h4>
					</div>

					<p class="use-ilyes-cert-meta">
						<strong><?php esc_html_e('تاريخ الإصدار:', 'use-ilyes'); ?></strong>
						<?php echo esc_html($issued_date); ?>
					</p>

					<p class="use-ilyes-cert-meta">
						<strong><?php esc_html_e('رمز التحقق:', 'use-ilyes'); ?></strong>
						<code><?php echo esc_html((string) $cert['certificate_number']); ?></code>
					</p>

					<?php if ($is_revoked) : ?>
						<p class="use-ilyes-cert-meta">
							<span class="use-ilyes-cert-revoked-badge"><?php esc_html_e('سُحبت — لم تعد صالحة', 'use-ilyes'); ?></span>
						</p>
					<?php else : ?>
						<div class="use-ilyes-cert-actions">
							<a href="<?php echo esc_url($view_url); ?>" target="_blank" rel="noopener" class="tutor-btn tutor-btn-primary tutor-btn-sm">
								<?php esc_html_e('📄 استعراض وطباعة الشهادة', 'use-ilyes'); ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
