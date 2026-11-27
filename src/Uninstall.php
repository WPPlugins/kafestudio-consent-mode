<?php
/**
 * Désinstallation : efface les réglages du bandeau. Les modules branchés sur
 * l'action kscm_uninstall effacent leurs propres données.
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class Uninstall {

	public static function run(): void {
		if ( is_multisite() ) {
			// Réseau : chaque site a ses propres réglages.
			foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::cleanSite();
				restore_current_blog();
			}
		} else {
			self::cleanSite();
		}
		delete_metadata( 'user', 0, 'kscm_hide_pro_banner', '', true );
	}

	/** Données du site courant. */
	private static function cleanSite(): void {
		delete_option( Settings::OPTION );
		do_action( 'kscm_uninstall' );
	}
}
