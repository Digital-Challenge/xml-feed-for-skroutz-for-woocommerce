<?php
/**
 * Feed scenario suite (spec 018), group variable, part 2: stock, backorders and the variations that never reach
 * the feed.
 *
 * Rules the expectations follow (spec 018 and the Skroutz XML specification): a variation out of stock, or on
 * backorder while backorders are not included, is dropped with an error keyed by the variation (size group) or on the
 * group (no size); WooCommerce itself hides disabled and priceless variations, and out-of-stock ones when it is set
 * to hide them, so the feed sees none of them and records nothing; a parent whose sizes are all out of stock is not
 * in the query. A parent that manages the stock gives each variation the parent's stock. Hand-written from these
 * rules, not from a run.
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

// The sizes of a parent (one group, no colour): variation name => properties, each at price 30 unless it says otherwise.
$sizes = static function ( string $taxonomy, string $prefix, array $per_size ): array {
	$variations = [];

	foreach ( $per_size as $size => $props ) {
		$variations[ $prefix . '-' . strtolower( $size ) ] = $props + [
			'attributes'    => [ $taxonomy => $size ],
			'regular_price' => '30',
		];
	}

	return $variations;
};

return [

	// Hide-out-of-stock off: the M variation is out of stock: error 10-1 keyed by the variation, its node is gone.
	[
		'id'       => 'variable/out-of-stock-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Oos',
				'DCS-OOS',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				$sizes(
					$t['size'],
					'oos',
					[
						'S' => [
							'sku'            => 'DCS-OOS-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'regular_price'  => '32',
							'manage_stock'   => true,
							'stock_quantity' => 0,
						],
						'L' => [
							'regular_price'  => '34',
							'manage_stock'   => true,
							'stock_quantity' => 5,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Oos',
					'{link:p}',
					'30',
					'DCS-OOS',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'oos-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-OOS-S' ),
								$var( 'oos-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [ '{id:oos-m}' => [ 'quantity' => '10-1' ] ],
		],
		'pinned'   => '',
	],

	// No size: the out-of-stock colour is the whole product, so the error is on the product (its group id).
	[
		'id'       => 'variable/out-of-stock-variation-no-size',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Oosn',
				'DCS-OOSN',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'oosn-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-OOSN-R',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
					'oosn-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'regular_price'  => '25',
						'manage_stock'   => true,
						'stock_quantity' => 0,
					],
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:oosn-red}', 'DCS Oosn Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '20', 'DCS-OOSN-R', '5', [ [ 'color', 'Red' ] ] ),
			],
			'errors'   => [ '{id:p}-{term:blue}' => [ 'quantity' => '10-1' ] ],
		],
		'pinned'   => '',
	],

	// Hide-out-of-stock on: WooCommerce does not list the variation, so the feed has no node and no error.
	[
		'id'       => 'variable/out-of-stock-variation-hidden',
		'profile'  => 'base',
		'settings' => [ 'woocommerce_hide_out_of_stock_items' => 'yes' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Oosh',
				'DCS-OOSH',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				$sizes(
					$t['size'],
					'oosh',
					[
						'S' => [
							'sku'            => 'DCS-OOSH-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'regular_price'  => '32',
							'manage_stock'   => true,
							'stock_quantity' => 0,
						],
						'L' => [
							'regular_price'  => '34',
							'manage_stock'   => true,
							'stock_quantity' => 5,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Oosh',
					'{link:p}',
					'30',
					'DCS-OOSH',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'oosh-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-OOSH-S' ),
								$var( 'oosh-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Every size is out of stock: the parent is out of stock too and the query does not return it.
	[
		'id'       => 'variable/all-sizes-out-of-stock',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Allout',
				'DCS-ALLOUT',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				$sizes(
					$t['size'],
					'allout',
					[
						'S' => [
							'manage_stock'   => true,
							'stock_quantity' => 0,
						],
						'M' => [
							'manage_stock'   => true,
							'stock_quantity' => 0,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [],
			'products' => [],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// One size out of stock (10-1), the other dropped by the variation filter (10-4): no node is left, the parent gets 80-2.
	[
		'id'       => 'variable/all-sizes-dropped',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_exclude_variation_from_xml' => [
				static function ( $exclude, $variation ) {
					return 'DCS-ASD-M' === $variation->get_sku() ? true : $exclude;
				},
				10,
				2,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Asd',
				'DCS-ASD',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				$sizes(
					$t['size'],
					'asd',
					[
						'S' => [
							'manage_stock'   => true,
							'stock_quantity' => 0,
						],
						'M' => [
							'sku'            => 'DCS-ASD-M',
							'manage_stock'   => true,
							'stock_quantity' => 4,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [],
			'errors'   => [
				'{id:p}'     => [ 'variations' => '80-2' ],
				'{id:asd-s}' => [ 'quantity' => '10-1' ],
				'{id:asd-m}' => [ 'exclude_xml' => '10-4' ],
			],
		],
		'pinned'   => '',
	],

	// Backorders not included: the variation on backorder is dropped with 10-2.
	[
		'id'       => 'variable/backorder-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Bo',
				'DCS-BO',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				$sizes(
					$t['size'],
					'bo',
					[
						'S' => [
							'sku'            => 'DCS-BO-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'regular_price'  => '32',
							'manage_stock'   => true,
							'stock_quantity' => 0,
							'backorders'     => 'yes',
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Bo',
					'{link:p}',
					'30',
					'DCS-BO',
					'3',
					[
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'bo-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-BO-S' ) ] ],
					]
				),
			],
			'errors'   => [ '{id:bo-m}' => [ 'quantity' => '10-2' ] ],
		],
		'pinned'   => '',
	],

	// Backorders included: the variation on backorder is in the feed with quantity 5.
	[
		'id'       => 'variable/backorder-variation-included',
		'profile'  => 'base',
		'settings' => [ 'dicha_skroutz_feed_include_backorders' => 'yes' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Boi',
				'DCS-BOI',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				$sizes(
					$t['size'],
					'boi',
					[
						'S' => [
							'sku'            => 'DCS-BOI-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'regular_price'  => '32',
							'manage_stock'   => true,
							'stock_quantity' => 0,
							'backorders'     => 'yes',
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Boi',
					'{link:p}',
					'30',
					'DCS-BOI',
					'8',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'boi-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-BOI-S' ),
								$var( 'boi-m', 'M', '5', '32', '{qarg:pa_dcs-size=M}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The parent manages the stock (10): each variation gets the parent's stock, and the group adds them up (3 x 10).
	[
		'id'       => 'variable/parent-managed-stock',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Pms',
				'DCS-PMS',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				$sizes(
					$t['size'],
					'pms',
					[
						'S' => [ 'sku' => 'DCS-PMS-S' ],
						'M' => [ 'regular_price' => '32' ],
						'L' => [ 'regular_price' => '34' ],
					]
				),
				[
					'manage_stock'   => true,
					'stock_quantity' => 10,
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Pms',
					'{link:p}',
					'30',
					'DCS-PMS',
					'30',
					[
						[ 'size', 'S,M,L' ],
						[
							'variations',
							[
								$var( 'pms-s', 'S', '10', '30', '{qarg:pa_dcs-size=S}', 'DCS-PMS-S' ),
								$var( 'pms-m', 'M', '10', '32', '{qarg:pa_dcs-size=M}' ),
								$var( 'pms-l', 'L', '10', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => 'F-UP-018-04: a parent that manages the stock gives the group the parent stock times the number of variations (3 x 10 = 30, not 10)',
	],

	// A disabled (not published) variation is not listed by WooCommerce: no node, no error.
	[
		'id'       => 'variable/disabled-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Dis',
				'DCS-DIS',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				$sizes(
					$t['size'],
					'dis',
					[
						'S' => [
							'sku'            => 'DCS-DIS-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'status'         => 'private',
							'regular_price'  => '32',
							'manage_stock'   => true,
							'stock_quantity' => 4,
						],
						'L' => [
							'regular_price'  => '34',
							'manage_stock'   => true,
							'stock_quantity' => 5,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Dis',
					'{link:p}',
					'30',
					'DCS-DIS',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'dis-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-DIS-S' ),
								$var( 'dis-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation without a price is not listed by WooCommerce: no node, no error.
	[
		'id'       => 'variable/variation-without-price',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $sizes ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Nop',
				'DCS-NOP',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				$sizes(
					$t['size'],
					'nop',
					[
						'S' => [
							'sku'            => 'DCS-NOP-S',
							'manage_stock'   => true,
							'stock_quantity' => 3,
						],
						'M' => [
							'regular_price'  => '',
							'manage_stock'   => true,
							'stock_quantity' => 4,
						],
						'L' => [
							'regular_price'  => '34',
							'manage_stock'   => true,
							'stock_quantity' => 5,
						],
					]
				)
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Nop',
					'{link:p}',
					'30',
					'DCS-NOP',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'nop-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-NOP-S' ),
								$var( 'nop-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
