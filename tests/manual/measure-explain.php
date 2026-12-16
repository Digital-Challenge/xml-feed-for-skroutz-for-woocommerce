<?php
/**
 * Measurement (spec 006), local site only: the cost of one explain() call.
 *
 * Run each measurement in its own fresh process:
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/measure-explain.php <product id>
 *
 * It prints the queries, the seconds, the memory right before explain(), the peak and their delta (MB, WordPress boot included). It writes nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dc_id = isset( $args[0] ) ? absint( $args[0] ) : 0;

if ( $dc_id < 1 ) {
	WP_CLI::error( 'Usage: eval-file measure-explain.php <product id>' );
}

$dc_queries_before = get_num_queries();
$dc_memory_before  = memory_get_usage( true );
$dc_start          = microtime( true );
$dc_result         = ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( $dc_id );
$dc_seconds        = microtime( true ) - $dc_start;
$dc_queries        = get_num_queries() - $dc_queries_before;

if ( is_wp_error( $dc_result ) ) {
	WP_CLI::warning( 'explain() returned ' . $dc_result->get_error_code() );
}
else {
	WP_CLI::log( 'verdict ' . $dc_result['verdict'] . ', reasons ' . count( $dc_result['reasons'] ) );
}

$dc_peak = memory_get_peak_usage( true );

WP_CLI::log(
	sprintf(
		'queries %d, seconds %.2f, before MB %.1f, peak MB %.1f, delta MB %.1f',
		$dc_queries,
		$dc_seconds,
		$dc_memory_before / 1048576,
		$dc_peak / 1048576,
		( $dc_peak - $dc_memory_before ) / 1048576
	)
);
