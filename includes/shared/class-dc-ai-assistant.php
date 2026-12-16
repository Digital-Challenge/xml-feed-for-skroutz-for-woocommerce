<?php
/**
 * Shared cross-plugin "AI assistant" page (pattern DCP-020).
 *
 * One admin page (subpage of the Digital Challenge top-level menu, just above DC Licenses) where
 * every active Digital Challenge plugin shows its own AI assistant (MCP) access setting, each with
 * its own form and Save button, so that saving one plugin never touches another. Plugins take part
 * through the `dc_register_ai_assistant` filter.
 *
 * This page is only the screen. The access level of each plugin, its guard (only a person at
 * wp-admin raises it) and its 24 hours stay in that plugin's own {Prefix}_Agent_Access class, so a
 * plugin that ships an older copy of this file can change how the page looks, never what an
 * assistant may do.
 *
 * Guarded with `class_exists` so the first-loaded DC plugin owns it. This copy uses the text
 * domain of the plugin it ships in (wordpress.org translations load just in time since
 * WordPress 6.7; kit issue #27), so it loads no translation file of its own.
 *
 * Make sure a copy of this file with the same version is shipped with every DC plugin that has AI abilities.
 *
 * @noinspection PhpMultipleClassDeclarationsInspection, DuplicatedCode
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! class_exists( 'DC_AI_Assistant' ) ) {

	/**
	 * Bootstraps the shared "AI assistant" admin page.
	 */
	class DC_AI_Assistant {

		const MENU_SLUG     = 'dc-ai-assistant';
		const PARENT_SLUG   = 'digital_challenge_plugins';
		const REGISTER_HOOK = 'dc_register_ai_assistant';
		const TEXT_DOMAIN   = 'xml-feed-for-skroutz-for-woocommerce';
		const VERSION       = '1.0.0';
		const MENU_ICON     = 'data:image/svg+xml;base64,PHN2ZyBpZD0iZGNfbG9nb19zdmciIGRhdGEtbmFtZT0iZGNfbG9nb19zdmciIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgd2lkdGg9IjQwMCIgaGVpZ2h0PSI0MDAiIGZpbGwtcnVsZT0iZXZlbm9kZCI+PHBhdGggZmlsbD0iI2E3YWFhZCIgZD0iTTIwNy40IDQuNjQ5Yy0zOS41MDMgNC4wMTMtNzAuNTI5IDE3LjQyMy0xMDQuMjk1IDQ1LjA3Ni0xLjcwMiAxLjM5NS0xMS4xNTIgOC4yMjktMjEgMTUuMTg3TDQ4LjYgODguNjA1bC0yNS4zNzUgMTcuOTE4QzkuNzE3IDExNi4wMjYgOS4wOTQgMTE2LjY4IDEwLjY1OSAxMTkuNzJjLjM2Mi43MDQgNy4wODggMTAuMzcgMTQuOTQ2IDIxLjQ4QzQzLjA0NyAxNjUuODU5IDQxLjQ0OSAxNjMuMDEyIDQxLjIgMTY5Yy0uMzk0IDkuNDU5LS4yIDMwLjMzMi4zMjEgMzQuNkM1MC4yNzcgMjc1LjI1MyA5OS4wNSAzMzEuOTgxIDE2Ny40IDM1MC4wMDdjMi42NC42OTYgNS41MiAxLjY4MyA2LjQgMi4xOTQgMS45MjMgMS4xMTUgMS4xMjQuMDUxIDE4LjQzMyAyNC41NTEgMTQuMTU4IDIwLjA0MSAxNS4wMjkgMjEuMTIgMTYuNyAyMC43MDEuNTE2LS4xMyAxMy43MDItOS4yNjYgMjkuMzAyLTIwLjMwM2w2Ni4xNjUtNDYuMzM5YzU3LjkzOC0zNS4wMiA4OS4yODEtODcuNDI3IDg5LjM1Ny0xNDkuNDExLjA0Ni0zNy44NTYtOC44NjUtNjguNTk0LTI4LjI5Ny05Ny42LTMxLjMzNC00Ni43NzMtNjguNzY2LTcwLjMxNS0xMjQuNDM4LTc4LjI2Mi01LjM5NS0uNzctMjguNzIxLTEuMzg3LTMzLjYyMi0uODg5bTIxIDIyLjE2MWMxNy41MjkgMS4yMTMgNDMuNjk4IDcuNjgyIDQ4LjEgMTEuODg4IDEuODEgMS43MyAxLjYyMiAyLjQwOS03LjE1MSAyNS44NTMtMTEuMTI4IDI5LjczNC05LjU5NSAyNy40NTYtMTYuOTc5IDI1LjIzNS0zMy4wMzItOS45MzktNjAuMzQ3LTYuNTctODYuMDgyIDEwLjYxNy00MC42MjkgMjcuMTM0LTUzLjYzOCA3My45NzEtMzIuNTE4IDExNy4wODEgMjguMTI3IDU3LjQxMyA4OC41MzcgNzUuMTA2IDEzOC42MyA0MC42MDEgMjYuNzA2LTE4LjM5NSAzOS42My00Mi4zMyA0Mi4xNDItNzguMDQ1LjY0My05LjEzNC41NzctOS4wMzcgNi4zMzUtOS4zOSA4Ljc2Mi0uNTM4IDQ3LjMzNy0uNzE4IDQ4LjQxNy0uMjI2IDIuMDA4LjkxNiAyLjMwNiAyLjMyIDIuMzA2IDEwLjg4IDAgNTIuODY3LTI3Ljk4NCA5OS41MjQtNzcuNzEgMTI5LjU2My0zNy4wNTMgMjIuMzgzLTg0Ljc5MiAyOC41MDktMTI1LjY5IDE2LjEyOS0zNC4wNzktMTAuMzE2LTYwLjAyMS0yOS44ODUtODAuODYzLTYwLjk5Ni0yOC41NzEtNDIuNjQ4LTMyLjIzMi05Ni44NDMtOS44NDktMTQ1LjggMjYuMjY4LTU3LjQ1NCA5MS4wMzktOTcuNTM2IDE1MC45MTItOTMuMzltLTEuNDU0IDgxLjAyOWMzMy45NTQgNS4zNzEgNjUuMDg0IDQ2LjMxOSA2MS44ODMgODEuNC0yLjE1IDIzLjU1OS0xMy4zMTkgNDEuMDczLTM0LjEzMiA1My41MjMtNi45NTMgNC4xNTktMTYuNTIgOC4wMzgtMTkuODI1IDguMDM4LTIuODA0IDAtLjM4NCAzLjE1NS0zMy4yODctNDMuNGwtMzcuOTA4LTUzLjZjLTguNDk5LTEyLjAwOS04LjQwNC0xMS4zODktMi44MjItMTguNDU1IDExLjMxNS0xNC4zMjUgMjkuNDMzLTI1LjIwNSA0NS44MzktMjcuNTI1IDguMDAxLTEuMTMxIDEzLjAxLTEuMTI2IDIwLjI1Mi4wMTkiLz48L3N2Zz4=';

		/**
		 * Whether the class has already been booted (idempotency guard).
		 *
		 * @var bool
		 */
		private static $booted = false;


		/**
		 * Boots the shared page. Idempotent: the first caller wins, later calls do nothing.
		 */
		public static function boot(): void {

			if ( self::$booted ) {
				return;
			}

			self::$booted = true;

			// Priority 99: after the plugins' own pages (10), before DC Licenses (100), which then finds the top-level menu.
			add_action( 'admin_menu', [ __CLASS__, 'register_menu' ], 99 );
		}


		/**
		 ********************
		 ***** MENU/UI ******
		 ********************
		 */

		/**
		 * Registers the page under the Digital Challenge top-level menu. When no DC plugin with a
		 * settings page created that menu (a site with only gateways or plugins without settings),
		 * this page creates it, with the same slug, icon and position.
		 */
		public static function register_menu(): void {

			if ( empty( $GLOBALS['admin_page_hooks'][ self::PARENT_SLUG ] ) ) {
				add_menu_page(
					'Digital Challenge',
					'Digital Challenge',
					'manage_options',
					self::PARENT_SLUG,
					[ __CLASS__, 'render_page' ],
					self::MENU_ICON,
					20
				);
			}

			add_submenu_page(
				self::PARENT_SLUG,
				esc_html__( 'AI assistant (MCP)', 'xml-feed-for-skroutz-for-woocommerce' ),
				esc_html__( 'AI assistant', 'xml-feed-for-skroutz-for-woocommerce' ),
				'manage_options',
				self::MENU_SLUG,
				[ __CLASS__, 'render_page' ],
				9998
			);
		}


		/**
		 * Collects the plugins registered through `dc_register_ai_assistant`, sorted by name. Each
		 * entry:
		 *
		 * [
		 *   'plugin'       => 'Plugin name',                 // section heading, never translated
		 *   'option_group' => 'dc_xxx_agent_access_group',   // the plugin's Settings API group
		 *   'render'       => callable,                      // prints the plugin's access field
		 * ]
		 *
		 * Entries without a group or a callable render are dropped.
		 *
		 * @return array List of normalized entries.
		 */
		public static function get_registered_plugins(): array {

			$raw = apply_filters( 'dc_register_ai_assistant', [] ); // The value of REGISTER_HOOK, written out for the sniffs.

			if ( ! is_array( $raw ) ) {
				return [];
			}

			$plugins = [];

			foreach ( $raw as $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['option_group'] ) || ! isset( $entry['render'] ) || ! is_callable( $entry['render'] ) ) {
					continue;
				}

				$plugins[] = [
					'plugin'       => (string) ( $entry['plugin'] ?? $entry['option_group'] ),
					'option_group' => (string) $entry['option_group'],
					'render'       => $entry['render'],
				];
			}

			usort(
				$plugins,
				static function ( $a, $b ) {
					return strcasecmp( $a['plugin'], $b['plugin'] );
				}
			);

			return $plugins;
		}


		/**
		 * Renders the page: one section per plugin, each with its own form to options.php and its own
		 * Save button.
		 */
		public static function render_page(): void {

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to access this page.', 'xml-feed-for-skroutz-for-woocommerce' ) );
			}

			$plugins = self::get_registered_plugins();
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'AI assistant (MCP)', 'xml-feed-for-skroutz-for-woocommerce' ); ?></h1>
				<p class="description">
					<?php esc_html_e( 'What an AI assistant (for example the Digital Challenge support assistant over MCP) may do in each Digital Challenge plugin. Each plugin has its own setting and its own Save button. Every change of a plugin setting is kept in that plugin\'s change log.', 'xml-feed-for-skroutz-for-woocommerce' ); ?>
				</p>
				<?php settings_errors(); ?>
				<?php if ( empty( $plugins ) ) : ?>
					<p><?php esc_html_e( 'No Digital Challenge plugin with AI abilities is active.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></p>
				<?php else : ?>
					<?php foreach ( $plugins as $plugin ) : ?>
						<h2><?php echo esc_html( $plugin['plugin'] ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
							<?php settings_fields( $plugin['option_group'] ); ?>
							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th scope="row"><?php esc_html_e( 'Access', 'xml-feed-for-skroutz-for-woocommerce' ); ?></th>
										<td><?php call_user_func( $plugin['render'] ); ?></td>
									</tr>
								</tbody>
							</table>
							<?php submit_button( __( 'Save', 'xml-feed-for-skroutz-for-woocommerce' ), 'primary', 'submit_' . sanitize_key( $plugin['option_group'] ) ); ?>
						</form>
						<hr>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<?php
		}
	}
}
