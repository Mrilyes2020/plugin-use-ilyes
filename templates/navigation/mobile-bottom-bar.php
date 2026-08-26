<?php
/**
 * قالب شريط التنقل السفلي للهواتف بنمط التطبيقات (Mobile App-Style Bottom Bar).
 *
 * @package UseIlyes\Templates\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\Navigation\NavigationConfig;
use UseIlyes\Navigation\NavigationData;

defined('ABSPATH') || exit;

$user_id      = get_current_user_id();
$is_logged_in = $user_id > 0;
$show_badges  = (bool) NavigationConfig::get('show_badges', true);
$notif_count  = $is_logged_in ? NavigationData::get_unread_notifications_count($user_id) : 0;
$msg_count    = $is_logged_in ? NavigationData::get_unread_messages_count($user_id) : 0;

$activity_url = NavigationData::get_activity_url();
$courses_url  = NavigationData::get_courses_url();
$messages_url = NavigationData::get_messages_url($user_id);
$notifs_url   = NavigationData::get_notifications_url($user_id);
?>

<nav id="use-ilyes-mobile-bottom-bar" class="use-ilyes-mobile-bottom-bar" aria-label="<?php esc_attr_e('شريط التنقل السفلي', 'use-ilyes'); ?>">
	<div class="use-ilyes-mobile-bar-inner flex">

		<!-- 1. الرئيسية / النشاط -->
		<a href="<?php echo esc_url($activity_url); ?>" class="use-ilyes-mobile-bar-item" data-nav="activity">
			<div class="use-ilyes-mobile-icon-wrap">
				<span class="dashicons dashicons-format-status"></span>
			</div>
			<span class="use-ilyes-mobile-label"><?php esc_html_e('النشاط', 'use-ilyes'); ?></span>
		</a>

		<!-- 2. الدورات / الدروس -->
		<a href="<?php echo esc_url($courses_url); ?>" class="use-ilyes-mobile-bar-item" data-nav="courses">
			<div class="use-ilyes-mobile-icon-wrap">
				<span class="dashicons dashicons-welcome-learn-more"></span>
			</div>
			<span class="use-ilyes-mobile-label"><?php esc_html_e('الدورات', 'use-ilyes'); ?></span>
		</a>

		<!-- 3. الرسائل المباشرة -->
		<a href="<?php echo esc_url($messages_url); ?>" class="use-ilyes-mobile-bar-item" data-nav="messages">
			<div class="use-ilyes-mobile-icon-wrap">
				<span class="dashicons dashicons-email-alt"></span>
				<?php if ($show_badges && $msg_count > 0) : ?>
					<span class="use-ilyes-mobile-badge"><?php echo $msg_count > 99 ? '99+' : esc_html((string) $msg_count); ?></span>
				<?php endif; ?>
			</div>
			<span class="use-ilyes-mobile-label"><?php esc_html_e('الرسائل', 'use-ilyes'); ?></span>
		</a>

		<!-- 4. الإشعارات والتنبيهات -->
		<a href="<?php echo esc_url($notifs_url); ?>" class="use-ilyes-mobile-bar-item" data-nav="notifications">
			<div class="use-ilyes-mobile-icon-wrap">
				<span class="dashicons dashicons-bell"></span>
				<?php if ($show_badges && $notif_count > 0) : ?>
					<span class="use-ilyes-mobile-badge"><?php echo $notif_count > 99 ? '99+' : esc_html((string) $notif_count); ?></span>
				<?php endif; ?>
			</div>
			<span class="use-ilyes-mobile-label"><?php esc_html_e('التنبيهات', 'use-ilyes'); ?></span>
		</a>

		<!-- 5. المزيد / القائمة الجانبية (Drawer Trigger) -->
		<button type="button" id="use-ilyes-mobile-more-btn" class="use-ilyes-mobile-bar-item use-ilyes-mobile-btn" aria-label="<?php esc_attr_e('المزيد', 'use-ilyes'); ?>">
			<div class="use-ilyes-mobile-icon-wrap">
				<span class="dashicons dashicons-menu-alt3"></span>
			</div>
			<span class="use-ilyes-mobile-label"><?php esc_html_e('المزيد', 'use-ilyes'); ?></span>
		</button>

	</div>
</nav>
