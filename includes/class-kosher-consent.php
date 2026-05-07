<?php
/**
 * Core consent service.
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles settings, consent logging, and output filtering.
 */
class Kosher_Consent {

	/**
	 * Settings option key.
	 *
	 * @var string
	 */
	protected $option_name = 'kosher_cookie_settings';

	/**
	 * Consent cookie name.
	 *
	 * @var string
	 */
	protected $cookie_name = 'kosher_consent';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_start_buffer' ), 0 );
	}

	/**
	 * Run plugin activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		$self = new self();

		$self->create_log_table();

		if ( false === get_option( $self->get_option_name(), false ) ) {
			add_option( $self->get_option_name(), $self->get_default_settings() );
		}
	}

	/**
	 * Return the settings option name.
	 *
	 * @return string
	 */
	public function get_option_name() {
		return $this->option_name;
	}

	/**
	 * Return the consent cookie name.
	 *
	 * @return string
	 */
	public function get_cookie_name() {
		return $this->cookie_name;
	}

	/**
	 * Create the consent log table.
	 *
	 * @return void
	 */
	public function create_log_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = $this->get_log_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ip_address varchar(100) NOT NULL,
			user_agent text NOT NULL,
			consent_data longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Get the consent log table name.
	 *
	 * @return string
	 */
	public function get_log_table_name() {
		global $wpdb;

		return $wpdb->prefix . 'kosher_consent_logs';
	}

	/**
	 * Get default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_default_settings() {
		if ( class_exists( 'Kosher_Admin' ) && is_callable( array( 'Kosher_Admin', 'get_default_settings' ) ) ) {
			return Kosher_Admin::get_default_settings();
		}

		return array(
			'banner_text'       => __( 'We use cookies to enhance your browsing experience, analyze site traffic, and provide personalized content. You can accept all cookies, reject non-essential cookies, or manage your preferences at any time.', 'kosher-cookie-consent' ),
			'accept_text'       => __( 'Accept All', 'kosher-cookie-consent' ),
			'reject_text'       => __( 'Reject All', 'kosher-cookie-consent' ),
			'customize_text'    => __( 'Customize', 'kosher-cookie-consent' ),
			'modal_title'       => __( 'Privacy Preferences', 'kosher-cookie-consent' ),
			'modal_description' => __( 'Manage your cookie preferences below.', 'kosher-cookie-consent' ),
			'analytics_label'   => __( 'Analytics Cookies', 'kosher-cookie-consent' ),
			'marketing_label'   => __( 'Marketing Cookies', 'kosher-cookie-consent' ),
			'save_text'         => __( 'Save Preferences', 'kosher-cookie-consent' ),
			'enable_analytics'  => 1,
			'enable_marketing'  => 1,
		);
	}

	/**
	 * Return saved settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings() {
		if ( class_exists( 'Kosher_Admin' ) && is_callable( array( 'Kosher_Admin', 'get_settings' ) ) ) {
			return Kosher_Admin::get_settings();
		}

		return $this->get_default_settings();
	}

	/**
	 * Return available consent categories.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_categories() {
		$settings = $this->get_settings();

		$categories = array(
			'necessary' => array(
				'label'       => __( 'Necessary', 'kosher-cookie-consent' ),
				'description' => __( 'Required for essential site functionality and security.', 'kosher-cookie-consent' ),
				'required'    => true,
				'enabled'     => true,
			),
			'analytics' => array(
				'label'       => ! empty( $settings['analytics_label'] ) ? $settings['analytics_label'] : __( 'Analytics Cookies', 'kosher-cookie-consent' ),
				'description' => __( 'Helps us understand site usage and improve performance.', 'kosher-cookie-consent' ),
				'required'    => false,
				'enabled'     => ! empty( $settings['enable_analytics'] ),
			),
			'marketing' => array(
				'label'       => ! empty( $settings['marketing_label'] ) ? $settings['marketing_label'] : __( 'Marketing Cookies', 'kosher-cookie-consent' ),
				'description' => __( 'Used for advertising, retargeting, and conversion tracking.', 'kosher-cookie-consent' ),
				'required'    => false,
				'enabled'     => ! empty( $settings['enable_marketing'] ),
			),
		);

		$categories = apply_filters( 'kosher_consent_categories', $categories );

		if ( empty( $categories['necessary'] ) || ! is_array( $categories['necessary'] ) ) {
			$categories['necessary'] = array();
		}

		$categories['necessary']['label']       = isset( $categories['necessary']['label'] ) ? $categories['necessary']['label'] : __( 'Necessary', 'kosher-cookie-consent' );
		$categories['necessary']['description'] = isset( $categories['necessary']['description'] ) ? $categories['necessary']['description'] : __( 'Required for essential site functionality and security.', 'kosher-cookie-consent' );
		$categories['necessary']['required']    = true;
		$categories['necessary']['enabled']     = true;

		return $categories;
	}

	/**
	 * Return categories that are enabled and available on the frontend.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_enabled_categories() {
		$categories = $this->get_categories();

		return array_filter(
			$categories,
			static function ( $category ) {
				return ! empty( $category['enabled'] );
			}
		);
	}

	/**
	 * Normalize consent state.
	 *
	 * @param array<string, mixed> $consent Raw consent.
	 * @return array<string, bool>
	 */
	public function normalize_consent( $consent ) {
		$consent    = is_array( $consent ) ? $consent : array();
		$categories = $this->get_categories();
		$normalized = array();

		foreach ( $categories as $key => $category ) {
			if ( ! empty( $category['required'] ) ) {
				$normalized[ $key ] = true;
				continue;
			}

			if ( empty( $category['enabled'] ) ) {
				$normalized[ $key ] = false;
				continue;
			}

			$normalized[ $key ] = ! empty( $consent[ $key ] );
		}

		return $normalized;
	}

	/**
	 * Build the mapping rules array.
	 *
	 * @return array<string, array<string, array<int, string>>>
	 */
	public function get_script_mapping_rules() {
		$rules    = array();
		$default_rules = array(
			'analytics' => array(
				'src'    => array(
					'google-analytics.com',
					'googletagmanager.com/gtag/js',
				),
				'inline' => array(
					'gtag(\'config\', \'G-',
					'gtag(\'config\', \'UA-',
					'ga(',
					'dataLayer.push(',
				),
			),
			'marketing' => array(
				'src'    => array(
					'googleadservices.com',
					'doubleclick.net',
					'googlesyndication.com',
					'connect.facebook.net',
					'facebook.com/tr',
					'googletagmanager.com/gtag/js',
				),
				'inline' => array(
					'gtag(\'config\', \'AW-',
					'fbq(',
					'_fbq.push',
				),
			),
		);

		foreach ( $this->get_categories() as $category_key => $category ) {
			if ( empty( $category['enabled'] ) || ! empty( $category['required'] ) ) {
				continue;
			}

			$rules[ $category_key ] = array(
				'src'    => isset( $default_rules[ $category_key ]['src'] ) ? $default_rules[ $category_key ]['src'] : array(),
				'inline' => isset( $default_rules[ $category_key ]['inline'] ) ? $default_rules[ $category_key ]['inline'] : array(),
			);
		}

		return $rules;
	}

	/**
	 * Start output buffering for script blocking.
	 *
	 * @return void
	 */
	public function maybe_start_buffer() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		do_action( 'kosher_before_scripts_load' );

		ob_start( array( $this, 'filter_output_buffer' ) );
	}

	/**
	 * Filter rendered HTML and block configured scripts.
	 *
	 * @param string $html Full page HTML.
	 * @return string
	 */
	public function filter_output_buffer( $html ) {
		if ( empty( $html ) || ! is_string( $html ) ) {
			return $html;
		}

		$rules = $this->get_script_mapping_rules();

		if ( empty( $rules ) ) {
			return $html;
		}

		$self = $this;

		return preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			static function ( $matches ) use ( $rules, $self ) {
				$attributes = isset( $matches[1] ) ? $matches[1] : '';
				$content    = isset( $matches[2] ) ? $matches[2] : '';

				if ( preg_match( '/\sdata-kosher-skip-blocking\s*=\s*(["\'])1\1/i', $attributes ) ) {
					return $matches[0];
				}

				$type = $self->get_attribute_value( $attributes, 'type' );

				if ( $type && ! in_array( strtolower( $type ), array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
					return $matches[0];
				}

				if ( 'text/plain' === strtolower( $type ) ) {
					return $matches[0];
				}

				$src               = $self->get_attribute_value( $attributes, 'src' );
				$matched_categories = array();

				foreach ( $rules as $category_key => $rule_group ) {
					if ( ! empty( $src ) ) {
						foreach ( $rule_group['src'] as $pattern ) {
							if ( false !== stripos( $src, $pattern ) ) {
								$matched_categories[] = $category_key;
								break;
							}
						}
						continue;
					}

					foreach ( $rule_group['inline'] as $pattern ) {
						if ( false !== stripos( $content, $pattern ) ) {
							$matched_categories[] = $category_key;
							break;
						}
					}
				}

				$matched_categories = array_values( array_unique( $matched_categories ) );

				if ( empty( $matched_categories ) ) {
					return $matches[0];
				}

				$attributes = preg_replace( '/\s(?:type|data-category|data-kosher-category|data-kosher-original-type)\s*=\s*(["\']).*?\1/i', '', $attributes );
				$attributes = trim( preg_replace( '/\s+/', ' ', (string) $attributes ) );

				$new_attributes = ' type="text/plain" data-category="' . esc_attr( implode( ' ', $matched_categories ) ) . '" data-kosher-category="' . esc_attr( implode( ' ', $matched_categories ) ) . '"';

				if ( $type ) {
					$new_attributes .= ' data-kosher-original-type="' . esc_attr( $type ) . '"';
				}

				if ( '' !== $attributes ) {
					$new_attributes .= ' ' . ltrim( $attributes );
				}

				return '<script' . $new_attributes . '>' . $content . '</script>';
			},
			$html
		);
	}

	/**
	 * Extract an attribute value from a script tag attribute string.
	 *
	 * @param string $attributes Raw attribute string.
	 * @param string $attribute Attribute name.
	 * @return string
	 */
	protected function get_attribute_value( $attributes, $attribute ) {
		$pattern = '/\b' . preg_quote( $attribute, '/' ) . '\s*=\s*(["\'])(.*?)\1/i';

		if ( preg_match( $pattern, $attributes, $matches ) ) {
			return html_entity_decode( $matches[2], ENT_QUOTES, get_bloginfo( 'charset' ) );
		}

		$pattern = '/\b' . preg_quote( $attribute, '/' ) . '\s*=\s*([^\s"\']+)/i';

		if ( preg_match( $pattern, $attributes, $matches ) ) {
			return html_entity_decode( $matches[1], ENT_QUOTES, get_bloginfo( 'charset' ) );
		}

		return '';
	}

	/**
	 * Insert a consent proof log entry.
	 *
	 * @param array<string, bool> $consent_data Consent payload.
	 * @return bool
	 */
	public function insert_consent_log( $consent_data ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			$this->get_log_table_name(),
			array(
				'ip_address'   => $this->get_client_ip(),
				'user_agent'   => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
				'consent_data' => wp_json_encode( $this->normalize_consent( $consent_data ) ),
				'created_at'   => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s' )
		);

		return false !== $inserted;
	}

	/**
	 * Build frontend configuration for JS.
	 *
	 * @return array<string, mixed>
	 */
	public function get_frontend_config() {
		$settings = $this->get_settings();

		return array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'kosher_save_consent' ),
			'cookieName' => $this->get_cookie_name(),
			'cookieDays' => 365,
			'categories' => $this->get_categories(),
			'bannerText' => isset( $settings['banner_text'] ) ? $settings['banner_text'] : '',
			'i18n'       => array(
				'settings' => ! empty( $settings['customize_text'] ) ? $settings['customize_text'] : __( 'Customize', 'kosher-cookie-consent' ),
			),
		);
	}

	/**
	 * Get the best-effort client IP address.
	 *
	 * @return string
	 */
	protected function get_client_ip() {
		$candidates = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_CLIENT_IP',
			'REMOTE_ADDR',
		);

		foreach ( $candidates as $candidate ) {
			if ( empty( $_SERVER[ $candidate ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_SERVER[ $candidate ] ) );

			if ( 'HTTP_X_FORWARDED_FOR' === $candidate ) {
				$parts = array_map( 'trim', explode( ',', $value ) );
				$value = isset( $parts[0] ) ? $parts[0] : '';
			}

			if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
				return $value;
			}
		}

		return '';
	}
}
