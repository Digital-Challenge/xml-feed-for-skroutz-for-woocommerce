<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The checks that explain why a product is or is not in the feed (spec 006).
 *
 * They read the creator's options (`Dicha_Skroutz_Feed_Creator::feed_options()`) and mirror the creator's
 * query, price and availability rules. The creator's verdict decides in or out; these checks only explain it.
 */
class Dicha_Skroutz_Feed_Product_Checks {

	/**
	 * The creator's options.
	 *
	 * @var array
	 */
	private array $options;

	/**
	 * The feed type.
	 *
	 * @var string
	 */
	private string $feed_type;

	/**
	 * The original attribute slugs, filled on first use.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $original_slugs = null;

	/**
	 * @param array  $options   The options of `Dicha_Skroutz_Feed_Creator::feed_options()`.
	 * @param string $feed_type The feed type.
	 */
	public function __construct( array $options, string $feed_type ) {

		$this->options   = $options + [
			'include_backorders'        => false,
			'selected_cats'             => [],
			'cats_incl_mode'            => false,
			'selected_tags'             => [],
			'tags_incl_mode'            => false,
			'global_markup'             => '',
			'xml_availability'          => false,
			'size'                      => [],
			'color'                     => [],
			'cats_with_no_vars_support' => [],
		];
		$this->feed_type = $feed_type;
	}

	/**
	 * The checks of a feed type, on the options the feed generation reads.
	 *
	 * @param string $feed_type The feed type.
	 *
	 * @return self
	 */
	public static function for_feed( string $feed_type ): self {
		return new self( ( new Dicha_Skroutz_Feed_Creator( $feed_type ) )->feed_options(), $feed_type );
	}

	/**
	 * The checks of the creator's product query, in order.
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return array[] Items `{ id, pass, detail }`.
	 */
	public function product_checks( WC_Product $product ): array {

		$backorders = wc_string_to_bool( $this->options['include_backorders'] );
		$stock      = (string) $product->get_stock_status();
		$allowed    = $backorders ? [ 'instock', 'onbackorder' ] : [ 'instock' ];
		$visibility = (string) $product->get_catalog_visibility();
		$type       = (string) $product->get_type();
		$status     = (string) $product->get_status();

		return [
			$this->item( 'type', in_array( $type, [ 'simple', 'variable' ], true ), [ 'value' => $type ] ),
			$this->item( 'status', 'publish' === $status, [ 'value' => $status ] ),
			$this->item( 'catalog_visibility', in_array( $visibility, [ 'visible', 'catalog' ], true ), [ 'value' => $visibility ] ),
			$this->item( 'password', '' === (string) $product->get_post_password(), [ 'protected' => '' !== (string) $product->get_post_password() ] ),
			$this->item( 'virtual', ! $product->is_virtual(), [ 'value' => (bool) $product->is_virtual() ] ),
			$this->item( 'downloadable', ! $product->is_downloadable(), [ 'value' => (bool) $product->is_downloadable() ] ),
			$this->item(
				'stock_status',
				in_array( $stock, $allowed, true ),
				[
					'value'              => $stock,
					'include_backorders' => $backorders,
				]
			),
			$this->term_filter(
				'category_filter',
				(array) $product->get_category_ids(),
				'product_cat',
				(array) $this->options['selected_cats'],
				wc_string_to_bool( $this->options['cats_incl_mode'] ),
				true
			),
			$this->term_filter(
				'tag_filter',
				(array) $product->get_tag_ids(),
				'product_tag',
				(array) $this->options['selected_tags'],
				wc_string_to_bool( $this->options['tags_incl_mode'] ),
				false
			),
		];
	}

	/**
	 * The checks that decide whether a variation gets a place in its group.
	 *
	 * @param WC_Product_Variation $variation The variation.
	 * @param WC_Product_Variable  $parent_product    The parent product.
	 *
	 * @return array[] Items `{ id, pass, detail }`.
	 */
	public function variation_checks( WC_Product_Variation $variation, WC_Product_Variable $parent_product ): array {

		$backorders = wc_string_to_bool( $this->options['include_backorders'] );
		$status     = (string) $variation->get_status();
		$stock      = (string) $variation->get_stock_status();
		$allowed    = $backorders ? [ 'instock', 'onbackorder' ] : [ 'instock' ];

		if ( null === $this->original_slugs ) {
			$this->original_slugs = Dicha_Skroutz_Feed_Attributes::original_slugs();
		}

		$empty_any = Dicha_Skroutz_Feed_Attributes::any_size_or_color(
			(array) $variation->get_variation_attributes( false ),
			Dicha_Skroutz_Feed_Attributes::size_attributes_for_product( $parent_product, $this->options, $this->feed_type ),
			(array) $this->options['color'],
			$this->original_slugs
		);

		$excluded = (bool) apply_filters( 'dicha_skroutz_feed_exclude_variation_from_xml', false, $variation, $parent_product, $this->feed_type );

		return [
			$this->item( 'variation_status', 'publish' === $status, [ 'value' => $status ] ),
			$this->item( 'variation_price', '' !== (string) $variation->get_price(), [ 'value' => (string) $variation->get_price() ] ),
			$this->item(
				'variation_stock',
				in_array( $stock, $allowed, true ),
				[
					'value'              => $stock,
					'include_backorders' => $backorders,
				]
			),
			$this->item( 'variation_any_value', [] === $empty_any, [ 'attributes' => $empty_any ] ),
			$this->item( 'variation_filter', ! $excluded, [ 'excluded_by_filter' => $excluded ] ),
		];
	}

	/**
	 * Where the price of a product comes from, as `skroutz_get_price()` chooses it (without its filter).
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return array `{ source, skroutz_price, global_markup, shop_price, computed }`.
	 */
	public function price( WC_Product $product ): array {

		$markup        = $this->options['global_markup'];
		$skroutz_price = max( 0.0, (float) $product->get_meta( Dicha_Skroutz_Feed_Product_Fields::PRICE_META ) );
		$result        = [
			'source'        => 'shop_price',
			'skroutz_price' => null,
			'global_markup' => null,
			'shop_price'    => null,
			'computed'      => null,
		];

		if ( ! empty( $skroutz_price ) ) {
			$result['source']        = 'skroutz_price';
			$result['skroutz_price'] = $this->decimal( $skroutz_price );
			$computed                = wc_get_price_including_tax( $product, [ 'price' => $skroutz_price ] );
		}
		elseif ( ! empty( $markup ) ) {
			$shop                    = wc_get_price_including_tax( $product );
			$result['source']        = 'global_markup';
			$result['global_markup'] = $this->decimal( $markup );
			$result['shop_price']    = $this->decimal( $shop );
			$computed                = $shop * ( 1 + $markup / 100 );
		}
		else {
			$computed             = wc_get_price_including_tax( $product );
			$result['shop_price'] = $this->decimal( $computed );
		}

		$result['computed'] = $this->decimal( $computed );

		return $result;
	}

	/**
	 * Where the availability of a product comes from, as `skroutz_get_availability()` chooses it.
	 *
	 * @param WC_Product $product The product.
	 *
	 * @return array `{ source, value, text, hidden, valid }`.
	 */
	public function availability( WC_Product $product ): array {

		$source = 'product';
		$key    = Dicha_Skroutz_Feed_Data_Helper::availability_meta_key( $this->feed_type );
		$value  = $product->get_meta( $key );

		if ( empty( $value ) ) {
			$source    = 'parent';
			$parent_id = (int) $product->get_parent_id();

			if ( $parent_id > 0 ) {
				$value = get_post_meta( $parent_id, $key, true );
			}
		}

		if ( empty( $value ) ) {
			$source = 'default_setting';
			$value  = $this->options['xml_availability'];
		}

		$value   = (string) $value;
		$options = Dicha_Skroutz_Feed_Availability::get_options();
		$text    = $options[ $value ] ?? '';

		return [
			'source' => $source,
			'value'  => $value,
			'text'   => '' === $text ? null : $text,
			'hidden' => '5' === $value,
			'valid'  => '' !== $text,
		];
	}

	/**
	 * Builds one check item.
	 *
	 * @param string $id     The check id.
	 * @param bool   $pass   Whether it passes.
	 * @param array  $detail The value that decided.
	 *
	 * @return array
	 */
	private function item( string $id, bool $pass, array $detail ): array {
		return [
			'id'     => $id,
			'pass'   => $pass,
			'detail' => $detail,
		];
	}

	/**
	 * A category or tag filter. The selection is compared as an id list; only the terms of the product
	 * (and their ancestors) that are in it are looked up and named.
	 *
	 * @param string $id          The check id.
	 * @param int[]  $product_ids The product's term ids.
	 * @param string $taxonomy    The taxonomy.
	 * @param array  $selected    The selected term ids.
	 * @param bool   $include_mode     True for include mode, false for exclude mode.
	 * @param bool   $ancestors   Whether the ancestors of the product's terms count.
	 *
	 * @return array
	 */
	private function term_filter( string $id, array $product_ids, string $taxonomy, array $selected, bool $include_mode, bool $ancestors ): array {

		if ( empty( $selected ) ) {
			return $this->item( $id, true, [ 'filter' => 'off' ] );
		}

		$selected_set = array_flip( array_map( 'intval', $selected ) );
		$matched      = [];

		foreach ( array_unique( array_map( 'intval', $product_ids ) ) as $term_id ) {
			$candidates = [ $term_id ];

			if ( $ancestors ) {
				$candidates = array_merge( $candidates, array_map( 'intval', (array) get_ancestors( $term_id, $taxonomy, 'taxonomy' ) ) );
			}

			foreach ( $candidates as $candidate ) {
				if ( isset( $selected_set[ $candidate ] ) && ! isset( $matched[ $candidate ] ) ) {
					$term                 = get_term( $candidate, $taxonomy );
					$matched[ $candidate ] = [
						'id'   => $candidate,
						'name' => is_object( $term ) && isset( $term->name ) ? (string) $term->name : '',
					];
				}
			}
		}

		return $this->item(
			$id,
			$include_mode ? ! empty( $matched ) : empty( $matched ),
			[
				'mode'  => $include_mode ? 'include' : 'exclude',
				'terms' => array_values( $matched ),
			]
		);
	}

	/**
	 * Formats an amount the way the feed does.
	 *
	 * @param mixed $amount The amount.
	 *
	 * @return string
	 */
	private function decimal( $amount ): string {
		return (string) wc_format_decimal( $amount, 2, true );
	}
}
