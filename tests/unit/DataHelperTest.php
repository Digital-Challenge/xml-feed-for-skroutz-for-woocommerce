<?php
/**
 * Tests for Dicha_Skroutz_Feed_Data_Helper: price, quantity, weight, shipping and availability getters.
 *
 * The suite pins what the getters return today (spec 018, R22), so a refactor cannot change the feed unnoticed.
 */

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-data-helper.php';

class DataHelperTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Parent meta by post id, for get_post_meta().
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $post_meta = [];

	protected function set_up(): void {
		parent::set_up();

		$this->post_meta = [];

		Functions\stubTranslationFunctions();

		Functions\when( 'is_wp_error' )->alias(
			static function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
		Functions\when( 'wc_string_to_bool' )->alias(
			static function ( $value ) {
				return is_string( $value ) ? in_array( strtolower( $value ), [ 'yes', 'true', '1' ], true ) : (bool) $value;
			}
		);
		// Like WooCommerce: fixed decimals, trailing zeros trimmed.
		Functions\when( 'wc_format_decimal' )->alias(
			static function ( $number, $decimals = false, $trim_zeros = false ) {
				$number = number_format( (float) $number, (int) $decimals, '.', '' );
				return $trim_zeros && false !== strpos( $number, '.' ) ? rtrim( rtrim( $number, '0' ), '.' ) : $number;
			}
		);
		// A shop without tax: the price is the one given, else the product's own.
		Functions\when( 'wc_get_price_including_tax' )->alias(
			static function ( $product, $args = [] ) {
				return (float) ( $args['price'] ?? $product->get_price() );
			}
		);
		// The shop stores kg.
		Functions\when( 'wc_get_weight' )->alias(
			static function ( $weight, $to_unit ) {
				return (float) $weight * ( 'g' === $to_unit ? 1000 : 1 );
			}
		);
		Functions\when( 'get_post_meta' )->alias(
			function ( $post_id, $key ) {
				return $this->post_meta[ $post_id ][ $key ] ?? '';
			}
		);
	}

	/**
	 * A helper with the settings the getters read, overridable per test.
	 */
	private function helper( array $options = [] ): Dicha_Skroutz_Feed_Data_Helper {
		return new Dicha_Skroutz_Feed_Data_Helper(
			$options + [
				'global_markup'      => '',
				'include_backorders' => 'no',
				'flat_rate'          => '',
				'flat_rate_free'     => '',
				'xml_availability'   => '1',
			],
			'skroutz'
		);
	}

	/**
	 * logic: the Skroutz price is the product's price plus the global markup, rounded to 2 decimals.
	 */
	public function test_price_adds_global_markup_and_rounds(): void {

		$product = new WC_Product_Simple( [ 'price' => '10.01' ] );

		$this->assertSame( '11.01', $this->helper( [ 'global_markup' => '10' ] )->skroutz_get_price( $product ) );
	}

	/**
	 * logic: without markup the price is the shop price, trailing zeros trimmed.
	 */
	public function test_price_without_markup_is_the_shop_price(): void {

		$this->assertSame( '10.5', $this->helper()->skroutz_get_price( new WC_Product_Simple( [ 'price' => '10.50' ] ) ) );
	}

	/**
	 * logic: a Skroutz price in the product meta ignores the global markup.
	 */
	public function test_price_meta_ignores_markup(): void {

		$product = new WC_Product_Simple( [ 'price' => '10', 'meta' => [ 'dicha_skroutz_feed_price' => '8' ] ] );

		$this->assertSame( '8', $this->helper( [ 'global_markup' => '50' ] )->skroutz_get_price( $product ) );
	}

	/**
	 * logic: a negative Skroutz price in the meta counts as none, so the shop price and markup apply.
	 */
	public function test_price_negative_meta_falls_back_to_markup_price(): void {

		$product = new WC_Product_Simple( [ 'price' => '10', 'meta' => [ 'dicha_skroutz_feed_price' => '-5' ] ] );

		$this->assertSame( '11', $this->helper( [ 'global_markup' => '10' ] )->skroutz_get_price( $product ) );
	}

	/**
	 * logic: a price of 0 is an error 30.
	 */
	public function test_price_zero_is_error_30(): void {

		$result = $this->helper()->skroutz_get_price( new WC_Product_Simple( [ 'price' => '0' ] ) );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '30', $result->get_error_code() );
	}

	/**
	 * logic: a negative price is an error 30.
	 */
	public function test_price_negative_is_error_30(): void {

		$result = $this->helper()->skroutz_get_price( new WC_Product_Simple( [ 'price' => '-3' ] ) );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '30', $result->get_error_code() );
	}

	/**
	 * logic: the price filter gets the price before rounding, the product, the feed type and the markup, and its result is used.
	 */
	public function test_price_filter_receives_unrounded_price_and_decides(): void {

		$product = new WC_Product_Simple( [ 'price' => '10' ] );

		Filters\expectApplied( 'dicha_skroutz_feed_custom_price' )->once()->with( 11.0, $product, 'skroutz', '10' )->andReturn( 12.345 );

		$this->assertSame( '12.35', $this->helper( [ 'global_markup' => '10' ] )->skroutz_get_price( $product ) );
	}

	/**
	 * logic: a managed stock gives its quantity.
	 */
	public function test_quantity_managed_stock(): void {

		$product = new WC_Product_Simple( [ 'managing_stock' => true, 'stock_quantity' => 7 ] );

		$this->assertSame( 7, $this->helper()->skroutz_get_quantity( $product ) );
	}

	/**
	 * logic: a negative managed stock gives 0.
	 */
	public function test_quantity_negative_stock_is_zero(): void {

		$product = new WC_Product_Simple( [ 'managing_stock' => true, 'stock_quantity' => -4 ] );

		$this->assertSame( 0, $this->helper()->skroutz_get_quantity( $product ) );
	}

	/**
	 * logic: an unmanaged product in stock gives the default 10, one out of stock gives 0.
	 */
	public function test_quantity_unmanaged_uses_default_or_zero(): void {

		$this->assertSame( 10, $this->helper()->skroutz_get_quantity( new WC_Product_Simple() ) );
		$this->assertSame( 0, $this->helper()->skroutz_get_quantity( new WC_Product_Simple( [ 'in_stock' => false ] ) ) );
	}

	/**
	 * logic: the default quantity comes from its filter (with the feed type), and a variation counts like a simple product.
	 */
	public function test_quantity_default_filter(): void {

		Filters\expectApplied( 'dicha_skroutz_feed_default_qty_for_products_instock' )->once()->with( 10, 'skroutz' )->andReturn( '25' );

		$this->assertSame( 25, $this->helper()->skroutz_get_quantity( new WC_Product_Variation() ) );
	}

	/**
	 * logic: a backorder product gives 5 when backorders are included.
	 */
	public function test_quantity_backorder_included_is_five(): void {

		$product = new WC_Product_Simple( [ 'backorder' => true ] );

		$this->assertSame( 5, $this->helper( [ 'include_backorders' => 'yes' ] )->skroutz_get_quantity( $product ) );
	}

	/**
	 * logic: the backorder quantity comes from its filter.
	 */
	public function test_quantity_backorder_filter(): void {

		$product = new WC_Product_Simple( [ 'backorder' => true ] );

		Filters\expectApplied( 'dicha_skroutz_feed_default_qty_for_products_on_backorder' )->once()->with( 5, $product, 'skroutz' )->andReturn( 2 );

		$this->assertSame( 2, $this->helper( [ 'include_backorders' => 'yes' ] )->skroutz_get_quantity( $product ) );
	}

	/**
	 * logic: a backorder product is an error 10-2 when backorders are excluded.
	 */
	public function test_quantity_backorder_excluded_is_error_10_2(): void {

		$result = $this->helper()->skroutz_get_quantity( new WC_Product_Simple( [ 'backorder' => true ] ) );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '10-2', $result->get_error_code() );
	}

	/**
	 * logic: the quantity is capped at 10000000.
	 */
	public function test_quantity_is_capped(): void {

		$product = new WC_Product_Simple( [ 'managing_stock' => true, 'stock_quantity' => 99999999 ] );

		$this->assertSame( 10000000, $this->helper()->skroutz_get_quantity( $product ) );
	}

	/**
	 * logic: a variable product is an error 90-1.
	 */
	public function test_quantity_variable_is_error_90_1(): void {

		$result = $this->helper()->skroutz_get_quantity( new WC_Product_Variable() );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '90-1', $result->get_error_code() );
	}

	/**
	 * logic: the weight is in grams by default, without a unit text.
	 */
	public function test_weight_in_grams(): void {

		$this->assertSame( 1500.0, $this->helper()->skroutz_get_weight( new WC_Product_Simple( [ 'weight' => '1.5' ] ) ) );
	}

	/**
	 * logic: with the kg filter the weight carries " kg".
	 */
	public function test_weight_in_kg_has_unit_text(): void {

		Filters\expectApplied( 'dicha_skroutz_feed_weight_unit_for_export' )->once()->with( 'g', 'skroutz' )->andReturn( ' KG ' );

		$this->assertSame( '1.5 kg', $this->helper()->skroutz_get_weight( new WC_Product_Simple( [ 'weight' => '1.5' ] ) ) );
	}

	/**
	 * logic: an unknown export unit falls back to grams.
	 */
	public function test_weight_unknown_unit_is_grams(): void {

		Filters\expectApplied( 'dicha_skroutz_feed_weight_unit_for_export' )->once()->andReturn( 'lb' );

		$this->assertSame( 1500.0, $this->helper()->skroutz_get_weight( new WC_Product_Simple( [ 'weight' => '1.5' ] ) ) );
	}

	/**
	 * logic: no weight gives an empty string.
	 */
	public function test_weight_zero_is_empty(): void {

		$this->assertSame( '', $this->helper()->skroutz_get_weight( new WC_Product_Simple( [ 'weight' => '' ] ) ) );
	}

	/**
	 * logic: below the free-shipping threshold the flat rate applies.
	 */
	public function test_shipping_below_free_threshold_is_flat_rate(): void {

		$helper = $this->helper( [ 'flat_rate' => '3.50', 'flat_rate_free' => '50' ] );

		$this->assertSame( '3.5', $helper->skroutz_get_shipping( new WC_Product_Simple( [ 'price' => '49.99' ] ) ) );
	}

	/**
	 * logic: at the free-shipping threshold the shipping is 0.
	 */
	public function test_shipping_at_free_threshold_is_zero(): void {

		$helper = $this->helper( [ 'flat_rate' => '3.50', 'flat_rate_free' => '50' ] );

		$this->assertSame( 0, $helper->skroutz_get_shipping( new WC_Product_Simple( [ 'price' => '50' ] ) ) );
	}

	/**
	 * regression: a group's own lowest price decides the free shipping, not the price of the product given (F-UP-018-07).
	 */
	public function test_shipping_uses_the_given_group_price(): void {

		$helper = $this->helper( [ 'flat_rate' => '3.50', 'flat_rate_free' => '50' ] );
		$parent = new WC_Product_Simple( [ 'price' => '20' ] );

		$this->assertSame( 0, $helper->skroutz_get_shipping( $parent, '60' ) );
		$this->assertSame( '3.5', $helper->skroutz_get_shipping( $parent, '40' ) );
	}

	/**
	 * regression: a description is plain text as written: no tags, no added slashes, entities decoded once (F-UP-018-05, -06).
	 */
	public function test_description_is_plain_text_as_written(): void {

		Functions\when( 'wp_strip_all_tags' )->alias( static fn( $text ) => trim( strip_tags( $text ) ) );

		$product = new WC_Product_Simple( [ 'description' => '<p>It\'s &amp; "ok" &gt; 1</p>' ] );

		$this->assertSame( 'It\'s & "ok" > 1', $this->helper( [ 'description' => 'long' ] )->skroutz_get_description( $product ) );
	}

	/**
	 * regression: shortcode tags leave the description, the text they wrap stays, nothing is rendered (R36).
	 */
	public function test_description_drops_shortcode_tags_and_keeps_wrapped_text(): void {

		Functions\when( 'wp_strip_all_tags' )->alias( static fn( $text ) => trim( strip_tags( $text ) ) );

		$GLOBALS['shortcode_tags'] = [ 'gallery' => 'x' ];

		$product = new WC_Product_Simple( [ 'description' => '[vc_row][vc_column_text]Hello[/vc_column_text][/vc_row] [gallery ids="1,2"]a [1] [[gallery]]' ] );

		try {
			$this->assertSame( 'Hello a [1] [[gallery]]', $this->helper( [ 'description' => 'long' ] )->skroutz_get_description( $product ) );
		} finally {
			unset( $GLOBALS['shortcode_tags'] );
		}
	}

	/**
	 * regression: a shortcode tag with a very long unquoted attribute is removed, the regex does not hit the PCRE JIT stack limit (F-UP-018-13).
	 */
	public function test_description_drops_shortcode_tag_with_very_long_attribute(): void {

		Functions\when( 'wp_strip_all_tags' )->alias( static fn( $text ) => trim( strip_tags( $text ) ) );

		$GLOBALS['shortcode_tags'] = [ 'gallery' => 'x' ];

		$product = new WC_Product_Simple( [ 'description' => 'before [gallery ids=' . str_repeat( 'a', 20000 ) . '] after' ] );

		try {
			$this->assertSame( 'before  after', $this->helper( [ 'description' => 'long' ] )->skroutz_get_description( $product ) );
		} finally {
			unset( $GLOBALS['shortcode_tags'] );
		}
	}

	/**
	 * logic: without a free threshold every product pays the flat rate.
	 */
	public function test_shipping_without_free_threshold(): void {

		$helper = $this->helper( [ 'flat_rate' => '4', 'flat_rate_free' => '' ] );

		$this->assertSame( '4', $helper->skroutz_get_shipping( new WC_Product_Simple( [ 'price' => '500' ] ) ) );
	}

	/**
	 * logic: a flat rate of 0 is a rate (shipping 0), an empty one gives an empty value.
	 */
	public function test_shipping_zero_and_empty_flat_rate(): void {

		$this->assertSame( '0', $this->helper( [ 'flat_rate' => '0' ] )->skroutz_get_shipping( new WC_Product_Simple() ) );
		$this->assertSame( '', $this->helper()->skroutz_get_shipping( new WC_Product_Simple() ) );
	}

	/**
	 * logic: the product's own availability is used first.
	 */
	public function test_availability_own_meta(): void {

		$product = new WC_Product_Variation( [ 'parent_id' => 5, 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '2' ] ] );

		$this->post_meta[5]['dicha_skroutz_feed_custom_availability'] = '3';

		$this->assertSame( 'Διαθέσιμο από 1 έως 3 ημέρες', $this->helper()->skroutz_get_availability( $product ) );
	}

	/**
	 * logic: without its own value a variation takes its parent's.
	 */
	public function test_availability_parent_meta(): void {

		$this->post_meta[5]['dicha_skroutz_feed_custom_availability'] = '3';

		$this->assertSame( 'Διαθέσιμο από 4 έως 10 ημέρες', $this->helper()->skroutz_get_availability( new WC_Product_Variation( [ 'parent_id' => 5 ] ) ) );
	}

	/**
	 * logic: with no value on the product or the parent the setting applies.
	 */
	public function test_availability_setting_default(): void {

		$helper = $this->helper( [ 'xml_availability' => '2.5' ] );

		$this->assertSame( 'Διαθέσιμο από 4 έως 6 ημέρες', $helper->skroutz_get_availability( new WC_Product_Simple() ) );
	}

	/**
	 * logic: the value 5 hides the product with error 60.
	 */
	public function test_availability_five_is_error_60(): void {

		$result = $this->helper()->skroutz_get_availability( new WC_Product_Simple( [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '5' ] ] ) );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '60', $result->get_error_code() );
	}

	/**
	 * logic: an unknown value is an error 20.
	 */
	public function test_availability_unknown_is_error_20(): void {

		$result = $this->helper()->skroutz_get_availability( new WC_Product_Simple( [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '9' ] ] ) );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( '20', $result->get_error_code() );
	}

	/**
	 * A simple product whose get_attribute() answers from a map.
	 *
	 * @param array<string, string> $attribute_values Attribute => value.
	 */
	private function product_with_attributes( array $attribute_values, string $name = 'Chair' ): WC_Product_Simple {
		return new class( [ 'id' => 5, 'name' => $name ], $attribute_values ) extends WC_Product_Simple {

			private array $attribute_values;

			public function __construct( array $props, array $attribute_values ) {
				parent::__construct( $props );
				$this->attribute_values = $attribute_values;
			}

			public function get_attribute( $attribute ) {
				return $this->attribute_values[ $attribute ] ?? '';
			}
		};
	}

	/**
	 * Stub get_the_terms() with brand term names by taxonomy.
	 *
	 * @param array<string, string[]> $names Taxonomy => term names.
	 */
	private function brand_terms( array $names ): void {
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( 'wp_list_pluck' )->alias( static fn( $list, $field ) => array_map( static fn( $item ) => $item->$field, $list ) );
		Functions\when( 'get_the_terms' )->alias(
			static function ( $post_id, $taxonomy ) use ( $names ) {
				return isset( $names[ $taxonomy ] ) ? array_map( static fn( $name ) => (object) [ 'name' => $name ], $names[ $taxonomy ] ) : false;
			}
		);
	}

	/**
	 * logic: brands follow the name in the order WooCommerce, YITH, Perfect Brands, whatever the setting says,
	 * and a brand already in the name is not added again.
	 */
	public function test_name_appends_brands_in_the_feed_order(): void {
		$this->brand_terms( [ 'product_brand' => [ 'Acme' ], 'pwb-brand' => [ 'Zeta' ] ] );
		$helper = $this->helper( [ 'title_attributes' => [ 'pa_pwb-brand', 'pa_woo__product_brand' ] ] );

		$this->assertSame( 'Chair Acme Zeta', $helper->skroutz_get_name( $this->product_with_attributes( [] ) ) );
		$this->assertSame( 'Acme Chair Zeta', $helper->skroutz_get_name( $this->product_with_attributes( [], 'Acme Chair' ) ) );
	}

	/**
	 * logic: the manufacturer is the first non-empty value of the setting: brand terms joined, else the attribute, else OEM.
	 */
	public function test_manufacturer_takes_the_first_non_empty_value(): void {
		$options = [ 'manufacturer' => [ 'pa_pwb-brand', 'pa_woo__product_brand', 'pa_brand' ] ];

		$this->brand_terms( [ 'product_brand' => [ 'A', 'B' ] ] );
		$this->assertSame( 'A, B', $this->helper( $options )->skroutz_get_manufacturer( $this->product_with_attributes( [ 'pa_brand' => 'Alessi' ] ) ) );

		$this->brand_terms( [] );
		$this->assertSame( 'Alessi', $this->helper( $options )->skroutz_get_manufacturer( $this->product_with_attributes( [ 'pa_brand' => 'Alessi' ] ) ) );
		$this->assertSame( 'OEM', $this->helper( $options )->skroutz_get_manufacturer( $this->product_with_attributes( [] ) ) );
	}
}
