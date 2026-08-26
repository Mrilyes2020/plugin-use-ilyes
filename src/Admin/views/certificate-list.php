<?php
/**
 * قالب جدول الشهادات في لوحة التحكم.
 *
 * يُستدعى من CertificateAdmin::render_list()، فيرث نطاقها:
 *
 * @var array{items: list<array<string, mixed>>, total: int, total_pages: int} $results
 * @var string                                                                $search
 * @var string                                                                $status
 * @var \UseIlyes\Admin\CertificateAdmin                                      $this
 *
 * @package UseIlyes\Admin\Views
 * @since   1.5.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use UseIlyes\Admin\CertificateAdmin;
use UseIlyes\Repositories\CertificateRepository;
use UseIlyes\Services\CertificateService;

$items       = $results['items'];
$total       = $results['total'];
$total_pages = $results['total_pages'];
$paged       = max(1, absint($_GET['paged'] ?? 1));

$status_labels = CertificateAdmin::status_labels();

$messages = [
	'revoked'          => ['success', __('تم سحب الشهادة وإلغاء اعتمادها.', 'use-ilyes')],
	'restored'         => ['success', __('تمت إعادة تنشيط الشهادة.', 'use-ilyes')],
	'revoke_failed'    => ['error', __('تعذّر سحب الشهادة. تأكد من وجودها ثم أعد المحاولة.', 'use-ilyes')],
	'restore_failed'   => ['error', __('تعذّر إعادة تنشيط الشهادة.', 'use-ilyes')],
	'restore_conflict' => ['error', __('يوجد للطالب شهادة نشطة أخرى في نفس الدورة. اسحبها أولاً ثم أعد المحاولة.', 'use-ilyes')],
];

$message_key = sanitize_key(wp_unslash((string) ($_GET['message'] ?? '')));
?>
<div class="wrap use-ilyes-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e('الشهادات', 'use-ilyes'); ?></h1>

	<?php if (isset($messages[$message_key])) : ?>
		<div class="notice notice-<?php echo esc_attr($messages[$message_key][0]); ?> is-dismissible">
			<p><?php echo esc_html($messages[$message_key][1]); ?></p>
		</div>
	<?php endif; ?>

	<hr class="wp-header-end" />

	<p class="description">
		<?php esc_html_e('الشهادات تُصدر تلقائياً عند إكمال الدورة. سحب الشهادة يُبطل اعتمادها ويحفظ سجلها للتدقيق دون حذفها.', 'use-ilyes'); ?>
	</p>

	<form method="get" action="">
		<input type="hidden" name="page" value="use-ilyes-certificates" />

		<p class="search-box">
			<label class="screen-reader-text" for="use-ilyes-cert-search">
				<?php esc_html_e('البحث برقم الشهادة', 'use-ilyes'); ?>
			</label>
			<input
				type="search"
				id="use-ilyes-cert-search"
				name="s"
				value="<?php echo esc_attr($search); ?>"
				placeholder="<?php esc_attr_e('رقم الشهادة…', 'use-ilyes'); ?>"
			/>

			<label class="screen-reader-text" for="use-ilyes-cert-status">
				<?php esc_html_e('تصفية بالحالة', 'use-ilyes'); ?>
			</label>
			<select id="use-ilyes-cert-status" name="cert_status">
				<option value=""><?php esc_html_e('كل الحالات', 'use-ilyes'); ?></option>
				<?php foreach ($status_labels as $status_value => $status_label) : ?>
					<option value="<?php echo esc_attr($status_value); ?>" <?php selected($status, $status_value); ?>>
						<?php echo esc_html($status_label); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<?php submit_button(__('تصفية', 'use-ilyes'), '', '', false); ?>
		</p>
	</form>

	<table class="wp-list-table widefat fixed striped table-view-list">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e('رقم الشهادة', 'use-ilyes'); ?></th>
				<th scope="col"><?php esc_html_e('الطالب', 'use-ilyes'); ?></th>
				<th scope="col"><?php esc_html_e('الدورة', 'use-ilyes'); ?></th>
				<th scope="col"><?php esc_html_e('تاريخ الإصدار', 'use-ilyes'); ?></th>
				<th scope="col"><?php esc_html_e('الحالة', 'use-ilyes'); ?></th>
				<th scope="col"><?php esc_html_e('إجراءات', 'use-ilyes'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($items)) : ?>
				<tr>
					<td colspan="6"><?php esc_html_e('لا توجد شهادات مطابقة.', 'use-ilyes'); ?></td>
				</tr>
			<?php else : ?>
				<?php
				foreach ($items as $cert) :
					$id      = (int) $cert['id'];
					$number  = (string) $cert['certificate_number'];
					$details = $this->describe($cert);

					// issued_at محفوظ بتوقيت GMT — التحويل عبر الخدمة يمنع فرق اليوم.
					$issued_date = CertificateService::format_issued_date(
						(string) ($cert['issued_at'] ?? ''),
						'Y-m-d H:i'
					);

					$is_active = CertificateRepository::STATUS_ACTIVE === $cert['status'];
					?>
					<tr>
						<td><code><?php echo esc_html($number); ?></code></td>
						<td><?php echo esc_html($details['student_name']); ?></td>
						<td><?php echo esc_html($details['course_title']); ?></td>
						<td><?php echo esc_html($issued_date); ?></td>
						<td>
							<span class="use-ilyes-status use-ilyes-status-<?php echo esc_attr((string) $cert['status']); ?>">
								<?php echo esc_html($status_labels[$cert['status']] ?? (string) $cert['status']); ?>
							</span>

							<?php if (!$is_active && !empty($cert['revoke_reason'])) : ?>
								<br /><small><?php echo esc_html((string) $cert['revoke_reason']); ?></small>
							<?php endif; ?>
						</td>
						<td>
							<a href="<?php echo esc_url(CertificateService::get_certificate_view_url($number)); ?>" target="_blank" rel="noopener">
								<?php esc_html_e('استعراض', 'use-ilyes'); ?>
							</a>

							<?php if ($is_active) : ?>
								|
								<a href="<?php echo esc_url(CertificateAdmin::page_url(['action' => 'revoke', 'id' => $id])); ?>" class="use-ilyes-link-danger">
									<?php esc_html_e('سحب', 'use-ilyes'); ?>
								</a>
							<?php elseif (CertificateRepository::STATUS_REVOKED === $cert['status']) : ?>
								|
								<?php
								$restore_url = wp_nonce_url(
									admin_url('admin-post.php?action=use_ilyes_restore_certificate&id=' . $id),
									'use_ilyes_restore_certificate_' . $id
								);
								?>
								<a
									href="<?php echo esc_url($restore_url); ?>"
									onclick="return confirm('<?php echo esc_js(__('إعادة تنشيط هذه الشهادة؟', 'use-ilyes')); ?>');"
								>
									<?php esc_html_e('إعادة تنشيط', 'use-ilyes'); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ($total_pages > 1) : ?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<span class="displaying-num">
					<?php
					printf(
						/* translators: %s: Number of certificates */
						esc_html(_n('%s شهادة', '%s شهادة', $total, 'use-ilyes')),
						esc_html(number_format_i18n($total))
					);
					?>
				</span>
				<?php
				echo wp_kses_post(
					(string) paginate_links([
						'base'      => add_query_arg('paged', '%#%'),
						'format'    => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total'     => $total_pages,
						'current'   => $paged,
					])
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
