<?php
/**
 * Banner template.
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside id="kosher-cookie-banner" class="kosher-cookie-banner" aria-hidden="true" aria-label="<?php echo esc_attr__( 'Cookie consent banner', 'kosher-cookie-consent' ); ?>">
	<div class="kosher-cookie-banner__inner">
		<div class="kosher-cookie-banner__message">
			<p class="kosher-cookie-banner__copy"><?php echo esc_html( kosher_get_setting( 'banner_text', __( 'We use cookies to enhance your browsing experience, analyze site traffic, and provide personalized content. You can accept all cookies, reject non-essential cookies, or manage your preferences at any time.', 'kosher-cookie-consent' ) ) ); ?></p>
		</div>
		<div class="kosher-cookie-banner__actions">
			<button type="button" class="kosher-cookie-button kosher-cookie-button--primary" data-kosher-action="accept-all">
				<?php echo esc_html( kosher_get_setting( 'accept_text', __( 'Accept All', 'kosher-cookie-consent' ) ) ); ?>
			</button>
			<button type="button" class="kosher-cookie-button kosher-cookie-button--secondary" data-kosher-action="reject-all">
				<?php echo esc_html( kosher_get_setting( 'reject_text', __( 'Reject All', 'kosher-cookie-consent' ) ) ); ?>
			</button>
			<button type="button" class="kosher-cookie-button kosher-cookie-button--ghost" data-kosher-action="open-modal" aria-haspopup="dialog">
				<?php echo esc_html( kosher_get_setting( 'customize_text', __( 'Customize', 'kosher-cookie-consent' ) ) ); ?>
			</button>
		</div>
	</div>
</aside>

<button
	type="button"
	class="kosher-cookie-settings-trigger"
	data-kosher-action="open-modal"
	aria-haspopup="dialog"
	aria-label="<?php echo esc_attr( kosher_get_setting( 'customize_text', __( 'Customize', 'kosher-cookie-consent' ) ) ); ?>"
	title="<?php echo esc_attr( kosher_get_setting( 'customize_text', __( 'Customize', 'kosher-cookie-consent' ) ) ); ?>"
>
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path d="M18.9 11.2a3.2 3.2 0 0 1-3.18-3.58 2.7 2.7 0 0 1-2.94-3.74A8.47 8.47 0 1 0 20.1 11.4a2.6 2.6 0 0 1-1.2-.2Zm-8.15 1.05a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3Zm-3.1-3.2a1.35 1.35 0 1 1 0 2.7 1.35 1.35 0 0 1 0-2.7Zm5.55 5.05a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1Zm2.9-3.95a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Z" fill="currentColor"/>
	</svg>
</button>
