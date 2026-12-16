<?php
/**
 * Measurement (spec 009), local site only: the cost of one missing-data scan() call.
 *
 * Run each measurement in its own fresh process, at the memory limit of a small host:
 * php -d memory_limit=128M wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/measure-missing-data.php <after_id> <limit> [invalid] [size] [limit=<MB>]
 *
 * WP-CLI lifts the memory limit after its own boot, so the creator would see 1 GB and never flush. `limit=<MB>` sets the
 * limit right before scan() (the creator reads it when it is built), to make the flush threshold of a small host cross
 * as it would there: threshold = min( 0.8 x limit, limit - 50 MB ). On a site whose boot is heavier than a small host's,
 * raise the limit by the difference.
 *
 * It prints the queries, the seconds, the memory at the boot (before scan(), against the 78 MB flush threshold of
 * the creator), the peak and the growth over the boot (MB). It writes nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $args[0], $args[1] ) ) {
	WP_CLI::error( 'Usage: eval-file measure-missing-data.php <after_id> <limit> [invalid] [size]' );
}

foreach ( $args as $dc_arg ) {
	if ( 0 === strpos( $dc_arg, 'limit=' ) ) {
		$dc_limit_mb = absint( substr( $dc_arg, 6 ) );
		ini_set( 'memory_limit', $dc_limit_mb . 'M' ); // phpcs:ignore WordPress.PHP.IniSet
		WP_CLI::log( sprintf( 'memory_limit %dM, flush threshold %.1f MB', $dc_limit_mb, min( 0.8 * $dc_limit_mb, $dc_limit_mb - 50 ) ) );
	}
}

$dc_queries_before = get_num_queries();
$dc_memory_before  = memory_get_usage( true );
$dc_start          = microtime( true );
$dc_result         = ( new Dicha_Skroutz_Feed_Missing_Data() )->scan( absint( $args[0] ), absint( $args[1] ), in_array( 'invalid', $args, true ), in_array( 'size', $args, true ) );
$dc_seconds        = microtime( true ) - $dc_start;
$dc_queries        = get_num_queries() - $dc_queries_before;

if ( is_wp_error( $dc_result ) ) {
	WP_CLI::warning( 'scan() returned ' . $dc_result->get_error_code() );
}
else {
	WP_CLI::log(
		sprintf(
			'products listed %d, scanned %d, in_feed_query %d, variations %d, too_large [%s], unmatched %d, next_cursor %s',
			count( $dc_result['products'] ),
			$dc_result['scanned']['products'],
			$dc_result['scanned']['in_feed_query'],
			$dc_result['scanned']['variations'],
			implode( ',', $dc_result['scanned']['too_large'] ),
			$dc_result['scanned']['unmatched'],
			var_export( $dc_result['next_cursor'], true )
		)
	);
}

$dc_peak = memory_get_peak_usage( true );

WP_CLI::log(
	sprintf(
		'queries %d, seconds %.2f, boot MB %.1f (flush threshold 78), peak MB %.1f, growth MB %.1f',
		$dc_queries,
		$dc_seconds,
		$dc_memory_before / 1048576,
		$dc_peak / 1048576,
		( $dc_peak - $dc_memory_before ) / 1048576
	)
);
