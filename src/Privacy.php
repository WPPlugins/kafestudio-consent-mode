<?php
/**
 * Texte proposé pour la politique de confidentialité (Réglages › Confidentialité).
 */

namespace KafeStudio\ConsentMode;

defined( 'ABSPATH' ) || exit;

final class Privacy {

	public function register(): void {
		add_action( 'admin_init', [ $this, 'suggest' ] );
	}

	public function suggest(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<h2>' . esc_html__( 'Cookies', 'kafestudio-consent-mode' ) . '</h2>'
			. '<p>' . esc_html__( 'With your consent only, this site uses Google Analytics (audience measurement) and Google Ads (measuring and showing our ads). Nothing is sent to Google before you agree. You can accept or refuse each category, and change your mind at any time with the “Manage my cookies” link. Your choice, whether acceptance or refusal, is kept for 6 months in a cookie named kscm_consent, after which we ask you again.', 'kafestudio-consent-mode' ) . '</p>'
			. '<p>' . esc_html__( 'Google Analytics cookies (_ga, _ga_*) are kept for up to 13 months; Google Ads cookies (_gcl_au, _gcl_aw) for up to 90 days.', 'kafestudio-consent-mode' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Kafé Consent Mode for GA4 & Google Ads', 'kafestudio-consent-mode' ), wp_kses_post( $content ) );
	}
}
