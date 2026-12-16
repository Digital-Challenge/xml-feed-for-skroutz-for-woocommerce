<?php
/**
 * Tests for the four optional fields (spec 013, requirements 5 to 8): the field table, the stored
 * configs and the values written to a product's node.
 */

require_once dirname( __DIR__ ) . '/support/trait-field-stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields-status.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';

class OptionalFieldsTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Field_Stubs;

	private const EMPTY_CONFIG = [
		'source'    => '',
		'attribute' => '',
		'meta_key'  => '',
		'text'      => '',
	];

	protected function set_up(): void {
		parent::set_up();
		$this->stub_field_functions();
	}

	private function config( array $values ): array {
		return array_replace( self::EMPTY_CONFIG, $values );
	}

	/**
	 * Kind: logic. The fields, in node order, with their options, limits and sources.
	 */
	public function test_fields_are_in_node_order_with_their_options_limits_and_sources(): void {
		$fields = Dicha_Skroutz_Feed_Optional_Fields::FIELDS;

		$this->assertSame( [ 'season', 'size_fit', 'author', 'country_of_origin', 'outlet', 'expiration_date' ], array_keys( $fields ) );
		$this->assertSame( 'dicha_skroutz_feed_season', $fields['season']['option'] );
		$this->assertSame( 'dicha_skroutz_feed_size_fit', $fields['size_fit']['option'] );
		$this->assertSame( 'dicha_skroutz_feed_author', $fields['author']['option'] );
		$this->assertSame( 'dicha_skroutz_feed_country_of_origin', $fields['country_of_origin']['option'] );
		$this->assertSame( 'dicha_skroutz_feed_outlet', $fields['outlet']['option'] );
		$this->assertSame( 'dicha_skroutz_feed_expiration_date', $fields['expiration_date']['option'] );
		$this->assertSame( [ 100, 100, 255, 255, 1, 255 ], array_column( $fields, 'max' ) );
		$this->assertSame( [ '', 'attribute', 'meta' ], $fields['season']['sources'] );
		$this->assertSame( [ '', 'attribute', 'meta' ], $fields['size_fit']['sources'] );
		$this->assertSame( [ '', 'attribute', 'meta' ], $fields['author']['sources'] );
		$this->assertSame( [ '', 'attribute', 'meta', 'text' ], $fields['country_of_origin']['sources'] );
		$this->assertSame( [ '', 'tag', 'meta', 'plugin_field' ], $fields['outlet']['sources'] );
		$this->assertSame( [ '', 'meta', 'plugin_field' ], $fields['expiration_date']['sources'] );
		$this->assertSame( [ false, false, false, false, true, true ], array_column( $fields, 'entry' ) );
		$this->assertSame( [ '', '', '', '', 'dicha_skroutz_feed_is_outlet', 'dicha_skroutz_feed_expiry_date' ], array_column( $fields, 'plugin_meta' ) );
	}

	/**
	 * Kind: logic. The two entry fields are kept in the configs but for_node() never returns them.
	 */
	public function test_for_node_never_returns_the_two_entry_fields(): void {
		$this->post_meta[370] = [ 'o' => 'yes', 'd' => '2027-05-30', 's' => 'SS26' ];
		$fields               = new Dicha_Skroutz_Feed_Optional_Fields(
			[
				'season'          => $this->config( [ 'source' => 'meta', 'meta_key' => 's' ] ),
				'outlet'          => $this->config( [ 'source' => 'meta', 'meta_key' => 'o' ] ) + [ 'tag' => '' ],
				'expiration_date' => $this->config( [ 'source' => 'meta', 'meta_key' => 'd' ] ),
			]
		);

		$this->assertSame( [ 'season' => 'SS26' ], $fields->for_node( $this->product_with_attributes() ) );
		$this->assertSame( 'meta', $fields->configs()['outlet']['source'] );
		$this->assertSame( 'meta', $fields->configs()['expiration_date']['source'] );
	}

	/**
	 * Kind: data. A stored config of the four fields of spec 013 sanitizes to itself with its four keys and no tag.
	 */
	public function test_a_stored_013_config_sanitizes_to_itself_with_four_keys(): void {
		$stored = $this->config( [ 'source' => 'attribute', 'attribute' => 'yliko' ] );

		foreach ( [ 'season', 'size_fit', 'author', 'country_of_origin' ] as $field ) {
			$once = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, $stored + [ 'tag' => '80' ] );

			$this->assertSame( $stored, $once, $field );
			$this->assertSame( $once, Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, $once ), $field );
		}
	}

	/**
	 * Kind: logic. Outlet has the fifth key `tag`, Expiration Date has four keys, both blank the attribute.
	 */
	public function test_outlet_has_the_tag_key_and_expiration_date_does_not(): void {
		$outlet = Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'outlet', [ 'source' => 'tag', 'tag' => '80', 'attribute' => 'x' ] );
		$date   = Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'expiration_date', [ 'source' => 'tag', 'tag' => '80' ] );

		$this->assertSame( $this->config( [ 'source' => 'tag' ] ) + [ 'tag' => '80' ], $outlet );
		$this->assertSame( self::EMPTY_CONFIG, $date );
	}

	/**
	 * Kind: logic. Season refuses the source `text`, Country keeps it.
	 */
	public function test_season_refuses_text_and_country_keeps_it(): void {
		$input = [ 'source' => 'text', 'text' => 'Ελλάδα' ];

		$season  = Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'season', $input );
		$country = Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'country_of_origin', $input );

		$this->assertSame( self::EMPTY_CONFIG, $season );
		$this->assertSame( $this->config( $input ), $country );
	}

	/**
	 * Kind: logic. The limit of the text is the field's: Country 255 characters.
	 */
	public function test_country_text_is_cut_at_255_characters(): void {
		$result = Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'country_of_origin', [ 'source' => 'text', 'text' => str_repeat( 'Ελ', 200 ) ] );

		$this->assertSame( 255, mb_strlen( $result['text'] ) );
	}

	/**
	 * Kind: logic. The form shape and the object shape give the same config.
	 */
	public function test_sanitize_takes_the_form_shape_and_the_object_shape(): void {
		$expected = $this->config( [ 'source' => 'attribute', 'attribute' => 'yliko' ] );

		$this->assertSame( $expected, Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'author', [ 'source' => 'attribute:yliko' ] ) );
		$this->assertSame( $expected, Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'author', [ 'source' => 'attribute', 'attribute' => 'yliko' ] ) );
	}

	/**
	 * Kind: logic. An unknown field gives four empty strings.
	 */
	public function test_sanitize_of_an_unknown_field_gives_four_empty_strings(): void {
		$this->assertSame( self::EMPTY_CONFIG, Dicha_Skroutz_Feed_Optional_Fields::sanitize( 'colour', [ 'source' => 'meta', 'meta_key' => 'k' ] ) );
	}

	/**
	 * Kind: logic. stored_configs() reads the four options and sanitizes each.
	 */
	public function test_stored_configs_reads_and_sanitizes_the_six_options(): void {
		$this->options['dicha_skroutz_feed_season']            = [ 'source' => 'attribute', 'attribute' => 'yliko' ];
		$this->options['dicha_skroutz_feed_author']            = [ 'source' => 'meta', 'meta_key' => 'dc_author' ];
		$this->options['dicha_skroutz_feed_country_of_origin'] = [ 'source' => 'text', 'text' => 'Ελλάδα' ];
		$this->options['dicha_skroutz_feed_outlet']            = [ 'source' => 'tag', 'tag' => '80' ];
		$this->options['dicha_skroutz_feed_expiration_date']   = [ 'source' => 'plugin_field' ];

		$configs = Dicha_Skroutz_Feed_Optional_Fields::stored_configs();

		$this->assertSame( [ 'season', 'size_fit', 'author', 'country_of_origin', 'outlet', 'expiration_date' ], array_keys( $configs ) );
		$this->assertSame( $this->config( [ 'source' => 'tag' ] ) + [ 'tag' => '80' ], $configs['outlet'] );
		$this->assertSame( $this->config( [ 'source' => 'plugin_field' ] ), $configs['expiration_date'] );
		$this->assertSame( $this->config( [ 'source' => 'attribute', 'attribute' => 'yliko' ] ), $configs['season'] );
		$this->assertSame( self::EMPTY_CONFIG, $configs['size_fit'] );
		$this->assertSame( $this->config( [ 'source' => 'meta', 'meta_key' => 'dc_author' ] ), $configs['author'] );
		$this->assertSame( $this->config( [ 'source' => 'text', 'text' => 'Ελλάδα' ] ), $configs['country_of_origin'] );
	}

	/**
	 * Kind: logic. Missing options and options of the wrong type give empty configs.
	 */
	public function test_stored_configs_of_missing_or_invalid_options_are_empty(): void {
		$this->options['dicha_skroutz_feed_size_fit'] = 'garbage';
		$this->options['dicha_skroutz_feed_season']   = [ 'source' => 'text', 'text' => 'x' ];

		$configs = Dicha_Skroutz_Feed_Optional_Fields::stored_configs();

		foreach ( [ 'season', 'size_fit', 'author', 'country_of_origin', 'expiration_date' ] as $field ) {
			$this->assertSame( self::EMPTY_CONFIG, $configs[ $field ] );
		}
		$this->assertSame( self::EMPTY_CONFIG + [ 'tag' => '' ], $configs['outlet'] );
	}

	/**
	 * Kind: logic. The constructor sanitizes the configs again (a filter may have changed them).
	 */
	public function test_constructor_sanitizes_the_configs_again(): void {
		$fields = new Dicha_Skroutz_Feed_Optional_Fields(
			[
				'season'            => [ 'source' => 'text', 'text' => 'SS26' ],
				'author'            => [ 'source' => 'attribute:writer' ],
				'country_of_origin' => [ 'source' => 'text', 'text' => str_repeat( 'Ω', 400 ) ],
			]
		);

		$configs = $fields->configs();

		$this->assertSame( self::EMPTY_CONFIG, $configs['season'] );
		$this->assertSame( $this->config( [ 'source' => 'attribute', 'attribute' => 'writer' ] ), $configs['author'] );
		$this->assertSame( 255, mb_strlen( $configs['country_of_origin']['text'] ) );
	}

	/**
	 * Kind: logic. Nothing set, or no configs at all, gives an empty array and touches no product method.
	 */
	public function test_for_node_with_nothing_set_is_empty_and_reads_nothing(): void {
		$product = $this->untouchable_product();

		$this->assertSame( [], ( new Dicha_Skroutz_Feed_Optional_Fields( [] ) )->for_node( $product ) );
		$this->assertSame( [], ( new Dicha_Skroutz_Feed_Optional_Fields( [ 'season' => self::EMPTY_CONFIG, 'country_of_origin' => 'bad' ] ) )->for_node( $product ) );
		$this->assertSame( [], ( new Dicha_Skroutz_Feed_Optional_Fields( Dicha_Skroutz_Feed_Optional_Fields::stored_configs() ) )->for_node( $product ) );
		$this->assertSame( [], $this->term_calls );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. The example of the spec: Season from an attribute, Country from the fixed text.
	 */
	public function test_for_node_gives_the_attribute_value_and_the_fixed_text(): void {
		$this->taxonomies[]           = 'pa_yliko';
		$this->terms[370]['pa_yliko'] = [ 'Μέταλλο', 'Ξύλο' ];
		$fields                       = new Dicha_Skroutz_Feed_Optional_Fields(
			[
				'season'            => $this->config( [ 'source' => 'attribute', 'attribute' => 'yliko' ] ),
				'country_of_origin' => $this->config( [ 'source' => 'text', 'text' => 'Ελλάδα' ] ),
			]
		);

		$this->assertSame(
			[
				'season'            => 'Μέταλλο, Ξύλο',
				'country_of_origin' => 'Ελλάδα',
			],
			$fields->for_node( $this->product_with_attributes( [ 'pa_yliko' => false ] ) )
		);
	}

	/**
	 * Kind: logic. The fixed text is written without reading the product.
	 */
	public function test_for_node_with_source_text_reads_nothing(): void {
		$fields = new Dicha_Skroutz_Feed_Optional_Fields( [ 'country_of_origin' => $this->config( [ 'source' => 'text', 'text' => 'Ελλάδα' ] ) ] );

		$this->assertSame( [ 'country_of_origin' => 'Ελλάδα' ], $fields->for_node( $this->untouchable_product() ) );
	}

	/**
	 * Kind: logic. The product's own value wins; the text is the default for products without one.
	 */
	public function test_for_node_prefers_the_products_value_to_the_text(): void {
		$this->taxonomies[]           = 'pa_brand';
		$this->terms[784]['pa_brand'] = [ 'Alessi' ];
		$fields                       = new Dicha_Skroutz_Feed_Optional_Fields(
			[ 'country_of_origin' => $this->config( [ 'source' => 'attribute', 'attribute' => 'brand', 'text' => 'Ελλάδα' ] ) ]
		);

		$this->assertSame(
			[ 'country_of_origin' => 'Alessi' ],
			$fields->for_node( $this->product_with_attributes( [ 'pa_brand' => false ], 'simple', 784 ) )
		);
		$this->assertSame(
			[ 'country_of_origin' => 'Ελλάδα' ],
			$fields->for_node( $this->product_with_attributes( [], 'simple', 370 ) )
		);
	}

	/**
	 * Kind: logic. A field without a value is absent, never an empty string; no default text, no key.
	 */
	public function test_for_node_leaves_out_the_fields_without_a_value(): void {
		$this->post_meta[370]['dc_author'] = '';
		$this->post_meta[370]['dc_fit']    = 'regular';
		$fields                            = new Dicha_Skroutz_Feed_Optional_Fields(
			[
				'season'   => $this->config( [ 'source' => 'attribute', 'attribute' => 'missing' ] ),
				'size_fit' => $this->config( [ 'source' => 'meta', 'meta_key' => 'dc_fit' ] ),
				'author'   => $this->config( [ 'source' => 'meta', 'meta_key' => 'dc_author' ] ),
			]
		);

		$this->assertSame( [ 'size_fit' => 'regular' ], $fields->for_node( $this->product_with_attributes() ) );
	}

	/**
	 * Kind: logic. The values come in the order of the fields, whatever the order of the configs.
	 */
	public function test_for_node_keeps_the_field_order(): void {
		$this->post_meta[370] = [ 'a' => 'Author', 's' => 'SS26', 'f' => 'slim' ];
		$fields               = new Dicha_Skroutz_Feed_Optional_Fields(
			[
				'country_of_origin' => $this->config( [ 'source' => 'text', 'text' => 'Greece' ] ),
				'author'            => $this->config( [ 'source' => 'meta', 'meta_key' => 'a' ] ),
				'size_fit'          => $this->config( [ 'source' => 'meta', 'meta_key' => 'f' ] ),
				'season'            => $this->config( [ 'source' => 'meta', 'meta_key' => 's' ] ),
			]
		);

		$this->assertSame(
			[ 'season', 'size_fit', 'author', 'country_of_origin' ],
			array_keys( $fields->for_node( $this->product_with_attributes() ) )
		);
	}

	/**
	 * Kind: logic. A value is cut at 1,024 characters.
	 */
	public function test_for_node_cuts_a_value_at_1024_characters(): void {
		$this->post_meta[370]['k'] = str_repeat( 'Ω', 2000 );
		$fields                    = new Dicha_Skroutz_Feed_Optional_Fields( [ 'author' => $this->config( [ 'source' => 'meta', 'meta_key' => 'k' ] ) ] );

		$this->assertSame( 1024, mb_strlen( $fields->for_node( $this->product_with_attributes() )['author'] ) );
	}

	/**
	 * Kind: logic. An attribute used for variations of a variable parent is not written.
	 */
	public function test_for_node_of_a_variable_parent_skips_a_variation_attribute(): void {
		$this->taxonomies[]           = 'pa_color';
		$this->terms[776]['pa_color'] = [ 'Red' ];
		$fields                       = new Dicha_Skroutz_Feed_Optional_Fields( [ 'size_fit' => $this->config( [ 'source' => 'attribute', 'attribute' => 'color' ] ) ] );

		$this->assertSame( [], $fields->for_node( $this->product_with_attributes( [ 'pa_color' => true ], 'variable', 776 ) ) );
	}

	/**
	 * Kind: regression. An attribute stored with its pa_ prefix is checked as the feed reads it (C6): it is not
	 * reported as missing; one stored without the prefix is checked as before.
	 */
	public function test_status_check_reads_a_stored_pa_prefix_like_the_feed(): void {
		$this->taxonomies = [ 'pa_season' ];

		foreach ( [ 'pa_season', 'season' ] as $stored ) {
			$result = Dicha_Skroutz_Feed_Optional_Fields_Status::check( [ 'season' => $this->config( [ 'source' => 'attribute', 'attribute' => $stored ] ) ] );
			$this->assertSame( 'ok', $result['state'], $stored );
		}

		$result = Dicha_Skroutz_Feed_Optional_Fields_Status::check( [ 'season' => $this->config( [ 'source' => 'attribute', 'attribute' => 'pa_pa_season' ] ) ] );
		$this->assertNotSame( 'ok', $result['state'] );
	}
}
