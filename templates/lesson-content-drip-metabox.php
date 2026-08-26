<?php
/**
 * قالب ميتابوكس جدولة فتح الدرس (Content Drip) في صفحة تحرير الدرس.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-drip-wrap">
	<p>
		<label for="use_ilyes_drip_type"><strong><?php esc_html_e('نمط إتاحة الدرس:', 'use-ilyes'); ?></strong></label>
	</p>
	<select id="use_ilyes_drip_type" name="use_ilyes_drip_type" class="widefat" onchange="useIlyesToggleDripFields(this.value)">
		<option value="none" <?php selected($drip_type, 'none'); ?>><?php esc_html_e('متاح فوراً عند التسجيل (افتراضي)', 'use-ilyes'); ?></option>
		<option value="days_after_enrollment" <?php selected($drip_type, 'days_after_enrollment'); ?>><?php esc_html_e('متاح بعد عدد أيام من التسجيل', 'use-ilyes'); ?></option>
		<option value="specific_date" <?php selected($drip_type, 'specific_date'); ?>><?php esc_html_e('متاح في تاريخ ووقت محدد', 'use-ilyes'); ?></option>
	</select>

	<div id="use-ilyes-drip-days-row" style="margin-top: 12px; <?php echo ('days_after_enrollment' === $drip_type) ? '' : 'display:none;'; ?>">
		<label for="use_ilyes_drip_days"><strong><?php esc_html_e('عدد الأيام بعد التسجيل:', 'use-ilyes'); ?></strong></label>
		<input type="number" id="use_ilyes_drip_days" name="use_ilyes_drip_days" value="<?php echo esc_attr($drip_days); ?>" min="1" max="365" class="small-text" />
		<span><?php esc_html_e('يوم', 'use-ilyes'); ?></span>
	</div>

	<div id="use-ilyes-drip-date-row" style="margin-top: 12px; <?php echo ('specific_date' === $drip_type) ? '' : 'display:none;'; ?>">
		<label for="use_ilyes_drip_date"><strong><?php esc_html_e('تاريخ ووقت الفتح المجدول:', 'use-ilyes'); ?></strong></label>
		<input type="datetime-local" id="use_ilyes_drip_date" name="use_ilyes_drip_date" value="<?php echo esc_attr($drip_date); ?>" class="widefat" />
	</div>

	<script>
		function useIlyesToggleDripFields(val) {
			document.getElementById('use-ilyes-drip-days-row').style.display = (val === 'days_after_enrollment') ? 'block' : 'none';
			document.getElementById('use-ilyes-drip-date-row').style.display = (val === 'specific_date') ? 'block' : 'none';
		}
	</script>
</div>
