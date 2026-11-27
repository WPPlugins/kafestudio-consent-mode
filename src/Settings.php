<?php
/**
 * Réglages du bandeau, stockés dans une seule option (kscm_settings).
 *
 * La validation (sanitize) est pure : elle ne dépend pas de WordPress, ce qui
 * permet de la tester en PHP seul (tests/run.php).
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'kscm_settings';

	/** Textes modifiables depuis l'onglet Réglages (vide = texte par défaut traduit). */
	public const TEXT_FIELDS = [ 'title', 'message', 'analytics_desc', 'ads_desc' ];

	public const POSITIONS = [ 'left', 'right', 'bar' ];
	public const THEMES    = [ 'light', 'dark' ];
	/** Réglage « Plugin language » : langue du site, ou anglais, français, espagnol, allemand, italien imposé. */
	public const PLUGIN_LANGS = [ 'site', 'en', 'fr', 'es', 'de', 'it' ];

	public static function defaults(): array {
		return [
			'ga_id'         => '',
			'ads_id'        => '',
			'analytics'     => true,
			'ads'           => true,
			'block_others'  => true,
			'position'      => 'left',
			'theme'         => 'light',
			'accent'        => '#1f5fbf',
			'manage_button' => true,
			'policy_page'   => 0,
			'texts'         => array_fill_keys( self::TEXT_FIELDS, '' ),
			// Révision du bandeau : l'augmenter redemande leur choix à tous les visiteurs.
			'rev'           => 1,
			'plugin_lang'   => 'site',
		];
	}

	public static function get(): array {
		$saved = function_exists( 'get_option' ) ? get_option( self::OPTION, [] ) : [];
		return self::merge( is_array( $saved ) ? $saved : [] );
	}

	public static function merge( array $saved ): array {
		$settings          = array_merge( self::defaults(), array_intersect_key( $saved, self::defaults() ) );
		$settings['texts'] = array_merge( self::defaults()['texts'], is_array( $settings['texts'] ) ? array_intersect_key( $settings['texts'], self::defaults()['texts'] ) : [] );
		return $settings;
	}

	/**
	 * Nettoie les valeurs envoyées par le formulaire. Les identifiants Google mal
	 * formés sont ignorés (l'ancien est gardé) et signalés dans $errors.
	 *
	 * @param array $input   Valeurs brutes du formulaire (déjà sans slashes).
	 * @param array $current Réglages actuels.
	 * @param array $errors  Reçoit les codes d'erreur : 'ga_id', 'ads_id', 'no_category'.
	 */
	public static function sanitize( array $input, array $current, array &$errors = [] ): array {
		$out = self::merge( $current );

		foreach ( [ 'ga_id' => [ GoogleIds::class, 'normalizeGa4' ], 'ads_id' => [ GoogleIds::class, 'normalizeAds' ] ] as $key => $normalize ) {
			$raw = trim( (string) ( $input[ $key ] ?? '' ) );
			if ( '' === $raw ) {
				$out[ $key ] = '';
				continue;
			}
			$id = $normalize( $raw );
			if ( null === $id ) {
				$errors[] = $key;
			} else {
				$out[ $key ] = $id;
			}
		}

		foreach ( [ 'analytics', 'ads', 'block_others', 'manage_button' ] as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] );
		}
		if ( ! $out['analytics'] && ! $out['ads'] ) {
			$errors[]         = 'no_category';
			$out['analytics'] = true;
		}

		$out['position'] = in_array( $input['position'] ?? '', self::POSITIONS, true ) ? $input['position'] : 'left';
		$out['theme']    = in_array( $input['theme'] ?? '', self::THEMES, true ) ? $input['theme'] : 'light';
		$out['accent']   = preg_match( '/^#[0-9a-fA-F]{6}$/', (string) ( $input['accent'] ?? '' ) ) ? strtolower( $input['accent'] ) : self::defaults()['accent'];

		$out['policy_page'] = max( 0, (int) ( $input['policy_page'] ?? 0 ) );
		$out['plugin_lang'] = in_array( $input['plugin_lang'] ?? '', self::PLUGIN_LANGS, true ) ? $input['plugin_lang'] : 'site';

		$texts = is_array( $input['texts'] ?? null ) ? $input['texts'] : [];
		foreach ( self::TEXT_FIELDS as $field ) {
			$out['texts'][ $field ] = self::cleanText( (string) ( $texts[ $field ] ?? '' ), 'message' === $field ? 600 : 300 );
		}

		if ( ! empty( $input['bump_rev'] ) ) {
			$out['rev'] = (int) $out['rev'] + 1;
		}
		return $out;
	}

	/** Texte brut sur une ligne (le bandeau n'accepte pas de HTML : il est échappé à l'affichage). */
	public static function cleanText( string $text, int $max ): string {
		$text = preg_replace( '/<[^>]*>/', '', $text );
		$text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/** Catégories proposées dans le bandeau, dans l'ordre d'affichage. */
	public static function categories( array $settings ): array {
		return array_values( array_filter( [ $settings['analytics'] ? 'analytics' : null, $settings['ads'] ? 'ads' : null ] ) );
	}
}
