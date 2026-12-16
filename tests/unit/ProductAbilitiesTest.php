<?php
/**
 * Tests for the access of the two product abilities: the capability and the registration by level.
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
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-scan-window.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-missing-data-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-generation-stats-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-setting-values.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-setting-values-abilities.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-product-abilities.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';

class ProductAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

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
		Functions\when( 'wp_load_alloptions' )->justReturn( [] );
	}

	/**
	 * security: the capability is manage_options, and a user without it is refused.
	 */
	public function test_can_read_needs_manage_options(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		$this->assertFalse( Dicha_Skroutz_Feed_Product_Abilities::can_read() );

		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( true );
		$this->assertTrue( Dicha_Skroutz_Feed_Product_Abilities::can_read() );
	}

	/**
	 * security: both abilities use that permission, and none is a write.
	 */
	public function test_definitions_are_read_only_with_the_capability_check(): void {
		foreach ( ( new Dicha_Skroutz_Feed_Product_Abilities() )->definitions() as $definition ) {
			$this->assertSame( 'read', $definition['level'] );
			$this->assertTrue( $definition['readonly'] );
			$this->assertSame( [ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ], $definition['permission'] );
		}
	}

	/**
	 * security: both abilities declare the settings capability to WordPress 7.2+.
	 */
	public function test_definitions_declare_the_settings_capability(): void {
		foreach ( ( new Dicha_Skroutz_Feed_Product_Abilities() )->definitions() as $definition ) {
			$this->assertSame( [ 'manage_options' ], $definition['capabilities'] );
		}
	}

	/**
	 * security: at level off neither ability is registered.
	 */
	public function test_nothing_is_registered_at_level_off(): void {
		$this->level( 'off' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$this->assertSame( [], $this->registered );
	}

	/**
	 * security: at level read both are registered, read only, behind the capability check.
	 */
	public function test_both_are_registered_at_level_read(): void {
		$this->level( 'read' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		foreach ( [ 'explain-product', 'preview-product-entry' ] as $name ) {
			$args = $this->registered[ 'xml-feed-for-skroutz-for-woocommerce/' . $name ] ?? null;
			$this->assertNotNull( $args, $name );
			$this->assertTrue( $args['meta']['annotations']['readonly'] );
			$this->assertSame( [ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ], $args['permission_callback'] );
		}
	}
}
