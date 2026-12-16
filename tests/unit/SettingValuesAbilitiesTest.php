<?php
/**
 * Tests for the list-setting-values ability: access, registration by level and the input.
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

class SettingValuesAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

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
		$definition = ( new Dicha_Skroutz_Feed_Setting_Values_Abilities() )->definitions()['list-setting-values'];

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

		$this->assertArrayNotHasKey( 'xml-feed-for-skroutz-for-woocommerce/list-setting-values', $this->registered );
	}

	/**
	 * Kind: security. at level read it is registered, read only.
	 */
	public function test_registered_read_only_at_level_read(): void {
		$this->level( 'read' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$args = $this->registered['xml-feed-for-skroutz-for-woocommerce/list-setting-values'] ?? null;
		$this->assertNotNull( $args );
		$this->assertTrue( $args['meta']['annotations']['readonly'] );
	}

	/**
	 * Kind: logic. empty strings and a missing input mean search "", offset 0, limit 50 and no values.
	 */
	public function test_empty_inputs_use_the_defaults(): void {
		$reader = Mockery::mock( Dicha_Skroutz_Feed_Setting_Values::class );
		$reader->shouldReceive( 'report' )->twice()->with( 'filter_tags', '', [], 0, 50 )->andReturn( [ 'offset' => 0 ] );

		$abilities = new Dicha_Skroutz_Feed_Setting_Values_Abilities( $reader );
		$this->assertSame( [ 'offset' => 0 ], $abilities->values( [ 'setting' => 'filter_tags' ] ) );
		$this->assertSame( [ 'offset' => 0 ], $abilities->values( [ 'setting' => 'filter_tags', 'search' => '', 'values' => '', 'offset' => '', 'limit' => '' ] ) );
	}

	/**
	 * Kind: logic. the given inputs reach the reader.
	 */
	public function test_inputs_are_passed_on(): void {
		$reader = Mockery::mock( Dicha_Skroutz_Feed_Setting_Values::class );
		$reader->shouldReceive( 'report' )->once()->with( 'color', 'red', [ '15' ], 20, 0 )->andReturn( [ 'offset' => 20 ] );

		$this->assertSame(
			[ 'offset' => 20 ],
			( new Dicha_Skroutz_Feed_Setting_Values_Abilities( $reader ) )->values( [ 'setting' => 'color', 'search' => 'red', 'values' => [ '15' ], 'offset' => 20, 'limit' => 0 ] )
		);
	}
}
