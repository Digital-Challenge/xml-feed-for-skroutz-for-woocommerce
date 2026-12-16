<?php
/**
 * Tests for Dicha_Skroutz_Feed_Specifications (spec 016, requirements 1 to 8): the chosen attributes,
 * the values read from a product, the skip rule, the variation entries and the XML writer.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-field-stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';

class SpecificationsTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Field_Stubs;

	/**
	 * Rows of wc_get_attribute_taxonomies(): attribute_name => attribute_label.
	 *
	 * @var array<string, string>
	 */
	private array $labels = [];

	private int $label_calls = 0;

	protected function set_up(): void {
		parent::set_up();
		$this->stub_field_functions();
		$this->taxonomies  = [ 'pa_yliko', 'pa_availability', 'pa_brand', 'pa_color' ];
		$this->labels      = [
			'yliko'        => 'Υλικό',
			'availability' => 'Διαθεσιμότητα',
			'brand'        => 'Brand',
		];
		$this->label_calls = 0;
		Functions\when( 'wc_get_attribute_taxonomies' )->alias(
			function () {
				++$this->label_calls;
				$rows = [];
				foreach ( $this->labels as $name => $label ) {
					$rows[] = (object) [
						'attribute_name'  => $name,
						'attribute_label' => $label,
					];
				}

				return $rows;
			}
		);
	}

	private function specs( array $slugs, array $own_nodes = [] ): Dicha_Skroutz_Feed_Specifications {
		return new Dicha_Skroutz_Feed_Specifications( $slugs, $own_nodes );
	}

	private function item( string $name, string $value, array $terms = [] ): array {
		return [
			'name'  => $name,
			'value' => $value,
			'terms' => $terms,
		];
	}

	/**
	 * Kind: logic. A non-array gives no slugs.
	 */
	public function test_slugs_of_a_non_array_is_empty(): void {
		$this->assertSame( [], Dicha_Skroutz_Feed_Specifications::slugs( 'yliko' ) );
		$this->assertSame( [], Dicha_Skroutz_Feed_Specifications::slugs( null ) );
	}

	/**
	 * Kind: logic. Scalars are trimmed strings, empty and non-scalar items go, pa_yliko and yliko are one attribute (the first kept).
	 */
	public function test_slugs_keeps_trimmed_scalars_and_drops_duplicates_by_taxonomy_in_order(): void {
		$raw = [ ' pa_yliko ', '', 'brand', [ 'x' ], 'yliko', 7, 'brand' ];

		$this->assertSame( [ 'pa_yliko', 'brand', '7' ], array_values( Dicha_Skroutz_Feed_Specifications::slugs( $raw ) ) );
	}

	/**
	 * Kind: logic. Twelve items with a duplicate give the first ten distinct.
	 */
	public function test_slugs_keeps_the_first_ten_distinct(): void {
		$raw = [ 'a1', 'a2', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9', 'a10', 'a11' ];

		$this->assertSame(
			[ 'a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9', 'a10' ],
			array_values( Dicha_Skroutz_Feed_Specifications::slugs( $raw ) )
		);
	}

	/**
	 * Kind: logic. The stored slugs come from the option, cleaned the same way.
	 */
	public function test_stored_slugs_reads_the_option_and_cleans_it(): void {
		$this->assertSame( [], Dicha_Skroutz_Feed_Specifications::stored_slugs() );

		$this->options[ Dicha_Skroutz_Feed_Specifications::OPTION ] = [ 'yliko', 'pa_yliko', 'availability' ];
		$this->assertSame( [ 'yliko', 'availability' ], array_values( Dicha_Skroutz_Feed_Specifications::stored_slugs() ) );

		$this->options[ Dicha_Skroutz_Feed_Specifications::OPTION ] = 'yliko';
		$this->assertSame( [], Dicha_Skroutz_Feed_Specifications::stored_slugs() );
	}

	/**
	 * Kind: logic. Own nodes come from the three lists and from the 013 configs whose source is an attribute.
	 */
	public function test_own_nodes_from_the_three_lists_and_the_attribute_configs(): void {
		$options = [
			'manufacturer'    => [ 'brand' ],
			'color'           => [ 'color', 'color' ],
			'size'            => [ 'megethos' ],
			'optional_fields' => [
				'season'   => [ 'source' => 'attribute', 'attribute' => 'yliko' ],
				'author'   => [ 'source' => 'meta', 'attribute' => 'writer', 'meta_key' => 'w' ],
				'size_fit' => [ 'source' => 'attribute', 'attribute' => '' ],
			],
		];

		$this->assertEquals(
			[
				'pa_brand'    => [ 'manufacturer' ],
				'pa_color'    => [ 'color' ],
				'pa_megethos' => [ 'size' ],
				'pa_yliko'    => [ 'season' ],
			],
			Dicha_Skroutz_Feed_Specifications::own_nodes( $options )
		);
	}

	/**
	 * Kind: logic. One attribute feeding two nodes lists both; non-array options and non-string items are ignored.
	 */
	public function test_own_nodes_lists_each_node_of_an_attribute_and_ignores_bad_input(): void {
		$options = [
			'color'           => [ 'color', 5, [ 'x' ] ],
			'optional_fields' => [ 'season' => [ 'source' => 'attribute', 'attribute' => 'color' ] ],
			'manufacturer'    => 'brand',
			'size'            => null,
		];

		$own = Dicha_Skroutz_Feed_Specifications::own_nodes( $options );

		$this->assertSame( [ 'pa_color' ], array_keys( $own ) );
		$nodes = $own['pa_color'];
		sort( $nodes );
		$this->assertSame( [ 'color', 'season' ], $nodes );
		$this->assertSame( [], Dicha_Skroutz_Feed_Specifications::own_nodes( [] ) );
	}

	/**
	 * Kind: logic. The name of a spec is the attribute's label, decoded, control characters as spaces, trimmed.
	 */
	public function test_name_is_the_decoded_label_of_the_attribute(): void {
		$this->labels['brand'] = " Dolce &amp; &quot;G&quot;\t ";
		$this->terms[370]      = [
			'pa_yliko' => [ $this->make_term( 'a', 'A' ) ],
			'pa_brand' => [ $this->make_term( 'b', 'B' ) ],
		];
		$values                = $this->specs( [ 'yliko', 'brand' ] )->values( $this->product_with_attributes( [ 'pa_yliko' => false, 'pa_brand' => false ] ) );

		$this->assertSame( 'Υλικό', $values['pa_yliko']['name'] );
		$this->assertSame( 'Dolce & "G"', $values['pa_brand']['name'] );
	}

	/**
	 * Kind: logic. An attribute without a row or with an empty label is named by its slug.
	 */
	public function test_name_is_the_slug_without_a_row_or_with_an_empty_label(): void {
		$this->labels['availability'] = '';
		$this->terms[370]             = [
			'pa_color'        => [ $this->make_term( 'r', 'Red' ) ],
			'pa_availability' => [ $this->make_term( 'i', 'In stock' ) ],
		];
		$values                       = $this->specs( [ 'color', 'availability' ] )->values( $this->product_with_attributes( [ 'pa_color' => false, 'pa_availability' => false ] ) );

		$this->assertSame( 'color', $values['pa_color']['name'] );
		$this->assertSame( 'availability', $values['pa_availability']['name'] );
	}

	/**
	 * Kind: logic. The labels are read once for the life of the object; with nothing chosen they are not read.
	 */
	public function test_labels_are_read_once_and_not_at_all_when_nothing_is_chosen(): void {
		$this->specs( [] );
		$this->specs( [ 'gone' ] );
		$this->assertSame( 0, $this->label_calls );

		$this->terms[370] = [ 'pa_yliko' => [ $this->make_term( 'a', 'A' ) ] ];
		$specs            = $this->specs( [ 'yliko', 'availability' ] );
		$product          = $this->product_with_attributes( [ 'pa_yliko' => false ] );
		$specs->values( $product );
		$specs->values( $product );
		$this->assertSame( 1, $this->label_calls );
	}

	/**
	 * Kind: logic. Values come in the product's attribute order, only for chosen attributes the product has, terms decoded and joined.
	 */
	public function test_values_follow_the_product_order_for_chosen_attributes_it_has(): void {
		$this->terms[370] = [
			'pa_availability' => [ $this->make_term( 'in-4-10', 'Διαθέσιμο σε 4-10 μέρες' ) ],
			'pa_yliko'        => [ $this->make_term( 'metallo', 'Μέταλλο' ), $this->make_term( 'xylo', 'Ξύλο &amp; Co' ) ],
			'pa_color'        => [ $this->make_term( 'red', 'Red' ) ],
		];
		$product          = $this->product_with_attributes( [ 'pa_color' => false, 'pa_availability' => false, 'pa_yliko' => false ] );

		$values = $this->specs( [ 'yliko', 'availability', 'brand' ] )->values( $product );

		$this->assertSame( [ 'pa_availability', 'pa_yliko' ], array_keys( $values ) );
		$this->assertSame( 'Διαθεσιμότητα', $values['pa_availability']['name'] );
		$this->assertSame( 'Διαθέσιμο σε 4-10 μέρες', $values['pa_availability']['value'] );
		$this->assertSame( 'Μέταλλο, Ξύλο & Co', $values['pa_yliko']['value'] );
		$this->assertSame( [], $values['pa_yliko']['terms'] );
	}

	/**
	 * Kind: logic. A custom (non-taxonomy) attribute is ignored even when its name matches a chosen one.
	 */
	public function test_values_ignores_a_custom_attribute(): void {
		$this->terms[370] = [ 'pa_yliko' => [ $this->make_term( 'metallo', 'Μέταλλο' ) ] ];
		$product          = $this->make_product(
			'simple',
			[
				'id'         => 370,
				'attributes' => [ 'pa_yliko' => new WC_Product_Attribute( [ 'name' => 'pa_yliko', 'taxonomy' => false ] ) ],
			]
		);

		$this->assertSame( [], $this->specs( [ 'yliko' ] )->values( $product ) );
	}

	/**
	 * Kind: logic. An attribute whose taxonomy does not exist is dropped, and one without terms gives no item.
	 */
	public function test_values_drops_a_missing_taxonomy_and_an_attribute_without_terms(): void {
		$this->terms[370] = [ 'pa_gone' => [ $this->make_term( 'x', 'X' ) ] ];
		$product          = $this->product_with_attributes( [ 'pa_gone' => false, 'pa_yliko' => false ] );

		$this->assertSame( [], $this->specs( [ 'gone', 'yliko' ] )->values( $product ) );
	}

	/**
	 * Kind: logic. A value of 2,000 characters is cut to 1,024; control characters become spaces.
	 */
	public function test_values_cuts_a_long_value_and_cleans_control_characters(): void {
		$this->terms[370] = [
			'pa_yliko'        => [ $this->make_term( 'long', str_repeat( 'ά', 2000 ) ) ],
			'pa_availability' => [ $this->make_term( 'x', "Wood\tgrain " ) ],
		];
		$product          = $this->product_with_attributes( [ 'pa_yliko' => false, 'pa_availability' => false ] );

		$values = $this->specs( [ 'yliko', 'availability' ] )->values( $product );

		$this->assertSame( 1024, mb_strlen( $values['pa_yliko']['value'] ) );
		$this->assertSame( 'Wood grain', $values['pa_availability']['value'] );
	}

	/**
	 * Kind: logic. With nothing chosen no product method is called.
	 */
	public function test_values_with_nothing_chosen_reads_no_product(): void {
		$this->assertSame( [], $this->specs( [] )->values( $this->untouchable_product() ) );
		$this->assertSame( [], $this->specs( [ 'gone' ] )->values( $this->untouchable_product() ) );
	}

	/**
	 * Kind: logic. Terms by slug come only for a variation attribute of a variable product.
	 */
	public function test_values_has_terms_only_for_a_variation_attribute_of_a_variable_product(): void {
		$this->terms[803] = [
			'pa_yliko'        => [ $this->make_term( 'metallo', 'Μέταλλο' ), $this->make_term( 'xylo', 'Ξύλο' ) ],
			'pa_availability' => [ $this->make_term( 'in', 'In' ) ],
		];
		$this->terms[370] = [ 'pa_yliko' => [ $this->make_term( 'metallo', 'Μέταλλο' ) ] ];
		$specs            = $this->specs( [ 'yliko', 'availability' ] );

		$variable = $specs->values( $this->product_with_attributes( [ 'pa_yliko' => true, 'pa_availability' => false ], 'variable', 803 ) );
		$simple   = $specs->values( $this->product_with_attributes( [ 'pa_yliko' => true ], 'simple', 370 ) );

		$this->assertSame( [ 'metallo' => 'Μέταλλο', 'xylo' => 'Ξύλο' ], $variable['pa_yliko']['terms'] );
		$this->assertSame( [], $variable['pa_availability']['terms'] );
		$this->assertSame( [], $simple['pa_yliko']['terms'] );
	}

	/**
	 * Kind: logic. An attribute is left out when its own node holds a value, kept when that node is empty or absent.
	 */
	public function test_nodes_skips_an_attribute_whose_own_node_has_a_value(): void {
		$specs  = $this->specs( [ 'yliko', 'color' ], [ 'pa_color' => [ 'color' ] ] );
		$values = [
			'pa_yliko' => $this->item( 'Υλικό', 'Μέταλλο' ),
			'pa_color' => $this->item( 'Color', 'Red' ),
		];

		$this->assertSame( [ 'specifications' => [ 'Υλικό' => 'Μέταλλο' ] ], $specs->nodes( $values, [ 'color' => 'Red' ] ) );
		$this->assertSame( [ 'Υλικό' => 'Μέταλλο', 'Color' => 'Red' ], $specs->nodes( $values, [ 'color' => '  ' ] )['specifications'] );
		$this->assertSame( [ 'Υλικό' => 'Μέταλλο', 'Color' => 'Red' ], $specs->nodes( $values, [ 'color' => '' ] )['specifications'] );
		$this->assertSame( [ 'Υλικό' => 'Μέταλλο', 'Color' => 'Red' ], $specs->nodes( $values, [ 'title' => 'x' ] )['specifications'] );
	}

	/**
	 * Kind: logic. Any one of the own nodes of an attribute with a value skips it; nothing left gives no node.
	 */
	public function test_nodes_is_empty_when_everything_is_skipped_or_nothing_is_given(): void {
		$specs = $this->specs( [ 'yliko' ], [ 'pa_yliko' => [ 'season', 'author' ] ] );

		$this->assertSame( [], $specs->nodes( [ 'pa_yliko' => $this->item( 'Υλικό', 'Μέταλλο' ) ], [ 'author' => 'Me' ] ) );
		$this->assertSame( [], $specs->nodes( [], [] ) );
	}

	/**
	 * Kind: logic. Two attributes with one label keep the later value.
	 */
	public function test_nodes_two_attributes_with_one_label_keep_the_later_value(): void {
		$values = [
			'pa_yliko' => $this->item( 'Υλικό', 'First' ),
			'pa_brand' => $this->item( 'Υλικό', 'Second' ),
		];

		$this->assertSame( [ 'specifications' => [ 'Υλικό' => 'Second' ] ], $this->specs( [ 'yliko', 'brand' ] )->nodes( $values, [] ) );
	}

	/**
	 * Kind: logic. A simple product's node is the values with the skip rule applied.
	 */
	public function test_for_node_gives_the_specifications_of_a_product(): void {
		$this->terms[370] = [
			'pa_yliko' => [ $this->make_term( 'metallo', 'Μέταλλο' ), $this->make_term( 'xylo', 'Ξύλο' ) ],
			'pa_color' => [ $this->make_term( 'red', 'Red' ) ],
		];
		$product          = $this->product_with_attributes( [ 'pa_yliko' => false, 'pa_color' => false ] );
		$specs            = $this->specs( [ 'yliko', 'color' ], [ 'pa_color' => [ 'color' ] ] );

		$this->assertSame( [ 'specifications' => [ 'Υλικό' => 'Μέταλλο, Ξύλο' ] ], $specs->for_node( $product, [ 'color' => 'Red' ] ) );
		$this->assertSame( [ 'Υλικό', 'color' ], array_keys( $specs->for_node( $product, [] )['specifications'] ) );
	}

	private function variation( string $yliko ): WC_Product {
		return $this->make_product( 'variation', [ 'attributes' => [ 'pa_yliko' => $yliko ] ] );
	}

	private function parent_values(): array {
		return [
			'pa_yliko'        => $this->item( 'Υλικό', 'Μέταλλο, Ξύλο', [ 'metallo' => 'Μέταλλο', 'xylo' => 'Ξύλο' ] ),
			'pa_availability' => $this->item( 'Διαθεσιμότητα', 'Διαθέσιμο' ),
		];
	}

	/**
	 * Kind: logic. A group entry gets the value of its own variation; an item without terms stays as it is.
	 */
	public function test_for_group_gives_the_entry_its_own_term_and_leaves_other_items(): void {
		$specs = $this->specs( [ 'yliko', 'availability' ] );

		$this->assertSame(
			[ 'specifications' => [ 'Υλικό' => 'Μέταλλο', 'Διαθεσιμότητα' => 'Διαθέσιμο' ] ],
			$specs->for_group( $this->parent_values(), [ $this->variation( 'metallo' ) ], [] )
		);
	}

	/**
	 * Kind: logic. The distinct values of a group's variations are joined in order of first appearance.
	 */
	public function test_for_group_joins_the_distinct_values_in_order_of_first_appearance(): void {
		$group = [ $this->variation( 'xylo' ), $this->variation( 'metallo' ), $this->variation( 'xylo' ) ];

		$result = $this->specs( [ 'yliko' ] )->for_group( $this->parent_values(), $group, [] );

		$this->assertSame( 'Ξύλο, Μέταλλο', $result['specifications']['Υλικό'] );
	}

	/**
	 * Kind: logic. A variation with Any (empty or missing) gives the parent's value.
	 */
	public function test_for_group_any_gives_the_parent_value(): void {
		$specs = $this->specs( [ 'yliko' ] );
		$bare  = $this->make_product( 'variation', [ 'attributes' => [] ] );

		$this->assertSame( 'Μέταλλο, Ξύλο', $specs->for_group( $this->parent_values(), [ $this->variation( '' ) ], [] )['specifications']['Υλικό'] );
		$this->assertSame( 'Μέταλλο, Ξύλο', $specs->for_group( $this->parent_values(), [ $this->variation( 'metallo' ), $bare ], [] )['specifications']['Υλικό'] );
	}

	/**
	 * Kind: logic. A slug that is not among the parent's terms gives no spec.
	 */
	public function test_for_group_a_slug_not_among_the_terms_gives_no_spec(): void {
		$parent = [ 'pa_yliko' => $this->parent_values()['pa_yliko'] ];

		$this->assertSame( [], $this->specs( [ 'yliko' ] )->for_group( $parent, [ $this->variation( 'unknown' ) ], [] ) );
	}

	/**
	 * Kind: logic. The skip rule applies to a group entry too.
	 */
	public function test_for_group_applies_the_skip_rule(): void {
		$specs = $this->specs( [ 'yliko', 'availability' ], [ 'pa_yliko' => [ 'season' ] ] );
		$group = [ $this->variation( 'metallo' ) ];

		$this->assertSame( [ 'specifications' => [ 'Διαθεσιμότητα' => 'Διαθέσιμο' ] ], $specs->for_group( $this->parent_values(), $group, [ 'season' => 'SS26' ] ) );
		$this->assertSame( 'Μέταλλο', $specs->for_group( $this->parent_values(), $group, [] )['specifications']['Υλικό'] );
	}

	/**
	 * Kind: regression. A spec value with U+FFFF and an invalid byte still gives valid XML (F-UP-016-03).
	 */
	public function test_write_xml_gives_valid_xml_for_forbidden_characters(): void {
		$node = $this->written( [ "Υλικό\u{FFFF}" => "Βαμβ\xFFάκι\u{FFFE}" ], false );

		$this->assertSame( 'Υλικό', (string) $node->specifications->spec['name'] );
		$this->assertSame( 'Βαμβάκι', (string) $node->specifications->spec );
	}

	private function written( array $specs, bool $cdata ): SimpleXMLElement {
		$product = new SimpleXMLElement( '<product><name>P</name></product>' );
		Dicha_Skroutz_Feed_Specifications::write_xml( $product, $specs, $cdata );

		return simplexml_load_string( $product->asXML() );
	}

	/**
	 * Kind: logic. &, " and < in a name are escaped in the XML attribute and parse back intact.
	 */
	public function test_write_xml_escapes_the_name(): void {
		$name = 'Dolce & "G" <x>';

		$parsed = $this->written( [ $name => 'v' ], true );

		$this->assertCount( 1, $parsed->specifications->spec );
		$this->assertSame( $name, (string) $parsed->specifications->spec[0]['name'] );
		$this->assertSame( 'v', (string) $parsed->specifications->spec[0] );
	}

	/**
	 * Kind: logic. A CDATA value holding ]]> parses back intact.
	 */
	public function test_write_xml_cdata_value_with_a_cdata_end_marker_parses_back_intact(): void {
		$value = 'a ]]> b <i> & c';

		$this->assertSame( $value, (string) $this->written( [ 'Name' => $value ], true )->specifications->spec[0] );
	}

	/**
	 * Kind: logic. Without CDATA the value is written as escaped text and parses back intact.
	 */
	public function test_write_xml_text_value_is_escaped_without_cdata(): void {
		$product = new SimpleXMLElement( '<product/>' );
		Dicha_Skroutz_Feed_Specifications::write_xml( $product, [ 'Name' => 'Tom & <b> "q"' ], false );

		$this->assertStringNotContainsString( 'CDATA', $product->asXML() );
		$parsed = simplexml_load_string( $product->asXML() );
		$this->assertSame( 'Tom & <b> "q"', (string) $parsed->specifications->spec[0] );
	}

	/**
	 * Kind: logic. Control characters become spaces, the strings are trimmed, an int key is a name.
	 */
	public function test_write_xml_cleans_control_characters_and_casts_the_name(): void {
		$parsed = $this->written( [ "A\tB\n" => "x\x01y\ttab ", 2024 => 'Year' ], true );

		$this->assertSame( 'A B', (string) $parsed->specifications->spec[0]['name'] );
		$this->assertSame( 'x y tab', (string) $parsed->specifications->spec[0] );
		$this->assertSame( '2024', (string) $parsed->specifications->spec[1]['name'] );
	}

	/**
	 * Kind: logic. Pairs with an empty name or value are skipped; the others keep their order.
	 */
	public function test_write_xml_skips_empty_pairs(): void {
		$parsed = $this->written( [ 'Empty' => '', 'Blank' => " \t ", '' => 'noname', 'Material' => 'Canvas', 'Bulb' => '10' ], false );

		$this->assertCount( 2, $parsed->specifications->spec );
		$this->assertSame( 'Material', (string) $parsed->specifications->spec[0]['name'] );
		$this->assertSame( 'Bulb', (string) $parsed->specifications->spec[1]['name'] );
	}

	/**
	 * Kind: logic. Nothing left to write means no specifications node.
	 */
	public function test_write_xml_writes_no_node_when_nothing_is_left(): void {
		$this->assertCount( 0, $this->written( [], true )->specifications );
		$this->assertCount( 0, $this->written( [ 'A' => '', '' => 'b', 'C' => ' ' ], true )->specifications );
	}
}
