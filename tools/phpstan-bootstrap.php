<?php
/**
 * PHPStan bootstrap: what static analysis cannot read from the main file.
 *
 * - The constants the main file computes with WordPress functions (pattern DCP-012); the `const`
 *   ones PHPStan reads by itself.
 * - The plugin's runtime packages (root vendor/, pattern DCP-010), since PHPStan itself runs from
 *   tools/vendor/. Plugins without runtime packages have no vendor/.
 */

define( 'DICHA_SKROUTZ_FEED_PLUGIN_URL', 'https://example.test/wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/' );
define( 'DICHA_SKROUTZ_FEED_BASE_FILE', 'xml-feed-for-skroutz-for-woocommerce/xml-feed-for-skroutz-for-woocommerce.php' );

$dc_runtime_autoload = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( file_exists( $dc_runtime_autoload ) ) {
	require_once $dc_runtime_autoload;
}
