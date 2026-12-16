<?php
/**
 * The brand taxonomies the feed can read: the stored values, their taxonomies and plugin names.
 *
 * @package XML_Feed_For_Skroutz_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one table of the three brand taxonomies, shared by the settings and the feed getters.
 */
class Dicha_Skroutz_Feed_Brands {

	/**
	 * Stored value => taxonomy and plugin name (a plugin name, never translated), in the form's order.
	 * The YITH taxonomy is not used: taxonomy() reads YITH_WCBR::$brands_taxonomy.
	 */
	const TAXONOMIES = [
		'pwb-brand'          => [
			'taxonomy' => 'pwb-brand',
			'name'     => 'Perfect Brands for WooCommerce',
		],
		'yith_product_brand' => [
			'taxonomy' => 'yith_product_brand',
			'name'     => 'YITH Brands Add-On',
		],
		'woo__product_brand' => [
			'taxonomy' => 'product_brand',
			'name'     => 'WooCommerce Brands',
		],
	];

	/**
	 * The taxonomy of one stored brand value.
	 *
	 * @param string $value The stored value, e.g. woo__product_brand.
	 *
	 * @return string|null Null for a value that is not a brand, or YITH Brands that is not active.
	 */
	public static function taxonomy( string $value ): ?string {
		if ( 'yith_product_brand' === $value ) {
			return class_exists( 'YITH_WCBR', false ) ? YITH_WCBR::$brands_taxonomy : null;
		}

		return self::TAXONOMIES[ $value ]['taxonomy'] ?? null;
	}

	/**
	 * The brands the shop can use: stored value => plugin name, in the order of TAXONOMIES.
	 *
	 * @return array<string, string>
	 */
	public static function choices(): array {
		$registered = get_object_taxonomies( 'product' );
		$choices    = [];

		foreach ( self::TAXONOMIES as $value => $brand ) {
			$taxonomy = self::taxonomy( $value );
			if ( null !== $taxonomy && is_array( $registered ) && in_array( $taxonomy, $registered, true ) ) {
				$choices[ $value ] = $brand['name'];
			}
		}

		return $choices;
	}

	/**
	 * The brand terms of a product for a value of the feed options (pa_ + a stored value).
	 *
	 * @param WC_Product $product    The product.
	 * @param string     $feed_value The option value, e.g. pa_woo__product_brand.
	 *
	 * @return WP_Term[]|null Null when the value is not a brand; an empty array when the product has none.
	 */
	public static function terms( WC_Product $product, string $feed_value ): ?array {
		if ( 0 !== strpos( $feed_value, 'pa_' ) || ! isset( self::TAXONOMIES[ substr( $feed_value, 3 ) ] ) ) {
			return null;
		}

		$taxonomy = self::taxonomy( substr( $feed_value, 3 ) );
		if ( null === $taxonomy ) {
			return [];
		}

		$terms = get_the_terms( $product->get_id(), $taxonomy );

		return empty( $terms ) || is_wp_error( $terms ) ? [] : $terms;
	}
}
