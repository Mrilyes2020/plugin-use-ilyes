<?php
/**
 * قالب جدول عرض الاجتماعات في لوحة التحكم.
 *
 * @package UseIlyes\Admin\Views
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$items       = $results['items'];
$total       = $results['total'];
$total_pages = $results['total_pages'];
$paged       = max(1, absint($_GET['paged'] ?? 1));

?>
<div class="wrap use-ilyes-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e('اجتماعات Zoom', 'use-ilyes'); ?></h1>
	<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=new')); ?>" class="page-title-action">
		<?php esc_html_e('إضافة اجتماع جديد', 'use-ilyes'); ?>
	</a>

	<?php if (isset($_GET['message'])) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				$msg = sanitize_key($_GET['message']);
				if ('created' === $msg) {
					esc_html_e('تم إنشاء الاجتماع بنجاح ومزامنته مع Zoom.', 'use-ilyes');
				} elseif ('updated' === $msg) {
					esc_html_e('تم تحديث بيانات الاجتماع بنجاح.', 'use-ilyes');
				} elseif ('deleted' === $msg) {
					esc_html_e('تم حذف الاجتماع بنجاح من الموقع ومن Zoom.', 'use-ilyes');
				}
				?>
			</p>
		</div>
	<?php endif; ?>

	<hr class="wp-header-end" />

	<form method="get">
		<input type="hidden" name="page" value="use-ilyes" />
		<p class="search-box">
			<label class="screen-reader-text" for="meeting-search-input"><?php esc_html_e('بحث في الاجتماعات:', 'use-ilyes'); ?></label>
			<input type="search" id="meeting-search-input" name="s" value="<?php echo esc_attr($_GET['s'] ?? ''); ?>" />
			<input type="submit" id="search-submit" class="button" value="<?php esc_attr_e('بحث', 'use-ilyes'); ?>" />
		</p>
	</form>

	<table class="wp-list-table widefat fixed striped table-view-list">
		<thead>
			<tr>
				<th><?php esc_html_e('العنوان', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('رقم Zoom ID', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('موعد البدء', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('المدة', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('الحالة', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('الارتباط', 'use-ilyes'); ?></th>
				<th><?php esc_html_e('إجراءات', 'use-ilyes'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($items)) : ?>
				<tr>
					<td colspan="7"><?php esc_html_e('لا توجد اجتماعات بعد.', 'use-ilyes'); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ($items as $meeting) : ?>
					<tr>
						<td>
							<strong>
								<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=edit&id=' . $meeting['id'])); ?>">
									<?php echo esc_html($meeting['title']); ?>
								</a>
							</strong>
						</td>
						<td><code><?php echo esc_html($meeting['zoom_meeting_id']); ?></code></td>
						<td>
							<?php echo esc_html(wp_date('Y-m-d H:i', strtotime($meeting['start_time']))); ?>
							<br />
							<small class="description"><?php echo esc_html($meeting['timezone']); ?></small>
						</td>
						<td><?php printf(esc_html__('%d دقيقة', 'use-ilyes'), absint($meeting['duration'])); ?></td>
						<td>
							<span class="use-ilyes-meeting-status <?php echo esc_attr($meeting['status']); ?>">
								<?php
								$status_labels = [
									'scheduled' => __('مجدول', 'use-ilyes'),
									'started'   => __('قيد التشغيل', 'use-ilyes'),
									'ended'     => __('منتهي', 'use-ilyes'),
									'cancelled' => __('ملغي', 'use-ilyes'),
								];
								echo esc_html($status_labels[$meeting['status']] ?? $meeting['status']);
								?>
							</span>
						</td>
						<td>
							<?php
							if (!empty($meeting['course_id'])) {
								printf('<div><strong>%s:</strong> #%d</div>', esc_html__('مقرر', 'use-ilyes'), absint($meeting['course_id']));
							}
							if (!empty($meeting['group_id'])) {
								printf('<div><strong>%s:</strong> #%d</div>', esc_html__('مجموعة', 'use-ilyes'), absint($meeting['group_id']));
							}
							if (empty($meeting['course_id']) && empty($meeting['group_id'])) {
								echo '<span class="description">—</span>';
							}
							?>
						</td>
						<td>
							<?php if (!empty($meeting['start_url']) && (current_user_can('use_ilyes_manage_all_meetings') || (int) $meeting['host_id'] === get_current_user_id())) : ?>
								<a href="<?php echo esc_url($meeting['start_url']); ?>" target="_blank" class="button button-small button-primary">
									<?php esc_html_e('بدء الاجتماع', 'use-ilyes'); ?>
								</a>
							<?php endif; ?>

							<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=edit&id=' . $meeting['id'])); ?>" class="button button-small">
								<?php esc_html_e('تعديل', 'use-ilyes'); ?>
							</a>

							<a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=use_ilyes_delete_meeting&id=' . $meeting['id']), 'use_ilyes_delete_meeting_' . $meeting['id'])); ?>" 
							   class="button button-small button-link-delete" 
							   onclick="return confirm('<?php echo esc_js(__('هل أنت متأكد من رغبتك في حذف هذا الاجتماع نهائياً؟', 'use-ilyes')); ?>');">
								<?php esc_html_e('حذف', 'use-ilyes'); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ($total_pages > 1) : ?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<span class="displaying-num"><?php printf(esc_html__('%d اجتماع', 'use-ilyes'), $total); ?></span>
				<?php
				echo paginate_links([
					'base'    => add_query_arg('paged', '%#%'),
					'format'  => '',
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
					'total'   => $total_pages,
					'current' => $paged,
				]);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
