<?php
/**
 * خدمة دعم المدرسين المتعددين للدورات (Multi-Instructor Service).
 *
 * تتولى:
 * 1. تمكين صاحب الدورة والمدير من إضافة وتعيين مدرسين مساعدين (Co-Instructors) للدورة.
 * 2. منح المدرسين المساعدين صلاحيات إدارة الدروس وتصحيح الواجبات والاختبارات للدورة المعينين بها.
 * 3. عرض بطاقات جميع المدرسين المشاركين في صفحة الدورة بالواجهة الأمامية.
 *
 * @package UseIlyes\Services
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class MultiInstructorService {

	public const META_KEY = '_tutor_course_additional_instructors';

	/**
	 * تسجيل hooks الخدمة.
	 */
	public function register(): void {
		// 1. صناديق الميتابوكس في شاشة تحرير الدورة
		add_action('add_meta_boxes', [$this, 'register_metabox']);
		add_action('save_post_courses', [$this, 'save_course_instructors'], 10, 2);

		// 2. منح صلاحية التحرير للمدرسين المساعدين
		add_filter('user_has_cap', [$this, 'filter_user_capabilities'], 10, 4);

		// 3. عرض المدرسين المساعدين في محتوى صفحة الدورة
		add_filter('the_content', [$this, 'render_additional_instructors_in_content'], 20);

		// 4. AJAX للبحث عن مدرسين
		add_action('wp_ajax_use_ilyes_search_instructors', [$this, 'ajax_search_instructors']);
	}

	/**
	 * تسجيل صندوق المدرسين الإضافيين في صفحة الدورة.
	 */
	public function register_metabox(): void {
		add_meta_box(
			'use_ilyes_multi_instructors_box',
			__('المدرسون المشاركون (Use Ilyes Multi-Instructors)', 'use-ilyes'),
			[$this, 'render_metabox'],
			'courses',
			'side',
			'default'
		);
	}

	/**
	 * عرض الميتابوكس في شاشة تحرير الدورة.
	 *
	 * @param \WP_Post $post
	 */
	public function render_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_multi_instructors_action', 'multi_instructor_nonce');

		$instructor_ids = (array) get_post_meta($post->ID, self::META_KEY, true);
		$instructor_ids = array_filter(array_map('absint', $instructor_ids));

		// جلب بيانات المدرسين الحاليين
		$current_instructors = [];
		if (!empty($instructor_ids)) {
			$current_instructors = get_users(['include' => $instructor_ids]);
		}

		require USE_ILYES_PATH . 'templates/admin/multi-instructor-metabox.php';
	}

	/**
	 * حفظ بيانات المدرسين المشاركين عند حفظ الدورة.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_course_instructors(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['multi_instructor_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['multi_instructor_nonce'])), 'use_ilyes_multi_instructors_action')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$instructors = array_filter(array_map('absint', (array) ($_POST['additional_instructors'] ?? [])));

		// استبعاد صاحب الدورة الأساسي من قائمة الإضافيين
		$instructors = array_diff($instructors, [(int) $post->post_author]);

		if (!empty($instructors)) {
			update_post_meta($post_id, self::META_KEY, array_values($instructors));
		} else {
			delete_post_meta($post_id, self::META_KEY);
		}
	}

	/**
	 * فلترة صلاحيات المدرسين المشاركين لتمكينهم من إدارة محتوى الدورة.
	 *
	 * @param array<string, bool> $allcaps
	 * @param list<string>        $caps
	 * @param array<string, mixed>$args
	 * @param \WP_User            $user
	 * @return array<string, bool>
	 */
	public function filter_user_capabilities(array $allcaps, array $caps, array $args, \WP_User $user): array {
		if (empty($args[0]) || empty($args[2])) {
			return $allcaps;
		}

		$cap     = $args[0];
		$user_id = (int) $user->ID;
		$post_id = (int) $args[2];

		if ('edit_post' !== $cap || $user_id <= 0 || $post_id <= 0) {
			return $allcaps;
		}

		$post = get_post($post_id);
		if (!$post) {
			return $allcaps;
		}

		$course_id = 0;
		if ('courses' === $post->post_type) {
			$course_id = $post->ID;
		} elseif (in_array($post->post_type, ['lesson', 'tutor_quiz', 'tutor_assignments'], true)) {
			$course_id = (int) (function_exists('tutor_utils') ? tutor_utils()->get_course_id_by_subpage($post->ID) : wp_get_post_parent_id($post->ID));
		}

		if ($course_id > 0) {
			$co_instructors = (array) get_post_meta($course_id, self::META_KEY, true);
			if (in_array($user_id, array_map('absint', $co_instructors), true)) {
				$allcaps['edit_post']          = true;
				$allcaps['edit_others_posts']  = true;
				$allcaps['edit_published_posts'] = true;
			}
		}

		return $allcaps;
	}

	/**
	 * عرض بطاقات المدرسين المساعدين في صفحة تفاصيل الدورة.
	 *
	 * @param string $content
	 * @return string
	 */
	public function render_additional_instructors_in_content(string $content): string {
		if (!is_singular('courses') || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$course_id = get_the_ID();
		if (!$course_id) {
			return $content;
		}

		$co_instructors = (array) get_post_meta($course_id, self::META_KEY, true);
		$co_instructors = array_filter(array_map('absint', $co_instructors));

		if (empty($co_instructors)) {
			return $content;
		}

		$instructors = get_users(['include' => $co_instructors]);
		if (empty($instructors)) {
			return $content;
		}

		ob_start();
		?>
		<div class="use-ilyes-co-instructors-section" style="margin: 30px 0; padding: 20px; background: #f9fafb; border-radius: 10px; border: 1px solid #e5e7eb;" dir="rtl">
			<h3 style="margin-top: 0; font-size: 18px; color: #1f2937; border-bottom: 2px solid #e5e7eb; padding-bottom: 8px;">
				<span class="dashicons dashicons-groups" style="vertical-align: middle; color: #3b82f6;"></span>
				<?php esc_html_e('المدرسون المشاركون في هذه الدورة', 'use-ilyes'); ?>
			</h3>
			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 15px;">
				<?php foreach ($instructors as $inst) : ?>
					<div style="display: flex; align-items: center; gap: 12px; background: #ffffff; padding: 12px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
						<?php echo get_avatar($inst->ID, 48, '', '', ['class' => 'style="border-radius:50%;"']); ?>
						<div>
							<h4 style="margin: 0; font-size: 14px; color: #111827; font-weight: 600;"><?php echo esc_html($inst->display_name); ?></h4>
							<p style="margin: 2px 0 0 0; font-size: 12px; color: #6b7280;"><?php esc_html_e('مدرس مشارك', 'use-ilyes'); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		$html = ob_get_clean();

		return $content . $html;
	}

	/**
	 * AJAX: البحث عن مدرسين لإضافتهم.
	 */
	public function ajax_search_instructors(): void {
		check_ajax_referer('use_ilyes_multi_instructors_action', 'nonce');

		if (!current_user_can('edit_posts')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$term = sanitize_text_field(wp_unslash($_GET['term'] ?? ''));

		$users = get_users([
			'search'         => '*' . $term . '*',
			'search_columns' => ['user_login', 'user_nicename', 'user_email', 'display_name'],
			'role__in'       => ['tutor_instructor', 'administrator', 'editor', 'author'],
			'number'         => 15,
			'fields'         => ['ID', 'display_name', 'user_email'],
		]);

		$results = [];
		foreach ($users as $u) {
			$results[] = [
				'id'   => $u->ID,
				'text' => sprintf('%s (%s)', $u->display_name, $u->user_email),
			];
		}

		wp_send_json_success(['results' => $results]);
	}
}
