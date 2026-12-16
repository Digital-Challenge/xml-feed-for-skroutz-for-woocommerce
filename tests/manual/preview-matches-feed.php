<?php
/**
 * QA script (spec 006), local site only: the preview of every product equals the generated feed.
 *
 * Run right after a generation:
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/preview-matches-feed.php
 *
 * It prints "OK <n>" or each difference. It writes nothing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dc_file = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() . Dicha_Skroutz_Feed_Paths::get_feed_filename( 'skroutz' ) . '.xml';

if ( ! is_readable( $dc_file ) ) {
	WP_CLI::error( 'No feed file at ' . $dc_file . '. Generate the feed first.' );
}

/**
 * Turns an XML node into the array shape of a feed node (repeated additional_imageurl and variation become lists).
 */
function dc_qa_node_to_array( SimpleXMLElement $xml ): array {

	$out = [];

	foreach ( $xml->children() as $name => $child ) {
		$name = (string) $name;

		if ( 'variations' === $name ) {
			$out[ $name ] = [];
			foreach ( $child->children() as $variation ) {
				$out[ $name ][] = dc_qa_node_to_array( $variation );
			}
		}
		elseif ( 'additional_imageurl' === $name ) {
			$out[ $name ][] = trim( (string) $child );
		}
		elseif ( count( $child->children() ) > 0 ) {
			$out[ $name ] = dc_qa_node_to_array( $child );
		}
		else {
			$out[ $name ] = trim( (string) $child );
		}
	}

	return $out;
}

/**
 * The preview entry as the feed would hold it: the description cut and its flag are preview-only.
 */
function dc_qa_comparable( array $entry ): array {

	unset( $entry['description_truncated'] );

	if ( isset( $entry['description'] ) ) {
		$entry['description'] = mb_substr( $entry['description'], 0, Dicha_Skroutz_Feed_Product_Entry::MAX_DESCRIPTION );
	}

	return $entry;
}

$dc_xml = simplexml_load_file( $dc_file, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_PARSEHUGE );
$dc_feed = [];

foreach ( $dc_xml->products->product as $dc_product ) {
	$dc_node = dc_qa_node_to_array( $dc_product );
	$dc_feed[ (string) ( $dc_node['id'] ?? '' ) ] = dc_qa_comparable( $dc_node );
}

$dc_ids = wc_get_products(
	[
		'status' => 'publish',
		'type'   => [ 'simple', 'variable' ],
		'limit'  => 500,
		'return' => 'ids',
	]
);

$dc_entry = new Dicha_Skroutz_Feed_Product_Entry();
$dc_seen  = [];
$dc_diffs = [];

foreach ( $dc_ids as $dc_id ) {
	$dc_result = $dc_entry->for_product( (int) $dc_id );

	if ( is_wp_error( $dc_result ) ) {
		$dc_diffs[] = $dc_id . ': ' . $dc_result->get_error_code();
		continue;
	}

	if ( $dc_result['truncated'] ) {
		$dc_diffs[] = $dc_id . ': truncated, not compared';
		continue;
	}

	foreach ( $dc_result['entries'] as $dc_node ) {
		$dc_key          = (string) $dc_node['id'];
		$dc_seen[ $dc_key ] = true;

		if ( ! isset( $dc_feed[ $dc_key ] ) ) {
			$dc_diffs[] = $dc_key . ': entry is not in the feed';
		}
		elseif ( dc_qa_comparable( $dc_node ) !== $dc_feed[ $dc_key ] ) {
			$dc_diffs[] = $dc_key . ': fields differ';
		}
	}
}

foreach ( array_keys( $dc_feed ) as $dc_key ) {
	if ( ! isset( $dc_seen[ $dc_key ] ) ) {
		$dc_diffs[] = $dc_key . ': feed product has no entry';
	}
}

if ( [] === $dc_diffs ) {
	echo 'OK ' . count( $dc_seen ) . "\n";
} else {
	echo implode( "\n", $dc_diffs ) . "\n";
}
