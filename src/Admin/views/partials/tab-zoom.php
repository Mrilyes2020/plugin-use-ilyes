<?php
/**
 * تبويب إعدادات Zoom API.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.2.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var \UseIlyes\Admin\Settings $this */
?>

<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge">
				<span class="dashicons dashicons-video-alt2"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('بيانات الاتصال بـ Zoom API', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('أدخل معرفات تطبيق Server-to-Server OAuth للربط المباشر.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<?php
	// Description notice if constant defined or link to Marketplace
	$this->render_zoom_section_description();
	?>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="use_ilyes_zoom_account_id" class="ui-field-label">
					<?php esc_html_e('Account ID', 'use-ilyes'); ?>
				</label>
				<span class="ui-field-sublabel"><?php esc_html_e('معرف الحساب الرئيسي', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php
				$this->render_text_field([
					'name'        => 'use_ilyes_zoom_account_id',
					'description' => __('معرف حساب Zoom Server-to-Server OAuth.', 'use-ilyes'),
					'const'       => 'USE_ILYES_ZOOM_ACCOUNT_ID',
				]);
				?>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="use_ilyes_zoom_client_id" class="ui-field-label">
					<?php esc_html_e('Client ID', 'use-ilyes'); ?>
				</label>
				<span class="ui-field-sublabel"><?php esc_html_e('معرف العميل', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php
				$this->render_text_field([
					'name'        => 'use_ilyes_zoom_client_id',
					'description' => __('معرف العميل من تطبيق Zoom Server-to-Server OAuth.', 'use-ilyes'),
					'const'       => 'USE_ILYES_ZOOM_CLIENT_ID',
				]);
				?>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="use_ilyes_zoom_client_secret" class="ui-field-label">
					<?php esc_html_e('Client Secret', 'use-ilyes'); ?>
				</label>
				<span class="ui-field-sublabel"><?php esc_html_e('مفتاح السر المشفّر', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php
				$this->render_secret_field([
					'name'        => 'use_ilyes_zoom_client_secret',
					'description' => __('مفتاح السر من تطبيق Zoom. يُحفظ مشفرًا بأمان.', 'use-ilyes'),
					'const'       => 'USE_ILYES_ZOOM_CLIENT_SECRET',
				]);
				?>
			</div>
		</div>
	</div>
</div>

<!-- Connection Test Card -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background: rgba(52, 199, 89, 0.12); color: #34C759;">
				<span class="dashicons dashicons-plugins-checked"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('اختبار الاتصال المباشر', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('تأكد من صحة المفاتيح والاتصال بسيرفرات Zoom بدون مغادرة الصفحة.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-connection-test-card">
		<div>
			<button type="button" id="use-ilyes-test-btn" class="ui-btn ui-btn-secondary">
				<span class="dashicons dashicons-update"></span>
				<span class="ui-btn-text"><?php esc_html_e('اختبار الاتصال الآن', 'use-ilyes'); ?></span>
			</button>
		</div>
		<div>
			<span id="use-ilyes-test-result" class="ui-connection-status-pill" style="display: none;"></span>
		</div>
	</div>
</div>
