<?php
/**
 * Tests for the product screen saving of Outlet and Expiration Date: what is stored, who may, and the nonce.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-field-inputs.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';

class EntryFieldInputsTest extends Dicha_Skroutz_Feed_Test_Case {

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

	private Dicha_Skroutz_Feed_Entry_Field_Inputs $inputs;

	protected function set_up(): void {
		parent::set_up();

		$this->meta   = [];
		$this->writes = [];
		$this->inputs = new Dicha_Skroutz_Feed_Entry_Field_Inputs();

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

		$this->assertSame( $expected, Dicha_Skroutz_Feed_Entry_Field_Inputs::outlet_input( $raw, $is_variation ) );
	}

	/**
	 * logic: a posted date is stored only when it is a real YYYY-MM-DD; empty deletes; not posted leaves the meta.
	 */
	public function test_date_input_table(): void {

		$this->assertNull( Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( null ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( '' ) );
		$this->assertSame( '2027-05-30', Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( '2027-05-30' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( '2027-02-30' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( '30/05/2027' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Entry_Field_Inputs::date_input( 'next spring' ) );
	}

	/**
	 * logic: save_product() stores yes and the date and returns one line per change with the stored values before and after.
	 */
	public function test_save_product_returns_the_changed_lines(): void {

		$lines = $this->inputs->save_product( 784, 'yes', '2027-05-30' );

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

		$this->assertSame( [], $this->inputs->save_product( 784, 'yes', '2027-05-30' ) );
		$this->assertSame( [], $this->writes );

		$lines = $this->inputs->save_product( 784, '', '' );

		$this->assertSame( [ 'yes', '2027-05-30' ], array_column( $lines, 'before' ) );
		$this->assertSame( [ '', '' ], array_column( $lines, 'after' ) );
		$this->assertSame( [], $this->meta[784] );

		$this->assertSame( [], $this->inputs->save_product( 784, 'no', 'bogus' ) );
		$this->assertSame( [], $this->meta[784] );
	}

	/**
	 * logic: a variation stores yes or no, `''` is "Same as parent" and deletes, and it never writes a date.
	 */
	public function test_save_variation_stores_no_and_deletes_for_same_as_the_product(): void {

		$lines = $this->inputs->save_variation( 786, 'no' );

		$this->assertSame( [ [ 'product_id' => 786, 'field' => 'outlet', 'before' => '', 'after' => 'no' ] ], $lines );
		$this->assertSame( 'no', $this->meta[786]['dicha_skroutz_feed_is_outlet'] );

		$this->assertSame( [ [ 'product_id' => 786, 'field' => 'outlet', 'before' => 'no', 'after' => '' ] ], $this->inputs->save_variation( 786, '' ) );
		$this->assertSame( [], $this->meta[786] );
		$this->assertSame( [], $this->inputs->save_variation( 786, null ) );
		$this->assertNotContains( 'dicha_skroutz_feed_expiry_date', array_keys( $this->meta[786] ) );
	}

	/**
	 * security: without edit_post on the post nothing is written and nothing is returned.
	 */
	public function test_save_without_edit_post_writes_nothing(): void {

		Functions\when( 'current_user_can' )->justReturn( false );

		$this->assertSame( [], $this->inputs->save_product( 784, 'yes', '2027-05-30' ) );
		$this->assertSame( [], $this->inputs->save_variation( 786, 'no' ) );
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

		$this->assertSame( [], $this->inputs->save_variation( 786, 'yes' ) );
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
}
