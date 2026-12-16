<?php
/**
 * Feed scenario suite (spec 018), group variable-core: how variations become <product> and <variation> nodes.
 *
 * Rules the expectations follow (spec 018 and the Skroutz XML specification): only a size attribute gives
 * nested <variations>; every other variation attribute (colour...) gives its own <product> with the id
 * <parent id>-<attribute term id>. Prices are written with up to 2 decimals, trailing zeros dropped (30, 30.5);
 * the VAT is the rate of the tax class. Expectations are hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [

	// One product, the sizes nested: id = parent id, mpn = parent SKU, size = the sizes joined with a comma,
	// quantity = their sum, the product price = the parent's active (lowest) price.
	[
		'id'       => 'variable-core/size-only',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
			$size   = $f->attribute( 'dcs-size', 'Size', [ 'S', 'M', 'L' ] );
			$parent = $f->category( 'DCS Clothes' );
			$ids    = $f->variable(
				[
					'name'              => 'DCS Shirt',
					'sku'               => 'DCS-SHIRT',
					'short_description' => 'Plain cotton shirt',
					'image'             => 'shirt',
					'categories'        => [ $f->category( 'DCS Shirts', $parent ) ],
					'attributes'        => [
						$size => [
							'terms'     => [ 'S', 'M', 'L' ],
							'variation' => true,
						],
					],
				],
				[
					'shirt-s' => [
						'attributes'     => [ $size => 'S' ],
						'sku'            => 'DCS-SHIRT-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'shirt-m' => [
						'attributes'     => [ $size => 'M' ],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'shirt-l' => [
						'attributes'     => [ $size => 'L' ],
						'sku'            => 'DCS-SHIRT-L',
						'regular_price'  => '34',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);

			return [
				'shirt'   => $ids['parent'],
				'shirt-s' => $ids['shirt-s'],
				'shirt-m' => $ids['shirt-m'],
				'shirt-l' => $ids['shirt-l'],
			];
		},
		'preview'  => [ 'shirt' ],
		'expect'   => [
			'in_query' => [ 'shirt' ],
			'products' => [
				[
					[ 'id', '{id:shirt}' ],
					[ 'name', 'DCS Shirt' ],
					[ 'link', '{link:shirt}' ],
					[ 'category', 'DCS Clothes > DCS Shirts' ],
					[ 'price_with_vat', '30' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-SHIRT' ],
					[ 'description', 'Plain cotton shirt' ],
					[ 'quantity', '12' ],
					[ 'image', '{uploads}/dcs/shirt.jpg' ],
					[ 'size', 'S,M,L' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:shirt-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'S' ],
								[ 'quantity', '3' ],
								[ 'price_with_vat', '30' ],
								[ 'link', '{link:shirt}?{qarg:pa_dcs-size=S}' ],
								[ 'mpn', 'DCS-SHIRT-S' ],
							],
							[
								[ 'variationid', '{id:shirt-m}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'M' ],
								[ 'quantity', '4' ],
								[ 'price_with_vat', '32' ],
								[ 'link', '{link:shirt}?{qarg:pa_dcs-size=M}' ],
							],
							[
								[ 'variationid', '{id:shirt-l}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'L' ],
								[ 'quantity', '5' ],
								[ 'price_with_vat', '34' ],
								[ 'link', '{link:shirt}?{qarg:pa_dcs-size=L}' ],
								[ 'mpn', 'DCS-SHIRT-L' ],
							],
						],
					],
				],
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Colour x size: one <product> per colour (id <parent>-<colour term id>, name "<parent> <Colour>", its
	// own colour, image, first variation's link without the size argument and SKU), only its sizes nested.
	// The colours cost differently: each product's price is its own sizes' lowest price (blue 40, red 30, equal
	// prices inside a group stay as they are).
	[
		'id'       => 'variable-core/colour-x-size',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
			$colour = $f->attribute( 'dcs-colour', 'Colour', [ 'Red', 'Blue' ] );
			$size   = $f->attribute( 'dcs-size', 'Size', [ 'S', 'M' ] );
			$ids    = $f->variable(
				[
					'name'              => 'DCS Tee',
					'sku'               => 'DCS-TEE',
					'short_description' => 'Cotton tee',
					'image'             => 'tee',
					'categories'        => [ $f->category( 'DCS Tees' ) ],
					'attributes'        => [
						$colour => [
							'terms'     => [ 'Red', 'Blue' ],
							'variation' => true,
						],
						$size   => [
							'terms'     => [ 'S', 'M' ],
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
						'sku'            => 'DCS-TEE-RED-S',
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
						'sku'            => 'DCS-TEE-RED-M',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 4,
						'image'          => 'tee-red',
					],
					'tee-blue-s' => [
						'attributes'     => [
							$colour => 'Blue',
							$size   => 'S',
						],
						'sku'            => 'DCS-TEE-BLUE-S',
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 5,
						'image'          => 'tee-blue',
					],
					'tee-blue-m' => [
						'attributes'     => [
							$colour => 'Blue',
							$size   => 'M',
						],
						'sku'            => 'DCS-TEE-BLUE-M',
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 6,
						'image'          => 'tee-blue',
					],
				]
			);

			return [
				'tee'        => $ids['parent'],
				'tee-red-s'  => $ids['tee-red-s'],
				'tee-red-m'  => $ids['tee-red-m'],
				'tee-blue-s' => $ids['tee-blue-s'],
				'tee-blue-m' => $ids['tee-blue-m'],
			];
		},
		'preview'  => [ 'tee' ],
		'expect'   => [
			'in_query' => [ 'tee' ],
			'products' => [
				[
					[ 'id', '{id:tee}-{term:red}' ],
					[ 'name', 'DCS Tee Red' ],
					[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Red}' ],
					[ 'category', 'DCS Tees' ],
					[ 'price_with_vat', '30' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-TEE-RED-S' ],
					[ 'description', 'Cotton tee' ],
					[ 'quantity', '7' ],
					[ 'image', '{uploads}/dcs/tee-red.jpg' ],
					[ 'color', 'Red' ],
					[ 'size', 'S,M' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:tee-red-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'S' ],
								[ 'quantity', '3' ],
								[ 'price_with_vat', '30' ],
								[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}' ],
								[ 'mpn', 'DCS-TEE-RED-S' ],
							],
							[
								[ 'variationid', '{id:tee-red-m}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'M' ],
								[ 'quantity', '4' ],
								[ 'price_with_vat', '30' ],
								[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=M}' ],
								[ 'mpn', 'DCS-TEE-RED-M' ],
							],
						],
					],
				],
				[
					[ 'id', '{id:tee}-{term:blue}' ],
					[ 'name', 'DCS Tee Blue' ],
					[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Blue}' ],
					[ 'category', 'DCS Tees' ],
					[ 'price_with_vat', '40' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-TEE-BLUE-S' ],
					[ 'description', 'Cotton tee' ],
					[ 'quantity', '11' ],
					[ 'image', '{uploads}/dcs/tee-blue.jpg' ],
					[ 'color', 'Blue' ],
					[ 'size', 'S,M' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:tee-blue-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'S' ],
								[ 'quantity', '5' ],
								[ 'price_with_vat', '40' ],
								[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=S}' ],
								[ 'mpn', 'DCS-TEE-BLUE-S' ],
							],
							[
								[ 'variationid', '{id:tee-blue-m}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'M' ],
								[ 'quantity', '6' ],
								[ 'price_with_vat', '40' ],
								[ 'link', '{link:tee}?{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=M}' ],
								[ 'mpn', 'DCS-TEE-BLUE-M' ],
							],
						],
					],
				],
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The same colour x size on attributes with Greek slugs and Greek term names: the plugin must find the
	// attribute through its sanitized key, group by colour and write the Greek names. The group link is the
	// variation's link without the size argument, the colour argument written as WooCommerce writes it.
	[
		'id'       => 'variable-core/greek-slugs',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
			$colour = $f->attribute( 'dcs-χρώμα', 'Χρώμα', [ 'Κόκκινο', 'Μπλε' ] );
			$size   = $f->attribute( 'dcs-μέγεθος', 'Μέγεθος', [ 'Μικρό', 'Μεσαίο' ] );
			$ids    = $f->variable(
				[
					'name'       => 'DCS Φόρεμα',
					'sku'        => 'DCS-DRESS',
					'image'      => 'dress',
					'categories' => [ $f->category( 'DCS Φορέματα' ) ],
					'attributes' => [
						$colour => [
							'terms'     => [ 'Κόκκινο', 'Μπλε' ],
							'variation' => true,
						],
						$size   => [
							'terms'     => [ 'Μικρό', 'Μεσαίο' ],
							'variation' => true,
						],
					],
				],
				[
					'dress-red-s'  => [
						'attributes'     => [
							$colour => 'Κόκκινο',
							$size   => 'Μικρό',
						],
						'sku'            => 'DCS-DRESS-RED-S',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'dress-red-m'  => [
						'attributes'     => [
							$colour => 'Κόκκινο',
							$size   => 'Μεσαίο',
						],
						'sku'            => 'DCS-DRESS-RED-M',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'dress-blue-s' => [
						'attributes'     => [
							$colour => 'Μπλε',
							$size   => 'Μικρό',
						],
						'sku'            => 'DCS-DRESS-BLUE-S',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				]
			);

			return [
				'dress'        => $ids['parent'],
				'dress-red-s'  => $ids['dress-red-s'],
				'dress-red-m'  => $ids['dress-red-m'],
				'dress-blue-s' => $ids['dress-blue-s'],
			];
		},
		'preview'  => [ 'dress' ],
		'expect'   => [
			'in_query' => [ 'dress' ],
			'products' => [
				[
					[ 'id', '{id:dress}-{term:Κόκκινο}' ],
					[ 'name', 'DCS Φόρεμα Κόκκινο' ],
					[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}' ],
					[ 'category', 'DCS Φορέματα' ],
					[ 'price_with_vat', '50' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-DRESS-RED-S' ],
					[ 'quantity', '5' ],
					[ 'image', '{uploads}/dcs/dress.jpg' ],
					[ 'color', 'Κόκκινο' ],
					[ 'size', 'Μικρό,Μεσαίο' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:dress-red-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μικρό' ],
								[ 'quantity', '2' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}&{qarg:pa_dcs-μέγεθος=Μικρό}' ],
								[ 'mpn', 'DCS-DRESS-RED-S' ],
							],
							[
								[ 'variationid', '{id:dress-red-m}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μεσαίο' ],
								[ 'quantity', '3' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}&{qarg:pa_dcs-μέγεθος=Μεσαίο}' ],
								[ 'mpn', 'DCS-DRESS-RED-M' ],
							],
						],
					],
				],
				[
					[ 'id', '{id:dress}-{term:Μπλε}' ],
					[ 'name', 'DCS Φόρεμα Μπλε' ],
					[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Μπλε}' ],
					[ 'category', 'DCS Φορέματα' ],
					[ 'price_with_vat', '50' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-DRESS-BLUE-S' ],
					[ 'quantity', '4' ],
					[ 'image', '{uploads}/dcs/dress.jpg' ],
					[ 'color', 'Μπλε' ],
					[ 'size', 'Μικρό' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:dress-blue-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μικρό' ],
								[ 'quantity', '4' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Μπλε}&{qarg:pa_dcs-μέγεθος=Μικρό}' ],
								[ 'mpn', 'DCS-DRESS-BLUE-S' ],
							],
						],
					],
				],
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The same shop with ONE Greek size attribute, the format the settings page stores: the group link must lose
	// the size argument and keep the colour argument as WooCommerce wrote it (regression of R26).
	[
		'id'       => 'variable-core/greek-slugs-one-size',
		'profile'  => 'base',
		'settings' => [ 'dicha_skroutz_feed_size' => [ 'dcs-μέγεθος' ] ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
			$colour = $f->attribute( 'dcs-χρώμα', 'Χρώμα', [ 'Κόκκινο', 'Μπλε' ] );
			$size   = $f->attribute( 'dcs-μέγεθος', 'Μέγεθος', [ 'Μικρό', 'Μεσαίο' ] );
			$ids    = $f->variable(
				[
					'name'       => 'DCS Φόρεμα 1',
					'sku'        => 'DCS-DRESS1',
					'image'      => 'dress',
					'categories' => [ $f->category( 'DCS Φορέματα 1' ) ],
					'attributes' => [
						$colour => [
							'terms'     => [ 'Κόκκινο', 'Μπλε' ],
							'variation' => true,
						],
						$size   => [
							'terms'     => [ 'Μικρό', 'Μεσαίο' ],
							'variation' => true,
						],
					],
				],
				[
					'dress-red-s'  => [
						'attributes'     => [
							$colour => 'Κόκκινο',
							$size   => 'Μικρό',
						],
						'sku'            => 'DCS-DRESS1-RED-S',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'dress-red-m'  => [
						'attributes'     => [
							$colour => 'Κόκκινο',
							$size   => 'Μεσαίο',
						],
						'sku'            => 'DCS-DRESS1-RED-M',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'dress-blue-s' => [
						'attributes'     => [
							$colour => 'Μπλε',
							$size   => 'Μικρό',
						],
						'sku'            => 'DCS-DRESS1-BLUE-S',
						'regular_price'  => '50',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				]
			);

			return [
				'dress'        => $ids['parent'],
				'dress-red-s'  => $ids['dress-red-s'],
				'dress-red-m'  => $ids['dress-red-m'],
				'dress-blue-s' => $ids['dress-blue-s'],
			];
		},
		'preview'  => [ 'dress' ],
		'expect'   => [
			'in_query' => [ 'dress' ],
			'products' => [
				[
					[ 'id', '{id:dress}-{term:Κόκκινο}' ],
					[ 'name', 'DCS Φόρεμα 1 Κόκκινο' ],
					[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}' ],
					[ 'category', 'DCS Φορέματα 1' ],
					[ 'price_with_vat', '50' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-DRESS1-RED-S' ],
					[ 'quantity', '5' ],
					[ 'image', '{uploads}/dcs/dress.jpg' ],
					[ 'color', 'Κόκκινο' ],
					[ 'size', 'Μικρό,Μεσαίο' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:dress-red-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μικρό' ],
								[ 'quantity', '2' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}&{qarg:pa_dcs-μέγεθος=Μικρό}' ],
								[ 'mpn', 'DCS-DRESS1-RED-S' ],
							],
							[
								[ 'variationid', '{id:dress-red-m}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μεσαίο' ],
								[ 'quantity', '3' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Κόκκινο}&{qarg:pa_dcs-μέγεθος=Μεσαίο}' ],
								[ 'mpn', 'DCS-DRESS1-RED-M' ],
							],
						],
					],
				],
				[
					[ 'id', '{id:dress}-{term:Μπλε}' ],
					[ 'name', 'DCS Φόρεμα 1 Μπλε' ],
					[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Μπλε}' ],
					[ 'category', 'DCS Φορέματα 1' ],
					[ 'price_with_vat', '50' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'mpn', 'DCS-DRESS1-BLUE-S' ],
					[ 'quantity', '4' ],
					[ 'image', '{uploads}/dcs/dress.jpg' ],
					[ 'color', 'Μπλε' ],
					[ 'size', 'Μικρό' ],
					[
						'variations',
						[
							[
								[ 'variationid', '{id:dress-blue-s}' ],
								[ 'availability', 'Άμεσα διαθέσιμο' ],
								[ 'size', 'Μικρό' ],
								[ 'quantity', '4' ],
								[ 'price_with_vat', '50' ],
								[ 'link', '{link:dress}?{qarg:pa_dcs-χρώμα=Μπλε}&{qarg:pa_dcs-μέγεθος=Μικρό}' ],
								[ 'mpn', 'DCS-DRESS1-BLUE-S' ],
							],
						],
					],
				],
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
