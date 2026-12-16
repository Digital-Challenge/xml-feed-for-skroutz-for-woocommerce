<?php
/**
 * Feed scenario suite (spec 018, Task 7), group variable, part 4: the scenarios added after the independent review.
 *
 * Rules the expectations follow: a value written as CDATA reaches Skroutz decoded once (R35); a variation with
 * a negative stock is out of stock like one with none; the outlet of a variable product is the parent's tag, or
 * what all variations of a group share; a variation with several size attributes keeps all of them; the link of
 * a group keeps the #fragment of the product link; the site's own sanitize_title callbacks (Greeklish) do not
 * break nesting, colour groups or the group link (R38). Hand-written from these rules, not from a run.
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

// The stored format of one optional field's setting.
$field = static function ( string $source, array $values = [] ): array {
	return array_merge(
		[
			'source'    => $source,
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
			'tag'       => '',
		],
		$values
	);
};

// One variation with a price of 50 and the stock given.
$stocked = static function ( array $attributes, int $stock, string $sku = '' ): array {
	return array_filter(
		[
			'attributes'     => $attributes,
			'sku'            => $sku,
			'regular_price'  => '50',
			'manage_stock'   => true,
			'stock_quantity' => $stock,
		],
		static fn( $value ) => '' !== $value
	);
};

return [

	// R35: a colour term "Q&A" (WordPress stores "Q&amp;A") is in the group name, the colour, and the category has an "&".
	[
		'id'       => 'variable/colour-term-ampersand',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			$f->attribute( 'dcs-colour', 'Colour', [ 'Q&A' ] );

			return $make(
				$f,
				'DCS Quiz',
				'DCS-QA',
				[
					$t['colour'] => $att( [ 'Q&A', 'Red' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'qa-s'  => $stocked( [ $t['colour'] => 'Q&A', $t['size'] => 'S' ], 2, 'DCS-QA-QS' ),
					'qa-m'  => $stocked( [ $t['colour'] => 'Q&A', $t['size'] => 'M' ], 3 ),
					'red-s' => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'S' ], 4 ),
				],
				[ 'categories' => [ $f->category( 'DCS Var & Co' ) ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:Q&A}',
					'DCS Quiz Q&A',
					'{link:p}?{qarg:pa_dcs-colour=Q&A}',
					'50',
					'DCS-QA-QS',
					'5',
					[
						[ 'color', 'Q&A' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'qa-s', 'S', '2', '50', '{qarg:pa_dcs-colour=Q&A}&{qarg:pa_dcs-size=S}', 'DCS-QA-QS' ),
								$var( 'qa-m', 'M', '3', '50', '{qarg:pa_dcs-colour=Q&A}&{qarg:pa_dcs-size=M}' ),
							],
						],
					],
					[],
					[ 'category' => 'DCS Var & Co' ]
				),
				$product(
					'{id:p}-{term:red}',
					'DCS Quiz Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'50',
					'DCS-QA',
					'4',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S' ],
						[ 'variations', [ $var( 'red-s', 'S', '4', '50', '{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}' ) ] ],
					],
					[],
					[ 'category' => 'DCS Var & Co' ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A stock of -2 with backorders off is no stock: the quantity is never negative, the variation is out of stock (10-1) like one with 0.
	[
		'id'       => 'variable/negative-stock-variation',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Negative',
				'DCS-NEG',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				[
					'neg-s' => $stocked( [ $t['size'] => 'S' ], 3, 'DCS-NEG-S' ),
					'neg-m' => $stocked( [ $t['size'] => 'M' ], -2 ),
					'neg-l' => $stocked( [ $t['size'] => 'L' ], 5 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Negative',
					'{link:p}',
					'50',
					'DCS-NEG',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'neg-s', 'S', '3', '50', '{qarg:pa_dcs-size=S}', 'DCS-NEG-S' ),
								$var( 'neg-l', 'L', '5', '50', '{qarg:pa_dcs-size=L}' ),
							],
						],
					]
				),
			],
			'errors'   => [ '{id:neg-m}' => [ 'quantity' => '10-1' ] ],
		],
		'pinned'   => '',
	],

	// Outlet from a tag on the variable parent: every group of the product is outlet.
	[
		'id'       => 'variable/outlet-parent-tag',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_outlet' => $field( 'tag', [ 'tag' => '{id:tag}' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t   = $tax( $f );
			$tag = $f->tag( 'DCS Var Outlet' );

			return $make(
				$f,
				'DCS Outlet Cap',
				'DCS-OCAP',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'ocap-red'  => $stocked( [ $t['colour'] => 'Red' ], 5, 'DCS-OCAP-RED' ),
					'ocap-blue' => $stocked( [ $t['colour'] => 'Blue' ], 6, 'DCS-OCAP-BLUE' ),
				],
				[ 'tags' => [ $tag ] ]
			) + [ 'tag' => $tag ];
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product( '{id:ocap-red}', 'DCS Outlet Cap Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '50', 'DCS-OCAP-RED', '5', [ [ 'color', 'Red' ], [ 'outlet', 'Y' ] ] ),
				$product( '{id:ocap-blue}', 'DCS Outlet Cap Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '50', 'DCS-OCAP-BLUE', '6', [ [ 'color', 'Blue' ], [ 'outlet', 'Y' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Outlet from a meta key read on the variations: the size group has no outlet (the sizes disagree), the size that has it says so.
	[
		'id'       => 'variable/outlet-variation-meta',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_outlet' => $field( 'meta', [ 'meta_key' => 'dcs_outlet' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Outlet Sizes',
				'DCS-OSZ',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				[
					'osz-s' => $stocked( [ $t['size'] => 'S' ], 3, 'DCS-OSZ-S' ) + [ 'meta' => [ 'dcs_outlet' => 'Y' ] ],
					'osz-m' => $stocked( [ $t['size'] => 'M' ], 4 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Outlet Sizes',
					'{link:p}',
					'50',
					'DCS-OSZ',
					'7',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								array_merge( $var( 'osz-s', 'S', '3', '50', '{qarg:pa_dcs-size=S}', 'DCS-OSZ-S' ), [ [ 'outlet', 'Y' ] ] ),
								$var( 'osz-m', 'M', '4', '50', '{qarg:pa_dcs-size=M}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Outlet yes on the parent (meta key), sizes mixed: no outlet at the top; each size that resolves to yes (its own value,
	// or the parent's when it has none) says Y inside its variation; the size set to no has none; N is never written.
	[
		'id'       => 'variable/outlet-parent-yes-mixed-sizes',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_outlet' => $field( 'meta', [ 'meta_key' => 'dcs_outlet' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Outlet Mixed',
				'DCS-OMX',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				[
					'omx-s' => $stocked( [ $t['size'] => 'S' ], 3, 'DCS-OMX-S' ) + [ 'meta' => [ 'dcs_outlet' => 'N' ] ],
					'omx-m' => $stocked( [ $t['size'] => 'M' ], 4, 'DCS-OMX-M' ),
					'omx-l' => $stocked( [ $t['size'] => 'L' ], 5, 'DCS-OMX-L' ) + [ 'meta' => [ 'dcs_outlet' => 'Y' ] ],
				],
				[ 'meta' => [ 'dcs_outlet' => 'Y' ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Outlet Mixed',
					'{link:p}',
					'50',
					'DCS-OMX',
					'12',
					[
						[ 'size', 'S,M,L' ],
						[
							'variations',
							[
								$var( 'omx-s', 'S', '3', '50', '{qarg:pa_dcs-size=S}', 'DCS-OMX-S' ),
								array_merge( $var( 'omx-m', 'M', '4', '50', '{qarg:pa_dcs-size=M}', 'DCS-OMX-M' ), [ [ 'outlet', 'Y' ] ] ),
								array_merge( $var( 'omx-l', 'L', '5', '50', '{qarg:pa_dcs-size=L}', 'DCS-OMX-L' ), [ [ 'outlet', 'Y' ] ] ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A colour attribute on the parent that no variation uses: no colour group is made; the sizes still nest. The
	// several terms are written joined with "/" in the order of their names (what the plugin does, not a Skroutz rule).
	[
		'id'       => 'variable/colour-attribute-not-for-variations',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Plain Colour',
				'DCS-PCOL',
				[
					$t['colour'] => $att( [ 'Red', 'Blue' ], false ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'pcol-s' => $stocked( [ $t['size'] => 'S' ], 3, 'DCS-PCOL-S' ),
					'pcol-m' => $stocked( [ $t['size'] => 'M' ], 4 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Plain Colour',
					'{link:p}',
					'50',
					'DCS-PCOL',
					'7',
					[
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								$var( 'pcol-s', 'S', '3', '50', '{qarg:pa_dcs-size=S}', 'DCS-PCOL-S' ),
								$var( 'pcol-m', 'M', '4', '50', '{qarg:pa_dcs-size=M}' ),
							],
						],
					],
					[ [ 'color', 'Blue/Red' ] ]
				),
			],
			'errors'   => [],
		],
		'pinned'   => 'F-UP-018-12: a colour attribute that is not used for variations and has several terms is written joined with "/" in the order of the term names ("Blue/Red")',
	],

	// "Any" colour on attributes with Greek slugs: the variation is dropped without an error, the other colour stays.
	[
		'id'       => 'variable/any-colour-greek-slugs',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $stocked ): array {
			$colour = $f->attribute( 'dcs-χρώμα', 'Χρώμα', [ 'Κόκκινο', 'Μπλε' ] );
			$size   = $f->attribute( 'dcs-μέγεθος', 'Μέγεθος', [ 'Μικρό', 'Μεσαίο' ] );

			return $make(
				$f,
				'DCS Greek Any',
				'DCS-GANY',
				[
					$colour => [
						'terms'     => [ 'Κόκκινο', 'Μπλε' ],
						'variation' => true,
					],
					$size   => [
						'terms'     => [ 'Μικρό', 'Μεσαίο' ],
						'variation' => true,
					],
				],
				[
					'gany-red-s'  => $stocked( [ $colour => 'Κόκκινο', $size => 'Μικρό' ], 3, 'DCS-GANY-RS' ),
					'gany-any-s'  => $stocked( [ $colour => '', $size => 'Μικρό' ], 9 ),
					'gany-blue-m' => $stocked( [ $colour => 'Μπλε', $size => 'Μεσαίο' ], 5 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:Κόκκινο}',
					'DCS Greek Any Κόκκινο',
					'{link:p}?{qarg:pa_dcs-χρώμα=Κόκκινο}',
					'50',
					'DCS-GANY-RS',
					'3',
					[
						[ 'color', 'Κόκκινο' ],
						[ 'size', 'Μικρό' ],
						[ 'variations', [ $var( 'gany-red-s', 'Μικρό', '3', '50', '{qarg:pa_dcs-χρώμα=Κόκκινο}&{qarg:pa_dcs-μέγεθος=Μικρό}', 'DCS-GANY-RS' ) ] ],
					]
				),
				$product(
					'{id:p}-{term:Μπλε}',
					'DCS Greek Any Μπλε',
					'{link:p}?{qarg:pa_dcs-χρώμα=Μπλε}',
					'50',
					'DCS-GANY',
					'5',
					[
						[ 'color', 'Μπλε' ],
						[ 'size', 'Μεσαίο' ],
						[ 'variations', [ $var( 'gany-blue-m', 'Μεσαίο', '5', '50', '{qarg:pa_dcs-χρώμα=Μπλε}&{qarg:pa_dcs-μέγεθος=Μεσαίο}' ) ] ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A variation with two size attributes (size and shoe size) keeps both, joined with "/".
	[
		'id'       => 'variable/two-size-attributes',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_size' => [ 'dcs-size', 'dcs-shoe' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t    = $tax( $f );
			$shoe = $f->attribute( 'dcs-shoe', 'Shoe', [ '42', '43' ] );

			return $make(
				$f,
				'DCS Two Sizes',
				'DCS-TWO',
				[
					$t['size'] => $att( [ 'S', 'M' ] ),
					$shoe      => $att( [ '42', '43' ] ),
				],
				[
					'two-s'  => $stocked( [ $t['size'] => 'S', $shoe => '42' ], 3, 'DCS-TWO-S' ),
					'two-m'  => $stocked( [ $t['size'] => 'M', $shoe => '43' ], 4 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}',
					'DCS Two Sizes',
					'{link:p}',
					'50',
					'DCS-TWO',
					'7',
					[
						[ 'size', 'S/42,M/43' ],
						[
							'variations',
							[
								$var( 'two-s', 'S/42', '3', '50', '{qarg:pa_dcs-size=S}&{qarg:pa_dcs-shoe=42}', 'DCS-TWO-S' ),
								$var( 'two-m', 'M/43', '4', '50', '{qarg:pa_dcs-size=M}&{qarg:pa_dcs-shoe=43}' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The product link carries a #fragment: the link of a colour group keeps it after the query, the size argument is gone.
	[
		'id'       => 'variable/group-link-fragment',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'post_type_link' => [ static fn( $link ) => $link . '#reviews', 10, 1 ],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make, $stocked ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Fragment',
				'DCS-FRAG',
				[
					$t['colour'] => $att( [ 'Red' ] ),
					$t['size']   => $att( [ 'S', 'M' ] ),
				],
				[
					'frag-s' => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'S' ], 3, 'DCS-FRAG-S' ),
					'frag-m' => $stocked( [ $t['colour'] => 'Red', $t['size'] => 'M' ], 4 ),
				]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:red}',
					'DCS Fragment Red',
					'{plink:p}?{qarg:pa_dcs-colour=Red}#reviews',
					'50',
					'DCS-FRAG',
					'7',
					[
						[ 'color', 'Red' ],
						[ 'size', 'S,M' ],
						[
							'variations',
							[
								[
									[ 'variationid', '{id:frag-s}' ],
									[ 'availability', 'Άμεσα διαθέσιμο' ],
									[ 'size', 'S' ],
									[ 'quantity', '3' ],
									[ 'price_with_vat', '50' ],
									[ 'link', '{plink:p}?{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=S}#reviews' ],
									[ 'mpn', 'DCS-FRAG-S' ],
								],
								[
									[ 'variationid', '{id:frag-m}' ],
									[ 'availability', 'Άμεσα διαθέσιμο' ],
									[ 'size', 'M' ],
									[ 'quantity', '4' ],
									[ 'price_with_vat', '50' ],
									[ 'link', '{plink:p}?{qarg:pa_dcs-colour=Red}&{qarg:pa_dcs-size=M}#reviews' ],
								],
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// R38: with the site's own sanitize_title callbacks (a Greeklish plugin turns the Greek slugs into Latin ones) the
	// sizes still nest, the colours still make groups, and the group link selects the term with the slug the plugin made.
	[
		'id'         => 'variable/greeklish-slugs',
		'profile'    => 'base',
		'settings'   => [
			// What the settings page stores on a site with this plugin: the attribute names the plugin made (the suite expects its transliteration).
			'dicha_skroutz_feed_color' => [ 'dcs-chroma' ],
			'dicha_skroutz_feed_size'  => [ 'dcs-megethos' ],
		],
		'hooks'      => [],
		'keep_hooks' => [ 'sanitize_title' ],
		'build'      => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $stocked ): array {
			$colour = $f->attribute( 'dcs-χρώμα', 'Χρώμα', [ 'Πορτοκαλί', 'Μωβ' ] );
			$size   = $f->attribute( 'dcs-μέγεθος', 'Μέγεθος', [ 'Μέτριο', 'Ογκώδες' ] );

			return $make(
				$f,
				'DCS Greeklish',
				'DCS-GRK',
				[
					$colour => [
						'terms'     => [ 'Πορτοκαλί', 'Μωβ' ],
						'variation' => true,
					],
					$size   => [
						'terms'     => [ 'Μέτριο', 'Ογκώδες' ],
						'variation' => true,
					],
				],
				[
					'grk-or-m' => $stocked( [ $colour => 'Πορτοκαλί', $size => 'Μέτριο' ], 2, 'DCS-GRK-OM' ),
					'grk-or-b' => $stocked( [ $colour => 'Πορτοκαλί', $size => 'Ογκώδες' ], 3 ),
					'grk-pu-m' => $stocked( [ $colour => 'Μωβ', $size => 'Μέτριο' ], 4 ),
				]
			);
		},
		'preview'    => [ 'p' ],
		'expect'     => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:p}-{term:Πορτοκαλί}',
					'DCS Greeklish Πορτοκαλί',
					'{link:p}?{qarg:pa_dcs-χρώμα=Πορτοκαλί}',
					'50',
					'DCS-GRK-OM',
					'5',
					[
						[ 'color', 'Πορτοκαλί' ],
						[ 'size', 'Μέτριο,Ογκώδες' ],
						[
							'variations',
							[
								$var( 'grk-or-m', 'Μέτριο', '2', '50', '{qarg:pa_dcs-χρώμα=Πορτοκαλί}&{qarg:pa_dcs-μέγεθος=Μέτριο}', 'DCS-GRK-OM' ),
								$var( 'grk-or-b', 'Ογκώδες', '3', '50', '{qarg:pa_dcs-χρώμα=Πορτοκαλί}&{qarg:pa_dcs-μέγεθος=Ογκώδες}' ),
							],
						],
					]
				),
				$product(
					'{id:p}-{term:Μωβ}',
					'DCS Greeklish Μωβ',
					'{link:p}?{qarg:pa_dcs-χρώμα=Μωβ}',
					'50',
					'DCS-GRK',
					'4',
					[
						[ 'color', 'Μωβ' ],
						[ 'size', 'Μέτριο' ],
						[ 'variations', [ $var( 'grk-pu-m', 'Μέτριο', '4', '50', '{qarg:pa_dcs-χρώμα=Μωβ}&{qarg:pa_dcs-μέγεθος=Μέτριο}' ) ] ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'     => '',
	],
];
