<?php
/**
 * Tests for the settings an AI assistant changes: the template's update_setting() run with this plugin's registry and sanitizers.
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
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';

class AgentSettingChangesTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * The stored options the stubs return.
	 *
	 * @var array<string, mixed>
	 */
	private array $stored = [];

	private Dicha_Skroutz_Feed_Abilities $abilities;

	protected function set_up(): void {
		parent::set_up();

		$this->stored    = [];
		$this->abilities = new Dicha_Skroutz_Feed_Abilities();

		Functions\stubs(
			[
				'wc_clean'      => static function ( $value ) {
					return is_array( $value ) ? array_map( 'wc_clean', $value ) : trim( strip_tags( (string) $value ) );
				},
				'wp_json_encode' => static function ( $value ) {
					return json_encode( $value );
				},
				'is_wp_error'   => static function ( $value ) {
					return $value instanceof WP_Error;
				},
			]
		);
		Functions\when( 'get_option' )->alias(
			function ( $option, $default = false ) {
				return array_key_exists( $option, $this->stored ) ? $this->stored[ $option ] : $default;
			}
		);
		Functions\when( 'current_filter' )->justReturn( '' );
	}

	/**
	 * @return array<string, array{0: string, 1: mixed}>
	 */
	public function access_settings(): array {
		return [
			'level' => [ 'agent_access', 'read_changes' ],
			'until' => [ 'agent_access_until', 'permanent' ],
		];
	}

	/**
	 * security: an assistant can never change the access level, whatever the registry says: nothing is written.
	 *
	 * @dataProvider access_settings
	 */
	public function test_access_settings_are_not_changeable( string $setting, $value ): void {

		Functions\expect( 'update_option' )->never();

		$result = $this->abilities->update_setting( [ 'setting' => $setting, 'value' => $value ], true );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dc_not_changeable', $result->get_error_code() );
	}

	/**
	 * @return array<string, array{0: string, 1: mixed, 2: array}>
	 */
	public function cron_changes(): array {
		return [
			'hours'        => [ 'cron_hours', '6', [ 'h' => 6, 'm' => 50 ] ],
			'minute'       => [ 'cron_minute', 15, [ 'h' => 4, 'm' => 15 ] ],
			'no wp cron'   => [ 'cron_hours', '', [ 'h' => '', 'm' => 50 ] ],
		];
	}

	/**
	 * logic: changing one key of the schedule keeps the other and saves what the form's sanitizer gives.
	 *
	 * @dataProvider cron_changes
	 */
	public function test_cron_change_keeps_the_other_key( string $setting, $value, array $expected ): void {

		$this->stored['dicha_skroutz_feed_cron'] = [ 'h' => 4, 'm' => 50 ];

		Functions\expect( 'update_option' )->once()->with( 'dicha_skroutz_feed_cron', $expected );

		$result = $this->abilities->update_setting( [ 'setting' => $setting, 'value' => $value ], true );

		$this->assertIsArray( $result );
	}

	/**
	 * logic: a markup that is not a non-negative number is rejected and nothing is saved.
	 */
	public function test_markup_that_is_not_a_number_is_rejected(): void {

		$this->stored['dicha_skroutz_feed_global_markup'] = '10';

		Functions\expect( 'update_option' )->never();

		$result = $this->abilities->update_setting( [ 'setting' => 'global_markup', 'value' => 'abc' ], true );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'dc_value_rejected', $result->get_error_code() );
	}
}
