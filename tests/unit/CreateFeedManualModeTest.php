<?php
/**
 * Tests for the manual feed generation entry point (admin-post action).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class CreateFeedManualModeTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce123' );
		// Another generation is running (the INSERT adds no row), so a request that gets past the checks ends in the "already running" redirect.
		$GLOBALS['wpdb'] = Mockery::mock();
		$GLOBALS['wpdb']->options = 'wp_options';
		$GLOBALS['wpdb']->shouldReceive( 'prepare' )->andReturn( 'sql' );
		$GLOBALS['wpdb']->shouldReceive( 'query' )->andReturn( 0 );
		$GLOBALS['wpdb']->shouldReceive( 'get_var' )->andReturn( (string) time() );
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'wp_generate_password' )->justReturn( 'x' );
		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( 'disabled' );
	}

	/**
	 * security: a user without manage_options is refused with 403 and nothing runs.
	 */
	public function test_refuses_without_capability(): void {

		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'check_admin_referer' )->never();
		Functions\when( 'wp_die' )->alias(
			function ( $message, $title = '', $args = [] ) {
				throw new RuntimeException( 'die:' . $args['response'] );
			}
		);

		$this->expectExceptionMessage( 'die:403' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}

	/**
	 * security: a request without a valid nonce is refused and nothing runs.
	 */
	public function test_refuses_without_valid_nonce(): void {

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->alias(
			function () {
				throw new RuntimeException( 'bad-nonce' );
			}
		);

		$this->expectExceptionMessage( 'bad-nonce' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}

	/**
	 * security: with the capability and a valid nonce the generation is attempted and the user is redirected.
	 */
	public function test_runs_with_capability_and_nonce(): void {

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'check_admin_referer' )->once()->with( 'dicha_skroutz_feed_create_feed' )->andReturn( 1 );
		Functions\when( 'wp_safe_redirect' )->alias(
			function ( $url ) {
				throw new RuntimeException( 'redirect:' . $url );
			}
		);

		$this->expectExceptionMessage( 'feed_success=2' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}

	/**
	 * regression: the redirect still carries the feed_success flag, now with the result nonce.
	 */
	public function test_redirect_carries_feed_success_and_nonce(): void {

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->justReturn( 1 );
		Functions\when( 'wp_safe_redirect' )->alias(
			function ( $url ) {
				throw new RuntimeException( 'redirect:' . $url );
			}
		);

		$this->expectExceptionMessage( 'feed_success=2&dicha_skroutz_feed_notice=nonce123' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}
}
