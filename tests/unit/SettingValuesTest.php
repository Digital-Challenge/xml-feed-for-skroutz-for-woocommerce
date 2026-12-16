<?php
/**
 * Tests for the values reader of the list settings (spec 011).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-setting-values.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';

class SettingValuesTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Terms: id => [ taxonomy, name, parent ].
	 *
	 * @var array<int, array>
	 */
	private array $terms = [];

	/**
	 * The args of every get_terms() call.
	 *
	 * @var array<int, array>
	 */
	private array $calls = [];

	/**
	 * Stored options.
	 *
	 * @var array<string, mixed>
	 */
	private array $options = [];

	protected function set_up(): void {
		parent::set_up();

		$this->terms   = [];
		$this->calls   = [];
		$this->options = [];

		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				return $this->options[ $name ] ?? $default;
			}
		);
		Functions\when( 'wp_specialchars_decode' )->alias(
			static function ( $text, $quotes = ENT_NOQUOTES ) {
				return htmlspecialchars_decode( $text, $quotes );
			}
		);
		Functions\when( 'get_terms' )->alias(
			function ( $args ) {
				$this->calls[] = $args;
				$rows          = [];
				foreach ( $this->terms as $id => $term ) {
					if ( $term[0] !== $args['taxonomy'] ) {
						continue;
					}
					if ( isset( $args['include'] ) && ! in_array( $id, $args['include'], true ) ) {
						continue;
					}
					if ( ! empty( $args['search'] ) && false === stripos( $term[1], $args['search'] ) ) {
						continue;
					}
					$rows[] = (object) [
						'term_id'  => $id,
						'taxonomy' => $term[0],
						'name'     => $term[1],
						'parent'   => $term[2],
					];
				}
				if ( isset( $args['offset'] ) ) {
					$rows = array_slice( $rows, $args['offset'], $args['number'] );
				}
				return $rows;
			}
		);
		Functions\when( 'wc_get_attribute_taxonomies' )->justReturn(
			[
				(object) [
					'attribute_name'  => 'color',
					'attribute_label' => 'Χρώμα',
				],
				(object) [
					'attribute_name'  => 'size',
					'attribute_label' => 'Size',
				],
			]
		);
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_cat', 'product_brand' ] );
	}

	private function reader(): Dicha_Skroutz_Feed_Setting_Values {
		return new Dicha_Skroutz_Feed_Setting_Values();
	}

	/**
	 * logic: stored ids are resolved with names decoded and paths, duplicates and missing ids handled.
	 */
	public function test_stored_categories_are_resolved(): void {
		$this->terms                                       = [
			10 => [ 'product_cat', 'Men', 0 ],
			15 => [ 'product_cat', 'Shoes &amp; Bags', 10 ],
		];
		$this->options['dicha_skroutz_feed_filter_categories'] = [ '15', '88', '15' ];

		$report = $this->reader()->report( 'filter_categories', '', [], 0, 0 );

		$this->assertSame(
			[
				[
					'value'  => '15',
					'name'   => 'Shoes & Bags',
					'path'   => 'Men > Shoes & Bags',
					'exists' => true,
				],
				[
					'value'  => '88',
					'name'   => null,
					'path'   => null,
					'exists' => false,
				],
			],
			$report['stored']
		);
		$this->assertSame( 2, $report['stored_count'] );
	}

	/**
	 * logic: only digit ids above 0 of the right taxonomy exist, and only they are sent to get_terms().
	 */
	public function test_invalid_ids_do_not_exist_and_are_not_queried(): void {
		$this->terms = [
			15 => [ 'product_cat', 'Shoes', 0 ],
			20 => [ 'product_tag', 'Sale', 0 ],
		];

		$report = $this->reader()->report( 'filter_categories', '', [ 'abc', '-15', '15.5', '20', '0', ' 15' ], 0, 0 );

		foreach ( $report['resolved'] as $item ) {
			$this->assertFalse( $item['exists'], $item['value'] );
		}
		$this->assertCount( 6, $report['resolved'] );
		$this->assertSame( [ 20 ], $this->calls[0]['include'] );
	}

	/**
	 * logic: every get_terms() carries the performance args, include and ancestor calls orderby none.
	 */
	public function test_every_query_carries_the_performance_args(): void {
		$this->terms = [
			1 => [ 'product_cat', 'Top', 0 ],
			2 => [ 'product_cat', 'Child', 1 ],
		];
		$this->options['dicha_skroutz_feed_filter_categories'] = [ '2' ];

		$this->reader()->report( 'filter_categories', '', [], 1, 1 );

		$this->assertCount( 3, $this->calls ); // Include, page, ancestors.
		foreach ( $this->calls as $args ) {
			$this->assertFalse( $args['hierarchical'] );
			$this->assertTrue( $args['suppress_filter'] );
			$this->assertFalse( $args['hide_empty'] );
			$this->assertFalse( $args['update_term_meta_cache'] );
		}
		$this->assertSame( 'none', $this->calls[0]['orderby'] );
		$this->assertSame( 'term_id', $this->calls[1]['orderby'] );
		$this->assertSame( 'none', $this->calls[2]['orderby'] );
	}

	/**
	 * logic: nothing to resolve runs no query, and top-level terms run no ancestor query.
	 */
	public function test_empty_lists_run_no_query(): void {
		$report = $this->reader()->report( 'filter_tags', '', [], 0, 0 );

		$this->assertSame( [], $this->calls );
		$this->assertSame( [], $report['stored'] );
		$this->assertSame( [], $report['resolved'] );
		$this->assertSame( [], $report['matches'] );

		$this->terms = [ 1 => [ 'product_cat', 'Top', 0 ] ];
		$this->reader()->report( 'filter_categories', '', [], 0, 5 );
		$this->assertCount( 1, $this->calls ); // The page only.
	}

	/**
	 * logic: 250 stored ids give 200 items and a count of 250.
	 */
	public function test_stored_is_capped(): void {
		$this->options['dicha_skroutz_feed_filter_tags'] = array_map( 'strval', range( 1, 250 ) );

		$report = $this->reader()->report( 'filter_tags', '', [], 0, 0 );

		$this->assertCount( 200, $report['stored'] );
		$this->assertSame( 250, $report['stored_count'] );
		$this->assertCount( 200, $this->calls[0]['include'] );
	}

	/**
	 * logic: paging with search, the search is HTML-escaped as stored.
	 */
	public function test_search_pages_and_escapes(): void {
		$this->terms = [
			1 => [ 'product_cat', 'Shoes &amp; Bags A', 0 ],
			2 => [ 'product_cat', 'Shoes &amp; Bags B', 0 ],
			3 => [ 'product_cat', 'Shoes &amp; Bags C', 0 ],
		];

		$first = $this->reader()->report( 'filter_categories', 'Shoes & Bags', [], 0, 2 );
		$this->assertCount( 2, $first['matches'] );
		$this->assertSame( 2, $first['next_offset'] );
		$this->assertSame( 'Shoes &amp; Bags', $this->calls[0]['search'] );
		$this->assertSame( 3, $this->calls[0]['number'] );

		$last = $this->reader()->report( 'filter_categories', 'Shoes & Bags', [], 2, 2 );
		$this->assertCount( 1, $last['matches'] );
		$this->assertNull( $last['next_offset'] );
	}

	/**
	 * logic: limit 0 runs no page query.
	 */
	public function test_limit_zero_runs_no_page_query(): void {
		$report = $this->reader()->report( 'filter_categories', 'x', [], 0, 0 );

		$this->assertSame( [], $report['matches'] );
		$this->assertSame( [], $this->calls );
	}

	/**
	 * logic: a parent loop ends and the path starts with an ellipsis.
	 */
	public function test_parent_loop_ends(): void {
		$this->terms = [
			1 => [ 'product_cat', 'A', 2 ],
			2 => [ 'product_cat', 'B', 1 ],
		];

		$report = $this->reader()->report( 'filter_categories', '', [ '1' ], 0, 0 );

		$this->assertSame( '… > B > A', $report['resolved'][0]['path'] );
	}

	/**
	 * logic: the brand taxonomy is a choice of the manufacturer only, and exists is decided by the choices.
	 */
	public function test_brand_choices_belong_to_manufacturer_and_title_only(): void {
		$this->options['dicha_skroutz_feed_color'] = [ 'pwb-brand', 'color' ];

		$manufacturer = $this->reader()->report( 'manufacturer', 'woocommerce', [], 0, 10 );
		$this->assertSame(
			[
				[
					'value'  => 'woo__product_brand',
					'name'   => 'WooCommerce Brands',
					'path'   => null,
					'exists' => true,
				],
			],
			$manufacturer['matches']
		);

		$color = $this->reader()->report( 'color', 'woocommerce', [], 0, 10 );
		$this->assertSame( [], $color['matches'] );
		$this->assertFalse( $color['stored'][0]['exists'] );
		$this->assertTrue( $color['stored'][1]['exists'] );
		$this->assertNull( $color['taxonomy'] );
		$this->assertSame( 'attribute_slug', $color['value_kind'] );
	}

	/**
	 * logic: the attribute search ignores case in names and slugs.
	 */
	public function test_attribute_search_ignores_case(): void {
		$by_label = $this->reader()->report( 'color', 'χρώμα', [], 0, 10 );
		$by_slug  = $this->reader()->report( 'size', 'SIZE', [], 0, 10 );

		$this->assertSame( 'color', $by_label['matches'][0]['value'] );
		$this->assertSame( 'size', $by_slug['matches'][0]['value'] );
	}

	/**
	 * logic: an optional field stores one attribute slug in the attribute key of its object, listed as stored; empty gives none.
	 */
	public function test_optional_field_stores_its_attribute_slug(): void {
		$this->options['dicha_skroutz_feed_season'] = [
			'source'    => 'attribute',
			'attribute' => 'color',
			'meta_key'  => '',
			'text'      => '',
		];

		$season = $this->reader()->report( 'season', '', [], 0, 10 );

		$this->assertSame( 'attribute_slug', $season['value_kind'] );
		$this->assertNull( $season['taxonomy'] );
		$this->assertSame( 1, $season['stored_count'] );
		$this->assertSame(
			[
				[
					'value'  => 'color',
					'name'   => 'Χρώμα',
					'path'   => null,
					'exists' => true,
				],
			],
			$season['stored']
		);

		$this->options['dicha_skroutz_feed_author'] = [
			'source'    => 'meta',
			'attribute' => '',
			'meta_key'  => 'x',
			'text'      => '',
		];
		$author                                     = $this->reader()->report( 'author', '', [], 0, 10 );
		$this->assertSame( [], $author['stored'] );
		$this->assertSame( 0, $author['stored_count'] );
	}

	/**
	 * logic: specifications lists each stored slug with its name, exists false for a deleted attribute.
	 */
	public function test_specifications_lists_its_slugs_with_names(): void {
		$this->options['dicha_skroutz_feed_specifications'] = [ 'color', 'gone' ];

		$report = $this->reader()->report( 'specifications', '', [], 0, 10 );

		$this->assertSame( 'attribute_slug', $report['value_kind'] );
		$this->assertNull( $report['taxonomy'] );
		$this->assertSame(
			[
				[
					'value'  => 'color',
					'name'   => 'Χρώμα',
					'path'   => null,
					'exists' => true,
				],
				[
					'value'  => 'gone',
					'name'   => null,
					'path'   => null,
					'exists' => false,
				],
			],
			$report['stored']
		);
	}

	/**
	 * logic: outlet stores one product tag id in its tag key, listed as stored with its name; empty gives none.
	 */
	public function test_outlet_stores_its_product_tag_id(): void {
		$this->terms                              = [ 80 => [ 'product_tag', 'myapodixi', 0 ] ];
		$this->options['dicha_skroutz_feed_outlet'] = [
			'source'    => 'tag',
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
			'tag'       => '80',
		];

		$outlet = $this->reader()->report( 'outlet', '', [], 0, 10 );

		$this->assertSame( 'term_id', $outlet['value_kind'] );
		$this->assertSame( 'product_tag', $outlet['taxonomy'] );
		$this->assertSame( 1, $outlet['stored_count'] );
		$this->assertSame(
			[
				[
					'value'  => '80',
					'name'   => 'myapodixi',
					'path'   => null,
					'exists' => true,
				],
			],
			$outlet['stored']
		);

		$this->options['dicha_skroutz_feed_outlet'] = [ 'source' => 'tag' ];
		$empty                                      = $this->reader()->report( 'outlet', '', [], 0, 10 );
		$this->assertSame( [], $empty['stored'] );
		$this->assertSame( 0, $empty['stored_count'] );
	}

	/**
	 * logic: an unknown setting is an error.
	 */
	public function test_unknown_setting_is_an_error(): void {
		$error = $this->reader()->report( 'cron_hours', '', [], 0, 10 );

		$this->assertInstanceOf( WP_Error::class, $error );
		$this->assertSame( 'dicha_skroutz_feed_unknown_setting', $error->code );
	}
}
