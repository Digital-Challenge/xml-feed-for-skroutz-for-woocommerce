<?php
/**
 * Tests for the action the creator fires at the end of a generation.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class GenerationFinishedTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Payloads of the action, one per do_action() call.
	 *
	 * @var array<int, mixed>
	 */
	private array $fired = [];

	protected function set_up(): void {
		parent::set_up();

		$this->fired = [];

		Functions\when( 'doing_action' )->justReturn( false );
		Functions\when( 'do_action' )->alias(
			function ( $hook, ...$args ) {
				if ( 'dicha_skroutz_feed/generation/finished' === $hook ) {
					$this->fired[] = $args;
				}
			}
		);
	}

	/**
	 * Fires generation_finished() on a creator holding the given state.
	 *
	 * @param string               $result Result passed to the method.
	 * @param array<string, mixed> $state  Private properties to set.
	 */
	private function finish( string $result, array $state ): void {
		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );

		$state += [
			'start_full_time' => microtime( true ) - 2.0,
			'memory_limit'    => '536870912',
		];

		foreach ( $state as $name => $value ) {
			$property = new ReflectionProperty( $creator, $name );
			$property->setAccessible( true );
			$property->setValue( $creator, $value );
		}

		$method = new ReflectionMethod( $creator, 'generation_finished' );
		$method->setAccessible( true );
		$method->invoke( $creator, $result );
	}

	/**
	 * Kind: data. a successful run fires the action once with the 13 keys and the values of the creator.
	 */
	public function test_success_fires_once_with_the_run_numbers(): void {

		$this->finish(
			'success',
			[
				'start_memory'       => 100,
				'peak_memory_before' => 150,
				'products_queried'   => 5,
				'products_for_export'  => [ 'a' => [], 'b' => [], 'c' => [] ],
				'products_with_errors' => [ 'd' => [] ],
			]
		);

		$this->assertCount( 1, $this->fired );
		$run = $this->fired[0][0];

		$this->assertSame(
			[ 'feed_type', 'started_at', 'duration', 'memory_start', 'memory_peak_before', 'memory_peak', 'memory_limit', 'products_queried', 'products_exported', 'products_skipped', 'result', 'errors', 'trigger' ],
			array_keys( $run )
		);
		$this->assertSame( 'skroutz', $run['feed_type'] );
		$this->assertSame( 'success', $run['result'] );
		$this->assertSame( [], $run['errors'] );
		$this->assertSame( 100, $run['memory_start'] );
		$this->assertSame( 150, $run['memory_peak_before'] );
		$this->assertSame( 536870912, $run['memory_limit'] );
		$this->assertSame( 5, $run['products_queried'] );
		$this->assertSame( 3, $run['products_exported'] );
		$this->assertSame( 1, $run['products_skipped'] );
		$this->assertGreaterThanOrEqual( 2.0, $run['duration'] );
		$this->assertGreaterThan( 0, $run['memory_peak'] );
	}

	/**
	 * Kind: data. a failed run sends the error messages, a lock-lost run its own result.
	 */
	public function test_failed_and_lock_lost_results_are_sent(): void {

		$this->finish( 'failed', [ 'xml_creation_errors' => [ 'Could not create the file: /x/skroutz.xml' ] ] );
		$this->finish( 'lock_lost', [] );

		$this->assertCount( 2, $this->fired );
		$this->assertSame( 'failed', $this->fired[0][0]['result'] );
		$this->assertSame( [ 'Could not create the file: /x/skroutz.xml' ], $this->fired[0][0]['errors'] );
		$this->assertSame( 'lock_lost', $this->fired[1][0]['result'] );
	}

	/**
	 * Calls a private method of a creator after setting private properties.
	 *
	 * @param Dicha_Skroutz_Feed_Creator $creator Creator.
	 * @param string                     $method  Method name.
	 * @param array<string, mixed>       $state   Private properties to set.
	 *
	 * @return mixed
	 */
	private function call( Dicha_Skroutz_Feed_Creator $creator, string $method, array $state = [] ) {
		foreach ( $state as $name => $value ) {
			$property = new ReflectionProperty( $creator, $name );
			$property->setAccessible( true );
			$property->setValue( $creator, $value );
		}
		$m = new ReflectionMethod( $creator, $method );
		$m->setAccessible( true );

		return $m->invoke( $creator );
	}

	/**
	 * Reads a private property.
	 *
	 * @param Dicha_Skroutz_Feed_Creator $creator Creator.
	 * @param string                     $name    Property.
	 *
	 * @return mixed
	 */
	private function read( Dicha_Skroutz_Feed_Creator $creator, string $name ) {
		$property = new ReflectionProperty( $creator, $name );
		$property->setAccessible( true );

		return $property->getValue( $creator );
	}

	/**
	 * Kind: data. the count taken with the nodes is the one sent, and take_nodes() empties the property.
	 */
	public function test_taken_nodes_keep_their_count(): void {

		$this->finish( 'success', [ 'products_for_export' => [], 'nodes_count' => 3 ] );
		$this->assertSame( 3, $this->fired[0][0]['products_exported'] );

		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );
		$nodes   = $this->call( $creator, 'take_nodes', [ 'products_for_export' => [ 'a' => 1, 'b' => 2, 'c' => 3 ] ] );

		$this->assertCount( 3, $nodes );
		$this->assertSame( 3, $this->read( $creator, 'nodes_count' ) );
		$this->assertSame( [], $this->read( $creator, 'products_for_export' ) );
	}

	/**
	 * Kind: regression. a second run on the same object starts empty and reports only its own numbers.
	 */
	public function test_second_run_does_not_carry_the_first(): void {

		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );
		$this->call(
			$creator,
			'reset_run_state',
			[
				'products_for_export'  => [ 1, 2, 3 ],
				'products_with_errors' => [ 1 ],
				'xml_creation_errors'  => [ 'x' ],
				'nodes_count'          => 5,
			]
		);

		$this->assertSame( [], $this->read( $creator, 'products_for_export' ) );
		$this->assertSame( [], $this->read( $creator, 'products_with_errors' ) );
		$this->assertSame( [], $this->read( $creator, 'xml_creation_errors' ) );
		$this->assertNull( $this->read( $creator, 'nodes_count' ) );

		$this->finish( 'success', [ 'products_for_export' => [ 'a' => 1, 'b' => 2 ] ] );
		$run = $this->fired[0][0];
		$this->assertSame( 2, $run['products_exported'] );
		$this->assertSame( 0, $run['products_skipped'] );
		$this->assertSame( [], $run['errors'] );
	}

	/**
	 * Kind: regression. a lost lock fires once with the count and then drops the array.
	 */
	public function test_lost_run_fires_once_and_frees_the_array(): void {

		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );
		$this->call(
			$creator,
			'end_lost_run',
			[
				'start_full_time'     => microtime( true ),
				'memory_limit'        => '1',
				'products_for_export' => [ 1, 2, 3 ],
			]
		);

		$this->assertCount( 1, $this->fired );
		$this->assertSame( 'lock_lost', $this->fired[0][0]['result'] );
		$this->assertSame( 3, $this->fired[0][0]['products_exported'] );
		$this->assertSame( [], $this->read( $creator, 'products_for_export' ) );
	}
}
