<?php
/**
 * تبويب الإعدادات العامة.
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
				<span class="dashicons dashicons-admin-settings"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إعدادات الاجتماعات العامة', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('التحكم في مواعيد الانضمام والمدد الافتراضية للجلسات.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('نافذة الانضمام والتوقيت', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('تحديد مدة ظهور وإخفاء زر الدخول', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php $this->render_join_window_field(); ?>
			</div>
		</div>
	</div>
</div>
