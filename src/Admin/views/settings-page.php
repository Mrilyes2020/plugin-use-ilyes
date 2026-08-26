<?php
/**
 * قالب صفحة إعدادات الإضافة الرئيسية بأسلوب Apple HIG.
 *
 * @package UseIlyes\Admin\Views
 * @since   1.2.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var \UseIlyes\Admin\Settings $this */
$tabs = \UseIlyes\Admin\Settings::get_registered_tabs();
?>

<div class="wrap use-ilyes-wrap use-ilyes-admin-ui">
	<!-- Apple Header -->
	<header class="ui-header">
		<div class="ui-header-brand">
			<div class="ui-header-icon">
				<span class="dashicons dashicons-video-alt2"></span>
			</div>
			<div class="ui-header-titles">
				<h1><?php echo esc_html(get_admin_page_title()); ?></h1>
				<p><?php esc_html_e('منصة إدارة تكاملات وتكليفات Use Ilyes للمقررات والاجتماعات.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</header>

	<?php settings_errors(); ?>

	<!-- Segmented Control Tabs Nav -->
	<div class="ui-tabs-nav-wrapper">
		<nav class="ui-tabs-nav" aria-label="<?php esc_attr_e('أقسام الإعدادات', 'use-ilyes'); ?>">
			<?php foreach ($tabs as $tab_id => $tab) : ?>
				<button type="button" class="ui-tab-button" data-tab="<?php echo esc_attr($tab_id); ?>">
					<?php if (!empty($tab['icon'])) : ?>
						<span class="dashicons <?php echo esc_attr($tab['icon']); ?>"></span>
					<?php endif; ?>
					<span><?php echo esc_html($tab['title']); ?></span>
				</button>
			<?php endforeach; ?>
		</nav>
	</div>

	<!-- Form & Tab Panels -->
	<form method="post" action="options.php" class="ui-settings-form">
		<?php settings_fields('use_ilyes_zoom_settings'); ?>

		<?php foreach ($tabs as $tab_id => $tab) : ?>
			<div id="ui-tab-panel-<?php echo esc_attr($tab_id); ?>" class="ui-tab-panel">
				<?php
				$partial_path = USE_ILYES_PATH . 'src/Admin/views/partials/' . $tab['partial'];
				if (file_exists($partial_path)) {
					require $partial_path;
				}
				?>
			</div>
		<?php endforeach; ?>

		<!-- Fixed / Sticky Action Save Bar -->
		<div class="ui-save-bar">
			<div class="ui-save-bar-info">
				<span class="dashicons dashicons-info" style="color: var(--ui-text-muted); vertical-align: middle;"></span>
				<span style="font-size: 13px; color: var(--ui-text-secondary);">
					<?php esc_html_e('سيتم تفعيل وحفظ كافة الإعدادات عبر جميع التبويبات فور الضغط على حفظ.', 'use-ilyes'); ?>
				</span>
			</div>
			<div class="ui-save-bar-actions">
				<button type="submit" class="ui-btn ui-btn-primary ui-btn-save">
					<span class="dashicons dashicons-saved"></span>
					<span class="ui-btn-text"><?php esc_html_e('حفظ التغييرات', 'use-ilyes'); ?></span>
				</button>
			</div>
		</div>
	</form>
</div>
