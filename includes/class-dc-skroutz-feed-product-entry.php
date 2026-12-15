<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The feed entry of one product or variation, as the next generation will write it (spec 006).
 *
 * The values come from the creator's own code (Dicha_Skroutz_Feed_Creator::preview_product()), run for
 * one product. Nothing is written.
 */
class Dicha_Skroutz_Feed_Product_Entry {

	/**
	 * A variable product with more children than this is refused.
	 */
	const MAX_VARIATIONS = 1000;

	/**
	 * Output caps.
	 */
	const MAX_ENTRIES             = 50;
	const MAX_VARIATIONS_PER_NODE = 200;
	const MAX_SKIPPED             = 50;
	const MAX_DESCRIPTION         = 1000;
	const PRIME_CHUNK             = 200;

	/**
	 * The creator that builds the entry, or null to create one for the feed type "skroutz".
	 *
	 * @var Dicha_Skroutz_Feed_Creator|null
	 */
	private $creator;

	/**
	 * @param Dicha_Skroutz_Feed_Creator|null $creator The creator to use (tests), or null.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Creator $creator = null ) {
		$this->creator = $creator;
	}


	/**
	 * Returns the feed entry data of a product or variation.
	 *
	 * @param int $product_id The product or variation id.
	 *
	 * @return array|WP_Error The result of requirement 5, or a WP_Error of the call.
	 */
	public function for_product( int $product_id ) {

		$product = wc_get_product( $product_id );

		if ( ! ( $product instanceof WC_Product ) ) {
			return $this->not_found();
		}

		$is_variation = 'variation' === $product->get_type();
		$root         = $product;
		$parent_id    = null;

		if ( $is_variation ) {
			$parent_id = (int) $product->get_parent_id();
			$root      = $parent_id > 0 ? wc_get_product( $parent_id ) : false;

			if ( ! ( $root instanceof WC_Product ) ) {
				return $this->not_found();
			}
		}

		$result = [
			'product_id'            => $product_id,
			'parent_id'             => $parent_id,
			'type'                  => (string) $product->get_type(),
			'name'                  => (string) $product->get_name(),
			'in_query'              => false,
			'in_feed'               => false,
			'entries'               => [],
			'product_entries_count' => 0,
			'skipped'               => [],
			'warnings'              => [],
			'truncated'             => false,
			'feed_type'             => 'skroutz',
			'computed_at'           => gmdate( 'c' ),
			'last_generation'       => Dicha_Skroutz_Feed_Last_Run::iso(),
		];

		if ( ! in_array( $root->get_type(), [ 'simple', 'variable' ], true ) ) {
			return $result;
		}

		$children = 'variable' === $root->get_type() ? array_map( 'intval', (array) $root->get_children() ) : [];

		if ( count( $children ) > self::MAX_VARIATIONS ) {
			return new WP_Error(
				'dicha_skroutz_feed_product_too_large',
				sprintf( 'The product has more than %d variations. Explain and preview are not available for it.', self::MAX_VARIATIONS ),
				[ 'status' => 422 ]
			);
		}

		$unavailable = Dicha_Skroutz_Feed_Creator::preview_unavailable();

		if ( $unavailable ) {
			return $unavailable;
		}

		$image_ids   = $this->prime_caches( $root, $children );
		$image_sizes = Dicha_Skroutz_Feed_Node_Warnings::image_sizes( $image_ids );

		$creator = $this->creator ? $this->creator : new Dicha_Skroutz_Feed_Creator( 'skroutz' );
		$preview = $creator->preview_product( (int) $root->get_id() );

		if ( is_wp_error( $preview ) ) {
			return $preview;
		}

		$nodes = array_values( (array) $preview['nodes'] );

		$result['in_query']              = (bool) $preview['in_query'];
		$result['product_entries_count'] = count( $nodes );

		if ( $is_variation ) {
			$nodes = array_values( array_filter( $nodes, fn( $node ) => $this->node_holds( $node, $product_id ) ) );
		}

		$result['in_feed']  = count( $nodes ) > 0;
		$result['warnings'] = ( new Dicha_Skroutz_Feed_Node_Warnings() )->for_nodes( $nodes, $image_sizes, $is_variation ? $product_id : 0 );

		if ( count( $nodes ) > self::MAX_ENTRIES ) {
			$nodes               = array_slice( $nodes, 0, self::MAX_ENTRIES );
			$result['truncated'] = true;
		}

		foreach ( $nodes as $node ) {
			$entry = self::format_node( (array) $node );

			if ( isset( $entry['variations'] ) && count( $entry['variations'] ) > self::MAX_VARIATIONS_PER_NODE ) {
				$entry['variations'] = array_slice( $entry['variations'], 0, self::MAX_VARIATIONS_PER_NODE );
				$result['truncated'] = true;
			}

			$result['entries'][] = $entry;
		}

		$items = (array) $preview['errors'];

		if ( count( $items ) > self::MAX_SKIPPED ) {
			$items               = array_slice( $items, 0, self::MAX_SKIPPED, true );
			$result['truncated'] = true;
		}

		foreach ( $items as $key => $item ) {
			$result['skipped'][] = $this->skipped_item( $key, (array) $item );
		}

		return $result;
	}


	/**
	 * Writes a node as the creator's xmlProcess() writes it: strings, no control characters, trimmed, no empty values.
	 *
	 * @param array $node A node of the feed (a product, or a variation).
	 *
	 * @return array
	 */
	public static function format_node( array $node ): array {

		$out = [];

		foreach ( $node as $key => $value ) {

			if ( $value instanceof WP_Error ) {
				continue;
			}

			if ( 'additional_imageurl' === $key && is_array( $value ) ) {
				$images = array_values( array_filter( array_map( [ __CLASS__, 'clean' ], $value ), fn( $image ) => '' !== $image ) );

				if ( [] !== $images ) {
					$out[ $key ] = $images;
				}
			}
			elseif ( 'variations' === $key && is_array( $value ) ) {
				$out[ $key ] = array_map(
					fn( $variation ) => is_array( $variation ) ? self::format_node( $variation ) : [],
					array_values( $value )
				);
			}
			elseif ( is_array( $value ) ) {
				$formatted = self::format_node( $value );

				if ( [] !== $formatted ) {
					$out[ $key ] = $formatted;
				}
			}
			else {
				$text = self::clean( $value );

				if ( '' === $text ) {
					continue;
				}

				if ( 'description' === $key && mb_strlen( $text ) > self::MAX_DESCRIPTION ) {
					$out[ $key ]                   = mb_substr( $text, 0, self::MAX_DESCRIPTION );
					$out['description_truncated'] = true;
					continue;
				}

				$out[ $key ] = $text;
			}
		}

		return $out;
	}


	/**
	 * Cleans one value: string, control characters to spaces, trimmed.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private static function clean( $value ): string {

		if ( null === $value || is_array( $value ) || $value instanceof WP_Error ) {
			return '';
		}

		return Dicha_Skroutz_Feed_Xml_Text::clean( $value );
	}


	/**
	 * True when the node is the one of the variation, or a size group that holds it.
	 *
	 * @param mixed $node         A node of the product.
	 * @param int   $variation_id The variation id.
	 *
	 * @return bool
	 */
	private function node_holds( $node, int $variation_id ): bool {

		if ( ! is_array( $node ) ) {
			return false;
		}

		if ( isset( $node['id'] ) && (int) $node['id'] === $variation_id ) {
			return true;
		}

		foreach ( is_array( $node['variations'] ?? null ) ? $node['variations'] : [] as $variation ) {
			if ( is_array( $variation ) && isset( $variation['variationid'] ) && (int) $variation['variationid'] === $variation_id ) {
				return true;
			}
		}

		return false;
	}


	/**
	 * Builds a skipped item with its errors in the reason codes.
	 *
	 * @param int|string $key  The key of the error item (the product or variation id).
	 * @param array      $item The error item of the creator.
	 *
	 * @return array
	 */
	private function skipped_item( $key, array $item ): array {

		$errors = [];

		foreach ( (array) ( $item['errors'] ?? [] ) as $error ) {
			if ( ! ( $error instanceof WP_Error ) ) {
				continue;
			}

			$feed_code = (string) $error->get_error_code();
			$reason    = Dicha_Skroutz_Feed_Feed_Codes::reason( $feed_code );

			$errors[] = [
				'feed_code' => $feed_code,
				'code'      => $reason['code'],
				'message'   => '' === $reason['message'] ? (string) $error->get_error_message() : $reason['message'],
			];
		}

		return [
			'id'     => (int) ( $item['id'] ?? $key ),
			'name'   => (string) ( $item['name'] ?? '' ),
			'errors' => $errors,
		];
	}


	/**
	 * Loads the children and the images of the product into the caches in chunks, so that the build reads them without a query each.
	 *
	 * @param WC_Product $root     The simple product or the parent.
	 * @param int[]      $children The ids of the variations.
	 *
	 * @return int[] The ids of the images primed.
	 */
	private function prime_caches( WC_Product $root, array $children ): array {

		foreach ( array_chunk( $children, self::PRIME_CHUNK ) as $chunk ) {
			_prime_post_caches( $chunk, true, true );
		}

		$image_ids = array_map( 'intval', array_merge( [ $root->get_image_id() ], (array) $root->get_gallery_image_ids() ) );

		foreach ( $children as $child_id ) {
			$image_ids[] = (int) get_post_meta( $child_id, '_thumbnail_id', true );
		}

		$image_ids = array_values( array_unique( array_filter( $image_ids, fn( $id ) => $id > 0 ) ) );

		foreach ( array_chunk( $image_ids, self::PRIME_CHUNK ) as $chunk ) {
			_prime_post_caches( $chunk, false, true );
		}

		return $image_ids;
	}


	/**
	 * The error of an id that is not a product, or a variation without a parent.
	 *
	 * @return WP_Error
	 */
	private function not_found(): WP_Error {
		return new WP_Error( 'dicha_skroutz_feed_product_not_found', 'No product or variation has this id.', [ 'status' => 404 ] );
	}
}
