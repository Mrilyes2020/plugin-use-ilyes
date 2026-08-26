<?php
/**
 * قالب نموذج إنشاء وتعديل الاجتماع في لوحة التحكم.
 *
 * @package UseIlyes\Admin\Views
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$is_edit = !empty($meeting['id']);
$title   = $is_edit ? __('تعديل اجتماع Zoom', 'use-ilyes') : __('إضافة اجتماع Zoom جديد', 'use-ilyes');

// القيم الافتراضية
$meeting_title = $meeting['title'] ?? '';
$description   = $meeting['description'] ?? '';
$start_time    = !empty($meeting['start_time']) ? wp_date('Y-m-d\TH:i', strtotime($meeting['start_time'])) : wp_date('Y-m-d\TH:i', time() + 3600);
$duration      = $meeting['duration'] ?? 60;
$timezone      = $meeting['timezone'] ?? wp_timezone_string();
$password      = $meeting['plain_password'] ?? '';
$course_id     = $meeting['course_id'] ?? 0;
$group_id      = $meeting['group_id'] ?? 0;

$settings           = $meeting['settings'] ?? [];
$host_video         = !empty($settings['host_video']);
$participant_video  = !empty($settings['participant_video']);
$join_before_host   = !empty($settings['join_before_host']);
$mute_upon_entry    = !empty($settings['mute_upon_entry']);
$waiting_room       = !empty($settings['waiting_room']);

?>
<div class="wrap use-ilyes-wrap">
	<h1><?php echo esc_html($title); ?></h1>

	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
		<input type="hidden" name="action" value="use_ilyes_save_meeting" />
		<input type="hidden" name="meeting_id" value="<?php echo esc_attr($meeting['id'] ?? 0); ?>" />
		<?php wp_nonce_field('use_ilyes_save_meeting_action', 'use_ilyes_meeting_nonce'); ?>

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="meeting-title"><?php esc_html_e('عنوان الاجتماع', 'use-ilyes'); ?> <span class="description">(<?php esc_html_e('مطلوب', 'use-ilyes'); ?>)</span></label>
					</th>
					<td>
						<input type="text" id="meeting-title" name="title" value="<?php echo esc_attr($meeting_title); ?>" class="regular-text" required />
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="meeting-desc"><?php esc_html_e('الوصف / الأجندة', 'use-ilyes'); ?></label>
					</th>
					<td>
						<textarea id="meeting-desc" name="description" rows="4" class="large-text"><?php echo esc_textarea($description); ?></textarea>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="meeting-start-time"><?php esc_html_e('تاريخ ووقت البدء', 'use-ilyes'); ?></label>
					</th>
					<td>
						<input type="datetime-local" id="meeting-start-time" name="start_time" value="<?php echo esc_attr($start_time); ?>" required />
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="meeting-duration"><?php esc_html_e('المدة (بالدقائق)', 'use-ilyes'); ?></label>
					</th>
					<td>
						<input type="number" id="meeting-duration" name="duration" value="<?php echo esc_attr($duration); ?>" min="15" max="480" step="5" class="small-text" />
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="meeting-timezone"><?php esc_html_e('المنطقة الزمنية', 'use-ilyes'); ?></label>
					</th>
					<td>
						<input type="text" id="meeting-timezone" name="timezone" value="<?php echo esc_attr($timezone); ?>" class="regular-text" />
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="meeting-password"><?php esc_html_e('كلمة مرور الاجتماع', 'use-ilyes'); ?></label>
					</th>
					<td>
						<input type="text" id="meeting-password" name="password" value="<?php echo esc_attr($password); ?>" class="regular-text" maxlength="32" />
						<p class="description"><?php esc_html_e('اتركه فارغاً ليقوم Zoom بتوليد كلمة مرور عشوائية.', 'use-ilyes'); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e('الارتباط والربط', 'use-ilyes'); ?></th>
					<td>
						<p>
							<label for="meeting-course-id"><?php esc_html_e('رقم المقرر (Tutor Course ID):', 'use-ilyes'); ?></label>
							<input type="number" id="meeting-course-id" name="course_id" value="<?php echo esc_attr($course_id ?: ''); ?>" class="small-text" />
						</p>
						<p>
							<label for="meeting-group-id"><?php esc_html_e('رقم المجموعة (BuddyBoss Group ID):', 'use-ilyes'); ?></label>
							<input type="number" id="meeting-group-id" name="group_id" value="<?php echo esc_attr($group_id ?: ''); ?>" class="small-text" />
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e('خيارات Zoom الإضافية', 'use-ilyes'); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="settings_host_video" value="1" <?php checked($host_video); ?> />
								<?php esc_html_e('تشغيل كاميرا المضيف عند الدخول', 'use-ilyes'); ?>
							</label><br />

							<label>
								<input type="checkbox" name="settings_participant_video" value="1" <?php checked($participant_video); ?> />
								<?php esc_html_e('تشغيل كاميرا المشاركين عند الدخول', 'use-ilyes'); ?>
							</label><br />

							<label>
								<input type="checkbox" name="settings_mute_upon_entry" value="1" <?php checked($mute_upon_entry); ?> />
								<?php esc_html_e('كتم صوت المشاركين عند الانضمام', 'use-ilyes'); ?>
							</label><br />

							<label>
								<input type="checkbox" name="settings_join_before_host" value="1" <?php checked($join_before_host); ?> />
								<?php esc_html_e('السماح للمشاركين بالانضمام قبل المضيف', 'use-ilyes'); ?>
							</label><br />

							<label>
								<input type="checkbox" name="settings_waiting_room" value="1" <?php checked($waiting_room); ?> />
								<?php esc_html_e('تفعيل غرفة الانتظار (Waiting Room)', 'use-ilyes'); ?>
							</label>
						</fieldset>
					</td>
				</tr>
			</tbody>
		</table>

		<?php submit_button($is_edit ? __('حفظ التعديلات', 'use-ilyes') : __('إنشاء الاجتماع الآن', 'use-ilyes')); ?>
	</form>
</div>
