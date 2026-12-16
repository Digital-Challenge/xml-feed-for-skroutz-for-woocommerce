<?php
/**
 * The plugin's own AI ability find-products-missing-data (spec 009).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definition of the read ability that lists, a window at a time, the feed products that lack an EAN,
 * image, category or price, in the custom shape of Dicha_Skroutz_Feed_Abilities. The level is checked
 * by the template at registration and at call time.
 */
class Dicha_Skroutz_Feed_Missing_Data_Abilities {

	/**
	 * The scanner, or null to create one at the call.
	 *
	 * @var Dicha_Skroutz_Feed_Missing_Data|null
	 */
	private $scanner;

	/**
	 * @param Dicha_Skroutz_Feed_Missing_Data|null $scanner The scanner (tests), or null.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Missing_Data $scanner = null ) {
		$this->scanner = $scanner;
	}

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		return [
			'find-products-missing-data' => [
				'label'         => 'Find products with missing feed data',
				'description'   => 'Lists the products of the Skroutz/BestPrice feed that lack an EAN, image, category or price, a window of products per call: pass next_cursor as after_id until done is true. Each product lists its problems grouped by field and code: missing (empty in its entry, or the entry is left out of the feed: in_feed false, feed_code 30, 40 or 50, or a variation without a price); with include_invalid also invalid (the value breaks an objective Skroutz rule; rule and section point to get-skroutz-feed-rules); with include_image_size also image_too_small (the main image is under 1000 px on its longer side). Products the feed leaves out for other reasons are not listed: explain-product tells why. If scanned.unmatched is above 0, the list of products left out of the feed is incomplete. The values are computed now; the feed file changes only at the next generation.',
				'input_schema'  => [
					'type'                 => 'object',
					'properties'           => [
						'after_id'           => [
							'type'        => 'integer',
							'minimum'     => 0,
							'default'     => 0,
							'description' => 'Products with an id above this are read; pass the previous next_cursor.',
						],
						'limit'              => [
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => Dicha_Skroutz_Feed_Scan_Window::MAX_LIMIT,
							'default'     => Dicha_Skroutz_Feed_Scan_Window::DEFAULT_LIMIT,
							'description' => 'Most products read in this call.',
						],
						'include_invalid'    => [
							'type'    => 'boolean',
							'default' => false,
						],
						'include_image_size' => [
							'type'    => 'boolean',
							'default' => false,
						],
					],
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema' => [
					'type'       => 'object',
					'properties' => [
						'products'           => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'product_id' => [ 'type' => 'integer' ],
									'name'       => [ 'type' => 'string' ],
									'type'       => [ 'type' => 'string' ],
									'edit_url'   => [ 'type' => 'string' ],
									'in_feed'    => [ 'type' => 'boolean' ],
									'problems'   => [
										'type'  => 'array',
										'items' => [
											'type'       => 'object',
											'properties' => [
												'field'     => [ 'type' => 'string' ],
												'code'      => [ 'type' => 'string' ],
												'section'   => [ 'type' => 'string' ],
												'rule'      => [ 'type' => [ 'string', 'null' ] ],
												'feed_code' => [ 'type' => [ 'string', 'null' ] ],
												'in_feed'   => [ 'type' => 'boolean' ],
												'count'     => [ 'type' => 'integer' ],
												'ids'       => [
													'type'  => 'array',
													'items' => [ 'type' => [ 'string', 'integer' ] ],
												],
												'value'     => [ 'type' => [ 'string', 'null' ] ],
											],
										],
									],
								],
							],
						],
						'counts'             => [
							'type'       => 'object',
							'properties' => [
								'ean'      => [ 'type' => 'integer' ],
								'image'    => [ 'type' => 'integer' ],
								'category' => [ 'type' => 'integer' ],
								'price'    => [ 'type' => 'integer' ],
							],
						],
						'scanned'            => [
							'type'       => 'object',
							'properties' => [
								'products'      => [ 'type' => 'integer' ],
								'in_feed_query' => [ 'type' => 'integer' ],
								'variations'    => [ 'type' => 'integer' ],
								'too_large'     => [
									'type'  => 'array',
									'items' => [ 'type' => 'integer' ],
								],
								'unmatched'     => [ 'type' => 'integer' ],
							],
						],
						'include_invalid'    => [ 'type' => 'boolean' ],
						'include_image_size' => [ 'type' => 'boolean' ],
						'after_id'           => [ 'type' => 'integer' ],
						'next_cursor'        => [ 'type' => [ 'integer', 'null' ] ],
						'done'               => [ 'type' => 'boolean' ],
						'computed_at'        => [ 'type' => 'string' ],
						'last_generation'    => [ 'type' => [ 'string', 'null' ] ],
					],
				],
				'execute'       => [ $this, 'find' ],
			] + Dicha_Skroutz_Feed_Product_Abilities::read_access(),
		];
	}

	/**
	 * Ability find-products-missing-data.
	 *
	 * @param array<string, mixed> $input after_id, limit, include_invalid, include_image_size (all optional).
	 *
	 * @return array{products: array, counts: array, scanned: array, include_invalid: bool, include_image_size: bool, after_id: int, next_cursor: int|null, done: bool, computed_at: string, last_generation: string|null}|WP_Error
	 */
	public function find( array $input ) {
		$scanner = $this->scanner ? $this->scanner : new Dicha_Skroutz_Feed_Missing_Data();

		return $scanner->scan(
			isset( $input['after_id'] ) ? (int) $input['after_id'] : 0,
			isset( $input['limit'] ) ? (int) $input['limit'] : Dicha_Skroutz_Feed_Scan_Window::DEFAULT_LIMIT,
			! empty( $input['include_invalid'] ) && rest_sanitize_boolean( $input['include_invalid'] ),
			! empty( $input['include_image_size'] ) && rest_sanitize_boolean( $input['include_image_size'] )
		);
	}
}
