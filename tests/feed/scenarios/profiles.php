<?php
/**
 * Feed scenario suite (spec 018), group profiles: the same three products under the three profiles of the suite.
 *
 * The products: a simple product with full data, a colour x size product (red: S in stock, M on backorder, L out of
 * stock; blue: S in stock) and a simple product on backorder. Rules the expectations follow (spec 018 R14, R20 and the
 * plugin's settings): "base" has prices with tax, no markup, backorders and out-of-stock variations out of the feed
 * (10-2, 10-1); "full" has prices without tax (+24%) with a markup of 10%, shipping 3.50 free from 50, backorders in
 * the feed (quantity 5), out-of-stock variations hidden by WooCommerce (no error), the EAN field, "One Size", the long
 * description and the title attribute material; "no-tax" is "base" with taxes off (VAT 24, the entered price) and
 * the availability 2.5. Each profile has its own complete nodes, hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/simple-helpers.php';

$make  = $h['make'];
$nodes = $h['nodes'];

// The three fixtures; the feed lists them in this order. SKUs and the GTIN are unique in the database, so each
// profile gets its own suffix and GTIN.
$build = static fn( string $sfx, string $gtin ) => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $sfx, $gtin ): array {
	$brand    = $f->attribute( 'dcs-brand', 'Brand', [ 'Acme' ] );
	$size     = $f->attribute( 'dcs-size', 'Size', [ 'S', 'M', 'L' ] );
	$colour   = $f->attribute( 'dcs-colour', 'Colour', [ 'Red', 'Blue' ] );
	$material = $f->attribute( 'dcs-material', 'Material', [ 'Cotton', 'Wool' ] );
	$parent   = $f->category( 'DCS Prf' );
	$single   = static function ( string $taxonomy, string $term ): array {
		return [
			$taxonomy => [
				'terms'     => [ $term ],
				'variation' => false,
			],
		];
	};

	$item = $make(
		$f,
		'DCS Prf Item',
		[
			'sku'               => 'DCS-PRF-ITEM' . $sfx,
			'regular_price'     => '40',
			'sale_price'        => '30',
			'weight'            => '0.5',
			'global_unique_id'  => $gtin,
			'meta'              => [ 'dicha_skroutz_feed_ean_barcode' => '4006381333931' ],
			'image'             => 'item',
			'gallery'           => [ 'item-b' ],
			'categories'        => [ $f->category( 'DCS Prf Items', $parent ) ],
			'short_description' => 'Short <b>text</b>',
			'description'       => 'Long text',
			'manage_stock'      => true,
			'stock_quantity'    => 7,
			'attributes'        => $single( $brand, 'Acme' ) + $single( $size, 'L' ) + $single( $colour, 'Red' ) + $single( $material, 'Cotton' ),
		]
	);

	$tee = $f->variable(
		[
			'name'              => 'DCS Prf Tee',
			'sku'               => 'DCS-PRF-TEE' . $sfx,
			'short_description' => 'Tee short',
			'description'       => 'Tee long',
			'image'             => 'tee',
			'categories'        => [ $parent ],
			'attributes'        => [
				$colour => [
					'terms'     => [ 'Red', 'Blue' ],
					'variation' => true,
				],
				$size   => [
					'terms'     => [ 'S', 'M', 'L' ],
					'variation' => true,
				],
			],
		],
		[
			'tee-red-s'  => [
				'attributes'     => [
					$colour => 'Red',
					$size   => 'S',
				],
				'sku'            => 'DCS-PRF-RS' . $sfx,
				'regular_price'  => '30',
				'manage_stock'   => true,
				'stock_quantity' => 3,
				'image'          => 'tee-red',
			],
			'tee-red-m'  => [
				'attributes'     => [
					$colour => 'Red',
					$size   => 'M',
				],
				'sku'            => 'DCS-PRF-RM' . $sfx,
				'regular_price'  => '32',
				'manage_stock'   => true,
				'stock_quantity' => 0,
				'backorders'     => 'yes',
				'image'          => 'tee-red',
			],
			'tee-red-l'  => [
				'attributes'     => [
					$colour => 'Red',
					$size   => 'L',
				],
				'sku'            => 'DCS-PRF-RL' . $sfx,
				'regular_price'  => '34',
				'manage_stock'   => true,
				'stock_quantity' => 0,
				'image'          => 'tee-red',
			],
			'tee-blue-s' => [
				'attributes'     => [
					$colour => 'Blue',
					$size   => 'S',
				],
				'sku'            => 'DCS-PRF-BS' . $sfx,
				'regular_price'  => '40',
				'manage_stock'   => true,
				'stock_quantity' => 4,
				'image'          => 'tee-blue',
			],
		]
	);

	$back = $make(
		$f,
		'DCS Prf Back',
		[
			'image'          => 'back',
			'categories'     => [ $parent ],
			'manage_stock'   => true,
			'stock_quantity' => 0,
			'backorders'     => 'yes',
		]
	);

	return [
		'item'       => $item,
		'tee'        => $tee['parent'],
		'tee-red-s'  => $tee['tee-red-s'],
		'tee-red-m'  => $tee['tee-red-m'],
		'tee-red-l'  => $tee['tee-red-l'],
		'tee-blue-s' => $tee['tee-blue-s'],
		'back'       => $back,
	];
};

// A variation of the tee: $query is the colour argument of its link, $sku its own SKU.
$variation = static function ( string $key, string $availability, string $size, string $quantity, string $price, string $colour, string $sku ): array {
	return [
		[ 'variationid', '{id:' . $key . '}' ],
		[ 'availability', $availability ],
		[ 'size', $size ],
		[ 'quantity', $quantity ],
		[ 'price_with_vat', $price ],
		[ 'link', '{link:tee}?{qarg:pa_dcs-colour=' . $colour . '}&{qarg:pa_dcs-size=' . $size . '}' ],
		[ 'mpn', $sku ],
	];
};

// A colour product of the tee. $over: shipping (text) and the strings of the group.
$colour_product = static function ( string $colour, string $sku, string $price, string $availability, string $description, string $quantity, string $image, string $sizes, array $variations, string $shipping = '' ): array {
	$list = [
		[ 'id', '{id:tee}-{term:' . $colour . '}' ],
		[ 'name', 'DCS Prf Tee ' . $colour ],
		[ 'link', '{link:tee}?{qarg:pa_dcs-colour=' . $colour . '}' ],
		[ 'category', 'DCS Prf' ],
		[ 'price_with_vat', $price ],
		[ 'vat', '24' ],
		[ 'availability', $availability ],
		[ 'manufacturer', 'OEM' ],
		[ 'mpn', $sku ],
	];

	if ( '' !== $shipping ) {
		$list[] = [ 'shipping_costs', $shipping ];
	}

	return array_merge(
		$list,
		[
			[ 'description', $description ],
			[ 'quantity', $quantity ],
			[ 'image', '{uploads}/dcs/' . $image . '.jpg' ],
			[ 'color', $colour ],
			[ 'size', $sizes ],
			[ 'variations', $variations ],
		]
	);
};

$available = 'Άμεσα διαθέσιμο';
$days_1_3  = 'Διαθέσιμο από 1 έως 3 ημέρες';
$days_4_6  = 'Διαθέσιμο από 4 έως 6 ημέρες';

return [

	// base: prices with tax as entered, the backorder variation (10-2), the out-of-stock one (10-1) and the product
	// on backorder are out of the feed.
	[
		'id'       => 'profiles/base',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => $build( '', '9780306406172' ),
		'preview'  => [ 'item', 'tee', 'back' ],
		'expect'   => [
			'in_query' => [ 'item', 'tee' ],
			'products' => [
				$nodes(
					'item',
					'DCS Prf Item',
					[
						'additional_imageurl' => [ '{uploads}/dcs/item-b.jpg' ],
						'image'               => '{uploads}/dcs/item.jpg',
						'category'            => 'DCS Prf > DCS Prf Items',
						'price_with_vat'      => '30',
						'manufacturer'        => 'Acme',
						'mpn'                 => 'DCS-PRF-ITEM',
						'ean'                 => '9780306406172',
						'size'                => 'L',
						'weight'              => '500',
						'color'               => 'Red',
						'description'         => 'Short text',
						'quantity'            => '7',
					]
				),
				$colour_product(
					'Red',
					'DCS-PRF-RS',
					'30',
					$available,
					'Tee short',
					'3',
					'tee-red',
					'S',
					[ $variation( 'tee-red-s', $available, 'S', '3', '30', 'Red', 'DCS-PRF-RS' ) ]
				),
				$colour_product(
					'Blue',
					'DCS-PRF-BS',
					'40',
					$available,
					'Tee short',
					'4',
					'tee-blue',
					'S',
					[ $variation( 'tee-blue-s', $available, 'S', '4', '40', 'Blue', 'DCS-PRF-BS' ) ]
				),
			],
			'errors'   => [
				'{id:tee-red-m}' => [ 'quantity' => '10-2' ],
				'{id:tee-red-l}' => [ 'quantity' => '10-1' ],
			],
		],
		'pinned'   => '',
	],

	// full: prices without tax (+24%) and a markup of 10%, shipping 3.50 (free from 50 of the price before VAT), the EAN
	// of the field, "One Size", the long description, the title attribute material, backorders in the feed with
	// quantity 5, the out-of-stock variation hidden by WooCommerce (no error).
	[
		'id'       => 'profiles/full',
		'profile'  => 'full',
		'settings' => [],
		'hooks'    => [],
		'build'    => $build( '-F', '9780306406189' ),
		'preview'  => [ 'item', 'tee', 'back' ],
		'expect'   => [
			'in_query' => [ 'item', 'tee', 'back' ],
			'products' => [
				$nodes(
					'item',
					'DCS Prf Item Cotton',
					[
						'additional_imageurl' => [ '{uploads}/dcs/item-b.jpg' ],
						'image'               => '{uploads}/dcs/item.jpg',
						'category'            => 'DCS Prf > DCS Prf Items',
						'price_with_vat'      => '40.92',
						'availability'        => $days_1_3,
						'manufacturer'        => 'Acme',
						'mpn'                 => 'DCS-PRF-ITEM' . '-F',
						'ean'                 => '4006381333931',
						'size'                => 'L',
						'weight'              => '500',
						'shipping_costs'      => '3.5',
						'color'               => 'Red',
						'description'         => 'Long text',
						'quantity'            => '7',
					]
				),
				$colour_product(
					'Red',
					'DCS-PRF-RS' . '-F',
					'40.92',
					$days_1_3,
					'Tee long',
					'8',
					'tee-red',
					'S,M',
					[
						$variation( 'tee-red-s', $days_1_3, 'S', '3', '40.92', 'Red', 'DCS-PRF-RS' . '-F' ),
						$variation( 'tee-red-m', $days_1_3, 'M', '5', '43.65', 'Red', 'DCS-PRF-RM' . '-F' ),
					],
					'3.5'
				),
				$colour_product(
					'Blue',
					'DCS-PRF-BS' . '-F',
					'54.56',
					$days_1_3,
					'Tee long',
					'4',
					'tee-blue',
					'S',
					[ $variation( 'tee-blue-s', $days_1_3, 'S', '4', '54.56', 'Blue', 'DCS-PRF-BS' . '-F' ) ],
					'3.5'
				),
				$nodes(
					'back',
					'DCS Prf Back',
					[
						'image'          => '{uploads}/dcs/back.jpg',
						'category'       => 'DCS Prf',
						'price_with_vat' => '27.28',
						'availability'   => $days_1_3,
						'size'           => 'One Size',
						'shipping_costs' => '3.5',
						'quantity'       => '5',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// no-tax: base without taxes: the entered price, the VAT 24 for everything, the availability 2.5.
	[
		'id'       => 'profiles/no-tax',
		'profile'  => 'no-tax',
		'settings' => [],
		'hooks'    => [],
		'build'    => $build( '-N', '9780306406196' ),
		'preview'  => [ 'item', 'tee', 'back' ],
		'expect'   => [
			'in_query' => [ 'item', 'tee' ],
			'products' => [
				$nodes(
					'item',
					'DCS Prf Item',
					[
						'additional_imageurl' => [ '{uploads}/dcs/item-b.jpg' ],
						'image'               => '{uploads}/dcs/item.jpg',
						'category'            => 'DCS Prf > DCS Prf Items',
						'price_with_vat'      => '30',
						'availability'        => $days_4_6,
						'manufacturer'        => 'Acme',
						'mpn'                 => 'DCS-PRF-ITEM' . '-N',
						'ean'                 => '9780306406196',
						'size'                => 'L',
						'weight'              => '500',
						'color'               => 'Red',
						'description'         => 'Short text',
						'quantity'            => '7',
					]
				),
				$colour_product(
					'Red',
					'DCS-PRF-RS' . '-N',
					'30',
					$days_4_6,
					'Tee short',
					'3',
					'tee-red',
					'S',
					[ $variation( 'tee-red-s', $days_4_6, 'S', '3', '30', 'Red', 'DCS-PRF-RS' . '-N' ) ]
				),
				$colour_product(
					'Blue',
					'DCS-PRF-BS' . '-N',
					'40',
					$days_4_6,
					'Tee short',
					'4',
					'tee-blue',
					'S',
					[ $variation( 'tee-blue-s', $days_4_6, 'S', '4', '40', 'Blue', 'DCS-PRF-BS' . '-N' ) ]
				),
			],
			'errors'   => [
				'{id:tee-red-m}' => [ 'quantity' => '10-2' ],
				'{id:tee-red-l}' => [ 'quantity' => '10-1' ],
			],
		],
		'pinned'   => '',
	],
];
