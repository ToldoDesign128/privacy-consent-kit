<?php
/**
 * Plugin Name:       Privacy Consent Kit
 * Description:       Genera privacy policy, cookie policy e banner dei cookie (Consent Mode v2, blocco preventivo) dai servizi realmente usati dal sito, in italiano e in inglese (WPML / Polylang).
 * Version:           0.4.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Federico Toldo
 * License:           GPL-2.0-or-later
 * Text Domain:       privacy-consent-kit
 * Update URI:        https://github.com/ToldoDesign128/privacy-consent-kit
 */

defined( 'ABSPATH' ) || exit;

define( 'PCK_VERSION', '0.4.0' );
define( 'PCK_FILE', __FILE__ );
define( 'PCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCK_URL', plugin_dir_url( __FILE__ ) );
define( 'PCK_OPTION', 'pck_settings' );

require_once PCK_DIR . 'includes/class-pck-i18n.php';
require_once PCK_DIR . 'includes/class-pck-services.php';
require_once PCK_DIR . 'includes/class-pck-settings.php';
require_once PCK_DIR . 'includes/class-pck-policies.php';
require_once PCK_DIR . 'includes/class-pck-banner.php';
require_once PCK_DIR . 'includes/class-pck-scanner.php';
require_once PCK_DIR . 'includes/class-pck-consent-log.php';
require_once PCK_DIR . 'includes/class-pck-terms.php';
require_once PCK_DIR . 'includes/class-pck-updater.php';
require_once PCK_DIR . 'includes/class-pck-admin.php';

add_action( 'plugins_loaded', function () {
	PCK_Policies::init();
	PCK_Banner::init();
	PCK_Scanner::init();
	PCK_Consent_Log::init();
	PCK_Terms::init();
	PCK_Updater::init();
	if ( is_admin() ) {
		PCK_Admin::init();
	}
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( PCK_OPTION ) ) {
		add_option( PCK_OPTION, PCK_Settings::defaults() );
	}
	PCK_Consent_Log::install();
} );

register_deactivation_hook( __FILE__, function () {
	PCK_Scanner::unschedule();
	wp_clear_scheduled_hook( PCK_Consent_Log::CRON );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=privacy-consent-kit' ) ) . '">Impostazioni</a>' );
	return $links;
} );
