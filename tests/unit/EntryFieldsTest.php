<?php
/**
 * Tests for the Outlet and Expiration Date of a feed entry (spec 014, requirements 7 to 11): what the
 * entry gets from a product, a variable product's variations and a variation.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-field-stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';

class EntryFieldsTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Field_Stubs;

	private const OUTLET_META = 'dicha_skroutz_feed_is_outlet';
	private const EXPIRY_META = 'dicha_skroutz_feed_expiry_date';

	protected function set_up(): void {
		parent::set_up();
		$this->stub_field_functions();
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $timestamp = null ) {
				return gmdate( $format, $timestamp );
			}
		);
	}

	private function config( string $source, string $meta_key = '', string $tag = '' ): array {
		return [
			'source'    => $source,
			'attribute' => '',
			'meta_key'  => $meta_key,
			'text'      => '',
			'tag'       => $tag,
		];
	}

	/**
	 * Both fields from the plugin's own fields on the product page.
	 */
	private function plugin_fields(): Dicha_Skroutz_Feed_Entry_Fields {
		return new Dicha_Skroutz_Feed_Entry_Fields(
			[
				'outlet'          => $this->config( 'plugin_field' ),
				'expiration_date' => $this->config( 'plugin_field' ),
			]
		);
	}

	private function outlet_only( array $config ): Dicha_Skroutz_Feed_Entry_Fields {
		return new Dicha_Skroutz_Feed_Entry_Fields( [ 'outlet' => $config ] );
	}

	private function variation( int $id, ?string $outlet, int $parent = 776 ): WC_Product {
		if ( null !== $outlet ) {
			$this->post_meta[ $id ][ self::OUTLET_META ] = $outlet;
		}

		return $this->make_product( 'variation', [ 'id' => $id, 'parent_id' => $parent ] );
	}

	/**
	 * The outlet meta reads of one id.
	 */
	private function outlet_reads( int $id ): int {
		return count( array_filter( $this->meta_calls, static fn( $call ) => $call[0] === $id && self::OUTLET_META === $call[1] ) );
	}

	/**
	 * Kind: logic. Without a source: no source, no values, nothing read from the product.
	 */
	public function test_without_a_source_nothing_is_read(): void {
		foreach ( [ [], [ 'outlet' => $this->config( '' ), 'expiration_date' => $this->config( '' ) ] ] as $configs ) {
			$fields = new Dicha_Skroutz_Feed_Entry_Fields( $configs );
			$mock   = $this->untouchable_product();

			$this->assertFalse( $fields->has_source() );
			$this->assertSame( [ 'outlet' => '', 'expiration_date' => '' ], $fields->values( $mock ) );
			$this->assertSame( [], $fields->for_node( $mock ) );
		}
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. One field with a source is enough for has_source().
	 */
	public function test_has_source_when_either_field_has_one(): void {
		$this->assertTrue( $this->outlet_only( $this->config( 'meta', 'k' ) )->has_source() );
		$this->assertTrue( ( new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'plugin_field' ) ] ) )->has_source() );
	}

	/**
	 * Kind: logic. The outlet of a simple product is read from the plugin's meta and given as Y, N or empty.
	 */
	public function test_values_outlet_of_a_simple_product_from_the_plugin_field(): void {
		$fields  = $this->plugin_fields();
		$product = $this->make_product( 'simple', [ 'id' => 370 ] );

		$this->post_meta[370][ self::OUTLET_META ] = 'yes';
		$this->assertSame( 'Y', $fields->values( $product )['outlet'] );

		$this->post_meta[370][ self::OUTLET_META ] = 'no';
		$this->assertSame( 'N', $fields->values( $product )['outlet'] );

		unset( $this->post_meta[370][ self::OUTLET_META ] );
		$this->assertSame( '', $fields->values( $product )['outlet'] );
	}

	/**
	 * Kind: logic. A custom field is read as Y/N in the many ways a shop writes it; an unknown value is no value.
	 */
	public function test_values_outlet_from_a_custom_field_reads_the_words(): void {
		$fields  = $this->outlet_only( $this->config( 'meta', 'dc_qa_outlet' ) );
		$product = $this->make_product( 'simple', [ 'id' => 370 ] );

		foreach ( [ 'ΝΑΙ' => 'Y', 'true' => 'Y', '1' => 'Y', 'Yes' => 'Y', '0' => 'N', 'Όχι' => 'N', 'OFF' => 'N', 'maybe' => '', '' => '' ] as $raw => $expected ) {
			$this->post_meta[370]['dc_qa_outlet'] = (string) $raw;

			$this->assertSame( $expected, $fields->values( $product )['outlet'], (string) $raw );
		}
	}

	/**
	 * Kind: logic. The tag source gives Y for a product with the tag, and nothing for a variation (product level only).
	 */
	public function test_values_outlet_from_a_tag(): void {
		$fields = $this->outlet_only( $this->config( 'tag', '', '80' ) );

		$this->assertSame( 'Y', $fields->values( $this->make_product( 'simple', [ 'id' => 370, 'tag_ids' => [ 80 ] ] ) )['outlet'] );
		$this->assertSame( '', $fields->values( $this->make_product( 'simple', [ 'id' => 371, 'tag_ids' => [ 5 ] ] ) )['outlet'] );
		$this->assertSame( 'Y', $fields->values( $this->make_product( 'variable', [ 'id' => 784, 'tag_ids' => [ 80 ] ] ) )['outlet'] );
		$this->assertSame( '', $fields->values( $this->make_product( 'variation', [ 'id' => 786, 'parent_id' => 784, 'tag_ids' => [ 80 ] ] ) )['outlet'] );
	}

	/**
	 * Kind: logic. A variation's own outlet is read, Y or N; the parent of a variable product is read like a simple one.
	 */
	public function test_values_outlet_of_a_variation_and_of_a_parent(): void {
		$fields = $this->plugin_fields();
		$this->post_meta[784][ self::OUTLET_META ] = 'yes';

		$this->assertSame( 'Y', $fields->values( $this->make_product( 'variable', [ 'id' => 784 ] ) )['outlet'] );
		$this->assertSame( 'N', $fields->values( $this->variation( 786, 'no', 784 ) )['outlet'] );
		$this->assertSame( 'Y', $fields->values( $this->variation( 787, 'yes', 784 ) )['outlet'] );
		$this->assertSame( '', $fields->values( $this->variation( 788, null, 784 ) )['outlet'] );
	}

	/**
	 * Kind: logic. The expiration date of a simple product or a parent is written as YYYY-MM-DD.
	 */
	public function test_values_expiration_date_is_converted_for_a_simple_product_and_a_parent(): void {
		$fields = new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'meta', 'dc_qa_expiry' ) ] );

		foreach ( [ 'simple' => 370, 'variable' => 784 ] as $type => $id ) {
			$product = $this->make_product( $type, [ 'id' => $id ] );
			foreach ( [ '31/12/2027' => '2027-12-31', '20271130' => '2027-11-30', '2027-05-30 10:00:00' => '2027-05-30', '1830254400' => '2027-12-31' ] as $raw => $expected ) {
				$this->post_meta[ $id ]['dc_qa_expiry'] = (string) $raw;

				$this->assertSame( $expected, $fields->values( $product )['expiration_date'], $type . ' ' . $raw );
			}
		}
	}

	/**
	 * Kind: logic. A value that is not a known date is written trimmed and unchanged, at most 1,024 characters.
	 */
	public function test_values_expiration_date_falls_back_to_the_raw_value(): void {
		$fields  = new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'plugin_field' ) ] );
		$product = $this->make_product( 'simple', [ 'id' => 370 ] );

		$this->post_meta[370][ self::EXPIRY_META ] = '  next spring ';
		$this->assertSame( 'next spring', $fields->values( $product )['expiration_date'] );

		$this->post_meta[370][ self::EXPIRY_META ] = str_repeat( 'x', 2000 );
		$this->assertSame( str_repeat( 'x', 1024 ), $fields->values( $product )['expiration_date'] );

		unset( $this->post_meta[370][ self::EXPIRY_META ] );
		$this->assertSame( '', $fields->values( $product )['expiration_date'] );
	}

	/**
	 * Kind: logic. A variation's expiration date is always empty and its meta is never read.
	 */
	public function test_values_expiration_date_of_a_variation_is_never_read(): void {
		$fields    = new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'plugin_field' ) ] );
		$variation = $this->variation( 786, null, 784 );
		$this->post_meta[786][ self::EXPIRY_META ] = '2027-06-30';

		$this->assertSame( [ 'outlet' => '', 'expiration_date' => '' ], $fields->values( $variation ) );
		$this->assertSame( [], $this->meta_calls );

		$both = new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'meta', 'dc_qa_expiry' ), 'outlet' => $this->config( 'meta', 'dc_qa_outlet' ) ] );
		$this->post_meta[786]['dc_qa_expiry'] = '2028-01-15';
		$this->assertSame( '', $both->values( $variation )['expiration_date'] );
		$this->assertNotContains( 'dc_qa_expiry', array_column( $this->meta_calls, 1 ) );
	}

	/**
	 * Kind: logic. A field without a source is empty while the other still works.
	 */
	public function test_values_of_a_field_without_a_source_is_empty(): void {
		$this->post_meta[370][ self::OUTLET_META ] = 'yes';
		$this->post_meta[370][ self::EXPIRY_META ] = '2027-05-30';
		$product                                   = $this->make_product( 'simple', [ 'id' => 370 ] );

		$this->assertSame( [ 'outlet' => 'Y', 'expiration_date' => '' ], $this->outlet_only( $this->config( 'plugin_field' ) )->values( $product ) );
		$this->assertSame(
			[ 'outlet' => '', 'expiration_date' => '2027-05-30' ],
			( new Dicha_Skroutz_Feed_Entry_Fields( [ 'expiration_date' => $this->config( 'plugin_field' ) ] ) )->values( $product )
		);
	}

	/**
	 * Kind: logic. nodes() writes outlet only as Y, then the expiration date only when it is not empty, in that order.
	 */
	public function test_nodes_has_outlet_only_as_y_and_the_date_when_set(): void {
		$this->assertSame(
			[ 'outlet' => 'Y', 'expiration_date' => '2027-05-30' ],
			Dicha_Skroutz_Feed_Entry_Fields::nodes( [ 'expiration_date' => '2027-05-30', 'outlet' => 'Y' ] )
		);
		$this->assertSame( [ 'expiration_date' => '2027-05-30' ], Dicha_Skroutz_Feed_Entry_Fields::nodes( [ 'outlet' => 'N', 'expiration_date' => '2027-05-30' ] ) );
		$this->assertSame( [ 'outlet' => 'Y' ], Dicha_Skroutz_Feed_Entry_Fields::nodes( [ 'outlet' => 'Y', 'expiration_date' => '' ] ) );
		$this->assertSame( [], Dicha_Skroutz_Feed_Entry_Fields::nodes( [ 'outlet' => '', 'expiration_date' => '' ] ) );
	}

	/**
	 * Kind: logic. for_node() of a product: Y and its date, never an N or an empty value.
	 */
	public function test_for_node_gives_the_nodes_of_the_product(): void {
		$fields = $this->plugin_fields();
		$this->post_meta[784][ self::OUTLET_META ] = 'yes';
		$this->post_meta[784][ self::EXPIRY_META ] = '2027-05-30';
		$this->post_meta[370][ self::OUTLET_META ] = 'no';

		$this->assertSame(
			[ 'outlet' => 'Y', 'expiration_date' => '2027-05-30' ],
			$fields->for_node( $this->make_product( 'simple', [ 'id' => 784 ] ) )
		);
		$this->assertSame( [], $fields->for_node( $this->make_product( 'simple', [ 'id' => 370 ] ) ) );
	}

	/**
	 * Kind: logic. group_outlet(): all variations Y and the parent empty gives Y (an ERP writing per size).
	 */
	public function test_group_outlet_all_yes_gives_y_when_the_parent_is_empty(): void {
		$group = [ $this->variation( 786, 'yes' ), $this->variation( 787, 'yes' ), $this->variation( 788, 'yes' ) ];

		$this->assertSame( 'Y', $this->plugin_fields()->group_outlet( '', $group ) );
	}

	/**
	 * Kind: logic. group_outlet(): all variations N under an outlet parent gives empty.
	 */
	public function test_group_outlet_all_no_removes_the_parents_y(): void {
		$group = [ $this->variation( 786, 'no' ), $this->variation( 787, 'no' ) ];

		$this->assertSame( '', $this->plugin_fields()->group_outlet( 'Y', $group ) );
	}

	/**
	 * Kind: logic. group_outlet(): a colour group of one variation uses its own value, else the parent's.
	 */
	public function test_group_outlet_of_one_variation_uses_its_own_value_else_the_parents(): void {
		$fields = $this->plugin_fields();

		$this->assertSame( '', $fields->group_outlet( 'Y', [ $this->variation( 805, 'no' ) ] ) );
		$this->assertSame( 'Y', $fields->group_outlet( '', [ $this->variation( 804, 'yes' ) ] ) );
		$this->assertSame( 'Y', $fields->group_outlet( 'Y', [ $this->variation( 806, null ) ] ) );
		$this->assertSame( '', $fields->group_outlet( '', [ $this->variation( 807, null ) ] ) );
	}

	/**
	 * Kind: logic. group_outlet(): mixed values, or one variation without a value, give the parent's.
	 */
	public function test_group_outlet_mixed_or_incomplete_gives_the_parents_value(): void {
		$fields = $this->plugin_fields();
		$mixed  = [ $this->variation( 786, 'no' ), $this->variation( 787, 'yes' ) ];
		$gap    = [ $this->variation( 788, 'yes' ), $this->variation( 789, null ), $this->variation( 790, 'maybe' ) ];

		$this->assertSame( 'Y', $fields->group_outlet( 'Y', $mixed ) );
		$this->assertSame( '', $fields->group_outlet( '', $mixed ) );
		$this->assertSame( 'Y', $fields->group_outlet( 'Y', $gap ) );
		$this->assertSame( '', $fields->group_outlet( '', $gap ) );
		$this->assertSame( 'Y', $fields->group_outlet( 'Y', [ $this->variation( 791, 'yes' ), $this->variation( 792, null ) ] ) );
	}

	/**
	 * Kind: logic. group_outlet(): with a tag source or none, or an empty group, it is the parent's and reads nothing.
	 */
	public function test_group_outlet_without_a_variation_source_gives_the_parents_value_and_reads_nothing(): void {
		$group = [ $this->untouchable_product(), $this->untouchable_product() ];

		foreach ( [ $this->outlet_only( $this->config( 'tag', '', '80' ) ), $this->outlet_only( $this->config( '' ) ), new Dicha_Skroutz_Feed_Entry_Fields( [] ) ] as $fields ) {
			$this->assertSame( 'Y', $fields->group_outlet( 'Y', $group ) );
			$this->assertSame( '', $fields->group_outlet( '', $group ) );
		}
		$this->assertSame( 'Y', $this->plugin_fields()->group_outlet( 'Y', [] ) );
		$this->assertSame( '', $this->plugin_fields()->group_outlet( '', [] ) );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: logic. A custom field is read from each variation too, with the same words.
	 */
	public function test_group_outlet_from_a_custom_field_reads_the_variations_words(): void {
		$fields = $this->outlet_only( $this->config( 'meta', 'dc_qa_outlet' ) );
		$this->post_meta[786]['dc_qa_outlet'] = 'ΝΑΙ';
		$this->post_meta[787]['dc_qa_outlet'] = 'true';

		$group = [
			$this->make_product( 'variation', [ 'id' => 786, 'parent_id' => 784 ] ),
			$this->make_product( 'variation', [ 'id' => 787, 'parent_id' => 784 ] ),
		];

		$this->assertSame( 'Y', $fields->group_outlet( '', $group ) );
	}

	/**
	 * Kind: logic. for_group(): the group's outlet and the parent's date, nothing read; the parent's own outlet does not count.
	 */
	public function test_for_group_uses_the_group_outlet_and_the_parents_date_and_reads_nothing(): void {
		$fields = $this->plugin_fields();
		$parent = [ 'outlet' => 'Y', 'expiration_date' => '2027-05-30' ];

		$this->assertSame( [ 'outlet' => 'Y', 'expiration_date' => '2027-05-30' ], $fields->for_group( $parent, 'Y' ) );
		$this->assertSame( [ 'expiration_date' => '2027-05-30' ], $fields->for_group( $parent, '' ) );
		$this->assertSame( [ 'outlet' => 'Y' ], $fields->for_group( [ 'outlet' => '', 'expiration_date' => '' ], 'Y' ) );
		$this->assertSame( [], $fields->for_group( [ 'outlet' => 'Y', 'expiration_date' => '' ], '' ) );
		$this->assertSame( [], $this->meta_calls );
	}

	/**
	 * Kind: regression. variation_outlet(): its own value wins, else the parent's; only Y is ever given, never N.
	 */
	public function test_variation_outlet_is_y_for_own_yes_or_inherited_yes_and_never_n(): void {
		$fields = $this->plugin_fields();
		$no     = $this->variation( 786, 'no' );
		$none   = $this->variation( 787, null );
		$yes    = $this->variation( 788, 'yes' );

		$this->assertSame( '', $fields->variation_outlet( $no, 'Y' ) );
		$this->assertSame( 'Y', $fields->variation_outlet( $none, 'Y' ) );
		$this->assertSame( 'Y', $fields->variation_outlet( $yes, 'Y' ) );
		$this->assertSame( 'Y', $fields->variation_outlet( $yes, '' ) );
		$this->assertSame( '', $fields->variation_outlet( $none, '' ) );
		$this->assertSame( '', $fields->variation_outlet( $no, '' ) );
	}

	/**
	 * Kind: regression. variation_outlet() with a tag source or none gives the parent's Y to every variation and reads nothing.
	 */
	public function test_variation_outlet_without_a_variation_source_is_the_parents_and_reads_nothing(): void {
		foreach ( [ $this->outlet_only( $this->config( 'tag', '', '80' ) ), $this->outlet_only( $this->config( '' ) ) ] as $fields ) {
			$variation = $this->untouchable_product();

			$this->assertSame( 'Y', $fields->variation_outlet( $variation, 'Y' ) );
			$this->assertSame( '', $fields->variation_outlet( $variation, '' ) );
		}
		$this->assertSame( [], $this->meta_calls );
	}
}
