<?php
/**
 * The plugin's page under the shared Digital Challenge menu: the menu itself (when no other DC plugin
 * created it), the settings tab, the settings form and the "Settings" link on the Plugins screen.
 *
 * Template of the dc-dev-team patterns catalogue (DCP-016). Hooks are registered in
 * Dicha_Skroutz_Feed::define_settings_hooks().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu, settings page and settings of Skroutz/BestPrice XML.
 */
class Dicha_Skroutz_Feed_Settings {

	/**
	 * Slug of the plugin's settings page.
	 */
	const PAGE_SLUG = 'xml-feed-for-skroutz-for-woocommerce';

	/**
	 * Id of the page the sections and fields are added to (kept from the plugin's earlier versions).
	 */
	const SECTIONS_PAGE = 'dicha_skroutz_feed_settings';

	/**
	 * Settings API option group of the settings form.
	 */
	const OPTION_GROUP = 'dicha_skroutz_feed_option_group';

	/**
	 * Capability for the page, the form and its saving.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Slug of the shared Digital Challenge top-level menu (the same in every DC plugin).
	 */
	const DC_MENU_SLUG = 'digital_challenge_plugins';

	/**
	 * Name of the hidden field printed last in the form; a POST without it was cut by max_input_vars.
	 */
	const FORM_COMPLETE_FIELD = 'dicha_skroutz_feed_form_complete';

	/**
	 * Icon of the Digital Challenge top-level menu (the same in every DC plugin).
	 */
	const DC_MENU_ICON = 'data:image/svg+xml;base64,PHN2ZyBpZD0iZGNfbG9nb19zdmciIGRhdGEtbmFtZT0iZGNfbG9nb19zdmciIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgd2lkdGg9IjQwMCIgaGVpZ2h0PSI0MDAiIGZpbGwtcnVsZT0iZXZlbm9kZCI+PHBhdGggZmlsbD0iI2E3YWFhZCIgZD0iTTIwNy40IDQuNjQ5Yy0zOS41MDMgNC4wMTMtNzAuNTI5IDE3LjQyMy0xMDQuMjk1IDQ1LjA3Ni0xLjcwMiAxLjM5NS0xMS4xNTIgOC4yMjktMjEgMTUuMTg3TDQ4LjYgODguNjA1bC0yNS4zNzUgMTcuOTE4QzkuNzE3IDExNi4wMjYgOS4wOTQgMTE2LjY4IDEwLjY1OSAxMTkuNzJjLjM2Mi43MDQgNy4wODggMTAuMzcgMTQuOTQ2IDIxLjQ4QzQzLjA0NyAxNjUuODU5IDQxLjQ0OSAxNjMuMDEyIDQxLjIgMTY5Yy0uMzk0IDkuNDU5LS4yIDMwLjMzMi4zMjEgMzQuNkM1MC4yNzcgMjc1LjI1MyA5OS4wNSAzMzEuOTgxIDE2Ny40IDM1MC4wMDdjMi42NC42OTYgNS41MiAxLjY4MyA2LjQgMi4xOTQgMS45MjMgMS4xMTUgMS4xMjQuMDUxIDE4LjQzMyAyNC41NTEgMTQuMTU4IDIwLjA0MSAxNS4wMjkgMjEuMTIgMTYuNyAyMC43MDEuNTE2LS4xMyAxMy43MDItOS4yNjYgMjkuMzAyLTIwLjMwM2w2Ni4xNjUtNDYuMzM5YzU3LjkzOC0zNS4wMiA4OS4yODEtODcuNDI3IDg5LjM1Ny0xNDkuNDExLjA0Ni0zNy44NTYtOC44NjUtNjguNTk0LTI4LjI5Ny05Ny42LTMxLjMzNC00Ni43NzMtNjguNzY2LTcwLjMxNS0xMjQuNDM4LTc4LjI2Mi01LjM5NS0uNzctMjguNzIxLTEuMzg3LTMzLjYyMi0uODg5bTIxIDIyLjE2MWMxNy41MjkgMS4yMTMgNDMuNjk4IDcuNjgyIDQ4LjEgMTEuODg4IDEuODEgMS43MyAxLjYyMiAyLjQwOS03LjE1MSAyNS44NTMtMTEuMTI4IDI5LjczNC05LjU5NSAyNy40NTYtMTYuOTc5IDI1LjIzNS0zMy4wMzItOS45MzktNjAuMzQ3LTYuNTctODYuMDgyIDEwLjYxNy00MC42MjkgMjcuMTM0LTUzLjYzOCA3My45NzEtMzIuNTE4IDExNy4wODEgMjguMTI3IDU3LjQxMyA4OC41MzcgNzUuMTA2IDEzOC42MyA0MC42MDEgMjYuNzA2LTE4LjM5NSAzOS42My00Mi4zMyA0Mi4xNDItNzguMDQ1LjY0My05LjEzNC41NzctOS4wMzcgNi4zMzUtOS4zOSA4Ljc2Mi0uNTM4IDQ3LjMzNy0uNzE4IDQ4LjQxNy0uMjI2IDIuMDA4LjkxNiAyLjMwNiAyLjMyIDIuMzA2IDEwLjg4IDAgNTIuODY3LTI3Ljk4NCA5OS41MjQtNzcuNzEgMTI5LjU2My0zNy4wNTMgMjIuMzgzLTg0Ljc5MiAyOC41MDktMTI1LjY5IDE2LjEyOS0zNC4wNzktMTAuMzE2LTYwLjAyMS0yOS44ODUtODAuODYzLTYwLjk5Ni0yOC41NzEtNDIuNjQ4LTMyLjIzMi05Ni44NDMtOS44NDktMTQ1LjggMjYuMjY4LTU3LjQ1NCA5MS4wMzktOTcuNTM2IDE1MC45MTItOTMuMzltLTEuNDU0IDgxLjAyOWMzMy45NTQgNS4zNzEgNjUuMDg0IDQ2LjMxOSA2MS44ODMgODEuNC0yLjE1IDIzLjU1OS0xMy4zMTkgNDEuMDczLTM0LjEzMiA1My41MjMtNi45NTMgNC4xNTktMTYuNTIgOC4wMzgtMTkuODI1IDguMDM4LTIuODA0IDAtLjM4NCAzLjE1NS0zMy4yODctNDMuNGwtMzcuOTA4LTUzLjZjLTguNDk5LTEyLjAwOS04LjQwNC0xMS4zODktMi44MjItMTguNDU1IDExLjMxNS0xNC4zMjUgMjkuNDMzLTI1LjIwNSA0NS44MzktMjcuNTI1IDguMDAxLTEuMTMxIDEzLjAxLTEuMTI2IDIwLjI1Mi4wMTkiLz48L3N2Zz4=';

	/**
	 * The settings of the plugin, one entry each (DCP-016 shape); the data is in Dicha_Skroutz_Feed_Settings_Registry.
	 *
	 * Each entry: option, key (null for a whole option), label, description, type, choices (enum),
	 * secret, sanitize (the method of this class that sanitizes the whole option, the one
	 * register_setting() uses) and agent.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function registry(): array {
		return Dicha_Skroutz_Feed_Settings_Registry::entries();
	}


	/**
	 * The names of the options of the settings, from the registry.
	 *
	 * @return string[]
	 */
	public static function option_names(): array {
		return array_values( array_unique( array_column( self::registry(), 'option' ) ) );
	}


	/**
	 *****************************
	 ***** MENU AND SETTINGS *****
	 *****************************
	 */

	/**
	 * Adds the Digital Challenge top-level menu if no other DC plugin created it, and the plugin's submenu page.
	 */
	public function create_dc_toplevel_menu_and_submenu(): void {

		if ( empty( $GLOBALS['admin_page_hooks'][ self::DC_MENU_SLUG ] ) ) {
			add_menu_page(
				'Digital Challenge',
				'Digital Challenge',
				'manage_options',
				self::DC_MENU_SLUG,
				[ $this, 'digital_challenge_plugin_settings' ],
				self::DC_MENU_ICON,
				20
			);
		}

		// The plugin name is never translated.
		add_submenu_page(
			self::DC_MENU_SLUG,
			'Skroutz/BestPrice XML by Digital Challenge',
			'Skroutz/BestPrice XML',
			self::CAPABILITY,
			self::PAGE_SLUG,
			[ $this, 'digital_challenge_plugin_settings' ]
		);
	}


	/**
	 * Prints the shared Digital Challenge page: title, the tabs of every DC plugin and the content of the current one.
	 */
	public function digital_challenge_plugin_settings(): void {

		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the active tab.
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		</div>
		<div class="settings-tabs">
			<ul class="subsubsub">
				<li class="dc-plugin-tab">
					<?php if ( self::DC_MENU_SLUG === $page ) : ?>
						<span class="active"><?php esc_html_e( 'Plugin\'s Homepage', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::DC_MENU_SLUG ) ); ?>"><?php esc_html_e( 'Plugin\'s Homepage', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
					<?php endif; ?>
				</li>
				<?php do_action( 'digital_challenge_plugin_settings_tabs' ); ?>
			</ul>
		</div>
		<div class="clear"></div>
		<div class="render-settings">
			<?php do_action( 'digital_challenge_plugin_settings' ); ?>
		</div>
		<?php
	}


	/**
	 * Prints the plugin's tab in the tabs of the Digital Challenge page.
	 */
	public function create_plugin_settings_tab(): void {

		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the active tab.
		?>
		<li class="dc-plugin-tab">
			<?php if ( self::PAGE_SLUG === $page ) : ?>
				| <span class="active">Skroutz/BestPrice XML</span>
			<?php else : ?>
				| <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>">Skroutz/BestPrice XML</a>
			<?php endif; ?>
		</li>
		<?php
	}


	/**
	 * Prints the content of the Digital Challenge homepage tab: a link to all DC plugins.
	 */
	public function dc_render_settings_homepage(): void {
		?>
		<a href="https://www.dicha.gr/plugins/" target="_blank" rel="noopener"><?php esc_html_e( 'See all Digital Challenge plugins', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
		<?php
	}


	/**
	 * Prints the settings form of the plugin.
	 */
	public function render_plugin_settings(): void {

		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$last_run = Dicha_Skroutz_Feed_Monitor::get_last_run_display_time();
		$feed_url = Dicha_Skroutz_Feed_Paths::get_default_xml_file_url();
		?>
		<div class="wrap xml-feed-for-skroutz-for-woocommerce-settings">
			<?php $this->print_feed_result_notice(); ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="dicha-skroutz-feed-tools-wrapper">
				<h2><?php esc_html_e( 'XML Feed Tools', 'xml-feed-for-skroutz-for-woocommerce' ); ?></h2>
				<p><?php esc_html_e( 'Last XML feed generated at:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					<strong><?php echo esc_html( $last_run ?: __( 'Never', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?></strong>
				</p>
				<p><?php esc_html_e( 'Submit the following URL to Skroutz or BestPrice:', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					<br>
					<code><?php echo esc_url( $feed_url ); ?></code>
					<button type="button" class="button button-small dicha-skroutz-copy-url"
					        data-url="<?php echo esc_url( $feed_url ); ?>"
					        data-copied="<?php esc_attr_e( 'Copied!', 'xml-feed-for-skroutz-for-woocommerce' ); ?>"
					        data-manual="<?php esc_attr_e( 'Press Ctrl+C to copy', 'xml-feed-for-skroutz-for-woocommerce' ); ?>"><?php esc_html_e( 'Copy URL', 'xml-feed-for-skroutz-for-woocommerce' ); ?></button>
				</p>
				<p class="submit">
					<?php if ( $last_run ) : ?>
						<a href="<?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url() ); ?>" target="_blank" class="button button-primary">
							<?php esc_html_e( 'View XML feed', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
						</a>
					<?php endif; ?>
					<input type="submit" name="submit" id="submit" class="button button-primary"
					       value="<?php echo esc_html( $last_run ? __( 'Update XML feed', 'xml-feed-for-skroutz-for-woocommerce' ) : __( 'Create XML feed', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?>">
				</p>
				<input type="hidden" name="action" value="dicha_skroutz_feed_create_feed">
				<?php wp_nonce_field( 'dicha_skroutz_feed_create_feed' ); ?>
			</form>
			<?php ( new Dicha_Skroutz_Feed_Url_Settings() )->render_url_box(); ?>
			<div class="dicha-skroutz-feed-documentation-wrapper">
				<h2><?php esc_html_e( 'Setup Guide & Documentation', 'xml-feed-for-skroutz-for-woocommerce' ); ?></h2>
				<p>
					<a href="https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58675" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Setup Guide for Users/Shop managers', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					</a>
					<br>
					<a href="https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Documentation for Developers', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					</a>
				</p>
				<hr>
			</div>
			<?php
			// Outside the Settings menu WordPress does not print the notices of options.php ("Settings saved.",
			// errors of the sanitizers): the page prints them itself.
			settings_errors();
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php
				settings_fields( self::OPTION_GROUP );
				// WordPress 6.4+: the page reads its options in one query.
				if ( function_exists( 'wp_prime_option_caches' ) ) {
					wp_prime_option_caches( self::option_names() );
				}
				do_settings_sections( self::SECTIONS_PAGE );
				?>
				<input type="hidden" name="<?php echo esc_attr( self::FORM_COMPLETE_FIELD ); ?>" value="1">
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}


	/**
	 * Prints the notice about the outcome of the manual XML generation, when its flag carries a valid nonce.
	 */
	public function print_feed_result_notice(): void {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce of the flag is verified below.
		$nonce  = isset( $_GET['dicha_skroutz_feed_notice'] ) && is_scalar( $_GET['dicha_skroutz_feed_notice'] ) ? sanitize_key( wp_unslash( $_GET['dicha_skroutz_feed_notice'] ) ) : '';
		$result = isset( $_GET['feed_success'] ) && is_scalar( $_GET['feed_success'] ) ? sanitize_key( wp_unslash( $_GET['feed_success'] ) ) : '';
		// phpcs:enable

		if ( '' === $result || '' === $nonce || ! wp_verify_nonce( $nonce, 'dicha_skroutz_feed_feed_result' ) ) {
			return;
		}

		if ( '1' === $result ) :
			?>
			<div class="notice notice-success">
				<p><?php esc_html_e( 'XML feed was generated successfully!', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
					<a href="<?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url() ); ?>"
					   target="_blank"><?php esc_html_e( 'View XML', 'xml-feed-for-skroutz-for-woocommerce' ); ?></a>
				</p>
			</div>
		<?php elseif ( '2' === $result ) : ?>
			<div class="notice notice-warning">
				<p><?php esc_html_e( 'A feed generation is already running. Please try again in a few minutes.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
			</div>
		<?php else : ?>
			<div class="notice notice-error">
				<p><?php esc_html_e( 'XML feed generation failed. Enable and then check plugin logs for more details.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
			</div>
			<?php
		endif;
	}


	/**
	 * Lets WordPress remove the feed result flag from the URL after the page loads.
	 *
	 * @param array $args The query args WordPress removes.
	 *
	 * @return array The query args with the flag of the feed result.
	 */
	public function add_removable_query_args( array $args ): array {

		$args[] = 'feed_success';
		$args[] = 'dicha_skroutz_feed_notice';

		return $args;
	}


	/**
	 * Registers the settings sections, fields and options of the plugin.
	 */
	public function register_plugin_settings(): void {

		$data_fields     = new Dicha_Skroutz_Feed_Settings_Fields();
		$schedule_fields = new Dicha_Skroutz_Feed_Schedule_Fields();

		// First add_settings_section, before add_settings_field
		// The private feed URL: the first section, only until it is turned on (one way).
		if ( ! Dicha_Skroutz_Feed_File_Name::is_on() ) {
			$url_settings = new Dicha_Skroutz_Feed_Url_Settings();

			add_settings_section(
				'dicha_skroutz_feed_url_section',
				__( 'Feed URL', 'xml-feed-for-skroutz-for-woocommerce' ),
				[ $url_settings, 'print_section_info' ],
				self::SECTIONS_PAGE
			);

			add_settings_field(
				Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE,
				__( 'Private feed URL', 'xml-feed-for-skroutz-for-woocommerce' ),
				[ $url_settings, 'render_private_field' ],
				self::SECTIONS_PAGE,
				'dicha_skroutz_feed_url_section',
				[ 'class' => Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ]
			);
		}

		add_settings_section(
			'dicha_skroutz_feed_cron_section',
			__( 'Feed generation schedule', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_cron_settings_info' ],
			self::SECTIONS_PAGE
		);

		add_settings_section(
			'dicha_skroutz_feed_settings_section',
			__( 'Product data', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $data_fields, 'print_skroutz_settings_info' ],
			self::SECTIONS_PAGE
		);

		$optional_form = new Dicha_Skroutz_Feed_Optional_Fields_Form( $data_fields );

		add_settings_section(
			'dicha_skroutz_feed_optional_fields_section',
			__( 'Optional product data', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $optional_form, 'print_section_info' ],
			self::SECTIONS_PAGE
		);

		add_settings_section(
			'dicha_skroutz_feed_logs_section',
			__( 'Log settings', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_logs_settings_info' ],
			self::SECTIONS_PAGE
		);

		add_settings_section(
			'dicha_skroutz_feed_monitor_section',
			__( 'Feed generation monitor', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $schedule_fields, 'print_monitor_settings_info' ],
			self::SECTIONS_PAGE
		);

		// Option => [ field title, section, whether the label points to the input ]. The include/exclude
		// modes have no title: they are printed inside the categories and tags fields.
		$fields = [
			'dicha_skroutz_feed_cron'                  => [ __( 'WP Cron Schedule', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_cron_section', false ],
			'dicha_skroutz_feed_manufacturer'          => [ __( 'Manufacturer', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_color'                 => [ __( 'Color', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_size'                  => [ __( 'Sizes for Variations', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_size_default_one_size' => [ __( 'Default size if missing', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', false ],
			'dicha_skroutz_feed_availability'          => [ __( 'Default Availability', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_include_backorders'    => [ __( 'Include products on backorder', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', false ],
			'dicha_skroutz_feed_title_attributes'      => [ __( 'Attributes in Product name', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_description'           => [ __( 'Description to display', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', false ],
			'dicha_skroutz_feed_global_markup'         => [ __( 'Global Price Increase (%)', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_enable_ean_field'      => [ __( 'EAN/Barcode field', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', false ],
			'dicha_skroutz_incl_excl_mode_categories'  => [ '', 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_incl_excl_mode_tags'        => [ '', 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_filter_categories'     => [ __( 'Product categories filter', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_filter_tags'           => [ __( 'Product tags filter', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_shipping_cost'         => [ __( 'Fixed Shipping Cost', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_free_shipping'         => [ __( 'Free Shipping over', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_settings_section', true ],
			'dicha_skroutz_feed_log_level'             => [ __( 'Log level', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_logs_section', true ],
			'dicha_skroutz_feed_monitor_enabled'       => [ __( 'Enable Generation Monitor', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_monitor_section', false ],
			'dicha_skroutz_feed_monitor_email'         => [ __( 'Email Address to Notify', 'xml-feed-for-skroutz-for-woocommerce' ), 'dicha_skroutz_feed_monitor_section', true ],
		];

		$schedule_keys = [
			'dicha_skroutz_feed_cron',
			'dicha_skroutz_feed_log_level',
			'dicha_skroutz_feed_monitor_enabled',
			'dicha_skroutz_feed_monitor_email',
		];

		foreach ( $fields as $option => $field ) {

			if ( '' !== $field[0] ) {
				add_settings_field(
					$option,
					$field[0],
					[ in_array( $option, $schedule_keys, true ) ? $schedule_fields : $data_fields, $option . '_callback' ],
					self::SECTIONS_PAGE,
					$field[1],
					[
						'class'     => $option,
						'label_for' => $field[2] ? $option : '',
					]
				);
			}
		}

		foreach ( Dicha_Skroutz_Feed_Optional_Fields::FIELDS as $field => $definition ) {
			add_settings_field(
				$definition['option'],
				Dicha_Skroutz_Feed_Optional_Fields::label( $field ),
				[ $optional_form, 'render_field' ],
				self::SECTIONS_PAGE,
				'dicha_skroutz_feed_optional_fields_section',
				[
					'class'     => $definition['option'],
					'label_for' => $definition['option'],
					'field'     => $field,
				]
			);
		}

		add_settings_field(
			Dicha_Skroutz_Feed_Specifications::OPTION,
			__( 'Specifications', 'xml-feed-for-skroutz-for-woocommerce' ),
			[ $optional_form, 'render_specifications' ],
			self::SECTIONS_PAGE,
			'dicha_skroutz_feed_optional_fields_section',
			[
				'class'     => Dicha_Skroutz_Feed_Specifications::OPTION,
				'label_for' => Dicha_Skroutz_Feed_Specifications::OPTION,
			]
		);

		// Register the settings so options.php saves them, each with its sanitizer. No `default`: it would change what get_option() returns.
		$sanitizers = [
			'sanitize_attribute_list' => [ 'array', [ 'dicha_skroutz_feed_manufacturer', 'dicha_skroutz_feed_color', 'dicha_skroutz_feed_size', 'dicha_skroutz_feed_title_attributes', 'dicha_skroutz_feed_filter_categories', 'dicha_skroutz_feed_filter_tags' ] ],
			'sanitize_yes_or_empty'   => [ 'string', [ 'dicha_skroutz_feed_size_default_one_size', 'dicha_skroutz_feed_include_backorders', 'dicha_skroutz_feed_enable_ean_field', 'dicha_skroutz_feed_monitor_enabled' ] ],
			'sanitize_availability'   => [ 'string', [ 'dicha_skroutz_feed_availability' ] ],
			'sanitize_description'    => [ 'string', [ 'dicha_skroutz_feed_description' ] ],
			'sanitize_categories_mode' => [ 'string', [ 'dicha_skroutz_incl_excl_mode_categories' ] ],
			'sanitize_tags_mode'      => [ 'string', [ 'dicha_skroutz_incl_excl_mode_tags' ] ],
			'sanitize_log_level'      => [ 'string', [ 'dicha_skroutz_feed_log_level' ] ],
			'sanitize_private_file_name' => [ 'string', [ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] ],
			'sanitize_global_markup'  => [ 'string', [ 'dicha_skroutz_feed_global_markup' ] ],
			'sanitize_shipping_cost'  => [ 'string', [ 'dicha_skroutz_feed_shipping_cost' ] ],
			'sanitize_free_shipping'  => [ 'string', [ 'dicha_skroutz_feed_free_shipping' ] ],
			'sanitize_monitor_email'  => [ 'string', [ 'dicha_skroutz_feed_monitor_email' ] ],
			'sanitize_cron'           => [ 'array', [ 'dicha_skroutz_feed_cron' ] ],
			'sanitize_season'        => [ 'array', [ 'dicha_skroutz_feed_season' ] ],
			'sanitize_size_fit'      => [ 'array', [ 'dicha_skroutz_feed_size_fit' ] ],
			'sanitize_author'        => [ 'array', [ 'dicha_skroutz_feed_author' ] ],
			'sanitize_country_of_origin' => [ 'array', [ 'dicha_skroutz_feed_country_of_origin' ] ],
			'sanitize_outlet'        => [ 'array', [ 'dicha_skroutz_feed_outlet' ] ],
			'sanitize_expiration_date' => [ 'array', [ 'dicha_skroutz_feed_expiration_date' ] ],
			'sanitize_specifications' => [ 'array', [ 'dicha_skroutz_feed_specifications' ] ],
		];

		foreach ( $sanitizers as $sanitizer => $registration ) {
			foreach ( $registration[1] as $option ) {
				register_setting(
					self::OPTION_GROUP,
					$option,
					[
						'type'              => $registration[0],
						'sanitize_callback' => [ $this, $sanitizer ],
					]
				);
			}
		}
	}


	/**
	 * Lets the users with the page's capability save the form through options.php (which asks for manage_options by default).
	 *
	 * @return string The capability.
	 */
	public function get_option_page_capability(): string {
		return self::CAPABILITY;
	}


	/**
	 ******************************
	 ***** SANITIZE AND LINKS *****
	 ******************************
	 */

	/**
	 * Sanitizes a list of values (attribute slugs, term ids): each item cleaned, nothing posted gives an empty list.
	 *
	 * @param mixed  $input  The posted value, null when the field was not posted.
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return array
	 */
	public function sanitize_attribute_list( $input, string $option = '' ): array {

		if ( $this->refuse_truncated_save() ) {
			$stored = $this->stored_value( [], $option );

			return is_array( $stored ) ? $stored : [];
		}

		if ( ! is_array( $input ) || empty( $input ) ) {
			return [];
		}

		// Scalar items only: a nested array would make the creator fail with a TypeError.
		return array_values( array_map( 'strval', wc_clean( array_filter( $input, 'is_scalar' ) ) ) );
	}


	/**
	 * Sanitizes the Specifications setting: the attribute list, cleaned, without duplicates and at most 10 (spec 016).
	 *
	 * @param mixed  $input  The posted value, null when the field was not posted.
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return array
	 */
	public function sanitize_specifications( $input, string $option = '' ): array {
		return Dicha_Skroutz_Feed_Specifications::slugs( $this->sanitize_attribute_list( $input, $option ) );
	}


	/**
	 * Sanitizes a checkbox: 'yes' or an empty string.
	 *
	 * @param mixed  $input  The posted value, null when the checkbox was not ticked.
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return string
	 */
	public function sanitize_yes_or_empty( $input, string $option = '' ): string {

		if ( $this->refuse_truncated_save() ) {
			return $this->stored_string( $option );
		}

		return 'yes' === $input ? 'yes' : '';
	}


	/**
	 * Sanitizes the private feed URL checkbox: one way, 'yes' stays 'yes'.
	 *
	 * @param mixed  $input  The posted value, null when the checkbox was not ticked (or is not on the form any more).
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return string
	 */
	public function sanitize_private_file_name( $input, string $option = '' ): string {

		// the ability calls this without the filter: the option is always this one
		$option = '' === $option ? Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE : $option;

		if ( $this->refuse_truncated_save() ) {
			return $this->stored_string( $option );
		}

		return 'yes' === $this->stored_string( $option ) || 'yes' === $input ? 'yes' : '';
	}


	/**
	 * Sanitizes the default availability against the keys of the availability options.
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string The key, or the stored value.
	 */
	public function sanitize_availability( $input ): string {

		if ( ! $this->refuse_truncated_save() && Dicha_Skroutz_Feed_Availability::is_valid( $input ) ) {
			return $input;
		}

		return $this->stored_string( 'dicha_skroutz_feed_availability' );
	}


	/**
	 * Sanitizes the description to display: 'short' or 'long'.
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string The choice, or the stored value.
	 */
	public function sanitize_description( $input ): string {

		if ( ! $this->refuse_truncated_save() && in_array( $input, [ 'short', 'long' ], true ) ) {
			return $input;
		}

		return $this->stored_string( 'dicha_skroutz_feed_description' );
	}


	/**
	 * Sanitizes the include/exclude mode of the categories and tags filters: '0' or '1'.
	 *
	 * @param mixed  $input  The posted value.
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return string The choice, or the stored value.
	 */
	public function sanitize_incl_excl_mode( $input, string $option = '' ): string {

		if ( ! $this->refuse_truncated_save() && in_array( $input, [ '0', '1' ], true ) ) {
			return $input;
		}

		return $this->stored_string( $option );
	}


	/**
	 * Sanitizes the include/exclude mode of the categories filter (one argument, for the registry).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string The choice, or the stored value.
	 */
	public function sanitize_categories_mode( $input ): string {
		return $this->sanitize_incl_excl_mode( $input, 'dicha_skroutz_incl_excl_mode_categories' );
	}


	/**
	 * Sanitizes the include/exclude mode of the tags filter (one argument, for the registry).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string The choice, or the stored value.
	 */
	public function sanitize_tags_mode( $input ): string {
		return $this->sanitize_incl_excl_mode( $input, 'dicha_skroutz_incl_excl_mode_tags' );
	}


	/**
	 * Sanitizes the log level: 'disabled', 'minimal' or 'full'.
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string The choice, or the stored value.
	 */
	public function sanitize_log_level( $input ): string {

		if ( ! $this->refuse_truncated_save() && in_array( $input, [ 'disabled', 'minimal', 'full' ], true ) ) {
			return $input;
		}

		return $this->stored_string( 'dicha_skroutz_feed_log_level' );
	}


	/**
	 * Sanitizes a money setting (markup, shipping cost, free shipping limit): a non-negative number, a comma read as the decimal point.
	 *
	 * @param mixed  $input  The posted value, null when the field was not posted.
	 * @param string $option The option, when called directly; empty takes it from the sanitize_option_ filter.
	 *
	 * @return string The number, '' for nothing, or the stored value when the input is not a number.
	 */
	public function sanitize_decimal( $input, string $option = '' ): string {

		if ( $this->refuse_truncated_save() ) {
			return $this->stored_string( $option );
		}

		if ( null === $input || '' === $input ) {
			return '';
		}

		$value = is_scalar( $input ) ? trim( wc_clean( (string) $input ) ) : '';

		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '/^\d+([.,]\d+)?$/', $value ) ) {
			return str_replace( ',', '.', $value );
		}

		return $this->stored_string( $option );
	}


	/**
	 * Sanitizes the global markup (one argument, for the registry).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string
	 */
	public function sanitize_global_markup( $input ): string {
		return $this->sanitize_decimal( $input, 'dicha_skroutz_feed_global_markup' );
	}


	/**
	 * Sanitizes the fixed shipping cost (one argument, for the registry).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string
	 */
	public function sanitize_shipping_cost( $input ): string {
		return $this->sanitize_decimal( $input, 'dicha_skroutz_feed_shipping_cost' );
	}


	/**
	 * Sanitizes the free shipping limit (one argument, for the registry).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return string
	 */
	public function sanitize_free_shipping( $input ): string {
		return $this->sanitize_decimal( $input, 'dicha_skroutz_feed_free_shipping' );
	}


	/**
	 * Sanitizes the email address of the monitor.
	 *
	 * @param mixed $input The posted value, null when the field was not posted.
	 *
	 * @return string
	 */
	public function sanitize_monitor_email( $input ): string {

		if ( $this->refuse_truncated_save() ) {
			return $this->stored_string( 'dicha_skroutz_feed_monitor_email' );
		}

		return is_scalar( $input ) ? sanitize_email( (string) $input ) : '';
	}


	/**
	 * Sanitizes the cron schedule: hour 1 to 24 (empty: no schedule) and minute 0 to 59.
	 *
	 * @param mixed $input The posted value, an array with the keys h and m.
	 *
	 * @return array The array with the keys h and m.
	 */
	public function sanitize_cron( $input ): array {

		$no_schedule = [
			'h' => '',
			'm' => 0,
		];

		if ( $this->refuse_truncated_save() ) {
			$stored = $this->stored_value( $no_schedule, 'dicha_skroutz_feed_cron' );

			return is_array( $stored ) ? $stored : $no_schedule;
		}

		if ( ! is_array( $input ) ) {
			return $no_schedule;
		}

		$hour   = isset( $input['h'] ) && is_scalar( $input['h'] ) ? wc_clean( (string) $input['h'] ) : '';
		$minute = isset( $input['m'] ) && is_scalar( $input['m'] ) ? wc_clean( (string) $input['m'] ) : '';

		return [
			'h' => is_numeric( $hour ) && $hour > 0 && $hour <= 24 ? (int) $hour : '',
			'm' => is_numeric( $minute ) && $minute >= 0 && $minute < 60 ? (int) $minute : 0,
		];
	}


	/**
	 * Sanitizes the Season setting: the form's shape or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function sanitize_season( $input ): array {
		return $this->sanitize_optional_field( $input, 'season' );
	}


	/**
	 * Sanitizes the Size Fit setting: the form's shape or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function sanitize_size_fit( $input ): array {
		return $this->sanitize_optional_field( $input, 'size_fit' );
	}


	/**
	 * Sanitizes the Author setting: the form's shape or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function sanitize_author( $input ): array {
		return $this->sanitize_optional_field( $input, 'author' );
	}


	/**
	 * Sanitizes the Country of Origin setting: the form's shape or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function sanitize_country_of_origin( $input ): array {
		return $this->sanitize_optional_field( $input, 'country_of_origin' );
	}


	/**
	 * Sanitizes the Outlet setting: the form's shape (with `tag`) or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	public function sanitize_outlet( $input ): array {
		return $this->sanitize_optional_field( $input, 'outlet' );
	}


	/**
	 * Sanitizes the Expiration Date setting: the form's shape or the stored object (see sanitize_optional_field()).
	 *
	 * @param mixed $input The posted value.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function sanitize_expiration_date( $input ): array {
		return $this->sanitize_optional_field( $input, 'expiration_date' );
	}


	/**
	 * Sanitizes one optional field; on a truncated save the stored value, sanitized.
	 *
	 * @param mixed  $input The posted value.
	 * @param string $field The field (a key of Dicha_Skroutz_Feed_Optional_Fields::FIELDS).
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string, tag?: string}
	 */
	private function sanitize_optional_field( $input, string $field ): array {

		if ( $this->refuse_truncated_save() ) {
			$option = Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ]['option'] ?? '';

			return Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, $this->stored_value( [], $option ) );
		}

		return Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, $input );
	}


	/**
	 * Tells if this request is the options.php save of the settings form without its last field:
	 * PHP dropped the end of the POST (max_input_vars), so the posted values are not the form's.
	 *
	 * @return bool
	 */
	public static function is_truncated_save(): bool {

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- options.php verifies the nonce; this only reads which form was posted.
		if ( 'options.php' !== ( $GLOBALS['pagenow'] ?? '' ) || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return false;
		}

		$option_page = isset( $_POST['option_page'] ) && is_scalar( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';

		return self::OPTION_GROUP === $option_page && ! isset( $_POST[ self::FORM_COMPLETE_FIELD ] );
		// phpcs:enable
	}


	/**
	 * On a truncated save adds the settings error (once) and tells the sanitizer to keep the stored value.
	 *
	 * @return bool True when the save is truncated.
	 */
	private function refuse_truncated_save(): bool {

		if ( ! self::is_truncated_save() ) {
			return false;
		}

		$errors = $GLOBALS['wp_settings_errors'] ?? [];
		foreach ( is_array( $errors ) ? $errors : [] as $error ) {
			if ( isset( $error['code'] ) && 'dicha_skroutz_feed_form_truncated' === $error['code'] ) {
				return true;
			}
		}

		add_settings_error(
			'dicha_skroutz_feed',
			'dicha_skroutz_feed_form_truncated',
			sprintf(
				/* translators: %s: the value of the max_input_vars PHP setting. */
				__( 'Nothing was saved: the form has more fields than the server accepts in one request (max_input_vars is %s). Ask your host to raise max_input_vars, or select fewer categories and tags.', 'xml-feed-for-skroutz-for-woocommerce' ),
				(string) ini_get( 'max_input_vars' )
			),
			'error'
		);

		return true;
	}


	/**
	 * The stored value of an option.
	 *
	 * @param mixed  $fallback Returned when the option does not exist or is not one of the plugin's.
	 * @param string $option  The option; empty takes the one being sanitized from the sanitize_option_ filter.
	 *
	 * @return mixed
	 */
	private function stored_value( $fallback, string $option = '' ) {

		if ( '' === $option ) {
			$prefix = 'sanitize_option_';
			$filter = current_filter();
			$option = 0 === strpos( $filter, $prefix ) ? substr( $filter, strlen( $prefix ) ) : '';
		}

		return in_array( $option, self::option_names(), true ) ? get_option( $option, $fallback ) : $fallback;
	}


	/**
	 * The stored value of an option as a string, '' when the option does not exist.
	 *
	 * @param string $option The option; empty takes the one being sanitized from the sanitize_option_ filter.
	 *
	 * @return string
	 */
	private function stored_string( string $option = '' ): string {

		$value = $this->stored_value( '', $option );

		return is_scalar( $value ) ? (string) $value : '';
	}


	/**
	 * Gives an option first created by the settings form no autoload, as the plugin always stored them.
	 *
	 * @param bool|null $autoload The autoload value WordPress would use.
	 * @param string    $option   The option name.
	 *
	 * @return bool|null False for the plugin's options, else the received value.
	 */
	public function default_autoload_off( $autoload, string $option ) {
		return in_array( $option, self::option_names(), true ) ? false : $autoload;
	}


	/**
	 * Adds the "Settings" link to the plugin's row on the Plugins screen.
	 *
	 * @param array $actions The action links of the plugin's row.
	 *
	 * @return array The action links with "Settings" first.
	 */
	public function add_plugin_action_links( array $actions ): array {

		$settings = [
			'settings' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ),
				esc_html__( 'Settings', 'xml-feed-for-skroutz-for-woocommerce' )
			),
		];

		return array_merge( $settings, $actions );
	}
}
