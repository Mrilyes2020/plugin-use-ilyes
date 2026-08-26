<?php
/**
 * قالب بطاقات إحصائيات المنصة التفاعلية (Platform Stats Cards Template).
 *
 * @package UseIlyes\Templates
 * @since   1.4.0
 *
 * @var array<string, int> $stats
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>

<div class="use-ilyes-platform-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin: 24px 0; direction: rtl; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Cairo, sans-serif;">
	
	<!-- 1. دقائق المشاهدة -->
	<div style="background: #ffffff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; align-items: center; gap: 16px;">
		<div style="width: 52px; height: 52px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 24px;">
			⏱️
		</div>
		<div>
			<div class="ui-stat-number" data-target="<?php echo esc_attr((string) ($stats['watch_minutes'] ?? 0)); ?>" style="font-size: 24px; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; line-height: 1.2;">
				0
			</div>
			<div style="font-size: 13px; color: #64748b; font-weight: 500; margin-top: 2px;">
				<?php esc_html_e('دقيقة تدريب ومشاهدة', 'use-ilyes'); ?>
			</div>
		</div>
	</div>

	<!-- 2. الشهادات الصادرة -->
	<div style="background: #ffffff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; align-items: center; gap: 16px;">
		<div style="width: 52px; height: 52px; border-radius: 12px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 24px;">
			🎓
		</div>
		<div>
			<div class="ui-stat-number" data-target="<?php echo esc_attr((string) ($stats['certificates_count'] ?? 0)); ?>" style="font-size: 24px; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; line-height: 1.2;">
				0
			</div>
			<div style="font-size: 13px; color: #64748b; font-weight: 500; margin-top: 2px;">
				<?php esc_html_e('شهادة إتمام معتمدة', 'use-ilyes'); ?>
			</div>
		</div>
	</div>

	<!-- 3. الدورات والمقررات -->
	<div style="background: #ffffff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; align-items: center; gap: 16px;">
		<div style="width: 52px; height: 52px; border-radius: 12px; background: #f3e8ff; color: #7e22ce; display: flex; align-items: center; justify-content: center; font-size: 24px;">
			📚
		</div>
		<div>
			<div class="ui-stat-number" data-target="<?php echo esc_attr((string) ($stats['courses_count'] ?? 0)); ?>" style="font-size: 24px; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; line-height: 1.2;">
				0
			</div>
			<div style="font-size: 13px; color: #64748b; font-weight: 500; margin-top: 2px;">
				<?php esc_html_e('دورة تدريبية متخصصة', 'use-ilyes'); ?>
			</div>
		</div>
	</div>

	<!-- 4. الطلاب المسجلين -->
	<div style="background: #ffffff; padding: 20px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; align-items: center; gap: 16px;">
		<div style="width: 52px; height: 52px; border-radius: 12px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 24px;">
			👥
		</div>
		<div>
			<div class="ui-stat-number" data-target="<?php echo esc_attr((string) ($stats['students_count'] ?? 0)); ?>" style="font-size: 24px; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; line-height: 1.2;">
				0
			</div>
			<div style="font-size: 13px; color: #64748b; font-weight: 500; margin-top: 2px;">
				<?php esc_html_e('طالب ومتعلم نشط', 'use-ilyes'); ?>
			</div>
		</div>
	</div>

</div>
