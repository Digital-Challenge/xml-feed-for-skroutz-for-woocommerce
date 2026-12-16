<?php
/**
 * Tests for Dicha_Skroutz_Feed_Scan_Window: the window of products one scan builds.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-scan-window.php';

class ScanWindowTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Mock of $wpdb.
	 *
	 * @var \Mockery\MockInterface
	 */
	private $wpdb;

	/**
	 * Prepared queries: [ sql, args ].
	 *
	 * @var array
	 */
	private $prepared = [];

	protected function set_up(): void {
		parent::set_up();

		$this->prepared     = [];
		$this->wpdb         = Mockery::mock();
		$this->wpdb->posts  = 'wp_posts';
		$this->wpdb->shouldReceive( 'prepare' )->andReturnUsing(
			function ( $sql, ...$args ) {
				if ( 1 === count( $args ) && is_array( $args[0] ) ) {
					$args = $args[0];
				}
				$this->prepared[] = [ $sql, $args ];

				return $sql;
			}
		);
		$GLOBALS['wpdb'] = $this->wpdb;
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tear_down();
	}

	/**
	 * logic: the product budget of 500 items ends the window before a product, and the cursor is the last one added.
	 */
	public function test_budget_ends_window_before_a_product(): void {
		$result = Dicha_Skroutz_Feed_Scan_Window::select( [ 1, 2, 3 ], [ 1 => 299, 2 => 200, 3 => 0 ], false );

		$this->assertSame( [ 1 ], $result['build'] );
		$this->assertSame( 1, $result['next_cursor'] );

		$fits = Dicha_Skroutz_Feed_Scan_Window::select( [ 1, 2 ], [ 1 => 299, 2 => 199 ], false );
		$this->assertSame( [ 1, 2 ], $fits['build'] );
		$this->assertNull( $fits['next_cursor'] );
	}

	/**
	 * logic: the first product that is not too large is always built, even with 500 children.
	 */
	public function test_product_with_500_children_is_built_alone(): void {
		$result = Dicha_Skroutz_Feed_Scan_Window::select( [ 5, 6 ], [ 5 => 500 ], false );

		$this->assertSame( [ 5 ], $result['build'] );
		$this->assertSame( [], $result['too_large'] );
		$this->assertSame( 5, $result['next_cursor'] );
	}

	/**
	 * logic: more than 500 children is too large, passed, and the next product is built.
	 */
	public function test_501_children_is_too_large_and_passed(): void {
		$result = Dicha_Skroutz_Feed_Scan_Window::select( [ 7, 8 ], [ 7 => 501, 8 => 2 ], false );

		$this->assertSame( [ 8 ], $result['build'] );
		$this->assertSame( [ 7 ], $result['too_large'] );
		$this->assertNull( $result['next_cursor'] );
	}

	/**
	 * logic: a full query (more) gives the last candidate as cursor, also when it is too large; no candidates give null.
	 */
	public function test_more_gives_cursor_and_empty_gives_null(): void {
		$result = Dicha_Skroutz_Feed_Scan_Window::select( [ 7, 8 ], [ 8 => 900 ], true );
		$this->assertSame( [ 7 ], $result['build'] );
		$this->assertSame( [ 8 ], $result['too_large'] );
		$this->assertSame( 8, $result['next_cursor'] );

		$empty = Dicha_Skroutz_Feed_Scan_Window::select( [], [], false );
		$this->assertSame( [ 'build' => [], 'too_large' => [], 'next_cursor' => null ], $empty );
	}

	/**
	 * logic: child_counts() and children() ask for published and private variations.
	 */
	public function test_child_queries_ask_for_publish_and_private(): void {
		$this->wpdb->shouldReceive( 'get_results' )->andReturn( [] );

		$window = new Dicha_Skroutz_Feed_Scan_Window();
		$window->child_counts( [ 1, 2 ] );
		$window->children( [ 1, 2 ] );

		$this->assertCount( 2, $this->prepared );
		foreach ( $this->prepared as $query ) {
			$this->assertStringContainsString( "post_status IN ( 'publish', 'private' )", $query[0] );
		}
	}

	/**
	 * logic: 400 published and 700 private children count as 1100 and the product is too large.
	 */
	public function test_published_and_private_children_are_summed(): void {
		$this->wpdb->shouldReceive( 'get_results' )->andReturn( [ (object) [ 'post_parent' => '9', 'total' => '1100' ] ] );

		$window = new Dicha_Skroutz_Feed_Scan_Window();
		$counts = $window->child_counts( [ 9 ] );
		$result = Dicha_Skroutz_Feed_Scan_Window::select( [ 9 ], $counts, false );

		$this->assertSame( [ 9 => 1100 ], $counts );
		$this->assertSame( [ 9 ], $result['too_large'] );
		$this->assertSame( [], $result['build'] );
	}

	/**
	 * logic: no ids run no query.
	 */
	public function test_no_ids_run_no_query(): void {
		$window = new Dicha_Skroutz_Feed_Scan_Window();

		$this->assertSame( [], $window->child_counts( [] ) );
		$this->assertSame( [], $window->children( [ 0, -3 ] ) );
		$this->assertSame( [], $this->prepared );
	}

	/**
	 * logic: children() returns child id => parent id.
	 */
	public function test_children_maps_child_to_parent(): void {
		$this->wpdb->shouldReceive( 'get_results' )->andReturn(
			[
				(object) [ 'ID' => '21', 'post_parent' => '2' ],
				(object) [ 'ID' => '22', 'post_parent' => '2' ],
			]
		);

		$this->assertSame( [ 21 => 2, 22 => 2 ], ( new Dicha_Skroutz_Feed_Scan_Window() )->children( [ 2 ] ) );
	}

	/**
	 * security: the cursor, the limit and the ids reach prepare() as %d values, never in the SQL text.
	 */
	public function test_cursor_limit_and_ids_are_prepared_as_integers(): void {
		$this->wpdb->shouldReceive( 'get_col' )->andReturn( [ '4', '5' ] );
		$this->wpdb->shouldReceive( 'get_results' )->andReturn( [] );

		$window = new Dicha_Skroutz_Feed_Scan_Window();
		$this->assertSame( [ 4, 5 ], $window->candidates( 3, 50 ) );
		$window->child_counts( [ '7', 8 ] );

		$this->assertStringContainsString( 'ID > %d ORDER BY ID ASC LIMIT %d', $this->prepared[0][0] );
		$this->assertSame( [ 3, 50 ], $this->prepared[0][1] );
		$this->assertStringContainsString( 'post_parent IN ( %d, %d )', $this->prepared[1][0] );
		$this->assertSame( [ 7, 8 ], $this->prepared[1][1] );
		$this->assertDoesNotMatchRegularExpression( '/\b(7|8)\b/', $this->prepared[1][0] );
	}

	/**
	 * logic: prime() primes products then children in chunks of 200 and returns the unique image ids above 0.
	 */
	public function test_prime_chunks_and_returns_image_ids(): void {
		$calls = [];
		Functions\when( '_prime_post_caches' )->alias(
			function ( $ids ) use ( &$calls ) {
				$calls[] = $ids;
			}
		);
		Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key ) {
				$meta = [
					'1' => [
						'_thumbnail_id'          => '50',
						'_product_image_gallery' => '51,52,50,0',
					],
					'11' => [ '_thumbnail_id' => '53' ],
					'12' => [ '_thumbnail_id' => '50' ],
					'2'  => [ '_thumbnail_id' => '' ],
				];

				return $meta[ (string) $id ][ $key ] ?? '';
			}
		);

		$children = range( 100, 349 );
		array_unshift( $children, 11, 12 );
		$ids = ( new Dicha_Skroutz_Feed_Scan_Window() )->prime( [ 1, 2 ], $children );

		$this->assertSame( [ 50, 53, 51, 52 ], $ids );
		$this->assertSame( [ 1, 2 ], $calls[0] );
		$this->assertCount( 200, $calls[1] );
		$this->assertCount( 52, $calls[2] );
		$this->assertCount( 3, $calls );
	}
}
