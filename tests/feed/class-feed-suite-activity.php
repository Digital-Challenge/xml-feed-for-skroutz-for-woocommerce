<?php
/**
 * Feed scenario suite (spec 018, R37): site activity that is not the suite's doing.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sees WP-Cron and Action Scheduler at work (a wp-admin heartbeat, a loopback request) before the run starts,
 * and tells after it whether a database difference is such activity and not a leftover of the suite.
 */
class Dicha_Skroutz_Feed_Suite_Activity {

	/**
	 * Seconds an Action Scheduler claim counts as recent.
	 */
	private const RECENT = 180;

	/**
	 * The options WP-Cron and Action Scheduler write while a site is used.
	 */
	private const ACTIVITY_OPTIONS = '~^(?:cron|action_scheduler_lock_.+|_(?:site_)?transient_(?:timeout_)?(?:doing_cron|.*lock.*))$~';

	/**
	 * What the site is doing now that the run must not share the database with, '' when idle. Reads only.
	 *
	 * @return string
	 */
	public static function refusal(): string {
		global $wpdb;

		$seen = [];
		$now  = time();
		$lock = (float) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", '_transient_doing_cron' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name is wpdb's own.

		if ( $lock > 0 && microtime( true ) - $lock <= 65 ) {
			$seen[] = 'a WP-Cron run in progress (doing_cron, ' . round( microtime( true ) - $lock ) . ' s ago)';
		}

		$claims = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}actionscheduler_claims WHERE date_created_gmt >= %s", gmdate( 'Y-m-d H:i:s', $now - self::RECENT ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- reads only, the prefix is wpdb's own.

		if ( $claims > 0 ) {
			$seen[] = $claims . ' Action Scheduler claim(s) taken in the last 3 minutes';
		}

		if ( [] === $seen ) {
			return '';
		}

		return 'The site is active: ' . implode( '; ', $seen ) . '. Close wp-admin, wait 3 minutes and run again. Nothing was written.';
	}

	/**
	 * If every difference after the rollback is a WP-Cron, Action Scheduler or lock-transient row.
	 *
	 * @param string[] $differences The database differences (not the files).
	 * @param string   $prefix      The table prefix.
	 *
	 * @return bool
	 */
	public static function only_activity( array $differences, string $prefix ): bool {
		if ( [] === $differences ) {
			return false;
		}

		foreach ( $differences as $line ) {
			if ( preg_match( '~^table ' . preg_quote( $prefix, '~' ) . '(?:options|actionscheduler_\w+) differs$~', $line ) ) {
				continue;
			}

			if ( preg_match( '~^  option (\S+) (?:changed|is gone|is new)$~', $line, $match ) && preg_match( self::ACTIVITY_OPTIONS, $match[1] ) ) {
				continue;
			}

			return false;
		}

		return true;
	}
}
