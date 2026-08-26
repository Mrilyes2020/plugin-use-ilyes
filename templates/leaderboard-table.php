<?php
/**
 * قالب جدول المتصدرين للواجهة الأمامية (Leaderboard Table Template).
 *
 * @package UseIlyes\Templates
 * @since   1.4.0
 *
 * @var array<int, array<string, mixed>> $leaderboard
 * @var string                           $scope
 * @var int                              $course_id
 * @var int                              $current_user_rank
 * @var int                              $current_user_points
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>

<div class="use-ilyes-leaderboard-wrapper" style="direction: rtl; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Cairo, sans-serif; margin: 24px 0;">
	<div style="background: #ffffff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; overflow: hidden;">
		
		<!-- Header -->
		<div style="padding: 20px 24px; background: linear-gradient(135deg, #0071E3 0%, #1d4ed8 100%); color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
			<div style="display: flex; align-items: center; gap: 12px;">
				<span style="font-size: 26px;">🏆</span>
				<div>
					<h3 style="margin: 0; font-size: 18px; font-weight: 700; color: #ffffff;">
						<?php echo 'course' === $scope ? esc_html__('لوحة متصدري الدورة', 'use-ilyes') : esc_html__('لوحة المتصدرين العامة للمنصة', 'use-ilyes'); ?>
					</h3>
					<p style="margin: 2px 0 0 0; font-size: 12px; color: rgba(255, 255, 255, 0.8);">
						<?php esc_html_e('ترتيب الطلاب الأكثر تفاعلاً وإنجازاً للنقاط', 'use-ilyes'); ?>
					</p>
				</div>
			</div>
			<div style="background: rgba(255, 255, 255, 0.2); padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
				<?php printf(esc_html__('أفضل %d طلاب', 'use-ilyes'), count($leaderboard)); ?>
			</div>
		</div>

		<!-- List -->
		<?php if (empty($leaderboard)) : ?>
			<div style="padding: 40px 20px; text-align: center; color: #64748b;">
				<span style="font-size: 36px; display: block; margin-bottom: 8px;">🌟</span>
				<h4 style="margin: 0 0 4px 0; color: #1e293b;"><?php esc_html_e('كن أول المتصدرين!', 'use-ilyes'); ?></h4>
				<p style="font-size: 13px; margin: 0;"><?php esc_html_e('أكمل الدروس والاختبارات واكسب النقاط لتظهر في لوحة الشرف.', 'use-ilyes'); ?></p>
			</div>
		<?php else : ?>
			<div style="display: grid;">
				<?php 
				$rank = 1;
				$current_user_id = get_current_user_id();

				foreach ($leaderboard as $item) : 
					$is_me = $current_user_id === (int) $item['user_id'];
					$badge = match ($rank) {
						1 => '🥇',
						2 => '🥈',
						3 => '🥉',
						default => '#' . $rank,
					};
					$bg_style = $is_me ? 'background: #eff6ff; border-inline-start: 4px solid #0071E3;' : ('background: ' . ($rank % 2 === 0 ? '#fafafa' : '#ffffff') . ';');
				?>
					<div style="<?php echo esc_attr($bg_style); ?> display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;">
						<div style="display: flex; align-items: center; gap: 14px;">
							<div style="width: 32px; font-size: 18px; font-weight: 700; text-align: center; color: #475569;">
								<?php echo esc_html($badge); ?>
							</div>
							<img src="<?php echo esc_url($item['avatar_url']); ?>" alt="<?php echo esc_attr($item['display_name']); ?>" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0;" />
							<div>
								<div style="font-size: 14px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 6px;">
									<span><?php echo esc_html($item['display_name']); ?></span>
									<?php if ($is_me) : ?>
										<span style="font-size: 10px; background: #0071E3; color: #ffffff; padding: 2px 6px; border-radius: 10px;"><?php esc_html_e('أنت', 'use-ilyes'); ?></span>
									<?php endif; ?>
								</div>
								<div style="font-size: 11px; color: #64748b; margin-top: 2px;">
									🎓 <?php esc_html_e('طالب متميز', 'use-ilyes'); ?>
								</div>
							</div>
						</div>

						<div style="display: flex; align-items: center; gap: 8px;">
							<div style="background: #f1f5f9; color: #0071E3; font-weight: 800; font-size: 14px; padding: 6px 14px; border-radius: 20px; font-variant-numeric: tabular-nums;">
								⚡ <?php echo number_format_i18n((int) $item['total_points']); ?> <?php esc_html_e('نقطة', 'use-ilyes'); ?>
							</div>
						</div>
					</div>
				<?php 
					$rank++;
				endforeach; 
				?>
			</div>
		<?php endif; ?>

		<!-- User Rank Banner if logged in -->
		<?php if (is_user_logged_in() && $current_user_rank > 0) : ?>
			<div style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; font-size: 13px;">
				<span style="color: #475569;">
					<?php printf(esc_html__('ترتيبك الحالي: المركز #%d', 'use-ilyes'), $current_user_rank); ?>
				</span>
				<strong style="color: #0071E3;">
					<?php printf(esc_html__('رصيدك: %s نقطة', 'use-ilyes'), number_format_i18n($current_user_points)); ?>
				</strong>
			</div>
		<?php endif; ?>

	</div>
</div>
