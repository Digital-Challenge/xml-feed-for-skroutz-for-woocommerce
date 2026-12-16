<?php
/**
 * Tests for the get-generation-stats ability: access, registration by level and the call.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-agent-access.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-change-log.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-product-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-product-field-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-product-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-rules-file.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-rules-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-scan-window.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-missing-data.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-missing-data-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-generation-stats-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-setting-values.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-setting-values-abilities.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';

class GenerationStatsAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * What wp_register_ability() received: name => args.
	 *
	 * @var array<string, array>
	 */
	private array $registered = [];

	protected function set_up(): void {
		parent::set_up();

		$this->registered = [];

		Functions\when( 'wp_json_file_decode' )->alias(
			static function ( $file ) {
				return json_decode( (string) file_get_contents( $file ), true );
			}
		);
		Functions\when( 'wp_register_ability' )->alias(
			function ( $name, $args ) {
				$this->registered[ $name ] = $args;
			}
		);
		Functions\when( 'wp_load_alloptions' )->justReturn( [] );
	}

	/**
	 * Stores the access level the template reads.
	 *
	 * @param string $level off or read.
	 */
	private function level( string $level ): void {
		Functions\when( 'get_option' )->alias(
			static function ( $option, $default_value = false ) use ( $level ) {
				return 'dicha_skroutz_feed_agent_access' === $option ? $level : $default_value;
			}
		);
	}

	/**
	 * Kind: security. the permission is the manage_options check, the ability a read, the capability declared.
	 */
	public function test_definition_is_read_only_behind_the_capability_check(): void {
		$definition = ( new Dicha_Skroutz_Feed_Generation_Stats_Abilities() )->definitions()['get-generation-stats'];

		$this->assertSame( 'read', $definition['level'] );
		$this->assertTrue( $definition['readonly'] );
		$this->assertSame( [ 'manage_options' ], $definition['capabilities'] );

		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		$this->assertFalse( call_user_func( $definition['permission'] ) );
	}

	/**
	 * Kind: security. at level off the ability is not registered.
	 */
	public function test_not_registered_at_level_off(): void {
		$this->level( 'off' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$this->assertArrayNotHasKey( 'xml-feed-for-skroutz-for-woocommerce/get-generation-stats', $this->registered );
	}

	/**
	 * Kind: security. at level read it is registered, read only.
	 */
	public function test_registered_read_only_at_level_read(): void {
		$this->level( 'read' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$args = $this->registered['xml-feed-for-skroutz-for-woocommerce/get-generation-stats'] ?? null;
		$this->assertNotNull( $args );
		$this->assertTrue( $args['meta']['annotations']['readonly'] );
	}

	/**
	 * Kind: logic. stats() passes every type and 10 runs when the input is empty or has empty values.
	 */
	public function test_stats_uses_the_defaults(): void {
		$store = Mockery::mock( Dicha_Skroutz_Feed_Generation_Stats::class );
		$store->shouldReceive( 'report' )->twice()->with( '', 10 )->andReturn( [ 'recorded' => 0 ] );

		$abilities = new Dicha_Skroutz_Feed_Generation_Stats_Abilities( $store );
		$this->assertSame( [ 'recorded' => 0 ], $abilities->stats( [] ) );
		$this->assertSame( [ 'recorded' => 0 ], $abilities->stats( [ 'feed_type' => '', 'limit' => '' ] ) );
	}

	/**
	 * Kind: logic. stats() passes the feed type and the limit on.
	 */
	public function test_stats_passes_the_inputs_on(): void {
		$store = Mockery::mock( Dicha_Skroutz_Feed_Generation_Stats::class );
		$store->shouldReceive( 'report' )->once()->with( 'bestprice', 1 )->andReturn( [ 'recorded' => 3 ] );

		$this->assertSame( [ 'recorded' => 3 ], ( new Dicha_Skroutz_Feed_Generation_Stats_Abilities( $store ) )->stats( [ 'feed_type' => 'bestprice', 'limit' => 1 ] ) );
	}
}
