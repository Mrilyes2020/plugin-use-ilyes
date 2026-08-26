<?php
/**
 * ReadyLaunch Course Card Hover Popup for Tutor LMS.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;

defined('ABSPATH') || exit;

global $post;
$course_id     = get_the_ID();
$is_enrolled   = Data::is_enrolled($course_id);
$total_lessons = Data::get_lesson_count($course_id);
$author_id     = (int) get_post_field('post_author', $course_id);
$author_name   = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($author_id) : get_the_author_meta('display_name', $author_id);
$next_lesson   = $is_enrolled ? Data::get_next_lesson($course_id) : null;
$action_url    = ($is_enrolled && $next_lesson) ? get_permalink($next_lesson->ID) : get_permalink($course_id);
$updated_date  = get_the_modified_date(get_option('date_format'), $course_id);
?>

<div class="bb-rl-course-card-popup">
	<div class="bb-rl-course-timestamp">
		<?php
		/* translators: %s: updated date */
		printf(esc_html__('آخر تحديث: %s', 'use-ilyes'), esc_html($updated_date));
		?>
	</div>

	<div class="bb-rl-course-popup-meta">
		<span class="bb-rl-course-meta-tag"><?php echo esc_html((string) $total_lessons); ?></span>
		<span class="bb-rl-course-meta-tag"><?php esc_html_e('درس', 'use-ilyes'); ?></span>
		<?php
		$duration = Data::get_course_duration($course_id);
		if (!empty($duration)) :
		?>
			<span class="bb-rl-course-meta-tag"><?php echo esc_html($duration); ?></span>
		<?php endif; ?>
	</div>

	<div class="bb-rl-course-popup-caption">
		<?php the_excerpt(); ?>
	</div>

	<div class="bb-rl-course-author">
		<h4><?php esc_html_e('المدرس', 'use-ilyes'); ?></h4>
		<span class="bb-rl-author-avatar">
			<?php
			if (function_exists('bp_core_fetch_avatar')) {
				echo bp_core_fetch_avatar([
					'item_id' => $author_id,
					'html'    => true,
					'type'    => 'thumb',
				]);
			} else {
				echo get_avatar($author_id, 32);
			}
			?>
		</span>
		<span class="bb-rl-author-name"><?php echo esc_html($author_name); ?></span>
	</div>

	<div class="bb-rl-course-popup-actions">
		<?php if ($is_enrolled) : ?>
			<a href="<?php echo esc_url($action_url); ?>" class="bb-rl-course-link bb-rl-button bb-rl-button--brandFill bb-rl-button--small">
				<i class="bb-icons-rl-play dashicons dashicons-controls-play"></i>
				<?php esc_html_e('متابعة التعلم', 'use-ilyes'); ?>
			</a>
		<?php else : ?>
			<a href="<?php the_permalink(); ?>" class="bb-rl-course-link bb-rl-button bb-rl-button--brandFill bb-rl-button--small">
				<i class="bb-icons-rl-play dashicons dashicons-visibility"></i>
				<?php esc_html_e('عرض تفاصيل الدورة', 'use-ilyes'); ?>
			</a>
		<?php endif; ?>
	</div>
</div>
