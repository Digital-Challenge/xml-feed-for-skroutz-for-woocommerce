<?php
/**
 * Fixture (spec 009), local site only: many published products, to measure the missing-data scan.
 *
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php create [n] [variable <v>] [fields] [entry] [size]
 * php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php delete
 *
 * `create` makes n (100 by default) published simple products, or with `variable <v>` variable products of v
 * variations each in the first colour attribute of the settings. Price 10, in stock, one category, no EAN, a copied
 * image (its own file in `uploads/dc-perf-fixture/`) on all but every tenth product. Every post and term carries the
 * meta `_dc_perf_fixture`; the attributes the script created are remembered in the option `dc_perf_fixture_attributes`.
 * With `fields` (spec 013) every product (not its variations) also gets the non-variation attribute `dcperffit`
 * (created when missing, terms `DC fit A` and `DC fit B`, both on every product) and the meta `dc_perf_author` =
 * `DC perf author`; the attribute and terms are recorded and marked too, so `delete` removes them.
 * With `entry` (spec 014) every odd product gets the meta `dc_perf_expiry` = `1830254400` (a Unix time, 2027-12-31
 * 12:00 UTC) and every even one `31/12/2027`; without `size` every product gets `dc_perf_outlet` = `yes` and every
 * even variation `no`; with `size` (variable products) the variations are on the first attribute of the option
 * `dicha_skroutz_feed_size` (the script stops when none is set), the parents get no `dc_perf_outlet` and every
 * variation gets `yes`. The meta is removed with the posts by `delete`.
 * `delete` removes only what carries the marker and prints the marker count (0).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dc_marker = '_dc_perf_fixture';
$dc_action = $args[0] ?? '';

/**
 * Every post of the fixture.
 */
function dc_many_posts( string $marker ): array {

	return get_posts(
		[
			'post_type'      => [ 'product', 'product_variation', 'attachment' ],
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => $marker, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'ID',
			'order'          => 'DESC',
		]
	);
}

if ( 'delete' === $dc_action ) {
	$dc_state = (array) get_option( 'dc_perf_fixture_attributes', [] );

	foreach ( dc_many_posts( $dc_marker ) as $dc_post_id ) {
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
				'meta_key'   => $dc_marker, // phpcs:ignore WordPress.DB.SlowDBQuery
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
	WP_CLI::success( 'Fixture removed. Marker count ' . count( dc_many_posts( $dc_marker ) ) . '.' );
	return;
}

if ( 'create' !== $dc_action ) {
	WP_CLI::error( 'Usage: eval-file many-products.php create [n] [variable <v>] [fields] [entry] [size] | delete' );
}

if ( dc_many_posts( $dc_marker ) ) {
	WP_CLI::error( 'The fixture exists. Run delete first.' );
}

$dc_n         = max( 1, (int) ( $args[1] ?? 100 ) );
$dc_variable  = 'variable' === ( $args[2] ?? '' );
$dc_variation = $dc_variable ? max( 1, (int) ( $args[3] ?? 4 ) ) : 0;
$dc_created   = [];
$dc_color     = '';
$dc_term_ids  = [];
$dc_fields    = in_array( 'fields', array_slice( $args, 1 ), true );
$dc_fit_ids   = [];
$dc_all       = [];
$dc_entry     = in_array( 'entry', array_slice( $args, 1 ), true );
$dc_size      = $dc_entry && $dc_variable && in_array( 'size', array_slice( $args, 1 ), true );

if ( $dc_variable ) {
	$dc_slugs = (array) get_option( $dc_size ? 'dicha_skroutz_feed_size' : 'dicha_skroutz_feed_color', [] );
	$dc_slug  = sanitize_title( (string) reset( $dc_slugs ) );

	if ( $dc_size && '' === $dc_slug ) {
		WP_CLI::error( 'No size attribute is set in dicha_skroutz_feed_size.' );
	}

	$dc_slug  = '' === $dc_slug ? 'color' : $dc_slug;
	$dc_color = wc_attribute_taxonomy_name( $dc_slug );

	if ( ! taxonomy_exists( $dc_color ) ) {
		$dc_id = wc_create_attribute(
			[
				'name'         => $dc_slug,
				'slug'         => $dc_slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			]
		);

		if ( is_wp_error( $dc_id ) ) {
			WP_CLI::error( $dc_id->get_error_message() );
		}

		register_taxonomy( $dc_color, [ 'product' ], [ 'hierarchical' => false ] );
		$dc_created[] = $dc_slug;
	}

	$dc_all = [ $dc_slug ];

	for ( $dc_i = 1; $dc_i <= $dc_variation; $dc_i++ ) {
		$dc_term = wp_insert_term( 'DC perf ' . $dc_i, $dc_color, [ 'slug' => 'dcperf-' . $dc_i ] );

		if ( is_wp_error( $dc_term ) ) {
			WP_CLI::error( $dc_term->get_error_message() );
		}

		update_term_meta( $dc_term['term_id'], $dc_marker, 1 );
		$dc_term_ids[ $dc_i ] = $dc_term['term_id'];
	}
}

if ( $dc_fields ) {
	$dc_fit_tax = wc_attribute_taxonomy_name( 'dcperffit' );

	if ( ! taxonomy_exists( $dc_fit_tax ) ) {
		$dc_id = wc_create_attribute(
			[
				'name'         => 'dcperffit',
				'slug'         => 'dcperffit',
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			]
		);

		if ( is_wp_error( $dc_id ) ) {
			WP_CLI::error( $dc_id->get_error_message() );
		}

		register_taxonomy( $dc_fit_tax, [ 'product' ], [ 'hierarchical' => false ] );
		$dc_created[] = 'dcperffit';
	}

	$dc_all[] = 'dcperffit';

	foreach ( [ 'a' => 'DC fit A', 'b' => 'DC fit B' ] as $dc_key => $dc_name ) {
		$dc_term = wp_insert_term( $dc_name, $dc_fit_tax, [ 'slug' => 'dcperffit-' . $dc_key ] );

		if ( is_wp_error( $dc_term ) ) {
			WP_CLI::error( $dc_term->get_error_message() );
		}

		update_term_meta( $dc_term['term_id'], $dc_marker, 1 );
		$dc_fit_ids[] = $dc_term['term_id'];
	}
}

update_option(
	'dc_perf_fixture_attributes',
	[
		'created' => $dc_created,
		'all'     => $dc_all,
	],
	false
);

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

$dc_category = [];
$dc_model    = wc_get_product( 370 );
if ( $dc_model ) {
	$dc_category = array_slice( $dc_model->get_category_ids(), 0, 1 );
}
if ( ! $dc_category ) {
	$dc_category = array_map( 'intval', get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids', 'number' => 1 ] ) );
}

$dc_image_no = 0;

$dc_make_image = function () use ( $dc_source, $dc_folder, $dc_marker, &$dc_image_no ) {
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
	update_post_meta( $id, $dc_marker, 1 );
	wp_update_attachment_metadata(
		$id,
		[
			'width'      => 1200,
			'height'     => 1200,
			'file'       => $name,
			'filesize'   => 150000,
			'sizes'      => [
				'thumbnail' => [ 'file' => $dc_image_no . '-150x150.jpg', 'width' => 150, 'height' => 150, 'mime-type' => 'image/jpeg' ],
				'large'     => [ 'file' => $dc_image_no . '-1024x1024.jpg', 'width' => 1024, 'height' => 1024, 'mime-type' => 'image/jpeg' ],
			],
			'image_meta' => [ 'aperture' => '0', 'credit' => '', 'camera' => '', 'caption' => '', 'created_timestamp' => '0', 'copyright' => '', 'focal_length' => '0', 'iso' => '0', 'shutter_speed' => '0', 'title' => '', 'orientation' => '0', 'keywords' => [] ],
		]
	);

	return $id;
};

$dc_first = 0;

for ( $dc_p = 1; $dc_p <= $dc_n; $dc_p++ ) {
	$dc_product = $dc_variable ? new WC_Product_Variable() : new WC_Product_Simple();
	$dc_product->set_name( 'DC perf product ' . $dc_p );
	$dc_product->set_status( 'publish' );
	$dc_product->set_category_ids( $dc_category );

	if ( ! $dc_variable ) {
		$dc_product->set_regular_price( '10' );
		$dc_product->set_stock_status( 'instock' );
	}

	if ( 0 !== $dc_p % 10 ) {
		$dc_product->set_image_id( $dc_make_image() );
	}

	$dc_attributes = [];

	if ( $dc_fields ) {
		$dc_fit = new WC_Product_Attribute();
		$dc_fit->set_id( wc_attribute_taxonomy_id_by_name( $dc_fit_tax ) );
		$dc_fit->set_name( $dc_fit_tax );
		$dc_fit->set_options( $dc_fit_ids );
		$dc_fit->set_visible( true );
		$dc_fit->set_variation( false );
		$dc_attributes[] = $dc_fit;
	}

	if ( $dc_variable ) {
		$dc_attribute = new WC_Product_Attribute();
		$dc_attribute->set_id( wc_attribute_taxonomy_id_by_name( $dc_color ) );
		$dc_attribute->set_name( $dc_color );
		$dc_attribute->set_options( array_values( $dc_term_ids ) );
		$dc_attribute->set_visible( true );
		$dc_attribute->set_variation( true );
		$dc_attributes[] = $dc_attribute;
	}

	if ( $dc_attributes ) {
		$dc_product->set_attributes( $dc_attributes );
	}

	$dc_id = $dc_product->save();
	update_post_meta( $dc_id, $dc_marker, 1 );

	if ( $dc_fields ) {
		update_post_meta( $dc_id, 'dc_perf_author', 'DC perf author' );
	}

	if ( $dc_entry ) {
		update_post_meta( $dc_id, 'dc_perf_expiry', 0 !== $dc_p % 2 ? '1830254400' : '31/12/2027' );

		if ( ! $dc_size ) {
			update_post_meta( $dc_id, 'dc_perf_outlet', 'yes' );
		}
	}

	$dc_first = $dc_first ? $dc_first : $dc_id;

	for ( $dc_v = 1; $dc_v <= $dc_variation; $dc_v++ ) {
		$dc_child = new WC_Product_Variation();
		$dc_child->set_parent_id( $dc_id );
		$dc_child->set_status( 'publish' );
		$dc_child->set_regular_price( '10' );
		$dc_child->set_stock_status( 'instock' );
		$dc_child->set_attributes( [ $dc_color => 'dcperf-' . $dc_v ] );
		$dc_child_id = $dc_child->save();
		update_post_meta( $dc_child_id, $dc_marker, 1 );

		if ( $dc_entry ) {
			update_post_meta( $dc_child_id, 'dc_perf_outlet', ! $dc_size && 0 === $dc_v % 2 ? 'no' : 'yes' );
		}
	}

	if ( $dc_variable ) {
		WC_Product_Variable::sync( $dc_id );
	}
}

WP_CLI::success( 'Fixture: ' . $dc_n . ' products, first id ' . $dc_first . ' (use after_id ' . ( $dc_first - 1 ) . '), last id ' . $dc_id . '.' );
