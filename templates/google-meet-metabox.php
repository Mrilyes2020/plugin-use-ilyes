<?php
/**
 * قالب ميتابوكس ربط جلسة Google Meet في شاشة تحرير الدورة / الدرس.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-meet-metabox-wrap">
	<p>
		<label for="use_ilyes_google_meet_url"><strong><?php esc_html_e('رابط جلسة Google Meet (URL):', 'use-ilyes'); ?></strong></label>
		<input type="url" id="use_ilyes_google_meet_url" name="use_ilyes_google_meet_url" value="<?php echo esc_attr($meet_url); ?>" placeholder="https://meet.google.com/abc-defg-hij" class="widefat" />
	</p>

	<p style="margin-top: 10px;">
		<label for="use_ilyes_google_meet_time"><strong><?php esc_html_e('موعد الجلسة المباشرة:', 'use-ilyes'); ?></strong></label>
		<input type="datetime-local" id="use_ilyes_google_meet_time" name="use_ilyes_google_meet_time" value="<?php echo esc_attr($meet_time); ?>" class="widefat" />
	</p>

	<p style="margin-top: 10px;">
		<label for="use_ilyes_google_meet_note"><strong><?php esc_html_e('ملاحظة أو تعليمات للطلاب:', 'use-ilyes'); ?></strong></label>
		<input type="text" id="use_ilyes_google_meet_note" name="use_ilyes_google_meet_note" value="<?php echo esc_attr($meet_note); ?>" placeholder="مثال: يرجى الحضور قبل الموعد بـ 5 دقائق" class="widefat" />
	</p>
</div>
