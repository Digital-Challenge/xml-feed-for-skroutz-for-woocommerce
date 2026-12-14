<?php
/**
 * Feed scenario suite (spec 018, Task 7), group simple, part 4: the scenarios added after the independent review.
 *
 * Rules the expectations follow: a value written as CDATA reaches Skroutz decoded once (R35); shortcode tags
 * are removed from a description and the text they wrap stays (R36); a tax class with a rate for a postcode
 * and one for the whole country gives a Greek address without postcode the rate of the whole country.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/simple-helpers.php';

$make  = $h['make'];
$nodes = $h['nodes'];

// A description written the way the shop owner's editor stores it: the product screen of an administrator saves it as typed.
$described = static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f, string $name, string $text ) use ( $make ): int {
	kses_remove_filters();

	try {
		return $make( $f, $name, [ 'short_description' => $text ] );
	} finally {
		kses_init();
	}
};

return [

	// R35: WordPress stores a category name "Printers & Scanners" as "Printers &amp; Scanners"; Skroutz gets "&".
	[
		'id'       => 'simple/category-ampersand',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$parent = $f->category( 'DCS Printers & Scanners' );
			$child  = $f->category( 'DCS Laser <b> & Ink', $parent );

			return [
				'one' => $make( $f, 'DCS Cat Amp', [ 'categories' => [ $parent ] ] ),
				'two' => $make( $f, 'DCS Cat Amp Deep', [ 'categories' => [ $child ] ] ),
			];
		},
		'preview'  => [ 'one', 'two' ],
		'expect'   => [
			'in_query' => [ 'one', 'two' ],
			'products' => [
				$nodes( 'one', 'DCS Cat Amp', [ 'category' => 'DCS Printers & Scanners' ] ),
				$nodes( 'two', 'DCS Cat Amp Deep', [ 'category' => 'DCS Printers & Scanners > DCS Laser & Ink' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A class with a rate for the whole of Greece and another for one postcode: a Greek address without postcode gets the first.
	[
		'id'       => 'simple/vat-class-two-rates',
		'profile'  => 'base',
		'settings' => [ 'woocommerce_store_postcode' => '' ],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [ 'two' => $make( $f, 'DCS Vat Two Rates', [ 'tax_class' => $f->tax_class( 'dcs-two-rates', '13', [ '6' => '10551' ] ) ] ) ];
		},
		'preview'  => [ 'two' ],
		'expect'   => [
			'in_query' => [ 'two' ],
			'products' => [ $nodes( 'two', 'DCS Vat Two Rates', [ 'vat' => '13' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// R35: the same for the name of a title attribute term (full: material), "Wool & Silk".
	[
		'id'       => 'simple/title-attribute-ampersand',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_global_markup'         => '',
			'dicha_skroutz_feed_shipping_cost'         => '',
			'dicha_skroutz_feed_free_shipping'         => '',
			'dicha_skroutz_feed_size_default_one_size' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			$material = $f->attribute( 'dcs-material', 'Material', [ 'Cotton', 'Wool', 'Wool & Silk' ] );

			return [
				'tee' => $make(
					$f,
					'DCS Amp Tee',
					[
						'attributes' => [
							$material => [
								'terms'     => [ 'Wool & Silk' ],
								'variation' => false,
							],
						],
					]
				),
			];
		},
		'preview'  => [ 'tee' ],
		'expect'   => [
			'in_query' => [ 'tee' ],
			'products' => [
				$nodes(
					'tee',
					'DCS Amp Tee Wool & Silk',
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

	// R36: a page-builder description. The tags go, the wrapped text stays, the HTML goes, nothing is rendered.
	[
		'id'       => 'simple/description-pagebuilder-shortcodes',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $described ): array {
			return [
				'text' => $described(
					$f,
					'DCS Desc Builder',
					'[vc_row css=".vc_custom_1{margin: 0 !important;}"][vc_column width="1/2"][vc_column_text]Hello <b>world</b>[/vc_column_text][/vc_column][vc_single_image image="12" img_size="full"/][/vc_row]'
				),
			];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $nodes( 'text', 'DCS Desc Builder', [ 'description' => 'Hello world' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// R36: registered shortcodes (a self-closing gallery, an enclosing caption): tags go, caption text stays, nothing is rendered.
	[
		'id'       => 'simple/description-registered-shortcodes',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $described ): array {
			return [ 'text' => $described( $f, 'DCS Desc Registered', 'Intro[gallery ids="1,2"] outro [caption id="a"]the caption[/caption] end' ) ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $nodes( 'text', 'DCS Desc Registered', [ 'description' => 'Intro outro the caption end' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// R36: bracketed text that is not a shortcode stays, and so does an escaped shortcode.
	[
		'id'       => 'simple/description-brackets',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $described ): array {
			return [ 'text' => $described( $f, 'DCS Desc Brackets', 'Size [1] is [new] and [[gallery]] stays' ) ];
		},
		'preview'  => [ 'text' ],
		'expect'   => [
			'in_query' => [ 'text' ],
			'products' => [ $nodes( 'text', 'DCS Desc Brackets', [ 'description' => 'Size [1] is [new] and [[gallery]] stays' ] ) ],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
