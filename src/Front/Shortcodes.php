<?php
/**
 * Code court [kscm_manage_link] : lien « Gérer mes cookies » à placer dans le pied
 * de page ou la politique de confidentialité. Un lien de menu vers « #kscm-manage »
 * fait la même chose.
 */

namespace KafeStudio\ConsentMode\Front;

use KafeStudio\ConsentMode\Texts;

defined( 'ABSPATH' ) || exit;

final class Shortcodes {

	public function register(): void {
		add_shortcode( 'kscm_manage_link', [ $this, 'manageLink' ] );
	}

	public function manageLink( $atts ): string {
		$atts = shortcode_atts( [ 'text' => '' ], (array) $atts, 'kscm_manage_link' );
		$text = '' !== $atts['text'] ? $atts['text'] : Texts::current()['manage'];
		return '<a href="#kscm-manage" class="kscm-open" role="button" data-kscm-open>' . esc_html( $text ) . '</a>';
	}
}
