<?php
/**
 * The log level setting: one reader, one logging method.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the log level and writes to the WooCommerce logs when it allows.
 */
class Dicha_Skroutz_Feed_Log {

	const OPTION        = 'dicha_skroutz_feed_log_level';
	const DEFAULT_LEVEL = 'minimal';

	/**
	 * The stored log level: "minimal" when absent, any other stored string as it is.
	 *
	 * @return string
	 */
	public static function level(): string {
		return (string) get_option( self::OPTION, self::DEFAULT_LEVEL );
	}

	/**
	 * Writes a message to the WooCommerce logs when the log level setting allows it.
	 *
	 * @param string $message The message, never secrets or full personal data.
	 * @param string $level   The WooCommerce log level: debug, info, notice, warning, error.
	 * @param string $needs   The lowest setting that writes it: minimal or full.
	 *
	 * @return void
	 */
	public static function log( string $message, string $level = 'info', string $needs = 'minimal' ): void {
		$setting = self::level();

		if ( 'disabled' === $setting || ( 'full' === $needs && 'full' !== $setting ) || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->log( $level, $message, [ 'source' => DICHA_SKROUTZ_FEED_SLUG ] );
	}
}
