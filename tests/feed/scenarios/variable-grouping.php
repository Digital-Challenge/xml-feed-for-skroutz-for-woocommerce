<?php
/**
 * Feed scenario suite (spec 018), group variable, part 1: how the variation attributes make groups.
 *
 * Rules the expectations follow (spec 018 and the Skroutz XML specification): a size attribute is nested as
 * <variations>; every other variation attribute makes its own <product> (id = variation id when no size is
 * nested, else <parent id>-<term id>...); a variation with "Any" colour or size is dropped without an error
 * and when nothing is left the parent gets the error 80-1; "Any" of another attribute is ignored in the
 * group key; two variations that would fill the same group without a size are the error 80-3. A group
 * of several shows the lowest price of its own variations. Hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/variable-helpers.php';

$tax     = $h['taxonomies'];
$att     = $h['att'];
$make    = $h['make'];
$product = $h['product'];
$var     = $h['variation'];

return [

	// Colour only: one product per variation (id = variation id), its own price, VAT, availability and EAN.
	[
		'id'       => 'variable/colour-only',
		'profile'  => 'base',
		'settings' => [ 'dicha_skroutz_feed_enable_ean_field' => 'yes' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Cap',
				'DCS-CAP',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'cap-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-CAP-RED',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 5,
						'meta'           => [ 'dicha_skroutz_feed_ean_barcode' => '5200000000011' ],
					],
					'cap-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 6,
						'meta'           => [
							'dicha_skroutz_feed_ean_barcode'         => '5200000000028',
							'dicha_skroutz_feed_custom_availability' => '2',
						],
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:cap-red}', 'DCS Cap Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '20', 'DCS-CAP-RED', '5', [ [ 'color', 'Red' ] ], [ [ 'ean', '5200000000011' ] ] ),
				$product( '{id:cap-blue}', 'DCS Cap Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '25', 'DCS-CAP', '6', [ [ 'color', 'Blue' ] ], [ [ 'ean', '5200000000028' ] ], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Colour, material and size: the size is nested, the group is colour + material (id <parent>-<colour>-<material>).
	[
		'id'       => 'variable/colour-material-size',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Poly',
				'DCS-POLY',
				[
					$t['colour']   => $att( [ 'Red', 'Blue' ] ),
					$t['material'] => $att( [ 'Cotton', 'Wool' ] ),
					$t['size']     => $att( [ 'S', 'M' ] ),
				],
				[
					'poly-rcs' => [
						'attributes'     => [
							$t['colour']   => 'Red',
							$t['material'] => 'Cotton',
							$t['size']     => 'S',
						],
						'sku'            => 'DCS-POLY-RCS',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'poly-rcm' => [
						'attributes'     => [
							$t['colour']   => 'Red',
							$t['material'] => 'Cotton',
							$t['size']     => 'M',
						],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'poly-bws' => [
						'attributes'     => [
							$t['colour']   => 'Blue',
							$t['material'] => 'Wool',
							$t['size']     => 'S',
						],
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}-{term:cotton}',
					'DCS Poly Red Cotton',
					'{link:p}?{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-material=Cotton}',
					'30',
					'DCS-POLY-RCS',
					'7',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'poly-rcs', 'S', '3', '30', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-material=Cotton}&{qarg:pa_dcs-size=S}', 'DCS-POLY-RCS' ),
								$var( 'poly-rcm', 'M', '4', '32', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-material=Cotton}&{qarg:pa_dcs-size=M}' ),
							],
						],
					]
				),
				$product(
					'{id:p}-{term:blue}-{term:wool}',
					'DCS Poly Blue Wool',
					'{link:p}?{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-material=Wool}',
					'40',
					'DCS-POLY',
					'5',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'S' ],
						[
							'variations',
							[
								$var( 'poly-bws', 'S', '5', '40', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-material=Wool}&{qarg:pa_dcs-size=S}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation attribute that is neither size nor colour: one product per variation, no colour node.
	[
		'id'       => 'variable/material-only',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Tote',
				'DCS-TOTE',
				[ $t['material'] => $att( [ 'Cotton', 'Wool' ] ) ],
				[
					'tote-c' => [
						'attributes'     => [ $t['material'] => 'Cotton' ],
						'sku'            => 'DCS-TOTE-C',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
					'tote-w' => [
						'attributes'     => [ $t['material'] => 'Wool' ],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 6,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:tote-c}', 'DCS Tote Cotton', '{link:p}?{qarg:pa_dcs-material=Cotton}', '20', 'DCS-TOTE-C', '5' ),
				$product( '{id:tote-w}', 'DCS Tote Wool', '{link:p}?{qarg:pa_dcs-material=Wool}', '25', 'DCS-TOTE', '6' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The parent has a size attribute that is not used for the variations: its first value is on every product
	// (accepted by Theo 2026-12-14, a rare case that should not exist; not a copy of the code)
	// (the first in WooCommerce's order of the terms, by name when none has an order of its own: L, M, S).
	[
		'id'       => 'variable/size-attribute-not-for-variations',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Sizeless',
				'DCS-SZA',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M', 'L' ], false ),
				],
				[
					'sza-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-SZA-RED',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'sza-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '31',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:sza-red}', 'DCS Sizeless Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '30', 'DCS-SZA-RED', '3', [ [ 'color', 'Red' ] ], [ [ 'size', 'L' ] ] ),
				$product( '{id:sza-blue}', 'DCS Sizeless Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '31', 'DCS-SZA', '4', [ [ 'color', 'Blue' ] ], [ [ 'size', 'L' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation with "Any" size is dropped without an error; each group shows the lowest price of its own
	// nodes (the dropped variation costs 10 and does not count).
	[
		'id'       => 'variable/any-size',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Any Size',
				'DCS-ANYS',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'as-red-s'   => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'S',
						],
						'sku'            => 'DCS-ANYS-RS',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'as-red-any' => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => '',
						],
						'regular_price'  => '10',
						'manage_stock'   => true,
						'stock_quantity' => 9,
					],
					'as-blue-m'  => [
						'attributes'     => [
							$t['colour'] => 'Blue',
							$t['size']   => 'M',
						],
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}',
					'DCS Any Size Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'30',
					'DCS-ANYS-RS',
					'3',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'as-red-s', 'S', '3', '30', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}', 'DCS-ANYS-RS' ) ] ],
					]
				),
				$product(
					'{id:p}-{term:blue}',
					'DCS Any Size Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'40',
					'DCS-ANYS',
					'5',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'M' ],
						[ 'variations', [ $var( 'as-blue-m', 'M', '5', '40', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=M}' ) ] ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation with "Any" colour is dropped the same way.
	[
		'id'       => 'variable/any-colour',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Any Colour',
				'DCS-ANYC',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'ac-red-s'  => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'S',
						],
						'sku'            => 'DCS-ANYC-RS',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'ac-any-s'  => [
						'attributes'     => [
							$t['colour'] => '',
							$t['size']   => 'S',
						],
						'regular_price'  => '10',
						'manage_stock'   => true,
						'stock_quantity' => 9,
					],
					'ac-blue-m' => [
						'attributes'     => [
							$t['colour'] => 'Blue',
							$t['size']   => 'M',
						],
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}',
					'DCS Any Colour Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'30',
					'DCS-ANYC-RS',
					'3',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'ac-red-s', 'S', '3', '30', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}', 'DCS-ANYC-RS' ) ] ],
					]
				),
				$product(
					'{id:p}-{term:blue}',
					'DCS Any Colour Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'40',
					'DCS-ANYC',
					'5',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'M' ],
						[ 'variations', [ $var( 'ac-blue-m', 'M', '5', '40', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=M}' ) ] ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Every variation has "Any" size: nothing is left, the parent is skipped with 80-1.
	[
		'id'       => 'variable/all-any-size',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS All Any Size',
				'DCS-AAS',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				[
					'aas-1' => [
						'attributes'    => [ $t['size'] => '' ],
						'regular_price' => '10',
					],
					'aas-2' => [
						'attributes'    => [ $t['size'] => '' ],
						'regular_price' => '12',
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [],
			'errors'   => [ '{id:p}' => [ 'variations' => '80-1' ] ],
		],
		'pinned'   => '',
	],

	// Every variation has "Any" colour: the same 80-1.
	[
		'id'       => 'variable/all-any-colour',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS All Any Colour',
				'DCS-AAC',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'aac-1' => [
						'attributes'    => [ $t['colour'] => '' ],
						'regular_price' => '10',
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [],
			'errors'   => [ '{id:p}' => [ 'variations' => '80-1' ] ],
		],
		'pinned'   => '',
	],

	// "Any" material is ignored in the group key: the red variation keeps its group, the blue one adds its material.
	[
		'id'       => 'variable/any-material',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Any Material',
				'DCS-ANYM',
				[
					$t['colour']   => $att( [ 'Red', 'Blue' ] ),
					$t['material'] => $att( [ 'Cotton', 'Wool' ] ),
				],
				[
					'am-red-any'  => [
						'attributes'     => [
							$t['colour']   => 'Red',
							$t['material'] => '',
						],
						'sku'            => 'DCS-ANYM-R',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'am-blue-wool' => [
						'attributes'     => [
							$t['colour']   => 'Blue',
							$t['material'] => 'Wool',
						],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 6,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:am-red-any}', 'DCS Any Material Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '20', 'DCS-ANYM-R', '4', [ [ 'color', 'Red' ] ] ),
				$product( '{id:am-blue-wool}', 'DCS Any Material Blue Wool', '{link:p}?{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-material=Wool}', '25', 'DCS-ANYM', '6', [ [ 'color', 'Blue' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Variations without a SKU of their own take the parent's SKU, then <SKU>-1, <SKU>-2 (an MPN is used once).
	[
		'id'       => 'variable/duplicate-skus',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Mug',
				'DCS-MUG',
				[ $t['colour'] => $att( [ 'Red', 'Blue', 'Green' ] ) ],
				[
					'mug-red'   => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'regular_price'  => '10',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'mug-blue'  => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '10',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'mug-green' => [
						'attributes'     => [ $t['colour'] => 'Green' ],
						'regular_price'  => '10',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:mug-red}', 'DCS Mug Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '10', 'DCS-MUG', '2', [ [ 'color', 'Red' ] ] ),
				$product( '{id:mug-blue}', 'DCS Mug Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '10', 'DCS-MUG-1', '2', [ [ 'color', 'Blue' ] ] ),
				$product( '{id:mug-green}', 'DCS Mug Green', '{link:p}?{qarg:pa_dcs-colour=Green}', '10', 'DCS-MUG-2', '2', [ [ 'color', 'Green' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A custom (non-taxonomy) attribute: the group has no term id, so its key carries the value text. The id of
	// a group with a nested size is that key, so the product id is "<parent id>-Single" (F-UP-018-03, accepted by
	// Theo 2026-12-14: this output is the expectation).
	[
		'id'       => 'variable/custom-attribute',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Pack',
				'DCS-PACK',
				[
					'Pack'     => [
						'options'   => [ 'Single', 'Double' ],
						'variation' => true,
					],
					$t['size'] => [
						'terms'     => [ 'S', 'M' ],
						'variation' => true,
					],
				],
				[
					'pack-single' => [
						'attributes'     => [
							'Pack'     => 'Single',
							$t['size'] => 'S',
						],
						'sku'            => 'DCS-PACK-SS',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'pack-double' => [
						'attributes'     => [
							'Pack'     => 'Double',
							$t['size'] => 'S',
						],
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-Single',
					'DCS Pack Single',
					'{link:p}?attribute_pack=Single',
					'30',
					'DCS-PACK-SS',
					'3',
					[
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'pack-single', 'S', '3', '30', 'attribute_pack=Single&{qarg:pa_dcs-size=S}', 'DCS-PACK-SS' ) ] ],
					]
				),
				$product(
					'{id:p}-Double',
					'DCS Pack Double',
					'{link:p}?attribute_pack=Double',
					'40',
					'DCS-PACK',
					'4',
					[
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'pack-double', 'S', '4', '40', 'attribute_pack=Double&{qarg:pa_dcs-size=S}' ) ] ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Two variations that fill the same group, and no size to nest them: the group is skipped with 80-3.
	[
		'id'       => 'variable/duplicate-variations',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Twin',
				'DCS-TWIN',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'twin-red-1' => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'twin-red-2' => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'regular_price'  => '22',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'twin-blue'  => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:twin-blue}', 'DCS Twin Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '25', 'DCS-TWIN', '5', [ [ 'color', 'Blue' ] ] ),
			],
			'errors'   => [ '{id:p}-{term:red}' => [ 'variations' => '80-3' ] ],
		],
		'pinned'   => '',
	],

	// Shipping 3.50, free from 50 (profile full): each colour group (no size) decides by the price of its own variation before markup and VAT (as a
	// simple product does), not by the lowest price of the parent. Red 20 and Green 40 are below 50 and pay 3.50
	// (Green is 54.56 with markup and VAT, which does not count); Blue 60 (81.84 in the feed) is above it, so it is free (0).
	[
		'id'       => 'variable/group-shipping-threshold',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_size_default_one_size' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Gship',
				'DCS-GSHIP',
				[ $t['colour'] => $att( [ 'Red', 'Green', 'Blue' ] ) ],
				[
					'gship-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-GSHIP-RED',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
					'gship-green' => [
						'attributes'     => [ $t['colour'] => 'Green' ],
						'sku'            => 'DCS-GSHIP-GREEN',
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'gship-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'sku'            => 'DCS-GSHIP-BLUE',
						'regular_price'  => '60',
						'manage_stock'   => true,
						'stock_quantity' => 6,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:gship-red}', 'DCS Gship Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '27.28', 'DCS-GSHIP-RED', '5', [ [ 'color', 'Red' ] ], [ [ 'shipping_costs', '3.5' ] ], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
				$product( '{id:gship-green}', 'DCS Gship Green', '{link:p}?{qarg:pa_dcs-colour=Green}', '54.56', 'DCS-GSHIP-GREEN', '4', [ [ 'color', 'Green' ] ], [ [ 'shipping_costs', '3.5' ] ], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
				$product( '{id:gship-blue}', 'DCS Gship Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '81.84', 'DCS-GSHIP-BLUE', '6', [ [ 'color', 'Blue' ] ], [ [ 'shipping_costs', '0' ] ], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Colour x size (profile full), shipping 3.50, free from 50: each colour group decides by the lowest price of its own variations before markup
	// and VAT, not by the lowest price of the parent. Red (20, 30) is below 50 and pays 3.50; Blue (60, 70) is above it, so it is free (0).
	[
		'id'       => 'variable/group-shipping-threshold-sizes',
		'profile'  => 'full',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Gships',
				'DCS-GSHIPS',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'gs-red-s'  => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'S',
						],
						'sku'            => 'DCS-GSHIPS-RS',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'gs-red-m'  => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'M',
						],
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'gs-blue-s' => [
						'attributes'     => [
							$t['colour'] => 'Blue',
							$t['size']   => 'S',
						],
						'regular_price'  => '60',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
					'gs-blue-m' => [
						'attributes'     => [
							$t['colour'] => 'Blue',
							$t['size']   => 'M',
						],
						'regular_price'  => '70',
						'manage_stock'   => true,
						'stock_quantity' => 6,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}',
					'DCS Gships Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'27.28',
					'DCS-GSHIPS-RS',
					'7',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'gs-red-s', 'S', '3', '27.28', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}', 'DCS-GSHIPS-RS', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
								$var( 'gs-red-m', 'M', '4', '40.92', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=M}', '', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
							],
						],
					],
					[ [ 'shipping_costs', '3.5' ] ],
					[ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ]
				),
				$product(
					'{id:p}-{term:blue}',
					'DCS Gships Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'81.84',
					'DCS-GSHIPS',
					'11',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'gs-blue-s', 'S', '5', '81.84', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=S}', '', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
								$var( 'gs-blue-m', 'M', '6', '95.48', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=M}', '', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
							],
						],
					],
					[ [ 'shipping_costs', '0' ] ],
					[ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Colour x size, free from 50: the 40 size is out of stock (hide off, error 10-1, dropped), so the Red group is priced and shipped by the
	// 60 that stays in the feed, not by the 40 that is gone: free shipping (0). Blue has no dropped size.
	[
		'id'       => 'variable/group-shipping-threshold-dropped-size',
		'profile'  => 'full',
		'settings' => [ 'woocommerce_hide_out_of_stock_items' => 'no' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Gshipd',
				'DCS-GSHIPD',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'gd-red-s'  => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'S',
						],
						'sku'            => 'DCS-GSHIPD-RS',
						'regular_price'  => '60',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'gd-red-m'  => [
						'attributes'     => [
							$t['colour'] => 'Red',
							$t['size']   => 'M',
						],
						'regular_price'  => '40',
						'manage_stock'   => true,
						'stock_quantity' => 0,
					],
					'gd-blue-s' => [
						'attributes'     => [
							$t['colour'] => 'Blue',
							$t['size']   => 'S',
						],
						'regular_price'  => '70',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}',
					'DCS Gshipd Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'81.84',
					'DCS-GSHIPD-RS',
					'3',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S' ],
						[
							'variations',
							[
								$var( 'gd-red-s', 'S', '3', '81.84', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}', 'DCS-GSHIPD-RS', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
							],
						],
					],
					[ [ 'shipping_costs', '0' ] ],
					[ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ]
				),
				$product(
					'{id:p}-{term:blue}',
					'DCS Gshipd Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'95.48',
					'DCS-GSHIPD',
					'5',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'S' ],
						[
							'variations',
							[
								$var( 'gd-blue-s', 'S', '5', '95.48', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=S}', '', 'Διαθέσιμο από 1 έως 3 ημέρες' ),
							],
						],
					],
					[ [ 'shipping_costs', '0' ] ],
					[ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ]
				),
			],
			'errors'   => [ '{id:gd-red-m}' => [ 'quantity' => '10-1' ] ],
		],
		'pinned'   => '',
	],
];
