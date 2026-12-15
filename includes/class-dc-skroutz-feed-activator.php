<?php

/**
 * Fired during plugin activation
 */
class Dicha_Skroutz_Feed_Activator {

	/**
	 * Code to run on activation.
	 */
	public static function activate() {
		// The AI assistant access starts at Off; sites that update have no such option, which reads as Off.
		add_option( 'dicha_skroutz_feed_agent_access', 'off', '', false );

		// New installs get the private feed file name; updates never reach this hook and keep the old name.
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-paths.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-last-run.php';
		require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/class-dc-skroutz-feed-file-name.php';
		Dicha_Skroutz_Feed_File_Name::on_activation();
	}
}