<?php
/**
 * Tests for Dicha_Skroutz_Feed_Product_Explainer: what it decides from the entry and the checks, with both faked.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-feed-context.php';
// The classes under test may not exist yet: a missing file must fail the tests at run time, never the loading of the suite.
foreach ( [ 'entry', 'checks', 'explainer' ] as $dc_file ) {
	$dc_path = dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-' . $dc_file . '.php';
	if ( file_exists( $dc_path ) ) {
		require_once $dc_path;
	}
}

class ProductExplainerTest extends Dicha_Skroutz_Feed_Test_Case {

	private const LAST_RUN = 1700000000;

	/**
	 * @var \Mockery\MockInterface
	 */
	private $entry;

	/**
	 * @var \Mockery\MockInterface
	 */
	private $checks;

	/**
	 * Products wc_get_product() knows, by id.
	 *
	 * @var array<int, WC_Product>
	 */
	private array $products = [];

	/**
	 * Value of dicha_skroutz_feed_last_run.
	 *
	 * @var int|string
	 */
	private $last_run = self::LAST_RUN;

	protected function set_up(): void {
		parent::set_up();

		$this->products = [];
		$this->last_run = self::LAST_RUN;

		foreach ( [ 'Dicha_Skroutz_Feed_Product_Entry', 'Dicha_Skroutz_Feed_Product_Checks', 'Dicha_Skroutz_Feed_Product_Explainer' ] as $class ) {
			if ( ! class_exists( $class ) ) {
				$this->fail( $class . ' does not exist yet (red, not implemented).' );
			}
		}

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'is_wp_error' )->alias(
			function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
		Functions\when( 'wc_string_to_bool' )->alias(
			function ( $value ) {
				return true === $value || 'yes' === $value || '1' === $value;
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return [ 'dicha_skroutz_feed_last_run' => $this->last_run ][ $name ] ?? $default_value;
			}
		);
		Functions\when( 'wc_get_product' )->alias(
			function ( $id ) {
				return $this->products[ (int) $id ] ?? false;
			}
		);
		Functions\when( 'admin_url' )->alias(
			function ( $path = '' ) {
				return 'https://example.test/wp-admin/' . $path;
			}
		);
		Functions\when( 'add_query_arg' )->alias(
			function ( $args, $url = '' ) {
				return $url . '?' . http_build_query( (array) $args );
			}
		);

		$this->entry  = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$this->checks = Mockery::mock( Dicha_Skroutz_Feed_Product_Checks::class );

		$this->checks->shouldReceive( 'product_checks' )->andReturn( $this->passing( [ 'type', 'status', 'catalog_visibility', 'password', 'virtual', 'downloadable', 'stock_status', 'category_filter', 'tag_filter' ] ) )->byDefault();
		$this->checks->shouldReceive( 'variation_checks' )->andReturn( $this->passing( [ 'variation_status', 'variation_price', 'variation_stock', 'variation_any_value', 'variation_filter' ] ) )->byDefault();
		$this->checks->shouldReceive( 'price' )->andReturn( $this->price( '10.00' ) )->byDefault();
		$this->checks->shouldReceive( 'availability' )->andReturn( $this->availability() )->byDefault();
	}

	private function passing( array $ids ): array {
		return array_map(
			function ( $id ) {
				return [
					'id'     => $id,
					'pass'   => true,
					'detail' => [],
				];
			},
			$ids
		);
	}

	/**
	 * A list of checks where the ids in $failing fail.
	 */
	private function with_failing( array $all, array $failing ): array {
		return array_map(
			function ( $check ) use ( $failing ) {
				$check['pass'] = ! in_array( $check['id'], $failing, true );
				return $check;
			},
			$this->passing( $all )
		);
	}

	private function price( string $computed ): array {
		return [
			'source'        => 'shop_price',
			'skroutz_price' => null,
			'global_markup' => null,
			'shop_price'    => $computed,
			'computed'      => $computed,
		];
	}

	private function availability(): array {
		return [
			'source' => 'default_setting',
			'value'  => '1',
			'text'   => 'available',
			'hidden' => false,
			'valid'  => true,
		];
	}

	private function simple_node( int $id = 7, array $over = [] ): array {
		return $over + [
			'id'             => $id,
			'name'           => 'Mug',
			'price_with_vat' => '10.00',
			'availability'   => 'available',
			'quantity'       => '10',
		];
	}

	private function item( int $id, string $feed_code, string $code ): array {
		return [
			'id'     => $id,
			'name'   => 'Item ' . $id,
			'errors' => [
				[
					'feed_code' => $feed_code,
					'code'      => $code,
					'message'   => 'm',
				],
			],
		];
	}

	/**
	 * The result of Dicha_Skroutz_Feed_Product_Entry::for_product() for a simple product 7 that is in the feed.
	 */
	private function entry_result( array $over = [] ): array {
		return $over + [
			'product_id'      => 7,
			'parent_id'       => null,
			'type'            => 'simple',
			'name'            => 'Mug',
			'in_query'        => true,
			'in_feed'         => true,
			'entries'         => [ $this->simple_node() ],
			'skipped'         => [],
			'warnings'        => [],
			'truncated'       => false,
			'feed_type'       => 'skroutz',
			'computed_at'     => '2026-11-30T10:00:00+00:00',
			'last_generation' => gmdate( 'c', self::LAST_RUN ),
		] + [ 'product_entries_count' => count( $over['entries'] ?? [ 1 ] ) ];
	}

	private function product_url( int $id ): string {
		return 'https://example.test/wp-admin/post.php?post=' . $id . '&action=edit';
	}

	private function settings_url(): string {
		return 'https://example.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce';
	}

	/**
	 * The entry result of a product that is out of the feed (in the query, no node).
	 */
	private function out( array $over = [] ): array {
		return $over + $this->entry_result( [ 'in_feed' => false, 'entries' => [], 'product_entries_count' => 0 ] );
	}

	private function simple_product( int $id = 7, array $props = [] ): WC_Product_Simple {
		$this->products[ $id ] = new WC_Product_Simple( $props + [ 'id' => $id, 'name' => 'Mug' ] );
		return $this->products[ $id ];
	}

	private function variable_product( int $id = 20 ): WC_Product_Variable {
		$this->products[ $id ] = new WC_Product_Variable( [ 'id' => $id, 'name' => 'Shirt' ] );
		return $this->products[ $id ];
	}

	private function variation( int $id = 21, int $parent_id = 20, array $props = [] ): WC_Product_Variation {
		$this->products[ $id ] = new WC_Product_Variation( $props + [ 'id' => $id, 'parent_id' => $parent_id, 'name' => 'Shirt - M' ] );
		return $this->products[ $id ];
	}

	/**
	 * Runs explain() with the entry returning $entry_result.
	 *
	 * @param int                $id           The id asked.
	 * @param array|WP_Error     $entry_result What the entry returns.
	 *
	 * @return array|WP_Error
	 */
	private function explain( int $id, $entry_result ) {
		$this->entry->shouldReceive( 'for_product' )->andReturn( $entry_result );

		return ( new Dicha_Skroutz_Feed_Product_Explainer( $this->entry, $this->checks ) )->explain( $id );
	}

	/**
	 * The reason codes of a result, in order.
	 */
	private function codes( array $result ): array {
		return array_column( $result['reasons'], 'code' );
	}

	/**
	 * Kind: logic. A product in the feed with nothing skipped: verdict in_feed and no reasons.
	 */
	public function test_product_in_feed_has_verdict_in_feed_and_no_reasons(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->entry_result() );

		$this->assertSame( 'in_feed', $result['verdict'] );
		$this->assertTrue( $result['in_feed'] );
		$this->assertSame( [], $result['reasons'] );
		$this->assertSame( 7, $result['product_id'] );
		$this->assertSame( 'simple', $result['type'] );
		$this->assertSame( self::LAST_RUN, strtotime( $result['last_generation'] ) );
	}

	/**
	 * Kind: logic. The checks are read first and the entry after them (the preview empties the caches).
	 */
	public function test_checks_run_before_the_entry(): void {

		$this->simple_product();
		$this->checks->shouldReceive( 'product_checks' )->once()->globally()->ordered()->andReturn( $this->passing( [ 'type' ] ) );
		$this->entry->shouldReceive( 'for_product' )->once()->globally()->ordered()->andReturn( $this->entry_result() );

		$result = ( new Dicha_Skroutz_Feed_Product_Explainer( $this->entry, $this->checks ) )->explain( 7 );

		$this->assertSame( 'in_feed', $result['verdict'] );
	}

	/**
	 * Kind: regression. The price and the availability are read in the feed context (RightPress prices as the feed
	 * shows them), and the filter is gone when explain() returns.
	 */
	public function test_price_and_availability_run_in_the_feed_context(): void {

		$this->simple_product();
		$this->entry->shouldReceive( 'for_product' )->andReturn( $this->entry_result() );
		$seen = [];
		$this->checks->shouldReceive( 'price' )->once()->andReturnUsing(
			function () use ( &$seen ) {
				$seen[] = (bool) has_filter( 'rp_wcdpd_request_is_product_feed', '__return_true' );
				return $this->price( '10.00' );
			}
		);
		$this->checks->shouldReceive( 'availability' )->once()->andReturnUsing(
			function () use ( &$seen ) {
				$seen[] = (bool) has_filter( 'rp_wcdpd_request_is_product_feed', '__return_true' );
				return $this->availability();
			}
		);

		( new Dicha_Skroutz_Feed_Product_Explainer( $this->entry, $this->checks ) )->explain( 7 );

		$this->assertSame( [ true, true ], $seen );
		$this->assertFalse( has_filter( 'rp_wcdpd_request_is_product_feed', '__return_true' ) );
	}

	/**
	 * Kind: regression. The product and variation checks are read in the feed context too, and the filter is gone afterwards.
	 */
	public function test_product_and_variation_checks_run_in_the_feed_context(): void {

		$this->variable_product();
		$this->variation();
		$this->entry->shouldReceive( 'for_product' )->andReturn( $this->entry_result( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation' ] ) );
		$seen = [];
		foreach ( [ 'product_checks', 'variation_checks' ] as $method ) {
			$this->checks->shouldReceive( $method )->once()->andReturnUsing(
				function () use ( &$seen ) {
					$seen[] = (bool) has_filter( 'rp_wcdpd_request_is_product_feed', '__return_true' );
					return [];
				}
			);
		}

		( new Dicha_Skroutz_Feed_Product_Explainer( $this->entry, $this->checks ) )->explain( 21 );

		$this->assertSame( [ true, true ], $seen );
		$this->assertFalse( has_filter( 'rp_wcdpd_request_is_product_feed', '__return_true' ) );
	}

	/**
	 * Kind: logic. A product the query left out: each failing product check is one reason, in order.
	 *
	 * @dataProvider provide_failing_product_checks
	 */
	public function test_failing_product_check_gives_its_reason( string $check_id, string $code, string $where ): void {

		$this->simple_product();
		$all = [ 'type', 'status', 'catalog_visibility', 'password', 'virtual', 'downloadable', 'stock_status', 'category_filter', 'tag_filter' ];
		$this->checks->shouldReceive( 'product_checks' )->andReturn( $this->with_failing( $all, [ $check_id ] ) );

		$result = $this->explain( 7, $this->out( [ 'in_query' => false ] ) );

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertFalse( $result['in_feed'] );
		$this->assertSame( [ $code ], $this->codes( $result ) );
		$this->assertSame( 1, $result['reasons'][0]['count'] );
		$this->assertSame( 'product' === $where ? $this->product_url( 7 ) : $this->settings_url(), $result['reasons'][0]['where'] );
		$this->assertSame( $this->product_url( 7 ), $result['edit_url'] );
	}

	public static function provide_failing_product_checks(): array {
		return [
			'type'               => [ 'type', 'type_not_supported', 'product' ],
			'status'             => [ 'status', 'not_published', 'product' ],
			'catalog_visibility' => [ 'catalog_visibility', 'hidden_from_catalog', 'product' ],
			'password'           => [ 'password', 'password_protected', 'product' ],
			'virtual'            => [ 'virtual', 'virtual', 'product' ],
			'downloadable'       => [ 'downloadable', 'downloadable', 'product' ],
			'category_filter'    => [ 'category_filter', 'category_filter', 'settings' ],
			'tag_filter'         => [ 'tag_filter', 'tag_filter', 'settings' ],
		];
	}

	/**
	 * Kind: logic. A failing stock check is backorder_excluded (settings) for onbackorder, out_of_stock (product) for any other status.
	 *
	 * @dataProvider provide_stock_statuses
	 */
	public function test_failing_stock_check_depends_on_the_stock_status( string $status, string $code, string $where ): void {

		$this->simple_product( 7, [ 'stock_status' => $status ] );
		$all = [ 'type', 'status', 'catalog_visibility', 'password', 'virtual', 'downloadable', 'stock_status', 'category_filter', 'tag_filter' ];
		$this->checks->shouldReceive( 'product_checks' )->andReturn( $this->with_failing( $all, [ 'stock_status' ] ) );

		$result = $this->explain( 7, $this->out( [ 'in_query' => false ] ) );

		$this->assertSame( [ $code ], $this->codes( $result ) );
		$this->assertSame( 'product' === $where ? $this->product_url( 7 ) : $this->settings_url(), $result['reasons'][0]['where'] );
	}

	public static function provide_stock_statuses(): array {
		return [
			'outofstock'  => [ 'outofstock', 'out_of_stock', 'product' ],
			'custom'      => [ 'preorder', 'out_of_stock', 'product' ],
			'onbackorder' => [ 'onbackorder', 'backorder_excluded', 'settings' ],
		];
	}

	/**
	 * Kind: logic. Several failing product checks come as several reasons, in the order of the checks.
	 */
	public function test_failing_product_checks_keep_the_order_of_the_checks(): void {

		$this->simple_product();
		$all = [ 'type', 'status', 'catalog_visibility', 'password', 'virtual', 'downloadable', 'stock_status', 'category_filter', 'tag_filter' ];
		$this->checks->shouldReceive( 'product_checks' )->andReturn( $this->with_failing( $all, [ 'virtual', 'status' ] ) );

		$result = $this->explain( 7, $this->out( [ 'in_query' => false ] ) );

		$this->assertSame( [ 'not_published', 'virtual' ], $this->codes( $result ) );
	}

	/**
	 * Kind: logic. Left out of the query while every product check passes: the query filter did it.
	 */
	public function test_excluded_by_query_filter_when_every_check_passes(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->out( [ 'in_query' => false ] ) );

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertSame( [ 'excluded_by_query_filter' ], $this->codes( $result ) );
		$this->assertNull( $result['reasons'][0]['where'] );
		$this->assertSame( 1, $result['reasons'][0]['count'] );
	}

	/**
	 * Kind: logic. In the query but with no node and no error item: the product filter did it.
	 */
	public function test_excluded_by_product_filter_when_in_query_with_no_node_and_no_item(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->out() );

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertSame( [ 'excluded_by_product_filter' ], $this->codes( $result ) );
		$this->assertNull( $result['reasons'][0]['where'] );
		$this->assertSame( 1, $result['reasons'][0]['count'] );
	}

	/**
	 * Kind: logic. A skipped item becomes a reason with the feed code of the creator.
	 */
	public function test_skipped_item_becomes_a_reason_with_its_feed_code(): void {

		$this->simple_product();
		$result = $this->explain(
			7,
			$this->entry_result(
				[
					'in_feed' => false,
					'entries' => [],
					'skipped' => [ $this->item( 7, '40', 'no_image' ) ],
				]
			)
		);

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertSame( [ 'no_image' ], $this->codes( $result ) );
		$this->assertSame( '40', $result['reasons'][0]['feed_code'] );
		$this->assertSame( $this->product_url( 7 ), $result['reasons'][0]['where'] );
		$this->assertSame( 1, $result['reasons'][0]['count'] );
	}

	/**
	 * Kind: logic. For a product every distinct code comes once, with the number of items that have it.
	 */
	public function test_distinct_codes_come_once_with_count(): void {

		$this->variable_product();
		$result = $this->explain(
			20,
			$this->entry_result(
				[
					'product_id' => 20,
					'type'       => 'variable',
					'name'       => 'Shirt',
					'in_feed'    => false,
					'entries'    => [],
					'skipped'    => [
						$this->item( 21, '40', 'no_image' ),
						$this->item( 22, '30', 'price_not_positive' ),
						$this->item( 23, '40', 'no_image' ),
					],
				]
			)
		);

		$this->assertSame( [ 'no_image', 'price_not_positive' ], $this->codes( $result ) );
		$this->assertSame( 2, $result['reasons'][0]['count'] );
		$this->assertSame( 1, $result['reasons'][1]['count'] );
	}

	/**
	 * Kind: logic. A variable product with entries and skipped items together is partly in the feed.
	 */
	public function test_variable_product_with_entries_and_skipped_items_is_partly_in_feed(): void {

		$this->variable_product();
		$result = $this->explain(
			20,
			$this->entry_result(
				[
					'product_id' => 20,
					'type'       => 'variable',
					'name'       => 'Shirt',
					'entries'    => [ $this->simple_node( 20 ) ],
					'skipped'    => [ $this->item( 22, '10-1', 'variation_out_of_stock' ) ],
				]
			)
		);

		$this->assertSame( 'partly_in_feed', $result['verdict'] );
		$this->assertTrue( $result['in_feed'] );
		$this->assertSame( [ 'variation_out_of_stock' ], $this->codes( $result ) );
	}

	/**
	 * Kind: logic. A variable product with entries and nothing skipped is in the feed.
	 */
	public function test_variable_product_with_entries_and_nothing_skipped_is_in_feed(): void {

		$this->variable_product();
		$result = $this->explain( 20, $this->entry_result( [ 'product_id' => 20, 'type' => 'variable', 'entries' => [ $this->simple_node( 20 ) ] ] ) );

		$this->assertSame( 'in_feed', $result['verdict'] );
		$this->assertSame( [], $result['reasons'] );
	}

	/**
	 * Kind: logic. A variation asked for gets only the items keyed by its own id.
	 */
	public function test_variation_gets_only_the_items_of_its_own_id(): void {

		$this->variable_product();
		$this->variation();
		$result = $this->explain(
			21,
			$this->entry_result(
				[
					'product_id' => 21,
					'parent_id'  => 20,
					'type'       => 'variation',
					'name'       => 'Shirt - M',
					'in_feed'    => false,
					'entries'    => [],
					'product_entries_count' => 1,
					'skipped'    => [
						$this->item( 22, '30', 'price_not_positive' ),
						$this->item( 21, '10-1', 'variation_out_of_stock' ),
					],
				]
			)
		);

		$this->assertSame( 21, $result['product_id'] );
		$this->assertSame( 20, $result['parent_id'] );
		$this->assertSame( [ 'variation_out_of_stock' ], $this->codes( $result ) );
		$this->assertSame( '10-1', $result['reasons'][0]['feed_code'] );
		$this->assertSame( $this->product_url( 20 ), $result['reasons'][0]['where'] );
		$this->assertSame( $this->product_url( 20 ), $result['edit_url'] );
		$this->assertSame( 'not_in_feed', $result['verdict'] );
	}

	/**
	 * Kind: logic. A variation that is in the feed has no reasons, and the variation checks are listed after the product checks.
	 */
	public function test_variation_in_feed_has_no_reasons_and_both_lists_of_checks(): void {

		$this->variable_product();
		$this->variation();
		$result = $this->explain(
			21,
			$this->entry_result(
				[
					'product_id' => 21,
					'parent_id'  => 20,
					'type'       => 'variation',
					'entries'    => [ $this->simple_node( 21 ) ],
					'skipped'    => [ $this->item( 22, '30', 'price_not_positive' ) ],
				]
			)
		);

		$this->assertSame( 'in_feed', $result['verdict'] );
		$this->assertSame( [], $result['reasons'] );
		$ids = array_column( $result['checks'], 'id' );
		$this->assertSame( 'type', $ids[0] );
		$this->assertSame( [ 'variation_status', 'variation_price', 'variation_stock', 'variation_any_value', 'variation_filter' ], array_slice( $ids, -5 ) );
	}

	/**
	 * Kind: logic. A variation outside the feed: each failing variation check is a reason.
	 *
	 * @dataProvider provide_failing_variation_checks
	 */
	public function test_failing_variation_check_gives_its_reason( string $check_id, string $code, ?string $where ): void {

		$this->variable_product();
		$this->variation();
		$all = [ 'variation_status', 'variation_price', 'variation_stock', 'variation_any_value', 'variation_filter' ];
		$this->checks->shouldReceive( 'variation_checks' )->andReturn( $this->with_failing( $all, [ $check_id ] ) );

		$result = $this->explain( 21, $this->entry_result( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation', 'in_feed' => false, 'entries' => [], 'product_entries_count' => 1 ] ) );

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertSame( [ $code ], $this->codes( $result ) );
		$this->assertSame( $where, $result['reasons'][0]['where'] );
		$this->assertNotContains( 'variation_not_located', $this->codes( $result ) );
	}

	public static function provide_failing_variation_checks(): array {
		return [
			'status' => [ 'variation_status', 'variation_disabled', 'https://example.test/wp-admin/post.php?post=20&action=edit' ],
			'price'  => [ 'variation_price', 'variation_no_price', 'https://example.test/wp-admin/post.php?post=20&action=edit' ],
			'stock'  => [ 'variation_stock', 'variation_out_of_stock', 'https://example.test/wp-admin/post.php?post=20&action=edit' ],
			'any'    => [ 'variation_any_value', 'variation_any_size_or_color', 'https://example.test/wp-admin/post.php?post=20&action=edit' ],
			'filter' => [ 'variation_filter', 'variation_excluded_by_filter', null ],
		];
	}

	/**
	 * Kind: logic. The items of a variation come before its failing checks.
	 */
	public function test_variation_items_come_before_its_failing_checks(): void {

		$this->variable_product();
		$this->variation();
		$all = [ 'variation_status', 'variation_price', 'variation_stock', 'variation_any_value', 'variation_filter' ];
		$this->checks->shouldReceive( 'variation_checks' )->andReturn( $this->with_failing( $all, [ 'variation_filter' ] ) );

		$result = $this->explain(
			21,
			$this->entry_result(
				[
					'product_id' => 21,
					'parent_id'  => 20,
					'type'       => 'variation',
					'in_feed'    => false,
					'entries'    => [],
					'product_entries_count' => 1,
					'skipped'    => [ $this->item( 21, '20', 'invalid_availability' ) ],
				]
			)
		);

		$this->assertSame( [ 'invalid_availability', 'variation_excluded_by_filter' ], $this->codes( $result ) );
	}

	/**
	 * Kind: logic. A variation outside the feed with passing checks and no item is not located.
	 */
	public function test_variation_with_passing_checks_and_no_item_is_not_located(): void {

		$this->variable_product();
		$this->variation();

		$result = $this->explain( 21, $this->entry_result( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation', 'in_feed' => false, 'entries' => [], 'product_entries_count' => 1 ] ) );

		$this->assertSame( 'not_in_feed', $result['verdict'] );
		$this->assertSame( [ 'variation_not_located' ], $this->codes( $result ) );
		$this->assertSame( $this->product_url( 20 ), $result['reasons'][0]['where'] );
	}

	/**
	 * Kind: logic. When the whole product has no node and no item, a variation gets excluded_by_product_filter, not variation_not_located.
	 */
	public function test_variation_of_a_product_with_no_node_and_no_item_is_excluded_by_product_filter(): void {

		$this->variable_product();
		$this->variation();

		$result = $this->explain( 21, $this->out( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation' ] ) );

		$this->assertSame( [ 'excluded_by_product_filter' ], $this->codes( $result ) );
		$this->assertNull( $result['reasons'][0]['where'] );
	}

	/**
	 * Kind: logic. A variation with no item of its own, in a product with no node at all: the items of the product explain it (80-1 is keyed by the parent).
	 */
	public function test_variation_gets_all_product_items_when_the_whole_product_is_out(): void {

		$this->variable_product();
		$this->variation();

		$result = $this->explain( 21, $this->out( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation', 'skipped' => [ $this->item( 20, '80-1', 'no_exportable_variations' ) ] ] ) );

		$this->assertSame( [ 'no_exportable_variations' ], $this->codes( $result ) );
		$this->assertSame( '80-1', $result['reasons'][0]['feed_code'] );
		$this->assertNotContains( 'variation_not_located', $this->codes( $result ) );
	}

	/**
	 * Kind: logic. Where to fix a skipped item: product screen, settings page, or a developer filter (null).
	 *
	 * @dataProvider provide_item_places
	 */
	public function test_skipped_item_points_to_where_to_fix_it( string $feed_code, string $code, ?string $where ): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->out( [ 'skipped' => [ $this->item( 7, $feed_code, $code ) ] ] ) );

		$this->assertSame( [ $code ], $this->codes( $result ) );
		$this->assertSame( $where, $result['reasons'][0]['where'] );
	}

	public static function provide_item_places(): array {
		$product  = 'https://example.test/wp-admin/post.php?post=7&action=edit';
		$settings = 'https://example.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce';

		return [
			'backorder'        => [ '10-2', 'backorder_excluded', $settings ],
			'variation stock'  => [ '10-1', 'variation_out_of_stock', $product ],
			'variation filter' => [ '10-4', 'variation_excluded_by_filter', null ],
			'price'            => [ '30', 'price_not_positive', $product ],
			'no image'         => [ '40', 'no_image', $product ],
			'no category'      => [ '50', 'no_category', $product ],
			'no variations'    => [ '80-1', 'no_exportable_variations', $product ],
		];
	}

	/**
	 * Kind: logic. Availability errors point to the product when its own value decided, to the settings page when the default did.
	 */
	public function test_availability_reasons_point_to_the_source_of_the_value(): void {

		$this->simple_product();
		$this->checks->shouldReceive( 'availability' )->once()->andReturn( [ 'source' => 'product', 'value' => '9', 'text' => null, 'hidden' => false, 'valid' => false ] );
		$own = $this->explain( 7, $this->out( [ 'skipped' => [ $this->item( 7, '20', 'invalid_availability' ) ] ] ) );

		$this->checks->shouldReceive( 'availability' )->once()->andReturn( [ 'source' => 'default_setting', 'value' => '9', 'text' => null, 'hidden' => false, 'valid' => false ] );
		$this->entry = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$default     = $this->explain( 7, $this->out( [ 'skipped' => [ $this->item( 7, '20', 'invalid_availability' ) ] ] ) );

		$this->assertSame( $this->product_url( 7 ), $own['reasons'][0]['where'] );
		$this->assertSame( $this->settings_url(), $default['reasons'][0]['where'] );
	}

	/**
	 * Kind: logic. The price carries the feed price and says when a filter or plugin changed it.
	 */
	public function test_price_shows_feed_price_and_changed_by_filter(): void {

		$this->simple_product();
		$this->checks->shouldReceive( 'price' )->andReturn( $this->price( '10.00' ) );

		$result = $this->explain( 7, $this->entry_result( [ 'entries' => [ $this->simple_node( 7, [ 'price_with_vat' => '12.40' ] ) ] ] ) );

		$this->assertSame( '12.40', $result['price']['feed_price'] );
		$this->assertSame( '10.00', $result['price']['computed'] );
		$this->assertTrue( $result['price']['changed_by_filter'] );
	}

	/**
	 * Kind: logic. The same feed and computed price: not changed by a filter.
	 */
	public function test_equal_prices_are_not_changed_by_filter(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->entry_result() );

		$this->assertSame( '10.00', $result['price']['feed_price'] );
		$this->assertFalse( $result['price']['changed_by_filter'] );
	}

	/**
	 * Kind: logic. A product with no node has no feed values, and nothing to compare.
	 */
	public function test_no_node_means_null_feed_values_and_no_change_flag(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->out() );

		$this->assertNull( $result['price']['feed_price'] );
		$this->assertFalse( $result['price']['changed_by_filter'] );
		$this->assertNull( $result['availability']['feed_availability'] );
		$this->assertNull( $result['feed_quantity'] );
	}

	/**
	 * Kind: logic. Availability and quantity come from the node, with the checks' own fields kept.
	 */
	public function test_availability_and_quantity_come_from_the_node(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->entry_result( [ 'entries' => [ $this->simple_node( 7, [ 'availability' => 'late', 'quantity' => '4' ] ) ] ] ) );

		$this->assertSame( 'late', $result['availability']['feed_availability'] );
		$this->assertSame( 'default_setting', $result['availability']['source'] );
		$this->assertSame( '1', $result['availability']['value'] );
		$this->assertSame( '4', $result['feed_quantity'] );
	}

	/**
	 * Kind: logic. A variation inside a size group reads its own item of variations[], not the group's values.
	 */
	public function test_variation_in_a_size_group_reads_its_own_variations_item(): void {

		$this->variable_product();
		$this->variation();
		$group = [
			'id'             => 20,
			'name'           => 'Shirt',
			'price_with_vat' => '9.00',
			'quantity'       => '15',
			'variations'     => [
				[ 'variationid' => 22, 'price_with_vat' => '9.00', 'availability' => 'other', 'quantity' => '5' ],
				[ 'variationid' => 21, 'price_with_vat' => '11.00', 'availability' => 'mine', 'quantity' => '10' ],
			],
		];

		$result = $this->explain( 21, $this->entry_result( [ 'product_id' => 21, 'parent_id' => 20, 'type' => 'variation', 'entries' => [ $group ] ] ) );

		$this->assertSame( '11.00', $result['price']['feed_price'] );
		$this->assertSame( 'mine', $result['availability']['feed_availability'] );
		$this->assertSame( '10', $result['feed_quantity'] );
		$this->assertTrue( $result['in_feed'] );
	}

	/**
	 * Kind: logic. A product edited after the last generation is flagged, one edited before it is not.
	 */
	public function test_changed_since_last_generation(): void {

		// never generated (last run 0), or no modification date: not changed
		$this->last_run = 0;
		$this->simple_product( 7, [ 'date_modified' => 1800000000 ] );
		$never          = $this->explain( 7, $this->entry_result( [ 'last_generation' => null ] ) );
		$this->entry    = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$this->last_run = self::LAST_RUN;
		$this->simple_product( 7, [ 'date_modified' => null ] );
		$no_date     = $this->explain( 7, $this->entry_result() );
		$this->entry = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$this->assertFalse( $never['changed_since_last_generation'] );
		$this->assertFalse( $no_date['changed_since_last_generation'] );


		$this->simple_product( 7, [ 'date_modified' => self::LAST_RUN + 60 ] );
		$after = $this->explain( 7, $this->entry_result() );

		$this->entry     = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$this->simple_product( 7, [ 'date_modified' => self::LAST_RUN - 60 ] );
		$before = $this->explain( 7, $this->entry_result() );

		$this->assertTrue( $after['changed_since_last_generation'] );
		$this->assertFalse( $before['changed_since_last_generation'] );
	}

	/**
	 * Kind: regression. The 1.0.x text in the option is read as never generated: no product is flagged as changed.
	 */
	public function test_changed_since_last_generation_ignores_the_1_0_x_text(): void {

		$this->last_run = '15/12/2024 10:00:00';
		$this->simple_product( 7, [ 'date_modified' => 1800000000 ] );

		$result = $this->explain( 7, $this->entry_result( [ 'last_generation' => null ] ) );

		$this->assertFalse( $result['changed_since_last_generation'] );
	}

	/**
	 * Kind: logic. The entry's errors come back unchanged, the very same object.
	 *
	 * @dataProvider provide_entry_errors
	 */
	public function test_entry_errors_are_passed_on_unchanged( string $code, bool $product_exists ): void {

		if ( $product_exists ) {
			$this->simple_product();
		}
		$error = new WP_Error( $code, 'm' );

		$result = $this->explain( $product_exists ? 7 : 999, $error );

		$this->assertSame( $error, $result );
	}

	public static function provide_entry_errors(): array {
		return [
			'not found'           => [ 'dicha_skroutz_feed_product_not_found', false ],
			'too large'           => [ 'dicha_skroutz_feed_product_too_large', true ],
			'preview unavailable' => [ 'dicha_skroutz_feed_preview_unavailable', true ],
		];
	}

	/**
	 * Kind: logic. At most 30 reasons are returned.
	 */
	public function test_reasons_are_capped_at_30(): void {

		$this->variable_product();
		$skipped = [];
		for ( $i = 1; $i <= 40; $i++ ) {
			$skipped[] = $this->item( 100 + $i, 'x' . $i, 'node_error_' . $i );
		}

		$result = $this->explain( 20, $this->entry_result( [ 'product_id' => 20, 'type' => 'variable', 'in_feed' => false, 'entries' => [], 'skipped' => $skipped ] ) );

		$this->assertCount( 30, $result['reasons'] );
	}

	/**
	 * Kind: regression. The checks write "10" and the feed "10.00": the same amount is not a change by a filter.
	 */
	public function test_same_amount_in_other_notation_is_not_changed_by_filter(): void {

		$this->simple_product();
		$this->checks->shouldReceive( 'price' )->andReturn( $this->price( '10' ) );

		$result = $this->explain( 7, $this->entry_result() );

		$this->assertFalse( $result['price']['changed_by_filter'] );
	}

	/**
	 * Kind: regression. A variable product asked has no price of its own in the feed: no feed price, no change flag.
	 */
	public function test_variable_product_has_no_feed_price_and_no_change_flag(): void {

		$this->variable_product();
		$this->checks->shouldReceive( 'price' )->andReturn( $this->price( '10.00' ) );

		$result = $this->explain( 20, $this->entry_result( [ 'product_id' => 20, 'type' => 'variable', 'entries' => [ $this->simple_node( 21, [ 'price_with_vat' => '14.00' ] ) ] ] ) );

		$this->assertNull( $result['price']['feed_price'] );
		$this->assertFalse( $result['price']['changed_by_filter'] );
	}

	/**
	 * Kind: logic. The warnings of the entry are returned unchanged and never change the verdict or the reasons.
	 */
	public function test_warnings_are_returned_unchanged_and_change_nothing_else(): void {

		$this->simple_product();
		$warnings = [ [ 'rule' => 'ean.digits', 'section' => 'ean', 'field' => 'ean', 'message' => 'm', 'value' => 'x', 'count' => 1, 'ids' => [ '7' ] ] ];

		$plain = $this->explain( 7, $this->entry_result() );
		$other = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$other->shouldReceive( 'for_product' )->andReturn( $this->entry_result( [ 'warnings' => $warnings ] ) );
		$with = ( new Dicha_Skroutz_Feed_Product_Explainer( $other, $this->checks ) )->explain( 7 );

		$this->assertSame( $warnings, $with['warnings'] );
		$this->assertSame( [], $plain['warnings'] );
		$this->assertSame( $plain['verdict'], $with['verdict'] );
		$this->assertSame( $plain['reasons'], $with['reasons'] );
	}

	/**
	 * Kind: logic. A product that is not in the feed has no warnings.
	 */
	public function test_product_not_in_feed_has_no_warnings(): void {

		$this->simple_product();

		$result = $this->explain( 7, $this->entry_result( [ 'in_feed' => false, 'in_query' => false, 'entries' => [], 'product_entries_count' => 0 ] ) );

		$this->assertSame( [], $result['warnings'] );
		$this->assertSame( 'not_in_feed', $result['verdict'] );
	}
}
