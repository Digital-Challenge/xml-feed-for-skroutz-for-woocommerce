<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @noinspection PhpUnused
 * @noinspection HtmlUnknownTarget
 */
class Dicha_Skroutz_Feed_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @var string $plugin_name
	 */
	private string $plugin_name;

	/**
	 * The current version of this plugin.
	 *
	 * @var string $version
	 */
	private string $version;


	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( string $plugin_name, string $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 ***************************
	 ***** ASSETS ENQUEUES *****
	 ***************************
	 */

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @param string $hook The current admin page
	 */
	public function enqueue_styles( string $hook ): void {
		global $typenow;

		$assets_version         = Dicha_Skroutz_Feed::get_assets_version( $this->version );
		$is_settings_page       = 'digital-challenge__page_' . $this->plugin_name === $hook || 'digital-challenge_page_' . $this->plugin_name === $hook;
		$is_products_admin_list = 'edit.php' === $hook && 'product' === $typenow;
		$is_product_edit_page   = ( 'post-new.php' === $hook || 'post.php' === $hook ) && 'product' === $typenow;

		if ( $is_products_admin_list ) {

			wp_enqueue_style( 'dc-skroutz-product-list', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-product-list.css', [], $assets_version );
		}
		elseif ( $is_settings_page ) {

			wp_enqueue_style( 'select2', WC()->plugin_url() . '/assets/css/select2.css', [], WC()->version );
			wp_enqueue_style( 'dc-skroutz-admin-settings', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-admin.css', [], $assets_version );
		}
		elseif ( $is_product_edit_page ) {

			wp_enqueue_style( 'dc-skroutz-product-edit', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/css/dc-skroutz-feed-product-edit.css', [], $assets_version );
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @param string $hook The current admin page
	 */
	public function enqueue_scripts( string $hook ): void {
		global $typenow;

		$assets_version         = Dicha_Skroutz_Feed::get_assets_version( $this->version );
		$is_settings_page       = 'digital-challenge__page_' . $this->plugin_name === $hook || 'digital-challenge_page_' . $this->plugin_name === $hook;
		$is_products_admin_list = 'edit.php' === $hook && 'product' === $typenow;

		if ( $is_settings_page ) {

			wp_enqueue_script( 'dc-skroutz-admin-settings', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/js/dc-skroutz-feed-admin.js', [ 'jquery', 'selectWoo', 'wc-enhanced-select', 'wp-a11y' ], $assets_version, [ 'strategy' => 'defer' ] );
		}
		elseif ( $is_products_admin_list ) {

			wp_enqueue_script( 'dc-skroutz-quick-edit', DICHA_SKROUTZ_FEED_PLUGIN_URL . 'admin/js/dc-skroutz-feed-quick-bulk-edit.js', [ 'jquery' ], $assets_version, [ 'strategy' => 'defer' ] );
		}
	}
}