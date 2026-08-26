<?php
/**
 * شاشة تأكيد سحب شهادة.
 *
 * يُستدعى من CertificateAdmin::render_revoke_confirm()، فيرث نطاقها:
 *
 * @var int                                              $id
 * @var array<string, mixed>                             $certificate
 * @var array{student_name: string, course_title: string} $details
 *
 * @package UseIlyes\Admin\Views
 * @since   1.5.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use UseIlyes\Admin\CertificateAdmin;
use UseIlyes\Services\CertificateService;

// issued_at محفوظ بتوقيت GMT — التحويل عبر الخدمة يمنع فرق اليوم.
$issued_date = CertificateService::format_issued_date((string) ($certificate['issued_at'] ?? ''), 'Y-m-d H:i');
?>
<div class="wrap use-ilyes-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e('سحب شهادة', 'use-ilyes'); ?></h1>

	<hr class="wp-header-end" />

	<div class="notice notice-warning inline">
		<p>
			<strong><?php esc_html_e('هذا الإجراء يُبطل اعتماد الشهادة.', 'use-ilyes'); ?></strong>
			<?php esc_html_e('سيظهر لمن يتحقق من رمزها أنها «سُحبت ولم تعد صالحة»، وستختفي من صفحة شهادات الطالب. لا يُحذف السجل، ويمكن إعادة التنشيط لاحقاً.', 'use-ilyes'); ?>
		</p>
	</div>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e('رقم الشهادة', 'use-ilyes'); ?></th>
				<td><code><?php echo esc_html((string) $certificate['certificate_number']); ?></code></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('الطالب', 'use-ilyes'); ?></th>
				<td><?php echo esc_html($details['student_name']); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('الدورة', 'use-ilyes'); ?></th>
				<td><?php echo esc_html($details['course_title']); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e('تاريخ الإصدار', 'use-ilyes'); ?></th>
				<td><?php echo esc_html($issued_date); ?></td>
			</tr>
		</tbody>
	</table>

	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
		<input type="hidden" name="action" value="use_ilyes_revoke_certificate" />
		<input type="hidden" name="certificate_id" value="<?php echo esc_attr((string) $id); ?>" />
		<?php wp_nonce_field('use_ilyes_revoke_certificate_' . $id); ?>

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="use-ilyes-revoke-reason"><?php esc_html_e('سبب السحب', 'use-ilyes'); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="use-ilyes-revoke-reason"
							name="revoke_reason"
							class="regular-text"
							maxlength="255"
							placeholder="<?php esc_attr_e('مثال: صدرت بالخطأ قبل استكمال المتطلبات', 'use-ilyes'); ?>"
						/>
						<p class="description">
							<?php esc_html_e('يُحفظ في سجل التدقيق ولا يُعرض للطالب أو في صفحة التحقق العامة.', 'use-ilyes'); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary">
				<?php esc_html_e('تأكيد السحب', 'use-ilyes'); ?>
			</button>
			<a href="<?php echo esc_url(CertificateAdmin::page_url()); ?>" class="button button-secondary">
				<?php esc_html_e('إلغاء', 'use-ilyes'); ?>
			</a>
		</p>
	</form>
</div>
