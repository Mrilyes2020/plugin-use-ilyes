<?php
/**
 * ReadyLaunch Course Curriculum Accordion for Tutor LMS Single Course.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;

defined('ABSPATH') || exit;

$course_id   = get_the_ID();
$topics      = Data::get_curriculum($course_id);
$is_enrolled = Data::is_enrolled($course_id);
$is_public   = function_exists('tutor_utils') && \TUTOR\Course_List::is_public($course_id);
?>

<div id="tutor-course-curriculum" class="bb-rl-curriculum-wrap">
	<div class="bb-rl-section-header flex">
		<h3 class="bb-rl-section-title">
			<span class="dashicons dashicons-list-view"></span>
			<?php esc_html_e('منهج ومحتويات الدورة', 'use-ilyes'); ?>
		</h3>
		<span class="bb-rl-curriculum-summary">
			<?php
			$lesson_count = Data::get_lesson_count($course_id);
			/* translators: %d: number of lessons */
			printf(esc_html(_n('%d درس', '%d دروس', $lesson_count, 'use-ilyes')), $lesson_count);
			?>
		</span>
	</div>

	<?php if (empty($topics)) : ?>
		<div class="ui-notice ui-notice-info">
			<p><?php esc_html_e('لم تتم إضافة دروس في هذا المنهج بعد.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div class="bb-rl-accordion">
			<?php foreach ($topics as $index => $topic) : ?>
				<?php
				$topic_id    = (int) ($topic->topic_id ?? $topic->ID ?? 0);
				$topic_title = $topic->topic_title ?? $topic->post_title ?? '';
				$contents    = function_exists('tutor_utils') ? tutor_utils()->get_course_contents_by_topic($topic_id) : [];
				?>
				<div class="bb-rl-accordion-item <?php echo 0 === $index ? 'is-open' : ''; ?>">
					<div class="bb-rl-accordion-header flex">
						<div class="bb-rl-topic-title-group flex">
							<span class="bb-rl-topic-badge"><?php echo esc_html((string) ($index + 1)); ?></span>
							<h4 class="bb-rl-topic-title"><?php echo esc_html($topic_title); ?></h4>
						</div>
						<div class="bb-rl-topic-meta flex">
							<span class="bb-rl-topic-lessons-count">
								<?php
								$items_count = is_array($contents) ? count($contents) : 0;
								/* translators: %d: number of items */
								printf(esc_html(_n('%d عنصر', '%d عناصر', $items_count, 'use-ilyes')), $items_count);
								?>
							</span>
							<span class="dashicons dashicons-arrow-down-alt2 bb-rl-accordion-icon"></span>
						</div>
					</div>

					<div class="bb-rl-accordion-content" style="<?php echo 0 === $index ? 'display: block;' : 'display: none;'; ?>">
						<?php if (empty($contents)) : ?>
							<p class="bb-rl-empty-topic"><?php esc_html_e('لا توجد دروس في هذا القسم.', 'use-ilyes'); ?></p>
						<?php else : ?>
							<ul class="bb-rl-lesson-list">
								<?php foreach ($contents as $item) : ?>
									<?php
									$item_id        = (int) ($item->ID ?? $item->item_id ?? 0);
									$item_type      = $item->post_type ?? '';
									$item_title     = get_the_title($item_id);
									$is_preview     = (bool) get_post_meta($item_id, '_is_preview', true);
									$can_access     = $is_enrolled || $is_public || $is_preview;
									$item_permalink = $can_access ? get_permalink($item_id) : '#';

									// أيقونة حسب نوع المحتوى
									$icon_class = 'dashicons-media-text';
									if ('tutor_quiz' === $item_type) {
										$icon_class = 'dashicons-clipboard';
									} elseif ('tutor_assignments' === $item_type) {
										$icon_class = 'dashicons-edit';
									} elseif (function_exists('tutor_utils') && tutor_utils()->has_video_in_single($item_id)) {
										$icon_class = 'dashicons-video-alt3';
									}
									?>
									<li class="bb-rl-lesson-item flex <?php echo $can_access ? 'is-accessible' : 'is-locked'; ?>">
										<div class="bb-rl-lesson-left flex">
											<span class="dashicons <?php echo esc_attr($icon_class); ?> bb-rl-item-icon"></span>
											<?php if ($can_access) : ?>
												<a href="<?php echo esc_url($item_permalink); ?>" class="bb-rl-lesson-link">
													<?php echo esc_html($item_title); ?>
												</a>
											<?php else : ?>
												<span class="bb-rl-lesson-locked-title">
													<?php echo esc_html($item_title); ?>
												</span>
											<?php endif; ?>
										</div>

										<div class="bb-rl-lesson-right flex">
											<?php if ($is_preview && !$is_enrolled) : ?>
												<span class="ui-badge ui-badge-info" style="background:#e0f2fe; color:#0369a1; padding:2px 8px; border-radius:4px; font-size:11px;">
													<?php esc_html_e('معاينة مجانية', 'use-ilyes'); ?>
												</span>
											<?php endif; ?>

											<?php if (!$can_access) : ?>
												<span class="dashicons dashicons-lock bb-rl-lock-icon" title="<?php esc_attr_e('مغلق للمسجلين فقط', 'use-ilyes'); ?>"></span>
											<?php else : ?>
												<span class="dashicons dashicons-arrow-left-alt2 bb-rl-play-icon"></span>
											<?php endif; ?>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
