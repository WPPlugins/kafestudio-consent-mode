<?php
/**
 * Neutralise les balises Google ajoutées par le thème ou une autre extension
 * (Site Kit, code collé dans l'en-tête…), pour qu'aucune ne parte avant l'accord.
 *
 * Chaque <script> Google devient <script type="text/plain" data-kscm="analytics|ads">,
 * que le navigateur ne charge ni n'exécute ; consent-head.js le réactive quand la
 * catégorie est acceptée. Les préconnexions vers les serveurs Google et les
 * <noscript> de suivi (pixel, iframe GTM) sont retirés.
 *
 * process() est pur (testé dans tests/run.php). register() le branche sur le tampon de
 * sortie que WordPress (6.9+) ouvre et ferme lui-même autour du gabarit de la page
 * (filtre wp_template_enhancement_output_buffer, pages HTML seulement) : le plugin
 * n'ouvre aucun tampon.
 */

namespace KafeStudio\ConsentMode\Front;

defined( 'ABSPATH' ) || exit;

final class ScriptBlocker {

	private const HOSTS = 'googletagmanager\.com|google-analytics\.com|googleadservices\.com|doubleclick\.net|googlesyndication\.com|google\.com/pagead|analytics\.google\.com';

	/** Types de <script> exécutables : les autres (JSON-LD, gabarits…) ne sont pas touchés. */
	private const JS_TYPES = [ '', 'text/javascript', 'application/javascript', 'module', 'text/ecmascript', 'application/ecmascript' ];

	public function register(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		add_filter( 'wp_template_enhancement_output_buffer', [ $this, 'filter' ] );
	}

	/** HTML de la page, juste avant l'envoi au navigateur. */
	public function filter( $html ) {
		if ( ! is_string( $html ) || ! Banner::enabled() ) {
			return $html;
		}
		return self::process( $html );
	}

	public static function process( string $html ): string {
		if ( false === stripos( $html, '<script' ) && false === stripos( $html, '<link' ) && false === stripos( $html, '<noscript' ) ) {
			return $html;
		}

		// <noscript> de suivi : sans JavaScript, aucun choix possible, donc rien ne doit partir.
		$html = (string) preg_replace_callback(
			'#<noscript\b[^>]*>(.*?)</noscript>#is',
			static fn( array $m ) => preg_match( '#' . self::HOSTS . '#i', $m[1] ) ? '' : $m[0],
			$html
		);

		// Préconnexions et préchargements vers Google : ils ouvrent déjà une connexion.
		$html = (string) preg_replace_callback(
			'#<link\b[^>]*>#i',
			static function ( array $m ): string {
				if ( preg_match( '#\brel\s*=\s*["\']?[^"\'>]*(preconnect|dns-prefetch|preload|prefetch|modulepreload)#i', $m[0] )
					&& preg_match( '#\bhref\s*=\s*["\']?[^"\'>]*(' . self::HOSTS . ')#i', $m[0] ) ) {
					return '';
				}
				return $m[0];
			},
			$html
		);

		return (string) preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script\s*>#is',
			static function ( array $m ): string {
				$attrs = $m[1];
				$cat   = self::classify( $attrs, $m[2] );
				if ( null === $cat ) {
					return $m[0];
				}
				$type  = '';
				$attrs = (string) preg_replace_callback(
					'#\s+type\s*=\s*(["\'])(.*?)\1|\s+type\s*=\s*([^\s>]+)#i',
					static function ( array $t ) use ( &$type ): string {
						$type = $t[2] ?? '';
						$type = '' !== $type ? $type : ( $t[3] ?? '' );
						return '';
					},
					$attrs
				);
				$keep = ( '' !== $type && 'text/javascript' !== strtolower( $type ) ) ? ' data-kscm-type="' . htmlspecialchars( $type, ENT_QUOTES ) . '"' : '';
				return '<script type="text/plain" data-kscm="' . $cat . '"' . $keep . $attrs . '>' . $m[2] . '</script>';
			},
			$html
		);
	}

	/**
	 * Catégorie d'une balise Google (« analytics », « ads » ou les deux, séparées par
	 * une espace : réactivée dès que l'une est acceptée, Consent Mode réglant l'autre),
	 * ou null si la balise n'est pas concernée.
	 */
	public static function classify( string $attrs, string $body ): ?string {
		if ( preg_match( '#\bdata-kscm(-skip)?\b|\bid\s*=\s*["\']?kscm-#i', $attrs ) ) {
			return null; // Nos propres scripts, ou exclusion manuelle (data-kscm-skip).
		}
		$type = preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]*)#i', $attrs, $t ) ? strtolower( $t[1] ) : '';
		if ( ! in_array( $type, self::JS_TYPES, true ) ) {
			return null;
		}
		$src = preg_match( '#\bsrc\s*=\s*["\']?([^"\'\s>]+)#i', $attrs, $s ) ? $s[1] : '';

		if ( '' !== $src ) {
			if ( ! preg_match( '#^(https?:)?//[^/]*(' . self::HOSTS . ')#i', $src ) ) {
				return null;
			}
			$subject = $src;
		} else {
			$isGoogle = preg_match( '#' . self::HOSTS . '#i', $body )
				|| preg_match( '#\bgtag\s*\(\s*["\'](config|event)["\']#', $body )
				|| preg_match( '#\bGTM-[A-Z0-9]{4,}#', $body )
				|| preg_match( '#\bga\s*\(\s*["\']create["\']#', $body );
			if ( ! $isGoogle ) {
				return null;
			}
			$subject = $body;
		}

		if ( preg_match( '#gtm\.js|\bGTM-[A-Z0-9]{4,}|[?&]id=GT-|["\']GT-[A-Z0-9]+#i', $subject ) ) {
			return 'analytics ads'; // Google Tag Manager ou balise Google combinée : contenu inconnu.
		}
		$analytics = (bool) preg_match( '#\bG-[A-Z0-9]{4,}|google-analytics\.com|analytics\.google\.com|\bUA-\d+|\bga\s*\(#', $subject );
		$ads       = (bool) preg_match( '#\b(AW|DC)-\d+|googleadservices\.com|doubleclick\.net|googlesyndication\.com|google\.com/pagead#i', $subject );
		if ( $analytics && $ads ) {
			return 'analytics ads';
		}
		if ( $ads ) {
			return 'ads';
		}
		return $analytics ? 'analytics' : 'analytics ads';
	}
}
