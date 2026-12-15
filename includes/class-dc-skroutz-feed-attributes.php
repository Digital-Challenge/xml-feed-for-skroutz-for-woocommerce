<?php
/**
 * The attribute rules of the feed: the pa_ prefix, the original slugs, the size attributes of a
 * product and the "Any" size or colour rule.
 *
 * @package XML_Feed_For_Skroutz_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The attribute rules, shared by the feed generation and the product checks.
 */
class Dicha_Skroutz_Feed_Attributes {

	/**
	 * Adds the pa_ prefix to each slug that does not have it. Keys and empty entries are kept.
	 *
	 * @param array $slugs The stored attribute slugs.
	 *
	 * @return string[]
	 */
	public static function prefix( array $slugs ): array {
		return array_map(
			function ( $slug ) {
				if ( empty( $slug ) ) {
					return $slug;
				}
				return self::taxonomy( $slug );
			},
			$slugs
		);
	}

	/**
	 * The taxonomy of one stored slug.
	 *
	 * @param string $slug The attribute slug, with or without pa_.
	 */
	public static function taxonomy( string $slug ): string {
		return 0 === strpos( $slug, 'pa_' ) ? $slug : 'pa_' . $slug;
	}

	/**
	 * The key of a variation's attribute (sanitized) => the taxonomy as WooCommerce registers it.
	 *
	 * @return array<string, string>
	 */
	public static function original_slugs(): array {
		global $wc_product_attributes;

		$map = [];
		if ( empty( $wc_product_attributes ) || ! is_array( $wc_product_attributes ) ) {
			return $map;
		}

		foreach ( $wc_product_attributes as $slug => $attribute ) {
			if ( ! isset( $attribute->attribute_id ) || $attribute->attribute_id < 1 ) {
				continue;
			}
			$map[ 'pa_' . sanitize_title( $attribute->attribute_name ) ] = $slug;
		}

		return $map;
	}

	/**
	 * The size attributes that make size variations for a product.
	 *
	 * @param WC_Product $product   The product.
	 * @param array      $options   The feed options (size, cats_with_no_vars_support).
	 * @param string     $feed_type The feed type.
	 *
	 * @return string[]
	 */
	public static function size_attributes_for_product( WC_Product $product, array $options, string $feed_type ): array {
		$supports_vars = empty( array_intersect( $product->get_category_ids(), $options['cats_with_no_vars_support'] ) );
		$size_atts     = $supports_vars ? $options['size'] : [];

		return (array) apply_filters( 'dicha_skroutz_feed_size_vars_atts_for_product', $size_atts, $product, $options['size'], $feed_type );
	}

	/**
	 * The size or colour attributes a variation leaves on "Any" (an empty value).
	 *
	 * @param array $variation_attributes The variation attributes, key without attribute_ => value.
	 * @param array $size_attributes      The size attributes of the product.
	 * @param array $color_attributes     The colour attributes of the settings.
	 * @param array $original_slugs       The map of original_slugs().
	 *
	 * @return string[]
	 */
	public static function any_size_or_color( array $variation_attributes, array $size_attributes, array $color_attributes, array $original_slugs ): array {
		$found = [];

		foreach ( $variation_attributes as $slug => $value ) {
			if ( ! empty( $value ) ) {
				continue;
			}
			if ( isset( $original_slugs[ $slug ] ) ) {
				$slug = $original_slugs[ $slug ];
			}
			// Non-strict on purpose: the feed has always compared this way.
			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
			if ( in_array( $slug, $size_attributes ) || in_array( $slug, $color_attributes ) ) {
				$found[] = $slug;
			}
		}

		return $found;
	}
}
