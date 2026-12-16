<?php
/**
 * Feed scenario suite (spec 018), groups simple and profiles: the builders their scenario files share.
 *
 * Returns closures: a simple product with the defaults of these groups and the expected <product> nodes of a
 * simple product in the order the generation writes them (id, name, link, image, additional_imageurl, category,
 * price_with_vat, vat, availability, manufacturer, mpn, ean, size, weight, shipping_costs, color, description,
 * quantity, then the optional fields, outlet, expiration_date and the specifications).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return [

	// A simple product at price 20 with the image "s" in the category "DCS S", unless the properties say otherwise
	// (an image of null leaves the product without one).
	'make' => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f, string $name, array $props = [] ): int {
		$props += [
			'name'          => $name,
			'regular_price' => '20',
			'image'         => 's',
			'categories'    => [ $f->category( 'DCS S' ) ],
		];

		if ( null === $props['image'] ) {
			unset( $props['image'] );
		}

		return $f->simple( $props );
	},

	// The <product> node list of a simple product. $over: node => text (null leaves the node out; a list for
	// additional_imageurl gives one node per image; specifications is name => text).
	'nodes' => static function ( string $key, string $name, array $over = [] ): array {
		$values = $over + [
			'id'             => '{id:' . $key . '}',
			'name'           => $name,
			'link'           => '{link:' . $key . '}',
			'image'          => '{uploads}/dcs/s.jpg',
			'category'       => 'DCS S',
			'price_with_vat' => '20',
			'vat'            => '24',
			'availability'   => 'Άμεσα διαθέσιμο',
			'manufacturer'   => 'OEM',
			'quantity'       => '10',
		];

		$order = [
			'id',
			'name',
			'link',
			'image',
			'additional_imageurl',
			'category',
			'price_with_vat',
			'vat',
			'availability',
			'manufacturer',
			'mpn',
			'ean',
			'size',
			'weight',
			'shipping_costs',
			'color',
			'description',
			'quantity',
			'season',
			'size_fit',
			'author',
			'country_of_origin',
			'outlet',
			'expiration_date',
			'specifications',
		];

		$nodes = [];

		foreach ( $order as $node ) {
			if ( ! isset( $values[ $node ] ) ) {
				continue;
			}

			if ( 'additional_imageurl' === $node ) {
				foreach ( (array) $values[ $node ] as $image ) {
					$nodes[] = [ $node, $image ];
				}
			} elseif ( 'specifications' === $node ) {
				$specs = [];

				foreach ( (array) $values[ $node ] as $spec => $text ) {
					$specs[] = [ 'spec[name=' . $spec . ']', $text ];
				}

				$nodes[] = [ $node, $specs ];
			} else {
				$nodes[] = [ $node, $values[ $node ] ];
			}
		}

		return $nodes;
	},
];
