<?php
/**
 * Settings page with the opt-in switch for the AI readable widget content.
 *
 * @package EmbedSocial
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'EmbedSocial_Settings' ) ) {
	return;
}

/**
 * Settings > EmbedSocial.
 */
class EmbedSocial_Settings {

	const PAGE_SLUG       = 'embedsocial';
	const OPTION_GROUP    = 'embedsocial';
	const SECTION_ID      = 'embedsocial_fragment';
	const FRAGMENT_OPTION = 'embedsocial_fragment_enabled';
	const CAPABILITY      = 'manage_options';

	/**
	 * Hooks the settings page.
	 *
	 * @param string $plugin_file Main plugin file.
	 */
	public static function register( $plugin_file ) {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'update_option_' . self::FRAGMENT_OPTION, array( __CLASS__, 'handle_option_change' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( $plugin_file ), array( __CLASS__, 'add_action_link' ) );
	}

	/**
	 * Whether the site owner switched the AI readable content on.
	 *
	 * @return bool
	 */
	public static function is_fragment_enabled() {
		return '1' === (string) get_option( self::FRAGMENT_OPTION, '0' );
	}

	/**
	 * Adds the page under Settings.
	 */
	public static function add_page() {
		add_options_page(
			__( 'EmbedSocial', 'embedalbum-pro' ),
			__( 'EmbedSocial', 'embedalbum-pro' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Registers the option, its section and its field.
	 */
	public static function register_setting() {
		register_setting(
			self::OPTION_GROUP,
			self::FRAGMENT_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_flag' ),
				'default'           => '0',
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			self::SECTION_ID,
			__( 'AI readable content', 'embedalbum-pro' ),
			array( __CLASS__, 'render_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			self::FRAGMENT_OPTION,
			__( 'Text version of widgets', 'embedalbum-pro' ),
			array( __CLASS__, 'render_field' ),
			self::PAGE_SLUG,
			self::SECTION_ID
		);
	}

	/**
	 * Reduces the submitted value to '1' or '0'.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_flag( $value ) {
		return '1' === (string) $value ? '1' : '0';
	}

	/**
	 * Removes the cached fragments when the feature is switched off.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 */
	public static function handle_option_change( $old_value, $new_value ) {
		if ( '1' !== (string) $new_value ) {
			EmbedSocial_Fragment_Client::clear_cache();
		}
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public static function add_action_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'embedalbum-pro' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Prints the section description.
	 */
	public static function render_section() {
		echo '<p>';
		esc_html_e( 'AI agents and crawlers that do not run JavaScript cannot read a widget. This option prints a plain text version of each widget in the page, hidden from visitors, so they can.', 'embedalbum-pro' );
		echo '</p>';

		if ( ! EmbedSocial_Fragment_Client::is_supported() ) {
			echo '<div class="notice notice-warning inline"><p>';
			esc_html_e( 'This option needs WordPress 6.2 or newer. On this site it has no effect.', 'embedalbum-pro' );
			echo '</p></div>';
		}
	}

	/**
	 * Prints the checkbox.
	 */
	public static function render_field() {
		printf(
			'<label for="%1$s"><input type="checkbox" id="%1$s" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( self::FRAGMENT_OPTION ),
			checked( self::is_fragment_enabled(), true, false ),
			esc_html__( 'Add a text version to widgets placed with the [embedsocial_hashtag] shortcode', 'embedalbum-pro' )
		);

		echo '<p class="description">';
		esc_html_e( 'When this is on, your site\'s server requests the text of each widget (up to 20 items) from embedsocial.com and caches it. Only the widget ID is sent. It is off by default.', 'embedalbum-pro' );
		echo '</p><p class="description">';
		esc_html_e( 'To leave one widget out, add fragment="no" to its shortcode.', 'embedalbum-pro' );
		echo '</p>';
	}

	/**
	 * Prints the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1><form action="options.php" method="post">';
		settings_fields( self::OPTION_GROUP );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();
		echo '</form></div>';
	}
}
