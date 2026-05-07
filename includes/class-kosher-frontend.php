<?php
/**
 * Frontend controller.
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles frontend rendering and AJAX.
 */
class Kosher_Frontend {

	/**
	 * Consent service.
	 *
	 * @var Kosher_Consent
	 */
	protected $consent;

	/**
	 * Constructor.
	 *
	 * @param Kosher_Consent $consent Consent service.
	 */
	public function __construct( Kosher_Consent $consent ) {
		$this->consent = $consent;

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'print_google_consent_mode_defaults' ), 0 );
		add_action( 'wp_footer', array( $this, 'render_ui' ), 20 );
		add_action( 'wp_ajax_kosher_save_consent', array( $this, 'handle_save_consent' ) );
		add_action( 'wp_ajax_nopriv_kosher_save_consent', array( $this, 'handle_save_consent' ) );
		add_shortcode( 'kosher_cookie_settings', array( $this, 'render_settings_shortcode' ) );
		add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 10, 3 );
	}

	/**
	 * Enqueue CSS and JS.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( is_admin() ) {
			return;
		}

		wp_enqueue_style(
			'kosher-consent',
			KOSHER_COOKIE_CONSENT_URL . 'assets/css/consent.css',
			array(),
			KOSHER_COOKIE_CONSENT_VERSION
		);

		wp_enqueue_script(
			'kosher-consent',
			KOSHER_COOKIE_CONSENT_URL . 'assets/js/consent.js',
			array(),
			KOSHER_COOKIE_CONSENT_VERSION,
			true
		);

		wp_localize_script(
			'kosher-consent',
			'kosherConsentConfig',
			$this->consent->get_frontend_config()
		);

	}

	/**
	 * Add defer to the plugin JS asset.
	 *
	 * @param string $tag Script tag HTML.
	 * @param string $handle Script handle.
	 * @param string $src Script URL.
	 * @return string
	 */
	public function add_defer_attribute( $tag, $handle, $src ) {
		if ( 'kosher-consent' !== $handle ) {
			return $tag;
		}

		if ( false !== strpos( $tag, ' defer ' ) || false !== strpos( $tag, ' defer>' ) ) {
			return $tag;
		}

		return sprintf( '<script src="%1$s" id="%2$s-js" defer></script>', esc_url( $src ), esc_attr( $handle ) );
	}

	/**
	 * Print Google Consent Mode defaults in the document head.
	 *
	 * @return void
	 */
	public function print_google_consent_mode_defaults() {
		if ( is_admin() ) {
			return;
		}

		$defaults = array(
			'ad_storage'            => 'denied',
			'ad_user_data'          => 'denied',
			'ad_personalization'    => 'denied',
			'analytics_storage'     => 'denied',
			'functionality_storage' => 'granted',
			'security_storage'      => 'granted',
			'wait_for_update'       => 500,
		);
		?>
		<script id="kosher-google-consent-mode" data-kosher-skip-blocking="1">
			window.dataLayer = window.dataLayer || [];
			window.gtag = window.gtag || function(){dataLayer.push(arguments);};
			window.gtag('consent', 'default', <?php echo wp_json_encode( $defaults ); ?>);
		</script>
		<?php
	}

	/**
	 * Render banner and modal templates.
	 *
	 * @return void
	 */
	public function render_ui() {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		$categories = $this->consent->get_enabled_categories();

		$this->render_template(
			'banner'
		);

		$this->render_template(
			'modal',
			array(
				'categories' => $categories,
			)
		);
	}

	/**
	 * Render a template file.
	 *
	 * @param string               $template Template slug.
	 * @param array<string, mixed> $args Template args.
	 * @return void
	 */
	protected function render_template( $template, $args = array() ) {
		$template_path = KOSHER_COOKIE_CONSENT_DIR . 'templates/' . $template . '.php';

		if ( ! file_exists( $template_path ) ) {
			return;
		}

		extract( $args, EXTR_SKIP );

		include $template_path;
	}

	/**
	 * AJAX handler for consent persistence proof logs.
	 *
	 * @return void
	 */
	public function handle_save_consent() {
		if ( ! check_ajax_referer( 'kosher_save_consent', 'nonce', false ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid request.', 'kosher-cookie-consent' ),
				),
				403
			);
		}

		$raw_consent = isset( $_POST['consent'] ) ? wp_unslash( $_POST['consent'] ) : '';
		$decoded     = json_decode( (string) $raw_consent, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Consent data is missing or invalid.', 'kosher-cookie-consent' ),
				),
				400
			);
		}

		$consent = $this->consent->normalize_consent( $decoded );
		$logged  = $this->consent->insert_consent_log( $consent );

		wp_send_json_success(
			array(
				'consent' => $consent,
				'logged'  => $logged,
			)
		);
	}

	/**
	 * Render the settings button shortcode.
	 *
	 * @return string
	 */
	public function render_settings_shortcode() {
		return sprintf(
			'<button type="button" class="kosher-cookie-settings-trigger kosher-cookie-settings-trigger--shortcode" data-kosher-action="open-modal" aria-haspopup="dialog" aria-label="%1$s" title="%1$s"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18.9 11.2a3.2 3.2 0 0 1-3.18-3.58 2.7 2.7 0 0 1-2.94-3.74A8.47 8.47 0 1 0 20.1 11.4a2.6 2.6 0 0 1-1.2-.2Zm-8.15 1.05a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3Zm-3.1-3.2a1.35 1.35 0 1 1 0 2.7 1.35 1.35 0 0 1 0-2.7Zm5.55 5.05a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1Zm2.9-3.95a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Z" fill="currentColor"/></svg></button>',
			esc_attr( kosher_get_setting( 'customize_text', __( 'Customize', 'kosher-cookie-consent' ) ) )
		);
	}
}
