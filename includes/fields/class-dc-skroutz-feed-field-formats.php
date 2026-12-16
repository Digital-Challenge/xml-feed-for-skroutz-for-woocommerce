<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The words and dates the feed accepts from a custom field: Outlet as Y/N and Expiration Date as YYYY-MM-DD.
 */
class Dicha_Skroutz_Feed_Field_Formats {

	const OUTLET_YES = 'Y';
	const OUTLET_NO  = 'N';

	/**
	 * The Outlet value of a raw one: 'Y', 'N', or '' when it is not a known word.
	 *
	 * @param string $raw The raw value.
	 */
	public static function outlet( string $raw ): string {
		$word = mb_strtolower( trim( $raw ) );

		if ( in_array( $word, [ 'y', 'yes', '1', 'true', 'on', 'ναι' ], true ) ) {
			return self::OUTLET_YES;
		}

		if ( in_array( $word, [ 'n', 'no', '0', 'false', 'off', 'όχι', 'οχι' ], true ) ) {
			return self::OUTLET_NO;
		}

		return '';
	}

	/**
	 * The date of a raw value as YYYY-MM-DD; the trimmed raw value when it is not a date known here.
	 *
	 * Explicit formats only, never strtotime(): it reads 05/06/2026 as the 6th of May.
	 *
	 * @param string $raw The raw value.
	 */
	public static function date( string $raw ): string {
		$value = trim( $raw );
		if ( '' === $value ) {
			return '';
		}

		$parts = null;

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return $value;
		}

		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})[T ]/', $value, $m ) ) {
			$parts = [ $m[1], $m[2], $m[3] ];
		} elseif ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $value, $m ) ) {
			$parts = [ $m[1], $m[2], $m[3] ];
		} elseif ( preg_match( '/^(\d{4})([\/.])(\d{1,2})\2(\d{1,2})$/', $value, $m ) ) {
			$parts = [ $m[1], $m[3], $m[4] ];
		} elseif ( preg_match( '/^(\d{1,2})([\/.-])(\d{1,2})\2(\d{4})$/', $value, $m ) ) {
			$parts = [ $m[4], $m[3], $m[1] ];
		} elseif ( preg_match( '/^\d{9,10}$/', $value ) ) {
			return (string) wp_date( 'Y-m-d', (int) $value );
		}

		if ( null === $parts || ! checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ) {
			return $value;
		}

		return sprintf( '%04d-%02d-%02d', (int) $parts[0], (int) $parts[1], (int) $parts[2] );
	}

	/**
	 * Whether a value is a real date written as YYYY-MM-DD.
	 *
	 * @param string $value The value.
	 */
	public static function is_date( string $value ): bool {
		return 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}
}
