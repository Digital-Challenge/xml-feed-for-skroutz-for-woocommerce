<?php
/**
 * Tests for the sanitizers of the settings form: the format every option is stored in.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings-registry.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';

class SettingsSanitizeTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * The options of the stored values the stubs return.
	 *
	 * @var array<string, mixed>
	 */
	private array $stored = [];

	private Dicha_Skroutz_Feed_Settings $settings;

	protected function set_up(): void {
		parent::set_up();

		$this->stored   = [];
		$this->settings = new Dicha_Skroutz_Feed_Settings();

		Functions\stubs(
			[
				'__'            => null,
				'sanitize_key'  => static function ( $key ) {
					return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $key ) );
				},
				'wp_unslash'    => null,
				'sanitize_title' => static function ( $title ) {
					return strtolower( trim( (string) $title ) );
				},
				'wc_clean'      => static function ( $value ) {
					return is_array( $value ) ? array_map( 'wc_clean', $value ) : trim( strip_tags( (string) $value ) );
				},
				'sanitize_text_field' => static function ( $text ) {
					return trim( strip_tags( (string) $text ) );
				},
				'sanitize_email' => static function ( $email ) {
					return filter_var( trim( (string) $email ), FILTER_VALIDATE_EMAIL ) ? trim( (string) $email ) : '';
				},
			]
		);
		Functions\when( 'get_option' )->alias(
			function ( $option, $default = false ) {
				return array_key_exists( $option, $this->stored ) ? $this->stored[ $option ] : $default;
			}
		);
		Functions\when( 'current_filter' )->justReturn( '' );

		unset( $_POST['option_page'], $_POST[ Dicha_Skroutz_Feed_Settings::FORM_COMPLETE_FIELD ], $_SERVER['REQUEST_METHOD'] );
		unset( $GLOBALS['pagenow'], $GLOBALS['wp_settings_errors'] );
	}

	protected function tear_down(): void {
		unset( $_POST['option_page'], $_POST[ Dicha_Skroutz_Feed_Settings::FORM_COMPLETE_FIELD ], $_SERVER['REQUEST_METHOD'] );
		unset( $GLOBALS['pagenow'], $GLOBALS['wp_settings_errors'] );
		parent::tear_down();
	}

	/**
	 * Runs the sanitizer as register_setting() does: inside the sanitize_option_<option> filter.
	 */
	private function run_for( string $option, string $sanitizer, $input ) {
		Functions\when( 'current_filter' )->justReturn( 'sanitize_option_' . $option );

		return $this->settings->$sanitizer( $input );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: mixed, 3: mixed}>
	 */
	public function stored_formats(): array {
		return [
			'list posted'            => [ 'dicha_skroutz_feed_manufacturer', 'sanitize_attribute_list', [ 'pa_brand', ' pa_make<b>' ], [ 'pa_brand', 'pa_make' ] ],
			'list not posted'        => [ 'dicha_skroutz_feed_color', 'sanitize_attribute_list', null, [] ],
			'list empty'             => [ 'dicha_skroutz_feed_filter_tags', 'sanitize_attribute_list', [], [] ],
			'list not an array'      => [ 'dicha_skroutz_feed_size', 'sanitize_attribute_list', 'pa_size', [] ],
			'term ids'               => [ 'dicha_skroutz_feed_filter_categories', 'sanitize_attribute_list', [ '12', '40' ], [ '12', '40' ] ],
			'checkbox ticked'        => [ 'dicha_skroutz_feed_monitor_enabled', 'sanitize_yes_or_empty', 'yes', 'yes' ],
			'checkbox not posted'    => [ 'dicha_skroutz_feed_monitor_enabled', 'sanitize_yes_or_empty', null, '' ],
			'private ticked'         => [ 'dicha_skroutz_feed_private_file_name', 'sanitize_private_file_name', 'yes', 'yes' ],
			'private not posted'     => [ 'dicha_skroutz_feed_private_file_name', 'sanitize_private_file_name', null, '' ],
			'private other value'    => [ 'dicha_skroutz_feed_private_file_name', 'sanitize_private_file_name', 'on', '' ],
			'checkbox other value'   => [ 'dicha_skroutz_feed_include_backorders', 'sanitize_yes_or_empty', 'on', '' ],
			'availability key'       => [ 'dicha_skroutz_feed_availability', 'sanitize_availability', '2.5', '2.5' ],
			'description long'       => [ 'dicha_skroutz_feed_description', 'sanitize_description', 'long', 'long' ],
			'mode one'               => [ 'dicha_skroutz_incl_excl_mode_tags', 'sanitize_incl_excl_mode', '1', '1' ],
			'mode zero'              => [ 'dicha_skroutz_incl_excl_mode_categories', 'sanitize_incl_excl_mode', '0', '0' ],
			'log level'              => [ 'dicha_skroutz_feed_log_level', 'sanitize_log_level', 'minimal', 'minimal' ],
			'money trimmed'          => [ 'dicha_skroutz_feed_global_markup', 'sanitize_global_markup', ' 12.5 ', '12.5' ],
			'money comma'            => [ 'dicha_skroutz_feed_shipping_cost', 'sanitize_shipping_cost', '2,5', '2.5' ],
			'money zero'             => [ 'dicha_skroutz_feed_free_shipping', 'sanitize_free_shipping', '0', '0' ],
			'money empty'            => [ 'dicha_skroutz_feed_global_markup', 'sanitize_global_markup', '', '' ],
			'money not posted'       => [ 'dicha_skroutz_feed_shipping_cost', 'sanitize_shipping_cost', null, '' ],
			'email'                  => [ 'dicha_skroutz_feed_monitor_email', 'sanitize_monitor_email', 'shop@example.com', 'shop@example.com' ],
			'email not posted'       => [ 'dicha_skroutz_feed_monitor_email', 'sanitize_monitor_email', null, '' ],
			'cron every 6 hours'     => [ 'dicha_skroutz_feed_cron', 'sanitize_cron', [ 'h' => '6', 'm' => '45' ], [ 'h' => 6, 'm' => 45 ] ],
			'cron hour 24'           => [ 'dicha_skroutz_feed_cron', 'sanitize_cron', [ 'h' => '24', 'm' => '0' ], [ 'h' => 24, 'm' => 0 ] ],
			'cron no schedule'       => [ 'dicha_skroutz_feed_cron', 'sanitize_cron', [ 'h' => '', 'm' => '30' ], [ 'h' => '', 'm' => 30 ] ],
			'cron hour out of range' => [ 'dicha_skroutz_feed_cron', 'sanitize_cron', [ 'h' => '25', 'm' => '75' ], [ 'h' => '', 'm' => 0 ] ],
			'cron not an array'      => [ 'dicha_skroutz_feed_cron', 'sanitize_cron', null, [ 'h' => '', 'm' => 0 ] ],
		];
	}

	/**
	 * data: every option is stored in the format it has today, and a second run gives the same result
	 * (WordPress runs the sanitizer twice when update_option() creates the option).
	 *
	 * @dataProvider stored_formats
	 */
	public function test_sanitizer_stores_todays_format_and_is_idempotent( string $option, string $sanitizer, $input, $expected ): void {

		$once = $this->run_for( $option, $sanitizer, $input );

		$this->assertSame( $expected, $once );
		$this->assertSame( $once, $this->run_for( $option, $sanitizer, $once ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: mixed}>
	 */
	public function unknown_choices(): array {
		return [
			'availability' => [ 'dicha_skroutz_feed_availability', 'sanitize_availability', '9' ],
			'description'  => [ 'dicha_skroutz_feed_description', 'sanitize_description', 'medium' ],
			'mode'         => [ 'dicha_skroutz_incl_excl_mode_tags', 'sanitize_incl_excl_mode', '2' ],
			'log level'    => [ 'dicha_skroutz_feed_log_level', 'sanitize_log_level', 'verbose' ],
			'markup negative'     => [ 'dicha_skroutz_feed_global_markup', 'sanitize_global_markup', '-5' ],
			'shipping text'       => [ 'dicha_skroutz_feed_shipping_cost', 'sanitize_shipping_cost', 'abc' ],
			'free shipping %'     => [ 'dicha_skroutz_feed_free_shipping', 'sanitize_free_shipping', '10%' ],
			'markup exponent'     => [ 'dicha_skroutz_feed_global_markup', 'sanitize_global_markup', '1e3' ],
		];
	}

	/**
	 * data: an unknown choice keeps the stored value, and '' when the option does not exist yet.
	 *
	 * @dataProvider unknown_choices
	 */
	public function test_unknown_choice_keeps_the_stored_value( string $option, string $sanitizer, $input ): void {

		$this->assertSame( '', $this->run_for( $option, $sanitizer, $input ) );

		$this->stored[ $option ] = '1';

		$this->assertSame( '1', $this->run_for( $option, $sanitizer, $input ) );
	}

	/**
	 * regression: a list with nested arrays (sent through update-setting) keeps only its scalar items.
	 */
	public function test_attribute_list_drops_nested_arrays(): void {

		$this->assertSame( [ 'pa_brand', '12' ], $this->run_for( 'dicha_skroutz_feed_manufacturer', 'sanitize_attribute_list', [ [ 'brand' ], 'pa_brand', 12 ] ) );
		$this->assertSame( [], $this->run_for( 'dicha_skroutz_feed_color', 'sanitize_attribute_list', [ [ 'brand' ] ] ) );
	}

	/**
	 * regression: a shared sanitizer called directly, outside any filter, keeps the stored value of the option it is given.
	 */
	public function test_direct_call_with_the_option_keeps_the_stored_value(): void {

		Functions\when( 'current_filter' )->justReturn( '' );
		$this->stored['dicha_skroutz_incl_excl_mode_tags'] = '1';

		$this->assertSame( '1', $this->settings->sanitize_incl_excl_mode( 'x', 'dicha_skroutz_incl_excl_mode_tags' ) );
	}

	/**
	 * data: on the options.php save of the group without the last field of the form, every sanitizer
	 * returns the stored value and one settings error says why.
	 */
	public function test_truncated_save_keeps_every_stored_value_and_reports_once(): void {

		$GLOBALS['pagenow']       = 'options.php';
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['option_page']     = Dicha_Skroutz_Feed_Settings::OPTION_GROUP;

		Functions\expect( 'add_settings_error' )->once()->with( 'dicha_skroutz_feed', 'dicha_skroutz_feed_form_truncated', \Mockery::type( 'string' ), 'error' )->andReturnUsing(
			static function ( $setting, $code ) {
				$GLOBALS['wp_settings_errors'][] = [ 'code' => $code ];
			}
		);

		$this->stored = [
			'dicha_skroutz_feed_manufacturer'          => [ 'pa_brand' ],
			'dicha_skroutz_feed_monitor_enabled'       => 'yes',
			'dicha_skroutz_feed_availability'          => '2',
			'dicha_skroutz_feed_description'           => 'long',
			'dicha_skroutz_incl_excl_mode_tags'        => '1',
			'dicha_skroutz_feed_log_level'             => 'full',
			'dicha_skroutz_feed_global_markup'         => '10',
			'dicha_skroutz_feed_monitor_email'         => 'shop@example.com',
			'dicha_skroutz_feed_cron'                  => [ 'h' => 6, 'm' => 45 ],
		];

		$this->assertSame( [ 'pa_brand' ], $this->run_for( 'dicha_skroutz_feed_manufacturer', 'sanitize_attribute_list', null ) );
		$this->assertSame( 'yes', $this->run_for( 'dicha_skroutz_feed_monitor_enabled', 'sanitize_yes_or_empty', null ) );
		$this->assertSame( '2', $this->run_for( 'dicha_skroutz_feed_availability', 'sanitize_availability', '1' ) );
		$this->assertSame( 'long', $this->run_for( 'dicha_skroutz_feed_description', 'sanitize_description', 'short' ) );
		$this->assertSame( '1', $this->run_for( 'dicha_skroutz_incl_excl_mode_tags', 'sanitize_incl_excl_mode', '0' ) );
		$this->assertSame( 'full', $this->run_for( 'dicha_skroutz_feed_log_level', 'sanitize_log_level', 'minimal' ) );
		$this->assertSame( '10', $this->run_for( 'dicha_skroutz_feed_global_markup', 'sanitize_global_markup', '' ) );
		$this->assertSame( 'shop@example.com', $this->run_for( 'dicha_skroutz_feed_monitor_email', 'sanitize_monitor_email', '' ) );
		$this->assertSame( [ 'h' => 6, 'm' => 45 ], $this->run_for( 'dicha_skroutz_feed_cron', 'sanitize_cron', null ) );
	}

	/**
	 * logic: the private feed URL is one way: once stored 'yes', a save without the checkbox (it is not on the form any more) keeps it.
	 */
	public function test_private_file_name_stays_on_once_stored(): void {

		$option = 'dicha_skroutz_feed_private_file_name';

		$this->stored[ $option ] = 'yes';

		$this->assertSame( 'yes', $this->run_for( $option, 'sanitize_private_file_name', null ) );
		$this->assertSame( 'yes', $this->run_for( $option, 'sanitize_private_file_name', '' ) );
	}

	/**
	 * regression: the ability calls the sanitizer outside the filter: an empty value after the opt-in must come back 'yes' (F-UP-017-02).
	 */
	public function test_private_file_name_called_directly_keeps_the_stored_yes(): void {

		$this->stored['dicha_skroutz_feed_private_file_name'] = 'yes';

		$this->assertSame( 'yes', $this->settings->sanitize_private_file_name( '' ) );
	}

	/**
	 * logic: on the options.php save of the group without the last field of the form, a stored 'yes' stays and a posted 'yes' is not taken.
	 */
	public function test_private_file_name_on_a_truncated_save_keeps_the_stored_value(): void {

		$GLOBALS['pagenow']        = 'options.php';
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['option_page']      = Dicha_Skroutz_Feed_Settings::OPTION_GROUP;
		Functions\when( 'add_settings_error' )->justReturn( null );
		$option = 'dicha_skroutz_feed_private_file_name';

		$this->assertSame( '', $this->run_for( $option, 'sanitize_private_file_name', 'yes' ) );

		$this->stored[ $option ] = 'yes';

		$this->assertSame( 'yes', $this->run_for( $option, 'sanitize_private_file_name', null ) );
	}

	/**
	 * data: a complete form, and any request that is not the options.php save of the group, is not truncated.
	 */
	public function test_complete_form_and_other_requests_are_not_truncated(): void {

		$GLOBALS['pagenow']        = 'options.php';
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['option_page']      = Dicha_Skroutz_Feed_Settings::OPTION_GROUP;
		$_POST[ Dicha_Skroutz_Feed_Settings::FORM_COMPLETE_FIELD ] = '1';

		$this->assertFalse( Dicha_Skroutz_Feed_Settings::is_truncated_save() );

		unset( $_POST[ Dicha_Skroutz_Feed_Settings::FORM_COMPLETE_FIELD ] );
		$GLOBALS['pagenow'] = 'admin-ajax.php';

		$this->assertFalse( Dicha_Skroutz_Feed_Settings::is_truncated_save() );
	}

	/**
	 * @return array<string, array{0: string, 1: mixed, 2: array<string, string>}>
	 */
	public function optional_field_inputs(): array {
		return [
			'season form shape'        => [ 'season', [ 'source' => 'attribute:yliko', 'meta_key' => '', 'text' => '' ], [ 'source' => 'attribute', 'attribute' => 'yliko', 'meta_key' => '', 'text' => '' ] ],
			'size fit object shape'    => [ 'size_fit', [ 'source' => 'attribute', 'attribute' => 'fit' ], [ 'source' => 'attribute', 'attribute' => 'fit', 'meta_key' => '', 'text' => '' ] ],
			'author custom field'      => [ 'author', [ 'source' => 'meta', 'meta_key' => ' dc_author<b> ', 'text' => 'x' ], [ 'source' => 'meta', 'attribute' => '', 'meta_key' => 'dc_author', 'text' => '' ] ],
			'country keeps the text'   => [ 'country_of_origin', [ 'source' => 'text', 'text' => ' Ελλάδα ' ], [ 'source' => 'text', 'attribute' => '', 'meta_key' => '', 'text' => 'Ελλάδα' ] ],
			'season refuses text'      => [ 'season', [ 'source' => 'text', 'text' => 'SS26' ], [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
			'unknown source'           => [ 'author', [ 'source' => 'nope' ], [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
			'not an array'             => [ 'season', 'attribute:yliko', [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
			'not posted'               => [ 'country_of_origin', null, [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
			'outlet form shape'        => [ 'outlet', [ 'source' => 'tag', 'meta_key' => '', 'tag' => '80' ], [ 'source' => 'tag', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '80' ] ],
			'outlet object shape'      => [ 'outlet', [ 'source' => 'tag', 'tag' => 80 ], [ 'source' => 'tag', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '80' ] ],
			'outlet tag not a number'  => [ 'outlet', [ 'source' => 'tag', 'tag' => 'abc' ], [ 'source' => 'tag', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '' ] ],
			'outlet tag is an array'   => [ 'outlet', [ 'source' => 'tag', 'tag' => [ '80' ] ], [ 'source' => 'tag', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '' ] ],
			'outlet plugin field'      => [ 'outlet', [ 'source' => 'plugin_field' ], [ 'source' => 'plugin_field', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '' ] ],
			'outlet refuses attribute' => [ 'outlet', [ 'source' => 'attribute:yliko' ], [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '' ] ],
			'expiration custom field'  => [ 'expiration_date', [ 'source' => 'meta', 'meta_key' => ' dc_expiry ' ], [ 'source' => 'meta', 'attribute' => '', 'meta_key' => 'dc_expiry', 'text' => '' ] ],
			'expiration plugin field'  => [ 'expiration_date', [ 'source' => 'plugin_field', 'tag' => '80' ], [ 'source' => 'plugin_field', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
			'expiration refuses a tag' => [ 'expiration_date', [ 'source' => 'tag', 'tag' => '80' ], [ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ] ],
		];
	}

	/**
	 * logic: the six optional field sanitizers take the form's shape and the stored object, and a second run gives the same result.
	 *
	 * @dataProvider optional_field_inputs
	 */
	public function test_optional_field_sanitizers_accept_both_shapes( string $field, $input, array $expected ): void {

		$option = Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ]['option'];
		$once   = $this->run_for( $option, 'sanitize_' . $field, $input );

		$this->assertSame( $expected, $once );
		$this->assertSame( $once, $this->run_for( $option, 'sanitize_' . $field, $once ) );
	}

	/**
	 * logic: the Specifications list keeps the first 10 distinct slugs, drops a nested item, gives [] when nothing is posted
	 * and keeps the stored list on a truncated save (the cap that bounds the cost of the feed).
	 */
	public function test_specifications_are_capped_and_kept_on_a_truncated_save(): void {

		$option = 'dicha_skroutz_feed_specifications';
		$posted = [];
		for ( $i = 1; $i <= 11; $i++ ) {
			$posted[] = 'attr' . $i;
		}

		$this->assertSame( array_slice( $posted, 0, 10 ), $this->run_for( $option, 'sanitize_specifications', $posted ) );
		$this->assertSame( [ 'yliko', 'color' ], $this->run_for( $option, 'sanitize_specifications', [ 'yliko', [ 'x' ], 'pa_yliko', 'color' ] ) );
		$this->assertSame( [], $this->run_for( $option, 'sanitize_specifications', null ) );

		$GLOBALS['pagenow']        = 'options.php';
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['option_page']      = Dicha_Skroutz_Feed_Settings::OPTION_GROUP;
		Functions\when( 'add_settings_error' )->justReturn( null );
		$this->stored[ $option ] = [ 'yliko' ];

		$this->assertSame( [ 'yliko' ], $this->run_for( $option, 'sanitize_specifications', [ 'other' ] ) );
	}

	/**
	 * logic: on a truncated save an optional field keeps its stored config (sanitized), whatever was posted.
	 */
	public function test_truncated_save_keeps_the_stored_optional_fields(): void {

		$GLOBALS['pagenow']        = 'options.php';
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['option_page']      = Dicha_Skroutz_Feed_Settings::OPTION_GROUP;

		Functions\when( 'add_settings_error' )->justReturn( null );

		$this->stored['dicha_skroutz_feed_season']            = [ 'source' => 'attribute', 'attribute' => 'yliko' ];
		$this->stored['dicha_skroutz_feed_country_of_origin'] = [ 'source' => 'text', 'text' => 'Greece' ];

		$this->assertSame(
			[ 'source' => 'attribute', 'attribute' => 'yliko', 'meta_key' => '', 'text' => '' ],
			$this->run_for( 'dicha_skroutz_feed_season', 'sanitize_season', [ 'source' => '' ] )
		);
		$this->assertSame(
			[ 'source' => 'text', 'attribute' => '', 'meta_key' => '', 'text' => 'Greece' ],
			$this->run_for( 'dicha_skroutz_feed_country_of_origin', 'sanitize_country_of_origin', null )
		);
		$this->assertSame(
			[ 'source' => '', 'attribute' => '', 'meta_key' => '', 'text' => '' ],
			$this->run_for( 'dicha_skroutz_feed_author', 'sanitize_author', [ 'source' => 'meta', 'meta_key' => 'x' ] )
		);

		$this->stored['dicha_skroutz_feed_outlet']          = [ 'source' => 'tag', 'tag' => '80' ];
		$this->stored['dicha_skroutz_feed_expiration_date'] = [ 'source' => 'plugin_field' ];

		$this->assertSame(
			[ 'source' => 'tag', 'attribute' => '', 'meta_key' => '', 'text' => '', 'tag' => '80' ],
			$this->run_for( 'dicha_skroutz_feed_outlet', 'sanitize_outlet', [ 'source' => '', 'tag' => '' ] )
		);
		$this->assertSame(
			[ 'source' => 'plugin_field', 'attribute' => '', 'meta_key' => '', 'text' => '' ],
			$this->run_for( 'dicha_skroutz_feed_expiration_date', 'sanitize_expiration_date', null )
		);
	}
}