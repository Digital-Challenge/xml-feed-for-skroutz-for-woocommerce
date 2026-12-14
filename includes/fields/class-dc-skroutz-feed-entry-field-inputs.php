<?php
/**
 * The product screen inputs of Outlet and Expiration Date, and the one place that writes their meta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the Outlet and Expiration Date inputs of the Export Feeds panel and of each variation (only for a field whose
 * source is the field on the product page), and saves their values: the product screen and the AI abilities use the same code.
 */
class Dicha_Skroutz_Feed_Entry_Field_Inputs {

	const OUTLET_META = 'dicha_skroutz_feed_is_outlet';

	const DATE_META = 'dicha_skroutz_feed_expiry_date';

	/**
	 * Whether the source of each field is the field on the product page, read on the first render.
	 *
	 * @var array<string, bool>|null
	 */
	private ?array $plugin_fields = null;

	/**
	 * Prints the Outlet checkbox and the Expiration Date input of the Export Feeds panel.
	 *
	 * @param int $product_id The product.
	 */
	public function render_product( int $product_id ): void {

		$plugin_fields = $this->plugin_fields();

		if ( $plugin_fields['outlet'] ) {
			// A hidden input of the same name first: an unticked box posts '' and deletes the meta.
			printf( '<input type="hidden" name="%s" value="">', esc_attr( self::OUTLET_META ) );

			woocommerce_wp_checkbox( [
				'id'            => self::OUTLET_META,
				'label'         => __( 'Skroutz outlet', 'xml-feed-for-skroutz-for-woocommerce' ),
				'description'   => __( 'This product is sold as outlet.', 'xml-feed-for-skroutz-for-woocommerce' ),
				'cbvalue'       => 'yes',
				'value'         => get_post_meta( $product_id, self::OUTLET_META, true ),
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
	public function render_variation( int $loop, int $variation_id ): void {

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
	 * Saves the outlet and the date of a product. The caller has checked the nonce.
	 *
	 * @param int         $product_id The product.
	 * @param string|null $outlet     The posted outlet, `null` when absent.
	 * @param string|null $date       The posted date, `null` when absent.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}> The lines changed, `[]` when nothing changed or the user may not edit it.
	 */
	public function save_product( int $product_id, ?string $outlet, ?string $date ): array {

		if ( ! current_user_can( 'edit_post', $product_id ) ) {
			return [];
		}

		$changes = [];

		$this->save_meta( $changes, $product_id, 'outlet', self::OUTLET_META, self::outlet_input( $outlet, false ) );
		$this->save_meta( $changes, $product_id, 'expiration_date', self::DATE_META, self::date_input( $date ) );

		return $changes;
	}

	/**
	 * Saves the outlet of a variation. The caller has checked the nonce. A variation's date is never written.
	 *
	 * @param int         $variation_id The variation.
	 * @param string|null $outlet       The posted outlet, `null` when absent.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}> The lines changed, `[]` when nothing changed or the user may not edit it.
	 */
	public function save_variation( int $variation_id, ?string $outlet ): array {

		// WooCommerce registers `product_variation` without `map_meta_cap`: the parent is checked too.
		if ( ! current_user_can( 'edit_post', $variation_id ) || ! current_user_can( 'edit_post', (int) wp_get_post_parent_id( $variation_id ) ) ) {
			return [];
		}

		$changes = [];

		$this->save_meta( $changes, $variation_id, 'outlet', self::OUTLET_META, self::outlet_input( $outlet, true ) );

		return $changes;
	}

	/**
	 * What to store for a posted outlet: `''` deletes the meta, `yes` or `no` is stored, `null` changes nothing. A product
	 * never stores `no` (its meta is `yes` or absent).
	 *
	 * @param string|null $raw          The posted value.
	 * @param bool        $is_variation Whether it is a variation's.
	 */
	public static function outlet_input( ?string $raw, bool $is_variation ): ?string {

		if ( null === $raw ) {
			return null;
		}

		if ( '' === $raw || 'yes' === $raw ) {
			return $raw;
		}

		return 'no' === $raw && $is_variation ? 'no' : null;
	}

	/**
	 * What to store for a posted date: `''` deletes the meta, a valid `YYYY-MM-DD` is stored, anything else changes nothing.
	 *
	 * @param string|null $raw The posted value.
	 */
	public static function date_input( ?string $raw ): ?string {

		if ( null === $raw ) {
			return null;
		}

		return '' === $raw || Dicha_Skroutz_Feed_Field_Formats::is_date( $raw ) ? $raw : null;
	}

	/**
	 * Writes one meta and adds its line to `$changes` when the stored value changed.
	 *
	 * @param array<int, array{product_id: int, field: string, before: string, after: string}> $changes The lines so far.
	 * @param int         $post_id The product or variation.
	 * @param string      $field   The field name in the lines.
	 * @param string      $key     The meta key.
	 * @param string|null $value   What to store, `''` to delete, `null` to leave it.
	 */
	private function save_meta( array &$changes, int $post_id, string $field, string $key, ?string $value ): void {

		if ( null === $value ) {
			return;
		}

		$before = (string) get_post_meta( $post_id, $key, true );

		if ( $before === $value ) {
			return;
		}

		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}

		$changes[] = [
			'product_id' => $post_id,
			'field'      => $field,
			'before'     => $before,
			'after'      => $value,
		];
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
				$config                       = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, get_option( Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ]['option'], [] ) );
				$this->plugin_fields[ $field ] = Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD === $config['source'];
			}
		}

		return $this->plugin_fields;
	}
}
