<?php
/**
 * Tests for the find-products-missing-data ability: access, registration by level and the call.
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

class MissingDataAbilitiesTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * What wp_register_ability() received: name => args.
	 *
	 * @var array<string, array>
	 */
	private array $registered = [];

	protected function set_up(): void {
		parent::set_up();
		Functions\when( 'rest_sanitize_boolean' )->alias(
			fn( $value ) => is_string( $value ) && in_array( strtolower( $value ), [ 'false', '0', '' ], true ) ? false : (bool) $value
		);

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
		$definition = ( new Dicha_Skroutz_Feed_Missing_Data_Abilities() )->definitions()['find-products-missing-data'];

		$this->assertSame( 'read', $definition['level'] );
		$this->assertTrue( $definition['readonly'] );
		$this->assertSame( [ 'manage_options' ], $definition['capabilities'] );

		Functions\expect( 'current_user_can' )->once()->with( 'manage_options' )->andReturn( false );
		$this->assertFalse( call_user_func( $definition['permission'] ) );
	}

	/**
	 * Kind: regression. feed_code is a string (or null) in the output schema, as scan() returns it.
	 */
	public function test_output_schema_feed_code_is_a_string(): void {
		$definition = ( new Dicha_Skroutz_Feed_Missing_Data_Abilities() )->definitions()['find-products-missing-data'];
		$json       = (string) wp_json_encode( $definition );
		$schema     = $definition['output_schema'] ?? null;

		$this->assertIsArray( $schema, $json );
		$type = $schema['properties']['products']['items']['properties']['problems']['items']['properties']['feed_code']['type'];
		$this->assertSame( [ 'string', 'null' ], $type );
	}

	/**
	 * Kind: security. at level off the ability is not registered.
	 */
	public function test_not_registered_at_level_off(): void {
		$this->level( 'off' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$this->assertArrayNotHasKey( 'xml-feed-for-skroutz-for-woocommerce/find-products-missing-data', $this->registered );
	}

	/**
	 * Kind: security. at level read it is registered, read only.
	 */
	public function test_registered_read_only_at_level_read(): void {
		$this->level( 'read' );

		( new Dicha_Skroutz_Feed_Abilities() )->register_abilities();

		$args = $this->registered['xml-feed-for-skroutz-for-woocommerce/find-products-missing-data'] ?? null;
		$this->assertNotNull( $args );
		$this->assertTrue( $args['meta']['annotations']['readonly'] );
	}

	/**
	 * Kind: logic. find() passes the defaults when the input is empty.
	 */
	public function test_find_uses_the_defaults(): void {
		$scanner = Mockery::mock( Dicha_Skroutz_Feed_Missing_Data::class );
		$scanner->shouldReceive( 'scan' )->once()->with( 0, 50, false, false )->andReturn( [ 'done' => true ] );

		$this->assertSame( [ 'done' => true ], ( new Dicha_Skroutz_Feed_Missing_Data_Abilities( $scanner ) )->find( [] ) );
	}

	/**
	 * Kind: logic. find() passes the cursor, the limit and the two switches on.
	 */
	public function test_find_passes_the_switches_on(): void {
		$scanner = Mockery::mock( Dicha_Skroutz_Feed_Missing_Data::class );
		$scanner->shouldReceive( 'scan' )->once()->with( 12, 7, true, true )->andReturn( [ 'done' => false ] );

		$input = [
			'after_id'           => 12,
			'limit'              => 7,
			'include_invalid'    => true,
			'include_image_size' => true,
		];
		$this->assertSame( [ 'done' => false ], ( new Dicha_Skroutz_Feed_Missing_Data_Abilities( $scanner ) )->find( $input ) );
	}

	/**
	 * Kind: regression. The strings "false", "0" and "" are false, "true" is true (rest_sanitize_boolean).
	 */
	public function test_find_reads_boolean_strings_as_booleans(): void {
		$scanner = Mockery::mock( Dicha_Skroutz_Feed_Missing_Data::class );
		$scanner->shouldReceive( 'scan' )->once()->with( 0, 50, false, false )->andReturn( [] );
		$scanner->shouldReceive( 'scan' )->once()->with( 0, 50, true, true )->andReturn( [ 'done' => true ] );
		$abilities = new Dicha_Skroutz_Feed_Missing_Data_Abilities( $scanner );

		$abilities->find(
			[
				'include_invalid'    => 'false',
				'include_image_size' => '0',
			]
		);
		$this->assertSame(
			[ 'done' => true ],
			$abilities->find(
				[
					'include_invalid'    => true,
					'include_image_size' => 'true',
				]
			)
		);
	}
}
