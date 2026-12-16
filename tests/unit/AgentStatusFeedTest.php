<?php
/**
 * Tests for the feed checks of get-status and get-last-errors (spec 021, requirement 6).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-monitor.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-last-run.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-agent-status.php';

class AgentStatusFeedTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	/**
	 * regression: a last run of 0 is "never generated", not a feed that went missing in 1970.
	 */
	public function test_last_run_zero_without_a_file_is_never_generated(): void {
		$base = sys_get_temp_dir() . '/dicha-skroutz-feedstatus-' . bin2hex( random_bytes( 4 ) );

		mkdir( $base . '/dc-export-feeds', 0777, true );

		$this->install_option_store( [ Dicha_Skroutz_Feed_Last_Run::OPTION => '0' ] );
		Functions\when( 'wp_upload_dir' )->justReturn( [ 'basedir' => $base ] );
		Functions\when( 'trailingslashit' )->alias( fn( $value ) => rtrim( $value, '/\\' ) . '/' );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'admin_url' )->returnArg();

		$status = new Dicha_Skroutz_Feed_Agent_Status();
		$method = new ReflectionMethod( Dicha_Skroutz_Feed_Agent_Status::class, 'check_feed_file' );
		$method->setAccessible( true );
		$check = $method->invoke( $status );

		rmdir( $base . '/dc-export-feeds' );
		rmdir( $base );

		$this->assertSame( [], $status->feed_errors( 0 ) );
		$this->assertSame( 'attention', $check['state'] );
	}
}
