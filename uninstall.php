<?php

/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'dicha_skroutz_feed_generation', [], 'dicha_feeds_generation' );
	as_unschedule_all_actions( 'dicha_skroutz_feed_monitor', [], 'dicha_feeds_generation' );
}

// The change log is plugin data and follows the plugin's rule: every option is removed.
delete_option( 'dicha_skroutz_feed_change_log' );

// The AI assistant access (both options) and the transients of the abilities.
$dicha_skroutz_feed_delete_grant = static function () {
	delete_option( 'dicha_skroutz_feed_agent_access' );
	delete_option( 'dicha_skroutz_feed_agent_access_until' );
};

if ( is_multisite() ) {
	$dicha_skroutz_feed_sites = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);
	foreach ( $dicha_skroutz_feed_sites as $dicha_skroutz_feed_site_id ) {
		switch_to_blog( $dicha_skroutz_feed_site_id );
		$dicha_skroutz_feed_delete_grant();
		restore_current_blog();
	}
}
else {
	$dicha_skroutz_feed_delete_grant();
}

// The private feed URL options are stored without autoload: delete_option() also clears their object cache entries,
// so a reinstall with a persistent cache does not see a deleted 'yes'.
delete_option( 'dicha_skroutz_feed_private_file_name' );
delete_option( 'dicha_skroutz_feed_file_key' );
dicha_skroutz_feed_remove_ability_transients();
dicha_skroutz_feed_remove_plugin_options();

/**
 * Deletes from database all options.
 */
function dicha_skroutz_feed_remove_plugin_options() {
	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'dicha_skroutz_feed_' ) . '%',
			$wpdb->esc_like( 'dicha_skroutz_incl_excl_mode_' ) . '%'
		)
	);
	wp_cache_delete( 'alloptions', 'options' );
}


/**
 * Deletes the transients of the abilities (preview tokens and rate limits).
 */
function dicha_skroutz_feed_remove_ability_transients() {
	global $wpdb;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_dicha_skroutz_feed_ab_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_dicha_skroutz_feed_ab_' ) . '%'
		)
	);
}
