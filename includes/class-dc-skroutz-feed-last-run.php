<?php
/**
 * The time of the last feed generation: one reader, one staleness rule.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the option the creator writes after each successful file write.
 */
class Dicha_Skroutz_Feed_Last_Run {

	const OPTION = 'dicha_skroutz_feed_last_run';

	/**
	 * Unix time (UTC) of the last generation, null when never (absent, empty, 0, negative or the 1.0.x text).
	 *
	 * @return int|null
	 */
	public static function time(): ?int {
		$value = get_option( self::OPTION );

		return is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
	}


	/**
	 * Stores the time of a finished generation: the only writer of the option.
	 *
	 * @param int $time Unix time (UTC).
	 *
	 * @return void
	 */
	public static function record( int $time ): void {
		update_option( self::OPTION, $time, false );
	}


	/**
	 * Whether the option exists, with any value.
	 *
	 * @return bool
	 */
	public static function recorded(): bool {
		return false !== get_option( self::OPTION, false );
	}


	/**
	 * The last generation as an ISO 8601 date in UTC, null when never.
	 *
	 * @return string|null
	 */
	public static function iso(): ?string {
		$time = self::time();

		return null === $time ? null : gmdate( 'c', $time );
	}


	/**
	 * The last generation for the settings page: site local time plus the UTC offset, the 1.0.x text as stored, or ''.
	 *
	 * @return string
	 */
	public static function display(): string {
		$time = self::time();

		if ( null !== $time ) {
			return get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $time ), 'd/m/Y H:i:s' ) . ' UTC+' . get_option( 'gmt_offset', 0 );
		}

		$value = get_option( self::OPTION );

		return is_string( $value ) && '' !== $value && ! is_numeric( $value ) ? $value : '';
	}


	/**
	 * Hours without a generation before the monitor alerts (the plugin's filter).
	 *
	 * @return float
	 */
	public static function max_hours(): float {
		return (float) apply_filters( 'dicha_skroutz_feed_max_hours_before_alert', 4 );
	}


	/**
	 * Whether the feed is older than the allowed hours at a time. False when never generated.
	 *
	 * @param int $now Unix time to compare with.
	 *
	 * @return bool
	 */
	public static function is_stale( int $now ): bool {
		$time = self::time();

		if ( null === $time ) {
			return false;
		}

		return $now - $time > floor( self::max_hours() * HOUR_IN_SECONDS );
	}
}
