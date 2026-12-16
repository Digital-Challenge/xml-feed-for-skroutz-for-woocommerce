<?php
/**
 * Tests for Dicha_Skroutz_Feed_Creator::preview_product(): the feed creator's own code, run for one product.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__ ) . '/support/trait-field-stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class CreatorPreviewTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Field_Stubs;

	private const QUERY_TAG = 'dicha_skroutz_feed_product_query_args';
	private const RP_TAG    = 'rp_wcdpd_request_is_product_feed';

	/**
	 * The filters that are added right now: tag => list of [ callback, priority, accepted args ].
	 *
	 * @var array<string, array>
	 */
	private array $filters = [];

	/**
	 * Every tag that was added at any time during the test.
	 *
	 * @var string[]
	 */
	private array $ever_added = [];

	/**
	 * The args of each wc_get_products() call.
	 *
	 * @var array[]
	 */
	private array $query_calls = [];

	/**
	 * Products wc_get_product() knows, by id.
	 *
	 * @var array<int, WC_Product>
	 */
	private array $products = [];

	/**
	 * What wc_get_products() returns, or null to return the ids asked through "include".
	 *
	 * @var array|null
	 */
	private ?array $query_result = null;

	/**
	 * @var \Mockery\MockInterface
	 */
	private $wpdb;

	protected function set_up(): void {
		parent::set_up();
		$this->stub_field_functions();

		$this->filters      = [];
		$this->ever_added   = [];
		$this->query_calls  = [];
		$this->products     = [];
		$this->query_result = null;

		$GLOBALS['wc_product_attributes'] = [];

		// The generation lock is a database row: a preview never takes it.
		$this->wpdb = Mockery::mock();
		$this->wpdb->shouldReceive( 'flush' )->zeroOrMoreTimes();
		$this->wpdb->shouldNotReceive( 'query' );
		$this->wpdb->shouldNotReceive( 'get_var' );
		$this->wpdb->shouldNotReceive( 'prepare' );
		$GLOBALS['wpdb'] = $this->wpdb;

		Functions\stubTranslationFunctions();
		Functions\when( '__return_true' )->justReturn( true );
		Functions\when( 'is_wp_error' )->alias(
			function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
		Functions\when( 'wc_string_to_bool' )->alias(
			function ( $value ) {
				return true === $value || 'yes' === $value || '1' === $value || 1 === $value;
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return ( $this->options + [ 'dicha_skroutz_feed_availability' => '1' ] )[ $name ] ?? $default_value;
			}
		);
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'wc_tax_enabled' )->justReturn( false );
		Functions\when( 'wc_get_weight' )->alias(
			function ( $weight ) {
				return (float) $weight;
			}
		);
		Functions\when( 'wc_get_price_including_tax' )->alias(
			function ( $product, $args = [] ) {
				return (float) ( $args['price'] ?? $product->get_price() );
			}
		);
		Functions\when( 'wc_format_decimal' )->alias(
			function ( $value, $decimals = 2 ) {
				return number_format( (float) $value, (int) $decimals, '.', '' );
			}
		);
		Functions\when( 'wp_get_attachment_url' )->alias(
			function ( $id ) {
				return $id > 0 ? 'https://example.test/image-' . $id . '.jpg' : false;
			}
		);
		Functions\when( 'wp_get_post_terms' )->justReturn( [ 5 ] );
		Functions\when( 'get_term_parents_list' )->justReturn( 'Shoes > ' );

		// A small filter registry: Brain Monkey records hooks but never runs them.
		Functions\when( 'add_filter' )->alias(
			function ( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
				$this->filters[ $tag ][] = [ $callback, $priority, $accepted_args ];
				$this->ever_added[]      = $tag;
				return true;
			}
		);
		Functions\when( 'remove_filter' )->alias(
			function ( $tag, $callback, $priority = 10 ) {
				foreach ( $this->filters[ $tag ] ?? [] as $index => $filter ) {
					if ( $filter[0] === $callback && $filter[1] === $priority ) {
						unset( $this->filters[ $tag ][ $index ] );
						return true;
					}
				}
				return false;
			}
		);
		Functions\when( 'apply_filters' )->alias(
			function ( $tag, $value = null, ...$args ) {
				$registered = $this->filters[ $tag ] ?? [];
				usort(
					$registered,
					function ( $a, $b ) {
						return $a[1] <=> $b[1];
					}
				);
				foreach ( $registered as $filter ) {
					$value = $filter[0]( ...array_slice( array_merge( [ $value ], $args ), 0, $filter[2] ) );
				}
				return $value;
			}
		);

		Functions\when( 'wc_get_products' )->alias(
			function ( $args ) {
				$this->query_calls[] = $args;
				// WooCommerce returns nothing for the include [ 0 ].
					return $this->query_result ?? array_values( array_diff( $args['include'] ?? [], [ 0 ] ) );
			}
		);
		Functions\when( 'wc_get_product' )->alias(
			function ( $id ) {
				return $this->products[ (int) $id ] ?? false;
			}
		);
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'], $GLOBALS['wc_product_attributes'] );
		parent::tear_down();
	}

	/**
	 * Defines the object-cache functions: an external cache or not, and whether it can flush only the runtime cache.
	 * A null for the support leaves wp_cache_supports() undefined (WordPress before 6.1).
	 */
	private function stub_cache( bool $external, ?bool $supports_flush_runtime ): void {

		Functions\when( 'wp_using_ext_object_cache' )->justReturn( $external );

		if ( null !== $supports_flush_runtime ) {
			Functions\when( 'wp_cache_supports' )->alias(
				function ( $feature ) use ( $supports_flush_runtime ) {
					return 'flush_runtime' === $feature && $supports_flush_runtime;
				}
			);
			Functions\when( 'wp_cache_flush_runtime' )->justReturn( true );
		}
	}

	private function simple_product( int $id, array $props = [] ): WC_Product_Simple {

		$product               = new WC_Product_Simple(
			$props + [
				'id'        => $id,
				'name'      => 'Mug ' . $id,
				'permalink' => 'https://example.test/?p=' . $id,
				'image_id'  => 11,
				'price'     => '10',
			]
		);
		$this->products[ $id ] = $product;

		return $product;
	}

	private function creator(): Dicha_Skroutz_Feed_Creator {
		return new Dicha_Skroutz_Feed_Creator( 'skroutz' );
	}

	private function filters_left(): array {
		return array_filter(
			[
				self::QUERY_TAG => $this->filters[ self::QUERY_TAG ] ?? [],
				self::RP_TAG    => $this->filters[ self::RP_TAG ] ?? [],
			]
		);
	}

	/**
	 * Kind: logic. The query is narrowed to the product asked for.
	 */
	public function test_query_args_carry_include_of_the_product_id(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );

		$this->creator()->preview_product( 7 );

		$this->assertNotEmpty( $this->query_calls );
		foreach ( $this->query_calls as $call ) {
			$this->assertSame( [ 7 ], $call['include'] );
		}
	}

	/**
	 * Kind: regression. The preview of one product runs the feed query once, not twice.
	 */
	public function test_preview_product_runs_the_query_once(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );

		$this->creator()->preview_product( 7 );

		$this->assertCount( 1, $this->query_calls );
	}

	/**
	 * Kind: logic. A third-party include that does not hold the id leaves the query empty.
	 */
	public function test_third_party_include_without_the_id_gives_zero(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		add_filter(
			self::QUERY_TAG,
			function ( $args ) {
				$args['include'] = [ 3, 4 ];
				return $args;
			}
		);
		$this->ever_added = [];

		$result = $this->creator()->preview_product( 7 );

		$this->assertSame( [ 0 ], $this->query_calls[0]['include'] );
		$this->assertFalse( $result['in_query'] );
	}

	/**
	 * Kind: logic. A third-party include that holds the id is cut down to that id (ids compared as ints).
	 */
	public function test_third_party_include_with_the_id_keeps_only_the_id(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		add_filter(
			self::QUERY_TAG,
			function ( $args ) {
				$args['include'] = [ '3', '7' ];
				return $args;
			}
		);

		$this->creator()->preview_product( 7 );

		$this->assertSame( [ 7 ], $this->query_calls[0]['include'] );
	}

	/**
	 * Kind: logic. An id the query does not return: no nodes, no errors, and no product is loaded.
	 */
	public function test_id_the_query_does_not_return_gives_in_query_false_and_no_nodes(): void {

		$this->stub_cache( false, true );
		$this->query_result = [];
		Functions\expect( 'wc_get_product' )->never();

		$result = $this->creator()->preview_product( 7 );

		$this->assertFalse( $result['in_query'] );
		$this->assertSame( [], $result['nodes'] );
		$this->assertSame( [], $result['errors'] );
		$this->assertNotContains( self::RP_TAG, $this->ever_added );
	}

	/**
	 * Kind: logic. The id is compared as an int: a string id from the query counts as found.
	 */
	public function test_string_id_from_the_query_counts_as_found(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->query_result = [ '7' ];

		$result = $this->creator()->preview_product( 7 );

		$this->assertTrue( $result['in_query'] );
		$this->assertArrayHasKey( 7, $result['nodes'] );
	}

	/**
	 * Kind: logic. A simple product gives one node keyed by its id, with the keys of get_simple_product_data().
	 */
	public function test_simple_product_gives_one_node_keyed_by_its_id(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7, [ 'gallery' => [ 12 ] ] );

		$result = $this->creator()->preview_product( 7 );

		$this->assertTrue( $result['in_query'] );
		$this->assertSame( [], $result['errors'] );
		$this->assertSame( [ 7 ], array_keys( $result['nodes'] ) );
		$this->assertSame(
			[ 'id', 'name', 'link', 'image', 'additional_imageurl', 'category', 'price_with_vat', 'vat', 'availability', 'manufacturer', 'mpn', 'ean', 'size', 'weight', 'shipping_costs', 'color', 'description', 'quantity' ],
			array_keys( $result['nodes'][7] )
		);
		$this->assertSame( 7, $result['nodes'][7]['id'] );
		$this->assertSame( '10.00', $result['nodes'][7]['price_with_vat'] );
		$this->assertSame( [ 'https://example.test/image-12.jpg' ], $result['nodes'][7]['additional_imageurl'] );
	}

	/**
	 * Kind: logic. With Season set, its value is the last key of a simple node, after the merge; the others stay absent.
	 */
	public function test_simple_node_ends_with_the_optional_field_value(): void {

		$this->stub_cache( false, true );
		$this->taxonomies                                = [ 'pa_yliko' ];
		$this->options['dicha_skroutz_feed_season']      = [ 'source' => 'attribute', 'attribute' => 'yliko' ];
		$this->terms[7]['pa_yliko']                      = [ 'Wood', 'Metal' ];
		$product                                         = $this->simple_product(
			7,
			[ 'attributes' => [ 'pa_yliko' => new WC_Product_Attribute( [ 'name' => 'pa_yliko' ] ) ] ]
		);

		$node = $this->creator()->preview_product( 7 )['nodes'][7];

		$this->assertSame( 'season', array_key_last( $node ) );
		$this->assertSame( 'Wood, Metal', $node['season'] );
		$this->assertArrayNotHasKey( 'author', $node );
		$this->assertSame( 'quantity', array_keys( $node )[ count( $node ) - 2 ] );
	}

	/**
	 * Kind: logic. Every group node of a variable product ends with the optional value of the parent.
	 */
	public function test_variable_group_nodes_end_with_the_parent_value(): void {

		$this->stub_cache( false, true );
		$this->options['dicha_skroutz_feed_author'] = [ 'source' => 'meta', 'meta_key' => 'dc_author' ];
		$this->post_meta[7]['dc_author']            = 'Parent author';
		$this->post_meta[8]['dc_author']            = 'Variation author';
		Functions\when( 'taxonomy_exists' )->justReturn( false );
		Functions\when( 'get_term_by' )->justReturn( false );
		$variations = [];
		foreach ( [ 8 => 'red', 9 => 'blue' ] as $id => $color ) {
			$variations[] = new class( [ 'id' => $id, 'parent_id' => 7, 'price' => '10', 'image_id' => 11, 'variation_attributes' => [ 'color' => $color ] ] ) extends WC_Product_Variation {
				public function get_manage_stock( $context = 'view' ) {
					return 'parent';
				}
			};
		}
		$this->products[7] = new WC_Product_Variable(
			[
				'id'                   => 7,
				'name'                 => 'Shirt',
				'permalink'            => 'https://example.test/?p=7',
				'image_id'             => 11,
				'children'             => [ 8, 9 ],
				'variations'           => $variations,
				'variation_attributes' => [ 'color' => [ 'red', 'blue' ] ],
			]
		);

		$result = $this->creator()->preview_product( 7 );

		$this->assertCount( 2, $result['nodes'] );
		foreach ( $result['nodes'] as $node ) {
			$this->assertSame( 'author', array_key_last( $node ) );
			$this->assertSame( 'Parent author', $node['author'] );
		}
	}

	/**
	 * Kind: logic. Outlet and Expiration Date are the last keys of a simple node, in that order, after the optional fields.
	 */
	public function test_simple_node_ends_with_outlet_and_expiration_date(): void {

		$this->stub_cache( false, true );
		$this->options['dicha_skroutz_feed_season']          = [ 'source' => 'meta', 'meta_key' => 'dc_season' ];
		$this->options['dicha_skroutz_feed_outlet']          = [ 'source' => 'plugin_field' ];
		$this->options['dicha_skroutz_feed_expiration_date'] = [ 'source' => 'plugin_field' ];
		$this->post_meta[7]                                  = [
			'dc_season'                      => 'SS26',
			'dicha_skroutz_feed_is_outlet'   => 'yes',
			'dicha_skroutz_feed_expiry_date' => '2027-05-30',
		];
		$this->simple_product( 7 );

		$node = $this->creator()->preview_product( 7 )['nodes'][7];

		$this->assertSame( [ 'season', 'outlet', 'expiration_date' ], array_slice( array_keys( $node ), -3 ) );
		$this->assertSame( 'Y', $node['outlet'] );
		$this->assertSame( '2027-05-30', $node['expiration_date'] );
	}

	/**
	 * A variable product with one-variation size items: variation id => outlet meta ('' for none), and a parent's outlet.
	 */
	private function size_product( array $outlets, string $parent_outlet = '' ): void {

		Functions\when( 'remove_query_arg' )->returnArg( 2 );
		$this->options['dicha_skroutz_feed_size']   = [ 'size' ];
		$this->options['dicha_skroutz_feed_outlet'] = [ 'source' => 'plugin_field' ];
		if ( '' !== $parent_outlet ) {
			$this->post_meta[7]['dicha_skroutz_feed_is_outlet'] = $parent_outlet;
		}
		$variations = [];
		foreach ( $outlets as $id => $outlet ) {
			if ( '' !== $outlet ) {
				$this->post_meta[ $id ]['dicha_skroutz_feed_is_outlet'] = $outlet;
			}
			$variations[] = new class( [ 'id' => $id, 'parent_id' => 7, 'price' => '10', 'image_id' => 11, 'variation_attributes' => [ 'pa_size' => 'size-' . $id ] ] ) extends WC_Product_Variation {
				public function get_manage_stock( $context = 'view' ) {
					return 'parent';
				}
			};
		}
		$this->products[7] = new WC_Product_Variable(
			[
				'id'                   => 7,
				'name'                 => 'Jacket',
				'permalink'            => 'https://example.test/?p=7',
				'image_id'             => 11,
				'children'             => array_keys( $outlets ),
				'variations'           => $variations,
				'variation_attributes' => [ 'pa_size' => array_map( static fn( $id ) => 'size-' . $id, array_keys( $outlets ) ) ],
			]
		);
	}

	/**
	 * Kind: regression. A variable product has no outlet at the top; a size item gets Y when it resolves to outlet (its own
	 * value, else the parent's), the item that is no gets nothing, and N is never written.
	 */
	public function test_size_item_gets_outlet_y_inside_the_variation_and_none_at_the_top(): void {

		$this->stub_cache( false, true );
		Functions\when( 'taxonomy_exists' )->justReturn( false );
		Functions\when( 'get_term_by' )->justReturn( false );
		$this->size_product( [ 8 => 'no', 9 => '', 10 => 'yes' ], 'yes' );

		$node = $this->creator()->preview_product( 7 )['nodes'][7];

		$this->assertArrayNotHasKey( 'outlet', $node );
		$items = array_column( $node['variations'], null, 'variationid' );
		$this->assertArrayNotHasKey( 'outlet', $items[8] );
		$this->assertSame( 'Y', $items[9]['outlet'] );
		$this->assertSame( 'outlet', array_key_last( $items[9] ) );
		$this->assertSame( 'Y', $items[10]['outlet'] );
		$this->assertNotContains( 'N', array_column( $node['variations'], 'outlet' ) );
	}

	/**
	 * Kind: regression. A parent that is not outlet: only the sizes set to yes get Y, still nothing at the top.
	 */
	public function test_size_item_of_a_parent_that_is_not_outlet_gets_y_only_when_set_to_yes(): void {

		$this->stub_cache( false, true );
		Functions\when( 'taxonomy_exists' )->justReturn( false );
		Functions\when( 'get_term_by' )->justReturn( false );
		$this->size_product( [ 8 => 'yes', 9 => '' ] );

		$node = $this->creator()->preview_product( 7 )['nodes'][7];

		$this->assertArrayNotHasKey( 'outlet', $node );
		$items = array_column( $node['variations'], null, 'variationid' );
		$this->assertSame( 'Y', $items[8]['outlet'] );
		$this->assertArrayNotHasKey( 'outlet', $items[9] );
	}

	/**
	 * Stubs the attribute labels and the chosen specifications.
	 *
	 * @param string[] $slugs The attributes chosen, without pa_.
	 */
	private function choose_specifications( array $slugs ): void {
		$this->options['dicha_skroutz_feed_specifications'] = $slugs;
		$this->taxonomies                                   = [ 'pa_yliko', 'pa_color' ];
		Functions\when( 'wc_get_attribute_taxonomies' )->justReturn(
			[
				(object) [ 'attribute_name' => 'yliko', 'attribute_label' => 'Υλικό' ],
				(object) [ 'attribute_name' => 'color', 'attribute_label' => 'Χρώμα' ],
			]
		);
	}

	/**
	 * Kind: logic. A simple node ends with specifications when an attribute is chosen, and has none when nothing is.
	 */
	public function test_simple_node_ends_with_specifications(): void {

		$this->stub_cache( false, true );
		$this->choose_specifications( [ 'yliko' ] );
		$this->terms[7]['pa_yliko'] = [ $this->make_term( 'xylo', 'Wood' ), $this->make_term( 'metallo', 'Metal' ) ];
		$this->simple_product( 7, [ 'attributes' => [ 'pa_yliko' => new WC_Product_Attribute( [ 'name' => 'pa_yliko' ] ) ] ] );

		$node = $this->creator()->preview_product( 7 )['nodes'][7];

		$this->assertSame( 'specifications', array_key_last( $node ) );
		$this->assertSame( [ 'Υλικό' => 'Wood, Metal' ], $node['specifications'] );

		$this->options['dicha_skroutz_feed_specifications'] = [];
		$this->assertArrayNotHasKey( 'specifications', $this->creator()->preview_product( 7 )['nodes'][7] );
	}

	/**
	 * Kind: logic. Each group node gets the value of its own variation; an attribute set as Color is skipped where the group
	 * has a color and kept where it has none.
	 */
	public function test_group_nodes_get_their_own_specifications_and_skip_the_color_node(): void {

		$this->stub_cache( false, true );
		$this->choose_specifications( [ 'yliko' ] );
		$this->options['dicha_skroutz_feed_color'] = [ 'yliko' ];
		$this->terms[7]['pa_yliko']                = [ $this->make_term( 'xylo', 'Wood' ), $this->make_term( 'metallo', 'Metal' ) ];
		Functions\when( 'get_term_by' )->justReturn( false );
		add_filter(
			'dicha_skroutz_feed_custom_color',
			static function ( $color, $product ) {
				return 8 === $product->get_id() ? 'Wood' : $color;
			},
			10,
			2
		);
		$variations = [];
		foreach ( [ 8 => 'xylo', 9 => 'metallo' ] as $id => $slug ) {
			$variations[] = new class( [ 'id' => $id, 'parent_id' => 7, 'price' => '10', 'image_id' => 11, 'attributes' => [ 'pa_yliko' => $slug ], 'variation_attributes' => [ 'pa_yliko' => $slug ] ] ) extends WC_Product_Variation {
				public function get_manage_stock( $context = 'view' ) {
					return 'parent';
				}
			};
		}
		$this->products[7] = new WC_Product_Variable(
			[
				'id'                   => 7,
				'name'                 => 'Table',
				'permalink'            => 'https://example.test/?p=7',
				'image_id'             => 11,
				'children'             => [ 8, 9 ],
				'variations'           => $variations,
				'attributes'           => [ 'pa_yliko' => new WC_Product_Attribute( [ 'name' => 'pa_yliko', 'variation' => true ] ) ],
				'variation_attributes' => [ 'pa_yliko' => [ 'xylo', 'metallo' ] ],
			]
		);

		$nodes = $this->creator()->preview_product( 7 )['nodes'];

		$this->assertCount( 2, $nodes );
		$values = [];
		foreach ( $nodes as $node ) {
			$values[ $node['color'] ?? '' ] = $node;
		}
		$this->assertArrayNotHasKey( 'specifications', $values['Wood'] );
		$this->assertSame( 'specifications', array_key_last( $values[''] ) );
		$this->assertSame( [ 'Υλικό' => 'Metal' ], $values['']['specifications'] );
	}

	/**
	 * Kind: logic. The default CDATA list holds the optional nodes, after the ones of today.
	 */
	public function test_cdata_list_holds_the_optional_nodes(): void {

		$creator = $this->creator();
		$method  = new ReflectionMethod( $creator, 'decide_nodes_for_cdata' );
		$method->setAccessible( true );
		$method->invoke( $creator );
		$property = new ReflectionProperty( $creator, 'fields_in_cdata' );
		$property->setAccessible( true );

		$this->assertSame(
			[ 'additional_imageurl', 'season', 'size_fit', 'author', 'country_of_origin', 'expiration_date', 'spec' ],
			array_slice( $property->getValue( $creator ), -7 )
		);
	}

	/**
	 * Kind: logic. A price of 0 gives an error item with code 30 and no node.
	 */
	public function test_price_zero_gives_error_item_with_code_30_and_no_node(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7, [ 'price' => '0' ] );

		$result = $this->creator()->preview_product( 7 );

		$this->assertTrue( $result['in_query'] );
		$this->assertSame( [], $result['nodes'] );
		$this->assertSame( [ 7 ], array_keys( $result['errors'] ) );
		$codes = array_map(
			function ( $error ) {
				return $error->get_error_code();
			},
			$result['errors'][7]['errors']
		);
		$this->assertContains( '30', $codes );
	}

	/**
	 * Kind: logic. While the product is built the RightPress filter is on, as in a generation.
	 */
	public function test_rightpress_filter_is_on_during_the_build(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$seen = null;
		Functions\when( 'wc_get_product' )->alias(
			function ( $id ) use ( &$seen ) {
				$seen = apply_filters( self::RP_TAG, false );
				return $this->products[ (int) $id ] ?? false;
			}
		);

		$this->creator()->preview_product( 7 );

		$this->assertTrue( $seen );
	}

	/**
	 * Kind: logic. No filter of the preview stays added after a normal call.
	 */
	public function test_no_filter_stays_added(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );

		$this->creator()->preview_product( 7 );

		$this->assertSame( [], $this->filters_left() );
	}

	/**
	 * Kind: logic. No filter of the preview stays added after the build throws, and the exception goes on.
	 */
	public function test_no_filter_stays_added_after_an_exception(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		Functions\when( 'wc_get_product' )->alias(
			function () {
				throw new RuntimeException( 'build crashed' );
			}
		);

		try {
			$this->creator()->preview_product( 7 );
			$this->fail( 'The exception of the build must not be swallowed.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'build crashed', $e->getMessage() );
		}

		$this->assertSame( [], $this->filters_left() );
	}

	/**
	 * Kind: logic. A preview writes nothing and prints nothing: no lock, no option, no log, no output.
	 */
	public function test_preview_has_no_side_effects(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		Functions\expect( 'update_option' )->never();
		Functions\expect( 'add_option' )->never();
		Functions\expect( 'delete_option' )->never();
		Functions\expect( 'wc_get_logger' )->never();
		$this->expectOutputString( '' );

		$result = $this->creator()->preview_product( 7 );

		$this->assertTrue( $result['in_query'] );
	}

	/**
	 * Kind: logic. A second call on the same instance does not carry the nodes or errors of the first.
	 */
	public function test_second_call_does_not_carry_the_first_nodes(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->simple_product( 8, [ 'price' => '0' ] );
		$creator = $this->creator();

		$first  = $creator->preview_product( 7 );
		$second = $creator->preview_product( 8 );
		$third  = $creator->preview_product( 7 );

		$this->assertSame( [ 7 ], array_keys( $first['nodes'] ) );
		$this->assertSame( [], $second['nodes'] );
		$this->assertSame( [ 8 ], array_keys( $second['errors'] ) );
		$this->assertSame( [ 7 ], array_keys( $third['nodes'] ) );
		$this->assertSame( [], $third['errors'] );
	}

	/**
	 * Kind: logic. A persistent object cache that cannot flush only the runtime cache: the preview is refused before any query.
	 */
	public function test_external_cache_without_flush_runtime_support_is_refused(): void {

		$this->stub_cache( true, false );
		Functions\expect( 'wc_get_products' )->never();
		Functions\expect( 'wc_get_product' )->never();
		Functions\expect( 'wp_cache_flush' )->never();
		Functions\expect( 'wp_cache_flush_runtime' )->never();

		$result = $this->creator()->preview_product( 7 );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_unavailable', $result->get_error_code() );
		$this->assertSame( [], $this->ever_added );
	}

	/**
	 * Kind: logic. WordPress before 6.1 has no wp_cache_supports() at all: the same refusal.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_external_cache_without_wp_cache_supports_is_refused(): void {

		$this->stub_cache( true, null );
		Functions\expect( 'wc_get_products' )->never();
		Functions\expect( 'wp_cache_flush' )->never();
		Functions\expect( 'wp_cache_flush_runtime' )->never();

		$result = $this->creator()->preview_product( 7 );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_unavailable', $result->get_error_code() );
	}

	/**
	 * Kind: logic. An external cache that supports flush_runtime builds as usual and never flushes the whole cache.
	 */
	public function test_external_cache_with_flush_runtime_support_builds_as_usual(): void {

		$this->stub_cache( true, true );
		$this->simple_product( 7 );
		Functions\expect( 'wp_cache_flush' )->never();

		$result = $this->creator()->preview_product( 7 );

		$this->assertTrue( $result['in_query'] );
		$this->assertSame( [ 7 ], array_keys( $result['nodes'] ) );
	}

	/**
	 * Kind: regression. A client filter that widens "include" cannot leave the memory limit unset: the build of many products reads it.
	 */
	public function test_widened_query_builds_with_the_memory_limit_set(): void {

		$this->stub_cache( false, true );
		for ( $id = 1; $id <= 25; $id++ ) {
			$this->simple_product( $id );
		}
		Functions\when( 'wp_cache_flush_runtime' )->justReturn( true );

		$result = $this->creator()->preview_products( range( 1, 25 ) );

		$this->assertSame( range( 1, 25 ), $result['in_query'] );
		$this->assertCount( 25, $result['nodes'] );
	}

	/**
	 * Kind: logic. preview_products() narrows the query to the ids, as ints, unique.
	 */
	public function test_products_query_args_carry_include_of_the_ids(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->simple_product( 9 );

		$this->creator()->preview_products( [ '9', 7, 9, 0, -3 ] );

		$this->assertNotEmpty( $this->query_calls );
		foreach ( $this->query_calls as $call ) {
			$this->assertSame( [ 9, 7 ], $call['include'] );
		}
	}

	/**
	 * Kind: logic. A third-party include keeps the common ids, or gives zero when there are none.
	 */
	public function test_products_third_party_include_keeps_common_ids_or_zero(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$include = [ '3', '7' ];
		add_filter(
			self::QUERY_TAG,
			function ( $args ) use ( &$include ) {
				$args['include'] = $include;
				return $args;
			}
		);

		$this->creator()->preview_products( [ 7, 8 ] );
		$include = [ 3, 4 ];
		$result  = $this->creator()->preview_products( [ 7, 8 ] );

		$this->assertSame( [ 7 ], $this->query_calls[0]['include'] );
		$this->assertSame( [ 0 ], end( $this->query_calls )['include'] );
		$this->assertSame( [], $result['in_query'] );
	}

	/**
	 * Kind: logic. in_query holds only the asked ids the query returns, ints, ascending; ids not found build nothing.
	 */
	public function test_products_in_query_is_ascending_ints_of_asked_ids(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->simple_product( 9 );
		$this->query_result = [ '9', '7' ];

		$result = $this->creator()->preview_products( [ 9, 7, 11 ] );

		$this->assertSame( [ 7, 9 ], $result['in_query'] );
		$this->assertEqualsCanonicalizing( [ 7, 9 ], array_keys( $result['nodes'] ) );
	}

	/**
	 * Kind: logic. No id left, no query and no build; the error of an unavailable preview comes first.
	 */
	public function test_products_without_ids_runs_no_query_and_none_found_builds_nothing(): void {

		$this->stub_cache( false, true );
		Functions\expect( 'wc_get_product' )->never();

		$empty = $this->creator()->preview_products( [ 0, -1, 'x' ] );
		$this->assertSame( [], $this->query_calls );
		$this->assertSame(
			[
				'in_query' => [],
				'nodes'    => [],
				'errors'   => [],
			],
			$empty
		);

		$this->query_result = [];
		$none               = $this->creator()->preview_products( [ 7 ] );
		$this->assertSame( [], $none['in_query'] );
		$this->assertSame( [], $none['nodes'] );
	}

	/**
	 * Kind: logic. A persistent cache that cannot flush only the runtime cache refuses preview_products() before any query.
	 */
	public function test_products_external_cache_without_flush_runtime_is_refused(): void {

		$this->stub_cache( true, false );
		Functions\expect( 'wc_get_products' )->never();

		$result = $this->creator()->preview_products( [ 7 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_unavailable', $result->get_error_code() );
	}

	/**
	 * Kind: logic. preview_products() leaves no filter, also after an exception, and writes nothing.
	 */
	public function test_products_filters_removed_and_no_side_effects(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		Functions\expect( 'update_option' )->never();
		Functions\expect( 'wc_get_logger' )->never();
		$this->expectOutputString( '' );

		$this->creator()->preview_products( [ 7 ] );
		$this->assertSame( [], $this->filters_left() );

		Functions\when( 'wc_get_product' )->alias(
			function () {
				throw new RuntimeException( 'build crashed' );
			}
		);
		try {
			$this->creator()->preview_products( [ 7 ] );
			$this->fail( 'The exception of the build must not be swallowed.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( [], $this->filters_left() );
		}
	}

	/**
	 * Kind: logic. A query that returns a product that was not asked gives the widened error, no build, no filter left.
	 */
	public function test_products_widened_query_gives_error_and_no_build(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->query_result = [ 7, 8 ];
		Functions\expect( 'wc_get_product' )->never();

		$result = $this->creator()->preview_products( [ 7 ] );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_query_widened', $result->get_error_code() );
		$this->assertSame( [], $this->filters_left() );
		$this->assertNotContains( self::RP_TAG, $this->ever_added );
	}

	/**
	 * Kind: logic. The same guard in preview_product(): another id from the query, no build, no filter left.
	 */
	public function test_product_widened_query_gives_error_and_no_build(): void {

		$this->stub_cache( false, true );
		$this->simple_product( 7 );
		$this->query_result = [ 7, 8 ];
		Functions\expect( 'wc_get_product' )->never();

		$result = $this->creator()->preview_product( 7 );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_query_widened', $result->get_error_code() );
		$this->assertSame( [], $this->filters_left() );
		$this->assertNotContains( self::RP_TAG, $this->ever_added );
	}
}
