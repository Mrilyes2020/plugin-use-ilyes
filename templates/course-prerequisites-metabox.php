<?php
/**
 * قالب ميتابوكس المتطلبات السابقة في صفحة تحرير الدورة.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-prereq-wrap">
	<p>
		<label for="use_ilyes_prerequisite_course"><strong><?php esc_html_e('اختر الدورة المشروطة مسبقاً:', 'use-ilyes'); ?></strong></label>
	</p>
	<select id="use_ilyes_prerequisite_course" name="use_ilyes_prerequisite_course" class="widefat">
		<option value=""><?php esc_html_e('— بدون متطلبات سابقة (متاح للجميع) —', 'use-ilyes'); ?></option>
		<?php foreach ($courses as $c) : ?>
			<option value="<?php echo esc_attr($c->ID); ?>" <?php selected($selected_prereq, $c->ID); ?>>
				<?php echo esc_html($c->post_title); ?>
			</option>
		<?php endforeach; ?>
	</select>
	<p class="description" style="margin-top: 8px;">
		<?php esc_html_e('لن يتمكن الطالب من بدء أو إكمال هذه الدورة إلا بعد إكمال الدورة المحددة أعلاه بنجاح.', 'use-ilyes'); ?>
	</p>
</div>
