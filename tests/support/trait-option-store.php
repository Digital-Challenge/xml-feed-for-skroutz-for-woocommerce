<?php
/**
 * An in-memory option store for unit tests: get_option(), add_option(), update_option(), delete_option().
 *
 * Every write is logged in $option_writes (function, name, value, autoload) so a test can say
 * "nothing was stored" or "the key was written before the flag".
 */

use Brain\Monkey\Functions;

trait Dicha_Skroutz_Feed_Option_Store {

	/**
	 * The stored options, name => value.
	 *
	 * @var array<string, mixed>
	 */
	protected array $options = [];

	/**
	 * Every write, in order.
	 *
	 * @var array<int, array{0: string, 1: string, 2: mixed, 3: mixed}>
	 */
	protected array $option_writes = [];

	/**
	 * Install the option functions with the given starting options.
	 *
	 * @param array<string, mixed> $initial Options that exist before the test.
	 */
	protected function install_option_store( array $initial = [] ): void {

		$this->options       = $initial;
		$this->option_writes = [];

		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $default_value;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value = '', $deprecated = '', $autoload = 'yes' ) {
				if ( array_key_exists( $name, $this->options ) ) {
					return false;
				}
				$this->options[ $name ] = $value;
				$this->option_writes[]  = [ 'add_option', $name, $value, $autoload ];
				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->options[ $name ] = $value;
				$this->option_writes[]  = [ 'update_option', $name, $value, $autoload ];
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $name ) {
				unset( $this->options[ $name ] );
				return true;
			}
		);
	}

	/**
	 * Whether a write with this autoload value was a "no autoload" one.
	 *
	 * @param mixed $autoload The autoload argument as logged.
	 */
	protected function is_autoload_off( $autoload ): bool {

		return false === $autoload || 'no' === $autoload;
	}
}
