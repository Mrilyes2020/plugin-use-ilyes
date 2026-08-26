<?php
/**
 * تبويب إعدادات Social Login.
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
				<span class="dashicons dashicons-share"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('تسجيل الدخول الاجتماعي (Social Login)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('السماح للمستخدمين بتسجيل الدخول عبر Google و Facebook.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<?php $this->render_social_section_description(); ?>

	<div class="ui-card-content" style="margin-block-start: 16px;">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<span class="ui-field-label"><?php esc_html_e('الحالة العامة', 'use-ilyes'); ?></span>
				<span class="ui-field-sublabel"><?php esc_html_e('تفعيل أو تعطيل الأزرار في الواجهة', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php $this->render_social_enable_field(); ?>
			</div>
		</div>

		<div style="margin-block-start: 24px;">
			<h3 style="font-size: 15px; font-weight: 600; margin-block-end: 12px; color: var(--ui-text-main);">
				<?php esc_html_e('مزودو الخدمة المتاحون', 'use-ilyes'); ?>
			</h3>
			<?php $this->render_social_login_field(); ?>
		</div>
	</div>
</div>
