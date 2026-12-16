<?php
/**
 * Tests for uninstall.php: the options of the private feed URL are deleted through the options API.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';

class UninstallTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	/**
	 * regression: uninstall deletes the two autoload-off options with delete_option(), so a persistent object cache keeps no stale 'yes' (F-UP-017-01).
	 */
	public function test_uninstall_deletes_the_private_url_options_through_the_options_api(): void {

		$this->install_option_store(
			[
				'dicha_skroutz_feed_private_file_name' => 'yes',
				'dicha_skroutz_feed_file_key'          => '9f3c2a7b1e4d6c8a',
			]
		);

		$deleted = [];
		Functions\when( 'delete_option' )->alias(
			function ( $name ) use ( &$deleted ) {
				$deleted[] = $name;
				unset( $this->options[ $name ] );
				return true;
			}
		);
		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'as_unschedule_all_actions' )->justReturn( null );
		Functions\when( 'is_multisite' )->justReturn( false );

		$GLOBALS['wpdb'] = new class() {
			public $options = 'wp_options';

			public function prepare( $query ) {
				return $query;
			}

			public function esc_like( $text ) {
				return $text;
			}

			public function query( $query ) {
				return 0;
			}
		};

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertContains( 'dicha_skroutz_feed_private_file_name', $deleted );
		$this->assertContains( 'dicha_skroutz_feed_file_key', $deleted );
	}
}
