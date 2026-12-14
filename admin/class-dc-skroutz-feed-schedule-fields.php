<?php

/**
 * Renders the schedule, log and monitor fields of the settings page.
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Schedule_Fields {

	/**
	 * Prints the Feed generation schedule section description.
	 */
	public function print_cron_settings_info(): void {
		esc_html_e( 'How often the feed is updated automatically.', 'xml-feed-for-skroutz-for-woocommerce' );
	}


	/**
	 * Prints the logs settings section description.
	 */
	public function print_logs_settings_info(): void {
		esc_html_e( 'Logs help you find out why a product is missing from the feed or why an update failed.', 'xml-feed-for-skroutz-for-woocommerce' );
	}


	/**
	 * Prints the feed monitor section description.
	 */
	public function print_monitor_settings_info(): void {
		esc_html_e( 'Send an email if the feed stops updating.', 'xml-feed-for-skroutz-for-woocommerce' );
	}


	/**
	 * Prints the HTML for the cron schedule field in the settings.
	 */
	public function dicha_skroutz_feed_cron_callback(): void {

		$current_cron_options = get_option( 'dicha_skroutz_feed_cron', [
			'h' => '',
			'm' => '50'
		] );

		// compatibility with old option
		if ( is_string( $current_cron_options ) ) {

			if ( 'hourly' === $current_cron_options ) {
				$current_cron_options = [
					'h' => 1,
					'm' => 50
				];
			}
			elseif ( 'twicedaily' === $current_cron_options ) {
				$current_cron_options = [
					'h' => 12,
					'm' => 50
				];
			}
			elseif ( 'daily' === $current_cron_options ) {
				$current_cron_options = [
					'h' => 24,
					'm' => 50
				];
			}
		}

		$allowed_html_for_inputs = $this->get_allowed_html_tags_for_inputs();

		printf(
			/* translators: 1: A select input for cron schedule. 2: the CSS class for schedule description. 3: CSS styles. 4: Number representing the minute */
			wp_kses_post( __( '%1$s<span class="%2$s" style="%3$s">, starting at 00:XX, where XX is the %4$s minute.</span>', 'xml-feed-for-skroutz-for-woocommerce' ) ),
			wp_kses( $this->get_html_for_cron_hour_field( $current_cron_options ), $allowed_html_for_inputs ),
			'dicha-skroutz-cron-minute-input-wrapper',
			empty( $current_cron_options['h'] ) ? 'display:none' : 'display:inline',
			wp_kses( $this->get_html_for_cron_minute_field( $current_cron_options ), $allowed_html_for_inputs ),
		);

		?>
		<p class="desc">
			<?php esc_html_e( 'Select if the XML feed will be updated via WP Cron and how frequently.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<br>
			<strong><?php esc_html_e( 'Eshops with large catalogs should select "No WP Cron" and set up server cron jobs instead.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></strong>
		</p>
		<ol>
			<li><?php echo wp_kses_post( __( 'Select the frequency of the XML feed generation, or disable automatic generation using WP Cron scheduling.', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>Fill the "minute" field with a number between 0-59.</strong> If you insert the value "45", then the import will start running at 00:45 at night (UTC time), and then every X hours, depending on the "hour" field. Suggested values: 45-55 so that the feed is ready when Skroutz fetches your XML.', 'xml-feed-for-skroutz-for-woocommerce' ) ); ?></li>
			<li><?php esc_html_e( 'If "No WP Cron" is selected, then the XML generation will not run using WP Cron, and you need to set up your own server cron job manually. This option is best for eshops with large product catalogs that need a reliable feed generation process, as WP Cron can\'t be trusted.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></li>
		</ol>
		<?php
	}


	/**
	 * Retrieves a list of allowed HTML tags and their permitted attributes for form inputs.
	 *
	 * @return array The allowed HTML tags and their attributes.
	 */
	private function get_allowed_html_tags_for_inputs(): array {
		return [
			'select' => [
				'id'         => [],
				'name'       => [],
				'value'      => [],
				'aria-label' => []
			],
			'option' => [
				'value'    => [],
				'selected' => []
			],
			'input'  => [
				'id'         => [],
				'type'       => [],
				'min'        => [],
				'max'        => [],
				'step'       => [],
				'name'       => [],
				'value'      => [],
				'selected'   => [],
				'aria-label' => []
			],
		];
	}


	/**
	 * Prints the HTML for the cron schedule hour field in the settings.
	 *
	 * @param array $current_cron_options The saved cron schedule options (hour 'h' and minute 'm').
	 *
	 * @return string
	 */
	private function get_html_for_cron_hour_field( array $current_cron_options ): string {

		$current_cron_hour = ! empty( $current_cron_options['h'] ) ? (int) $current_cron_options['h'] : '';
		$cron_hour_options = [ 1, 2, 3, 4, 6, 8, 12, 24 ];

		ob_start();
		?>
		<select id="dicha_skroutz_feed_cron_hour" name="dicha_skroutz_feed_cron[h]" aria-label="<?php esc_html_e( 'Frequency of feed generation in hours.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
			<option value=""><?php esc_html_e( 'No WP Cron', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
			<?php foreach ( $cron_hour_options as $cron_hour_option ) : ?>
				<option value="<?php echo esc_attr( (string) $cron_hour_option ); ?>"<?php selected( $current_cron_hour === $cron_hour_option ); ?>>
					<?php
					/* translators: %d: A number representing the hour interval. */
					printf( esc_html( _n( 'Every %d hour', 'Every %d hours', $cron_hour_option, 'xml-feed-for-skroutz-for-woocommerce' ) ), esc_attr( (string) $cron_hour_option ) );
					?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php

		return ob_get_clean();
	}


	/**
	 * Prints the HTML for the cron schedule minute field in the settings.
	 *
	 * @param array $current_cron_options The saved cron schedule options (hour 'h' and minute 'm').
	 *
	 * @return string
	 */
	private function get_html_for_cron_minute_field( array $current_cron_options ): string {

		$current_cron_minute = ! empty( $current_cron_options['m'] ) ? (int) $current_cron_options['m'] : 0;

		ob_start();
		?>
		<input id="dicha_skroutz_feed_cron_minute" name="dicha_skroutz_feed_cron[m]" type="number"
		       min="0" max="59" step="1" value="<?php echo esc_attr( (string) $current_cron_minute ); ?>"
		       aria-label="<?php esc_html_e( 'Exact minute (0-59) of the hour to start the feed generation.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>" />
		<?php

		return ob_get_clean();
	}


	/**
	 * Prints the HTML for the logs level field in the settings.
	 *
	 * @noinspection HtmlUnknownTarget
	 */
	public function dicha_skroutz_feed_log_level_callback(): void {

		$current_val = get_option( 'dicha_skroutz_feed_log_level', 'minimal' );
		$options     = [
			'disabled' => __( 'No logging', 'xml-feed-for-skroutz-for-woocommerce' ),
			'minimal'  => __( 'Basic logging', 'xml-feed-for-skroutz-for-woocommerce' ),
			'full'     => __( 'Full logging', 'xml-feed-for-skroutz-for-woocommerce' ),
		];

		?>
		<!--suppress HtmlFormInputWithoutLabel -->
		<select id="dicha_skroutz_feed_log_level" name="dicha_skroutz_feed_log_level">
			<?php foreach ( $options as $key => $option ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $current_val === $key ); ?>>
					<?php echo esc_html( $option ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="desc">
			<?php /* translators: %s: Link to WooCommerce Logs page */ ?>
			<?php echo wp_kses_post( sprintf( __( 'You can find the logs in the <a href="%s" target="_blank">WooCommerce Logs</a> page.', 'xml-feed-for-skroutz-for-woocommerce' ), admin_url( 'admin.php?page=wc-status&tab=logs' ) ) ); ?>
			<br>
			<?php esc_html_e( 'Basic: a short record of each feed generation, in one log file per day.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<br>
			<?php esc_html_e( 'Full: also lists the products left out and why, in one log file per run. Use it only when looking for a problem.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the monitor enable field in the settings.
	 */
	public function dicha_skroutz_feed_monitor_enabled_callback(): void {

		$current_val       = wc_string_to_bool( get_option( 'dicha_skroutz_feed_monitor_enabled', false ) );
		$max_hours_allowed = (float) apply_filters( 'dicha_skroutz_feed_max_hours_before_alert', 4 );
		?>
		<label for="dicha_skroutz_feed_monitor_enabled">
			<input type="checkbox" id="dicha_skroutz_feed_monitor_enabled" name="dicha_skroutz_feed_monitor_enabled" value="yes"<?php checked( $current_val ); ?>>
			<?php esc_html_e( 'Enable a monitor to alert you if the XML generation fails. An email will be sent to the email address below.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<p class="desc">
			<?php /* translators: %s: Number of hours */ ?>
			<?php printf( esc_html__( 'You get an email if the feed has not been updated for more than %s hours.', 'xml-feed-for-skroutz-for-woocommerce' ), esc_html( (string) $max_hours_allowed ) ); ?>
			<?php esc_html_e( 'To change this limit, check out the documentation for developers.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the HTML for the monitor email field in the settings.
	 */
	public function dicha_skroutz_feed_monitor_email_callback(): void {
		printf(
			'<input type="email" id="dicha_skroutz_feed_monitor_email" name="dicha_skroutz_feed_monitor_email" value="%s" class="regular-text" />',
			esc_attr( get_option( 'dicha_skroutz_feed_monitor_email' ) )
		);
		?>
		<p class="desc">
			<?php esc_html_e( 'The email address that the alert will be sent to. Enter only one email address.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}
}
