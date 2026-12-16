# Spec 002: Admin class split, part 1: paths, availability, product fields, product list, monitor

Status: approved (Theo, 2026-11-30) · Size: M · Depends on: 001 merged · Branch: chore/002-admin-split-products-monitor

Part 2 of 5 (series order in spec 001 → Series). The split was decided in `docs/decisions.md` →
Adoption → Big classes ("yes, after the patterns, together with DCP-016"). This spec moves
everything that is not the settings page; spec 003 moves the settings page and changes how it
saves.

## Goal
`admin/class-dc-skroutz-feed-admin.php` (2,150 lines) loses the product edit fields, the product
list additions, the feed generation monitor and the feed path helpers to five small classes, each
with one job. Nothing changes for the shop owner, the feed or developers: same hooks, same
priorities, same meta, same filters, same feed file byte for byte. The public static helpers move to their new classes without
wrappers (Theo, 2026-11-30: no external code calls the plugin's classes directly; every
customization goes through the filters and actions, which do not change).

## Out of scope
- The menu, settings page, field renderers and `save_settings()` (spec 003).
- `Dicha_Skroutz_Feed_Creator` and `Dicha_Skroutz_Feed_Data_Helper`: never split (decisions.md);
  only the three calls of requirement 4 change.
- Any change of behaviour, texts or markup. Code moves as it is (house formatting, docblocks kept);
  the only allowed edits are the class/`self::` references, the visibility changes listed in
  "Interfaces", and one private helper `is_ean_field_enabled()` that replaces four copies of the
  same two lines.

## External API facts
None: no external API is called.

## Requirements
1. Five new classes, file names per AGENTS.md (`class-dc-skroutz-feed-<thing>.php`), each
   `require_once`d in `Dicha_Skroutz_Feed::load_dependencies()` with `DICHA_SKROUTZ_FEED_PLUGIN_DIR`,
   each file starting with the `ABSPATH` guard. No file over 400 lines.
2. Every hook keeps its name, priority and accepted arguments; only the object changes:

   | Hook | Priority / args | Callback (new owner) |
   |---|---|---|
   | `woocommerce_product_data_tabs` (filter) | 10 / 1 | `Product_Fields::register_export_feeds_tab` |
   | `woocommerce_product_data_panels` (filter) | 1 / 1 | `Product_Fields::render_export_feeds_panel` |
   | `woocommerce_product_options_sku` | 50 / 1 | `Product_Fields::add_ean_field_under_sku` |
   | `woocommerce_product_options_pricing` | 50 / 1 | `Product_Fields::add_skroutz_price_field` |
   | `woocommerce_process_product_meta` | 10 / 1 | `Product_Fields::save_product_custom_fields` |
   | `woocommerce_product_after_variable_attributes` | 10 / 3 | `Product_Fields::print_variation_skroutz_fields` |
   | `woocommerce_save_product_variation` | 10 / 2 | `Product_Fields::save_variation_skroutz_fields` |
   | `manage_product_posts_columns` (filter) | 10 / 1 | `Product_List::register_availability_column` |
   | `manage_product_posts_custom_column` (filter) | 10 / 2 | `Product_List::fill_availability_column` |
   | `restrict_manage_posts` | 99 / 1 | `Product_List::print_custom_fields_filter_in_admin_list` |
   | `parse_query` (filter) | 10 / 1 | `Product_List::filter_by_custom_fields_query_mod` |
   | `woocommerce_product_quick_edit_end` | 20 / 1 | `Product_List::add_availability_field_to_quick_edit_box` |
   | `woocommerce_product_bulk_edit_end` | 10 / 1 | `Product_List::add_availability_field_to_bulk_edit_box` |
   | `save_post` | 10 / 1 | `Product_List::quick_and_bulk_edit_save_availability` |
   | `dicha_skroutz_feed_monitor` (Action Scheduler) | 10 / 1 | `Monitor::check_feed_generation_status` |

   Registered in two new private methods of the core class, `define_product_hooks()` and
   `define_monitor_hooks()`, called from the constructor after `define_admin_hooks()`.
3. `Dicha_Skroutz_Feed_Admin` loses `skroutz_get_availability_options()`,
   `get_default_feed_upload_folder_name()`, `get_feed_filename()` and `get_default_feed_filepath()`
   with no wrapper and no `@deprecated` stub (Theo, 2026-11-30, open question 2). No file of the
   plugin (PHP, templates, the server-cron script, WP-CLI, `uninstall.php`, tests) may still call
   them on `Dicha_Skroutz_Feed_Admin`: `grep -rn "Dicha_Skroutz_Feed_Admin::" --include=*.php .`
   outside `vendor/` shows none of the four.
4. The plugin's own code calls the new classes:
   `admin/class-dc-skroutz-feed-creator.php:1278` and `:1290` → `Dicha_Skroutz_Feed_Paths`,
   `admin/class-dc-skroutz-feed-data-helper.php:786` → `Dicha_Skroutz_Feed_Availability::get_options()`,
   and the settings code still in the admin class (until spec 003) → `Paths`, `Availability`,
   `Monitor`.
5. `Dicha_Skroutz_Feed_Admin::save_settings()` (still in the admin class until spec 003) schedules
   through `Dicha_Skroutz_Feed_Monitor::maybe_set_generation_cron()` and `maybe_set_monitor_cron()`,
   and `render_plugin_settings()` reads the last run through `Monitor::get_last_run_display_time()`.
6. The filters `dicha_skroutz_feed_upload_folder`, `dicha_skroutz_feed_custom_xml_filename`,
   `dicha_skroutz_feed_max_hours_before_alert` and the action `dicha_skroutz_feed_alert_triggered`
   fire at the same moments with the same arguments; the shared names
   `dicha_export_feeds_settings`, `dicha_export_feeds_settings_tab_fields_inside` / `_after` and
   `$GLOBALS['dc_feeds_export_panel_rendered']` stay as they are.
7. The XML feed is the same byte for byte except the `created_at` value: generate it before and
   after the change on the local site and compare (acceptance criteria).
8. `tests/unit/AvailabilityValidationTest.php` changes only its setup: it requires the new class
   files and calls the methods on `Dicha_Skroutz_Feed_Product_Fields` and
   `Dicha_Skroutz_Feed_Product_List` instead of `Dicha_Skroutz_Feed_Admin`. Its assertions do not
   change (reason for the brief: the tested methods moved class, the spec changed).

## Interfaces
- `includes/class-dc-skroutz-feed-paths.php` → `Dicha_Skroutz_Feed_Paths` (static only):
  `get_default_feed_upload_folder_name(): string`, `get_feed_filename( string $feed_type = 'skroutz' ): string`,
  `get_default_feed_filepath(): string` (trailing slash), `get_default_xml_file_url(): string`
  (was private in the admin class, now public).
- `includes/class-dc-skroutz-feed-availability.php` → `Dicha_Skroutz_Feed_Availability` (static only):
  `get_options( bool $include_default = false, bool $for_admin = false ): array` (body of
  `skroutz_get_availability_options()`, Greek feed values unchanged), `is_valid( $value ): bool`
  (body of the private `is_valid_availability()`, now public).
- `admin/class-dc-skroutz-feed-product-fields.php` → `Dicha_Skroutz_Feed_Product_Fields`:
  `__construct()` (reads `WC_VERSION`, default `'6.5.0'`), `register_export_feeds_tab( array $product_data_tabs ): array`,
  `render_export_feeds_panel(): void`, `add_ean_field_under_sku(): void`, `add_skroutz_price_field(): void`,
  `save_product_custom_fields( $post_id ): void`,
  `print_variation_skroutz_fields( int $loop, array $variation_data, WP_Post $variation ): void`,
  `save_variation_skroutz_fields( int $variation_id, int $i ): void`; private `is_ean_field_enabled(): bool`.
- `admin/class-dc-skroutz-feed-product-list.php` → `Dicha_Skroutz_Feed_Product_List`:
  `register_availability_column( array $columns ): array`, `fill_availability_column( string $column_name, int $post_id ): void`,
  `print_custom_fields_filter_in_admin_list(): void`, `filter_by_custom_fields_query_mod( WP_Query $query ): void`,
  `add_availability_field_to_quick_edit_box(): void`, `add_availability_field_to_bulk_edit_box(): void`,
  `quick_and_bulk_edit_save_availability( int $post_id ): void`.
- `includes/class-dc-skroutz-feed-monitor.php` → `Dicha_Skroutz_Feed_Monitor`:
  constants `GROUP = 'dicha_feeds_generation'`, `GENERATION_HOOK = 'dicha_skroutz_feed_generation'`,
  `MONITOR_HOOK = 'dicha_skroutz_feed_monitor'`; `check_feed_generation_status(): void`,
  `maybe_set_generation_cron( array $new_cron_options ): void`, `maybe_set_monitor_cron( bool $enable_cron ): void`,
  `get_last_run_display_time(): string` (was private); private `get_max_seconds_allowed_not_generated(): float`,
  `maybe_send_alert_about_xml_generation( bool $generation_error ): void`,
  `send_email_alert_about_xml_generation( bool $generation_error, string $last_run_display_time ): void`,
  `get_email_alert_subject(): string`, `get_email_alert_message( bool $generation_error, string $last_run_display_time ): string`.
- `admin/class-dc-skroutz-feed-admin.php` → `Dicha_Skroutz_Feed_Admin`: same constructor; keeps
  the settings page code (until 003), `enqueue_styles()`, `enqueue_scripts()`,
  `add_plugin_action_links()`; loses the moved methods, the four static helpers of requirement 3
  and the `print_*` / `save_*` product methods.
- `includes/class-dc-skroutz-feed.php` → private `define_product_hooks(): void`, `define_monitor_hooks(): void`.
- Options, meta, Action Scheduler actions and group: unchanged (`dicha_skroutz_feed_last_run`,
  `dicha_skroutz_feed_last_alert_time`, `dicha_skroutz_feed_cron`, `dicha_skroutz_feed_monitor_*`,
  meta `dicha_skroutz_feed_ean_barcode`, `_custom_availability`, `_price`; group `dicha_feeds_generation`).

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (code moved as it is; the feed comparison of requirement 7 checks it) | |
| 2 | regression of the existing suite (the moved save methods still refuse without nonce and still drop unknown availability values): setup updated, assertions unchanged | `AvailabilityValidationTest` |
| 3 | same as task 2 for the quick and bulk edit save | `AvailabilityValidationTest` |
| 4 | none (code moved as it is; scheduling gets its test in spec 003, where its trigger changes) | |

test-engineer: no (a refactor without new logic; no new tests, one existing class changes its setup).

## Acceptance criteria
- [ ] `grep -c "function " admin/class-dc-skroutz-feed-admin.php` shows none of the moved
      methods; `wc -l` of every new file is under 400.
- [ ] `composer check` green; `CreateFeedManualModeTest`, `FeedGenerationLockTest` unchanged and
      green; `AvailabilityValidationTest` green with only its setup changed.
- [ ] Feed identical: on the local site, `wp dicha-skroutz-xml generate` on `main` before the
      branch, copy `wp-content/uploads/dc-export-feeds/skroutz.xml`, then the same on the branch;
      `diff` of the two files shows only the `created_at` line.
- [ ] `wp eval 'echo count( Dicha_Skroutz_Feed_Availability::get_options() ), " ", Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();'`
      prints `7` and the same path as `Dicha_Skroutz_Feed_Admin::get_default_feed_filepath()` printed on `main`.
- [ ] `grep -rn "Dicha_Skroutz_Feed_Admin::" --include=*.php . | grep -v vendor/` shows none of the
      four removed static helpers (requirement 3).
- [ ] Compatibility for sites that update: no option, meta, hook, filter or Action Scheduler action
      changes name, arguments or timing (requirement 2 table, 6).

## Tasks
1. Paths and Availability (requirements 1, 3, 4, 6; every caller of the four removed helpers). Files: `includes/class-dc-skroutz-feed-paths.php`,
   `includes/class-dc-skroutz-feed-availability.php`, `admin/class-dc-skroutz-feed-admin.php`,
   `admin/class-dc-skroutz-feed-creator.php` (two lines), `admin/class-dc-skroutz-feed-data-helper.php`
   (one line), `includes/class-dc-skroutz-feed.php`. No tests.
2. Product_Fields (requirements 1, 2, 8). Files: `admin/class-dc-skroutz-feed-product-fields.php`,
   `admin/class-dc-skroutz-feed-admin.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/unit/AvailabilityValidationTest.php`. Tests: `AvailabilityValidationTest`.
3. Product_List (requirements 1, 2, 8). Files: `admin/class-dc-skroutz-feed-product-list.php`,
   `admin/class-dc-skroutz-feed-admin.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/unit/AvailabilityValidationTest.php`. Tests: `AvailabilityValidationTest`.
4. Monitor (requirements 1, 2, 5, 6, 7). Files: `includes/class-dc-skroutz-feed-monitor.php`,
   `admin/class-dc-skroutz-feed-admin.php`, `includes/class-dc-skroutz-feed.php`. No tests.

## WooCommerce compatibility
- HPOS: not affected (no order code).
- Block checkout: not affected.

## Performance budget
Target scale: 50,000 products, 250,000 variations (performance.md). Nothing runs more often or
differently: the same callbacks on the same hooks. Notes for the performance-reviewer on moved
code (unchanged behaviour, not fixed here, listed as follow-ups):
- `quick_and_bulk_edit_save_availability()` runs on every `save_post` (CSV/ERP imports too); it
  returns after one `current_user_can()` and two `$_REQUEST` checks: no query, no hook fan-out.
- The product list column reads `get_post_meta()` per row; WordPress primes the meta cache of the
  list query, so no N+1.
- The availability filter of the product list is a `meta_query` on `meta_value` (no index on
  `meta_value`): a full scan of `wp_postmeta` rows of that key at catalog scale. Existing; follow-up.
- The monitor runs once an hour (`dicha_skroutz_feed_monitor`), a few `get_option()` calls and at
  most one email per 24 hours.

## Security notes
No new entry point. The moved handlers keep their checks unchanged: product and variation saves
verify their nonces (`dicha_skroutz_save_product_fields`, `dicha_skroutz_save_variation_fields`)
and run inside WooCommerce's product save, which checks `edit_post`; quick and bulk edit check
`manage_woocommerce` and the `inlineeditnonce` / `bulk-posts` nonces; availability values are
allowlisted by `Availability::is_valid()`.

## AI abilities (MCP)
None in this spec (no new state or action). Spec 005 reads the monitor's state
(`dicha_skroutz_feed_last_run`, `_last_alert_time`, the scheduled actions) through
`Dicha_Skroutz_Feed_Monitor` constants and `Dicha_Skroutz_Feed_Paths`.

## Browser check
On http://demo-wordpress.test/wp-admin/ as an administrator, all as before the change:
- Products → edit a simple product: "Export Feeds" tab with the Skroutz/BestPrice availability
  select; "Skroutz Price" under the prices; with the EAN setting on, "EAN/Barcode" under SKU. Save
  a value in each, reload: the values are kept.
- Edit a variable product, open a variation: availability, Skroutz price (and EAN when enabled);
  save, reload: kept.
- Products list: "Skroutz availability" column, the "Filter by Skroutz Availability" select
  filters the list; Quick Edit and Bulk Edit show the availability select and save it.
- Digital Challenge → Skroutz/BestPrice XML: "Last XML feed generated at" and the feed URL show;
  "Update XML feed" regenerates the feed and shows the success notice.

## Open questions
Answered by Theo, 2026-11-30:
1. **A sixth class, `Dicha_Skroutz_Feed_Availability`.** Yes: two static methods, used by the
   product fields, the product list, the settings field and the data helper.
2. **Wrappers / deprecation of the four static helpers.** No wrappers and no `@deprecated` stubs:
   no external plugin or code uses the classes directly; customizations go through the filters,
   which do not change. Requirement 3 removes them.

## Follow-ups
- (performance review of the spec, 2026-11-30, existing behaviour, not fixed here) The
  "Filter by Skroutz Availability" select of the product list adds a `meta_query` on
  `meta_key` + `meta_value` of `dicha_skroutz_feed_custom_availability`. `wp_postmeta` has no
  index on `meta_value`, so every filtered page scans every row of that key: about 0.3 to 1.5 s
  per filtered page at 300,000 postmeta rows. Options for a human: an index-friendly lookup (a
  small plugin table or a product attribute/taxonomy for the availability), or keep it as it is
  because it is admin-only and used rarely. Needs its own spec.
  **Ignored by theo-gk (2026-11-30): kept as it is, admin-only and used rarely**
  (`docs/decisions.md` → Spec 002).
- (code review round 1, minor, moved code, not fixed here) `includes/class-dc-skroutz-feed-monitor.php`
  uses `date()` (~line 84) and `current_time( 'timestamp', true )` (~lines 104, 137); the house
  sniffs want `gmdate()` / `time()`. Same result while the timezone is UTC, but a code change, not a
  move: decide in its own small fix.
- (code review round 1, minor, moved code) `admin/class-dc-skroutz-feed-product-list.php` ~line 97
  loose `!=` comparison; ~line 176 `manage_woocommerce` flagged as unknown capability (a false
  positive of the sniff: WooCommerce registers it).
- (code review round 1, minor, untouched code) `admin/class-dc-skroutz-feed-admin.php` still has
  methods without visibility (`prepare_attributes_list`, `get_taxonomy_list_tree`,
  `build_taxonomy_tree`) and a non-strict `in_array`: they move with the settings page in spec 003.
- (docs-writer) `docs/reviews/baseline-security.md:72` names the removed
  `skroutz_get_availability_options()`; it is a review snapshot, left as it is.
