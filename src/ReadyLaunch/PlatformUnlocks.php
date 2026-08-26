<?php
/**
 * ميزات BuddyBoss Launch والفتح البرمجي للإمكانيات المتاحة.
 *
 * يقوم بتفعيل الميزات المبنية في BuddyBoss Platform Free والتي تفتح عبر فلاتر عامة،
 * مثل ميزة جدولة المنشورات (Scheduled Posts).
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class PlatformUnlocks {

	/**
	 * تسجيل الفلاتر والميزات المفتوحة.
	 */
	public function register(): void {
		// 1. تفعيل ميزة جدولة المنشورات (Scheduled Posts) في النشاط والمجموعات
		if (Config::get('schedule_posts', true)) {
			add_filter('bb_is_enabled_activity_schedule_posts', '__return_true');
		}
	}
}
