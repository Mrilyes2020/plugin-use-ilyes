<?php
/**
 * قالب صندوق المدرسين المشاركين داخل شاشة تحرير الدورة.
 *
 * @var array<\WP_User> $current_instructors
 * @package UseIlyes\Templates\Admin
 */

defined('ABSPATH') || exit;
?>
<div class="use-ilyes-multi-instructor-metabox" dir="rtl">
	<p style="font-size:12px; color:#6b7280; margin-top:0;">
		<?php esc_html_e('تعيين مدرسين إضافيين للمساعدة في إدارة وتحرير هذه الدورة وتصحيح واجباتها.', 'use-ilyes'); ?>
	</p>

	<!-- قائمة المدرسين الحاليين -->
	<div id="coInstructorsList" style="margin-bottom:12px;">
		<?php if (!empty($current_instructors)) : ?>
			<?php foreach ($current_instructors as $inst) : ?>
				<div class="co-instructor-item" data-id="<?php echo esc_attr((string) $inst->ID); ?>" style="display:flex; align-items:center; justify-content:space-between; background:#f3f4f6; padding:6px 10px; border-radius:6px; margin-bottom:6px;">
					<span style="font-size:13px; font-weight:600; color:#111827;">
						<?php echo esc_html($inst->display_name); ?>
					</span>
					<input type="hidden" name="additional_instructors[]" value="<?php echo esc_attr((string) $inst->ID); ?>" />
					<button type="button" class="btn-remove-co-instructor" style="background:none; border:none; color:#ef4444; font-size:16px; cursor:pointer; font-weight:bold;">&times;</button>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<!-- إضافة مدرس جديد -->
	<div style="position:relative;">
		<input type="text" id="inputSearchInstructor" placeholder="<?php esc_attr_e('ابحث عن مدرس لإضافته...', 'use-ilyes'); ?>" style="width:100%; font-size:12px; padding:6px 8px; border-radius:4px; border:1px solid #d1d5db;" autocomplete="off" />
		<div id="instructorSearchResults" style="display:none; position:absolute; top:34px; right:0; left:0; background:#fff; border:1px solid #d1d5db; border-radius:4px; max-height:140px; overflow-y:auto; z-index:100; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></div>
	</div>
</div>

<script>
(function($) {
	'use strict';
	const nonce = $('input[name="multi_instructor_nonce"]').val();
	let searchTimer;

	$('#inputSearchInstructor').on('input', function() {
		clearTimeout(searchTimer);
		const term = $(this).val().trim();
		if (term.length < 2) {
			$('#instructorSearchResults').hide().empty();
			return;
		}

		searchTimer = setTimeout(function() {
			$.get(ajaxurl, {
				action: 'use_ilyes_search_instructors',
				term: term,
				nonce: nonce
			}, function(res) {
				if (res.success && res.data.results.length > 0) {
					let html = '';
					res.data.results.forEach(function(u) {
						html += '<div class="search-inst-item" data-id="' + u.id + '" data-name="' + u.text + '" style="padding:6px 10px; font-size:12px; cursor:pointer; border-bottom:1px solid #f3f4f6;">' + u.text + '</div>';
					});
					$('#instructorSearchResults').html(html).show();
				} else {
					$('#instructorSearchResults').html('<div style="padding:6px 10px; font-size:12px; color:#9ca3af;">لا توجد نتائج</div>').show();
				}
			});
		}, 300);
	});

	$(document).on('click', '.search-inst-item', function() {
		const id = $(this).data('id');
		const name = $(this).data('name');

		if ($('#coInstructorsList').find('input[value="' + id + '"]').length === 0) {
			const itemHtml = '<div class="co-instructor-item" data-id="' + id + '" style="display:flex; align-items:center; justify-content:space-between; background:#f3f4f6; padding:6px 10px; border-radius:6px; margin-bottom:6px;">' +
				'<span style="font-size:13px; font-weight:600; color:#111827;">' + name + '</span>' +
				'<input type="hidden" name="additional_instructors[]" value="' + id + '" />' +
				'<button type="button" class="btn-remove-co-instructor" style="background:none; border:none; color:#ef4444; font-size:16px; cursor:pointer; font-weight:bold;">&times;</button>' +
				'</div>';
			$('#coInstructorsList').append(itemHtml);
		}

		$('#inputSearchInstructor').val('');
		$('#instructorSearchResults').hide().empty();
	});

	$(document).on('click', '.btn-remove-co-instructor', function() {
		$(this).closest('.co-instructor-item').remove();
	});
})(jQuery);
</script>
