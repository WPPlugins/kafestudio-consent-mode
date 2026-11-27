<?php
/**
 * Page Réglages › Consentement cookies, en onglets (filtres kscm_admin_tabs et
 * kscm_admin_tabs_last pour en ajouter).
 */

namespace KafeStudio\ConsentMode\Admin;

use KafeStudio\ConsentMode\Front\Banner;
use KafeStudio\ConsentMode\Settings;
use KafeStudio\ConsentMode\Texts;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	public const SLUG = 'kscm';

	public function register(): void {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_action( 'admin_init', [ $this, 'registerSetting' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
	}

	public static function url( string $tab = '', array $args = [] ): string {
		$args = array_merge( [ 'page' => self::SLUG ], '' !== $tab ? [ 'tab' => $tab ] : [], $args );
		return add_query_arg( $args, admin_url( 'options-general.php' ) );
	}

	public static function isOwnScreen(): bool {
		return isset( $_GET['page'] ) && self::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification -- simple lecture de la page affichée.
	}

	public function menu(): void {
		add_options_page(
			__( 'Cookie consent (GA4 & Google Ads)', 'kafestudio-consent-mode' ),
			__( 'Cookie consent', 'kafestudio-consent-mode' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render' ]
		);
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'kscm-admin', KSCM_URL . 'assets/css/admin.css', [], KSCM_VERSION );
	}

	public function registerSetting(): void {
		register_setting(
			'kscm',
			Settings::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
			]
		);
	}

	public function sanitize( $input ): array {
		$errors   = [];
		$current  = Settings::get();
		$settings = Settings::sanitize( is_array( $input ) ? $input : [], $current, $errors );
		$messages = [
			'ga_id'       => __( 'This Google Analytics ID is not valid: it starts with “G-” followed by letters and digits (e.g. G-AB12CD34EF). The previous value was kept.', 'kafestudio-consent-mode' ),
			'ads_id'      => __( 'This Google Ads ID is not valid: it starts with “AW-” followed by digits (e.g. AW-123456789). The previous value was kept.', 'kafestudio-consent-mode' ),
			'no_category' => __( 'At least one category must be offered in the banner: “Audience measurement” was kept.', 'kafestudio-consent-mode' ),
		];
		foreach ( array_unique( $errors ) as $code ) {
			add_settings_error( Settings::OPTION, 'kscm_' . $code, $messages[ $code ] );
		}
		if ( $settings['rev'] !== $current['rev'] ) {
			add_settings_error( Settings::OPTION, 'kscm_rev', __( 'All visitors will be asked for their choice again on their next visit.', 'kafestudio-consent-mode' ), 'info' );
		}
		return $settings;
	}

	/** Onglets : slug => [ libellé, fonction d'affichage ]. */
	private function tabs(): array {
		$tabs = [
			'settings' => [ __( 'Settings', 'kafestudio-consent-mode' ), [ $this, 'renderSettings' ] ],
		];
		$tabs = (array) apply_filters( 'kscm_admin_tabs', $tabs );
		$tabs['help'] = [ __( 'Help', 'kafestudio-consent-mode' ), [ $this, 'renderHelp' ] ];
		return (array) apply_filters( 'kscm_admin_tabs_last', $tabs );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = $this->tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification -- simple choix d'onglet.
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'settings';
		}
		?>
		<div class="wrap kscm-admin">
			<h1><?php esc_html_e( 'Cookie consent (GA4 & Google Ads)', 'kafestudio-consent-mode' ); ?></h1>
			<?php do_action( 'kscm_admin_top', $tab ); ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Sections', 'kafestudio-consent-mode' ); ?>">
				<?php foreach ( $tabs as $slug => $def ) : ?>
					<a href="<?php echo esc_url( self::url( $slug ) ); ?>" class="nav-tab<?php echo $slug === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $slug === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $def[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php call_user_func( $tabs[ $tab ][1] ); ?>
		</div>
		<?php
	}

	// ------------------------------------------------------------------ Réglages

	public function renderSettings(): void {
		$s        = Settings::get();
		$defaults = Texts::defaults();
		$name     = Settings::OPTION;
		settings_errors( Settings::OPTION );
		?>
		<div class="kscm-status <?php echo ( $s['ga_id'] || $s['ads_id'] ) ? 'is-ok' : 'is-todo'; ?>">
			<?php if ( $s['ga_id'] || $s['ads_id'] ) : ?>
				<p><strong><?php esc_html_e( 'The banner is active.', 'kafestudio-consent-mode' ); ?></strong>
				<?php esc_html_e( 'No Google tag is loaded until the visitor accepts.', 'kafestudio-consent-mode' ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'Enter your Google Analytics and/or Google Ads ID below.', 'kafestudio-consent-mode' ); ?></strong>
				<?php esc_html_e( 'The banner is already shown to visitors, and Google tags added by your theme or another plugin are held back until consent.', 'kafestudio-consent-mode' ); ?></p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( 'kscm_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the banner on my site', 'kafestudio-consent-mode' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'kafestudio-consent-mode' ); ?></span></a></p>
		</div>

		<form method="post" action="options.php" class="kscm-form">
			<?php settings_fields( 'kscm' ); ?>

			<h2><?php esc_html_e( 'Your Google tags', 'kafestudio-consent-mode' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="kscm-ga"><?php esc_html_e( 'Google Analytics 4 measurement ID', 'kafestudio-consent-mode' ); ?></label></th>
					<td>
						<input type="text" id="kscm-ga" name="<?php echo esc_attr( $name ); ?>[ga_id]" value="<?php echo esc_attr( $s['ga_id'] ); ?>" class="regular-text code" placeholder="G-XXXXXXXXXX" aria-describedby="kscm-ga-help" spellcheck="false" autocomplete="off">
						<p class="description" id="kscm-ga-help"><?php esc_html_e( 'In Google Analytics: Admin › Data streams › your website. It starts with “G-”.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kscm-ads"><?php esc_html_e( 'Google Ads tag ID', 'kafestudio-consent-mode' ); ?></label></th>
					<td>
						<input type="text" id="kscm-ads" name="<?php echo esc_attr( $name ); ?>[ads_id]" value="<?php echo esc_attr( $s['ads_id'] ); ?>" class="regular-text code" placeholder="AW-123456789" aria-describedby="kscm-ads-help" spellcheck="false" autocomplete="off">
						<p class="description" id="kscm-ads-help"><?php esc_html_e( 'In Google Ads, it appears in the instructions for installing the Google tag (Goals › Conversions menu). It starts with “AW-”. Leave empty if you do not advertise on Google.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="kscm-note"><?php esc_html_e( 'Is the Google tag already added by your theme or another plugin (Site Kit, header code…)? Remove it there and enter the ID here, otherwise each visit would be counted twice. If you cannot remove it, leave the field empty: that tag will be held back until the visitor accepts.', 'kafestudio-consent-mode' ); ?></p>

			<h2><?php esc_html_e( 'Banner', 'kafestudio-consent-mode' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Categories offered', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Categories offered', 'kafestudio-consent-mode' ); ?></legend>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[analytics]" value="1" <?php checked( $s['analytics'] ); ?>> <?php echo esc_html( $defaults['analytics_label'] ); ?> (Google Analytics)</label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[ads]" value="1" <?php checked( $s['ads'] ); ?>> <?php echo esc_html( $defaults['ads_label'] ); ?> (Google Ads)</label>
							<p class="description"><?php esc_html_e( 'Untick a category you do not use. Its Google tags then always stay blocked.', 'kafestudio-consent-mode' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Position', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'kafestudio-consent-mode' ); ?></legend>
							<?php
							$positions = [
								'left'  => __( 'Box at the bottom left', 'kafestudio-consent-mode' ),
								'right' => __( 'Box at the bottom right', 'kafestudio-consent-mode' ),
								'bar'   => __( 'Bar across the bottom of the screen', 'kafestudio-consent-mode' ),
							];
							foreach ( $positions as $value => $label ) :
								?>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[position]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $s['position'], $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colours', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Colours', 'kafestudio-consent-mode' ); ?></legend>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[theme]" value="light" <?php checked( $s['theme'], 'light' ); ?>> <?php esc_html_e( 'Light', 'kafestudio-consent-mode' ); ?></label>
							&nbsp; <label><input type="radio" name="<?php echo esc_attr( $name ); ?>[theme]" value="dark" <?php checked( $s['theme'], 'dark' ); ?>> <?php esc_html_e( 'Dark', 'kafestudio-consent-mode' ); ?></label>
							<p><label><input type="color" name="<?php echo esc_attr( $name ); ?>[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"> <?php esc_html_e( 'Accent colour (ticked boxes and keyboard focus outline)', 'kafestudio-consent-mode' ); ?></label></p>
							<p class="description"><?php esc_html_e( '“Refuse all” and “Accept all” always look exactly the same, as the French data protection authority (CNIL) recommends.', 'kafestudio-consent-mode' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( '“Manage my cookies” link', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[manage_button]" value="1" <?php checked( $s['manage_button'] ); ?>> <?php esc_html_e( 'Show a small “Manage my cookies” button in the corner of every page', 'kafestudio-consent-mode' ); ?></label>
						<p class="description">
							<?php
							printf(
								/* translators: 1: shortcode, 2: menu link address */
								esc_html__( 'Visitors must be able to change their mind at any time. Without the button, put the %1$s shortcode in your footer, or add a custom menu link pointing to %2$s.', 'kafestudio-consent-mode' ),
								'<code>[kscm_manage_link]</code>',
								'<code>#kscm-manage</code>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kscm-policy"><?php esc_html_e( '“Learn more” page', 'kafestudio-consent-mode' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							[
								'name'              => esc_attr( $name ) . '[policy_page]',
								'id'                => 'kscm-policy',
								'selected'          => (int) $s['policy_page'],
								'show_option_none'  => esc_html__( '— Privacy policy page set in WordPress —', 'kafestudio-consent-mode' ),
								'option_none_value' => '0',
							]
						);
						?>
						<p class="description"><?php esc_html_e( 'The page explaining which cookies are used. Settings › Privacy suggests a text you can copy.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Banner texts', 'kafestudio-consent-mode' ); ?></h2>
			<p class="kscm-note"><?php esc_html_e( 'Leave a field empty to use the default text, shown here in grey. The default texts are translated into the site language.', 'kafestudio-consent-mode' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				$fields = [
					'title'          => __( 'Title', 'kafestudio-consent-mode' ),
					'message'        => __( 'Message', 'kafestudio-consent-mode' ),
					'analytics_desc' => $defaults['analytics_label'],
					'ads_desc'       => $defaults['ads_label'],
				];
				foreach ( $fields as $field => $label ) :
					$id = 'kscm-text-' . $field;
					?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td>
							<?php if ( 'title' !== $field ) : ?>
								<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[texts][<?php echo esc_attr( $field ); ?>]" rows="<?php echo 'message' === $field ? 3 : 2; ?>" class="large-text" placeholder="<?php echo esc_attr( $defaults[ $field ] ); ?>"><?php echo esc_textarea( $s['texts'][ $field ] ); ?></textarea>
							<?php else : ?>
								<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[texts][<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $s['texts'][ $field ] ); ?>" class="large-text" placeholder="<?php echo esc_attr( $defaults[ $field ] ); ?>">
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php esc_html_e( 'Language', 'kafestudio-consent-mode' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="kscm-plugin-lang"><?php esc_html_e( 'Plugin language', 'kafestudio-consent-mode' ); ?></label></th>
					<td>
						<select id="kscm-plugin-lang" name="<?php echo esc_attr( $name ); ?>[plugin_lang]" aria-describedby="kscm-plugin-lang-help">
							<option value="site" <?php selected( $s['plugin_lang'], 'site' ); ?>><?php esc_html_e( 'Site language (default)', 'kafestudio-consent-mode' ); ?></option>
							<?php foreach ( \KafeStudio\ConsentMode\Plugin::availableLanguages() as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" lang="<?php echo esc_attr( $code ); ?>" <?php selected( $s['plugin_lang'], $code ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description" id="kscm-plugin-lang-help"><?php esc_html_e( 'Language of these settings screens and of the default banner texts. Texts you have typed in yourself above are always shown as you wrote them.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Advanced', 'kafestudio-consent-mode' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Other Google tags', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[block_others]" value="1" <?php checked( $s['block_others'] ); ?>> <?php esc_html_e( 'Also hold back the Google tags added by the theme or another plugin until consent', 'kafestudio-consent-mode' ); ?></label>
						<p class="description"><?php esc_html_e( 'Recommended. Google Analytics, Google Ads and Google Tag Manager tags are only started once the visitor accepts the matching category. To exempt a script, add the data-kscm-skip attribute to it.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Ask everyone again', 'kafestudio-consent-mode' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[bump_rev]" value="1"> <?php esc_html_e( 'Ask all visitors for their choice again', 'kafestudio-consent-mode' ); ?></label>
						<p class="description"><?php esc_html_e( 'To do when you add a category or substantially change what you use cookies for. Otherwise each choice is kept for 6 months, then asked again.', 'kafestudio-consent-mode' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	// ------------------------------------------------------------------ Aide

	public function renderHelp(): void {
		$faq = [
			[
				__( 'Does this banner follow the CNIL recommendations?', 'kafestudio-consent-mode' ),
				__( 'It follows them: refusing is as easy as accepting (two identical buttons on the first screen), no box is ticked in advance, nothing is sent to Google before consent, the choice is kept for 6 months and can be changed at any time with the “Manage my cookies” link. You remain responsible for your privacy policy, which must list the cookies used.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'How do I check that nothing goes to Google before consent?', 'kafestudio-consent-mode' ),
				__( 'Open your site in a private window, press F12, go to the Network tab and type “google” in the filter box. Reload the page: the list stays empty. Click “Accept all”: the requests to googletagmanager.com appear.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'What is Consent Mode v2?', 'kafestudio-consent-mode' ),
				__( 'Since March 2024, Google requires sites that advertise in Europe to pass the visitor’s choice to its tags (ad_storage, ad_user_data, ad_personalization, analytics_storage). The plugin sets all four to “denied” before any Google tag, then updates them according to the visitor’s choice. It uses the “basic” mode: Google tags are only loaded after consent, so nothing at all is sent without it.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'Why do I see fewer visits in Google Analytics?', 'kafestudio-consent-mode' ),
				__( 'Visitors who refuse are no longer counted: their choice is respected. In France, a large share of visitors refuse: this is normal.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'How do I add “Manage my cookies” to my footer?', 'kafestudio-consent-mode' ),
				__( 'Three ways, as you prefer: keep the small button in the corner of the screen (Settings tab), put the [kscm_manage_link] shortcode in a footer widget or block, or add a custom link to a menu with #kscm-manage as its address.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'Does it work with a page cache?', 'kafestudio-consent-mode' ),
				__( 'Yes. The choice is read and applied in the visitor’s browser, so cached pages work without any special setting.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'My site also uses YouTube, Facebook or other services: is that covered?', 'kafestudio-consent-mode' ),
				__( 'No. This plugin is made for sites that only use Google Analytics and Google Ads, so that it stays simple and light. If you embed other services that set cookies, you need a more complete consent tool.', 'kafestudio-consent-mode' ),
			],
			[
				__( 'Does the plugin contact any outside server?', 'kafestudio-consent-mode' ),
				__( 'No. The plugin itself never calls an outside server: the only requests are those of your Google tags, and only after the visitor has accepted.', 'kafestudio-consent-mode' ),
			],
		];
		?>
		<div class="kscm-help">
			<?php foreach ( $faq as $item ) : ?>
				<details class="kscm-faq">
					<summary><?php echo esc_html( $item[0] ); ?></summary>
					<p><?php echo esc_html( $item[1] ); ?></p>
				</details>
			<?php endforeach; ?>
			<?php do_action( 'kscm_help_end' ); ?>
		</div>
		<?php
	}
}
