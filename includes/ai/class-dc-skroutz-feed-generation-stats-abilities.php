<?php
/**
 * The plugin's own AI ability get-generation-stats (spec 010).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definition of the read ability that returns the last feed generations the plugin recorded, in the
 * custom shape of Dicha_Skroutz_Feed_Abilities. The level is checked by the template at registration
 * and at call time.
 */
class Dicha_Skroutz_Feed_Generation_Stats_Abilities {

	/**
	 * The store, or null to create one at the call.
	 *
	 * @var Dicha_Skroutz_Feed_Generation_Stats|null
	 */
	private $stats;

	/**
	 * @param Dicha_Skroutz_Feed_Generation_Stats|null $stats The store (tests), or null.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Generation_Stats $stats = null ) {
		$this->stats = $stats;
	}

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		$number = [ 'type' => 'number' ];
		$nullable_number = [ 'type' => [ 'number', 'null' ] ];

		return [
			'get-generation-stats' => [
				'label'         => 'Read the last feed generations',
				'description'   => 'Returns the last feed generations the plugin recorded, newest first (at most 10 for all feed types together): start time, duration in seconds, result (success, failed: the file could not be written, lock_lost: another run took over), what started it (action_scheduler, manual, wp_cli, server_cron, other), products returned by the product query, entries written to the feed (a variable product can give several) and entries skipped because of an error, PHP memory at the start, at the peak and the limit in MB. Peak memory is that of the whole PHP process, so it can include work done before the generation; memory_growth_mb is null when that earlier work reached the peak. A run that crashed or timed out is not recorded: get-status and get-last-errors report those. find-products-missing-data and explain-product tell which products are skipped and why. averages and max are computed only from the success runs among the runs returned (after feed_type and limit); both are null when none of them succeeded.',
				'input_schema'  => [
					'type'                 => 'object',
					'properties'           => [
						'feed_type' => [
							'type'        => 'string',
							'pattern'     => '^[a-z0-9_-]*$',
							'maxLength'   => 40,
							'default'     => '',
							'description' => 'Only runs of this feed type, for example skroutz; every type when empty.',
						],
						'limit'     => [
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => Dicha_Skroutz_Feed_Generation_Stats::MAX_RUNS,
							'default'     => Dicha_Skroutz_Feed_Generation_Stats::MAX_RUNS,
							'description' => 'Most runs returned, 1 to 10.',
						],
					],
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema' => [
					'type'       => 'object',
					'properties' => [
						'runs'            => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'feed_type'             => [ 'type' => 'string' ],
									'started_at'            => [ 'type' => 'string' ],
									'duration_seconds'      => $number,
									'result'                => [ 'type' => 'string' ],
									'trigger'               => [ 'type' => 'string' ],
									'products_queried'      => [ 'type' => 'integer' ],
									'products_exported'     => [ 'type' => 'integer' ],
									'products_skipped'      => [ 'type' => 'integer' ],
									'memory_start_mb'       => $number,
									'memory_peak_before_mb' => $number,
									'memory_peak_mb'        => $number,
									'memory_growth_mb'      => $nullable_number,
									'memory_limit_mb'       => $number,
									'memory_peak_percent'   => $nullable_number,
									'errors'                => [
										'type'  => 'array',
										'items' => [ 'type' => 'string' ],
									],
								],
							],
						],
						'recorded'        => [ 'type' => 'integer' ],
						'max_runs'        => [ 'type' => 'integer' ],
						'feed_type'       => [ 'type' => 'string' ],
						'last_generation' => [ 'type' => [ 'string', 'null' ] ],
						'averages'        => [
							'type'       => [ 'object', 'null' ],
							'properties' => [
								'duration_seconds'    => $nullable_number,
								'memory_peak_mb'      => $nullable_number,
								'memory_peak_percent' => $nullable_number,
								'memory_growth_mb'    => $nullable_number,
								'products_exported'   => [ 'type' => 'integer' ],
								'products_skipped'    => [ 'type' => 'integer' ],
								'runs_counted'        => [ 'type' => 'integer' ],
							],
						],
						'max'             => [
							'type'       => [ 'object', 'null' ],
							'properties' => [
								'duration_seconds'    => $nullable_number,
								'memory_peak_mb'      => $nullable_number,
								'memory_peak_percent' => $nullable_number,
							],
						],
					],
				],
				'execute'       => [ $this, 'stats' ],
			] + Dicha_Skroutz_Feed_Product_Abilities::read_access(),
		];
	}

	/**
	 * Ability get-generation-stats.
	 *
	 * @param array<string, mixed> $input feed_type and limit (both optional).
	 *
	 * @return array{runs: array<int, array<string, mixed>>, recorded: int, max_runs: int, feed_type: string, last_generation: string|null, averages: array<string, int|float|null>|null, max: array<string, float|null>|null}
	 */
	public function stats( array $input ): array {
		$store = $this->stats ? $this->stats : new Dicha_Skroutz_Feed_Generation_Stats();

		$feed_type = isset( $input['feed_type'] ) && is_string( $input['feed_type'] ) ? $input['feed_type'] : '';
		$limit     = isset( $input['limit'] ) && '' !== $input['limit'] ? (int) $input['limit'] : Dicha_Skroutz_Feed_Generation_Stats::MAX_RUNS;

		return $store->report( $feed_type, $limit );
	}
}
