<?php
/**
 * ReadyLaunch Course Enrollment & Meta Box for Tutor LMS Single Course.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;

defined('ABSPATH') || exit;

$course_id     = get_the_ID();
$is_enrolled   = Data::is_enrolled($course_id);
$is_free       = Data::is_course_free($course_id);
$course_price  = Data::get_course_price($course_id);
$total_lessons = Data::get_lesson_count($course_id);
$enrolled_cnt  = Data::get_enrolled_count($course_id);
$duration      = Data::get_course_duration($course_id);
$level         = get_post_meta($course_id, '_tutor_course_level', true);

$level_labels = [
	'all_levels'   => __('جميع المستويات', 'use-ilyes'),
	'beginner'     => __('مبتدئ', 'use-ilyes'),
	'intermediate' => __('متوسط', 'use-ilyes'),
	'expert'       => __('متقدم', 'use-ilyes'),
];
$level_text = $level_labels[$level] ?? __('جميع المستويات', 'use-ilyes');
?>

<div class="bb-rl-enroll-box ui-card">
	<div class="bb-rl-enroll-price-header">
		<span class="bb-rl-price-amount <?php echo $is_free ? 'is-free' : ''; ?>">
			<?php echo esc_html($course_price); ?>
		</span>
	</div>

	<div class="bb-rl-enroll-actions">
		<?php if ($is_enrolled) : ?>
			<?php
			$next_lesson = Data::get_next_lesson($course_id);
			$action_url  = $next_lesson ? get_permalink($next_lesson->ID) : '#tutor-course-curriculum';
			?>
			<a href="<?php echo esc_url($action_url); ?>" class="bb-rl-button bb-rl-button--brandFill bb-rl-button--fullwidth">
				<i class="dashicons dashicons-controls-play"></i>
				<?php esc_html_e('متابعة الدورة', 'use-ilyes'); ?>
			</a>
		<?php elseif (function_exists('tutor_load_template')) : ?>
			<?php
			// استخدام صندوق الشراء والتسجيل الأصلي من Tutor LMS
			ob_start();
			tutor_load_template('single.course.course-entry-box');
			$tutor_box = ob_get_clean();

			if (!empty($tutor_box)) {
				echo $tutor_box; // phpcs:ignore
			} else {
				// Fallback مباشر
				?>
				<a href="<?php echo esc_url(add_query_arg(['tutor_action' => 'tutor_enroll_course', 'course_id' => $course_id], get_permalink($course_id))); ?>" class="bb-rl-button bb-rl-button--brandFill bb-rl-button--fullwidth">
					<i class="dashicons dashicons-welcome-learn-more"></i>
					<?php esc_html_e('التسجيل في الدورة الآن', 'use-ilyes'); ?>
				</a>
				<?php
			}
			?>
		<?php endif; ?>
	</div>

	<div class="bb-rl-course-features-list">
		<h4 class="bb-rl-features-title"><?php esc_html_e('مميزات الدورة:', 'use-ilyes'); ?></h4>
		<ul>
			<li class="flex">
				<span class="dashicons dashicons-media-text"></span>
				<span class="feature-label"><?php esc_html_e('الدروس:', 'use-ilyes'); ?></span>
				<strong class="feature-val"><?php echo esc_html((string) $total_lessons); ?></strong>
			</li>

			<?php if (!empty($duration)) : ?>
				<li class="flex">
					<span class="dashicons dashicons-clock"></span>
					<span class="feature-label"><?php esc_html_e('المدة:', 'use-ilyes'); ?></span>
					<strong class="feature-val"><?php echo esc_html($duration); ?></strong>
				</li>
			<?php endif; ?>

			<li class="flex">
				<span class="dashicons dashicons-groups"></span>
				<span class="feature-label"><?php esc_html_e('الطلاب المسجلون:', 'use-ilyes'); ?></span>
				<strong class="feature-val"><?php echo esc_html((string) $enrolled_cnt); ?></strong>
			</li>

			<li class="flex">
				<span class="dashicons dashicons-chart-bar"></span>
				<span class="feature-label"><?php esc_html_e('المستوى:', 'use-ilyes'); ?></span>
				<strong class="feature-val"><?php echo esc_html($level_text); ?></strong>
			</li>

			<li class="flex">
				<span class="dashicons dashicons-awards"></span>
				<span class="feature-label"><?php esc_html_e('شهادة إتمام:', 'use-ilyes'); ?></span>
				<strong class="feature-val" style="color:#16a34a;"><?php esc_html_e('نعم، متوفرة', 'use-ilyes'); ?></strong>
			</li>

			<li class="flex">
				<span class="dashicons dashicons-admin-generic"></span>
				<span class="feature-label"><?php esc_html_e('وصول دائم:', 'use-ilyes'); ?></span>
				<strong class="feature-val"><?php esc_html_e('وصول مدى الحياة', 'use-ilyes'); ?></strong>
			</li>
		</ul>
	</div>
</div>
