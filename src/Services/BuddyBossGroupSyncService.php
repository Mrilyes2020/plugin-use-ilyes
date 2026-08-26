<?php
/**
 * خدمة المزامنة التلقائية مع مجتمعات ومجموعات BuddyBoss (BuddyBoss Auto-Group Sync Service).
 *
 * تتولى:
 * 1. ربط كل دورة تدريبية بمجموعة نقاش محددة في BuddyBoss.
 * 2. إلحاق الطالب تلقائياً بمجموعة الدورة فور تسجيله فيها (Auto-Join Course Group).
 * 3. نشر إنجازات وتخريج الطلاب تلقائياً في موجز النشاط الاجتماعي (BuddyBoss Activity Feed).
 * 4. ميتابوكس في شاشة تحرير الدورة للربط أو الإنشاء التلقائي للمجموعات.
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class BuddyBossGroupSyncService {

	private const OPTION_KEY = 'use_ilyes_buddyboss_settings';

	/**
	 * تسجيل hooks الخدمة.
	 */
	public function register(): void {
		// 1. ميتابوكس ربط الدورة بالمجموعة
		add_action('add_meta_boxes', [$this, 'register_course_group_metabox']);
		add_action('save_post', [$this, 'save_course_group_meta'], 10, 2);

		// 2. الانضمام التلقائي للمجموعة عند التسجيل في الدورة
		add_action('tutor_after_enrolled', [$this, 'auto_join_group_on_enrollment'], 10, 2);

		// 3. نشر الإنجاز في النشاط الاجتماعي عند صدور الشهادة أو إكمال الدورة
		add_action('use_ilyes_certificate_issued', [$this, 'post_certificate_activity_to_buddyboss'], 10, 3);

		// 4. AJAX: إنشاء مجموعة BuddyBoss تلقائية للدورة
		add_action('wp_ajax_use_ilyes_create_buddyboss_group', [$this, 'ajax_create_group_for_course']);
	}

	/**
	 * هل منصة BuddyBoss ومكون المجموعات نشط؟
	 */
	public static function is_buddyboss_active(): bool {
		return function_exists('groups_get_group') && function_exists('groups_join_group');
	}

	/**
	 * الإعدادات الافتراضية.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'auto_join_groups'     => true,
			'auto_leave_on_cancel' => false,
			'post_cert_activity'   => true,
		];
	}

	/**
	 * جلب إعدادات BuddyBoss.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option(self::OPTION_KEY, []);
		return wp_parse_args($saved, self::defaults());
	}

	/* ---------------------------------------------------------------
	 * Metabox
	 * ------------------------------------------------------------- */

	/**
	 * تسجيل صندوق الميتابوكس في شاشة تحرير الدورة.
	 */
	public function register_course_group_metabox(): void {
		if (!self::is_buddyboss_active()) {
			return;
		}

		add_meta_box(
			'use_ilyes_course_buddyboss_group_box',
			__('مجموعة مجتمع BuddyBoss (مجموعة النقاش)', 'use-ilyes'),
			[$this, 'render_course_group_metabox'],
			'courses',
			'side',
			'default'
		);
	}

	/**
	 * عرض محتوى الميتابوكس.
	 *
	 * @param \WP_Post $post
	 */
	public function render_course_group_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_bb_group_nonce', 'use_ilyes_bb_group_nonce_field');

		$selected_group_id = (int) get_post_meta($post->ID, '_use_ilyes_buddyboss_group_id', true);

		// جلب مجموعات BuddyBoss
		$groups = function_exists('groups_get_groups') ? groups_get_groups(['per_page' => 100])['groups'] ?? [] : [];

		?>
		<div style="margin-top: 5px;">
			<label for="use_ilyes_bb_group_id" style="display:block; font-size:12px; margin-bottom:5px; color:#64748b;">
				<?php esc_html_e('اختر مجموعة ينضم إليها الطلاب تلقائياً:', 'use-ilyes'); ?>
			</label>
			<select name="use_ilyes_buddyboss_group_id" id="use_ilyes_bb_group_id" style="width:100%;">
				<option value="0"><?php esc_html_e('— بدون مجموعة نقاش —', 'use-ilyes'); ?></option>
				<?php foreach ($groups as $group) : ?>
					<option value="<?php echo esc_attr((string) $group->id); ?>" <?php selected($selected_group_id, (int) $group->id); ?>>
						<?php echo esc_html($group->name); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p style="font-size:11px; color:#64748b; margin-top:8px; line-height:1.5;">
				<?php esc_html_e('عند تسجيل أي طالب في هذه الدورة، سينضم تلقائياً إلى المجموعة المختارة لمناقشة الدروس.', 'use-ilyes'); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * حفظ بيانات الميتابوكس.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_course_group_meta(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['use_ilyes_bb_group_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['use_ilyes_bb_group_nonce_field'])), 'use_ilyes_bb_group_nonce')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$group_id = absint($_POST['use_ilyes_buddyboss_group_id'] ?? 0);
		if ($group_id > 0) {
			update_post_meta($post_id, '_use_ilyes_buddyboss_group_id', $group_id);
		} else {
			delete_post_meta($post_id, '_use_ilyes_buddyboss_group_id');
		}
	}

	/* ---------------------------------------------------------------
	 * Auto-Join & Activity Sync
	 * ------------------------------------------------------------- */

	/**
	 * إلحاق الطالب تلقائياً بالمجموعة عند التسجيل في الدورة.
	 *
	 * @param int $course_id
	 * @param int $student_id
	 */
	public function auto_join_group_on_enrollment(int $course_id, int $student_id): void {
		if (!self::is_buddyboss_active()) {
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['auto_join_groups'])) {
			return;
		}

		$group_id = (int) get_post_meta($course_id, '_use_ilyes_buddyboss_group_id', true);
		if ($group_id <= 0) {
			return;
		}

		// التحقق هل الطالب منضم مسبقاً
		if (!groups_is_user_member($student_id, $group_id)) {
			groups_join_group($group_id, $student_id);
		}
	}

	/**
	 * نشر إنجاز إتمام الدورة والشهادة في موجز النشاط الاجتماعي.
	 *
	 * @param int $cert_id
	 * @param int $student_id
	 * @param int $course_id
	 */
	public function post_certificate_activity_to_buddyboss(int $cert_id, int $student_id, int $course_id): void {
		if (!function_exists('bp_activity_add')) {
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['post_cert_activity'])) {
			return;
		}

		$student = get_userdata($student_id);
		$course  = get_post($course_id);

		if (!$student || !$course) {
			return;
		}

		$student_link = function_exists('bp_core_get_userlink') ? bp_core_get_userlink($student_id) : $student->display_name;
		$course_title = esc_html($course->post_title);
		$course_url   = esc_url(get_permalink($course_id));

		$action = sprintf(
			/* translators: 1: Student link, 2: Course URL, 3: Course Title */
			__('🎓 أتم %1$s بنجاح متطلبات دورة <a href="%2$s"><strong>%3$s</strong></a> وحصل على الشهادة المعتمدة!', 'use-ilyes'),
			$student_link,
			$course_url,
			$course_title
		);

		bp_activity_add([
			'user_id'   => $student_id,
			'component' => 'course',
			'type'      => 'course_completed',
			'action'    => $action,
			'item_id'   => $course_id,
			'privacy'   => 'public',
		]);
	}
}
