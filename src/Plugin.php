<?php
/**
 * Point d'entrée : branche les modules.
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const TEXT_DOMAIN = 'kafestudio-consent-mode';

	/** Choix du réglage « Plugin language » => locale imposée (null = langue du site). */
	private const FORCED = [
		'en' => 'en_US',
		'fr' => 'fr_FR',
		'es' => 'es_ES',
		'de' => 'de_DE',
		'it' => 'it_IT',
	];

	/** Nom de chaque langue imposable, dans sa propre langue (non traduit). */
	public const LANGUAGE_NAMES = [
		'en' => 'English',
		'fr' => 'Français',
		'es' => 'Español',
		'de' => 'Deutsch',
		'it' => 'Italiano',
	];

	/** Fichier de traduction chargé et locale de la page à ce moment-là (évite de recharger). */
	private static string $loaded = '';

	public static function boot(): void {
		$settings = Settings::get();
		$forced   = self::activeForcedLocale();
		if ( null !== $forced ) {
			// Langue imposée pour ce seul text domain ; « English » = aucune traduction chargée.
			add_filter( 'plugin_locale', static fn( $locale, $domain ) => self::TEXT_DOMAIN === $domain ? $forced : $locale, 10, 2 );
			if ( 'en_US' === $forced ) {
				add_filter( 'override_load_textdomain', static fn( $override, $domain ) => self::TEXT_DOMAIN === $domain ? true : $override, 10, 2 );
			}
		}
		add_action( 'init', [ self::class, 'loadTextdomain' ], 1 );

		( new Front\Banner() )->register();
		if ( $settings['block_others'] ) {
			( new Front\ScriptBlocker() )->register();
		}
		( new Front\Shortcodes() )->register();
		( new Privacy() )->register();

		if ( is_admin() ) {
			( new Admin\SettingsPage() )->register();
			/** Onglet de présentation de l'offre payante (filtre à false pour le masquer). */
			if ( apply_filters( 'kscm_show_upgrade', true ) ) {
				( new Admin\Upgrade() )->register();
			}
		}

		add_filter( 'plugin_action_links_' . plugin_basename( KSCM_FILE ), [ self::class, 'actionLinks' ] );
		// Extension « WP Consent API » : ce plugin transmet le choix du visiteur (voir consent-head.js).
		add_filter( 'wp_consent_api_registered_' . plugin_basename( KSCM_FILE ), '__return_true' );

		/** Modules branchés une fois le plugin chargé. */
		do_action( 'kscm_loaded' );
	}

	/**
	 * Fichier .mo d'une locale : celui du dossier languages/ du plugin s'il existe, sinon celui
	 * de translate.wordpress.org (wp-content/languages/plugins/). Chaîne vide si aucun.
	 */
	public static function translationFile( string $locale ): string {
		$name = self::TEXT_DOMAIN . '-' . $locale . '.mo';
		foreach ( [ KSCM_DIR . 'languages/' . $name, ( defined( 'WP_LANG_DIR' ) ? WP_LANG_DIR : '' ) . '/plugins/' . $name ] as $file ) {
			if ( is_readable( $file ) ) {
				return $file;
			}
		}
		return '';
	}

	/** Choix proposés dans « Plugin language » : l'anglais et les langues dont une traduction est installée. */
	public static function availableLanguages(): array {
		$out = [];
		foreach ( self::LANGUAGE_NAMES as $code => $name ) {
			if ( 'en' === $code || '' !== self::translationFile( self::FORCED[ $code ] ) ) {
				$out[ $code ] = $name;
			}
		}
		return $out;
	}

	public static function loadTextdomain(): void {
		$forced = self::activeForcedLocale();
		if ( 'en_US' === $forced ) {
			return;
		}
		$dir = KSCM_DIR . 'languages';
		// Dossier des traductions livrées, aussi utilisé par WordPress pour les recharger
		// lors d'un changement de langue (switch_to_locale).
		if ( is_dir( $dir ) && isset( $GLOBALS['wp_textdomain_registry'] ) && method_exists( $GLOBALS['wp_textdomain_registry'], 'set_custom_path' ) ) {
			$GLOBALS['wp_textdomain_registry']->set_custom_path( self::TEXT_DOMAIN, $dir );
		}
		$current = determine_locale();
		if ( null === $forced && ! is_readable( $dir . '/' . self::TEXT_DOMAIN . '-' . $current . '.mo' ) ) {
			return; // Pas de traduction livrée : WordPress charge celle de translate.wordpress.org s'il y en a une.
		}
		$file = self::translationFile( $forced ?? $current );
		if ( '' === $file || self::$loaded === $file . '|' . $current ) {
			return;
		}
		// WordPress 6.5+ range les traductions par locale et ne lit que celles de la locale
		// courante : le fichier (y compris d'une langue imposée) est chargé sous cette locale-là,
		// sans changer celle des autres extensions.
		$under = class_exists( 'WP_Translation_Controller' ) ? \WP_Translation_Controller::get_instance()->get_locale() : $current;
		unload_textdomain( self::TEXT_DOMAIN );
		load_textdomain( self::TEXT_DOMAIN, $file, self::$loaded ? $under : $current );
		self::$loaded = $file . '|' . $current;
	}

	/**
	 * Bandeau dans la langue de la page : une extension multilingue (Polylang, WPML…) peut
	 * fixer la langue après le chargement des traductions ; on recharge alors la bonne.
	 * Sans effet si une langue est imposée ou si la langue n'a pas changé.
	 */
	public static function followPageLocale(): void {
		if ( null === self::activeForcedLocale() && '' !== self::$loaded ) {
			self::loadTextdomain();
		}
	}

	/** Locale correspondant à un choix du réglage « Plugin language », ou null pour suivre la langue du site. */
	public static function forcedLocale( string $choice ): ?string {
		return self::FORCED[ $choice ] ?? null;
	}

	/**
	 * Locale imposée réellement appliquée : celle du réglage, si sa traduction est installée
	 * (sinon la langue du site, sans erreur ni texte à moitié traduit).
	 */
	public static function activeForcedLocale(): ?string {
		$forced = self::forcedLocale( Settings::get()['plugin_lang'] );
		return null === $forced || 'en_US' === $forced || '' !== self::translationFile( $forced ) ? $forced : null;
	}

	/** Locale réellement utilisée par l'extension (réglage, sinon langue du site ou de l'utilisateur). */
	public static function locale(): string {
		return self::activeForcedLocale() ?? ( function_exists( 'determine_locale' ) ? determine_locale() : 'en_US' );
	}

	/** Langue de l'extension sur deux lettres pour le paiement : « fr » si elle est en français, sinon « en ». */
	public static function languageCode( ?string $locale = null ): string {
		return 0 === strpos( $locale ?? self::locale(), 'fr' ) ? 'fr' : 'en';
	}

	public static function activate(): void {
		if ( false === get_option( Settings::OPTION ) ) {
			$defaults                = Settings::defaults();
			$defaults['policy_page'] = (int) get_option( 'wp_page_for_privacy_policy', 0 );
			add_option( Settings::OPTION, $defaults, '', true );
		}
		/** Désinstallation par WordPress ; une autre méthode peut la remplacer (filtre à false). */
		if ( apply_filters( 'kscm_register_uninstall_hook', true ) ) {
			register_uninstall_hook( KSCM_FILE, [ Uninstall::class, 'run' ] );
		}
		do_action( 'kscm_activated' );
	}

	public static function actionLinks( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( Admin\SettingsPage::url() ) . '">' . esc_html__( 'Settings', 'kafestudio-consent-mode' ) . '</a>'
		);
		return $links;
	}
}
