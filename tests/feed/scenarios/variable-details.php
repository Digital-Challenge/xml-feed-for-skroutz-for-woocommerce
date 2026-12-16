<?php
/**
 * Feed scenario suite (spec 018), group variable, part 3: the details of a variation group.
 *
 * Rules the expectations follow (spec 018 and the Skroutz XML specification): a Skroutz price on a variation
 * replaces its price and the group shows the lowest price of its nodes; the availability is the variation's own
 * meta, then the parent's, then the setting; the group image is the variation's own when it has one and the
 * additional images are the parent's gallery without it; the weight is the parent's, else the first variation's
 * (the Skroutz weight is in grams). Hand-written from these rules, not from a run.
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

$dicha_skroutz_feed_days_1_3 = 'Διαθέσιμο από 1 έως 3 ημέρες';

return [

	// Skroutz prices on two sizes (one above, one below the shop price): the product shows the lowest node price.
	[
		'id'       => 'variable/skroutz-price-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Svp',
				'DCS-SVP',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				[
					'svp-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-SVP-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
						'meta'           => [ 'dicha_skroutz_feed_price' => '35' ],
					],
					'svp-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'svp-l' => [
						'attributes'     => [ $t['size'] => 'L' ],
						'regular_price'  => '34',
						'manage_stock'   => true,
						'stock_quantity' => 5,
						'meta'           => [ 'dicha_skroutz_feed_price' => '29' ],
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Svp',
					'{link:p}',
					'29',
					'DCS-SVP',
					'12',
					[
						[ 'size', 'S,M,L' ],
						[
							'variations',
							[
								$var( 'svp-s', 'S', '3', '35', '{qarg:pa_dcs-size=S}', 'DCS-SVP-S' ),
								$var( 'svp-m', 'M', '4', '32', '{qarg:pa_dcs-size=M}' ),
								$var( 'svp-l', 'L', '5', '29', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Availability: the variation's own meta (S), else the parent's meta (M, and the product itself), else the setting.
	[
		'id'       => 'variable/availability-variation-vs-parent',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Avl',
				'DCS-AVL',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				[
					'avl-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-AVL-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
						'meta'           => [ 'dicha_skroutz_feed_custom_availability' => '2.5' ],
					],
					'avl-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				],
				[ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '2' ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Avl',
					'{link:p}',
					'30',
					'DCS-AVL',
					'7',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'avl-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-AVL-S', 'Διαθέσιμο από 4 έως 6 ημέρες' ),
								$var( 'avl-m', 'M', '4', '32', '{qarg:pa_dcs-size=M}', '', $dicha_skroutz_feed_days_1_3 ),
							],
						],
					],
					[],
					[ 'availability' => $dicha_skroutz_feed_days_1_3 ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation with its own image keeps it as the group image, and the additional images are the parent's gallery
	// without the group image; a variation without an image shows the parent's image and the whole gallery.
	[
		'id'       => 'variable/variation-image',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Img',
				'DCS-IMG',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'img-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-IMG-R',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 3,
						'image'          => 'gal-1',
					],
					'img-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
				],
				[
					'gallery' => [ 'gal-1', 'gal-2' ],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:img-red}',
					'DCS Img Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'20',
					'DCS-IMG-R',
					'3',
					[
						[ 'additional_imageurl', '{uploads}/dcs/gal-2.jpg' ],
						[ 'color', 'Red' ],
					],
					[],
					[ 'image' => 'gal-1' ]
				),
				$product(
					'{id:img-blue}',
					'DCS Img Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'25',
					'DCS-IMG',
					'4',
					[
						[ 'additional_imageurl', '{uploads}/dcs/gal-1.jpg' ],
						[ 'additional_imageurl', '{uploads}/dcs/gal-2.jpg' ],
						[ 'color', 'Blue' ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The parent has no weight: the group takes the first weight of its variations (0.25 kg = 250 g).
	[
		'id'       => 'variable/weight-from-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Wfv',
				'DCS-WFV',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				[
					'wfv-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-WFV-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'wfv-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
						'weight'         => '0.25',
					],
					'wfv-l' => [
						'attributes'     => [ $t['size'] => 'L' ],
						'regular_price'  => '34',
						'manage_stock'   => true,
						'stock_quantity' => 5,
						'weight'         => '0.5',
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Wfv',
					'{link:p}',
					'30',
					'DCS-WFV',
					'12',
					[
						[ 'size', 'S,M,L' ],
						[
							'variations',
							[
								$var( 'wfv-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-WFV-S' ),
								$var( 'wfv-m', 'M', '4', '32', '{qarg:pa_dcs-size=M}' ),
								$var( 'wfv-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					],
					[ [ 'weight', '250' ] ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The parent has a weight (0.5 kg = 500 g): it wins over the weight of a variation.
	[
		'id'       => 'variable/weight-from-parent',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Wfp',
				'DCS-WFP',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				[
					'wfp-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-WFP-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'wfp-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
						'weight'         => '0.25',
					],
				],
				[ 'weight' => '0.5' ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Wfp',
					'{link:p}',
					'30',
					'DCS-WFP',
					'7',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'wfp-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-WFP-S' ),
								$var( 'wfp-m', 'M', '4', '32', '{qarg:pa_dcs-size=M}' ),
							],
						],
					],
					[ [ 'weight', '500' ] ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
