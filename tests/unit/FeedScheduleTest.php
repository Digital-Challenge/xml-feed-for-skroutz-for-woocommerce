<?php
/**
 * Tests for the option hooks that schedule the feed generation and the monitor.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-monitor.php';

class FeedScheduleTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();

		Functions\when( 'wc_string_to_bool' )->alias(
			function ( $value ) {
				return is_bool( $value ) ? $value : ( 'yes' === strtolower( $value ) || 1 === $value || 'true' === strtolower( $value ) || '1' === $value );
			}
		);
		Functions\when( 'as_has_scheduled_action' )->justReturn( false );
		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public function cron_hours(): array {
		return [
			'every hour'     => [ 1, '15 * * * *' ],
			'every 6 hours'  => [ 6, '15 */6 * * *' ],
			'every 24 hours' => [ 24, '15 */24 * * *' ],
		];
	}

	/**
	 * logic: a saved cron value schedules the generation with the cron string of the hour interval.
	 *
	 * @dataProvider cron_hours
	 */
	public function test_cron_update_schedules_generation( int $hours, string $expected ): void {

		$value = [ 'h' => $hours, 'm' => 15 ];

		Functions\expect( 'as_unschedule_all_actions' )->once()->with( 'dicha_skroutz_feed_generation', [], 'dicha_feeds_generation' );
		Functions\expect( 'as_schedule_cron_action' )->once()->with( \Mockery::type( 'int' ), $expected, 'dicha_skroutz_feed_generation', [], 'dicha_feeds_generation', true, 9 );

		$this->assertSame( $value, Dicha_Skroutz_Feed_Monitor::on_cron_option_update( $value ) );
	}

	/**
	 * logic: an empty hour unschedules the generation and schedules nothing.
	 */
	public function test_cron_update_with_empty_hour_unschedules(): void {

		$value = [ 'h' => '', 'm' => 0 ];

		Functions\expect( 'as_unschedule_all_actions' )->once();
		Functions\expect( 'as_schedule_cron_action' )->never();

		$this->assertSame( $value, Dicha_Skroutz_Feed_Monitor::on_cron_option_update( $value ) );
	}

	/**
	 * logic: a value that is not an array with the key h leaves the schedule as it is.
	 */
	public function test_cron_update_with_other_value_changes_nothing(): void {

		Functions\expect( 'as_unschedule_all_actions' )->never();
		Functions\expect( 'as_schedule_cron_action' )->never();

		$this->assertSame( 'x', Dicha_Skroutz_Feed_Monitor::on_cron_option_update( 'x' ) );
		$this->assertSame( [ 'm' => 1 ], Dicha_Skroutz_Feed_Monitor::on_cron_option_update( [ 'm' => 1 ] ) );
	}

	/**
	 * regression: an invalid hour or minute written by WP-CLI or code leaves the schedule as it is.
	 */
	public function test_cron_update_with_invalid_hour_or_minute_changes_nothing(): void {

		Functions\expect( 'as_unschedule_all_actions' )->never();
		Functions\expect( 'as_schedule_cron_action' )->never();

		foreach ( [ [ 'h' => 'x' ], [ 'h' => 25, 'm' => 0 ], [ 'h' => 0, 'm' => 0 ], [ 'h' => 2, 'm' => 60 ], [ 'h' => '2.5', 'm' => 0 ] ] as $value ) {
			$this->assertSame( $value, Dicha_Skroutz_Feed_Monitor::on_cron_option_update( $value ) );
		}
	}

	/**
	 * regression: an empty hour with an empty minute (WP-CLI) still unschedules and schedules nothing.
	 */
	public function test_cron_update_with_empty_hour_and_minute_unschedules(): void {

		$value = [ 'h' => '', 'm' => '' ];

		Functions\expect( 'as_unschedule_all_actions' )->once();
		Functions\expect( 'as_schedule_cron_action' )->never();

		$this->assertSame( $value, Dicha_Skroutz_Feed_Monitor::on_cron_option_update( $value ) );
	}

	/**
	 * logic: add_option of the cron option schedules the same way.
	 */
	public function test_cron_add_schedules_generation(): void {

		Functions\expect( 'as_unschedule_all_actions' )->once();
		Functions\expect( 'as_schedule_cron_action' )->once()->with( \Mockery::type( 'int' ), '0 */6 * * *', 'dicha_skroutz_feed_generation', [], 'dicha_feeds_generation', true, 9 );

		Dicha_Skroutz_Feed_Monitor::on_cron_option_add( 'dicha_skroutz_feed_cron', [ 'h' => 6, 'm' => 0 ] );
	}

	/**
	 * logic: the monitor option "yes" schedules the monitor, "" unschedules it; the value is returned unchanged.
	 */
	public function test_monitor_update_schedules_and_unschedules(): void {

		Functions\expect( 'as_schedule_recurring_action' )->once()->with( \Mockery::type( 'int' ), 3600, 'dicha_skroutz_feed_monitor', [], 'dicha_feeds_generation' );
		$this->assertSame( 'yes', Dicha_Skroutz_Feed_Monitor::on_monitor_option_update( 'yes' ) );

		Functions\when( 'as_has_scheduled_action' )->justReturn( true );
		Functions\expect( 'as_unschedule_all_actions' )->once()->with( 'dicha_skroutz_feed_monitor', [], 'dicha_feeds_generation' );
		$this->assertSame( '', Dicha_Skroutz_Feed_Monitor::on_monitor_option_update( '' ) );
	}

	/**
	 * logic: add_option of the monitor option schedules the monitor.
	 */
	public function test_monitor_add_schedules_monitor(): void {

		Functions\expect( 'as_schedule_recurring_action' )->once();

		Dicha_Skroutz_Feed_Monitor::on_monitor_option_add( 'dicha_skroutz_feed_monitor_enabled', 'yes' );
	}
}
