<?php
/**
 * Feed scenario suite (spec 018): resolves the placeholders of an expectation and compares it with the result.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placeholders `{id:<name>}`, `{term:<name>}`, `{link:<name>}`, `{plink:<name>}` (the link without its #fragment), `{qarg:<taxonomy>=<term>}`, `{rawarg:...}` and `{uploads}`, and the differences
 * between an expectation and what the generation produced, as lines for the report.
 */
class Dicha_Skroutz_Feed_Suite_Compare {

	/**
	 * The fixtures of the running scenario.
	 *
	 * @var Dicha_Skroutz_Feed_Suite_Fixtures
	 */
	private Dicha_Skroutz_Feed_Suite_Fixtures $fixtures;

	/**
	 * Constructor.
	 *
	 * @param Dicha_Skroutz_Feed_Suite_Fixtures $fixtures The fixtures.
	 */
	public function __construct( Dicha_Skroutz_Feed_Suite_Fixtures $fixtures ) {
		$this->fixtures = $fixtures;
	}

	/**
	 * Replaces the placeholders in every string (and array key) of a value.
	 *
	 * @param mixed $value Text, or a list of any depth.
	 *
	 * @return mixed
	 */
	public function resolve( $value ) {
		if ( is_array( $value ) ) {
			$resolved = [];

			foreach ( $value as $key => $item ) {
				$resolved[ is_string( $key ) ? $this->resolve( $key ) : $key ] = $this->resolve( $item );
			}

			return $resolved;
		}

		if ( ! is_string( $value ) || false === strpos( $value, '{' ) ) {
			return $value;
		}

		return (string) preg_replace_callback(
			'/\{(id|term|link|plink|qarg|rawarg):([^}]+)\}|\{uploads\}/',
			function ( array $match ): string {
				if ( ! isset( $match[1] ) ) {
					return (string) wp_upload_dir()['baseurl'];
				}

				if ( 'term' === $match[1] ) {
					return (string) $this->fixtures->term_id( $match[2] );
				}

				if ( 'qarg' === $match[1] || 'rawarg' === $match[1] ) {
					return $this->query_argument( $match[2], 'rawarg' === $match[1] );
				}

				$id = $this->fixtures->id( $match[2] );

				if ( 'plink' === $match[1] ) {
					return (string) strtok( (string) get_permalink( $id ), '#' );
				}

				return 'link' === $match[1] ? (string) get_permalink( $id ) : (string) $id;
			},
			$value
		);
	}

	/**
	 * A variation's query argument as WooCommerce writes it into the variation's link (key and value URL-encoded,
	 * the key sanitized): `{qarg:pa_dcs-colour=Red}` is `attribute_pa_dcs-colour=dcs-red`. `{rawarg:...}` is the
	 * same argument after add_query_arg() has decoded its key (a link rewritten by remove_query_arg()).
	 *
	 * @param string $definition Taxonomy, "=", the term name.
	 * @param bool   $raw_key    If the key stays as the taxonomy is written.
	 *
	 * @return string
	 */
	private function query_argument( string $definition, bool $raw_key ): string {
		[ $taxonomy, $term_name ] = explode( '=', $definition, 2 );

		$term = get_term( $this->fixtures->term_id( $term_name ), $taxonomy );

		// A site's sanitize_title callbacks (R38) may have changed the taxonomy name the fixture got.
		if ( ! $term instanceof WP_Term ) {
			$term = get_term( $this->fixtures->term_id( $term_name ), wc_sanitize_taxonomy_name( $taxonomy ) );
		}
		$key  = $raw_key ? 'attribute_' . $taxonomy : urlencode( 'attribute_' . sanitize_title( $taxonomy ) );

		return $key . '=' . urlencode( $term instanceof WP_Term ? $term->slug : '' );
	}

	/**
	 * The differences between the expected products and the written ones (empty when equal).
	 *
	 * @param array $expected The expected products (placeholders resolved).
	 * @param array $actual   Xml::products() of the document.
	 *
	 * @return string[]
	 */
	public function products( array $expected, array $actual ): array {
		$lines = [];

		if ( count( $expected ) !== count( $actual ) ) {
			$lines[] = 'expected ' . count( $expected ) . ' products, the feed has ' . count( $actual ) . ' (ids: ' . implode( ', ', array_map( [ $this, 'product_id' ], $actual ) ) . ')';
		}

		foreach ( $expected as $index => $expected_product ) {
			if ( ! isset( $actual[ $index ] ) ) {
				$lines[] = 'product #' . $index . ' (id ' . $this->product_id( $expected_product ) . ') is missing';
				continue;
			}

			$lines = array_merge( $lines, $this->product( $index, $expected_product, $actual[ $index ] ) );
		}

		foreach ( array_slice( $actual, count( $expected ) ) as $index => $extra ) {
			$lines[] = 'product #' . ( count( $expected ) + $index ) . ' (id ' . $this->product_id( $extra ) . ') is extra';
		}

		return $lines;
	}

	/**
	 * The differences of one product, as expected / actual lines.
	 *
	 * @param int   $index    The position in the feed.
	 * @param array $expected The expected pairs.
	 * @param array $actual   The written pairs.
	 *
	 * @return string[]
	 */
	private function product( int $index, array $expected, array $actual ): array {
		$expected_lines = $this->flatten( $expected );
		$actual_lines   = $this->flatten( $actual );
		$missing        = $this->subtract( $expected_lines, $actual_lines );
		$extra          = $this->subtract( $actual_lines, $expected_lines );
		$label          = 'product #' . $index . ' (id ' . $this->product_id( $actual ) . ')';
		$lines          = [];

		foreach ( $missing as $line ) {
			$lines[] = $label . ' expected: ' . $line;
		}

		foreach ( $extra as $line ) {
			$lines[] = $label . ' actual:   ' . $line;
		}

		if ( [] === $lines && $expected_lines !== $actual_lines ) {
			$lines[] = $label . ' has the nodes in another order than expected';
		}

		return $lines;
	}

	/**
	 * The differences between the expected errors and the recorded ones: key => node => code.
	 *
	 * @param array $expected Expected, placeholders resolved.
	 * @param array $actual   The `errors` of the preview.
	 *
	 * @return string[]
	 */
	public function errors( array $expected, array $actual ): array {
		$actual_codes = [];

		foreach ( $actual as $key => $entry ) {
			foreach ( (array) ( $entry['errors'] ?? [] ) as $node => $error ) {
				$actual_codes[ $key . ' ' . $node ] = is_wp_error( $error ) ? (string) $error->get_error_code() : 'not an error';
			}
		}

		$expected_codes = [];

		foreach ( $expected as $key => $nodes ) {
			foreach ( (array) $nodes as $node => $code ) {
				$expected_codes[ $key . ' ' . $node ] = (string) $code;
			}
		}

		$lines = [];

		foreach ( $expected_codes as $where => $code ) {
			if ( ! isset( $actual_codes[ $where ] ) ) {
				$lines[] = 'error expected: ' . $where . ' ' . $code . ', none recorded';
			} elseif ( $actual_codes[ $where ] !== $code ) {
				$lines[] = 'error ' . $where . ': expected ' . $code . ', actual ' . $actual_codes[ $where ];
			}
		}

		foreach ( array_diff_key( $actual_codes, $expected_codes ) as $where => $code ) {
			$lines[] = 'error not expected: ' . $where . ' ' . $code;
		}

		return $lines;
	}

	/**
	 * The differences between the expected ids that the query returns and the actual ones.
	 *
	 * @param int[] $expected The ids.
	 * @param int[] $actual   The ids of the preview.
	 *
	 * @return string[]
	 */
	public function in_query( array $expected, array $actual ): array {
		sort( $expected );

		return array_map( 'intval', $actual ) === $expected ? [] : [ 'in_query expected [' . implode( ', ', $expected ) . '], actual [' . implode( ', ', $actual ) . ']' ];
	}

	/**
	 * The id node of a product.
	 *
	 * @param array $pairs The product's pairs.
	 *
	 * @return string
	 */
	private function product_id( array $pairs ): string {
		foreach ( $pairs as $pair ) {
			if ( 'id' === $pair[0] ) {
				return (string) $pair[1];
			}
		}

		return '?';
	}

	/**
	 * A list of pairs as one line per node, nested nodes with their position.
	 *
	 * @param array  $pairs  The [ node, text ] pairs.
	 * @param string $prefix The path so far.
	 *
	 * @return string[]
	 */
	private function flatten( array $pairs, string $prefix = '' ): array {
		$lines = [];

		foreach ( $pairs as $pair ) {
			[ $name, $value ] = $pair;

			if ( 'variations' === $name && is_array( $value ) ) {
				foreach ( $value as $position => $variation ) {
					$lines = array_merge( $lines, $this->flatten( (array) $variation, $prefix . 'variations[' . $position . '].' ) );
				}
			} elseif ( is_array( $value ) ) {
				$lines = array_merge( $lines, $this->flatten( $value, $prefix . $name . '.' ) );
			} else {
				$lines[] = $prefix . $name . ' = ' . $value;
			}
		}

		return $lines;
	}

	/**
	 * The lines of the first list that the second does not hold (a line twice must be twice).
	 *
	 * @param string[] $from The lines to keep.
	 * @param string[] $take The lines to take away.
	 *
	 * @return string[]
	 */
	private function subtract( array $from, array $take ): array {
		foreach ( $take as $line ) {
			$position = array_search( $line, $from, true );

			if ( false !== $position ) {
				unset( $from[ $position ] );
			}
		}

		return array_values( $from );
	}
}
