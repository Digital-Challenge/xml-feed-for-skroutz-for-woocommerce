<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one cleaner of text that goes into the feed XML.
 */
class Dicha_Skroutz_Feed_Xml_Text {

	/**
	 * Characters XML 1.0 forbids (C0 controls except tab, LF and CR, DEL, U+FFFE, U+FFFF).
	 */
	const FORBIDDEN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{FFFE}\x{FFFF}]/u';

	/**
	 * Matches a valid UTF-8 sequence (skipped) or any other single byte (removed).
	 */
	const INVALID_BYTES = '/(?:[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2})(*SKIP)(*FAIL)|[\x00-\xFF]/s';

	/**
	 * Characters XML does not allow to spaces, invalid UTF-8 bytes dropped, trimmed. Never loses the whole value.
	 *
	 * @param mixed $value The value; null gives an empty string.
	 */
	public static function clean( $value ): string {
		$text  = (string) $value;
		$clean = preg_replace( self::FORBIDDEN, ' ', $text );

		if ( null === $clean ) {
			$text  = (string) preg_replace( self::INVALID_BYTES, '', $text );
			$clean = (string) preg_replace( self::FORBIDDEN, ' ', $text );
		}

		return trim( $clean );
	}

	/**
	 * Decodes the entities of a value once, as the feed writes it (term names are stored escaped).
	 *
	 * The description is not decoded again: the data helper already decoded it.
	 *
	 * @param string $node_name The node the value goes into.
	 * @param string $value     The cleaned value.
	 */
	public static function decode( string $node_name, string $value ): string {

		if ( 'description' === $node_name ) {
			return $value;
		}

		return html_entity_decode( $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/**
	 * The text of a value as the feed writes it: cleaned, then decoded.
	 *
	 * @param string $node_name The node the value goes into.
	 * @param mixed  $value     The raw value; null gives an empty string.
	 */
	public static function as_written( string $node_name, $value ): string {
		return self::decode( $node_name, self::clean( $value ) );
	}
}
