<?php
/**
 * Tests for the value source of the optional fields (spec 013, requirements 1 to 4; spec 014, requirements 1 to 3):
 * how a config is sanitized and how a product's value is read.
 */

use Brain\Monkey\Filters;

require_once dirname( __DIR__ ) . '/support/trait-field-stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';

class ValueSourceTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Field_Stubs;

	private const EMPTY_CONFIG = [
		'source'   => '',
		'attribute' => '',
		'meta_key' => '',
		'text'     => '',
	];

	protected function set_up(): void {
		parent::set_up();
		$this->stub_field_functions();
	}

	private function sanitize( $input, array $sources = [ '', 'attribute', 'meta' ], int $max_text = 100 ): array {
		return Dicha_Skroutz_Feed_Value_Source::sanitize( $input, $sources, $max_text );
	}

	private function source( array $config ): Dicha_Skroutz_Feed_Value_Source {
		return new Dicha_Skroutz_Feed_Value_Source( $config + self::EMPTY_CONFIG );
	}

	/**
	 * Kind: logic. A non-array input gives the four keys, in order, all empty.
	 */
	public function test_sanitize_of_a_non_array_gives_four_empty_strings(): void {
		foreach ( [ null, 'attribute', 5, false ] as $input ) {
			$this->assertSame( self::EMPTY_CONFIG, $this->sanitize( $input ) );
		}
	}

	/**
	 * Kind: logic. A missing key and a non-scalar key become an empty string.
	 */
	public function test_sanitize_gives_empty_for_missing_and_non_scalar_keys(): void {
		$result = $this->sanitize(
			[
				'source'   => 'meta',
				'meta_key' => [ 'nested' ],
				'text'     => new stdClass(),
			]
		);

		$this->assertSame(
			[
				'source'    => 'meta',
				'attribute' => '',
				'meta_key'  => '',
				'text'      => '',
			],
			$result
		);
	}

	/**
	 * Kind: logic. The form sends `attribute:<slug>` in `source`.
	 */
	public function test_sanitize_splits_the_form_shape_of_an_attribute(): void {
		$result = $this->sanitize( [ 'source' => 'attribute:yliko' ] );

		$this->assertSame( 'attribute', $result['source'] );
		$this->assertSame( 'yliko', $result['attribute'] );
	}

	/**
	 * Kind: logic. A source that is not allowed is dropped, including `text` where it is not a source.
	 */
	public function test_sanitize_drops_an_unknown_source_and_a_source_not_allowed(): void {
		$this->assertSame( '', $this->sanitize( [ 'source' => 'bogus' ] )['source'] );
		$this->assertSame( '', $this->sanitize( [ 'source' => 'text', 'text' => 'Greece' ] )['source'] );
		$this->assertSame( 'text', $this->sanitize( [ 'source' => 'text', 'text' => 'Greece' ], [ '', 'attribute', 'meta', 'text' ] )['source'] );
	}

	/**
	 * Kind: logic. `text` is emptied where `text` is not among the sources, whatever the chosen source.
	 */
	public function test_sanitize_empties_the_text_where_text_is_not_a_source(): void {
		$result = $this->sanitize( [ 'source' => 'meta', 'meta_key' => 'k', 'text' => 'Greece' ] );

		$this->assertSame( '', $result['text'] );
		$this->assertSame( 'k', $result['meta_key'] );
	}

	/**
	 * Kind: logic. attribute and meta_key are cut at 255 characters, the text at the max, counted in characters.
	 */
	public function test_sanitize_cuts_at_255_and_at_the_max_in_characters(): void {
		$result = $this->sanitize(
			[
				'source'    => 'text',
				'attribute' => str_repeat( 'ά', 300 ),
				'meta_key'  => str_repeat( 'ή', 300 ),
				'text'      => str_repeat( 'Ελ', 300 ),
			],
			[ '', 'attribute', 'meta', 'text' ],
			100
		);

		$this->assertSame( 255, mb_strlen( $result['attribute'] ) );
		$this->assertSame( 255, mb_strlen( $result['meta_key'] ) );
		$this->assertSame( 100, mb_strlen( $result['text'] ) );
		$this->assertSame( mb_substr( str_repeat( 'Ελ', 300 ), 0, 100 ), $result['text'] );
	}

	/**
	 * Kind: logic. The text is cleaned like a text field (no tags).
	 */
	public function test_sanitize_cleans_the_text(): void {
		$result = $this->sanitize( [ 'source' => 'text', 'text' => '<b>Ελλάδα</b>' ], [ '', 'attribute', 'meta', 'text' ], 255 );

		$this->assertSame( 'Ελλάδα', $result['text'] );
	}

	/**
	 * Kind: logic. The inputs of an unused source are kept (the person may switch back).
	 */
	public function test_sanitize_keeps_the_inputs_of_an_unused_source(): void {
		$input = [
			'source'    => '',
			'attribute' => 'yliko',
			'meta_key'  => 'my_key',
			'text'      => 'Greece',
		];

		$this->assertSame( $input, $this->sanitize( $input, [ '', 'attribute', 'meta', 'text' ] ) );
	}

	/**
	 * Kind: logic. Sanitizing a sanitized config changes nothing.
	 */
	public function test_sanitize_is_idempotent(): void {
		$sources = [ '', 'attribute', 'meta', 'text' ];
		foreach (
			[
				[ 'source' => 'attribute:yliko', 'meta_key' => '  <i>k</i> ', 'text' => str_repeat( 'Ω', 400 ) ],
				[ 'source' => 'text', 'text' => 'Ελλάδα' ],
				[ 'source' => 'bogus' ],
				null,
			] as $input
		) {
			$once = $this->sanitize( $input, $sources, 255 );

			$this->assertSame( $once, $this->sanitize( $once, $sources, 255 ) );
		}
	}

	/**
	 * Kind: logic. The names of the terms are joined with a comma and decoded.
	 */
	public function test_read_attribute_joins_the_term_names_decoded(): void {
		$this->taxonomies[]                    = 'pa_yliko';
		$this->terms[370]['pa_yliko']          = [ 'Dolce &amp; Gabbana', 'Μέταλλο', 'Tom&#039;s' ];
		$product                               = $this->product_with_attributes( [ 'pa_yliko' => false ] );

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'yliko' ] )->read( $product );

		$this->assertSame( "Dolce & Gabbana, Μέταλλο, Tom's", $value );
		$this->assertSame( [ [ 370, 'pa_yliko', 'all' ] ], $this->term_calls );
	}

	/**
	 * Kind: logic. An attribute written with its pa_ prefix is the taxonomy as it is.
	 */
	public function test_read_attribute_accepts_a_pa_prefix(): void {
		$this->taxonomies[]           = 'pa_yliko';
		$this->terms[370]['pa_yliko'] = [ 'Ξύλο' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'pa_yliko' ] )
			->read( $this->product_with_attributes( [ 'pa_yliko' => false ] ) );

		$this->assertSame( 'Ξύλο', $value );
	}

	/**
	 * Kind: logic. A taxonomy that does not exist gives an empty value and no term query.
	 */
	public function test_read_attribute_of_a_missing_taxonomy_is_empty(): void {
		$this->terms[370]['pa_nope'] = [ 'x' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'nope' ] )
			->read( $this->product_with_attributes( [ 'pa_nope' => false ] ) );

		$this->assertSame( '', $value );
		$this->assertSame( [], $this->term_calls );
	}

	/**
	 * Kind: logic. A product without the attribute costs no term query.
	 */
	public function test_read_attribute_of_a_product_without_it_makes_no_term_query(): void {
		$this->taxonomies[]           = 'pa_yliko';
		$this->terms[370]['pa_yliko'] = [ 'Ξύλο' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'yliko' ] )
			->read( $this->product_with_attributes( [ 'pa_color' => false ] ) );

		$this->assertSame( '', $value );
		$this->assertSame( [], $this->term_calls );
	}

	/**
	 * Kind: logic. A custom (non taxonomy) product attribute of the same name is not read.
	 */
	public function test_read_attribute_ignores_a_non_taxonomy_attribute(): void {
		$this->taxonomies[] = 'pa_yliko';
		$product            = $this->make_product(
			'simple',
			[
				'id'         => 370,
				'attributes' => [ 'pa_yliko' => new WC_Product_Attribute( [ 'name' => 'pa_yliko', 'taxonomy' => false ] ) ],
			]
		);

		$this->assertSame( '', $this->source( [ 'source' => 'attribute', 'attribute' => 'yliko' ] )->read( $product ) );
		$this->assertSame( [], $this->term_calls );
	}

	/**
	 * Kind: logic. An attribute used for variations of a variable product gives an empty value.
	 */
	public function test_read_attribute_used_for_variations_on_a_variable_product_is_empty(): void {
		$this->taxonomies[]           = 'pa_color';
		$this->terms[776]['pa_color'] = [ 'Red', 'Blue' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'color' ] )
			->read( $this->product_with_attributes( [ 'pa_color' => true ], 'variable', 776 ) );

		$this->assertSame( '', $value );
		$this->assertSame( [], $this->term_calls );
	}

	/**
	 * Kind: logic. A variable product's attribute not used for variations is read.
	 */
	public function test_read_attribute_not_used_for_variations_on_a_variable_product_is_read(): void {
		$this->taxonomies[]           = 'pa_brand';
		$this->terms[776]['pa_brand'] = [ 'Eva Solo' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'brand' ] )
			->read( $this->product_with_attributes( [ 'pa_brand' => false ], 'variable', 776 ) );

		$this->assertSame( 'Eva Solo', $value );
	}

	/**
	 * Kind: logic. A taxonomy with a Greek name is found under its sanitize_title() key.
	 */
	public function test_read_attribute_finds_a_greek_taxonomy_under_its_sanitized_key(): void {
		$this->taxonomies[]             = 'pa_υλικό';
		$this->terms[370]['pa_υλικό']   = [ 'Ξύλο' ];

		$value = $this->source( [ 'source' => 'attribute', 'attribute' => 'υλικό' ] )
			->read( $this->product_with_attributes( [ 'pa_υλικό' => false ] ) );

		$this->assertSame( 'Ξύλο', $value );
	}

	/**
	 * Kind: logic. The custom field is read with get_post_meta(), also an internal key, never get_meta().
	 */
	public function test_read_meta_uses_get_post_meta_and_never_get_meta(): void {
		$this->post_meta[370]['_sku'] = 'SKU-1';

		$value = $this->source( [ 'source' => 'meta', 'meta_key' => '_sku' ] )->read( $this->product_without_get_meta() );

		$this->assertSame( 'SKU-1', $value );
		$this->assertSame( [ [ 370, '_sku', true ] ], $this->meta_calls );
	}

	/**
	 * Kind: logic. A scalar meta value is returned as a string.
	 */
	public function test_read_meta_scalar_as_string(): void {
		$this->post_meta[370]['k'] = 42;

		$this->assertSame( '42', $this->source( [ 'source' => 'meta', 'meta_key' => 'k' ] )->read( $this->product_with_attributes() ) );
	}

	/**
	 * Kind: logic. An array of scalars gives its non-empty items joined with a comma.
	 */
	public function test_read_meta_array_of_scalars_joins_the_non_empty_items(): void {
		$this->post_meta[370]['k'] = [ 'a', '', 'b', 3, null ];

		$this->assertSame( 'a, b, 3', $this->source( [ 'source' => 'meta', 'meta_key' => 'k' ] )->read( $this->product_with_attributes() ) );
	}

	/**
	 * Kind: logic. A nested array, an object and a missing value give an empty value.
	 */
	public function test_read_meta_of_anything_else_is_empty(): void {
		$source  = $this->source( [ 'source' => 'meta', 'meta_key' => 'k' ] );
		$product = $this->product_with_attributes();

		foreach ( [ [ 'a', [ 'b' ] ], new stdClass(), '' ] as $value ) {
			$this->post_meta[370]['k'] = $value;

			$this->assertSame( '', $source->read( $product ) );
		}
	}

	/**
	 * Kind: logic. An empty meta key reads nothing.
	 */
	public function test_read_meta_with_an_empty_key_reads_nothing(): void {
		$this->assertSame( '', $this->source( [ 'source' => 'meta', 'meta_key' => '' ] )->read( $this->product_with_attributes() ) );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. The value is trimmed and cut at 1,024 characters.
	 */
	public function test_read_trims_and_cuts_a_long_value_at_1024_characters(): void {
		$source  = $this->source( [ 'source' => 'meta', 'meta_key' => 'k' ] );
		$product = $this->product_with_attributes();

		$this->post_meta[370]['k'] = '  ' . str_repeat( 'ή', 2000 ) . '  ';
		$long                      = $source->read( $product );
		$this->post_meta[370]['k'] = "  Greece \n";

		$this->assertSame( 1024, mb_strlen( $long ) );
		$this->assertSame( str_repeat( 'ή', 1024 ), $long );
		$this->assertSame( 'Greece', $source->read( $product ) );
	}

	/**
	 * Kind: logic. The source `text` and no source read nothing, not even a product method.
	 */
	public function test_read_of_text_and_of_no_source_calls_nothing_on_the_product(): void {
		$product = $this->untouchable_product();

		$this->assertSame( '', $this->source( [ 'source' => 'text', 'text' => 'Ελλάδα' ] )->read( $product ) );
		$this->assertSame( '', $this->source( [ 'source' => '', 'attribute' => 'yliko', 'meta_key' => 'k' ] )->read( $product ) );
		$this->assertSame( [], $this->term_calls );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. text() gives the text for any source but none, and `''` for none.
	 */
	public function test_text_is_given_unless_the_source_is_none(): void {
		$this->assertSame( 'Ελλάδα', $this->source( [ 'source' => 'text', 'text' => 'Ελλάδα' ] )->text() );
		$this->assertSame( 'Ελλάδα', $this->source( [ 'source' => 'attribute', 'attribute' => 'brand', 'text' => 'Ελλάδα' ] )->text() );
		$this->assertSame( 'Ελλάδα', $this->source( [ 'source' => 'meta', 'meta_key' => 'k', 'text' => 'Ελλάδα' ] )->text() );
		$this->assertSame( '', $this->source( [ 'source' => '', 'text' => 'Ελλάδα' ] )->text() );
	}

	/**
	 * Kind: logic. source() and config() give back what the constructor got.
	 */
	public function test_source_and_config_give_back_the_config(): void {
		$config = [
			'source'    => 'meta',
			'attribute' => '',
			'meta_key'  => 'k',
			'text'      => '',
		];
		$source = new Dicha_Skroutz_Feed_Value_Source( $config );

		$this->assertSame( 'meta', $source->source() );
		$this->assertSame( $config, $source->config() );
	}

	private const TAG_SOURCES = [ '', 'tag', 'meta', 'plugin_field' ];

	/**
	 * Kind: logic. With `tag` among the sources the config has a fifth key, `tag`, after the four.
	 */
	public function test_sanitize_with_tag_among_the_sources_adds_the_tag_key(): void {
		$result = $this->sanitize( [ 'source' => 'tag', 'tag' => '80' ], self::TAG_SOURCES );

		$this->assertSame(
			[
				'source'    => 'tag',
				'attribute' => '',
				'meta_key'  => '',
				'text'      => '',
				'tag'       => '80',
			],
			$result
		);
	}

	/**
	 * Kind: logic. Without `tag` among the sources the config has exactly the four keys, so a stored 013 config is itself.
	 */
	public function test_sanitize_without_tag_among_the_sources_has_four_keys(): void {
		$stored = [
			'source'    => 'meta',
			'attribute' => '',
			'meta_key'  => 'k',
			'text'      => '',
		];

		$this->assertSame( $stored, $this->sanitize( $stored + [ 'tag' => '80' ], [ '', 'attribute', 'meta' ] ) );
		$this->assertSame( $stored, $this->sanitize( $stored, [ '', 'attribute', 'meta' ] ) );
	}

	/**
	 * Kind: logic. The tag is the absolute integer as a string; zero and a non-scalar are empty.
	 */
	public function test_sanitize_tag_is_absint_as_a_string(): void {
		foreach ( [ [ '80', '80' ], [ 80, '80' ], [ '-80', '80' ], [ ' 80 ', '80' ], [ '80abc', '80' ], [ '0', '' ], [ 0, '' ], [ 'abc', '' ], [ '', '' ], [ [ '80' ], '' ], [ new stdClass(), '' ], [ null, '' ] ] as [ $input, $expected ] ) {
			$this->assertSame( $expected, $this->sanitize( [ 'source' => 'tag', 'tag' => $input ], self::TAG_SOURCES )['tag'] );
		}
		$this->assertSame( '', $this->sanitize( [ 'source' => 'tag' ], self::TAG_SOURCES )['tag'] );
	}

	/**
	 * Kind: logic. The attribute is empty when `attribute` is not among the sources.
	 */
	public function test_sanitize_blanks_the_attribute_where_attribute_is_not_a_source(): void {
		$result = $this->sanitize( [ 'source' => 'meta', 'attribute' => 'yliko', 'meta_key' => 'k' ], self::TAG_SOURCES );

		$this->assertSame( '', $result['attribute'] );
		$this->assertSame( 'k', $result['meta_key'] );
		$this->assertSame( '', $this->sanitize( [ 'source' => 'attribute:yliko' ], self::TAG_SOURCES )['attribute'] );
	}

	/**
	 * Kind: logic. The form shape of a tag and a config with the new sources sanitize to themselves.
	 */
	public function test_sanitize_with_the_new_sources_is_idempotent(): void {
		foreach (
			[
				[ 'source' => 'tag', 'tag' => '80' ],
				[ 'source' => 'plugin_field', 'attribute' => 'x', 'tag' => '-5' ],
				[ 'source' => 'bogus', 'tag' => [ 1 ] ],
				null,
			] as $input
		) {
			$once = $this->sanitize( $input, self::TAG_SOURCES );

			$this->assertSame( $once, $this->sanitize( $once, self::TAG_SOURCES ) );
		}
		$this->assertSame( 'plugin_field', $this->sanitize( [ 'source' => 'plugin_field' ], self::TAG_SOURCES )['source'] );
	}

	private function tag_source( string $tag, string $plugin_meta_key = '' ): Dicha_Skroutz_Feed_Value_Source {
		return new Dicha_Skroutz_Feed_Value_Source( [ 'source' => 'tag', 'tag' => $tag ] + self::EMPTY_CONFIG, $plugin_meta_key );
	}

	/**
	 * Kind: logic. A product with the chosen tag reads `yes`, one without it reads empty.
	 */
	public function test_read_tag_is_yes_for_a_product_with_the_tag(): void {
		$source = $this->tag_source( '80' );

		$this->assertSame( 'yes', $source->read( $this->make_product( 'simple', [ 'id' => 370, 'tag_ids' => [ 12, 80 ] ] ) ) );
		$this->assertSame( '', $source->read( $this->make_product( 'simple', [ 'id' => 371, 'tag_ids' => [ 12, 81 ] ] ) ) );
		$this->assertSame( '', $source->read( $this->make_product( 'simple', [ 'id' => 372, 'tag_ids' => [] ] ) ) );
		$this->assertSame( 'yes', $source->read( $this->make_product( 'variable', [ 'id' => 776, 'tag_ids' => [ 80 ] ] ) ) );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. The tag of the Greek translation (WPML) matches too, the filter asked once per source.
	 */
	public function test_read_tag_matches_the_wpml_translation_id_and_asks_once(): void {
		Filters\expectApplied( 'wpml_object_id' )->once()->with( 80, 'product_tag', true, 'el' )->andReturn( 180 );
		$source = $this->tag_source( '80' );

		$this->assertSame( 'yes', $source->read( $this->make_product( 'simple', [ 'id' => 370, 'tag_ids' => [ 180 ] ] ) ) );
		$this->assertSame( 'yes', $source->read( $this->make_product( 'simple', [ 'id' => 371, 'tag_ids' => [ 80 ] ] ) ) );
		$this->assertSame( '', $source->read( $this->make_product( 'simple', [ 'id' => 372, 'tag_ids' => [ 81 ] ] ) ) );
	}

	/**
	 * Kind: logic. A variation never matches a tag, whatever its tag ids.
	 */
	public function test_read_tag_of_a_variation_is_empty(): void {
		$variation = $this->make_product( 'variation', [ 'id' => 786, 'parent_id' => 784, 'tag_ids' => [ 80 ] ] );

		$this->assertSame( '', $this->tag_source( '80' )->read( $variation ) );
	}

	/**
	 * Kind: logic. A tag source without a tag matches nothing and asks the product nothing.
	 */
	public function test_read_tag_without_a_tag_is_empty_and_calls_nothing_on_the_product(): void {
		$this->assertSame( '', $this->tag_source( '' )->read( $this->untouchable_product() ) );
	}

	/**
	 * Kind: logic. `plugin_field` reads the plugin's meta key, as `meta` reads its own.
	 */
	public function test_read_plugin_field_reads_the_plugin_meta_key(): void {
		$this->post_meta[370]['dicha_skroutz_feed_is_outlet'] = 'yes';
		$this->post_meta[370]['other']                        = 'no';
		$source = new Dicha_Skroutz_Feed_Value_Source( [ 'source' => 'plugin_field', 'meta_key' => 'other' ] + self::EMPTY_CONFIG, 'dicha_skroutz_feed_is_outlet' );

		$this->assertSame( 'yes', $source->read( $this->product_without_get_meta() ) );
		$this->assertSame( [ [ 370, 'dicha_skroutz_feed_is_outlet', true ] ], $this->meta_calls );
	}

	/**
	 * Kind: logic. `plugin_field` without a plugin meta key reads nothing.
	 */
	public function test_read_plugin_field_without_a_meta_key_is_empty(): void {
		$this->post_meta[370]['k'] = 'yes';
		$source                    = new Dicha_Skroutz_Feed_Value_Source( [ 'source' => 'plugin_field', 'meta_key' => 'k' ] + self::EMPTY_CONFIG );

		$this->assertSame( '', $source->read( $this->product_with_attributes() ) );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. `meta` and `plugin_field` read the variation given, by its own id.
	 */
	public function test_read_meta_and_plugin_field_read_the_variation_itself(): void {
		$this->post_meta[786]['dc_qa_outlet']                 = 'no';
		$this->post_meta[786]['dicha_skroutz_feed_is_outlet'] = 'yes';
		$this->post_meta[784]['dc_qa_outlet']                 = 'yes';
		$variation = $this->make_product( 'variation', [ 'id' => 786, 'parent_id' => 784 ] );

		$meta   = $this->source( [ 'source' => 'meta', 'meta_key' => 'dc_qa_outlet' ] );
		$plugin = new Dicha_Skroutz_Feed_Value_Source( [ 'source' => 'plugin_field' ] + self::EMPTY_CONFIG, 'dicha_skroutz_feed_is_outlet' );

		$this->assertSame( 'no', $meta->read( $variation ) );
		$this->assertSame( 'yes', $plugin->read( $variation ) );
		$this->assertSame( [ [ 786, 'dc_qa_outlet', true ], [ 786, 'dicha_skroutz_feed_is_outlet', true ] ], $this->meta_calls );
	}
}
