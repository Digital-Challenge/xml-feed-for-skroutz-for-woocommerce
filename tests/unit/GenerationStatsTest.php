<?php
/**
 * Tests for the store of the last feed generations.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';

class GenerationStatsTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * The option as the stub stores it.
	 *
	 * @var mixed
	 */
	private $stored = [];

	/**
	 * Calls of update_option(): [ name, value, autoload ].
	 *
	 * @var array<int, array>
	 */
	private array $writes = [];

	/**
	 * Value of dicha_skroutz_feed_last_run.
	 *
	 * @var mixed
	 */
	private $last_run = false;

	/**
	 * Value of dicha_skroutz_feed_file_key.
	 *
	 * @var string
	 */
	private string $file_key = '';

	protected function set_up(): void {
		parent::set_up();

		$this->stored   = [];
		$this->writes   = [];
		$this->last_run = false;
		$this->file_key = '';

		Functions\when( 'sanitize_key' )->alias(
			static function ( $key ) {
				return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				if ( 'dicha_skroutz_feed_last_run' === $name ) {
					return $this->last_run;
				}
				if ( Dicha_Skroutz_Feed_File_Name::OPTION_KEY === $name ) {
					return $this->file_key;
				}
				return $this->stored;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->writes[] = [ $name, $value, $autoload ];
				$this->stored   = $value;
				return true;
			}
		);
	}

	private function sample_run( array $override = [] ): array {
		return array_merge(
			[
				'feed_type'          => 'skroutz',
				'started_at'         => 1796259604,
				'duration'           => 84.314,
				'memory_start'       => 100663296,
				'memory_peak_before' => 102760448,
				'memory_peak'        => 191365120,
				'memory_limit'       => 536870912,
				'products_queried'   => 2140,
				'products_exported'  => 2610,
				'products_skipped'   => 12,
				'result'             => 'success',
				'errors'             => [],
				'trigger'            => 'action_scheduler',
			],
			$override
		);
	}

	/**
	 * Kind: data. the run is stored normalised, first, autoload off.
	 */
	public function test_record_stores_the_normalised_run_first_without_autoload(): void {
		$this->stored = [ $this->sample_run( [ 'feed_type' => 'old' ] ) ];

		( new Dicha_Skroutz_Feed_Generation_Stats() )->record( $this->sample_run( [ 'extra' => 'x' ] ) );

		$this->assertCount( 1, $this->writes );
		$this->assertSame( Dicha_Skroutz_Feed_Generation_Stats::OPTION, $this->writes[0][0] );
		$this->assertFalse( $this->writes[0][2] );
		$this->assertSame( [ 'skroutz', 'old' ], array_column( $this->writes[0][1], 'feed_type' ) );
		$this->assertSame( 84.31, $this->writes[0][1][0]['duration'] );
		$this->assertArrayNotHasKey( 'extra', $this->writes[0][1][0] );
		$this->assertCount( 13, $this->writes[0][1][0] );
	}

	/**
	 * Kind: data. only 10 runs are kept.
	 */
	public function test_record_keeps_ten_runs(): void {
		$this->stored = array_fill( 0, 10, $this->sample_run( [ 'feed_type' => 'old' ] ) );

		( new Dicha_Skroutz_Feed_Generation_Stats() )->record( $this->sample_run() );

		$this->assertCount( 10, $this->writes[0][1] );
		$this->assertSame( 'skroutz', $this->writes[0][1][0]['feed_type'] );
	}

	/**
	 * Kind: data. a payload that is not a run writes nothing.
	 */
	public function test_record_ignores_bad_payloads(): void {
		$stats = new Dicha_Skroutz_Feed_Generation_Stats();
		$stats->record( 'text' );
		$stats->record( $this->sample_run( [ 'result' => 'weird' ] ) );
		$stats->record( [] );

		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: data. values are bounded and cleaned before they are stored.
	 */
	public function test_record_normalises_values(): void {
		( new Dicha_Skroutz_Feed_Generation_Stats() )->record(
			$this->sample_run(
				[
					'feed_type'         => '',
					'memory_peak'       => -5,
					'products_skipped'  => -1,
					'duration'          => -3,
					'trigger'           => 'hacker',
					'errors'            => [ str_repeat( 'é', 300 ), 'b', 'c', 'd' ],
				]
			)
		);
		$row = $this->writes[0][1][0];

		$this->assertSame( 'skroutz', $row['feed_type'] );
		$this->assertSame( 0, $row['memory_peak'] );
		$this->assertSame( 0, $row['products_skipped'] );
		$this->assertSame( 0.0, $row['duration'] );
		$this->assertSame( 'other', $row['trigger'] );
		$this->assertCount( 3, $row['errors'] );
		$this->assertSame( 200, mb_strlen( $row['errors'][0] ) );

		$this->writes = [];
		( new Dicha_Skroutz_Feed_Generation_Stats() )->record( $this->sample_run( [ 'feed_type' => 'Best Price!' . str_repeat( 'a', 60 ) ] ) );
		$this->assertSame( 40, strlen( $this->writes[0][1][0]['feed_type'] ) );
		$this->assertStringStartsWith( 'bestprice', $this->writes[0][1][0]['feed_type'] );
	}

	/**
	 * Kind: data. a damaged option reads as no runs, bad rows are dropped, nothing is written.
	 */
	public function test_runs_reads_defensively(): void {
		$stats        = new Dicha_Skroutz_Feed_Generation_Stats();
		$this->stored = 'garbage';
		$this->assertSame( [], $stats->runs() );

		$this->stored = [ 'x', $this->sample_run( [ 'result' => 'nope' ] ), $this->sample_run() ];
		$this->assertCount( 1, $stats->runs() );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: data. report converts units and applies the growth, percent and last_generation rules.
	 */
	public function test_report_formats_a_run(): void {
		$this->stored   = [ $this->sample_run() ];
		$this->last_run = '1796259688';

		$report = ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( '', 10 );
		$run    = $report['runs'][0];

		$this->assertSame( 96.0, $run['memory_start_mb'] );
		$this->assertSame( 182.5, $run['memory_peak_mb'] );
		$this->assertSame( 86.5, $run['memory_growth_mb'] );
		$this->assertSame( 512.0, $run['memory_limit_mb'] );
		$this->assertSame( 35.6, $run['memory_peak_percent'] );
		$this->assertSame( 84.31, $run['duration_seconds'] );
		$this->assertSame( gmdate( 'c', 1796259604 ), $run['started_at'] );
		$this->assertSame( gmdate( 'c', 1796259688 ), $report['last_generation'] );
		$this->assertSame( 1, $report['recorded'] );
		$this->assertSame( 10, $report['max_runs'] );
		$this->assertSame( [], $this->writes );
	}

	/**
	 * Kind: regression. A last run of 0 (never written by the plugin) is never generated, not 1970.
	 */
	public function test_report_last_generation_is_null_for_zero(): void {
		$this->stored   = [ $this->sample_run() ];
		$this->last_run = '0';

		$report = ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( '', 10 );

		$this->assertNull( $report['last_generation'] );
	}

	/**
	 * Kind: data. growth is null when earlier work reached the peak; percent is null at limit 0.
	 */
	public function test_report_null_growth_and_percent(): void {
		$this->stored = [ $this->sample_run( [ 'memory_peak' => 102760448, 'memory_limit' => 0 ] ) ];

		$report = ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( '', 10 );

		$this->assertNull( $report['runs'][0]['memory_growth_mb'] );
		$this->assertNull( $report['runs'][0]['memory_peak_percent'] );
		$this->assertNull( $report['last_generation'] );
	}

	/**
	 * Kind: data. growth never goes below 0.
	 */
	public function test_report_growth_is_not_negative(): void {
		$this->stored = [ $this->sample_run( [ 'memory_start' => 300000000 ] ) ];

		$report = ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( '', 10 );

		$this->assertSame( 0.0, $report['runs'][0]['memory_growth_mb'] );
	}

	/**
	 * Kind: data. the feed_type filter and the limit clamp; recorded counts every stored run.
	 */
	public function test_report_filters_and_clamps(): void {
		$this->stored = [ $this->sample_run(), $this->sample_run( [ 'feed_type' => 'bestprice' ] ), $this->sample_run() ];
		$stats        = new Dicha_Skroutz_Feed_Generation_Stats();

		$best = $stats->report( 'bestprice', 10 );
		$this->assertCount( 1, $best['runs'] );
		$this->assertSame( 3, $best['recorded'] );
		$this->assertSame( 'bestprice', $best['feed_type'] );

		$this->assertCount( 1, $stats->report( '', 0 )['runs'] );
		$this->assertCount( 3, $stats->report( '', 99 )['runs'] );
		$this->assertSame( [], $stats->report( 'nothing', 5 )['runs'] );
	}

	/**
	 * Kind: logic. the trigger is the first that holds.
	 */
	public function test_trigger_order(): void {
		$this->assertSame( 'action_scheduler', Dicha_Skroutz_Feed_Generation_Stats::trigger_from( true, true, true, true ) );
		$this->assertSame( 'manual', Dicha_Skroutz_Feed_Generation_Stats::trigger_from( false, true, true, true ) );
		$this->assertSame( 'wp_cli', Dicha_Skroutz_Feed_Generation_Stats::trigger_from( false, false, true, true ) );
		$this->assertSame( 'server_cron', Dicha_Skroutz_Feed_Generation_Stats::trigger_from( false, false, false, true ) );
		$this->assertSame( 'other', Dicha_Skroutz_Feed_Generation_Stats::trigger_from( false, false, false, false ) );
	}

	/**
	 * Kind: logic. only the success rows are averaged: rounding, null values skipped, max per field.
	 */
	public function test_aggregate_uses_success_rows_only(): void {
		$rows = [
			[ 'result' => 'success', 'duration_seconds' => 10.0, 'memory_peak_mb' => 100.0, 'memory_peak_percent' => 20.0, 'memory_growth_mb' => 30.0, 'products_exported' => 5, 'products_skipped' => 1 ],
			[ 'result' => 'failed', 'duration_seconds' => 999.0, 'memory_peak_mb' => 999.0, 'memory_peak_percent' => 99.0, 'memory_growth_mb' => 99.0, 'products_exported' => 999, 'products_skipped' => 999 ],
			[ 'result' => 'success', 'duration_seconds' => 15.01, 'memory_peak_mb' => 150.0, 'memory_peak_percent' => 25.5, 'memory_growth_mb' => null, 'products_exported' => 6, 'products_skipped' => 0 ],
			[ 'result' => 'success', 'duration_seconds' => 5.0, 'memory_peak_mb' => 120.0, 'memory_peak_percent' => null, 'memory_growth_mb' => null, 'products_exported' => 6, 'products_skipped' => 0 ],
		];

		$out = Dicha_Skroutz_Feed_Generation_Stats::aggregate( $rows );

		$this->assertSame(
			[
				'duration_seconds'    => 10.0,
				'memory_peak_mb'      => 123.33,
				'memory_peak_percent' => 22.8,
				'memory_growth_mb'    => 30.0,
				'products_exported'   => 6,
				'products_skipped'    => 0,
				'runs_counted'        => 3,
			],
			$out['averages']
		);
		$this->assertSame(
			[
				'duration_seconds'    => 15.01,
				'memory_peak_mb'      => 150.0,
				'memory_peak_percent' => 25.5,
			],
			$out['max']
		);
	}

	/**
	 * Kind: logic. a field with only null values is null; no success row gives null averages and max.
	 */
	public function test_aggregate_nulls(): void {
		$out = Dicha_Skroutz_Feed_Generation_Stats::aggregate( [ [ 'result' => 'success', 'duration_seconds' => 1.0, 'memory_peak_mb' => 2.0, 'memory_peak_percent' => null, 'memory_growth_mb' => null, 'products_exported' => 1, 'products_skipped' => 0 ] ] );
		$this->assertNull( $out['averages']['memory_growth_mb'] );
		$this->assertNull( $out['max']['memory_peak_percent'] );

		$none = [
			'averages' => null,
			'max'      => null,
		];
		$this->assertSame( $none, Dicha_Skroutz_Feed_Generation_Stats::aggregate( [] ) );
		$this->assertSame( $none, Dicha_Skroutz_Feed_Generation_Stats::aggregate( [ [ 'result' => 'failed' ], [ 'result' => 'lock_lost' ] ] ) );
	}

	/**
	 * Kind: logic. report() aggregates the rows left after the feed_type filter and the limit.
	 */
	public function test_report_aggregates_after_filter_and_limit(): void {
		$this->stored = [
			$this->sample_run( [ 'result' => 'failed' ] ),
			$this->sample_run( [ 'duration' => 20 ] ),
			$this->sample_run( [ 'duration' => 40, 'feed_type' => 'bestprice' ] ),
		];
		$stats        = new Dicha_Skroutz_Feed_Generation_Stats();

		$this->assertNull( $stats->report( '', 1 )['averages'] );
		$this->assertNull( $stats->report( 'nothing', 5 )['max'] );
		$this->assertSame( 20.0, $stats->report( 'skroutz', 10 )['averages']['duration_seconds'] );
		$this->assertSame( 1, $stats->report( 'skroutz', 10 )['averages']['runs_counted'] );
		$this->assertSame( 40.0, $stats->report( '', 10 )['max']['duration_seconds'] );
	}

	/**
	 * Kind: logic. an error that quotes the feed file's path never reaches an AI client with the random part, also when it sits at the cut.
	 */
	public function test_record_masks_the_random_part_before_the_cut(): void {
		$this->file_key = '9f3c2a7b1e4d6c8a';
		$path           = '/uploads/dc-export-feeds/skroutz-' . $this->file_key . '.xml';

		( new Dicha_Skroutz_Feed_Generation_Stats() )->record(
			$this->sample_run(
				[
					'result' => 'failed',
					'errors' => [ 'Could not write ' . $path, str_repeat( 'x', 185 ) . $path ],
				]
			)
		);

		$errors = $this->writes[0][1][0]['errors'];

		$this->assertSame( 'Could not write /uploads/dc-export-feeds/skroutz-[hidden].xml', $errors[0] );
		$this->assertStringNotContainsString( '9f3c2a7b', implode( '', $errors ) );
		$this->assertStringNotContainsString( '9f3c', $errors[1] );
	}
}
