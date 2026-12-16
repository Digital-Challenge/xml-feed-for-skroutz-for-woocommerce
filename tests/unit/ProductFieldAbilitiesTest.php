<?php
/**
 * Tests for update-product-fields: permissions, the refusals of the input, the
 * mapping to the meta, the preview and the state.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-agent-access.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-change-log.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-product-field-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-scan-window.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-missing-data-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-generation-stats-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-setting-values.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-setting-values-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-product-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-rules-file.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-rules-abilities.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';

class ProductFieldAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

	const OUTLET = 'dicha_skroutz_feed_is_outlet';
	const DATE   = 'dicha_skroutz_feed_expiry_date';

	/**
	 * The meta the stubs hold: post id => key => value.
	 *
	 * @var array<int, array<string, string>>
	 */
	private array $meta = [];

	/**
	 * The writes the stubs saw.
	 *
	 * @var string[]
	 */
	private array $writes = [];

	/**
	 * The products wc_get_product() knows, by id.
	 *
	 * @var array<int, WC_Product>
	 */
	private array $products = [];

	/**
	 * The ids that are in the trash and those the user may not edit.
	 *
	 * @var int[]
	 */
	private array $trashed = [];
	private array $locked  = [];

	/**
	 * Whether the user has edit_products.
	 */
	private bool $may_edit_products = true;

	/**
	 * The options the stubs return, and what update_option() saw.
	 *
	 * @var array<string, mixed>
	 */
	private array $options = [];

	private Dicha_Skroutz_Feed_Product_Field_Abilities $abilities;

	protected function set_up(): void {
		parent::set_up();

		$this->meta      = [];
		$this->writes    = [];
		$this->trashed   = [];
		$this->locked    = [];
		$this->may_edit_products = true;
		$this->options   = [];
		$this->abilities = new Dicha_Skroutz_Feed_Product_Field_Abilities();
		$this->products  = [
			784 => new WC_Product_Variable( [ 'id' => 784, 'name' => 'Jacket' ] ),
			786 => new WC_Product_Variation( [ 'id' => 786, 'name' => 'Jacket - M', 'parent_id' => 784 ] ),
			370 => new WC_Product_Simple( [ 'id' => 370, 'name' => 'Scarf' ] ),
		];

		Functions\stubs(
			[
				'absint'            => static function ( $value ) {
					return abs( (int) $value );
				},
				'is_wp_error'       => static function ( $value ) {
					return $value instanceof WP_Error;
				},
				'sanitize_text_field' => static function ( $value ) {
					return trim( strip_tags( (string) $value ) );
				},
				'wc_clean'           => static function ( $value ) {
					return is_array( $value ) ? array_map( 'wc_clean', $value ) : trim( strip_tags( (string) $value ) );
				},
				'_prime_post_caches' => null,
				'update_meta_cache'  => null,
			]
		);
		Functions\when( 'wp_get_post_parent_id' )->alias(
			static function ( $id ) {
				return 786 === $id ? 784 : 0;
			}
		);
		Functions\when( 'wc_get_product' )->alias(
			function ( $id ) {
				return $this->products[ $id ] ?? false;
			}
		);
		Functions\when( 'get_post_status' )->alias(
			function ( $id ) {
				return in_array( $id, $this->trashed, true ) ? 'trash' : 'publish';
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function ( $capability, $id = 0 ) {
				if ( 'edit_products' === $capability ) {
					return $this->may_edit_products;
				}
				return ! ( 'edit_post' === $capability && in_array( $id, $this->locked, true ) );
			}
		);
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
		Functions\when( 'get_option' )->alias(
			function ( $option, $default_value = false ) {
				return array_key_exists( $option, $this->options ) ? $this->options[ $option ] : $default_value;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $option, $value ) {
				$this->options[ $option ] = $value;
				return true;
			}
		);
		Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'ID' => 1, 'user_login' => 'admin' ] );
		Functions\when( 'wp_load_alloptions' )->justReturn( [] );
		Functions\when( 'wp_json_file_decode' )->alias(
			static function ( $file ) {
				return json_decode( (string) file_get_contents( $file ), true );
			}
		);
	}

	/**
	 * Sets the source of Outlet and Expiration Date.
	 *
	 * @param string $source The source of both fields.
	 */
	private function source( string $source ): void {
		$this->options['dicha_skroutz_feed_outlet']          = [ 'source' => $source ];
		$this->options['dicha_skroutz_feed_expiration_date'] = [ 'source' => $source ];
	}

	/**
	 * Kind: security. a person without edit_products does not pass the permission of the ability.
	 */
	public function test_can_edit_products_needs_the_capability(): void {
		$this->may_edit_products = false;

		$definitions = $this->abilities->definitions();

		$this->assertFalse( call_user_func( $definitions['update-product-fields']['permission'] ) );
		$this->assertSame( [ 'edit_products' ], $definitions['update-product-fields']['capabilities'] );
	}

	/**
	 * Kind: security. the write is read_changes; the schema stops more than 50 items before any read.
	 */
	public function test_definitions_declare_the_levels_and_the_item_limits(): void {
		$definitions = $this->abilities->definitions();
		$items       = $definitions['update-product-fields']['input_schema']['properties']['items'];

		$this->assertSame( 'read_changes', $definitions['update-product-fields']['level'] );
		$this->assertFalse( $definitions['update-product-fields']['readonly'] );
		$this->assertSame( 1, $items['minItems'] );
		$this->assertSame( 50, $items['maxItems'] );
	}

	/**
	 * Kind: security. at access read the write is refused with nothing written.
	 */
	public function test_at_access_read_the_write_is_refused_and_nothing_is_written(): void {
		$registered = [];
		Functions\when( 'wp_register_ability' )->alias(
			function ( $name, $args ) use ( &$registered ) {
				$registered[ $name ] = $args;
			}
		);

		$this->options['dicha_skroutz_feed_agent_access']       = 'read_changes';
		$this->options['dicha_skroutz_feed_agent_access_until'] = 'permanent';
		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();
		$write = $registered['xml-feed-for-skroutz-for-woocommerce/update-product-fields']['execute_callback'] ?? null;
		$this->assertNotNull( $write );

		$this->options['dicha_skroutz_feed_agent_access'] = 'read';
		$result = $write( [ 'items' => [ [ 'product_id' => 370, 'outlet' => 'yes' ] ] ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dc_agent_access_denied', $result->get_error_code() );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: regression. a variation whose parent the user may not edit is refused and nothing is written.
	 */
	public function test_a_variation_of_a_locked_parent_is_refused(): void {
		$this->locked = [ 784 ];

		$result = $this->abilities->update( [ 'items' => [ [ 'product_id' => 786, 'outlet' => 'no' ] ] ], true );

		$this->assertSame( 'dicha_skroutz_feed_invalid_items', $result->get_error_code() );
		$this->assertSame( [ 786 ], array_column( $result->get_error_data()['items'], 'product_id' ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: security. an item the user may not edit fails the whole call and nothing is written.
	 */
	public function test_an_item_without_edit_post_fails_the_whole_call(): void {
		$this->locked = [ 786 ];

		$result = $this->abilities->update(
			[
				'items' => [
					[ 'product_id' => 370, 'outlet' => 'yes' ],
					[ 'product_id' => 786, 'outlet' => 'no' ],
				],
			],
			true
		);

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_invalid_items', $result->get_error_code() );
		$this->assertSame( 400, $result->get_error_data()['status'] );
		$this->assertSame( [ 786 ], array_column( $result->get_error_data()['items'], 'product_id' ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * @return array<string, array{0: array<int, array<string, mixed>>, 1: int}>
	 */
	public function refused_items(): array {
		return [
			'repeated id'            => [ [ [ 'product_id' => 370, 'outlet' => 'yes' ], [ 'product_id' => 370, 'expiration_date' => 'clear' ] ], 370 ],
			'unknown product'        => [ [ [ 'product_id' => 999, 'outlet' => 'yes' ] ], 999 ],
			'in the trash'           => [ [ [ 'product_id' => 6, 'outlet' => 'yes' ] ], 6 ],
			'not a simple product'   => [ [ [ 'product_id' => 7, 'outlet' => 'yes' ] ], 7 ],
			'changes no field'       => [ [ [ 'product_id' => 370, 'outlet' => '', 'expiration_date' => '' ] ], 370 ],
			'same for a product'     => [ [ [ 'product_id' => 784, 'outlet' => 'same' ] ], 784 ],
			'date on a variation'    => [ [ [ 'product_id' => 786, 'expiration_date' => '2027-05-30' ] ], 786 ],
			'date neither clear nor' => [ [ [ 'product_id' => 370, 'expiration_date' => '31/12/2027' ] ], 370 ],
			'impossible date'        => [ [ [ 'product_id' => 370, 'expiration_date' => '2027-02-31' ] ], 370 ],
		];
	}

	/**
	 * Kind: logic. each refusal of requirement 29 returns invalid_items naming the item and writes nothing, even beside a valid item.
	 *
	 * @dataProvider refused_items
	 */
	public function test_each_refusal_changes_nothing( array $bad, int $bad_id ): void {
		$this->products[6] = new WC_Product_Simple( [ 'id' => 6 ] );
		$this->products[9] = new WC_Product_Simple( [ 'id' => 9 ] );
		$this->trashed     = [ 6 ];
		$this->products[7] = new class( [ 'id' => 7 ] ) extends WC_Product {
			protected $type = 'grouped';
		};

		$result = $this->abilities->update( [ 'items' => array_merge( [ [ 'product_id' => 9, 'outlet' => 'yes' ] ], $bad ) ], true );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_invalid_items', $result->get_error_code() );
		$this->assertContains( $bad_id, array_column( $result->get_error_data()['items'], 'product_id' ) );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: logic. the date refusal on a variation points to the parent product.
	 */
	public function test_date_on_a_variation_names_the_parent(): void {
		$result = $this->abilities->changes( [ 'items' => [ [ 'product_id' => 786, 'expiration_date' => 'clear' ] ] ] );

		$this->assertSame( 'dicha_skroutz_feed_invalid_items', $result->get_error_code() );
		$this->assertSame( 786, $result->get_error_data()['items'][0]['product_id'] );
	}

	/**
	 * Kind: logic. outlet and date map to the meta of a product: yes stores, no deletes, clear deletes, a date stores.
	 */
	public function test_mapping_on_a_product(): void {
		$this->meta[784] = [ self::OUTLET => 'yes', self::DATE => '2027-01-01' ];
		$this->meta[370] = [ self::OUTLET => 'yes' ];

		$result = $this->abilities->update(
			[
				'items' => [
					[ 'product_id' => 784, 'outlet' => 'no', 'expiration_date' => 'clear' ],
					[ 'product_id' => 370, 'outlet' => '', 'expiration_date' => '2027-05-30' ],
				],
			],
			true
		);

		$this->assertSame( 3, $result['result']['count'] );
		$this->assertSame( [ 'delete 784 ' . self::OUTLET, 'delete 784 ' . self::DATE, 'update 370 ' . self::DATE . ' 2027-05-30' ], $this->writes );
		$this->assertSame( 'yes', $this->meta[370][ self::OUTLET ] );
	}

	/**
	 * Kind: logic. on a variation yes stores yes, no stores no, same deletes.
	 */
	public function test_mapping_on_a_variation(): void {
		$this->abilities->update( [ 'items' => [ [ 'product_id' => 786, 'outlet' => 'no' ] ] ], true );
		$this->assertSame( 'no', $this->meta[786][ self::OUTLET ] );

		$this->abilities->update( [ 'items' => [ [ 'product_id' => 786, 'outlet' => 'yes' ] ] ], true );
		$this->assertSame( 'yes', $this->meta[786][ self::OUTLET ] );

		$this->abilities->update( [ 'items' => [ [ 'product_id' => 786, 'outlet' => 'same' ] ] ], true );
		$this->assertArrayNotHasKey( self::OUTLET, $this->meta[786] );
	}

	/**
	 * Kind: logic. the preview lines are the lines the apply changes, the preview writes nothing.
	 */
	public function test_preview_lines_equal_the_applied_lines(): void {
		$this->source( 'plugin_field' );
		$input = [
			'items' => [
				[ 'product_id' => 784, 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ],
				[ 'product_id' => 786, 'outlet' => 'no' ],
			],
		];

		$preview = $this->abilities->update( $input, false );

		$this->assertSame( [], $this->writes );
		$this->assertSame( 3, $preview['preview']['count'] );
		$this->assertSame( 784, $preview['preview']['lines'][2]['parent_id'] );
		$this->assertSame( 'Jacket - M', $preview['preview']['lines'][2]['name'] );
		$this->assertNull( $preview['preview']['lines'][0]['parent_id'] );

		$applied = $this->abilities->update( $input, true );

		$this->assertSame( 3, $applied['result']['count'] );

		$keys     = [
			'outlet'          => self::OUTLET,
			'expiration_date' => self::DATE,
		];
		$expected = [];
		foreach ( $preview['preview']['lines'] as $line ) {
			$key        = $keys[ $line['field'] ];
			$expected[] = '' === $line['after'] ? "delete {$line['product_id']} $key" : "update {$line['product_id']} $key {$line['after']}";
			$this->assertSame( $line['after'], $this->meta[ $line['product_id'] ][ $key ] ?? '' );
		}
		$this->assertSame( $expected, $this->writes );
	}

	/**
	 * Kind: logic. a field whose source is not the field on the product page is stored, flagged and noticed once.
	 */
	public function test_read_by_feed_false_and_one_notice_when_the_source_is_not_plugin_field(): void {
		$this->options['dicha_skroutz_feed_outlet']          = [ 'source' => 'plugin_field' ];
		$this->options['dicha_skroutz_feed_expiration_date'] = [];

		$input = [
			'items' => [
				[ 'product_id' => 784, 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ],
				[ 'product_id' => 370, 'expiration_date' => '2027-06-30' ],
			],
		];

		$lines = $this->abilities->update( $input, false )['preview'];

		$this->assertSame( [ true, false, false ], array_column( $lines['lines'], 'read_by_feed' ) );
		$this->assertCount( 1, $lines['notices'] );
		$this->assertSame( $lines['notices'], $this->abilities->update( $input, true )['result']['notices'] );
	}

	/**
	 * Kind: logic. when every value is the stored one the call is refused with nothing_to_change.
	 */
	public function test_nothing_to_change_when_every_value_is_stored(): void {
		$this->meta[370] = [ self::OUTLET => 'yes' ];

		$result = $this->abilities->update( [ 'items' => [ [ 'product_id' => 370, 'outlet' => 'yes' ] ] ], false );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_nothing_to_change', $result->get_error_code() );
		$this->assertSame( 422, $result->get_error_data()['status'] );
	}

	/**
	 * Kind: logic. the state a preview token is bound to changes when a meta of an item changes.
	 */
	public function test_state_changes_when_a_meta_changes(): void {
		$input  = [ 'items' => [ [ 'product_id' => 370, 'outlet' => 'yes' ] ] ];
		$before = $this->abilities->state( $input );

		$this->meta[370][ self::DATE ] = '2027-01-01';

		$this->assertNotSame( $before, $this->abilities->state( $input ) );
	}
}
