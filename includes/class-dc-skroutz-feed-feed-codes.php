<?php
/**
 * The one table of the feed codes of the creator: reason code, English message, missing-data field.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed code (the WP_Error code of the creator or the data helper) to what the agent is told.
 */
class Dicha_Skroutz_Feed_Feed_Codes {

	/**
	 * Feed code => [ reason code, English message, missing-data field or null ].
	 */
	private const TABLE = [
		'10-1' => [ 'variation_out_of_stock', 'The variation is out of stock.', null ],
		'10-2' => [ 'backorder_excluded', 'The product is on backorder and the settings leave backorder products out of the feed.', null ],
		'10-4' => [ 'variation_excluded_by_filter', 'A filter (dicha_skroutz_feed_exclude_variation_from_xml) excluded the variation.', null ],
		'20'   => [ 'invalid_availability', 'The availability value is not one of the values Skroutz accepts.', null ],
		'60'   => [ 'availability_hidden', 'The availability is set to "hide from XML".', null ],
		'30'   => [ 'price_not_positive', 'The price must be greater than 0.', 'price' ],
		'40'   => [ 'no_image', 'The product has no image.', 'image' ],
		'50'   => [ 'no_category', 'The product has no category.', 'category' ],
		'80-1' => [ 'no_exportable_variations', 'Every variation has an "Any" size or colour, so none can be written.', null ],
		'80-2' => [ 'all_size_variations_skipped', 'Every size variation has an error or is hidden from the XML.', null ],
		'80-3' => [ 'variation_data_error', 'The variation data has critical errors.', null ],
	];

	/**
	 * Returns the reason code and the English message of a feed code.
	 *
	 * @param string $feed_code The WP_Error code of the creator or the data helper, e.g. "40" or "10-1".
	 *
	 * @return array{code: string, message: string} The code is "node_error" with an empty message for an unknown feed code.
	 */
	public static function reason( string $feed_code ): array {

		if ( isset( self::TABLE[ $feed_code ] ) ) {
			return [
				'code'    => self::TABLE[ $feed_code ][0],
				'message' => self::TABLE[ $feed_code ][1],
			];
		}

		return [
			'code'    => 'node_error',
			'message' => '',
		];
	}

	/**
	 * The feed code of a reason code.
	 *
	 * @param string $reason_code The reason code, e.g. "backorder_excluded".
	 *
	 * @return string|null Null for a code that is in no row.
	 */
	public static function feed_code_of( string $reason_code ): ?string {

		foreach ( self::TABLE as $feed_code => $row ) {
			if ( $row[0] === $reason_code ) {
				return (string) $feed_code;
			}
		}

		return null;
	}

	/**
	 * The English message of a reason code.
	 *
	 * @param string $reason_code The reason code.
	 *
	 * @return string|null Null for a code that is in no row.
	 */
	public static function message_of( string $reason_code ): ?string {

		foreach ( self::TABLE as $row ) {
			if ( $row[0] === $reason_code ) {
				return $row[1];
			}
		}

		return null;
	}

	/**
	 * The missing-data field of a feed code.
	 *
	 * @param string $feed_code The feed code, e.g. "40".
	 *
	 * @return string|null "price", "image" or "category"; null for the other feed codes.
	 */
	public static function missing_field( string $feed_code ): ?string {

		return self::TABLE[ $feed_code ][2] ?? null;
	}
}
