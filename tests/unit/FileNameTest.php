<?php
/**
 * Tests for the private (random) part of the feed file name and the decision to use it (spec 017, requirements 1 to 6).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';

class FileNameTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	private const KEY       = '9f3c2a7b1e4d6c8a';
	private const OTHER_KEY = '0123456789abcdef';

	/**
	 * Fake uploads base folder, removed in tear_down().
	 *
	 * @var string
	 */
	private string $base = '';

	/**
	 * Feed folder inside it, with a slash at the end.
	 *
	 * @var string
	 */
	private string $folder = '';

	protected function set_up(): void {
		parent::set_up();

		$this->base   = sys_get_temp_dir() . '/dicha-skroutz-filename-' . bin2hex( random_bytes( 4 ) );
		$this->folder = $this->base . '/dc-export-feeds/';
		mkdir( $this->folder, 0777, true );

		$this->install_option_store();
		$this->set_name_filter( [] );

		Functions\when( 'wp_upload_dir' )->justReturn(
			[
				'basedir' => $this->base,
				'baseurl' => 'https://shop.test/wp-content/uploads',
			]
		);
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);
	}

	protected function tear_down(): void {
		$this->remove_tree( $this->base );
		parent::tear_down();
	}

	/**
	 * Make the developer filter rename feed types: [ 'skroutz' => 'my-feed.xml' ]. Everything else passes through.
	 *
	 * @param array<string, string> $renames Feed type => name returned by the filter.
	 */
	private function set_name_filter( array $renames ): void {

		Functions\when( 'apply_filters' )->alias(
			function ( $tag, $value ) use ( $renames ) {
				if ( 'dicha_skroutz_feed_custom_xml_filename' === $tag && isset( $renames[ $value ] ) ) {
					return $renames[ $value ];
				}
				return $value;
			}
		);
	}

	private function go_private( string $key = self::KEY ): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';
		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ]     = $key;
	}

	private function remove_tree( string $path ): void {

		if ( '' === $path || ! file_exists( $path ) ) {
			return;
		}
		if ( is_dir( $path ) ) {
			foreach ( scandir( $path ) as $entry ) {
				if ( '.' !== $entry && '..' !== $entry ) {
					$this->remove_tree( $path . '/' . $entry );
				}
			}
			rmdir( $path );
			return;
		}
		unlink( $path );
	}

	private function touch_file( string $name, int $age_seconds = 0 ): void {

		file_put_contents( $this->folder . $name, '<xml/>' );
		touch( $this->folder . $name, time() - $age_seconds );
	}

	/**
	 * Kind: logic. The option names and the key pattern are the stored formats.
	 */
	public function test_option_names_and_key_pattern(): void {

		$this->assertSame( 'dicha_skroutz_feed_private_file_name', Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE );
		$this->assertSame( 'dicha_skroutz_feed_file_key', Dicha_Skroutz_Feed_File_Name::OPTION_KEY );
		$this->assertSame( 1, preg_match( Dicha_Skroutz_Feed_File_Name::KEY_PATTERN, self::KEY ) );
		$this->assertSame( 0, preg_match( Dicha_Skroutz_Feed_File_Name::KEY_PATTERN, strtoupper( self::KEY ) ) );
		$this->assertSame( 0, preg_match( Dicha_Skroutz_Feed_File_Name::KEY_PATTERN, self::KEY . "\n" ) );
	}

	/**
	 * Kind: logic. The random part is in use only when the option is exactly 'yes'.
	 */
	public function test_is_on_only_for_yes(): void {

		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::is_on() );

		foreach ( [ '', 'no', '1', 'YES', true ] as $value ) {
			$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = $value;
			$this->assertFalse( Dicha_Skroutz_Feed_File_Name::is_on(), 'value ' . var_export( $value, true ) );
		}

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';
		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::is_on() );
	}

	/**
	 * Kind: logic. key() returns a stored key only when it is 16 lowercase hex characters.
	 */
	public function test_key_returns_only_a_valid_key(): void {

		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key() );

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;
		$this->assertSame( self::KEY, Dicha_Skroutz_Feed_File_Name::key() );

		foreach ( [ '9F3C2A7B1E4D6C8A', '9f3c2a7b1e4d6c8', '9f3c2a7b1e4d6c8a0', '9f3c2a7b1e4d6c8g', '', "9f3c2a7b1e4d6c8a\n", 12345, null ] as $bad ) {
			$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = $bad;
			$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key(), 'value ' . var_export( $bad, true ) );
		}
	}

	/**
	 * Kind: logic. Off: the file name is today's, with no random part.
	 */
	public function test_name_is_unchanged_while_off(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;

		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', 'skroutz' ) );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( '', Dicha_Skroutz_Feed_Paths::get_old_feed_filename() );
	}

	/**
	 * Kind: logic. On with a key: the name is base + '-' + key, and the old name is the base.
	 */
	public function test_name_gets_the_random_part_when_on_with_a_key(): void {

		$this->go_private();

		$this->assertSame( '-' . self::KEY, Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', 'skroutz' ) );
		$this->assertSame( 'skroutz-' . self::KEY, Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_base_feed_filename() );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_old_feed_filename() );
	}

	/**
	 * Kind: logic. On with an invalid key: no suffix, the guessable name stays.
	 */
	public function test_name_is_unchanged_when_on_with_an_invalid_key(): void {

		$this->go_private( 'NOT-A-VALID-KEY!!' );

		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', 'skroutz' ) );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( '', Dicha_Skroutz_Feed_Paths::get_old_feed_filename() );
	}

	/**
	 * Kind: logic. On without any key stored: no suffix.
	 */
	public function test_name_is_unchanged_when_on_without_a_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';

		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( '', Dicha_Skroutz_Feed_Paths::get_old_feed_filename() );
	}

	/**
	 * Kind: logic. A filter that renames the feed: its name is used as it is, no random part, flagged as set by filter.
	 */
	public function test_a_filter_that_renames_the_feed_is_used_as_it_is(): void {

		$this->go_private();
		$this->set_name_filter( [ 'skroutz' => 'my-feed.xml' ] );

		$this->assertSame( 'my-feed', Dicha_Skroutz_Feed_Paths::get_base_feed_filename( 'skroutz' ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::suffix( 'skroutz', 'my-feed' ) );
		$this->assertSame( 'my-feed', Dicha_Skroutz_Feed_Paths::get_feed_filename( 'skroutz' ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_Paths::get_old_feed_filename( 'skroutz' ) );
		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::set_by_filter( 'skroutz' ) );
	}

	/**
	 * Kind: logic. A filter that returns the feed type unchanged (even with ".xml" or spaces) still gets the random part.
	 */
	public function test_a_filter_returning_the_feed_type_unchanged_gets_the_random_part(): void {

		$this->go_private();
		$this->set_name_filter( [ 'skroutz' => ' skroutz.xml ' ] );

		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_base_feed_filename( 'skroutz' ) );
		$this->assertSame( 'skroutz-' . self::KEY, Dicha_Skroutz_Feed_Paths::get_feed_filename( 'skroutz' ) );
		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::set_by_filter( 'skroutz' ) );
	}

	/**
	 * Kind: logic. Another feed type (bestprice) gets the same random part.
	 */
	public function test_bestprice_gets_the_same_random_part(): void {

		$this->go_private();

		$this->assertSame( 'bestprice-' . self::KEY, Dicha_Skroutz_Feed_Paths::get_feed_filename( 'bestprice' ) );
		$this->assertSame( 'bestprice', Dicha_Skroutz_Feed_Paths::get_old_feed_filename( 'bestprice' ) );
		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::set_by_filter( 'bestprice' ) );
	}

	/**
	 * Kind: logic. The URL of a feed file is the uploads URL, the feed folder and the name with .xml.
	 */
	public function test_xml_file_url_is_built_from_the_name(): void {

		$this->assertSame(
			'https://shop.test/wp-content/uploads/dc-export-feeds/skroutz-' . self::KEY . '.xml',
			Dicha_Skroutz_Feed_Paths::get_xml_file_url( 'skroutz-' . self::KEY )
		);
	}

	/**
	 * Kind: logic. new_key() is 16 lowercase hex characters and differs between calls.
	 */
	public function test_new_key_is_16_hex_and_random(): void {

		$first  = Dicha_Skroutz_Feed_File_Name::new_key();
		$second = Dicha_Skroutz_Feed_File_Name::new_key();

		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $first ) );
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $second ) );
		$this->assertNotSame( $first, $second );
	}

	/**
	 * Kind: logic. ensure_key() stores a new key (autoload off) when none is valid.
	 */
	public function test_ensure_key_creates_a_key_when_missing(): void {

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::ensure_key() );

		$stored = $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ];
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $stored ) );
		$this->assertSame( $stored, Dicha_Skroutz_Feed_File_Name::key() );

		foreach ( $this->option_writes as $write ) {
			$this->assertTrue( $this->is_autoload_off( $write[3] ), 'autoload of ' . $write[1] );
		}
	}

	/**
	 * Kind: logic. ensure_key() replaces an invalid stored key.
	 */
	public function test_ensure_key_replaces_an_invalid_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = 'BAD';

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::ensure_key() );
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] ) );
	}

	/**
	 * Kind: logic. ensure_key() keeps a valid key and writes nothing.
	 */
	public function test_ensure_key_keeps_a_valid_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::ensure_key() );
		$this->assertSame( self::KEY, $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * Kind: logic. replace_key() stores a different key and returns the previous one.
	 */
	public function test_replace_key_returns_the_previous_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;

		$previous = Dicha_Skroutz_Feed_File_Name::replace_key();

		$this->assertSame( self::KEY, $previous );
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] ) );
		$this->assertNotSame( self::KEY, $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] );
	}

	/**
	 * Kind: logic. replace_key() with no key before returns an empty string and stores a key.
	 */
	public function test_replace_key_without_a_previous_key_returns_empty_string(): void {

		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::replace_key() );
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] ) );
	}

	/**
	 * Kind: logic. mask() hides the key wherever it appears, and leaves a text without it as it is.
	 */
	public function test_mask_hides_the_key(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;

		$masked = Dicha_Skroutz_Feed_File_Name::mask( 'https://shop.test/skroutz-' . self::KEY . '.xml and /tmp/bestprice-' . self::KEY . '.xml.zip' );

		$this->assertSame( 'https://shop.test/skroutz-[hidden].xml and /tmp/bestprice-[hidden].xml.zip', $masked );
		$this->assertStringNotContainsString( self::KEY, $masked );
		$this->assertSame( 'no key in here: skroutz.xml', Dicha_Skroutz_Feed_File_Name::mask( 'no key in here: skroutz.xml' ) );
	}

	/**
	 * Kind: logic. mask() with no key returns the text as it is.
	 */
	public function test_mask_without_a_key_returns_the_text(): void {

		$this->assertSame( 'skroutz-' . self::KEY . '.xml', Dicha_Skroutz_Feed_File_Name::mask( 'skroutz-' . self::KEY . '.xml' ) );
	}

	/**
	 * Kind: logic. keep_on(): once 'yes', every other writer's value is turned back to 'yes'; before, the value passes.
	 */
	public function test_keep_on_is_one_way(): void {

		$this->assertSame( 'yes', Dicha_Skroutz_Feed_File_Name::keep_on( '', 'yes' ) );
		$this->assertSame( 'yes', Dicha_Skroutz_Feed_File_Name::keep_on( 'no', 'yes' ) );
		$this->assertSame( 'yes', Dicha_Skroutz_Feed_File_Name::keep_on( 'yes', 'yes' ) );
		$this->assertSame( 'yes', Dicha_Skroutz_Feed_File_Name::keep_on( 'yes', '' ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::keep_on( '', '' ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::keep_on( '', false ) );
	}

	/**
	 * Kind: logic. Opting in (option added with 'yes') makes the key.
	 */
	public function test_opting_in_by_add_option_makes_a_key(): void {

		Dicha_Skroutz_Feed_File_Name::on_added( Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE, 'yes' );

		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', Dicha_Skroutz_Feed_File_Name::key() ) );
	}

	/**
	 * Kind: logic. Opting in (option updated to 'yes') makes the key; a valid key already there is kept.
	 */
	public function test_opting_in_by_update_option_makes_a_key_and_keeps_a_valid_one(): void {

		Dicha_Skroutz_Feed_File_Name::on_updated( '', 'yes' );
		$made = Dicha_Skroutz_Feed_File_Name::key();
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', $made ) );

		Dicha_Skroutz_Feed_File_Name::on_updated( '', 'yes' );
		$this->assertSame( $made, Dicha_Skroutz_Feed_File_Name::key() );
	}

	/**
	 * Kind: logic. Any other new value makes no key.
	 */
	public function test_other_values_make_no_key(): void {

		Dicha_Skroutz_Feed_File_Name::on_added( Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE, '' );
		Dicha_Skroutz_Feed_File_Name::on_updated( 'yes', '' );

		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key() );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * Kind: logic. Activation, option already there (a reactivation): nothing changes, even for an empty value.
	 */
	public function test_activation_with_the_option_present_does_nothing(): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = '';

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertSame( [], $this->option_writes );
		$this->assertSame( '', $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key() );
	}

	/**
	 * Kind: logic. Activation with private files in the folder (a reinstall): private, with the newest file's random part.
	 */
	public function test_activation_adopts_the_newer_private_file(): void {

		$this->touch_file( 'skroutz-' . self::OTHER_KEY . '.xml', 5000 );
		$this->touch_file( 'skroutz-' . self::KEY . '.xml', 100 );
		$this->touch_file( 'skroutz-ABCDEF0123456789.xml', 10 );
		$this->touch_file( 'skroutz-short.xml', 10 );
		$this->touch_file( 'bestprice-aaaaaaaaaaaaaaaa.xml', 1 );

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( self::KEY, Dicha_Skroutz_Feed_File_Name::key() );
	}

	/**
	 * Kind: logic. Activation with a private file wins over an old skroutz.xml and last_run.
	 */
	public function test_activation_adopts_a_private_file_before_the_old_name_rules(): void {

		$this->touch_file( 'skroutz.xml', 100 );
		$this->touch_file( 'skroutz-' . self::KEY . '.xml', 200 );
		$this->options['dicha_skroutz_feed_last_run'] = '2026-12-01';

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( self::KEY, Dicha_Skroutz_Feed_File_Name::key() );
	}

	/**
	 * Kind: logic. Activation on a shop that has run a generation (last_run): stays on the old name.
	 */
	public function test_activation_with_last_run_only_stays_on_the_old_name(): void {

		$this->options['dicha_skroutz_feed_last_run'] = '2026-12-01';

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key() );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * Kind: logic. Activation with an old skroutz.xml: stays on the old name.
	 */
	public function test_activation_with_an_old_skroutz_file_only_stays_on_the_old_name(): void {

		$this->touch_file( 'skroutz.xml' );

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( [], $this->option_writes );
	}

	/**
	 * Kind: logic. Activation on a new install: private, with a new 16-hex key, autoload off, the key stored first.
	 */
	public function test_activation_on_a_new_install_is_private_with_a_new_key(): void {

		$this->touch_file( 'dc-feed-google-meta-1-abc.xml' );

		Dicha_Skroutz_Feed_File_Name::on_activation();

		$this->assertTrue( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( 1, preg_match( '/^[0-9a-f]{16}$/', Dicha_Skroutz_Feed_File_Name::key() ) );
		$this->assertSame( 'skroutz-' . Dicha_Skroutz_Feed_File_Name::key(), Dicha_Skroutz_Feed_Paths::get_feed_filename() );

		$order = array_column( $this->option_writes, 1 );
		$this->assertSame(
			[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY, Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ],
			array_values( array_intersect( $order, [ Dicha_Skroutz_Feed_File_Name::OPTION_KEY, Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] ) )
		);
		foreach ( $this->option_writes as $write ) {
			$this->assertTrue( $this->is_autoload_off( $write[3] ), 'autoload of ' . $write[1] );
		}
	}

	/**
	 * Kind: data. A site updated from 1.2.4 (neither option, skroutz.xml, last_run) keeps the name skroutz
	 * and reading its name, URL, state or the old-name helpers stores no option.
	 */
	public function test_updated_site_keeps_the_name_and_stores_nothing(): void {

		$this->touch_file( 'skroutz.xml' );
		$this->options['dicha_skroutz_feed_last_run'] = '2026-12-01';

		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::is_on() );
		$this->assertSame( '', Dicha_Skroutz_Feed_File_Name::key() );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_feed_filename() );
		$this->assertSame( 'skroutz', Dicha_Skroutz_Feed_Paths::get_base_feed_filename() );
		$this->assertSame( '', Dicha_Skroutz_Feed_Paths::get_old_feed_filename() );
		$this->assertFalse( Dicha_Skroutz_Feed_File_Name::set_by_filter() );
		$this->assertSame( 'text', Dicha_Skroutz_Feed_File_Name::mask( 'text' ) );
		$this->assertSame(
			'https://shop.test/wp-content/uploads/dc-export-feeds/skroutz.xml',
			Dicha_Skroutz_Feed_Paths::get_default_xml_file_url()
		);

		$this->assertSame( [], $this->option_writes );
		$this->assertArrayNotHasKey( Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE, $this->options );
		$this->assertArrayNotHasKey( Dicha_Skroutz_Feed_File_Name::OPTION_KEY, $this->options );
	}

	/**
	 * Kind: regression. The "View XML" links carry the modification time of the file, so a browser
	 * does not show a cached older feed; a missing file gives the plain URL.
	 */
	public function test_view_url_carries_the_file_modification_time(): void {

		Functions\when( 'add_query_arg' )->alias(
			function ( $key, $value, $url ) {
				return $url . '?' . $key . '=' . $value;
			}
		);
		$plain = 'https://shop.test/wp-content/uploads/dc-export-feeds/skroutz.xml';

		$this->assertSame( $plain, Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url() );

		$this->touch_file( 'skroutz.xml', 100 );
		$this->assertSame(
			$plain . '?v=' . filemtime( $this->folder . 'skroutz.xml' ),
			Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url()
		);
	}
}
