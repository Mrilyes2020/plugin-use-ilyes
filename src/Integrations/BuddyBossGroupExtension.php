<?php
/**
 * ملحق مجموعات BuddyBoss Platform لإضافة تبويب Zoom المباشر.
 *
 * يرث من فئة BP_Group_Extension الرسمية من BuddyBoss Platform.
 *
 * @package UseIlyes\Integrations
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Integrations;

use UseIlyes\Repositories\MeetingRepository;
use UseIlyes\Services\MeetingService;

defined('ABSPATH') || exit;

if (class_exists('BP_Group_Extension')) {

	final class BuddyBossGroupExtension extends \BP_Group_Extension {

		public function __construct() {
			$args = [
				'slug'              => 'zoom-meetings',
				'name'              => __('الاجتماعات المباشرة', 'use-ilyes'),
				'nav_item_position' => 35,
				'enable_nav_item'   => true,
				'screens'           => [
					'create' => [
						'enabled' => false,
					],
					'edit'   => [
						'enabled' => false,
					],
					'admin'  => [
						'enabled' => false,
					],
				],
			];
			parent::init($args);
		}

		/**
		 * عرض تبويب الاجتماعات داخل المجموعة.
		 *
		 * @param int|null $group_id
		 */
		public function display($group_id = null): void {
			$group_id = $group_id ? (int) $group_id : bp_get_current_group_id();
			if ($group_id <= 0) {
				return;
			}

			$user_id = get_current_user_id();

			// التحقق من عضوية المستخدم في المجموعة
			$is_member = ($user_id > 0) && function_exists('groups_is_user_member') && groups_is_user_member($user_id, $group_id);
			$is_admin  = current_user_can('use_ilyes_manage_all_meetings') || (function_exists('groups_is_user_admin') && groups_is_user_admin($user_id, $group_id));

			$repository = new MeetingRepository();
			$service    = new MeetingService($repository);

			$meetings = $repository->get_by_group($group_id);

			require USE_ILYES_PATH . 'templates/buddyboss-group-meetings.php';
		}
	}
}
