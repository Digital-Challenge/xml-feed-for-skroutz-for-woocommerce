<?php

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 */
class Dicha_Skroutz_Feed {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @var Dicha_Skroutz_Feed_Loader $loader Maintains and registers all hooks for the plugin.
	 */
	protected Dicha_Skroutz_Feed_Loader $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @var string $plugin_name The string used to uniquely identify this plugin.
	 */
	protected string $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @var string $version The current version of the plugin.
	 */
	protected string $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 */
	public function __construct() {

		$this->version     = DICHA_SKROUTZ_FEED_VERSION;
		$this->plugin_name = DICHA_SKROUTZ_FEED_SLUG;

		$this->load_dependencies();
		$this->set_locale();
		$this->define_core_hooks();
		$this->define_settings_hooks();
		$this->define_change_log_hooks();
		$this->define_agent_access_hooks();
		$this->define_admin_hooks();
		$this->define_product_hooks();
		$this->define_monitor_hooks();
		$this->define_feed_generation_hooks();
		$this->define_feed_file_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Dicha_Skroutz_Feed_Loader. Orchestrates the hooks of the plugin.
	 * - Dicha_Skroutz_Feed_i18n. Defines internationalization functionality.
	 * - Dicha_Skroutz_Feed_Admin. Defines all hooks for the admin area.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-i18n.php';

		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-paths.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-file-name.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-folder.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-file-writer.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-file-status.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-last-run.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-feed-codes.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-availability.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-attributes.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-brands.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-log.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-value-source.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-field-formats.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-optional-fields.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-optional-fields-form.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-optional-fields-status.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-entry-fields.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-xml-text.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-feed-context.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-shortcode-text.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/fields/class-dc-skroutz-feed-specifications.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-rules-file.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-node-warnings.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-rules-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-scan-window.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-missing-data.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-missing-data-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-generation-stats-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-setting-values.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-setting-values-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-product-field-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-change-log.php';

		/**
		 * The shared page Digital Challenge > AI assistant, the access level and the AI abilities (Abilities API).
		 */
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/shared/class-dc-ai-assistant.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-agent-access.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-agent-status.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-abilities.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-product-entry.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-product-checks.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-product-explainer.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/class-dc-skroutz-feed-product-abilities.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-admin.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-settings.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-settings-registry.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-url-settings.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-settings-fields.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-schedule-fields.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-product-fields.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-product-list.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-monitor.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-generation-lock.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-generation-stats.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-data-helper.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'admin/class-dc-skroutz-feed-creator.php';

		/**
		 * The class responsible for WP CLI commands.
		 */
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-cli.php';

		$this->loader = new Dicha_Skroutz_Feed_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Dicha_Skroutz_Feed_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 */
	private function set_locale() {

		$plugin_i18n = new Dicha_Skroutz_Feed_i18n();

		$this->loader->add_action( 'init', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register the hooks of the core class (WooCommerce features declaration).
	 */
	private function define_core_hooks(): void {

		$this->loader->add_action( 'before_woocommerce_init', $this, 'declare_woocommerce_features_compatibility' );
	}

	/**
	 * Declare the WooCommerce features this plugin is compatible with.
	 *
	 * The plugin reads and writes no orders and does nothing in cart or checkout.
	 */
	public function declare_woocommerce_features_compatibility(): void {

		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			foreach ( [ 'custom_order_tables', 'cart_checkout_blocks' ] as $feature ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( $feature, DICHA_SKROUTZ_FEED_PLUGIN_FILE, true );
			}
		}
	}

	/**
	 * Registers the hooks of the settings change log (pattern DCP-019).
	 */
	private function define_change_log_hooks(): void {

		$change_log = new Dicha_Skroutz_Feed_Change_Log();

		foreach ( Dicha_Skroutz_Feed_Change_Log::watched_options() as $option ) {
			$this->loader->add_action( 'update_option_' . $option, $change_log, 'on_update', 10, 3 );
			$this->loader->add_action( 'add_option_' . $option, $change_log, 'on_add', 10, 2 );
		}
	}

	/**
	 * Registers the guards of the AI assistant access level and the abilities (pattern DCP-020).
	 */
	private function define_agent_access_hooks(): void {

		$agent_access = new Dicha_Skroutz_Feed_Agent_Access();
		$abilities    = new Dicha_Skroutz_Feed_Abilities();

		// The shared page Digital Challenge > AI assistant (includes/shared/), and the plugin's section on it.
		DC_AI_Assistant::boot();
		$this->loader->add_filter( 'dc_register_ai_assistant', $agent_access, 'register_on_page' );
		$this->loader->add_action( 'admin_init', $agent_access, 'register_setting' );

		$this->loader->add_action( 'wp_abilities_api_categories_init', $abilities, 'register_category' );
		$this->loader->add_action( 'wp_abilities_api_init', $abilities, 'register_abilities' );

		$this->loader->add_filter( 'pre_update_option_' . Dicha_Skroutz_Feed_Agent_Access::OPTION_LEVEL, $agent_access, 'guard_level', 10, 2 );
		$this->loader->add_filter( 'pre_update_option_' . Dicha_Skroutz_Feed_Agent_Access::OPTION_UNTIL, $agent_access, 'guard_until', 10, 2 );
		$this->loader->add_action( 'add_option_' . Dicha_Skroutz_Feed_Agent_Access::OPTION_LEVEL, $agent_access, 'on_level_added', 10, 2 );
		$this->loader->add_action( 'add_option_' . Dicha_Skroutz_Feed_Agent_Access::OPTION_UNTIL, $agent_access, 'on_until_added', 10, 2 );
	}

	/**
	 * Register all hooks related to settings of the plugin.
	 */
	private function define_settings_hooks(): void {

		$plugin_settings = new Dicha_Skroutz_Feed_Settings();

		// phpcs:disable WordPress.Security.NonceVerification -- only decides which hooks to register.
		$page        = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$option_page = isset( $_POST['option_page'] ) && is_scalar( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
		// phpcs:enable

		// Settings only on the plugin's page, and on the options.php request that saves its form:
		// options.php accepts only the option groups registered in that same request. `option_page`
		// is the hidden field settings_fields() always prints, so the check does not depend on any
		// particular field being posted (an unchecked checkbox is not posted at all).
		if ( Dicha_Skroutz_Feed_Settings::PAGE_SLUG === $page || Dicha_Skroutz_Feed_Settings::OPTION_GROUP === $option_page ) {
			$this->loader->add_action( 'admin_init', $plugin_settings, 'register_plugin_settings' );
			$this->loader->add_action( 'digital_challenge_plugin_settings', $plugin_settings, 'render_plugin_settings' );
		}

		// The shared homepage tab, if no other DC plugin renders it.
		if ( Dicha_Skroutz_Feed_Settings::DC_MENU_SLUG === $page && false === has_action( 'digital_challenge_plugin_settings' ) ) {
			$this->loader->add_action( 'digital_challenge_plugin_settings', $plugin_settings, 'dc_render_settings_homepage' );
		}

		$this->loader->add_action( 'admin_menu', $plugin_settings, 'create_dc_toplevel_menu_and_submenu' );
		$this->loader->add_action( 'digital_challenge_plugin_settings_tabs', $plugin_settings, 'create_plugin_settings_tab' );
		$this->loader->add_filter( 'option_page_capability_' . Dicha_Skroutz_Feed_Settings::OPTION_GROUP, $plugin_settings, 'get_option_page_capability' );
		$this->loader->add_filter( 'plugin_action_links_' . DICHA_SKROUTZ_FEED_BASE_FILE, $plugin_settings, 'add_plugin_action_links' );
		$this->loader->add_filter( 'removable_query_args', $plugin_settings, 'add_removable_query_args' );

		// On every request, never only in the admin: any later update_option() without an autoload
		// argument re-evaluates the stored value and would turn `auto-off` into an autoloaded option.
		$this->loader->add_filter( 'wp_default_autoload_value', $plugin_settings, 'default_autoload_off', 10, 2 );
	}

	/**
	 * Register all hooks related to the admin area functionality of the plugin.
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Dicha_Skroutz_Feed_Admin( $this->get_plugin_name(), $this->get_version() );

		// enqueues
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
	}

	/**
	 * Register the hooks of the product tab and of the product and variation fields.
	 */
	private function define_product_hooks(): void {

		$product_fields = new Dicha_Skroutz_Feed_Product_Fields();

		$this->loader->add_filter( 'woocommerce_product_data_tabs', $product_fields, 'register_export_feeds_tab' );
		$this->loader->add_filter( 'woocommerce_product_data_panels', $product_fields, 'render_export_feeds_panel', 1 ); // note: Smaller priority than other DC Feeds plugins
		$this->loader->add_action( 'woocommerce_product_options_sku', $product_fields, 'add_ean_field_under_sku', 50 );
		$this->loader->add_action( 'woocommerce_product_options_pricing', $product_fields, 'add_skroutz_price_field', 50 );
		$this->loader->add_action( 'woocommerce_process_product_meta', $product_fields, 'save_product_custom_fields' );
		$this->loader->add_action( 'woocommerce_product_after_variable_attributes', $product_fields, 'print_variation_skroutz_fields', 10, 3 );
		$this->loader->add_action( 'woocommerce_save_product_variation', $product_fields, 'save_variation_skroutz_fields', 10, 2 );

		$product_list = new Dicha_Skroutz_Feed_Product_List();

		$this->loader->add_filter( 'manage_product_posts_columns', $product_list, 'register_availability_column' );
		$this->loader->add_filter( 'manage_product_posts_custom_column', $product_list, 'fill_availability_column', 10, 2 );
		$this->loader->add_action( 'restrict_manage_posts', $product_list, 'print_custom_fields_filter_in_admin_list', 99 );
		$this->loader->add_filter( 'parse_query', $product_list, 'filter_by_custom_fields_query_mod' );
		$this->loader->add_action( 'woocommerce_product_quick_edit_end', $product_list, 'add_availability_field_to_quick_edit_box', 20 );
		$this->loader->add_action( 'woocommerce_product_bulk_edit_end', $product_list, 'add_availability_field_to_bulk_edit_box' );
		$this->loader->add_action( 'save_post', $product_list, 'quick_and_bulk_edit_save_availability' );
	}

	/**
	 * Register the hook of the feed generation monitor.
	 */
	private function define_monitor_hooks(): void {

		$monitor = new Dicha_Skroutz_Feed_Monitor();

		$this->loader->add_action( Dicha_Skroutz_Feed_Monitor::MONITOR_HOOK, $monitor, 'check_feed_generation_status', 10, 1 );

		// the schedule follows the options, whoever writes them (settings form, WP-CLI, REST)
		$this->loader->add_filter( 'pre_update_option_dicha_skroutz_feed_cron', $monitor, 'on_cron_option_update' );
		$this->loader->add_filter( 'pre_update_option_dicha_skroutz_feed_monitor_enabled', $monitor, 'on_monitor_option_update' );
		$this->loader->add_action( 'add_option_dicha_skroutz_feed_cron', $monitor, 'on_cron_option_add', 10, 2 );
		$this->loader->add_action( 'add_option_dicha_skroutz_feed_monitor_enabled', $monitor, 'on_monitor_option_add', 10, 2 );
	}

	/**
	 * Register all hooks related to the XML feed generation.
	 */
	private function define_feed_generation_hooks() {

		$plugin_feed  = new Dicha_Skroutz_Feed_Creator();

		// feed generation related hooks
		$this->loader->add_action( 'dicha_skroutz_feed_generation', $plugin_feed, 'create_feed' );
		$this->loader->add_action( 'admin_post_dicha_skroutz_feed_create_feed', $plugin_feed, 'create_feed_manual_mode' );
		$this->loader->add_action( Dicha_Skroutz_Feed_Generation_Stats::HOOK, new Dicha_Skroutz_Feed_Generation_Stats(), 'record', 10, 1 );
		$this->loader->add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $plugin_feed, 'handle_skroutz_products_query_vars', 10, 2 );
	}


	/**
	 * Register the hooks of the private feed file name: one way, and the key made when it is turned on.
	 */
	private function define_feed_file_hooks(): void {

		$option    = Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE;
		$file_name = new Dicha_Skroutz_Feed_File_Name();

		$this->loader->add_filter( 'pre_update_option_' . $option, $file_name, 'keep_on', 10, 2 );
		$this->loader->add_action( 'add_option_' . $option, $file_name, 'on_added', 10, 2 );
		$this->loader->add_action( 'update_option_' . $option, $file_name, 'on_updated', 10, 2 );

		// after the key is made (priority 10): the index file and the link of the old file to the private name
		$this->loader->add_action( 'add_option_' . $option, new Dicha_Skroutz_Feed_Folder(), 'on_option_added', 20, 2 );
		$this->loader->add_action( 'update_option_' . $option, new Dicha_Skroutz_Feed_Folder(), 'on_option_updated', 20, 2 );

		// the two buttons of the page (logged-in users only: no nopriv action)
		$url_settings = new Dicha_Skroutz_Feed_Url_Settings();

		$this->loader->add_action( 'admin_post_' . Dicha_Skroutz_Feed_Url_Settings::ACTION_REMOVE, $url_settings, 'handle_remove_old_file' );
		$this->loader->add_action( 'admin_post_' . Dicha_Skroutz_Feed_Url_Settings::ACTION_NEW_KEY, $url_settings, 'handle_new_key' );
		$this->loader->add_filter( 'removable_query_args', $url_settings, 'add_removable_query_args' );
	}


	/**
	 * Run the loader to execute all hooks with WordPress.
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @return string The name of the plugin.
	 */
	public function get_plugin_name(): string {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @return Dicha_Skroutz_Feed_Loader Orchestrates the hooks of the plugin.
	 */
	public function get_loader(): Dicha_Skroutz_Feed_Loader {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @return string The version number of the plugin.
	 */
	public function get_version(): string {
		return $this->version;
	}

	/**
	 * Retrieves the assets version based on the current environment.
	 *
	 * @param string $plugin_version The current version of the plugin.
	 *
	 * @return string The plugin version plus a timestamp on local and development sites, else the plugin version.
	 */
	public static function get_assets_version( string $plugin_version ): string {
		$env_type = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';

		return in_array( $env_type, [ 'local', 'development' ], true ) ? $plugin_version . time() : $plugin_version;
	}
}
