<?php
/**
 * Feed scenario suite (spec 018), group query: which products the feed takes.
 *
 * Rules the expectations follow (spec 018 R18 and the plugin's query): only published, catalog-visible simple and
 * variable products that are not virtual, not downloadable, have no password and are in stock (on backorder only when
 * backorders are included) are taken; the category and tag settings include or exclude by term, children included.
 * A product the query drops is missing from `in_query`; one the exclude filter drops is in `in_query` without a node and
 * without an error; the availability "hide" (60) and an invalid availability (20) are errors. Every scenario keeps one
 * product that is written (a control) so the feed has a node; where the control is not wanted there is no second one,
 * so the order of the nodes never matters. Hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A simple product at price 20 with the image "q" in the category given (default "DCS Q"), 10 in stock by default.
$make = static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f, string $name, array $props = [] ): int {
	return $f->simple(
		$props + [
			'name'          => $name,
			'regular_price' => '20',
			'image'         => 'q',
			'categories'    => [ $f->category( 'DCS Q' ) ],
		]
	);
};

// The <product> node list of such a product.
$node = static function ( string $key, string $name, string $category = 'DCS Q', string $quantity = '10' ): array {
	return [
		[ 'id', '{id:' . $key . '}' ],
		[ 'name', $name ],
		[ 'link', '{link:' . $key . '}' ],
		[ 'image', '{uploads}/dcs/q.jpg' ],
		[ 'category', $category ],
		[ 'price_with_vat', '20' ],
		[ 'vat', '24' ],
		[ 'availability', 'Άμεσα διαθέσιμο' ],
		[ 'manufacturer', 'OEM' ],
		[ 'quantity', $quantity ],
	];
};

return [

	// Only a published product is taken.
	[
		'id'       => 'query/status',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'     => $make( $f, 'DCS Q Published' ),
				'draft'   => $make( $f, 'DCS Q Draft', [ 'status' => 'draft' ] ),
				'private' => $make( $f, 'DCS Q Private', [ 'status' => 'private' ] ),
				'pending' => $make( $f, 'DCS Q Pending', [ 'status' => 'pending' ] ),
			];
		},
		'preview'  => [ 'ctl', 'draft', 'private', 'pending' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q Published' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A product hidden from the catalog, or visible only in the search, is not taken.
	[
		'id'       => 'query/visibility',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'    => $make( $f, 'DCS Q Visible' ),
				'hidden' => $make( $f, 'DCS Q Hidden', [ 'catalog_visibility' => 'hidden' ] ),
				'search' => $make( $f, 'DCS Q Search only', [ 'catalog_visibility' => 'search' ] ),
			];
		},
		'preview'  => [ 'ctl', 'hidden', 'search' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q Visible' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Virtual, downloadable and password-protected products are not taken.
	[
		'id'       => 'query/virtual-downloadable-password',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'          => $make( $f, 'DCS Q Physical' ),
				'virtual'      => $make( $f, 'DCS Q Virtual', [ 'virtual' => true ] ),
				'downloadable' => $make( $f, 'DCS Q Downloadable', [ 'downloadable' => true ] ),
				'password'     => $make( $f, 'DCS Q Password', [ 'post_password' => 'secret' ] ),
			];
		},
		'preview'  => [ 'ctl', 'virtual', 'downloadable', 'password' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q Physical' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Only simple and variable products are taken: not a grouped one, not an external one.
	[
		'id'       => 'query/product-type',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$ctl = $make( $f, 'DCS Q Simple' );

			return [
				'ctl'      => $ctl,
				'grouped'  => $f->other(
					'grouped',
					[
						'name'       => 'DCS Q Grouped',
						'children'   => [ $ctl ],
						'image'      => 'q',
						'categories' => [ $f->category( 'DCS Q' ) ],
					]
				),
				'external' => $f->other(
					'external',
					[
						'name'          => 'DCS Q External',
						'product_url'   => 'https://example.test/item',
						'regular_price' => '20',
						'image'         => 'q',
						'categories'    => [ $f->category( 'DCS Q' ) ],
					]
				),
			];
		},
		'preview'  => [ 'ctl', 'grouped', 'external' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q Simple' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A product that is out of stock is not taken.
	[
		'id'       => 'query/out-of-stock',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl' => $make( $f, 'DCS Q In stock' ),
				'out' => $make( $f, 'DCS Q Out of stock', [ 'stock_status' => 'outofstock' ] ),
			];
		},
		'preview'  => [ 'ctl', 'out' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q In stock' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A product on backorder is not taken while backorders are not included.
	[
		'id'       => 'query/backorder-excluded',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'       => $make( $f, 'DCS Q Stocked' ),
				'backorder' => $make( $f, 'DCS Q Backorder', [ 'stock_status' => 'onbackorder' ] ),
			];
		},
		'preview'  => [ 'ctl', 'backorder' ],
		'expect'   => [
			'in_query' => [ 'ctl' ],
			'products' => [ $node( 'ctl', 'DCS Q Stocked' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// With backorders included the product on backorder is taken, with the quantity 5.
	[
		'id'       => 'query/backorder-included',
		'profile'  => 'base',
		'settings' => [ 'dicha_skroutz_feed_include_backorders' => 'yes' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'backorder' => $make( $f, 'DCS Q Backordered', [ 'stock_status' => 'onbackorder' ] ),
			];
		},
		'preview'  => [ 'backorder' ],
		'expect'   => [
			'in_query' => [ 'backorder' ],
			'products' => [ $node( 'backorder', 'DCS Q Backordered', 'DCS Q', '5' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Include mode of the categories: a product in a child of the chosen category is taken, one elsewhere is not.
	[
		'id'       => 'query/category-include',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_incl_excl_mode_categories' => '1',
			'dicha_skroutz_feed_filter_categories'    => [ '{id:cat-parent}' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$parent = $f->category( 'DCS Qp' );

			return [
				'cat-parent' => $parent,
				'inside'     => $make( $f, 'DCS Q In child', [ 'categories' => [ $f->category( 'DCS Qc', $parent ) ] ] ),
				'outside'    => $make( $f, 'DCS Q Elsewhere', [ 'categories' => [ $f->category( 'DCS Qo' ) ] ] ),
			];
		},
		'preview'  => [ 'inside', 'outside' ],
		'expect'   => [
			'in_query' => [ 'inside' ],
			'products' => [ $node( 'inside', 'DCS Q In child', 'DCS Qp > DCS Qc' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Exclude mode of the categories: a product in a child of the chosen category is dropped, one elsewhere is taken.
	[
		'id'       => 'query/category-exclude',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_incl_excl_mode_categories' => '0',
			'dicha_skroutz_feed_filter_categories'    => [ '{id:cat-parent}' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$parent = $f->category( 'DCS Qp' );

			return [
				'cat-parent' => $parent,
				'inside'     => $make( $f, 'DCS Q Excluded child', [ 'categories' => [ $f->category( 'DCS Qc', $parent ) ] ] ),
				'outside'    => $make( $f, 'DCS Q Kept', [ 'categories' => [ $f->category( 'DCS Qo' ) ] ] ),
			];
		},
		'preview'  => [ 'inside', 'outside' ],
		'expect'   => [
			'in_query' => [ 'outside' ],
			'products' => [ $node( 'outside', 'DCS Q Kept', 'DCS Qo' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Include mode of the tags: only the product with the tag is taken.
	[
		'id'       => 'query/tag-include',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_incl_excl_mode_tags' => '1',
			'dicha_skroutz_feed_filter_tags'    => [ '{id:tag}' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$tag = $f->tag( 'DCS Qt' );

			return [
				'tag'      => $tag,
				'tagged'   => $make( $f, 'DCS Q Tagged', [ 'tags' => [ $tag ] ] ),
				'untagged' => $make( $f, 'DCS Q Untagged' ),
			];
		},
		'preview'  => [ 'tagged', 'untagged' ],
		'expect'   => [
			'in_query' => [ 'tagged' ],
			'products' => [ $node( 'tagged', 'DCS Q Tagged' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Exclude mode of the tags: the product with the tag is dropped.
	[
		'id'       => 'query/tag-exclude',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_incl_excl_mode_tags' => '0',
			'dicha_skroutz_feed_filter_tags'    => [ '{id:tag}' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$tag = $f->tag( 'DCS Qt' );

			return [
				'tag'      => $tag,
				'tagged'   => $make( $f, 'DCS Q Tag excluded', [ 'tags' => [ $tag ] ] ),
				'untagged' => $make( $f, 'DCS Q No tag' ),
			];
		},
		'preview'  => [ 'tagged', 'untagged' ],
		'expect'   => [
			'in_query' => [ 'untagged' ],
			'products' => [ $node( 'untagged', 'DCS Q No tag' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// The exclude filter drops a product after the query: it is in `in_query`, has no node and no error.
	[
		'id'       => 'query/exclude-filter',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [
			'dicha_skroutz_feed_exclude_product_from_xml' => [
				static function ( $exclude, $product ) {
					return 'DCS-Q-EXCL' === $product->get_sku() ? true : $exclude;
				},
				10,
				2,
			],
		],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'      => $make( $f, 'DCS Q Kept by filter' ),
				'excluded' => $make( $f, 'DCS Q Dropped by filter', [ 'sku' => 'DCS-Q-EXCL' ] ),
			];
		},
		'preview'  => [ 'ctl', 'excluded' ],
		'expect'   => [
			'in_query' => [ 'ctl', 'excluded' ],
			'products' => [ $node( 'ctl', 'DCS Q Kept by filter' ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Availability "hide" (60) and an invalid availability (20) are errors of the product; it has no node.
	[
		'id'       => 'query/availability-errors',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'     => $make( $f, 'DCS Q Available' ),
				'hidden'  => $make( $f, 'DCS Q Hidden by availability', [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '5' ] ] ),
				'invalid' => $make( $f, 'DCS Q Invalid availability', [ 'meta' => [ 'dicha_skroutz_feed_custom_availability' => '9' ] ] ),
			];
		},
		'preview'  => [ 'ctl', 'hidden', 'invalid' ],
		'expect'   => [
			'in_query' => [ 'ctl', 'hidden', 'invalid' ],
			'products' => [ $node( 'ctl', 'DCS Q Available' ) ],
			'errors'   => [
				'{id:hidden}'  => [ 'availability' => '60' ],
				'{id:invalid}' => [ 'availability' => '20' ],
			],
		],
		'pinned'   => '',
	],
];
