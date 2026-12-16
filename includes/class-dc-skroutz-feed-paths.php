<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the feed files live: upload folder, file name, file path and public URL.
 */
class Dicha_Skroutz_Feed_Paths {

	/**
	 * Get the default name for the feed upload folder, optionally customized by a filter.
	 *
	 * @return string The default folder name with any leading or trailing slashes removed.
	 */
	public static function get_default_feed_upload_folder_name(): string {

		$default_folder = 'dc-export-feeds';

		// remove slashes from start or end, if added by mistake
		return trim( trim( apply_filters( 'dicha_skroutz_feed_upload_folder', $default_folder ) ), '/\\' );
	}


	/**
	 * The name of a feed without the random part, optionally customized by a filter.
	 *
	 * @param string $feed_type The type of feed, default is 'skroutz'.
	 *
	 * @return string The feed filename without the .xml extension and without the random part.
	 */
	public static function get_base_feed_filename( string $feed_type = 'skroutz' ): string {

		$filename_final = trim( apply_filters( 'dicha_skroutz_feed_custom_xml_filename', $feed_type ) );

		// remove .xml extension, if added by mistake
		return preg_replace( '/\.xml$/i', '', $filename_final );
	}


	/**
	 * Generates and returns the filename for a feed: the base name plus the random part when it is in use.
	 *
	 * @param string $feed_type The type of feed, default is 'skroutz'.
	 *
	 * @return string The final feed filename without the .xml extension.
	 */
	public static function get_feed_filename( string $feed_type = 'skroutz' ): string {

		$base = self::get_base_feed_filename( $feed_type );

		return $base . Dicha_Skroutz_Feed_File_Name::suffix( $feed_type, $base );
	}


	/**
	 * The guessable name that is still written while the random part is in use.
	 *
	 * @param string $feed_type The type of feed, default is 'skroutz'.
	 *
	 * @return string The base name, or an empty string when the random part is not in use.
	 */
	public static function get_old_feed_filename( string $feed_type = 'skroutz' ): string {

		$base = self::get_base_feed_filename( $feed_type );

		return '' === Dicha_Skroutz_Feed_File_Name::suffix( $feed_type, $base ) ? '' : $base;
	}


	/**
	 * The public URL of a file of the feed folder.
	 *
	 * @param string $name The file name without .xml.
	 */
	public static function get_xml_file_url( string $name ): string {

		return wp_upload_dir()['baseurl'] . '/' . self::get_default_feed_upload_folder_name() . '/' . $name . '.xml';
	}


	/**
	 * Get the default file path for the feed.
	 *
	 * @return string The full path to the default feed directory, with slash (/) at the end.
	 */
	public static function get_default_feed_filepath(): string {

		$uploads_path = wp_upload_dir()['basedir'];
		$feed_folder  = self::get_default_feed_upload_folder_name();

		return trailingslashit( $uploads_path . '/' . $feed_folder );
	}


	/**
	 * The path of a file of the feed folder.
	 *
	 * @param string $name The file name without .xml.
	 */
	public static function feed_file_path( string $name ): string {

		return self::get_default_feed_filepath() . $name . '.xml';
	}


	/**
	 * Returns the default XML feed URL.
	 * This is used only in the manual XML update via the XML Feed Tools section.
	 *
	 * @return string
	 */
	public static function get_default_xml_file_url(): string {

		return self::get_xml_file_url( self::get_feed_filename() );
	}


	/**
	 * The URL the admin links open to view the feed: the default URL with the modification time
	 * of the file as `v`, so a browser does not show a cached older copy. No `v` when the file is missing.
	 */
	public static function get_default_xml_file_view_url(): string {

		$url   = self::get_default_xml_file_url();
		$path  = self::feed_file_path( self::get_feed_filename() );
		$mtime = is_file( $path ) ? filemtime( $path ) : false;

		return false === $mtime ? $url : add_query_arg( 'v', $mtime, $url );
	}
}
