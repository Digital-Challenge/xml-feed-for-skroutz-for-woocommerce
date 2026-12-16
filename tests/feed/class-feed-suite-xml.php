<?php
/**
 * Feed scenario suite (spec 018): reads the XML of the feed and checks its general rules.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The products of a feed document as ordered [ node, text ] pairs, and the invariants of R11.
 */
class Dicha_Skroutz_Feed_Suite_Xml {

	/**
	 * The nodes every product must have, not empty.
	 */
	private const PRODUCT_NODES = [ 'id', 'name', 'link', 'image', 'category', 'price_with_vat', 'vat', 'availability', 'manufacturer', 'quantity' ];

	/**
	 * The nodes every variation must have, not empty.
	 */
	private const VARIATION_NODES = [ 'variationid', 'availability', 'size', 'quantity', 'price_with_vat' ];

	/**
	 * The products of the document in file order: each a list of [ node, text ] pairs (see the spec's Interfaces).
	 *
	 * @param string $xml The feed document.
	 *
	 * @return array<int,array<int,array{0:string,1:mixed}>>
	 */
	public static function products( string $xml ): array {
		$dom = self::load( $xml );

		if ( null === $dom ) {
			return [];
		}

		$products = [];

		foreach ( ( new DOMXPath( $dom ) )->query( '/mywebstore/products/product' ) as $product ) {
			$products[] = self::pairs( $product );
		}

		return $products;
	}

	/**
	 * The violations of the rules every feed must keep (R11); empty when there are none.
	 *
	 * @param string $xml The feed document.
	 *
	 * @return string[]
	 */
	public static function invariants( string $xml ): array {
		$dom = self::load( $xml );

		if ( null === $dom ) {
			return [ 'the document is not well-formed XML' ];
		}

		$xpath      = new DOMXPath( $dom );
		$violations = [];

		if ( 'mywebstore' !== $dom->documentElement->nodeName || 1 !== $xpath->query( '/mywebstore/products' )->length ) {
			$violations[] = 'the root is not mywebstore with exactly one products';
		}

		$violations = array_merge(
			$violations,
			self::unique( $xpath, '//product/id', 'id' ),
			self::unique( $xpath, '/mywebstore/products/product/mpn', 'mpn' ),
			self::unique( $xpath, '//variation/mpn', 'variation mpn' ),
			self::required( $xpath, '/mywebstore/products/product', self::PRODUCT_NODES ),
			self::required( $xpath, '//variation', self::VARIATION_NODES )
		);

		foreach ( $xpath->query( '//product/price_with_vat | //variation/price_with_vat' ) as $node ) {
			if ( ! preg_match( '/^\d+(\.\d{1,2})?$/', $node->textContent ) || (float) $node->textContent <= 0 ) {
				$violations[] = 'price_with_vat "' . $node->textContent . '" is not a price above 0 with up to 2 decimals';
			}
		}

		foreach ( $xpath->query( '//product/vat' ) as $node ) {
			$vat = $node->textContent;

			if ( ! is_numeric( $vat ) || ! ( 0.0 === (float) $vat || ( (float) $vat >= 1 && (float) $vat <= 100 ) ) || round( (float) $vat, 2 ) !== (float) $vat ) {
				$violations[] = 'vat "' . $vat . '" is not 0 or 1 to 100 with up to 2 decimals';
			}
		}

		foreach ( $xpath->query( '//product/quantity | //variation/quantity' ) as $node ) {
			if ( ! preg_match( '/^\d+$/', $node->textContent ) || (int) $node->textContent > 10000000 ) {
				$violations[] = 'quantity "' . $node->textContent . '" is not an integer from 0 to 10000000';
			}
		}

		$texts = Dicha_Skroutz_Feed_Availability::get_options();
		unset( $texts['5'] );

		foreach ( $xpath->query( '//product/availability | //variation/availability' ) as $node ) {
			if ( ! in_array( $node->textContent, $texts, true ) ) {
				$violations[] = 'availability "' . $node->textContent . '" is not one of the plugin\'s texts';
			}
		}

		return $violations;
	}

	/**
	 * Parses a document, null when it is not well-formed.
	 *
	 * @param string $xml The document.
	 *
	 * @return DOMDocument|null
	 */
	private static function load( string $xml ): ?DOMDocument {
		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $dom->loadXML( $xml, LIBXML_PARSEHUGE );

		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		return $loaded ? $dom : null;
	}

	/**
	 * The child elements of a node as [ name, text ] pairs.
	 *
	 * @param DOMElement $element The element.
	 *
	 * @return array<int,array{0:string,1:mixed}>
	 */
	private static function pairs( DOMElement $element ): array {
		$pairs = [];

		foreach ( $element->childNodes as $child ) {
			if ( ! $child instanceof DOMElement ) {
				continue;
			}

			$name = $child->nodeName;

			foreach ( $child->attributes as $attribute ) {
				$name .= '[' . $attribute->nodeName . '=' . $attribute->nodeValue . ']';
			}

			if ( 0 === $child->getElementsByTagName( '*' )->length ) {
				$pairs[] = [ $name, $child->textContent ];
			} elseif ( 'variations' === $name ) {
				$pairs[] = [ $name, array_map( [ self::class, 'pairs' ], iterator_to_array( $child->getElementsByTagName( 'variation' ), false ) ) ];
			} else {
				$pairs[] = [ $name, self::pairs( $child ) ];
			}
		}

		return $pairs;
	}

	/**
	 * Violations of "every value of these nodes is unique" (empty values are not counted).
	 *
	 * @param DOMXPath $xpath The document.
	 * @param string   $query The nodes.
	 * @param string   $label The name for the message.
	 *
	 * @return string[]
	 */
	private static function unique( DOMXPath $xpath, string $query, string $label ): array {
		$seen       = [];
		$violations = [];

		foreach ( $xpath->query( $query ) as $node ) {
			$value = $node->textContent;

			if ( '' === $value ) {
				continue;
			}

			if ( isset( $seen[ $value ] ) ) {
				$violations[] = $label . ' "' . $value . '" is not unique';
			}

			$seen[ $value ] = true;
		}

		return $violations;
	}

	/**
	 * Violations of "every such element has these child nodes, not empty".
	 *
	 * @param DOMXPath $xpath    The document.
	 * @param string   $query    The elements.
	 * @param string[] $required The node names.
	 *
	 * @return string[]
	 */
	private static function required( DOMXPath $xpath, string $query, array $required ): array {
		$violations = [];

		foreach ( $xpath->query( $query ) as $element ) {
			$id = $xpath->evaluate( 'string(id | variationid)', $element );

			foreach ( $required as $name ) {
				if ( '' === trim( $xpath->evaluate( 'string(' . $name . ')', $element ) ) ) {
					$violations[] = $element->nodeName . ' ' . $id . ' has no ' . $name;
				}
			}
		}

		return $violations;
	}
}
