<?php
/**
 * Preferences modal template.
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="kosher-cookie-modal" class="kosher-cookie-modal" aria-hidden="true">
	<div class="kosher-cookie-modal__backdrop" data-kosher-action="close-modal"></div>
	<div class="kosher-cookie-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="kosher-cookie-modal-title" aria-describedby="kosher-cookie-modal-description">
		<div class="kosher-cookie-modal__header">
			<div>
				<h2 id="kosher-cookie-modal-title" class="kosher-cookie-modal__title"><?php echo esc_html( kosher_get_setting( 'modal_title', __( 'Privacy Preferences', 'kosher-cookie-consent' ) ) ); ?></h2>
				<p id="kosher-cookie-modal-description" class="kosher-cookie-modal__description"><?php echo esc_html( kosher_get_setting( 'modal_description', __( 'Manage your cookie preferences below.', 'kosher-cookie-consent' ) ) ); ?></p>
			</div>
			<button type="button" class="kosher-cookie-button kosher-cookie-modal__close" data-kosher-action="close-modal" aria-label="<?php echo esc_attr__( 'Close cookie preferences', 'kosher-cookie-consent' ); ?>">
				&times;
			</button>
		</div>

		<ul class="kosher-cookie-modal__list">
			<?php foreach ( $categories as $key => $category ) : ?>
				<li class="kosher-cookie-modal__item">
					<div>
						<h3 class="kosher-cookie-modal__item-title"><?php echo esc_html( $category['label'] ); ?></h3>
						<p class="kosher-cookie-modal__item-copy"><?php echo esc_html( $category['description'] ); ?></p>
					</div>
					<label class="kosher-cookie-toggle" aria-label="<?php echo esc_attr( $category['label'] ); ?>">
						<input
							class="kosher-cookie-toggle__input"
							type="checkbox"
							data-kosher-toggle="<?php echo esc_attr( $key ); ?>"
							<?php checked( ! empty( $category['required'] ) ); ?>
							<?php disabled( ! empty( $category['required'] ) ); ?>
						/>
						<span class="kosher-cookie-toggle__track" aria-hidden="true"></span>
					</label>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="kosher-cookie-modal__actions">
			<button type="button" class="kosher-cookie-button kosher-cookie-button--ghost" data-kosher-action="reject-all">
				<?php echo esc_html( kosher_get_setting( 'reject_text', __( 'Reject All', 'kosher-cookie-consent' ) ) ); ?>
			</button>
			<button type="button" class="kosher-cookie-button kosher-cookie-button--secondary" data-kosher-action="accept-all">
				<?php echo esc_html( kosher_get_setting( 'accept_text', __( 'Accept All', 'kosher-cookie-consent' ) ) ); ?>
			</button>
			<button type="button" class="kosher-cookie-button kosher-cookie-button--primary" data-kosher-action="save-preferences">
				<?php echo esc_html( kosher_get_setting( 'save_text', __( 'Save Preferences', 'kosher-cookie-consent' ) ) ); ?>
			</button>
		</div>
	</div>
</div>
