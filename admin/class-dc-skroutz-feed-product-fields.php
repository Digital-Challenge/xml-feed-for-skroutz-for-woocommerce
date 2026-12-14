<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The custom Skroutz fields in the product edit screen and in the variations.
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Product_Fields {

	/**
	 * The installed version of WooCommerce plugin.
	 *
	 * @var string $woo_version
	 */
	private string $woo_version;

	/**
	 * The inputs and the saving of Outlet and Expiration Date.
	 *
	 * @var Dicha_Skroutz_Feed_Entry_Field_Inputs
	 */
	private Dicha_Skroutz_Feed_Entry_Field_Inputs $entry_inputs;


	/**
	 * Initialize the class and set its properties.
	 */
	public function __construct() {

		$this->woo_version  = defined( 'WC_VERSION' ) ? WC_VERSION : '6.5.0';
		$this->entry_inputs = new Dicha_Skroutz_Feed_Entry_Field_Inputs();
	}


	/**
	 * Whether the EAN/Barcode field is enabled in the global settings.
	 *
	 * @return bool
	 */
	private function is_ean_field_enabled(): bool {

		$default_ean_enabled = version_compare( $this->woo_version, '9.2', '>=' ) ? 'no' : 'yes';

		return wc_string_to_bool( get_option( 'dicha_skroutz_feed_enable_ean_field', $default_ean_enabled ) );
	}


	/**
	 * Add a new product tab for Export Feeds settings.
	 *
	 * @param array $product_data_tabs The registered product data tabs.
	 *
	 * @return array
	 */
	public function register_export_feeds_tab( array $product_data_tabs ): array {

		// Shared tab across all DC feed plugins: register only if no other feed plugin did it already.
		if ( ! isset( $product_data_tabs['dicha_export_feeds_settings'] ) ) {

			$product_data_tabs['dicha_export_feeds_settings'] = [
				'label'  => __( 'Export Feeds', 'xml-feed-for-skroutz-for-woocommerce' ),
				'target' => 'dicha_export_feeds_settings_product_data',
				'class'    => [ 'hide_if_grouped', 'hide_if_external' ], // maybe add 'hide_if_virtual'
				'priority' => 75, // after advanced tab (70)
			];
		}

		return $product_data_tabs;
	}


	/**
	 * Create Export Feeds settings tab content.
	 */
	public function render_export_feeds_panel(): void {

		// Shared panel across all DC feed plugins: render the container only once.
		if ( ! empty( $GLOBALS['dc_feeds_export_panel_rendered'] ) ) {
			return;
		}

		$GLOBALS['dc_feeds_export_panel_rendered'] = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- name shared by all DC feed plugins

		global $post;
		?>
		<div id='dicha_export_feeds_settings_product_data' class='panel woocommerce_options_panel'>
			<div class='options_group'>
				<?php

				woocommerce_wp_select( [
					'id'          => 'dicha_skroutz_feed_custom_availability',
					'label'       => __( 'Skroutz Availability', 'xml-feed-for-skroutz-for-woocommerce' ),
					'class'       => 'form-row-full',
					'desc_tip'    => true,
					'description' => __( 'The availability to show in XML feed for Skroutz. If you select the "Default availability" option, the default availability from the plugin\'s settings will be used.', 'xml-feed-for-skroutz-for-woocommerce' ),
					'options'     => Dicha_Skroutz_Feed_Availability::get_options( true, true ),
					'value'       => get_post_meta( $post->ID, 'dicha_skroutz_feed_custom_availability', true ),
				] );

				$this->entry_inputs->render_product( (int) $post->ID );

				// Do not remove: All DC feed plugins inject their own fields in this hook
				do_action( 'dicha_export_feeds_settings_tab_fields_inside' );

				wp_nonce_field( 'dicha_skroutz_save_product_fields', 'dicha_skroutz_save_product_fields_nonce' );
				?>
			</div>
			<?php do_action( 'dicha_export_feeds_settings_tab_fields_after' ); ?>
		</div>
		<?php
	}


	/**
	 * Add a new custom field for EAN/Barcode under SKU in Inventory tab.
	 * Adds EAN field only if enabled from global settings.
	 *
	 */
	public function add_ean_field_under_sku(): void {

		if ( ! $this->is_ean_field_enabled() ) return;

		woocommerce_wp_text_input( [
			'id'          => 'dicha_skroutz_feed_ean_barcode',
			'class'       => 'form-row-full',
			'label'       => __( 'EAN/Barcode', 'xml-feed-for-skroutz-for-woocommerce' ),
			'value'       => get_post_meta( get_the_ID(), 'dicha_skroutz_feed_ean_barcode', true ),
			'desc_tip'    => true,
			'description' => __( 'The product\'s official EAN code or Barcode. A unique EAN/Barcode is allocated to each separate retail product.', 'xml-feed-for-skroutz-for-woocommerce' )
		] );
	}


	/**
	 * Add a custom field for Skroutz Price in the product data metabox.
	 * This field defines the price that will appear in the Skroutz feed.
	 */
	public function add_skroutz_price_field(): void {

		woocommerce_wp_text_input( [
			'id'          => 'dicha_skroutz_feed_price',
			'value'       => wc_format_localized_price( get_post_meta( get_the_ID(), 'dicha_skroutz_feed_price', true ) ),
			'data_type'   => 'price',
			'label'       => __( 'Skroutz Price', 'xml-feed-for-skroutz-for-woocommerce' ) . ' (' . get_woocommerce_currency_symbol() . ')',
			'desc_tip'    => true,
			'description' => __( 'This price will be the product price in the Skroutz feed.', 'xml-feed-for-skroutz-for-woocommerce' )
		] );
	}


	/**
	 * Save product skroutz fields
	 *
	 * @param int $post_id WP post id.
	 */
	public function save_product_custom_fields( $post_id ): void {

		if ( empty( $_POST['dicha_skroutz_save_product_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dicha_skroutz_save_product_fields_nonce'] ) ), 'dicha_skroutz_save_product_fields' ) ) {
			return;
		}

		// Save EAN field only if enabled from global settings
		if ( $this->is_ean_field_enabled() ) {

			$dicha_skroutz_feed_ean_barcode = wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_ean_barcode'] ?? '' ) );

			if ( ! empty( $dicha_skroutz_feed_ean_barcode ) ) {
				update_post_meta( $post_id, 'dicha_skroutz_feed_ean_barcode', $dicha_skroutz_feed_ean_barcode );
			}
			else {
				delete_post_meta( $post_id, 'dicha_skroutz_feed_ean_barcode' );
			}
		}


		$dicha_skroutz_feed_custom_availability = wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_custom_availability'] ?? '' ) );

		if ( ! empty( $dicha_skroutz_feed_custom_availability ) ) {
			// an unknown value is not saved
			if ( Dicha_Skroutz_Feed_Availability::is_valid( $dicha_skroutz_feed_custom_availability ) ) {
				update_post_meta( $post_id, 'dicha_skroutz_feed_custom_availability', $dicha_skroutz_feed_custom_availability );
			}
		}
		else {
			delete_post_meta( $post_id, 'dicha_skroutz_feed_custom_availability' );
		}


		$dicha_skroutz_feed_price = wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_price'] ?? '' ) );

		if ( ! empty( $dicha_skroutz_feed_price ) ) {
			update_post_meta( $post_id, 'dicha_skroutz_feed_price', (float) wc_format_decimal( $dicha_skroutz_feed_price ) );
		}
		else {
			delete_post_meta( $post_id, 'dicha_skroutz_feed_price' );
		}

		// null when not posted (the field is not on the screen): the saved value stays
		$outlet = isset( $_POST['dicha_skroutz_feed_is_outlet'] ) && is_string( $_POST['dicha_skroutz_feed_is_outlet'] ) ? (string) wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_is_outlet'] ) ) : null;
		$date   = isset( $_POST['dicha_skroutz_feed_expiry_date'] ) && is_string( $_POST['dicha_skroutz_feed_expiry_date'] ) ? (string) wc_clean( wp_unslash( $_POST['dicha_skroutz_feed_expiry_date'] ) ) : null;

		$this->entry_inputs->save_product( (int) $post_id, $outlet, $date );
	}


	/**
	 * Add skroutz fields in product variations
	 *
	 * @param int     $loop           Position in the loop.
	 * @param array   $variation_data Variation data.
	 * @param WP_Post $variation      Post data.
	 */
	public function print_variation_skroutz_fields( int $loop, array $variation_data, WP_Post $variation ): void {

		echo '<div>';

		woocommerce_wp_select( [
			'id'            => "variable_dicha_skroutz_feed_custom_availability_$loop",
			'name'          => "variable_dicha_skroutz_feed_custom_availability[$loop]",
			'label'         => __( 'Skroutz Availability', 'xml-feed-for-skroutz-for-woocommerce' ),
			'desc_tip'      => true,
			'description'   => __( 'The availability to show in XML feed for Skroutz. If you select the "Default availability" option, the default availability from the plugin\'s settings will be used.', 'xml-feed-for-skroutz-for-woocommerce' ),
			'options'       => Dicha_Skroutz_Feed_Availability::get_options( true, true ),
			'value'         => get_post_meta( $variation->ID, 'dicha_skroutz_feed_custom_availability', true ),
			'wrapper_class' => 'form-row form-row-first',
		] );

		woocommerce_wp_text_input( [
			'id'            => "variable_dicha_skroutz_feed_price_$loop",
			'name'          => "variable_dicha_skroutz_feed_price[$loop]",
			'value'         => wc_format_localized_price( get_post_meta( $variation->ID, 'dicha_skroutz_feed_price', true ) ),
			'data_type'     => 'price',
			'label'         => __( 'Skroutz Price', 'xml-feed-for-skroutz-for-woocommerce' ),
			'desc_tip'      => true,
			'description'   => __( 'This price will be the variation price in the Skroutz feed.', 'xml-feed-for-skroutz-for-woocommerce' ),
			'wrapper_class' => 'form-row form-row-last',
		] );

		if ( $this->is_ean_field_enabled() ) {

			woocommerce_wp_text_input( [
				'id'            => "variable_dicha_skroutz_feed_ean_barcode_$loop",
				'name'          => "variable_dicha_skroutz_feed_ean_barcode[$loop]",
				'label'         => __( 'EAN/Barcode', 'xml-feed-for-skroutz-for-woocommerce' ),
				'desc_tip'      => true,
				'value'         => get_post_meta( $variation->ID, 'dicha_skroutz_feed_ean_barcode', true ),
				'description'   => __( 'The variation\'s official EAN code or Barcode. A unique EAN/Barcode is allocated to each separate retail product.', 'xml-feed-for-skroutz-for-woocommerce' ),
				'wrapper_class' => 'form-row form-row-form-row-full',
			] );
		}

		$this->entry_inputs->render_variation( $loop, $variation->ID );

		echo '</div>';

		wp_nonce_field( 'dicha_skroutz_save_variation_fields', 'dicha_skroutz_save_variation_fields_nonce' );
	}


	/**
	 * Save skroutz fields in variations.
	 *
	 * @param int $variation_id The variation ID.
	 * @param int $i The index of the variation in the loop.
	 */
	public function save_variation_skroutz_fields( int $variation_id, int $i ): void {

		if ( empty( $_POST['dicha_skroutz_save_variation_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dicha_skroutz_save_variation_fields_nonce'] ) ), 'dicha_skroutz_save_variation_fields' ) ) {
			return;
		}

		// Save EAN field only if enabled from global settings
		if ( $this->is_ean_field_enabled() ) {

			$dicha_skroutz_feed_ean_barcode = wc_clean( wp_unslash( $_POST['variable_dicha_skroutz_feed_ean_barcode'][ $i ] ?? '' ) );

			if ( ! empty( $dicha_skroutz_feed_ean_barcode ) ) {
				update_post_meta( $variation_id, 'dicha_skroutz_feed_ean_barcode', $dicha_skroutz_feed_ean_barcode );
			}
			else {
				delete_post_meta( $variation_id, 'dicha_skroutz_feed_ean_barcode' );
			}
		}

		$custom_availability = wc_clean( wp_unslash( $_POST['variable_dicha_skroutz_feed_custom_availability'][ $i ] ?? '' ) );

		if ( ! empty( $custom_availability ) ) {
			// an unknown value is not saved
			if ( Dicha_Skroutz_Feed_Availability::is_valid( $custom_availability ) ) {
				update_post_meta( $variation_id, 'dicha_skroutz_feed_custom_availability', $custom_availability );
			}
		}
		else {
			delete_post_meta( $variation_id, 'dicha_skroutz_feed_custom_availability' );
		}


		$dicha_skroutz_feed_price = wc_clean( wp_unslash( $_POST['variable_dicha_skroutz_feed_price'][ $i ] ?? '' ) );

		if ( ! empty( $dicha_skroutz_feed_price ) ) {
			update_post_meta( $variation_id, 'dicha_skroutz_feed_price', (float) wc_format_decimal( $dicha_skroutz_feed_price ) );
		}
		else {
			delete_post_meta( $variation_id, 'dicha_skroutz_feed_price' );
		}

		$outlet = isset( $_POST['variable_dicha_skroutz_feed_is_outlet'][ $i ] ) && is_string( $_POST['variable_dicha_skroutz_feed_is_outlet'][ $i ] ) ? (string) wc_clean( wp_unslash( $_POST['variable_dicha_skroutz_feed_is_outlet'][ $i ] ) ) : null;

		$this->entry_inputs->save_variation( $variation_id, $outlet );
	}
}
