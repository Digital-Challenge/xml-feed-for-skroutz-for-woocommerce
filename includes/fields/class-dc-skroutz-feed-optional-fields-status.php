<?php
/**
 * The status check of the six optional fields (spec 014).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells which optional fields are used and what is wrong with their sources. Reads only.
 */
class Dicha_Skroutz_Feed_Optional_Fields_Status {

	/**
	 * Field => the English name the agent status shows.
	 */
	const NAMES = [
		'season'            => 'Season',
		'size_fit'          => 'Size Fit',
		'author'            => 'Author',
		'country_of_origin' => 'Country of Origin',
		'outlet'            => 'Outlet',
		'expiration_date'   => 'Expiration Date',
	];

	/**
	 * The state and message of the fields.
	 *
	 * @param array<string, array{source: string, attribute: string, meta_key: string, text: string, tag?: string}> $configs The sanitized configs by field.
	 * @param string[]                                                                                              $specifications The chosen Specifications attribute slugs (spec 016).
	 * @return array{state: string, message: string}
	 */
	public static function check( array $configs, array $specifications = [] ): array {
		$used    = [];
		$problem = [];

		foreach ( self::NAMES as $field => $name ) {
			$config = $configs[ $field ] ?? null;
			if ( null === $config || '' === $config['source'] ) {
				continue;
			}

			if ( 'attribute' === $config['source'] ) {
				$detail = 'the attribute ' . $config['attribute'];
				$wrong  = '' === $config['attribute'] || ! taxonomy_exists( Dicha_Skroutz_Feed_Attributes::taxonomy( $config['attribute'] ) );
				$issue  = '' === $config['attribute'] ? 'no attribute is chosen.' : 'the attribute ' . $config['attribute'] . ' does not exist.';
			} elseif ( 'meta' === $config['source'] ) {
				$detail = 'the custom field ' . $config['meta_key'];
				$wrong  = '' === $config['meta_key'];
				$issue  = 'no custom field is named.';
			} elseif ( 'tag' === $config['source'] ) {
				$tag    = $config['tag'] ?? '';
				$detail = 'the product tag ' . $tag;
				$wrong  = '' === $tag || ! self::tag_exists( (int) $tag );
				$issue  = '' === $tag ? 'no tag is chosen.' : 'the product tag ' . $tag . ' does not exist.';
			} elseif ( 'plugin_field' === $config['source'] ) {
				$detail = 'the field on the product page';
				$wrong  = false;
				$issue  = '';
			} else {
				$detail = 'a fixed text';
				$wrong  = '' === $config['text'];
				$issue  = 'the fixed text is empty.';
			}

			$used[] = $name . ' (' . $detail . ')';
			if ( $wrong ) {
				$problem[] = $name . ': ' . $issue;
			}
		}

		if ( [] !== $specifications ) {
			$count  = count( $specifications );
			$used[] = 'Specifications (' . $count . ' ' . ( 1 === $count ? 'attribute' : 'attributes' ) . ')';
			$gone   = [];
			foreach ( $specifications as $slug ) {
				$taxonomy = Dicha_Skroutz_Feed_Attributes::taxonomy( $slug );
				if ( ! taxonomy_exists( $taxonomy ) ) {
					$gone[] = $slug;
				}
			}
			if ( [] !== $gone ) {
				$named     = array_slice( $gone, 0, 10 );
				$more      = count( $gone ) - count( $named );
				$list      = implode( ', ', $named ) . ( $more > 0 ? ' and ' . $more . ' more' : '' );
				$problem[] = 'Specifications: the ' . ( 1 === count( $gone ) ? 'attribute ' . $list . ' does' : 'attributes ' . $list . ' do' ) . ' not exist.';
			}
		}

		if ( [] === $used ) {
			return [
				'state'   => 'off',
				'message' => 'No optional field is used.',
			];
		}
		if ( [] !== $problem ) {
			return [
				'state'   => 'attention',
				'message' => implode( ' ', $problem ),
			];
		}

		return [
			'state'   => 'ok',
			'message' => 'In use: ' . implode( ', ', $used ) . '.',
		];
	}

	/**
	 * Whether the id is a product tag.
	 *
	 * @param int $id Term id.
	 */
	private static function tag_exists( int $id ): bool {
		if ( $id <= 0 ) {
			return false;
		}
		$term = get_term( $id, 'product_tag' );

		return $term instanceof WP_Term;
	}
}
