<?php
/**
 * Tests for the validation of the custom availability value on every save path.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-list.php';

class AvailabilityValidationTest extends Dicha_Skroutz_Feed_Test_Case {

	private Dicha_Skroutz_Feed_Product_List $list;

	private Dicha_Skroutz_Feed_Product_Fields $fields;

	protected function set_up(): void {
		parent::set_up();

		Functions\stubTranslationFunctions();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'wc_clean' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_get_post_parent_id' )->justReturn( 784 );
		Functions\when( 'wc_string_to_bool' )->alias(
			function ( $value ) {
				return 'yes' === $value;
			}
		);
		Functions\when( 'get_option' )->justReturn( 'no' );
		Functions\when( 'delete_post_meta' )->justReturn( true );
		Functions\when( 'get_post_meta' )->justReturn( '' );

		$this->list   = new Dicha_Skroutz_Feed_Product_List();
		$this->fields = new Dicha_Skroutz_Feed_Product_Fields();
	}

	protected function tear_down(): void {
		$_POST    = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	/**
	 * regression: product save stores a valid availability and ignores an unknown one.
	 */
	public function test_product_save_validates_availability(): void {

		Functions\expect( 'update_post_meta' )->once()->with( 5, 'dicha_skroutz_feed_custom_availability', '2.5' );

		$_POST = [
			'dicha_skroutz_save_product_fields_nonce' => 'n',
			'dicha_skroutz_feed_custom_availability'  => '2.5',
		];
		$this->fields->save_product_custom_fields( 5 );

		$_POST['dicha_skroutz_feed_custom_availability'] = '99';
		$this->fields->save_product_custom_fields( 5 );
	}

	/**
	 * regression: variation save stores a valid availability and ignores an unknown one.
	 */
	public function test_variation_save_validates_availability(): void {

		Functions\expect( 'update_post_meta' )->once()->with( 7, 'dicha_skroutz_feed_custom_availability', '1' );

		$_POST = [
			'dicha_skroutz_save_variation_fields_nonce'       => 'n',
			'variable_dicha_skroutz_feed_custom_availability' => [ 0 => '1' ],
		];
		$this->fields->save_variation_skroutz_fields( 7, 0 );

		$_POST['variable_dicha_skroutz_feed_custom_availability'] = [ 0 => 'bogus' ];
		$this->fields->save_variation_skroutz_fields( 7, 0 );
	}

	/**
	 * regression: quick edit deletes the meta for "Default availability", saves a valid value and ignores an unknown one.
	 */
	public function test_quick_edit_validates_availability(): void {

		$saved   = [];
		$deleted = 0;
		Functions\when( 'get_post_meta' )->justReturn( 'x' );
		Functions\when( 'update_post_meta' )->alias(
			function ( $id, $key, $value ) use ( &$saved ) {
				$saved[] = $value;
			}
		);
		Functions\when( 'delete_post_meta' )->alias(
			function () use ( &$deleted ) {
				++$deleted;
			}
		);

		foreach ( [ '3', '', 'bogus' ] as $value ) {
			$_REQUEST = [
				'_inline_edit'                           => 'n',
				'dicha_skroutz_feed_custom_availability' => $value,
			];
			$this->list->quick_and_bulk_edit_save_availability( 5 );
		}

		$this->assertSame( [ '3' ], $saved );
		$this->assertSame( 1, $deleted );
	}

	/**
	 * security: quick and bulk edit write nothing without manage_woocommerce, and nothing without edit_post.
	 */
	public function test_quick_and_bulk_edit_need_both_capabilities(): void {

		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$requests = [
			[ '_inline_edit' => 'n', 'dicha_skroutz_feed_custom_availability' => '3' ],
			[ '_wpnonce' => 'n', 'change_dicha_skroutz_feed_custom_availability' => '3' ],
		];

		foreach ( [ 'manage_woocommerce', 'edit_post' ] as $missing ) {
			Functions\when( 'current_user_can' )->alias(
				function ( $cap ) use ( $missing ) {
					return $cap !== $missing;
				}
			);

			foreach ( $requests as $request ) {
				$_REQUEST = $request;
				$this->list->quick_and_bulk_edit_save_availability( 5 );
			}
		}

		$this->assertTrue( true );
	}

	/**
	 * regression: bulk edit saves a valid availability and ignores an unknown one.
	 */
	public function test_bulk_edit_validates_availability(): void {

		Functions\expect( 'update_post_meta' )->once()->with( 5, 'dicha_skroutz_feed_custom_availability', '5' );

		foreach ( [ '5', 'bogus' ] as $value ) {
			$_REQUEST = [
				'_wpnonce'                                    => 'n',
				'change_dicha_skroutz_feed_custom_availability' => $value,
			];
			$this->list->quick_and_bulk_edit_save_availability( 5 );
		}
	}
}
