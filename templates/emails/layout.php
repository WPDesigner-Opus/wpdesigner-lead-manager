<?php
/**
 * HTML email layout.
 *
 * Variables: $heading (string), $content (safe HTML), $brand (string), $color (hex).
 * Copy this file and point the `wdlm_email_layout_template` filter at it to customise.
 *
 * @package WPDesigner\LeadManager
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $heading ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
	<tr>
		<td align="center">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
				<tr>
					<td style="background:<?php echo esc_attr( $color ); ?>;padding:20px 28px;color:#ffffff;font-size:18px;font-weight:600;">
						<?php echo esc_html( $brand ); ?>
					</td>
				</tr>
				<tr>
					<td style="padding:28px;font-size:15px;line-height:1.6;">
						<h2 style="margin:0 0 16px;font-size:20px;color:#0f172a;"><?php echo esc_html( $heading ); ?></h2>
						<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized with wp_kses() by the caller. ?>
					</td>
				</tr>
				<tr>
					<td style="padding:16px 28px;background:#f8fafc;color:#64748b;font-size:12px;border-top:1px solid #e2e8f0;">
						<?php echo esc_html( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ); ?> · <?php echo esc_html( home_url( '/' ) ); ?>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
