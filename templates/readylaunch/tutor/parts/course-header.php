<?php
/**
 * ReadyLaunch Course Header Banner for Tutor LMS Single Course.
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
$progress      = $is_enrolled ? Data::get_completed_percent($course_id) : 0;
$total_lessons = Data::get_lesson_count($course_id);
$completed     = $is_enrolled ? Data::get_completed_lesson_count($course_id) : 0;
$categories    = Data::get_course_categories($course_id);
$author_id     = (int) get_post_field('post_author', $course_id);
$author_name   = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($author_id) : get_the_author_meta('display_name', $author_id);
$author_url    = function_exists('bp_core_get_user_domain') ? bp_core_get_user_domain($author_id) : get_author_posts_url($author_id);
$course_price  = Data::get_course_price($course_id);
$is_free       = Data::is_course_free($course_id);
$rating_data   = Data::get_course_rating($course_id);
$updated_date  = get_the_modified_date(get_option('date_format'), $course_id);

$bp_placeholder = function_exists('buddypress')
	? esc_url(buddypress()->plugin_url . 'bp-templates/bp-nouveau/readylaunch/images/group_cover_image.jpeg')
	: '';
?>

<div class="bb-rl-entry-header">
	<div class="bb-rl-course-banner flex">
		<div class="bb-rl-course-overview">
			<?php if (!empty($categories)) : ?>
				<div class="bb-rl-course-category">
					<div class="bb-rl-course-category-item">
						<?php
						$cat_links = array_map(function($cat) {
							return '<a href="' . esc_url(get_term_link($cat)) . '">' . esc_html($cat->name) . '</a>';
						}, $categories);
						echo implode(' <span class="card-category__separator">,</span> ', $cat_links); // phpcs:ignore
						?>
					</div>
				</div>
			<?php endif; ?>

			<h1 class="bb-rl-entry-title"><?php the_title(); ?></h1>

			<div class="bb-rl-course-meta">
				<div class="bb-rl-meta-item bb-rl-course-author">
					<a href="<?php echo esc_url($author_url); ?>" class="item-avatar bb-rl-author-avatar">
						<?php
						if (function_exists('bp_core_fetch_avatar')) {
							echo bp_core_fetch_avatar([
								'item_id' => $author_id,
								'html'    => true,
								'type'    => 'thumb',
							]);
						} else {
							echo get_avatar($author_id, 36);
						}
						?>
					</a>
					<div class="bb-rl-author-name">
						<span class="bb-rl-author-name-label"><?php esc_html_e('تقديم:', 'use-ilyes'); ?></span>
						<a href="<?php echo esc_url($author_url); ?>"><?php echo esc_html($author_name); ?></a>
					</div>
				</div>

				<?php if ($rating_data['rating_avg'] > 0) : ?>
					<div class="bb-rl-meta-item bb-rl-course-rating">
						<span class="dashicons dashicons-star-filled" style="color: #f59e0b;"></span>
						<strong><?php echo esc_html(number_format($rating_data['rating_avg'], 1)); ?></strong>
						<span class="rating-count">(<?php echo esc_html((string) $rating_data['rating_count']); ?>)</span>
					</div>
				<?php endif; ?>
			</div>

			<div class="bb-rl-course-meta bb-rl-course-meta--updated">
				<div class="bb-rl-course-meta-label">
					<?php esc_html_e('تم التحديث في:', 'use-ilyes'); ?>
				</div>
				<div class="bb-rl-course-meta-value">
					<?php echo esc_html($updated_date); ?>
				</div>
			</div>

			<div class="bb-rl-course-price-wrap flex">
				<div class="bb-rl-course-price">
					<?php echo esc_html($course_price); ?>
				</div>

				<?php if ($is_enrolled) : ?>
					<?php
					$next_lesson = Data::get_next_lesson($course_id);
					$btn_url     = $next_lesson ? get_permalink($next_lesson->ID) : '#tutor-course-curriculum';
					$btn_text    = ($progress > 0) ? __('متابعة التعلّم', 'use-ilyes') : __('بدء الدورة', 'use-ilyes');
					?>
					<div class="bb-rl-course-continue-button">
						<a href="<?php echo esc_url($btn_url); ?>" class="bb-rl-button bb-rl-button--brandFill">
							<span><?php echo esc_html($btn_text); ?></span>
							<i class="bb-icons-rl-caret-right dashicons dashicons-arrow-left-alt2"></i>
						</a>
					</div>
				<?php endif; ?>
			</div>

			<?php if ($is_enrolled) : ?>
				<div class="bb-rl-course-overview-footer">
					<div class="mpcs-progress-wrap bb-rl-progress-wrap">
						<div class="mpcs-progress-data">
							<strong class="mpcs-progress-lessons"><?php echo esc_html($completed . '/' . $total_lessons); ?> <?php esc_html_e('دروس مكتملة', 'use-ilyes'); ?></strong>
							<span class="mpcs-progress-per">
								<strong><?php echo esc_html($progress . '%'); ?></strong> <?php esc_html_e('مكتمل', 'use-ilyes'); ?>
							</span>
						</div>
						<div class="mpcs-progress-bar">
							<div class="mpcs-progress-bar-inner" style="width: <?php echo esc_attr((string) $progress); ?>%;"></div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<div class="bb-rl-course-figure">
			<div class="bb-rl-course-featured-image">
				<?php if (function_exists('tutor_course_video') && tutor_utils()->has_video_in_single()) : ?>
					<div class="bb-rl-video-container">
						<?php tutor_course_video(); ?>
					</div>
				<?php elseif (has_post_thumbnail()) : ?>
					<?php the_post_thumbnail('large', ['class' => 'img-responsive bb-rl-course-banner-img']); ?>
				<?php elseif (!empty($bp_placeholder)) : ?>
					<img src="<?php echo esc_url($bp_placeholder); ?>" alt="<?php esc_attr_e('صورة الدورة التوضيحية', 'use-ilyes'); ?>" class="img-responsive bb-rl-course-banner-img" />
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
