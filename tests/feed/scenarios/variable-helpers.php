<?php
/**
 * Feed scenario suite (spec 018), group variable: the builders its three scenario files share.
 *
 * Returns closures: the attributes and the product of a scenario, and the expected <product> and
 * <variation> nodes in the order the generation writes them (id, name, link, category, price_with_vat, vat,
 * availability, manufacturer, mpn, the parent-level nodes, quantity, image, the group's own nodes).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dicha_skroutz_feed_available = 'Άμεσα διαθέσιμο';

return [

	// The attribute taxonomies of the group: colour, size and material (created once per run).
	'taxonomies' => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
		return [
			'colour'   => $f->attribute( 'dcs-colour', 'Colour', [ 'Red', 'Blue', 'Green' ] ),
			'size'     => $f->attribute( 'dcs-size', 'Size', [ 'S', 'M', 'L' ] ),
			'material' => $f->attribute( 'dcs-material', 'Material', [ 'Cotton', 'Wool' ] ),
		];
	},

	// One attribute of a parent: its term names and whether it is used for the variations.
	'att'        => static function ( array $terms, bool $variation = true ): array {
		return [
			'terms'     => $terms,
			'variation' => $variation,
		];
	},

	// A variable parent in the category "DCS Var" with the image "var"; returns [ 'p' => parent, <variation name> => id ].
	'make'       => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f, string $name, string $sku, array $attributes, array $variations, array $props = [] ): array {
		$ids = $f->variable(
			$props + [
				'name'       => $name,
				'sku'        => $sku,
				'image'      => 'var',
				'categories' => [ $f->category( 'DCS Var' ) ],
				'attributes' => $attributes,
			],
			$variations
		);

		$made = [ 'p' => $ids['parent'] ];

		unset( $ids['parent'] );

		return $made + $ids;
	},

	// A <product> node list. $mid sits between mpn and quantity, $tail after the image.
	// $options: availability (text), image (name), category (text). An empty $mpn leaves the node out.
	'product'    => static function ( string $id, string $name, string $link, string $price, string $mpn, string $quantity, array $tail = [], array $mid = [], array $options = [] ) use ( $dicha_skroutz_feed_available ): array {
		$options += [
			'availability' => $dicha_skroutz_feed_available,
			'image'        => 'var',
			'category'     => 'DCS Var',
		];

		$nodes = [
			[ 'id', $id ],
			[ 'name', $name ],
			[ 'link', $link ],
			[ 'category', $options['category'] ],
			[ 'price_with_vat', $price ],
			[ 'vat', '24' ],
			[ 'availability', $options['availability'] ],
			[ 'manufacturer', 'OEM' ],
		];

		if ( '' !== $mpn ) {
			$nodes[] = [ 'mpn', $mpn ];
		}

		$nodes = array_merge( $nodes, $mid );

		$nodes[] = [ 'quantity', $quantity ];
		$nodes[] = [ 'image', '{uploads}/dcs/' . $options['image'] . '.jpg' ];

		return array_merge( $nodes, $tail );
	},

	// A <variation> node list of a size group: the link of the parent "p" with the given query.
	'variation'  => static function ( string $name, string $size, string $quantity, string $price, string $query, string $mpn = '', string $availability = '' ) use ( $dicha_skroutz_feed_available ): array {
		$nodes = [
			[ 'variationid', '{id:' . $name . '}' ],
			[ 'availability', '' === $availability ? $dicha_skroutz_feed_available : $availability ],
			[ 'size', $size ],
			[ 'quantity', $quantity ],
			[ 'price_with_vat', $price ],
			[ 'link', '{link:p}?' . $query ],
		];

		if ( '' !== $mpn ) {
			$nodes[] = [ 'mpn', $mpn ];
		}

		return $nodes;
	},
];
