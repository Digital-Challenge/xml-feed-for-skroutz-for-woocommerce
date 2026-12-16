<?php
/**
 * Replaces a feed file with its finished temp file.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The native rename() first (atomic); WP_Filesystem::move() only where the native one fails and the method is not direct.
 */
class Dicha_Skroutz_Feed_File_Writer {

	/**
	 * The connected filesystem of saveXML().
	 *
	 * @var WP_Filesystem_Base
	 */
	private $filesystem;

	/**
	 * @param WP_Filesystem_Base $filesystem The connected $wp_filesystem.
	 */
	public function __construct( $filesystem ) {
		$this->filesystem = $filesystem;
	}

	/**
	 * Make $target hold the data of $tmp.
	 *
	 * @param string $tmp    The finished temp file.
	 * @param string $target The feed file.
	 * @return bool True when $target holds the data of $tmp.
	 */
	public function replace( string $tmp, string $target ): bool {

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- an atomic replace needs the native rename(); a failure is reported by the caller
		if ( @rename( $tmp, $target ) ) {
			return true;
		}

		// with the direct method a second try would repeat the same rename after deleting the live feed
		if ( 'direct' === $this->filesystem->method ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a failure is reported by the caller, no warning reaches a log
		return (bool) @$this->filesystem->move( $tmp, $target, true );
	}

	/**
	 * The error text of a file that could not be written, without the random part of its name.
	 *
	 * @param string $path The file path.
	 */
	public static function failure( string $path ): string {

		return 'Could not create the file: ' . Dicha_Skroutz_Feed_File_Name::mask( $path );
	}
}
