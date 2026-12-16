<?php
/**
 * Base test case: Brain Monkey setup and fixture loading.
 */

use Brain\Monkey;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Yoast\PHPUnitPolyfills\TestCases\TestCase;

abstract class Dicha_Skroutz_Feed_Test_Case extends TestCase {

	// Counts Mockery/Brain Monkey expectations as assertions (failOnRisky is on).
	use MockeryPHPUnitIntegration;

	protected function set_up(): void {
		parent::set_up();
		Monkey\setUp();
	}

	protected function tear_down(): void {
		Monkey\tearDown();
		parent::tear_down();
	}

	/**
	 * Load a recorded, redacted API response from tests/fixtures/<channel>/<name>.json.
	 */
	protected function fixture( string $channel, string $name ): array {
		$path = __DIR__ . '/fixtures/' . $channel . '/' . $name . '.json';
		if ( ! is_readable( $path ) ) {
			$this->fail( 'Fixture needed: ' . $path . ' (record it from the stage environment, redacted).' );
		}

		return json_decode( (string) file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
	}
}
