<?php
/**
 * Scan of the feed's products for missing data (spec 009).
 *
 * @package Xml_Feed_For_Skroutz_For_Woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists, a window of products per call, the products that lack an EAN, image, category or price.
 *
 * The gaps come from the creator's own build (Dicha_Skroutz_Feed_Creator::preview_products()) and the
 * rules of Dicha_Skroutz_Feed_Node_Warnings. Nothing is written.
 */
class Dicha_Skroutz_Feed_Missing_Data {

	/**
	 * The fields a scan checks.
	 */
	const FIELDS = [ 'ean', 'image', 'category', 'price' ];

	/**
	 * Feed field of a rule hit => scan field.
	 */
	const HIT_FIELDS = [
		'ean'                      => 'ean',
		'variations.ean'           => 'ean',
		'image'                    => 'image',
		'category'                 => 'category',
		'price_with_vat'           => 'price',
		'variations.price_with_vat' => 'price',
	];

	/**
	 * Scan field => section of get-skroutz-feed-rules.
	 */
	const SECTIONS = [
		'ean'      => 'ean',
		'image'    => 'image_link',
		'category' => 'category_name',
		'price'    => 'price',
	];

	/**
	 * The window of products.
	 *
	 * @var Dicha_Skroutz_Feed_Scan_Window
	 */
	private $window;

	/**
	 * The creator, or null to create one for the feed type "skroutz".
	 *
	 * @var Dicha_Skroutz_Feed_Creator|null
	 */
	private $creator;

	/**
	 * @param Dicha_Skroutz_Feed_Scan_Window|null $window  The window (tests), or null.
	 * @param Dicha_Skroutz_Feed_Creator|null     $creator The creator (tests), or null.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Scan_Window $window = null, ?Dicha_Skroutz_Feed_Creator $creator = null ) {
		$this->window  = $window ? $window : new Dicha_Skroutz_Feed_Scan_Window();
		$this->creator = $creator;
	}

	/**
	 * Scans one window of products.
	 *
	 * @param int  $after_id           Products with an id above this are read.
	 * @param int  $limit              Most products read (1 to Dicha_Skroutz_Feed_Scan_Window::MAX_LIMIT).
	 * @param bool $include_invalid    Also report values that break an objective rule.
	 * @param bool $include_image_size Also report main images under 1000 px.
	 *
	 * @return array|WP_Error The result of spec 009 requirement 10, or the creator's error.
	 */
	public function scan( int $after_id, int $limit, bool $include_invalid, bool $include_image_size ) {
		$after_id = max( 0, $after_id );
		$limit    = min( Dicha_Skroutz_Feed_Scan_Window::MAX_LIMIT, max( 1, $limit ) );

		$unavailable = Dicha_Skroutz_Feed_Creator::preview_unavailable();
		if ( $unavailable ) {
			return $unavailable;
		}

		$candidates = $this->window->candidates( $after_id, $limit );
		$selected   = Dicha_Skroutz_Feed_Scan_Window::select( $candidates, $this->window->child_counts( $candidates ), count( $candidates ) >= $limit );
		$build      = $selected['build'];
		$children   = $build ? $this->window->children( $build ) : [];
		$image_ids  = $build ? $this->window->prime( $build, array_keys( $children ) ) : [];
		$sizes      = Dicha_Skroutz_Feed_Node_Warnings::image_sizes( $image_ids );

		$owners = [];
		$info   = [];
		foreach ( $build as $id ) {
			$owners[ $id ] = $id;
			$info[ $id ]   = [
				'name' => (string) get_post_field( 'post_title', $id, 'raw' ),
				'type' => (string) WC_Product_Factory::get_product_type( $id ),
			];
		}
		$no_price = [];
		foreach ( $children as $child_id => $parent_id ) {
			$owners[ $child_id ] = $parent_id;
			if ( 'publish' === get_post_field( 'post_status', $child_id ) && '' === get_post_meta( $child_id, '_price', true ) ) {
				$no_price[] = $child_id;
			}
		}

		$preview = [
			'in_query' => [],
			'nodes'    => [],
			'errors'   => [],
		];
		if ( $build ) {
			$creator = $this->creator ? $this->creator : new Dicha_Skroutz_Feed_Creator( 'skroutz' );
			$preview = $creator->preview_products( $build );
			if ( is_wp_error( $preview ) ) {
				return $preview;
			}
		}

		$found   = $this->problems( $preview, $owners, $no_price, $sizes, $include_invalid, $include_image_size );
		$in_feed = [];
		foreach ( array_keys( (array) $preview['nodes'] ) as $key ) {
			$in_feed[ (int) $this->owner( $key, $owners ) ] = true;
		}

		$products = [];
		$counts   = array_fill_keys( self::FIELDS, 0 );
		$in_query = array_map( 'intval', (array) $preview['in_query'] );
		sort( $in_query );
		foreach ( $in_query as $id ) {
			if ( empty( $found['by_product'][ $id ] ) ) {
				continue;
			}
			$fields = [];
			foreach ( $found['by_product'][ $id ] as $group ) {
				$fields[ $group['field'] ] = true;
			}
			foreach ( array_keys( $fields ) as $field ) {
				++$counts[ $field ];
			}
			$products[] = [
				'product_id' => $id,
				'name'       => $info[ $id ]['name'] ?? '',
				'type'       => $info[ $id ]['type'] ?? '',
				'edit_url'   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
				'in_feed'    => isset( $in_feed[ $id ] ),
				'problems'   => $found['by_product'][ $id ],
			];
		}

		return [
			'products'           => $products,
			'counts'             => $counts,
			'scanned'            => [
				'products'      => count( $build ) + count( $selected['too_large'] ),
				'in_feed_query' => count( $in_query ),
				'variations'    => count( $children ),
				'too_large'     => $selected['too_large'],
				'unmatched'     => $found['unmatched'],
			],
			'include_invalid'    => $include_invalid,
			'include_image_size' => $include_image_size,
			'after_id'           => $after_id,
			'next_cursor'        => $selected['next_cursor'],
			'done'               => null === $selected['next_cursor'],
			'computed_at'        => gmdate( 'c' ),
			'last_generation'    => Dicha_Skroutz_Feed_Last_Run::iso(),
		];
	}

	/**
	 * The grouped problems of the products of a preview.
	 *
	 * @param array $preview            { in_query, nodes, errors } of the creator.
	 * @param array $owners             Built product id => itself, variation id => its parent.
	 * @param int[] $no_price           Published variations without a price.
	 * @param array $image_sizes        url => { width, height, mime }.
	 * @param bool  $include_invalid    Report invalid values.
	 * @param bool  $include_image_size Report small images.
	 *
	 * @return array{by_product: array<int,array>, unmatched: int}
	 */
	public function problems( array $preview, array $owners, array $no_price, array $image_sizes, bool $include_invalid, bool $include_image_size ): array {
		$in_query  = array_flip( array_map( 'intval', (array) ( $preview['in_query'] ?? [] ) ) );
		$checker   = new Dicha_Skroutz_Feed_Node_Warnings();
		$hits      = [];
		$has_entry = [];
		$unmatched = 0;

		foreach ( (array) ( $preview['nodes'] ?? [] ) as $key => $node ) {
			$owner = $this->owner( $key, $owners );
			if ( null === $owner || ! is_array( $node ) ) {
				++$unmatched;
				continue;
			}
			if ( ! isset( $in_query[ $owner ] ) ) {
				continue;
			}
			$has_entry[ $owner ] = true;
			foreach ( $checker->check_node( $node, $image_sizes ) as $hit ) {
				$field = self::HIT_FIELDS[ $hit['field'] ] ?? null;
				$code  = $this->code( (string) $hit['rule'], $include_invalid, $include_image_size );
				if ( null === $field || null === $code ) {
					continue;
				}
				$hits[ $owner ][] = $this->hit( $field, $code, $hit['section'], $hit['rule'], null, true, (string) $hit['id'], 'missing' === $code ? null : (string) $hit['value'] );
			}
		}

		foreach ( (array) ( $preview['errors'] ?? [] ) as $key => $item ) {
			$owner = $this->owner( $key, $owners );
			if ( null === $owner ) {
				++$unmatched;
				continue;
			}
			if ( ! isset( $in_query[ $owner ] ) ) {
				continue;
			}
			$has_entry[ $owner ] = true;
			foreach ( (array) ( is_array( $item ) ? ( $item['errors'] ?? [] ) : [] ) as $error ) {
				$feed_code = $error instanceof WP_Error ? (string) $error->get_error_code() : '';
				$field = Dicha_Skroutz_Feed_Feed_Codes::missing_field( $feed_code );
				if ( null !== $field ) {
					$hits[ $owner ][] = $this->hit( $field, 'missing', self::SECTIONS[ $field ], null, $feed_code, false, (string) $key, null );
				}
			}
		}

		foreach ( $no_price as $variation_id ) {
			$owner = $owners[ $variation_id ] ?? null;
			if ( null !== $owner && isset( $has_entry[ $owner ] ) ) {
				$hits[ $owner ][] = $this->hit( 'price', 'missing', self::SECTIONS['price'], null, null, false, (string) $variation_id, null );
			}
		}

		$by_product = [];
		foreach ( $hits as $product_id => $list ) {
			$by_product[ $product_id ] = $this->groups( $list );
		}

		return [
			'by_product' => $by_product,
			'unmatched'  => $unmatched,
		];
	}

	/**
	 * The built product a key belongs to: the part before the first "-" as an int, in $owners.
	 *
	 * @param int|string $key    Key of a node or error item.
	 * @param array      $owners Built product id => itself, variation id => its parent.
	 */
	private function owner( $key, array $owners ): ?int {
		$id = (int) strtok( (string) $key, '-' );

		return isset( $owners[ $id ] ) ? (int) $owners[ $id ] : null;
	}

	/**
	 * The code of a rule hit, or null when the call does not ask for it.
	 */
	private function code( string $rule, bool $include_invalid, bool $include_image_size ): ?string {
		if ( '.required' === substr( $rule, -9 ) ) {
			return 'missing';
		}
		if ( 'image_link.min_size' === $rule ) {
			return $include_image_size ? 'image_too_small' : null;
		}

		return $include_invalid ? 'invalid' : null;
	}

	/**
	 * One hit of a product.
	 *
	 * @param mixed $value The value shown.
	 */
	private function hit( string $field, string $code, string $section, ?string $rule, ?string $feed_code, bool $in_feed, string $id, $value ): array {
		return [
			'field'     => $field,
			'code'      => $code,
			'section'   => $section,
			'rule'      => $rule,
			'feed_code' => $feed_code,
			'in_feed'   => $in_feed,
			'id'        => $id,
			'value'     => $value,
		];
	}

	/**
	 * Groups the hits of a product by field, code, rule, feed code and in_feed, in first-hit order.
	 *
	 * @param array[] $hits Hits of one product.
	 *
	 * @return array[]
	 */
	private function groups( array $hits ): array {
		$groups = [];
		foreach ( $hits as $hit ) {
			$key = implode( '|', [ $hit['field'], $hit['code'], (string) $hit['rule'], (string) $hit['feed_code'], $hit['in_feed'] ? '1' : '0' ] );
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = [
					'field'     => $hit['field'],
					'code'      => $hit['code'],
					'section'   => $hit['section'],
					'rule'      => $hit['rule'],
					'feed_code' => $hit['feed_code'],
					'in_feed'   => $hit['in_feed'],
					'count'     => 0,
					'ids'       => [],
					'value'     => $hit['value'],
				];
			}
			++$groups[ $key ]['count'];
			if ( count( $groups[ $key ]['ids'] ) < Dicha_Skroutz_Feed_Node_Warnings::MAX_IDS && ! in_array( $hit['id'], $groups[ $key ]['ids'], true ) ) {
				$groups[ $key ]['ids'][] = $hit['id'];
			}
		}

		return array_values( $groups );
	}
}
