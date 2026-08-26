<?php
/**
 * طبقة استخراج بيانات وروابط التنقل والشارات التفاعلية.
 *
 * @package UseIlyes\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Navigation;

use UseIlyes\ReadyLaunch\Data as TutorData;

defined('ABSPATH') || exit;

final class NavigationData {

	/**
	 * استخراج عدد الإشعارات غير المقروءة للمستخدم الحالي من BuddyBoss.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_unread_notifications_count(int $user_id = 0): int {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0) {
			return 0;
		}

		if (function_exists('bp_notifications_get_unread_notification_count')) {
			try {
				return (int) bp_notifications_get_unread_notification_count($user_id);
			} catch (\Throwable) {
				return 0;
			}
		}

		return 0;
	}

	/**
	 * استخراج عدد الرسائل المباشرة غير المقروءة للمستخدم الحالي من BuddyBoss.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public static function get_unread_messages_count(int $user_id = 0): int {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0) {
			return 0;
		}

		if (function_exists('messages_get_unread_count')) {
			try {
				return (int) messages_get_unread_count($user_id);
			} catch (\Throwable) {
				return 0;
			}
		}

		return 0;
	}

	/**
	 * استخراج رابط صفحة النشاط الاجتماعي (Activity Feed).
	 *
	 * @return string
	 */
	public static function get_activity_url(): string {
		if (function_exists('bp_get_activity_directory_permalink')) {
			return (string) bp_get_activity_directory_permalink();
		}
		return home_url('/activity/');
	}

	/**
	 * استخراج رابط أرشيف دورات Tutor LMS.
	 *
	 * @return string
	 */
	public static function get_courses_url(): string {
		if (function_exists('tutor_utils')) {
			$page_id = (int) tutor_utils()->get_option('courses_page_id', 0);
			if ($page_id > 0) {
				return (string) get_permalink($page_id);
			}
		}
		$archive_link = get_post_type_archive_link('courses');
		return $archive_link ? (string) $archive_link : home_url('/courses/');
	}

	/**
	 * استخراج رابط لوحة تحكم الطالب في Tutor LMS.
	 *
	 * @return string
	 */
	public static function get_dashboard_url(): string {
		if (function_exists('tutor_utils') && method_exists(tutor_utils(), 'tutor_dashboard_url')) {
			return (string) tutor_utils()->tutor_dashboard_url();
		}
		return home_url('/dashboard/');
	}

	/**
	 * استخراج رابط المجموعات (BuddyBoss Groups).
	 *
	 * @return string
	 */
	public static function get_groups_url(): string {
		if (function_exists('bp_get_groups_directory_permalink')) {
			return (string) bp_get_groups_directory_permalink();
		}
		return home_url('/groups/');
	}

	/**
	 * استخراج رابط المنتديات (Forums).
	 *
	 * @return string
	 */
	public static function get_forums_url(): string {
		if (function_exists('bbp_get_forums_url')) {
			return (string) bbp_get_forums_url();
		}
		if (function_exists('bp_get_forums_directory_permalink')) {
			return (string) bp_get_forums_directory_permalink();
		}
		return home_url('/forums/');
	}

	/**
	 * استخراج رابط الرسائل المباشرة.
	 *
	 * @param int $user_id
	 * @return string
	 */
	public static function get_messages_url(int $user_id = 0): string {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id > 0 && function_exists('bp_core_get_user_domain') && function_exists('bp_get_messages_slug')) {
			return trailingslashit(bp_core_get_user_domain($user_id) . bp_get_messages_slug());
		}
		return home_url('/messages/');
	}

	/**
	 * استخراج رابط الإشعارات.
	 *
	 * @param int $user_id
	 * @return string
	 */
	public static function get_notifications_url(int $user_id = 0): string {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id > 0 && function_exists('bp_core_get_user_domain') && function_exists('bp_get_notifications_slug')) {
			return trailingslashit(bp_core_get_user_domain($user_id) . bp_get_notifications_slug());
		}
		return home_url('/notifications/');
	}

	/**
	 * استخراج رابط الملف الشخصي للمستخدم.
	 *
	 * @param int $user_id
	 * @return string
	 */
	public static function get_profile_url(int $user_id = 0): string {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id > 0) {
			if (function_exists('bp_core_get_user_domain')) {
				return (string) bp_core_get_user_domain($user_id);
			}
			return (string) get_author_posts_url($user_id);
		}
		return wp_login_url();
	}

	/**
	 * بناء قائمة عناصر التنقل الرئيسية مع الشارات الحية.
	 *
	 * @return array<int, array{id: string, title: string, url: string, icon: string, badge: int, active: bool}>
	 */
	public static function get_nav_items(): array {
		$user_id       = get_current_user_id();
		$is_logged_in  = $user_id > 0;
		$notif_count   = $is_logged_in ? self::get_unread_notifications_count($user_id) : 0;
		$msg_count     = $is_logged_in ? self::get_unread_messages_count($user_id) : 0;
		$current_url   = self::get_current_url();

		$items = [
			[
				'id'     => 'feed',
				'title'  => __('آخر الأخبار والنشاط', 'use-ilyes'),
				'url'    => self::get_activity_url(),
				'icon'   => 'dashicons-format-status',
				'badge'  => 0,
				'active' => self::is_url_active(self::get_activity_url(), $current_url),
			],
			[
				'id'     => 'courses',
				'title'  => __('الدورات التعليمية', 'use-ilyes'),
				'url'    => self::get_courses_url(),
				'icon'   => 'dashicons-welcome-learn-more',
				'badge'  => 0,
				'active' => self::is_url_active(self::get_courses_url(), $current_url),
			],
		];

		if ($is_logged_in) {
			$items[] = [
				'id'     => 'dashboard',
				'title'  => __('لوحة التحكم والتعلّم', 'use-ilyes'),
				'url'    => self::get_dashboard_url(),
				'icon'   => 'dashicons-dashboard',
				'badge'  => 0,
				'active' => self::is_url_active(self::get_dashboard_url(), $current_url),
			];
		}

		if (function_exists('bp_is_active') && bp_is_active('groups')) {
			$items[] = [
				'id'     => 'groups',
				'title'  => __('المجموعات الدراسية', 'use-ilyes'),
				'url'    => self::get_groups_url(),
				'icon'   => 'dashicons-groups',
				'badge'  => 0,
				'active' => self::is_url_active(self::get_groups_url(), $current_url),
			];
		}

		if (function_exists('bp_is_active') && bp_is_active('forums')) {
			$items[] = [
				'id'     => 'forums',
				'title'  => __('منتديات النقاش', 'use-ilyes'),
				'url'    => self::get_forums_url(),
				'icon'   => 'dashicons-format-chat',
				'badge'  => 0,
				'active' => self::is_url_active(self::get_forums_url(), $current_url),
			];
		}

		if ($is_logged_in) {
			if (function_exists('bp_is_active') && bp_is_active('messages')) {
				$items[] = [
					'id'     => 'messages',
					'title'  => __('الرسائل المباشرة', 'use-ilyes'),
					'url'    => self::get_messages_url($user_id),
					'icon'   => 'dashicons-email-alt',
					'badge'  => $msg_count,
					'active' => self::is_url_active(self::get_messages_url($user_id), $current_url),
				];
			}

			if (function_exists('bp_is_active') && bp_is_active('notifications')) {
				$items[] = [
					'id'     => 'notifications',
					'title'  => __('التنبيهات والإشعارات', 'use-ilyes'),
					'url'    => self::get_notifications_url($user_id),
					'icon'   => 'dashicons-bell',
					'badge'  => $notif_count,
					'active' => self::is_url_active(self::get_notifications_url($user_id), $current_url),
				];
			}
		}

		return (array) apply_filters('use_ilyes_navigation_items', $items, $user_id);
	}

	/**
	 * الرابط الحالي للطلب.
	 *
	 * @return string
	 */
	private static function get_current_url(): string {
		global $wp;
		return home_url(add_query_arg([], $wp->request ?? ''));
	}

	/**
	 * فحص ما إذا كان الرابط الحالي يطابق رابط العنصر.
	 *
	 * @param string $item_url
	 * @param string $current_url
	 * @return bool
	 */
	private static function is_url_active(string $item_url, string $current_url): bool {
		$item_path    = trim((string) wp_parse_url($item_url, PHP_URL_PATH), '/');
		$current_path = trim((string) wp_parse_url($current_url, PHP_URL_PATH), '/');

		if (empty($item_path) && empty($current_path)) {
			return true;
		}

		if (!empty($item_path) && $item_path === $current_path) {
			return true;
		}

		return false;
	}
}
