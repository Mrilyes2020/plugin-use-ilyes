<?php
/**
 * ReadyLaunch Secondary Header for Tutor LMS Course Archive.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\ReadyLaunch\Data;

defined('ABSPATH') || exit;

global $wp_query;
$total_courses = $wp_query->found_posts ?? 0;
$categories    = get_terms(['taxonomy' => 'course-category', 'hide_empty' => true]);
$current_cat   = get_query_var('course-category') ?: (isset($_GET['course-category']) ? sanitize_text_field($_GET['course-category']) : ''); // phpcs:ignore
$search_query  = get_search_query() ?: (isset($_GET['keyword']) ? sanitize_text_field($_GET['keyword']) : ''); // phpcs:ignore
?>

<div class="bb-rl-secondary-header">
	<div class="bb-rl-container-inner flex">
		<div class="bb-rl-secondary-header-left flex">
			<div class="bb-rl-courses-count">
				<?php
				/* translators: %d: total courses count */
				printf(esc_html(_n('%d دورة تدريبية', '%d دورات تدريبية', (int) $total_courses, 'use-ilyes')), (int) $total_courses);
				?>
			</div>
		</div>

		<div class="bb-rl-secondary-header-right flex">
			<!-- فلتر التصنيفات والبحث -->
			<div class="bb-rl-filter-form">
				<form method="get" action="<?php echo esc_url(get_post_type_archive_link('courses') ?: home_url('/courses/')); ?>" class="flex">
					<?php if (!empty($categories) && !is_wp_error($categories)) : ?>
						<select name="course-category" class="bb-rl-select" onchange="this.form.submit()">
							<option value=""><?php esc_html_e('جميع التصنيفات', 'use-ilyes'); ?></option>
							<?php foreach ($categories as $cat) : ?>
								<option value="<?php echo esc_attr($cat->slug); ?>" <?php selected($current_cat, $cat->slug); ?>>
									<?php echo esc_html($cat->name); ?> (<?php echo esc_html((string) $cat->count); ?>)
								</option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>

					<div class="bb-rl-search-wrap">
						<input type="search" name="s" value="<?php echo esc_attr($search_query); ?>" placeholder="<?php esc_attr_e('ابحث عن دورة...', 'use-ilyes'); ?>" class="bb-rl-search-input" />
						<button type="submit" class="bb-rl-search-btn" aria-label="<?php esc_attr_e('بحث', 'use-ilyes'); ?>">
							<span class="dashicons dashicons-search"></span>
						</button>
					</div>
				</form>
			</div>

			<!-- أزرار تبديل نمط العرض Grid / List -->
			<div class="bb-rl-view-switcher flex">
				<button type="button" class="bb-rl-view-btn bb-rl-view-btn--grid is-active" data-view="grid" title="<?php esc_attr_e('عرض شبكي', 'use-ilyes'); ?>">
					<i class="bb-icons-rl-squares-four dashicons dashicons-grid-view"></i>
				</button>
				<button type="button" class="bb-rl-view-btn bb-rl-view-btn--list" data-view="list" title="<?php esc_attr_e('عرض قائمة', 'use-ilyes'); ?>">
					<i class="bb-icons-rl-rows dashicons dashicons-list-view"></i>
				</button>
			</div>
		</div>
	</div>
</div>
