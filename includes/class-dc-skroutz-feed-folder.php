<?php
/**
 * The feed folder: index file, old-name files, the link to the private names, temp files.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Files of the feed folder. Every writer replaces a name by rename(), nobody writes into an existing feed file.
 */
class Dicha_Skroutz_Feed_Folder {

	/**
	 * The file that stops servers from listing the folder.
	 */
	public const INDEX_FILE = 'index.php';

	/**
	 * How many names a glob() of the shared folder is allowed to work on.
	 */
	public const MAX_FILES = 50;

	/**
	 * Write index.php when it is missing. Never overwrites, creates no folder.
	 *
	 * @param string $folder The feed folder, with a slash at the end.
	 * @return bool Whether index.php exists after the call.
	 */
	public static function protect( string $folder ): bool {

		if ( ! is_dir( $folder ) ) {
			return false;
		}

		$index = $folder . self::INDEX_FILE;

		if ( ! file_exists( $index ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem may need FTP credentials; this is a fixed text in our own folder
			file_put_contents( $index, "<?php // Silence is golden.\n" );
		}

		return is_file( $index );
	}

	/**
	 * Whether the feed folder has its index.php.
	 */
	public static function is_protected(): bool {

		return is_file( Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() . self::INDEX_FILE );
	}

	/**
	 * Give the guessable name the data of the file just written, while the random part is in use and the old file exists.
	 *
	 * @param string $folder      The feed folder, with a slash at the end.
	 * @param string $feed_type   The feed type.
	 * @param string $written_xml Path of the xml file the run wrote.
	 * @return string An error message, an empty string when all is well.
	 */
	public static function refresh_old_file( string $folder, string $feed_type, string $written_xml ): string {

		$old = Dicha_Skroutz_Feed_Paths::get_old_feed_filename( $feed_type );

		if ( '' === $old || ! is_file( $folder . $old . '.xml' ) ) {
			return '';
		}

		if ( ! self::replace_with_copy_of( $written_xml, $folder . $old . '.xml' ) ) {
			return 'Could not update the old feed file: ' . $folder . $old . '.xml';
		}

		if ( is_file( $written_xml . '.zip' ) && ! self::replace_with_copy_of( $written_xml . '.zip', $folder . $old . '.xml.zip' ) ) {
			return 'Could not update the old feed file: ' . $folder . $old . '.xml.zip';
		}

		return '';
	}

	/**
	 * Make $target another name of $source (a copy where hard links fail), by rename() of a temp file.
	 *
	 * @param string $source The file with the data.
	 * @param string $target The name to replace.
	 */
	private static function replace_with_copy_of( string $source, string $target ): bool {

		try {
			$temp = $target . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
		} catch ( Exception $e ) {
			return false;
		}

		$done = self::link_file( $source, $temp );

		if ( ! $done ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy, WordPress.PHP.NoSilencedErrors.Discouraged -- the fallback of hosts without hard links, a native copy streams in C; a missing source makes it warn and the caller reports the failure
			$done = @copy( $source, $temp );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- an atomic replace needs the native rename(); a failure is reported by the caller
		if ( $done && @rename( $temp, $target ) ) {
			return true;
		}

		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}

		return false;
	}

	/**
	 * A hard link, only where the host has link(). It never replaces an existing name.
	 *
	 * @param string $source The file with the data.
	 * @param string $target The new name.
	 */
	private static function link_file( string $source, string $target ): bool {

		if ( ! function_exists( 'link' ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- link() warns on filesystems without hard links; the caller falls back
		return @link( $source, $target );
	}

	/**
	 * Base names whose guessable file is still written while the random part is in use.
	 *
	 * @return string[] Sorted, unique; empty when none or the random part is not in use.
	 */
	public static function kept_old_files(): array {

		$base = Dicha_Skroutz_Feed_Paths::get_base_feed_filename();

		if ( '' === Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', $base ) ) {
			return [];
		}

		$folder = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();
		$key    = Dicha_Skroutz_Feed_File_Name::key();
		$bases  = [ $base ];

		foreach ( self::first_files( $folder . '*-' . $key . '.xml' ) as $file ) {
			$matches = [];

			if ( 1 === preg_match( '/^(.+)-' . preg_quote( $key, '/' ) . '\.xml$/D', basename( $file ), $matches ) ) {
				$bases[] = $matches[1];
			}
		}

		$kept = [];

		foreach ( array_unique( $bases ) as $name ) {
				if ( is_file( $folder . $name . '.xml' ) || is_file( $folder . $name . '.xml.zip' ) ) {
				$kept[] = $name;
			}
		}

		sort( $kept );

		return $kept;
	}

	/**
	 * Delete the guessable files that are kept: <base>.xml and <base>.xml.zip, nothing else.
	 *
	 * @return array{removed: string[], failed: string[]} File names without path.
	 */
	public static function remove_old_files(): array {

		$result = [
			'removed' => [],
			'failed'  => [],
		];
		$folder = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();

		foreach ( self::kept_old_files() as $name ) {
			foreach ( [ $name . '.xml', $name . '.xml.zip' ] as $file ) {
				if ( ! is_file( $folder . $file ) ) {
					continue;
				}

				wp_delete_file( $folder . $file );
				clearstatcache( true, $folder . $file );

				$result[ is_file( $folder . $file ) ? 'failed' : 'removed' ][] = $file;
			}
		}

		return $result;
	}

	/**
	 * Opting in: make the private names of the old files as hard links, so the new URL works at once.
	 *
	 * @param string $feed_type The feed type.
	 * @return bool Whether the private file exists after the call.
	 */
	public static function link_to_private( string $feed_type = 'skroutz' ): bool {

		$base   = Dicha_Skroutz_Feed_Paths::get_base_feed_filename( $feed_type );
		$suffix = Dicha_Skroutz_Feed_File_Name::suffix( $feed_type, $base );
		$folder = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();

		if ( '' !== $suffix && is_file( $folder . $base . '.xml' ) ) {
			// link() never replaces a name: a private file a generation wrote stays as it is
			self::link_file( $folder . $base . '.xml', $folder . $base . $suffix . '.xml' );

			if ( is_file( $folder . $base . '.xml.zip' ) ) {
				self::link_file( $folder . $base . '.xml.zip', $folder . $base . $suffix . '.xml.zip' );
			}
		}

		return self::private_file_exists( $feed_type );
	}

	/**
	 * Whether the random part is in use and its file exists.
	 *
	 * @param string $feed_type The feed type.
	 */
	public static function private_file_exists( string $feed_type = 'skroutz' ): bool {

		$key = Dicha_Skroutz_Feed_File_Name::key();

		if ( ! Dicha_Skroutz_Feed_File_Name::is_on() || '' === $key ) {
			return false;
		}

		$base = Dicha_Skroutz_Feed_Paths::get_base_feed_filename( $feed_type );

		return is_file( Dicha_Skroutz_Feed_Paths::feed_file_path( $base . '-' . $key ) );
	}

	/**
	 * Move the files of the previous random part to the current one; what can not be moved is deleted.
	 *
	 * @param string $old_key The previous random part.
	 * @return bool Whether no file of the previous random part remains.
	 */
	public static function rename_to_key( string $old_key ): bool {

		$key = Dicha_Skroutz_Feed_File_Name::key();

		if ( 1 !== preg_match( Dicha_Skroutz_Feed_File_Name::KEY_PATTERN, $old_key ) ) {
			return true;
		}

		$folder = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();

		foreach ( self::files_of_key( $folder, $old_key ) as $file ) {
			$matches = [];

			if ( 1 !== preg_match( '/^(.+)-' . preg_quote( $old_key, '/' ) . '(\.xml(?:\.zip)?)$/D', basename( $file ), $matches ) ) {
				continue;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- an atomic replace needs the native rename(); a failure deletes the file
			if ( '' === $key || ! @rename( $file, $folder . $matches[1] . '-' . $key . $matches[2] ) ) {
				wp_delete_file( $file );
			}
		}

		clearstatcache();

		return [] === self::files_of_key( $folder, $old_key );
	}

	/**
	 * The xml and zip files that carry a random part.
	 *
	 * @param string $folder The feed folder.
	 * @param string $key    The random part.
	 * @return string[]
	 */
	private static function files_of_key( string $folder, string $key ): array {

		return array_merge(
			self::first_files( $folder . '*-' . $key . '.xml' ),
			self::first_files( $folder . '*-' . $key . '.xml.zip' )
		);
	}

	/**
	 * The first MAX_FILES names of a glob().
	 *
	 * @param string $pattern The glob pattern.
	 * @return string[]
	 */
	private static function first_files( string $pattern ): array {

		$files = glob( $pattern );

		return is_array( $files ) ? array_slice( $files, 0, self::MAX_FILES ) : [];
	}

	/**
	 * Whether a generation holds a lock that is not stale.
	 */
	public static function generation_running(): bool {

		return Dicha_Skroutz_Feed_Generation_Lock::any_running( time() );
	}

	/**
	 * Delete the temp files a killed run of this feed type left, once they are older than the lock's stale time.
	 *
	 * @param string $folder    The feed folder, with a slash at the end.
	 * @param string $feed_type The feed type.
	 * @return int How many files were deleted.
	 */
	public static function remove_stale_temp_files( string $folder, string $feed_type ): int {

		$base    = Dicha_Skroutz_Feed_Paths::get_base_feed_filename( $feed_type );
		$pattern = '/^' . preg_quote( $base, '/' ) . '(-[0-9a-f]{16})?\.xml(\.zip)?\.[A-Za-z0-9]{8}\.tmp(\.[A-Za-z0-9]+){0,2}$/D';
		$deleted = 0;

		clearstatcache();

		foreach ( self::first_files( $folder . $base . '*.tmp*' ) as $file ) {
			if ( 1 !== preg_match( $pattern, basename( $file ) ) || ! is_file( $file ) ) {
				continue;
			}

			if ( ( time() - (int) filemtime( $file ) ) > Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER ) {
				wp_delete_file( $file );

				// a FTP or SSH filesystem owns the file: the PHP user cannot delete it
				if ( file_exists( $file ) && is_object( $GLOBALS['wp_filesystem'] ?? null ) && 'direct' !== $GLOBALS['wp_filesystem']->method ) {
					$GLOBALS['wp_filesystem']->delete( $file, false, 'f' );
				}

				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * Opting in by add_option(): protect the folder, link the old files.
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The value.
	 */
	public static function on_option_added( $option, $value ): void {

		self::on_opt_in( $value );
	}

	/**
	 * Opting in by update_option(): protect the folder, link the old files.
	 *
	 * @param mixed $old_value The previous value.
	 * @param mixed $value     The new value.
	 */
	public static function on_option_updated( $old_value, $value ): void {

		self::on_opt_in( $value );
	}

	/**
	 * The work of both listeners.
	 *
	 * @param mixed $value The new value of the private option.
	 */
	private static function on_opt_in( $value ): void {

		if ( 'yes' !== $value ) {
			return;
		}

		self::protect( Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() );
		self::link_to_private();
	}
}
