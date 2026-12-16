<?php
/**
 * Tests for the failed-jobs area of get-last-errors.
 */

use Brain\Monkey\Functions;

if ( ! class_exists( 'ActionScheduler_Store' ) ) {
	// Minimal stand-in for Action Scheduler, which unit tests do not load.
	class ActionScheduler_Store {

		const STATUS_FAILED = 'failed';
	}
}

if ( ! class_exists( 'ActionScheduler' ) ) {
	class ActionScheduler {

		public static $store;

		public static $logger;

		public static function store() {
			return self::$store;
		}

		public static function logger() {
			return self::$logger;
		}
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-monitor.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-agent-status.php';

class AgentStatusFailedJobsTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * regression: the store applies "date" only as a DateTime, so a string made get-last-errors ignore "since".
	 */
	public function test_failed_jobs_passes_since_as_a_datetime(): void {
		$since = 1700000000;

		Functions\when( 'as_get_datetime_object' )->alias(
			static function ( $time ) {
				return ( new DateTime( '@' . $time ) );
			}
		);

		$store = new class() {

			public $calls = [];

			public function query_actions( $args, $return_format = 'ids' ) {
				$this->calls[] = $args;

				return 0;
			}
		};

		ActionScheduler::$store = $store;

		( new Dicha_Skroutz_Feed_Agent_Status() )->failed_jobs( $since );

		$this->assertNotEmpty( $store->calls );

		foreach ( $store->calls as $args ) {
			$this->assertInstanceOf( DateTime::class, $args['date'] );
			$this->assertSame( $since, $args['date']->getTimestamp() );
		}
	}

	/**
	 * logic: a failed job's log message that quotes the private feed file reaches get-last-errors masked, before the 200-character cut.
	 */
	public function test_failed_job_message_hides_the_random_part(): void {
		$key = '9f3c2a7b1e4d6c8a';

		Functions\when( 'get_option' )->alias(
			static function ( $name, $default_value = false ) use ( $key ) {
				return Dicha_Skroutz_Feed_File_Name::OPTION_KEY === $name ? $key : $default_value;
			}
		);
		Functions\when( 'wp_strip_all_tags' )->returnArg();
		Functions\when( 'admin_url' )->returnArg();

		$long = str_repeat( 'x', 170 ) . ' /dc-export-feeds/skroutz-' . $key . '.xml';
		$logs = [ new class( $long ) {

			private $message;

			public function __construct( $message ) {
				$this->message = $message;
			}

			public function get_message() {
				return $this->message;
			}
		} ];

		ActionScheduler::$store  = new class() {

			public function get_date( $id ) {
				return new DateTime( '@1700000000' );
			}
		};
		ActionScheduler::$logger = new class( $logs ) {

			private $logs;

			public function __construct( $logs ) {
				$this->logs = $logs;
			}

			public function get_logs( $id ) {
				return $this->logs;
			}
		};

		$method = new ReflectionMethod( Dicha_Skroutz_Feed_Agent_Status::class, 'failed_job_item' );
		$method->setAccessible( true );
		$item = $method->invoke( new Dicha_Skroutz_Feed_Agent_Status(), 'dicha_skroutz_feed_monitor', 5, 1 );

		$this->assertStringNotContainsString( '9f3c', $item['message'] );
		$this->assertStringContainsString( '/skroutz-[hid', $item['message'] );
	}

	/**
	 * regression: on a host without hard links the old file is the feed until the first private one exists, so the status checks do not report it missing (F-UP-017-04).
	 */
	public function test_feed_file_is_the_old_file_until_the_private_one_exists(): void {
		$key  = '9f3c2a7b1e4d6c8a';
		$base = sys_get_temp_dir() . '/dicha-skroutz-status-' . bin2hex( random_bytes( 4 ) );
		$dir  = $base . '/dc-export-feeds/';

		mkdir( $dir, 0777, true );
		touch( $dir . 'skroutz.xml' );

		Functions\when( 'wp_upload_dir' )->justReturn( [ 'basedir' => $base ] );
		Functions\when( 'trailingslashit' )->alias( fn( $value ) => rtrim( $value, '/\\' ) . '/' );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_option' )->alias(
			static function ( $name, $default_value = false ) use ( $key ) {
				$stored = [
					Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE => 'yes',
					Dicha_Skroutz_Feed_File_Name::OPTION_KEY     => $key,
				];

				return $stored[ $name ] ?? $default_value;
			}
		);

		$method = new ReflectionMethod( Dicha_Skroutz_Feed_Agent_Status::class, 'feed_file' );
		$method->setAccessible( true );
		$status = new Dicha_Skroutz_Feed_Agent_Status();

		$this->assertSame( $dir . 'skroutz.xml', $method->invoke( $status ) );

		touch( $dir . 'skroutz-' . $key . '.xml' );

		$this->assertSame( $dir . 'skroutz-' . $key . '.xml', $method->invoke( $status ) );

		unlink( $dir . 'skroutz.xml' );
		unlink( $dir . 'skroutz-' . $key . '.xml' );
		rmdir( $dir );
		rmdir( $base );
	}
}
