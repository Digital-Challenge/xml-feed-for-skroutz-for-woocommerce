<?php
/**
 * The plugin's own AI ability get-skroutz-feed-rules (spec 007).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definition of the read ability that returns the shipped Skroutz rules file, in the custom shape of
 * Dicha_Skroutz_Feed_Abilities. The level is checked by the template at registration and at call time.
 */
class Dicha_Skroutz_Feed_Rules_Abilities {

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		$section = [
			'type'       => 'object',
			'properties' => [
				'id'    => [ 'type' => 'string' ],
				'title' => [ 'type' => 'string' ],
			],
		];

		return [
			'get-skroutz-feed-rules' => [
				'label'         => 'Read the Skroutz XML rules',
				'description'   => 'Returns the Skroutz XML rules for product data from the rules file shipped with the plugin (the Skroutz field table is authoritative; read on the date in the header). Pass sections (for example the section of a warning) to get only those; without it, every section. available_sections lists them all. Use it to judge what the plugin cannot check.',
				'input_schema'  => [
					'type'                 => 'object',
					'properties'           => [
						'sections' => [
							'type'        => 'array',
							'items'       => [
								'type'      => 'string',
								'pattern'   => '^[a-z0-9_]+$',
								'maxLength' => 40,
							],
							'maxItems'    => 50,
							'uniqueItems' => true,
							'description' => 'Section ids to return; every section when empty.',
						],
					],
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema' => [
					'type'       => 'object',
					'properties' => [
						'header'             => [ 'type' => 'string' ],
						'sections'           => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => $section['properties'] + [ 'text' => [ 'type' => 'string' ] ],
							],
						],
						'available_sections' => [
							'type'  => 'array',
							'items' => $section,
						],
						'unknown_sections'   => [
							'type'  => 'array',
							'items' => [ 'type' => 'string' ],
						],
					],
				],
				'execute'       => [ $this, 'rules' ],
			] + Dicha_Skroutz_Feed_Product_Abilities::read_access(),
		];
	}

	/**
	 * Ability get-skroutz-feed-rules.
	 *
	 * @param array<string, mixed> $input Optional sections.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function rules( array $input ) {
		$ids = isset( $input['sections'] ) && is_array( $input['sections'] ) ? $input['sections'] : [];

		return ( new Dicha_Skroutz_Feed_Rules_File() )->sections( $ids );
	}
}
