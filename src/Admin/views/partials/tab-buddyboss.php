<?php
/**
 * تبويب إعدادات تكامل ومزامنة مجتمع BuddyBoss.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

use UseIlyes\Services\BuddyBossGroupSyncService;

defined('ABSPATH') || exit;

$bb_active   = BuddyBossGroupSyncService::is_buddyboss_active();
$bb_settings = BuddyBossGroupSyncService::get_settings();
?>

<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fce7f3; color:#db2777;">
				<span class="dashicons dashicons-groups"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('تكامل مجتمع ومجموعات BuddyBoss', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('مزامنة الطلاب مع مجموعات النقاش ونشر الإنجازات في التايم لاين تلقائياً.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:<?php echo $bb_active ? '#dcfce7; color:#16a34a;' : '#fee2e2; color:#dc2626;'; ?>">
				<?php echo $bb_active ? esc_html__('BuddyBoss نشط ومتصل', 'use-ilyes') : esc_html__('BuddyBoss غير مفعل', 'use-ilyes'); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<?php if (!$bb_active) : ?>
			<div class="ui-notice ui-notice-warning" style="margin-bottom: 20px;">
				<span class="dashicons dashicons-warning"></span>
				<div>
					<?php esc_html_e('إضافة BuddyBoss Platform غير نشطة حالياً. يرجى تفعيلها وتفعيل مكون المجموعات (Groups) للاستفادة من هذه الميزة.', 'use-ilyes'); ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('المزامنة التلقائية للمجموعات', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إلحاق الطلاب بمجموعات الدورة فور التسجيل', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: grid; gap: 12px;">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_buddyboss_settings[auto_join_groups]" value="1" <?php checked(!empty($bb_settings['auto_join_groups']), true); ?> <?php disabled(!$bb_active); ?> />
					<span><?php esc_html_e('انضمام الطالب تلقائياً لمجموعة الدورة في BuddyBoss عند تسجيله فيها', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_buddyboss_settings[auto_leave_on_cancel]" value="1" <?php checked(!empty($bb_settings['auto_leave_on_cancel']), true); ?> <?php disabled(!$bb_active); ?> />
					<span><?php esc_html_e('إلغاء عضوية الطالب من المجموعة إذا تم إلغاء تسجيله من الدورة', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('الأنشطة الاجتماعية والإنجازات', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('نشر التخرج والشهادات في موجز النشاط العام', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_buddyboss_settings[post_cert_activity]" value="1" <?php checked(!empty($bb_settings['post_cert_activity']), true); ?> <?php disabled(!$bb_active); ?> />
					<span><?php esc_html_e('نشر منشور إنجاز وتهنئة تلقائي في تايم لاين BuddyBoss عند إكمال الطالب للدورة وحصوله على الشهادة', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>
	</div>
</div>
