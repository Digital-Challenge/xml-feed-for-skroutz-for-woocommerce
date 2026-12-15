<?php
/**
 * Tests for the saving of the five Skroutz fields: what is stored, who may, and the nonce.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';

class ProductFieldsTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * The meta the stubs hold: post id => key => value.
	 *
	 * @var array<int, array<string, string>>
	 */
	private array $meta = [];

	/**
	 * The writes the stubs saw, as "update id key value" and "delete id key".
	 *
	 * @var string[]
	 */
	private array $writes = [];

	private Dicha_Skroutz_Feed_Product_Fields $inputs;

	protected function set_up(): void {
		parent::set_up();

		$this->meta   = [];
		$this->writes = [];
		$this->inputs = new Dicha_Skroutz_Feed_Product_Fields();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_get_post_parent_id' )->justReturn( 784 );
		Functions\when( 'get_post_meta' )->alias(
			function ( $id, $key ) {
				return $this->meta[ $id ][ $key ] ?? '';
			}
		);
		Functions\when( 'update_post_meta' )->alias(
			function ( $id, $key, $value ) {
				$this->meta[ $id ][ $key ] = $value;
				$this->writes[]            = "update $id $key $value";
			}
		);
		Functions\when( 'delete_post_meta' )->alias(
			function ( $id, $key ) {
				unset( $this->meta[ $id ][ $key ] );
				$this->writes[] = "delete $id $key";
			}
		);
	}

	protected function tear_down(): void {
		$_POST = [];
		parent::tear_down();
	}

	/**
	 * @return array<string, array{0: ?string, 1: bool, 2: ?string}>
	 */
	public function outlet_inputs(): array {
		return [
			'not posted, product'      => [ null, false, null ],
			'not posted, variation'    => [ null, true, null ],
			'empty deletes, product'   => [ '', false, '' ],
			'empty deletes, variation' => [ '', true, '' ],
			'yes, product'             => [ 'yes', false, 'yes' ],
			'yes, variation'           => [ 'yes', true, 'yes' ],
			'no changes a product not' => [ 'no', false, null ],
			'no is stored on a variation' => [ 'no', true, 'no' ],
			'other value, product'     => [ 'maybe', false, null ],
			'other value, variation'   => [ 'Y', true, null ],
		];
	}

	/**
	 * logic: a product's outlet is `yes` or no meta (never `no`); a variation also stores `no`; anything else changes nothing.
	 *
	 * @dataProvider outlet_inputs
	 */
	public function test_outlet_input_table( ?string $raw, bool $is_variation, ?string $expected ): void {

		$this->assertSame( $expected, Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'outlet', $raw, $is_variation ) );
	}

	/**
	 * logic: a posted date is stored only when it is a real YYYY-MM-DD; empty deletes; not posted leaves the meta.
	 */
	public function test_date_input_table(): void {

		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', null, false ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', '', false ) );
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', '2027-05-30', false ) );
		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', '2027-02-30', false ) );
		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', '30/05/2027', false ) );
		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'expiration_date', 'next spring', false ) );
	}

	/**
	 * logic: save_product() stores yes and the date and returns one line per change with the stored values before and after.
	 */
	public function test_save_product_returns_the_changed_lines(): void {

		$lines = $this->inputs->save_product( 784, [ 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ] );

		$this->assertSame(
			[
				[ 'product_id' => 784, 'field' => 'outlet', 'before' => '', 'after' => 'yes' ],
				[ 'product_id' => 784, 'field' => 'expiration_date', 'before' => '', 'after' => '2027-05-30' ],
			],
			$lines
		);
		$this->assertSame( 'yes', $this->meta[784]['dicha_skroutz_feed_is_outlet'] );
		$this->assertSame( '2027-05-30', $this->meta[784]['dicha_skroutz_feed_expiry_date'] );
	}

	/**
	 * logic: an unticked box (`''`) deletes the product's meta, never stores `no`; the same value again writes nothing.
	 */
	public function test_save_product_deletes_on_empty_and_skips_unchanged_values(): void {

		$this->meta[784] = [ 'dicha_skroutz_feed_is_outlet' => 'yes', 'dicha_skroutz_feed_expiry_date' => '2027-05-30' ];

		$this->assertSame( [], $this->inputs->save_product( 784, [ 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ] ) );
		$this->assertSame( [], $this->writes );

		$lines = $this->inputs->save_product( 784, [ 'outlet' => '', 'expiration_date' => '' ] );

		$this->assertSame( [ 'yes', '2027-05-30' ], array_column( $lines, 'before' ) );
		$this->assertSame( [ '', '' ], array_column( $lines, 'after' ) );
		$this->assertSame( [], $this->meta[784] );

		$this->assertSame( [], $this->inputs->save_product( 784, [ 'outlet' => 'no', 'expiration_date' => 'bogus' ] ) );
		$this->assertSame( [], $this->meta[784] );
	}

	/**
	 * logic: a variation stores yes or no, `''` is "Same as parent" and deletes, and it never writes a date.
	 */
	public function test_save_variation_stores_no_and_deletes_for_same_as_the_product(): void {

		$lines = $this->inputs->save_variation( 786, [ 'outlet' => 'no' ] );

		$this->assertSame( [ [ 'product_id' => 786, 'field' => 'outlet', 'before' => '', 'after' => 'no' ] ], $lines );
		$this->assertSame( 'no', $this->meta[786]['dicha_skroutz_feed_is_outlet'] );

		$this->assertSame( [ [ 'product_id' => 786, 'field' => 'outlet', 'before' => 'no', 'after' => '' ] ], $this->inputs->save_variation( 786, [ 'outlet' => '' ] ) );
		$this->assertSame( [], $this->meta[786] );
		$this->assertSame( [], $this->inputs->save_variation( 786, [ 'outlet' => null ] ) );
		$this->assertNotContains( 'dicha_skroutz_feed_expiry_date', array_keys( $this->meta[786] ) );
	}

	/**
	 * security: without edit_post on the post nothing is written and nothing is returned.
	 */
	public function test_save_without_edit_post_writes_nothing(): void {

		Functions\when( 'current_user_can' )->justReturn( false );

		$this->assertSame( [], $this->inputs->save_product( 784, [ 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ] ) );
		$this->assertSame( [], $this->inputs->save_variation( 786, [ 'outlet' => 'no' ] ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * regression: a variation whose parent the user may not edit is refused (WooCommerce registers product_variation without map_meta_cap).
	 */
	public function test_variation_of_a_parent_the_user_cannot_edit_is_not_written(): void {

		Functions\when( 'current_user_can' )->alias(
			static function ( $capability, $id = 0 ) {
				return 784 !== $id;
			}
		);

		$this->assertSame( [], $this->inputs->save_variation( 786, [ 'outlet' => 'yes' ] ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * security: the product and the variation save of the screen refuse a request without a valid nonce, whatever was posted.
	 */
	public function test_screen_save_without_the_nonce_never_saves(): void {

		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( false );

		$_POST = [
			'dicha_skroutz_save_product_fields_nonce'   => 'bad',
			'dicha_skroutz_feed_is_outlet'              => 'yes',
			'dicha_skroutz_feed_expiry_date'            => '2027-05-30',
			'dicha_skroutz_save_variation_fields_nonce' => 'bad',
			'variable_dicha_skroutz_feed_is_outlet'     => [ 0 => 'no' ],
		];

		$fields = new Dicha_Skroutz_Feed_Product_Fields();
		$fields->save_product_custom_fields( 784 );
		$fields->save_variation_skroutz_fields( 786, 0 );

		unset( $_POST['dicha_skroutz_save_product_fields_nonce'], $_POST['dicha_skroutz_save_variation_fields_nonce'] );
		$fields->save_product_custom_fields( 784 );
		$fields->save_variation_skroutz_fields( 786, 0 );

		$this->assertSame( [], $this->writes );
	}

	/**
	 * security: without edit_post on the post none of the five fields is written, on the product or on the variation.
	 */
	public function test_save_without_edit_post_writes_none_of_the_five_fields(): void {

		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wc_format_decimal' )->returnArg();

		$all = [ 'ean' => '5201234567890', 'availability' => '1', 'price' => '9.9', 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ];

		$this->assertSame( [], $this->inputs->save_product( 784, $all ) );
		$this->assertSame( [], $this->inputs->save_variation( 786, $all ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * regression: the rules of the three simple fields as before the merge: `''` and `0` delete, an unknown availability
	 * changes nothing, the price is stored as a float's text.
	 */
	public function test_value_to_store_keeps_the_rules_of_ean_availability_and_price(): void {

		Functions\stubTranslationFunctions();
		Functions\when( 'wc_format_decimal' )->returnArg();

		foreach ( [ 'ean', 'availability', 'price' ] as $field ) {
			$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( $field, null, false ) );
			$this->assertSame( '', Dicha_Skroutz_Feed_Product_Fields::value_to_store( $field, '', false ) );
			$this->assertSame( '', Dicha_Skroutz_Feed_Product_Fields::value_to_store( $field, '0', true ) );
		}

		$this->assertSame( '5201234567890', Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'ean', '5201234567890', false ) );
		$this->assertSame( '2', Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'availability', '2', false ) );
		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'availability', 'bogus', false ) );
		$this->assertSame( '12.5', Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'price', '12.50', false ) );
		$this->assertNull( Dicha_Skroutz_Feed_Product_Fields::value_to_store( 'nope', 'x', false ) );
	}

	/**
	 * regression: a variation never writes the expiration date, whatever is posted.
	 */
	public function test_save_variation_ignores_the_expiration_date(): void {

		$this->assertSame( [], $this->inputs->save_variation( 786, [ 'expiration_date' => '2027-05-30' ] ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * regression: a value that is not a string (a forged request) deletes EAN, availability and price as a missing one
	 * does, and leaves outlet and date.
	 */
	public function test_non_string_posted_values_count_as_missing(): void {

		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( true );
		Functions\when( 'wc_clean' )->returnArg();
		Functions\when( 'wc_string_to_bool' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( 'yes' );

		$this->meta[784] = [
			'dicha_skroutz_feed_ean_barcode'         => '5201234567890',
			'dicha_skroutz_feed_custom_availability' => '1',
			'dicha_skroutz_feed_price'               => '9.9',
			'dicha_skroutz_feed_is_outlet'           => 'yes',
			'dicha_skroutz_feed_expiry_date'         => '2027-05-30',
		];
		$_POST           = [
			'dicha_skroutz_save_product_fields_nonce' => 'ok',
			'dicha_skroutz_feed_ean_barcode'          => [ 'x' ],
			'dicha_skroutz_feed_custom_availability'  => [ '1' ],
			'dicha_skroutz_feed_price'                => [ '1' ],
			'dicha_skroutz_feed_is_outlet'            => [ '' ],
			'dicha_skroutz_feed_expiry_date'          => [ '' ],
		];

		( new Dicha_Skroutz_Feed_Product_Fields() )->save_product_custom_fields( 784 );

		$this->assertSame(
			[ 'dicha_skroutz_feed_is_outlet' => 'yes', 'dicha_skroutz_feed_expiry_date' => '2027-05-30' ],
			$this->meta[784]
		);
	}
}
