<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The five Skroutz fields of a product and of a variation (EAN/Barcode, Skroutz Price, Skroutz Availability, Skroutz
 * outlet, Expiration date): the inputs of the product screen and the one place that decides and writes their meta. The
 * product screen, Quick/Bulk Edit and the AI ability `update-product-fields` all save through save_product() and
 * save_variation().
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Product_Fields {

	const EAN_META = 'dicha_skroutz_feed_ean_barcode';

	const AVAILABILITY_META = 'dicha_skroutz_feed_custom_availability';

	const PRICE_META = 'dicha_skroutz_feed_price';

	const OUTLET_META = 'dicha_skroutz_feed_is_outlet';

	const DATE_META = 'dicha_skroutz_feed_expiry_date';

	/**
	 * The raw Skroutz price of a product, as the feed reads it: the meta, never below 0.
	 *
	 * Meta text that does not start with a number comes back as it is (PHP 8 `max()`), and the feed
	 * then treats it as a Skroutz price that computes to 0.
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return float|string
	 */
	public static function skroutz_price( WC_Product $product ) {
		return max( 0.0, $product->get_meta( self::PRICE_META ) );
	}

	/**
	 * The meta key of each field.
	 */
	const META_KEYS = [
		'ean'             => self::EAN_META,
		'availability'    => self::AVAILABILITY_META,
		'price'           => self::PRICE_META,
		'outlet'          => self::OUTLET_META,
		'expiration_date' => self::DATE_META,
	];

	/**
	 * The installed version of WooCommerce plugin.
	 *
	 * @var string $woo_version
	 */
	private string $woo_version;

	/**
	 * Whether the source of each field is the field on the product page, read on the first use.
	 *
	 * @var array<string, bool>|null
	 */
	private ?array $plugin_fields = null;


	/**
	 * Initialize the class and set its properties.
	 */
	public function __construct() {

		$this->woo_version = defined( 'WC_VERSION' ) ? WC_VERSION : '6.5.0';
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
					'id'          => self::AVAILABILITY_META,
					'label'       => __( 'Skroutz Availability', 'xml-feed-for-skroutz-for-woocommerce' ),
					'class'       => 'form-row-full',
					'desc_tip'    => true,
					'description' => __( 'The availability to show in XML feed for Skroutz. If you select the "Default availability" option, the default availability from the plugin\'s settings will be used.', 'xml-feed-for-skroutz-for-woocommerce' ),
					'options'     => Dicha_Skroutz_Feed_Availability::get_options( true, true ),
					'value'       => get_post_meta( $post->ID, self::AVAILABILITY_META, true ),
				] );

				$this->render_product_entry_fields( (int) $post->ID );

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
			'id'          => self::EAN_META,
			'class'       => 'form-row-full',
			'label'       => __( 'EAN/Barcode', 'xml-feed-for-skroutz-for-woocommerce' ),
			'value'       => get_post_meta( get_the_ID(), self::EAN_META, true ),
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
			'id'          => self::PRICE_META,
			'value'       => wc_format_localized_price( get_post_meta( get_the_ID(), self::PRICE_META, true ) ),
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

		$this->save_product( (int) $post_id, $this->posted( false, 0 ) );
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
			'value'         => get_post_meta( $variation->ID, self::AVAILABILITY_META, true ),
			'wrapper_class' => 'form-row form-row-first',
		] );

		woocommerce_wp_text_input( [
			'id'            => "variable_dicha_skroutz_feed_price_$loop",
			'name'          => "variable_dicha_skroutz_feed_price[$loop]",
			'value'         => wc_format_localized_price( get_post_meta( $variation->ID, self::PRICE_META, true ) ),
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
				'value'         => get_post_meta( $variation->ID, self::EAN_META, true ),
				'description'   => __( 'The variation\'s official EAN code or Barcode. A unique EAN/Barcode is allocated to each separate retail product.', 'xml-feed-for-skroutz-for-woocommerce' ),
				'wrapper_class' => 'form-row form-row-form-row-full',
			] );
		}

		$this->render_variation_outlet( $loop, $variation->ID );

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

		$this->save_variation( $variation_id, $this->posted( true, $i ) );
	}


	/**
	 * What a posted value of a field becomes: `null` leaves the stored value, `''` deletes the meta, anything else is stored.
	 * The rules of every screen and of the AI ability are these.
	 *
	 * @param string      $field        One of the keys of META_KEYS.
	 * @param string|null $raw          The posted value, `null` when not posted.
	 * @param bool        $is_variation Whether it is a variation's (a variation stores outlet `no`).
	 */
	public static function value_to_store( string $field, ?string $raw, bool $is_variation ): ?string {

		if ( null === $raw || ! isset( self::META_KEYS[ $field ] ) ) {
			return null;
		}

		if ( in_array( $field, [ 'ean', 'availability', 'price' ], true ) && empty( $raw ) ) {
			return '';
		}

		switch ( $field ) {
			case 'ean':
				return $raw;
			case 'availability':
				return Dicha_Skroutz_Feed_Availability::is_valid( $raw ) ? $raw : null;
			case 'price':
				return (string) (float) wc_format_decimal( $raw );
			case 'outlet':
				if ( '' === $raw || 'yes' === $raw ) {
					return $raw;
				}

				return 'no' === $raw && $is_variation ? 'no' : null;
			default:
				return '' === $raw || Dicha_Skroutz_Feed_Field_Formats::is_date( $raw ) ? $raw : null;
		}
	}


	/**
	 * Saves the fields of a product. The caller has checked the nonce or the access level.
	 *
	 * @param int                    $product_id The product.
	 * @param array<string, ?string> $posted     Field => raw value; `null` or absent means not posted, unknown keys are ignored.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}> The lines changed, `[]` when nothing changed or the user may not edit it.
	 */
	public function save_product( int $product_id, array $posted ): array {

		if ( ! current_user_can( 'edit_post', $product_id ) ) {
			return [];
		}

		return $this->save_fields( $product_id, $posted, false );
	}


	/**
	 * Saves the fields of a variation. The caller has checked the nonce or the access level. A variation's date is never written.
	 *
	 * @param int                    $variation_id The variation.
	 * @param array<string, ?string> $posted       Field => raw value; `null` or absent means not posted, unknown keys are ignored.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}> The lines changed, `[]` when nothing changed or the user may not edit it.
	 */
	public function save_variation( int $variation_id, array $posted ): array {

		// WooCommerce registers `product_variation` without `map_meta_cap`: the parent is checked too.
		if ( ! current_user_can( 'edit_post', $variation_id ) || ! current_user_can( 'edit_post', (int) wp_get_post_parent_id( $variation_id ) ) ) {
			return [];
		}

		unset( $posted['expiration_date'] );

		return $this->save_fields( $variation_id, $posted, true );
	}


	/**
	 * Writes every posted field of a post.
	 *
	 * @param int                    $post_id      The product or variation.
	 * @param array<string, ?string> $posted       Field => raw value.
	 * @param bool                   $is_variation Whether the post is a variation.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}>
	 */
	private function save_fields( int $post_id, array $posted, bool $is_variation ): array {

		$changes = [];

		foreach ( self::META_KEYS as $field => $key ) {
			$line = $this->save_meta( $post_id, $field, $key, self::value_to_store( $field, $posted[ $field ] ?? null, $is_variation ) );

			if ( null !== $line ) {
				$changes[] = $line;
			}
		}

		return $changes;
	}


	/**
	 * Writes one meta, the only place that does, and returns its line when the stored value changed.
	 *
	 * @param int         $post_id The product or variation.
	 * @param string      $field   The field name of the line.
	 * @param string      $key     The meta key.
	 * @param string|null $value   What to store, `''` to delete, `null` to leave it.
	 *
	 * @return array{product_id: int, field: string, before: string, after: string}|null
	 */
	private function save_meta( int $post_id, string $field, string $key, ?string $value ): ?array {

		if ( null === $value ) {
			return null;
		}

		$before = (string) get_post_meta( $post_id, $key, true );

		if ( $before === $value ) {
			return null;
		}

		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}

		return [
			'product_id' => $post_id,
			'field'      => $field,
			'before'     => $before,
			'after'      => $value,
		];
	}


	/**
	 * Reads the fields of the request. The caller has checked the nonce. A missing EAN, availability or price counts as `''`
	 * (deletes), a missing outlet or date as not posted (`null`), the EAN as not posted while its setting is off; a value that is
	 * not a string counts as missing.
	 *
	 * @param bool $is_variation Whether the request is the variation save.
	 * @param int  $i            The index of the variation in the request.
	 *
	 * @return array<string, string|null>
	 */
	private function posted( bool $is_variation, int $i ): array {

		$posted = [];

		foreach ( self::META_KEYS as $field => $key ) {
			if ( $is_variation && 'expiration_date' === $field ) {
				continue;
			}

			$value = null;

			// phpcs:disable WordPress.Security.NonceVerification.Missing -- the callers verify the nonce
			if ( $is_variation && isset( $_POST[ 'variable_' . $key ][ $i ] ) ) {
				$value = wc_clean( wp_unslash( $_POST[ 'variable_' . $key ][ $i ] ) );
			} elseif ( ! $is_variation && isset( $_POST[ $key ] ) ) {
				$value = wc_clean( wp_unslash( $_POST[ $key ] ) );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			if ( is_string( $value ) ) {
				$posted[ $field ] = $value;
			} else {
				$posted[ $field ] = in_array( $field, [ 'outlet', 'expiration_date' ], true ) ? null : '';
			}
		}

		if ( ! $this->is_ean_field_enabled() ) {
			$posted['ean'] = null;
		}

		return $posted;
	}


	/**
	 * Prints the Outlet checkbox and the Expiration Date input of the Export Feeds panel.
	 *
	 * @param int $product_id The product.
	 */
	private function render_product_entry_fields( int $product_id ): void {

		$plugin_fields = $this->plugin_fields();

		if ( $plugin_fields['outlet'] ) {
			// A hidden input of the same name first: an unticked box posts '' and deletes the meta.
			printf( '<input type="hidden" name="%s" value="">', esc_attr( self::OUTLET_META ) );

			woocommerce_wp_checkbox( [
				'id'          => self::OUTLET_META,
				'label'       => __( 'Skroutz outlet', 'xml-feed-for-skroutz-for-woocommerce' ),
				'description' => __( 'This product is sold as outlet.', 'xml-feed-for-skroutz-for-woocommerce' ),
				'cbvalue'     => 'yes',
				'value'       => get_post_meta( $product_id, self::OUTLET_META, true ),
			] );
		}

		if ( $plugin_fields['expiration_date'] ) {
			woocommerce_wp_text_input( [
				'id'          => self::DATE_META,
				'label'       => __( 'Expiration date', 'xml-feed-for-skroutz-for-woocommerce' ),
				'type'        => 'date',
				'class'       => 'form-row-full',
				'desc_tip'    => true,
				'description' => __( 'The product\'s expiry date, sent to Skroutz.', 'xml-feed-for-skroutz-for-woocommerce' ),
				'value'       => get_post_meta( $product_id, self::DATE_META, true ),
			] );
		}
	}


	/**
	 * Prints the Outlet choice of a variation (no date: Expiration Date is read from the parent product only).
	 *
	 * @param int $loop         Position in the variations loop.
	 * @param int $variation_id The variation.
	 */
	private function render_variation_outlet( int $loop, int $variation_id ): void {

		if ( ! $this->plugin_fields()['outlet'] ) {
			return;
		}

		woocommerce_wp_select( [
			'id'            => "variable_dicha_skroutz_feed_is_outlet_$loop",
			'name'          => "variable_dicha_skroutz_feed_is_outlet[$loop]",
			'label'         => __( 'Skroutz outlet', 'xml-feed-for-skroutz-for-woocommerce' ),
			'options'       => [
				''    => __( 'Same as parent', 'xml-feed-for-skroutz-for-woocommerce' ),
				'yes' => __( 'Yes', 'xml-feed-for-skroutz-for-woocommerce' ),
				'no'  => __( 'No', 'xml-feed-for-skroutz-for-woocommerce' ),
			],
			'value'         => get_post_meta( $variation_id, self::OUTLET_META, true ),
			'wrapper_class' => 'form-row form-row-full',
		] );
	}


	/**
	 * Whether each field is read from the field on the product page: the two options, read once per request.
	 *
	 * @return array<string, bool>
	 */
	private function plugin_fields(): array {

		if ( null === $this->plugin_fields ) {
			$this->plugin_fields = [];
			foreach ( [ 'outlet', 'expiration_date' ] as $field ) {
				$config                        = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, get_option( Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ]['option'], [] ) );
				$this->plugin_fields[ $field ] = Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD === $config['source'];
			}
		}

		return $this->plugin_fields;
	}
}
