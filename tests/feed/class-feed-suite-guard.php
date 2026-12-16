<?php
/**
 * Feed scenario suite (spec 018): the safety checks, the transaction and the database check.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refuses a site that is not a local one, holds the transaction of the run and proves, after the
 * rollback, that the database and the file folders are as they were.
 */
class Dicha_Skroutz_Feed_Suite_Guard {

	/**
	 * Statements that commit (R5), matched at the start of a statement.
	 */
	private const COMMITTING = '~^(?:CREATE|ALTER|DROP|TRUNCATE|RENAME|LOCK|UNLOCK|COMMIT|ROLLBACK|SAVEPOINT|RELEASE|XA|BEGIN|START\s+TRANSACTION|SET\s+(?:SESSION\s+|@@(?:session\.)?)?autocommit|GRANT|REVOKE|ANALYZE|OPTIMIZE|REPAIR|FLUSH|RESET|LOAD\s+(?:DATA|XML|INDEX)|CACHE\s+INDEX|INSTALL|UNINSTALL)\b~i';

	/**
	 * Checksum of every base table before the run.
	 *
	 * @var array<string,string>
	 */
	private array $before_sums = [];

	/**
	 * Files of the watched folders before the run (path => "size mtime").
	 *
	 * @var array<string,string>
	 */
	private array $before_files = [];

	/**
	 * The options (name => hash of the value) before the run, to name the ones that differ.
	 *
	 * @var array<string,string>
	 */
	private array $before_options = [];

	/**
	 * The database connection of the run.
	 *
	 * @var int
	 */
	private int $connection_id = 0;

	/**
	 * If the transaction is open.
	 *
	 * @var bool
	 */
	private bool $open = false;

	/**
	 * If the runner rolled back and checked (a normal end).
	 *
	 * @var bool
	 */
	private bool $finished = false;

	/**
	 * If a statement of the runner itself is running (never blocked).
	 *
	 * @var bool
	 */
	private bool $own = false;

	/**
	 * The statements the run tried and the filter blocked.
	 *
	 * @var string[]
	 */
	private array $blocked = [];

	/**
	 * What differs after the rollback.
	 *
	 * @var string[]
	 */
	private array $differences = [];

	/**
	 * Seconds spent in CHECKSUM TABLE.
	 *
	 * @var float
	 */
	private float $checksum_seconds = 0.0;

	/**
	 * The base tables of the database: name, engine, estimated rows.
	 *
	 * @var array<int,array{name:string,engine:string,rows:int}>
	 */
	private array $tables = [];

	/**
	 * The reasons to refuse the run, empty when it may run (R3). Nothing is written.
	 *
	 * @return string[]
	 */
	public function refusals(): array {
		$reasons = [];

		if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			$reasons[] = 'The suite runs only through WP-CLI (wp eval-file).';
		}

		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! in_array( $host, [ 'localhost', '127.0.0.1' ], true ) && ! preg_match( '~\.(test|local)$~', $host ) ) {
			$reasons[] = 'The site address (' . $host . ') is not local: localhost, 127.0.0.1, *.test or *.local only.';
		}

		if ( ! in_array( self::db_host_name( (string) DB_HOST ), [ 'localhost', '127.0.0.1', '::1' ], true ) ) {
			$reasons[] = 'DB_HOST (' . DB_HOST . ') is not on this machine: localhost, 127.0.0.1 or ::1 only.';
		}

		$reasons = array_merge( $reasons, $this->table_refusals() );

		if ( wp_using_ext_object_cache() ) {
			$reasons[] = 'A persistent object cache is in use: the rollback could not clear it.';
		}

		$unavailable = class_exists( 'Dicha_Skroutz_Feed_Creator' ) ? Dicha_Skroutz_Feed_Creator::preview_unavailable() : null;
		if ( null !== $unavailable ) {
			$reasons[] = 'The feed preview is unavailable: ' . $unavailable->get_error_message();
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			$reasons[] = 'WooCommerce is not active.';
		}

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			$reasons[] = 'The permalink structure is empty: the expected links are written for pretty permalinks.';
		}

		return $reasons;
	}

	/**
	 * Waits until a wp-cron request that WordPress spawned at the start of this process has finished: it writes
	 * to the database in another process, which the database check would report. Reads only.
	 *
	 * @param int $max_seconds The longest wait.
	 *
	 * @return string The reason to refuse when it is still running, '' otherwise.
	 */
	public function wait_for_cron( int $max_seconds = 75 ): string {
		global $wpdb;

		$until  = time() + $max_seconds;
		$waited = false;

		do {
			$lock = (float) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", '_transient_doing_cron' ) );

			if ( $lock <= 0 || microtime( true ) - $lock > 65 ) {
				// The request deletes its lock before its own shutdown functions have written.
				if ( $waited ) {
					sleep( 3 );
				}

				return '';
			}

			$waited = true;

			sleep( 1 );
		} while ( time() < $until );

		return 'A wp-cron request is still running (its lock doing_cron is set): repeat the run in a minute.';
	}

	/**
	 * The host part of DB_HOST, without port or socket.
	 *
	 * @param string $db_host DB_HOST.
	 *
	 * @return string
	 */
	public static function db_host_name( string $db_host ): string {
		$db_host = trim( $db_host );

		if ( 0 === strpos( $db_host, '[' ) ) {
			$end = strpos( $db_host, ']' );

			return false === $end ? $db_host : substr( $db_host, 1, $end - 1 );
		}

		if ( substr_count( $db_host, ':' ) > 1 ) {
			return $db_host;
		}

		return explode( ':', $db_host, 2 )[0];
	}

	/**
	 * Reasons about the tables: a name outside the allowed characters or an engine that is not InnoDB.
	 *
	 * @return string[]
	 */
	private function table_refusals(): array {
		$reasons = [];

		foreach ( $this->tables() as $table ) {
			if ( ! preg_match( '/^[A-Za-z0-9_$]+$/', $table['name'] ) ) {
				$reasons[] = 'The table name "' . $table['name'] . '" has characters the suite does not accept.';
			} elseif ( 'InnoDB' !== $table['engine'] ) {
				$reasons[] = 'The table ' . $table['name'] . ' uses the engine "' . $table['engine'] . '", not InnoDB: a rollback would not undo its writes.';
			}
		}

		return $reasons;
	}

	/**
	 * The base tables of the database, from information_schema.
	 *
	 * @return array<int,array{name:string,engine:string,rows:int}>
	 */
	public function tables(): array {
		global $wpdb;

		if ( [] === $this->tables ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT TABLE_NAME AS name, ENGINE AS engine, TABLE_ROWS AS table_rows FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_TYPE = %s ORDER BY TABLE_NAME',
					DB_NAME,
					'BASE TABLE'
				),
				ARRAY_A
			);

			foreach ( (array) $rows as $row ) {
				$this->tables[] = [
					'name'   => (string) $row['name'],
					'engine' => (string) $row['engine'],
					'rows'   => (int) $row['table_rows'],
				];
			}
		}

		return $this->tables;
	}

	/**
	 * The table with the most rows (an estimate of information_schema).
	 *
	 * @return array{name:string,rows:int}
	 */
	public function largest_table(): array {
		$largest = [
			'name' => '',
			'rows' => 0,
		];

		foreach ( $this->tables() as $table ) {
			if ( $table['rows'] >= $largest['rows'] ) {
				$largest = [
					'name' => $table['name'],
					'rows' => $table['rows'],
				];
			}
		}

		return $largest;
	}

	/**
	 * CHECKSUM TABLE of every base table.
	 *
	 * @return array<string,string> Table => checksum.
	 */
	public function checksums(): array {
		global $wpdb;

		$started = microtime( true );
		$sums    = [];
		$names   = [];

		foreach ( $this->tables() as $table ) {
			if ( preg_match( '/^[A-Za-z0-9_$]+$/', $table['name'] ) ) {
				$names[] = '`' . $table['name'] . '`';
			}
		}

		foreach ( array_chunk( $names, 40 ) as $chunk ) {
			$rows = $wpdb->get_results( 'CHECKSUM TABLE ' . implode( ', ', $chunk ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- names come from information_schema and match ^[A-Za-z0-9_$]+$.

			foreach ( (array) $rows as $row ) {
				$name          = substr( (string) $row['Table'], strlen( DB_NAME ) + 1 );
				$sums[ $name ] = (string) $row['Checksum'];
			}
		}

		$this->checksum_seconds += microtime( true ) - $started;

		return $sums;
	}

	/**
	 * The files of the feed folder and of the WooCommerce log folder.
	 *
	 * @return array<string,string> Path => "size mtime", or "absent" for a missing folder.
	 */
	public function files(): array {
		clearstatcache();

		$folders = [ Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() ];
		if ( defined( 'WC_LOG_DIR' ) ) {
			$folders[] = WC_LOG_DIR;
		}

		$files = [];

		foreach ( $folders as $folder ) {
			if ( ! is_dir( $folder ) ) {
				$files[ $folder ] = 'absent';
				continue;
			}

			$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ) );

			foreach ( $iterator as $file ) {
				$files[ wp_normalize_path( $file->getPathname() ) ] = $file->getSize() . ' ' . $file->getMTime();
			}
		}

		ksort( $files );

		return $files;
	}

	/**
	 * Takes the "before" of the checks, starts the transaction, blocks the committing statements and
	 * registers the shutdown function that rolls back when the run dies (R4, R5, R6).
	 *
	 * @return bool False when START TRANSACTION failed (R30): nothing was written and the run is refused.
	 */
	public function begin(): bool {
		$this->before_sums  = $this->checksums();
		$this->before_files = $this->files();
		$this->before_options = $this->options_snapshot();

		$this->connection_id = $this->connection_id();

		if ( ! $this->own( 'START TRANSACTION' ) ) {
			return false;
		}

		$this->open = true;

		add_filter( 'query', [ $this, 'filter_query' ], PHP_INT_MAX );

		// WordPress spawns wp-cron at `shutdown` when events are due: it would write the lock transient after the run.
		add_filter( 'pre_get_ready_cron_jobs', '__return_empty_array', PHP_INT_MAX );
		register_shutdown_function( [ $this, 'on_shutdown' ] );

		return true;
	}

	/**
	 * Ends the transaction, flushes the cache and runs the checks of R4.
	 *
	 * @return void
	 */
	public function rollback(): void {
		remove_filter( 'query', [ $this, 'filter_query' ], PHP_INT_MAX );

		if ( $this->open ) {
			$this->own( 'ROLLBACK' );
			$this->open = false;
		}

		wp_cache_flush();

		$this->differences = $this->compare();
		$this->finished    = true;
	}

	/**
	 * What differs from the "before": connection, tables, files. Empty when nothing does.
	 *
	 * @return string[]
	 */
	public function differences(): array {
		return $this->differences;
	}

	/**
	 * The checks of R4 against the "before".
	 *
	 * @return string[]
	 */
	private function compare(): array {
		global $wpdb;

		$differences = [];
		$connection  = $this->connection_id();

		if ( $connection !== $this->connection_id ) {
			$differences[] = 'the database connection changed (' . $this->connection_id . ' to ' . $connection . '): the transaction is lost';
		}

		$after = $this->checksums();
		foreach ( array_unique( array_merge( array_keys( $this->before_sums ), array_keys( $after ) ) ) as $table ) {
			if ( ( $this->before_sums[ $table ] ?? null ) !== ( $after[ $table ] ?? null ) ) {
				$differences[] = 'table ' . $table . ' differs';
			}
		}

		if ( in_array( 'table ' . $wpdb->options . ' differs', $differences, true ) ) {
			$differences = array_merge( $differences, $this->option_differences() );
		}

		$files = $this->files();
		foreach ( array_unique( array_merge( array_keys( $this->before_files ), array_keys( $files ) ) ) as $path ) {
			if ( ( $this->before_files[ $path ] ?? null ) !== ( $files[ $path ] ?? null ) ) {
				$differences[] = 'file ' . $path . ' differs';
			}
		}

		return $differences;
	}

	/**
	 * The options of the site with a hash of each value.
	 *
	 * @return array<string,string>
	 */
	private function options_snapshot(): array {
		global $wpdb;

		$rows = $wpdb->get_results( "SELECT option_name, MD5(option_value) AS hash FROM {$wpdb->options}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name is wpdb's own.

		return array_column( (array) $rows, 'hash', 'option_name' );
	}

	/**
	 * The names of the options that are new, gone or changed since the run began (at most 15).
	 *
	 * @return string[]
	 */
	private function option_differences(): array {
		$now   = $this->options_snapshot();
		$names = array_unique( array_merge( array_keys( $this->before_options ), array_keys( $now ) ) );
		$lines = [];

		foreach ( $names as $name ) {
			if ( ( $this->before_options[ $name ] ?? null ) !== ( $now[ $name ] ?? null ) ) {
				$lines[] = '  option ' . $name . ( isset( $this->before_options[ $name ] ) ? ( isset( $now[ $name ] ) ? ' changed' : ' is gone' ) : ' is new' );
			}
		}

		return count( $lines ) > 15 ? array_merge( array_slice( $lines, 0, 15 ), [ '  ... and ' . ( count( $lines ) - 15 ) . ' more options' ] ) : $lines;
	}

	/**
	 * The shutdown function: a dead run is rolled back and checked; after a normal end the checks run once more.
	 *
	 * @return void
	 */
	public function on_shutdown(): void {
		if ( $this->open ) {
			$this->rollback();
			echo "The run ended before its end: the transaction was rolled back.\n";
			echo $this->summary(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI text.
			exit( [] === $this->differences ? 1 : 3 );
		}

		if ( $this->finished ) {
			$late = $this->compare();

			if ( [] !== $late ) {
				$this->differences = $late;
				echo "A shutdown callback wrote:\n" . $this->summary(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI text.
				exit( 3 );
			}
		}
	}

	/**
	 * The lines of the database check, for the report and the shutdown function.
	 *
	 * @return string
	 */
	public function summary(): string {
		$files    = array_values( array_filter( $this->differences, fn( $line ) => 0 === strpos( $line, 'file ' ) ) );
		$database = array_values( array_diff( $this->differences, $files ) );
		$text     = '';

		if ( [] === $database ) {
			$text .= 'Database check: PASS (' . count( $this->before_sums ) . " tables, same connection)\n";
		} else {
			global $wpdb;

			$text .= "Database check: FAIL\n  " . implode( "\n  ", $database ) . "\n";
			$text .= Dicha_Skroutz_Feed_Suite_Activity::only_activity( $database, $wpdb->prefix )
				? "  Site activity during the run, not suite leftovers: close wp-admin and run again.\n"
				: "  Inspect these tables and rows first (fixtures carry the meta `_dicha_skroutz_feed_suite`). The backup in docs/decisions.md (InnoDB conversion, 2026-12-14) is the database of that day: restoring it loses every later change, so restore only when the rows are suite leftovers.\n";
		}

		if ( [] === $files ) {
			return $text . "Folders check: PASS (feed folder and WooCommerce logs unchanged)\n";
		}

		return $text . "Folders check: FAIL\n  " . implode( "\n  ", $files ) . "\n";
	}

	/**
	 * The statements the run tried that would commit, blocked.
	 *
	 * @return string[]
	 */
	public function blocked_statements(): array {
		return $this->blocked;
	}

	/**
	 * Seconds spent in CHECKSUM TABLE so far.
	 *
	 * @return float
	 */
	public function checksum_seconds(): float {
		return $this->checksum_seconds;
	}

	/**
	 * The filter on wpdb's query: blocks and records a statement that would commit.
	 *
	 * @param mixed $query The statement.
	 *
	 * @return mixed
	 */
	public function filter_query( $query ) {
		if ( $this->own || ! is_string( $query ) || ! self::commits( $query ) ) {
			return $query;
		}

		$this->blocked[] = mb_substr( trim( $query ), 0, 200 );

		return '';
	}

	/**
	 * If a statement would commit (R5), after spaces and comments.
	 *
	 * @param string $query The statement.
	 *
	 * @return bool
	 */
	public static function commits( string $query ): bool {
		$query = (string) preg_replace( '~^(?:\s+|/\*.*?\*/|--[^\n]*\n?|#[^\n]*\n?)+~s', '', $query );

		return 1 === preg_match( self::COMMITTING, $query );
	}

	/**
	 * The id of the database connection.
	 *
	 * @return int
	 */
	private function connection_id(): int {
		global $wpdb;

		return (int) $wpdb->get_var( 'SELECT CONNECTION_ID()' );
	}

	/**
	 * Runs one statement of the runner itself.
	 *
	 * @param string $sql START TRANSACTION or ROLLBACK.
	 *
	 * @return bool False when the statement failed.
	 */
	private function own( string $sql ): bool {
		global $wpdb;

		$this->own = true;

		try {
			$result = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- a constant statement of the runner.
		} finally {
			$this->own = false;
		}

		return false !== $result;
	}
}
