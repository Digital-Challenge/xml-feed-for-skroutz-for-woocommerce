<?php
/**
 * Tests for Dicha_Skroutz_Feed_Brands: the brand table, the YITH rule and the terms the feed reads.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';

class BrandsTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();

		Functions\when( 'is_wp_error' )->alias(
			static function ( $value ) {
				return $value instanceof WP_Error;
			}
		);
	}

	/**
	 * Stub get_the_terms() with the terms by taxonomy.
	 *
	 * @param array<string, mixed> $by_taxonomy Taxonomy => what get_the_terms() returns.
	 */
	private function terms_of( array $by_taxonomy ): void {
		Functions\when( 'get_the_terms' )->alias(
			static function ( $post_id, $taxonomy ) use ( $by_taxonomy ) {
				return $by_taxonomy[ $taxonomy ] ?? false;
			}
		);
	}

	/**
	 * logic: only pa_ + a brand value is a brand; any other value is left to the attribute reader.
	 */
	public function test_terms_is_null_for_a_value_that_is_not_a_brand(): void {
		$this->terms_of( [] );
		$product = new WC_Product_Simple( [ 'id' => 5 ] );

		$this->assertNull( Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_color' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Brands::terms( $product, 'woo__product_brand' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_other-brand' ) );
	}

	/**
	 * logic: each brand value reads its own taxonomy.
	 */
	public function test_terms_reads_the_taxonomy_of_the_brand(): void {
		$woo = [ (object) [ 'name' => 'Acme' ] ];
		$pwb = [ (object) [ 'name' => 'Zeta' ] ];
		$this->terms_of( [ 'product_brand' => $woo, 'pwb-brand' => $pwb ] );
		$product = new WC_Product_Simple( [ 'id' => 5 ] );

		$this->assertSame( $woo, Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_woo__product_brand' ) );
		$this->assertSame( $pwb, Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_pwb-brand' ) );
	}

	/**
	 * logic: no terms, or an error from WordPress, is an empty list.
	 */
	public function test_terms_is_empty_for_false_and_for_an_error(): void {
		$this->terms_of( [ 'product_brand' => false, 'pwb-brand' => new WP_Error() ] );
		$product = new WC_Product_Simple( [ 'id' => 5 ] );

		$this->assertSame( [], Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_woo__product_brand' ) );
		$this->assertSame( [], Dicha_Skroutz_Feed_Brands::terms( $product, 'pa_pwb-brand' ) );
	}

	/**
	 * logic: choices are the registered brands, in the order of the table.
	 */
	public function test_choices_lists_registered_brands_in_table_order(): void {
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_brand', 'pwb-brand' ] );

		$this->assertSame(
			[
				'pwb-brand'          => 'Perfect Brands for WooCommerce',
				'woo__product_brand' => 'WooCommerce Brands',
			],
			Dicha_Skroutz_Feed_Brands::choices()
		);
	}

	/**
	 * logic: no registered brand taxonomy gives no choice.
	 */
	public function test_choices_is_empty_when_none_is_registered(): void {
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_cat' ] );

		$this->assertSame( [], Dicha_Skroutz_Feed_Brands::choices() );
	}

	/**
	 * regression: a taxonomy named yith_product_brand without the YITH plugin is not offered (the feed
	 * reads nothing for it), and the feed gets no terms.
	 */
	public function test_yith_without_the_plugin_is_not_offered_and_has_no_terms(): void {
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'yith_product_brand' ] );
		$this->terms_of( [ 'yith_product_brand' => [ (object) [ 'name' => 'Nope' ] ] ] );

		$this->assertArrayNotHasKey( 'yith_product_brand', Dicha_Skroutz_Feed_Brands::choices() );
		$this->assertSame( [], Dicha_Skroutz_Feed_Brands::terms( new WC_Product_Simple( [ 'id' => 5 ] ), 'pa_yith_product_brand' ) );
	}

	/**
	 * regression: with YITH active the taxonomy is the one YITH names, for the choice and the terms.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_yith_with_the_plugin_uses_its_taxonomy(): void {
		eval( 'class YITH_WCBR { public static $brands_taxonomy = "product_tag"; }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		$terms = [ (object) [ 'name' => 'Yith' ] ];
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'product_tag' ] );
		$this->terms_of( [ 'product_tag' => $terms ] );

		$this->assertSame( 'YITH Brands Add-On', Dicha_Skroutz_Feed_Brands::choices()['yith_product_brand'] );
		$this->assertSame( $terms, Dicha_Skroutz_Feed_Brands::terms( new WC_Product_Simple( [ 'id' => 5 ] ), 'pa_yith_product_brand' ) );
	}
}
