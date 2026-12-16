<?php
/**
 * Seed and measurement (spec 011), local site only: the cost of Dicha_Skroutz_Feed_Setting_Values::report().
 *
 * Three separate runs, each its own process (F-UP-011-01), from the WordPress root:
 *   php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/measure-setting-values.php seed
 *   php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/measure-setting-values.php measure
 *   php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/measure-setting-values.php cleanup
 *
 * seed: 5,000 categories (10 levels deep) and 5,000 tags, named "dc-measure-*", counting deferred.
 * measure: define SAVEQUERIES first (php wp-cli --exec="define('SAVEQUERIES', true);" ...), deletes the
 *   transient wc_term_counts, then calls report() for: browse at offset 0 and 4900, one search, 200 stored ids
 *   + 100 values. Prints queries, wp_options writes, memory growth (MB) and seconds of each call. It writes nothing
 *   (the stored list is passed through a filter on the option, not saved).
 * cleanup: deletes the seeded terms.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dc_mode = $args[0] ?? '';
$dc_cats = 5000;
$dc_tags = 5000;

if ( 'seed' === $dc_mode ) {
	wp_defer_term_counting( true );
	$dc_parent = 0;
	for ( $dc_i = 1; $dc_i <= $dc_cats; $dc_i++ ) {
		$dc_depth = ( $dc_i - 1 ) % 10;
		$dc_term  = wp_insert_term( 'dc-measure-cat-' . $dc_i, 'product_cat', [ 'parent' => 0 === $dc_depth ? 0 : $dc_parent ] );
		if ( ! is_wp_error( $dc_term ) ) {
			$dc_parent = $dc_term['term_id'];
		}
	}
	for ( $dc_i = 1; $dc_i <= $dc_tags; $dc_i++ ) {
		wp_insert_term( 'dc-measure-tag-' . $dc_i, 'product_tag' );
	}
	wp_defer_term_counting( false );
	WP_CLI::success( 'Seeded.' );
	return;
}

if ( 'cleanup' === $dc_mode ) {
	foreach ( [ 'product_cat', 'product_tag' ] as $dc_taxonomy ) {
		$dc_ids = get_terms(
			[
				'taxonomy'   => $dc_taxonomy,
				'search'     => 'dc-measure-',
				'fields'     => 'ids',
				'hide_empty' => false,
				'number'     => 0,
			]
		);
		wp_defer_term_counting( true );
		// Children first: highest ids were created last (deepest levels).
		rsort( $dc_ids );
		foreach ( $dc_ids as $dc_id ) {
			wp_delete_term( $dc_id, $dc_taxonomy );
		}
		wp_defer_term_counting( false );
	}
	WP_CLI::success( 'Cleaned.' );
	return;
}

if ( 'measure' !== $dc_mode ) {
	WP_CLI::error( 'Usage: eval-file measure-setting-values.php seed|measure|cleanup' );
}

global $wpdb;

$dc_cat_ids = get_terms(
	[
		'taxonomy'   => 'product_cat',
		'search'     => 'dc-measure-cat-',
		'fields'     => 'ids',
		'hide_empty' => false,
		'number'     => 300,
		'orderby'    => 'term_id',
		'order'      => 'DESC',
	]
);
$dc_stored  = array_map( 'strval', array_slice( $dc_cat_ids, 0, 200 ) );
$dc_values  = array_map( 'strval', array_slice( $dc_cat_ids, 200, 100 ) );

add_filter(
	'pre_option_dicha_skroutz_feed_filter_categories',
	static function () use ( $dc_stored ) {
		return $dc_stored;
	}
);

$dc_cases = [
	'browse offset 0'    => [ 'filter_categories', '', [], 0, 100 ],
	'browse offset 4900' => [ 'filter_categories', '', [], 4900, 100 ],
	'search'             => [ 'filter_categories', 'cat-4999', [], 0, 100 ],
	'200 stored + 100'   => [ 'filter_categories', '', $dc_values, 0, 0 ],
];

foreach ( $dc_cases as $dc_label => $dc_case ) {
	delete_transient( 'wc_term_counts' );
	$wpdb->queries = [];
	$dc_queries    = get_num_queries();
	$dc_memory     = memory_get_usage();
	$dc_start      = microtime( true );
	$dc_report     = ( new Dicha_Skroutz_Feed_Setting_Values() )->report( ...$dc_case );
	$dc_seconds    = microtime( true ) - $dc_start;

	$dc_writes = 0;
	foreach ( (array) $wpdb->queries as $dc_query ) {
		if ( preg_match( '/^\s*(INSERT|UPDATE|REPLACE|DELETE)\b.*\b' . preg_quote( $wpdb->options, '/' ) . '\b/is', $dc_query[0] ) ) {
			++$dc_writes;
		}
	}

	WP_CLI::log(
		sprintf(
			'%-20s queries %2d | wp_options writes %d | memory growth %.2f MB | %.3f s | stored %d resolved %d matches %d',
			$dc_label,
			get_num_queries() - $dc_queries,
			$dc_writes,
			( memory_get_usage() - $dc_memory ) / 1048576,
			$dc_seconds,
			is_wp_error( $dc_report ) ? -1 : count( $dc_report['stored'] ),
			is_wp_error( $dc_report ) ? -1 : count( $dc_report['resolved'] ),
			is_wp_error( $dc_report ) ? -1 : count( $dc_report['matches'] )
		)
	);
}
