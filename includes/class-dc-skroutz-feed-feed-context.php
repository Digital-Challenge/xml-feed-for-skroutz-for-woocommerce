<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs code the way the feed generation runs it (prices as the feed shows them).
 */
class Dicha_Skroutz_Feed_Feed_Context {

	/**
	 * The RightPress filter that tells its pricing the request is a product feed.
	 */
	const RIGHTPRESS_FILTER = 'rp_wcdpd_request_is_product_feed';

	/**
	 * Runs the callback with the feed filter on, and takes the filter off again, also when it throws.
	 *
	 * @param callable $callback The code to run.
	 *
	 * @return mixed The value of the callback.
	 */
	public static function run( callable $callback ) {

		add_filter( self::RIGHTPRESS_FILTER, '__return_true' );

		try {
			return $callback();
		}
		finally {
			remove_filter( self::RIGHTPRESS_FILTER, '__return_true' );
		}
	}
}
