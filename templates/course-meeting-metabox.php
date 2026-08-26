<?php
/**
 * قالب صندوق الميتابوكس لربط الاجتماع بالمقرر أو الدرس.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$meeting_items = $meetings['items'] ?? [];

?>
<div class="use-ilyes-metabox-wrap">
	<p>
		<label for="use_ilyes_selected_meeting_id"><strong><?php esc_html_e('اختر اجتماع Zoom المباشر:', 'use-ilyes'); ?></strong></label>
	</p>
	<select id="use_ilyes_selected_meeting_id" name="use_ilyes_selected_meeting_id" class="widefat">
		<option value=""><?php esc_html_e('— لا يوجد اجتماع مرتبط —', 'use-ilyes'); ?></option>
		<?php foreach ($meeting_items as $m) : ?>
			<option value="<?php echo esc_attr($m['id']); ?>" <?php selected($current_meeting_id, $m['id']); ?>>
				<?php echo esc_html($m['title'] . ' (' . wp_date('Y-m-d H:i', strtotime($m['start_time'])) . ')'); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<p class="description" style="margin-top: 10px;">
		<?php esc_html_e('سيظهر كارت الاجتماع وزر الانضمام فقط للطلاب المسجلين في هذا المقرر أثناء النافذة المحددة.', 'use-ilyes'); ?>
	</p>

	<p>
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=new')); ?>" target="_blank" class="button button-secondary button-small">
			<?php esc_html_e('+ إنشاء اجتماع جديد', 'use-ilyes'); ?>
		</a>
	</p>
</div>
