<?php
/**
 * The plugin's own AI abilities about one product: explain-product and preview-product-entry (spec 006).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definitions of the two read abilities, in the custom shape of Dicha_Skroutz_Feed_Abilities. The
 * level is checked by the template at registration and at call time; nothing here reads it.
 */
class Dicha_Skroutz_Feed_Product_Abilities {

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		$input = [
			'type'                 => 'object',
			'properties'           => [
				'product_id' => [
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => 'The id of a simple or variable product, or of a variation.',
				],
			],
			'required'             => [ 'product_id' ],
			'additionalProperties' => false,
		];

		$ids = [
			'product_id'      => [ 'type' => 'integer' ],
			'parent_id'       => [ 'type' => [ 'integer', 'null' ] ],
			'type'            => [ 'type' => 'string' ],
			'name'            => [ 'type' => 'string' ],
			'in_feed'         => [ 'type' => 'boolean' ],
			'last_generation' => [ 'type' => [ 'string', 'null' ] ],
		];

		return [
			'explain-product'       => [
				'label'         => 'Explain a product in the Skroutz/BestPrice XML',
				'description'   => 'Explains a product or variation in the Skroutz/BestPrice feed. Start with whether it is in the feed (verdict, reasons: what to fix and where). Then list the warnings: values of its entry that break an objective Skroutz rule, each with a rule id and the section that get-skroutz-feed-rules returns; warnings never change whether the product is in the feed. Then call get-skroutz-feed-rules for the sections you need and judge the rest yourself (name, category, manufacturer, colour against the image, description). Price and availability are explained too; specifications is the node of its entry (spec name => value), null when it has none. The values are computed now; the feed file changes only at the next generation.',
				'input_schema'  => $input,
				'output_schema' => [
					'type'       => 'object',
					'properties' => $ids + [
						'edit_url'                      => [ 'type' => 'string' ],
						'verdict'                       => [
							'type' => 'string',
							'enum' => [ 'in_feed', 'not_in_feed', 'partly_in_feed' ],
						],
						'reasons'                       => [ 'type' => 'array' ],
						'warnings'                      => [ 'type' => 'array' ],
						'specifications'                => [ 'type' => [ 'object', 'null' ] ],
						'checks'                        => [ 'type' => 'array' ],
						'price'                         => [ 'type' => 'object' ],
						'availability'                  => [ 'type' => 'object' ],
						'feed_quantity'                 => [ 'type' => [ 'integer', 'string', 'null' ] ],
						'changed_since_last_generation' => [ 'type' => 'boolean' ],
					],
				],
				'execute'       => [ $this, 'explain' ],
			] + self::read_access(),
			'preview-product-entry' => [
				'label'         => 'Preview the XML entry of a product',
				'description'   => 'Shows the entry of a product or variation as the next generation will write it in the Skroutz/BestPrice XML, without generating the feed. It also lists warnings: values that break an objective Skroutz rule, each with a rule id and its section in get-skroutz-feed-rules. The values are computed now; the feed file changes only at the next generation.',
				'input_schema'  => $input,
				'output_schema' => [
					'type'       => 'object',
					'properties' => $ids + [
						'in_query'              => [ 'type' => 'boolean' ],
						'entries'               => [ 'type' => 'array' ],
						'product_entries_count' => [ 'type' => 'integer' ],
						'skipped'               => [ 'type' => 'array' ],
						'warnings'              => [ 'type' => 'array' ],
						'truncated'             => [ 'type' => 'boolean' ],
						'feed_type'             => [ 'type' => 'string' ],
						'computed_at'           => [ 'type' => 'string' ],
					],
				],
				'execute'       => [ $this, 'preview' ],
			] + self::read_access(),
		];
	}

	/**
	 * The four keys every read definition shares: access level, annotation, permission, capabilities.
	 *
	 * @return array{level: string, readonly: bool, permission: array{0: string, 1: string}, capabilities: string[]}
	 */
	public static function read_access(): array {
		return [
			'level'        => 'read',
			'readonly'     => true,
			'permission'   => [ __CLASS__, 'can_read' ],
			'capabilities' => [ Dicha_Skroutz_Feed_Settings::CAPABILITY ],
		];
	}

	/**
	 * Permission: the capability of the plugin's settings page.
	 *
	 * @return bool
	 */
	public static function can_read(): bool {
		return current_user_can( Dicha_Skroutz_Feed_Settings::CAPABILITY );
	}

	/**
	 * Ability explain-product.
	 *
	 * @param array<string, mixed> $input product_id.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function explain( array $input ) {
		return ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( absint( $input['product_id'] ?? 0 ) );
	}

	/**
	 * Ability preview-product-entry.
	 *
	 * @param array<string, mixed> $input product_id.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function preview( array $input ) {
		return ( new Dicha_Skroutz_Feed_Product_Entry() )->for_product( absint( $input['product_id'] ?? 0 ) );
	}
}
