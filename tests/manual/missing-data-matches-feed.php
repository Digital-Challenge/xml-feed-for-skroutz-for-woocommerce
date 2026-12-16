<?php
/**
 * QA script (spec 009), local site only: the missing-data scan agrees with the generated feed on the EAN.
 *
 * Run right after a generation:
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/missing-data-matches-feed.php
 *
 * Every <product> of the feed without an <ean> must be in an `ean`/`missing` group with `in_feed` true, and every id of
 * those groups must be a <product> of the feed. It prints "OK <n>" (n feed products checked) or each difference. It writes nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dc_file = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() . Dicha_Skroutz_Feed_Paths::get_feed_filename( 'skroutz' ) . '.xml';

if ( ! is_readable( $dc_file ) ) {
	WP_CLI::error( 'No feed file at ' . $dc_file . '. Generate the feed first.' );
}

$dc_xml     = simplexml_load_file( $dc_file, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_PARSEHUGE );
$dc_feed    = [];
$dc_no_ean  = [];

foreach ( $dc_xml->products->product as $dc_product ) {
	$dc_id          = trim( (string) $dc_product->id );
	$dc_feed[ $dc_id ] = true;

	if ( '' === trim( (string) $dc_product->ean ) ) {
		$dc_no_ean[ $dc_id ] = true;
	}
}

$dc_scan  = new Dicha_Skroutz_Feed_Missing_Data();
$dc_after = 0;
$dc_ids   = [];
$dc_diffs = [];

do {
	$dc_result = $dc_scan->scan( $dc_after, 100, false, false );

	if ( is_wp_error( $dc_result ) ) {
		WP_CLI::error( 'scan() returned ' . $dc_result->get_error_code() );
	}

	foreach ( $dc_result['products'] as $dc_item ) {
		foreach ( $dc_item['problems'] as $dc_group ) {
			if ( 'ean' !== $dc_group['field'] || 'missing' !== $dc_group['code'] ) {
				continue;
			}

			if ( ! $dc_group['in_feed'] ) {
				$dc_diffs[] = $dc_item['product_id'] . ': ean missing group is not in_feed';
			}

			foreach ( $dc_group['ids'] as $dc_id ) {
				$dc_ids[ (string) $dc_id ] = true;

				if ( ! isset( $dc_feed[ (string) $dc_id ] ) ) {
					$dc_diffs[] = $dc_id . ': in an ean/missing group but not a <product> of the feed';
				}
			}
		}
	}

	$dc_after = (int) $dc_result['next_cursor'];
} while ( ! $dc_result['done'] );

foreach ( array_keys( $dc_no_ean ) as $dc_id ) {
	if ( ! isset( $dc_ids[ (string) $dc_id ] ) ) {
		$dc_diffs[] = $dc_id . ': <product> without <ean> is not in an ean/missing group';
	}
}

if ( [] === $dc_diffs ) {
	echo 'OK ' . count( $dc_feed ) . "\n";
}
else {
	echo implode( "\n", $dc_diffs ) . "\n";
}
