<?php
/**
 * Tests for Dicha_Skroutz_Feed_Rules_File: the parser and the reader of the shipped rules file.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-rules-file.php';

class RulesFileTest extends Dicha_Skroutz_Feed_Test_Case {

	private const SECTION_IDS = [
		'general', 'unique_id', 'name', 'product_link', 'image_link', 'additional_image_link', 'category_name',
		'price', 'vat_rate', 'availability', 'manufacturer', 'mpn', 'ean', 'size', 'weight', 'shipping_costs',
		'color', 'description', 'quantity', 'season', 'size_fit', 'author', 'country_of_origin', 'outlet', 'expiration_date', 'specifications', 'size_variations', 'variation_unique_id',
		'variation_availability',
		'variation_size', 'variation_quantity', 'variation_price', 'variation_link', 'variation_mpn',
		'variation_ean', 'variation_outlet', 'other_fields',
	];

	protected function set_up(): void {
		parent::set_up();
		$this->reset_cache();
		Functions\when( 'plugin_dir_path' )->alias(
			static function ( $file ) {
				return dirname( $file ) . '/';
			}
		);
		Functions\when( 'sanitize_key' )->alias(
			static function ( $key ) {
				return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
			}
		);
	}

	protected function tear_down(): void {
		$this->reset_cache();
		parent::tear_down();
	}

	private function reset_cache( $value = null ): void {
		$property = new ReflectionProperty( Dicha_Skroutz_Feed_Rules_File::class, 'cache' );
		$property->setAccessible( true );
		$property->setValue( null, $value );
	}

	/**
	 * Kind: logic. the parser returns the header, ids, titles and text without the heading, in file order.
	 */
	public function test_parse_splits_header_and_sections_in_file_order(): void {
		$markdown = "Intro\n\n## Zeta {#z}\n\nFirst\n\n## Alpha {#a_1}  \nSecond line\n\n## Zeta again {#z}\n\nIgnored\n";
		$parsed   = Dicha_Skroutz_Feed_Rules_File::parse( $markdown );

		$this->assertSame( 'Intro', $parsed['header'] );
		$this->assertSame( [ 'z', 'a_1' ], array_keys( $parsed['sections'] ) );
		$this->assertSame(
			[
				'id'    => 'z',
				'title' => 'Zeta',
				'text'  => 'First',
			],
			$parsed['sections']['z']
		);
		$this->assertSame( 'Second line', $parsed['sections']['a_1']['text'] );
	}

	/**
	 * Kind: logic. sections() with no ids returns every section; with ids only those, in file order, and
	 * unknown or non-string ids are reported or dropped.
	 */
	public function test_sections_filters_by_ids(): void {
		$this->reset_cache( Dicha_Skroutz_Feed_Rules_File::parse( "H\n\n## One {#one}\n\nA\n\n## Two {#two}\n\nB\n" ) );
		$file = new Dicha_Skroutz_Feed_Rules_File();

		$all = $file->sections();
		$this->assertSame( 'H', $all['header'] );
		$this->assertCount( 2, $all['sections'] );
		$this->assertSame( [], $all['unknown_sections'] );
		$this->assertSame(
			[
				[
					'id'    => 'one',
					'title' => 'One',
				],
				[
					'id'    => 'two',
					'title' => 'Two',
				],
			],
			$all['available_sections']
		);

		$some = $file->sections( [ 'two', 'NOPE', 7, [ 'one' ], 'one' ] );
		$this->assertSame( [ 'one', 'two' ], array_column( $some['sections'], 'id' ) );
		$this->assertSame( [ 'nope' ], $some['unknown_sections'] );
		$this->assertCount( 2, $some['available_sections'] );
	}

	/**
	 * Kind: logic. a missing file gives the unavailable error.
	 */
	public function test_sections_returns_error_for_missing_file(): void {
		Functions\when( 'plugin_dir_path' )->justReturn( __DIR__ . '/no-such-dir/' );

		$result = ( new Dicha_Skroutz_Feed_Rules_File() )->sections();

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dicha_skroutz_feed_rules_unavailable', $result->get_error_code() );
	}

	/**
	 * Kind: logic. the shipped file has the 37 section ids of the facts table, in order, and the header names
	 * both sources and the reading date.
	 */
	public function test_shipped_file_has_every_section_and_a_complete_header(): void {
		$result = ( new Dicha_Skroutz_Feed_Rules_File() )->sections();

		$this->assertIsArray( $result );
		$this->assertSame( self::SECTION_IDS, array_column( $result['sections'], 'id' ) );
		$this->assertStringContainsString( 'index.en.html.md.erb', $result['header'] );
		$this->assertStringContainsString( 'index.el.html.md.erb', $result['header'] );
		$this->assertStringContainsString( 'Read on 2026-12-05 (last commit of the sources 2026-11-13)', $result['header'] );
		foreach ( $result['sections'] as $section ) {
			$this->assertMatchesRegularExpression( '/^Plugin checks: /m', $section['text'], $section['id'] );
		}
	}
}
