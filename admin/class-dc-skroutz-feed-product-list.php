<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Skroutz availability column, filter and quick/bulk edit fields of the admin products list.
 *
 * @noinspection PhpUnused
 */
class Dicha_Skroutz_Feed_Product_List {

	/**
	 * New custom column in admin products list for Skroutz Availability.
	 *
	 * @param string[] $columns An associative array of column headings.
	 *
	 * @return string[]
	 */
	public function register_availability_column( array $columns ): array {

		$columns['dicha_skroutz_feed_custom_availability'] = __( 'Skroutz availability', 'xml-feed-for-skroutz-for-woocommerce' );

		return $columns;
	}


	/**
	 * Fill Skroutz Availability column with content.
	 *
	 * @param string $column_name The name of the column to display.
	 * @param int    $post_id     The current post ID.
	 */
	public function fill_availability_column( string $column_name, int $post_id ): void {

		if ( 'dicha_skroutz_feed_custom_availability' === $column_name ) {

			$availability_value   = get_post_meta( $post_id, Dicha_Skroutz_Feed_Product_Fields::AVAILABILITY_META, true );
			$availability_options = Dicha_Skroutz_Feed_Availability::get_options( true, true );
			$availability_text    = $availability_options[ $availability_value ] ?? array_shift( $availability_options );

			// echo display text
			echo esc_html( $availability_text );

			// echo hidden value for getting quick edit
			echo '<span class="hidden">' . esc_html( $availability_value ) . '</span>';
		}
	}


	/**
	 * Add a filter for Skroutz Availability in admin products list.
	 *
	 */
	public function print_custom_fields_filter_in_admin_list(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		// nonce verification is handled by WordPress in post filters, so it's not needed when using the `restrict_manage_posts` hook
		global $typenow;

		// only add filter to products list
		if ( 'product' === $typenow ) {

			$availability_options = Dicha_Skroutz_Feed_Availability::get_options( false, true );
			?>
			<select name="dicha_skroutz_availability" id="dropdown_dicha_skroutz_availability" aria-label="<?php esc_html_e( 'Skroutz availability filter', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
				<option value=""><?php esc_html_e( 'Filter by Skroutz Availability', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php
				$current_v = isset( $_GET['dicha_skroutz_availability'] ) ? sanitize_text_field( wp_unslash( $_GET['dicha_skroutz_availability'] ) ) : '';

				foreach ( $availability_options as $avail_key => $avail_label ) :
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_html( $avail_key ),
						selected( $avail_key, $current_v ),
						esc_html( $avail_label )
					);
				endforeach; ?>
			</select>
			<?php
		}

		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}


	/**
	 * Filter Query for Product List for Skroutz Availability.
	 *
	 * @param WP_Query $query The WP_Query instance (passed by reference).
	 */
	public function filter_by_custom_fields_query_mod( WP_Query $query ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		// nonce verification is handled by WordPress in post filters, so it's not needed when using the `restrict_manage_posts` hook
		global $pagenow, $typenow;

		if ( $query->is_main_query() && is_admin() && 'product' === $typenow && 'edit.php' === $pagenow && isset( $_GET['dicha_skroutz_availability'] ) && $_GET['dicha_skroutz_availability'] != '' ) {

			// keep existing meta queries
			$meta_query = (array) $query->get( 'meta_query' );

			// add our meta query
			$meta_query[] = [
				'key'   => Dicha_Skroutz_Feed_Product_Fields::AVAILABILITY_META,
				'value' => sanitize_text_field( wp_unslash( $_GET['dicha_skroutz_availability'] ) ),
			];

			$query->set( 'meta_query', $meta_query );
		}

		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}


	/**
	 * Add skroutz availability select field to quick edit box, along with other WooCommerce fields.
	 */
	public function add_availability_field_to_quick_edit_box(): void {

		$availability_options = Dicha_Skroutz_Feed_Availability::get_options( true, true );

		?>
		<br class="clear">
		<label class="alignleft dicha-skroutz-availability-field">
			<span class="title"><?php esc_html_e( 'Skroutz availability', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
			<span class="input-text-wrap">
				<select class="dicha-skroutz-availability" name="dicha_skroutz_feed_custom_availability">
					<?php foreach ( $availability_options as $avail_key => $avail_label ) :
						printf(
							'<option value="%1$s">%2$s</option>',
							esc_html( $avail_key ),
							esc_html( $avail_label )
						);
					endforeach; ?>
				</select>
			</span>
		</label>
		<?php
	}


	/**
	 * Add skroutz availability select field to Bulk Edit box, along with other WooCommerce fields.
	 */
	public function add_availability_field_to_bulk_edit_box(): void {

		$availability_options = Dicha_Skroutz_Feed_Availability::get_options( true, true );
		?>
		<label class="alignleft dicha-skroutz-availability-field">
			<span class="title"><?php esc_html_e( 'Skroutz availability', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
			<span class="input-text-wrap">
				<select class="dicha-skroutz-availability" name="change_dicha_skroutz_feed_custom_availability">
					<option value=""><?php esc_html_e( '— No Change —', 'xml-feed-for-skroutz-for-woocommerce' ) ?></option>
					<?php foreach ( $availability_options as $avail_key => $avail_label ) :
						printf(
							'<option value="%1$s">%2$s</option>',
							esc_html( $avail_key ?: 'restore_default' ), // temp value for default option because empty value is taken already
							esc_html( $avail_label )
						);
					endforeach; ?>
				</select>
			</span>
		</label>
		<?php
	}


	/**
	 * Save skroutz availability field for quick edit and bulk edit actions.
	 *
	 * @param int $post_id The product ID.
	 */
	public function quick_and_bulk_edit_save_availability( int $post_id ): void {

		// check user capabilities
		if ( ! current_user_can( 'manage_woocommerce', $post_id ) ) return;

		$raw = null;

		// if quick edit save
		if ( isset( $_REQUEST['_inline_edit'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {

			if ( isset( $_REQUEST['dicha_skroutz_feed_custom_availability'] ) && is_string( $_REQUEST['dicha_skroutz_feed_custom_availability'] ) ) {
				$raw = sanitize_text_field( wp_unslash( $_REQUEST['dicha_skroutz_feed_custom_availability'] ) );
			}
		}
		// if bulk edit save
		elseif ( isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'bulk-posts' ) ) {

			if ( isset( $_REQUEST['change_dicha_skroutz_feed_custom_availability'] ) && is_string( $_REQUEST['change_dicha_skroutz_feed_custom_availability'] ) ) {

				$choice = sanitize_text_field( wp_unslash( $_REQUEST['change_dicha_skroutz_feed_custom_availability'] ) );

				// empty value means "No change" was selected, `restore_default` is the "Default availability" option
				if ( 'restore_default' === $choice ) {
					$raw = '';
				}
				elseif ( '' !== $choice ) {
					$raw = $choice;
				}
			}
		}

		if ( null === $raw ) {
			return;
		}

		// the value rule and the edit_post check are in Product_Fields
		( new Dicha_Skroutz_Feed_Product_Fields() )->save_product( $post_id, [ 'availability' => $raw ] );
	}
}
