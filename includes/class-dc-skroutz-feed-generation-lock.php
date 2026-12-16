<?php

/**
 * A lock so that only one generation of a feed type runs at a time, from any trigger.
 *
 * Atomic like WP_Upgrader::create_lock(): INSERT IGNORE on the options table, a compare-and-swap
 * to take over a stale lock, and a release that only deletes the lock of this run.
 */
class Dicha_Skroutz_Feed_Generation_Lock {

	/**
	 * Prefix of the option that holds the lock, the sanitized feed type follows.
	 */
	public const OPTION_PREFIX = 'dicha_skroutz_feed_generation_lock_';

	/**
	 * Seconds without a heartbeat after which a lock counts as stale (a crashed run).
	 */
	public const STALE_AFTER = 600;

	/**
	 * Minimum seconds between two heartbeat writes.
	 */
	public const HEARTBEAT_EVERY = 30;

	/**
	 * The name of the lock option of this feed type.
	 *
	 * @var string
	 */
	private string $option_name;

	/**
	 * The token of the lock this run holds, empty if none.
	 *
	 * @var string
	 */
	private string $token = '';

	/**
	 * When the lock was last written by this run.
	 *
	 * @var int
	 */
	private int $last_beat = 0;


	/**
	 * Constructor.
	 *
	 * @param string $feed_type The feed type, each one has its own lock.
	 */
	public function __construct( string $feed_type ) {

		$this->option_name = self::option_name( $feed_type );
	}


	/**
	 * The name of the lock option of a feed type.
	 *
	 * @param string $feed_type The feed type.
	 */
	public static function option_name( string $feed_type ): string {

		return self::OPTION_PREFIX . sanitize_key( $feed_type );
	}


	/**
	 * Time of the lock of a feed type, read fresh from the database.
	 *
	 * @param string $feed_type The feed type.
	 *
	 * @return int|null Unix time of the last heartbeat, null when there is no lock.
	 */
	public static function read_time( string $feed_type ): ?int {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the lock rows are written by direct queries and must be read fresh
		$value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
				self::option_name( $feed_type )
			)
		);

		return is_string( $value ) && '' !== $value ? (int) $value : null;
	}


	/**
	 * Whether a lock time is old enough for a run to take the lock over.
	 *
	 * @param int $lock_time Unix time of the lock.
	 * @param int $now       Unix time now.
	 */
	public static function is_stale( int $lock_time, int $now ): bool {

		return ( $now - $lock_time ) >= self::STALE_AFTER;
	}


	/**
	 * Whether a generation of any feed type holds a lock that is not stale.
	 *
	 * @param int $now Unix time now.
	 */
	public static function any_running( int $now ): bool {

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the lock rows are written by direct queries and must be read fresh
		$values = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::OPTION_PREFIX ) . '%'
			)
		);

		foreach ( (array) $values as $value ) {
			if ( ! self::is_stale( (int) $value, $now ) ) {
				return true;
			}
		}

		return false;
	}


	/**
	 * Returns the name of the lock option.
	 *
	 * @return string
	 */
	public function get_option_name(): string {

		return $this->option_name;
	}


	/**
	 * Tries to take the lock.
	 *
	 * @return bool True if the lock was taken, false if another run holds it.
	 */
	public function acquire(): bool {

		global $wpdb;

		$token = time() . ':' . wp_generate_password( 12, false );

		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$this->option_name,
				$token
			)
		);

		if ( 1 === $inserted ) {
			return $this->took( $token );
		}

		$current = $wpdb->get_var(
			$wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $this->option_name )
		);

		if ( ! is_string( $current ) || ! self::is_stale( (int) $current, time() ) ) {
			return false;
		}

		// Stale lock of a crashed run: take it over only if nobody else did meanwhile.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$token,
				$this->option_name,
				$current
			)
		);

		return 1 === $updated && $this->took( $token );
	}


	/**
	 * Heartbeat: refreshes the timestamp of the lock this run holds, so a long run is not taken over as stale.
	 *
	 * Writes at most once per HEARTBEAT_EVERY seconds.
	 *
	 * @return bool False if this run lost the lock (it was taken over), true otherwise.
	 */
	public function refresh(): bool {

		global $wpdb;

		if ( '' === $this->token ) return false;

		if ( ( time() - $this->last_beat ) < self::HEARTBEAT_EVERY ) return true;

		$new_token = time() . ':' . wp_generate_password( 12, false );

		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$new_token,
				$this->option_name,
				$this->token
			)
		);

		$this->flush_cache();

		if ( 1 !== $updated ) {
			$this->token = '';
			return false;
		}

		$this->token     = $new_token;
		$this->last_beat = time();

		return true;
	}


	/**
	 * Releases the lock, only if this run holds it.
	 *
	 * @return void
	 */
	public function release(): void {

		global $wpdb;

		if ( '' === $this->token ) return;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
				$this->option_name,
				$this->token
			)
		);

		$this->token = '';
		$this->flush_cache();
	}


	/**
	 * Remembers the token of the lock this run took.
	 *
	 * @param string $token The token.
	 *
	 * @return bool Always true.
	 */
	private function took( string $token ): bool {

		$this->token     = $token;
		$this->last_beat = time();
		$this->flush_cache();

		return true;
	}


	/**
	 * Clears the object cache entries of the lock option, as it is written with direct queries.
	 *
	 * @return void
	 */
	private function flush_cache(): void {

		wp_cache_delete( $this->option_name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}
}
