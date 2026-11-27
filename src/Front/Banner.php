<?php
/**
 * Côté visiteur : Consent Mode en tête de page, bandeau et lien « Gérer mes cookies ».
 */

namespace KafeStudio\ConsentMode\Front;

use KafeStudio\ConsentMode\Settings;
use KafeStudio\ConsentMode\Texts;

defined( 'ABSPATH' ) || exit;

final class Banner {

	/** Durée de validité d'un choix (acceptation comme refus) : 6 mois, recommandation CNIL. */
	public const DAYS = 182;

	public const COOKIE = 'kscm_consent';

	/** Script de tête (Consent Mode) : enregistré sans fichier, code en ligne seulement. */
	public const HEAD_HANDLE = 'kscm-consent-mode';

	private bool $rendered = false;

	public function register(): void {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		add_action( 'wp_head', [ $this, 'headScript' ], 1 );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue' ] );
		add_action( 'wp_body_open', [ $this, 'render' ], 5 );
		add_action( 'wp_footer', [ $this, 'render' ], 5 ); // Thèmes sans wp_body_open.
	}

	public static function enabled(): bool {
		/** Permet de couper le bandeau sur certaines pages (ex. page de paiement d'un prestataire). */
		return (bool) apply_filters( 'kscm_enabled', ! is_feed() && ! is_robots() && ! is_trackback() );
	}

	/** Réglages transmis au script de tête (window.kscmConfig). */
	public static function config( array $settings ): array {
		$config = [
			'ga'     => $settings['ga_id'],
			'ads'    => $settings['ads_id'],
			'cats'   => Settings::categories( $settings ),
			'rev'    => (int) $settings['rev'],
			'days'   => (int) apply_filters( 'kscm_consent_days', self::DAYS ),
			'cookie' => self::COOKIE,
		];
		return (array) apply_filters( 'kscm_config', $config, $settings );
	}

	public function headScript(): void {
		if ( ! self::enabled() ) {
			return;
		}
		$js = (string) file_get_contents( KSCM_DIR . 'assets/js/consent-head.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- fichier local du plugin.
		$js = preg_replace( '#^/\*.*?\*/\s*#s', '', $js );
		$js = 'window.kscmConfig=' . wp_json_encode( self::config( Settings::get() ) ) . ";\n" . $js;
		// Script sans fichier : seul le code en ligne est imprimé, ici, avant toute balise Google.
		wp_register_script( self::HEAD_HANDLE, false, [], KSCM_VERSION, false );
		wp_add_inline_script( self::HEAD_HANDLE, $js );
		add_filter( 'wp_inline_script_attributes', [ $this, 'headScriptAttributes' ] );
		wp_print_scripts( self::HEAD_HANDLE );
		remove_filter( 'wp_inline_script_attributes', [ $this, 'headScriptAttributes' ] );
	}

	/** Attributs data-* : demandent aux extensions d'optimisation de ne pas différer ce script. */
	public function headScriptAttributes( array $attributes ): array {
		if ( isset( $attributes['id'] ) && self::HEAD_HANDLE . '-js-after' === $attributes['id'] ) {
			$attributes += [
				'data-no-optimize'        => '1',
				'data-no-defer'           => '1',
				'data-cfasync'            => 'false',
				'data-pagespeed-no-defer' => '',
			];
		}
		return $attributes;
	}

	public function enqueue(): void {
		if ( ! self::enabled() ) {
			return;
		}
		wp_enqueue_style( 'kscm-banner', KSCM_URL . 'assets/css/banner.css', [], KSCM_VERSION );
		// Feuille courte : WordPress peut l'insérer dans la page plutôt que de la charger à part.
		wp_style_add_data( 'kscm-banner', 'path', KSCM_DIR . 'assets/css/banner.css' );
		$accent = Settings::get()['accent']; // Déjà validé : « #rrggbb ».
		wp_add_inline_style( 'kscm-banner', '.kscm,.kscm-manage{--kscm-accent:' . ( preg_match( '/^#[0-9a-f]{6}$/i', $accent ) ? $accent : '#1f5fbf' ) . '}' );
		wp_enqueue_script(
			'kscm-banner',
			KSCM_URL . 'assets/js/banner.js',
			(array) apply_filters( 'kscm_banner_script_deps', [] ),
			KSCM_VERSION,
			[ 'in_footer' => true, 'strategy' => 'defer' ]
		);
	}

	/** Adresse de la page « Cookies / confidentialité » liée depuis le bandeau. */
	public static function policyUrl( array $settings ): string {
		$url = $settings['policy_page'] ? get_permalink( (int) $settings['policy_page'] ) : '';
		if ( ! $url && function_exists( 'get_privacy_policy_url' ) ) {
			$url = get_privacy_policy_url();
		}
		return (string) $url;
	}

	public static function language(): string {
		return (string) apply_filters( 'kscm_banner_language', str_replace( '_', '-', \KafeStudio\ConsentMode\Plugin::locale() ) );
	}

	public function render(): void {
		if ( $this->rendered || ! self::enabled() ) {
			return;
		}
		$this->rendered = true;
		// Langue fixée tard par une extension multilingue : textes par défaut dans la langue de la page.
		\KafeStudio\ConsentMode\Plugin::followPageLocale();
		$settings = Settings::get();
		$texts    = Texts::current( $settings );
		$cats     = Settings::categories( $settings );
		$policy   = self::policyUrl( $settings );
		$side     = 'right' === $settings['position'] ? 'right' : 'left';
		?>
<section id="kscm-banner" class="kscm kscm--<?php echo esc_attr( $settings['position'] ); ?> kscm--<?php echo esc_attr( $settings['theme'] ); ?>" lang="<?php echo esc_attr( self::language() ); ?>" aria-labelledby="kscm-title" aria-describedby="kscm-desc" hidden>
	<button type="button" class="kscm__close" aria-label="<?php echo esc_attr( $texts['close'] ); ?>" hidden><span aria-hidden="true">&times;</span></button>
	<p class="kscm__title" id="kscm-title"><?php echo esc_html( $texts['title'] ); ?></p>
	<p id="kscm-desc"><span class="kscm__msg"><?php echo esc_html( $texts['message'] ); ?></span>
		<?php if ( $policy ) : ?>
		<a class="kscm__policy" href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $texts['policy'] ); ?></a>
		<?php endif; ?>
	</p>
	<div class="kscm__actions">
		<button type="button" class="kscm__btn" data-kscm-choice="refuse"><?php echo esc_html( $texts['refuse'] ); ?></button>
		<button type="button" class="kscm__btn" data-kscm-choice="accept"><?php echo esc_html( $texts['accept'] ); ?></button>
	</div>
	<button type="button" class="kscm__more" aria-expanded="false" aria-controls="kscm-choices"><?php echo esc_html( $texts['customize'] ); ?></button>
	<div class="kscm__choices" id="kscm-choices" hidden>
		<fieldset>
			<legend class="kscm__sr"><?php echo esc_html( $texts['customize'] ); ?></legend>
			<?php foreach ( $cats as $cat ) : ?>
			<label class="kscm__cat kscm__cat--<?php echo esc_attr( $cat ); ?>">
				<input type="checkbox" name="kscm_<?php echo esc_attr( $cat ); ?>" value="1">
				<span><b class="kscm__cat-label"><?php echo esc_html( $texts[ $cat . '_label' ] ); ?></b> <span class="kscm__cat-desc"><?php echo esc_html( $texts[ $cat . '_desc' ] ); ?></span></span>
			</label>
			<?php endforeach; ?>
		</fieldset>
		<button type="button" class="kscm__btn kscm__save" data-kscm-choice="custom"><?php echo esc_html( $texts['save'] ); ?></button>
	</div>
		<?php do_action( 'kscm_banner_end', $settings, $texts ); ?>
</section>
		<?php if ( $settings['manage_button'] ) : ?>
<button type="button" id="kscm-manage" class="kscm-manage kscm-manage--<?php echo esc_attr( $side ); ?> kscm-manage--<?php echo esc_attr( $settings['theme'] ); ?>" lang="<?php echo esc_attr( self::language() ); ?>" data-kscm-open hidden><?php echo esc_html( $texts['manage'] ); ?></button>
			<?php
		endif;
	}
}
