<?php
/**
 * خدمة التفاعلات التعبيرية المستقلة للأنشطة (Independent Activity Reactions Service).
 *
 * تطبيق مستقل 100% مبني بالكامل من الصفر لإتاحة تفاعلات الإيموجي للمستخدمين على المنشورات عبر REST API.
 * لا يعتمد على، لا يستورد، ولا يستدعي أي كود أو فلاتر أو كلاسات من BuddyBoss Pro أو أي منتج تجاري آخر.
 *
 * @package UseIlyes\Services
 * @since   1.4.1
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Repositories\ReactionRepository;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class ActivityReactionsService {

	/**
	 * مستودع التفاعلات.
	 */
	private ReactionRepository $repository;

	/**
	 * البناء وتهيئة المستودع.
	 */
	public function __construct(?ReactionRepository $repository = null) {
		$this->repository = $repository ?? new ReactionRepository();
	}

	/**
	 * تسجيل hooks ونقاط REST API.
	 */
	public function register(): void {
		// 1. تسجيل نقاط REST API
		add_action('rest_api_init', [$this, 'register_rest_routes']);

		// 2. تسجيل AJAX Endpoints كبديل متوافق
		add_action('wp_ajax_use_ilyes_toggle_reaction', [$this, 'ajax_toggle_reaction']);
		add_action('wp_ajax_nopriv_use_ilyes_get_reactions', [$this, 'ajax_get_reactions']);

		// 3. تحميل أصول الواجهة
		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

		// 4. حقن شريط التفاعلات في قوالب الأنشطة إن وجدت
		add_action('bp_activity_entry_meta', [$this, 'render_reactions_bar'], 20);
	}

	/**
	 * تسجيل نقاط REST API المستقلة للتفاعلات.
	 */
	public function register_rest_routes(): void {
		register_rest_route('use-ilyes/v1', '/activity/(?P<id>\d+)/react', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [$this, 'rest_toggle_reaction'],
			'permission_callback' => static function (): bool {
				return is_user_logged_in();
			},
			'args'                => [
				'id'       => [
					'validate_callback' => static fn($param) => is_numeric($param),
					'sanitize_callback' => 'absint',
				],
				'reaction' => [
					'required'          => true,
					'sanitize_callback' => 'sanitize_key',
				],
			],
		]);

		register_rest_route('use-ilyes/v1', '/activity/(?P<id>\d+)/reactions', [
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => [$this, 'rest_get_reactions'],
			'permission_callback' => '__return_true',
			'args'                => [
				'id' => [
					'validate_callback' => static fn($param) => is_numeric($param),
					'sanitize_callback' => 'absint',
				],
			],
		]);
	}

	/**
	 * معالجة طلب REST API لتبديل التفاعل.
	 */
	public function rest_toggle_reaction(WP_REST_Request $request): WP_REST_Response {
		$activity_id = absint($request->get_param('id'));
		$reaction    = sanitize_key($request->get_param('reaction'));
		$user_id     = get_current_user_id();

		$result = $this->repository->toggle_reaction($activity_id, $user_id, $reaction);

		return new WP_REST_Response([
			'success' => true,
			'data'    => $result,
		], 200);
	}

	/**
	 * معالجة طلب REST API لجلب إحصائيات التفاعلات.
	 */
	public function rest_get_reactions(WP_REST_Request $request): WP_REST_Response {
		$activity_id = absint($request->get_param('id'));
		$counts      = $this->repository->get_counts($activity_id);
		$user_id     = get_current_user_id();
		$my_reaction = $user_id ? $this->repository->get_user_reaction($activity_id, $user_id) : null;

		return new WP_REST_Response([
			'success' => true,
			'data'    => [
				'activity_id'      => $activity_id,
				'counts'           => $counts,
				'current_reaction' => $my_reaction,
			],
		], 200);
	}

	/**
	 * معالجة AJAX لتبديل التفاعل.
	 */
	public function ajax_toggle_reaction(): void {
		check_ajax_referer('use_ilyes_reactions_nonce', 'nonce');

		if (!is_user_logged_in()) {
			wp_send_json_error(['message' => __('غير مصرح.', 'use-ilyes')], 403);
		}

		$activity_id = isset($_POST['activity_id']) ? absint($_POST['activity_id']) : 0;
		$reaction    = isset($_POST['reaction']) ? sanitize_key($_POST['reaction']) : 'like';

		if (!$activity_id) {
			wp_send_json_error(['message' => __('معرف المنشور غير صالح.', 'use-ilyes')], 400);
		}

		$user_id = get_current_user_id();
		$result  = $this->repository->toggle_reaction($activity_id, $user_id, $reaction);

		wp_send_json_success($result);
	}

	/**
	 * معالجة AJAX لجلب التفاعلات.
	 */
	public function ajax_get_reactions(): void {
		$activity_id = isset($_GET['activity_id']) ? absint($_GET['activity_id']) : 0;

		if (!$activity_id) {
			wp_send_json_error(['message' => __('معرف غير صالح.', 'use-ilyes')], 400);
		}

		$counts      = $this->repository->get_counts($activity_id);
		$user_id     = get_current_user_id();
		$my_reaction = $user_id ? $this->repository->get_user_reaction($activity_id, $user_id) : null;

		wp_send_json_success([
			'counts'           => $counts,
			'current_reaction' => $my_reaction,
		]);
	}

	/**
	 * تحميل أصول التفاعلات.
	 */
	public function enqueue_assets(): void {
		$version = defined('USE_ILYES_VERSION') ? USE_ILYES_VERSION : '1.4.1';

		wp_enqueue_style(
			'use-ilyes-activity-reactions',
			USE_ILYES_URL . 'assets/css/reactions.css',
			[],
			$version
		);

		wp_enqueue_script(
			'use-ilyes-activity-reactions',
			USE_ILYES_URL . 'assets/js/reactions.js',
			['jquery'],
			$version,
			true
		);

		wp_localize_script('use-ilyes-activity-reactions', 'useIlyesReactions', [
			'rootUrl'     => esc_url_raw(rest_url('use-ilyes/v1/')),
			'ajaxUrl'     => admin_url('admin-ajax.php'),
			'nonce'       => wp_create_nonce('use_ilyes_reactions_nonce'),
			'restNonce'   => wp_create_nonce('wp_rest'),
			'isLoggedIn'  => is_user_logged_in(),
			'currentUserId' => get_current_user_id(),
			'emojis'      => [
				'like'  => ['icon' => '👍', 'label' => __('أعجبني', 'use-ilyes')],
				'love'  => ['icon' => '❤️', 'label' => __('أحببته', 'use-ilyes')],
				'haha'  => ['icon' => '😂', 'label' => __('أضحكني', 'use-ilyes')],
				'wow'   => ['icon' => '😮', 'label' => __('أدهشني', 'use-ilyes')],
				'sad'   => ['icon' => '😢', 'label' => __('أحزنني', 'use-ilyes')],
				'angry' => ['icon' => '😡', 'label' => __('أغضبني', 'use-ilyes')],
			],
		]);
	}

	/**
	 * عرض شريط التفاعلات أسفل عنصر النشاط.
	 */
	public function render_reactions_bar(): void {
		$activity_id = function_exists('bp_get_activity_id') ? (int) bp_get_activity_id() : 0;
		if (!$activity_id) {
			return;
		}

		$user_id     = get_current_user_id();
		$my_reaction = $user_id ? $this->repository->get_user_reaction($activity_id, $user_id) : null;
		$counts      = $this->repository->get_counts($activity_id);
		$total_count = array_sum($counts);

		$emojis = [
			'like'  => ['icon' => '👍', 'label' => __('أعجبني', 'use-ilyes')],
			'love'  => ['icon' => '❤️', 'label' => __('أحببته', 'use-ilyes')],
			'haha'  => ['icon' => '😂', 'label' => __('أضحكني', 'use-ilyes')],
			'wow'   => ['icon' => '😮', 'label' => __('أدهشني', 'use-ilyes')],
			'sad'   => ['icon' => '😢', 'label' => __('أحزنني', 'use-ilyes')],
			'angry' => ['icon' => '😡', 'label' => __('أغضبني', 'use-ilyes')],
		];

		echo '<div class="use-ilyes-reactions-container" data-activity-id="' . esc_attr((string) $activity_id) . '">';
		echo '  <div class="use-ilyes-reaction-trigger-wrap">';
		echo '    <button type="button" class="use-ilyes-reaction-btn ' . ($my_reaction ? 'has-reacted' : '') . '" data-current="' . esc_attr((string) $my_reaction) . '">';
		if ($my_reaction && isset($emojis[$my_reaction])) {
			echo '      <span class="reaction-icon">' . esc_html($emojis[$my_reaction]['icon']) . '</span> ';
			echo '      <span class="reaction-label">' . esc_html($emojis[$my_reaction]['label']) . '</span>';
		} else {
			echo '      <span class="reaction-icon">👍</span> ';
			echo '      <span class="reaction-label">' . esc_html__('تفاعل', 'use-ilyes') . '</span>';
		}
		if ($total_count > 0) {
			echo '      <span class="reaction-total-badge">' . esc_html((string) $total_count) . '</span>';
		}
		echo '    </button>';

		// Popup Menu with Emojis
		echo '    <div class="use-ilyes-reaction-popup">';
		foreach ($emojis as $key => $info) {
			echo '      <button type="button" class="use-ilyes-reaction-option ' . ($my_reaction === $key ? 'active' : '') . '" data-reaction="' . esc_attr($key) . '" title="' . esc_attr($info['label']) . '">';
			echo '        <span class="emoji">' . esc_html($info['icon']) . '</span>';
			echo '      </button>';
		}
		echo '    </div>';
		echo '  </div>';
		echo '</div>';
	}
}
