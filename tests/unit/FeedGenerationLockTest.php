<?php
/**
 * Tests for the lock that keeps one generation of a feed type running at a time.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class FeedGenerationLockTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Mock of $wpdb whose prepare() returns "<sql>|<arg>|<arg>" so the queries can be told apart.
	 *
	 * @var \Mockery\MockInterface
	 */
	private $wpdb;

	protected function set_up(): void {
		parent::set_up();

		$this->wpdb          = Mockery::mock();
		$this->wpdb->options = 'wp_options';
		$this->wpdb->shouldReceive( 'prepare' )->andReturnUsing(
			function ( $sql, ...$args ) {
				return $sql . '|' . implode( '|', $args );
			}
		);
		$GLOBALS['wpdb'] = $this->wpdb;

		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'wp_generate_password' )->justReturn( 'abc' );
		Functions\when( 'wp_cache_delete' )->justReturn( true );
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'] );
		parent::tear_down();
	}

	/**
	 * regression: a second run while the lock is held returns false and generates nothing.
	 */
	public function test_second_run_while_locked_does_not_generate(): void {

		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->andReturn( (string) ( time() - 60 ) );
		Functions\expect( 'apply_filters' )->never();
		Functions\when( 'get_option' )->justReturn( 'disabled' );

		$creator = new Dicha_Skroutz_Feed_Creator();

		$this->assertFalse( $creator->create_feed() );
		$this->assertTrue( $creator->was_blocked_by_lock() );
	}

	/**
	 * regression: a lock older than 30 minutes is taken over only when the compare-and-swap updates one row.
	 */
	public function test_stale_lock_is_taken_over_only_with_compare_and_swap(): void {

		$stale = (string) ( time() - Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER - 10 );
		$this->wpdb->shouldReceive( 'get_var' )->andReturn( $stale );
		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^UPDATE.*option_value = %s WHERE option_name = %s AND option_value = %s\|[^|]+\|[a-z_]+feed_a\|' . $stale . '$/' ) )->andReturn( 1, 0 );

		$this->assertTrue( ( new Dicha_Skroutz_Feed_Generation_Lock( 'feed_a' ) )->acquire() );
		// someone else took it over first: the CAS updates no row
		$this->assertFalse( ( new Dicha_Skroutz_Feed_Generation_Lock( 'feed_a' ) )->acquire() );
	}

	/**
	 * regression: the lock is released (own token only) after the generation throws.
	 */
	public function test_lock_is_released_after_an_exception(): void {

		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE.*\|[a-z_]+skroutz\|\d+:abc$/' ) )->andReturn( 1 );
		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return $default_value;
			}
		);
		Functions\when( 'apply_filters' )->alias(
			function () {
				throw new RuntimeException( 'generation crashed' );
			}
		);

		$this->expectExceptionMessage( 'generation crashed' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed();
	}

	/**
	 * regression: releasing a lock that was never taken by this run deletes nothing.
	 */
	public function test_release_without_own_token_deletes_nothing(): void {

		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->andReturn( (string) time() );
		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^DELETE/' ) )->never();

		$lock = new Dicha_Skroutz_Feed_Generation_Lock( 'skroutz' );

		$this->assertFalse( $lock->acquire() );
		$lock->release();
	}

	/**
	 * regression: two feed types use different lock options, so they do not block each other.
	 */
	public function test_feed_types_use_different_lock_names(): void {

		$this->assertNotSame(
			( new Dicha_Skroutz_Feed_Generation_Lock( 'skroutz' ) )->get_option_name(),
			( new Dicha_Skroutz_Feed_Generation_Lock( 'bestprice' ) )->get_option_name()
		);
	}

	/**
	 * Takes a lock on the mocked database (the INSERT adds a row) and makes its last heartbeat old enough for a new one.
	 */
	private function take_lock(): Dicha_Skroutz_Feed_Generation_Lock {

		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 1 );

		$lock = new Dicha_Skroutz_Feed_Generation_Lock( 'skroutz' );
		$lock->acquire();

		$beat = new ReflectionProperty( $lock, 'last_beat' );
		$beat->setAccessible( true );
		$beat->setValue( $lock, 0 );

		return $lock;
	}

	/**
	 * regression: the heartbeat writes a new token with the current time and the release then deletes that new token.
	 */
	public function test_heartbeat_updates_the_token(): void {

		$lock = $this->take_lock();

		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^UPDATE.*\|\d+:abc\|[a-z_]+skroutz\|\d+:abc$/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE/' ) )->andReturn( 1 );

		$this->assertTrue( $lock->refresh() );
		// throttled: no second write within 30 seconds
		$this->assertTrue( $lock->refresh() );
		$lock->release();
	}

	/**
	 * regression: a run that lost its lock stops (no final files) and never deletes the lock of the new owner.
	 */
	public function test_lost_lock_stops_the_run(): void {

		$lock = $this->take_lock();

		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^UPDATE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^DELETE/' ) )->never();
		Functions\when( 'get_option' )->justReturn( 'disabled' );

		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );
		foreach ( [ 'lock' => $lock ] as $name => $value ) {
			$property = new ReflectionProperty( $creator, $name );
			$property->setAccessible( true );
			$property->setValue( $creator, $value );
		}

		$heartbeat = new ReflectionMethod( $creator, 'heartbeat' );
		$heartbeat->setAccessible( true );
		$heartbeat->invoke( $creator );

		$lost = new ReflectionProperty( $creator, 'lock_lost' );
		$lost->setAccessible( true );
		$this->assertTrue( $lost->getValue( $creator ) );

		$lock->release();
	}

	/**
	 * regression: a lock without heartbeat is stale after 10 minutes, not before.
	 */
	public function test_lock_is_stale_after_ten_minutes(): void {

		$this->assertSame( 600, Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER );

		$this->wpdb->shouldReceive( 'query' )->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->andReturn( (string) ( time() - 500 ) );

		$this->assertFalse( ( new Dicha_Skroutz_Feed_Generation_Lock( 'skroutz' ) )->acquire() );
	}
}
