<?php
/**
 * Tests for Dicha_Skroutz_Feed_Product_Entry: the entry of one product, with the creator faked.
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
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-entry.php';

class ProductEntryTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Products wc_get_product() knows, by id.
	 *
	 * @var array<int, WC_Product>
	 */
	private array $products = [];

	/**
	 * The id lists of each _prime_post_caches() call.
	 *
	 * @var array[]
	 */
	private array $primed = [];

	/**
	 * The term-cache argument of each _prime_post_caches() call.
	 *
	 * @var bool[]
	 */
	private array $primed_terms = [];

	/**
	 * Stored meta by post id and key; it wins over what the stub derives from the fake product.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $meta = [];

	/**
	 * Whether wp_using_ext_object_cache() answers true.
	 */
	private bool $ext_cache = false;

	/**
	 * Attachment id => [ url, width, height ] that the stubs of the attachment functions know.
	 *
	 * @var array<int, array>
	 */
	private array $attachments = [];

	/**
	 * What happened, in order: "prime", "metadata" or "creator".
	 *
	 * @var string[]
	 */
	private array $log = [];

	/**
	 * @var \Mockery\MockInterface
	 */
	private $creator;

	protected function set_up(): void {
		parent::set_up();

		$this->products     = [];
		$this->primed       = [];
		$this->primed_terms = [];
		$this->meta         = [];
		$this->ext_cache    = false;
		$this->attachments  = [];
		$this->log          = [];
		$this->creator      = Mockery::mock( Dicha_Skroutz_Feed_Creator::class );

		Functions\when( 'is_wp_error' )->alias(
			function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'wc_get_product' )->alias(
			function ( $id ) {
				return $this->products[ (int) $id ] ?? false;
			}
		);
		Functions\when( '_prime_post_caches' )->alias(
			function ( $ids, $update_term_cache = true ) {
				$this->log[]          = 'prime';
				$this->primed[]       = $ids;
				$this->primed_terms[] = $update_term_cache;
			}
		);
		Functions\when( 'wp_get_attachment_url' )->alias(
			function ( $id ) {
				return $this->attachments[ (int) $id ][0] ?? false;
			}
		);
		Functions\when( 'wp_get_attachment_metadata' )->alias(
			function ( $id ) {
				$this->log[] = 'metadata';
				return [
					'width'  => $this->attachments[ (int) $id ][1] ?? 0,
					'height' => $this->attachments[ (int) $id ][2] ?? 0,
				];
			}
		);
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'get_post_mime_type' )->justReturn( 'image/jpeg' );
		Functions\when( 'wp_using_ext_object_cache' )->alias(
			function () {
				return $this->ext_cache;
			}
		);
		Functions\when( 'get_post_meta' )->alias(
			function ( $id, $key = '' ) {
				$id = (int) $id;
				if ( isset( $this->meta[ $id ][ $key ] ) ) {
					return $this->meta[ $id ][ $key ];
				}
				if ( '_product_image_gallery' === $key ) {
					return implode( ',', $this->products[ $id ]->get_gallery_image_ids() );
				}
				return $this->products[ $id ]->get_image_id();
			}
		);
	}

	private function add( WC_Product $product ): WC_Product {
		$this->products[ $product->get_id() ] = $product;
		return $product;
	}

	/**
	 * A WP_Error with get_error_message(), which the stand-in of another test file lacks.
	 */
	private function error_with_message( string $code, string $message ): WP_Error {
		return new class( $code, $message ) extends WP_Error {
			public function get_error_message( $code = '' ) {
				return $this->message;
			}
		};
	}

	private function entry(): Dicha_Skroutz_Feed_Product_Entry {
		return new Dicha_Skroutz_Feed_Product_Entry( $this->creator );
	}

	/**
	 * Makes the faked creator return $nodes and $errors for any product.
	 */
	private function creator_returns( array $nodes, array $errors = [], bool $in_query = true ): void {
		$this->creator->shouldReceive( 'preview_product' )->once()->andReturn(
			[
				'in_query' => $in_query,
				'nodes'    => $nodes,
				'errors'   => $errors,
			]
		);
	}

	/**
	 * A parent 20 with variations 21 and 22, in one size group node.
	 */
	private function variable_with_group(): void {
		$this->add( new WC_Product_Variable( [ 'id' => 20, 'name' => 'Shirt', 'children' => [ 21, 22 ] ] ) );
		$this->add( new WC_Product_Variation( [ 'id' => 21, 'parent_id' => 20 ] ) );
		$this->add( new WC_Product_Variation( [ 'id' => 22, 'parent_id' => 20 ] ) );
		$this->add( new WC_Product_Variation( [ 'id' => 23, 'parent_id' => 20 ] ) );
	}

	private function group_node(): array {
		return [
			'id'         => '20-red',
			'name'       => 'Shirt',
			'variations' => [
				[ 'variationid' => 21, 'size' => 'S' ],
				[ 'variationid' => 22, 'size' => 'M' ],
			],
		];
	}

	/**
	 * Kind: logic. Control characters become spaces, values are trimmed, empty values are left out, the key order stays.
	 */
	public function test_format_node_cleans_values(): void {

		$node = Dicha_Skroutz_Feed_Product_Entry::format_node(
			[
				'id'    => 7,
				'name'  => "  A\x00B\x1FC\x7F ",
				'empty' => '',
				'none'  => null,
				'price' => 10.5,
			]
		);

		$this->assertSame(
			[
				'id'    => '7',
				'name'  => 'A B C',
				'price' => '10.5',
			],
			$node
		);
	}

	/**
	 * Kind: regression. The entry shows the text the feed writes: entities decoded (not in the description), the
	 * specifications only cleaned, as the creator and Specifications::write_xml() write them.
	 */
	public function test_format_node_decodes_entities_as_the_feed_writes_them(): void {

		$node = Dicha_Skroutz_Feed_Product_Entry::format_node(
			[
				'id'                  => 776,
				'name'                => 'Tom &amp; Jerry',
				'description'         => 'A &amp; B',
				'additional_imageurl' => [ 'https://shop.test/a.jpg?x=1&amp;y=2' ],
				'specifications'      => [ 'Υλικό' => 'X &amp; Y' ],
			]
		);

		$this->assertSame( 'Tom & Jerry', $node['name'] );
		$this->assertSame( 'A &amp; B', $node['description'] );
		$this->assertSame( [ 'https://shop.test/a.jpg?x=1&y=2' ], $node['additional_imageurl'] );
		$this->assertSame( [ 'Υλικό' => 'X &amp; Y' ], $node['specifications'] );
	}

	/**
	 * Kind: logic. The image list and the nested variations are treated the same way.
	 */
	public function test_format_node_cleans_image_list_and_nested_variations(): void {

		$node = Dicha_Skroutz_Feed_Product_Entry::format_node(
			[
				'additional_imageurl' => [ ' a.jpg ', '', "b\x01.jpg" ],
				'variations'          => [ [ 'variationid' => 21, 'size' => ' S ', 'x' => '' ] ],
			]
		);

		$this->assertSame( [ 'a.jpg', 'b .jpg' ], $node['additional_imageurl'] );
		$this->assertSame( [ [ 'variationid' => '21', 'size' => 'S' ] ], $node['variations'] );
	}

	/**
	 * Kind: logic. A description over 1000 characters is cut and flagged; a shorter one is left alone.
	 */
	public function test_format_node_cuts_description_at_1000_characters(): void {

		$long  = Dicha_Skroutz_Feed_Product_Entry::format_node( [ 'description' => str_repeat( 'α', 1001 ) ] );
		$short = Dicha_Skroutz_Feed_Product_Entry::format_node( [ 'description' => str_repeat( 'a', 1000 ) ] );

		$this->assertSame( 1000, mb_strlen( $long['description'] ) );
		$this->assertTrue( $long['description_truncated'] );
		$this->assertArrayNotHasKey( 'description_truncated', $short );
	}

	/**
	 * Kind: logic. An id that is no product, and a variation without a parent, are not found.
	 */
	public function test_unknown_id_and_orphan_variation_are_not_found(): void {

		$this->add( new WC_Product_Variation( [ 'id' => 5, 'parent_id' => 0 ] ) );
		$this->creator->shouldNotReceive( 'preview_product' );

		foreach ( [ 999, 5 ] as $id ) {
			$result = $this->entry()->for_product( $id );

			$this->assertInstanceOf( WP_Error::class, $result );
			$this->assertSame( 'dicha_skroutz_feed_product_not_found', $result->get_error_code() );
		}
	}

	/**
	 * Kind: regression. The 1.0.x text in the last-run option gives no last generation, not 1970.
	 */
	public function test_last_generation_is_null_for_the_1_0_x_text(): void {

		Functions\when( 'get_option' )->justReturn( '15/12/2024 10:00:00' );
		$this->variable_with_group();
		$this->creator_returns( [ $this->group_node() ] );

		$result = $this->entry()->for_product( 20 );

		$this->assertNull( $result['last_generation'] );
	}

	/**
	 * Kind: logic. A variation asked is located by the node id and by a variationid; the count is of the whole product.
	 */
	public function test_variation_is_located_and_counted_against_the_whole_product(): void {

		$this->variable_with_group();
		$this->creator_returns( [ $this->group_node(), [ 'id' => 22, 'name' => 'Direct' ] ] );

		$by_variationid = $this->entry()->for_product( 21 );

		$this->assertSame( 20, $by_variationid['parent_id'] );
		$this->assertSame( 2, $by_variationid['product_entries_count'] );
		$this->assertCount( 1, $by_variationid['entries'] );
		$this->assertTrue( $by_variationid['in_feed'] );

		$this->creator_returns( [ $this->group_node(), [ 'id' => 22, 'name' => 'Direct' ] ] );
		$by_id = $this->entry()->for_product( 22 );

		$this->assertCount( 2, $by_id['entries'] );
	}

	/**
	 * Kind: logic. A variation in no node is not in the feed, but the count still shows the product's nodes.
	 */
	public function test_variation_in_no_node_is_not_in_feed(): void {

		$this->variable_with_group();
		$this->creator_returns( [ $this->group_node() ] );

		$result = $this->entry()->for_product( 23 );

		$this->assertFalse( $result['in_feed'] );
		$this->assertSame( [], $result['entries'] );
		$this->assertSame( 1, $result['product_entries_count'] );
	}

	/**
	 * Kind: logic. At most 50 entries, 200 variations per entry and 50 skipped items; truncated says so.
	 */
	public function test_caps_and_truncated(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7 ] ) );
		$nodes = [];
		for ( $i = 1; $i <= 51; $i++ ) {
			$nodes[] = [ 'id' => $i ];
		}
		$this->creator_returns( $nodes );
		$result = $this->entry()->for_product( 7 );

		$this->assertCount( 50, $result['entries'] );
		$this->assertSame( 51, $result['product_entries_count'] );
		$this->assertTrue( $result['truncated'] );

		$variations = array_fill( 0, 201, [ 'variationid' => 1 ] );
		$this->creator_returns( [ [ 'id' => 1, 'variations' => $variations ] ] );
		$result = $this->entry()->for_product( 7 );

		$this->assertCount( 200, $result['entries'][0]['variations'] );
		$this->assertTrue( $result['truncated'] );

		$items = [];
		for ( $i = 1; $i <= 51; $i++ ) {
			$items[ $i ] = [ 'id' => $i, 'name' => 'N', 'errors' => [ $this->error_with_message( '40', 'Greek' ) ] ];
		}
		$this->creator_returns( [], $items );
		$result = $this->entry()->for_product( 7 );

		$this->assertCount( 50, $result['skipped'] );
		$this->assertTrue( $result['truncated'] );
		$this->assertSame( 'no_image', $result['skipped'][0]['errors'][0]['code'] );
		$this->assertSame( '40', $result['skipped'][0]['errors'][0]['feed_code'] );
	}

	/**
	 * Kind: logic. Within the caps nothing is flagged as truncated.
	 */
	public function test_within_caps_is_not_truncated(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7 ] ) );
		$this->creator_returns( [ [ 'id' => 7 ] ] );

		$this->assertFalse( $this->entry()->for_product( 7 )['truncated'] );
	}

	/**
	 * Kind: logic. An error item of a variation has no id of its own: the key is its id; an unknown code keeps the error's message.
	 */
	public function test_skipped_item_takes_key_as_id_and_unknown_code_keeps_message(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7 ] ) );
		$this->creator_returns( [], [ 22 => [ 'name' => 'V', 'errors' => [ $this->error_with_message( '90-1', 'Own message' ) ] ] ] );

		$item = $this->entry()->for_product( 7 )['skipped'][0];

		$this->assertSame( 22, $item['id'] );
		$this->assertSame( 'node_error', $item['errors'][0]['code'] );
		$this->assertSame( 'Own message', $item['errors'][0]['message'] );
	}

	/**
	 * Kind: logic. 1001 children are refused and the creator is not called.
	 */
	public function test_too_many_children_are_refused(): void {

		$this->add( new WC_Product_Variable( [ 'id' => 20, 'children' => range( 100, 1100 ) ] ) );
		$this->creator->shouldNotReceive( 'preview_product' );

		$result = $this->entry()->for_product( 20 );

		$this->assertSame( 'dicha_skroutz_feed_product_too_large', $result->get_error_code() );
		$this->assertSame( [], $this->primed );
	}

	/**
	 * Kind: logic. A grouped product (neither simple nor variable) is not in the query or the feed and the creator is not called.
	 */
	public function test_other_product_type_skips_the_creator(): void {

		$grouped = new class( [ 'id' => 9 ] ) extends WC_Product {
			protected $type = 'grouped';
		};
		$this->add( $grouped );
		$this->creator->shouldNotReceive( 'preview_product' );

		$result = $this->entry()->for_product( 9 );

		$this->assertFalse( $result['in_query'] );
		$this->assertFalse( $result['in_feed'] );
		$this->assertSame( [], $result['entries'] );
		$this->assertSame( 0, $result['product_entries_count'] );
	}

	/**
	 * Kind: logic. The scan window primes the product and the children in chunks of 200, then the unique images above 0 are primed once by image_sizes().
	 */
	public function test_children_and_images_are_primed_in_chunks(): void {

		$children = range( 100, 349 );
		$this->add( new WC_Product_Variable( [ 'id' => 20, 'children' => $children, 'image_id' => 5, 'gallery' => [ 6, 5, 0 ] ] ) );
		foreach ( $children as $child ) {
			$this->add( new WC_Product_Variation( [ 'id' => $child, 'parent_id' => 20, 'image_id' => $child % 2 ? 0 : 7 ] ) );
		}
		$this->creator_returns( [] );

		$this->entry()->for_product( 20 );

		$this->assertSame( [ 20 ], $this->primed[0] );
		$this->assertCount( 200, $this->primed[1] );
		$this->assertCount( 50, $this->primed[2] );
		$this->assertSame( [ 5, 7, 6 ], $this->primed[3] );
		$this->assertCount( 4, $this->primed );
		// The variation data store reads the shipping class term of each variation: the products and children are primed with their terms, the images are not.
		$this->assertSame( [ true, true, true, false ], $this->primed_terms );
	}

	/**
	 * Kind: regression. The images the feed reads through the getters are kept when the stored meta differs.
	 */
	public function test_getter_images_are_primed_besides_the_stored_ones(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7, 'image_id' => 9 ] ) );
		$this->meta[7] = [
			'_thumbnail_id'          => '5',
			'_product_image_gallery' => '',
		];
		$this->creator_returns( [] );

		$this->entry()->for_product( 7 );

		$this->assertSame( [ 5, 9 ], end( $this->primed ) );
	}

	/**
	 * Kind: regression. A site whose object cache the preview would empty is refused before the children are primed.
	 */
	public function test_refusal_of_the_preview_primes_nothing(): void {

		$this->add( new WC_Product_Variable( [ 'id' => 20, 'children' => [ 21, 22 ] ] ) );
		$this->ext_cache = true;
		Functions\when( 'wp_cache_supports' )->justReturn( false );
		$this->creator->shouldNotReceive( 'preview_product' );

		$result = $this->entry()->for_product( 20 );

		$this->assertSame( 'dicha_skroutz_feed_preview_unavailable', $result->get_error_code() );
		$this->assertSame( [], $this->primed );
	}

	/**
	 * Kind: logic. The creator's preview_unavailable error is returned unchanged.
	 */
	public function test_creator_error_is_passed_on_unchanged(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7 ] ) );
		$error = new WP_Error( 'dicha_skroutz_feed_preview_unavailable', 'x', [ 'status' => 503 ] );
		$this->creator->shouldReceive( 'preview_product' )->once()->andReturn( $error );

		$this->assertSame( $error, $this->entry()->for_product( 7 ) );
	}

	/**
	 * Kind: logic. The image sizes are read before the creator runs (its preview empties the caches), and the warnings come from the nodes.
	 */
	public function test_image_sizes_are_read_before_the_creator_and_give_warnings(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7, 'image_id' => 5 ] ) );
		$this->attachments[5] = [ 'https://example.com/a.jpg', 999, 800 ];
		$this->creator->shouldReceive( 'preview_product' )->once()->andReturnUsing(
			function () {
				$this->log[] = 'creator';
				return [
					'in_query' => true,
					'nodes'    => [ [ 'id' => 7, 'image' => 'https://example.com/a.jpg', 'ean' => 'fgdshgdfsd' ] ],
					'errors'   => [],
				];
			}
		);

		$warnings = $this->entry()->for_product( 7 )['warnings'];

		$this->assertGreaterThan( array_search( 'metadata', $this->log, true ), array_search( 'creator', $this->log, true ) );
		$rules = array_column( $warnings, 'rule' );
		$this->assertContains( 'image_link.min_size', $rules );
		$this->assertSame( 'fgdshgdfsd', $warnings[ array_search( 'ean.digits', $rules, true ) ]['value'] );
	}

	/**
	 * Kind: logic. A variation asked gets only the warnings of its own item, whatever the size group holds.
	 */
	public function test_variation_asked_gets_only_its_own_warnings(): void {

		$this->variable_with_group();
		$group                         = $this->group_node();
		$group['variations'][0]['ean'] = 'bad-one';
		$group['variations'][1]['ean'] = 'bad-two';
		$this->creator_returns( [ $group ] );

		$warnings = $this->entry()->for_product( 22 )['warnings'];

		$hits = array_values( array_filter( $warnings, fn( $warning ) => 'variation_ean.digits' === $warning['rule'] ) );
		$this->assertCount( 1, $hits );
		$this->assertSame( [ '22' ], $hits[0]['ids'] );
		$this->assertSame( 'bad-two', $hits[0]['value'] );
	}

	/**
	 * Kind: logic. A product that builds no node has no warnings.
	 */
	public function test_product_without_nodes_has_no_warnings(): void {

		$this->add( new WC_Product_Simple( [ 'id' => 7 ] ) );
		$this->add(
			new class( [ 'id' => 8 ] ) extends WC_Product {
				protected $type = 'grouped';
			}
		);
		$this->creator_returns( [] );

		$this->assertSame( [], $this->entry()->for_product( 7 )['warnings'] );
		$this->assertSame( [], $this->entry()->for_product( 8 )['warnings'] );
	}
}
