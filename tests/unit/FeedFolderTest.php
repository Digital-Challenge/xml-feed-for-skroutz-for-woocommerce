<?php
/**
 * Tests for the feed folder: index file, old-name files, opt-in link, key rename, temp cleanup (spec 017, requirements 7 and 9 to 15).
 *
 * Real files under sys_get_temp_dir(), removed in tear_down().
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-folder.php';

class FeedFolderTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	private const KEY     = '9f3c2a7b1e4d6c8a';
	private const NEW_KEY = 'a1b2c3d4e5f60718';
	private const OLD_AGE = 700; // older than Generation_Lock::STALE_AFTER (600).

	/**
	 * Fake uploads base folder, removed in tear_down().
	 *
	 * @var string
	 */
	private string $base = '';

	/**
	 * The feed folder inside it, with a slash at the end.
	 *
	 * @var string
	 */
	private string $folder = '';

	/**
	 * Rows the fake $wpdb returns for the lock query: option_value strings.
	 *
	 * @var array<int, string>
	 */
	private array $lock_values = [];

	protected function set_up(): void {
		parent::set_up();

		$this->base   = sys_get_temp_dir() . '/dicha-skroutz-folder-' . bin2hex( random_bytes( 4 ) );
		$this->folder = $this->base . '/dc-export-feeds/';
		mkdir( $this->folder, 0777, true );

		$this->install_option_store();

		Functions\when( 'apply_filters' )->returnArg( 2 );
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
		Functions\when( 'wp_delete_file' )->alias(
			function ( $file ) {
				if ( is_file( $file ) ) {
					unlink( $file );
				}
			}
		);
		Functions\when( 'esc_like' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
	}

	protected function tear_down(): void {
		unset( $GLOBALS['wpdb'] );
		$this->remove_tree( $this->base );
		parent::tear_down();
	}

	private function go_private( string $key = self::KEY ): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';
		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ]     = $key;
	}

	private function skip_without_hard_links(): void {

		if ( ! function_exists( 'link' ) ) {
			$this->markTestSkipped( 'This PHP has no link().' );
		}
		$probe = $this->folder . 'probe-source';
		file_put_contents( $probe, 'x' );
		$ok = @link( $probe, $this->folder . 'probe-target' );
		@unlink( $this->folder . 'probe-target' );
		@unlink( $probe );
		if ( ! $ok ) {
			$this->markTestSkipped( 'No hard links on this filesystem.' );
		}
	}

	private function put( string $name, string $contents = '<xml/>', int $age_seconds = 0 ): string {

		$path = $this->folder . $name;
		file_put_contents( $path, $contents );
		touch( $path, time() - $age_seconds );

		return $path;
	}

	private function read( string $name ): string {

		return (string) file_get_contents( $this->folder . $name );
	}

	private function nlink( string $name ): int {

		clearstatcache();

		return (int) stat( $this->folder . $name )['nlink'];
	}

	/**
	 * Names in the folder, sorted, without . and ..
	 *
	 * @return string[]
	 */
	private function names(): array {

		$names = array_values( array_diff( scandir( $this->folder ), [ '.', '..' ] ) );
		sort( $names );

		return $names;
	}

	private function tmp_names(): array {

		return array_values( array_filter( $this->names(), fn( $name ) => false !== strpos( $name, '.tmp' ) ) );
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

	/**
	 * Fake $wpdb for the lock query: prepare() and every reader return the rows of $this->lock_values.
	 */
	private function install_wpdb(): void {

		$rows = array_map(
			function ( $value ) {
				return (object) [
					'option_name'  => Dicha_Skroutz_Feed_Generation_Lock::OPTION_PREFIX . 'skroutz',
					'option_value' => $value,
				];
			},
			$this->lock_values
		);

		$wpdb = new class( $this->lock_values, $rows ) {
			public $options = 'wp_options';
			private $values;
			private $rows;

			public function __construct( $values, $rows ) {
				$this->values = $values;
				$this->rows   = $rows;
			}

			public function prepare( $sql, ...$args ) {
				return $sql . '|' . implode( '|', $args );
			}

			public function esc_like( $text ) {
				return $text;
			}

			public function get_var( $sql = null ) {
				return $this->values[0] ?? null;
			}

			public function get_col( $sql = null ) {
				return $this->values;
			}

			public function get_results( $sql = null, $output = null ) {
				return $this->rows;
			}
		};

		$GLOBALS['wpdb'] = $wpdb;
	}

	// ---------------------------------------------------------------- protect (7)

	/**
	 * Kind: logic. protect() writes index.php with the silence comment and a newline, and reports it exists.
	 */
	public function test_protect_writes_the_index_file(): void {

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::protect( $this->folder ) );
		$this->assertSame( "<?php // Silence is golden.\n", $this->read( 'index.php' ) );
	}

	/**
	 * Kind: logic. protect() never overwrites an index.php that is already there.
	 */
	public function test_protect_never_overwrites_an_existing_index(): void {

		$this->put( 'index.php', '<?php // another plugin wrote this' );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::protect( $this->folder ) );
		$this->assertSame( '<?php // another plugin wrote this', $this->read( 'index.php' ) );
	}

	/**
	 * Kind: logic. protect() creates no folder: a missing folder gives false and stays missing.
	 */
	public function test_protect_creates_no_folder(): void {

		$missing = $this->base . '/not-there/';

		$this->assertFalse( Dicha_Skroutz_Feed_Folder::protect( $missing ) );
		$this->assertFalse( file_exists( $missing ) );
	}

	/**
	 * Kind: logic. is_protected() follows the index.php of the feed folder.
	 */
	public function test_is_protected_follows_the_index_file(): void {

		$this->assertFalse( Dicha_Skroutz_Feed_Folder::is_protected() );

		Dicha_Skroutz_Feed_Folder::protect( $this->folder );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::is_protected() );
	}

	// ---------------------------------------------------------------- refresh_old_file (9)

	/**
	 * Kind: logic. An existing old file is replaced by the written one: same bytes, one file under two names, no temp file.
	 */
	public function test_old_file_is_refreshed_as_a_hard_link(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'skroutz.xml', 'stale' );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'fresh feed' );

		$result = Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' );

		$this->assertSame( '', $result );
		$this->assertSame( 'fresh feed', $this->read( 'skroutz.xml' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz.xml' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( [], $this->tmp_names() );
	}

	/**
	 * Kind: logic. The zip of the old name is refreshed the same way when the written zip exists.
	 */
	public function test_old_zip_is_refreshed_too(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'skroutz.xml', 'stale' );
		$this->put( 'skroutz.xml.zip', 'stale zip' );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'fresh feed' );
		$this->put( 'skroutz-' . self::KEY . '.xml.zip', 'fresh zip' );

		$result = Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' );

		$this->assertSame( '', $result );
		$this->assertSame( 'fresh zip', $this->read( 'skroutz.xml.zip' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz.xml.zip' ) );
		$this->assertSame( [], $this->tmp_names() );
	}

	/**
	 * Kind: logic. Without a written zip the old zip is left alone.
	 */
	public function test_old_zip_is_left_alone_when_no_zip_was_written(): void {

		$this->go_private();
		$this->put( 'skroutz.xml', 'stale' );
		$this->put( 'skroutz.xml.zip', 'old zip' );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'fresh feed' );

		$this->assertSame( '', Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( 'old zip', $this->read( 'skroutz.xml.zip' ) );
	}

	/**
	 * Kind: logic. Only while the old file exists: none there means nothing is created.
	 */
	public function test_old_file_is_not_created_when_it_does_not_exist(): void {

		$this->go_private();
		$this->put( 'skroutz-' . self::KEY . '.xml', 'fresh feed' );

		$this->assertSame( '', Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml' ], $this->names() );
	}

	/**
	 * Kind: logic. The random part not in use: skroutz.xml is the written file, nothing is refreshed.
	 */
	public function test_nothing_is_refreshed_while_the_random_part_is_off(): void {

		$this->put( 'skroutz.xml', 'the feed' );

		$this->assertSame( '', Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz.xml' ) );
		$this->assertSame( [ 'skroutz.xml' ], $this->names() );
		$this->assertSame( 'the feed', $this->read( 'skroutz.xml' ) );
	}

	/**
	 * Kind: logic. A name is replaced, never written into: another name of the old file's data keeps its bytes.
	 */
	public function test_refresh_does_not_write_through_to_the_other_name(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'previous-run.xml', 'previous bytes' );
		link( $this->folder . 'previous-run.xml', $this->folder . 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'new bytes' );

		$this->assertSame( '', Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' ) );

		$this->assertSame( 'new bytes', $this->read( 'skroutz.xml' ) );
		$this->assertSame( 'previous bytes', $this->read( 'previous-run.xml' ) );
	}

	/**
	 * Kind: logic. A failure (written file missing) returns an error, leaves the old file and no temp file.
	 */
	public function test_refresh_failure_returns_an_error_and_leaves_no_temp_file(): void {

		$this->go_private();
		$this->put( 'skroutz.xml', 'stale but whole' );

		$result = Dicha_Skroutz_Feed_Folder::refresh_old_file( $this->folder, 'skroutz', $this->folder . 'skroutz-' . self::KEY . '.xml' );

		$this->assertNotSame( '', $result );
		$this->assertSame( 'stale but whole', $this->read( 'skroutz.xml' ) );
		$this->assertSame( [], $this->tmp_names() );
	}

	// ---------------------------------------------------------------- kept_old_files / remove_old_files (10, 11)

	/**
	 * Kind: logic. Nothing is kept while the random part is not in use, whatever files exist.
	 */
	public function test_no_old_files_are_kept_while_off(): void {

		$this->put( 'skroutz.xml' );

		$this->assertSame( [], Dicha_Skroutz_Feed_Folder::kept_old_files() );
		$this->assertSame( [ 'removed' => [], 'failed' => [] ], Dicha_Skroutz_Feed_Folder::remove_old_files() );
		$this->assertSame( [ 'skroutz.xml' ], $this->names() );
	}

	/**
	 * Kind: logic. Kept bases: the skroutz base and each base with a private file, whose guessable file still exists; sorted.
	 */
	public function test_kept_old_files_lists_the_bases_still_written(): void {

		$this->go_private();
		$this->put( 'skroutz.xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'bestprice.xml' );
		$this->put( 'bestprice-' . self::KEY . '.xml' );
		$this->put( 'other.xml' ); // guessable but no private file: not ours to list.
		$this->put( 'dc-feed-google-meta-1-x.xml' );

		$this->assertSame( [ 'bestprice', 'skroutz' ], Dicha_Skroutz_Feed_Folder::kept_old_files() );
	}

	/**
	 * Kind: logic. A base without a guessable file, or a private file of another key, is not kept.
	 */
	public function test_kept_old_files_ignores_bases_without_a_guessable_file(): void {

		$this->go_private();
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'bestprice-' . self::NEW_KEY . '.xml' );
		$this->put( 'bestprice.xml' );

		$this->assertSame( [], Dicha_Skroutz_Feed_Folder::kept_old_files() );
	}

	/**
	 * Kind: logic. Removing the old files deletes the guessable xml and zip only; the private bytes stay.
	 */
	public function test_remove_old_files_leaves_other_files_and_the_private_data(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'skroutz-' . self::KEY . '.xml', 'private bytes' );
		$this->put( 'skroutz-' . self::KEY . '.xml.zip', 'private zip' );
		link( $this->folder . 'skroutz-' . self::KEY . '.xml', $this->folder . 'skroutz.xml' );
		link( $this->folder . 'skroutz-' . self::KEY . '.xml.zip', $this->folder . 'skroutz.xml.zip' );
		$this->put( 'dc-feed-google-meta-1-x.xml', 'google' );
		$this->put( 'index.php', '<?php' );

		$result = Dicha_Skroutz_Feed_Folder::remove_old_files();

		sort( $result['removed'] );
		$this->assertSame( [ 'skroutz.xml', 'skroutz.xml.zip' ], $result['removed'] );
		$this->assertSame( [], $result['failed'] );
		$this->assertSame(
			[ 'dc-feed-google-meta-1-x.xml', 'index.php', 'skroutz-' . self::KEY . '.xml', 'skroutz-' . self::KEY . '.xml.zip' ],
			$this->names()
		);
		$this->assertSame( 'private bytes', $this->read( 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( 'private zip', $this->read( 'skroutz-' . self::KEY . '.xml.zip' ) );
		$this->assertSame( [], Dicha_Skroutz_Feed_Folder::kept_old_files() );
	}

	// ---------------------------------------------------------------- link_to_private / private_file_exists (12)

	/**
	 * Kind: logic. Opting in links the old file (and its zip) to the private names: one file, two names, no temp file.
	 */
	public function test_link_to_private_makes_the_private_names_at_once(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'skroutz.xml', 'old feed' );
		$this->put( 'skroutz.xml.zip', 'old zip' );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::link_to_private() );

		$this->assertSame( 'old feed', $this->read( 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( 'old zip', $this->read( 'skroutz-' . self::KEY . '.xml.zip' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz.xml' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz.xml.zip' ) );
		$this->assertSame( 2, $this->nlink( 'skroutz-' . self::KEY . '.xml.zip' ) );
		$this->assertSame( [], $this->tmp_names() );
		$this->assertTrue( Dicha_Skroutz_Feed_Folder::private_file_exists() );
	}

	/**
	 * Kind: logic. A private file a generation already wrote is never replaced.
	 */
	public function test_link_to_private_leaves_an_existing_private_file_alone(): void {

		$this->go_private();
		$this->put( 'skroutz.xml', 'old feed' );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'newer private bytes' );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::link_to_private() );

		$this->assertSame( 'newer private bytes', $this->read( 'skroutz-' . self::KEY . '.xml' ) );
		$this->assertSame( 'old feed', $this->read( 'skroutz.xml' ) );
	}

	/**
	 * Kind: logic. Nothing to link (no old file, or the random part off): no file made, false.
	 */
	public function test_link_to_private_does_nothing_without_an_old_file_or_while_off(): void {

		$this->go_private();
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::link_to_private() );
		$this->assertSame( [], $this->names() );

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = '';
		$this->put( 'skroutz.xml' );
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::link_to_private() );
		$this->assertSame( [ 'skroutz.xml' ], $this->names() );
	}

	/**
	 * Kind: logic. private_file_exists() needs the option on, a valid key and the private name to be a file.
	 */
	public function test_private_file_exists_conditions(): void {

		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::private_file_exists(), 'off' );

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::private_file_exists(), 'no key' );

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;
		$this->assertTrue( Dicha_Skroutz_Feed_Folder::private_file_exists() );

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::NEW_KEY;
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::private_file_exists(), 'file of another key' );

		mkdir( $this->folder . 'skroutz-' . self::NEW_KEY . '.xml' );
		$this->assertFalse( Dicha_Skroutz_Feed_Folder::private_file_exists(), 'a folder is not a file' );
	}

	/**
	 * Kind: logic. The listeners, when the option is added or updated to 'yes', protect the folder and link the old file.
	 */
	public function test_option_listeners_protect_and_link_on_opt_in(): void {

		$this->skip_without_hard_links();
		$this->go_private();
		$this->put( 'skroutz.xml', 'old feed' );

		Dicha_Skroutz_Feed_Folder::on_option_added( Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE, 'yes' );

		$this->assertTrue( is_file( $this->folder . 'index.php' ) );
		$this->assertSame( 'old feed', $this->read( 'skroutz-' . self::KEY . '.xml' ) );

		unlink( $this->folder . 'skroutz-' . self::KEY . '.xml' );
		unlink( $this->folder . 'index.php' );

		Dicha_Skroutz_Feed_Folder::on_option_updated( '', 'yes' );

		$this->assertTrue( is_file( $this->folder . 'index.php' ) );
		$this->assertSame( 'old feed', $this->read( 'skroutz-' . self::KEY . '.xml' ) );
	}

	/**
	 * Kind: logic. The listeners do nothing for any other value.
	 */
	public function test_option_listeners_ignore_other_values(): void {

		$this->put( 'skroutz.xml', 'old feed' );

		Dicha_Skroutz_Feed_Folder::on_option_added( Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE, '' );
		Dicha_Skroutz_Feed_Folder::on_option_updated( 'yes', '' );

		$this->assertSame( [ 'skroutz.xml' ], $this->names() );
	}

	// ---------------------------------------------------------------- rename_to_key (13)

	/**
	 * Kind: logic. Every file of the old key moves to the new key, same bytes; other files are not touched.
	 */
	public function test_rename_to_key_moves_the_files_of_the_old_key(): void {

		$this->go_private( self::NEW_KEY );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'xml' );
		$this->put( 'skroutz-' . self::KEY . '.xml.zip', 'zip' );
		$this->put( 'bestprice-' . self::KEY . '.xml', 'bp' );
		$this->put( 'dc-feed-google-meta-1-x.xml', 'google' );
		$this->put( 'skroutz.xml', 'old' );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::rename_to_key( self::KEY ) );

		$this->assertSame( 'xml', $this->read( 'skroutz-' . self::NEW_KEY . '.xml' ) );
		$this->assertSame( 'zip', $this->read( 'skroutz-' . self::NEW_KEY . '.xml.zip' ) );
		$this->assertSame( 'bp', $this->read( 'bestprice-' . self::NEW_KEY . '.xml' ) );
		$this->assertSame(
			[ 'bestprice-' . self::NEW_KEY . '.xml', 'dc-feed-google-meta-1-x.xml', 'skroutz-' . self::NEW_KEY . '.xml', 'skroutz-' . self::NEW_KEY . '.xml.zip', 'skroutz.xml' ],
			$this->names()
		);
	}

	/**
	 * Kind: logic. A file that can not be moved is deleted, so no file of the old key remains.
	 */
	public function test_rename_to_key_deletes_a_file_it_cannot_move(): void {

		$this->go_private( self::NEW_KEY );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'xml' );
		// The target name is a non-empty folder: rename() of a file onto it fails.
		mkdir( $this->folder . 'skroutz-' . self::NEW_KEY . '.xml' );
		file_put_contents( $this->folder . 'skroutz-' . self::NEW_KEY . '.xml/keep', 'x' );

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::rename_to_key( self::KEY ) );

		$this->assertFalse( file_exists( $this->folder . 'skroutz-' . self::KEY . '.xml' ) );
	}

	// ---------------------------------------------------------------- generation_running (14)

	/**
	 * Kind: logic. A lock held by a young run means a generation is running.
	 */
	public function test_generation_running_with_a_fresh_lock(): void {

		$this->lock_values = [ ( time() - 30 ) . ':abcdefabcdef' ];
		$this->install_wpdb();

		$this->assertTrue( Dicha_Skroutz_Feed_Folder::generation_running() );
	}

	/**
	 * Kind: logic. A lock older than STALE_AFTER is a crashed run, not a running one.
	 */
	public function test_generation_running_ignores_a_stale_lock(): void {

		$this->lock_values = [ ( time() - Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER - 60 ) . ':abcdefabcdef' ];
		$this->install_wpdb();

		$this->assertFalse( Dicha_Skroutz_Feed_Folder::generation_running() );
	}

	/**
	 * Kind: logic. No lock option: nothing is running.
	 */
	public function test_generation_running_without_a_lock(): void {

		$this->lock_values = [];
		$this->install_wpdb();

		$this->assertFalse( Dicha_Skroutz_Feed_Folder::generation_running() );
	}

	// ---------------------------------------------------------------- remove_stale_temp_files (15)

	/**
	 * Kind: logic. Stale temp files of the feed type are deleted, whatever their suffix; others stay.
	 */
	public function test_stale_temp_files_of_the_feed_type_are_deleted(): void {

		$this->put( 'skroutz.xml.AbCdEfGh.tmp', 'x', self::OLD_AGE );
		$this->put( 'skroutz-' . self::KEY . '.xml.zip.AbCdEfGh.tmp.Ab12Cd.part', 'x', self::OLD_AGE );
		$this->put( 'skroutz-' . self::KEY . '.xml.AbCdEfGh.tmp', 'x', self::OLD_AGE );
		$this->put( 'skroutz.xml.zip.12345678.tmp.part', 'x', self::OLD_AGE );

		$this->put( 'skroutz.xml.AbCdEfGh.tmp.young', 'x', 60 ); // too young: may belong to a live writer.
		$this->put( 'dc-feed-google-meta-1-x.xml.AbCdEfGh.tmp', 'x', self::OLD_AGE );
		$this->put( 'bestprice.xml.AbCdEfGh.tmp', 'x', self::OLD_AGE ); // another feed type.
		$this->put( 'skroutz.xml', 'feed', self::OLD_AGE );
		$this->put( 'skroutz-' . self::KEY . '.xml', 'feed', self::OLD_AGE );
		$this->put( 'index.php', '<?php', self::OLD_AGE );
		$this->put( 'skroutz.xml.short.tmp', 'x', self::OLD_AGE ); // not 8 characters: not our pattern.
		$this->put( 'skroutz.xml.AbCd EfGh.tmp', 'x', self::OLD_AGE ); // a space: not our pattern.

		$deleted = Dicha_Skroutz_Feed_Folder::remove_stale_temp_files( $this->folder, 'skroutz' );

		$this->assertSame( 4, $deleted );
		$this->assertSame(
			[
				'bestprice.xml.AbCdEfGh.tmp',
				'dc-feed-google-meta-1-x.xml.AbCdEfGh.tmp',
				'index.php',
				'skroutz-' . self::KEY . '.xml',
				'skroutz.xml',
				'skroutz.xml.AbCd EfGh.tmp',
				'skroutz.xml.AbCdEfGh.tmp.young',
				'skroutz.xml.short.tmp',
			],
			$this->names()
		);
	}

	/**
	 * Kind: logic. A young temp file (60 s) is kept, and nothing deleted returns 0.
	 */
	public function test_young_temp_file_is_kept_and_count_is_zero(): void {

		$this->put( 'skroutz.xml.AbCdEfGh.tmp', 'x', 60 );

		$this->assertSame( 0, Dicha_Skroutz_Feed_Folder::remove_stale_temp_files( $this->folder, 'skroutz' ) );
		$this->assertSame( [ 'skroutz.xml.AbCdEfGh.tmp' ], $this->names() );
	}

	/**
	 * Kind: logic. A stale temp file hard-linked to the private file is deleted by name and the private file stays intact.
	 */
	public function test_stale_temp_file_linked_to_the_private_file_leaves_it_intact(): void {

		$this->skip_without_hard_links();
		$this->put( 'skroutz-' . self::KEY . '.xml', 'private bytes', self::OLD_AGE );
		link( $this->folder . 'skroutz-' . self::KEY . '.xml', $this->folder . 'skroutz.xml.AbCdEfGh.tmp' );
		touch( $this->folder . 'skroutz.xml.AbCdEfGh.tmp', time() - self::OLD_AGE );

		$this->assertSame( 1, Dicha_Skroutz_Feed_Folder::remove_stale_temp_files( $this->folder, 'skroutz' ) );

		$this->assertSame( [ 'skroutz-' . self::KEY . '.xml' ], $this->names() );
		$this->assertSame( 'private bytes', $this->read( 'skroutz-' . self::KEY . '.xml' ) );
	}

	/**
	 * Kind: regression. An old zip alone keeps the base, and removing it empties the list.
	 */
	public function test_an_old_zip_alone_is_kept_and_removed(): void {

		$this->go_private();
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'skroutz.xml.zip' );

		$this->assertSame( [ 'skroutz' ], Dicha_Skroutz_Feed_Folder::kept_old_files() );
		$this->assertSame(
			[
				'removed' => [ 'skroutz.xml.zip' ],
				'failed'  => [],
			],
			Dicha_Skroutz_Feed_Folder::remove_old_files()
		);
		$this->assertSame( [], Dicha_Skroutz_Feed_Folder::kept_old_files() );
	}
}
