<?php
/**
 * Plugin Name: Kosher Cookie Consent
 * Plugin URI:  https://example.com/
 * Description: GDPR-compliant cookie consent management with granular categories, consent logging, script blocking, and Google Consent Mode support.
 * Version:     1.0.0
 * Author:      Kosher
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kosher-cookie-consent
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KOSHER_COOKIE_CONSENT_VERSION', '1.0.0' );
define( 'KOSHER_COOKIE_CONSENT_FILE', __FILE__ );
define( 'KOSHER_COOKIE_CONSENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'KOSHER_COOKIE_CONSENT_URL', plugin_dir_url( __FILE__ ) );

require_once KOSHER_COOKIE_CONSENT_DIR . 'includes/class-kosher-consent.php';
require_once KOSHER_COOKIE_CONSENT_DIR . 'includes/class-kosher-admin.php';
require_once KOSHER_COOKIE_CONSENT_DIR . 'includes/class-kosher-frontend.php';

/**
 * Boot the plugin.
 *
 * @return Kosher_Consent
 */
function kosher_cookie_consent() {
	static $kosher_consent = null;

	if ( null === $kosher_consent ) {
		$kosher_consent = new Kosher_Consent();

		new Kosher_Admin( $kosher_consent );
		new Kosher_Frontend( $kosher_consent );
	}

	return $kosher_consent;
}

register_activation_hook( __FILE__, array( 'Kosher_Consent', 'activate' ) );

add_action( 'plugins_loaded', 'kosher_cookie_consent' );
