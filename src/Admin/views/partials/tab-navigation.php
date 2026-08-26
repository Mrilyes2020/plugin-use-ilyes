<?php
/**
 * تبويب إعدادات أشرطة التنقل المتقدمة (Side Panel & Mobile Bottom Bar).
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

use UseIlyes\Navigation\NavigationConfig;

defined('ABSPATH') || exit;

$settings = NavigationConfig::get_all();
?>

<!-- البطاقة الأولى: شريط التنقل الجانبي الذكي -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#e0f2fe; color:#0284c7;">
				<span class="dashicons dashicons-menu-alt2"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('شريط التنقل الجانبي الذكي (App-style Side Panel)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('لوحة تنقل سريعة وقابلة للطي والتوسيع على الشاشات الكبيرة مع عدادات الرسائل والإشعارات الحية.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:<?php echo !empty($settings['side_panel_enabled']) ? '#dcfce7; color:#16a34a;' : '#fee2e2; color:#dc2626;'; ?>">
				<?php echo !empty($settings['side_panel_enabled']) ? esc_html__('الشريط الجانبي مفعّل', 'use-ilyes') : esc_html__('معطّل', 'use-ilyes'); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- تفعيل الشريط الجانبي -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تفعيل الشريط الجانبي', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إظهار شريط التنقل الجانبي على شاشات الحاسوب والأجهزة اللوحية', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label class="ui-switch-wrapper">
					<span class="ui-switch">
						<input type="hidden" name="use_ilyes_navigation[side_panel_enabled]" value="0" />
						<input type="checkbox" name="use_ilyes_navigation[side_panel_enabled]" value="1" <?php checked(!empty($settings['side_panel_enabled']), true); ?> />
						<span class="ui-switch-slider"></span>
					</span>
					<span class="ui-switch-label"><?php esc_html_e('تشغيل الشريط الجانبي في جميع صفحات الموقع', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- الحالة الافتراضية للشريط -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="side_panel_default_state" class="ui-field-label"><?php esc_html_e('الحالة الافتراضية عند فتح الموقع', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('عرض الأيقونات المصغرة فقط أو القائمة الموسعة كاملة', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<select id="side_panel_default_state" name="use_ilyes_navigation[side_panel_default_state]" class="ui-select" style="min-width: 280px;">
					<option value="collapsed" <?php selected($settings['side_panel_default_state'] ?? 'collapsed', 'collapsed'); ?>>
						<?php esc_html_e('🔘 مطوية مصغرة (Mini Icon Bar) — الأيقونات فقط (موصى به)', 'use-ilyes'); ?>
					</option>
					<option value="expanded" <?php selected($settings['side_panel_default_state'] ?? 'collapsed', 'expanded'); ?>>
						<?php esc_html_e('📖 موسعة كاملة (Expanded) — الأيقونات مع النصوص والعناوين', 'use-ilyes'); ?>
					</option>
				</select>
				<p class="ui-field-desc">
					<?php esc_html_e('يتم حفظ اختيار المستخدم عند قيامه بالطي أو التوسيع في المتصفح تلقائياً.', 'use-ilyes'); ?>
				</p>
			</div>
		</div>

		<!-- عدادات الشارات الحية -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('شارات الإشعارات الحية (Live Badges)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('عرض عداد الرسائل والإشعارات الجديدة فوق الأيقونات', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_navigation[show_badges]" value="0" />
					<input type="checkbox" name="use_ilyes_navigation[show_badges]" value="1" <?php checked(!empty($settings['show_badges']), true); ?> />
					<span><?php esc_html_e('إظهار شارات الأرقام التفاعلية لرسائل وتنبيهات BuddyBoss للمستخدم المسجل', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>
	</div>
</div>

<!-- البطاقة الثانية: شريط التنقل السفلي للهواتف -->
<div class="ui-card" style="margin-top: 24px;">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fdf2f8; color:#db2777;">
				<span class="dashicons dashicons-smartphone"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('شريط التنقل السفلي للهاتف (Mobile Bottom Bar)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('شريط ملاحة سفلي مثبت يحاكي تجربة تطبيقات الجوال الأصلية (Native App Experience).', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:<?php echo !empty($settings['mobile_bar_enabled']) ? '#dcfce7; color:#16a34a;' : '#fee2e2; color:#dc2626;'; ?>">
				<?php echo !empty($settings['mobile_bar_enabled']) ? esc_html__('شريط الجوال مفعّل', 'use-ilyes') : esc_html__('معطّل', 'use-ilyes'); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- تفعيل شريط الجوال -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تفعيل شريط الهاتف السفلي', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('يظهر حصرياً على الشاشات الأصغر من 768 بكسل', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label class="ui-switch-wrapper">
					<span class="ui-switch">
						<input type="hidden" name="use_ilyes_navigation[mobile_bar_enabled]" value="0" />
						<input type="checkbox" name="use_ilyes_navigation[mobile_bar_enabled]" value="1" <?php checked(!empty($settings['mobile_bar_enabled']), true); ?> />
						<span class="ui-switch-slider"></span>
					</span>
					<span class="ui-switch-label"><?php esc_html_e('تثبيت شريط التنقل السريع أسفل شاشات الهواتف', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- الإخفاء الذكي عند التمرير -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('الإخفاء الذكي عند التمرير', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إخفاء الشريط عند النزول لأسفل لقراءة مريحة وإظهاره فور الصعود', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_navigation[hide_on_scroll]" value="0" />
					<input type="checkbox" name="use_ilyes_navigation[hide_on_scroll]" value="1" <?php checked(!empty($settings['hide_on_scroll']), true); ?> />
					<span><?php esc_html_e('تفعيل التمرير الذكي (Smart Auto-hide on Scroll)', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>
	</div>
</div>
