<?php
/**
 * تبويب إعدادات ReadyLaunch وميزات BuddyBoss Launch.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

use UseIlyes\ReadyLaunch\Config;

defined('ABSPATH') || exit;

$settings         = Config::get_all();
$is_bb_active     = function_exists('buddypress');
$is_rl_active     = function_exists('bb_is_readylaunch_enabled') && bb_is_readylaunch_enabled();
$is_tutor_active  = function_exists('tutor');
$bb_settings_url  = admin_url('admin.php?page=bp-settings&tab=bp-appearance');
$bb_activity_url  = admin_url('admin.php?page=bp-settings&tab=bp-activity');
?>

<!-- البطاقة الأولى: التحكم في قالب ReadyLaunch لـ Tutor LMS -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#e0e7ff; color:#4338ca;">
				<span class="dashicons dashicons-layout"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('نظام ReadyLaunch لقوالب دورات Tutor LMS', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('عرض صفحات دورات Tutor LMS بتصميم وقوالب BuddyBoss ReadyLaunch الاحترافية والوضع الليلي.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:<?php echo ($is_rl_active && $is_tutor_active) ? '#dcfce7; color:#16a34a;' : '#fee2e2; color:#dc2626;'; ?>">
				<?php echo ($is_rl_active && $is_tutor_active) ? esc_html__('ReadyLaunch جاهز ونشط', 'use-ilyes') : esc_html__('يتطلب تفعيل ReadyLaunch في BuddyBoss', 'use-ilyes'); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<?php if (!$is_rl_active) : ?>
			<div class="ui-notice ui-notice-warning" style="margin-bottom: 20px;">
				<span class="dashicons dashicons-warning"></span>
				<div>
					<strong><?php esc_html_e('تنبيه هام:', 'use-ilyes'); ?></strong>
					<?php esc_html_e('خاصية ReadyLaunch غير مفعلة حالياً في BuddyBoss Platform. يرجى تفعيلها من إعدادات المظهر للبدء في الاستفادة من التصميم الكامل.', 'use-ilyes'); ?>
					<br />
					<a href="<?php echo esc_url($bb_settings_url); ?>" class="button button-small" style="margin-top: 8px;" target="_blank">
						<?php esc_html_e('الذهاب لإعدادات مظهر BuddyBoss →', 'use-ilyes'); ?>
					</a>
				</div>
			</div>
		<?php endif; ?>

		<!-- المفتاح الرئيسي للخدمة -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تفعيل تكامل ReadyLaunch لـ Tutor LMS', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('المفتاح الرئيسي لتشغيل النظام', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label class="ui-switch-wrapper">
					<span class="ui-switch">
						<input type="hidden" name="use_ilyes_readylaunch[enabled]" value="0" />
						<input type="checkbox" name="use_ilyes_readylaunch[enabled]" value="1" <?php checked(!empty($settings['enabled']), true); ?> <?php disabled(!$is_rl_active); ?> />
						<span class="ui-switch-slider"></span>
					</span>
					<span class="ui-switch-label"><?php esc_html_e('تشغيل قوالب ReadyLaunch لجميع صفحات الدورات', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- الصفحات المستهدفة بالاستيلاء -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('الصفحات المستهدفة بالتصميم', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('حدد الصفحات التي ترغب في تطبيق تخطيط ReadyLaunch عليها', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: grid; gap: 12px;">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_readylaunch[archive]" value="0" />
					<input type="checkbox" name="use_ilyes_readylaunch[archive]" value="1" <?php checked(!empty($settings['archive']), true); ?> />
					<span><strong><?php esc_html_e('أرشيف وتصنيفات الدورات', 'use-ilyes'); ?></strong> — <?php esc_html_e('شبكة الكروت الحديثة، الفلاتر السريعة، وتبديل العرض (Grid / List).', 'use-ilyes'); ?></span>
				</label>

				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_readylaunch[single_course]" value="0" />
					<input type="checkbox" name="use_ilyes_readylaunch[single_course]" value="1" <?php checked(!empty($settings['single_course']), true); ?> />
					<span><strong><?php esc_html_e('صفحة الدورة المفردة', 'use-ilyes'); ?></strong> — <?php esc_html_e('البانر العريض، نظرة عامة، الأكورديون للمنهج، وشريط الإنجاز.', 'use-ilyes'); ?></span>
				</label>

				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_readylaunch[dashboard]" value="0" />
					<input type="checkbox" name="use_ilyes_readylaunch[dashboard]" value="1" <?php checked(!empty($settings['dashboard']), true); ?> />
					<span><strong><?php esc_html_e('لوحة تحكم الطالب والمدرس', 'use-ilyes'); ?></strong> — <?php esc_html_e('حاوية ReadyLaunch الموحدة مع مجتمع ومنصة BuddyBoss.', 'use-ilyes'); ?></span>
				</label>

				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_readylaunch[sidebar]" value="0" />
					<input type="checkbox" name="use_ilyes_readylaunch[sidebar]" value="1" <?php checked(!empty($settings['sidebar']), true); ?> />
					<span><strong><?php esc_html_e('تفعيل السايدبار المخصص للدورات', 'use-ilyes'); ?></strong> — <?php esc_html_e('إتاحة ضبط السايدبار لصفحات الدورات في BuddyBoss Appearance.', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- نمط مشغل الدروس Learning Area -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label for="learning_area_mode" class="ui-field-label"><?php esc_html_e('وضع تجربة التعلم (Learning Area)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('كيفية عرض شاشة الدروس والاختبارات والواجبات', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<select id="learning_area_mode" name="use_ilyes_readylaunch[learning_area_mode]" class="ui-select" style="min-width: 300px;">
					<option value="theme" <?php selected($settings['learning_area_mode'] ?? 'theme', 'theme'); ?>>
						<?php esc_html_e('🎨 تنسيق سمة فقط (موصى به) — ألوان ReadyLaunch مع مشغل Tutor 4.0 المتطور', 'use-ilyes'); ?>
					</option>
					<option value="takeover" <?php selected($settings['learning_area_mode'] ?? 'theme', 'takeover'); ?>>
						<?php esc_html_e('⚡ استيلاء كامل — فرض تخطيط ReadyLaunch على مشغل الدروس', 'use-ilyes'); ?>
					</option>
				</select>
				<p class="ui-field-desc">
					<?php esc_html_e('مشغل Tutor LMS 4.0 يتمتع بتجربة شاشة كاملة متقدمة. الخيار الموصى به يدمج ألوان وخطوط والوضع الليلي لـ ReadyLaunch دون كسر ميزات المشغل.', 'use-ilyes'); ?>
				</p>
			</div>
		</div>

		<!-- وراثة الألوان -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('وراثة ألوان الهوية', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('التزامن التلقائي مع ألوان مظهر ReadyLaunch', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="hidden" name="use_ilyes_readylaunch[inherit_rl_colors]" value="0" />
					<input type="checkbox" name="use_ilyes_readylaunch[inherit_rl_colors]" value="1" <?php checked(!empty($settings['inherit_rl_colors']), true); ?> />
					<span><?php esc_html_e('استخدام الألوان الأساسية والثانوية المحددة في BuddyBoss Appearance لجميع عناصر Tutor LMS', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>
	</div>
</div>

<!-- البطاقة الثانية: ميزات BuddyBoss Launch المفتوحة -->
<div class="ui-card" style="margin-top: 24px;">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fef3c7; color:#d97706;">
				<span class="dashicons dashicons-unlock"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('ميزات BuddyBoss Launch المفتوحة (Unlocks)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('تفعيل الميزات الاحترافية المتوفرة في المنصة دون الحاجة لاشتراكات إضافية.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-card-content">
		<!-- جدولة المنشورات -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('جدولة المنشورات (Scheduled Posts)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إتاحة خيار الجدولة الزمنية في صندوق كتابة النشاط والمجموعات', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label class="ui-switch-wrapper">
					<span class="ui-switch">
						<input type="hidden" name="use_ilyes_readylaunch[schedule_posts]" value="0" />
						<input type="checkbox" name="use_ilyes_readylaunch[schedule_posts]" value="1" <?php checked(!empty($settings['schedule_posts']), true); ?> />
						<span class="ui-switch-slider"></span>
					</span>
					<span class="ui-switch-label"><?php esc_html_e('تفعيل خيار جدولة المنشورات للأعضاء والمجموعات', 'use-ilyes'); ?></span>
				</label>
				<p class="ui-field-desc">
					<?php esc_html_e('يفتح ميزة الجدولة في محرر الأنشطة وقسم الإعدادات في BuddyBoss → النشاط (Activity).', 'use-ilyes'); ?>
				</p>
			</div>
		</div>

		<!-- تنبيه التفاعلات والجاهزية -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('التفاعلات (Reactions)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('الإعجابات والتفاعلات التعبيرية في المنشورات', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<div class="ui-notice ui-notice-info" style="margin: 0;">
					<span class="dashicons dashicons-yes-alt" style="color: #16a34a;"></span>
					<div>
						<?php esc_html_e('ميزة التفاعلات (Reactions) مدمجة ومجانية بالفعل في BuddyBoss Platform. يمكنك تفعيلها واختيار الرموز مباشرة من:', 'use-ilyes'); ?>
						<br />
						<a href="<?php echo esc_url($bb_activity_url); ?>" target="_blank" style="font-weight: 600;">
							<?php esc_html_e('إعدادات BuddyBoss → النشاط والتفاعلات (Activity Settings) ←', 'use-ilyes'); ?>
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
