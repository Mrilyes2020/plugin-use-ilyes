<?php
/**
 * قالب لوحة الإحصائيات ورسوم البيانات التنفيذية (Apple HIG Analytics Dashboard).
 *
 * @package UseIlyes\Admin\Views
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views;

defined('ABSPATH') || exit;

/** @var array<string, mixed> $stats */
?>

<div class="wrap use-ilyes-wrap use-ilyes-admin-ui">
	<!-- Header -->
	<header class="ui-header">
		<div class="ui-header-brand">
			<div class="ui-header-icon" style="background: linear-gradient(135deg, #3b82f6, #8b5cf6);">
				<span class="dashicons dashicons-chart-area" style="color: #fff;"></span>
			</div>
			<div class="ui-header-titles">
				<h1><?php esc_html_e('لوحة تحكم وإحصائيات المنصة', 'use-ilyes'); ?></h1>
				<p><?php esc_html_e('نظرة شاملة ولحظية على نمو الطلاب، مبيعات الدورات، ونسب الإكمال والتفاعل.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</header>

	<!-- KPI Metric Cards Grid -->
	<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin: 20px 0;">
		<!-- Total Students -->
		<div class="ui-card" style="margin-bottom:0; padding:20px; display:flex; align-items:center; gap:15px;">
			<div style="width:48px; height:48px; border-radius:12px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:24px;">
				<span class="dashicons dashicons-admin-users"></span>
			</div>
			<div>
				<div style="font-size:13px; color:var(--ui-text-muted); font-weight:600;"><?php esc_html_e('إجمالي الطلاب', 'use-ilyes'); ?></div>
				<div style="font-size:24px; font-weight:700; color:var(--ui-text-main); margin-top:2px;"><?php echo esc_html(number_format_i18n($stats['total_students'])); ?></div>
			</div>
		</div>

		<!-- Total Enrollments -->
		<div class="ui-card" style="margin-bottom:0; padding:20px; display:flex; align-items:center; gap:15px;">
			<div style="width:48px; height:48px; border-radius:12px; background:#f0fdf4; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:24px;">
				<span class="dashicons dashicons-welcome-learn-more"></span>
			</div>
			<div>
				<div style="font-size:13px; color:var(--ui-text-muted); font-weight:600;"><?php esc_html_e('إجمالي التسجيلات', 'use-ilyes'); ?></div>
				<div style="font-size:24px; font-weight:700; color:var(--ui-text-main); margin-top:2px;"><?php echo esc_html(number_format_i18n($stats['total_enrollments'])); ?></div>
			</div>
		</div>

		<!-- Issued Certificates -->
		<div class="ui-card" style="margin-bottom:0; padding:20px; display:flex; align-items:center; gap:15px;">
			<div style="width:48px; height:48px; border-radius:12px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:24px;">
				<span class="dashicons dashicons-awards"></span>
			</div>
			<div>
				<div style="font-size:13px; color:var(--ui-text-muted); font-weight:600;"><?php esc_html_e('الشهادات المصدرة', 'use-ilyes'); ?></div>
				<div style="font-size:24px; font-weight:700; color:var(--ui-text-main); margin-top:2px;"><?php echo esc_html(number_format_i18n($stats['total_certificates'])); ?></div>
			</div>
		</div>

		<!-- Submitted Assignments -->
		<div class="ui-card" style="margin-bottom:0; padding:20px; display:flex; align-items:center; gap:15px;">
			<div style="width:48px; height:48px; border-radius:12px; background:#f5f3ff; color:#7c3aed; display:flex; align-items:center; justify-content:center; font-size:24px;">
				<span class="dashicons dashicons-clipboard"></span>
			</div>
			<div>
				<div style="font-size:13px; color:var(--ui-text-muted); font-weight:600;"><?php esc_html_e('الواجبات المسلمة', 'use-ilyes'); ?></div>
				<div style="font-size:24px; font-weight:700; color:var(--ui-text-main); margin-top:2px;"><?php echo esc_html(number_format_i18n($stats['total_assignments'])); ?></div>
			</div>
		</div>
	</div>

	<!-- Charts Row 1 -->
	<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
		<!-- Line Chart: Monthly Enrollments -->
		<div class="ui-card" style="margin-bottom:0;">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-titles">
						<h2><?php esc_html_e('نمو التسجيلات الشهرية', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('معدل انضمام الطلاب للدورات خلال الأشهر السابقة.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>
			<div class="ui-card-content" style="height: 280px; position: relative;">
				<canvas id="enrollmentsLineChart"></canvas>
			</div>
		</div>

		<!-- Doughnut Chart: Completion vs Active -->
		<div class="ui-card" style="margin-bottom:0;">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-titles">
						<h2><?php esc_html_e('معدل الإكمال', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('نسبة إتمام الدورات مقارنة بالتسجيلات.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>
			<div class="ui-card-content" style="height: 280px; display:flex; flex-direction:column; align-items:center; justify-content:center; position: relative;">
				<canvas id="completionDoughnutChart" style="max-height: 200px;"></canvas>
				<div style="margin-top: 10px; font-size: 13px; color: var(--ui-text-muted); text-align: center;">
					<strong><?php echo esc_html($stats['completion_rate']); ?>%</strong> <?php esc_html_e('معدل التخرج والحصول على شهادة', 'use-ilyes'); ?>
				</div>
			</div>
		</div>
	</div>

	<!-- Top Courses & Assignment Metrics Row -->
	<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
		<!-- Top 5 Courses Bar Chart -->
		<div class="ui-card" style="margin-bottom:0;">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-titles">
						<h2><?php esc_html_e('أكثر 5 دورات طلباً', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('الدورات الأكثر جذباً للطلاب في المنصة.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>
			<div class="ui-card-content" style="height: 260px; position: relative;">
				<canvas id="topCoursesBarChart"></canvas>
			</div>
		</div>

		<!-- Academic Performance Stats -->
		<div class="ui-card" style="margin-bottom:0;">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-titles">
						<h2><?php esc_html_e('مؤشرات الأداء الأكاديمي', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('متوسط درجات الطلاب وسرعة تصحيح الواجبات.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>
			<div class="ui-card-content" style="display:flex; flex-direction:column; gap:16px;">
				<div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:#f8fafc; border-radius:8px;">
					<span><?php esc_html_e('متوسط درجات الواجبات المصححة', 'use-ilyes'); ?></span>
					<strong style="font-size:18px; color:#2563eb;"><?php echo esc_html($stats['avg_assignment_grade']); ?> / 100</strong>
				</div>
				<div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:#f8fafc; border-radius:8px;">
					<span><?php esc_html_e('نسبة الواجبات التي تم تصحيحها', 'use-ilyes'); ?></span>
					<strong style="font-size:18px; color:#16a34a;">
						<?php
						$eval_rate = $stats['total_assignments'] > 0 ? round(($stats['evaluated_assignments'] / $stats['total_assignments']) * 100, 1) : 100;
						echo esc_html($eval_rate) . '%';
						?>
					</strong>
				</div>
				<div style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:#f8fafc; border-radius:8px;">
					<span><?php esc_html_e('إجمالي الدورات التدريبية المتاحة', 'use-ilyes'); ?></span>
					<strong style="font-size:18px; color:#7c3aed;"><?php echo esc_html($stats['total_courses']); ?> <?php esc_html_e('دورة', 'use-ilyes'); ?></strong>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	if (typeof Chart === 'undefined') return;

	// 1. Line Chart: Monthly Enrollments
	const ctxLine = document.getElementById('enrollmentsLineChart');
	if (ctxLine) {
		new Chart(ctxLine, {
			type: 'line',
			data: {
				labels: <?php echo wp_json_encode($stats['months_labels']); ?>,
				datasets: [{
					label: '<?php esc_html_e('عدد التسجيلات', 'use-ilyes'); ?>',
					data: <?php echo wp_json_encode($stats['months_data']); ?>,
					borderColor: '#3b82f6',
					backgroundColor: 'rgba(59, 130, 246, 0.1)',
					fill: true,
					tension: 0.3,
					borderWidth: 2,
					pointRadius: 4,
					pointBackgroundColor: '#3b82f6'
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { display: false } },
				scales: {
					y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
					x: { grid: { display: false } }
				}
			}
		});
	}

	// 2. Doughnut Chart: Completion
	const ctxDoughnut = document.getElementById('completionDoughnutChart');
	if (ctxDoughnut) {
		const completed = <?php echo (int) $stats['total_certificates']; ?>;
		const inProgress = Math.max(0, <?php echo (int) $stats['total_enrollments']; ?> - completed);

		new Chart(ctxDoughnut, {
			type: 'doughnut',
			data: {
				labels: ['<?php esc_html_e('أتموا الدورة', 'use-ilyes'); ?>', '<?php esc_html_e('قيد الدراسة', 'use-ilyes'); ?>'],
				datasets: [{
					data: [completed, inProgress || 1],
					backgroundColor: ['#10b981', '#cbd5e1'],
					borderWidth: 0
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				cutout: '70%',
				plugins: {
					legend: { position: 'bottom' }
				}
			}
		});
	}

	// 3. Bar Chart: Top Courses
	const ctxBar = document.getElementById('topCoursesBarChart');
	if (ctxBar) {
		new Chart(ctxBar, {
			type: 'bar',
			data: {
				labels: <?php echo wp_json_encode($stats['top_courses_labels']); ?>,
				datasets: [{
					label: '<?php esc_html_e('الطلاب', 'use-ilyes'); ?>',
					data: <?php echo wp_json_encode($stats['top_courses_data']); ?>,
					backgroundColor: '#8b5cf6',
					borderRadius: 6
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { display: false } },
				scales: {
					y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
					x: { grid: { display: false } }
				}
			}
		});
	}
});
</script>
