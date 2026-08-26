<?php
/**
 * القالب الأساسي لرسائل البريد الإلكتروني (RTL).
 *
 * المتغيرات المتاحة:
 * @var string $body    محتوى البريد HTML (من القالب الفردي).
 * @var array  $data    البيانات المشتركة (site_name, site_url, ...).
 *
 * @package UseIlyes\Templates\Emails
 * @since   1.2.0
 */

defined('ABSPATH') || exit;
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo esc_html($data['site_name'] ?? ''); ?></title>
</head>
<body style="direction:rtl;text-align:right;font-family:Tahoma,'Segoe UI',Arial,sans-serif;background-color:#f4f6f9;margin:0;padding:0;">
	<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color:#f4f6f9;">
		<tr>
			<td style="padding:30px 15px;">
				<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="margin:0 auto;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
					<!-- Header -->
					<tr>
						<td style="background-color:#3b82f6;padding:25px 30px;text-align:center;">
							<h1 style="margin:0;font-size:22px;color:#ffffff;font-weight:700;">
								<?php echo esc_html($data['site_name'] ?? ''); ?>
							</h1>
						</td>
					</tr>
					<!-- Body -->
					<tr>
						<td style="padding:30px;">
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in individual templates
							echo $body;
							?>
						</td>
					</tr>
					<!-- Footer -->
					<tr>
						<td style="padding:20px 30px;border-top:1px solid #e5e7eb;text-align:center;">
							<?php if (!empty($data['footer_note'])) : ?>
								<p style="margin:0 0 10px 0;font-size:13px;color:#6b7280;line-height:1.5;">
									<?php echo nl2br(esc_html($data['footer_note'])); ?>
								</p>
							<?php endif; ?>
							<p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.8;">
								<?php echo esc_html($data['site_name'] ?? ''); ?>
								<br>
								<a href="<?php echo esc_url($data['site_url'] ?? '#'); ?>" style="color:#3b82f6;text-decoration:none;">
									<?php echo esc_url($data['site_url'] ?? ''); ?>
								</a>
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
