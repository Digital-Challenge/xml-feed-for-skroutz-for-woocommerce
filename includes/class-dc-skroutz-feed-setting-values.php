<?php
/**
 * Names and ids of the values of the list settings (spec 011).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the stored lists of the eleven filter and attribute settings to names, searches the values
 * a setting accepts and resolves a proposed list. Reads only: nothing is written.
 */
class Dicha_Skroutz_Feed_Setting_Values {

	const STORED_MAX = 200;

	const VALUES_MAX = 100;

	const LIMIT_MAX = 100;

	const LIMIT_DEFAULT = 50;

	const OFFSET_MAX = 100000;

	const MAX_DEPTH = 10;

	/**
	 * Setting id => taxonomy of its term ids, '' for the attribute settings.
	 */
	const SETTINGS = [
		'filter_categories' => 'product_cat',
		'filter_tags'       => 'product_tag',
		'manufacturer'      => '',
		'color'             => '',
		'size'              => '',
		'title_attributes'  => '',
		'season'            => '',
		'size_fit'          => '',
		'author'            => '',
		'country_of_origin' => '',
		'outlet'            => 'product_tag',
		'specifications'    => '',
	];

	/**
	 * The settings whose option is an object with one value in one key: setting => key (specs 013, 014).
	 */
	const OBJECT_SETTINGS = [
		'season'            => 'attribute',
		'size_fit'          => 'attribute',
		'author'            => 'attribute',
		'country_of_origin' => 'attribute',
		'outlet'            => 'tag',
	];

	/**
	 * Terms of the call by id: [ name, parent ].
	 *
	 * @var array<int, array{0: string, 1: int}>
	 */
	private array $loaded = [];

	/**
	 * Ids asked for as ancestors that no term answered.
	 *
	 * @var array<int, true>
	 */
	private array $missing = [];

	/**
	 * The setting's stored list, the values asked, a page of the accepted values.
	 *
	 * @param string   $setting One of SETTINGS.
	 * @param string   $search  Text to find in the name or slug, '' for none.
	 * @param string[] $values  A proposed list to resolve.
	 * @param int      $offset  Offset of the page.
	 * @param int      $limit   Size of the page.
	 * @return array{setting: string, value_kind: string, taxonomy: string|null, stored: array, stored_count: int, resolved: array, matches: array, offset: int, next_offset: int|null}|WP_Error
	 */
	public function report( string $setting, string $search, array $values, int $offset, int $limit ) {
		if ( ! isset( self::SETTINGS[ $setting ] ) ) {
			return new WP_Error( 'dicha_skroutz_feed_unknown_setting', 'Unknown setting.', [ 'status' => 400 ] );
		}

		$taxonomy = self::SETTINGS[ $setting ];
		$offset   = max( 0, min( self::OFFSET_MAX, $offset ) );
		$limit    = max( 0, min( self::LIMIT_MAX, $limit ) );

		$this->loaded  = [];
		$this->missing = [];

		$stored_all = $this->clean( $this->stored( $setting ) );
		$stored     = array_slice( $stored_all, 0, self::STORED_MAX );
		$asked      = array_slice( $this->clean( $values ), 0, self::VALUES_MAX );

		if ( '' === $taxonomy ) {
			$choices = $this->choices( $setting );
			$matches = $this->attribute_page( $choices, $search, $offset, $limit, $next );
			$result  = [
				'stored'   => $this->attribute_items( $stored, $choices ),
				'resolved' => $this->attribute_items( $asked, $choices ),
				'matches'  => $matches,
			];
		} else {
			$ids = $this->ids( array_merge( $stored, $asked ) );
			$this->load_terms( $taxonomy, $ids );
			$page = $this->term_page( $taxonomy, $search, $offset, $limit, $next );
			if ( 'product_cat' === $taxonomy ) {
				$this->load_ancestors();
			}
			$result = [
				'stored'   => $this->term_items( $stored, $taxonomy ),
				'resolved' => $this->term_items( $asked, $taxonomy ),
				'matches'  => $this->term_items( array_map( 'strval', $page ), $taxonomy ),
			];
		}

		return [
			'setting'      => $setting,
			'value_kind'   => '' === $taxonomy ? 'attribute_slug' : 'term_id',
			'taxonomy'     => '' === $taxonomy ? null : $taxonomy,
			'stored'       => $result['stored'],
			'stored_count' => count( $stored_all ),
			'resolved'     => $result['resolved'],
			'matches'      => $result['matches'],
			'offset'       => $offset,
			'next_offset'  => $next,
		];
	}

	/**
	 * The stored option of the setting.
	 *
	 * @param string $setting Setting id.
	 * @return array<int|string, mixed>
	 */
	private function stored( string $setting ): array {
		$registry = Dicha_Skroutz_Feed_Settings::registry();
		if ( empty( $registry[ $setting ]['option'] ) ) {
			return [];
		}
		$stored = get_option( $registry[ $setting ]['option'], [] );

		if ( ! is_array( $stored ) ) {
			return [];
		}

		if ( isset( self::OBJECT_SETTINGS[ $setting ] ) ) {
			$value = $stored[ self::OBJECT_SETTINGS[ $setting ] ] ?? '';

			return is_scalar( $value ) && '' !== (string) $value ? [ (string) $value ] : [];
		}

		return $stored;
	}

	/**
	 * Scalars as strings, duplicates removed (first kept), order kept.
	 *
	 * @param array<int|string, mixed> $raw Raw list.
	 * @return string[]
	 */
	private function clean( array $raw ): array {
		$clean = [];
		foreach ( $raw as $item ) {
			if ( is_scalar( $item ) ) {
				$clean[ (string) $item ] = true;
			}
		}

		return array_map( 'strval', array_keys( $clean ) );
	}

	/**
	 * The values that are term ids (digits only, above 0), unique.
	 *
	 * @param string[] $values Cleaned values.
	 * @return int[]
	 */
	private function ids( array $values ): array {
		$ids = [];
		foreach ( $values as $value ) {
			if ( $this->is_id( $value ) ) {
				$ids[ (int) $value ] = (int) $value;
			}
		}

		return array_values( $ids );
	}

	/**
	 * Whether a value is a term id.
	 *
	 * @param string $value Value.
	 */
	private function is_id( string $value ): bool {
		return ctype_digit( $value ) && (int) $value > 0;
	}

	/**
	 * The args every get_terms() of the class shares.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return array<string, mixed>
	 */
	private function base_args( string $taxonomy ): array {
		return [
			'taxonomy'               => $taxonomy,
			'hierarchical'           => false,
			'suppress_filter'        => true,
			'hide_empty'             => false,
			'update_term_meta_cache' => false,
		];
	}

	/**
	 * Terms of a taxonomy by id, no query for an empty list.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param int[]  $ids      Term ids.
	 * @return array<int, WP_Term>
	 */
	private function fetch_ids( string $taxonomy, array $ids ): array {
		if ( [] === $ids ) {
			return [];
		}
		$terms = get_terms(
			array_merge(
				$this->base_args( $taxonomy ),
				[
					'include' => $ids,
					'orderby' => 'none',
					'number'  => count( $ids ),
				]
			)
		);

		return is_array( $terms ) ? $terms : [];
	}

	/**
	 * Loads the terms of the ids into the call's map.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param int[]  $ids      Term ids.
	 */
	private function load_terms( string $taxonomy, array $ids ): void {
		$found = [];
		foreach ( $this->fetch_ids( $taxonomy, $ids ) as $term ) {
			if ( ! is_object( $term ) || $term->taxonomy !== $taxonomy ) {
				continue;
			}
			$id                  = (int) $term->term_id;
			$found[ $id ]        = true;
			$this->loaded[ $id ] = [ (string) $term->name, (int) $term->parent ];
		}
		foreach ( $ids as $id ) {
			if ( ! isset( $found[ $id ] ) && ! isset( $this->loaded[ $id ] ) ) {
				$this->missing[ $id ] = true;
			}
		}
	}

	/**
	 * One page of terms by id, their ids loaded into the map.
	 *
	 * @param string   $taxonomy Taxonomy.
	 * @param string   $search   Search text.
	 * @param int      $offset   Offset.
	 * @param int      $limit    Page size.
	 * @param int|null $next     Receives the next offset.
	 * @return int[]
	 */
	private function term_page( string $taxonomy, string $search, int $offset, int $limit, &$next ): array {
		$next = null;
		if ( 0 === $limit ) {
			return [];
		}
		$args = array_merge(
			$this->base_args( $taxonomy ),
			[
				'orderby' => 'term_id',
				'order'   => 'ASC',
				'number'  => $limit + 1,
				'offset'  => $offset,
			]
		);
		if ( '' !== $search ) {
			$args['search'] = htmlspecialchars( $search, ENT_NOQUOTES, 'UTF-8', false );
		}
		$terms = get_terms( $args );
		$terms = is_array( $terms ) ? $terms : [];

		if ( count( $terms ) > $limit ) {
			$next  = $offset + $limit;
			$terms = array_slice( $terms, 0, $limit );
		}

		$ids = [];
		foreach ( $terms as $term ) {
			if ( ! is_object( $term ) ) {
				continue;
			}
			$id                  = (int) $term->term_id;
			$ids[]               = $id;
			$this->loaded[ $id ] = [ (string) $term->name, (int) $term->parent ];
		}

		return $ids;
	}

	/**
	 * Loads the ancestors of the categories of the call, one query per level.
	 */
	private function load_ancestors(): void {
		for ( $level = 0; $level < self::MAX_DEPTH; $level++ ) {
			$pending = [];
			foreach ( $this->loaded as $row ) {
				$parent = $row[1];
				if ( $parent > 0 && ! isset( $this->loaded[ $parent ] ) && ! isset( $this->missing[ $parent ] ) ) {
					$pending[ $parent ] = $parent;
				}
			}
			if ( [] === $pending ) {
				return;
			}
			$this->load_terms( 'product_cat', array_values( $pending ) );
		}
	}

	/**
	 * The items of a list of term ids, in the given order.
	 *
	 * @param string[] $values   Cleaned values.
	 * @param string   $taxonomy Taxonomy.
	 * @return array<int, array{value: string, name: string|null, path: string|null, exists: bool}>
	 */
	private function term_items( array $values, string $taxonomy ): array {
		$items = [];
		foreach ( $values as $value ) {
			$id = $this->is_id( $value ) ? (int) $value : 0;
			if ( 0 === $id || ! isset( $this->loaded[ $id ] ) ) {
				$items[] = $this->item( $value, null, null, false );
				continue;
			}
			$name    = wp_specialchars_decode( $this->loaded[ $id ][0], ENT_QUOTES );
			$items[] = $this->item( $value, $name, 'product_cat' === $taxonomy ? $this->path( $id ) : null, true );
		}

		return $items;
	}

	/**
	 * The path of a category: ancestors from the top, then its own name.
	 *
	 * @param int $id Term id.
	 */
	private function path( int $id ): string {
		$names     = [ wp_specialchars_decode( $this->loaded[ $id ][0], ENT_QUOTES ) ];
		$seen      = [ $id => true ];
		$parent    = $this->loaded[ $id ][1];
		$truncated = false;

		while ( $parent > 0 ) {
			if ( isset( $seen[ $parent ] ) || ! isset( $this->loaded[ $parent ] ) ) {
				$truncated = ! isset( $this->missing[ $parent ] );
				break;
			}
			$seen[ $parent ] = true;
			array_unshift( $names, wp_specialchars_decode( $this->loaded[ $parent ][0], ENT_QUOTES ) );
			$parent = $this->loaded[ $parent ][1];
		}

		return ( $truncated ? '… > ' : '' ) . implode( ' > ', $names );
	}

	/**
	 * The values an attribute setting accepts: value => name, in the form's order.
	 *
	 * @param string $setting Setting id.
	 * @return array<string, string>
	 */
	private function choices( string $setting ): array {
		$choices = Dicha_Skroutz_Feed_Attributes::labels();

		if ( in_array( $setting, [ 'manufacturer', 'title_attributes' ], true ) ) {
			foreach ( Dicha_Skroutz_Feed_Brands::choices() as $value => $name ) {
				$choices[ $value ] = $name;
			}
		}

		return $choices;
	}

	/**
	 * One page of the attribute choices after the search.
	 *
	 * @param array<string, string> $choices Value => name.
	 * @param string                $search  Search text.
	 * @param int                   $offset  Offset.
	 * @param int                   $limit   Page size.
	 * @param int|null              $next    Receives the next offset.
	 * @return array<int, array{value: string, name: string|null, path: string|null, exists: bool}>
	 */
	private function attribute_page( array $choices, string $search, int $offset, int $limit, &$next ): array {
		$next = null;
		if ( 0 === $limit ) {
			return [];
		}
		$found = [];
		foreach ( $choices as $value => $name ) {
			if ( '' === $search || $this->contains( (string) $value, $search ) || $this->contains( $name, $search ) ) {
				$found[ (string) $value ] = $name;
			}
		}

		$page = array_slice( $found, $offset, $limit, true );
		if ( count( $found ) > $offset + $limit ) {
			$next = $offset + $limit;
		}

		$items = [];
		foreach ( $page as $value => $name ) {
			$items[] = $this->item( (string) $value, $name, null, true );
		}

		return $items;
	}

	/**
	 * Case-insensitive contains.
	 *
	 * @param string $haystack Text.
	 * @param string $needle   Search.
	 */
	private function contains( string $haystack, string $needle ): bool {
		if ( function_exists( 'mb_stripos' ) ) {
			return false !== mb_stripos( $haystack, $needle, 0, 'UTF-8' );
		}

		return false !== stripos( $haystack, $needle );
	}

	/**
	 * The items of a list of attribute values.
	 *
	 * @param string[]              $values  Cleaned values.
	 * @param array<string, string> $choices Value => name.
	 * @return array<int, array{value: string, name: string|null, path: string|null, exists: bool}>
	 */
	private function attribute_items( array $values, array $choices ): array {
		$items = [];
		foreach ( $values as $value ) {
			$exists  = isset( $choices[ $value ] );
			$items[] = $this->item( $value, $exists ? $choices[ $value ] : null, null, $exists );
		}

		return $items;
	}

	/**
	 * One item of the output.
	 *
	 * @param string      $value  Value as stored.
	 * @param string|null $name   Name.
	 * @param string|null $path   Path.
	 * @param bool        $exists Whether it exists.
	 * @return array{value: string, name: string|null, path: string|null, exists: bool}
	 */
	private function item( string $value, ?string $name, ?string $path, bool $exists ): array {
		return [
			'value'  => $value,
			'name'   => $name,
			'path'   => $path,
			'exists' => $exists,
		];
	}
}
