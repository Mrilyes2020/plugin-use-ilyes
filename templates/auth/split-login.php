<?php
/**
 * قالب شاشة تسجيل الدخول والتسجيل المنقسمة (Split-Screen Login Template).
 *
 * @package UseIlyes\Templates\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

use UseIlyes\Auth\LoginConfig;

defined('ABSPATH') || exit;

$settings         = LoginConfig::get_all();
$brand_color      = $settings['brand_color'] ?? '#0071e3';
$logo_url         = $settings['logo_url'] ?? '';
$banner_url       = $settings['banner_image_url'] ?? '';
$headline         = $settings['headline'] ?? __('مرحباً بك مجدداً في الأكاديمية', 'use-ilyes');
$subheadline      = $settings['subheadline'] ?? __('منصة تعليمية وتدريبية متطورة تمنحك الأدوات والمهارات اللازمة للارتقاء بمسيرتك.', 'use-ilyes');
$site_name        = get_bloginfo('name');
$home_url         = home_url('/');
$can_register     = get_option('users_can_register') || !empty($settings['enable_registration']);
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php esc_html_e('تسجيل الدخول', 'use-ilyes'); ?> &lsaquo; <?php echo esc_html($site_name); ?></title>
	<?php
	// تحميل هوكات الرأس الضرورية
	wp_enqueue_style('dashicons');
	do_action('login_enqueue_scripts');
	wp_print_styles();
	?>
	<style>
		:root {
			--ui-login-brand: <?php echo esc_attr($brand_color); ?>;
		}
	</style>
</head>
<body class="use-ilyes-split-login-body <?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">

<div class="use-ilyes-split-wrapper flex">

	<!-- الجانب الترويجي والوسائط (Media & Brand Side) -->
	<div class="use-ilyes-split-media" style="<?php echo !empty($banner_url) ? 'background-image: url(' . esc_url($banner_url) . ');' : ''; ?>">
		<div class="use-ilyes-split-media-overlay"></div>
		<div class="use-ilyes-split-media-content flex">
			<a href="<?php echo esc_url($home_url); ?>" class="use-ilyes-media-logo">
				<?php if (!empty($logo_url)) : ?>
					<img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($site_name); ?>" />
				<?php else : ?>
					<h2><?php echo esc_html($site_name); ?></h2>
				<?php endif; ?>
			</a>

			<div class="use-ilyes-media-text">
				<h1 class="use-ilyes-media-headline"><?php echo esc_html($headline); ?></h1>
				<p class="use-ilyes-media-desc"><?php echo esc_html($subheadline); ?></p>

				<div class="use-ilyes-media-features flex">
					<div class="use-ilyes-feature-pill flex">
						<span class="dashicons dashicons-video-alt3"></span>
						<span><?php esc_html_e('دروس تفاعلية ومباشرة', 'use-ilyes'); ?></span>
					</div>
					<div class="use-ilyes-feature-pill flex">
						<span class="dashicons dashicons-awards"></span>
						<span><?php esc_html_e('شهادات معتمدة وموثقة', 'use-ilyes'); ?></span>
					</div>
					<div class="use-ilyes-feature-pill flex">
						<span class="dashicons dashicons-groups"></span>
						<span><?php esc_html_e('مجتمع طلابي متفاعل', 'use-ilyes'); ?></span>
					</div>
				</div>
			</div>

			<div class="use-ilyes-media-footer">
				<span>&copy; <?php echo esc_html(date('Y')); ?> <?php echo esc_html($site_name); ?>. <?php esc_html_e('جميع الحقوق محفوظة.', 'use-ilyes'); ?></span>
			</div>
		</div>
	</div>

	<!-- جانب النماذج التفاعلية (Auth Forms Side) -->
	<div class="use-ilyes-split-forms flex">
		<div class="use-ilyes-auth-card">

			<div class="use-ilyes-auth-header">
				<div class="use-ilyes-mobile-brand">
					<a href="<?php echo esc_url($home_url); ?>">
						<?php if (!empty($logo_url)) : ?>
							<img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($site_name); ?>" />
						<?php else : ?>
							<h2><?php echo esc_html($site_name); ?></h2>
						<?php endif; ?>
					</a>
				</div>

				<!-- أزرار التبويبات التفاعلية -->
				<div class="use-ilyes-auth-tabs flex">
					<button type="button" class="use-ilyes-tab-btn is-active" data-tab="login">
						<?php esc_html_e('تسجيل الدخول', 'use-ilyes'); ?>
					</button>
					<?php if ($can_register) : ?>
						<button type="button" class="use-ilyes-tab-btn" data-tab="register">
							<?php esc_html_e('حساب جديد', 'use-ilyes'); ?>
						</button>
					<?php endif; ?>
				</div>
			</div>

			<!-- حاويات النماذج الثلاثة -->
			<div class="use-ilyes-auth-bodies">
				<!-- 1. نموذج الدخول -->
				<div id="use-ilyes-tab-content-login" class="use-ilyes-tab-content is-active">
					<?php require USE_ILYES_PATH . 'templates/auth/parts/form-login.php'; ?>
				</div>

				<!-- 2. نموذج التسجيل -->
				<?php if ($can_register) : ?>
					<div id="use-ilyes-tab-content-register" class="use-ilyes-tab-content" style="display: none;">
						<?php require USE_ILYES_PATH . 'templates/auth/parts/form-register.php'; ?>
					</div>
				<?php endif; ?>

				<!-- 3. نموذج استعادة المرور -->
				<div id="use-ilyes-tab-content-lost-password" class="use-ilyes-tab-content" style="display: none;">
					<?php require USE_ILYES_PATH . 'templates/auth/parts/form-lost-password.php'; ?>
				</div>
			</div>

			<!-- العودة للرئيسية -->
			<div class="use-ilyes-auth-bottom-nav">
				<a href="<?php echo esc_url($home_url); ?>" class="use-ilyes-home-link">
					<span class="dashicons dashicons-arrow-right-alt"></span>
					<?php esc_html_e('العودة إلى الصفحة الرئيسية', 'use-ilyes'); ?>
				</a>
			</div>

		</div>
	</div>

</div>

<?php
wp_print_scripts();
?>
</body>
</html>
