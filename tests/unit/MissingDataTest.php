<?php
/**
 * Tests for Dicha_Skroutz_Feed_Missing_Data: the scan, with the window and the creator faked.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-node-warnings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-scan-window.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-missing-data.php';

if ( ! class_exists( 'WC_Product_Factory' ) ) {
	class WC_Product_Factory {
		public static function get_product_type( $id ) {
			return 'simple';
		}
	}
}

class MissingDataTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * @var \Mockery\MockInterface
	 */
	private $window;

	/**
	 * @var \Mockery\MockInterface
	 */
	private $creator;

	/**
	 * Post id => [ status, price meta ] of the variations.
	 *
	 * @var array
	 */
	private array $variations = [];

	protected function set_up(): void {
		parent::set_up();

		$this->variations = [];
		$this->window     = Mockery::mock( Dicha_Skroutz_Feed_Scan_Window::class );
		$this->creator    = Mockery::mock( Dicha_Skroutz_Feed_Creator::class );

		Functions\stubTranslationFunctions();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'is_wp_error' )->alias( fn( $value ) => $value instanceof WP_Error );
		Functions\when( 'wp_using_ext_object_cache' )->justReturn( false );
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'admin_url' )->alias( fn( $path ) => 'http://x.test/wp-admin/' . $path );
		Functions\when( 'get_post_field' )->alias(
			function ( $field, $id ) {
				return 'post_title' === $field ? 'Product ' . $id : ( $this->variations[ $id ][0] ?? 'publish' );
			}
		);
		Functions\when( 'get_post_meta' )->alias( fn( $id ) => $this->variations[ $id ][1] ?? '10' );
	}

	private function scanner(): Dicha_Skroutz_Feed_Missing_Data {
		return new Dicha_Skroutz_Feed_Missing_Data( $this->window, $this->creator );
	}

	/**
	 * Fakes a window of products [ id => children ids ], with the creator answering $preview.
	 */
	private function window_of( array $products, $preview ): void {
		$ids      = array_keys( $products );
		$children = [];
		$counts   = [];
		foreach ( $products as $id => $kids ) {
			foreach ( $kids as $kid ) {
				$children[ $kid ] = $id;
			}
			if ( $kids ) {
				$counts[ $id ] = count( $kids );
			}
		}
		$this->window->shouldReceive( 'candidates' )->andReturn( $ids );
		$this->window->shouldReceive( 'child_counts' )->andReturn( $counts );
		$this->window->shouldReceive( 'children' )->andReturn( $children );
		$this->window->shouldReceive( 'prime' )->andReturn( [] );
		$this->creator->shouldReceive( 'preview_products' )->andReturn( $preview );
	}

	private function node( array $fields ): array {
		return array_merge(
			[
				'id'             => '1',
				'name'           => 'n',
				'link'           => 'https://x.test/p',
				'image'          => 'https://x.test/i.jpg',
				'category'       => 'c',
				'price_with_vat' => '10.00',
				'vat'            => '24',
				'availability'   => 'x',
				'manufacturer'   => '',
				'mpn'            => 'm',
				'ean'            => '5201234567890',
				'description'    => 'd',
				'quantity'       => '1',
			],
			$fields
		);
	}

	private function problems( array $nodes, array $errors = [], array $no_price = [], bool $invalid = false, bool $size = false, array $sizes = [] ): array {
		$preview = [
			'in_query' => [ 1 ],
			'nodes'    => $nodes,
			'errors'   => $errors,
		];

		return $this->scanner()->problems( $preview, [ 1 => 1, 21 => 1, 22 => 1 ], $no_price, $sizes, $invalid, $size );
	}

	private function codes( array $result ): array {
		return array_map( fn( $g ) => $g['field'] . ':' . $g['code'], $result['by_product'][1] ?? [] );
	}

	/**
	 * logic: a required rule is missing always; manufacturer and other fields are dropped.
	 */
	public function test_required_is_missing_and_other_fields_are_dropped(): void {
		$result = $this->problems( [ '1' => $this->node( [ 'ean' => '', 'name' => '', 'manufacturer' => '' ] ) ] );

		$this->assertSame( [ 'ean:missing' ], $this->codes( $result ) );
		$group = $result['by_product'][1][0];
		$this->assertSame( 'ean.required', $group['rule'] );
		$this->assertTrue( $group['in_feed'] );
		$this->assertNull( $group['value'] );
	}

	/**
	 * logic: min_size is image_too_small only with include_image_size, never through include_invalid.
	 */
	public function test_min_size_needs_its_own_switch(): void {
		$nodes = [ '1' => $this->node( [] ) ];
		$sizes = [ 'https://x.test/i.jpg' => [ 'width' => 800, 'height' => 600, 'mime' => 'image/jpeg' ] ];

		$this->assertSame( [], $this->codes( $this->problems( $nodes, [], [], true, false, $sizes ) ) );

		$result = $this->problems( $nodes, [], [], false, true, $sizes );
		$this->assertSame( [ 'image:image_too_small' ], $this->codes( $result ) );
		$this->assertSame( '800x600', $result['by_product'][1][0]['value'] );
	}

	/**
	 * logic: other rules are invalid only with include_invalid, with the first value.
	 */
	public function test_other_rules_are_invalid_only_with_the_switch(): void {
		$nodes = [ '1' => $this->node( [ 'ean' => 'abc' ] ) ];

		$this->assertSame( [], $this->codes( $this->problems( $nodes ) ) );

		$result = $this->problems( $nodes, [], [], true );
		$this->assertSame( [ 'ean:invalid' ], $this->codes( $result ) );
		$this->assertSame( 'abc', $result['by_product'][1][0]['value'] );
	}

	/**
	 * logic: feed codes 30, 40 and 50 are missing and not in the feed; other codes are ignored; a variation key goes to its parent.
	 */
	public function test_error_items_by_feed_code(): void {
		$errors = [
			'1'  => [ 'errors' => [ new WP_Error( '40' ), new WP_Error( '10-1' ), new WP_Error( '50' ) ] ],
			'21' => [ 'errors' => [ new WP_Error( '30' ) ] ],
		];
		$result = $this->problems( [], $errors );

		$this->assertSame( [ 'image:missing', 'category:missing', 'price:missing' ], $this->codes( $result ) );
		$this->assertFalse( $result['by_product'][1][0]['in_feed'] );
		$this->assertSame( '40', $result['by_product'][1][0]['feed_code'] );
		$this->assertSame( [ '21' ], $result['by_product'][1][2]['ids'] );
		$this->assertSame( 0, $result['unmatched'] );
	}

	/**
	 * logic: a group key 1-21 belongs to product 1; a key of no built product is unmatched.
	 */
	public function test_keys_are_matched_to_products(): void {
		$result = $this->problems(
			[
				'1-21' => $this->node( [ 'ean' => '' ] ),
				'9-1'  => $this->node( [ 'ean' => '' ] ),
			],
			[ '77' => [ 'errors' => [ new WP_Error( '40' ) ] ] ]
		);

		$this->assertSame( [ 'ean:missing' ], $this->codes( $result ) );
		$this->assertSame( 2, $result['unmatched'] );
	}

	/**
	 * logic: a no-price variation counts only when its parent has a node or an error item.
	 */
	public function test_no_price_variations_need_a_parent_entry(): void {
		$none = $this->problems( [], [], [ 21 ] );
		$this->assertSame( [], $none['by_product'] );

		$with = $this->problems( [ '1' => $this->node( [] ) ], [], [ 21 ] );
		$this->assertSame( [ 'price:missing' ], $this->codes( $with ) );
		$this->assertSame( [ '21' ], $with['by_product'][1][0]['ids'] );
		$this->assertFalse( $with['by_product'][1][0]['in_feed'] );
	}

	/**
	 * logic: hits of the same kind are one group with a count and at most 10 distinct ids.
	 */
	public function test_groups_count_hits_and_cap_ids(): void {
		$nodes = [];
		$owners = [];
		for ( $i = 1; $i <= 12; $i++ ) {
			$nodes[ '1-' . $i ]  = $this->node( [ 'id' => '1-' . $i, 'ean' => '' ] );
			$owners[ $i ]        = 1;
		}
		$owners[1] = 1;
		$result    = $this->scanner()->problems( [ 'in_query' => [ 1 ], 'nodes' => $nodes, 'errors' => [] ], $owners, [], [], false, false );

		$this->assertCount( 1, $result['by_product'][1] );
		$this->assertSame( 12, $result['by_product'][1][0]['count'] );
		$this->assertCount( 10, $result['by_product'][1][0]['ids'] );
	}

	/**
	 * logic: only products in in_query get groups.
	 */
	public function test_products_outside_the_query_get_no_groups(): void {
		$result = $this->scanner()->problems(
			[ 'in_query' => [], 'nodes' => [ '1' => $this->node( [ 'ean' => '' ] ) ], 'errors' => [] ],
			[ 1 => 1 ],
			[],
			[],
			false,
			false
		);

		$this->assertSame( [], $result['by_product'] );
	}

	/**
	 * logic: scan() builds rows ascending for in_query products, the four counts, and passes the cursor and too_large on.
	 */
	public function test_scan_result_shape(): void {
		$this->window_of(
			[ 1 => [ 21 ], 3 => [] ],
			[
				'in_query' => [ 3, 1 ],
				'nodes'    => [
					'3' => $this->node( [ 'ean' => '' ] ),
					'1' => $this->node( [ 'ean' => '', 'category' => '' ] ),
				],
				'errors'   => [],
			],
		);
		$result = $this->scanner()->scan( -5, 2, false, false );

		$this->assertSame( [ 1, 3 ], array_column( $result['products'], 'product_id' ) );
		$this->assertSame( [ 'ean' => 2, 'image' => 0, 'category' => 1, 'price' => 0 ], $result['counts'] );
		$this->assertSame( 0, $result['after_id'] );
		$this->assertSame( 3, $result['next_cursor'] );
		$this->assertFalse( $result['done'] );
		$this->assertTrue( $result['products'][0]['in_feed'] );
		$this->assertSame( 'Product 1', $result['products'][0]['name'] );
		$this->assertSame( 1, $result['scanned']['variations'] );
		$this->assertSame( 2, $result['scanned']['in_feed_query'] );
	}

	/**
	 * regression: the 1.0.x text in the last-run option gives no last generation, not 1970.
	 */
	public function test_last_generation_is_null_for_the_1_0_x_text(): void {
		Functions\when( 'get_option' )->justReturn( '15/12/2024 10:00:00' );
		$this->window_of( [ 1 => [] ], [ 'in_query' => [ 1 ], 'nodes' => [ '1' => $this->node( [] ) ], 'errors' => [] ] );

		$result = $this->scanner()->scan( 0, 10, false, false );

		$this->assertNull( $result['last_generation'] );
	}

	/**
	 * logic: limit is clamped to 1..100 and a child without a price is found from the primed caches, disabled ones are not.
	 */
	public function test_limit_is_clamped_and_disabled_children_are_not_reported(): void {
		$this->variations = [
			21 => [ 'publish', '' ],
			22 => [ 'private', '' ],
		];
		$this->window->shouldReceive( 'candidates' )->once()->with( 0, 100 )->andReturn( [ 1 ] );
		$this->window->shouldReceive( 'child_counts' )->andReturn( [ 1 => 2 ] );
		$this->window->shouldReceive( 'children' )->andReturn( [ 21 => 1, 22 => 1 ] );
		$this->window->shouldReceive( 'prime' )->andReturn( [] );
		$this->creator->shouldReceive( 'preview_products' )->with( [ 1 ] )->andReturn(
			[
				'in_query' => [ 1 ],
				'nodes'    => [ '1' => $this->node( [] ) ],
				'errors'   => [],
			]
		);
		$result = $this->scanner()->scan( 0, 5000, false, false );

		$this->assertSame( [ '21' ], $result['products'][0]['problems'][0]['ids'] );
		$this->assertTrue( $result['done'] );
	}

	/**
	 * logic: too_large products are passed through, not built, and an empty window builds nothing.
	 */
	public function test_too_large_is_passed_through_and_creator_not_called(): void {
		$this->window->shouldReceive( 'candidates' )->andReturn( [ 8 ] );
		$this->window->shouldReceive( 'child_counts' )->andReturn( [ 8 => 501 ] );
		$this->window->shouldNotReceive( 'children' );
		$this->creator->shouldNotReceive( 'preview_products' );
		$result = $this->scanner()->scan( 0, 50, false, false );

		$this->assertSame( [ 8 ], $result['scanned']['too_large'] );
		$this->assertSame( [], $result['products'] );
		$this->assertTrue( $result['done'] );
	}

	/**
	 * logic: the creator's error and the unavailable error are returned unchanged.
	 */
	public function test_errors_are_passed_on(): void {
		$error = new WP_Error( 'dicha_skroutz_feed_preview_query_widened', 'x' );
		$this->window_of( [ 1 => [] ], $error );

		$this->assertSame( $error, $this->scanner()->scan( 0, 50, false, false ) );
	}

	/**
	 * logic: preview_unavailable() is returned before any query.
	 */
	public function test_unavailable_runs_no_query(): void {
		Functions\when( 'wp_using_ext_object_cache' )->justReturn( true );
		Functions\when( 'wp_cache_supports' )->justReturn( false );
		$this->window->shouldNotReceive( 'candidates' );
		$result = $this->scanner()->scan( 0, 50, false, false );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_preview_unavailable', $result->get_error_code() );
	}

	/**
	 * Kind: regression. Every value of a group is a string or null, so the output schema holds: a max_length hit gives its length as text.
	 */
	public function test_group_values_are_strings_or_null(): void {
		$result = $this->problems( [ 1 => $this->node( [ 'ean' => '12345678901234' ] ) ], [], [], true );
		$values = [];
		foreach ( $result['by_product'][1] as $group ) {
			$values[ $group['rule'] ] = $group['value'];
		}

		$this->assertSame( '14', $values['ean.max_length'] );

		$missing = $this->problems( [ 1 => $this->node( [ 'ean' => '' ] ) ] );
		foreach ( $missing['by_product'][1] as $group ) {
			if ( 'missing' === $group['code'] ) {
				$this->assertNull( $group['value'] );
			}
		}
	}
}
