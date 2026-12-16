<?php
/**
 * The plugin's own AI abilities update-product-fields (spec 014).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definition of the write ability that marks products outlet and sets their Expiration Date, in the custom shape of
 * Dicha_Skroutz_Feed_Abilities. The template checks the access level, the rate limit and the
 * preview token; this class checks the input, the capabilities per item, and writes only through Dicha_Skroutz_Feed_Product_Fields (the product screen's code).
 */
class Dicha_Skroutz_Feed_Product_Field_Abilities {

	const MAX_ITEMS = 50;

	const NAMES = [
		'outlet'          => 'Outlet',
		'expiration_date' => 'Expiration Date',
	];

	const SOURCE_NAMES = [
		Dicha_Skroutz_Feed_Value_Source::NONE         => 'Not used',
		Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE    => 'Product attribute',
		Dicha_Skroutz_Feed_Value_Source::META         => 'Custom field',
		Dicha_Skroutz_Feed_Value_Source::TEXT         => 'Fixed text',
		Dicha_Skroutz_Feed_Value_Source::TAG          => 'Product tag',
		Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD => 'Field on the product page',
	];

	/**
	 * The writer of the meta, created on first use.
	 *
	 * @var Dicha_Skroutz_Feed_Product_Fields|null
	 */
	private $inputs = null;

	/**
	 * The source of each field, read once per call: field => source.
	 *
	 * @var array<string, string>|null
	 */
	private $sources = null;

	/**
	 * The definitions, name => shape of Dicha_Skroutz_Feed_Abilities::custom_definitions().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions(): array {
		$line = [
			'type'       => 'object',
			'properties' => [
				'product_id'   => [ 'type' => 'integer' ],
				'parent_id'    => [ 'type' => [ 'integer', 'null' ] ],
				'name'         => [ 'type' => 'string' ],
				'field'        => [ 'type' => 'string' ],
				'before'       => [ 'type' => 'string' ],
				'after'        => [ 'type' => 'string' ],
				'read_by_feed' => [ 'type' => 'boolean' ],
			],
		];

		$notices = [
			'type'  => 'array',
			'items' => [ 'type' => 'string' ],
		];

		return [
			'update-product-fields'       => [
				'level'         => 'read_changes',
				'readonly'      => false,
				'destructive'   => false,
				'label'         => 'Mark products outlet and set their Expiration Date',
				'description'   => 'Marks products outlet and sets their Expiration Date, in the plugin\'s fields on the product page (Export Feeds), up to 50 items per call. Two steps: without preview_token a preview to show the person; then exactly the same input with the preview_token, only after the person explicitly said yes. outlet: "yes", "no" (a product: not outlet; a variation: not outlet even when its product is), "same" (variations only: as the product); expiration_date: YYYY-MM-DD or "clear", on simple and variable products only (variations take the parent\'s). "" or left out: no change. The feed reads these fields only when the source of Outlet or Expiration Date is "plugin_field" (list-settings); the preview says when it is not. For many products prefer a product tag (update-setting outlet). The change is not kept in the change log (list-setting-changes does not show it): to undo it, call this ability again with the previous values of the preview.',
				'applied_message' => 'Applied. Product field changes are not kept in the change log.',
				'input_schema'  => [
					'type'                 => 'object',
					'properties'           => [
						'items'         => [
							'type'        => 'array',
							'minItems'    => 1,
							'maxItems'    => self::MAX_ITEMS,
							'description' => 'The products or variations to change, each id once.',
							'items'       => [
								'type'                 => 'object',
								'properties'           => [
									'product_id'      => [
										'type'    => 'integer',
										'minimum' => 1,
									],
									'outlet'          => [
										'type'        => 'string',
										'enum'        => [ '', 'yes', 'no', 'same' ],
										'description' => '"yes", "no", "same" (variations only), "" or left out: no change.',
									],
									'expiration_date' => [
										'type'        => 'string',
										'maxLength'   => 10,
										'description' => 'YYYY-MM-DD, "clear", "" or left out: no change. Products only.',
									],
								],
								'required'             => [ 'product_id' ],
								'additionalProperties' => false,
							],
						],
						'preview_token' => self::token_schema(),
					],
					'required'             => [ 'items' ],
					'additionalProperties' => false,
				],
				'output_schema' => [
					'type'       => 'object',
					'required'   => [ 'applied', 'message' ],
					'properties' => [
						'applied'       => [ 'type' => 'boolean' ],
						'preview'       => [
							'type'       => 'object',
							'properties' => [
								'lines'   => [
									'type'  => 'array',
									'items' => $line,
								],
								'count'   => [ 'type' => 'integer' ],
								'notices' => $notices,
								'effect'  => [ 'type' => 'string' ],
							],
						],
						'preview_token' => [ 'type' => 'string' ],
						'expires_in'    => [ 'type' => 'integer' ],
						'result'        => [
							'type'       => 'object',
							'properties' => [
								'count'     => [ 'type' => 'integer' ],
								'notices'   => $notices,
							],
						],
						'message'       => [ 'type' => 'string' ],
					],
				],
				'permission'    => [ self::class, 'can_edit_products' ],
				'capabilities'  => [ 'edit_products' ],
				'execute'       => [ $this, 'update' ],
				'state'         => [ $this, 'state' ],
			],
		];
	}

	/**
	 * Permission of the ability: the capability of the product screen.
	 */
	public static function can_edit_products(): bool {
		// edit_products is WooCommerce's own capability (the product screen's).
		return current_user_can( 'edit_products' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
	}

	/**
	 * Ability update-product-fields: the preview, or with $apply the change, through the screen's `save_*()`.
	 *
	 * @param array<string, mixed> $input items.
	 * @param bool                 $apply Whether to save.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function update( array $input, bool $apply ) {

		$lines = $this->changes( $input );
		if ( is_wp_error( $lines ) ) {
			return $lines;
		}

		if ( ! $apply ) {
			return [
				'preview' => [
					'lines'   => $lines,
					'count'   => count( $lines ),
					'notices' => $this->notices( $lines ),
					'effect'  => 'The next feed generation writes these values. The change is not kept in the change log.',
				],
			];
		}

		$saved = [];
		foreach ( $this->items( $input ) as $item ) {
			$product = wc_get_product( $item['product_id'] );
			if ( ! $product ) {
				continue;
			}

			$is_variation = 'variation' === $product->get_type();
			$mapped       = $this->mapped( $item, $is_variation );

			if ( $is_variation ) {
				$lines_saved = $this->inputs()->save_variation( $item['product_id'], [ 'outlet' => $mapped['outlet'] ] );
			} else {
				$fields      = [
					'outlet'          => $mapped['outlet'],
					'expiration_date' => $mapped['expiration_date'],
				];
				$lines_saved = $this->inputs()->save_product( $item['product_id'], $fields );
			}

			$saved = array_merge( $saved, $lines_saved );
		}

		if ( empty( $saved ) ) {
			return self::nothing_to_change();
		}

		return [
			'result' => [
				'count'     => count( $saved ),
				'notices'   => $this->notices( $lines ),
			],
		];
	}

	/**
	 * What a preview is bound to: the stored outlet and date meta of each item id, so a change since the preview
	 * makes the token invalid.
	 *
	 * @param array<string, mixed> $input items.
	 *
	 * @return array<int, array{outlet: string, expiry: string}>
	 */
	public function state( array $input ): array {

		$ids = [];
		foreach ( $this->items( $input ) as $item ) {
			$ids[ $item['product_id'] ] = $item['product_id'];
		}
		$this->prime( array_values( $ids ) );

		$state = [];
		foreach ( $ids as $id ) {
			$state[ $id ] = [
				'outlet' => (string) get_post_meta( $id, Dicha_Skroutz_Feed_Product_Fields::OUTLET_META, true ),
				'expiry' => (string) get_post_meta( $id, Dicha_Skroutz_Feed_Product_Fields::DATE_META, true ),
			];
		}

		return $state;
	}

	/**
	 * The lines the input would change, or the error of requirement 29 (nothing is written here).
	 *
	 * @param array<string, mixed> $input items.
	 *
	 * @return array<int, array{product_id: int, parent_id: int|null, name: string, field: string, before: string, after: string, read_by_feed: bool}>|WP_Error
	 */
	public function changes( array $input ) {

		$items = $this->items( $input );
		$this->prime( array_column( $items, 'product_id' ) );

		$lines   = [];
		$invalid = [];
		$seen    = [];

		foreach ( $items as $item ) {
			$id     = $item['product_id'];
			$reason = isset( $seen[ $id ] ) ? 'The id is repeated.' : $this->refusal( $item );
			$seen[ $id ] = true;

			if ( '' !== $reason ) {
				$invalid[] = [
					'product_id' => $id,
					'reason'     => $reason,
				];
				continue;
			}

			$product = wc_get_product( $id );
			if ( $product ) {
				$lines = array_merge( $lines, $this->item_lines( $item, $product ) );
			}
		}

		if ( ! empty( $invalid ) ) {
			return new WP_Error(
				'dicha_skroutz_feed_invalid_items',
				'Nothing was changed. ' . implode( ' ', array_map( static fn( $bad ) => $bad['product_id'] . ': ' . $bad['reason'], $invalid ) ),
				[
					'status' => 400,
					'items'  => $invalid,
				]
			);
		}

		return empty( $lines ) ? self::nothing_to_change() : $lines;
	}

	/**
	 * The error when every value is the stored one.
	 */
	private static function nothing_to_change(): WP_Error {
		return new WP_Error( 'dicha_skroutz_feed_nothing_to_change', 'Nothing would change: every value is the stored one.', [ 'status' => 422 ] );
	}

	/**
	 * The items of the input, cleaned: at most 50, each with an id and its two values as strings.
	 *
	 * @param array<string, mixed> $input items.
	 *
	 * @return array<int, array{product_id: int, outlet: string, expiration_date: string}>
	 */
	private function items( array $input ): array {

		$items = [];
		$raw   = isset( $input['items'] ) && is_array( $input['items'] ) ? array_slice( array_values( $input['items'] ), 0, self::MAX_ITEMS ) : [];

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$items[] = [
				'product_id'      => isset( $item['product_id'] ) && is_numeric( $item['product_id'] ) ? absint( $item['product_id'] ) : 0,
				'outlet'          => isset( $item['outlet'] ) && is_string( $item['outlet'] ) ? $item['outlet'] : '',
				'expiration_date' => isset( $item['expiration_date'] ) && is_string( $item['expiration_date'] ) ? $item['expiration_date'] : '',
			];
		}

		return $items;
	}

	/**
	 * Why an item is refused, `''` when it is fine (the repeated id is checked by the caller).
	 *
	 * @param array{product_id: int, outlet: string, expiration_date: string} $item The item.
	 */
	private function refusal( array $item ): string {

		$id      = $item['product_id'];
		$product = $id > 0 ? wc_get_product( $id ) : false;

		if ( ! $product || 'trash' === get_post_status( $id ) ) {
			return 'Not found, or in the trash.';
		}

		$type = $product->get_type();
		if ( ! in_array( $type, [ 'simple', 'variable', 'variation' ], true ) ) {
			return 'Not a simple product, variable product or variation.';
		}

		$variation = 'variation' === $type;

		// WooCommerce registers `product_variation` without `map_meta_cap`: the parent is checked too.
		if ( ! current_user_can( 'edit_post', $id ) || ( $variation && ! current_user_can( 'edit_post', $product->get_parent_id() ) ) ) {
			return 'You may not edit it.';
		}

		$outlet    = $item['outlet'];
		$date      = $item['expiration_date'];

		if ( '' === $outlet && '' === $date ) {
			return 'It changes no field.';
		}
		if ( ! in_array( $outlet, [ '', 'yes', 'no', 'same' ], true ) ) {
			return 'outlet is not yes, no or same.';
		}
		if ( 'same' === $outlet && ! $variation ) {
			return '"same" is for variations only.';
		}
		if ( '' !== $date && $variation ) {
			return 'Expiration Date is set on the parent product ' . $product->get_parent_id() . '.';
		}
		if ( '' !== $date && 'clear' !== $date && ! Dicha_Skroutz_Feed_Field_Formats::is_date( $date ) ) {
			return 'expiration_date is neither "clear" nor a date YYYY-MM-DD.';
		}

		return '';
	}

	/**
	 * What the item asks for in the words of the screen's `save_*()`: `null` no change, `''` delete, else the value.
	 *
	 * @param array{product_id: int, outlet: string, expiration_date: string} $item      The item.
	 * @param bool                                                             $variation Whether it is a variation.
	 *
	 * @return array{outlet: string|null, expiration_date: string|null}
	 */
	private function mapped( array $item, bool $variation ): array {

		$outlet = null;
		if ( 'yes' === $item['outlet'] ) {
			$outlet = 'yes';
		} elseif ( 'same' === $item['outlet'] || ( 'no' === $item['outlet'] && ! $variation ) ) {
			$outlet = '';
		} elseif ( 'no' === $item['outlet'] ) {
			$outlet = 'no';
		}

		$date = null;
		if ( 'clear' === $item['expiration_date'] ) {
			$date = '';
		} elseif ( '' !== $item['expiration_date'] ) {
			$date = $item['expiration_date'];
		}

		return [
			'outlet'          => $outlet,
			'expiration_date' => $date,
		];
	}

	/**
	 * The lines one valid item changes, with what a preview adds to them.
	 *
	 * @param array{product_id: int, outlet: string, expiration_date: string} $item    The item.
	 * @param WC_Product                                                       $product Its product.
	 *
	 * @return array<int, array{product_id: int, parent_id: int|null, name: string, field: string, before: string, after: string, read_by_feed: bool}>
	 */
	private function item_lines( array $item, WC_Product $product ): array {

		$variation = 'variation' === $product->get_type();
		$mapped    = $this->mapped( $item, $variation );
		$keys      = [
			'outlet'          => Dicha_Skroutz_Feed_Product_Fields::OUTLET_META,
			'expiration_date' => Dicha_Skroutz_Feed_Product_Fields::DATE_META,
		];
		$lines     = [];

		foreach ( $keys as $field => $key ) {
			$after  = $mapped[ $field ];
			$before = (string) get_post_meta( $item['product_id'], $key, true );
			if ( null === $after || $after === $before ) {
				continue;
			}
			$lines[] = [
				'product_id'   => $item['product_id'],
				'parent_id'    => $variation ? $product->get_parent_id() : null,
				'name'         => $product->get_name(),
				'field'        => $field,
				'before'       => $before,
				'after'        => $after,
				'read_by_feed' => Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD === $this->source( $field ),
			];
		}

		return $lines;
	}

	/**
	 * One notice for each changed field the feed does not read from the field on the product page.
	 *
	 * @param array<int, array{field: string, read_by_feed: bool}> $lines The lines of the preview.
	 *
	 * @return string[]
	 */
	private function notices( array $lines ): array {

		$notices = [];
		foreach ( $lines as $line ) {
			if ( $line['read_by_feed'] || isset( $notices[ $line['field'] ] ) ) {
				continue;
			}
			$name                     = self::NAMES[ $line['field'] ];
			$notices[ $line['field'] ] = $name . ' uses the source ' . self::SOURCE_NAMES[ $this->source( $line['field'] ) ] . ', not the field on the product page: the value is stored, but the feed does not use it until the source of ' . $name . ' is ' . self::SOURCE_NAMES[ Dicha_Skroutz_Feed_Value_Source::PLUGIN_FIELD ] . ' (update-setting ' . $line['field'] . ').';
		}

		return array_values( $notices );
	}

	/**
	 * The source of a field in its stored config, read once per call.
	 *
	 * @param string $field outlet or expiration_date.
	 */
	private function source( string $field ): string {

		if ( null === $this->sources ) {
			$this->sources = [];
			foreach ( array_keys( self::NAMES ) as $name ) {
				$config                = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $name, get_option( Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $name ]['option'], [] ) );
				$this->sources[ $name ] = $config['source'];
			}
		}

		return $this->sources[ $field ];
	}

	/**
	 * Loads the posts and their meta of the ids in two queries, so the per-item reads hit the cache.
	 *
	 * @param int[] $ids The product and variation ids.
	 */
	private function prime( array $ids ): void {

		$ids = array_values( array_filter( array_unique( $ids ) ) );
		if ( empty( $ids ) ) {
			return;
		}

		_prime_post_caches( $ids, true, false );

		// The parents of the variations: wc_get_product() reads them too.
		$parents = [];
		foreach ( $ids as $id ) {
			$parents[] = (int) wp_get_post_parent_id( $id );
		}
		$parents = array_values( array_diff( array_unique( array_filter( $parents ) ), $ids ) );
		if ( ! empty( $parents ) ) {
			_prime_post_caches( $parents, true, false );
			$ids = array_merge( $ids, $parents );
		}

		update_meta_cache( 'post', $ids );
	}

	/**
	 * The writer of the meta.
	 */
	private function inputs(): Dicha_Skroutz_Feed_Product_Fields {

		if ( null === $this->inputs ) {
			$this->inputs = new Dicha_Skroutz_Feed_Product_Fields();
		}

		return $this->inputs;
	}

	/**
	 * The preview_token property of the input: the contract's own entry, a plain string without it.
	 *
	 * @return array<string, mixed>
	 */
	private static function token_schema(): array {
		$schema = Dicha_Skroutz_Feed_Abilities::contract()['abilities']['update-setting']['input_schema']['properties']['preview_token'] ?? null;

		return is_array( $schema ) ? $schema : [ 'type' => 'string' ];
	}
}
