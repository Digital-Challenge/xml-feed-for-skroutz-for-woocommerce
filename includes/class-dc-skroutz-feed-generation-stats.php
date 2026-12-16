<?php
/**
 * The numbers of the last feed generations (spec 010).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the last runs of the feed generation in one non-autoloaded option, fed by the action
 * `dicha_skroutz_feed/generation/finished`, and reports them.
 */
class Dicha_Skroutz_Feed_Generation_Stats {

	const OPTION = 'dicha_skroutz_feed_generation_stats';

	const HOOK = 'dicha_skroutz_feed/generation/finished';

	const MAX_RUNS = 10;

	const RESULTS = [ 'success', 'failed', 'lock_lost' ];

	const TRIGGERS = [ 'action_scheduler', 'manual', 'wp_cli', 'server_cron', 'other' ];

	/**
	 * Callback of the action: stores the run, newest first.
	 *
	 * @param mixed $run The run, see the action's payload.
	 */
	public function record( $run ): void {
		$row = $this->normalise( $run );
		if ( null === $row ) {
			return;
		}

		$runs = array_slice( array_merge( [ $row ], $this->runs() ), 0, self::MAX_RUNS );

		update_option( self::OPTION, $runs, false );
	}

	/**
	 * The stored runs, newest first. Never writes.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function runs(): array {
		$stored = get_option( self::OPTION, [] );
		if ( ! is_array( $stored ) ) {
			return [];
		}

		$runs = [];
		foreach ( $stored as $row ) {
			$row = $this->normalise( $row );
			if ( null === $row ) {
				continue;
			}
			$runs[] = $row;
			if ( count( $runs ) >= self::MAX_RUNS ) {
				break;
			}
		}

		return $runs;
	}

	/**
	 * The runs for an assistant: MB, ISO dates, growth and percent of the limit. Never writes.
	 *
	 * @param string $feed_type Only runs of this type, '' for every type.
	 * @param int    $limit     Most runs returned, 1 to MAX_RUNS.
	 * @return array{runs: array<int, array<string, mixed>>, recorded: int, max_runs: int, feed_type: string, last_generation: string|null, averages: array<string, int|float|null>|null, max: array<string, float|null>|null}
	 */
	public function report( string $feed_type, int $limit ): array {
		$limit  = max( 1, min( self::MAX_RUNS, $limit ) );
		$stored = $this->runs();
		$out    = [];

		foreach ( $stored as $run ) {
			if ( '' !== $feed_type && $run['feed_type'] !== $feed_type ) {
				continue;
			}

			$growth  = $run['memory_peak'] <= $run['memory_peak_before'] ? null : $this->mb( max( 0, $run['memory_peak'] - $run['memory_start'] ) );
			$percent = $run['memory_limit'] > 0 ? round( $run['memory_peak'] / $run['memory_limit'] * 100, 1 ) : null;

			$out[] = [
				'feed_type'            => $run['feed_type'],
				'started_at'           => gmdate( 'c', $run['started_at'] ),
				'duration_seconds'     => $run['duration'],
				'result'               => $run['result'],
				'trigger'              => $run['trigger'],
				'products_queried'     => $run['products_queried'],
				'products_exported'    => $run['products_exported'],
				'products_skipped'     => $run['products_skipped'],
				'memory_start_mb'      => $this->mb( $run['memory_start'] ),
				'memory_peak_before_mb' => $this->mb( $run['memory_peak_before'] ),
				'memory_peak_mb'       => $this->mb( $run['memory_peak'] ),
				'memory_growth_mb'     => $growth,
				'memory_limit_mb'      => $this->mb( $run['memory_limit'] ),
				'memory_peak_percent'  => $percent,
				'errors'               => $run['errors'],
			];

			if ( count( $out ) >= $limit ) {
				break;
			}
		}

		$aggregate = self::aggregate( $out );

		return [
			'runs'            => $out,
			'recorded'        => count( $stored ),
			'max_runs'        => self::MAX_RUNS,
			'feed_type'       => $feed_type,
			'last_generation' => Dicha_Skroutz_Feed_Last_Run::iso(),
			'averages'        => $aggregate['averages'],
			'max'             => $aggregate['max'],
		];
	}

	/**
	 * Means and maxima of the success rows among report rows. Pure.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows as report() builds them.
	 * @return array{averages: array<string, int|float|null>|null, max: array<string, float|null>|null}
	 */
	public static function aggregate( array $rows ): array {
		$success = [];
		foreach ( $rows as $row ) {
			if ( isset( $row['result'] ) && 'success' === $row['result'] ) {
				$success[] = $row;
			}
		}

		if ( [] === $success ) {
			return [
				'averages' => null,
				'max'      => null,
			];
		}

		$averages = [];
		foreach ( [
			'duration_seconds'    => 2,
			'memory_peak_mb'      => 2,
			'memory_peak_percent' => 1,
			'memory_growth_mb'    => 2,
		] as $key => $decimals ) {
			$mean = self::mean( $success, $key );

			$averages[ $key ] = null === $mean ? null : round( $mean, $decimals );
		}
		foreach ( [ 'products_exported', 'products_skipped' ] as $key ) {
			$mean = self::mean( $success, $key );

			$averages[ $key ] = null === $mean ? 0 : (int) round( $mean );
		}
		$averages['runs_counted'] = count( $success );

		$max = [];
		foreach ( [ 'duration_seconds', 'memory_peak_mb', 'memory_peak_percent' ] as $key ) {
			$values      = self::numbers( $success, $key );
			$max[ $key ] = [] === $values ? null : max( $values );
		}

		return [
			'averages' => $averages,
			'max'      => $max,
		];
	}

	/**
	 * The non-null numeric values of a key.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @param string                           $key  Key.
	 * @return array<int, float>
	 */
	private static function numbers( array $rows, string $key ): array {
		$values = [];
		foreach ( $rows as $row ) {
			if ( isset( $row[ $key ] ) && is_numeric( $row[ $key ] ) ) {
				$values[] = (float) $row[ $key ];
			}
		}

		return $values;
	}

	/**
	 * The mean of the non-null values of a key, null when there are none.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @param string                           $key  Key.
	 */
	private static function mean( array $rows, string $key ): ?float {
		$values = self::numbers( $rows, $key );

		return [] === $values ? null : array_sum( $values ) / count( $values );
	}

	/**
	 * What started the run: the first that holds.
	 *
	 * @param bool $scheduled Inside the Action Scheduler hook of the generation.
	 * @param bool $manual    Inside the admin-post action of the button.
	 * @param bool $wp_cli    Running under WP-CLI.
	 * @param bool $cli       Running under the PHP CLI.
	 * @return string One of TRIGGERS.
	 */
	public static function trigger_from( bool $scheduled, bool $manual, bool $wp_cli, bool $cli ): string {
		if ( $scheduled ) {
			return 'action_scheduler';
		}
		if ( $manual ) {
			return 'manual';
		}
		if ( $wp_cli ) {
			return 'wp_cli';
		}
		if ( $cli ) {
			return 'server_cron';
		}

		return 'other';
	}

	/**
	 * What started the run being executed now.
	 *
	 * @return string One of TRIGGERS.
	 */
	public static function current_trigger(): string {
		return self::trigger_from(
			doing_action( 'dicha_skroutz_feed_generation' ),
			doing_action( 'admin_post_dicha_skroutz_feed_create_feed' ),
			defined( 'WP_CLI' ) && WP_CLI,
			'cli' === PHP_SAPI
		);
	}

	/**
	 * Bytes to MB, 2 decimals.
	 *
	 * @param int $bytes Bytes.
	 */
	private function mb( int $bytes ): float {
		return round( $bytes / 1048576, 2 );
	}

	/**
	 * A run in the stored shape, or null when it is not a valid run.
	 *
	 * @param mixed $run The run.
	 * @return array{feed_type: string, started_at: int, duration: float, memory_start: int, memory_peak_before: int, memory_peak: int, memory_limit: int, products_queried: int, products_exported: int, products_skipped: int, result: string, errors: array<int, string>, trigger: string}|null
	 */
	private function normalise( $run ): ?array {
		if ( ! is_array( $run ) || ! isset( $run['result'] ) || ! in_array( $run['result'], self::RESULTS, true ) ) {
			return null;
		}

		$feed_type = isset( $run['feed_type'] ) && is_scalar( $run['feed_type'] ) ? sanitize_key( (string) $run['feed_type'] ) : '';
		$feed_type = substr( $feed_type, 0, 40 );

		$errors = [];
		if ( isset( $run['errors'] ) && is_array( $run['errors'] ) ) {
			foreach ( $run['errors'] as $error ) {
				if ( is_string( $error ) ) {
					$errors[] = mb_substr( Dicha_Skroutz_Feed_File_Name::mask( $error ), 0, 200 );
					if ( count( $errors ) >= 3 ) {
						break;
					}
				}
			}
		}

		$duration = isset( $run['duration'] ) && is_numeric( $run['duration'] ) ? max( 0.0, (float) $run['duration'] ) : 0.0;

		return [
			'feed_type'          => '' === $feed_type ? 'skroutz' : $feed_type,
			'started_at'         => $this->int( $run, 'started_at' ),
			'duration'           => round( $duration, 2 ),
			'memory_start'       => $this->int( $run, 'memory_start' ),
			'memory_peak_before' => $this->int( $run, 'memory_peak_before' ),
			'memory_peak'        => $this->int( $run, 'memory_peak' ),
			'memory_limit'       => $this->int( $run, 'memory_limit' ),
			'products_queried'   => $this->int( $run, 'products_queried' ),
			'products_exported'  => $this->int( $run, 'products_exported' ),
			'products_skipped'   => $this->int( $run, 'products_skipped' ),
			'result'             => $run['result'],
			'errors'             => $errors,
			'trigger'            => isset( $run['trigger'] ) && in_array( $run['trigger'], self::TRIGGERS, true ) ? $run['trigger'] : 'other',
		];
	}

	/**
	 * A non-negative int of a run's key, 0 when missing or not numeric.
	 *
	 * @param array<mixed> $run The run.
	 * @param string       $key The key.
	 */
	private function int( array $run, string $key ): int {
		return isset( $run[ $key ] ) && is_numeric( $run[ $key ] ) ? max( 0, (int) $run[ $key ] ) : 0;
	}
}
