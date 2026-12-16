<?php
/**
 * Tests for the last-run reader (spec 021, requirements 2, 3 and 6).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-last-run.php';

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

class LastRunTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	/**
	 * Hours the filter returns.
	 *
	 * @var float
	 */
	private float $hours = 4.0;

	protected function set_up(): void {
		parent::set_up();

		$this->install_option_store();
		$this->hours = 4.0;
		Functions\when( 'apply_filters' )->alias( fn( $hook, $value ) => $this->hours );
	}

	/**
	 * data: the text 1.0.x wrote is never a time, but the option still exists.
	 */
	public function test_the_text_of_version_1_0_x_reads_as_never(): void {
		$this->options[ Dicha_Skroutz_Feed_Last_Run::OPTION ] = '15/12/2024 10:00:00';

		$this->assertNull( Dicha_Skroutz_Feed_Last_Run::time() );
		$this->assertNull( Dicha_Skroutz_Feed_Last_Run::iso() );
		$this->assertTrue( Dicha_Skroutz_Feed_Last_Run::recorded() );
	}

	/**
	 * data: the stored format of the option is the integer time, saved without autoload.
	 */
	public function test_record_stores_the_integer_time_without_autoload(): void {
		Dicha_Skroutz_Feed_Last_Run::record( 1797342229 );

		$this->assertSame( [ [ 'update_option', 'dicha_skroutz_feed_last_run', 1797342229, false ] ], $this->option_writes );
		$this->assertSame( 1797342229, Dicha_Skroutz_Feed_Last_Run::time() );
	}

	/**
	 * regression: 0, a negative number or an empty value is never 1970.
	 */
	public function test_values_that_are_not_a_positive_time_read_as_never(): void {
		foreach ( [ '0', 0, '-5', '' ] as $value ) {
			$this->options[ Dicha_Skroutz_Feed_Last_Run::OPTION ] = $value;
			$this->assertNull( Dicha_Skroutz_Feed_Last_Run::time() );
		}

		unset( $this->options[ Dicha_Skroutz_Feed_Last_Run::OPTION ] );
		$this->assertNull( Dicha_Skroutz_Feed_Last_Run::time() );
		$this->assertFalse( Dicha_Skroutz_Feed_Last_Run::recorded() );

		foreach ( [ '1797342229', 1797342229 ] as $value ) {
			$this->options[ Dicha_Skroutz_Feed_Last_Run::OPTION ] = $value;
			$this->assertSame( 1797342229, Dicha_Skroutz_Feed_Last_Run::time() );
			$this->assertSame( gmdate( 'c', 1797342229 ), Dicha_Skroutz_Feed_Last_Run::iso() );
		}
	}

	/**
	 * regression: the staleness boundary is the floor of hours times 3600, and never-generated is not stale.
	 */
	public function test_staleness_boundary(): void {
		$time = 1797342229;

		$this->assertFalse( Dicha_Skroutz_Feed_Last_Run::is_stale( $time + 99999 ) );

		$this->options[ Dicha_Skroutz_Feed_Last_Run::OPTION ] = $time;

		$this->hours = 1.5;
		$this->assertFalse( Dicha_Skroutz_Feed_Last_Run::is_stale( $time + 5400 ) );
		$this->assertTrue( Dicha_Skroutz_Feed_Last_Run::is_stale( $time + 5401 ) );

		$this->hours = 0.0005;
		$this->assertFalse( Dicha_Skroutz_Feed_Last_Run::is_stale( $time + 1 ) );
		$this->assertTrue( Dicha_Skroutz_Feed_Last_Run::is_stale( $time + 2 ) );
	}
}
