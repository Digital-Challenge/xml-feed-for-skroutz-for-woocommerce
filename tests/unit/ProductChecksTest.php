<?php
/**
 * Tests for Dicha_Skroutz_Feed_Product_Checks: why a product is or is not in the feed.
 */

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-data-helper.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-checks.php';

/**
 * The getters the checks read and the shared fake products leave out, taken from the same props.
 */
trait Dicha_Checks_Test_Getters {

	public function get_status() {
		return $this->props['status'] ?? 'publish';
	}

	public function get_catalog_visibility() {
		return $this->props['visibility'] ?? 'visible';
	}

	public function get_post_password() {
		return $this->props['password'] ?? '';
	}

	public function is_virtual() {
		return (bool) ( $this->props['virtual'] ?? false );
	}

	public function is_downloadable() {
		return (bool) ( $this->props['downloadable'] ?? false );
	}

	public function get_tag_ids( $context = 'view' ) {
		return $this->props['tag_ids'] ?? [];
	}
}

class Dicha_Checks_Test_Simple extends WC_Product_Simple {
	use Dicha_Checks_Test_Getters;
}

class Dicha_Checks_Test_Variable extends WC_Product_Variable {
	use Dicha_Checks_Test_Getters;
}

class Dicha_Checks_Test_Variation extends WC_Product_Variation {
	use Dicha_Checks_Test_Getters;
}

class ProductChecksTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Stored options by name.
	 *
	 * @var array
	 */
	private array $options = [];

	/**
	 * Creator options given to the checks as they are.
	 *
	 * @var array
	 */
	private array $extra = [];

	/**
	 * The term ids get_term() was asked for.
	 *
	 * @var int[]
	 */
	private array $terms_asked = [];

	protected function set_up(): void {
		parent::set_up();

		$this->options     = [];
		$this->extra       = [];
		$this->terms_asked = [];

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				return $this->options[ $name ] ?? $default;
			}
		);
		Functions\when( 'wc_string_to_bool' )->alias(
			function ( $value ) {
				return is_bool( $value ) ? $value : in_array( strtolower( (string) $value ), [ 'yes', 'true', '1' ], true );
			}
		);
		Functions\when( 'wc_format_decimal' )->alias(
			function ( $value ) {
				return (string) round( (float) $value, 2 );
			}
		);
		Functions\when( 'wc_get_price_including_tax' )->alias(
			function ( $product, $args = [] ) {
				return $args['price'] ?? (float) $product->get_price();
			}
		);
		Functions\when( 'get_ancestors' )->alias(
			function ( $id ) {
				return 11 === $id ? [ 5 ] : [];
			}
		);
		Functions\when( 'get_term' )->alias(
			function ( $id ) {
				$this->terms_asked[] = $id;
				return (object) [ 'name' => 'Term ' . $id ];
			}
		);
		Functions\when( 'get_post_meta' )->justReturn( '' );
		Functions\when( '__' )->returnArg();
	}

	private function checks( string $feed_type = 'skroutz' ): Dicha_Skroutz_Feed_Product_Checks {
		$map = [
			'dicha_skroutz_feed_include_backorders'    => 'include_backorders',
			'dicha_skroutz_feed_filter_categories'     => 'selected_cats',
			'dicha_skroutz_incl_excl_mode_categories'  => 'cats_incl_mode',
			'dicha_skroutz_feed_filter_tags'           => 'selected_tags',
			'dicha_skroutz_incl_excl_mode_tags'        => 'tags_incl_mode',
			'dicha_skroutz_feed_global_markup'         => 'global_markup',
			'dicha_skroutz_feed_availability'          => 'xml_availability',
			'dicha_skroutz_feed_size'                  => 'size',
			'dicha_skroutz_feed_color'                 => 'color',
		];
		$options = [];

		foreach ( $map as $name => $key ) {
			if ( isset( $this->options[ $name ] ) ) {
				$options[ $key ] = $this->options[ $name ];
			}
		}

		foreach ( [ 'size', 'color' ] as $key ) {
			$options[ $key ] = Dicha_Skroutz_Feed_Attributes::prefix( $options[ $key ] ?? [] );
		}

		return new Dicha_Skroutz_Feed_Product_Checks( $options + $this->extra, $feed_type );
	}

	/**
	 * The result of a check by id.
	 */
	private function find( array $items, string $id ): array {
		foreach ( $items as $item ) {
			if ( $item['id'] === $id ) {
				return $item;
			}
		}

		$this->fail( 'No check ' . $id );
	}

	private function simple( array $props = [] ): WC_Product {
		return new Dicha_Checks_Test_Simple( $props );
	}

	/**
	 * logic: each product check passes for a good product and fails for its own value.
	 */
	public function test_each_product_check_passes_and_fails(): void {
		$good = $this->checks()->product_checks( $this->simple( [ 'id' => 1 ] ) );

		$this->assertSame(
			[ 'type', 'status', 'catalog_visibility', 'password', 'virtual', 'downloadable', 'stock_status', 'category_filter', 'tag_filter' ],
			array_column( $good, 'id' )
		);
		$this->assertSame( [], array_filter( array_column( $good, 'pass' ), fn( $pass ) => ! $pass ) );

		$bad = [
			'status'             => [ 'status' => 'draft' ],
			'catalog_visibility' => [ 'visibility' => 'hidden' ],
			'password'           => [ 'password' => 'secret' ],
			'virtual'            => [ 'virtual' => true ],
			'downloadable'       => [ 'downloadable' => true ],
			'stock_status'       => [ 'stock_status' => 'outofstock' ],
		];

		foreach ( $bad as $id => $props ) {
			$items = $this->checks()->product_checks( $this->simple( $props ) );
			$this->assertFalse( $this->find( $items, $id )['pass'], $id );
		}

		$grouped = new class() extends Dicha_Checks_Test_Simple {
			protected $type = 'grouped';
		};
		$this->assertFalse( $this->find( $this->checks()->product_checks( $grouped ), 'type' )['pass'] );
	}

	/**
	 * logic: backorders pass the stock check only while "include backorders" is on.
	 */
	public function test_backorders_on_and_off(): void {
		$product = $this->simple( [ 'stock_status' => 'onbackorder' ] );

		$this->assertFalse( $this->find( $this->checks()->product_checks( $product ), 'stock_status' )['pass'] );

		$this->options['dicha_skroutz_feed_include_backorders'] = 'yes';

		$this->assertTrue( $this->find( $this->checks()->product_checks( $product ), 'stock_status' )['pass'] );
	}

	/**
	 * logic: a category matches through an ancestor, and exclude mode fails on a match.
	 */
	public function test_category_through_ancestor_and_exclude_mode(): void {
		$this->options['dicha_skroutz_feed_filter_categories']      = [ 5 ];
		$this->options['dicha_skroutz_incl_excl_mode_categories']   = 'yes';
		$product = $this->simple( [ 'category_ids' => [ 11 ] ] );

		$check = $this->find( $this->checks()->product_checks( $product ), 'category_filter' );
		$this->assertTrue( $check['pass'] );
		$this->assertSame( [ [ 'id' => 5, 'name' => 'Term 5' ] ], $check['detail']['terms'] );

		$this->options['dicha_skroutz_incl_excl_mode_categories'] = 'no';
		$this->assertFalse( $this->find( $this->checks()->product_checks( $product ), 'category_filter' )['pass'] );

		$other = $this->simple( [ 'category_ids' => [ 12 ] ] );
		$this->assertTrue( $this->find( $this->checks()->product_checks( $other ), 'category_filter' )['pass'] );
	}

	/**
	 * logic: tags are direct only, and a missing match fails in include mode.
	 */
	public function test_tag_filter_is_direct_only(): void {
		$this->options['dicha_skroutz_feed_filter_tags']        = [ 7 ];
		$this->options['dicha_skroutz_incl_excl_mode_tags']     = 'yes';

		$hit  = $this->simple( [ 'tag_ids' => [ 7 ] ] );
		$miss = $this->simple( [ 'tag_ids' => [ 8 ] ] );

		$this->assertTrue( $this->find( $this->checks()->product_checks( $hit ), 'tag_filter' )['pass'] );
		$this->assertFalse( $this->find( $this->checks()->product_checks( $miss ), 'tag_filter' )['pass'] );
	}

	/**
	 * logic: with 2000 selected categories only the product's matching terms are looked up and named.
	 */
	public function test_large_selection_names_only_matching_terms(): void {
		$this->options['dicha_skroutz_feed_filter_categories']    = range( 1000, 2999 );
		$this->options['dicha_skroutz_incl_excl_mode_categories'] = 'yes';

		$check = $this->find( $this->checks()->product_checks( $this->simple( [ 'category_ids' => [ 1500, 3, 4 ] ] ) ), 'category_filter' );

		$this->assertTrue( $check['pass'] );
		$this->assertSame( [ 1500 ], array_column( $check['detail']['terms'], 'id' ) );
		$this->assertSame( [ 1500 ], $this->terms_asked );
	}

	/**
	 * logic: the five variation checks, each failing on its own value.
	 */
	public function test_variation_checks(): void {
		$this->options['dicha_skroutz_feed_size'] = [ 'size' ];
		$parent = new Dicha_Checks_Test_Variable( [ 'id' => 1 ] );
		$items  = $this->checks()->variation_checks( new Dicha_Checks_Test_Variation( [ 'id' => 2, 'price' => '5', 'variation_attributes' => [ 'pa_size' => 'm' ] ] ), $parent );

		$this->assertSame( [], array_filter( array_column( $items, 'pass' ), fn( $pass ) => ! $pass ) );

		$bad = [
			'variation_status'    => [ 'status' => 'private', 'price' => '5' ],
			'variation_price'     => [ 'price' => '' ],
			'variation_stock'     => [ 'price' => '5', 'stock_status' => 'onbackorder' ],
			'variation_any_value' => [ 'price' => '5', 'variation_attributes' => [ 'pa_size' => '' ] ],
		];

		foreach ( $bad as $id => $props ) {
			$items = $this->checks()->variation_checks( new Dicha_Checks_Test_Variation( $props ), $parent );
			$this->assertFalse( $this->find( $items, $id )['pass'], $id );
		}

		// An empty value of an attribute that is neither size nor colour does not matter.
		$items = $this->checks()->variation_checks( new Dicha_Checks_Test_Variation( [ 'price' => '5', 'variation_attributes' => [ 'pa_other' => '' ] ] ), $parent );
		$this->assertTrue( $this->find( $items, 'variation_any_value' )['pass'] );
	}

	/**
	 * logic: the exclude filter fails the variation_filter check.
	 */
	public function test_variation_filter_fails_when_filter_excludes(): void {
		Filters\expectApplied( 'dicha_skroutz_feed_exclude_variation_from_xml' )->once()->andReturn( true );

		$items = $this->checks()->variation_checks( new Dicha_Checks_Test_Variation( [ 'price' => '5' ] ), new Dicha_Checks_Test_Variable() );

		$this->assertFalse( $this->find( $items, 'variation_filter' )['pass'] );
	}

	/**
	 * logic: the three price sources.
	 */
	public function test_price_sources(): void {
		$shop = $this->checks()->price( $this->simple( [ 'price' => '10' ] ) );
		$this->assertSame( 'shop_price', $shop['source'] );
		$this->assertSame( '10', $shop['computed'] );
		$this->assertNull( $shop['global_markup'] );

		$this->options['dicha_skroutz_feed_global_markup'] = '12.5';
		$markup = $this->checks()->price( $this->simple( [ 'price' => '10' ] ) );
		$this->assertSame( 'global_markup', $markup['source'] );
		$this->assertSame( '11.25', $markup['computed'] );
		$this->assertSame( '10', $markup['shop_price'] );
		$this->assertSame( '12.5', $markup['global_markup'] );

		$own = $this->checks()->price( $this->simple( [ 'price' => '10', 'meta' => [ 'dicha_skroutz_feed_price' => '8.5' ] ] ) );
		$this->assertSame( 'skroutz_price', $own['source'] );
		$this->assertSame( '8.5', $own['skroutz_price'] );
		$this->assertSame( '8.5', $own['computed'] );
	}

	/**
	 * regression: meta text that is not a number is a Skroutz price that computes to 0, as in the feed (error 30).
	 */
	public function test_price_non_numeric_skroutz_meta_follows_the_feed(): void {
		$price = $this->checks()->price( $this->simple( [ 'price' => '10', 'meta' => [ 'dicha_skroutz_feed_price' => 'abc' ] ] ) );

		if ( PHP_VERSION_ID < 80000 ) {
			// On PHP 7.4 max( 0.0, 'abc' ) is 0.0, so the feed and the explainer both use the shop price.
			$this->assertSame( 'shop_price', $price['source'] );
		} else {
			$this->assertSame( 'skroutz_price', $price['source'] );
			$this->assertSame( '0', $price['skroutz_price'] );
			$this->assertSame( '0', $price['computed'] );
		}

		$negative = $this->checks()->price( $this->simple( [ 'price' => '10', 'meta' => [ 'dicha_skroutz_feed_price' => '-3' ] ] ) );
		$this->assertSame( 'shop_price', $negative['source'] );
	}

	/**
	 * logic: availability from the product, its parent and the default; 5 is hidden; unknown is invalid.
	 */
	public function test_availability_sources(): void {
		$this->options['dicha_skroutz_feed_availability'] = '1';

		$default = $this->checks()->availability( $this->simple() );
		$this->assertSame( 'default_setting', $default['source'] );
		$this->assertSame( 'Άμεσα διαθέσιμο', $default['text'] );
		$this->assertTrue( $default['valid'] );

		$own = $this->checks()->availability( $this->simple( [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '2' ] ] ) );
		$this->assertSame( 'product', $own['source'] );
		$this->assertSame( '2', $own['value'] );

		Functions\when( 'get_post_meta' )->justReturn( '3' );
		$child = $this->checks()->availability( $this->simple( [ 'parent_id' => 9 ] ) );
		$this->assertSame( 'parent', $child['source'] );
		$this->assertSame( '3', $child['value'] );

		$hidden = $this->checks()->availability( $this->simple( [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '5' ] ] ) );
		$this->assertTrue( $hidden['hidden'] );

		$unknown = $this->checks()->availability( $this->simple( [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '99' ] ] ) );
		$this->assertFalse( $unknown['valid'] );
		$this->assertNull( $unknown['text'] );
	}

	/**
	 * A variation with the given attributes, checked against a parent.
	 */
	private function any_value_check( array $attributes, ?WC_Product_Variable $parent = null ): array {
		$items = $this->checks()->variation_checks(
			new Dicha_Checks_Test_Variation( [ 'price' => '5', 'variation_attributes' => $attributes ] ),
			$parent ? $parent : new Dicha_Checks_Test_Variable( [ 'id' => 1 ] )
		);

		return $this->find( $items, 'variation_any_value' );
	}

	/**
	 * regression: the availability reads the filtered meta key, as the feed does (C1).
	 */
	public function test_availability_reads_the_filtered_meta_key(): void {
		Filters\expectApplied( 'dicha_skroutz_feed_availability_meta_key' )->andReturn( 'my_key' );

		$result = $this->checks()->availability( $this->simple( [ 'meta' => [ 'my_key' => '2', 'dicha_skroutz_feed_custom_availability' => '3' ] ] ) );

		$this->assertSame( 'product', $result['source'] );
		$this->assertSame( '2', $result['value'] );
	}

	/**
	 * regression: a Greek size attribute left on "Any" fails the check, listed by its settings slug (C2a).
	 */
	public function test_greek_any_size_fails(): void {
		global $wc_product_attributes;
		$wc_product_attributes = [ 'pa_μέγεθος' => (object) [ 'attribute_id' => 3, 'attribute_name' => 'μέγεθος' ] ];
		Functions\when( 'sanitize_title' )->alias( 'rawurlencode' );
		$this->options['dicha_skroutz_feed_size'] = [ 'μέγεθος' ];

		$check = $this->any_value_check( [ 'pa_' . rawurlencode( 'μέγεθος' ) => '' ] );

		$this->assertFalse( $check['pass'] );
		$this->assertSame( [ 'pa_μέγεθος' ], $check['detail']['attributes'] );

		unset( $GLOBALS['wc_product_attributes'] );
	}

	/**
	 * regression: a no-variations category or the size filter lets an "Any" size pass (C2b).
	 */
	public function test_any_size_passes_for_no_variations_category_and_size_filter(): void {
		$this->options['dicha_skroutz_feed_size'] = [ 'size' ];
		$this->extra                             = [ 'cats_with_no_vars_support' => [ 4 ] ];
		$parent                                  = new Dicha_Checks_Test_Variable( [ 'id' => 1, 'category_ids' => [ 4 ] ] );

		$this->assertTrue( $this->any_value_check( [ 'pa_size' => '' ], $parent )['pass'] );

		$this->extra = [];
		Filters\expectApplied( 'dicha_skroutz_feed_size_vars_atts_for_product' )->andReturn( [] );

		$this->assertTrue( $this->any_value_check( [ 'pa_size' => '' ] )['pass'] );
	}

	/**
	 * regression: a size value of 0 fails the check, as the feed leaves the variation out (C2c).
	 */
	public function test_zero_size_value_fails(): void {
		$this->options['dicha_skroutz_feed_size'] = [ 'size' ];

		$this->assertFalse( $this->any_value_check( [ 'pa_size' => '0' ] )['pass'] );
	}

	/**
	 * regression: the filtered creator options reach the checks through for_feed() (C3).
	 */
	public function test_for_feed_uses_the_filtered_options(): void {
		Functions\when( 'wc_clean' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Filters\expectApplied( 'dicha_skroutz_feed_custom_options' )->andReturnUsing(
			function ( $options ) {
				$options['include_backorders'] = 'yes';
				return $options;
			}
		);

		$checks = Dicha_Skroutz_Feed_Product_Checks::for_feed( 'skroutz' );
		$item   = $this->find( $checks->product_checks( $this->simple( [ 'stock_status' => 'onbackorder' ] ) ), 'stock_status' );

		$this->assertTrue( $item['pass'] );
	}

	/**
	 * regression: the filters receive the feed type of the checks, not a fixed one (C4).
	 */
	public function test_filters_receive_the_feed_type_of_the_checks(): void {
		$seen_exclude = null;
		$seen_key     = null;
		Filters\expectApplied( 'dicha_skroutz_feed_exclude_variation_from_xml' )->andReturnUsing(
			function ( $excluded, $variation, $parent, $type ) use ( &$seen_exclude ) {
				$seen_exclude = $type;
				return $excluded;
			}
		);
		Filters\expectApplied( 'dicha_skroutz_feed_availability_meta_key' )->andReturnUsing(
			function ( $key, $type ) use ( &$seen_key ) {
				$seen_key = $type;
				return $key;
			}
		);

		$checks = $this->checks( 'bestprice' );
		$checks->variation_checks(
			new Dicha_Checks_Test_Variation( [ 'price' => '5', 'variation_attributes' => [] ] ),
			new Dicha_Checks_Test_Variable( [ 'id' => 1 ] )
		);
		$checks->availability( $this->simple() );

		$this->assertSame( 'bestprice', $seen_exclude );
		$this->assertSame( 'bestprice', $seen_key );
	}
}
