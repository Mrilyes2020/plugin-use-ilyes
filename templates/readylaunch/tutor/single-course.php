<?php
/**
 * ReadyLaunch Single Course Template for Tutor LMS.
 *
 * This template can be overridden by copying it to yourtheme/use-ilyes/readylaunch/tutor/single-course.php.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;
use UseIlyes\ReadyLaunch\TemplateRouter;

defined('ABSPATH') || exit;

global $post;
$course_id   = get_the_ID();
$is_enrolled = Data::is_enrolled($course_id);
?>

<div class="bb-rl-tutorlms-course bb-rl-lms-course">
	<?php
	// 1. هيدر الدورة (Hero Banner)
	$header_part = TemplateRouter::locate('parts/course-header.php');
	if (file_exists($header_part)) {
		include $header_part;
	}
	?>

	<!-- 2. محتوى وتفاصيل الدورة -->
	<div class="bb-rl-course-content">
		<div class="bb-rl-course-content-inner">
			<div class="bb-rl-course-main-layout flex">
				<!-- العمود الرئيسي -->
				<div class="bb-rl-course-left-column">
					<!-- وصف ونبذة الدورة -->
					<div class="bb-rl-course-description-box ui-card">
						<div class="ui-card-header">
							<div class="ui-card-title-group">
								<div class="ui-card-badge">
									<span class="dashicons dashicons-text-page"></span>
								</div>
								<div class="ui-card-titles">
									<h2><?php esc_html_e('عن هذه الدورة التدريبية', 'use-ilyes'); ?></h2>
								</div>
							</div>
						</div>
						<div class="ui-card-content bb-rl-course-description">
							<?php the_content(); ?>
						</div>
					</div>

					<!-- المنهج والدروس -->
					<div class="bb-rl-course-curriculum-section">
						<?php
						$curriculum_part = TemplateRouter::locate('parts/curriculum.php');
						if (file_exists($curriculum_part)) {
							include $curriculum_part;
						}
						?>
					</div>

					<!-- معلومات المدرب والمشرف -->
					<div class="bb-rl-course-instructor-box ui-card">
						<div class="ui-card-header">
							<div class="ui-card-title-group">
								<div class="ui-card-badge" style="background:#ede9fe; color:#7c3aed;">
									<span class="dashicons dashicons-admin-users"></span>
								</div>
								<div class="ui-card-titles">
									<h2><?php esc_html_e('عن المدرب', 'use-ilyes'); ?></h2>
								</div>
							</div>
						</div>
						<div class="ui-card-content">
							<?php
							$author_id   = (int) get_post_field('post_author', $course_id);
							$author_name = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($author_id) : get_the_author_meta('display_name', $author_id);
							$author_bio  = get_the_author_meta('description', $author_id);
							$author_url  = function_exists('bp_core_get_user_domain') ? bp_core_get_user_domain($author_id) : get_author_posts_url($author_id);
							?>
							<div class="bb-rl-instructor-profile flex">
								<div class="bb-rl-instructor-avatar">
									<a href="<?php echo esc_url($author_url); ?>">
										<?php
										if (function_exists('bp_core_fetch_avatar')) {
											echo bp_core_fetch_avatar([
												'item_id' => $author_id,
												'html'    => true,
												'type'    => 'full',
											]);
										} else {
											echo get_avatar($author_id, 80);
										}
										?>
									</a>
								</div>
								<div class="bb-rl-instructor-info">
									<h3 class="bb-rl-instructor-name">
										<a href="<?php echo esc_url($author_url); ?>"><?php echo esc_html($author_name); ?></a>
									</h3>
									<p class="bb-rl-instructor-bio">
										<?php echo !empty($author_bio) ? nl2br(esc_html($author_bio)) : esc_html__('مدرب معتمد ومتخصص في منصة الأكاديمية.', 'use-ilyes'); ?>
									</p>
								</div>
							</div>
						</div>
					</div>

					<!-- قسم التقييمات والتعليقات -->
					<div class="bb-rl-course-content-comments">
						<?php
						if (comments_open() || get_comments_number()) {
							comments_template();
						}
						?>
					</div>
				</div>

				<!-- العمود الجانبي (صندوق الشراء والتسجيل والمعلومات) -->
				<div class="bb-rl-course-right-column">
					<?php
					$enroll_part = TemplateRouter::locate('parts/enroll-box.php');
					if (file_exists($enroll_part)) {
						include $enroll_part;
					}
					?>
				</div>
			</div>
		</div>
	</div>
</div>
