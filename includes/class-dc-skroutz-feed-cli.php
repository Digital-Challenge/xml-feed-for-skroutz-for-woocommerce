<?php

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) return;

class Dicha_Skroutz_Feed_WP_Cli {

	/**
	 * If the last generation was refused because another one is running.
	 *
	 * @var bool
	 */
	private bool $blocked_by_lock = false;

	/**
	 * CLI command to generate the Skroutz XML file.
	 *
	 * ## OPTIONS
	 *
	 * [--type=<type>]
	 * : (Optional) The type of XML file to generate, for example "skroutz".
	 * If no type provided, the default type is "skroutz".
	 *
	 * ## EXAMPLES
	 *
	 *     wp dicha-skroutz-xml generate --type=skroutz
	 *
	 * @param array $args The positional command arguments.
	 * @param array $flags The command flags (--type).
	 */
	public function generate( array $args, array $flags ) {

		$feed_type = $flags['type'] ?? 'skroutz';

		$result = $this->generate_xml( $feed_type );

		if ( $result ) {
			WP_CLI::success( "XML file generated successfully for '$feed_type'." );
		}
		else {
			WP_CLI::error( $this->blocked_by_lock ? 'A feed generation is already running. Please try again in a few minutes.' : 'Failed to generate XML file.' );
		}
	}


	/**
	 * Handles the XML file generation.
	 *
	 * @param string $feed_type The type of XML to generate.
	 *
	 * @return bool True if the XML was generated successfully, false otherwise.
	 */
	private function generate_xml( string $feed_type ): bool {

		$xml_creator = new Dicha_Skroutz_Feed_Creator( $feed_type );

		$result = $xml_creator->create_feed();

		$this->blocked_by_lock = $xml_creator->was_blocked_by_lock();

		return $result;
	}
}


/**
 * Register the main WP CLI command for our plugin.
 */
WP_CLI::add_command( 'dicha-skroutz-xml', 'Dicha_Skroutz_Feed_WP_Cli' );