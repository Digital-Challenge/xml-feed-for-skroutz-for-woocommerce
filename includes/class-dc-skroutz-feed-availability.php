<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Skroutz availability options and the check of a value against them.
 */
class Dicha_Skroutz_Feed_Availability {

	/**
	 * Returns an array with the availability options.
	 *
	 * @param bool $include_default If a default option is included in the beggining of the returned array.
	 * @param bool $for_admin If true, a localized version of the options is returned for display inside admin UI, depending on admin lanuguage.
	 *            If false, greek strings will be returned, ready for display in the XML.
	 *
	 * @return array
	 */
	public static function get_options( bool $include_default = false, bool $for_admin = false ): array {

		/*
		 * Do NOT ever change keys for backward compatibility reasons.
		 * Change only display labels if you need to (because Skroutz changed its XML requirements).
		 * Texts for admin interface are translatable, BUT texts for XML are NOT. XML texts are always in greek, just like Skroutz requires.
		 */
		$deprecated = __( 'Deprecated', 'xml-feed-for-skroutz-for-woocommerce' );
		$options    = [
			'1'   => $for_admin ? __( 'Available', 'xml-feed-for-skroutz-for-woocommerce' ) : 'Άμεσα διαθέσιμο',
			'2'   => $for_admin ? __( 'Available from 1 to 3 days', 'xml-feed-for-skroutz-for-woocommerce' ) : 'Διαθέσιμο από 1 έως 3 ημέρες',
			'2.5' => $for_admin ? __( 'Available from 4 to 6 days', 'xml-feed-for-skroutz-for-woocommerce' ) : 'Διαθέσιμο από 4 έως 6 ημέρες',
			'3'   => $for_admin ? __( 'Available from 4 to 10 days', 'xml-feed-for-skroutz-for-woocommerce' ) . " ($deprecated)" : 'Διαθέσιμο από 4 έως 10 ημέρες',
			'3.5' => $for_admin ? __( 'Available up to 12 days', 'xml-feed-for-skroutz-for-woocommerce' ) : 'Διαθέσιμο από 7 έως 12 ημέρες',
			'4'   => $for_admin ? __( 'Available up to 30 days', 'xml-feed-for-skroutz-for-woocommerce' ) . " ($deprecated)" : 'Διαθέσιμο από 10 έως 30 ημέρες',
			'5'   => $for_admin ? __( 'Hide from XML', 'xml-feed-for-skroutz-for-woocommerce' ) : 'Απόκρυψη από το XML'
		];

		if ( $include_default ) {
			$default_option = [ '' => __( 'Default availability', 'xml-feed-for-skroutz-for-woocommerce' ) ];
			$options        = $default_option + $options;
		}

		return $options;
	}


	/**
	 * Tells if a value is one of the availability options keys.
	 *
	 * @param mixed $value The value to check.
	 *
	 * @return bool
	 */
	public static function is_valid( $value ): bool {

		// array keys like '1' are integers in PHP, so compare as strings
		$allowed_keys = array_map( 'strval', array_keys( self::get_options() ) );

		return is_string( $value ) && in_array( $value, $allowed_keys, true );
	}
}
