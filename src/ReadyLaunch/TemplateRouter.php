<?php
/**
 * موجه ومحدد قوالب ReadyLaunch لصفحات Tutor LMS.
 *
 * يستولي على رسم محتوى الصفحات عبر هوكات `bb_rl_*` داخل حلقة `layout.php` في BuddyBoss،
 * ويمنع التكرار بحذف الـ callback الافتراضي لـ ReadyLaunch.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class TemplateRouter {

	/**
	 * تسجيل هوكات استيلاء وتوجيه القوالب.
	 */
	public function register(): void {
		add_action('bb_rl_get_template_part_content', [$this, 'render_content'], 5);
		add_action('bb_rl_layout_before_loop', [$this, 'before_loop']);
		add_action('bb_rl_layout_after_loop', [$this, 'after_loop']);
		add_action('bb_rl_layout_no_posts', [$this, 'no_posts']);
	}

	/**
	 * تحديد المسار الحقيقي للقالب مع إمكانية التجاوز من القالب النشط (Child/Parent Theme).
	 *
	 * الترتيب:
	 * 1. wp-content/themes/{child-theme}/use-ilyes/readylaunch/tutor/{file}
	 * 2. wp-content/themes/{parent-theme}/use-ilyes/readylaunch/tutor/{file}
	 * 3. wp-content/plugins/use-ilyes/templates/readylaunch/tutor/{file}
	 *
	 * @param string $template_name اسم ملف القالب.
	 * @return string المسار المطلق للملف.
	 */
	public static function locate(string $template_name): string {
		$template_name = ltrim($template_name, '/');

		$child_theme_path  = get_stylesheet_directory() . '/use-ilyes/readylaunch/tutor/' . $template_name;
		$parent_theme_path = get_template_directory() . '/use-ilyes/readylaunch/tutor/' . $template_name;
		$plugin_path       = USE_ILYES_PATH . 'templates/readylaunch/tutor/' . $template_name;

		if (file_exists($child_theme_path)) {
			$located = $child_theme_path;
		} elseif (file_exists($parent_theme_path)) {
			$located = $parent_theme_path;
		} else {
			$located = $plugin_path;
		}

		return (string) apply_filters('use_ilyes_rl_template_path', $located, $template_name);
	}

	/**
	 * رسم محتوى صفحة Tutor LMS داخل حلقة ReadyLaunch.
	 */
	public function render_content(): void {
		$type = PageDetector::current_type();

		// إذا لم تكن الصفحة من صفحات Tutor LMS المطالب بها، نترك ReadyLaunch يتعامل معها بشكل طبيعي
		if (empty($type)) {
			return;
		}

		// منع تكرار المحتوى: حذف الـ callback الافتراضي لـ ReadyLaunch (أولوية 10)
		if (class_exists('BB_Readylaunch')) {
			$rl_instance = \BB_Readylaunch::instance();
			remove_action('bb_rl_get_template_part_content', [$rl_instance, 'bb_rl_get_template_part_content'], 10);
		}

		switch ($type) {
			case 'archive':
				if (Config::is_feature_enabled('archive')) {
					$template = self::locate('archive-courses.php');
					if (file_exists($template)) {
						include $template;
					}
				}
				break;

			case 'single_course':
				if (Config::is_feature_enabled('single_course')) {
					$template = self::locate('single-course.php');
					if (file_exists($template)) {
						include $template;
					}
				}
				break;

			case 'dashboard':
				if (Config::is_feature_enabled('dashboard')) {
					$template = self::locate('dashboard-tab.php');
					if (file_exists($template)) {
						include $template;
					}
				}
				break;
		}
	}

	/**
	 * ما قبل بدء الحلقة: فتح الحاوية وشبكة كروت الدورات والهيدر الثانوي في صفحة الأرشيف.
	 */
	public function before_loop(): void {
		if (PageDetector::is_course_archive() && Config::is_feature_enabled('archive')) {
			// هيدر ثانوي (Secondary Header)
			$header_part = self::locate('parts/secondary-header.php');
			if (file_exists($header_part)) {
				include $header_part;
			}

			echo '<div class="bb-rl-container-inner">';
			echo '<div class="bb-rl-courses-grid grid bb-rl-courses-grid--tutorlms">';
		}
	}

	/**
	 * ما بعد انتهاء الحلقة: إغلاق الحاوية والشبكة وعرض ترقيم الصفحات (Pagination).
	 */
	public function after_loop(): void {
		if (PageDetector::is_course_archive() && Config::is_feature_enabled('archive')) {
			echo '</div>'; // إغلاق bb-rl-courses-grid
			echo '</div>'; // إغلاق bb-rl-container-inner

			// ترقيم الصفحات بنمط BuddyBoss ReadyLaunch
			echo '<div class="bb-rl-pagination-wrap">';
			the_posts_pagination([
				'mid_size'  => 2,
				'prev_text' => '<i class="bb-icons-rl-caret-left"></i> ' . esc_html__('السابق', 'use-ilyes'),
				'next_text' => esc_html__('التالي', 'use-ilyes') . ' <i class="bb-icons-rl-caret-right"></i>',
			]);
			echo '</div>';
		}
	}

	/**
	 * عند عدم العثور على منشورات/دورات.
	 */
	public function no_posts(): void {
		if (PageDetector::is_course_archive() && Config::is_feature_enabled('archive')) {
			$header_part = self::locate('parts/secondary-header.php');
			if (file_exists($header_part)) {
				include $header_part;
			}

			echo '<div class="bb-rl-container-inner">';
			echo '<div class="bb-rl-no-results ui-card" style="padding: 40px; text-align: center;">';
			echo '<span class="dashicons dashicons-welcome-learn-more" style="font-size: 48px; width: 48px; height: 48px; color: #86868b; margin-bottom: 16px;"></span>';
			echo '<h3>' . esc_html__('لم يتم العثور على أي دورات تدريبية حالياً', 'use-ilyes') . '</h3>';
			echo '<p>' . esc_html__('يرجى التحقق من خيارات البحث والتصنيفات أو المحاولة لاحقاً.', 'use-ilyes') . '</p>';
			echo '</div>';
			echo '</div>';
		}
	}
}
