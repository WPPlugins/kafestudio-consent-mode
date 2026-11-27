<?php
/**
 * Identifiants Google : contrôle et mise en forme (sans WordPress).
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class GoogleIds {

	/**
	 * ID de mesure GA4 (« G-XXXXXXXXXX »). Tolère minuscules et espaces.
	 * Renvoie null si ce n'est pas un ID GA4 (ex. ancien « UA-… », retiré par Google).
	 */
	public static function normalizeGa4( string $raw ): ?string {
		$id = strtoupper( preg_replace( '/\s+/', '', $raw ) );
		return preg_match( '/^G-[A-Z0-9]{4,15}$/', $id ) ? $id : null;
	}

	/**
	 * ID Google Ads (« AW-123456789 »). Accepte aussi le numéro seul et l'ID suivi
	 * d'un libellé de conversion (« AW-123456789/AbCdEf »), dont seul l'ID est gardé.
	 */
	public static function normalizeAds( string $raw ): ?string {
		$id = strtoupper( preg_replace( '/\s+/', '', $raw ) );
		$id = explode( '/', $id )[0];
		if ( preg_match( '/^\d{6,12}$/', $id ) ) {
			$id = 'AW-' . $id;
		}
		return preg_match( '/^AW-\d{6,12}$/', $id ) ? $id : null;
	}
}
