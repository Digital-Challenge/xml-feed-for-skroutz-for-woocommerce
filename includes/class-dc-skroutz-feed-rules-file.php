<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the shipped Skroutz rules file (includes/reference/skroutz-feed-rules.md) into sections.
 */
class Dicha_Skroutz_Feed_Rules_File {

	/**
	 * The parsed file, read once per request.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Splits the markdown into its header and its sections.
	 *
	 * @param string $markdown The rules file text.
	 *
	 * @return array { header: string, sections: array<string, array{id: string, title: string, text: string}> }
	 */
	public static function parse( string $markdown ): array {
		$parts = preg_split( '/^## (.+?) \{#([a-z0-9_]+)\}[ \t]*$/m', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE );
		$parts = false === $parts ? [ $markdown ] : $parts;

		$result = [
			'header'   => trim( (string) $parts[0] ),
			'sections' => [],
		];

		$count = count( $parts );
		for ( $i = 1; $i + 2 < $count; $i += 3 ) {
			$id = $parts[ $i + 1 ];
			if ( isset( $result['sections'][ $id ] ) ) {
				continue;
			}
			$result['sections'][ $id ] = [
				'id'    => $id,
				'title' => $parts[ $i ],
				'text'  => trim( $parts[ $i + 2 ] ),
			];
		}

		return $result;
	}

	/**
	 * Returns the header and the sections asked for (every section when no ids are given).
	 *
	 * @param array $ids Section ids; values that are not strings are dropped.
	 *
	 * @return array|WP_Error { header, sections: [ { id, title, text } ], available_sections: [ { id, title } ], unknown_sections: [] }
	 */
	public function sections( array $ids = [] ) {
		if ( null === self::$cache ) {
			$markdown = false;
			if ( is_readable( plugin_dir_path( __FILE__ ) . 'reference/skroutz-feed-rules.md' ) ) {
				$markdown = file_get_contents( plugin_dir_path( __FILE__ ) . 'reference/skroutz-feed-rules.md' );
			}
			if ( ! is_string( $markdown ) || '' === trim( $markdown ) ) {
				return new WP_Error(
					'dicha_skroutz_feed_rules_unavailable',
					'The Skroutz rules file is missing or empty.',
					[ 'status' => 500 ]
				);
			}
			self::$cache = self::parse( $markdown );
		}

		$parsed    = self::$cache;
		$available = [];
		foreach ( $parsed['sections'] as $section ) {
			$available[] = [
				'id'    => $section['id'],
				'title' => $section['title'],
			];
		}

		$wanted = [];
		foreach ( $ids as $id ) {
			if ( is_string( $id ) ) {
				$wanted[] = sanitize_key( $id );
			}
		}
		$wanted = array_values( array_unique( $wanted ) );

		if ( [] === $wanted ) {
			$sections = array_values( $parsed['sections'] );
			$unknown  = [];
		} else {
			$sections = [];
			foreach ( $parsed['sections'] as $section_id => $section ) {
				if ( in_array( $section_id, $wanted, true ) ) {
					$sections[] = $section;
				}
			}
			$unknown = array_values( array_diff( $wanted, array_keys( $parsed['sections'] ) ) );
		}

		return [
			'header'             => $parsed['header'],
			'sections'           => $sections,
			'available_sections' => $available,
			'unknown_sections'   => $unknown,
		];
	}
}
