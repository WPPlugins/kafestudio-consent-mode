<?php
/**
 * Plugin Name:       Kafé Consent Mode for GA4 & Google Ads
 * Description:       A cookie banner for sites that only use Google Analytics 4 and Google Ads: Google Consent Mode v2, Google tags held back until consent, refusing as easy as accepting.
 * Version:           0.1.7
 * Author:            Kafé Studio
 * Author URI:        https://kafestudio.fr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kafestudio-consent-mode
 * Requires at least: 6.9
 * Requires PHP:      8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'KSCM_VERSION', '0.1.7' );
define( 'KSCM_FILE', __FILE__ );
define( 'KSCM_DIR', plugin_dir_path( __FILE__ ) );
define( 'KSCM_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'KafeStudio\\ConsentMode\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$file = KSCM_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);


register_activation_hook( __FILE__, [ \KafeStudio\ConsentMode\Plugin::class, 'activate' ] );

add_action( 'plugins_loaded', [ \KafeStudio\ConsentMode\Plugin::class, 'boot' ] );
