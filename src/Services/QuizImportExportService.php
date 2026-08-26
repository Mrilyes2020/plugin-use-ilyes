<?php
/**
 * خدمة تصدير واستيراد الاختبارات (Quiz Import & Export Service).
 *
 * تتولى:
 * 1. تصدير أي اختبار بكافة أسئلته وخياراته وإعداداته إلى ملف JSON قياسي.
 * 2. استيراد ملفات JSON للاختبارات وتركيبها مباشرة داخل أي دورة أو موضوع (Topic).
 * 3. دعم كافة أنواع الأسئلة (الأساسية والمتقدمة) مع خيارات الترتيب والدرجات.
 *
 * @package UseIlyes\Services
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class QuizImportExportService {

	/**
	 * تسجيل hooks الخدمة.
	 */
	public function register(): void {
		if (is_admin()) {
			add_action('admin_menu', [$this, 'register_admin_menu'], 35);
			add_action('admin_post_use_ilyes_export_quiz', [$this, 'handle_export']);
			add_action('admin_post_use_ilyes_import_quiz', [$this, 'handle_import']);
			add_action('wp_ajax_use_ilyes_get_course_quizzes_and_topics', [$this, 'ajax_get_course_quizzes_and_topics']);
		}
	}

	/**
	 * تسجيل الصفحة في القائمة الجانبية للإدارة.
	 */
	public function register_admin_menu(): void {
		add_submenu_page(
			'use-ilyes',
			__('استيراد/تصدير الاختبارات', 'use-ilyes'),
			__('تصدير/استيراد الاختبارات', 'use-ilyes'),
			'edit_posts',
			'use-ilyes-quiz-tools',
			[$this, 'render_page']
		);
	}

	/**
	 * عرض صفحة تصدير واستيراد الاختبارات.
	 */
	public function render_page(): void {
		if (!current_user_can('edit_posts')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		// جلب الدورات المتاحة للمستخدم
		$args = [
			'post_type'      => 'courses',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		];

		if (!current_user_can('manage_options')) {
			$args['author'] = get_current_user_id();
		}

		$courses = get_posts($args);

		require USE_ILYES_PATH . 'templates/admin/quiz-import-export.php';
	}

	/**
	 * AJAX: جلب اختبارات وموضوعات الدورة المحددة.
	 */
	public function ajax_get_course_quizzes_and_topics(): void {
		check_ajax_referer('use_ilyes_quiz_tools_nonce', 'nonce');

		if (!current_user_can('edit_posts')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$course_id = absint($_GET['course_id'] ?? 0);
		if ($course_id <= 0) {
			wp_send_json_error(['message' => __('معرف الدورة غير صحيح.', 'use-ilyes')]);
		}

		// جلب مواضيع الدورة (Topics)
		$topics = get_posts([
			'post_type'      => 'topics',
			'post_status'    => 'publish',
			'post_parent'    => $course_id,
			'posts_per_page' => 100,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		]);

		$topic_ids   = wp_list_pluck($topics, 'ID');
		$topic_ids[] = $course_id; // دعم الاختبارات المرتبطة مباشرة بالدورة

		// جلب الاختبارات التابعة للمواضيع أو الدورة
		$quizzes = get_posts([
			'post_type'      => 'tutor_quiz',
			'post_status'    => ['publish', 'draft', 'private'],
			'post_parent__in'=> $topic_ids,
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		$formatted_quizzes = array_map(function ($q) {
			return ['id' => $q->ID, 'title' => $q->post_title];
		}, $quizzes);

		$formatted_topics = array_map(function ($t) {
			return ['id' => $t->ID, 'title' => $t->post_title];
		}, $topics);

		wp_send_json_success([
			'quizzes' => $formatted_quizzes,
			'topics'  => $formatted_topics,
		]);
	}

	/**
	 * معالجة تصدير الاختبار إلى ملف JSON.
	 */
	public function handle_export(): void {
		check_admin_referer('use_ilyes_export_quiz_action', 'export_nonce');

		if (!current_user_can('edit_posts')) {
			wp_die(esc_html__('ليس لديك صلاحية لتصدير الاختبارات.', 'use-ilyes'));
		}

		$quiz_id = absint($_POST['quiz_id'] ?? 0);
		$quiz    = get_post($quiz_id);

		if (!$quiz || 'tutor_quiz' !== $quiz->post_type) {
			wp_die(esc_html__('الاختبار المحدد غير صالح.', 'use-ilyes'));
		}

		global $wpdb;

		// جلب إعدادات الاختبار من postmeta
		$quiz_options = get_post_meta($quiz_id, 'tutor_quiz_option', true);

		// جلب الأسئلة المرتبطة بالاختبار
		$questions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}tutor_quiz_questions WHERE quiz_id = %d ORDER BY question_order ASC",
				$quiz_id
			),
			ARRAY_A
		);

		$export_questions = [];

		if (!empty($questions)) {
			foreach ($questions as $q) {
				$question_id = (int) $q['question_id'];

				// جلب الإجابات التابعة لكل سؤال
				$answers = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$wpdb->prefix}tutor_quiz_question_answers WHERE belongs_question_id = %d ORDER BY answer_order ASC",
						$question_id
					),
					ARRAY_A
				);

				$export_questions[] = [
					'question_title'       => $q['question_title'],
					'question_description' => $q['question_description'],
					'question_type'        => $q['question_type'],
					'question_mark'        => $q['question_mark'],
					'question_settings'    => maybe_unserialize($q['question_settings']),
					'question_order'       => $q['question_order'],
					'answers'              => array_map(function ($a) {
						return [
							'answer_title'          => $a['answer_title'],
							'belongs_question_type' => $a['belongs_question_type'],
							'is_correct'            => $a['is_correct'],
							'image_id'              => 0, // تجنب نقل معرفات صور غير مطابقة
							'answer_two_gap'        => $a['answer_two_gap'] ?? '',
							'answer_view_format'    => $a['answer_view_format'] ?? '',
							'answer_settings'       => maybe_unserialize($a['answer_settings']),
							'answer_order'          => $a['answer_order'],
						];
					}, $answers),
				];
			}
		}

		$export_data = [
			'generator'   => 'Use Ilyes Quiz Engine',
			'version'     => '1.2.0',
			'exported_at' => current_time('mysql', true),
			'quiz'        => [
				'title'       => $quiz->post_title,
				'content'     => $quiz->post_content,
				'options'     => maybe_unserialize($quiz_options),
				'questions'   => $export_questions,
			],
		];

		$filename = 'quiz-' . sanitize_title($quiz->post_title) . '-' . gmdate('Ymd-His') . '.json';

		// إرسال الملف للتحميل
		nocache_headers();
		header('Content-Type: application/json; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Expires: 0');
		header('Pragma: no-cache');

		echo wp_json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		exit;
	}

	/**
	 * معالجة استيراد الاختبار من ملف JSON.
	 */
	public function handle_import(): void {
		check_admin_referer('use_ilyes_import_quiz_action', 'import_nonce');

		if (!current_user_can('edit_posts')) {
			wp_die(esc_html__('ليس لديك صلاحية لاستيراد الاختبارات.', 'use-ilyes'));
		}

		$course_id = absint($_POST['import_course_id'] ?? 0);
		$topic_id  = absint($_POST['import_topic_id'] ?? 0);

		if ($course_id <= 0) {
			wp_die(esc_html__('يرجى تحديد الدورة المستهدفة للاستيراد.', 'use-ilyes'));
		}

		// إذا لم يتم تحديد Topic، إنشاء موضوع افتراضي للاختبار
		if ($topic_id <= 0) {
			$topic_id = wp_insert_post([
				'post_type'   => 'topics',
				'post_title'  => __('اختبارات مستوردة', 'use-ilyes'),
				'post_status' => 'publish',
				'post_parent' => $course_id,
				'post_author' => get_current_user_id(),
			]);
		}

		if (empty($_FILES['quiz_json_file']['tmp_name'])) {
			wp_die(esc_html__('يرجى اختيار ملف JSON صالح للاستيراد.', 'use-ilyes'));
		}

		$file_content = file_get_contents($_FILES['quiz_json_file']['tmp_name']);
		if (empty($file_content)) {
			wp_die(esc_html__('الملف فارغ أو غير مقروء.', 'use-ilyes'));
		}

		$json = json_decode($file_content, true);
		if (!is_array($json) || empty($json['quiz']['title'])) {
			wp_die(esc_html__('هيكل ملف JSON غير صحيح أو لا يحتوي على بيانات اختبار صالحة.', 'use-ilyes'));
		}

		global $wpdb;

		$quiz_info = $json['quiz'];

		// 1. إنشاء CPT الاختبار
		$new_quiz_id = wp_insert_post([
			'post_type'    => 'tutor_quiz',
			'post_title'   => sanitize_text_field($quiz_info['title']),
			'post_content' => wp_kses_post($quiz_info['content'] ?? ''),
			'post_status'  => 'publish',
			'post_parent'  => $topic_id,
			'post_author'  => get_current_user_id(),
		]);

		if (!$new_quiz_id || is_wp_error($new_quiz_id)) {
			wp_die(esc_html__('فشل إنشاء الاختبار في قاعدة البيانات.', 'use-ilyes'));
		}

		// 2. حفظ إعدادات الاختبار
		if (!empty($quiz_info['options'])) {
			update_post_meta($new_quiz_id, 'tutor_quiz_option', $quiz_info['options']);
		}

		// 3. إدراج الأسئلة والإجابات
		$questions = $quiz_info['questions'] ?? [];
		$inserted_questions = 0;

		foreach ($questions as $q) {
			$q_title = sanitize_text_field($q['question_title'] ?? '');
			$q_desc  = wp_kses_post($q['question_description'] ?? '');
			$q_type  = sanitize_key($q['question_type'] ?? 'single_choice');
			$q_mark  = (float) ($q['question_mark'] ?? 1.0);
			$q_order = absint($q['question_order'] ?? $inserted_questions + 1);
			$q_sett  = maybe_serialize($q['question_settings'] ?? []);

			$wpdb->insert(
				$wpdb->prefix . 'tutor_quiz_questions',
				[
					'quiz_id'              => $new_quiz_id,
					'question_title'       => $q_title,
					'question_description' => $q_desc,
					'question_type'        => $q_type,
					'question_mark'        => $q_mark,
					'question_settings'    => $q_sett,
					'question_order'       => $q_order,
				],
				['%d', '%s', '%s', '%s', '%f', '%s', '%d']
			);

			$new_question_id = (int) $wpdb->insert_id;
			if ($new_question_id <= 0) {
				continue;
			}

			$inserted_questions++;

			// إدراج إجابات السؤال
			$answers = $q['answers'] ?? [];
			$ans_order = 1;
			foreach ($answers as $a) {
				$wpdb->insert(
					$wpdb->prefix . 'tutor_quiz_question_answers',
					[
						'belongs_question_id'   => $new_question_id,
						'belongs_question_type' => sanitize_key($a['belongs_question_type'] ?? $q_type),
						'answer_title'          => wp_kses_post($a['answer_title'] ?? ''),
						'is_correct'            => absint($a['is_correct'] ?? 0),
						'image_id'              => 0,
						'answer_two_gap'        => sanitize_text_field($a['answer_two_gap'] ?? ''),
						'answer_view_format'    => sanitize_text_field($a['answer_view_format'] ?? ''),
						'answer_settings'       => maybe_serialize($a['answer_settings'] ?? []),
						'answer_order'          => absint($a['answer_order'] ?? $ans_order++),
					],
					['%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%d']
				);
			}
		}

		$redirect_url = add_query_arg(
			['import_success' => '1', 'quiz_id' => $new_quiz_id, 'q_count' => $inserted_questions],
			admin_url('admin.php?page=use-ilyes-quiz-tools')
		);

		wp_safe_redirect($redirect_url);
		exit;
	}
}
