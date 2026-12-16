<?php
/**
 * Feed scenario suite (spec 018), group simple, part 3: the optional fields and the specifications.
 *
 * Rules the expectations follow (the settings page of the plugin and spec 018 R19): each optional field reads one
 * source (an attribute, a meta key, a fixed text, a tag or the plugin's own product field) and writes its node only
 * when it finds a value; outlet is "Y" for a product that has the tag; the expiration date is written as YYYY-MM-DD;
 * the specifications list the chosen attributes of the product as <spec name="Label">. The nodes come after the
 * quantity in the order season, size_fit, author, country_of_origin, outlet, expiration_date, specifications.
 * Hand-written from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/simple-helpers.php';

$make  = $h['make'];
$nodes = $h['nodes'];

// The stored format of one optional field's setting.
$field = static function ( string $source, array $values = [] ): array {
	return array_merge(
		[
			'source'    => $source,
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
		],
		$values
	);
};

return [

	// Season from an attribute: its terms of the product.
	[
		'id'       => 'simple/field-season',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_season' => $field( 'attribute', [ 'attribute' => 'dcs-season' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$season = $f->attribute( 'dcs-season', 'Season', [ 'Summer', 'Winter' ] );

			return [
				'with'    => $make(
					$f,
					'DCS Season With',
					[
						'attributes' => [
							$season => [
								'terms'     => [ 'Summer' ],
								'variation' => false,
							],
						],
					]
				),
				'without' => $make( $f, 'DCS Season Without' ),
			];
		},
		'preview'  => [ 'with', 'without' ],
		'expect'   => [
			'in_query' => [ 'with', 'without' ],
			'products' => [
				$nodes( 'with', 'DCS Season With', [ 'season' => 'Summer' ] ),
				$nodes( 'without', 'DCS Season Without' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Size fit and author from a meta key.
	[
		'id'       => 'simple/field-size-fit-author',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_size_fit' => $field( 'meta', [ 'meta_key' => 'dcs_size_fit' ] ),
			'dicha_skroutz_feed_author'   => $field( 'meta', [ 'meta_key' => 'dcs_author' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'with'    => $make(
					$f,
					'DCS Meta Fields With',
					[
						'meta' => [
							'dcs_size_fit' => 'Regular fit',
							'dcs_author'   => 'Γιώργος Παπαδόπουλος',
						],
					]
				),
				'without' => $make( $f, 'DCS Meta Fields Without' ),
			];
		},
		'preview'  => [ 'with', 'without' ],
		'expect'   => [
			'in_query' => [ 'with', 'without' ],
			'products' => [
				$nodes(
					'with',
					'DCS Meta Fields With',
					[
						'size_fit' => 'Regular fit',
						'author'   => 'Γιώργος Παπαδόπουλος',
					]
				),
				$nodes( 'without', 'DCS Meta Fields Without' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Country of origin from a fixed text: every product gets it.
	[
		'id'       => 'simple/field-country-of-origin',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_country_of_origin' => $field( 'text', [ 'text' => 'Greece' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [ 'p' => $make( $f, 'DCS Origin' ) ];
		},
		'preview'  => [ 'p' ],
		'expect'   => [
			'in_query' => [ 'p' ],
			'products' => [ $nodes( 'p', 'DCS Origin', [ 'country_of_origin' => 'Greece' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Outlet from a tag: "Y" for a product with the tag, no node for one without.
	[
		'id'       => 'simple/field-outlet',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_outlet' => $field( 'tag', [ 'tag' => '{id:tag}' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$tag = $f->tag( 'DCS Outlet' );

			return [
				'tag'     => $tag,
				'tagged'  => $make( $f, 'DCS Outlet Tagged', [ 'tags' => [ $tag ] ] ),
				'regular' => $make( $f, 'DCS Outlet Regular' ),
			];
		},
		'preview'  => [ 'tagged', 'regular' ],
		'expect'   => [
			'in_query' => [ 'tagged', 'regular' ],
			'products' => [
				$nodes( 'tagged', 'DCS Outlet Tagged', [ 'outlet' => 'Y' ] ),
				$nodes( 'regular', 'DCS Outlet Regular' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Expiration date from a meta key: a day-first date becomes YYYY-MM-DD, an ISO date stays.
	[
		'id'       => 'simple/field-expiration-date',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_expiration_date' => $field( 'meta', [ 'meta_key' => 'dcs_expiry' ] ),
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'greek' => $make( $f, 'DCS Expiry Greek', [ 'meta' => [ 'dcs_expiry' => '31/12/2027' ] ] ),
				'iso'   => $make( $f, 'DCS Expiry Iso', [ 'meta' => [ 'dcs_expiry' => '2028-01-15' ] ] ),
			];
		},
		'preview'  => [ 'greek', 'iso' ],
		'expect'   => [
			'in_query' => [ 'greek', 'iso' ],
			'products' => [
				$nodes( 'greek', 'DCS Expiry Greek', [ 'expiration_date' => '2027-12-31' ] ),
				$nodes( 'iso', 'DCS Expiry Iso', [ 'expiration_date' => '2028-01-15' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Specifications: the chosen attribute's terms of the product under the attribute's label.
	[
		'id'       => 'simple/specifications',
		'profile'  => 'base',
		'settings' => [
			'dicha_skroutz_feed_specifications' => [ 'dcs-material' ],
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$material = $f->attribute( 'dcs-material', 'Material', [ 'Cotton', 'Wool' ] );

			return [
				'with'    => $make(
					$f,
					'DCS Spec With',
					[
						'attributes' => [
							$material => [
								'terms'     => [ 'Cotton', 'Wool' ],
								'variation' => false,
							],
						],
					]
				),
				'without' => $make( $f, 'DCS Spec Without' ),
			];
		},
		'preview'  => [ 'with', 'without' ],
		'expect'   => [
			'in_query' => [ 'with', 'without' ],
			'products' => [
				$nodes( 'with', 'DCS Spec With', [ 'specifications' => [ 'Material' => 'Cotton, Wool' ] ] ),
				$nodes( 'without', 'DCS Spec Without' ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
