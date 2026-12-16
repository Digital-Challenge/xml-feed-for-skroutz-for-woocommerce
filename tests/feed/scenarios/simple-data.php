<?php
/**
 * Feed scenario suite (spec 018), group simple, part 2: the descriptive nodes of a simple product.
 *
 * Rules the expectations follow (spec 018 R19 and the plugin's settings): the category is the deepest tree of the
 * product's categories, "Parent > Child"; a product without image is the error 40 and one without category the error
 * 50; the manufacturer is the first non-empty of the configured attributes (WooCommerce Brands included), else "OEM";
 * the MPN is the SKU; the EAN is the field of the plugin when it is on and filled, else the product's GTIN; the size
 * is the first value of the size attribute ("One Size" when that setting is on and there is none); the colours are
 * joined with "/"; the weight is written in kg with " kg"; the shipping is the flat rate, 0 from the free-shipping
 * threshold; the description has no HTML; the name gets the title attributes it does not hold yet; text with
 * characters XML does not allow stays valid XML. Hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/simple-helpers.php';

$make  = $h['make'];
$nodes = $h['nodes'];

// The settings of a full-profile scenario that tests something else than the shipping, markup and "One Size".
$plain_full = [
	'dicha_skroutz_feed_global_markup'         => '',
	'dicha_skroutz_feed_shipping_cost'         => '',
	'dicha_skroutz_feed_free_shipping'         => '',
	'dicha_skroutz_feed_size_default_one_size' => '',
];

// The attribute of a simple product: a taxonomy attribute that is not used for variations.
$att = static function ( array $terms ): array {
	return [
		'terms'     => $terms,
		'variation' => false,
	];
};

return [

	// The deepest category tree wins; no image is the error 40; no category is the error 50.
	[
		'id'       => 'simple/category-image-errors',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$a = $f->category( 'DCS Cat A' );
			$b = $f->category( 'DCS Cat B', $a );
			$c = $f->category( 'DCS Cat C', $b );
			$d = $f->category( 'DCS Cat D' );

			return [
				'deep'        => $make( $f, 'DCS Cat Deep', [ 'categories' => [ $d, $c ] ] ),
				'no-image'    => $make( $f, 'DCS Cat No Image', [ 'image' => null ] ),
				'no-category' => $make( $f, 'DCS Cat None', [ 'categories' => [] ] ),
			];
		},
		'preview'  => [ 'deep', 'no-image', 'no-category' ],
		'expect'   => [
			'in_query' => [ 'deep', 'no-image', 'no-category' ],
			'products' => [ $nodes( 'deep', 'DCS Cat Deep', [ 'category' => 'DCS Cat A > DCS Cat B > DCS Cat C' ] ) ],
			'errors'   => [
				'{id:no-image}'    => [ 'image' => '40' ],
				'{id:no-category}' => [ 'category' => '50' ],
			],
		],
		'pinned'   => '',
	],

	// The manufacturer: the first non-empty of the attribute dcs-brand and WooCommerce Brands, else OEM.
	[
		'id'       => 'simple/manufacturer',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $att ): array {
			$brand = $f->attribute( 'dcs-brand', 'Brand', [ 'Acme' ] );
			$woo   = get_term_by( 'slug', 'dcs-woo-brand', 'product_brand' );
			$woo   = $woo instanceof WP_Term ? $woo->term_id : (int) wp_insert_term( 'DCS Woo Brand', 'product_brand', [ 'slug' => 'dcs-woo-brand' ] )['term_id'];

			$attribute = $make( $f, 'DCS Brand Attribute', [ 'attributes' => [ $brand => $att( [ 'Acme' ] ) ] ] );
			$only_woo  = $make( $f, 'DCS Brand Woo' );
			$both      = $make( $f, 'DCS Brand Both', [ 'attributes' => [ $brand => $att( [ 'Acme' ] ) ] ] );
			$none      = $make( $f, 'DCS Brand None' );

			wp_set_object_terms( $only_woo, [ $woo ], 'product_brand' );
			wp_set_object_terms( $both, [ $woo ], 'product_brand' );

			return [
				'attribute' => $attribute,
				'only-woo'  => $only_woo,
				'both'      => $both,
				'none'      => $none,
			];
		},
		'preview'  => [ 'attribute', 'only-woo', 'both', 'none' ],
		'expect'   => [
			'in_query' => [ 'attribute', 'only-woo', 'both', 'none' ],
			'products' => [
				$nodes( 'attribute', 'DCS Brand Attribute', [ 'manufacturer' => 'Acme' ] ),
				$nodes( 'only-woo', 'DCS Brand Woo', [ 'manufacturer' => 'DCS Woo Brand' ] ),
				$nodes( 'both', 'DCS Brand Both', [ 'manufacturer' => 'Acme' ] ),
				$nodes( 'none', 'DCS Brand None' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Terms with "&" are stored by WordPress as "&amp;" (term name sanitising): the feed writes the plain "&" once, not "&amp;amp;".
	[
		'id'       => 'simple/term-names-with-ampersand',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $att ): array {
			$brand  = $f->attribute( 'dcs-brand', 'Brand', [ 'Dolce & Gabbana' ] );
			$colour = $f->attribute( 'dcs-colour', 'Colour', [ 'Q&A' ] );

			return [
				'amp' => $make(
					$f,
					'DCS Amp Terms',
					[
						'attributes' => [
							$brand  => $att( [ 'Dolce & Gabbana' ] ),
							$colour => $att( [ 'Q&A' ] ),
						],
					]
				),
			];
		},
		'preview'  => [ 'amp' ],
		'expect'   => [
			'in_query' => [ 'amp' ],
			'products' => [ $nodes( 'amp', 'DCS Amp Terms', [ 'manufacturer' => 'Dolce & Gabbana', 'color' => 'Q&A' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// MPN is the SKU. With the EAN field off the EAN is the product's GTIN (the field's meta is ignored).
	[
		'id'       => 'simple/mpn-ean-field-off',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'both'     => $make(
					$f,
					'DCS Ean Both',
					[
						'sku'              => 'DCS-EAN-1',
						'global_unique_id' => '9780306406157',
						'meta'             => [ 'dicha_skroutz_feed_ean_barcode' => '4006381333931' ],
					]
				),
				'meta-only' => $make( $f, 'DCS Ean Meta Only', [ 'meta' => [ 'dicha_skroutz_feed_ean_barcode' => '4006381333931' ] ] ),
			];
		},
		'preview'  => [ 'both', 'meta-only' ],
		'expect'   => [
			'in_query' => [ 'both', 'meta-only' ],
			'products' => [
				$nodes(
					'both',
					'DCS Ean Both',
					[
						'mpn' => 'DCS-EAN-1',
						'ean' => '9780306406157',
					]
				),
				$nodes( 'meta-only', 'DCS Ean Meta Only' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// With the EAN field on, its meta wins over the GTIN; the GTIN is the fallback.
	[
		'id'       => 'simple/ean-field-on',
		'profile'  => 'full',
		'settings' => $plain_full,
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'meta' => $make(
					$f,
					'DCS Ean On Meta',
					[
						'global_unique_id' => '9780306406158',
						'meta'             => [ 'dicha_skroutz_feed_ean_barcode' => '4006381333931' ],
					]
				),
				'gtin' => $make( $f, 'DCS Ean On Gtin', [ 'global_unique_id' => '9781402894626' ] ),
			];
		},
		'preview'  => [ 'meta', 'gtin' ],
		'expect'   => [
			'in_query' => [ 'meta', 'gtin' ],
			'products' => [
				$nodes(
					'meta',
					'DCS Ean On Meta',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'ean'            => '4006381333931',
					]
				),
				$nodes(
					'gtin',
					'DCS Ean On Gtin',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'ean'            => '9781402894626',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Size: the first value of the size attribute (accepted by Theo 2026-12-14: several sizes on a simple product should not exist); colours joined with "/".
	[
		'id'       => 'simple/size-and-colour',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $att ): array {
			$size   = $f->attribute( 'dcs-size', 'Size', [ 'S', 'M', 'L' ] );
			$colour = $f->attribute( 'dcs-colour', 'Colour', [ 'Red', 'Blue', 'Green' ] );

			return [
				'one'    => $make( $f, 'DCS Size One', [ 'attributes' => [ $size => $att( [ 'M' ] ) ] ] ),
				'many'   => $make( $f, 'DCS Size Many', [ 'attributes' => [ $size => $att( [ 'S', 'M' ] ) ] ] ),
				'colour' => $make( $f, 'DCS Colour Two', [ 'attributes' => [ $colour => $att( [ 'Blue', 'Red' ] ) ] ] ),
				'plain'  => $make( $f, 'DCS Size None' ),
			];
		},
		'preview'  => [ 'one', 'many', 'colour', 'plain' ],
		'expect'   => [
			'in_query' => [ 'one', 'many', 'colour', 'plain' ],
			'products' => [
				$nodes( 'one', 'DCS Size One', [ 'size' => 'M' ] ),
				$nodes( 'many', 'DCS Size Many', [ 'size' => 'M' ] ),
				$nodes( 'colour', 'DCS Colour Two', [ 'color' => 'Blue/Red' ] ),
				$nodes( 'plain', 'DCS Size None' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// "One Size" for a product without a size when the setting is on (full); a size it has stays.
	[
		'id'       => 'simple/one-size',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_global_markup' => '',
			'dicha_skroutz_feed_shipping_cost' => '',
			'dicha_skroutz_feed_free_shipping' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $att ): array {
			$size = $f->attribute( 'dcs-size', 'Size', [ 'S', 'M', 'L' ] );

			return [
				'plain' => $make( $f, 'DCS One Size None' ),
				'sized' => $make( $f, 'DCS One Size L', [ 'attributes' => [ $size => $att( [ 'L' ] ) ] ] ),
			];
		},
		'preview'  => [ 'plain', 'sized' ],
		'expect'   => [
			'in_query' => [ 'plain', 'sized' ],
			'products' => [
				$nodes(
					'plain',
					'DCS One Size None',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'size'           => 'One Size',
					]
				),
				$nodes(
					'sized',
					'DCS One Size L',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'size'           => 'L',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Weight in grams (the default unit of the feed); a weight of 0 or none writes no node.
	[
		'id'       => 'simple/weight',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'half' => $make( $f, 'DCS Weight Half', [ 'weight' => '0.5' ] ),
				'two'  => $make( $f, 'DCS Weight Two', [ 'weight' => '2' ] ),
				'zero' => $make( $f, 'DCS Weight Zero', [ 'weight' => '0' ] ),
				'none' => $make( $f, 'DCS Weight None' ),
			];
		},
		'preview'  => [ 'half', 'two', 'zero', 'none' ],
		'expect'   => [
			'in_query' => [ 'half', 'two', 'zero', 'none' ],
			'products' => [
				$nodes( 'half', 'DCS Weight Half', [ 'weight' => '500' ] ),
				$nodes( 'two', 'DCS Weight Two', [ 'weight' => '2000' ] ),
				$nodes( 'zero', 'DCS Weight Zero' ),
				$nodes( 'none', 'DCS Weight None' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The unit of the weight is the filter dicha_skroutz_feed_weight_unit_for_export: "kg" writes the number with " kg".
	[
		'id'       => 'simple/weight-kg',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_weight_unit_for_export' => [
				static function () {
					return 'kg';
				},
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [ 'half' => $make( $f, 'DCS Weight Kg', [ 'weight' => '0.5' ] ) ];
		},
		'preview'  => [ 'half' ],
		'expect'   => [
			'in_query' => [ 'half' ],
			'products' => [ $nodes( 'half', 'DCS Weight Kg', [ 'weight' => '0.5 kg' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Shipping 3.50, free from 50: the product's price (before VAT) decides; at the threshold it is free (0).
	[
		'id'       => 'simple/shipping-free-threshold',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_global_markup'         => '',
			'dicha_skroutz_feed_size_default_one_size' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'low'   => $make( $f, 'DCS Ship Low' ),
				'below' => $make( $f, 'DCS Ship Below', [ 'regular_price' => '49.99' ] ),
				'at'    => $make( $f, 'DCS Ship At', [ 'regular_price' => '50' ] ),
				'above' => $make( $f, 'DCS Ship Above', [ 'regular_price' => '60' ] ),
			];
		},
		'preview'  => [ 'low', 'below', 'at', 'above' ],
		'expect'   => [
			'in_query' => [ 'low', 'below', 'at', 'above' ],
			'products' => [
				$nodes(
					'low',
					'DCS Ship Low',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'shipping_costs' => '3.5',
					]
				),
				$nodes(
					'below',
					'DCS Ship Below',
					[
						'price_with_vat' => '61.99',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'shipping_costs' => '3.5',
					]
				),
				$nodes(
					'at',
					'DCS Ship At',
					[
						'price_with_vat' => '62',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'shipping_costs' => '0',
					]
				),
				$nodes(
					'above',
					'DCS Ship Above',
					[
						'price_with_vat' => '74.4',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'shipping_costs' => '0',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The short description (base) and the long one (full) are written without HTML; empty writes no node.
	[
		'id'       => 'simple/description-short',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'both'       => $make(
					$f,
					'DCS Desc Both',
					[
						'short_description' => '<p>Short <b>text</b></p>',
						'description'       => 'Long text',
					]
				),
				'long-only'  => $make( $f, 'DCS Desc Long Only', [ 'description' => 'Long text' ] ),
			];
		},
		'preview'  => [ 'both', 'long-only' ],
		'expect'   => [
			'in_query' => [ 'both', 'long-only' ],
			'products' => [
				$nodes( 'both', 'DCS Desc Both', [ 'description' => 'Short text' ] ),
				$nodes( 'long-only', 'DCS Desc Long Only' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	[
		'id'       => 'simple/description-long',
		'profile'  => 'full',
		'settings' => $plain_full,
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'both' => $make(
					$f,
					'DCS Desc Long',
					[
						'short_description' => 'Short text',
						'description'       => '<p>Long <em>text</em> here</p>',
					]
				),
			];
		},
		'preview'  => [ 'both' ],
		'expect'   => [
			'in_query' => [ 'both' ],
			'products' => [
				$nodes(
					'both',
					'DCS Desc Long',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
						'description'    => 'Long text here',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Title attributes (full: material): the attribute's terms are added to the name unless the name holds them.
	[
		'id'       => 'simple/title-attributes',
		'profile'  => 'full',
		'settings' => $plain_full,
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make, $att ): array {
			$material = $f->attribute( 'dcs-material', 'Material', [ 'Cotton', 'Wool' ] );

			return [
				'added'     => $make( $f, 'DCS Tee', [ 'attributes' => [ $material => $att( [ 'Cotton' ] ) ] ] ),
				'duplicate' => $make( $f, 'DCS Cotton Tee', [ 'attributes' => [ $material => $att( [ 'Cotton', 'Wool' ] ) ] ] ),
			];
		},
		'preview'  => [ 'added', 'duplicate' ],
		'expect'   => [
			'in_query' => [ 'added', 'duplicate' ],
			'products' => [
				$nodes(
					'added',
					'DCS Tee Cotton',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
					]
				),
				$nodes(
					'duplicate',
					'DCS Cotton Tee Wool',
					[
						'price_with_vat' => '24.8',
						'availability'   => 'Διαθέσιμο από 1 έως 3 ημέρες',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Hostile text: Greek, "&", "]]>" and an emoji of the name stay as they are, a control character (at the end) goes; the XML is valid.
	[
		'id'       => 'simple/hostile-text',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			// The product screen of an administrator saves the text as typed; the CLI user has no such right.
			kses_remove_filters();

			try {
				$id = $make(
					$f,
					"DCS Ήλιος & Σελήνη ]]> 😀 end\x08",
					[
						'short_description' => "Greek Ήλιος, emoji 😀 in text\x08",
						'sku'               => 'DCS-HOSTILE-1',
					]
				);
			} finally {
				kses_init();
			}

			return [ 'hostile' => $id ];
		},
		'preview'  => [ 'hostile' ],
		'expect'   => [
			'in_query' => [ 'hostile' ],
			'products' => [
				$nodes(
					'hostile',
					'DCS Ήλιος & Σελήνη ]]> 😀 end',
					[
						'mpn'         => 'DCS-HOSTILE-1',
						'description' => 'Greek Ήλιος, emoji 😀 in text',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The rule: a description is written as the shop owner typed it, without its HTML. An apostrophe stays an apostrophe.
	[
		'id'       => 'simple/description-apostrophe',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			kses_remove_filters();

			try {
				$id = $make( $f, 'DCS Desc Apostrophe', [ 'short_description' => "It's a pan" ] );
			} finally {
				kses_init();
			}

			return [ 'text' => $id ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $nodes( 'text', 'DCS Desc Apostrophe', [ 'description' => "It's a pan" ] ) ],
			'errors'   => [],
		],
	],

	// The rule as above. "&" and ">" reach the feed as typed (XML escapes them once).
	[
		'id'       => 'simple/description-ampersand',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			kses_remove_filters();

			try {
				$id = $make( $f, 'DCS Desc Ampersand', [ 'short_description' => 'Fish & chips ]]> end' ] );
			} finally {
				kses_init();
			}

			return [ 'text' => $id ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $nodes( 'text', 'DCS Desc Ampersand', [ 'description' => 'Fish & chips ]]> end' ] ) ],
			'errors'   => [],
		],
	],
];
