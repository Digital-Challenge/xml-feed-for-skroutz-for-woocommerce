# Spec 003: Settings page on the Settings API under the Digital Challenge menu (DCP-016), admin class split part 2

Status: approved (Theo, 2026-11-30) · Size: M · Depends on: 002 merged · Branch: feature/003-settings-page-settings-api

Part 3 of 5 (series order in spec 001 → Series). Applies DCP-016 and finishes the split of
`Dicha_Skroutz_Feed_Admin` decided in `docs/decisions.md` → Adoption → Big classes.

## Goal
The plugin's page stays where it is (Digital Challenge → Skroutz/BestPrice XML, same URL, same
fields, same values), but is built from the DC settings template: a `Dicha_Skroutz_Feed_Settings`
class, the form saved by WordPress (`options.php`) instead of the plugin's own
`admin_post_save_settings` handler, "Settings saved." and sanitizer errors shown by
`settings_errors()`, each setting with its own sanitizer. Changing the schedule or the monitor
still (re)schedules the feed generation, now from wherever the option is changed (page, WP-CLI,
code). The admin class keeps only the assets and the wrappers of spec 002.

## Out of scope
- The settings registry and change log (spec 004), AI access (spec 005).
- New settings, new texts, a different layout. The "XML Feed Tools" box, documentation links and
  every field look and behave as today.
- An AJAX search for the categories and tags selects (follow-up; see Performance budget).

## External API facts
- `options.php` saves every option of the posted group: `$value = null`, and only when
  `isset( $_POST[ $option ] )` the posted value (trimmed if scalar, `wp_unslash()`ed), then
  `update_option( $option, $value )`. So an option missing from the POST (empty multi-select,
  unticked checkbox) reaches its sanitizer as `null`. Source: WordPress core `wp-admin/options.php`
  lines 342-350 of the local copy (WordPress 7.2-RC3), read 2026-11-30; same code in
  https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-admin/options.php . Behaviour on
  WordPress 6.0: UNVERIFIED (long-standing code, not checked per version).
- `pre_update_option_{$option}` filters `( $value, $old_value, $option )` and runs in
  `update_option()` before the check that skips unchanged values; `update_option_{$option}` and
  `add_option_{$option}` run only after a write. Sources:
  https://developer.wordpress.org/reference/hooks/pre_update_option_option/ (checked 2026-11-30)
  and `wp-includes/option.php` lines 901, 915, 1019, 1178 of the local core (7.2-RC3), read 2026-11-30.
- `wp_default_autoload_value` filters `( bool|null $autoload, string $option, mixed $value, mixed $serialized_value )`;
  `false` stores the option as `auto-off`. Since WordPress 6.6.0. Source:
  https://developer.wordpress.org/reference/hooks/wp_default_autoload_value/ (checked 2026-11-30).
- `as_schedule_cron_action( $timestamp, $schedule, $hook, $args, $group, $unique, $priority )`,
  `as_has_scheduled_action( $hook, $args, $group )`. Source: https://actionscheduler.org/api/
  (checked 2026-11-30). The calls are the existing ones, unchanged.

## Requirements
1. `admin/class-dc-skroutz-feed-settings.php` is the DCP-016 template with the placeholders filled:
   `{{PREFIX_CLASS}}` `Dicha_Skroutz_Feed`, `{{PREFIX_LOWER}}` `dicha_skroutz_feed`,
   `{{SLUG}}` `xml-feed-for-skroutz-for-woocommerce`, `{{PLUGIN_NAME}}` `Skroutz/BestPrice XML`
   (the menu and tab label sites know, never translated). Kept from today: page slug
   `xml-feed-for-skroutz-for-woocommerce`, option group `dicha_skroutz_feed_option_group`, every
   option name, section id and field id, and the sections page id `dicha_skroutz_feed_settings`
   (constant `SECTIONS_PAGE`, used by `add_settings_section()`, `add_settings_field()` and
   `do_settings_sections()` instead of `PAGE_SLUG`; open question 2). `CAPABILITY` `manage_options`.
   `registry()` is left out until spec 004 (DCP-016 Apply step 7).
2. `Dicha_Skroutz_Feed::define_settings_hooks()` is the one of DCP-016, called from the
   constructor; it replaces the settings block of `define_admin_hooks()`
   (`includes/class-dc-skroutz-feed.php:112-125`). The generic `plugin_action_links` filter
   becomes `plugin_action_links_` . `DICHA_SKROUTZ_FEED_BASE_FILE` with the template's
   `add_plugin_action_links( array $actions ): array`.
3. `render_plugin_settings()`: the "XML Feed Tools" box and the documentation links as today,
   then `settings_errors()`, then the form to `options.php`. The feed result notice of requirement 10
   prints at the top of it. The old `updated=1` notice and `print_notices()` are removed; nothing is
   printed in the shared renderer `digital_challenge_plugin_settings()`.
4. `register_plugin_settings()` registers the 20 options of today's form, each with
   `register_setting( OPTION_GROUP, <option>, [ 'type' => ..., 'sanitize_callback' => [ $this, <sanitizer> ] ] )`,
   no `default` (a registered default would change what `get_option()` without default returns on
   the page). Sections, field titles, `label_for` and the order of the fields as today.
5. Every option is stored in the format it has today, so the feed reads the same values:

   | Options | Posted value → stored value | Sanitizer |
   |---|---|---|
   | `dicha_skroutz_feed_manufacturer`, `_color`, `_size`, `_title_attributes` | non-empty array → `wc_clean()` of each item; `null`, empty or not an array → `[]` | `sanitize_attribute_list` |
   | `dicha_skroutz_feed_filter_categories`, `_filter_tags` | same as above (term ids as strings) | `sanitize_attribute_list` |
   | `dicha_skroutz_feed_size_default_one_size`, `_include_backorders`, `_enable_ean_field`, `_monitor_enabled` | `'yes'` → `'yes'`; anything else or `null` → `''` | `sanitize_yes_or_empty` |
   | `dicha_skroutz_feed_availability` | a key of `Dicha_Skroutz_Feed_Availability::get_options()` → itself; else the stored value | `sanitize_availability` |
   | `dicha_skroutz_feed_description` | `'short'` or `'long'`; else the stored value | `sanitize_description` |
   | `dicha_skroutz_incl_excl_mode_categories`, `_tags` | `'0'` or `'1'`; else the stored value | `sanitize_incl_excl_mode` |
   | `dicha_skroutz_feed_log_level` | `'disabled'`, `'minimal'` or `'full'`; else the stored value | `sanitize_log_level` |
   | `dicha_skroutz_feed_global_markup`, `_shipping_cost`, `_free_shipping` | `wc_clean( (string) $value )`, `null` → `''` | `sanitize_text` |
   | `dicha_skroutz_feed_monitor_email` | `sanitize_email( (string) $value )`, `null` → `''` | `sanitize_monitor_email` |
   | `dicha_skroutz_feed_cron` | array `h`, `m`: `h` numeric, > 0 and <= 24 → `(int)`, else `''`; `m` numeric, 0 to 59 → `(int)`, else `0`; not an array → `[ 'h' => '', 'm' => 0 ]` | `sanitize_cron` |

   "The stored value" is `(string) get_option( <option>, '' )`, so `''` when the option does not
   exist yet. Each sanitizer gives the same result when it runs again on its own output (WordPress
   runs it twice when `update_option()` creates the option).
6. The cron field posts `dicha_skroutz_feed_cron[h]` and `dicha_skroutz_feed_cron[m]` (names
   change, ids `dicha_skroutz_feed_cron_hour` / `_minute` stay, so `admin/js/dc-skroutz-feed-admin.js`
   is unchanged).
7. `Dicha_Skroutz_Feed_Settings::default_autoload_off()` on `wp_default_autoload_value` returns
   `false` for the options of `option_names()` and the received value for any other option, so an
   option first created by the form is not autoloaded (as `save_settings()` did with `false`). On
   WordPress 6.0 to 6.5 the filter does not exist and such an option may be autoloaded (small values;
   existing sites already have them with autoload off; Theo accepts this, 2026-11-30).
   The filter is added on **every request** (front end, cron, WP-CLI, REST), in
   `define_settings_hooks()` outside any `is_admin()` check, never only on `admin_init`: WordPress
   re-evaluates an `auto`, `auto-on` or `auto-off` value on each later `update_option()` without an
   autoload argument (`wp-includes/option.php`, `update_option()`), so one write from a request
   without the filter turns `auto-off` into `auto`, which is autoloaded. Rows already stored as
   `off` / `no` are never re-evaluated.
7a. The sanitizers of requirement 5 run only where `register_setting()` ran, i.e. on `admin_init`
   (the `options.php` POST). An `update_option()` from WP-CLI, a cron job or a REST / MCP request
   stores the value unsanitized, as today. So the sanitizers are public, stateless apart from
   `get_option()` of the stored value, and safe to call directly; every other writer of these
   options in the plugin (spec 005's abilities) calls the option's sanitizer itself before
   `update_option()`. `register_setting()` stays on `admin_init` as in the DCP-016 template, which
   registers it only on the plugin's page or on the `options.php` POST of `OPTION_GROUP`.
   The shared sanitizers (`sanitize_attribute_list`, `sanitize_yes_or_empty`, `sanitize_text`,
   `sanitize_incl_excl_mode`) take an optional second argument `string $option`; a direct caller
   passes the option name so the stored value is found (review round 1 fix).
8. Scheduling moves from `save_settings()` to option hooks, registered on every request in
   `define_monitor_hooks()`:
   - `pre_update_option_dicha_skroutz_feed_cron` → `Monitor::on_cron_option_update( $value )`: when
     `$value` is an array with the key `h`, calls `maybe_set_generation_cron( $value )`; returns
     `$value` unchanged. It runs on every save of the form, also when nothing changed, as
     `save_settings()` did (it re-creates a schedule cancelled on the Scheduled Actions screen).
     A value that is not such an array leaves the schedule as it is.
   - `pre_update_option_dicha_skroutz_feed_monitor_enabled` → `Monitor::on_monitor_option_update( $value )`:
     `maybe_set_monitor_cron( wc_string_to_bool( (string) $value ) )`; returns `$value` unchanged.
   - `add_option_dicha_skroutz_feed_cron` / `add_option_dicha_skroutz_feed_monitor_enabled` →
     `Monitor::on_cron_option_add( $option, $value )` / `on_monitor_option_add( $option, $value )`:
     the same, for an option created by `add_option()` directly (`wp option add`).
9. Removed: `Dicha_Skroutz_Feed_Admin::save_settings()`, the `admin_post_save_settings` hook, and
   every menu, settings and field method of the admin class. `Dicha_Skroutz_Feed_Admin` keeps
   `__construct()`, `enqueue_styles()` and `enqueue_scripts()` (spec 002 left no wrappers, see
   `docs/decisions.md` → "No wrappers for moved static methods").
10. The feed result flag after "Update XML feed" carries a nonce (security.md → flag after a
    redirect): `Dicha_Skroutz_Feed_Creator::create_feed_manual_mode()` adds
    `dicha_skroutz_feed_notice=` `wp_create_nonce( 'dicha_skroutz_feed_feed_result' )` to its
    redirect; `Settings::print_feed_result_notice()` prints the three notices of today only when
    that nonce verifies, reading both args with `wp_unslash()` + `sanitize_key()` and comparing
    strictly; `Settings::add_removable_query_args()` on `removable_query_args` adds `feed_success`
    and `dicha_skroutz_feed_notice`. `tests/unit/CreateFeedManualModeTest.php` gets a
    `wp_create_nonce` stub in its setup only (reason for the brief: the redirect builds a nonce now).
11. The field renderers move to two classes (no file over 600 lines, the template class stays the
    template): the feed data fields to `Dicha_Skroutz_Feed_Settings_Fields`, the schedule, log and
    monitor fields and the four section descriptions to `Dicha_Skroutz_Feed_Schedule_Fields`. Their
    HTML is the same as today except the cron field names of requirement 6.
12. `Settings_Fields::get_taxonomy_list_tree()` builds the categories and tags lists with one
    `get_terms()` per taxonomy (`hide_empty` false, `orderby` name, `number` 20000,
    `update_term_meta_cache` false) and groups the terms by parent in memory, depth first from
    parent 0, instead of one `get_terms()` per term. The options, their order and their `— `
    prefixes are the same as today.
13. A saved term is never dropped by the cap: when the list of requirement 12 has 20000 terms,
    the field callback runs one more `get_terms()` (`include` the stored ids missing from the
    list, `update_term_meta_cache` false) and prints them as selected options after the list, so
    a save posts them back. Below the cap nothing extra runs.
14. The select loops of the field callbacks test "is selected" with an `array_flip()` of the
    stored values built once per field and `isset()`, not `in_array()` per option (same result;
    stored values compared as strings, as `in_array()` did loosely).
15. A truncated POST never blanks settings. PHP drops the last fields of a POST beyond
    `max_input_vars` (1000 by default), and a categories or tags select with about 970+ selected
    terms reaches it. The form prints a hidden `dicha_skroutz_feed_form_complete` = `1` as its
    last field, after `do_settings_sections()` and before `submit_button()`. On the `options.php`
    request of `OPTION_GROUP` (posted `option_page` is the group) without that field, every
    sanitizer of requirement 5 returns the stored value unchanged, and one
    `add_settings_error( 'dicha_skroutz_feed', 'dicha_skroutz_feed_form_truncated', ... )` says that
    nothing was saved because the form has more fields than the server's `max_input_vars`
    (its current value from `ini_get()`) and asks to raise it or select fewer terms. Other sources
    (WP-CLI, code, the abilities of spec 005) are not affected: the check runs only on that request.

## Interfaces
- `admin/class-dc-skroutz-feed-settings.php` → `Dicha_Skroutz_Feed_Settings`: constants `PAGE_SLUG`,
  `OPTION_GROUP`, `CAPABILITY`, `DC_MENU_SLUG`, `DC_MENU_ICON` (template), `SECTIONS_PAGE = 'dicha_skroutz_feed_settings'`;
  template methods `create_dc_toplevel_menu_and_submenu(): void`, `digital_challenge_plugin_settings(): void`,
  `create_plugin_settings_tab(): void`, `dc_render_settings_homepage(): void`, `render_plugin_settings(): void`,
  `register_plugin_settings(): void`, `get_option_page_capability(): string`,
  `add_plugin_action_links( array $actions ): array`; sanitizers (public, `$input` mixed)
  `sanitize_attribute_list( $input ): array`, `sanitize_yes_or_empty( $input ): string`,
  `sanitize_availability( $input ): string`, `sanitize_description( $input ): string`,
  `sanitize_incl_excl_mode( $input ): string`, `sanitize_log_level( $input ): string`,
  `sanitize_text( $input ): string`, `sanitize_monitor_email( $input ): string`, `sanitize_cron( $input ): array`;
  `public static option_names(): array` (the 20 option names), `default_autoload_off( $autoload, string $option )`,
  `print_feed_result_notice(): void`, `add_removable_query_args( array $args ): array`,
  `const FORM_COMPLETE_FIELD = 'dicha_skroutz_feed_form_complete'`,
  `public static is_truncated_save(): bool` (true only on the `options.php` POST of `OPTION_GROUP`
  without `FORM_COMPLETE_FIELD`; every sanitizer calls it first).
- `admin/class-dc-skroutz-feed-settings-fields.php` → `Dicha_Skroutz_Feed_Settings_Fields`:
  `print_skroutz_settings_info(): void`, the callbacks `dicha_skroutz_feed_<option>_callback(): void`
  for manufacturer, color, size, size_default_one_size, availability, include_backorders,
  title_attributes, description, global_markup, enable_ean_field, filter_categories, filter_tags,
  shipping_cost, free_shipping; `prepare_attributes_list(): array`, `get_taxonomy_list_tree( string $taxonomy ): array`.
- `admin/class-dc-skroutz-feed-schedule-fields.php` → `Dicha_Skroutz_Feed_Schedule_Fields`:
  `print_cron_settings_info()`, `print_logs_settings_info()`, `print_monitor_settings_info()`,
  `dicha_skroutz_feed_cron_callback()`, `dicha_skroutz_feed_log_level_callback()`,
  `dicha_skroutz_feed_monitor_enabled_callback()`, `dicha_skroutz_feed_monitor_email_callback()` (all `: void`).
- `includes/class-dc-skroutz-feed-monitor.php` → adds `on_cron_option_update( $value )` (returns
  `$value`), `on_monitor_option_update( $value )` (returns `$value`),
  `on_cron_option_add( string $option, $value ): void`, `on_monitor_option_add( string $option, $value ): void`.
- `includes/class-dc-skroutz-feed.php` → private `define_settings_hooks(): void` (DCP-016).
- Hooks used: `admin_menu`, `admin_init`, `digital_challenge_plugin_settings_tabs`,
  `digital_challenge_plugin_settings`, `option_page_capability_dicha_skroutz_feed_option_group`,
  `plugin_action_links_xml-feed-for-skroutz-for-woocommerce/xml-feed-for-skroutz-for-woocommerce.php`,
  `wp_default_autoload_value`, `removable_query_args`, `pre_update_option_` / `add_option_` of
  `dicha_skroutz_feed_cron` and `dicha_skroutz_feed_monitor_enabled`. Removed: `admin_post_save_settings`.
- Options: the 20 of requirement 5, names and formats unchanged. Nonce action `dicha_skroutz_feed_feed_result`.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (field markup moved; the taxonomy list is output, checked by browser QA) | |
| 2 | logic: the option hooks schedule and unschedule the generation and the monitor as `save_settings()` did (cron string for h 1, 6, 24; `''` unschedules; not an array changes nothing; value returned unchanged); regression: the manual generation redirect still carries `feed_success` | `FeedScheduleTest`, `CreateFeedManualModeTest` |
| 3 | data: every sanitizer of requirement 5 stores today's format (including `null` for an option missing from the POST), keeps the stored value for an unknown choice, and is idempotent; on an `options.php` POST of the group without `dicha_skroutz_feed_form_complete` every sanitizer returns the stored value and one settings error `dicha_skroutz_feed_form_truncated` is added (requirement 15) | `SettingsSanitizeTest` |

test-engineer: no (the logic is a moved scheduling rule, not money, stock, orders or an external
API sync; the implementer writes the tests after the code).

## Acceptance criteria
- [ ] `FeedScheduleTest`, `SettingsSanitizeTest`, `CreateFeedManualModeTest` green; `composer check` green.
- [ ] A diff of `admin/class-dc-skroutz-feed-settings.php` against the DCP-016 template with the
      placeholders filled shows only: the plugin's sections, fields, sanitizers, `SECTIONS_PAGE`,
      the tools box in `render_plugin_settings()`, `option_names()`, `default_autoload_off()`, the
      feed result notice and its query args, and no `registry()`.
- [ ] `git grep -n "admin_post_save_settings\|function save_settings" -- '*.php'` finds nothing;
      `wc -l admin/class-dc-skroutz-feed-admin.php` is under 200.
- [ ] Compatibility for sites that update (DCP-016): page URL `admin.php?page=xml-feed-for-skroutz-for-woocommerce`,
      option names, option formats and the option group are unchanged; after saving the form
      without touching anything, `wp option get <each of the 20 options> --format=json` prints the
      same values as before the save (on a site with all options set, and on one where they were never saved).
- [ ] With "Every 6 hours" and minute 45 saved, Tools → Scheduled Actions shows one pending
      `dicha_skroutz_feed_generation` in group `dicha_feeds_generation` with schedule `45 */6 * * *`;
      with "No WP Cron" saved, none. Cancel it on that screen, save the form unchanged: it is back.
- [ ] `wp option update dicha_skroutz_feed_monitor_enabled yes` schedules `dicha_skroutz_feed_monitor`
      (hourly); `wp option update dicha_skroutz_feed_monitor_enabled ''` removes it.
- [ ] Autoload (requirement 7): on a site where `dicha_skroutz_feed_log_level` does not exist,
      save the form once, then run `wp option update dicha_skroutz_feed_log_level full` (a request
      outside wp-admin); `SELECT autoload FROM wp_options WHERE option_name = 'dicha_skroutz_feed_log_level'`
      prints `auto-off` both times. On a site that already has the option with `off`, it stays `off`.
- [ ] Opening `admin.php?page=xml-feed-for-skroutz-for-woocommerce&feed_success=1` by hand shows no notice.
- [ ] Measured at scale on the local site (seed, measure, then delete the seeded terms):
      `wp term generate product_cat --count=5000 --max_depth=4` and
      `wp term generate product_tag --count=5000`; then
      `wp --exec="define( 'SAVEQUERIES', true );" eval` a script that runs
      `dicha_skroutz_feed_filter_categories_callback()` and `dicha_skroutz_feed_filter_tags_callback()`
      inside `ob_start()` and prints the number of new `$wpdb->queries`, the time
      (`microtime( true )`) and `memory_get_peak_usage()` growth. Limits for the two callbacks
      together: at most 4 queries, at most 1 s, at most 32 MB. Also record (not a limit) the time
      the browser takes to open each select with 5,000 options; the numbers go to the PR body.
- [ ] Truncated POST: with `php_value max_input_vars 200` for the local site (or `.user.ini`),
      select 300 tags and Save: the error about `max_input_vars` shows, and
      `wp option get` of every option prints the value it had before the save.
- [ ] A category saved earlier and still selected shows as selected after the save of another
      field, also when the list has 20,000 terms (requirement 13; check with a lowered cap in a
      local filter only if seeding 20,000 terms is too slow, and say so in the PR).

## Tasks
1. Field classes (requirements 6, 11 to 14). Files: `admin/class-dc-skroutz-feed-settings-fields.php`,
   `admin/class-dc-skroutz-feed-schedule-fields.php`, `admin/class-dc-skroutz-feed-admin.php`
   (callbacks point to the new classes), `includes/class-dc-skroutz-feed.php`. Moved code. No tests.
2. Scheduling on option hooks and the feed result nonce (requirements 8, 10). Files:
   `includes/class-dc-skroutz-feed-monitor.php`, `includes/class-dc-skroutz-feed.php`,
   `admin/class-dc-skroutz-feed-creator.php` (redirect line), `tests/unit/FeedScheduleTest.php`,
   `tests/unit/CreateFeedManualModeTest.php` (setup). Tests: `FeedScheduleTest`, `CreateFeedManualModeTest`.
   `save_settings()` still exists here and schedules too; scheduling twice in one save is harmless
   (unschedule, then schedule).
3. Settings class from the template (requirements 1 to 5, 7, 9, 10, 15). Files:
   `admin/class-dc-skroutz-feed-settings.php`, `admin/class-dc-skroutz-feed-admin.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/SettingsSanitizeTest.php`, `README.txt`
   (changelog: "Improvement: The settings page saves through the WordPress Settings API and shows
   'Settings saved.'"). Tests: `SettingsSanitizeTest`.

## WooCommerce compatibility
- HPOS: not affected. Block checkout: not affected.

## Performance budget
Target: 50,000 products, 5,000 categories and tags, 20,000 values per attribute.
- Settings page load today: one `get_terms()` per term in `build_taxonomy_tree()` (5,000 tags →
  about 5,000 queries). After: two queries (categories, tags), served by the `wp_term_taxonomy`
  `taxonomy` index, term meta not loaded; plus one `include` query only when the 20,000 cap is hit
  (requirement 13). Memory for 5,000 `WP_Term` objects about 5 MB of the 128 MB budget; the
  "is selected" test is O(1) per option (requirement 14). Limits measured in the acceptance
  criteria (4 queries, 1 s, 32 MB for both callbacks at 5,000 + 5,000 terms).
- Known deviation, left to a human (Follow-ups): the selects still print every term, as today;
  performance.md → Admin UI asks for an AJAX search for selects with thousands of options.
- `max_input_vars`: a POST over the limit is refused as a whole (requirement 15) instead of
  blanking the settings after the cut.
- Saving: `options.php` runs 20 `update_option()` calls (WordPress skips unchanged values) plus
  the two `pre_update_option_` callbacks: one `as_unschedule_all_actions()` and at most one
  `as_schedule_cron_action()`, one `as_has_scheduled_action()`; same as `save_settings()` today.
- Every request: about 8 `add_action()`/`add_filter()` calls; no query. Storefront: no added query.
- The feed generation is not touched.

## Security notes
- Removed entry point: `admin-post.php?action=save_settings` (unprefixed, a collision risk with
  other plugins).
- The form posts to `options.php`: WordPress checks the `dicha_skroutz_feed_option_group-options`
  nonce and the capability from `option_page_capability_dicha_skroutz_feed_option_group`
  (`manage_options`, the same as the menu entry and the render callbacks).
- Every option has an allowlist or a sanitizer (requirement 5); output stays escaped as today.
- Feed result flag with its own nonce and `removable_query_args` (requirement 10).

## AI abilities (MCP)
None in this spec. Spec 004 adds `registry()` to this class (the 20 options), and spec 005 the
abilities that read them (`list-settings`) and may change some (`update-setting`) through the
sanitizers defined here.

## Browser check
On http://demo-wordpress.test/wp-admin/ as an administrator:
- Digital Challenge menu with the DC icon; tabs "Plugin's Homepage" and "Skroutz/BestPrice XML",
  the latter active on the plugin's page; the homepage tab shows the link to dicha.gr/plugins once.
- The page shows the XML Feed Tools box, documentation links and the four sections with every
  field as before; the categories and tags selects list the same terms in the same order (compare
  with Products → Categories).
- Change the manufacturer, a checkbox, the schedule ("Every 6 hours", minute 45) and the email;
  Save: "Settings saved." once; reload: every value kept. Empty a multi-select, untick a checkbox,
  Save: kept empty.
- "Update XML feed": the success notice shows once; reload the page: it is gone.
- Plugins screen: "Settings" link first in the plugin's row.

## Open questions
Answered by Theo, 2026-11-30: 1 the template's; 2 keep `dicha_skroutz_feed_settings`; 3 keep
requirements 12 to 15; 4 not now, stays in Follow-ups.

1. **Action links and the admin class.** `docs/decisions.md` proposed that the admin class keeps
   the action links; the DCP-016 template has `add_plugin_action_links()` in the settings class on
   `plugin_action_links_<base file>`. **Recommended: the template's**, so the class matches the
   template and `/dc-dev-team:repo-update` finds it; the admin class then keeps only the assets and
   the wrappers.
2. **Sections page id.** The template uses `PAGE_SLUG` for `do_settings_sections()`; the plugin has
   used `dicha_skroutz_feed_settings`. **Recommended: keep `dicha_skroutz_feed_settings`**
   (constant `SECTIONS_PAGE`): code that adds a field to the plugin's sections keeps working; the
   cost is one known line of difference from the template.
3. **Single-query taxonomy lists and the `max_input_vars` guard (requirements 12 to 15).** Not
   required by DCP-016, but the code is moved here, the per-term queries break the performance
   rules at 5,000 terms, and the switch to `options.php` is what makes a truncated POST blank the
   later settings. **Recommended: keep them in this spec.** Requirement 15 should stay even if you
   strike 12 to 14.
4. **AJAX search for the categories and tags selects (performance.md → Admin UI).** The review
   asks for it at 5,000+ terms; it changes the screen and the JS, so it is not in this
   refactor. **Recommended: its own spec right after this series** (Follow-ups); until then the
   measured limits of the acceptance criteria hold.

## Follow-ups
- (performance review of the spec, 2026-11-30, MAJOR, deviation left to a human) Categories and
  tags selects with 5,000+ options print every term, against performance.md → Admin UI. Proposed
  spec: selectWoo with AJAX search (a `wp_ajax_dicha_skroutz_feed_search_terms` action with
  `manage_options` and a nonce, paginated `get_terms()` with `search`, `number` 30, `offset`),
  and the page renders only the selected ids. Until then: the measured limits of this spec's
  acceptance criteria. Theo, 2026-11-30: left for later.
- Existing lint findings on untouched lines of `admin/class-dc-skroutz-feed-creator.php` and
  `includes/class-dc-skroutz-feed-monitor.php` (`current_time()`, `date()`, naming, `in_array`):
  left as they are; the time sniffs change behaviour.
