<?php
/**
 * Admin settings page controller.
 *
 * @package KosherCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'kosher_get_setting' ) ) {
	/**
	 * Return a plugin setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function kosher_get_setting( $key, $default = '' ) {
		$settings = Kosher_Admin::get_settings();

		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}
}

/**
 * Handles admin settings.
 */
class Kosher_Admin {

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

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Return the option name used by the plugin.
	 *
	 * @return string
	 */
	public static function get_option_name() {
		return 'kosher_cookie_settings';
	}

	/**
	 * Return the default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'banner_text'        => __( 'We use cookies to enhance your browsing experience, analyze site traffic, and provide personalized content. You can accept all cookies, reject non-essential cookies, or manage your preferences at any time.', 'kosher-cookie-consent' ),
			'accept_text'        => __( 'Accept All', 'kosher-cookie-consent' ),
			'reject_text'        => __( 'Reject All', 'kosher-cookie-consent' ),
			'customize_text'     => __( 'Customize', 'kosher-cookie-consent' ),
			'modal_title'        => __( 'Privacy Preferences', 'kosher-cookie-consent' ),
			'modal_description'  => __( 'Manage your cookie preferences below.', 'kosher-cookie-consent' ),
			'analytics_label'    => __( 'Analytics Cookies', 'kosher-cookie-consent' ),
			'marketing_label'    => __( 'Marketing Cookies', 'kosher-cookie-consent' ),
			'save_text'          => __( 'Save Preferences', 'kosher-cookie-consent' ),
			'enable_analytics'   => 1,
			'enable_marketing'   => 1,
		);
	}

	/**
	 * Return plugin settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$legacy_banner_text = 'We use cookies to improve your experience.';
		$default_settings   = self::get_default_settings();
		$settings = get_option( self::get_option_name(), array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( empty( $settings['banner_text'] ) || $legacy_banner_text === $settings['banner_text'] ) {
			$settings['banner_text'] = $default_settings['banner_text'];
		}

		$settings = wp_parse_args( $settings, $default_settings );

		$settings['enable_analytics'] = ! empty( $settings['enable_analytics'] ) ? 1 : 0;
		$settings['enable_marketing'] = ! empty( $settings['enable_marketing'] ) ? 1 : 0;

		return apply_filters( 'kosher_cookie_settings', $settings );
	}

	/**
	 * Register the settings page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'Kosher Cookie Consent', 'kosher-cookie-consent' ),
			__( 'Kosher Cookie Consent', 'kosher-cookie-consent' ),
			'manage_options',
			'kosher-cookie-consent',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'kosher_cookie_settings_group',
			self::get_option_name(),
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_default_settings(),
			)
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$input    = is_array( $input ) ? $input : array();

		$settings = array(
			'banner_text'       => isset( $input['banner_text'] ) ? sanitize_textarea_field( wp_unslash( $input['banner_text'] ) ) : $defaults['banner_text'],
			'accept_text'       => isset( $input['accept_text'] ) ? sanitize_text_field( wp_unslash( $input['accept_text'] ) ) : $defaults['accept_text'],
			'reject_text'       => isset( $input['reject_text'] ) ? sanitize_text_field( wp_unslash( $input['reject_text'] ) ) : $defaults['reject_text'],
			'customize_text'    => isset( $input['customize_text'] ) ? sanitize_text_field( wp_unslash( $input['customize_text'] ) ) : $defaults['customize_text'],
			'modal_title'       => isset( $input['modal_title'] ) ? sanitize_text_field( wp_unslash( $input['modal_title'] ) ) : $defaults['modal_title'],
			'modal_description' => isset( $input['modal_description'] ) ? sanitize_textarea_field( wp_unslash( $input['modal_description'] ) ) : $defaults['modal_description'],
			'analytics_label'   => isset( $input['analytics_label'] ) ? sanitize_text_field( wp_unslash( $input['analytics_label'] ) ) : $defaults['analytics_label'],
			'marketing_label'   => isset( $input['marketing_label'] ) ? sanitize_text_field( wp_unslash( $input['marketing_label'] ) ) : $defaults['marketing_label'],
			'save_text'         => isset( $input['save_text'] ) ? sanitize_text_field( wp_unslash( $input['save_text'] ) ) : $defaults['save_text'],
			'enable_analytics'  => ! empty( $input['enable_analytics'] ) ? 1 : 0,
			'enable_marketing'  => ! empty( $input['enable_marketing'] ) ? 1 : 0,
		);

		add_settings_error(
			'kosher_cookie_settings_messages',
			'kosher_cookie_settings_saved',
			__( 'Settings saved.', 'kosher-cookie-consent' ),
			'updated'
		);

		return $settings;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Kosher Cookie Consent', 'kosher-cookie-consent' ); ?></h1>
			<p><?php echo esc_html__( 'Manage the banner text, modal wording, category labels, and consent UI controls shown to visitors.', 'kosher-cookie-consent' ); ?></p>

			<?php settings_errors( 'kosher_cookie_settings_messages' ); ?>

			<form action="options.php" method="post">
				<?php settings_fields( 'kosher_cookie_settings_group' ); ?>

				<h2 class="title"><?php echo esc_html__( 'Banner Content', 'kosher-cookie-consent' ); ?></h2>
				<table class="form-table widefat striped" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="kosher_banner_text"><?php echo esc_html__( 'Banner Text', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<textarea id="kosher_banner_text" name="kosher_cookie_settings[banner_text]" class="large-text" rows="4"><?php echo esc_textarea( $settings['banner_text'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="kosher_accept_text"><?php echo esc_html__( 'Accept Button Text', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<input id="kosher_accept_text" name="kosher_cookie_settings[accept_text]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['accept_text'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="kosher_reject_text"><?php echo esc_html__( 'Reject Button Text', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<input id="kosher_reject_text" name="kosher_cookie_settings[reject_text]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['reject_text'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="kosher_customize_text"><?php echo esc_html__( 'Customize Button Text', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<input id="kosher_customize_text" name="kosher_cookie_settings[customize_text]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['customize_text'] ); ?>" />
							</td>
						</tr>
					</tbody>
				</table>

				<h2 class="title"><?php echo esc_html__( 'Modal Content', 'kosher-cookie-consent' ); ?></h2>
				<table class="form-table widefat striped" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="kosher_modal_title"><?php echo esc_html__( 'Modal Title', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<input id="kosher_modal_title" name="kosher_cookie_settings[modal_title]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['modal_title'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="kosher_modal_description"><?php echo esc_html__( 'Modal Description', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<textarea id="kosher_modal_description" name="kosher_cookie_settings[modal_description]" class="large-text" rows="4"><?php echo esc_textarea( $settings['modal_description'] ); ?></textarea>
							</td>
						</tr>
					</tbody>
				</table>

				<h2 class="title"><?php echo esc_html__( 'Categories', 'kosher-cookie-consent' ); ?></h2>
				<table class="form-table widefat striped" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Analytics', 'kosher-cookie-consent' ); ?></th>
							<td>
								<label for="kosher_enable_analytics">
									<input id="kosher_enable_analytics" name="kosher_cookie_settings[enable_analytics]" type="checkbox" value="1" <?php checked( $settings['enable_analytics'], 1 ); ?> />
									<?php echo esc_html__( 'Enable Analytics', 'kosher-cookie-consent' ); ?>
								</label>
								<p>
									<label for="kosher_analytics_label"><?php echo esc_html__( 'Analytics Label', 'kosher-cookie-consent' ); ?></label><br />
									<input id="kosher_analytics_label" name="kosher_cookie_settings[analytics_label]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['analytics_label'] ); ?>" />
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Marketing', 'kosher-cookie-consent' ); ?></th>
							<td>
								<label for="kosher_enable_marketing">
									<input id="kosher_enable_marketing" name="kosher_cookie_settings[enable_marketing]" type="checkbox" value="1" <?php checked( $settings['enable_marketing'], 1 ); ?> />
									<?php echo esc_html__( 'Enable Marketing', 'kosher-cookie-consent' ); ?>
								</label>
								<p>
									<label for="kosher_marketing_label"><?php echo esc_html__( 'Marketing Label', 'kosher-cookie-consent' ); ?></label><br />
									<input id="kosher_marketing_label" name="kosher_cookie_settings[marketing_label]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['marketing_label'] ); ?>" />
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2 class="title"><?php echo esc_html__( 'Buttons', 'kosher-cookie-consent' ); ?></h2>
				<table class="form-table widefat striped" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="kosher_save_text"><?php echo esc_html__( 'Save Preferences Button Text', 'kosher-cookie-consent' ); ?></label>
							</th>
							<td>
								<input id="kosher_save_text" name="kosher_cookie_settings[save_text]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['save_text'] ); ?>" />
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button( __( 'Save Settings', 'kosher-cookie-consent' ) ); ?>
			</form>
		</div>
		<?php
	}
}
