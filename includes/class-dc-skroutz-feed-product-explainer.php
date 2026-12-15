<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Explains why one product is or is not in the Skroutz feed (spec 006).
 *
 * It reads the checks first and the entry (the creator's preview) after them, because the preview empties
 * the caches. The entry decides in or out; the checks and the skipped items only explain it.
 */
class Dicha_Skroutz_Feed_Product_Explainer {

	const MAX_REASONS = 30;

	/**
	 * Check ids and the reason codes they give (stock_status is decided by the stock status).
	 */
	const CHECK_CODES = [
		'type'                => 'type_not_supported',
		'status'              => 'not_published',
		'catalog_visibility'  => 'hidden_from_catalog',
		'password'            => 'password_protected',
		'virtual'             => 'virtual',
		'downloadable'        => 'downloadable',
		'category_filter'     => 'category_filter',
		'tag_filter'          => 'tag_filter',
		'variation_status'    => 'variation_disabled',
		'variation_price'     => 'variation_no_price',
		'variation_stock'     => 'variation_out_of_stock',
		'variation_any_value' => 'variation_any_size_or_color',
		'variation_filter'    => 'variation_excluded_by_filter',
	];

	/**
	 * The filter that decides, for the reasons whose fix is in code.
	 */
	const FILTERS = [
		'excluded_by_query_filter'     => 'dicha_skroutz_feed_product_query_args',
		'excluded_by_product_filter'   => 'dicha_skroutz_feed_exclude_product_from_xml',
		'variation_excluded_by_filter' => 'dicha_skroutz_feed_exclude_variation_from_xml',
	];

	/**
	 * The preview of one product.
	 *
	 * @var Dicha_Skroutz_Feed_Product_Entry
	 */
	private $entry;

	/**
	 * The checks.
	 *
	 * @var Dicha_Skroutz_Feed_Product_Checks
	 */
	private $checks;

	/**
	 * @param Dicha_Skroutz_Feed_Product_Entry|null  $entry  The entry, or null for the real one.
	 * @param Dicha_Skroutz_Feed_Product_Checks|null $checks The checks, or null for the real ones.
	 */
	public function __construct( ?Dicha_Skroutz_Feed_Product_Entry $entry = null, ?Dicha_Skroutz_Feed_Product_Checks $checks = null ) {
		$this->entry  = $entry ? $entry : new Dicha_Skroutz_Feed_Product_Entry();
		$this->checks = $checks ? $checks : Dicha_Skroutz_Feed_Product_Checks::for_feed( 'skroutz' );
	}

	/**
	 * Explains one product or variation.
	 *
	 * @param int $product_id The product or variation id.
	 *
	 * @return array|WP_Error The explanation (requirement 12), or the entry's error unchanged.
	 */
	public function explain( int $product_id ) {

		$product   = wc_get_product( $product_id );
		$root      = $product;
		$checks    = [];
		$price     = [];
		$available = [];

		if ( $product instanceof WC_Product ) {
			if ( $product->get_parent_id() > 0 ) {
				$root = wc_get_product( $product->get_parent_id() );
			}

			if ( $root instanceof WC_Product ) {
				$checks = $this->checks->product_checks( $root );

				if ( $product instanceof WC_Product_Variation && $root instanceof WC_Product_Variable ) {
					$checks = array_merge( $checks, $this->checks->variation_checks( $product, $root ) );
				}

				$price     = $this->checks->price( $product );
				$available = $this->checks->availability( $product );
			}
		}

		$entry = $this->entry->for_product( $product_id );

		if ( is_wp_error( $entry ) ) {
			return $entry;
		}

		$node     = $this->feed_node( $entry );
		$compare  = null !== $node && ( 'variable' !== $entry['type'] || $entry['parent_id'] );
		$feed_pr  = $compare ? ( $node['price_with_vat'] ?? null ) : null;
		$computed = $price['computed'] ?? null;
		$edit_id  = $entry['parent_id'] ? (int) $entry['parent_id'] : (int) $entry['product_id'];
		$modified = $product instanceof WC_Product ? $product->get_date_modified() : null;
		$last_run = (int) get_option( 'dicha_skroutz_feed_last_run', 0 );

		// The amounts are compared as numbers: the checks write "10", the feed may write "10.00".
		$price['feed_price']            = $feed_pr;
		$price['changed_by_filter']     = null !== $feed_pr && null !== $computed && round( (float) $feed_pr, 2 ) !== round( (float) $computed, 2 );
		$available['feed_availability'] = null === $node ? null : ( $node['availability'] ?? null );

		return [
			'product_id'                    => (int) $entry['product_id'],
			'parent_id'                     => $entry['parent_id'],
			'type'                          => $entry['type'],
			'name'                          => $entry['name'],
			'in_feed'                       => $entry['in_feed'],
			'last_generation'               => $entry['last_generation'],
			'edit_url'                      => $this->product_url( $edit_id ),
			'verdict'                       => $this->verdict( $entry ),
			'reasons'                       => array_slice( $this->reasons( $entry, $checks, $root, $available, $edit_id ), 0, self::MAX_REASONS ),
			'warnings'                      => (array) ( $entry['warnings'] ?? [] ),
			'specifications'                => $this->feed_specifications( $entry ),
			'checks'                        => $checks,
			'price'                         => $price,
			'availability'                  => $available,
			'feed_quantity'                 => null === $node ? null : ( $node['quantity'] ?? null ),
			'changed_since_last_generation' => $last_run > 0 && null !== $modified && $modified->getTimestamp() > $last_run,
		];
	}

	/**
	 * The verdict: in, out, or (a variable product with nodes and skipped items) partly in.
	 *
	 * @param array $entry The entry.
	 *
	 * @return string
	 */
	private function verdict( array $entry ): string {

		if ( ! $entry['in_feed'] ) {
			return 'not_in_feed';
		}

		return 'variable' === $entry['type'] && ! empty( $entry['skipped'] ) ? 'partly_in_feed' : 'in_feed';
	}

	/**
	 * The node, or the variations[] item, that the feed holds for the product asked.
	 *
	 * @param array $entry The entry.
	 *
	 * @return array|null
	 */
	private function feed_node( array $entry ): ?array {

		$entries = (array) $entry['entries'];

		if ( ! $entry['parent_id'] ) {
			return isset( $entries[0] ) && is_array( $entries[0] ) ? $entries[0] : null;
		}

		foreach ( $entries as $node ) {
			if ( isset( $node['id'] ) && (int) $node['id'] === (int) $entry['product_id'] ) {
				return $node;
			}

			foreach ( (array) ( $node['variations'] ?? [] ) as $variation ) {
				if ( isset( $variation['variationid'] ) && (int) $variation['variationid'] === (int) $entry['product_id'] ) {
					return $variation;
				}
			}
		}

		return null;
	}

	/**
	 * The specifications node (label => value) of the entry that holds the product asked, or null when it has none.
	 *
	 * @param array $entry The entry.
	 *
	 * @return array|null
	 */
	private function feed_specifications( array $entry ): ?array {

		$entries = (array) $entry['entries'];

		if ( ! $entry['parent_id'] ) {
			$entries = array_slice( $entries, 0, 1 );
		}

		foreach ( $entries as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			$holds = ! $entry['parent_id'] || ( isset( $node['id'] ) && (int) $node['id'] === (int) $entry['product_id'] );
			foreach ( (array) ( $node['variations'] ?? [] ) as $variation ) {
				if ( isset( $variation['variationid'] ) && (int) $variation['variationid'] === (int) $entry['product_id'] ) {
					$holds = true;
				}
			}

			if ( $holds ) {
				return ! empty( $node['specifications'] ) && is_array( $node['specifications'] ) ? $node['specifications'] : null;
			}
		}

		return null;
	}

	/**
	 * The reasons, in the order of requirement 13.
	 *
	 * @param array           $entry     The entry.
	 * @param array           $checks    The checks (product, then variation).
	 * @param WC_Product|bool $root      The simple product or the parent.
	 * @param array           $available The availability of the product asked.
	 * @param int             $edit_id   The id of the product edit screen.
	 *
	 * @return array[]
	 */
	private function reasons( array $entry, array $checks, $root, array $available, int $edit_id ): array {

		$reasons      = [];
		$is_variation = (bool) $entry['parent_id'];

		if ( ! $entry['in_query'] ) {
			$on_backorder = $root instanceof WC_Product && 'onbackorder' === $root->get_stock_status();

			foreach ( $checks as $check ) {
				if ( ! $check['pass'] && 0 !== strpos( $check['id'], 'variation_' ) ) {
					$code      = 'stock_status' === $check['id'] ? ( $on_backorder ? 'backorder_excluded' : 'out_of_stock' ) : self::CHECK_CODES[ $check['id'] ];
					$reasons[] = $this->reason( $code, '', $edit_id );
				}
			}

			return $reasons ? $reasons : [ $this->reason( 'excluded_by_query_filter', '', $edit_id ) ];
		}

		if ( 0 === (int) $entry['product_entries_count'] && empty( $entry['skipped'] ) ) {
			return [ $this->reason( 'excluded_by_product_filter', '', $edit_id ) ];
		}

		$items = (array) $entry['skipped'];

		if ( $is_variation ) {
			$own = array_filter( $items, fn( $item ) => (int) $item['id'] === (int) $entry['product_id'] );

			// Whole product out (for example 80-1, keyed by the parent): its items explain the variation.
			$items = ! $own && 0 === (int) $entry['product_entries_count'] ? $items : $own;
		}

		$reasons = $this->item_reasons( $items, $edit_id, 'default_setting' === ( $available['source'] ?? '' ) );

		if ( $is_variation && ! $entry['in_feed'] ) {
			foreach ( $checks as $check ) {
				if ( ! $check['pass'] && 0 === strpos( $check['id'], 'variation_' ) ) {
					$reasons[] = $this->reason( self::CHECK_CODES[ $check['id'] ], '', $edit_id );
				}
			}

			if ( ! $reasons ) {
				$reasons[] = $this->reason( 'variation_not_located', '', $edit_id );
			}
		}

		return $reasons;
	}

	/**
	 * One reason for each distinct code of the skipped items, with the number of items that carry it.
	 *
	 * @param array $items                 The skipped items.
	 * @param int   $edit_id               The id of the product edit screen.
	 * @param bool  $settings_availability Whether the availability value comes from the default setting.
	 *
	 * @return array[]
	 */
	private function item_reasons( array $items, int $edit_id, bool $settings_availability ): array {

		$by_code = [];
		$seen    = [];

		foreach ( $items as $item ) {
			foreach ( (array) $item['errors'] as $error ) {
				$code = (string) $error['code'];

				if ( ! isset( $by_code[ $code ] ) ) {
					$by_code[ $code ] = $this->reason( $code, (string) $error['feed_code'], $edit_id, (string) $error['message'] );

					if ( $settings_availability && in_array( $code, [ 'invalid_availability', 'availability_hidden' ], true ) ) {
						$by_code[ $code ]['where'] = $this->settings_url();
					}
				}

				$seen[ $code ][ (int) $item['id'] ] = true;
			}
		}

		foreach ( $seen as $code => $ids ) {
			$by_code[ $code ]['count'] = count( $ids );
		}

		return array_values( $by_code );
	}

	/**
	 * Builds one reason.
	 *
	 * @param string $code      The reason code.
	 * @param string $feed_code The feed code of the creator, or '' to take the one of the code.
	 * @param int    $edit_id   The id of the product edit screen.
	 * @param string $message   The message, or '' for the standard one.
	 *
	 * @return array
	 */
	private function reason( string $code, string $feed_code, int $edit_id, string $message = '' ): array {

		$feed_map = [
			'backorder_excluded'           => '10-2',
			'variation_out_of_stock'       => '10-1',
			'variation_excluded_by_filter' => '10-4',
		];
		$where    = $this->product_url( $edit_id );

		if ( in_array( $code, [ 'backorder_excluded', 'category_filter', 'tag_filter' ], true ) ) {
			$where = $this->settings_url();
		}
		elseif ( isset( self::FILTERS[ $code ] ) ) {
			$where = null;
		}

		if ( '' === $message ) {
			/* translators: %s: the name of a WordPress filter. */
			$message = isset( self::FILTERS[ $code ] ) ? sprintf( __( 'The filter %s left it out.', 'xml-feed-for-skroutz-for-woocommerce' ), self::FILTERS[ $code ] ) : $this->code_message( $code );
		}

		return [
			'code'      => $code,
			'feed_code' => '' !== $feed_code ? $feed_code : ( $feed_map[ $code ] ?? null ),
			'message'   => $message,
			'fix'       => null === $where ? __( 'Check the code or the plugin that uses this filter.', 'xml-feed-for-skroutz-for-woocommerce' ) : __( 'Change it on the page the link points to.', 'xml-feed-for-skroutz-for-woocommerce' ),
			'where'     => $where,
			'count'     => 1,
		];
	}

	/**
	 * The short English message of a reason code that comes from a check.
	 *
	 * @param string $code The reason code.
	 *
	 * @return string
	 */
	private function code_message( string $code ): string {

		$messages = [
			'type_not_supported'          => 'The product type is not exported (only simple and variable products are).',
			'not_published'               => 'The product is not published.',
			'hidden_from_catalog'         => 'The product is hidden from the catalog.',
			'password_protected'          => 'The product is password protected.',
			'virtual'                     => 'The product is virtual.',
			'downloadable'                => 'The product is downloadable.',
			'category_filter'             => 'The category filter of the settings leaves the product out.',
			'tag_filter'                  => 'The tag filter of the settings leaves the product out.',
			'out_of_stock'                => 'The product is out of stock.',
			'backorder_excluded'          => 'The product is on backorder and the settings leave backorder products out of the feed.',
			'variation_disabled'          => 'The variation is disabled.',
			'variation_no_price'          => 'The variation has no price.',
			'variation_out_of_stock'      => 'The variation is out of stock.',
			'variation_any_size_or_color' => 'The variation has an "Any" size or colour, so it cannot be written.',
			'variation_not_located'       => 'The variation is in no node of the feed and has no recorded error.',
		];

		return $messages[ $code ] ?? str_replace( '_', ' ', $code );
	}

	/**
	 * The edit screen of a product.
	 *
	 * @param int $id The product id (the parent for a variation).
	 *
	 * @return string
	 */
	private function product_url( int $id ): string {
		return admin_url( 'post.php?post=' . $id . '&action=edit' );
	}

	/**
	 * The settings page of the plugin.
	 *
	 * @return string
	 */
	private function settings_url(): string {
		return admin_url( 'admin.php?page=xml-feed-for-skroutz-for-woocommerce' );
	}
}
