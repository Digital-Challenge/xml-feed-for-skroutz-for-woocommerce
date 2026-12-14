<?php
/**
 * Feed scenario suite (spec 018), group simple, part 1: price, VAT and quantity.
 *
 * Rules the expectations follow (spec 018 R19 and the Skroutz XML specification): the price is the retail price
 * with VAT, up to 2 decimals, trailing zeros dropped; the sale price counts when it is set; a Skroutz price
 * replaces the markup; a price of 0 is the error 30; the VAT is the rate of the product's tax class (0 for a
 * product that is not taxable, 24 when taxes are off); the quantity is the managed stock, the default 10 when the
 * stock is not managed, 5 on backorder (when backorders are in the feed) and never more than 10000000. Hand-written
 * from these rules, not from a run.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$h = require __DIR__ . '/simple-helpers.php';

$make  = $h['make'];
$nodes = $h['nodes'];

// The availability text of the profile full (setting 2).
$full = 'Διαθέσιμο από 1 έως 3 ημέρες';

return [

	// A regular price is written as it is, with up to 2 decimals; a sale price replaces it.
	[
		'id'       => 'simple/price-regular-and-sale',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'regular' => $make( $f, 'DCS Price Regular', [ 'regular_price' => '19.99' ] ),
				'sale'    => $make(
					$f,
					'DCS Price Sale',
					[
						'regular_price' => '30',
						'sale_price'    => '25.5',
					]
				),
			];
		},
		'preview'  => [ 'regular', 'sale' ],
		'expect'   => [
			'in_query' => [ 'regular', 'sale' ],
			'products' => [
				$nodes( 'regular', 'DCS Price Regular', [ 'price_with_vat' => '19.99' ] ),
				$nodes( 'sale', 'DCS Price Sale', [ 'price_with_vat' => '25.5' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Prices entered without tax get the VAT added, then the markup (10%); a Skroutz price gets the VAT and no markup.
	[
		'id'       => 'simple/price-without-tax-markup-and-skroutz-price',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_shipping_cost' => '',
			'dicha_skroutz_feed_free_shipping' => '',
			'dicha_skroutz_feed_size_default_one_size' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'markup'  => $make( $f, 'DCS Price Markup' ),
				'skroutz' => $make( $f, 'DCS Price Skroutz', [ 'meta' => [ 'dicha_skroutz_feed_price' => '18' ] ] ),
			];
		},
		'preview'  => [ 'markup', 'skroutz' ],
		'expect'   => [
			'in_query' => [ 'markup', 'skroutz' ],
			'products' => [
				$nodes( 'markup', 'DCS Price Markup', [ 'price_with_vat' => '27.28', 'availability' => $full ] ),
				$nodes( 'skroutz', 'DCS Price Skroutz', [ 'price_with_vat' => '22.32', 'availability' => $full ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Prices entered without tax and no markup: 20 + 24% = 24.8, 20 + 13% = 22.6.
	[
		'id'       => 'simple/price-without-tax-no-markup',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_global_markup' => '',
			'dicha_skroutz_feed_shipping_cost' => '',
			'dicha_skroutz_feed_free_shipping' => '',
			'dicha_skroutz_feed_size_default_one_size' => '',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'vat24' => $make( $f, 'DCS Price Net 24' ),
				'vat13' => $make( $f, 'DCS Price Net 13', [ 'tax_class' => $f->tax_class( 'dcs-13', '13' ) ] ),
			];
		},
		'preview'  => [ 'vat24', 'vat13' ],
		'expect'   => [
			'in_query' => [ 'vat24', 'vat13' ],
			'products' => [
				$nodes( 'vat24', 'DCS Price Net 24', [ 'price_with_vat' => '24.8', 'availability' => $full ] ),
				$nodes(
					'vat13',
					'DCS Price Net 13',
					[
						'price_with_vat' => '22.6',
						'vat'            => '13',
						'availability'   => $full,
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// A price of 0 (and no price at all) is the error 30; the product has no node.
	[
		'id'       => 'simple/price-zero',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'ctl'   => $make( $f, 'DCS Price Control' ),
				'zero'  => $make( $f, 'DCS Price Zero', [ 'regular_price' => '0' ] ),
				'empty' => $make( $f, 'DCS Price Empty', [ 'regular_price' => '' ] ),
			];
		},
		'preview'  => [ 'ctl', 'zero', 'empty' ],
		'expect'   => [
			'in_query' => [ 'ctl', 'zero', 'empty' ],
			'products' => [ $nodes( 'ctl', 'DCS Price Control' ) ],
			'errors'   => [
				'{id:zero}'  => [ 'price_with_vat' => '30' ],
				'{id:empty}' => [ 'price_with_vat' => '30' ],
			],
		],
		'pinned'   => '',
	],

	// The VAT is the rate of the tax class: 24, 13, 0; a product that is not taxable has 0.
	[
		'id'       => 'simple/vat-rates',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'vat24'   => $make( $f, 'DCS Vat 24' ),
				'vat13'   => $make( $f, 'DCS Vat 13', [ 'tax_class' => $f->tax_class( 'dcs-13', '13' ) ] ),
				'vat0'    => $make( $f, 'DCS Vat 0', [ 'tax_class' => $f->tax_class( 'dcs-0', '0' ) ] ),
				'untaxed' => $make( $f, 'DCS Vat None', [ 'tax_status' => 'none' ] ),
			];
		},
		'preview'  => [ 'vat24', 'vat13', 'vat0', 'untaxed' ],
		'expect'   => [
			'in_query' => [ 'vat24', 'vat13', 'vat0', 'untaxed' ],
			'products' => [
				$nodes( 'vat24', 'DCS Vat 24' ),
				$nodes( 'vat13', 'DCS Vat 13', [ 'vat' => '13' ] ),
				$nodes( 'vat0', 'DCS Vat 0', [ 'vat' => '0' ] ),
				$nodes( 'untaxed', 'DCS Vat None', [ 'vat' => '0' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Taxes off in WooCommerce: the VAT is the default 24 whatever the class, the price is the entered price.
	[
		'id'       => 'simple/taxes-off',
		'profile'  => 'no-tax',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'class13' => $make( $f, 'DCS No Tax 13', [ 'tax_class' => $f->tax_class( 'dcs-13', '13' ) ] ),
				'untaxed' => $make( $f, 'DCS No Tax None', [ 'tax_status' => 'none' ] ),
			];
		},
		'preview'  => [ 'class13', 'untaxed' ],
		'expect'   => [
			'in_query' => [ 'class13', 'untaxed' ],
			'products' => [
				$nodes( 'class13', 'DCS No Tax 13', [ 'availability' => 'Διαθέσιμο από 4 έως 6 ημέρες' ] ),
				$nodes( 'untaxed', 'DCS No Tax None', [ 'availability' => 'Διαθέσιμο από 4 έως 6 ημέρες' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Quantity: managed stock as it is, the default 10 when not managed, capped at 10000000.
	[
		'id'       => 'simple/quantity',
		'profile'  => 'base',
		'settings' => [],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'managed'   => $make(
					$f,
					'DCS Qty Managed',
					[
						'manage_stock'   => true,
						'stock_quantity' => 7,
					]
				),
				'unmanaged' => $make( $f, 'DCS Qty Unmanaged' ),
				'huge'      => $make(
					$f,
					'DCS Qty Huge',
					[
						'manage_stock'   => true,
						'stock_quantity' => 20000000,
					]
				),
			];
		},
		'preview'  => [ 'managed', 'unmanaged', 'huge' ],
		'expect'   => [
			'in_query' => [ 'managed', 'unmanaged', 'huge' ],
			'products' => [
				$nodes( 'managed', 'DCS Qty Managed', [ 'quantity' => '7' ] ),
				$nodes( 'unmanaged', 'DCS Qty Unmanaged' ),
				$nodes( 'huge', 'DCS Qty Huge', [ 'quantity' => '10000000' ] ),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],

	// Backorders included in the feed (full): a product on backorder has the quantity 5.
	[
		'id'       => 'simple/quantity-backorder',
		'profile'  => 'full',
		'settings' => [
			'dicha_skroutz_feed_global_markup' => '',
			'dicha_skroutz_feed_shipping_cost' => '',
			'dicha_skroutz_feed_free_shipping' => '',
			'dicha_skroutz_feed_size_default_one_size' => '',
			'woocommerce_prices_include_tax'   => 'yes',
		],
		'hooks'    => [],
		'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ) use ( $make ): array {
			return [
				'backorder' => $make(
					$f,
					'DCS Qty Backorder',
					[
						'manage_stock'   => true,
						'stock_quantity' => 0,
						'backorders'     => 'yes',
					]
				),
			];
		},
		'preview'  => [ 'backorder' ],
		'expect'   => [
			'in_query' => [ 'backorder' ],
			'products' => [
				$nodes(
					'backorder',
					'DCS Qty Backorder',
					[
						'quantity'     => '5',
						'availability' => 'Διαθέσιμο από 1 έως 3 ημέρες',
					]
				),
			],
			'errors'   => [],
		],
		'pinned'   => '',
	],
];
