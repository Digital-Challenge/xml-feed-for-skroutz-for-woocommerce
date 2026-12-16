<?php
/**
 * Tests for Dicha_Skroutz_Feed_Node_Warnings: the values of a node that break a Skroutz rule.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-rules-file.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-node-warnings.php';

class NodeWarningsTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();
		Functions\stubTranslationFunctions();
		Functions\when( 'wp_parse_url' )->alias(
			static function ( $url, $component = -1 ) {
				return parse_url( $url, $component );
			}
		);
	}

	private function node( array $changes = [] ): array {
		return array_merge(
			[
				'id'             => '10',
				'name'           => 'Shirt',
				'link'           => 'https://shop.test/shirt/',
				'image'          => 'https://shop.test/a.jpg',
				'category'       => 'Clothes',
				'price_with_vat' => '12.50',
				'vat'            => '24',
				'availability'   => 'Άμεσα διαθέσιμο',
				'manufacturer'   => 'Acme',
				'mpn'            => 'A-1',
				'ean'            => '9780471117094',
				'description'    => 'Nice',
				'quantity'       => '5',
			],
			$changes
		);
	}

	private function rules( array $node, array $sizes = [], int $only = 0 ): array {
		$hits = ( new Dicha_Skroutz_Feed_Node_Warnings() )->check_node( $node, $sizes, $only );

		return array_column( $hits, 'rule' );
	}

	/**
	 * Kind: logic. a clean node has no hit.
	 */
	public function test_clean_node_has_no_hits(): void {
		$this->assertSame( [], $this->rules( $this->node() ) );
	}

	/**
	 * Kind: logic. an invalid EAN, a long EAN, a long item EAN.
	 */
	public function test_ean_rules(): void {
		$hits = ( new Dicha_Skroutz_Feed_Node_Warnings() )->check_node( $this->node( [ 'ean' => 'fgdshgdfsd' ] ) );
		$this->assertSame( 'ean.digits', $hits[0]['rule'] );
		$this->assertSame( 'fgdshgdfsd', $hits[0]['value'] );
		$this->assertContains( 'ean.max_length', $this->rules( $this->node( [ 'ean' => '12345678901234' ] ) ) );

		$item = [
			'variationid'  => '11',
			'availability' => 'Άμεσα διαθέσιμο',
			'size'         => 'M',
			'quantity'     => '1',
			'ean'          => str_repeat( '1', 80 ),
		];
		$this->assertSame( [], $this->rules( $this->node( [ 'variations' => [ $item ] ] ) ) );
	}

	/**
	 * Kind: logic. VAT and quantity ranges.
	 */
	public function test_vat_and_quantity_ranges(): void {
		foreach ( [ '0', '24', '13.5', '100' ] as $vat ) {
			$this->assertSame( [], $this->rules( $this->node( [ 'vat' => $vat ] ) ), $vat );
		}
		foreach ( [ '0.5', '101', '24.000' ] as $vat ) {
			$this->assertSame( [ 'vat_rate.range' ], $this->rules( $this->node( [ 'vat' => $vat ] ) ), $vat );
		}
		$this->assertSame( [], $this->rules( $this->node( [ 'quantity' => '10000000' ] ) ) );
		$this->assertSame( [ 'quantity.range' ], $this->rules( $this->node( [ 'quantity' => '10000001' ] ) ) );

		$item = [
			'variationid'    => '11',
			'availability'   => 'Άμεσα διαθέσιμο',
			'size'           => 'M',
			'quantity'       => '1',
			'price_with_vat' => '12,50',
		];
		foreach ( [ '12,50', '12.505' ] as $price ) {
			$this->assertSame( [ 'price.format' ], $this->rules( $this->node( [ 'price_with_vat' => $price ] ) ), $price );
			$item['price_with_vat'] = $price;
			$this->assertSame( [ 'variation_price.format' ], $this->rules( $this->node( [ 'variations' => [ $item ] ] ) ), $price );
		}
		$this->assertSame( [ 'shipping_costs.format' ], $this->rules( $this->node( [ 'shipping_costs' => '3,50' ] ) ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'shipping_costs' => '3.505' ] ) ) );
	}

	/**
	 * Kind: logic. only the four current availability texts pass.
	 */
	public function test_availability_allowed_values(): void {
		$options = Dicha_Skroutz_Feed_Availability::get_options();
		foreach ( [ '1', '2', '2.5', '3.5' ] as $key ) {
			$this->assertSame( [], $this->rules( $this->node( [ 'availability' => $options[ $key ] ] ) ) );
		}
		foreach ( [ '3', '4' ] as $key ) {
			$this->assertSame( [ 'availability.allowed_value' ], $this->rules( $this->node( [ 'availability' => $options[ $key ] ] ) ) );
		}
	}

	/**
	 * Kind: logic. https, avif, image size and HTML.
	 */
	public function test_link_image_and_html_rules(): void {
		$this->assertSame( [ 'product_link.https' ], $this->rules( $this->node( [ 'link' => 'http://shop.test/' ] ) ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'link' => 'HTTPS://shop.test/%CE%B1/' ] ) ) );
		$this->assertSame( [ 'image_link.avif' ], $this->rules( $this->node( [ 'image' => 'https://shop.test/a.AVIF' ] ) ) );

		$sizes = [
			'https://shop.test/a.jpg' => [
				'width'  => 999,
				'height' => 800,
				'mime'   => 'image/jpeg',
			],
			'https://shop.test/b.jpg' => [
				'width'  => 1000,
				'height' => 1000,
				'mime'   => 'image/jpeg',
			],
			'https://shop.test/c.jpg' => [
				'width'  => 1200,
				'height' => 800,
				'mime'   => 'image/jpeg',
			],
		];
		$this->assertSame( [ 'image_link.min_size' ], $this->rules( $this->node(), $sizes ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'image' => 'https://shop.test/b.jpg' ] ), $sizes ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'image' => 'https://shop.test/c.jpg' ] ), $sizes ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'image' => 'https://shop.test/other.jpg' ] ), $sizes ) );

		$this->assertSame( [ 'image_link.avif' ], $this->rules( $this->node( [ 'image' => 'https://shop.test/z.jpg' ] ), [ 'https://shop.test/z.jpg' => [ 'mime' => 'image/avif' ] ] ) );
		$this->assertSame( [ 'additional_image_link.https' ], $this->rules( $this->node( [ 'additional_imageurl' => [ 'http://shop.test/x.jpg' ] ] ) ) );
		$item = [
			'variationid'  => '11',
			'availability' => 'Άμεσα διαθέσιμο',
			'size'         => 'M',
			'quantity'     => '1',
			'link'         => 'http://shop.test/shirt-m/',
		];
		$this->assertSame( [ 'variation_link.https' ], $this->rules( $this->node( [ 'variations' => [ $item ] ] ) ) );

		$this->assertSame( [ 'general.html' ], $this->rules( $this->node( [ 'description' => 'a<p>b</p>' ] ) ) );
		$this->assertSame( [ 'general.html' ], $this->rules( $this->node( [ 'description' => 'a<br/>b' ] ) ) );
		$this->assertSame( [], $this->rules( $this->node( [ 'description' => 'size <5' ] ) ) );
	}

	/**
	 * Kind: regression. The length is measured on the text the feed writes: 200 times &amp; is 200 characters.
	 */
	public function test_length_is_measured_on_the_decoded_text(): void {
		$this->assertSame( [], $this->rules( $this->node( [ 'name' => str_repeat( '&amp;', 300 ) ] ) ) );
		$this->assertSame( [ 'name.max_length' ], $this->rules( $this->node( [ 'name' => str_repeat( '&amp;', 301 ) ] ) ) );
	}

	/**
	 * Kind: logic. lengths count characters, and more than 15 unique images warn.
	 */
	public function test_length_in_characters_and_image_count(): void {
		$this->assertSame( [], $this->rules( $this->node( [ 'name' => str_repeat( 'α', 300 ) ] ) ) );
		$this->assertSame( [ 'name.max_length' ], $this->rules( $this->node( [ 'name' => str_repeat( 'α', 301 ) ] ) ) );

		$extra = [];
		for ( $i = 1; $i <= 14; $i++ ) {
			$extra[] = 'https://shop.test/x' . $i . '.jpg';
		}
		$this->assertSame( [], $this->rules( $this->node( [ 'additional_imageurl' => $extra ] ) ) );
		$extra[] = 'https://shop.test/x15.jpg';
		$this->assertSame( [ 'additional_image_link.max_count' ], $this->rules( $this->node( [ 'additional_imageurl' => $extra ] ) ) );
	}

	/**
	 * Kind: logic. season and size_fit warn above 100 characters, author and country_of_origin above 255, and
	 * HTML in author is reported.
	 */
	public function test_optional_field_limits_in_characters_and_html(): void {
		foreach ( [ 'season' => 100, 'size_fit' => 100, 'author' => 255, 'country_of_origin' => 255 ] as $node => $max ) {
			$this->assertSame( [], $this->rules( $this->node( [ $node => str_repeat( 'α', $max ) ] ) ), $node );
			$this->assertSame( [ $node . '.max_length' ], $this->rules( $this->node( [ $node => str_repeat( 'α', $max + 1 ) ] ) ), $node );
		}

		$this->assertSame( [ 'general.html' ], $this->rules( $this->node( [ 'author' => 'a <b>b</b>' ] ) ) );
	}

	/**
	 * Kind: logic. HTML in the name or the value of a specification gives specifications.html, with the pair shown.
	 */
	public function test_specifications_html_on_a_name_and_on_a_value(): void {
		$this->assertSame( [], $this->rules( $this->node( [ 'specifications' => [ 'Υλικό' => 'Ξύλο, size <5' ] ] ) ) );
		$this->assertSame( [ 'specifications.html' ], $this->rules( $this->node( [ 'specifications' => [ '<b>Υλικό</b>' => 'Ξύλο' ] ] ) ) );
		$this->assertSame( [ 'specifications.html' ], $this->rules( $this->node( [ 'specifications' => [ 'Υλικό' => 'a<br/>b' ] ] ) ) );

		$hits = ( new Dicha_Skroutz_Feed_Node_Warnings() )->check_node( $this->node( [ 'specifications' => [ 'Υλικό' => 'a<br/>b' ] ] ) );
		$this->assertSame( 'specifications', $hits[0]['section'] );
		$this->assertSame( 'Υλικό: a<br/>b', $hits[0]['value'] );
	}

	/**
	 * Kind: logic. outlet takes Y, N, Yes and No only (also in a size item); expiration_date warns above 255 characters and
	 * for a value that is not YYYY-MM-DD.
	 */
	public function test_outlet_and_expiration_date_rules(): void {
		foreach ( [ 'Y', 'N', 'Yes', 'No' ] as $value ) {
			$this->assertSame( [], $this->rules( $this->node( [ 'outlet' => $value ] ) ), $value );
		}
		$this->assertSame( [ 'outlet.yes_no' ], $this->rules( $this->node( [ 'outlet' => 'yes' ] ) ) );

		$item = [
			'variationid'  => '11',
			'availability' => 'Άμεσα διαθέσιμο',
			'size'         => 'M',
			'quantity'     => '1',
			'outlet'       => 'N',
		];
		$this->assertSame( [], $this->rules( $this->node( [ 'variations' => [ $item ] ] ) ) );
		$item['outlet'] = 'maybe';
		$this->assertSame( [ 'variation_outlet.yes_no' ], $this->rules( $this->node( [ 'variations' => [ $item ] ] ) ) );

		$this->assertSame( [], $this->rules( $this->node( [ 'expiration_date' => '2027-05-30' ] ) ) );
		$this->assertSame( [ 'expiration_date.date_format' ], $this->rules( $this->node( [ 'expiration_date' => 'next spring' ] ) ) );
		$this->assertSame( [ 'expiration_date.date_format' ], $this->rules( $this->node( [ 'expiration_date' => '2027-02-31' ] ) ) );

		$long = '2027-05-30' . str_repeat( 'x', 245 );
		$this->assertSame( [ 'expiration_date.max_length', 'expiration_date.date_format' ], $this->rules( $this->node( [ 'expiration_date' => $long . 'x' ] ) ) );
		$this->assertSame( [ 'expiration_date.date_format' ], $this->rules( $this->node( [ 'expiration_date' => $long ] ) ) );
	}

	/**
	 * Kind: logic. a missing field is required, and an item skipped by variation id.
	 */
	public function test_required_and_only_variation(): void {
		$node = $this->node();
		unset( $node['mpn'] );
		$this->assertSame( [ 'mpn.required' ], $this->rules( $node ) );

		$items = [
			[
				'variationid'  => '11',
				'availability' => 'Άμεσα διαθέσιμο',
				'size'         => '',
				'quantity'     => '1',
			],
			[
				'variationid'  => '12',
				'availability' => 'Άμεσα διαθέσιμο',
				'size'         => '',
				'quantity'     => '1',
			],
		];
		$hits  = ( new Dicha_Skroutz_Feed_Node_Warnings() )->check_node( $this->node( [ 'variations' => $items ] ), [], 12 );
		$this->assertSame( [ 'variation_size.required' ], array_column( $hits, 'rule' ) );
		$this->assertSame( 'variations.size', $hits[0]['field'] );
		$this->assertSame( '12', $hits[0]['id'] );
	}

	/**
	 * Kind: logic. hits group by rule and field with a count and at most ten ids.
	 */
	public function test_for_nodes_groups_hits(): void {
		$nodes = [];
		for ( $i = 1; $i <= 12; $i++ ) {
			$nodes[] = $this->node(
				[
					'id'  => (string) $i,
					'ean' => 'bad' . $i,
				]
			);
		}
		$groups = ( new Dicha_Skroutz_Feed_Node_Warnings() )->for_nodes( $nodes );

		$this->assertCount( 1, $groups );
		$this->assertSame( 'ean.digits', $groups[0]['rule'] );
		$this->assertSame( 12, $groups[0]['count'] );
		$this->assertSame( 'bad1', $groups[0]['value'] );
		$this->assertCount( 10, $groups[0]['ids'] );
	}

	/**
	 * Kind: logic. image_sizes() primes 450 ids in chunks of 200, 200 and 50 before reading.
	 */
	public function test_image_sizes_primes_in_chunks_first(): void {
		$log = [];
		Functions\when( '_prime_post_caches' )->alias(
			static function ( $ids ) use ( &$log ) {
				$log[] = 'prime' . count( $ids );
			}
		);
		Functions\when( 'wp_get_attachment_url' )->alias(
			static function ( $id ) use ( &$log ) {
				$log[] = 'read';

				return 5 === $id ? false : 'https://shop.test/' . $id . '.jpg';
			}
		);
		Functions\when( 'wp_get_attachment_metadata' )->justReturn( [ 'width' => 640 ] );
		Functions\when( 'get_post_mime_type' )->justReturn( 'image/png' );

		$sizes = Dicha_Skroutz_Feed_Node_Warnings::image_sizes( array_merge( range( 1, 450 ), range( 1, 10 ), [ 0 ] ) );

		$this->assertSame( [ 'prime200', 'prime200', 'prime50', 'read' ], array_slice( $log, 0, 4 ) );
		$this->assertCount( 449, $sizes );
		$this->assertSame(
			[
				'width'  => 640,
				'height' => 0,
				'mime'   => 'image/png',
			],
			$sizes['https://shop.test/1.jpg']
		);
	}

	/**
	 * Kind: logic. every rule id exists in the shipped file, and its section names it.
	 */
	public function test_rule_ids_match_the_shipped_file(): void {
		$file     = dirname( __DIR__, 2 ) . '/includes/reference/skroutz-feed-rules.md';
		$sections = Dicha_Skroutz_Feed_Rules_File::parse( (string) file_get_contents( $file ) )['sections'];
		$listed   = [];
		foreach ( $sections as $section ) {
			if ( 1 === preg_match( '/^Plugin checks: (.+)$/m', $section['text'], $match ) && 'none' !== trim( $match[1] ) ) {
				foreach ( explode( ',', $match[1] ) as $id ) {
					$listed[] = trim( $id );
				}
			}
		}
		$ids = Dicha_Skroutz_Feed_Node_Warnings::rule_ids();

		sort( $ids );
		sort( $listed );
		$this->assertSame( $listed, $ids );
	}
}
