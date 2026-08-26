<?php
/**
 * ReadyLaunch Course Card Template Part for Tutor LMS.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;
use UseIlyes\ReadyLaunch\TemplateRouter;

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

$bp_placeholder = function_exists('buddypress')
	? esc_url(buddypress()->plugin_url . 'bp-templates/bp-nouveau/readylaunch/images/group_cover_image.jpeg')
	: '';
?>

<div class="bb-rl-course-card bb-rl-course-card--tutorlms">
	<div class="bb-rl-course-item">
		<div class="bb-rl-course-image">
			<a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>">
				<?php if (has_post_thumbnail()) : ?>
					<?php the_post_thumbnail('medium_large', ['class' => 'img-responsive bb-rl-course-img']); ?>
				<?php elseif (!empty($bp_placeholder)) : ?>
					<img src="<?php echo esc_url($bp_placeholder); ?>" alt="<?php esc_attr_e('صورة الدورة التوضيحية', 'use-ilyes'); ?>" class="img-responsive bb-rl-course-img" />
				<?php else : ?>
					<div class="bb-rl-course-placeholder-icon">
						<span class="dashicons dashicons-welcome-learn-more"></span>
					</div>
				<?php endif; ?>
			</a>
		</div>

		<div class="bb-rl-course-card-content">
			<div class="bb-rl-course-body">
				<h2 class="bb-rl-course-title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>

				<div class="bb-rl-course-meta">
					<?php if (!empty($categories)) : ?>
						<div class="bb-rl-course-category">
							<div class="card-categories">
								<?php foreach ($categories as $category) : ?>
									<a class="card-category-name" href="<?php echo esc_url(get_term_link($category)); ?>">
										<?php echo esc_html($category->name); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<div class="bb-rl-course-excerpt">
						<?php the_excerpt(); ?>
					</div>

					<div class="bb-rl-course-author">
						<a href="<?php echo esc_url($author_url); ?>" class="item-avatar bb-rl-author-avatar">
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
						</a>
						<span class="bb-rl-author-name">
							<?php
							/* translators: %s: author name link */
							printf(esc_html__('بواسطة %s', 'use-ilyes'), '<a href="' . esc_url($author_url) . '">' . esc_html($author_name) . '</a>');
							?>
						</span>
					</div>
				</div>
			</div>

			<div class="bb-rl-course-footer">
				<?php if ($is_enrolled) : ?>
					<div class="mpcs-progress-wrap bb-rl-progress-wrap">
						<div class="mpcs-progress-data">
							<strong class="mpcs-progress-lessons"><?php echo esc_html($completed . '/' . $total_lessons); ?></strong>
							<span class="mpcs-progress-per">
								<strong><?php echo esc_html($progress . '%'); ?></strong> <?php esc_html_e('مكتمل', 'use-ilyes'); ?>
							</span>
						</div>
						<div class="mpcs-progress-bar">
							<div class="mpcs-progress-bar-inner" style="width: <?php echo esc_attr((string) $progress); ?>%;"></div>
						</div>
					</div>

					<?php
					$next_lesson = Data::get_next_lesson($course_id);
					$continue_url = $next_lesson ? get_permalink($next_lesson->ID) : get_permalink($course_id);
					?>
					<a href="<?php echo esc_url($continue_url); ?>" class="bb-rl-course-link bb-rl-button bb-rl-button--secondaryFill bb-rl-button--small">
						<?php esc_html_e('متابعة الدورة', 'use-ilyes'); ?>
						<i class="bb-icons-rl-caret-right dashicons dashicons-arrow-left-alt2"></i>
					</a>
				<?php else : ?>
					<div class="bb-rl-card-price-tag">
						<span class="bb-rl-price <?php echo $is_free ? 'is-free' : ''; ?>">
							<?php echo esc_html($course_price); ?>
						</span>
					</div>

					<a href="<?php the_permalink(); ?>" class="bb-rl-course-link bb-rl-button bb-rl-button--secondaryFill bb-rl-button--small">
						<?php esc_html_e('عرض الدورة', 'use-ilyes'); ?>
						<i class="bb-icons-rl-caret-right dashicons dashicons-arrow-left-alt2"></i>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<?php
	// تضمين البوب اب المنبثق عند التحويم
	$popup_part = TemplateRouter::locate('parts/course-card-popup.php');
	if (file_exists($popup_part)) {
		include $popup_part;
	}
	?>
</div>
