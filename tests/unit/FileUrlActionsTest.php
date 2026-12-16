<?php
/**
 * Tests for the two admin-post actions of the feed URL box (spec 017, requirement 19).
 *
 * Real files under sys_get_temp_dir(), removed in tear_down().
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-folder.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-url-settings.php';

class FileUrlActionsTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	private const KEY = '9f3c2a7b1e4d6c8a';

	private string $base = '';

	private string $folder = '';

	private bool $can = true;

	private bool $nonce_ok = true;

	/**
	 * Values the fake $wpdb returns for the lock query.
	 *
	 * @var string[]
	 */
	private array $lock_values = [];

	private Dicha_Skroutz_Feed_Url_Settings $actions;

	protected function set_up(): void {
		parent::set_up();

		$this->base   = sys_get_temp_dir() . '/dicha-skroutz-actions-' . bin2hex( random_bytes( 4 ) );
		$this->folder = $this->base . '/dc-export-feeds/';
		mkdir( $this->folder, 0777, true );

		$this->can         = true;
		$this->nonce_ok    = true;
		$this->lock_values = [];
		$this->actions     = new Dicha_Skroutz_Feed_Url_Settings();

		$this->install_option_store(
			[
				Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE => 'yes',
				Dicha_Skroutz_Feed_File_Name::OPTION_KEY     => self::KEY,
			]
		);

		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'wp_upload_dir' )->justReturn( [ 'basedir' => $this->base, 'baseurl' => 'https://shop.test/wp-content/uploads' ] );
		Functions\when( 'trailingslashit' )->alias( fn( $value ) => rtrim( $value, '/\\' ) . '/' );
		Functions\when( 'wp_delete_file' )->alias(
			function ( $file ) {
				if ( is_file( $file ) ) {
					unlink( $file );
				}
			}
		);
		Functions\when( 'current_user_can' )->alias( fn() => $this->can );
		Functions\when( 'check_admin_referer' )->alias(
			function () {
				if ( ! $this->nonce_ok ) {
					throw new RuntimeException( 'bad nonce' );
				}
			}
		);
		Functions\when( 'wp_die' )->alias(
			function ( $message, $title = '', $args = [] ) {
				throw new RuntimeException( 'wp_die ' . $args['response'] );
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'n0nce' );
		Functions\when( 'admin_url' )->alias( fn( $path = '' ) => 'https://shop.test/wp-admin/' . $path );
		Functions\when( 'wp_safe_redirect' )->alias(
			function ( $url ) {
				throw new RuntimeException( 'redirect ' . $url );
			}
		);
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'] );
		foreach ( (array) glob( $this->folder . '*' ) as $file ) {
			unlink( $file );
		}
		rmdir( $this->folder );
		rmdir( $this->base );
		parent::tear_down();
	}

	private function put( string $name ): void {
		file_put_contents( $this->folder . $name, '<xml/>' );
	}

	/**
	 * Files in the feed folder, sorted.
	 *
	 * @return string[]
	 */
	private function names(): array {

		$names = array_values( array_diff( scandir( $this->folder ), [ '.', '..' ] ) );
		sort( $names );

		return $names;
	}

	private function run_action( string $method ): string {

		try {
			$this->actions->$method();
		} catch ( RuntimeException $e ) {
			return $e->getMessage();
		}

		return 'no exit';
	}

	private function result_of( string $outcome ): string {

		$this->assertStringStartsWith( 'redirect https://shop.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce&dicha_skroutz_feed_file_result=', $outcome );
		$this->assertStringEndsWith( '&dicha_skroutz_feed_file_notice=n0nce', $outcome );

		return substr( $outcome, strlen( 'redirect https://shop.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce&dicha_skroutz_feed_file_result=' ), -strlen( '&dicha_skroutz_feed_file_notice=n0nce' ) );
	}

	private function install_wpdb(): void {

		$GLOBALS['wpdb'] = new class( $this->lock_values ) {
			public $options = 'wp_options';

			private array $values;

			public function __construct( array $values ) {
				$this->values = $values;
			}

			public function esc_like( $text ) {
				return $text;
			}

			public function prepare( $query ) {
				return $query;
			}

			public function get_col( $query ) {
				return $this->values;
			}
		};
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public function actions(): array {
		return [
			'remove the old URL'      => [ 'handle_remove_old_file' ],
			'change the private URL'  => [ 'handle_new_key' ],
		];
	}

	/**
	 * security: a user without the capability gets 403 before the nonce is read, and nothing changes.
	 *
	 * @dataProvider actions
	 */
	public function test_user_without_the_capability_is_refused_and_nothing_changes( string $method ): void {

		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->can = false;
		Functions\expect( 'check_admin_referer' )->never();

		$this->assertSame( 'wp_die 403', $this->run_action( $method ) );
		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml', 'skroutz.xml' ], $this->names() );
		$this->assertSame( self::KEY, $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * security: a request with a bad nonce stops before any change.
	 *
	 * @dataProvider actions
	 */
	public function test_bad_nonce_changes_nothing( string $method ): void {

		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->nonce_ok = false;

		$this->assertSame( 'bad nonce', $this->run_action( $method ) );
		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml', 'skroutz.xml' ], $this->names() );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * logic: a running generation answers busy and touches nothing.
	 *
	 * @dataProvider actions
	 */
	public function test_running_generation_answers_busy( string $method ): void {

		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->lock_values = [ (string) ( time() - 30 ) ];
		$this->install_wpdb();

		$this->assertSame( 'busy', $this->result_of( $this->run_action( $method ) ) );
		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml', 'skroutz.xml' ], $this->names() );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * logic: nothing kept, or the private file missing, refuses the removal.
	 */
	public function test_removal_is_not_allowed_with_nothing_kept_or_without_the_private_file(): void {

		$this->install_wpdb();
		$this->put( 'skroutz-' . self::KEY . '.xml' );

		$this->assertSame( 'not_allowed', $this->result_of( $this->run_action( 'handle_remove_old_file' ) ) );

		unlink( $this->folder . 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'skroutz.xml' );

		$this->assertSame( 'not_allowed', $this->result_of( $this->run_action( 'handle_remove_old_file' ) ) );
		$this->assertSame( [ 'skroutz.xml' ], $this->names() );
	}

	/**
	 * logic: a new random part is refused while the old files are kept, or when the private name is not in use.
	 */
	public function test_new_key_is_not_allowed_while_files_are_kept_or_when_off(): void {

		$this->install_wpdb();
		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );

		$this->assertSame( 'not_allowed', $this->result_of( $this->run_action( 'handle_new_key' ) ) );

		unlink( $this->folder . 'skroutz.xml' );
		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = '';

		$this->assertSame( 'not_allowed', $this->result_of( $this->run_action( 'handle_new_key' ) ) );
		$this->assertSame( self::KEY, $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * logic: with the private file present the removal deletes only the old names, the new key renames the private files.
	 */
	public function test_removal_and_new_key_when_allowed(): void {

		$this->install_wpdb();
		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz.xml.zip' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml.zip' );

		$this->assertSame( 'removed', $this->result_of( $this->run_action( 'handle_remove_old_file' ) ) );
		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml', 'skroutz-' . self::KEY . '.xml.zip' ], $this->names() );

		$this->assertSame( 'changed', $this->result_of( $this->run_action( 'handle_new_key' ) ) );

		$new_key = $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ];
		$this->assertNotSame( self::KEY, $new_key );
		$this->assertSame( [ 'skroutz-' . $new_key . '.xml', 'skroutz-' . $new_key . '.xml.zip' ], $this->names() );
	}

	/**
	 * regression: on without a valid random part, the box offers the new-key button (F-UP-017-03).
	 */
	public function test_box_offers_the_new_key_button_when_on_without_a_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = '';
		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'esc_attr' )->returnArg();
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_nonce_field' )->justReturn( '' );

		ob_start();
		$this->actions->render_url_box();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( Dicha_Skroutz_Feed_Url_Settings::ACTION_NEW_KEY, $html );
	}
}
