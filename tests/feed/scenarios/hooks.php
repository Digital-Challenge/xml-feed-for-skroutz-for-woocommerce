<?php
/**
 * Feed scenario suite (spec 018), group hooks: the contract of the filters developers use (spec 018 R21).
 *
 * Each scenario adds its own callback, which also checks the arguments it receives (their types and the feed type
 * "skroutz") and throws when one is wrong, so a changed signature fails the scenario. Rules the expectations follow:
 * an excluded product is in the query but has no node and no error; an excluded variation of a size group is dropped
 * with 10-4 keyed by the variation, of a non-size group the group has 10-4 (`exclude_xml`); categories without
 * variations support write no nested sizes; the size attributes of a product decide which attribute is nested; the
 * additional images of a variation replace the parent's gallery for its group, an empty array too, null keeps
 * the parent's. Hand-written from these rules, not from a run.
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

$sh     = require __DIR__ . '/simple-helpers.php';
$smake  = $sh['make'];
$snodes = $sh['nodes'];

// Stops the scenario with a message when an argument of a callback is not what the contract says.
$expect = static function ( bool $ok, string $hook, string $what ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $hook . ': ' . $what );
	}
};

// The category "DCS Var" of the builders, by its slug.
$var_category = static function (): int {
	$term = get_term_by( 'slug', 'dcs-dcs-var', 'product_cat' );

	return $term instanceof WP_Term ? $term->term_id : 0;
};

return [

	// The exclude filter gets (false, the product, 'skroutz'): the product it excludes is in the query, has no node, no error.
	[
		'id'       => 'hooks/exclude-product',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_exclude_product_from_xml' => [
				static function ( $exclude, $product, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_exclude_product_from_xml';

					$expect( false === $exclude, $hook, 'the first argument is not false' );
					$expect( $product instanceof WC_Product, $hook, 'the second argument is not a product' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return 'DCS-HX-EXCL' === $product->get_sku() ? true : $exclude;
				},
				10,
				3,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array {
			$category = $f->category( 'DCS Var' );

			return [
				'kept'     => $f->simple(
					[
						'name'          => 'DCS Hx Kept',
						'regular_price' => '20',
						'image'         => 'var',
						'categories'    => [ $category ],
					]
				),
				'excluded' => $f->simple(
					[
						'name'          => 'DCS Hx Excluded',
						'sku'           => 'DCS-HX-EXCL',
						'regular_price' => '20',
						'image'         => 'var',
						'categories'    => [ $category ],
					]
				),
			];
		},
		'preview'  => [ 'kept', 'excluded' ],
		'expect'   => [
			'in_query' => [ 'kept', 'excluded' ],
			'products' => [
				[
					[ 'id', '{id:kept}' ],
					[ 'name', 'DCS Hx Kept' ],
					[ 'link', '{link:kept}' ],
					[ 'image', '{uploads}/dcs/var.jpg' ],
					[ 'category', 'DCS Var' ],
					[ 'price_with_vat', '20' ],
					[ 'vat', '24' ],
					[ 'availability', 'Άμεσα διαθέσιμο' ],
					[ 'manufacturer', 'OEM' ],
					[ 'quantity', '10' ],
				],
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A size group: the variation the filter excludes is dropped with 10-4 keyed by the variation, the others stay nested.
	[
		'id'       => 'hooks/exclude-variation-size-group',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_exclude_variation_from_xml' => [
				static function ( $exclude, $variation, $parent, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_exclude_variation_from_xml';

					$expect( false === $exclude, $hook, 'the first argument is not false' );
					$expect( $variation instanceof WC_Product_Variation, $hook, 'the second argument is not a variation' );
					$expect( $parent instanceof WC_Product_Variable && $variation->get_parent_id() === $parent->get_id(), $hook, 'the third argument is not the parent' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return 'DCS-HXS-M' === $variation->get_sku() ? true : $exclude;
				},
				10,
				4,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Hx Size',
				'DCS-HXS',
				[ $t['size'] => $att( [ 'S', 'M', 'L' ] ) ],
				[
					'hx-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-HXS-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'hx-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'sku'            => 'DCS-HXS-M',
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 4,
					],
					'hx-l' => [
						'attributes'     => [ $t['size'] => 'L' ],
						'sku'            => 'DCS-HXS-L',
						'regular_price'  => '34',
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
					'{id:p}',
					'DCS Hx Size',
					'{link:p}',
					'30',
					'DCS-HXS',
					'8',
					[
						[ 'size', 'S,L' ],
						[
							'variations',
							[
								$var( 'hx-s', 'S', '3', '30', '{qarg:pa_dcs-size=S}', 'DCS-HXS-S' ),
								$var( 'hx-l', 'L', '5', '34', '{qarg:pa_dcs-size=L}', 'DCS-HXS-L' ),
							],
						],
					]
				),
			],
			'errors'   => [ '{id:hx-m}' => [ 'exclude_xml' => '10-4' ] ],
		],
		'pinned'   => '',
	],

	// A non-size group: the excluded variation is the whole colour product, so the 10-4 is on the product (its group id).
	[
		'id'       => 'hooks/exclude-variation-non-size-group',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_exclude_variation_from_xml' => [
				static function ( $exclude, $variation, $parent, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_exclude_variation_from_xml';

					$expect( false === $exclude, $hook, 'the first argument is not false' );
					$expect( $variation instanceof WC_Product_Variation, $hook, 'the second argument is not a variation' );
					$expect( $parent instanceof WC_Product_Variable && $variation->get_parent_id() === $parent->get_id(), $hook, 'the third argument is not the parent' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return 'DCS-HXC-B' === $variation->get_sku() ? true : $exclude;
				},
				10,
				4,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Hx Colour',
				'DCS-HXC',
				[ $t['colour'] => $att( [ 'Red', 'Blue' ] ) ],
				[
					'hx-red'  => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-HXC-R',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 5,
					],
					'hx-blue' => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'sku'            => 'DCS-HXC-B',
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
				$product( '{id:hx-red}', 'DCS Hx Colour Red', '{link:p}?{qarg:pa_dcs-colour=Red}', '20', 'DCS-HXC-R', '5', [ [ 'color', 'Red' ] ] ),
			],
			'errors'   => [ '{id:p}-{term:blue}' => [ 'exclude_xml' => '10-4' ] ],
		],
		'pinned'   => '',
	],

	// A category without variations support: the sizes are no longer nested, each variation is its own product.
	[
		'id'       => 'hooks/cats-with-no-variations-support',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_cats_with_no_variations_support' => [
				static function ( $categories, $feed_type ) use ( $expect, $var_category ) {
					$hook = 'dicha_skroutz_feed_cats_with_no_variations_support';

					$expect( [] === $categories, $hook, 'the first argument is not an empty array' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return [ $var_category() ];
				},
				10,
				2,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Hx NoVars',
				'DCS-HXN',
				[ $t['size'] => $att( [ 'S', 'M' ] ) ],
				[
					'hx-s' => [
						'attributes'     => [ $t['size'] => 'S' ],
						'sku'            => 'DCS-HXN-S',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'hx-m' => [
						'attributes'     => [ $t['size'] => 'M' ],
						'sku'            => 'DCS-HXN-M',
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
				$product( '{id:hx-s}', 'DCS Hx NoVars S', '{link:p}?{qarg:pa_dcs-size=S}', '30', 'DCS-HXN-S', '3', [], [ [ 'size', 'S' ] ] ),
				$product( '{id:hx-m}', 'DCS Hx NoVars M', '{link:p}?{qarg:pa_dcs-size=M}', '32', 'DCS-HXN-M', '4', [], [ [ 'size', 'M' ] ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The size attributes of a product: with only material, the nested variations are the materials and the sizes group the products.
	[
		'id'       => 'hooks/size-vars-atts-for-product',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_size' => [ 'dcs-size', 'dcs-material' ],
		],
		'hooks'    => [
			'dicha_skroutz_feed_size_vars_atts_for_product' => [
				static function ( $attributes, $product, $options, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_size_vars_atts_for_product';

					$expect( [ 'pa_dcs-size', 'pa_dcs-material' ] === $attributes, $hook, 'the first argument is not the size attributes of the settings' );
					$expect( $product instanceof WC_Product_Variable, $hook, 'the second argument is not the variable product' );
					$expect( $options === $attributes, $hook, 'the third argument is not the size attributes of the settings' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return [ 'pa_dcs-material' ];
				},
				10,
				4,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Hx Mat',
				'DCS-HXM',
				[
					$t['size']     => $att( [ 'S', 'M' ] ),
					$t['material'] => $att( [ 'Cotton', 'Wool' ] ),
				],
				[
					'hx-s-cotton' => [
						'attributes'     => [
							$t['size']     => 'S',
							$t['material'] => 'Cotton',
						],
						'sku'            => 'DCS-HXM-SC',
						'regular_price'  => '30',
						'manage_stock'   => true,
						'stock_quantity' => 1,
					],
					'hx-s-wool'   => [
						'attributes'     => [
							$t['size']     => 'S',
							$t['material'] => 'Wool',
						],
						'sku'            => 'DCS-HXM-SW',
						'regular_price'  => '32',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'hx-m-cotton' => [
						'attributes'     => [
							$t['size']     => 'M',
							$t['material'] => 'Cotton',
						],
						'sku'            => 'DCS-HXM-MC',
						'regular_price'  => '34',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
					'hx-m-wool'   => [
						'attributes'     => [
							$t['size']     => 'M',
							$t['material'] => 'Wool',
						],
						'sku'            => 'DCS-HXM-MW',
						'regular_price'  => '36',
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
					'{id:p}-{term:s}',
					'DCS Hx Mat S',
					'{link:p}',
					'30',
					'DCS-HXM-SC',
					'3',
					[
						[ 'size', 'S/Cotton,S/Wool' ],
						[
							'variations',
							[
								$var( 'hx-s-cotton', 'S/Cotton', '1', '30', '{qarg:pa_dcs-size=S}&{qarg:pa_dcs-material=Cotton}', 'DCS-HXM-SC' ),
								$var( 'hx-s-wool', 'S/Wool', '2', '32', '{qarg:pa_dcs-size=S}&{qarg:pa_dcs-material=Wool}', 'DCS-HXM-SW' ),
							],
						],
					]
				),
				$product(
					'{id:p}-{term:m}',
					'DCS Hx Mat M',
					'{link:p}',
					'34',
					'DCS-HXM-MC',
					'7',
					[
						[ 'size', 'M/Cotton,M/Wool' ],
						[
							'variations',
							[
								$var( 'hx-m-cotton', 'M/Cotton', '3', '34', '{qarg:pa_dcs-size=M}&{qarg:pa_dcs-material=Cotton}', 'DCS-HXM-MC' ),
								$var( 'hx-m-wool', 'M/Wool', '4', '36', '{qarg:pa_dcs-size=M}&{qarg:pa_dcs-material=Wool}', 'DCS-HXM-MW' ),
							],
						],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Additional images of a variation: an array replaces the parent's gallery for the group, an empty array leaves the
	// group without, null keeps the parent's gallery.
	[
		'id'       => 'hooks/custom-variation-additional-images',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_custom_variation_additional_images' => [
				static function ( $images, $variation, $parent, $has_size_variations, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_custom_variation_additional_images';

					$expect( null === $images, $hook, 'the first argument is not null' );
					$expect( $variation instanceof WC_Product_Variation, $hook, 'the second argument is not a variation' );
					$expect( $parent instanceof WC_Product_Variable && $variation->get_parent_id() === $parent->get_id(), $hook, 'the third argument is not the parent' );
					$expect( false === $has_size_variations, $hook, 'the fourth argument is not false for a group without sizes' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					if ( 'DCS-HXI-R' === $variation->get_sku() ) {
						return [ wp_upload_dir()['baseurl'] . '/dcs/extra.jpg' ];
					}

					return 'DCS-HXI-B' === $variation->get_sku() ? [] : null;
				},
				10,
				5,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $tax, $att, $make ): array {
			$t = $tax( $f );

			return $make(
				$f,
				'DCS Hx Images',
				'DCS-HXI',
				[ $t['colour'] => $att( [ 'Red', 'Blue', 'Green' ] ) ],
				[
					'hx-red'   => [
						'attributes'     => [ $t['colour'] => 'Red' ],
						'sku'            => 'DCS-HXI-R',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 1,
					],
					'hx-blue'  => [
						'attributes'     => [ $t['colour'] => 'Blue' ],
						'sku'            => 'DCS-HXI-B',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 2,
					],
					'hx-green' => [
						'attributes'     => [ $t['colour'] => 'Green' ],
						'sku'            => 'DCS-HXI-G',
						'regular_price'  => '20',
						'manage_stock'   => true,
						'stock_quantity' => 3,
					],
				],
				[ 'gallery' => [ 'gallery-1' ] ]
			);
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [
				$product(
					'{id:hx-red}',
					'DCS Hx Images Red',
					'{link:p}?{qarg:pa_dcs-colour=Red}',
					'20',
					'DCS-HXI-R',
					'1',
					[
						[ 'additional_imageurl', '{uploads}/dcs/extra.jpg' ],
						[ 'color', 'Red' ],
					]
				),
				$product( '{id:hx-blue}', 'DCS Hx Images Blue', '{link:p}?{qarg:pa_dcs-colour=Blue}', '20', 'DCS-HXI-B', '2', [ [ 'color', 'Blue' ] ] ),
				$product(
					'{id:hx-green}',
					'DCS Hx Images Green',
					'{link:p}?{qarg:pa_dcs-colour=Green}',
					'20',
					'DCS-HXI-G',
					'3',
					[
						[ 'additional_imageurl', '{uploads}/dcs/gallery-1.jpg' ],
						[ 'color', 'Green' ],
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Description and name taken out of the CDATA list are written as escaped text: "&", "<" and "]]>" in them keep the feed well formed.
	[
		'id'       => 'hooks/fields-out-of-cdata',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_fields_in_cdata' => [
				static function ( $fields, $feed_type ) use ( $expect ) {
					$hook = 'dicha_skroutz_feed_fields_in_cdata';

					$expect( is_array( $fields ) && in_array( 'description', $fields, true ), $hook, 'the first argument is not the list of fields' );
					$expect( 'skroutz' === $feed_type, $hook, 'the feed type is not skroutz' );

					return array_values( array_diff( $fields, [ 'name', 'description' ] ) );
				},
				10,
				2,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $smake ): array {
			kses_remove_filters();

			try {
				$id = $smake( $f, 'DCS Esc Fish & Chips', [ 'short_description' => 'A < B & C ]]> end' ] );
			} finally {
				kses_init();
			}

			return [ 'text' => $id ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $snodes( 'text', 'DCS Esc Fish & Chips', [ 'description' => 'A < B & C ]]> end' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A description typed with "&amp;lt;" is decoded once by the data helper: out of the CDATA list the writer must not decode it again (it stays the text "&lt;").
	[
		'id'       => 'hooks/fields-out-of-cdata-entities',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_fields_in_cdata' => [
				static fn( $fields ) => array_values( array_diff( (array) $fields, [ 'description' ] ) ),
				10,
				1,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $smake ): array {
			kses_remove_filters();

			try {
				$id = $smake( $f, 'DCS Esc Entity', [ 'short_description' => 'Use &amp;lt; for less than' ] );
			} finally {
				kses_init();
			}

			return [ 'text' => $id ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $snodes( 'text', 'DCS Esc Entity', [ 'description' => 'Use &lt; for less than' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
