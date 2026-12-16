<?php
/**
 * Tests for the get-skroutz-feed-rules ability: access, registration by level and the call.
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
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-rules-file.php';
require_once dirname( __DIR__, 2 ) . '/includes/ai/class-dc-skroutz-feed-rules-abilities.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';

class RulesAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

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
	 * Kind: security. the permission is the manage_options check, and the ability is a read.
	 */
	public function test_definition_is_read_only_behind_the_capability_check(): void {
		$definition = ( new Dicha_Skroutz_Feed_Rules_Abilities() )->definitions()['get-skroutz-feed-rules'];

		$this->assertSame( 'read', $definition['level'] );
		$this->assertTrue( $definition['readonly'] );
		$this->assertSame( [ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ], $definition['permission'] );

		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		$this->assertFalse( call_user_func( $definition['permission'] ) );
	}

	/**
	 * Kind: security. the ability declares the settings capability to WordPress 7.2+.
	 */
	public function test_definition_declares_the_settings_capability(): void {
		$definition = ( new Dicha_Skroutz_Feed_Rules_Abilities() )->definitions()['get-skroutz-feed-rules'];

		$this->assertSame( [ 'manage_options' ], $definition['capabilities'] );
	}

	/**
	 * Kind: security. at level off the ability is not registered.
	 */
	public function test_not_registered_at_level_off(): void {
		$this->level( 'off' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$this->assertArrayNotHasKey( 'xml-feed-for-skroutz-for-woocommerce/get-skroutz-feed-rules', $this->registered );
	}

	/**
	 * Kind: security. at level read it is registered, read only.
	 */
	public function test_registered_read_only_at_level_read(): void {
		$this->level( 'read' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$args = $this->registered['xml-feed-for-skroutz-for-woocommerce/get-skroutz-feed-rules'] ?? null;
		$this->assertNotNull( $args );
		$this->assertTrue( $args['meta']['annotations']['readonly'] );
		$this->assertArrayHasKey( 'xml-feed-for-skroutz-for-woocommerce/explain-product', $this->registered );
	}

	/**
	 * Kind: logic. rules() passes sections on to the file reader.
	 */
	public function test_rules_passes_the_sections_on(): void {
		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'plugin_dir_path' )->alias(
			static function ( $file ) {
				return dirname( $file ) . '/';
			}
		);

		$result = ( new Dicha_Skroutz_Feed_Rules_Abilities() )->rules( [ 'sections' => [ 'nope_section' ] ] );

		if ( is_wp_error( $result ) ) {
			$this->fail( 'The shipped file should be readable.' );
		}
		$this->assertSame( [], $result['sections'] );
		$this->assertSame( [ 'nope_section' ], $result['unknown_sections'] );
	}

	/**
	 * Kind: logic. A missing rules file comes back from rules() as the reader's error, not as sections.
	 */
	public function test_rules_returns_the_reader_error_when_the_file_is_missing(): void {
		$cache = new ReflectionProperty( Dicha_Skroutz_Feed_Rules_File::class, 'cache' );
		$cache->setAccessible( true );
		$cache->setValue( null, null );
		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'plugin_dir_path' )->justReturn( __DIR__ . '/no-such-folder/' );

		$result = ( new Dicha_Skroutz_Feed_Rules_Abilities() )->rules( [] );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'dicha_skroutz_feed_rules_unavailable', $result->get_error_code() );
	}
}
