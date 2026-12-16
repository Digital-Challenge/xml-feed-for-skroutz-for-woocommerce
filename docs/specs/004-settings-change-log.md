# Spec 004: Settings registry and change log of every settings change (DCP-019)

Status: approved (Theo, 2026-11-30, open questions: 1 yes, 2 Theo installs wp-cli.phar) · Size: M · Depends on: 003 (merged, PR #4) · Branch: feature/004-settings-change-log

Part 4 of 5 (series order in spec 001 → Series). Refreshed 2026-11-30 against `main` at `04f4386`.

## Goal
Every change of one of the plugin's settings, from the settings page, WP-CLI, another plugin or
(after spec 005) an AI assistant, is recorded in one option: who, when, from where, before and
after. Support can answer "who changed the schedule, and when?" with
`wp option get dicha_skroutz_feed_change_log` today and with the `list-setting-changes` ability
after spec 005. Nothing a shop owner sees or the feed contains changes.

## Out of scope
- A screen for the log (the pattern has none; the ability of spec 005 reads it).
- Undoing a change from the log (decided 2026-11-28: no revert).
- The AI access entries of the registry and every `agent: true` (spec 005).
- Internal state: `dicha_skroutz_feed_last_run`, `_last_alert_time`, `_generation_lock_*` are not
  settings and stay out of the registry.
- The bulk `DELETE` of `uninstall.php` for the other options (it leaves their per-option object
  cache entries on sites with a persistent cache; existing behaviour, not changed here).

## External API facts
- `update_option_{$option}` fires `( $old_value, $value, $option )` after an update;
  `add_option_{$option}` fires `( $option, $value )` after an option is created. Sources:
  https://developer.wordpress.org/reference/hooks/update_option_option/ and
  https://developer.wordpress.org/reference/hooks/add_option_option/ (checked 2026-11-30).
- `update_option()` returns before any hook when the new value equals the old one
  (`$value === $old_value || maybe_serialize( $value ) === maybe_serialize( $old_value )`), so the
  hook fires only for a real change; `delete_option()` returns `false` without touching the cache
  when the row does not exist. Source: local core `wp-includes/option.php` lines 923, 1019, 1178,
  1203-1220 (WordPress 7.2-RC3), read 2026-11-30.

## Template sources (read 2026-11-30)
`Digital-Challenge/dc-plugin-dev-kit`, dc-dev-team 0.10.2, commit `19d8010`:
- DCP-019: `plugins/dc-dev-team/patterns/DCP-019-settings-change-log.md` and
  `.../DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php` (placeholders
  `{{PREFIX_CLASS}}` and `{{PREFIX_LOWER}}` only).
- DCP-016: `plugins/dc-dev-team/patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`
  → `registry()` and its docblock (`sanitize`: "the method of this class that sanitizes the whole
  option, the one register_setting() uses").
- DCP-020: `.../DCP-020-ai-abilities/includes/class-{{SLUG}}-abilities.php` → `update_setting()`
  calls `( new {{PREFIX_CLASS}}_Settings() )->{$definition['sanitize']}( $new )` with **one**
  argument (the whole option; for a keyed entry the stored array with the key replaced).

## Requirements
1. `includes/class-dc-skroutz-feed-change-log.php` is the DCP-019 template with `{{PREFIX_CLASS}}`
   → `Dicha_Skroutz_Feed` and `{{PREFIX_LOWER}}` → `dicha_skroutz_feed` and no other change (file
   name per AGENTS.md). `require_once` in `load_dependencies()`. Lint findings inside it are
   reported, not fixed (catalogue code).
2. `Dicha_Skroutz_Feed::define_change_log_hooks()` is the one of DCP-019 → "The hooks", called from
   the constructor right after `define_settings_hooks()` (outside its `$page` condition).
3. The registry data lives in its own class, `admin/class-dc-skroutz-feed-settings-registry.php`
   → `Dicha_Skroutz_Feed_Settings_Registry::entries()`, and
   `Dicha_Skroutz_Feed_Settings::registry()` (template docblock, unchanged) returns it. Reason:
   wordpress-plugin.md → Size says a file that grows past 600 lines is split in the same PR. Theo
   accepted the settings class at its current 732 lines (decisions.md → Spec 003 follow-ups); the
   21 entries are about 270 lines of data and would take it to about 1,000. Apart, the settings
   class grows by about 30 lines and spec 005 adds its two entries to the registry class only.
   The template and spec 005 reach the data through `Dicha_Skroutz_Feed_Settings::registry()`, as
   DCP-019 → Detect and the DCP-020 templates expect.
4. `entries()` is a single array literal with no function call in it (no `__()`, no
   `get_option()`, no `Dicha_Skroutz_Feed_Availability::get_options()`), and returns exactly these
   21 entries in this order, in the DCP-016 shape: `option`, `key`, `label`, `description`, `type`,
   `choices` (enum only, value => label), `secret` (false for all: no credential), `sanitize`,
   `agent` (false for all; spec 005 sets two to true). Plain English, as on the screen.

   | Id | Option | Key | Type | Label | Choices | Sanitize |
   |---|---|---|---|---|---|---|
   | `cron_hours` | `dicha_skroutz_feed_cron` | `h` | enum | WP Cron Schedule | `''` No WP Cron, `1` Every hour, `2` `3` `4` `6` `8` `12` `24` Every N hours | `sanitize_cron` |
   | `cron_minute` | `dicha_skroutz_feed_cron` | `m` | integer | Minute of the schedule | | `sanitize_cron` |
   | `manufacturer` | `dicha_skroutz_feed_manufacturer` | null | list | Manufacturer | | `sanitize_attribute_list` |
   | `color` | `dicha_skroutz_feed_color` | null | list | Color | | `sanitize_attribute_list` |
   | `size` | `dicha_skroutz_feed_size` | null | list | Sizes for Variations | | `sanitize_attribute_list` |
   | `size_default_one_size` | `dicha_skroutz_feed_size_default_one_size` | null | enum | Default size if missing | `yes` Enabled, `''` Disabled | `sanitize_yes_or_empty` |
   | `availability` | `dicha_skroutz_feed_availability` | null | enum | Default Availability | `1` Available, `2` Available from 1 to 3 days, `2.5` Available from 4 to 6 days, `3` Available from 4 to 10 days (Deprecated), `3.5` Available up to 12 days, `4` Available up to 30 days (Deprecated), `5` Hide from XML | `sanitize_availability` |
   | `include_backorders` | `dicha_skroutz_feed_include_backorders` | null | enum | Include products on backorder | `yes` Enabled, `''` Disabled | `sanitize_yes_or_empty` |
   | `title_attributes` | `dicha_skroutz_feed_title_attributes` | null | list | Attributes in Product name | | `sanitize_attribute_list` |
   | `description` | `dicha_skroutz_feed_description` | null | enum | Description to display | `short` Short description, `long` Description | `sanitize_description` |
   | `global_markup` | `dicha_skroutz_feed_global_markup` | null | string | Global Price Increase (%) | | `sanitize_text` |
   | `enable_ean_field` | `dicha_skroutz_feed_enable_ean_field` | null | enum | EAN/Barcode field | `yes` Enabled, `''` Disabled | `sanitize_yes_or_empty` |
   | `categories_mode` | `dicha_skroutz_incl_excl_mode_categories` | null | enum | Product categories filter mode | `0` Exclude, `1` Include | `sanitize_categories_mode` |
   | `tags_mode` | `dicha_skroutz_incl_excl_mode_tags` | null | enum | Product tags filter mode | `0` Exclude, `1` Include | `sanitize_tags_mode` |
   | `filter_categories` | `dicha_skroutz_feed_filter_categories` | null | list | Product categories filter | | `sanitize_attribute_list` |
   | `filter_tags` | `dicha_skroutz_feed_filter_tags` | null | list | Product tags filter | | `sanitize_attribute_list` |
   | `shipping_cost` | `dicha_skroutz_feed_shipping_cost` | null | string | Fixed Shipping Cost | | `sanitize_text` |
   | `free_shipping` | `dicha_skroutz_feed_free_shipping` | null | string | Free Shipping over | | `sanitize_text` |
   | `log_level` | `dicha_skroutz_feed_log_level` | null | enum | Log level | `disabled` No logging, `minimal` Basic logging, `full` Full logging | `sanitize_log_level` |
   | `monitor_enabled` | `dicha_skroutz_feed_monitor_enabled` | null | enum | Enable Generation Monitor | `yes` Enabled, `''` Disabled | `sanitize_yes_or_empty` |
   | `monitor_email` | `dicha_skroutz_feed_monitor_email` | null | string | Email Address to Notify | | `sanitize_monitor_email` |

   The availability keys are those of `Dicha_Skroutz_Feed_Availability::get_options()`; the cron
   hours those of `Dicha_Skroutz_Feed_Schedule_Fields::get_html_for_cron_hour_field()`. Descriptions,
   one English sentence each, say what the setting does in the feed, e.g. `cron_hours` "How often
   the feed is generated by Action Scheduler; No WP Cron: a server cron job or WP-CLI generates
   it.", `cron_minute` "Minute (0-59) of the hour the scheduled generation starts, from 00:00
   UTC.", `filter_categories` "Ids of the product categories the categories filter includes or
   excludes.", `global_markup` "Percentage added to the feed price of products without their own
   Skroutz price.". No `license_key` entry (no license, DCP-001 not applicable).
5. Every `sanitize` of the registry works when called with one argument, as DCP-020's
   `update-setting` calls it (Template sources). For `sanitize_attribute_list`,
   `sanitize_yes_or_empty` and `sanitize_text` the optional `$option` is read only on a truncated
   `options.php` save, which an ability request never is. `sanitize_incl_excl_mode()` without
   `$option` falls back to `''` instead of the stored value, so the two mode options get one-argument
   sanitizers (open question 1):
   `sanitize_categories_mode( $input )` = `sanitize_incl_excl_mode( $input, 'dicha_skroutz_incl_excl_mode_categories' )`,
   `sanitize_tags_mode( $input )` the same for `_tags`. `register_plugin_settings()` registers the
   two mode options with them (two rows of `$sanitizers` instead of the `sanitize_incl_excl_mode`
   row), so the `sanitize` of every entry is the `sanitize_callback` of its option. Stored values do
   not change: on the `options.php` save the option was found from the filter name before.
   `sanitize_incl_excl_mode()` stays public with its signature. This meets the decisions.md "Next"
   note of spec 003 (spec 005 no longer needs to pass option names).
6. `Dicha_Skroutz_Feed_Settings::option_names()` returns the distinct `option` values of
   `registry()` in registry order (`array_values( array_unique( array_column( self::registry(), 'option' ) ) )`):
   the same 20 options as today, now from one list that `default_autoload_off()`,
   `wp_prime_option_caches()`, `stored_value()` and `Dicha_Skroutz_Feed_Change_Log::watched_options()`
   all read. `register_plugin_settings()` keeps its own `$fields` and `$sanitizers` lists (spec 005
   adds registry options that the form must not register). From spec 005 the list also holds the
   two access options, which then get autoload off too (wanted: they are read only by abilities).
7. `uninstall.php` calls `delete_option( 'dicha_skroutz_feed_change_log' );` right before
   `dicha_skroutz_feed_remove_plugin_options();` (before the bulk `DELETE`, so the call finds the
   row and clears the log's object cache entry), with a comment that the log is plugin data and
   follows the plugin's rule (decisions.md → Uninstall: every option is removed). The bulk `DELETE`
   stays as it is. This makes DCP-019 → Detect find the handling.
8. `README.txt` → `= Unreleased =`: "Feature: Every change of the plugin's settings is recorded
   (who, when, from where), starting with this version."
9. `docs/decisions.md` → DC patterns: DCP-019 row `applied` with the PR, and the DCP-016 row
   `applied` with PR #4 (spec 003 applied it and left the row `pending`).

## Interfaces
- `includes/class-dc-skroutz-feed-change-log.php` → `Dicha_Skroutz_Feed_Change_Log` (template):
  `const OPTION = 'dicha_skroutz_feed_change_log'`, `MAX_ENTRIES` 100, `MAX_VALUE` 1000,
  `MAX_ENTRY` 16384, `VIAS`; `public static watched_options(): array`,
  `public on_update( $old_value, $value, $option ): void`, `public on_add( $option, $value ): void`,
  `public static as_ability( string $reason, callable $write )`, `public static via(): string`,
  `public record( string $option, $before, $after ): void`,
  `public static entries( string $setting = '', string $via = '', int $limit = 20 ): array`.
- `admin/class-dc-skroutz-feed-settings-registry.php` → `Dicha_Skroutz_Feed_Settings_Registry`:
  `public static entries(): array` (`@return array<string, array<string, mixed>>`).
- `admin/class-dc-skroutz-feed-settings.php` → `Dicha_Skroutz_Feed_Settings`:
  `public static registry(): array` (returns `Dicha_Skroutz_Feed_Settings_Registry::entries()`),
  `public static option_names(): array` (derived, requirement 6),
  `public sanitize_categories_mode( $input ): string`, `public sanitize_tags_mode( $input ): string`.
- `includes/class-dc-skroutz-feed.php` → `private define_change_log_hooks(): void`; both new files
  `require_once`d in `load_dependencies()` (registry right after the settings class).
- Option `dicha_skroutz_feed_change_log` (autoload off). Actions `update_option_<option>` (3 args)
  and `add_option_<option>` (2 args) for the 20 options of `option_names()`. No new filter, action,
  table or Action Scheduler action.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (the registry is data the template reads, the two mode sanitizers only pass values on: testing.md → Simple code; the shared sanitizer with an option is covered by `SettingsSanitizeTest::test_direct_call_with_the_option_keeps_the_stored_value`). The existing `SettingsSanitizeTest` gets one `require_once` of the registry file, because `option_names()` now reads it; it must stay green unchanged otherwise. | `SettingsSanitizeTest` (existing) |
| 2 | none (template code, tested in dc-plugin-dev-kit `tests/patterns/cases/02-change-log.php` and `11-registry-rails.php`; no older log under this name, so no `data` test) | |

test-engineer: no (no new test to write).

## Acceptance criteria
Commands from the site root `C:/laragon/www/demo-wordpress` (WP-CLI: open question 2).
- [ ] Template diff prints nothing:
      `gh api "repos/Digital-Challenge/dc-plugin-dev-kit/contents/plugins/dc-dev-team/patterns/DCP-019-settings-change-log/includes/class-%7B%7BSLUG%7D%7D-change-log.php" --jq .content | base64 -d | sed -e 's/{{PREFIX_CLASS}}/Dicha_Skroutz_Feed/g' -e 's/{{PREFIX_LOWER}}/dicha_skroutz_feed/g' | diff --strip-trailing-cr - wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/includes/class-dc-skroutz-feed-change-log.php`
- [ ] Registry, form and sanitizers agree:
      `wp eval 'require_once ABSPATH . "wp-admin/includes/template.php"; ( new Dicha_Skroutz_Feed_Settings() )->register_plugin_settings(); $form = []; foreach ( get_registered_settings() as $n => $a ) { if ( Dicha_Skroutz_Feed_Settings::OPTION_GROUP === ( $a["group"] ?? "" ) ) { $form[ $n ] = $a["sanitize_callback"][1] ?? ""; } } $bad = []; foreach ( Dicha_Skroutz_Feed_Settings::registry() as $id => $d ) { if ( ( $form[ $d["option"] ] ?? null ) !== $d["sanitize"] ) { $bad[] = $id; } } $names = Dicha_Skroutz_Feed_Settings::option_names(); $keys = array_keys( $form ); sort( $names ); sort( $keys ); echo count( Dicha_Skroutz_Feed_Settings::registry() ), " entries, ", count( $names ), " options, form ", $names === $keys ? "same" : "DIFFERENT", ", mismatches: ", $bad ? implode( ",", $bad ) : "none", "\n";'`
      prints `21 entries, 20 options, form same, mismatches: none`.
- [ ] With `dicha_skroutz_incl_excl_mode_categories` stored as `1`,
      `wp eval 'var_dump( ( new Dicha_Skroutz_Feed_Settings() )->sanitize_categories_mode( "x" ) );'`
      prints `string(1) "1"`; the same for `_tags` and `sanitize_tags_mode`.
- [ ] Change the log level on the page and save; then
      `wp option update dicha_skroutz_feed_include_backorders yes` (`''` if it is already `yes`);
      `wp option get dicha_skroutz_feed_change_log --format=json` shows both, newest first: the
      CLI one with `via` `cli`, `user_id` 0, setting `include_backorders`; the page one with `via`
      `admin`, the admin's `user_login`, setting `log_level` with `before` and `after`.
- [ ] Change hour and minute of the schedule on the page and save: one new entry, `option`
      `dicha_skroutz_feed_cron`, two items `cron_hours` and `cron_minute`.
- [ ] Save the page twice without changing anything: after the second save
      `wp eval 'echo count( get_option( "dicha_skroutz_feed_change_log", [] ) ), "\n";'` prints
      the same number as before it.
- [ ] `wp option list --search=dicha_skroutz_feed_change_log --fields=option_name,autoload` shows
      `off`.
- [ ] `uninstall.php` has `delete_option( 'dicha_skroutz_feed_change_log' );` before the
      `dicha_skroutz_feed_remove_plugin_options();` call (checked by reading; never delete the
      plugin on the local site: its folder is this repo).
- [ ] Compatibility for sites that update (DCP-019): none; a new option with autoload off; option
      names, stored values and screens do not change; deleting the plugin removes the log with the
      other options. `composer check` green.

## Tasks
1. Registry (requirements 3 to 6). Files: `admin/class-dc-skroutz-feed-settings-registry.php`
   (new, about 280 lines of data), `admin/class-dc-skroutz-feed-settings.php` (`registry()`,
   `option_names()`, the two mode sanitizers, two `$sanitizers` rows),
   `includes/class-dc-skroutz-feed.php` (`require_once`), `tests/unit/SettingsSanitizeTest.php`
   (one `require_once`). Test class: `SettingsSanitizeTest` (existing, must stay green).
2. Change log (requirements 1, 2, 7 to 9). Files: `includes/class-dc-skroutz-feed-change-log.php`
   (template copy), `includes/class-dc-skroutz-feed.php`, `uninstall.php`, `README.txt`,
   `docs/decisions.md`. No tests.

## WooCommerce compatibility
- HPOS: not affected (no orders). Block checkout: not affected.

## Performance budget
- Scale: 20 options, 21 registry entries; independent of products, terms and orders. No loop over
  products or terms, no scheduled job, no hook on product or order save.
- Every request: `watched_options()` reads the registry once (one constant array literal, kept
  immutable by OPcache because it has no function call) and the loader adds 40 actions (20 × 2).
  No query.
- `option_names()`: `array_column()` + `array_unique()` over 21 items, a few microseconds; called by
  `default_autoload_off()` (only on `add_option()` / `update_option()` without an autoload
  argument), by `stored_value()` (at most 20 per form save) and once per page view to prime the
  option caches (one query, as today).
- A save: WordPress fires the hooks only for changed options. Per changed option: two registry
  reads, one `get_option()` of the log (one `SELECT` by the primary key `option_name` the first
  time, cached after) and one `UPDATE` of the log. At most 20 per save, normally 1 to 3.
- Growth: each entry has one item (two for the schedule), values over 1,000 bytes of JSON are
  hidden, so an entry is at most about 2.3 KB (2 × 1,000 + 300) and the log at most 100 × 2.3 KB
  ≈ 230 KB, never autoloaded; typical entries about 300 bytes, about 30 KB. Worst save: 20 rewrites
  of 230 KB ≈ 4.6 MB written once, by a person. Read only on request (WP-CLI, ability).

## Security notes
No new entry point, form, AJAX/admin-post action, REST route, cron job or secret. The log never
holds a secret (no `secret` entry; values over 1,000 bytes and unregistered keys are hidden by
the template). It holds `user_login` copies and the monitor email as they are on the settings
page: readable only by administrators (WP-CLI; `list-setting-changes` of spec 005 behind its
capability and access level), removed on uninstall.

## AI abilities (MCP)
No ability in this spec. The registry is what `list-settings` and `update-setting` of spec 005
read (common abilities, DCP-020): 21 entries, `secret` false for all, `agent` false for all here
(spec 005 decides which become true). Every `sanitize` works with the one-argument call of
`update-setting` (requirement 5). The log is what `list-setting-changes` returns. No new check
of `get-status` or area of `get-last-errors`.

## Browser check
On http://demo-wordpress.test/wp-admin/: Digital Challenge → Skroutz/BestPrice XML still saves
every field and shows "Settings saved." once; changing the categories and tags include/exclude
mode keeps the chosen mode after the save (the two new sanitizers). The log has no screen: it is
checked with WP-CLI (acceptance criteria).

## Open questions
1. **Two one-argument sanitizers for the mode options** (requirement 5)? Recommended: yes. The
   DCP-020 `update-setting` template calls the registry's `sanitize` with one argument and is
   copied unchanged, so spec 005 cannot pass the option name as the decisions.md note asks;
   `sanitize_incl_excl_mode( $v )` alone would store `''` for a refused value. Two 3-line methods
   fix it for every caller, and both modes stay `agent: false` anyway. The alternative (keep the
   shared sanitizer and never let an agent change the modes) leaves a trap for later.
2. **WP-CLI on the local site.** It is not installed (decisions.md → Overnight run, and `wp` is not
   on the PATH today), and the `via: cli` check needs it: a `php` script that loads `wp-load.php`
   records `via: code`. Recommended: Theo installs `wp-cli.phar` in Laragon before the build (a
   few minutes); otherwise the supervisor runs the read checks with a `wp-load.php` one-liner and
   the `cli` criterion moves to Theo's own testing.

## Answers (Theo, 2026-11-30)
1. Yes: add `sanitize_categories_mode()` and `sanitize_tags_mode()`.
2. Theo installs `wp-cli.phar` in Laragon; the acceptance criteria stay as written.

## Follow-ups
Review round 1 (043c1f8): code PASS, security PASS, performance PASS. Not blocking, for Theo:
- [minor, code-reviewer] `includes/class-dc-skroutz-feed-change-log.php:90-91, 303-309` (DCP-019
  template): the first save on a site where some options were never stored creates them with
  `add_option()` and records one entry each (`before` null, `after` `''`), up to about 20 of the
  100 entries, once per site. Fix belongs to the template in dc-plugin-dev-kit (`on_add()` skips
  an empty value), not here.
- [low, security-reviewer] `includes/class-dc-skroutz-feed-change-log.php:186-190` (template):
  read-modify-write of the log without a lock; two saves in the same instant can lose one log
  entry (the settings themselves are saved). Fix belongs to the template in dc-plugin-dev-kit.
