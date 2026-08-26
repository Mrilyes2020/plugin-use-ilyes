<?php
/**
 * قالب واجهة تصدير واستيراد الاختبارات.
 *
 * @var array<\WP_Post> $courses
 * @package UseIlyes\Templates\Admin
 */

defined('ABSPATH') || exit;

$import_success = !empty($_GET['import_success']);
$imported_quiz_id = absint($_GET['quiz_id'] ?? 0);
$imported_q_count = absint($_GET['q_count'] ?? 0);
?>
<div class="wrap use-ilyes-wrap use-ilyes-admin-ui" dir="rtl">
	<header class="ui-header">
		<div class="ui-header-brand">
			<div class="ui-header-icon">
				<span class="dashicons dashicons-forms"></span>
			</div>
			<div class="ui-header-titles">
				<h1><?php esc_html_e('أدوات الاختبارات: استيراد وتصدير', 'use-ilyes'); ?></h1>
				<p><?php esc_html_e('تصدير الاختبارات بأسئلتها وإجاباتها لحفظها أو نقلها بين الدورات والمواقع الأخرى.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</header>

	<?php if ($import_success && $imported_quiz_id > 0) : ?>
		<div class="ui-notice ui-notice-success" style="background:#ecfdf5; border-right:4px solid #10b981; padding:16px; border-radius:8px; margin:20px 0;">
			<h4 style="margin:0 0 6px 0; color:#065f46; font-size:15px;"><?php esc_html_e('تم استيراد الاختبار بنجاح! 🎉', 'use-ilyes'); ?></h4>
			<p style="margin:0; color:#047857; font-size:13px;">
				<?php
				printf(
					/* translators: 1: quiz title, 2: question count */
					esc_html__('تم إنشاء الاختبار "%1$s" واستيراد %2$d سؤال بنجاح.', 'use-ilyes'),
					esc_html(get_the_title($imported_quiz_id)),
					$imported_q_count
				);
				?>
				<a href="<?php echo esc_url(get_edit_post_link($imported_quiz_id)); ?>" style="color:#065f46; font-weight:bold; text-decoration:underline; margin-right:8px;">
					<?php esc_html_e('تحرير الاختبار الآن &larr;', 'use-ilyes'); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>

	<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
		<!-- كارت التصدير -->
		<div class="ui-card">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-badge">
						<span class="dashicons dashicons-download"></span>
					</div>
					<div class="ui-card-titles">
						<h2><?php esc_html_e('تصدير اختبار إلى ملف JSON', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('تنزيل ملف حزمة الاختبار كاملاً بأسئلته وإعداداته.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>

			<div class="ui-card-content">
				<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
					<input type="hidden" name="action" value="use_ilyes_export_quiz" />
					<?php wp_nonce_field('use_ilyes_export_quiz_action', 'export_nonce'); ?>

					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('الدورة التدريبية', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('اختر الدورة التي تحتوي على الاختبار', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<select id="exportCourseSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #d1d5db;" required>
								<option value=""><?php esc_html_e('-- اختر الدورة التدريبية --', 'use-ilyes'); ?></option>
								<?php foreach ($courses as $c) : ?>
									<option value="<?php echo esc_attr((string) $c->ID); ?>"><?php echo esc_html($c->post_title); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('الاختبار المستهدف', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('اختر الاختبار المراد تصديره وتنزيله', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<select name="quiz_id" id="exportQuizSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #d1d5db;" required disabled>
								<option value=""><?php esc_html_e('-- اختر الدورة أولاً --', 'use-ilyes'); ?></option>
							</select>
						</div>
					</div>

					<div style="margin-top:24px; text-align:left;">
						<button type="submit" class="ui-btn ui-btn-primary" id="btnExportQuiz" disabled style="padding:10px 24px; font-weight:bold;">
							<span class="dashicons dashicons-download"></span>
							<span class="ui-btn-text"><?php esc_html_e('تصدير وتنزيل ملف JSON', 'use-ilyes'); ?></span>
						</button>
					</div>
				</form>
			</div>
		</div>

		<!-- كارت الاستيراد -->
		<div class="ui-card">
			<div class="ui-card-header">
				<div class="ui-card-title-group">
					<div class="ui-card-badge">
						<span class="dashicons dashicons-upload"></span>
					</div>
					<div class="ui-card-titles">
						<h2><?php esc_html_e('استيراد اختبار من ملف JSON', 'use-ilyes'); ?></h2>
						<p><?php esc_html_e('رفع ملف اختبار وإلحاقه بدورة وموضوع محدد.', 'use-ilyes'); ?></p>
					</div>
				</div>
			</div>

			<div class="ui-card-content">
				<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="use_ilyes_import_quiz" />
					<?php wp_nonce_field('use_ilyes_import_quiz_action', 'import_nonce'); ?>

					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('الدورة المستهدفة', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('الدورة التي سيتم إضافة الاختبار إليها', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<select name="import_course_id" id="importCourseSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #d1d5db;" required>
								<option value=""><?php esc_html_e('-- اختر الدورة المستهدفة --', 'use-ilyes'); ?></option>
								<?php foreach ($courses as $c) : ?>
									<option value="<?php echo esc_attr((string) $c->ID); ?>"><?php echo esc_html($c->post_title); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('الموضوع (Topic)', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('الموضوع الذي سيحتوي الاختبار (اختياري)', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<select name="import_topic_id" id="importTopicSelect" style="width:100%; padding:8px; border-radius:6px; border:1px solid #d1d5db;" disabled>
								<option value="0"><?php esc_html_e('-- موضوع تلقائي أو اختر الدورة أولاً --', 'use-ilyes'); ?></option>
							</select>
						</div>
					</div>

					<div class="ui-form-row">
						<div class="ui-field-label-group">
							<label class="ui-field-label"><?php esc_html_e('ملف الاختبار (JSON)', 'use-ilyes'); ?></label>
							<span class="ui-field-sublabel"><?php esc_html_e('اختر ملف .json للاختبار من جهازك', 'use-ilyes'); ?></span>
						</div>
						<div class="ui-field-control">
							<input type="file" name="quiz_json_file" accept=".json,application/json" required style="width:100%; padding:6px; border:1px solid #d1d5db; border-radius:6px;" />
						</div>
					</div>

					<div style="margin-top:24px; text-align:left;">
						<button type="submit" class="ui-btn ui-btn-primary" style="padding:10px 24px; font-weight:bold;">
							<span class="dashicons dashicons-upload"></span>
							<span class="ui-btn-text"><?php esc_html_e('استيراد وبناء الاختبار', 'use-ilyes'); ?></span>
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
(function($) {
	'use strict';
	const nonce = '<?php echo esc_js(wp_create_nonce('use_ilyes_quiz_tools_nonce')); ?>';

	// Handle Export Course change
	$('#exportCourseSelect').on('change', function() {
		const courseId = $(this).val();
		const $quizSelect = $('#exportQuizSelect');
		const $btn = $('#btnExportQuiz');

		if (!courseId) {
			$quizSelect.html('<option value="">-- اختر الدورة أولاً --</option>').prop('disabled', true);
			$btn.prop('disabled', true);
			return;
		}

		$quizSelect.html('<option value="">جاري جلب الاختبارات...</option>').prop('disabled', true);

		$.get(ajaxurl, {
			action: 'use_ilyes_get_course_quizzes_and_topics',
			course_id: courseId,
			nonce: nonce
		}, function(res) {
			if (res.success && res.data.quizzes.length > 0) {
				let options = '<option value="">-- اختر الاختبار --</option>';
				res.data.quizzes.forEach(function(q) {
					options += '<option value="' + q.id + '">' + q.title + '</option>';
				});
				$quizSelect.html(options).prop('disabled', false);
			} else {
				$quizSelect.html('<option value="">لا توجد اختبارات في هذه الدورة</option>').prop('disabled', true);
				$btn.prop('disabled', true);
			}
		});
	});

	$('#exportQuizSelect').on('change', function() {
		$('#btnExportQuiz').prop('disabled', !$(this).val());
	});

	// Handle Import Course change (to load topics)
	$('#importCourseSelect').on('change', function() {
		const courseId = $(this).val();
		const $topicSelect = $('#importTopicSelect');

		if (!courseId) {
			$topicSelect.html('<option value="0">-- موضوع تلقائي --</option>').prop('disabled', true);
			return;
		}

		$topicSelect.html('<option value="0">جاري جلب المواضيع...</option>').prop('disabled', true);

		$.get(ajaxurl, {
			action: 'use_ilyes_get_course_quizzes_and_topics',
			course_id: courseId,
			nonce: nonce
		}, function(res) {
			if (res.success) {
				let options = '<option value="0">-- إنشاء موضوع جديد تلقائياً --</option>';
				if (res.data.topics && res.data.topics.length > 0) {
					res.data.topics.forEach(function(t) {
						options += '<option value="' + t.id + '">' + t.title + '</option>';
					});
				}
				$topicSelect.html(options).prop('disabled', false);
			}
		});
	});
})(jQuery);
</script>
