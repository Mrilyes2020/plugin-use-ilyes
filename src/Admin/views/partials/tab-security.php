<?php
/**
 * تبويب إعدادات الأمان ومكافحة القرصنة (Anti-Piracy Shield & Security Settings).
 *
 * يشمل:
 * 1. نظرة عامة على حالة الحماية والجاهزية.
 * 2. سياسة الجلسات النشطة (Single Session Policy).
 * 3. العلامة المائية الديناميكية المقنعة (Privacy-First Watermark).
 * 4. توقيع وحماية بث الفيديو السحابي والمحلي (Tokenized Video Streaming).
 * 5. سجل التدقيق الأمني المباشر المتوافق مع GDPR.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

use UseIlyes\Services\SecurityAuditService;
use UseIlyes\Services\DynamicWatermarkService;

$sec_settings       = (array) get_option('use_ilyes_security_settings', []);
$watermark_enabled  = !empty($sec_settings['watermark_enabled']);
$watermark_opacity  = (int) ($sec_settings['watermark_opacity'] ?? 35);
$watermark_speed    = (int) ($sec_settings['watermark_speed'] ?? 15);
$watermark_ip       = !empty($sec_settings['watermark_include_ip']);
$single_device      = !empty($sec_settings['single_device_enabled']);
$exempt_admin       = !empty($sec_settings['exempt_admin']);
$anti_copy          = !empty($sec_settings['anti_copy_enabled']);

$video_protect      = !empty($sec_settings['video_protection_enabled']);
$video_provider     = (string) ($sec_settings['video_provider'] ?? 'local_private');
$token_ttl          = (int) ($sec_settings['token_ttl'] ?? 1800);
$cf_key_id          = (string) ($sec_settings['cf_signing_key_id'] ?? '');
$cf_key_pem         = (string) ($sec_settings['cf_signing_key_pem'] ?? '');
$bunny_key          = (string) ($sec_settings['bunny_token_auth_key'] ?? '');

$recent_logs        = SecurityAuditService::get_recent_logs(15);
$user               = wp_get_current_user();
$masked_email_demo  = DynamicWatermarkService::mask_email($user->user_email ?: 'student@domain.com');
?>

<!-- 1. Shield Overview Banner -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#eff6ff; color:#2563eb;">
				<span class="dashicons dashicons-shield"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('درع الحماية ومكافحة القرصنة (Anti-Piracy Shield)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('منظومة دفاعية متكاملة لحماية محتوى الدورات والفيديوهات ومنع مشاركة الحسابات.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="<?php echo ($single_device || $watermark_enabled || $video_protect) ? 'background:#dcfce7; color:#16a34a;' : 'background:#fee2e2; color:#dc2626;'; ?>">
				<?php echo ($single_device || $watermark_enabled || $video_protect) ? esc_html__('الدرع نشط جزئياً / كلياً', 'use-ilyes') : esc_html__('الدرع معطل', 'use-ilyes'); ?>
			</span>
		</div>
	</div>
</div>

<!-- 2. Single Session Policy Card -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fef3c7; color:#d97706;">
				<span class="dashicons dashicons-lock"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('سياسة الجلسة النشطة الواحدة (Single Active Session)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('حصر حساب الطالب بجهاز ومتصفح واحد نشط في نفس الوقت لمنع المشاركة، مع معالجة ذكية لـ REST/AJAX.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_security_settings[single_device_enabled]" value="1" <?php checked($single_device, true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('استثناء المشرفين والمدراء', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('السماح لحسابات الإدارة بالتسجيل المتزامن لأغراض التطوير والمتابعة', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
					<input type="checkbox" name="use_ilyes_security_settings[exempt_admin]" value="1" <?php checked($exempt_admin, true); ?> />
					<span><?php esc_html_e('استثناء رتبة مدير الموقع (Administrator) وأصحاب صلاحية manage_options', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<div class="ui-notice ui-notice-info">
			<span class="dashicons dashicons-info"></span>
			<div>
				<?php esc_html_e('يتم فحص الجلسة عبر التوكن المشفر خادمياً (HMAC-SHA256). في طلبات المتصفح يتم التوجيه لصفحة تسجيل الدخول، بينما تُرجع طلبات REST API و AJAX خطأ 401 Unauthorized بدقة لمنع تعطل واجهات التطبيقات.', 'use-ilyes'); ?>
			</div>
		</div>
	</div>
</div>

<!-- 3. Dynamic Watermark Card -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#f3e8ff; color:#7e22ce;">
				<span class="dashicons dashicons-visibility"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('العلامة المائية الديناميكية المقنعة (Dynamic Watermark)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('عرض بيانات الطالب المشاهد متحركة فوق مشغل الفيديو لردع تصوير وتسريب الشاشة.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_security_settings[watermark_enabled]" value="1" <?php checked($watermark_enabled, true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('درجة الشفافية (Opacity)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('مستوى وضوح النص فوق الفيديو', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display:flex; align-items:center; gap:14px;">
				<input type="range" name="use_ilyes_security_settings[watermark_opacity]" min="10" max="80" value="<?php echo esc_attr((string) $watermark_opacity); ?>" class="ui-slider-range" data-ui-watermark-opacity />
				<span style="font-weight:700; color:var(--ui-accent-blue); min-width:45px;" data-ui-watermark-opacity-val><?php echo esc_html((string) $watermark_opacity); ?>%</span>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('فترة تغيير الموضع (Interval)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('المدة بالثواني قبل انتقال العلامة المائية لموضع عشوائي جديد', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display:flex; align-items:center; gap:14px;">
				<input type="range" name="use_ilyes_security_settings[watermark_speed]" min="5" max="60" value="<?php echo esc_attr((string) $watermark_speed); ?>" class="ui-slider-range" data-ui-watermark-speed />
				<span style="font-weight:700; color:var(--ui-accent-blue); min-width:60px;" data-ui-watermark-speed-val><?php echo esc_html((string) $watermark_speed); ?> <?php esc_html_e('ثانية', 'use-ilyes'); ?></span>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('تضمين عنوان IP في العلامة', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('إظهار IP الطالب بجانب الاسم والبريد المقنع', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
					<input type="checkbox" name="use_ilyes_security_settings[watermark_include_ip]" value="1" <?php checked($watermark_ip, true); ?> />
					<span><?php esc_html_e('تضمين عنوان IP المشاهد في نص العلامة المائية', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<!-- Live Simulation Box -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('معاينة حية وتفاعلية', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('محاكاة شكل العلامة كما تظهر للطالب داخل مشغل Plyr / Tutor', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<div class="ui-watermark-preview">
					<div class="ui-watermark-floating-text" style="opacity: <?php echo esc_attr((string) ($watermark_opacity / 100)); ?>;">
						<?php echo esc_html($user->display_name . ' • ' . $masked_email_demo . ' • #a8f301' . ($watermark_ip ? ' • IP: 192.168.1.1' : '')); ?>
					</div>
					<span><?php esc_html_e('محاكاة مشغل الفيديو (Plyr & HTML5 Video Simulation)', 'use-ilyes'); ?></span>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- 4. Video Protection & Signed Streaming Card -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#dcfce7; color:#16a34a;">
				<span class="dashicons dashicons-video-alt3"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('حماية وتوقيع روابط بث الفيديو (Tokenized Streaming)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('منع تحميل الفيديو عبر الروابط الثابتة، وتوفير بث مجزأ HTTP 206 أو روابط موقعة سحابية.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_security_settings[video_protection_enabled]" value="1" <?php checked($video_protect, true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مزود خدمة الفيديو المعتمد', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('اختر طريقة تخزين وبث الفيديوهات في المنصة', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<select name="use_ilyes_security_settings[video_provider]" style="width:100%;">
					<option value="local_private" <?php selected($video_provider, 'local_private'); ?>>
						<?php esc_html_e('البث المحلي المحمي (REST Stream + HTTP 206 Partial Content)', 'use-ilyes'); ?>
					</option>
					<option value="cloudflare_stream" <?php selected($video_provider, 'cloudflare_stream'); ?>>
						<?php esc_html_e('Cloudflare Stream (Signed URLs / JWT Tokens)', 'use-ilyes'); ?>
					</option>
					<option value="bunny_stream" <?php selected($video_provider, 'bunny_stream'); ?>>
						<?php esc_html_e('Bunny.net Stream (Token Authentication SHA256)', 'use-ilyes'); ?>
					</option>
				</select>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مدة صلاحية التوكن (Token TTL)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('المدة بالدقائق قبل انتهاء صلاحية رابط الفيديو الموقع', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="number" min="5" max="1440" name="use_ilyes_security_settings[token_ttl]" value="<?php echo esc_attr((string) ($token_ttl / 60)); ?>" class="small-text" />
				<span style="margin-inline-start:8px;"><?php esc_html_e('دقيقة (افتراضي: 30 دقيقة)', 'use-ilyes'); ?></span>
			</div>
		</div>

		<!-- Cloudflare Stream Keys -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مفتاح توقيع Cloudflare (Key ID)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('Cloudflare Stream Signing Key ID (JWK/PEM)', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="text" name="use_ilyes_security_settings[cf_signing_key_id]" value="<?php echo esc_attr($cf_key_id); ?>" class="regular-text" style="width:100%;" placeholder="e.g. 293847293847293847" />
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مفتاح PEM الخاص لـ Cloudflare', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('Private RSA PEM Key المستخدم للتوقيع الخادمي', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<textarea name="use_ilyes_security_settings[cf_signing_key_pem]" rows="4" class="large-text" style="width:100%; font-family:monospace; font-size:11px;" placeholder="-----BEGIN RSA PRIVATE KEY-----&#10;...&#10;-----END RSA PRIVATE KEY-----"><?php echo esc_textarea($cf_key_pem); ?></textarea>
			</div>
		</div>

		<!-- Bunny.net Stream Keys -->
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مفتاح أمان Bunny.net (Token Auth Key)', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('Bunny Video Library Token Authentication Security Key', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<input type="password" name="use_ilyes_security_settings[bunny_token_auth_key]" value="<?php echo esc_attr($bunny_key); ?>" class="regular-text" style="width:100%;" placeholder="<?php esc_attr_e('أدخل مفتاح توثيق Bunny.net', 'use-ilyes'); ?>" />
			</div>
		</div>
	</div>
</div>

<!-- 5. Content Shield & Anti-Copy -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#fee2e2; color:#dc2626;">
				<span class="dashicons dashicons-shield-alt"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('درع حماية المحتوى والنصوص (Anti-Copy Shield)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('منع النسخ والنقر بالزر الأيمن واختصارات فحص العنصر داخل مشغل الدرس.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_security_settings[anti_copy_enabled]" value="1" <?php checked($anti_copy, true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>
</div>

<!-- 6. Live Security Audit Log (GDPR Compliant) -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#f1f5f9; color:#475569;">
				<span class="dashicons dashicons-list-view"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('سجل التدقيق والأحداث الأمنية (Live Security Audit Log)', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('سجل فوري متوافق مع GDPR يرصد محاولات إبطال الجلسات والوصول غير المصرح للفيديو.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<span class="ui-badge" style="background:#e2e8f0; color:#334155;">
				<?php printf(esc_html__('%d حدث مسجل', 'use-ilyes'), count($recent_logs)); ?>
			</span>
		</div>
	</div>

	<div class="ui-card-content">
		<?php if (empty($recent_logs)) : ?>
			<div class="ui-empty-state" style="padding:24px;">
				<div class="ui-empty-icon" style="background:#dcfce7; color:#16a34a; width:44px; height:44px; font-size:22px;">
					<span class="dashicons dashicons-yes"></span>
				</div>
				<h4 class="ui-empty-title" style="font-size:15px;"><?php esc_html_e('السجل الأمني نظيف تماماً', 'use-ilyes'); ?></h4>
				<p class="ui-empty-text" style="font-size:12px; margin-bottom:0;"><?php esc_html_e('لم يتم رصد أي محاولات انتهاك أو إبطال جلسات مشبوهة.', 'use-ilyes'); ?></p>
			</div>
		<?php else : ?>
			<div style="overflow-x:auto;">
				<table class="wp-list-table widefat fixed striped" style="border:none; box-shadow:none;">
					<thead>
						<tr>
							<th style="width:140px;"><?php esc_html_e('التوقيت', 'use-ilyes'); ?></th>
							<th style="width:160px;"><?php esc_html_e('نوع الحدث', 'use-ilyes'); ?></th>
							<th style="width:180px;"><?php esc_html_e('المستخدم', 'use-ilyes'); ?></th>
							<th><?php esc_html_e('تفاصيل الحدث', 'use-ilyes'); ?></th>
							<th style="width:120px;"><?php esc_html_e('IP', 'use-ilyes'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($recent_logs as $entry) : 
							$ev = (string) ($entry['event'] ?? '');
							$badge_color = 'session_invalidated' === $ev ? '#fee2e2; color:#dc2626;' : ('unauthorized_video_access' === $ev ? '#fef3c7; color:#d97706;' : '#e0e7ff; color:#4338ca;');
						?>
							<tr>
								<td style="font-size:11px; color:#64748b;"><?php echo esc_html($entry['timestamp']); ?></td>
								<td>
									<span class="ui-badge" style="background:<?php echo esc_attr($badge_color); ?> font-size:11px;">
										<?php echo esc_html($ev); ?>
									</span>
								</td>
								<td style="font-size:12px; font-weight:600;"><?php echo esc_html($entry['user_email']); ?></td>
								<td style="font-size:12px;"><?php echo esc_html($entry['message']); ?></td>
								<td style="font-size:11px; font-family:monospace;"><?php echo esc_html($entry['ip']); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
