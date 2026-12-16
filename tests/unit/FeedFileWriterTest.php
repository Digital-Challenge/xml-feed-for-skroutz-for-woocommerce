<?php
/**
 * Tests for the feed file replace (spec 024, requirements 15 to 19).
 *
 * Real files under sys_get_temp_dir(), removed in tear_down().
 */

require_once dirname( __DIR__ ) . '/support/trait-option-store.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-name.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-file-writer.php';

class FeedFileWriterTest extends Dicha_Skroutz_Feed_Test_Case {

	use Dicha_Skroutz_Feed_Option_Store;

	private const KEY = '0123456789abcdef';

	/**
	 * Fake folder, removed in tear_down().
	 *
	 * @var string
	 */
	private string $dir = '';

	/**
	 * Errors a handler saw that error_reporting() lets through.
	 *
	 * @var array<int, string>
	 */
	private array $errors = [];

	protected function set_up(): void {
		parent::set_up();

		$this->install_option_store(
			[
				Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE => 'yes',
				Dicha_Skroutz_Feed_File_Name::OPTION_KEY     => self::KEY,
			]
		);

		$this->dir    = sys_get_temp_dir() . '/dicha-skroutz-writer-' . bin2hex( random_bytes( 4 ) );
		$this->errors = [];
		mkdir( $this->dir );

		set_error_handler(
			function ( $errno, $errstr ) {
				if ( error_reporting() & $errno ) {
					$this->errors[] = $errstr;
				}
				return true;
			}
		);
	}

	protected function tear_down(): void {
		restore_error_handler();
		$this->remove_tree( $this->dir );
		parent::tear_down();
	}

	private function remove_tree( string $path ): void {

		foreach ( glob( $path . '/*' ) ?: [] as $item ) {
			is_dir( $item ) ? $this->remove_tree( $item ) : unlink( $item );
		}
		is_dir( $path ) && rmdir( $path );
	}

	/**
	 * A temp file and a target the native rename() fails on (a non-empty folder).
	 *
	 * @return array{0: string, 1: string}
	 */
	private function failing_pair(): array {

		$tmp   = $this->dir . '/feed.xml.tmp';
		$final = $this->dir . '/feed.xml';
		file_put_contents( $tmp, 'new' );
		mkdir( $final );
		file_put_contents( $final . '/keep', 'x' );

		return [ $tmp, $final ];
	}

	/**
	 * A fake filesystem.
	 *
	 * @param string $method The WP_Filesystem method name.
	 * @param bool   $result What move() returns.
	 */
	private function filesystem( string $method, bool $result ): object {

		return new class( $method, $result ) {
			public $method;
			public $result;
			public $moves = [];

			public function __construct( $method, $result ) {
				$this->method = $method;
				$this->result = $result;
			}

			public function move( $source, $destination, $overwrite = false ) {
				$this->moves[] = [ $source, $destination, $overwrite ];
				return $this->result;
			}
		};
	}

	/**
	 * Kind: regression. Where the native rename fails and the method is not direct, move() runs once, overwriting.
	 */
	public function test_ftpext_falls_back_to_move(): void {

		[ $tmp, $final ] = $this->failing_pair();
		$fs              = $this->filesystem( 'ftpext', true );

		$this->assertTrue( ( new Dicha_Skroutz_Feed_File_Writer( $fs ) )->replace( $tmp, $final ) );
		$this->assertSame( [ [ $tmp, $final, true ] ], $fs->moves );
		$this->assertSame( [], $this->errors );
	}

	/**
	 * Kind: regression. With the direct method there is no second try.
	 */
	public function test_direct_has_no_second_try(): void {

		[ $tmp, $final ] = $this->failing_pair();
		$fs              = $this->filesystem( 'direct', true );

		$this->assertFalse( ( new Dicha_Skroutz_Feed_File_Writer( $fs ) )->replace( $tmp, $final ) );
		$this->assertSame( [], $fs->moves );
		$this->assertSame( [], $this->errors );
	}

	/**
	 * Kind: regression. Both fail: false, no warning in a log.
	 */
	public function test_both_fail(): void {

		[ $tmp, $final ] = $this->failing_pair();
		$fs              = $this->filesystem( 'ftpext', false );

		$this->assertFalse( ( new Dicha_Skroutz_Feed_File_Writer( $fs ) )->replace( $tmp, $final ) );
		$this->assertCount( 1, $fs->moves );
		$this->assertSame( [], $this->errors );
	}

	/**
	 * Kind: regression. A working native rename never calls move().
	 */
	public function test_native_rename_works(): void {

		$tmp   = $this->dir . '/a.tmp';
		$final = $this->dir . '/a.xml';
		file_put_contents( $tmp, 'new' );
		$fs = $this->filesystem( 'ftpext', true );

		$this->assertTrue( ( new Dicha_Skroutz_Feed_File_Writer( $fs ) )->replace( $tmp, $final ) );
		$this->assertSame( 'new', file_get_contents( $final ) );
		$this->assertSame( [], $fs->moves );
	}

	/**
	 * Kind: regression. The failure text hides the random part of the name.
	 */
	public function test_failure_hides_the_key(): void {

		$text = Dicha_Skroutz_Feed_File_Writer::failure( '/up/dc-export-feeds/skroutz-' . self::KEY . '.xml' );

		$this->assertSame( 'Could not create the file: /up/dc-export-feeds/skroutz-[hidden].xml', $text );
		$this->assertStringNotContainsString( self::KEY, $text );
	}
}
