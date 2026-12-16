<?php
/**
 * Feed scenario suite (spec 018): the runner.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refuses an unsafe site, runs the scenario groups inside one transaction that is rolled back, and
 * returns the exit code: 0 all passed, 1 a scenario or invariant failed, 2 refused, 3 the database or files differ.
 */
class Dicha_Skroutz_Feed_Suite_Runner {

	/**
	 * The groups, in the order of a run without arguments.
	 */
	public const GROUPS = [ 'variable-core', 'variable', 'query', 'simple', 'profiles', 'hooks' ];

	/**
	 * @var Dicha_Skroutz_Feed_Suite_Guard
	 */
	private Dicha_Skroutz_Feed_Suite_Guard $guard;

	/**
	 * @var Dicha_Skroutz_Feed_Suite_Settings
	 */
	private Dicha_Skroutz_Feed_Suite_Settings $settings;

	/**
	 * @var Dicha_Skroutz_Feed_Suite_Fixtures
	 */
	private Dicha_Skroutz_Feed_Suite_Fixtures $fixtures;

	/**
	 * @var Dicha_Skroutz_Feed_Suite_Compare
	 */
	private Dicha_Skroutz_Feed_Suite_Compare $compare;

	/**
	 * @var Dicha_Skroutz_Feed_Suite_Report
	 */
	private Dicha_Skroutz_Feed_Suite_Report $report;

	/**
	 * PHP warnings and notices raised from this plugin's files during a build.
	 *
	 * @var string[]
	 */
	private array $notices = [];

	/**
	 * PHP deprecations raised from this plugin's files (listed, not failures).
	 *
	 * @var string[]
	 */
	private array $deprecations = [];

	/**
	 * The hook isolation of the run.
	 *
	 * @var Dicha_Skroutz_Feed_Suite_Hooks
	 */
	private Dicha_Skroutz_Feed_Suite_Hooks $hooks;

	/**
	 * The number of blocked statements already reported.
	 *
	 * @var int
	 */
	private int $blocked_seen = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->guard    = new Dicha_Skroutz_Feed_Suite_Guard();
		$this->settings = new Dicha_Skroutz_Feed_Suite_Settings();
		$this->fixtures = new Dicha_Skroutz_Feed_Suite_Fixtures();
		$this->compare  = new Dicha_Skroutz_Feed_Suite_Compare( $this->fixtures );
		$this->report   = new Dicha_Skroutz_Feed_Suite_Report();
		$this->hooks    = new Dicha_Skroutz_Feed_Suite_Hooks();
	}

	/**
	 * Runs the groups (all when none is given).
	 *
	 * @param string[] $groups The group names.
	 *
	 * @return int The exit code.
	 */
	public function run( array $groups ): int {
		$groups  = [] === $groups ? self::GROUPS : $groups;
		$unknown = array_diff( $groups, self::GROUPS );

		if ( [] !== $unknown ) {
			$this->report->line( 'Refused: unknown group ' . implode( ', ', $unknown ) . '. Groups: ' . implode( ', ', self::GROUPS ) );

			return 2;
		}

		$refusals = $this->guard->refusals();

		if ( [] === $refusals ) {
			$refusals = array_filter( [ $this->guard->wait_for_cron(), Dicha_Skroutz_Feed_Suite_Activity::refusal() ] );
		}

		if ( [] !== $refusals ) {
			foreach ( $refusals as $reason ) {
				$this->report->line( 'Refused: ' . $reason );
			}

			return 2;
		}

		$started   = microtime( true );
		$memory    = memory_get_peak_usage( true );
		$isolation = $this->hooks->isolate();

		$this->report->header( $groups, $isolation );

		if ( ! $this->guard->begin() ) {
			$this->report->line( 'Refused: START TRANSACTION failed (the database does not support transactions here). Nothing was written.' );

			return 2;
		}

		$profiles = [];
		$run_time = 0.0;

		try {
			$run_started = microtime( true );
			$profiles    = $this->run_groups( $groups );

			$this->run_invariants( $profiles );

			$run_time = microtime( true ) - $run_started;
		} catch ( Throwable $e ) {
			$this->report->tally( false );
			$this->report->line( '[FAIL] the run stopped: ' . get_class( $e ) . ': ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')' );
		}

		$this->settings->clear();
		$this->guard->rollback();

		$this->report_end( $started, $run_time, $memory );

		if ( [] !== $this->guard->differences() ) {
			return 3;
		}

		return $this->report->failed() > 0 ? 1 : 0;
	}

	/**
	 * Runs the scenarios of the groups.
	 *
	 * @param string[] $groups The groups.
	 *
	 * @return string[] The profiles the scenarios used.
	 */
	private function run_groups( array $groups ): array {
		$profiles = [];

		foreach ( $groups as $group ) {
			$file = __DIR__ . '/scenarios/' . $group . '.php';

			if ( ! is_file( $file ) ) {
				$this->report->note( 'group ' . $group . ' has no scenarios yet' );
				continue;
			}

			$scenarios = require $file;

			foreach ( $scenarios as $scenario ) {
				$profile    = (string) ( $scenario['profile'] ?? 'base' );
				$profiles[] = $profile;
				$failures   = $this->run_scenario( $scenario );

				if ( null === $failures ) {
					$this->report->skip( (string) $scenario['id'], $profile, 'the site has no third-party callback on ' . implode( ', ', (array) $scenario['keep_hooks'] ) . ' (the scenario needs the site\'s own)' );
					continue;
				}

				$this->report->scenario( (string) $scenario['id'], $profile, (string) ( $scenario['pinned'] ?? '' ), $failures );
			}
		}

		return array_values( array_unique( $profiles ) );
	}

	/**
	 * Runs one scenario (R10) and returns its failures.
	 *
	 * @param array<string,mixed> $scenario The scenario.
	 *
	 * @return string[]|null The failures; null when the scenario needs a third-party callback the site does not have (SKIP).
	 */
	private function run_scenario( array $scenario ): ?array {
		$failures = [];
		$added    = [];
		$kept     = [];

		try {
			// R38: the scenario keeps the site's own callbacks of these hooks (e.g. a Greeklish sanitize_title) for its run.
			foreach ( (array) ( $scenario['keep_hooks'] ?? [] ) as $hook ) {
				if ( 0 === $this->hooks->restore( (string) $hook ) ) {
					return null;
				}

				$kept[] = (string) $hook;
			}

			$profile = $this->settings->profile( (string) ( $scenario['profile'] ?? 'base' ) );

			$this->fixtures->begin_scenario();
			$this->settings->apply( $profile );
			$this->fixtures->remember( ( $scenario['build'] )( $this->fixtures ) );
			$this->settings->apply( array_merge( $profile, (array) $this->compare->resolve( $scenario['settings'] ?? [] ) ) );

			foreach ( (array) ( $scenario['hooks'] ?? [] ) as $hook => $definition ) {
				add_filter( (string) $hook, $definition[0], (int) ( $definition[1] ?? 10 ), (int) ( $definition[2] ?? 1 ) );
				$added[ $hook ] = $definition;
			}

			$ids                   = array_map( [ $this->fixtures, 'id' ], (array) $scenario['preview'] );
			[ $result, $document ] = $this->build( $ids );

			$expect   = (array) $scenario['expect'];
			$in_query = array_map( [ $this->fixtures, 'id' ], (array) ( $expect['in_query'] ?? [] ) );

			$failures = array_merge(
				$this->compare->in_query( $in_query, (array) $result['in_query'] ),
				null === $document
					? [ 'build_xml() returned null: the document is not well-formed XML' ]
					: $this->compare->products( (array) $this->compare->resolve( $expect['products'] ?? [] ), Dicha_Skroutz_Feed_Suite_Xml::products( $document ) ),
				$this->compare->errors( (array) $this->compare->resolve( $expect['errors'] ?? [] ), (array) $result['errors'] ),
				$this->build_problems()
			);
		} catch ( Throwable $e ) {
			$failures[] = get_class( $e ) . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')';
		} finally {
			foreach ( $added as $hook => $definition ) {
				remove_filter( (string) $hook, $definition[0], (int) ( $definition[1] ?? 10 ) );
			}

			foreach ( $kept as $hook ) {
				$this->hooks->release( $hook );
			}
		}

		return array_merge( $failures, $this->blocked_problems() );
	}

	/**
	 * Previews the products and writes the XML with the generation's own code, watching for what must not happen.
	 *
	 * @param int[] $ids The product ids.
	 *
	 * @return array{0:array<string,mixed>,1:?string} The preview result and the document.
	 */
	private function build( array $ids ): array {
		$this->settings->watch( true );
		set_error_handler( [ $this, 'on_php_error' ] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- collects the notices of the plugin's own files.

		try {
			$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );
			$result  = $creator->preview_products( $ids );

			if ( is_wp_error( $result ) ) {
				throw new RuntimeException( 'preview_products() failed: ' . $result->get_error_code() . ' ' . $result->get_error_message() );
			}

			$document = $creator->build_xml( (array) $result['nodes'], '' );
		} finally {
			restore_error_handler();
			$this->settings->watch( false );
		}

		return [ $result, $document ];
	}

	/**
	 * Failures noticed during a build: options read without a pin, PHP warnings of the plugin's files.
	 *
	 * @return string[]
	 */
	private function build_problems(): array {
		$problems      = array_merge( $this->settings->unpinned_reads(), $this->notices );
		$this->notices = [];

		return $problems;
	}

	/**
	 * Failures for the statements the guard blocked since the last call.
	 *
	 * @return string[]
	 */
	private function blocked_problems(): array {
		$blocked            = $this->guard->blocked_statements();
		$new                = array_slice( $blocked, $this->blocked_seen );
		$this->blocked_seen = count( $blocked );

		return array_map( fn( $statement ) => 'blocked statement (it would commit): ' . $statement, $new );
	}

	/**
	 * The error handler of a build: keeps the warnings of this plugin's files, swallows the others.
	 *
	 * @param int    $number  The error level.
	 * @param string $message The message.
	 * @param string $file    The file.
	 * @param int    $line    The line.
	 *
	 * @return bool
	 */
	public function on_php_error( int $number, string $message, string $file, int $line ): bool {
		if ( 0 === ( error_reporting() & $number ) || E_USER_ERROR === $number ) {
			return false;
		}

		if ( $this->from_plugin( $file ) ) {
			$text = $message . ' (' . str_replace( wp_normalize_path( DICHA_SKROUTZ_FEED_PLUGIN_DIR ), '', wp_normalize_path( $file ) ) . ':' . $line . ')';

			if ( in_array( $number, [ E_DEPRECATED, E_USER_DEPRECATED ], true ) ) {
				$this->deprecations[ $text ] = $text;
			} else {
				$this->notices[] = 'PHP notice or warning: ' . $text;
			}
		}

		return true;
	}

	/**
	 * If an error comes from this plugin's own files: raised in one, or by WordPress for a call made from one.
	 *
	 * @param string $file The file the error was raised in.
	 *
	 * @return bool
	 */
	private function from_plugin( string $file ): bool {
		$plugin = wp_normalize_path( DICHA_SKROUTZ_FEED_PLUGIN_DIR );

		if ( 0 === strpos( wp_normalize_path( $file ), $plugin ) ) {
			return true;
		}

		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 12 ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- attributes a WordPress notice to the plugin's code.
			if ( isset( $frame['file'] ) && 0 === strpos( wp_normalize_path( $frame['file'] ), $plugin . 'admin/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Previews every fixture product once per profile and checks the invariants of R11.
	 *
	 * @param string[] $profiles The profiles the scenarios used.
	 *
	 * @return void
	 */
	private function run_invariants( array $profiles ): void {
		$this->report->line( '' );

		foreach ( $profiles as $profile ) {
			$violations = [];
			$count      = 0;

			try {
				$this->settings->apply( $this->settings->profile( $profile ) );
				[ $result, $document ] = $this->build( $this->fixtures->all_product_ids() );

				$count      = count( (array) $result['nodes'] );
				$violations = null === $document ? [ 'build_xml() returned null' ] : Dicha_Skroutz_Feed_Suite_Xml::invariants( $document );
			} catch ( Throwable $e ) {
				$violations[] = get_class( $e ) . ': ' . $e->getMessage();
			}

			$this->report->invariants( $profile, $count, array_merge( $violations, $this->build_problems(), $this->blocked_problems() ) );
		}
	}

	/**
	 * Prints the database check, the deprecations, the measurements and the totals.
	 *
	 * @param float $started  The start of the run.
	 * @param float $run_time Seconds of the scenarios and invariants, without the checks of the database.
	 * @param int   $memory   The peak memory (bytes) before the run.
	 *
	 * @return void
	 */
	private function report_end( float $started, float $run_time, int $memory ): void {
		$this->report->line( '' );
		$this->report->line( rtrim( $this->guard->summary() ) );

		foreach ( $this->deprecations as $deprecation ) {
			$this->report->note( 'deprecation: ' . $deprecation );
		}

		$largest = $this->guard->largest_table();

		$this->report->line( 'Scenarios and invariants: ' . round( $run_time, 1 ) . ' s; CHECKSUM TABLE: ' . round( $this->guard->checksum_seconds(), 1 ) . ' s over ' . count( $this->guard->tables() ) . ' tables (largest ' . $largest['name'] . ', about ' . $largest['rows'] . ' rows)' );
		$this->report->line( 'Memory: peak ' . round( memory_get_peak_usage( true ) / 1048576 ) . ' MB, +' . round( ( memory_get_peak_usage( true ) - $memory ) / 1048576 ) . ' MB over the start of the run' );
		$this->report->totals( microtime( true ) - $started );
	}
}
