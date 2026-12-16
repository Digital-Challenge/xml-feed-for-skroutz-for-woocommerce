<?php
/**
 * Tests for the attribute rules of the feed (spec 020, requirements 2 to 6): which variations reach Skroutz.
 */

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';

class AttributesTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'sanitize_title' )->alias( 'rawurlencode' );
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wc_product_attributes'] );
		parent::tear_down();
	}

	/**
	 * Kind: logic. prefix() keeps keys and empty entries and never doubles pa_.
	 */
	public function test_prefix_keeps_keys_and_empty_entries_and_never_doubles(): void {
		$this->assertSame(
			[
				0 => 'pa_size',
				1 => '',
				2 => 'pa_color',
			],
			Dicha_Skroutz_Feed_Attributes::prefix( [ 0 => 'size', 1 => '', 2 => 'pa_color' ] )
		);
		$this->assertSame( 'pa_season', Dicha_Skroutz_Feed_Attributes::taxonomy( 'pa_season' ) );
		$this->assertSame( 'pa_season', Dicha_Skroutz_Feed_Attributes::taxonomy( 'season' ) );
	}

	/**
	 * Kind: logic. original_slugs() maps the sanitized key to the registered taxonomy and skips custom (id 0) attributes.
	 */
	public function test_original_slugs_maps_a_greek_attribute_and_skips_id_zero(): void {
		$GLOBALS['wc_product_attributes'] = [
			'pa_μέγεθος' => (object) [
				'attribute_id'   => 3,
				'attribute_name' => 'μέγεθος',
			],
			'pa_color'   => (object) [
				'attribute_id'   => 4,
				'attribute_name' => 'color',
			],
			'pa_zero'    => (object) [
				'attribute_id'   => 0,
				'attribute_name' => 'zero',
			],
			'pa_none'    => (object) [ 'attribute_name' => 'none' ],
		];

		$this->assertSame(
			[
				'pa_' . rawurlencode( 'μέγεθος' ) => 'pa_μέγεθος',
				'pa_color'                        => 'pa_color',
			],
			Dicha_Skroutz_Feed_Attributes::original_slugs()
		);
	}

	/**
	 * Kind: logic. A missing global gives an empty map.
	 */
	public function test_original_slugs_without_the_global_is_empty(): void {
		$this->assertSame( [], Dicha_Skroutz_Feed_Attributes::original_slugs() );
	}

	/**
	 * Kind: logic. A product in a no-variations category has no size attributes; the filter gets the four
	 * arguments and its answer wins.
	 */
	public function test_size_attributes_for_product_follows_the_category_and_the_filter(): void {
		$options = [
			'size'                      => [ 'pa_size' ],
			'cats_with_no_vars_support' => [ 5 ],
		];

		$plain = new WC_Product( [ 'category_ids' => [ 1 ] ] );
		$this->assertSame( [ 'pa_size' ], Dicha_Skroutz_Feed_Attributes::size_attributes_for_product( $plain, $options, 'skroutz' ) );

		$blocked = new WC_Product( [ 'category_ids' => [ 5 ] ] );
		$this->assertSame( [], Dicha_Skroutz_Feed_Attributes::size_attributes_for_product( $blocked, $options, 'skroutz' ) );

		Filters\expectApplied( 'dicha_skroutz_feed_size_vars_atts_for_product' )
			->once()
			->with( [], $blocked, [ 'pa_size' ], 'bestprice' )
			->andReturn( [ 'pa_other' ] );
		$this->assertSame( [ 'pa_other' ], Dicha_Skroutz_Feed_Attributes::size_attributes_for_product( $blocked, $options, 'bestprice' ) );
	}

	/**
	 * Kind: logic. "Any" is an empty value ('' and '0'), a Greek key is mapped, an empty attribute that is
	 * neither size nor colour is ignored, and a variation with values gives [].
	 */
	public function test_any_size_or_color_rule(): void {
		$greek = 'pa_' . rawurlencode( 'μέγεθος' );
		$map   = [ $greek => 'pa_μέγεθος' ];

		$this->assertSame(
			[ 'pa_μέγεθος' ],
			Dicha_Skroutz_Feed_Attributes::any_size_or_color(
				[
					$greek        => '',
					'pa_color'    => 'red',
					'pa_material' => '',
				],
				[ 'pa_μέγεθος' ],
				[ 'pa_color' ],
				$map
			)
		);
		$this->assertSame(
			[ 'pa_size', 'pa_color' ],
			Dicha_Skroutz_Feed_Attributes::any_size_or_color( [ 'pa_size' => '0', 'pa_color' => '' ], [ 'pa_size' ], [ 'pa_color' ], [] )
		);
		$this->assertSame(
			[],
			Dicha_Skroutz_Feed_Attributes::any_size_or_color( [ 'pa_size' => 'm', 'pa_color' => 'red', 'pa_material' => '' ], [ 'pa_size' ], [ 'pa_color' ], [] )
		);
	}

	/**
	 * Kind: logic. labels() decodes the stored label, skips a row without one and reads WooCommerce on each call.
	 */
	public function test_labels_decode_skip_a_broken_row_and_keep_no_cache(): void {
		$calls = 0;
		Functions\when( 'wp_specialchars_decode' )->alias( 'htmlspecialchars_decode' );
		Functions\when( 'wc_get_attribute_taxonomies' )->alias(
			function () use ( &$calls ) {
				++$calls;

				return [
					(object) [
						'attribute_name'  => 'yliko',
						'attribute_label' => 'Dolce &amp; G',
					],
					(object) [ 'attribute_name' => 'broken' ],
					(object) [
						'attribute_name'  => 'tom',
						'attribute_label' => 'Tom&#039;s',
					],
				];
			}
		);

		$expected = [
			'yliko' => 'Dolce & G',
			'tom'   => "Tom's",
		];
		$this->assertSame( $expected, Dicha_Skroutz_Feed_Attributes::labels() );
		$this->assertSame( $expected, Dicha_Skroutz_Feed_Attributes::labels() );
		$this->assertSame( 2, $calls );
	}

	/**
	 * Kind: logic. term_names() gives slug => decoded name in WooCommerce's order, and [] without terms.
	 */
	public function test_term_names_gives_slug_to_decoded_name_in_order(): void {
		Functions\when( 'wp_specialchars_decode' )->alias( 'htmlspecialchars_decode' );
		Functions\when( 'wc_get_object_terms' )->alias(
			static function ( $id, $taxonomy ) {
				return 'pa_yliko' === $taxonomy ? [
					(object) [
						'slug' => 'xylo',
						'name' => 'Ξύλο',
					],
					(object) [
						'slug' => 'metallo',
						'name' => 'A &amp; B',
					],
				] : [];
			}
		);

		$this->assertSame(
			[
				'xylo'    => 'Ξύλο',
				'metallo' => 'A & B',
			],
			Dicha_Skroutz_Feed_Attributes::term_names( 5, 'pa_yliko' )
		);
		$this->assertSame( [], Dicha_Skroutz_Feed_Attributes::term_names( 5, 'pa_none' ) );
	}
}
