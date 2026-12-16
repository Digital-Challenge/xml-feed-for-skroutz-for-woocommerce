<?php
/**
 * Feed scenario suite (spec 018, Task 7, R39), group variable, part 5: a second scenario, on another fixture, for rules
 * that one scenario alone guarded (the review's mutations M05, M06, M07, M11, M18, M24, M27, M30).
 *
 * Rules the expectations follow: a field outside CDATA is decoded once then escaped; a colour group whose sizes are all
 * dropped is skipped with 80-2; a quantity is at most 10000000; the description is written once-decoded and stays in
 * CDATA by default; a group SKU used before gets the suffix -1, -2; a variation without availability takes the parent's;
 * two variations in one group without a size are 80-3; a Skroutz price on a size shows in the group's lowest price.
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

// One variation at price 50 with the stock given (an empty SKU leaves it out).
$stocked = static function ( array $attributes, int $stock, string $sku = '', array $more = [] ): array {
	return array_filter(
		[
			'attributes'     => $attributes,
			'sku'            => $sku,
			'regular_price'  => '50',
			'manage_stock'   => true,
			'stock_quantity' => $stock,
		],
		static fn( $value ) => '' !== $value
	) + $more;
};

return [

	// M05: name and category outside CDATA hold "&" once (WordPress stores "R&amp;D"), on a colour group with sizes.
	[
		'id'       => 'variable/not-in-cdata-ampersand',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_fields_in_cdata' => [ static fn( $fields ) => array_values( array_diff( (array) $fields, [ 'name', 'category' ] ) ), 10, 1 ],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			$f->attribute( 'dcs-colour', 'Colour', [ 'R&D' ] );

			return $make(
				$f,
				'DCS Lab',
				'DCS-LAB',
				[
					$t['colour'] => $att( [ 'R&D' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'lab-s' => $stocked( [ $t['colour'] => 'R&D', $t['size'] => 'S' ], 2, 'DCS-LAB-S' ),
					'lab-m' => $stocked( [ $t['colour'] => 'R&D', $t['size'] => 'M' ], 3 ),
				],
				[ 'categories' => [ $f->category( 'DCS Lab & Co' ) ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:R&D}',
					'DCS Lab R&D',
					'{link:p}?{qarg:pa_dcs-colour=R&D}',
					'50',
					'DCS-LAB',
					'5',
					[
						[ 'color', 'R&D' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'lab-s', 'S', '2', '50', '{qarg:pa_dcs-colour=R&D}&{qarg:pa_dcs-size=S}', 'DCS-LAB-S' ),
								$var( 'lab-m', 'M', '3', '50', '{qarg:pa_dcs-colour=R&D}&{qarg:pa_dcs-size=M}' ),
							],
						],
					],
					[],
					[ 'category' => 'DCS Lab & Co' ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// M06: every size of the Red group is out of stock: that group is skipped with 80-2 and the Blue group stays.
	[
		'id'       => 'variable/colour-group-all-sizes-out',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Half Out',
				'DCS-HOUT',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'hout-red-s' => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'S' ], 0 ),
					'hout-red-m' => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'M' ], 0 ),
					'hout-blue'  => $stocked( [ $t['colour'] => 'Blue', $t['size'] => 'S' ], 4, 'DCS-HOUT-B' ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:blue}',
					'DCS Half Out Blue',
					'{link:p}?{qarg:pa_dcs-colour=Blue}',
					'50',
					'DCS-HOUT-B',
					'4',
					[
						[ 'color', 'Blue' ],
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'hout-blue', 'S', '4', '50', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=S}', 'DCS-HOUT-B' ) ] ],
					]
				),
			],
			'errors'   => [
				'{id:p}-{term:red}' => [ 'variations' => '80-2' ],
				'{id:hout-red-s}'   => [ 'quantity' => '10-1' ],
				'{id:hout-red-m}'   => [ 'quantity' => '10-1' ],
			],
		],
		'pinned'   => '',
	],

	// M07: a variation (a colour, no size) with a stock above 10000000 is written as 10000000.
	[
		'id'       => 'variable/quantity-cap-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Huge Stock',
				'DCS-HUGE',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'huge-red'  => $stocked( [ $t['colour'] => 'Red' ], 20000000, 'DCS-HUGE-R' ),
					'huge-blue' => $stocked( [ $t['colour'] => 'Blue' ], 3, 'DCS-HUGE-B' ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:huge-red}', 'DCS Huge Stock Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '50', 'DCS-HUGE-R', '10000000', [ [ 'color', 'Red' ] ] ),
				$product( '{id:huge-blue}', 'DCS Huge Stock Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '50', 'DCS-HUGE-B', '3', [ [ 'color', 'Blue' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// M11: the description of a variable product keeps its text once decoded: typed as "&amp;lt;" it is "&lt;" in the feed,
	// which only CDATA (the default) writes as it is.
	[
		'id'       => 'variable/description-in-cdata',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			kses_remove_filters();

			try {
				return $make(
					$f,
					'DCS Described',
					'DCS-DESC',
					[ $t['size'] => $att( [ 'S', 'M' ] ) ],
					[
						'desc-s' => $stocked( [ $t['size'] => 'S' ], 2, 'DCS-DESC-S' ),
						'desc-m' => $stocked( [ $t['size'] => 'M' ], 3 ),
					],
					[ 'short_description' => 'Use &amp;lt;b&amp;gt; for Q&amp;A, 5 &gt; 4' ]
				);
			} finally {
				kses_init();
			}
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Described',
					'{link:p}',
					'50',
					'DCS-DESC',
					'5',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'desc-s', 'S', '2', '50', '{qarg:pa_dcs-size=S}', 'DCS-DESC-S' ),
								$var( 'desc-m', 'M', '3', '50', '{qarg:pa_dcs-size=M}' ),
							],
						],
					],
					[ [ 'description', 'Use &lt;b&gt; for Q&A, 5 > 4' ] ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// M18: three colour groups with sizes and no SKU of their own: the parent's SKU, then -1, -2 (an MPN is used once).
	[
		'id'       => 'variable/group-sku-suffixes-with-sizes',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Trio',
				'DCS-TRIO',
				[
					$t['colour'] => $att( [ 'Red', 'Blue', 'Green' ] ),
					$t['size']   => $att( [ 'S' ] ),
				],
				[
					'trio-red'   => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'S' ], 2 ),
					'trio-blue'  => $stocked( [ $t['colour'] => 'Blue', $t['size'] => 'S' ], 3 ),
					'trio-green' => $stocked( [ $t['colour'] => 'Green', $t['size'] => 'S' ], 4 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:p}-{term:red}', 'DCS Trio Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '50', 'DCS-TRIO', '2', [ [ 'color', 'Red' ], [ 'size', 'S' ], [ 'variations', [ $var( 'trio-red', 'S', '2', '50', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}' ) ] ] ] ),
				$product( '{id:p}-{term:blue}', 'DCS Trio Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '50', 'DCS-TRIO-1', '3', [ [ 'color', 'Blue' ], [ 'size', 'S' ], [ 'variations', [ $var( 'trio-blue', 'S', '3', '50', '{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-size=S}' ) ] ] ] ),
				$product( '{id:p}-{term:green}', 'DCS Trio Green', '{link:p}?{qarg:pa_dcs-colour=Green}', '50', 'DCS-TRIO-2', '4', [ [ 'color', 'Green' ], [ 'size', 'S' ], [ 'variations', [ $var( 'trio-green', 'S', '4', '50', '{qarg:pa_dcs-colour=Green}&{qarg:pa_dcs-size=S}' ) ] ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// M24: colour-only variations without an availability of their own show the parent's.
	[
		'id'       => 'variable/availability-colour-only-parent',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Avl Colour',
				'DCS-AVC',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'avc-red'  => $stocked( [ $t['colour'] => 'Red' ], 2, 'DCS-AVC-R' ),
					'avc-blue' => $stocked( [ $t['colour'] => 'Blue' ], 3, 'DCS-AVC-B' ),
				],
				[ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '2' ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:avc-red}', 'DCS Avl Colour Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '50', 'DCS-AVC-R', '2', [ [ 'color', 'Red' ] ], [], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
				$product( '{id:avc-blue}', 'DCS Avl Colour Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '50', 'DCS-AVC-B', '3', [ [ 'color', 'Blue' ] ], [], [ 'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// M27: colour and material, no size: two variations in the Red-Cotton group are 80-3 for that group, the other group stays.
	[
		'id'       => 'variable/duplicate-variations-two-attributes',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Twin Two',
				'DCS-TWO2',
				[
					$t['colour']   => $att( [ 'Red', 'Blue' ] ),
					$t['material'] => $att( [ 'Cotton', 'Wool' ] ),
				],
				[
					'tw-red-1' => $stocked( [ $t['colour'] => 'Red', $t['material'] => 'Cotton' ], 2, 'DCS-TW-R1' ),
					'tw-red-2' => $stocked( [ $t['colour'] => 'Red', $t['material'] => 'Cotton' ], 3, 'DCS-TW-R2' ),
					'tw-blue'  => $stocked( [ $t['colour'] => 'Blue', $t['material'] => 'Wool' ], 4, 'DCS-TW-B' ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:tw-blue}', 'DCS Twin Two Blue Wool', '{link:p}?{qarg:pa_dcs-colour=Blue}&{qarg:pa_dcs-material=Wool}', '50', 'DCS-TW-B', '4', [ [ 'color', 'Blue' ] ] ),
			],
			'errors'   => [ '{id:p}-{term:red}-{term:cotton}' => [ 'variations' => '80-3' ] ],
		],
		'pinned'   => '',
	],

	// M30: one colour with sizes, a Skroutz price on the cheaper size that makes it dearer: the group shows the lowest node price.
	[
		'id'       => 'variable/skroutz-price-single-colour-sizes',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Svp Colour',
				'DCS-SVC',
				[
					$t['colour'] => $att( [ 'Red' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'svc-s' => [
						'attributes'     => [ $t['colour'] => 'Red', $t['size'] => 'S' ],
						'sku'            => 'DCS-SVC-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
						'meta'           => [ 'dicha_skroutz_feed_price' => '40' ],
					],
					'svc-m' => [
						'attributes'     => [ $t['colour'] => 'Red', $t['size'] => 'M' ],
						'regular_price'  => '32',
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
					'{id:p}-{term:red}',
					'DCS Svp Colour Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'32',
					'DCS-SVC',
					'7',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'svc-s', 'S', '3', '40', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}', 'DCS-SVC-S' ),
								$var( 'svc-m', 'M', '4', '32', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=M}' ),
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
