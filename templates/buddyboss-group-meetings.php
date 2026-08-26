<?php
/**
 * قالب عرض تبويب الاجتماعات داخل مجموعة BuddyBoss Platform.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-group-meetings">
	<div class="use-ilyes-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
		<h2><?php esc_html_e('الاجتماعات المباشرة للمجموعة', 'use-ilyes'); ?></h2>
		<?php if ($is_admin) : ?>
			<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=new')); ?>" class="button button-primary">
				<?php esc_html_e('+ جدولة اجتماع جديد للمجموعة', 'use-ilyes'); ?>
			</a>
		<?php endif; ?>
	</div>

	<?php if (!$is_member && !current_user_can('use_ilyes_manage_all_meetings')) : ?>
		<div class="use-ilyes-notice warning">
			<p><?php esc_html_e('🔒 يجب أن تكون عضواً في هذه المجموعة لمشاهدة الاجتماعات المباشرة وروابط الانضمام.', 'use-ilyes'); ?></p>
		</div>
	<?php elseif (empty($meetings)) : ?>
		<div class="use-ilyes-notice info">
			<p><?php esc_html_e('لا توجد اجتماعات مباشرة مجدولة لهذه المجموعة حالياً.', 'use-ilyes'); ?></p>
		</div>
	<?php else : ?>
		<div class="use-ilyes-meetings-grid">
			<?php foreach ($meetings as $meeting) : 
				$meeting = $service->get_meeting_for_user($meeting['id']);
				$is_enrolled = true; // عضو المجموعة مصرح له
				require USE_ILYES_PATH . 'templates/single-meeting-card.php';
			endforeach; ?>
		</div>
	<?php endif; ?>
</div>
