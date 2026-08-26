<?php
/**
 * قالب شريط التنقل الجانبي الذكي (Collapsible Side Panel).
 *
 * @package UseIlyes\Templates\Navigation
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\Navigation\NavigationConfig;
use UseIlyes\Navigation\NavigationData;

defined('ABSPATH') || exit;

$user_id       = get_current_user_id();
$is_logged_in  = $user_id > 0;
$user_name     = $is_logged_in ? (function_exists('bp_core_get_user_displayname') ? bp_core_get_user_displayname($user_id) : wp_get_current_user()->display_name) : __('زائر', 'use-ilyes');
$profile_url   = NavigationData::get_profile_url($user_id);
$items         = NavigationData::get_nav_items();
$show_badges   = (bool) NavigationConfig::get('show_badges', true);
$default_state = (string) NavigationConfig::get('side_panel_default_state', 'collapsed');
?>

<!-- خلفية التعتيم للشاشات المتوسطة والصغيرة -->
<div id="use-ilyes-panel-backdrop" class="use-ilyes-panel-backdrop" aria-hidden="true"></div>

<!-- حاوية الشريط الجانبي -->
<aside id="use-ilyes-side-panel" class="use-ilyes-side-panel <?php echo 'is-' . esc_attr($default_state); ?>" aria-label="<?php esc_attr_e('قائمة التنقل الجانبية', 'use-ilyes'); ?>">
	<div class="use-ilyes-panel-inner flex">

		<!-- رأس الشريط الجانبي: بطاقة العضو -->
		<div class="use-ilyes-panel-header">
			<a href="<?php echo esc_url($profile_url); ?>" class="use-ilyes-panel-user flex" title="<?php echo esc_attr($user_name); ?>">
				<div class="use-ilyes-panel-avatar">
					<?php
					if ($is_logged_in) {
						if (function_exists('bp_core_fetch_avatar')) {
							echo bp_core_fetch_avatar([
								'item_id' => $user_id,
								'html'    => true,
								'type'    => 'thumb',
								'width'   => 40,
								'height'  => 40,
							]);
						} else {
							echo get_avatar($user_id, 40);
						}
					} else {
						?>
						<span class="use-ilyes-guest-icon dashicons dashicons-admin-users"></span>
						<?php
					}
					?>
				</div>
				<div class="use-ilyes-panel-user-info">
					<strong class="use-ilyes-panel-username"><?php echo esc_html($user_name); ?></strong>
					<span class="use-ilyes-panel-userlink">
						<?php echo $is_logged_in ? esc_html__('عرض الملف الشخصي', 'use-ilyes') : esc_html__('تسجيل الدخول', 'use-ilyes'); ?>
					</span>
				</div>
			</a>

			<!-- زر إغلاق للموبايل -->
			<button type="button" id="use-ilyes-panel-close-mobile" class="use-ilyes-panel-close-btn" aria-label="<?php esc_attr_e('إغلاق', 'use-ilyes'); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<!-- جسم الشريط الجانبي: قائمة الروابط -->
		<nav class="use-ilyes-panel-nav">
			<ul class="use-ilyes-panel-list">
				<?php foreach ($items as $item) : ?>
					<?php
					$has_badge = $show_badges && !empty($item['badge']) && $item['badge'] > 0;
					$is_active = !empty($item['active']);
					?>
					<li class="use-ilyes-panel-item <?php echo $is_active ? 'is-active' : ''; ?>">
						<a href="<?php echo esc_url($item['url']); ?>" class="use-ilyes-panel-link flex" title="<?php echo esc_attr($item['title']); ?>">
							<div class="use-ilyes-panel-icon-wrap">
								<span class="dashicons <?php echo esc_attr($item['icon']); ?>"></span>
								<?php if ($has_badge) : ?>
									<span class="use-ilyes-badge-indicator use-ilyes-badge-mini" aria-label="<?php echo esc_attr((string) $item['badge']); ?>">
										<?php echo $item['badge'] > 99 ? '99+' : esc_html((string) $item['badge']); ?>
									</span>
								<?php endif; ?>
							</div>
							<span class="use-ilyes-panel-label"><?php echo esc_html($item['title']); ?></span>
							<?php if ($has_badge) : ?>
								<span class="use-ilyes-badge-count">
									<?php echo $item['badge'] > 99 ? '99+' : esc_html((string) $item['badge']); ?>
								</span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<!-- أسفل الشريط الجانبي: زر التوسيع والطي -->
		<div class="use-ilyes-panel-footer">
			<button type="button" id="use-ilyes-panel-toggle" class="use-ilyes-panel-toggle-btn flex" aria-label="<?php esc_attr_e('توسيع أو طي القائمة', 'use-ilyes'); ?>">
				<span class="dashicons dashicons-menu-alt2 use-ilyes-toggle-icon"></span>
				<span class="use-ilyes-toggle-text"><?php esc_html_e('طي القائمة', 'use-ilyes'); ?></span>
			</button>
		</div>

	</div>
</aside>
