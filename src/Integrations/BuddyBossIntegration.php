<?php
/**
 * تكامل BuddyBoss Platform Free الكامل.
 *
 * يوفر:
 * 1. تسجيل تبويب الاجتماعات في جميع المجموعات (Group Extension Tab)
 * 2. التحقق من صلاحيات العضوية والمنظمين
 * 3. إظهار الاجتماع للأعضاء المسجلين فقط
 *
 * @package UseIlyes\Integrations
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Integrations;

use UseIlyes\Contracts\IntegrationInterface;

defined('ABSPATH') || exit;

final class BuddyBossIntegration implements IntegrationInterface {

	/**
	 * @inheritDoc
	 */
	public function is_available(): bool {
		return defined('BP_PLATFORM_VERSION') || function_exists('groups_get_group');
	}

	/**
	 * @inheritDoc
	 */
	public function get_dependency_name(): string {
		return 'BuddyBoss Platform';
	}

	/**
	 * @inheritDoc
	 */
	public function register(): void {
		add_action('bp_init', [$this, 'register_group_extension']);
	}

	/**
	 * تسجيل ملحق المجموعة داخل BuddyBoss.
	 */
	public function register_group_extension(): void {
		if (class_exists('BP_Group_Extension') && function_exists('bp_register_group_extension')) {
			bp_register_group_extension(BuddyBossGroupExtension::class);
		}
	}
}
