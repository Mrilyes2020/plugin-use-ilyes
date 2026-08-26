<?php
/**
 * ReadyLaunch Dashboard Container for Tutor LMS.
 *
 * This template can be overridden by copying it to yourtheme/use-ilyes/readylaunch/tutor/dashboard-tab.php.
 *
 * @package UseIlyes\Templates\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!is_user_logged_in()) {
	?>
	<div class="bb-rl-container-inner" style="max-width: 600px; margin: 40px auto; padding: 0 20px;">
		<div class="ui-card" style="padding: 32px; text-align: center;">
			<span class="dashicons dashicons-lock" style="font-size: 48px; width: 48px; height: 48px; color: #0071e3; margin-bottom: 16px;"></span>
			<h2><?php esc_html_e('يرجى تسجيل الدخول للوصول إلى لوحة التحكم', 'use-ilyes'); ?></h2>
			<p style="color: #86868b; margin-bottom: 24px;"><?php esc_html_e('سجل الدخول لمتابعة دوراتك التدريبية، الواجبات، والشهادات.', 'use-ilyes'); ?></p>
			<?php
			if (function_exists('tutor_load_template')) {
				tutor_load_template('login');
			} else {
				wp_login_form();
			}
			?>
		</div>
	</div>
	<?php
	return;
}
?>

<div class="bb-rl-container-inner bb-rl-dashboard-wrap">
	<div class="bb-rl-dashboard-header flex">
		<div class="bb-rl-dashboard-user flex">
			<div class="bb-rl-dashboard-avatar">
				<?php
				$user_id = get_current_user_id();
				if (function_exists('bp_core_fetch_avatar')) {
					echo bp_core_fetch_avatar([
						'item_id' => $user_id,
						'html'    => true,
						'type'    => 'full',
					]);
				} else {
					echo get_avatar($user_id, 64);
				}
				?>
			</div>
			<div class="bb-rl-dashboard-welcome">
				<h2>
					<?php
					$user_name = function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($user_id) : wp_get_current_user()->display_name;
					/* translators: %s: user display name */
					printf(esc_html__('مرحباً بك، %s 👋', 'use-ilyes'), esc_html($user_name));
					?>
				</h2>
				<p><?php esc_html_e('لوحة تحكم وتعلّم الطالب في الأكاديمية', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="bb-rl-dashboard-content-area">
		<?php
		// استدعاء قالب لوحة تحكم Tutor LMS الأصلي داخل حاوية ReadyLaunch
		if (function_exists('tutor_load_template')) {
			tutor_load_template('dashboard');
		} else {
			the_content();
		}
		?>
	</div>
</div>
