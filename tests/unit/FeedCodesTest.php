<?php
/**
 * Tests for the feed code table (spec 021, requirement 8).
 */

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-feed-codes.php';

class FeedCodesTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Kind: logic. The feed codes map to the reason codes of the contract; an unknown one is node_error.
	 */
	public function test_feed_code_table(): void {

		$expected = [
			'10-1' => 'variation_out_of_stock',
			'10-2' => 'backorder_excluded',
			'10-4' => 'variation_excluded_by_filter',
			'20'   => 'invalid_availability',
			'60'   => 'availability_hidden',
			'30'   => 'price_not_positive',
			'40'   => 'no_image',
			'50'   => 'no_category',
			'80-1' => 'no_exportable_variations',
			'80-2' => 'all_size_variations_skipped',
			'80-3' => 'variation_data_error',
			'99'   => 'node_error',
		];

		foreach ( $expected as $feed_code => $code ) {
			$this->assertSame( $code, Dicha_Skroutz_Feed_Feed_Codes::reason( (string) $feed_code )['code'] );
		}
	}

	/**
	 * Kind: logic. The explainer finds the feed code of its three codes, and none for a code that is in no row.
	 */
	public function test_feed_code_of_and_message_of(): void {

		$this->assertSame( '10-1', Dicha_Skroutz_Feed_Feed_Codes::feed_code_of( 'variation_out_of_stock' ) );
		$this->assertSame( '10-2', Dicha_Skroutz_Feed_Feed_Codes::feed_code_of( 'backorder_excluded' ) );
		$this->assertSame( '10-4', Dicha_Skroutz_Feed_Feed_Codes::feed_code_of( 'variation_excluded_by_filter' ) );

		foreach ( [ 'out_of_stock', 'excluded_by_query_filter', 'not_published' ] as $code ) {
			$this->assertNull( Dicha_Skroutz_Feed_Feed_Codes::feed_code_of( $code ) );
			$this->assertNull( Dicha_Skroutz_Feed_Feed_Codes::message_of( $code ) );
		}

		$this->assertSame( Dicha_Skroutz_Feed_Feed_Codes::reason( '10-1' )['message'], Dicha_Skroutz_Feed_Feed_Codes::message_of( 'variation_out_of_stock' ) );
	}

	/**
	 * Kind: logic. Only a missing price, image or category is a missing-data field.
	 */
	public function test_missing_field(): void {

		$this->assertSame( 'price', Dicha_Skroutz_Feed_Feed_Codes::missing_field( '30' ) );
		$this->assertSame( 'image', Dicha_Skroutz_Feed_Feed_Codes::missing_field( '40' ) );
		$this->assertSame( 'category', Dicha_Skroutz_Feed_Feed_Codes::missing_field( '50' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Feed_Codes::missing_field( '10-1' ) );
		$this->assertNull( Dicha_Skroutz_Feed_Feed_Codes::missing_field( '99' ) );
	}
}
