<?php
/**
 * The feed URL check and details for AI assistants (get-status): is the random part in use, what is left of the old names.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read only. Names only the old (guessable) files, never the random part.
 */
class Dicha_Skroutz_Feed_File_Status {

	/**
	 * The check "feed_url" of get-status. First match of: filter, off, no key, private file missing, old files kept, no index.php, ok.
	 *
	 * @return array{id: string, label: string, state: string, message: string, where: string}
	 */
	public static function check(): array {

		$base = Dicha_Skroutz_Feed_Paths::get_base_feed_filename();

		if ( Dicha_Skroutz_Feed_File_Name::set_by_filter() ) {
			return self::result( 'off', 'A developer filter sets the file name, so no random part is added.' );
		}

		if ( ! Dicha_Skroutz_Feed_File_Name::is_on() ) {
			return self::result( 'off', 'The feed URL has no random part and can be guessed. The person can turn on "Use a private feed URL" on the plugin\'s page.' );
		}

		if ( '' === Dicha_Skroutz_Feed_File_Name::key() ) {
			return self::result( 'error', 'The private feed URL is on but has no random part, so the feed is written to the guessable name. The person must press "Change the private URL" on the plugin\'s page.' );
		}

		$file = Dicha_Skroutz_Feed_Paths::feed_file_path( $base );

		if ( is_file( $file ) && ! Dicha_Skroutz_Feed_Folder::private_file_exists() ) {
			return self::result( 'attention', 'The private URL works after the next feed generation.' );
		}

		$kept = Dicha_Skroutz_Feed_Folder::kept_old_files();

		if ( [] !== $kept ) {
			return self::result( 'attention', 'The feed is also written to the old URL, which anyone can guess (' . implode( ', ', array_map( [ __CLASS__, 'xml_name' ], $kept ) ) . '). Remove it once Skroutz, BestPrice and every other marketplace read the new URL.' );
		}

		if ( ! Dicha_Skroutz_Feed_Folder::is_protected() ) {
			return self::result( 'attention', 'The feed folder has no index.php yet; it is added at the next generation.' );
		}

		return self::result( 'ok', 'The feed has a private URL.' );
	}

	/**
	 * Details of get-status, "feed_file_name". Never the random part.
	 *
	 * @return array{private: bool, set_by_filter: bool, private_file_ready: bool, old_urls: string[], old_file_linked: bool|null, folder_protected: bool}
	 */
	public static function details(): array {

		$base   = Dicha_Skroutz_Feed_Paths::get_base_feed_filename();
		$kept   = Dicha_Skroutz_Feed_Folder::kept_old_files();
		$urls   = [];
		$linked = [] === $kept ? null : true;

		foreach ( $kept as $name ) {
			$urls[] = Dicha_Skroutz_Feed_Paths::get_xml_file_url( $name );
			$stat   = @stat( Dicha_Skroutz_Feed_Paths::feed_file_path( $name ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- the file may vanish between the glob and here

			if ( ! is_array( $stat ) || $stat['nlink'] < 2 ) {
				$linked = false;
			}
		}

		return [
			'private'            => '' !== Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', $base ),
			'set_by_filter'      => Dicha_Skroutz_Feed_File_Name::set_by_filter(),
			'private_file_ready' => Dicha_Skroutz_Feed_Folder::private_file_exists(),
			'old_urls'           => $urls,
			'old_file_linked'    => $linked,
			'folder_protected'   => Dicha_Skroutz_Feed_Folder::is_protected(),
		];
	}

	/**
	 * A base name as a file name.
	 *
	 * @param string $name Base name.
	 */
	private static function xml_name( string $name ): string {

		return $name . '.xml';
	}

	/**
	 * A check in the shape of every check of get-status.
	 *
	 * @param string $state   State.
	 * @param string $message Message.
	 * @return array{id: string, label: string, state: string, message: string, where: string}
	 */
	private static function result( string $state, string $message ): array {

		return [
			'id'      => 'feed_url',
			'label'   => 'Feed URL',
			'state'   => $state,
			'message' => $message,
			'where'   => admin_url( 'admin.php?page=' . DICHA_SKROUTZ_FEED_SLUG ),
		];
	}
}
