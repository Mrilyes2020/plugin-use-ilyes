<?php
/**
 * قالب صفحة التسجيل اليدوي للطلاب في لوحة الإدارة.
 *
 * @var array<\WP_Post> $courses
 * @var array<\WP_Post> $recent_enrollments
 * @package UseIlyes\Templates\Admin
 */

defined('ABSPATH') || exit;
?>
<div class="wrap use-ilyes-wrap use-ilyes-admin-ui" dir="rtl">
	<header class="ui-header">
		<div class="ui-header-brand">
			<div class="ui-header-icon">
				<span class="dashicons dashicons-welcome-learn-more"></span>
			</div>
			<div class="ui-header-titles">
				<h1><?php esc_html_e('التسجيل اليدوي في الدورات التدريبية', 'use-ilyes'); ?></h1>
				<p><?php esc_html_e('إلحاق الطلاب بالدورات مباشرة دون الحاجة لمرورهم ببوابة الدفع أو إنشاء طلب شراء.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</header>

	<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
		<!-- كارت نموذج التسجيل -->
		<div class="ui-card">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-badge">
						<span class="dashicons dashicons-plus-alt2"></span>
					</div>
					<div class="ui-card-titles">
						<h2><?php esc_html_e('تسجيل طالب جديد', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('اختر الدورة وابحث عن الطلاب لتسجيلهم فوراً.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>

			<div class="ui-card-content">
				<form id="useIlyesManualEnrollForm">
					<!-- اختيار الدورة -->
					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('الدورة التدريبية', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('الدورة المستهدفة لتسجيل الطلاب بها', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<select name="course_id" id="manualEnrollCourse" style="width: 100%; max-width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db;" required>
								<option value=""><?php esc_html_e('-- اختر الدورة التدريبية --', 'use-ilyes'); ?></option>
								<?php foreach ($courses as $c) : ?>
									<option value="<?php echo esc_attr((string) $c->ID); ?>"><?php echo esc_html($c->post_title); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<!-- البحث عن الطلاب -->
					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('البحث عن الطلاب', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('اكتب اسم أو بريد الطالب ثم اضغط على النتيجة لإضافته', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<input type="text" id="studentSearchInput" placeholder="<?php esc_attr_e('اكتب اسم أو بريد الطالب...', 'use-ilyes'); ?>" style="width:100%; padding:8px; border-radius:6px; border:1px solid #d1d5db;" autocomplete="off" />
							<div id="studentSearchResults" style="display:none; background:#fff; border:1px solid #e5e7eb; border-radius:6px; margin-top:4px; max-height:180px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.05);"></div>

							<!-- الطلاب المختارون -->
							<div id="selectedStudentsContainer" style="margin-top:12px; display:flex; flex-wrap:wrap; gap:8px;"></div>
						</div>
					</div>

					<div style="margin-top: 24px; text-align: left;">
						<button type="submit" class="ui-btn ui-btn-primary" id="btnSubmitEnroll" style="padding:10px 24px; font-weight:bold;">
							<span class="dashicons dashicons-saved"></span>
							<span class="ui-btn-text"><?php esc_html_e('إتمام التسجيل اليدوي', 'use-ilyes'); ?></span>
						</button>
					</div>
				</form>
			</div>
		</div>

		<!-- كارت آخر التسجيلات -->
		<div class="ui-card">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-badge">
						<span class="dashicons dashicons-list-view"></span>
					</div>
					<div class="ui-card-titles">
						<h2><?php esc_html_e('آخر التسجيلات في المنصة', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('قائمة بالطلاب المسجلين مؤخراً في الدورات.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>

			<div class="ui-card-content" style="max-height: 460px; overflow-y: auto;">
				<?php if (!empty($recent_enrollments)) : ?>
					<table style="width: 100%; border-collapse: collapse; font-size: 13px;">
						<thead>
							<tr style="border-bottom: 2px solid #e5e7eb; text-align: right; color: #4b5563;">
								<th style="padding: 8px 4px;"><?php esc_html_e('الطالب', 'use-ilyes'); ?></th>
								<th style="padding: 8px 4px;"><?php esc_html_e('الدورة', 'use-ilyes'); ?></th>
								<th style="padding: 8px 4px;"><?php esc_html_e('التاريخ', 'use-ilyes'); ?></th>
								<th style="padding: 8px 4px; text-align: center;"><?php esc_html_e('إلغاء', 'use-ilyes'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($recent_enrollments as $enr) :
								$st = get_userdata((int) $enr->post_author);
								$cr = get_post((int) $enr->post_parent);
							?>
								<tr style="border-bottom: 1px solid #f3f4f6;" id="enroll-row-<?php echo esc_attr((string) $enr->ID); ?>">
									<td style="padding: 10px 4px; font-weight: 600; color: #111827;">
										<?php echo esc_html($st ? $st->display_name : '#' . $enr->post_author); ?>
									</td>
									<td style="padding: 10px 4px; color: #4b5563;">
										<?php echo esc_html($cr ? $cr->post_title : '#' . $enr->post_parent); ?>
									</td>
									<td style="padding: 10px 4px; color: #9ca3af; font-size: 12px;">
										<?php echo esc_html(get_the_date('Y/m/d', $enr)); ?>
									</td>
									<td style="padding: 10px 4px; text-align: center;">
										<button type="button" class="btn-cancel-enroll" data-id="<?php echo esc_attr((string) $enr->ID); ?>" style="background:none; border:none; color:#ef4444; cursor:pointer; font-size:16px;" title="<?php esc_attr_e('إلغاء التسجيل', 'use-ilyes'); ?>">
											<span class="dashicons dashicons-trash"></span>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p style="text-align:center; color:#9ca3af; padding:30px 0;"><?php esc_html_e('لا توجد تسجيلات حتى الآن.', 'use-ilyes'); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<script>
(function($) {
	'use strict';
	const nonce = '<?php echo esc_js(wp_create_nonce('use_ilyes_manual_enroll_nonce')); ?>';
	const selectedUsers = new Map();

	let searchTimer;
	$('#studentSearchInput').on('input', function() {
		clearTimeout(searchTimer);
		const term = $(this).val().trim();
		if (term.length < 2) {
			$('#studentSearchResults').hide().empty();
			return;
		}

		searchTimer = setTimeout(function() {
			$.get(ajaxurl, {
				action: 'use_ilyes_search_users',
				term: term,
				nonce: nonce
			}, function(res) {
				if (res.success && res.data.results.length > 0) {
					let html = '';
					res.data.results.forEach(function(u) {
						html += '<div class="student-search-item" data-id="' + u.id + '" data-name="' + u.text + '" style="padding:8px 12px; cursor:pointer; border-bottom:1px solid #f3f4f6;">' + u.text + '</div>';
					});
					$('#studentSearchResults').html(html).show();
				} else {
					$('#studentSearchResults').html('<div style="padding:8px 12px; color:#9ca3af;">لا توجد نتائج مطابقة</div>').show();
				}
			});
		}, 300);
	});

	$(document).on('click', '.student-search-item', function() {
		const id = $(this).data('id');
		const name = $(this).data('name');

		if (!selectedUsers.has(id)) {
			selectedUsers.set(id, name);
			renderSelectedTags();
		}
		$('#studentSearchInput').val('');
		$('#studentSearchResults').hide().empty();
	});

	function renderSelectedTags() {
		let html = '';
		selectedUsers.forEach(function(name, id) {
			html += '<span style="background:#e0f2fe; color:#0369a1; padding:4px 10px; border-radius:20px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">' +
				name + ' <span class="remove-user-tag" data-id="' + id + '" style="cursor:pointer; font-weight:bold;">&times;</span>' +
				'<input type="hidden" name="user_ids[]" value="' + id + '" />' +
				'</span>';
		});
		$('#selectedStudentsContainer').html(html);
	}

	$(document).on('click', '.remove-user-tag', function() {
		const id = $(this).data('id');
		selectedUsers.delete(id);
		renderSelectedTags();
	});

	// Submit enroll form
	$('#useIlyesManualEnrollForm').on('submit', function(e) {
		e.preventDefault();
		const courseId = $('#manualEnrollCourse').val();
		const userIds = Array.from(selectedUsers.keys());

		if (!courseId) {
			alert('يرجى اختيار الدورة التدريبية.');
			return;
		}
		if (userIds.length === 0) {
			alert('يرجى اختيار طالب واحد على الأقل.');
			return;
		}

		const $btn = $('#btnSubmitEnroll');
		$btn.prop('disabled', true).find('.ui-btn-text').text('جاري التسجيل...');

		$.post(ajaxurl, {
			action: 'use_ilyes_manual_enroll',
			course_id: courseId,
			user_ids: userIds,
			nonce: nonce
		}, function(res) {
			$btn.prop('disabled', false).find('.ui-btn-text').text('إتمام التسجيل اليدوي');
			if (res.success) {
				alert(res.data.message);
				window.location.reload();
			} else {
				alert(res.data.message || 'حدث خطأ أثناء التسجيل.');
			}
		});
	});

	// Cancel enrollment
	$(document).on('click', '.btn-cancel-enroll', function(e) {
		e.preventDefault();
		if (!confirm('هل أنت متأكد من رغبتك في إلغاء تسجيل هذا الطالب من الدورة؟')) {
			return;
		}

		const $row = $(this).closest('tr');
		const enrollmentId = $(this).data('id');

		$.post(ajaxurl, {
			action: 'use_ilyes_cancel_enroll',
			enrollment_id: enrollmentId,
			nonce: nonce
		}, function(res) {
			if (res.success) {
				$row.fadeOut(300, function() { $(this).remove(); });
			} else {
				alert(res.data.message || 'فشل إلغاء التسجيل.');
			}
		});
	});
})(jQuery);
</script>
