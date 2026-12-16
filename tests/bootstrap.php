<?php
/**
 * PHPUnit bootstrap: Brain Monkey unit tests, no WordPress loaded.
 *
 * Each test case extends Dicha_Skroutz_Feed_Test_Case, which sets up and tears down Brain Monkey.
 */

// Dev tools from tools/vendor/ (pattern DCP-010); the plugin's runtime vendor/, when it has one, loads
// last so its runtime packages win.
foreach ( [ '/tools/vendor/autoload.php', '/vendor/autoload.php' ] as $dc_autoload ) {
	if ( file_exists( dirname( __DIR__ ) . $dc_autoload ) ) {
		require_once dirname( __DIR__ ) . $dc_autoload;
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'WPINC' ) ) {
	define( 'WPINC', 'wp-includes' );
}

// The plugin constants (pattern DCP-012): the main file is not loaded in unit tests.
$dc_plugin_root = dirname( __DIR__ );
$dc_constants   = [
	'DICHA_SKROUTZ_FEED_VERSION'     => '0.0.0-test',
	'DICHA_SKROUTZ_FEED_SLUG'        => 'xml-feed-for-skroutz-for-woocommerce',
	'DICHA_SKROUTZ_FEED_PLUGIN_FILE' => $dc_plugin_root . '/xml-feed-for-skroutz-for-woocommerce.php',
	'DICHA_SKROUTZ_FEED_PLUGIN_DIR'  => $dc_plugin_root . '/',
	'DICHA_SKROUTZ_FEED_PLUGIN_URL'  => 'https://example.test/wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/',
	'DICHA_SKROUTZ_FEED_BASE_FILE'   => 'xml-feed-for-skroutz-for-woocommerce/xml-feed-for-skroutz-for-woocommerce.php',
];
foreach ( $dc_constants as $dc_name => $dc_value ) {
	if ( ! defined( $dc_name ) ) {
		define( $dc_name, $dc_value );
	}
}

require_once __DIR__ . '/class-test-case.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-xml-text.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-shortcode-text.php';
require_once dirname( __DIR__ ) . '/admin/class-dc-skroutz-feed-product-fields.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-last-run.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-feed-codes.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-attributes.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-brands.php';
require_once dirname( __DIR__ ) . '/includes/class-dc-skroutz-feed-log.php';

// One WP_Error stand-in for every test (the unit tests do not load WordPress), so the first test file to run does not decide which getters exist.
if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {

		public $code;
		public $message;
		public $data;

		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}

		public function get_error_data() {
			return $this->data;
		}
	}
}
