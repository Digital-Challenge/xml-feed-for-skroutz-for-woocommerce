<?php
/**
 * Tests for the feed URL check and details of get-status (spec 017, requirement 20).
 *
 * Real files under sys_get_temp_dir(), removed in tear_down().
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-paths.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-folder.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-status.php';

class FileStatusTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	private const KEY = '9f3c2a7b1e4d6c8a';

	/**
	 * Fake uploads base folder.
	 *
	 * @var string
	 */
	private string $base = '';

	/**
	 * The feed folder, with a slash at the end.
	 *
	 * @var string
	 */
	private string $folder = '';

	/**
	 * What the filter of the file name returns (null: the type itself).
	 *
	 * @var string|null
	 */
	private ?string $filter_name = null;

	protected function set_up(): void {
		parent::set_up();

		$this->base   = sys_get_temp_dir() . '/dicha-skroutz-status-' . bin2hex( random_bytes( 4 ) );
		$this->folder = $this->base . '/dc-export-feeds/';
		mkdir( $this->folder, 0777, true );

		$this->filter_name = null;
		$this->install_option_store();

		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value ) {
				return 'dicha_skroutz_feed_custom_xml_filename' === $hook && null !== $this->filter_name ? $this->filter_name : $value;
			}
		);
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
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
	}

	protected function tear_down(): void {
		foreach ( (array) glob( $this->folder . '*' ) as $file ) {
			unlink( $file );
		}
		rmdir( $this->folder );
		rmdir( $this->base );
		parent::tear_down();
	}

	private function go_private( bool $with_key = true ): void {

		$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE ] = 'yes';

		unset( $this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] );

		if ( $with_key ) {
			$this->options[ Dicha_Skroutz_Feed_File_Name::OPTION_KEY ] = self::KEY;
		}
	}

	private function put( string $name ): void {

		file_put_contents( $this->folder . $name, '<xml/>' );
	}

	/**
	 * Kind: logic. the first matching state wins, in the order of the requirement.
	 */
	public function test_check_states_in_order(): void {
		$this->put( 'skroutz.xml' );

		// Not private: off, even with the old file there.
		$this->assertSame( 'off', Dicha_Skroutz_Feed_File_Status::check()['state'] );

		// A filter that renames wins over everything.
		$this->go_private();
		$this->filter_name = 'my-feed';
		$this->assertSame( 'off', Dicha_Skroutz_Feed_File_Status::check()['state'] );
		$this->filter_name = null;

		// Private without a key.
		$this->go_private( false );
		$this->assertSame( 'error', Dicha_Skroutz_Feed_File_Status::check()['state'] );

		// Private file missing while the old one exists.
		$this->go_private();
		$check = Dicha_Skroutz_Feed_File_Status::check();
		$this->assertSame( 'attention', $check['state'] );
		$this->assertStringContainsString( 'next feed generation', $check['message'] );

		// Old file kept next to the private one.
		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'index.php' );
		$check = Dicha_Skroutz_Feed_File_Status::check();
		$this->assertSame( 'attention', $check['state'] );
		$this->assertStringContainsString( 'skroutz.xml', $check['message'] );
		$this->assertStringNotContainsString( self::KEY, $check['message'] );

		// Nothing kept, no index.php.
		unlink( $this->folder . 'skroutz.xml' );
		unlink( $this->folder . 'index.php' );
		$check = Dicha_Skroutz_Feed_File_Status::check();
		$this->assertSame( 'attention', $check['state'] );
		$this->assertStringContainsString( 'index.php', $check['message'] );

		// All well.
		$this->put( 'index.php' );
		$this->assertSame( 'ok', Dicha_Skroutz_Feed_File_Status::check()['state'] );
	}

	/**
	 * Kind: logic. old_file_linked is true for a hard link, false for a copy, null when nothing is kept; the URLs never hold the key.
	 */
	public function test_details_old_file_linked(): void {
		$this->go_private();
		$this->put( 'index.php' );

		$details = Dicha_Skroutz_Feed_File_Status::details();
		$this->assertNull( $details['old_file_linked'] );
		$this->assertSame( [], $details['old_urls'] );
		$this->assertTrue( $details['private'] );
		$this->assertFalse( $details['private_file_ready'] );
		$this->assertTrue( $details['folder_protected'] );

		$this->put( 'skroutz-' . self::KEY . '.xml' );
		$this->put( 'skroutz.xml' );
		$details = Dicha_Skroutz_Feed_File_Status::details();
		$this->assertFalse( $details['old_file_linked'], 'A separate copy.' );
		$this->assertTrue( $details['private_file_ready'] );
		$this->assertSame( [ 'https://shop.test/wp-content/uploads/dc-export-feeds/skroutz.xml' ], $details['old_urls'] );

		unlink( $this->folder . 'skroutz.xml' );

		if ( function_exists( 'link' ) && @link( $this->folder . 'skroutz-' . self::KEY . '.xml', $this->folder . 'skroutz.xml' ) ) {
			clearstatcache();
			$this->assertTrue( Dicha_Skroutz_Feed_File_Status::details()['old_file_linked'] );
		}
	}
}
