# WordPress/WooCommerce plugin conventions (Digital Challenge)

A rule marked **(decided)** is a team decision where the repos disagreed; the rest is what at
least 3 DC repos already do. Existing repos keep their names and structure; new code and new
repos follow this file.

## Structure

```
xml-feed-for-skroutz-for-woocommerce/
  xml-feed-for-skroutz-for-woocommerce.php          headers, WPINC guard, constants, activation hook, boot on woocommerce_loaded
  uninstall.php         see "Uninstall"
  index.php             <?php // Silence is golden   (one in every folder)
  README.txt  LICENSE.txt  .editorconfig .gitignore .aiignore .distignore
  includes/             core class, Loader, i18n, activator, deactivator, update-checker.php, the
                        change log (DCP-019), and the classes of features of one or two classes
  includes/ai/          every file of the AI abilities: the access and abilities classes and
                        dc-common-abilities.json (DCP-020), and the classes of the plugin's custom
                        abilities, whatever the count
  includes/<feature>/   a feature of 3 or more classes, e.g. includes/sync/, includes/api/,
                        includes/cli/
  includes/shared/      shared pages, copied byte for byte from the catalogue, + their languages/:
                        AI assistant (every plugin, DCP-020), DC Licenses (licensed plugins, DCP-001)
  admin/                admin class(es) + admin/css + admin/js
  public/               front-end class + css + js (only if needed)
  templates/            overridable templates, e.g. templates/emails/ (only if needed)
  assets/               images, icons
  languages/            .pot + <slug>-el.po/.mo/.l10n.php
  dc-update/            vendored Plugin Update Checker (YahnisElsts PUC v5), committed
  vendor/               runtime Composer packages, committed (only if needed, see "Dependencies")
  tools/                dev tools project (composer.json, phpstan-bootstrap.php; tools/vendor/ ignored)
  lib/                  older hand-vendored runtime libraries, kept where they exist
```

## Main file

- **(decided)** Header, same order in every DC plugin (pattern DCP-004 → The headers):
  ```
  Plugin Name:          <Name> by Digital Challenge
  Plugin URI:           https://www.dicha.gr/plugins/product/<page>/
  Description:          ...
  Author:               Digital Challenge
  Author URI:           https://www.dicha.gr
  Version:              1.0.0
  Text Domain:          xml-feed-for-skroutz-for-woocommerce
  Domain Path:          /languages
  Requires at least:    6.0
  Tested up to:         <current WP>
  WC requires at least: 6.5.0
  WC tested up to:      <current WC>
  Requires PHP:         7.4
  Requires Plugins:     woocommerce
  License:              GPL-2.0+
  License URI:          http://www.gnu.org/licenses/gpl-2.0.txt
  ```
  `Requires Plugins: woocommerce` and the two `WC` lines only when the plugin touches or relates
  to WooCommerce; otherwise they are left out. `Plugin URI` is the plugin's public page, or
  `https://www.dicha.gr` when it has none (common for client plugins). **(decided)**
  `Author URI` is always `https://www.dicha.gr`, never a sub-page.
  **(decided)** No `Update URI` in new plugins; an existing one stays (DCP-004).
- **(decided)** Minimum versions for every DC plugin: **PHP 7.4, WordPress 6.0,
  WooCommerce 6.5.0** (`Requires PHP`, `Requires at least`, `WC requires at least` in the header and
  README.txt, and `minimum_wp_version` in `.phpcs.xml.dist`; pattern DCP-011). A plugin never
  declares less. It declares more only when it calls a newer WordPress or WooCommerce API
  directly and cannot feature-detect it (`function_exists()`, `class_exists()`, `method_exists()`,
  a hook that simply does not fire on older versions); the reason goes in its `AGENTS.md`. The
  stubs used by PHPStan are the latest ones, so they do not catch a newer API: check it by hand.
- **(decided)** PHP version: `Requires PHP: 7.4` for every plugin, and the code runs
  unchanged on every PHP from 7.4 to 8.6 (rules in coding-style.md → PHP). The same value in
  the header and README.txt,
  `composer.json` (`require.php`), `phpVersion` in `phpstan.neon.dist` (70400) and `testVersion`
  in `.phpcs.xml.dist` (`7.4-`).
- `if ( ! defined( 'WPINC' ) ) { die; }` in the main file; `if ( ! defined( 'ABSPATH' ) ) exit;`
  at the top of every other PHP file.
- **(decided)** Constants, the same in every plugin (block and rules in pattern
  DCP-012): `const` `DICHA_SKROUTZ_FEED_VERSION`, `_SLUG`, `_PLUGIN_FILE` (`__FILE__`), `_PLUGIN_DIR`
  (`__DIR__ . '/'`, with the trailing slash); `define()` `_PLUGIN_URL` (`plugin_dir_url( __FILE__ )`) and
  `_BASE_FILE` (`plugin_basename( __FILE__ )`). Optional ones stay commented in the block until
  needed. No other names for the same values (`_PLUGIN_PATH`, `_PLUGIN_DIR_URL`, `_PLUGIN_BASENAME`)
  and no aliases: the constants are used only inside the plugin. No `defined()` checks of the
  required ones in the plugin's code, they always exist. Plugin specific constants follow the
  block. Then `require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/update-checker.php';` (DCP-013).
- Plugins related to WooCommerce boot only when it is loaded: `add_action( 'woocommerce_loaded', 'run_dicha_skroutz_feed' )`.
  Other plugins boot on `plugins_loaded`.
  `Requires Plugins: woocommerce` makes the old `in_array( 'woocommerce/woocommerce.php',
  get_option( 'active_plugins' ) )` check unnecessary (and it misses network activation): don't
  add it to new plugins.

## Code

- **(decided)** Single-file plugins are allowed only without settings page, license and updates,
  up to ~300 lines (see coding-style.md). Everything else is WPPB.
- WPPB style (all repos except bridge-4-erp): a core class `Dicha_Skroutz_Feed` whose constructor
  calls `load_dependencies()`, `set_locale()`, `define_admin_hooks()`, `define_public_hooks()`;
  every hook registered through `Dicha_Skroutz_Feed_Loader`. The core class holds no logic, and
  there is no `add_action` scattered inside business classes. Entry point
  `run_dicha_skroutz_feed()` does `( new Dicha_Skroutz_Feed() )->run();`. No singletons.
- File `<folder>/class-xml-feed-for-skroutz-for-woocommerce-<thing>.php` holds class `Dicha_Skroutz_Feed_<Thing>`
  (e.g. `includes/class-dc-shopflix-sc-loader.php` → `Dc_Shopflix_Sc_Loader`). No namespaces,
  `require_once` from `load_dependencies()`.
- **(decided)** Folders: a feature with 3 or more classes gets its own folder under `includes/`
  (or `admin/`), named after the feature (`includes/sync/`, `includes/api/`, `includes/cli/`), so
  `includes/` stays readable as a plugin grows. The file names keep the slug
  (`includes/sync/class-xml-feed-for-skroutz-for-woocommerce-order-sync.php`). Existing plugins keep their files where they are;
  a feature moves only through a spec task that decides it, never as a side effect of a fix. The
  one exception is `includes/ai/`: every class of abilities, common or custom, goes there in
  existing plugins too (DCP-020).
- Prefix: one per plugin, written in AGENTS.md, used for functions, options, hooks, meta, AJAX
  actions, CPTs and JS objects (Action Scheduler groups take the slug, see "Background work"). Every name you add carries it: no bare
  `installments_change`, `rma_request`, `open_pdf_preview`.
- Size: a class does one job. Aim for under 400 lines per class file and 60 per method; 600
  lines is the limit for new files. A file that grows past it is split in the same PR (sender,
  mapper, repository, admin screen), never left for later. Big files cost every reader, human
  or agent, on every change.
- **(decided)** No big `admin/class-xml-feed-for-skroutz-for-woocommerce-admin.php` or `public/class-xml-feed-for-skroutz-for-woocommerce-public.php`
  holding everything. Group by feature into a handful of classes (settings, product edit, order
  screen, list table, AJAX, assets, front-end display), not 30 tiny ones. Old plugins that have one:
  the adopt estimates the split and the human decides whether it is worth it (repo-adopt).
- Types on new code (`: void`, typed params and properties, `?Type`; PHP 7.4 level, no union types). A docblock on
  every class, method and function, public or private (coding-style.md → PHP, pattern DCP-015).
  Explicit `public` / `protected` / `private` on every method.
- Formatting: `.editorconfig` (PhpStorm export): tabs, spaces inside parentheses, short arrays,
  `else` on a new line. Don't reformat lines you didn't change.
- **(decided)** Extensibility: filters and actions where a developer really needs them
  (values clients customise, the moments other code wants to react to), not everywhere. New hooks
  are named `dicha_skroutz_feed/<area>/<what>`, e.g. `myapodixi/documents/marketplace_labels`,
  `myapodixi/settings/section/default`, and listed in `== Filters ==` of README.txt. **Existing hooks
  are never renamed, removed, or changed in arguments, meaning or timing**: that breaks client
  customizations. When a change seems needed, the spec says so and the human decides.
- Overridable templates in `templates/` where a developer would want to change markup (our own
  WooCommerce emails, HTML for PDF generation), loaded with
  `wc_get_template( '<file>.php', $args, 'xml-feed-for-skroutz-for-woocommerce/', DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'templates/' )` so a
  theme can override them in `<theme>/xml-feed-for-skroutz-for-woocommerce/`. Only when there is a reason. The variables a
  template receives stay backward compatible.
- Products: barcode from the native WooCommerce GTIN field (`get_global_unique_id()`, WooCommerce
  9.1+, so only when `method_exists( $product, 'get_global_unique_id' )`), filterable.
- **(decided)** HPOS: every plugin related to WooCommerce works the same with HPOS and
  with the legacy `wp_posts` storage. Required, not optional:
  - Orders only through WooCommerce CRUD (`wc_get_order()`, `wc_get_orders()`, `$order->get_meta()`,
    `$order->update_meta_data()` + `save()`), never `get_posts()` / `WP_Query` with `shop_order`,
    `get_post_meta()` / `update_post_meta()` on orders or SQL on `wp_posts` / `wp_postmeta` for orders.
  - The order screens have different hooks per storage; hook both:
    list columns `manage_edit-shop_order_columns` + `manage_woocommerce_page_wc-orders_columns`;
    column content `manage_shop_order_posts_custom_column` (gets the post ID) +
    `manage_woocommerce_page_wc-orders_custom_column` (gets the order);
    bulk actions `bulk_actions-edit-shop_order` + `bulk_actions-woocommerce_page_wc-orders` and
    `handle_bulk_actions-edit-shop_order` + `handle_bulk_actions-woocommerce_page_wc-orders`;
    list filters `restrict_manage_posts` + `woocommerce_order_list_table_restrict_manage_orders`.
  - Meta boxes on `wc_get_page_screen_id( 'shop-order' )`; the callback gets a `WP_Post` or a
    `WC_Order`, so resolve it with `wc_get_order()`. Saving: `woocommerce_process_shop_order_meta`
    (fires in both modes), not `save_post_shop_order`. Links: `$order->get_edit_order_url()`.
  - Test both modes on the local site (WooCommerce → Settings → Advanced → Features).
- **(decided)** Block checkout: desirable, not blocking. When it is simple and cheap, it
  is always done (Store API twins of classic checkout hooks, e.g.
  `woocommerce_store_api_checkout_update_order_meta` next to `woocommerce_checkout_order_created`).
  When it needs real work (checkout fields, payment UI, cart blocks), the spec says so with an
  estimate and a human decides whether it is in scope now. Either way the declaration
  `cart_checkout_blocks` says the truth (`true` / `false`, DCP-005).
- Plugins with `Requires Plugins: woocommerce` declare WooCommerce features in ONE method of the
  core class, `declare_woocommerce_features_compatibility()`, hooked on `before_woocommerce_init`
  through the Loader, guarded by `class_exists` of `\Automattic\WooCommerce\Utilities\FeaturesUtil`,
  with `DICHA_SKROUTZ_FEED_PLUGIN_FILE`: `custom_order_tables` AND `cart_checkout_blocks`, each
  `true` or `false` explicitly (code and checks in pattern DCP-005). Blocks `true` only after
  checking that nothing the plugin does in cart or checkout depends on the classic checkout:
  a classic hook such as `woocommerce_checkout_order_created` needs its Store API twin
  `woocommerce_store_api_checkout_update_order_meta`; classic checkout fields need the
  Additional Checkout Fields API. A plugin that adds classic checkout fields declares blocks
  `false` until it supports them.

## Admin menu and settings

- **(decided)** A plugin that needs a settings page gets it under the shared
  **Digital Challenge** top-level menu (`digital_challenge_plugins`, position 20, the DC base64 SVG
  icon, unchanged), through a `Dicha_Skroutz_Feed_Settings` class and `define_settings_hooks()` in the core
  class: template and hooks in pattern DCP-016. The menu is created only if no other DC plugin did
  (`empty( $GLOBALS['admin_page_hooks']['digital_challenge_plugins'] )`); the tab goes through
  `digital_challenge_plugin_settings_tabs`, the content through `digital_challenge_plugin_settings`
  (shared hooks, never renamed); the "Settings" link through `plugin_action_links_<base file>`.
  Settings with the Settings API (`register_setting()` with `sanitize_callback` and `default`,
  `settings_fields()`, form to `options.php`). A plugin without settings gets no page, never an
  empty one.
- **(decided)** Every page under the Digital Challenge menu that saves through
  `options.php` calls `settings_errors()` before its form: WordPress prints "Settings saved." and
  the errors of the sanitizers by itself only on pages under Settings (DCP-016 template). Never on a
  page under Settings or in a WooCommerce settings tab, which print their own (it would show twice).
- Extra pages under the same menu (tools, statistics, logs: "ACS Tools", the Customer Reviews
  dashboard) only when the plugin needs them.
- WooCommerce settings tab (`extends WC_Settings_Page`): the plugins that already use one keep it
  (dc-timologia, the courier plugins). New plugins only after the human confirms; usually there is
  no reason. Payment gateways keep their settings in the gateway class (`init_form_fields()`,
  WC → Payments) like every WooCommerce gateway, with no page of their own. The license key is never
  among the plugin's settings: it is on the shared DC Licenses page (Licensing and updates).
- The plugin name is never translated: menu titles and tab labels with the name are plain strings.
- **(decided)** The "Plugin's Homepage" tab shows a plain link to
  `https://www.dicha.gr/plugins/` in every plugin, as xml-feed-for-skroutz-for-woocommerce does. Never
  content fetched from a remote server when the page opens.
- **(decided)** Capability: `manage_options` for the shared top-level menu, the license
  key and dangerous tools. The plugin's own page and settings use the `CAPABILITY` constant of its
  settings class, `manage_options` by default (as the DC plugins do today), with the template's
  `option_page_capability_<group>` filter always in place; a plugin meant for shop managers
  sets it to `manage_woocommerce`, and the template's `option_page_capability_<group>` filter lets
  `options.php` accept it (WordPress asks for `manage_options` there otherwise). AJAX and REST of
  WooCommerce features use `manage_woocommerce`. The capability on `add_submenu_page()` and the check
  inside the callback are the same one.
- **(decided)** Autoload only the options that are read on most requests (e.g. a setting
  the front end checks on every page). Everything else is stored with autoload off
  (`'autoload' => false` in WC settings, `add_option()` / `update_option( ..., false )` otherwise).
- **(decided)** Every setting the plugin stores is in `Dicha_Skroutz_Feed_Settings::registry()`
  (option, key, English label, type, secret, sanitizer, whether an AI assistant may change it), and
  every change of them, from any source (the page, an ability, WP-CLI, REST, other code), goes to
  the change log `dicha_skroutz_feed_change_log`: who, when, how, before and after, never a secret's
  value, the last 100 changes, autoload off. Pattern DCP-019.
- Transients only where they are the established WordPress pattern and really needed (caching a
  slow remote call, a short lock). Not as a shortcut when plain code, an option or the request itself
  can do the job, and never for UI state (security.md). Not a ban: no contortions to avoid one.

## Background work, logging, CLI

- **(decided)** Scheduling with Action Scheduler, which WooCommerce ships. Never plain
  WP-Cron while Action Scheduler is available; plugins without WooCommerce use WP-Cron. Existing
  WP-Cron jobs of WooCommerce plugins move to Action Scheduler when the job is touched (unschedule
  the old cron hook in the same change). Group `xml-feed-for-skroutz-for-woocommerce`, or a shared group when several DC plugins
  share the feature (`dc_voucher_tracking` of the courier plugins).
- Query actions with `as_get_scheduled_actions()`. Code that calls the store itself
  (`ActionScheduler::store()->query_actions( $query, 'count' )` for a count) passes `date` as
  `as_get_datetime_object( <time> )`: the store ignores a string date without an error.
- Recurring actions are checked on `init` and scheduled again when missing (an admin may have
  cancelled them on the Action Scheduler screen, a deactivation removed them), and removed when the
  feature is off. Not in the activation hook. Reference (ACS courier plugin):
  ```php
  /**
   * Schedules the recurring <job> with Action Scheduler, or removes it when it is disabled.
   */
  public function maybe_schedule_<job>(): void {

  	$hook              = 'dicha_skroutz_feed_<job>';
  	$args              = [];
  	$group             = 'xml-feed-for-skroutz-for-woocommerce';
  	$already_scheduled = function_exists( 'as_has_scheduled_action' ) ? as_has_scheduled_action( $hook, $args, $group ) : as_next_scheduled_action( $hook, $args, $group );

  	if ( apply_filters( 'dicha_skroutz_feed/<job>/enabled', true ) ) {

  		if ( ! $already_scheduled ) {
  			$frequency = apply_filters( 'dicha_skroutz_feed/<job>/frequency', 6 * HOUR_IN_SECONDS );
  			as_schedule_recurring_action( strtotime( 'tomorrow noon' ), $frequency, $hook, $args, $group );
  		}
  	}
  	elseif ( $already_scheduled ) {
  		as_unschedule_all_actions( $hook, $args, $group );
  	}
  }
  ```
  No long work in a web request; webhooks answer fast and defer.
- **(decided)** Debug logging goes to the WooCommerce logs (`wc_get_logger()`, source
  `xml-feed-for-skroutz-for-woocommerce`, extra sources `xml-feed-for-skroutz-for-woocommerce-<module>` for noisy modules), checked with
  `function_exists( 'wc_get_logger' )` first. Usually only plugins with critical WooCommerce work
  need it. Never WordPress `debug.log` or log files of our own (and never inside the plugin folder,
  which updates wipe).
- A "Log level" setting `dicha_skroutz_feed_log_level`: `disabled` / `minimal` / `full` ("No logging",
  "Basic logging", "Full logging"), or only `disabled` / `full` when a basic level has no use.
  **(decided)** Default `disabled` in new plugins. Existing plugins keep the default they
  have (changing it would change what sites without a saved value log). Its
  description says what each level writes and links to WooCommerce → Status → Logs
  (`admin_url( 'admin.php?page=wc-status&tab=logs' )`). Reference:
  `dicha_skroutz_feed_log_level_callback()` of xml-feed-for-skroutz-for-woocommerce. One logging
  method per plugin, which checks the level:
  ```php
  /**
   * Writes a message to the WooCommerce logs when the log level setting allows it.
   *
   * @param string $message The message, never secrets or full personal data.
   * @param string $level   The WooCommerce log level: debug, info, notice, warning, error.
   * @param string $needs   The lowest setting that writes it: minimal or full.
   */
  public static function log( string $message, string $level = 'info', string $needs = 'minimal' ): void {

  	$setting = get_option( 'dicha_skroutz_feed_log_level', 'disabled' );

  	if ( 'disabled' === $setting || ( 'full' === $needs && 'full' !== $setting ) || ! function_exists( 'wc_get_logger' ) ) {
  		return;
  	}

  	wc_get_logger()->log( $level, $message, [ 'source' => 'xml-feed-for-skroutz-for-woocommerce' ] );
  }
  ```
- Records that are data rather than debug output (payment logs of a gateway, sent emails) go where
  they serve best, usually a custom table with its own screen (dc-customer-reviews delivery log).
- WP-CLI command for every long operation.

## AI agents (Abilities API and MCP)

Every DC plugin can be operated by an AI agent (our support agent, the client's assistant)
through the WordPress Abilities API, which the MCP adapter exposes as MCP tools.
**(decided)** The access level, the five common abilities and their rules are pattern
DCP-020; the settings change log they read is DCP-019. In short:

- **Access level**, option `dicha_skroutz_feed_agent_access`, set on the shared page
  **Digital Challenge → AI assistant** (`includes/shared/class-dc-ai-assistant.php`, like DC
  Licenses one section per active DC plugin, but with one Save button per plugin): `off` (default: nothing is
  registered), `read`, or `read_changes` for 24 hours (default) or permanently (with a
  confirmation). Only a person in wp-admin raises it; anything can lower it. The 24 hours are
  checked against the stored time on every request: no scheduled job, and an invalid time means
  `read`. The guard and the 24 hours are in the plugin's own `Dicha_Skroutz_Feed_Agent_Access`, never
  in the shared page (canonical code in DCP-020). Nothing about AI goes on the plugin's own
  settings page.
- **Five common abilities**, with the names, descriptions, input and output schemas and error codes
  of `includes/ai/dc-common-abilities.json` (byte for byte from DCP-020, loaded at registration, never
  retyped): `xml-feed-for-skroutz-for-woocommerce/get-status` and `get-last-errors` always, `list-settings` and
  `list-setting-changes` when the plugin has settings, `update-setting` when an assistant may change
  at least one of them. Only what makes sense is registered, and the access field offers "Read and
  change settings" only when there is a write ability. A support agent talks to every DC plugin the
  same way.
- Payment gateways and plugins without settings use the same shared page. Gateways are read only:
  every gateway setting has `agent` false, secrets never show (DCP-020 → Payment gateways and
  plugins without settings).
- An optional input of an ability accepts `""` as "not given" (the WordPress Abilities explorer
  sends it for blank fields): no `format`, `""` in an `enum`, and the description says what
  happens without it (DCP-020 → Rules for every ability).
- Every value an ability returns has exactly the type of its `output_schema` (cast ids, counts
  and codes to it): MCP clients reject a mismatch (DCP-020 → Rules for every ability).
- Every ability keeps a `permission_callback` (DC plugins support WordPress before 7.2) and, on
  7.2+, also declares as `required_capabilities` the capabilities every call needs, whatever the
  input (DCP-020 → Rules for every ability).
- **Custom abilities** for what is particular to the plugin (`xml-feed-for-skroutz-for-woocommerce/<verb>-<noun>`), never with
  the name or the job of one of the five. Their classes live in `includes/ai/`
  (`class-xml-feed-for-skroutz-for-woocommerce-<area>-abilities.php`), next to the common ones. Each spec lists its custom abilities, the new checks of
  `get-status` and the new entries of the settings registry.
- Register on `wp_abilities_api_init` with `wp_register_ability()` inside the category `xml-feed-for-skroutz-for-woocommerce`,
  only when those functions exist: the plugin works the same without the Abilities API. Only the
  abilities the level in force allows; the execute callback checks the level again.
- Every ability has an input schema, an output schema and a `permission_callback` with the
  same capability as the screen that does the same thing. Reading never writes.
- Read abilities first: status of the connection, of each feature and of the job queue, what
  needs attention and why, lookups an agent needs to answer "why did X not sync". Output is
  bounded and paginated like any other query (`performance.md`), and never contains secrets,
  tokens or buyer personal data beyond what the admin screen shows.
- Write abilities change only what an admin can change on screen, through the same sanitizer
  and the same code path, in two calls of the same ability: without `preview_token` a preview,
  with it (same input, after the person's explicit yes) the change. The token is bound to the
  user, the ability, the input and the stored value, single use, 10 minutes. Every write is saved
  through `Dicha_Skroutz_Feed_Change_Log::as_ability()`, so the change log records it with the
  agent's reason. No revert ability (decided).
- Human-only, never an ability: entering credentials, the license key, the access level itself,
  switching a feature to live, production writes that a spec reserved for a human, deleting data.
- Rate-limit abilities per user (60 read, 20 write calls a minute), and return errors as `WP_Error`
  with the shared `dc_*` codes of the contract (custom abilities: codes with the plugin prefix)
  and a message the agent can show.
- Tests (testing.md): each custom ability gets its `security` test (refused without the capability
  of its screen and below its level) and a `logic` test when it computes or decides something. The
  five common abilities, the access level, the shared page and the contract are tested once in
  dc-plugin-dev-kit (`tests/patterns/`), never again in the plugin. Every ability is listed in
  `docs/support-agent.md`.

## Assets

- Enqueue only on the screens that need them (check `$hook` / `$screen->id`, `is_checkout()`).
- **(decided)** Version: `Dicha_Skroutz_Feed::get_assets_version( $this->version )`, computed
  once per enqueue method into `$assets_version` and passed to every `wp_register_*` /
  `wp_enqueue_*` call (plugin version, plus `time()` on `local` and `development` sites). The helper
  and its code: pattern DCP-014.
- **(decided)** Scripts get `[ 'strategy' => 'defer' ]` as their last argument (on
  WordPress below 6.3 the array counts as "in footer"). A blocking script only when something needs
  it immediately, with the reason in a comment.
- **(decided)** Libraries that WordPress or WooCommerce ship are used from there, as
  dependencies by handle: `selectWoo` (never our own `select2`), `jquery-tiptip`, `jquery-blockui`,
  `jquery-ui-*`, `wp-util`, `wp-color-picker`. Only what neither provides is loaded from the plugin
  folder; never from a CDN.
- Optional minified twins (`*.min.css` / `*.min.js`, committed, built by the PhpStorm file watcher
  `watchers.xml`), chosen by `dicha_skroutz_feed_load_assets_minified` (default `! SCRIPT_DEBUG`).
- JS rules (jQuery, wrapper, `const` / `let`): coding-style.md → JavaScript. Data and nonces through
  `wp_localize_script()` into a prefixed object (`dicha_skroutz_feed_data`, never `data`). CSS in files,
  never echoed.

## i18n

- Text domain = slug, `Domain Path: /languages`, loaded by `Dicha_Skroutz_Feed_i18n` on `init`
  (**decided**, pattern DCP-009: WordPress 6.7+ warns when translations load earlier).
  No translated strings before `init` (constructors of classes built on `plugins_loaded` /
  `woocommerce_loaded`, code that runs while files load).
- **(decided)** Source strings (msgid) in **English**; Greek is a translation:
  `languages/xml-feed-for-skroutz-for-woocommerce.pot`, `xml-feed-for-skroutz-for-woocommerce-el.po`, `.mo`, `.l10n.php`. **(decided)** Plugins with
  Greek source strings (dc-timologia, dc-custom-admin, dc-rma-request and others) move to English as
  part of their adopt (pattern DCP-017): the old Greek goes to the `.po` character for character.
  Greek translations read naturally in their context (gender, case, endings; `msgctxt` where one
  English word needs two Greek forms). The plugin name is never translated. Terms Greek users write
  in English stay English (XML, API, Cron, Courier). Every user-facing string goes through `__()`/`esc_html__()` with the plugin's own
  domain (not `woocommerce` or another DC plugin's), with a `/* translators: */` comment before
  any string with placeholders.
- The `.pot` is generated without the vendored and shared code, which have their own:
  `wp i18n make-pot . languages/xml-feed-for-skroutz-for-woocommerce.pot --exclude=dc-update,tests,vendor,includes/shared --domain=xml-feed-for-skroutz-for-woocommerce`.
  The shared pages, DC Licenses (text domain `dc-licenses`) and AI assistant (`dc-ai-assistant`),
  ship their own `.pot`, `.po`, `.mo` and `.l10n.php` in `includes/shared/languages/`; never copy
  their strings into the plugin's files. The access field of the AI page is the plugin's own code,
  so its strings are in the plugin's domain (Greek in DCP-020 → `languages/agent-access-strings-el.po`).

## Uninstall and deactivation

- **(decided)** `uninstall.php` (plugin deleted) removes what the plugin created: its
  options, custom tables, plugin meta, transients, upload folders and scheduled work (Action
  Scheduler group `xml-feed-for-skroutz-for-woocommerce`, `wp_unschedule_hook()` for any cron hook). It never touches what other
  plugins created. Queries use `$wpdb->prepare()` and `$wpdb->esc_like()`.
- When the plugin's data looks valuable to keep (orders history, logs a client may need,
  configuration that takes long to rebuild), ask the human. If they agree, add the setting "Delete
  all data when the plugin is deleted" (default off) and `uninstall.php` removes the data only when
  it is on, as dc-customer-reviews does; scheduled work is always removed. A repo may also keep
  all its data on uninstall on purpose, as a decision in `docs/decisions.md`.
- **(decided)** Whatever the data rule, `uninstall.php` always removes the AI access
  options `dicha_skroutz_feed_agent_access` and `_agent_access_until` (a grant, not data: a reinstall
  starts at `off`, DCP-020). The settings change log is data and follows the plugin's rule (DCP-019).
- Deactivation unschedules the plugin's Action Scheduler actions and cron hooks. Activation does not
  schedule them: the `init` check (Background work) puts them back.

## Database

- Custom tables only when post/order meta does not fit. Create with `dbDelta()`, keep a
  `dicha_skroutz_feed_db_version` option and run `maybe_upgrade()` when it differs from the code
  (bridge-4-erp `Db::maybe_run_dbDelta()`), not only on activation.

## Licensing and updates

- **(decided)** Every DC plugin that is licensed has its own license key option
  `dicha_skroutz_feed_api_key`. The update checker uses it and falls back to `dc_ca_api_key`
  (DC Custom Admin) when it is empty. Both halves are required: a field the checker never
  reads, or a checker that reads an option with no field, is a bug. A plugin made for one client
  may have no license at all; that is fine.
- **(decided)** The key field is NOT in the plugin's own settings. It is on the shared
  page **Digital Challenge → DC Licenses**: ship `includes/shared/class-dc-licenses.php`
  (`DC_Licenses` 1.3.0) and its `languages/` exactly as in the dc-dev-team patterns catalogue
  (pattern DCP-001), call `DC_Licenses::boot()` and register the key on
  the `dc_register_licenses` filter with only `plugin` and `option`. Never edit, rename, prefix or
  reformat a shared file inside a plugin; changes are made in the catalogue and reach a plugin
  with `/dc-dev-team:repo-update DCP-001`. Each file of `includes/shared/` is identical in every plugin that has it. Only exception: `dc-custom-admin`, whose `dc_ca_api_key` is the master license of all DC
  plugins and stays in its own settings.
- **(decided)** The update code lives in `includes/update-checker.php`, required from the main
  file:
  ```php
  require_once DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'dc-update/plugin-update-checker.php';
  $dicha_skroutz_feed_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
  	'https://www.dicha.gr/plugins/wp-content/plugins/dc-updates/?action=get_metadata&slug=xml-feed-for-skroutz-for-woocommerce',
  	DICHA_SKROUTZ_FEED_PLUGIN_FILE
  );
  $dicha_skroutz_feed_update_checker->addQueryArgFilter( 'dicha_skroutz_feed_update_checks' );
  // dicha_skroutz_feed_update_checks(): adds license_key (own key, else dc_ca_api_key) and
  // domain (site host without www. / staging.).
  ```
  The code above is only the outline: `includes/update-checker.php` is copied from the template of
  pattern DCP-013 and `dc-update/` (Plugin Update Checker 5.6) byte for byte from the same pattern,
  the same in every plugin. Plugins without their own key use only `dc_ca_api_key` (the one allowed
  deviation). Older 5.4 copies keep working and are upgraded when the plugin is touched.
- **(decided)** Plugins distributed through wordpress.org (`paybybank`,
  `xml-feed-for-skroutz-for-woocommerce`, `gift-wrapping-for-woocommerce`, `menu-caching`) have no
  `dc-update/`, no update checker and no license key, have `Stable tag` in README.txt in place of
  `Version` (never both) and release with `upload_to_update_server: false`. Plugins built for one client may have no update mechanism
  at all.
- One global key per domain today. Feature-level entitlements, if a plugin needs them, are a
  spec of their own.
- `*.dicha.app` dev sites get updates without a key.

## Dependencies

- **(decided)** One layout in every plugin (pattern DCP-010):
  - `vendor/` holds the plugin's **runtime** packages only (PDF, QR, API clients...), added with
    `composer require <pkg> --update-no-dev`, committed, shipped (the release workflow does not run
    Composer and `.distignore` does not exclude `vendor/`). The main file loads
    `vendor/autoload.php` when the plugin has runtime packages. A plugin without them has no `vendor/`.
  - The dev tools (phpcs, PHPStan, PHPUnit) live in a separate Composer project in `tools/`:
    `tools/composer.json`, `tools/vendor/` ignored by git, `/tools` left out of the zip. Install them
    with `composer --working-dir=tools install`; the root `composer.json` scripts call them, so
    `composer lint`, `analyse`, `test` and `check` work from the root. PHPStan knows WordPress, WooCommerce, Action Scheduler
    and WP-CLI from the stubs of `phpstan.neon.dist`, and the Plugin Update Checker by scanning
    `dc-update/` (not analysed): a "not found" error for one of them means an old config
    (`/dc-dev-team:repo-update`), never a baseline entry.
  - The root `composer.json` has no `require-dev`. At the root, Composer runs only with `--no-dev`
    (`--update-no-dev` for require/remove); the dc-dev-team guard blocks the rest, and the
    `PHP lint` workflow fails when the committed `vendor/` holds dev packages.
- Existing `lib/<library>/` folders (vendored by hand, e.g. mPDF in myapodixi) keep working and
  stay until someone has a reason to move them to `vendor/`; new runtime libraries go to
  `vendor/` through Composer.
- Two DC plugins on the same site may ship different versions of the same library. The first one
  loaded wins, like with any WordPress plugin. When a library breaks across versions, prefer
  feature detection or a prefixed copy (Strauss) in that plugin, decided case by case.

## Release

- `README.txt` (upper case): `=== <Plugin Name> ===`, then Contributors (`dichagr`), Tags,
  Version (`Stable tag` on wordpress.org), Requires at least, Tested up to, WC requires at least, WC tested up to, Requires PHP,
  License (`GPLv2 or later`), License URI, a one-paragraph short description, then Description,
  `== Filters ==` (if any), `== Changelog ==` (format below). The header lines and their order:
  pattern DCP-004.
- **(decided)** README.txt has exactly one version line, named by what reads it:
  `Stable tag` in the plugins distributed through wordpress.org (Licensing and updates), `Version`
  in every other plugin (our update server reads `Version`). Never both: the second would be a
  fourth version place that nothing reads and that goes stale.
- **(decided)** Changelog, newest first:
  ```
  = 1.2.3 [2026-10-09] =
  * Fix: Short sentence from the admin's/customer's point of view.
  * Feature: ...
  ```
  Types: Feature, Improvement, Fix, Security, Compatibility, Performance, i18n, Dev.
- Version bump touches **three** places, all in the release commit: the `Version:` header, the
  `DICHA_SKROUTZ_FEED_VERSION` constant, README.txt `Version:` (`Stable tag:` on wordpress.org)
  (+ the changelog heading). Update
  "Tested up to" / "WC tested up to" in both header and README.txt at the same time. (dc-rma-request
  shipped with the constant one version behind.)
- `.github/workflows/release.yml` is the thin caller of
  `Digital-Challenge/dc-plugin-release-workflows/.github/workflows/release.yml@main`
  (`workflow_dispatch`, input `version` that must match the `Version:` header,
  `secrets: inherit`, `permissions: contents: write` on the job so the shared workflow can create
  the tag and the GitHub Release with the README.txt changelog entry as notes). Copy it byte for
  byte from pattern DCP-006, never write it from memory. A plugin not served by the dicha.gr
  update server adds `upload_to_update_server: false` under `with:`.
- The zip is built outside the plugin folder, so a `build/` folder ships unless `.distignore`
  lists `/build` (list it only when `build/` holds dev output).
- `.distignore` decides what is NOT in the zip. The release workflow reads it with
  `rsync --exclude-from`: anchor root-level dev files and folders with a leading `/` (`/tests`, `/docs`,
  `/composer.json`), so a same-named folder deeper down (`vendor/*/tests`, `dc-update/vendor`) still ships.
  Only junk that never belongs anywhere (`.DS_Store`, `*~`, `*.log`) stays unanchored. `vendor/` is NOT
  excluded: what is committed there is runtime code; dev tools are never committed. The qa-release
  `git archive` command reads the same file, so one file works for both builds. The common file is
  pattern DCP-007; each plugin adds its own lines only under `# --- Plugin specific ---`.

## Environments

- Local WordPress (Laragon/Local) with the repo cloned in `wp-content/plugins/<slug>`.
- `plugindev.dicha.app` shared dev site: test there, don't break it.
- Under-development projects: `projectname.dicha.app` on the dev server (dicha24).
- Staging sites: always behind htpasswd or coming-soon; admin login URL changed (`/dc4xxx/`).

## Reference code (what to copy from where)

Code that a pattern of the dc-dev-team catalogue covers (settings page and menu, change log, AI
access and abilities, DC Licenses, update checker and `dc-update/`, WooCommerce features,
constants, headers, `.distignore`, workflows) is never copied from a plugin: it comes from the
pattern, whose path the supervisor gives. Other plugins may hold older or edited copies. The repos
below are for everything else.

- `Digital-Challenge/xml-feed-for-skroutz-for-woocommerce`: skeleton, Loader, Action Scheduler
  cron, WP-CLI, logging, memory handling for big catalogs.
- `Digital-Challenge/dc-custom-admin`: README `== Filters ==`. Do NOT copy its AJAX handlers
  (nonce without capability). Its own license field (`dc_ca_api_key`, the master key) stays in
  its settings: it is the only exception to the shared DC Licenses page.
- `Digital-Challenge/dc-customer-reviews`: house formatting after a full reformat, redirect flag
  with nonce.
- `Digital-Challenge/dc-timologia`: WC settings tab with sections, license fallback.
- `Digital-Challenge/dc-shopflix-sc`: marketplace order flow, Action Scheduler self-healing,
  AJAX with `check_ajax_referer()` + `current_user_can()`.
- `Digital-Challenge/myapodixi`: REST routes with `permission_callback`, per-class logger,
  translators comments.
- `Digital-Challenge/bridge-4-erp`: custom tables with `dbDelta()` + db version. It is NOT a
  structural model (namespaces, procedural hooks, no update/release files).
