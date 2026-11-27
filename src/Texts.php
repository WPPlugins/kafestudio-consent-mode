<?php
/**
 * Textes du bandeau : textes par défaut (traduits) complétés par ceux saisis
 * dans les réglages. Le filtre kscm_texts permet de les remplacer.
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class Texts {

	/** Toutes les clés de texte du bandeau, dans l'ordre où elles apparaissent. */
	public const KEYS = [ 'title', 'message', 'policy', 'refuse', 'accept', 'customize', 'analytics_label', 'analytics_desc', 'ads_label', 'ads_desc', 'save', 'close', 'manage' ];

	public static function defaults(): array {
		return [
			'title'           => __( 'Your cookies, your choice', 'kafestudio-consent-mode' ),
			'message'         => __( 'With your consent, we use Google cookies to measure how our site is visited and how well our ads work. You can change your mind at any time.', 'kafestudio-consent-mode' ),
			'policy'          => __( 'Learn more', 'kafestudio-consent-mode' ),
			'refuse'          => __( 'Refuse all', 'kafestudio-consent-mode' ),
			'accept'          => __( 'Accept all', 'kafestudio-consent-mode' ),
			'customize'       => __( 'Choose by category', 'kafestudio-consent-mode' ),
			'analytics_label' => __( 'Audience measurement', 'kafestudio-consent-mode' ),
			'analytics_desc'  => __( 'Google Analytics: pages viewed, length of visits, where visitors come from.', 'kafestudio-consent-mode' ),
			'ads_label'       => __( 'Advertising', 'kafestudio-consent-mode' ),
			'ads_desc'        => __( 'Google Ads: knowing whether our ads bring visits and orders, and showing our ads again to people who visited the site.', 'kafestudio-consent-mode' ),
			'save'            => __( 'Save my choices', 'kafestudio-consent-mode' ),
			'close'           => __( 'Close without changing anything', 'kafestudio-consent-mode' ),
			'manage'          => __( 'Manage my cookies', 'kafestudio-consent-mode' ),
		];
	}

	/** Textes de la langue du site : ceux des réglages quand ils sont remplis, sinon ceux par défaut. */
	public static function base( array $settings ): array {
		$texts = self::defaults();
		foreach ( $settings['texts'] as $key => $value ) {
			if ( '' !== $value && isset( $texts[ $key ] ) ) {
				$texts[ $key ] = $value;
			}
		}
		return $texts;
	}

	/** Textes à afficher : ceux des réglages, éventuellement remplacés par le filtre kscm_texts. */
	public static function current( ?array $settings = null ): array {
		$settings = $settings ?? Settings::get();
		$texts    = self::base( $settings );
		/**
		 * Textes du bandeau (par exemple pour une autre langue).
		 *
		 * @param array $texts    Clés de Texts::KEYS.
		 * @param array $settings Réglages du bandeau.
		 */
		$filtered = apply_filters( 'kscm_texts', $texts, $settings );
		return is_array( $filtered ) ? array_merge( $texts, array_intersect_key( $filtered, $texts ) ) : $texts;
	}
}
