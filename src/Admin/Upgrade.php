<?php
/**
 * Onglet de présentation de l'offre payante et petit bandeau qui y mène.
 *
 * Présentation et lien d'achat seulement : rien n'est saisi ni enregistré ici, aucun code
 * n'est téléchargé ; le bandeau ne s'affiche que sur la page du plugin et peut être masqué.
 */

namespace KafeStudio\ConsentMode\Admin;

defined( 'ABSPATH' ) || exit;

final class Upgrade {

	public const TAB        = 'pro';
	private const HIDE_META = 'kscm_hide_pro_banner';

	/** Produit et offre de la page d'achat. */
	private const PRODUCT_ID = '44952';
	private const PLAN_ID    = '79246'; // Plan « Pro ».

	public function register(): void {
		add_filter( 'kscm_admin_tabs_last', [ $this, 'tab' ] );
		add_action( 'kscm_admin_top', [ $this, 'banner' ] );
		add_action( 'admin_post_kscm_hide_pro_banner', [ $this, 'hideBanner' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( KSCM_FILE ), [ $this, 'actionLink' ], 20 );
	}

	public static function url( array $args = [] ): string {
		return SettingsPage::url( self::TAB, $args );
	}

	/** Page d'achat, dans la langue de l'extension (fr ou en), prix en euros. */
	public static function pricingUrl(): string {
		$url = 'https://checkout.freemius.com/mode/page/plugin/' . self::PRODUCT_ID . '/plan/' . self::PLAN_ID . '/?billing_cycle=annual&currency=eur&language=' . \KafeStudio\ConsentMode\Plugin::languageCode();
		return (string) apply_filters( 'kscm_pricing_url', $url );
	}

	public function tab( array $tabs ): array {
		$tabs[ self::TAB ] = [ __( 'Pro version', 'kafestudio-consent-mode' ), [ $this, 'render' ] ];
		return $tabs;
	}

	public function actionLink( array $links ): array {
		$links[] = '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Go Pro', 'kafestudio-consent-mode' ) . '</a>';
		return $links;
	}

	// ------------------------------------------------------------------ bandeau

	public function banner( string $tab ): void {
		if ( self::TAB === $tab || get_user_meta( get_current_user_id(), self::HIDE_META, true ) ) {
			return;
		}
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=kscm_hide_pro_banner' ), 'kscm_hide_pro_banner' );
		?>
		<div class="kscm-banner-pro">
			<div class="kscm-banner-pro__text">
				<strong><?php esc_html_e( 'Pro version: keep proof of every consent.', 'kafestudio-consent-mode' ); ?></strong>
				<span><?php esc_html_e( 'Consent log with a dated record of each choice, banner in several languages, detection of the cookies present on your site.', 'kafestudio-consent-mode' ); ?></span>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Discover the Pro version', 'kafestudio-consent-mode' ); ?></a>
			<a class="kscm-banner-pro__hide" href="<?php echo esc_url( $hide ); ?>"><?php esc_html_e( 'Hide', 'kafestudio-consent-mode' ); ?></a>
		</div>
		<?php
	}

	public function hideBanner(): void {
		check_admin_referer( 'kscm_hide_pro_banner' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'kafestudio-consent-mode' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::HIDE_META, 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : SettingsPage::url() );
		exit;
	}

	// ------------------------------------------------------------------ onglet

	public function render(): void {
		?>
		<div class="kscm-up__hero">
			<h2><?php esc_html_e( 'Keep a record of every consent, in every language of your site', 'kafestudio-consent-mode' ); ?></h2>
			<p><?php esc_html_e( 'A dated record of consents helps you show that visitors really agreed. The free version already asks for consent; the Pro version keeps a dated record of each choice and helps you list the cookies your site really uses.', 'kafestudio-consent-mode' ); ?></p>
			<p class="kscm-up__price"><?php esc_html_e( '€39 per year for one site, €99 for 5 sites, €229 for unlimited sites.', 'kafestudio-consent-mode' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( self::pricingUrl() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See pricing and buy', 'kafestudio-consent-mode' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'kafestudio-consent-mode' ); ?></span></a>
		</div>

		<div class="kscm-up__cols">
			<section class="kscm-card">
				<h3><?php esc_html_e( 'What the Pro version adds', 'kafestudio-consent-mode' ); ?></h3>
				<ul class="kscm-up__list">
					<li><?php esc_html_e( 'Consent log: date, choice per category and exact banner text shown, for each visitor (identified by an anonymous ID, IP address truncated). Search, CSV export, automatic clean-up.', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Banner in several languages: English, French, German, Spanish, Italian and Dutch ready to use, editable, chosen according to the page language (Polylang, WPML, TranslatePress) or the visitor’s browser.', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Detection of the cookies and services present on your site, with a warning when one is set before consent, and a cookie table ready to insert in your policy.', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Step-by-step check of your installation.', 'kafestudio-consent-mode' ); ?></li>
				</ul>
			</section>
			<section class="kscm-card">
				<h3><?php esc_html_e( 'Already included in your free version', 'kafestudio-consent-mode' ); ?></h3>
				<ul class="kscm-up__list kscm-up__list--free">
					<li><?php esc_html_e( 'Banner with categories (audience measurement, advertising)', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Google Consent Mode v2', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Google tags blocked until consent', 'kafestudio-consent-mode' ); ?></li>
					<li><?php esc_html_e( 'Permanent “Manage my cookies” link', 'kafestudio-consent-mode' ); ?></li>
				</ul>
				<p class="description"><?php esc_html_e( 'None of this goes away: the Pro version installs over this one and keeps your settings.', 'kafestudio-consent-mode' ); ?></p>
			</section>
		</div>

		<section class="kscm-card">
			<h3><?php esc_html_e( 'After your purchase', 'kafestudio-consent-mode' ); ?></h3>
			<ol class="kscm-up__steps">
				<li>
					<strong><?php esc_html_e( 'Download the Pro version.', 'kafestudio-consent-mode' ); ?></strong>
					<?php
					printf(
						/* translators: %s: link to the customer area of the online shop */
						esc_html__( 'The link is in the email received after your purchase, or in your %s.', 'kafestudio-consent-mode' ),
						'<a href="https://users.freemius.com/" target="_blank" rel="noopener">' . esc_html__( 'customer area', 'kafestudio-consent-mode' ) . '</a>'
					);
					?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Install it in place of this one.', 'kafestudio-consent-mode' ); ?></strong>
					<?php esc_html_e( 'Plugins › Add New › Upload Plugin, then “Replace current with uploaded”. Your settings are kept.', 'kafestudio-consent-mode' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Enter the key from your purchase email', 'kafestudio-consent-mode' ); ?></strong>
					<?php esc_html_e( 'on the screen the Pro version shows right after installation.', 'kafestudio-consent-mode' ); ?>
				</li>
			</ol>
			<p class="kscm-up__warn">
				<?php esc_html_e( 'Do not delete this plugin before installing the Pro version: replace it. Deleting it would erase your settings, and your visitors would go without a banner in the meantime.', 'kafestudio-consent-mode' ); ?>
			</p>
		</section>
		<?php
	}
}
