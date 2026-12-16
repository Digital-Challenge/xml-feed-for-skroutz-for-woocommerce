<?php
/**
 * Change log of the plugin's settings (pattern DCP-019).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the last changes of the plugin's settings, whoever made them: a person on the settings
 * page, an AI ability, WP-CLI, a REST or AJAX request, a cron job or other code. One option with
 * autoload off, newest entry first. It records who, when, how and what changed; it never undoes
 * anything. Values of secret settings, of keys the registry does not know and values too large to
 * keep are never stored: such a change item has "hidden" (secret, unregistered, too_large) instead
 * of "before" and "after".
 *
 * The settings it watches are the ones of Dicha_Skroutz_Feed_Settings::registry().
 */
class Dicha_Skroutz_Feed_Change_Log {

	const OPTION      = 'dicha_skroutz_feed_change_log';
	const MAX_ENTRIES = 100;
	const MAX_VALUE   = 1000;
	const MAX_ENTRY   = 16384;
	const MAX_REASON  = 200;
	const MAX_LIST    = 50;
	const VIAS        = [ 'admin', 'ability', 'cli', 'rest', 'ajax', 'cron', 'code' ];

	/**
	 * Source set by the code that writes on behalf of an ability, '' otherwise.
	 *
	 * @var string
	 */
	private static $via = '';

	/**
	 * Reason the agent gave for the change being written, '' otherwise.
	 *
	 * @var string
	 */
	private static $reason = '';


	/**
	 ****************************
	 ***** HOOKS AND SOURCE *****
	 ****************************
	 */

	/**
	 * The option names to watch: every option of the settings registry, once.
	 *
	 * @return string[]
	 */
	public static function watched_options(): array {
		$options = [];

		foreach ( Dicha_Skroutz_Feed_Settings::registry() as $definition ) {
			$options[ $definition['option'] ] = true;
		}

		unset( $options[ self::OPTION ] );

		return array_keys( $options );
	}


	/**
	 * Action update_option_{option}: records a change of a watched option. WordPress fires it only
	 * when the value really changed.
	 *
	 * @param mixed  $old_value The value before.
	 * @param mixed  $value     The value after.
	 * @param string $option    Option name.
	 */
	public function on_update( $old_value, $value, $option ): void {
		$this->record( (string) $option, $old_value, $value );
	}


	/**
	 * Action add_option_{option}: records the first save of a watched option.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  The value saved.
	 */
	public function on_add( $option, $value ): void {
		$this->record( (string) $option, null, $value );
	}


	/**
	 * Runs a write on behalf of an AI ability, so that the change log records it as "ability" with
	 * the agent's reason. Every write ability of the plugin calls the code that saves through this.
	 *
	 * @param string   $reason The reason the agent gave (kept, cut to 200 characters).
	 * @param callable $write  The code that saves the setting.
	 *
	 * @return mixed What $write returns.
	 */
	public static function as_ability( string $reason, callable $write ) {
		self::$via    = 'ability';
		self::$reason = mb_substr( sanitize_text_field( $reason ), 0, self::MAX_REASON );

		try {
			return $write();
		}
		finally {
			self::$via    = '';
			self::$reason = '';
		}
	}


	/**
	 * How the current request changes settings: admin, ability, cli, rest, ajax, cron or code.
	 *
	 * @return string
	 */
	public static function via(): string {
		if ( '' !== self::$via ) {
			return self::$via;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return 'cli';
		}
		if ( wp_doing_cron() ) {
			return 'cron';
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) ) {
			return 'rest';
		}
		if ( wp_doing_ajax() ) {
			return 'ajax';
		}

		return is_admin() ? 'admin' : 'code';
	}


	/**
	 ******************
	 ***** RECORD *****
	 ******************
	 */

	/**
	 * Adds an entry for a change of a watched option, when a known setting of it changed.
	 *
	 * @param string $option Option name.
	 * @param mixed  $before Value before (null when the option did not exist).
	 * @param mixed  $after  Value after.
	 */
	public function record( string $option, $before, $after ): void {
		if ( self::OPTION === $option ) {
			return;
		}

		$changes = $this->changes( $option, $before, $after );
		if ( empty( $changes ) ) {
			return;
		}

		$user  = wp_get_current_user();
		$via   = self::via();
		$entry = [
			'id'         => time() . '-' . bin2hex( random_bytes( 3 ) ),
			'time'       => time(),
			'user_id'    => (int) $user->ID,
			'user_login' => (string) $user->user_login,
			'via'        => $via,
			'option'     => $option,
			'changes'    => $changes,
			'reason'     => 'ability' === $via ? self::$reason : '',
		];

		if ( strlen( (string) wp_json_encode( $entry ) ) > self::MAX_ENTRY ) {
			foreach ( $entry['changes'] as $i => $change ) {
				$entry['changes'][ $i ] = self::hidden( $change['setting'], 'too_large' );
			}
		}

		$log = get_option( self::OPTION, [] );
		$log = is_array( $log ) ? $log : [];
		array_unshift( $log, $entry );

		update_option( self::OPTION, array_slice( $log, 0, self::MAX_ENTRIES ), false );
	}


	/**
	 * The changed settings of an option, by the registry: one item per changed setting. An option
	 * with keys (an array of settings) is compared key by key; a key the registry does not know is
	 * recorded as changed, without its values.
	 *
	 * @param string $option Option name.
	 * @param mixed  $before Value before.
	 * @param mixed  $after  Value after.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function changes( string $option, $before, $after ): array {
		$whole   = null;
		$by_key  = [];
		$changes = [];

		foreach ( Dicha_Skroutz_Feed_Settings::registry() as $id => $definition ) {
			if ( $option !== $definition['option'] ) {
				continue;
			}
			if ( null === $definition['key'] ) {
				$whole = [ $id, $definition ];
			}
			else {
				$by_key[ $definition['key'] ] = [ $id, $definition ];
			}
		}

		if ( null !== $whole ) {
			return self::same( $before, $after ) ? [] : [ $this->change( $whole[0], $whole[1], $before, $after ) ];
		}

		if ( empty( $by_key ) ) {
			return [];
		}

		$old = is_array( $before ) ? $before : [];
		$new = is_array( $after ) ? $after : [];

		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) ) as $key ) {
			$was = array_key_exists( $key, $old ) ? $old[ $key ] : null;
			$now = array_key_exists( $key, $new ) ? $new[ $key ] : null;
			if ( self::same( $was, $now ) ) {
				continue;
			}

			if ( isset( $by_key[ $key ] ) ) {
				$changes[] = $this->change( $by_key[ $key ][0], $by_key[ $key ][1], $was, $now );
			}
			else {
				$changes[] = self::hidden( $option . '.' . $key, 'unregistered' );
			}
		}

		return $changes;
	}


	/**
	 * One change item: the values, or only the fact for a secret setting or a value too large to keep.
	 *
	 * @param string               $id         Setting id.
	 * @param array<string, mixed> $definition Registry definition.
	 * @param mixed                $before     Value before.
	 * @param mixed                $after      Value after.
	 *
	 * @return array<string, mixed>
	 */
	private function change( string $id, array $definition, $before, $after ): array {
		if ( ! empty( $definition['secret'] ) ) {
			return self::hidden( $id, 'secret' );
		}
		if ( strlen( (string) wp_json_encode( $before ) ) > self::MAX_VALUE || strlen( (string) wp_json_encode( $after ) ) > self::MAX_VALUE ) {
			return self::hidden( $id, 'too_large' );
		}

		return [
			'setting' => $id,
			'before'  => $before,
			'after'   => $after,
		];
	}


	/**
	 * A change item without values.
	 *
	 * @param string $setting Setting id.
	 * @param string $why     secret, unregistered or too_large.
	 *
	 * @return array{setting: string, hidden: string}
	 */
	private static function hidden( string $setting, string $why ): array {
		return [
			'setting' => $setting,
			'hidden'  => $why,
		];
	}


	/**
	 * Whether two stored values are the same. The database gives scalars back as strings, so "1"
	 * and 1 are the same value.
	 *
	 * @param mixed $a A value.
	 * @param mixed $b Another value.
	 *
	 * @return bool
	 */
	private static function same( $a, $b ): bool {
		if ( is_scalar( $a ) && is_scalar( $b ) ) {
			return (string) $a === (string) $b;
		}

		return wp_json_encode( $a ) === wp_json_encode( $b );
	}


	/**
	 ****************
	 ***** READ *****
	 ****************
	 */

	/**
	 * The entries for list-setting-changes, newest first, in the shape of the common contract
	 * (pattern DCP-020): time as ISO 8601 UTC.
	 *
	 * @param string $setting Only entries that changed this setting id ('' for all).
	 * @param string $via     Only entries of this source ('' for all).
	 * @param int    $limit   Entries to return, 1 to 50.
	 *
	 * @return array{changes: array<int, array<string, mixed>>, kept: int}
	 */
	public static function entries( string $setting = '', string $via = '', int $limit = 20 ): array {
		$log   = get_option( self::OPTION, [] );
		$log   = is_array( $log ) ? $log : [];
		$limit = max( 1, min( self::MAX_LIST, $limit ) );
		$out   = [];

		foreach ( $log as $entry ) {
			// Only entries of this log's shape; anything else (an older log under the same name) is skipped.
			if ( ! is_array( $entry ) || ! isset( $entry['id'], $entry['option'], $entry['changes'] ) || ! is_array( $entry['changes'] ) ) {
				continue;
			}
			if ( '' !== $via && ( $entry['via'] ?? '' ) !== $via ) {
				continue;
			}
			if ( '' !== $setting && ! in_array( $setting, array_column( $entry['changes'], 'setting' ), true ) ) {
				continue;
			}

			$entry['time'] = gmdate( 'Y-m-d\TH:i:s\Z', (int) ( $entry['time'] ?? 0 ) );
			$out[]         = $entry;

			if ( count( $out ) >= $limit ) {
				break;
			}
		}

		return [
			'changes' => $out,
			'kept'    => count( $log ),
		];
	}
}
