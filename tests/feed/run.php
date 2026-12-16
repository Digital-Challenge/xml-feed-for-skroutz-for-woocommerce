<?php
/**
 * Feed scenario suite (spec 018), local QA site only: builds fixture products in the local WooCommerce,
 * runs the feed generation's own code on them and compares every node with a hand-written expectation.
 * The whole run is one database transaction that is rolled back.
 *
 * From the WordPress root:
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php [<group>[,<group>...]]
 *
 * Groups: variable-core, variable, query, simple, profiles, hooks (none: all).
 * Exit: 0 all passed, 1 a scenario or invariant failed, 2 refused, 3 the database or files differ.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( [ 'activity', 'guard', 'settings', 'hooks', 'fixtures', 'xml', 'compare', 'report', 'runner' ] as $dicha_skroutz_feed_suite_part ) {
	require_once __DIR__ . '/class-feed-suite-' . $dicha_skroutz_feed_suite_part . '.php';
}

$dicha_skroutz_feed_suite_groups = [];

foreach ( (array) ( $args ?? [] ) as $dicha_skroutz_feed_suite_argument ) {
	$dicha_skroutz_feed_suite_groups = array_merge( $dicha_skroutz_feed_suite_groups, array_filter( array_map( 'trim', explode( ',', (string) $dicha_skroutz_feed_suite_argument ) ) ) );
}

if ( ! class_exists( 'WP_CLI' ) ) {
	exit( 2 );
}

WP_CLI::halt( ( new Dicha_Skroutz_Feed_Suite_Runner() )->run( $dicha_skroutz_feed_suite_groups ) );
