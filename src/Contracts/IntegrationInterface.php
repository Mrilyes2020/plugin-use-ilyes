<?php
/**
 * واجهة التكاملات الخارجية.
 *
 * كل تكامل (Tutor LMS, BuddyBoss, WooCommerce) ينفذ هذه الواجهة.
 * يسمح هذا بتفعيل/تعطيل التكاملات تلقائيًا حسب توفر الإضافة المستهدفة.
 *
 * @package UseIlyes\Contracts
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Contracts;

defined('ABSPATH') || exit;

interface IntegrationInterface {

	/**
	 * تحقق من توفر الإضافة المستهدفة.
	 *
	 * @since 1.0.0
	 *
	 * @return bool true إذا كانت الإضافة نشطة ومتاحة.
	 */
	public function is_available(): bool;

	/**
	 * سجّل جميع hooks والخدمات لهذا التكامل.
	 *
	 * يُستدعى فقط إذا أعادت is_available() قيمة true.
	 *
	 * @since 1.0.0
	 */
	public function register(): void;

	/**
	 * أعد اسم الإضافة المستهدفة (للعرض في admin notices).
	 *
	 * @since 1.0.0
	 *
	 * @return string اسم الإضافة (مثل "Tutor LMS").
	 */
	public function get_dependency_name(): string;
}
