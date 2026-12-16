<?php
/**
 * Window of products read by one scan of the feed for missing data.
 *
 * @package Xml_Feed_For_Skroutz_For_Woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chooses which products one scan builds, so that a call stays inside the memory and time budget.
 *
 * Reads ids and counts only; it never builds a product and never writes.
 */
class Dicha_Skroutz_Feed_Scan_Window {

	/**
	 * Most products per call.
	 */
	const MAX_LIMIT = 100;

	/**
	 * Products per call when the caller gives none.
	 */
	const DEFAULT_LIMIT = 50;

	/**
	 * Most items (products plus their variations) one build holds.
	 */
	const MAX_ITEMS = 500;

	/**
	 * Most variations (published and private) of a product that is built.
	 */
	const MAX_VARIATIONS = 500;

	/**
	 * Posts primed per call of _prime_post_caches().
	 */
	const PRIME_CHUNK = 200;

	/**
	 * The ids of the published products after the cursor, ascending.
	 *
	 * @param int $after_id The last id already read.
	 * @param int $limit    Most ids to return.
	 *
	 * @return int[]
	 */
	public function candidates( int $after_id, int $limit ): array {
		global $wpdb;

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID ASC LIMIT %d",
				$after_id,
				$limit
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * How many variations (published and private, all that WooCommerce loads) each parent has.
	 *
	 * @param int[] $parent_ids Product ids.
	 *
	 * @return array<int,int> Parent id => number of children (parents without any are left out).
	 */
	public function child_counts( array $parent_ids ): array {
		global $wpdb;

		$parent_ids = $this->clean_ids( $parent_ids );
		if ( ! $parent_ids ) {
			return [];
		}

		$placeholders = implode( ', ', array_fill( 0, count( $parent_ids ), '%d' ) );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_parent, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type = 'product_variation' AND post_status IN ( 'publish', 'private' ) AND post_parent IN ( {$placeholders} ) GROUP BY post_parent", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are one %d per id.
				$parent_ids
			)
		);

		$counts = [];
		foreach ( (array) $rows as $row ) {
			$counts[ (int) $row->post_parent ] = (int) $row->total;
		}

		return $counts;
	}

	/**
	 * The variations (published and private) of the parents, ascending, at most MAX_ITEMS rows.
	 *
	 * select() keeps the window inside that bound.
	 *
	 * @param int[] $parent_ids Product ids.
	 *
	 * @return array<int,int> Variation id => parent id.
	 */
	public function children( array $parent_ids ): array {
		global $wpdb;

		$parent_ids = $this->clean_ids( $parent_ids );
		if ( ! $parent_ids ) {
			return [];
		}

		$placeholders = implode( ', ', array_fill( 0, count( $parent_ids ), '%d' ) );
		$args         = array_merge( $parent_ids, [ max( self::MAX_ITEMS, self::MAX_VARIATIONS ) ] );
		$rows         = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_parent FROM {$wpdb->posts} WHERE post_type = 'product_variation' AND post_status IN ( 'publish', 'private' ) AND post_parent IN ( {$placeholders} ) ORDER BY ID ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the placeholders are one %d per id.
				$args
			)
		);

		$children = [];
		foreach ( (array) $rows as $row ) {
			$children[ (int) $row->ID ] = (int) $row->post_parent;
		}

		return $children;
	}

	/**
	 * Walks the candidates in order and decides which are built now.
	 *
	 * @param int[]            $candidates   Product ids, ascending.
	 * @param array<int,int>   $child_counts Parent id => number of children.
	 * @param bool             $more         True when the query returned its whole limit (more may follow).
	 *
	 * @return array{build: int[], too_large: int[], next_cursor: int|null}
	 */
	public static function select( array $candidates, array $child_counts, bool $more ): array {
		$build       = [];
		$too_large   = [];
		$items       = 0;
		$last        = null;
		$ended_early = false;

		foreach ( $candidates as $candidate ) {
			$id       = (int) $candidate;
			$children = (int) ( $child_counts[ $id ] ?? 0 );

			if ( $children > self::MAX_VARIATIONS ) {
				$too_large[] = $id;
				$last        = $id;
				continue;
			}

			if ( $build && $items + 1 + $children > self::MAX_ITEMS ) {
				$ended_early = true;
				break;
			}

			$build[] = $id;
			$items  += 1 + $children;
			$last    = $id;
		}

		return [
			'build'       => $build,
			'too_large'   => $too_large,
			'next_cursor' => ( $ended_early || $more ) ? $last : null,
		];
	}

	/**
	 * Loads the products, their variations and their meta into the caches, and reads the image ids.
	 *
	 * Called by `Dicha_Skroutz_Feed_Missing_Data` (the scan) and by `Dicha_Skroutz_Feed_Product_Entry::for_product()`.
	 *
	 * @param int[] $product_ids Product ids built now.
	 * @param int[] $child_ids   Variation ids (published and private) of those products.
	 *
	 * @return int[] Image ids (thumbnails and galleries), above 0, unique.
	 */
	public function prime( array $product_ids, array $child_ids ): array {
		$product_ids = $this->clean_ids( $product_ids );
		$child_ids   = $this->clean_ids( $child_ids );

		foreach ( array_chunk( $product_ids, self::PRIME_CHUNK ) as $chunk ) {
			_prime_post_caches( $chunk, true, true );
		}
		foreach ( array_chunk( $child_ids, self::PRIME_CHUNK ) as $chunk ) {
			_prime_post_caches( $chunk, true, true );
		}

		$image_ids = [];
		foreach ( array_merge( $product_ids, $child_ids ) as $id ) {
			$image_ids[] = (int) get_post_meta( $id, '_thumbnail_id', true );
		}
		foreach ( $product_ids as $id ) {
			$gallery = (string) get_post_meta( $id, '_product_image_gallery', true );
			if ( '' !== $gallery ) {
				foreach ( explode( ',', $gallery ) as $image_id ) {
					$image_ids[] = (int) $image_id;
				}
			}
		}

		return array_values( array_unique( array_filter( $image_ids, static fn( $id ) => $id > 0 ) ) );
	}

	/**
	 * The ids as ints above 0, unique.
	 *
	 * @param array $ids Raw ids.
	 *
	 * @return int[]
	 */
	private function clean_ids( array $ids ): array {
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn( $id ) => $id > 0 ) ) );
	}
}
