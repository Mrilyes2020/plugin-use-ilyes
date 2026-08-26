<?php
/**
 * المنسق العام لخدمة ReadyLaunch وتكامل BuddyBoss Launch في إضافة Use Ilyes.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class ReadyLaunchService {

	/**
	 * تسجيل وتهيئة الخدمة وجميع مكوناتها الفرعية.
	 */
	public function register(): void {
		// 1. تفعيل الميزات المدفوعة المتاحة (مثل المنشورات المجدولة)
		(new PlatformUnlocks())->register();

		// 2. إذا لم يكن نظام ReadyLaunch لـ Tutor مفعلاً، نتوقف هنا
		if (!Config::is_enabled()) {
			return;
		}

		// 3. ربط فلاتر الاستيلاء والتكامل مع BuddyBoss ReadyLaunch
		add_filter('bb_is_readylaunch_enabled_for_page', [$this, 'claim_page'], 10, 1);
		add_filter('bb_rl_is_integration_page', [$this, 'answer_integration_key'], 10, 2);

		// 4. تهيئة المكونات الفرعية
		(new TemplateRouter())->register();
		(new Assets())->register();
		(new Sidebar())->register();
		(new DashboardBridge())->register();
	}

	/**
	 * الاستيلاء على صفحات Tutor LMS وعرضها بتخطيط ReadyLaunch.
	 *
	 * @param bool $retval الحالة الممررة من BuddyBoss أو إضافات أخرى.
	 * @return bool
	 */
	public function claim_page(bool $retval): bool {
		// إذا كانت الصفحة معلنة كـ ReadyLaunch بالفعل (صفحة BuddyPress مثلاً)، لا نتدخل
		if ($retval) {
			return true;
		}

		$type = PageDetector::current_type();

		switch ($type) {
			case 'archive':
				return Config::is_feature_enabled('archive');

			case 'single_course':
				return Config::is_feature_enabled('single_course');

			case 'dashboard':
				return Config::is_feature_enabled('dashboard');

			case 'learning_area':
				// نستولي على مشغل التعلّم فقط إذا اختار المستخدم وضع 'takeover' صراحة
				return 'takeover' === Config::get('learning_area_mode', 'theme');

			default:
				return false;
		}
	}

	/**
	 * الإجابة على استعلامات فحص مفاتيح التكامل في BuddyBoss ReadyLaunch.
	 *
	 * @param bool   $retval القيمة الحالية.
	 * @param string $key    مفتاح التكامل المستعلم عنه.
	 * @return bool
	 */
	public function answer_integration_key(bool $retval, string $key): bool {
		if ($retval) {
			return true;
		}

		$claimed_keys = ['courses', 'tutorlms', 'tutor', 'tutor_courses'];

		if (in_array(strtolower($key), $claimed_keys, true)) {
			$type = PageDetector::current_type();
			if (!empty($type)) {
				return true;
			}
		}

		return false;
	}
}
