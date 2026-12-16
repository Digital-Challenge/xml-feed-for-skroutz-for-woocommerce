<?php
/**
 * AI abilities of the plugin: the five common ones and the plugin's own (pattern DCP-020).
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the abilities for the WordPress Abilities API (exposed over MCP by the MCP adapter).
 * The five common abilities take their descriptions and schemas from dc-common-abilities.json,
 * the same file in every DC plugin, so a support assistant talks to all of them the same way.
 * Every call checks the access level and a per-user rate limit; every write works in two calls
 * (preview, then apply with the preview_token after the person's yes) and is saved through the
 * change log.
 *
 * Only the abilities that make sense are registered: get-status and get-last-errors always,
 * list-settings and list-setting-changes when the plugin has settings, update-setting when at least
 * one of them may be changed by an assistant (the "requires" of the contract).
 *
 * What the plugin fills in: checks() and details() of get-status, error_sources() of
 * get-last-errors, and custom_definitions() for its own abilities. The rest stays as it is.
 */
class Dicha_Skroutz_Feed_Abilities {

	const CATEGORY     = 'xml-feed-for-skroutz-for-woocommerce';
	const TOKEN_TTL    = 600;
	const TOKEN_PREFIX = 'dicha_skroutz_feed_ab_tok_';
	const RATE_PREFIX  = 'dicha_skroutz_feed_ab_rate_';
	const RATE_READ    = 60;
	const RATE_WRITE   = 20;

	/**
	 * The decoded contract, once per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $contract = null;


	/**
	 * The status builder, created on first use.
	 *
	 * @var Dicha_Skroutz_Feed_Agent_Status|null
	 */
	private $agent_status = null;


	/**
	 ************************
	 ***** REGISTRATION *****
	 ************************
	 */

	/**
	 * Action wp_abilities_api_categories_init: the category of the plugin, unless access is off.
	 */
	public function register_category(): void {
		if ( 'off' === Dicha_Skroutz_Feed_Agent_Access::level() || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			self::CATEGORY,
			[
				'label'       => 'Skroutz/BestPrice XML',
				'description' => 'Abilities of the Skroutz/BestPrice XML plugin by Digital Challenge.',
			]
		);
	}


	/**
	 * Action wp_abilities_api_init: the abilities the access level in force allows; none when off.
	 */
	public function register_abilities(): void {
		if ( 'off' === Dicha_Skroutz_Feed_Agent_Access::level() || ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		foreach ( $this->definitions() as $name => $definition ) {
			if ( Dicha_Skroutz_Feed_Agent_Access::allows( $definition['level'] ) ) {
				wp_register_ability( self::CATEGORY . '/' . $name, $this->args( $name, $definition ) );
			}
		}
	}


	/**
	 * The contract of the five common abilities (includes/ai/dc-common-abilities.json).
	 *
	 * @return array<string, mixed>
	 */
	public static function contract(): array {
		if ( null === self::$contract ) {
			$decoded        = wp_json_file_decode( DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/dc-common-abilities.json', [ 'associative' => true ] );
			self::$contract = is_array( $decoded ) ? $decoded : [];
		}

		return self::$contract;
	}


	/**
	 * All definitions: the five common ones from the contract, then the plugin's own (which can
	 * never replace a common one).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function definitions(): array {
		$contract = self::contract()['abilities'] ?? [];
		$common   = [
			'get-status'           => [
				'label'   => 'Get Skroutz/BestPrice XML status',
				'execute' => [ $this, 'get_status' ],
			],
			'get-last-errors'      => [
				'label'   => 'Get Skroutz/BestPrice XML last errors',
				'execute' => [ $this, 'get_last_errors' ],
			],
			'list-settings'        => [
				'label'   => 'List Skroutz/BestPrice XML settings',
				'execute' => [ $this, 'list_settings' ],
			],
			'update-setting'       => [
				'label'   => 'Change a Skroutz/BestPrice XML setting',
				'execute' => [ $this, 'update_setting' ],
				'state'   => [ $this, 'setting_state' ],
			],
			'list-setting-changes' => [
				'label'   => 'List Skroutz/BestPrice XML setting changes',
				'execute' => [ $this, 'list_setting_changes' ],
			],
		];

		$definitions = [];
		foreach ( $common as $name => $own ) {
			if ( ! isset( $contract[ $name ] ) || ! self::requirement_met( (string) ( $contract[ $name ]['requires'] ?? '' ) ) ) {
				continue;
			}

			$definitions[ $name ] = $own + [
				'level'         => $contract[ $name ]['level'],
				'readonly'      => $contract[ $name ]['readonly'],
				'description'   => $contract[ $name ]['description'],
				'input_schema'  => $contract[ $name ]['input_schema'],
				'output_schema' => $contract[ $name ]['output_schema'],
				'permission'    => [ $this, 'can_manage' ],
				'capabilities'  => [ self::capability() ],
			];
		}

		return $definitions + $this->custom_definitions();
	}


	/**
	 * Whether a common ability makes sense for this plugin (the contract's "requires").
	 *
	 * @param string $requires nothing, settings or changeable_settings.
	 *
	 * @return bool
	 */
	private static function requirement_met( string $requires ): bool {
		if ( 'settings' === $requires ) {
			return self::has_settings();
		}
		if ( 'changeable_settings' === $requires ) {
			return self::has_changeable_settings();
		}

		return 'nothing' === $requires;
	}


	/**
	 * Whether the plugin has settings of its own (the license key and the AI access do not count).
	 *
	 * @return bool
	 */
	public static function has_settings(): bool {
		$own = array_diff_key( self::registry(), array_flip( [ 'license_key', 'agent_access', 'agent_access_until' ] ) );

		return ! empty( $own );
	}


	/**
	 * Whether at least one setting may be changed by an assistant.
	 *
	 * @return bool
	 */
	public static function has_changeable_settings(): bool {
		foreach ( self::registry() as $id => $definition ) {
			if ( self::changeable( $id, $definition ) ) {
				return true;
			}
		}

		return false;
	}


	/**
	 * Whether the plugin has any write ability: update-setting or a custom one. Without one, the
	 * access field offers only off and read.
	 *
	 * @return bool
	 */
	public function has_writes(): bool {
		if ( self::has_changeable_settings() ) {
			return true;
		}

		foreach ( $this->custom_definitions() as $definition ) {
			if ( 'read_changes' === $definition['level'] ) {
				return true;
			}
		}

		return false;
	}


	/**
	 * The settings registry, or none for a plugin without a settings class.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function registry(): array {
		return class_exists( 'Dicha_Skroutz_Feed_Settings' ) ? Dicha_Skroutz_Feed_Settings::registry() : [];
	}


	/**
	 * The plugin's own abilities, in the same shape: name => level (read or read_changes),
	 * readonly, label, description, input_schema, output_schema, execute (callable( array $input ),
	 * or callable( array $input, bool $apply ) for a write, returning [ 'preview' => ... ] or
	 * [ 'result' => ... ]), permission (the capability check of the matching screen), capabilities
	 * (the capabilities every call needs, whatever the input; declared to WordPress 7.2+ as
	 * required_capabilities, while permission keeps checking them on older versions and adds the
	 * checks that depend on the input), and for a write state (callable( array $input ) giving what
	 * the preview token is bound to) and destructive.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function custom_definitions(): array {
		return ( new Dicha_Skroutz_Feed_Product_Abilities() )->definitions() + ( new Dicha_Skroutz_Feed_Rules_Abilities() )->definitions() + ( new Dicha_Skroutz_Feed_Missing_Data_Abilities() )->definitions() + ( new Dicha_Skroutz_Feed_Generation_Stats_Abilities() )->definitions() + ( new Dicha_Skroutz_Feed_Setting_Values_Abilities() )->definitions() + ( new Dicha_Skroutz_Feed_Product_Field_Abilities() )->definitions();
	}


	/**
	 * Arguments of wp_register_ability() for a definition.
	 *
	 * @param string               $name       Ability name without the slug.
	 * @param array<string, mixed> $definition Definition.
	 *
	 * @return array<string, mixed>
	 */
	private function args( string $name, array $definition ): array {
		$args = [
			'label'               => $definition['label'],
			'description'         => $definition['description'],
			'category'            => self::CATEGORY,
			'input_schema'        => $definition['input_schema'],
			'output_schema'       => $definition['output_schema'],
			'execute_callback'    => function ( $input = null ) use ( $name, $definition ) {
				return $this->run( $name, $definition, $input );
			},
			'permission_callback' => $definition['permission'],
			'meta'                => [
				'annotations'  => [
					'readonly'    => (bool) $definition['readonly'],
					'destructive' => ! empty( $definition['destructive'] ),
					'idempotent'  => (bool) $definition['readonly'],
				],
				'show_in_rest' => true,
				'mcp'          => [
					'public' => true,
					'type'   => 'tool',
				],
			],
		];

		// WordPress 7.2+ checks the declared capabilities before permission_callback and lets a
		// client list only the abilities the user may run (has_required_capabilities). Older
		// versions do not know the argument, so it is passed only where it exists; permission_callback
		// stays for them.
		if ( ! empty( $definition['capabilities'] ) && method_exists( 'WP_Ability', 'get_required_capabilities' ) ) {
			$args['required_capabilities'] = array_values( $definition['capabilities'] );
		}

		return $args;
	}


	/**
	 * Permission of the common abilities: the capability of the plugin's settings (its settings
	 * class; manage_options without one).
	 *
	 * @return bool
	 */
	public function can_manage(): bool {
		return current_user_can( self::capability() );
	}


	/**
	 * The capability of the plugin's settings: its settings class, manage_options without one.
	 *
	 * @return string
	 */
	private static function capability(): string {
		return class_exists( 'Dicha_Skroutz_Feed_Settings' ) ? Dicha_Skroutz_Feed_Settings::CAPABILITY : 'manage_options';
	}


	/**
	 ***************
	 ***** RUN *****
	 ***************
	 */

	/**
	 * Runs an ability: access level (again, at call time), rate limit, and for a write the
	 * preview or, with a valid preview_token, the change inside the change log's ability source.
	 *
	 * @param string               $name       Ability name without the slug.
	 * @param array<string, mixed> $definition Definition.
	 * @param mixed                $input      Input of the call.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private function run( string $name, array $definition, $input ) {
		$input = is_array( $input ) ? $input : [];
		$write = 'read_changes' === $definition['level'];

		if ( ! Dicha_Skroutz_Feed_Agent_Access::allows( $definition['level'] ) ) {
			return self::error( 'dc_agent_access_denied', 'The AI assistant access of Skroutz/BestPrice XML does not allow this. A person changes it in wp-admin, Digital Challenge > AI assistant.', 403 );
		}

		$limited = $this->rate_limit( $write ? 'write' : 'read' );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}

		if ( ! $write ) {
			return call_user_func( $definition['execute'], $input );
		}

		// A plugin with settings has the change log (DCP-019): without it, no write at all.
		if ( self::has_settings() && ! class_exists( 'Dicha_Skroutz_Feed_Change_Log' ) ) {
			return self::change_log_missing();
		}

		$token = isset( $input['preview_token'] ) && is_string( $input['preview_token'] ) ? $input['preview_token'] : '';
		unset( $input['preview_token'] );

		$ability = self::CATEGORY . '/' . $name;
		$state   = isset( $definition['state'] ) ? call_user_func( $definition['state'], $input ) : null;
		$apply   = '' !== $token;

		if ( $apply && ! $this->consume_token( $token, $ability, $input, $state ) ) {
			return self::error( 'dc_preview_invalid', 'The preview_token is not valid (used, expired, of another input or user, or the value changed since the preview). Ask for a new preview.', 409 );
		}

		$reason = isset( $input['reason'] ) && is_string( $input['reason'] ) ? $input['reason'] : '';
		$logged = class_exists( 'Dicha_Skroutz_Feed_Change_Log' );

		if ( ! $apply ) {
			$outcome = call_user_func( $definition['execute'], $input, false );
		}
		elseif ( class_exists( 'Dicha_Skroutz_Feed_Change_Log' ) ) {
			$outcome = Dicha_Skroutz_Feed_Change_Log::as_ability( $reason, fn() => call_user_func( $definition['execute'], $input, true ) );
		}
		else {
			// A plugin without settings has no change log (DCP-019 does not apply to it).
			$outcome = call_user_func( $definition['execute'], $input, true );
		}

		if ( is_wp_error( $outcome ) ) {
			return $outcome;
		}

		if ( ! $apply ) {
			return [
				'applied'       => false,
				'preview'       => $outcome['preview'] ?? [],
				'preview_token' => $this->create_token( $ability, $input, $state ),
				'expires_in'    => self::TOKEN_TTL,
				'message'       => 'Nothing changed yet. Show this preview to the person and apply only after an explicit yes.',
			];
		}

		return [
			'applied' => true,
			'result'  => $outcome['result'] ?? [],
			'message' => $definition['applied_message'] ?? ( $logged ? 'Applied and kept in the change log.' : 'Applied.' ),
		];
	}


	/**
	 * Counts a call of the current user in this minute; an error past the limit.
	 *
	 * @param string $kind read or write.
	 *
	 * @return true|WP_Error
	 */
	private function rate_limit( string $kind ) {
		$key   = self::RATE_PREFIX . $kind . '_' . get_current_user_id() . '_' . (int) floor( time() / MINUTE_IN_SECONDS );
		$count = (int) get_transient( $key );
		$max   = 'write' === $kind ? self::RATE_WRITE : self::RATE_READ;

		if ( $count >= $max ) {
			return self::error( 'dc_rate_limited', 'Too many calls this minute. Wait a minute and try again.', 429 );
		}

		set_transient( $key, $count + 1, 2 * MINUTE_IN_SECONDS );

		return true;
	}


	/**
	 * A preview token, bound to the user, the ability, the input and the state it was made for.
	 *
	 * @param string $ability Full ability name.
	 * @param array  $input   Input without the token.
	 * @param mixed  $state   What the change starts from.
	 *
	 * @return string
	 */
	private function create_token( string $ability, array $input, $state ): string {
		$token = wp_generate_password( 32, false );
		set_transient( self::TOKEN_PREFIX . md5( $token ), self::binding( $ability, $input, $state ), self::TOKEN_TTL );

		return $token;
	}


	/**
	 * Uses a preview token once: true when it exists and matches this user, ability, input and state.
	 *
	 * @param string $token   The token sent.
	 * @param string $ability Full ability name.
	 * @param array  $input   Input without the token.
	 * @param mixed  $state   What the change starts from now.
	 *
	 * @return bool
	 */
	private function consume_token( string $token, string $ability, array $input, $state ): bool {
		$key   = self::TOKEN_PREFIX . md5( $token );
		$bound = get_transient( $key );

		if ( ! is_string( $bound ) || ! delete_transient( $key ) ) {
			return false;
		}

		return hash_equals( $bound, self::binding( $ability, $input, $state ) );
	}


	/**
	 * What a token is bound to, as an HMAC.
	 *
	 * @param string $ability Full ability name.
	 * @param array  $input   Input without the token.
	 * @param mixed  $state   What the change starts from.
	 *
	 * @return string
	 */
	private static function binding( string $ability, array $input, $state ): string {
		return hash_hmac( 'sha256', get_current_user_id() . '|' . $ability . '|' . wp_json_encode( self::sorted( $input ) ) . '|' . wp_json_encode( $state ), wp_salt( 'auth' ) );
	}


	/**
	 * The same value with the keys of every object in a fixed order, so that an assistant that
	 * sends the same input with its keys in another order gets the same binding. Lists keep their
	 * order: there it is part of the value.
	 *
	 * @param mixed $value Input or part of it.
	 *
	 * @return mixed
	 */
	private static function sorted( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		$is_list = [] === $value || array_keys( $value ) === range( 0, count( $value ) - 1 );
		foreach ( $value as $key => $item ) {
			$value[ $key ] = self::sorted( $item );
		}
		if ( ! $is_list ) {
			ksort( $value, SORT_STRING );
		}
		return $value;
	}


	/**
	 * An error for the assistant.
	 *
	 * @param string $code    One of the contract's codes (custom abilities: with the plugin prefix).
	 * @param string $message What the assistant can show.
	 * @param int    $status  HTTP status.
	 *
	 * @return WP_Error
	 */
	private static function error( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, [ 'status' => $status ] );
	}


	/**
	 * The refusal of a plugin that has settings but not its change log (DCP-019): an installation
	 * error, so no setting is changed and no change is listed until a developer adds it.
	 *
	 * @return WP_Error
	 */
	private static function change_log_missing(): WP_Error {
		return self::error( 'dc_change_log_missing', 'Skroutz/BestPrice XML has settings but not its change log, so the AI assistant can neither change anything nor list the changes. The plugin\'s developer adds the change log.', 500 );
	}


	/**
	 **********************
	 ***** GET-STATUS *****
	 **********************
	 */

	/**
	 * Ability get-status.
	 *
	 * @return array<string, mixed>
	 */
	public function get_status(): array {
		$this->agent_status = null;
		$checks = array_slice( $this->checks(), 0, 50 );
		$health = 'ok';
		foreach ( $checks as $check ) {
			if ( 'error' === $check['state'] ) {
				$health = 'error';
				break;
			}
			if ( 'attention' === $check['state'] ) {
				$health = 'attention';
			}
		}

		$status = [
			'plugin'       => [
				'slug'    => 'xml-feed-for-skroutz-for-woocommerce',
				'name'    => 'Skroutz/BestPrice XML',
				'version' => DICHA_SKROUTZ_FEED_VERSION,
			],
			'environment'  => [
				'php'         => PHP_VERSION,
				'wordpress'   => get_bloginfo( 'version' ),
				'woocommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : null,
				'hpos'        => self::hpos(),
			],
			'license'      => self::license(),
			'health'       => $health,
			'checks'       => $checks,
			'agent_access' => Dicha_Skroutz_Feed_Agent_Access::status(),
		];

		$details = $this->details();
		if ( ! empty( $details ) ) {
			$status['details'] = $details;
		}

		return $status;
	}


	/**
	 * The checks of get-status, in the order a support person looks at them: id, label, state (ok,
	 * attention, error, off), message and where (wp-admin URL or screen). The plugin adds its own
	 * first: connection, each feature on or off, its log level.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function checks(): array {
		return $this->agent_status()->checks();
	}


	/**
	 * The one status builder of the request, so the queue and the lock are read once.
	 *
	 * @return Dicha_Skroutz_Feed_Agent_Status
	 */
	private function agent_status(): Dicha_Skroutz_Feed_Agent_Status {
		if ( null === $this->agent_status ) {
			$this->agent_status = new Dicha_Skroutz_Feed_Agent_Status();
		}

		return $this->agent_status;
	}


	/**
	 * Plugin-specific numbers and states for get-status (queues, last sync, counts). Never secrets
	 * or customer data. Empty: the key is left out.
	 *
	 * @return array<string, mixed>
	 */
	private function details(): array {
		return $this->agent_status()->details();
	}


	/**
	 * License part of get-status: whether the plugin has a key on the DC Licenses page, and whether
	 * one is saved (its own or the shared dc_ca_api_key). Never the key.
	 *
	 * @return array{required: bool, key_set: bool}
	 */
	private static function license(): array {
		$registry = self::registry();
		if ( ! isset( $registry['license_key'] ) ) {
			return [
				'required' => false,
				'key_set'  => false,
			];
		}

		$own    = get_option( $registry['license_key']['option'], '' );
		$shared = get_option( 'dc_ca_api_key', '' );

		return [
			'required' => true,
			'key_set'  => ( is_string( $own ) && '' !== $own ) || ( is_string( $shared ) && '' !== $shared ),
		];
	}


	/**
	 * Whether WooCommerce stores orders in HPOS; null without WooCommerce.
	 *
	 * @return bool|null
	 */
	private static function hpos(): ?bool {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return null;
		}

		return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}


	/**
	 ***************************
	 ***** GET-LAST-ERRORS *****
	 ***************************
	 */

	/**
	 * Ability get-last-errors.
	 *
	 * @param array<string, mixed> $input area, since, limit.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_last_errors( array $input ) {
		$this->agent_status = null;
		$limit = isset( $input['limit'] ) && is_int( $input['limit'] ) ? max( 1, min( 50, $input['limit'] ) ) : 20;
		$area  = isset( $input['area'] ) && is_string( $input['area'] ) ? $input['area'] : '';
		$since = time() - 30 * DAY_IN_SECONDS;

		// An empty since is the same as none: the WordPress Abilities explorer and some clients send "".
		if ( isset( $input['since'] ) && '' !== $input['since'] ) {
			$since = is_string( $input['since'] ) ? strtotime( $input['since'] ) : false;
			if ( false === $since ) {
				return self::error( 'dc_invalid_input', 'since is not an ISO 8601 time.', 400 );
			}
		}

		$sources = $this->error_sources();
		if ( '' !== $area && ! isset( $sources[ $area ] ) ) {
			return self::error( 'dc_invalid_input', 'area is not one of: ' . implode( ', ', array_keys( $sources ) ) . '.', 400 );
		}

		$errors  = [];
		$checked = [];
		foreach ( $sources as $name => $source ) {
			if ( '' !== $area && $area !== $name ) {
				continue;
			}

			$checked[] = $name;
			foreach ( call_user_func( $source, (int) $since ) as $error ) {
				$error['area']    = $name;
				$error['message'] = self::redact( (string) $error['message'] );
				$errors[]         = $error;
			}
		}

		usort(
			$errors,
			static function ( $a, $b ) {
				return strcmp( (string) ( $b['time'] ?? '' ), (string) ( $a['time'] ?? '' ) );
			}
		);

		return [
			'errors'    => array_slice( $errors, 0, $limit ),
			'checked'   => $checked,
			'total'     => count( $errors ),
			'truncated' => count( $errors ) > $limit,
		];
	}


	/**
	 * The areas get-last-errors reads: area => callable( int $since ) returning errors in the
	 * contract's shape (time ISO 8601 or null, code, message, count, entity, where). The plugin adds
	 * its own records: delivery logs, the last API error, WooCommerce log entries of xml-feed-for-skroutz-for-woocommerce.
	 *
	 * @return array<string, callable>
	 */
	private function error_sources(): array {
		$status  = $this->agent_status();
		$sources = [];

		if ( function_exists( 'as_get_scheduled_actions' ) && class_exists( 'ActionScheduler' ) ) {
			$sources['jobs'] = [ $status, 'failed_jobs' ];
		}

		$sources['feed'] = [ $status, 'feed_errors' ];

		return $sources;
	}


	/**
	 * Removes e-mail addresses and long tokens from a message.
	 *
	 * @param string $message The message.
	 *
	 * @return string
	 */
	private static function redact( string $message ): string {
		$message = (string) preg_replace( '/[^\s@<>"\']+@[^\s@<>"\']+\.[a-z]{2,}/i', '[email]', $message );

		return (string) preg_replace( '/\b[A-Za-z0-9_\-]{32,}\b/', '[token]', $message );
	}


	/**
	 ********************
	 ***** SETTINGS *****
	 ********************
	 */

	/**
	 * Ability list-settings.
	 *
	 * @param array<string, mixed> $input setting.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function list_settings( array $input ) {
		$only     = isset( $input['setting'] ) && is_string( $input['setting'] ) ? $input['setting'] : '';
		$registry = self::registry();
		$changes  = Dicha_Skroutz_Feed_Agent_Access::allows( 'read_changes' );
		$settings = [];

		if ( '' !== $only && ! isset( $registry[ $only ] ) ) {
			return self::error( 'dc_invalid_input', 'Unknown setting id: ' . $only . '. list-settings without input lists them all.', 400 );
		}

		foreach ( $registry as $id => $definition ) {
			if ( '' !== $only && $only !== $id ) {
				continue;
			}

			$secret = ! empty( $definition['secret'] );
			$value  = self::stored( $definition );
			$row    = [
				'id'          => $id,
				'label'       => $definition['label'],
				'description' => $definition['description'] ?? '',
				'type'        => $definition['type'],
				'value'       => $secret ? null : $value,
				'secret'      => $secret,
				'is_set'      => null !== $value && '' !== $value,
				'can_change'  => $changes && self::changeable( $id, $definition ),
			];

			if ( 'enum' === $definition['type'] ) {
				$row['choices'] = [];
				foreach ( $definition['choices'] as $choice => $label ) {
					$row['choices'][] = [
						'value' => $choice,
						'label' => $label,
					];
				}
			}

			$settings[] = $row;
		}

		return [ 'settings' => $settings ];
	}


	/**
	 * Ability update-setting: the preview, or with $apply the change of one setting through the
	 * sanitizer of the settings form.
	 *
	 * @param array<string, mixed> $input setting, value, reason.
	 * @param bool                 $apply Whether to save.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function update_setting( array $input, bool $apply ) {
		$registry = self::registry();
		$id       = isset( $input['setting'] ) && is_string( $input['setting'] ) ? $input['setting'] : '';

		if ( ! isset( $registry[ $id ] ) ) {
			return self::error( 'dc_invalid_input', 'Unknown setting id. See list-settings.', 400 );
		}

		$definition = $registry[ $id ];
		if ( ! self::changeable( $id, $definition ) ) {
			return self::error( 'dc_not_changeable', 'An assistant can not change this setting: a person changes it in wp-admin.', 403 );
		}
		if ( ! array_key_exists( 'value', $input ) || ! self::fits_type( $definition, $input['value'] ) ) {
			return self::error( 'dc_invalid_input', 'value is not a valid ' . $definition['type'] . ' for this setting. See list-settings.', 400 );
		}

		$stored = get_option( $definition['option'], null );
		$new    = null === $definition['key'] ? $input['value'] : array_merge( is_array( $stored ) ? $stored : [], [ $definition['key'] => $input['value'] ] );
		$method = (string) $definition['sanitize'];
		$form   = class_exists( 'Dicha_Skroutz_Feed_Settings' ) ? new Dicha_Skroutz_Feed_Settings() : null;

		if ( null === $form || '' === $method || ! method_exists( $form, $method ) ) {
			return self::error( 'dc_value_rejected', 'The plugin has no sanitizer for this setting.', 422 );
		}

		$clean = $form->{$method}( $new );
		if ( is_wp_error( $clean ) ) {
			return self::error( 'dc_value_rejected', $clean->get_error_message(), 422 );
		}

		$before = self::stored( $definition );
		$after  = null === $definition['key'] ? $clean : ( is_array( $clean ) && array_key_exists( $definition['key'], $clean ) ? $clean[ $definition['key'] ] : null );

		if ( wp_json_encode( $before ) === wp_json_encode( $after ) ) {
			return self::error( 'dc_value_rejected', 'Nothing would change: it is the current value, or the plugin\'s checks did not accept it.', 422 );
		}

		if ( ! $apply ) {
			return [
				'preview' => [
					'setting' => $id,
					'label'   => $definition['label'],
					'before'  => $before,
					'after'   => $after,
					'effect'  => $definition['description'] ?? '',
				],
			];
		}

		update_option( $definition['option'], $clean );
		$latest = class_exists( 'Dicha_Skroutz_Feed_Change_Log' ) ? Dicha_Skroutz_Feed_Change_Log::entries( $id, 'ability', 1 ) : [];

		return [ 'result' => [ 'change_id' => (string) ( $latest['changes'][0]['id'] ?? '' ) ] ];
	}


	/**
	 * What a preview of update-setting is bound to: the stored value of the option.
	 *
	 * @param array<string, mixed> $input setting.
	 *
	 * @return mixed
	 */
	public function setting_state( array $input ) {
		$registry = self::registry();
		$id       = isset( $input['setting'] ) && is_string( $input['setting'] ) ? $input['setting'] : '';

		return isset( $registry[ $id ] ) ? get_option( $registry[ $id ]['option'], null ) : null;
	}


	/**
	 * Ability list-setting-changes.
	 *
	 * @param array<string, mixed> $input setting, via, limit.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function list_setting_changes( array $input ) {
		if ( ! class_exists( 'Dicha_Skroutz_Feed_Change_Log' ) ) {
			return self::change_log_missing();
		}

		return Dicha_Skroutz_Feed_Change_Log::entries(
			isset( $input['setting'] ) && is_string( $input['setting'] ) ? $input['setting'] : '',
			isset( $input['via'] ) && is_string( $input['via'] ) ? $input['via'] : '',
			isset( $input['limit'] ) && is_int( $input['limit'] ) ? $input['limit'] : 20
		);
	}


	/**
	 * Whether update-setting may change a setting: agent in the registry, not a secret, never the
	 * license key or the access level.
	 *
	 * @param string               $id         Setting id.
	 * @param array<string, mixed> $definition Registry definition.
	 *
	 * @return bool
	 */
	private static function changeable( string $id, array $definition ): bool {
		$never = [ Dicha_Skroutz_Feed_Agent_Access::OPTION_LEVEL, Dicha_Skroutz_Feed_Agent_Access::OPTION_UNTIL, 'dc_ca_api_key' ];

		return ! empty( $definition['agent'] ) && empty( $definition['secret'] ) && 'license_key' !== $id && ! in_array( $definition['option'], $never, true );
	}


	/**
	 * The stored value of a setting (the key inside its option when it has one).
	 *
	 * @param array<string, mixed> $definition Registry definition.
	 *
	 * @return mixed
	 */
	private static function stored( array $definition ) {
		$stored = get_option( $definition['option'], null );

		if ( null === $definition['key'] ) {
			return $stored;
		}

		return is_array( $stored ) && array_key_exists( $definition['key'], $stored ) ? $stored[ $definition['key'] ] : null;
	}


	/**
	 * Whether a value has the type of the setting (and is one of its choices for an enum).
	 *
	 * @param array<string, mixed> $definition Registry definition.
	 * @param mixed                $value      The value.
	 *
	 * @return bool
	 */
	private static function fits_type( array $definition, $value ): bool {
		switch ( $definition['type'] ) {
			case 'boolean':
				return is_bool( $value );
			case 'integer':
				return is_int( $value );
			case 'number':
				return is_int( $value ) || is_float( $value );
			case 'string':
				return is_string( $value );
			case 'enum':
				return is_scalar( $value ) && in_array( (string) $value, array_map( 'strval', array_keys( $definition['choices'] ) ), true );
			case 'list':
				return is_array( $value ) && array_values( $value ) === $value;
			case 'object':
				return is_array( $value );
		}

		return false;
	}
}
