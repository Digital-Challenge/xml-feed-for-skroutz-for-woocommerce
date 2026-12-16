<?php
/**
 * Fixture (spec 006), local site only: a published variable product with many variations, to measure explain().
 *
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/large-variable-product.php create [n] [nosize] [private <k>]
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/large-variable-product.php delete
 *
 * `create` makes "DC perf fixture" with n variations (1000 by default, n/25 colours times 25 sizes), each with price 10,
 * in stock, and its own image attachment: its own file `uploads/dc-perf-fixture/<n>.jpg` (a copy of one existing image, so
 * its own URL) with real metadata (width, height and a `sizes` array). Every post and term carries the
 * meta `_dc_perf_fixture`; the attributes the script created are remembered in the option `dc_perf_fixture_attributes`.
 * `nosize` gives the product one non-size attribute (a colour per variation), so each variation is its own group (F-UP-006-1).
 * `private <k>` disables the last k variations (status private).
 * `delete` removes only what carries the marker.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DC_PERF_MARKER = '_dc_perf_fixture';

/**
 * The attribute taxonomy of the first slug of a setting, created when it does not exist.
 */
function dc_perf_taxonomy( string $option, string $fallback, array &$created ): string {

	$slugs    = (array) get_option( $option, [] );
	$slug     = sanitize_title( (string) reset( $slugs ) );
	$slug     = '' === $slug ? $fallback : $slug;
	$taxonomy = wc_attribute_taxonomy_name( $slug );

	if ( ! taxonomy_exists( $taxonomy ) ) {
		$id = wc_create_attribute(
			[
				'name'         => $slug,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			]
		);

		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}

		register_taxonomy( $taxonomy, [ 'product' ], [ 'hierarchical' => false ] );
		$created[] = $slug;
	}

	return $taxonomy;
}

/**
 * Every post of the fixture.
 */
function dc_perf_posts(): array {

	return get_posts(
		[
			'post_type'      => [ 'product', 'product_variation', 'attachment' ],
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => DC_PERF_MARKER, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'ID',
			'order'          => 'DESC',
		]
	);
}

$dc_action = $args[0] ?? '';

if ( 'delete' === $dc_action ) {
	$dc_state = (array) get_option( 'dc_perf_fixture_attributes', [] );

	foreach ( dc_perf_posts() as $dc_post_id ) {
		if ( 'attachment' === get_post_type( $dc_post_id ) ) {
			wp_delete_attachment( $dc_post_id, true );
		}
		else {
			wp_delete_post( $dc_post_id, true );
		}
	}

	$dc_folder = wp_get_upload_dir()['basedir'] . '/dc-perf-fixture';
	foreach ( (array) glob( $dc_folder . '/*.jpg' ) as $dc_file ) {
		unlink( $dc_file );
	}
	if ( is_dir( $dc_folder ) ) {
		rmdir( $dc_folder );
	}

	foreach ( (array) ( $dc_state['all'] ?? [] ) as $dc_slug ) {
		$dc_tax = wc_attribute_taxonomy_name( $dc_slug );

		if ( ! taxonomy_exists( $dc_tax ) ) {
			continue;
		}

		$dc_term_ids = get_terms(
			[
				'taxonomy'   => $dc_tax,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => DC_PERF_MARKER, // phpcs:ignore WordPress.DB.SlowDBQuery
			]
		);

		foreach ( (array) $dc_term_ids as $dc_term_id ) {
			wp_delete_term( (int) $dc_term_id, $dc_tax );
		}
	}

	foreach ( (array) ( $dc_state['created'] ?? [] ) as $dc_slug ) {
		$dc_attr_id = wc_attribute_taxonomy_id_by_name( $dc_slug );

		if ( $dc_attr_id ) {
			wc_delete_attribute( $dc_attr_id );
		}
	}

	delete_option( 'dc_perf_fixture_attributes' );
	WP_CLI::success( 'Fixture removed.' );
	return;
}

if ( 'create' !== $dc_action ) {
	WP_CLI::error( 'Usage: eval-file large-variable-product.php create [n] | delete' );
}

if ( dc_perf_posts() ) {
	WP_CLI::error( 'The fixture exists. Run delete first.' );
}

$dc_n       = max( 25, (int) ( $args[1] ?? 1000 ) );
$dc_nosize  = in_array( 'nosize', $args, true );
$dc_private = 0;
$dc_pos     = array_search( 'private', $args, true );
if ( false !== $dc_pos ) {
	$dc_private = max( 0, (int) ( $args[ $dc_pos + 1 ] ?? 0 ) );
}
$dc_colours = $dc_nosize ? $dc_n : (int) ceil( $dc_n / 25 );
$dc_created = [];
$dc_color   = dc_perf_taxonomy( 'dicha_skroutz_feed_color', 'color', $dc_created );
$dc_size    = dc_perf_taxonomy( 'dicha_skroutz_feed_size', 'size', $dc_created );

update_option(
	'dc_perf_fixture_attributes',
	[
		'created' => $dc_created,
		'all'     => [ substr( $dc_color, 3 ), substr( $dc_size, 3 ) ],
	],
	false
);

$dc_terms = [
	$dc_color => [],
	$dc_size  => [],
];

foreach ( [ $dc_color => $dc_colours, $dc_size => $dc_nosize ? 0 : 25 ] as $dc_tax => $dc_count ) {
	for ( $dc_i = 1; $dc_i <= $dc_count; $dc_i++ ) {
		$dc_term = wp_insert_term( 'DC perf ' . $dc_i, $dc_tax, [ 'slug' => 'dcperf-' . $dc_i ] );

		if ( is_wp_error( $dc_term ) ) {
			WP_CLI::error( $dc_term->get_error_message() );
		}

		update_term_meta( $dc_term['term_id'], DC_PERF_MARKER, 1 );
		$dc_terms[ $dc_tax ][ $dc_i ] = $dc_term['term_id'];
	}
}

// One existing image, copied once per attachment into its own file, so that every attachment has its own URL.
$dc_source = get_posts(
	[
		'post_type'      => 'attachment',
		'post_mime_type' => 'image/jpeg',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	]
);

$dc_folder = wp_get_upload_dir()['basedir'] . '/dc-perf-fixture';

if ( ! $dc_source || ( ! is_dir( $dc_folder ) && ! mkdir( $dc_folder, 0755, true ) ) ) {
	WP_CLI::error( 'No JPEG attachment to copy, or no folder to copy it to.' );
}

$dc_image_no = 0;

$dc_make_image = function () use ( $dc_source, $dc_folder, &$dc_image_no ) {
	++$dc_image_no;
	$name = 'dc-perf-fixture/' . $dc_image_no . '.jpg';

	if ( ! copy( get_attached_file( $dc_source[0] ), $dc_folder . '/' . $dc_image_no . '.jpg' ) ) {
		WP_CLI::error( 'Could not copy the image ' . $dc_image_no . '.' );
	}

	$id = wp_insert_attachment(
		[
			'post_title'     => 'dc-perf-fixture ' . $dc_image_no,
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
		],
		$name
	);
	update_post_meta( $id, DC_PERF_MARKER, 1 );
	wp_update_attachment_metadata(
		$id,
		[
			'width'      => 1200,
			'height'     => 1200,
			'file'       => $name,
			'filesize'   => 150000,
			'sizes'      => [
				'thumbnail' => [ 'file' => $dc_image_no . '-150x150.jpg', 'width' => 150, 'height' => 150, 'mime-type' => 'image/jpeg' ],
				'medium'    => [ 'file' => $dc_image_no . '-300x300.jpg', 'width' => 300, 'height' => 300, 'mime-type' => 'image/jpeg' ],
				'large'     => [ 'file' => $dc_image_no . '-1024x1024.jpg', 'width' => 1024, 'height' => 1024, 'mime-type' => 'image/jpeg' ],
			],
			'image_meta' => [ 'aperture' => '0', 'credit' => '', 'camera' => '', 'caption' => '', 'created_timestamp' => '0', 'copyright' => '', 'focal_length' => '0', 'iso' => '0', 'shutter_speed' => '0', 'title' => '', 'orientation' => '0', 'keywords' => [] ],
		]
	);

	return $id;
};

$dc_model = wc_get_product( 370 );
$dc_parent = new WC_Product_Variable();
$dc_parent->set_name( 'DC perf fixture' );
$dc_parent->set_status( 'publish' );
$dc_parent->set_category_ids( $dc_model ? $dc_model->get_category_ids() : [] );
$dc_parent->set_image_id( $dc_make_image() );

$dc_attributes = [];
foreach ( $dc_nosize ? [ $dc_color ] : [ $dc_color, $dc_size ] as $dc_tax ) {
	$dc_attribute = new WC_Product_Attribute();
	$dc_attribute->set_id( wc_attribute_taxonomy_id_by_name( $dc_tax ) );
	$dc_attribute->set_name( $dc_tax );
	$dc_attribute->set_options( array_values( $dc_terms[ $dc_tax ] ) );
	$dc_attribute->set_visible( true );
	$dc_attribute->set_variation( true );
	$dc_attributes[] = $dc_attribute;
}

$dc_parent->set_attributes( $dc_attributes );
$dc_parent_id = $dc_parent->save();
update_post_meta( $dc_parent_id, DC_PERF_MARKER, 1 );

$dc_made = 0;
for ( $dc_c = 1; $dc_c <= $dc_colours && $dc_made < $dc_n; $dc_c++ ) {
	for ( $dc_s = 1; $dc_s <= ( $dc_nosize ? 1 : 25 ) && $dc_made < $dc_n; $dc_s++ ) {
		$dc_variation = new WC_Product_Variation();
		$dc_variation->set_parent_id( $dc_parent_id );
		$dc_variation->set_status( $dc_made >= $dc_n - $dc_private ? 'private' : 'publish' );
		$dc_variation->set_regular_price( '10' );
		$dc_variation->set_stock_status( 'instock' );
		$dc_variation->set_image_id( $dc_make_image() );
		$dc_variation->set_attributes(
			$dc_nosize ? [ $dc_color => 'dcperf-' . $dc_c ] : [
				$dc_color => 'dcperf-' . $dc_c,
				$dc_size  => 'dcperf-' . $dc_s,
			]
		);
		update_post_meta( $dc_variation->save(), DC_PERF_MARKER, 1 );
		++$dc_made;
	}
}

WC_Product_Variable::sync( $dc_parent_id );
WP_CLI::success( 'Fixture product id ' . $dc_parent_id . ' with ' . $dc_made . ' variations.' );
