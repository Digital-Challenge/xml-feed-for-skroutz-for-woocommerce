<?php
/**
 * The feed URL on the settings page: the private URL checkbox, the URL box and its two buttons.
 *
 * @package xml-feed-for-skroutz-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The private feed URL of the settings page (spec 017, requirements 16, 18 and 19).
 */
class Dicha_Skroutz_Feed_Url_Settings {

	/**
	 * Action (admin-post and nonce) of the button "Remove the old URL".
	 */
	public const ACTION_REMOVE = 'dicha_skroutz_feed_remove_old_file';

	/**
	 * Action (admin-post and nonce) of the button "Change the private URL".
	 */
	public const ACTION_NEW_KEY = 'dicha_skroutz_feed_new_file_key';

	/**
	 * Query argument that carries the result code back to the page.
	 */
	public const RESULT_ARG = 'dicha_skroutz_feed_file_result';

	/**
	 * Query argument with the nonce that lets the page show the result.
	 */
	public const NOTICE_ARG = 'dicha_skroutz_feed_file_notice';

	/**
	 * Nonce action of the result flag.
	 */
	private const NOTICE_ACTION = 'dicha_skroutz_feed_file_result';

	/**
	 * Prints the description of the "Feed URL" section.
	 */
	public function print_section_info(): void {
		esc_html_e( 'The address Skroutz, BestPrice and other marketplaces read the feed from.', 'xml-feed-for-skroutz-for-woocommerce' );
	}


	/**
	 * Prints the checkbox "Use a private feed URL" (the section exists only while it is off).
	 *
	 * @param array<string, mixed> $args The arguments of the field.
	 */
	public function render_private_field( array $args = [] ): void {

		unset( $args );

		if ( Dicha_Skroutz_Feed_File_Name::set_by_filter() ) {
			?>
			<p class="desc">
				<?php esc_html_e( 'A developer filter (dicha_skroutz_feed_custom_xml_filename) sets the file name: no random part is added.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			</p>
			<?php
			return;
		}

		$option = Dicha_Skroutz_Feed_File_Name::OPTION_PRIVATE;
		?>
		<label for="<?php echo esc_attr( $option ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>" value="yes">
			<?php esc_html_e( 'Use a private feed URL', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</label>
		<p class="desc">
			<?php esc_html_e( 'A random part in the file name (for example skroutz-<random>.xml) lets only Skroutz, BestPrice and whoever gets the URL read the feed.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
			<strong><?php esc_html_e( 'After saving you must change the feed URL at Skroutz, at BestPrice and at every other marketplace or service that reads this feed, to the new URL shown above.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></strong>
			<?php esc_html_e( 'The old URL keeps working and is updated until you remove it above. This can not be turned off.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
		</p>
		<?php
	}


	/**
	 * Prints the result notice and the box under the URL: what the URL is and which button fits.
	 */
	public function render_url_box(): void {

		$this->print_result_notice();

		$is_on     = Dicha_Skroutz_Feed_File_Name::is_on();
		$by_filter = Dicha_Skroutz_Feed_File_Name::set_by_filter();
		$kept      = Dicha_Skroutz_Feed_Folder::kept_old_files();

		if ( $is_on && ! $by_filter && [] === $kept && '' === Dicha_Skroutz_Feed_File_Name::key() ) {
			$this->print_text( __( 'The private URL has no random part yet, so the feed is written to the guessable name. Create a new private URL.', 'xml-feed-for-skroutz-for-woocommerce' ) );
			$this->print_button_form(
				self::ACTION_NEW_KEY,
				__( 'Change the private URL', 'xml-feed-for-skroutz-for-woocommerce' ),
				__( 'Skroutz, BestPrice and every other marketplace that reads this feed need the new URL once it is created. Create it now?', 'xml-feed-for-skroutz-for-woocommerce' ),
				'button'
			);
		} elseif ( $is_on && ! $by_filter && ! Dicha_Skroutz_Feed_Folder::private_file_exists() ) {
			$this->print_text( __( 'The file at this URL is created at the next generation (Update XML feed above).', 'xml-feed-for-skroutz-for-woocommerce' ) );
		} elseif ( [] !== $kept ) {
			$this->print_old_files_warning( $kept );
		} elseif ( $is_on && ! $by_filter ) {
			$this->print_text( __( 'Only those you give this URL to can read the feed.', 'xml-feed-for-skroutz-for-woocommerce' ) );
			$this->print_button_form(
				self::ACTION_NEW_KEY,
				__( 'Change the private URL', 'xml-feed-for-skroutz-for-woocommerce' ),
				__( 'The current URL stops working at once, and Skroutz, BestPrice and every other marketplace that reads this feed get an error until you give them the new one. Change it now?', 'xml-feed-for-skroutz-for-woocommerce' ),
				'button'
			);
		} elseif ( $by_filter ) {
			$this->print_text( __( 'A developer filter (dicha_skroutz_feed_custom_xml_filename) sets the file name: no random part is added.', 'xml-feed-for-skroutz-for-woocommerce' ) );
		} else {
			$this->print_text( __( 'Anyone who guesses this URL can read the feed. You can turn on a private URL below.', 'xml-feed-for-skroutz-for-woocommerce' ) );
		}
	}


	/**
	 * Removes the guessable files that are still written, after the capability and the nonce.
	 */
	public function handle_remove_old_file(): void {

		$this->check_request( self::ACTION_REMOVE );

		if ( Dicha_Skroutz_Feed_Folder::generation_running() ) {
			$this->redirect( 'busy' );
		}

		if ( [] === Dicha_Skroutz_Feed_Folder::kept_old_files() || ! Dicha_Skroutz_Feed_Folder::private_file_exists() ) {
			$this->redirect( 'not_allowed' );
		}

		$result = Dicha_Skroutz_Feed_Folder::remove_old_files();

		$this->redirect( [] === $result['failed'] ? 'removed' : 'remove_failed' );
	}


	/**
	 * Changes the random part of the file name, after the capability and the nonce.
	 */
	public function handle_new_key(): void {

		$this->check_request( self::ACTION_NEW_KEY );

		if ( Dicha_Skroutz_Feed_Folder::generation_running() ) {
			$this->redirect( 'busy' );
		}

		if ( ! Dicha_Skroutz_Feed_File_Name::is_on() || Dicha_Skroutz_Feed_File_Name::set_by_filter() || [] !== Dicha_Skroutz_Feed_Folder::kept_old_files() ) {
			$this->redirect( 'not_allowed' );
		}

		$previous = Dicha_Skroutz_Feed_File_Name::replace_key();

		if ( null === $previous ) {
			$this->redirect( 'change_failed' );
		}

		$this->redirect( Dicha_Skroutz_Feed_Folder::rename_to_key( (string) $previous ) ? 'changed' : 'changed_partly' );
	}


	/**
	 * Lets WordPress remove the result flag from the address after the page loads.
	 *
	 * @param array<int, string> $args The query args WordPress removes.
	 *
	 * @return array<int, string> The query args with the two flags of the URL result.
	 */
	public function add_removable_query_args( array $args ): array {

		$args[] = self::RESULT_ARG;
		$args[] = self::NOTICE_ARG;

		return $args;
	}


	/**
	 * Refuses a user without the capability (403), then a request without the nonce of the action.
	 *
	 * @param string $action The admin-post action, also the nonce action.
	 */
	private function check_request( string $action ): void {

		if ( ! current_user_can( Dicha_Skroutz_Feed_Settings::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change the feed URL.', 'xml-feed-for-skroutz-for-woocommerce' ), '', [ 'response' => 403 ] );
		}

		check_admin_referer( $action );
	}


	/**
	 * Goes back to the settings page with the result code and the nonce that lets the page show it.
	 *
	 * @param string $code One of removed, remove_failed, changed, changed_partly, change_failed, busy, not_allowed.
	 */
	private function redirect( string $code ): void {

		wp_safe_redirect(
			admin_url(
				'admin.php?page=' . Dicha_Skroutz_Feed_Settings::PAGE_SLUG
				. '&' . self::RESULT_ARG . '=' . rawurlencode( $code )
				. '&' . self::NOTICE_ARG . '=' . wp_create_nonce( self::NOTICE_ACTION )
			)
		);
		exit;
	}


	/**
	 * Prints the notice of the last button, when the address carries a valid nonce.
	 */
	private function print_result_notice(): void {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce of the flag is verified below.
		$nonce = isset( $_GET[ self::NOTICE_ARG ] ) && is_scalar( $_GET[ self::NOTICE_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) ) : '';
		$code  = isset( $_GET[ self::RESULT_ARG ] ) && is_scalar( $_GET[ self::RESULT_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::RESULT_ARG ] ) ) : '';
		// phpcs:enable

		if ( '' === $code || '' === $nonce || ! wp_verify_nonce( $nonce, self::NOTICE_ACTION ) ) {
			return;
		}

		$notices = [
			'removed'        => [ 'success', __( 'The old URL is removed.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'remove_failed'  => [ 'error', __( 'The old URL could not be removed completely. Check the permissions of the feed folder and try again.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'changed'        => [ 'success', __( 'The private URL is changed. Give the new URL to Skroutz, BestPrice and every other marketplace that reads this feed.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'changed_partly' => [ 'warning', __( 'The private URL is changed, but some feed files could not be renamed. They work after the next generation (Update XML feed above).', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'change_failed'  => [ 'error', __( 'The private URL could not be changed: no random part could be made. Try again.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'busy'           => [ 'warning', __( 'A feed generation is running. Try again in a few minutes.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
			'not_allowed'    => [ 'error', __( 'This is not possible now. Reload the page to see what it offers.', 'xml-feed-for-skroutz-for-woocommerce' ) ],
		];

		if ( ! isset( $notices[ $code ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s"><p>%2$s</p></div>',
			esc_attr( $notices[ $code ][0] ),
			esc_html( $notices[ $code ][1] )
		);
	}


	/**
	 * Prints a line of the box.
	 *
	 * @param string $text The translated text.
	 */
	private function print_text( string $text ): void {
		echo '<p class="desc">' . esc_html( $text ) . '</p>';
	}


	/**
	 * Prints the warning about the old files that are still written, and the button that removes them.
	 *
	 * @param string[] $kept The base names whose guessable file is still written.
	 */
	private function print_old_files_warning( array $kept ): void {
		?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'The feed is also written to the old URL, which anyone can guess. Change the feed URL at Skroutz, at BestPrice and at every other marketplace that reads this feed to the URL above, and when all of them read it, remove the old URL.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
			<ul>
				<?php foreach ( $kept as $name ) : ?>
					<li><code><?php echo esc_url( Dicha_Skroutz_Feed_Paths::get_xml_file_url( $name ) ); ?></code></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
		$this->print_button_form(
			self::ACTION_REMOVE,
			__( 'Remove the old URL', 'xml-feed-for-skroutz-for-woocommerce' ),
			__( 'Have you already given the new URL to Skroutz, BestPrice and every other marketplace that reads this feed? The old URL stops working at once. Remove it now?', 'xml-feed-for-skroutz-for-woocommerce' ),
			'button button-primary'
		);
	}


	/**
	 * Prints one button as its own form to admin-post.php, which the admin script confirms before it is sent.
	 *
	 * @param string $action  The admin-post action, also the nonce action.
	 * @param string $label   The button text.
	 * @param string $confirm The question the person answers before the form is sent.
	 * @param string $css_class The CSS classes of the button.
	 */
	private function print_button_form( string $action, string $label, string $confirm, string $css_class ): void {
		?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" data-dicha-skroutz-confirm="<?php echo esc_attr( $confirm ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<?php wp_nonce_field( $action ); ?>
			<p class="submit"><button type="submit" class="<?php echo esc_attr( $css_class ); ?>"><?php echo esc_html( $label ); ?></button></p>
		</form>
		<?php
	}
}
