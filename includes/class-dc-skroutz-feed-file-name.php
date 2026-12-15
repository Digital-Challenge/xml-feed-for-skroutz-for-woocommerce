<?php
/**
 * The private (random) part of the feed file name and the decision to use it.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed file name with a random part: `skroutz-<16 hex>.xml`.
 */
class Dicha_Skroutz_Feed_File_Name {

	/**
	 * Option: 'yes' when the random part is in the file name. One way.
	 */
	public const OPTION_PRIVATE = 'dicha_skroutz_feed_private_file_name';

	/**
	 * Option: the random part (16 lowercase hex). A secret.
	 */
	public const OPTION_KEY = 'dicha_skroutz_feed_file_key';

	/**
	 * A valid random part. The D modifier: no newline at the end.
	 */
	public const KEY_PATTERN = '/^[0-9a-f]{16}$/D';

	/**
	 * What replaces the random part in any text that leaves the plugin.
	 */
	public const MASK = '[hidden]';

	/**
	 * Whether the random part is in use.
	 */
	public static function is_on(): bool {

		return 'yes' === get_option( self::OPTION_PRIVATE, '' );
	}

	/**
	 * The random part, or an empty string when none is stored or it is not valid.
	 */
	public static function key(): string {

		$key = get_option( self::OPTION_KEY, '' );

		return is_string( $key ) && 1 === preg_match( self::KEY_PATTERN, $key ) ? $key : '';
	}

	/**
	 * The text added to a feed file name: '-<key>' when the random part applies, else an empty string.
	 *
	 * @param string $feed_type The feed type.
	 * @param string $base_name The file name the filter gave, without .xml.
	 */
	public static function suffix( string $feed_type, string $base_name ): string {

		$key = self::key();

		if ( ! self::is_on() || '' === $key || trim( $feed_type ) !== $base_name ) {
			return '';
		}

		return '-' . $key;
	}

	/**
	 * Whether a developer filter sets the file name of this feed type.
	 *
	 * @param string $feed_type The feed type.
	 */
	public static function set_by_filter( string $feed_type = 'skroutz' ): bool {

		return Dicha_Skroutz_Feed_Paths::get_base_feed_filename( $feed_type ) !== trim( $feed_type );
	}

	/**
	 * A new random part, or an empty string when no randomness is available.
	 */
	public static function new_key(): string {

		try {
			return bin2hex( random_bytes( 8 ) );
		} catch ( Exception $e ) {
			return '';
		}
	}

	/**
	 * Store a random part when there is no valid one.
	 *
	 * @return bool Whether a valid random part exists after the call.
	 */
	public static function ensure_key(): bool {

		if ( '' === self::key() ) {
			$new_key = self::new_key();

			if ( '' !== $new_key ) {
				update_option( self::OPTION_KEY, $new_key, false );
			}
		}

		return '' !== self::key();
	}

	/**
	 * Store a new random part.
	 *
	 * @return string|null The previous random part ('' if none), null when no new one could be made.
	 */
	public static function replace_key(): ?string {

		$new_key = self::new_key();

		if ( '' === $new_key ) {
			return null;
		}

		$previous = self::key();
		update_option( self::OPTION_KEY, $new_key, false );

		return $previous;
	}

	/**
	 * Hide the random part in a text (log message, URL, path).
	 *
	 * @param string $text The text.
	 */
	public static function mask( string $text ): string {

		$key = self::key();

		return '' === $key ? $text : str_replace( $key, self::MASK, $text );
	}

	/**
	 * Decide once, at activation, whether this site uses the random part.
	 *
	 * First match: the option exists, nothing; a private file exists (a reinstall), private with its random part;
	 * a last run or the old file exists, nothing (old name); else private with a new random part.
	 */
	public static function on_activation(): void {

		if ( false !== get_option( self::OPTION_PRIVATE, false ) ) {
			return;
		}

		$key = self::find_existing_key();

		if ( '' === $key ) {
			if ( Dicha_Skroutz_Feed_Last_Run::recorded() ) {
				return;
			}

			$base = Dicha_Skroutz_Feed_Paths::get_base_feed_filename();

			if ( is_file( Dicha_Skroutz_Feed_Paths::feed_file_path( $base ) ) ) {
				return;
			}

			$key = self::new_key();
		}

		if ( '' === $key ) {
			return;
		}

		// the key first, so that the hooks of the option find it
		update_option( self::OPTION_KEY, $key, false );
		add_option( self::OPTION_PRIVATE, 'yes', '', false );
	}

	/**
	 * The random part of the newest private file in the feed folder, or an empty string.
	 */
	private static function find_existing_key(): string {

		$base  = Dicha_Skroutz_Feed_Paths::get_base_feed_filename();
		$files = glob( Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() . $base . '-*.xml' );
		$key   = '';
		$newer = 0;

		if ( ! is_array( $files ) ) {
			return '';
		}

		// the first 50 names only
		foreach ( array_slice( $files, 0, 50 ) as $file ) {
			$matches = [];

			if ( 1 !== preg_match( '/^' . preg_quote( $base, '/' ) . '-([0-9a-f]{16})\.xml$/D', basename( $file ), $matches ) ) {
				continue;
			}

			$time = (int) filemtime( $file );

			if ( '' === $key || $time > $newer ) {
				$key   = $matches[1];
				$newer = $time;
			}
		}

		return $key;
	}

	/**
	 * One way: once 'yes', every other writer's value is turned back to 'yes'.
	 *
	 * @param mixed $value     The new value.
	 * @param mixed $old_value The stored value.
	 * @return mixed
	 */
	public static function keep_on( $value, $old_value ) {

		return 'yes' === $old_value ? 'yes' : $value;
	}

	/**
	 * Opting in by add_option(): make the random part.
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The value.
	 */
	public static function on_added( $option, $value ): void {

		if ( 'yes' === $value ) {
			self::ensure_key();
		}
	}

	/**
	 * Opting in by update_option(): make the random part.
	 *
	 * @param mixed $old_value The previous value.
	 * @param mixed $value     The new value.
	 */
	public static function on_updated( $old_value, $value ): void {

		if ( 'yes' === $value ) {
			self::ensure_key();
		}
	}
}
