<?php
/**
 * The plugin's own AI ability list-setting-values (spec 011).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definition of the read ability that gives the names of the values the list settings store, in the
 * custom shape of Dicha_Skroutz_Feed_Abilities. The level is checked by the template at registration
 * and at call time.
 */
class Dicha_Skroutz_Feed_Setting_Values_Abilities {

	/**
	 * The reader, or null to create one at the call.
	 *
	 * @var Dicha_Skroutz_Feed_Setting_Values|null
	 */
	private $values;

	/**
	 * @param Dicha_Skroutz_Feed_Setting_Values|null $values The reader (tests), or null.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Setting_Values $values = null ) {
		$this->values = $values;
	}

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		$nullable_string = [ 'type' => [ 'string', 'null' ] ];
		$item            = [
			'type'       => 'object',
			'properties' => [
				'value'  => [ 'type' => 'string' ],
				'name'   => $nullable_string,
				'path'   => $nullable_string,
				'exists' => [ 'type' => 'boolean' ],
			],
		];
		$items           = [
			'type'  => 'array',
			'items' => $item,
		];

		return [
			'list-setting-values' => [
				'label'         => 'Read the names of the values of a list setting',
				'description'   => 'The settings filter_categories and filter_tags store term ids (as strings); manufacturer, color, size, title_attributes and specifications store attribute slugs without pa_ (manufacturer and title_attributes also brand taxonomy keys such as pwb-brand). season, size_fit, author and country_of_origin store one attribute slug in the attribute key of their object, and outlet one product tag id in its tag key; to change it send the whole object to update-setting. stored gives the names of the setting\'s current value (path is the parent chain of a category); stored_count over 200 means the rest are not listed: resolve them with values. To add or remove a value, send the whole new list to update-setting. Before asking for the preview, send the proposed list in values and show the person the names in resolved; exists false means a deleted or mistyped value. To find the id or slug of something, send search: it matches the name or the slug, terms come ordered by id, and matches is one page of the values the setting accepts; page with next_offset (null on the last page) and limit (0 to 100, default 50). Nothing is changed.',
				'input_schema'  => [
					'type'                 => 'object',
					'properties'           => [
						'setting' => [
							'type'        => 'string',
							'enum'        => array_keys( Dicha_Skroutz_Feed_Setting_Values::SETTINGS ),
							'description' => 'The list setting.',
						],
						'search'  => [
							'type'        => 'string',
							'maxLength'   => 100,
							'default'     => '',
							'description' => 'Only values whose name or slug contains this text; every value when empty.',
						],
						'values'  => [
							'type'        => 'array',
							'items'       => [
								'type'      => 'string',
								'maxLength' => 200,
							],
							'maxItems'    => Dicha_Skroutz_Feed_Setting_Values::VALUES_MAX,
							'default'     => [],
							'description' => 'A proposed list to resolve to names (term ids or attribute slugs).',
						],
						'offset'  => [
							'type'        => 'integer',
							'minimum'     => 0,
							'maximum'     => Dicha_Skroutz_Feed_Setting_Values::OFFSET_MAX,
							'default'     => 0,
							'description' => 'Where the page of matches starts.',
						],
						'limit'   => [
							'type'        => 'integer',
							'minimum'     => 0,
							'maximum'     => Dicha_Skroutz_Feed_Setting_Values::LIMIT_MAX,
							'default'     => Dicha_Skroutz_Feed_Setting_Values::LIMIT_DEFAULT,
							'description' => 'Most matches returned, 0 to 100; 0 returns none.',
						],
					],
					'required'             => [ 'setting' ],
					'additionalProperties' => false,
					'default'              => [],
				],
				'output_schema' => [
					'type'       => 'object',
					'properties' => [
						'setting'      => [ 'type' => 'string' ],
						'value_kind'   => [ 'type' => 'string' ],
						'taxonomy'     => $nullable_string,
						'stored'       => $items,
						'stored_count' => [ 'type' => 'integer' ],
						'resolved'     => $items,
						'matches'      => $items,
						'offset'       => [ 'type' => 'integer' ],
						'next_offset'  => [ 'type' => [ 'integer', 'null' ] ],
					],
				],
				'execute'       => [ $this, 'values' ],
			] + Dicha_Skroutz_Feed_Product_Abilities::read_access(),
		];
	}

	/**
	 * Ability list-setting-values.
	 *
	 * @param array<string, mixed> $input setting, and optionally search, values, offset and limit.
	 *
	 * @return array{setting: string, value_kind: string, taxonomy: string|null, stored: array<int, array<string, mixed>>, stored_count: int, resolved: array<int, array<string, mixed>>, matches: array<int, array<string, mixed>>, offset: int, next_offset: int|null}|WP_Error
	 */
	public function values( array $input ) {
		$reader = $this->values ? $this->values : new Dicha_Skroutz_Feed_Setting_Values();

		$setting = isset( $input['setting'] ) && is_string( $input['setting'] ) ? $input['setting'] : '';
		$search  = isset( $input['search'] ) && is_string( $input['search'] ) ? $input['search'] : '';
		$values  = isset( $input['values'] ) && is_array( $input['values'] ) ? array_values( $input['values'] ) : [];
		$offset  = isset( $input['offset'] ) && is_numeric( $input['offset'] ) ? (int) $input['offset'] : 0;
		$limit   = isset( $input['limit'] ) && is_numeric( $input['limit'] ) ? (int) $input['limit'] : Dicha_Skroutz_Feed_Setting_Values::LIMIT_DEFAULT;

		return $reader->report( $setting, $search, $values, $offset, $limit );
	}
}
