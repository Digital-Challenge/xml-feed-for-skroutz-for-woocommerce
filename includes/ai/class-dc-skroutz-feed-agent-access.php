<?php
/**
 * Access level of AI assistants to the plugin's abilities (pattern DCP-020).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The access level: off (no ability is registered), read, or read_changes for 24 hours or
 * permanently (only in a plugin that has a write ability). A person sets it on the shared page
 * Digital Challenge > AI assistant (includes/shared/class-dc-ai-assistant.php), where this class
 * shows the plugin's own field and saves it through its own Settings API group. Only a person
 * on the screens of wp-admin can raise it; anyone and anything can lower it. The 24 hours are checked on every request against the stored time, so they end
 * on time without any scheduled job, and a missing or invalid time closes the changes (fail closed).
 */
class Dicha_Skroutz_Feed_Agent_Access {

	const OPTION_GROUP   = 'dicha_skroutz_feed_agent_access_group';
	const OPTION_LEVEL   = 'dicha_skroutz_feed_agent_access';
	const OPTION_UNTIL   = 'dicha_skroutz_feed_agent_access_until';
	const FIELD_DURATION = 'dicha_skroutz_feed_agent_access_duration';
	const FIELD_CONFIRM  = 'dicha_skroutz_feed_agent_access_permanent_ok';
	const LEVELS         = [ 'off', 'read', 'read_changes' ];
	const PERMANENT      = 'permanent';
	const HOURS          = 24;

	/**
	 * True only while this class writes OPTION_UNTIL: the one write of it that guard_until() keeps.
	 *
	 * @var bool
	 */
	private static $writing_until = false;

	/**
	 * The highest level that has abilities, once per request.
	 *
	 * @var string|null
	 */
	private static $max_level = null;


	/**
	 ****************************
	 ***** THE ACCESS LEVEL *****
	 ****************************
	 */

	/**
	 * The level in force now: the stored one, read_changes lowered to read once its time is over,
	 * and the filter, which can only lower it.
	 *
	 * @return string off, read or read_changes.
	 */
	public static function level(): string {
		$stored = self::stored( self::OPTION_LEVEL, 'off' );
		$level  = is_string( $stored ) && in_array( $stored, self::LEVELS, true ) ? $stored : 'off';

		if ( 'read_changes' === $level && ( ! self::changes_open() || 'read' === self::max_level() ) ) {
			$level = 'read';
		}

		/**
		 * Filters the access level of AI assistants. It can only lower the level, never raise it.
		 *
		 * @param string $level off, read or read_changes.
		 */
		$filtered = apply_filters( 'dicha_skroutz_feed/agent_access/level', $level );
		$filtered = is_string( $filtered ) && in_array( $filtered, self::LEVELS, true ) ? $filtered : 'off';

		return self::rank( $filtered ) < self::rank( $level ) ? $filtered : $level;
	}


	/**
	 * The highest level that has abilities: read_changes when the plugin has a write ability
	 * (update-setting or a custom one), else read.
	 *
	 * @return string
	 */
	public static function max_level(): string {
		if ( null === self::$max_level ) {
			self::$max_level = ( new Dicha_Skroutz_Feed_Abilities() )->has_writes() ? 'read_changes' : 'read';
		}

		return self::$max_level;
	}


	/**
	 * Whether the level in force allows abilities of a level.
	 *
	 * @param string $minimum read or read_changes.
	 *
	 * @return bool
	 */
	public static function allows( string $minimum ): bool {
		return 'off' !== $minimum && self::rank( self::level() ) >= self::rank( $minimum );
	}


	/**
	 * The stored end of read_changes: a Unix time, "permanent", or null.
	 *
	 * @return int|string|null
	 */
	public static function changes_until() {
		$until = self::stored( self::OPTION_UNTIL, '' );

		if ( self::PERMANENT === $until ) {
			return self::PERMANENT;
		}

		return is_scalar( $until ) && ctype_digit( (string) $until ) ? (int) $until : null;
	}


	/**
	 * The access part of get-status (common contract, pattern DCP-020).
	 *
	 * @return array{level: string, changes_until: string|null, changes_permanent: bool}
	 */
	public static function status(): array {
		$level = self::level();
		$until = self::changes_until();

		return [
			'level'             => $level,
			'changes_until'     => 'read_changes' === $level && is_int( $until ) ? gmdate( 'Y-m-d\TH:i:s\Z', $until ) : null,
			'changes_permanent' => 'read_changes' === $level && self::PERMANENT === $until,
		];
	}


	/**
	 * Whether the stored end of read_changes is "permanent" or a time in the next 24 hours. A time
	 * further away is not one the form could have written, so it closes the changes too.
	 *
	 * @return bool
	 */
	private static function changes_open(): bool {
		$until = self::changes_until();
		$now   = time();

		return self::PERMANENT === $until || ( is_int( $until ) && $until > $now && $until <= $now + self::HOURS * HOUR_IN_SECONDS );
	}


	/**
	 * One of the two access options as the database holds it now. A WP-CLI process can live for
	 * hours (the STDIO transport of the MCP adapter, `wp mcp-adapter serve`) and WordPress keeps
	 * every option it read in the object cache of the process: without this, a level lowered on
	 * wp-admin would reach a connected assistant only after a restart. Web requests are short and
	 * read the options as they are.
	 *
	 * @param string $option   OPTION_LEVEL or OPTION_UNTIL.
	 * @param mixed  $fallback The value when the option does not exist.
	 *
	 * @return mixed
	 */
	private static function stored( string $option, $fallback ) {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			wp_cache_delete( $option, 'options' );

			// An option saved before the install routine created it may be autoloaded (until
			// keep_out_of_autoload() fixes it, and always on WordPress before 6.4).
			if ( array_key_exists( $option, wp_load_alloptions() ) ) {
				wp_cache_delete( 'alloptions', 'options' );
			}
		}

		return get_option( $option, $fallback );
	}


	/**
	 * Position of a level in LEVELS (off is 0).
	 *
	 * @param string $level A level.
	 *
	 * @return int
	 */
	private static function rank( string $level ): int {
		$rank = array_search( $level, self::LEVELS, true );

		return false === $rank ? 0 : (int) $rank;
	}


	/**
	 * Whether this request is a person on the screens of wp-admin: not AJAX, cron, REST, XML-RPC or
	 * WP-CLI (an agent over STDIO runs inside WP-CLI), and a user who may manage options.
	 *
	 * @return bool
	 */
	public static function is_human_admin_request(): bool {
		if ( ! is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return false;
		}

		return current_user_can( 'manage_options' );
	}


	/**
	 ******************************
	 ***** THE SHARED AI PAGE *****
	 ******************************
	 */

	/**
	 * Filter dc_register_ai_assistant: adds the plugin's section to the shared AI assistant page.
	 *
	 * @param mixed $entries The sections of the other DC plugins.
	 *
	 * @return array
	 */
	public function register_on_page( $entries ): array {
		$entries   = is_array( $entries ) ? $entries : [];
		$entries[] = [
			'plugin'       => 'Skroutz/BestPrice XML',
			'option_group' => self::OPTION_GROUP,
			'render'       => [ $this, 'render_field' ],
		];

		return $entries;
	}


	/**
	 * Action admin_init: the access level in its own Settings API group, so that the form of the
	 * shared page saves it through options.php (and through guard_level()).
	 */
	public function register_setting(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_LEVEL,
			[
				'type'              => 'string',
				'sanitize_callback' => [ self::class, 'sanitize_level' ],
				'default'           => 'off',
			]
		);

		self::keep_out_of_autoload();
	}


	/**
	 * The level is stored with autoload off, as the install routine creates it. A plugin updated in
	 * place never runs that routine, and options.php would then create the option on the first save
	 * of the form with WordPress's default, autoloaded. So: before options.php saves this group,
	 * create the missing option with off and autoload off; and an autoloaded one, saved by a copy of
	 * this class older than dc-dev-team 1.4.0, is taken out of autoload once (WordPress 6.4+; on
	 * older versions stored() still reads it right). Costs nothing on other requests: the list of
	 * autoloaded options is already in memory.
	 */
	private static function keep_out_of_autoload(): void {
		if ( array_key_exists( self::OPTION_LEVEL, wp_load_alloptions() ) ) {
			if ( function_exists( 'wp_set_option_autoload' ) ) {
				wp_set_option_autoload( self::OPTION_LEVEL, false );
			}

			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only decides whether to create the option with off; options.php checks the nonce before it saves anything.
		$group = isset( $_POST['option_page'] ) && is_scalar( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';

		if ( self::OPTION_GROUP === $group && null === get_option( self::OPTION_LEVEL, null ) ) {
			add_option( self::OPTION_LEVEL, 'off', '', false );
		}
	}


	/**
	 ******************
	 ***** GUARDS *****
	 ******************
	 */

	/**
	 * Sanitize callback of OPTION_LEVEL: one of the levels (at most the highest that has
	 * abilities), else the stored one.
	 *
	 * @param mixed $input The submitted value.
	 *
	 * @return string
	 */
	public static function sanitize_level( $input ): string {
		if ( is_string( $input ) && in_array( $input, self::LEVELS, true ) ) {
			return self::rank( $input ) > self::rank( self::max_level() ) ? self::max_level() : $input;
		}

		$stored = get_option( self::OPTION_LEVEL, 'off' );

		return is_string( $stored ) && in_array( $stored, self::LEVELS, true ) ? $stored : 'off';
	}


	/**
	 * Filter pre_update_option_{OPTION_LEVEL}: refuses every raise that is not a person at wp-admin
	 * (a raise by an ability, WP-CLI, REST or other code keeps the stored level). A person saving
	 * read_changes starts its time again: 24 hours, or permanent when chosen and confirmed. Any
	 * other level removes the time.
	 *
	 * @param mixed $value The new value.
	 * @param mixed $old   The stored value.
	 *
	 * @return mixed The value to store.
	 */
	public function guard_level( $value, $old ) {
		$kept = is_string( $old ) && in_array( $old, self::LEVELS, true ) ? $old : 'off';
		if ( ! is_string( $value ) || ! in_array( $value, self::LEVELS, true ) ) {
			return $kept;
		}

		$human = self::is_human_admin_request();
		if ( self::rank( $value ) > self::rank( $kept ) && ! $human ) {
			self::warn( 'A raise of the AI assistant access level was refused: it was not a person at wp-admin.', $kept, $value );

			return $kept;
		}

		if ( 'read_changes' === $value ) {
			if ( $human ) {
				self::write_until( self::posted_duration() );
			}
		}
		elseif ( false !== get_option( self::OPTION_UNTIL, false ) ) {
			delete_option( self::OPTION_UNTIL );
		}

		return $value;
	}


	/**
	 * Filter pre_update_option_{OPTION_UNTIL}: only this class writes the time. Any other write
	 * keeps the stored value, so nothing can give the changes more time.
	 *
	 * @param mixed $value The new value.
	 * @param mixed $old   The stored value.
	 *
	 * @return mixed The value to store.
	 */
	public function guard_until( $value, $old ) {
		if ( self::$writing_until ) {
			return $value;
		}

		self::warn( 'A write of the AI assistant changes time was refused: only the form on Digital Challenge > AI assistant sets it.', (string) wp_json_encode( $old ), (string) wp_json_encode( $value ) );

		return $old;
	}


	/**
	 * Action add_option_{OPTION_LEVEL}: an option created with a level above off by anything but a
	 * person at wp-admin (e.g. `wp option add`, which bypasses guard_level()) is set back to off,
	 * with a warning in the WooCommerce logs.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  The value added.
	 */
	public function on_level_added( $option, $value ): void {
		if ( is_string( $value ) && self::rank( $value ) > 0 && ! self::is_human_admin_request() ) {
			self::warn( 'An AI assistant access level created outside the form was set back to off.', '', $value );
			update_option( self::OPTION_LEVEL, 'off', false );
		}
	}


	/**
	 * Action add_option_{OPTION_UNTIL}: a time created by anything but this class is removed, with a
	 * warning in the WooCommerce logs.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  The value added.
	 */
	public function on_until_added( $option, $value ): void {
		unset( $option ); // The hook passes it; only the flag decides.

		if ( ! self::$writing_until ) {
			self::warn( 'An AI assistant changes time created outside the form was removed.', '', (string) wp_json_encode( $value ) );
			delete_option( self::OPTION_UNTIL );
		}
	}


	/**
	 * The duration the person chose on the form: "permanent" only with the confirmation ticked,
	 * otherwise the 24 hours (with a notice when "permanent" was chosen without it).
	 *
	 * @return string permanent or temporary.
	 */
	private static function posted_duration(): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- options.php checked the nonce of the plugin's group before it saves.
		$duration  = isset( $_POST[ self::FIELD_DURATION ] ) && is_scalar( $_POST[ self::FIELD_DURATION ] ) ? sanitize_key( wp_unslash( $_POST[ self::FIELD_DURATION ] ) ) : '';
		$confirmed = ! empty( $_POST[ self::FIELD_CONFIRM ] );
		// phpcs:enable

		if ( self::PERMANENT !== $duration ) {
			return 'temporary';
		}
		if ( $confirmed ) {
			return self::PERMANENT;
		}

		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( self::OPTION_LEVEL, 'permanent_not_confirmed', __( 'Changes by the AI assistant are allowed for 24 hours: "Permanently" needs the confirmation ticked.', 'xml-feed-for-skroutz-for-woocommerce' ), 'warning' );
		}

		return 'temporary';
	}


	/**
	 * Stores the end of read_changes: now plus 24 hours, or "permanent".
	 *
	 * @param string $duration permanent or temporary.
	 */
	private static function write_until( string $duration ): void {
		self::$writing_until = true;

		try {
			update_option( self::OPTION_UNTIL, self::PERMANENT === $duration ? self::PERMANENT : (string) ( time() + self::HOURS * HOUR_IN_SECONDS ), false );
		}
		finally {
			self::$writing_until = false;
		}
	}


	/**
	 * Writes a refused change to the WooCommerce logs, whatever the log level setting says, or to
	 * the PHP error log on a site without WooCommerce, so there is always a trace.
	 *
	 * @param string $message What was refused.
	 * @param string $from    Stored value.
	 * @param string $to      Value that was asked for.
	 */
	private static function warn( string $message, string $from, string $to ): void {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->warning(
				$message,
				[
					'source'  => 'xml-feed-for-skroutz-for-woocommerce',
					'user_id' => get_current_user_id(),
					'from'    => $from,
					'to'      => $to,
				]
			);
			return;
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- the only log without WooCommerce.
		error_log( sprintf( '[xml-feed-for-skroutz-for-woocommerce] %s User %d, from %s to %s.', $message, get_current_user_id(), $from, $to ) );
	}


	/**
	 *****************
	 ***** FIELD *****
	 *****************
	 */

	/**
	 * Prints the plugin's "Access" field on the shared AI assistant page: the level, the duration of
	 * the changes with the confirmation for "Permanently", and what is in force now.
	 */
	public function render_field(): void {
		$stored  = get_option( self::OPTION_LEVEL, 'off' );
		$stored  = is_string( $stored ) && in_array( $stored, self::LEVELS, true ) ? $stored : 'off';
		$until   = self::changes_until();
		$writes  = 'read_changes' === self::max_level();
		$expired = 'read_changes' === $stored && ( ! self::changes_open() || ! $writes );
		$shown   = $expired ? 'read' : $stored;
		$choices = [
			'off'          => [ __( 'Off', 'xml-feed-for-skroutz-for-woocommerce' ), __( 'No AI assistant can use the plugin.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'read'         => [ __( 'Read only', 'xml-feed-for-skroutz-for-woocommerce' ), __( 'The assistant can read the status, the settings (never secret values), the last errors and the change log.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'read_changes' => [ __( 'Read and change settings', 'xml-feed-for-skroutz-for-woocommerce' ), __( 'It can also change settings. Each change is shown to you first, needs your yes in the chat and is kept in the change log.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
		];
		if ( ! $writes ) {
			unset( $choices['read_changes'] );
		}
		?>
		<fieldset>
			<?php foreach ( $choices as $level => $texts ) : ?>
				<p>
					<label>
						<input type="radio" name="<?php echo esc_attr( self::OPTION_LEVEL ); ?>" value="<?php echo esc_attr( $level ); ?>"<?php checked( $shown, $level ); ?>>
						<strong><?php echo esc_html( $texts[0] ); ?></strong>: <?php echo esc_html( $texts[1] ); ?>
					</label>
				</p>
			<?php endforeach; ?>
			<?php if ( $writes ) : ?>
			<p>
				<label for="<?php echo esc_attr( self::FIELD_DURATION ); ?>"><?php esc_html_e( 'Changes allowed', 'xml-feed-for-skroutz-for-woocommerce' ); ?></label>
				<select id="<?php echo esc_attr( self::FIELD_DURATION ); ?>" name="<?php echo esc_attr( self::FIELD_DURATION ); ?>">
					<option value="temporary"<?php selected( self::PERMANENT !== $until ); ?>><?php esc_html_e( 'For 24 hours', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
					<option value="<?php echo esc_attr( self::PERMANENT ); ?>"<?php selected( self::PERMANENT === $until ); ?>><?php esc_html_e( 'Permanently', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				</select>
			</p>
			<p>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::FIELD_CONFIRM ); ?>" value="1"<?php checked( self::PERMANENT === $until ); ?>>
					<?php esc_html_e( 'For "Permanently": I understand that the assistant can change settings until someone turns this off.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
				</label>
			</p>
			<?php endif; ?>
			<p class="description"><strong><?php echo esc_html( self::state_text( $stored, $until, $expired ) ); ?></strong></p>
			<p class="description">
				<?php
				if ( $writes ) {
					esc_html_e( 'Saving the form again with "For 24 hours" starts the 24 hours again. Credentials, the license key and this setting can never be changed by the assistant.', 'xml-feed-for-skroutz-for-woocommerce' );
				}
				else {
					esc_html_e( 'The assistant can only read in this plugin. Credentials, the license key and this setting can never be changed by it.', 'xml-feed-for-skroutz-for-woocommerce' );
				}
				?>
			</p>
		</fieldset>
		<?php
	}


	/**
	 * What is in force now, in one sentence.
	 *
	 * @param string          $stored  Stored level.
	 * @param int|string|null $until   Stored end of the changes.
	 * @param bool            $expired Whether the 24 hours are over.
	 *
	 * @return string
	 */
	private static function state_text( string $stored, $until, bool $expired ): string {
		if ( 'off' === $stored ) {
			return __( 'Now: off.', 'xml-feed-for-skroutz-for-woocommerce' );
		}
		if ( 'read' === $stored ) {
			return __( 'Now: read only.', 'xml-feed-for-skroutz-for-woocommerce' );
		}
		if ( $expired ) {
			return 'read_changes' === self::max_level() ? __( 'Now: read only. The 24 hours of changes are over.', 'xml-feed-for-skroutz-for-woocommerce' ) : __( 'Now: read only.', 'xml-feed-for-skroutz-for-woocommerce' );
		}
		if ( self::PERMANENT === $until ) {
			return __( 'Now: the assistant can change settings permanently, until someone turns this off.', 'xml-feed-for-skroutz-for-woocommerce' );
		}

		/* translators: %s: date and time the changes end, in the site's time zone. */
		return sprintf( __( 'Now: the assistant can change settings until %s.', 'xml-feed-for-skroutz-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $until ) );
	}
}
