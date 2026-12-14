<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The feed generation monitor: schedules the generation and the monitor actions, checks that the feed
 * was generated in time and sends the email alert.
 */
class Dicha_Skroutz_Feed_Monitor {

	const GROUP           = 'dicha_feeds_generation';
	const GENERATION_HOOK = 'dicha_skroutz_feed_generation';
	const MONITOR_HOOK    = 'dicha_skroutz_feed_monitor';


	/**
	 * Updates the scheduled cron actions for XML feed generation.
	 *
	 * @param array $new_cron_options The new cron schedule options (hour and minute).
	 *
	 * @return void
	 */
	public static function maybe_set_generation_cron( array $new_cron_options ): void {

		$hook  = self::GENERATION_HOOK;
		$args  = [];
		$group = self::GROUP;

		as_unschedule_all_actions( $hook, $args, $group );

		if ( $new_cron_options['h'] !== '' && $new_cron_options['m'] !== '' ) {

			$cron_schedule = sprintf( '%1$d %2$s * * *', $new_cron_options['m'], $new_cron_options['h'] > 1 ? "*/{$new_cron_options['h']}" : '*' );

			as_schedule_cron_action( time(), $cron_schedule, $hook, $args, $group, true, 9 );
		}
	}


	/**
	 * Manages the scheduling or unscheduling of the feed monitor cron job.
	 *
	 * @param bool $enable_cron Indicates whether the cron job should be enabled (true) or disabled (false).
	 *
	 * @return void
	 */
	public static function maybe_set_monitor_cron( bool $enable_cron ): void {

		$hook              = self::MONITOR_HOOK;
		$args              = [];
		$group             = self::GROUP;
		$already_scheduled = function_exists( 'as_has_scheduled_action' ) ? as_has_scheduled_action( $hook, $args, $group ) : as_next_scheduled_action( $hook, $args, $group );

		if ( $enable_cron ) {
			if ( ! $already_scheduled ) {
				as_schedule_recurring_action( time(), HOUR_IN_SECONDS, $hook, $args, $group );
			}
		}
		else {
			if ( $already_scheduled ) {
				as_unschedule_all_actions( $hook, $args, $group );
			}
		}
	}


	/**
	 * Filter on `pre_update_option_dicha_skroutz_feed_cron`: sets the generation schedule from the value about to be saved.
	 * Runs on every save, also when nothing changed. A value that is not an array with the key `h` leaves the schedule as it is.
	 *
	 * @param mixed $value The new option value.
	 *
	 * @return mixed The value, unchanged.
	 */
	public static function on_cron_option_update( $value ) {

		// Writes by WP-CLI or code are not sanitized: an invalid hour or minute leaves the schedule as it is.
		if ( is_array( $value ) && array_key_exists( 'h', $value ) && self::is_valid_cron_value( $value ) ) {
			self::maybe_set_generation_cron( $value + [ 'm' => 0 ] );
		}

		return $value;
	}


	/**
	 * Whether the cron option has an hour that is empty or 1 to 24 and a minute (when present) of 0 to 59.
	 *
	 * @param array $value The cron option value, with the key h.
	 *
	 * @return bool
	 */
	private static function is_valid_cron_value( array $value ): bool {

		$h = $value['h'];

		if ( $h === '' ) return true;

		if ( false === filter_var( $h, FILTER_VALIDATE_INT, [
			'options' => [
				'min_range' => 1,
				'max_range' => 24,
			],
		] ) ) return false;

		return ! array_key_exists( 'm', $value ) || false !== filter_var( $value['m'], FILTER_VALIDATE_INT, [
			'options' => [
				'min_range' => 0,
				'max_range' => 59,
			],
		] );
	}


	/**
	 * Filter on `pre_update_option_dicha_skroutz_feed_monitor_enabled`: schedules or unschedules the monitor.
	 *
	 * @param mixed $value The new option value.
	 *
	 * @return mixed The value, unchanged.
	 */
	public static function on_monitor_option_update( $value ) {

		self::maybe_set_monitor_cron( wc_string_to_bool( (string) $value ) );

		return $value;
	}


	/**
	 * Action on `add_option_dicha_skroutz_feed_cron`: same as the update filter, for an option created by add_option().
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The option value.
	 *
	 * @return void
	 */
	public static function on_cron_option_add( string $option, $value ): void {

		self::on_cron_option_update( $value );
	}


	/**
	 * Action on `add_option_dicha_skroutz_feed_monitor_enabled`: same as the update filter, for an option created by add_option().
	 *
	 * @param string $option The option name.
	 * @param mixed  $value  The option value.
	 *
	 * @return void
	 */
	public static function on_monitor_option_add( string $option, $value ): void {

		self::on_monitor_option_update( $value );
	}


	/**
	 * Retrieve the display time of the last XML generation in a formatted string.
	 * This method formats display time to a human-readable date/time format
	 * in the current site's timezone, and appends the UTC offset.
	 *
	 * @return string The formatted last run display time or an empty string if not available.
	 */
	public static function get_last_run_display_time(): string {

		$last_run = get_option( 'dicha_skroutz_feed_last_run' );

		if ( ! $last_run ) return '';

		if ( is_numeric( $last_run ) ) {

			$last_run   = get_date_from_gmt( date( 'Y-m-d H:i:s', $last_run ), 'd/m/Y H:i:s' );
			$gmt_offset = get_option( 'gmt_offset', 0 );
			$last_run   .= " UTC+$gmt_offset";
		}

		return $last_run;
	}


	/**
	 * Checks the feed generation status and determines if an alert should be sent based on the elapsed time since the last generation.
	 *
	 * @return void
	 */
	public function check_feed_generation_status(): void {

		$last_run_utc_timestamp = get_option( 'dicha_skroutz_feed_last_run' );

		if ( ! is_numeric( $last_run_utc_timestamp ) ) return;

		$current_time_utc       = current_time( 'timestamp', true );
		$seconds_since_last_run = $current_time_utc - $last_run_utc_timestamp;
		$generation_error       = $seconds_since_last_run > $this->get_max_seconds_allowed_not_generated();

		$this->maybe_send_alert_about_xml_generation( $generation_error );
	}


	/**
	 * Retrieves the maximum seconds allowed before a specific alert is generated.
	 *
	 * @return float The maximum number of seconds allowed.
	 */
	private function get_max_seconds_allowed_not_generated(): float {

		$max_hours_allowed = (float) apply_filters( 'dicha_skroutz_feed_max_hours_before_alert', 4 );

		return floor( $max_hours_allowed * HOUR_IN_SECONDS );
	}


	/**
	 * Decides if an alert about XML generation status should be sent, depending on certain conditions.
	 * Only one error alert is sent every 24h, to avoid spamming.
	 * Also, a "success" alert is sent if generation succeeds after a failure.
	 *
	 * @param bool $generation_error Indicates if there was an error in the XML generation process.
	 *
	 * @return void
	 */
	private function maybe_send_alert_about_xml_generation( bool $generation_error ): void {

		$should_alert          = false;
		$current_alert_time    = current_time( 'timestamp', true );
		$last_alert_time       = get_option( 'dicha_skroutz_feed_last_alert_time' );
		$last_run_display_time = self::get_last_run_display_time();

		if ( $generation_error ) {
			if ( ! $last_alert_time ) {
				$should_alert = true;
				update_option( 'dicha_skroutz_feed_last_alert_time', $current_alert_time, false );
			}
			else {
				if ( $current_alert_time - $last_alert_time >= HOUR_IN_SECONDS * 24 ) {
					$should_alert = true;
					update_option( 'dicha_skroutz_feed_last_alert_time', $current_alert_time, false );
				}
			}

			$cron_options = get_option( 'dicha_skroutz_feed_cron', [] );

			// if generation error, check if cron should be and is scheduled - if not, try to reschedule
			if ( isset( $cron_options['h'] ) && $cron_options['h'] !== '' ) {
				self::maybe_set_generation_cron( $cron_options );
			}
		}
		else {
			if ( $last_alert_time ) {
				$should_alert = true;
				delete_option( 'dicha_skroutz_feed_last_alert_time' );
			}
		}

		if ( $should_alert ) {
			$this->send_email_alert_about_xml_generation( $generation_error, $last_run_display_time );
			do_action( 'dicha_skroutz_feed_alert_triggered', $generation_error, $last_run_display_time );
		}

		if ( 'disabled' !== get_option( 'dicha_skroutz_feed_log_level' ) ) {
			$logger  = wc_get_logger();
			$context = [ 'source' => DICHA_SKROUTZ_FEED_SLUG . '-generation-alert' ];

			if ( $generation_error ) {
				$logger->alert( "Possible error in Skroutz XML generation process. Last time generated: $last_run_display_time", $context );
			}
			elseif ( $should_alert ) { // first success after failure
				$logger->info( "The Skroutz XML file generation was successful and is back on schedule. Last time generated: $last_run_display_time", $context );
			}
		}
	}


	/**
	 * Sends an email alert about the status of the XML generation.
	 *
	 * @param bool   $generation_error      Indicates if there was an error during XML generation. True if error occurred.
	 * @param string $last_run_display_time The formatted time of the last XML successful generation.
	 *
	 * @return void
	 */
	private function send_email_alert_about_xml_generation( bool $generation_error, string $last_run_display_time ): void {

		$recipient = is_email( get_option( 'dicha_skroutz_feed_monitor_email' ) );

		if ( ! $recipient ) return;

		// sent email to the user's language (if a user with this email exists in WP)
		if ( function_exists( 'switch_to_user_locale' ) ) {
			$wp_user = get_user_by( 'email', $recipient );

			if ( $wp_user ) {
				$switched_locale = switch_to_user_locale( $wp_user->ID );
			}
			else {
				$switched_locale = switch_to_locale( get_locale() );
			}
		}

		// send the email
		$subject = $this->get_email_alert_subject();
		$message = $this->get_email_alert_message( $generation_error, $last_run_display_time );
		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];

		wp_mail( $recipient, $subject, $message, $headers );

		// reset language
		if ( isset( $switched_locale ) && $switched_locale ) {
			restore_previous_locale();
		}
	}


	/**
	 * Generates the subject line for an email alert regarding Skroutz XML generation.
	 *
	 * @return string The formatted email subject line including the site name and current date.
	 */
	private function get_email_alert_subject(): string {
		/* translators: 1: site name, 2: date. */
		return sprintf( esc_html__( 'Alert about Skroutz XML generation at %1$s (%2$s)', 'xml-feed-for-skroutz-for-woocommerce' ), get_bloginfo(), current_time( 'D d-m-Y' ) );
	}


	/**
	 * Generate an email alert message based on the XML generation status.
	 *
	 * @param bool   $generation_error      Indicates if there was an error during XML generation. True if error occurred.
	 * @param string $last_run_display_time The formatted time of the last XML successful generation.
	 *
	 * @return string The formatted email alert message.
	 */
	private function get_email_alert_message( bool $generation_error, string $last_run_display_time ): string {

		if ( $generation_error ) {
			/* translators: %s: last generation time. */
			$message = sprintf( __( 'Possible error in Skroutz XML generation process. Last time generated: %s', 'xml-feed-for-skroutz-for-woocommerce' ), $last_run_display_time );
		}
		else {
			/* translators: %s: last generation time. */
			$message = sprintf( __( 'The Skroutz XML file generation was successful and is back on schedule. Last time generated: %s', 'xml-feed-for-skroutz-for-woocommerce' ), $last_run_display_time );
		}

		return esc_html( $message );
	}
}
