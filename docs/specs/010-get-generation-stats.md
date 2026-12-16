# Spec 010: Statistics of the last feed generations (AI read ability)

Status: approved (Theo, 2026-12-03) · Size: M · Depends on: 009 (merged) · Branch: feature/010-get-generation-stats

Plan: `docs/decisions.md` → "Spec 010" (Theo's yes on the write path, 2026-12-03) and "Specs 006 to 009"
(the reasoning; the numbers there are old). The byte-for-byte rule for the creator applies, against `dev`.
The whole catalogue keeps being generated in one run (decisions.md → Spec 005, "Feed generation in one
run"): accepted, not raised here.

## Goal
At the end of every feed generation the plugin fires a new public action with the run's numbers, and
keeps the last 10 runs in one non-autoloaded option. An assistant at access level Read only can then ask
"how long does the feed take, how much memory does it use, how many products went in, and did the last
runs succeed?" and get the answer per run, without reading WooCommerce logs (which say nothing at log
level `disabled` and may live in files or in the database). Developers can react to the same action.

## Out of scope
- Runs that end without reaching the end of `run_generation()`: a PHP fatal error, a timeout, an
  exception. They are not recorded. `get-status` (stale or missing feed) and `get-last-errors` (failed
  Action Scheduler jobs) already report them.
- A generation refused because another one of the same feed type runs (`create_feed()` returns before
  `run_generation()`): not a run, not recorded. `get-status` → `generation_running` covers it.
- Which products were skipped and why: `find-products-missing-data` and `explain-product` (009, 006).
- Averages, trends, charts, a screen in wp-admin, a setting to turn recording off.
- Changes to `get-status`, `get-last-errors` or the settings registry (open question 5).
- Starting a generation: never from an ability (spec 005).

## External API facts
No external API. PHP and WordPress internals, local PHP 8.2.35, core 7.2-RC4, WooCommerce 11.3.1,
Action Scheduler of WooCommerce, read 2026-12-03:
- `memory_get_peak_usage( true )` is the peak of the whole PHP process (no reset before PHP 8.2,
  `memory_reset_peak_usage()`), https://www.php.net/manual/en/function.memory-get-peak-usage.php
  (checked 2026-12-03). The creator logs this same number today (`write_logs()`, "Peak memory usage").
- `update_option( $name, $value, false )` on an option that does not exist adds it with autoload off
  (`wp-includes/option.php`, `update_option()` → `add_option()`).
- `doing_action( $hook )` is true while the callbacks of `$hook` run (`wp-includes/plugin.php`). The
  generation runs inside `dicha_skroutz_feed_generation` (Action Scheduler) or
  `admin_post_dicha_skroutz_feed_create_feed` (button), both hooked in
  `Dicha_Skroutz_Feed::define_feed_generation_hooks()`.
- `wp action-scheduler run` has `--hooks=<hooks>`, `--group=<group>`, `--batch-size=<size>`,
  `--batches=<size>` (`php wp-cli action-scheduler run --help` on the local site, 2026-12-03), and runs
  the actions inside `do_action()` of their hook, so WP-CLI and `doing_action()` are both true then.
- The creator (`admin/class-dc-skroutz-feed-creator.php`, this repo): `run_generation()` (line 205) sets
  `start_full_time`, builds, returns `false` early when the lock was lost (lines 229-231), else
  `saveXML()`, `write_logs()` and `return empty( $this->xml_creation_errors )` (line 240).
  `products_for_export` holds one entry per `<product>` written (a variable product may give several),
  `products_with_errors` one per entry left out by an error. `xml_creation_errors` are English messages
  with the feed's server path. `find_max_memory_limit()` stores the limit in bytes as a string, `-1` as 1 GB.
  `build_product_export_data()` is also called by `preview_product()` and `preview_products()`, which
  never call `run_generation()`.

## Requirements
Creator (`admin/class-dc-skroutz-feed-creator.php`)
1. Only added lines: `git diff dev -- admin/class-dc-skroutz-feed-creator.php` shows no removed or changed line.
   - Three private properties, `int $start_memory = 0`, `int $peak_memory_before = 0` and
     `int $products_queried = 0`.
   - In `run_generation()`, right after `start_full_time` is set: `$this->start_memory = memory_get_usage( true );`
     and `$this->peak_memory_before = memory_get_peak_usage( true );` (performance finding a). The log
     line "Peak memory usage" is unchanged.
   - In `build_product_export_data()`, right after `$skroutz_products = $this->collect_products_for_export();`:
     `$this->products_queried = count( $skroutz_products );`.
   - In `run_generation()`, inside `if ( $this->lock_lost )`, before `return false;`:
     `$this->generation_finished( 'lock_lost' );`. Before the last `return`:
     `$this->generation_finished( empty( $this->xml_creation_errors ) ? 'success' : 'failed' );`.
   - New private `generation_finished( string $result ): void` fires
     `do_action( 'dicha_skroutz_feed/generation/finished', $run )` once, with `$run` as in Interfaces
     (hook payload). `trigger` comes from `Dicha_Skroutz_Feed_Generation_Stats::current_trigger()`.
2. The action fires once per run that reaches the end of `run_generation()` or its lock-lost return,
   after the file is written and the logs are written; never from a preview or a refused run.
3. The generation does not change: the feed generated on the local site equals
   `.git/dc-feed-baseline-skroutz.xml` except for `<created_at>`; the log lines are unchanged.

Store (`Dicha_Skroutz_Feed_Generation_Stats`)
4. `record( $run ): void` is the callback of the action (no parameter type: other code may fire it).
   Not an array, or `result` not one of `success`, `failed`, `lock_lost`: nothing is written. Otherwise it
   normalises the run to the stored shape (Interfaces): `feed_type` through `sanitize_key()`, cut to 40
   characters, `skroutz` when empty; `started_at` and the memory and count fields as ints, below 0 → 0;
   `duration` a float ≥ 0 rounded to 2 decimals; `errors` the first 3 strings, each cut to 200
   characters with `mb_substr()`; `trigger` one of `TRIGGERS`, else `other`. Unknown keys are dropped.
   Then it puts the run first, keeps the first `MAX_RUNS` (10) and saves with
   `update_option( OPTION, $runs, false )`.
5. `runs(): array` reads `OPTION` (default `[]`): not an array → `[]`; each row that is an array is
   normalised as in requirement 4 (a row with an unknown `result` is dropped), at most `MAX_RUNS`,
   stored order (newest first). It never writes.
6. `trigger_from( bool $scheduled, bool $manual, bool $wp_cli, bool $cli ): string` (static, pure), first
   that holds: `$scheduled` → `action_scheduler`; `$manual` → `manual`; `$wp_cli` → `wp_cli`; `$cli` →
   `server_cron`; else `other`. `current_trigger()` passes
   `doing_action( 'dicha_skroutz_feed_generation' )`, `doing_action( 'admin_post_dicha_skroutz_feed_create_feed' )`,
   `defined( 'WP_CLI' ) && WP_CLI` and `'cli' === PHP_SAPI`.
7. `report( string $feed_type, int $limit ): array` (Interfaces has the example): `$limit` clamped to
   1..`MAX_RUNS`; `$feed_type` `''` means every type, else only runs whose `feed_type` equals it. Per
   run, bytes become MB (`/ 1048576`, 2 decimals), `started_at` ISO 8601 UTC (`gmdate( 'c' )`),
   `memory_growth_mb` is `max( 0, peak − start )`, but null when `memory_peak` ≤ `memory_peak_before`
   (the process peak was reached by earlier work in the same process, e.g. other Action Scheduler
   actions, so the growth of the run is unknown); `memory_peak_percent` is `peak / limit × 100` with
   1 decimal, null when the limit is 0. Plus `recorded` (all stored runs), `max_runs`, `feed_type`
   (as asked) and `last_generation` (`dicha_skroutz_feed_last_run` as ISO 8601 UTC, null when not
   numeric). It never writes.
8. Wiring: `define_feed_generation_hooks()` adds the action with `record` as callback (1 argument), on
   every request; `load_dependencies()` requires the class file before the creator's.
9. `uninstall.php` already deletes the option (`dicha_skroutz_feed_%`): no change. The option is data,
   not a setting: not in the settings registry, not in the change log.

Ability
10. `Dicha_Skroutz_Feed_Generation_Stats_Abilities::definitions()` returns `get-generation-stats`: level
    `read`, `readonly` true, `permission` `[ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ]`,
    `capabilities` `[ Dicha_Skroutz_Feed_Settings::CAPABILITY ]`, execute `stats()`. Input: `feed_type`
    (string, pattern `^[a-z0-9_-]*$`, maxLength 40, default `''`, description "Only runs of this feed
    type, for example skroutz; every type when empty."), `limit` (integer, 1 to 10, default 10); nothing
    required, `additionalProperties` false, object `default` `[]`. Output schema: the fields of
    requirement 7, `runs` items with their properties. `stats()` passes the inputs (`''` and 10 when
    missing or `''`) to `report()`. Label "Read the last feed generations". Description, exactly:
    "Returns the last feed generations the plugin recorded, newest first (at most 10 for all feed types
    together): start time, duration in seconds, result (success, failed: the file could not be written,
    lock_lost: another run took over), what started it (action_scheduler, manual, wp_cli, server_cron,
    other), products returned by the product query, entries written to the feed (a variable product can
    give several) and entries skipped because of an error, PHP memory at the start, at the peak and the
    limit in MB. Peak memory is that of the whole PHP process, so it can include work done before the
    generation; memory_growth_mb is null when that earlier work reached the peak. A run that crashed or timed out is not recorded: get-status and get-last-errors report
    those. find-products-missing-data and explain-product tell which products are skipped and why."
11. `custom_definitions()` returns the union of the product, rules, missing-data and generation-stats
    definitions; its only change. `load_dependencies()` requires the file after
    `class-dc-skroutz-feed-missing-data-abilities.php`.
12. `README.txt` → Changelog → Unreleased: "Feature: The plugin keeps the duration, peak memory and
    product counts of the last 10 feed generations, and AI assistants can read them." and "Dev: New
    action `dicha_skroutz_feed/generation/finished` with the numbers of each finished generation."
13. Docs (docs-writer, same PR): `docs/support-agent.md` (the ability, fields, results, triggers, what is
    not recorded, peak memory caveat and null `memory_growth_mb`, memory near the limit → raise
    `memory_limit`), `docs/developer.md` (the action and its payload under "Public filters and actions",
    with this sentence (performance finding b): "Listeners of `dicha_skroutz_feed/generation/finished`
    run inside the generation, while it holds the generation lock and its time limit, so they must be
    fast: slow or external work goes to its own Action Scheduler action (`as_enqueue_async_action()`),
    never inline."; the option under "Options", step 4 of "Flow of a generation", the class),
    `docs/user-guide.md` (one short Greek paragraph). No `== Filters ==` section in `README.txt`
    (answer 4); Theo adds the action to the ClickUp developer page.

Addendum after review (Theo, 2026-12-03)
14. `report()` also returns `averages` and `max`, computed by the new public static pure
    `Dicha_Skroutz_Feed_Generation_Stats::aggregate( array $rows ): array` from the `success` rows among
    the runs `report()` returns (after `feed_type` and `limit`), using the rounded values of those rows:
    - `averages`: `duration_seconds` (2 decimals), `memory_peak_mb` (2 decimals), `memory_peak_percent`
      (1 decimal) and `memory_growth_mb` (2 decimals), each the mean of its non-null values, null when
      every value is null; `products_exported` and `products_skipped` the mean rounded to a whole number
      (int, as the per-run counts); `runs_counted` the number of success rows averaged.
    - `max`: `duration_seconds`, `memory_peak_mb`, `memory_peak_percent`, each the largest non-null value
      of its own field (they may come from different runs), null when every value is null.
    - No success row: `averages` and `max` are both null (the whole object, not an object of nulls: one
      check tells the agent there is nothing to compare).

    These are numbers, not the prose "summary" field Theo refused in spec 007.
15. The ability's output schema gains `averages` and `max` (`type` `[ "object", "null" ]` with the
    fields above), and its description gains, at the end, exactly: " averages and max are computed only
    from the success runs among the runs returned (after feed_type and limit); both are null when none
    of them succeeded."
16. F-UP-010-01: the `limit` input gets `'description' => 'Most runs returned, 1 to 10.'` and
    `Dicha_Skroutz_Feed_Generation_Stats::MAX_RUNS` for `maximum` and `default`.
    F-UP-010-02: every test docblock of `GenerationStatsTest` and `GenerationFinishedTest` starts with
    `Kind: data.` (testing.md), `test_trigger_order` with `Kind: logic.`.
17. Docs (docs-writer, same PR): `docs/support-agent.md` and `docs/developer.md` describe `averages` and
    `max` and the null case. The "`memory_peak_percent` above about 80 → ask the host for a higher
    `memory_limit`" hint of `docs/support-agent.md` stays (Theo, F-UP-010-03).

## Interfaces
- `admin/class-dc-skroutz-feed-creator.php` → private `generation_finished( string $result ): void`;
  properties `$start_memory`, `$peak_memory_before`, `$products_queried`. No public change.
- Action `dicha_skroutz_feed/generation/finished( array $run )`, new public API. Payload, one example
  (the stored row has the same keys after `record()` normalises it):
  ```json
  { "feed_type": "skroutz", "started_at": 1796259604, "duration": 84.31,
    "memory_start": 100663296, "memory_peak_before": 102760448, "memory_peak": 191365120,
    "memory_limit": 536870912,
    "products_queried": 2140, "products_exported": 2610, "products_skipped": 12,
    "result": "success", "errors": [], "trigger": "action_scheduler" }
  ```
  - `feed_type` the creator's feed type; `started_at` Unix seconds UTC when `run_generation()` began;
    `duration` seconds from then to the action (build, save, logs), 2 decimals.
  - `memory_start` bytes, `memory_get_usage( true )` at the start; `memory_peak_before` bytes,
    `memory_get_peak_usage( true )` at the start (the peak of earlier work in the process); `memory_peak` bytes,
    `memory_get_peak_usage( true )` (process peak, as the log); `memory_limit` bytes as the creator uses
    it (`-1` and empty are 1 GB and 256 MB, `find_max_memory_limit()`).
  - `products_queried` ids the product query returned (before the manual exclusion and the errors);
    `products_exported` entries written (`<product>` elements); `products_skipped` entries left out by an
    error. On `lock_lost` the three are what the run reached before it stopped.
  - `result` `success`, `failed` (`xml_creation_errors` not empty) or `lock_lost`; `errors` the
    `xml_creation_errors` messages (the hook sends them all; stored: first 3, 200 characters), `[]` on success.
  - `trigger` `action_scheduler`, `manual`, `wp_cli`, `server_cron` or `other` (requirement 6).
- `includes/class-dc-skroutz-feed-generation-stats.php` → `Dicha_Skroutz_Feed_Generation_Stats`:
  `const OPTION = 'dicha_skroutz_feed_generation_stats'`, `const HOOK = 'dicha_skroutz_feed/generation/finished'`,
  `const MAX_RUNS = 10`, `const RESULTS = [ 'success', 'failed', 'lock_lost' ]`,
  `const TRIGGERS = [ 'action_scheduler', 'manual', 'wp_cli', 'server_cron', 'other' ]`;
  `record( $run ): void`, `runs(): array`, `report( string $feed_type, int $limit ): array`,
  `public static trigger_from( bool $scheduled, bool $manual, bool $wp_cli, bool $cli ): string`,
  `public static current_trigger(): string`.
- Option `dicha_skroutz_feed_generation_stats`, autoload off: a list of up to 10 stored rows, newest first
  (shape above). About 480 bytes a row without errors, at most about 1.1 KB with 3 errors.
- `report()` result, one example:
  ```json
  { "runs": [ { "feed_type": "skroutz", "started_at": "2026-12-03T01:00:04+00:00", "duration_seconds": 84.31,
      "result": "success", "trigger": "action_scheduler",
      "products_queried": 2140, "products_exported": 2610, "products_skipped": 12,
      "memory_start_mb": 96, "memory_peak_before_mb": 98, "memory_peak_mb": 182.5, "memory_growth_mb": 86.5,
      "memory_limit_mb": 512, "memory_peak_percent": 35.6, "errors": [] } ],
    "recorded": 7, "max_runs": 10, "feed_type": "", "last_generation": "2026-12-03T01:01:28+00:00",
    "averages": { "duration_seconds": 84.31, "memory_peak_mb": 182.5, "memory_peak_percent": 35.6,
      "memory_growth_mb": 86.5, "products_exported": 2610, "products_skipped": 12, "runs_counted": 1 },
    "max": { "duration_seconds": 84.31, "memory_peak_mb": 182.5, "memory_peak_percent": 35.6 } }
  ```
  - `runs` newest first, at most `limit`, `[]` when nothing is recorded yet (runs before this version
    are not); fields as the stored row, with `duration_seconds` = `duration`, MB fields as numbers with
    2 decimals, `memory_growth_mb` null when `memory_peak` ≤ `memory_peak_before` (chosen over a flag:
    a null growth cannot be read as a real number by mistake), `memory_peak_percent` null when the
    limit is 0.
  - `recorded` stored runs of every type; `max_runs` 10; `feed_type` the filter (`''` all);
    `last_generation` the last successful file write (`dicha_skroutz_feed_last_run`), null if never.
  - `averages` and `max` (requirement 14): seconds, MB and percent as the per-run fields, counts as ints;
    `runs_counted` the success runs among `runs`; both null when `runs` has no success run.
- `Dicha_Skroutz_Feed_Generation_Stats::aggregate( array $rows ): array` (public static, pure):
  `{ averages: array|null, max: array|null }` from report rows (requirement 14).
- `includes/class-dc-skroutz-feed-generation-stats-abilities.php` → `Dicha_Skroutz_Feed_Generation_Stats_Abilities`:
  `__construct( ?Dicha_Skroutz_Feed_Generation_Stats $stats = null )`, `definitions(): array`,
  `stats( array $input ): array`.
- Ability `xml-feed-for-skroutz-for-woocommerce/get-generation-stats`. The `result` and `trigger` values
  are a contract (tested). No table, no Action Scheduler action, no translatable string.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | data: `record()` stores the normalised row first, keeps 10, autoload false; non-array, unknown `result` → nothing written; negatives → 0, `feed_type` sanitised/`skroutz`, 4 errors → 3 cut to 200, unknown `trigger` → `other`, unknown keys dropped; `runs()` reads a non-array option as `[]`, drops bad rows; `report()` MB, ISO, growth ≥ 0, growth null when `memory_peak` equals `memory_peak_before`, percent null at limit 0, `feed_type` filter, `limit` clamp, `last_generation` null when not numeric; `trigger_from()` order (scheduled + WP-CLI → `action_scheduler`) | `GenerationStatsTest` |
| 2 | data: `generation_finished()` fires the action once with the 13 keys (incl. `memory_peak_before`) and the values set on the creator (`success`, `failed` with errors, `lock_lost`) | `GenerationFinishedTest`; `CreatorPreviewTest`, `FeedGenerationLockTest`, `CreateFeedManualModeTest` (existing, unchanged, green) |
| 3 | security: `can_read()` false without `manage_options`; not registered at `off`; registered at `read` with `readonly` true and `capabilities` `[ 'manage_options' ]`. logic: `stats()` passes `''`/10 for missing or `''` input | `GenerationStatsAbilitiesTest`; `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`, `AgentSettingChangesTest` (existing: only a `require_once` of the new file added) |
| 4 | logic: `aggregate()` uses only `success` rows of the given rows; means and rounding (2/2/1/2 decimals, counts as ints); null values skipped, a field with only nulls is null; `max` per field; no success row → `averages` and `max` null; `report()` aggregates after `feed_type` and `limit`. Docblocks `Kind: data.` / `Kind: logic.` (F-UP-010-02). logic: the `limit` schema uses `MAX_RUNS` and the output schema has `averages` and `max` | `GenerationStatsTest`, `GenerationFinishedTest` (docblocks only), `GenerationStatsAbilitiesTest`; `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`, `AgentSettingChangesTest` (one more `require_once`, of `class-dc-skroutz-feed-generation-stats.php`) |

test-engineer: no. The work records and reports numbers; it changes no price, stock, order or anything
sent to Skroutz. The creator's safety is checked by the added-lines diff and the feed baseline. The
implementer writes the tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). Restore anything changed;
the new option may stay.
- [ ] `git diff dev -- admin/class-dc-skroutz-feed-creator.php | grep '^-' | grep -v '^---'` prints
      nothing; in `includes/class-dc-skroutz-feed-abilities.php` only `custom_definitions()` differs.
- [ ] After task 2 and after task 3: `php wp-cli dicha-skroutz-xml generate`, then
      `diff <(grep -v '<created_at>' wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/.git/dc-feed-baseline-skroutz.xml) <(grep -v '<created_at>' wp-content/uploads/dc-export-feeds/skroutz.xml)`
      prints nothing. Never overwrite the baseline.
- [ ] After that run, `php wp-cli option get dicha_skroutz_feed_generation_stats --format=json`: the first
      row has `feed_type` `skroutz`, `trigger` `wp_cli`, `result` `success`, `errors` `[]`, `duration` > 0,
      `memory_peak` ≥ `memory_start` > 0, `memory_peak` ≥ `memory_peak_before` > 0, `memory_limit` > 0, and `products_exported` equals
      `grep -c '<product>' wp-content/uploads/dc-export-feeds/skroutz.xml`.
- [ ] `php wp-cli option list --search=dicha_skroutz_feed_generation_stats --fields=option_name,autoload`
      shows autoload off (`off` or `no`).
- [ ] `php wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/includes/dicha-skroutz-feed-create-cron.php`
      adds a first row with `trigger` `server_cron`.
- [ ] `php wp-cli eval 'as_enqueue_async_action( "dicha_skroutz_feed_generation", [], "dicha_feeds_generation" );'`,
      then `php wp-cli action-scheduler run --hooks=dicha_skroutz_feed_generation --batch-size=1 --batches=1`
      adds a first row with `trigger` `action_scheduler`.
- [ ] Calling `explain-product`, `preview-product-entry` and `find-products-missing-data` adds no row.
- [ ] At Off `get-generation-stats` is not registered; at Read only it returns the runs above, newest
      first; `limit` 1 returns one; `feed_type` `bestprice` returns `runs` `[]` and the same `recorded`.
- [ ] After task 4, at Read only: `averages.runs_counted` equals the number of `success` rows in `runs`,
      `averages.duration_seconds` their mean `duration_seconds` (2 decimals), `max.memory_peak_mb` their
      largest `memory_peak_mb`; with `limit` 1 the two objects repeat that run's values when it is a
      success; `feed_type` `bestprice` returns `averages` and `max` null.
- [ ] The test classes of the table, `composer lint:security` on the changed files, `composer analyse`
      and `composer test` are green.

## Tasks
1. Store (requirements 4 to 7, 9). Files: `includes/class-dc-skroutz-feed-generation-stats.php`,
   `tests/unit/GenerationStatsTest.php`. Tests: `GenerationStatsTest`.
2. Creator action and wiring (requirements 1 to 3, 8). Files: `admin/class-dc-skroutz-feed-creator.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/GenerationFinishedTest.php`. Tests:
   `GenerationFinishedTest`, `CreatorPreviewTest`, `FeedGenerationLockTest`, `CreateFeedManualModeTest`.
   Then the feed diff and the three trigger checks.
3. Ability (requirements 10 to 12), custom ability after DCP-020 "Rules for every ability" in the shape
   of `Dicha_Skroutz_Feed_Missing_Data_Abilities` (spec 009). Files:
   `includes/class-dc-skroutz-feed-generation-stats-abilities.php`,
   `includes/class-dc-skroutz-feed-abilities.php`, `includes/class-dc-skroutz-feed.php`, `README.txt`,
   `tests/unit/GenerationStatsAbilitiesTest.php`, and one `require_once` line in each of
   `tests/unit/ProductAbilitiesTest.php`, `RulesAbilitiesTest.php`, `MissingDataAbilitiesTest.php`,
   `AgentSettingChangesTest.php` (they build `custom_definitions()`, which now needs the new class).
   Tests: `GenerationStatsAbilitiesTest` and those four.

4. Averages, max and review follow-ups (requirements 14 to 16; F-UP-010-01, F-UP-010-02). Files:
   `includes/class-dc-skroutz-feed-generation-stats.php`,
   `includes/class-dc-skroutz-feed-generation-stats-abilities.php`, `tests/unit/GenerationStatsTest.php`,
   `tests/unit/GenerationFinishedTest.php` (docblocks only), `tests/unit/GenerationStatsAbilitiesTest.php`,
   and one more `require_once` (the stats class, for `MAX_RUNS`) in each of
   `tests/unit/ProductAbilitiesTest.php`, `RulesAbilitiesTest.php`, `MissingDataAbilitiesTest.php`,
   `AgentSettingChangesTest.php`. Tests: `GenerationStatsTest`, `GenerationFinishedTest`,
   `GenerationStatsAbilitiesTest` and those four.

Requirements 13 and 17 (docs) are the docs-writer's, in the same PR.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations, shared hosting without object cache, 128 MB, one
generation per run (accepted deviation, Spec 005).
- Generation: one `memory_get_usage()`, one `memory_get_peak_usage()`, one `count()` of an id list already in memory, one
  `do_action()` per run. The listener: one `get_option()` of a non-autoloaded row (1 query, or none with
  a warm cache) and one `update_option()` (1 query), about 5 KB serialized (11 KB worst case with
  errors). No loop over products; the store's loops are bounded by `MAX_RUNS` (10) and 3 errors.
  Added time per run under 10 ms; no memory growth worth measuring (one array of 13 scalars).
  Listeners run inside the generation (lock held, its time limit): ours does two option queries;
  `docs/developer.md` tells other listeners to defer slow or external work to Action Scheduler.
- Ability: at most two option reads (`dicha_skroutz_feed_generation_stats`, `dicha_skroutz_feed_last_run`),
  10 rows formatted, plus `aggregate()` over the same at most 10 rows (one pass), output under 5 KB.
  No product query.
- Storefront and other admin requests: two more class files and one `add_action`; no query, no option
  read (the option is not autoloaded and is read only by the listener and the ability).
- Growth: one row, capped at 10 runs, removed on uninstall.
- Orders: not read.
- External calls: 0.
- Memory figures recorded are the memory and the process peak at the start of the run and the process
  peak at its end, so the growth over the boot (performance.md) can be read as `memory_growth_mb`. Under
  Action Scheduler or WP-Cron the same process may have run other work first: when that work reached the
  peak (`memory_peak` ≤ `memory_peak_before`), `memory_growth_mb` is null instead of an overstated number
  (performance finding a). No `memory_reset_peak_usage()`: it would change the meaning of the existing
  log line.

## Security notes
- New surface: one read ability over the Abilities API (REST `wp-abilities/v1`, MCP adapter), only at
  Read only or above, `manage_options` as `permission_callback` and, on 7.2+, `required_capabilities`;
  the template checks the level again at call time and rate-limits 60 reads a minute per user.
- Input: a string with an allowlist pattern and max length, and an integer 1 to 10, validated by the
  schema and clamped in `report()`. No SQL of our own.
- New public action: only PHP code running on the site can fire it, and such code can write options
  anyway. `record()` accepts only the known keys and values, bounded (lengths, 3 errors, 10 rows), so a
  bad payload cannot grow the row or break the ability's output.
- Output: numbers, the feed type, and the file-write error messages, which contain the server path of
  the feed folder. The same users (`manage_options`) see them in WooCommerce → Status → Logs. No
  customer data, no secrets.
- Concurrency: runs of the same feed type never overlap (generation lock). Two different feed types
  finishing within the same few milliseconds could each read the list before the other writes, and one
  row would be lost. No lock is added for it (Theo, answer 3): it loses a statistic, never feed data.
- Human-only, as before: starting a generation, product fields, settings outside `update-setting`, the
  access level.

## AI abilities (MCP)
- Common five: no change (Theo, answer 5). No registry entry: the option is data, not a setting.
- New `get-generation-stats`: read only, level `read`, `manage_options`, annotations `readonly` and
  `idempotent`. Input and output: requirements 7 and 10. Answers "how long does the feed take, how much
  memory does it use, how many products went in, did the last runs succeed, what started them".
- No write ability: there is nothing to change; a generation never starts from an ability (spec 005).

## Browser check
Not needed: there is no screen. The access level for the registration check is set by a person on
Digital Challenge → AI assistant and put back afterwards.

## Open questions
None left. The draft's five questions are answered below.

## Decisions (Theo, 2026-12-03)
1. Yes: the stored row also has `feed_type`, `memory_start`, `products_queried` and up to 3 file-write
   `errors` (and `memory_peak_before`, performance finding a).
2. The 10 runs are shared by all feed types (one option); `feed_type` is in every row and the ability
   filters by it.
3. Accepted: no lock for two feed types finishing at the same moment. One statistic may be lost, never
   feed data.
4. No `== Filters ==` section in `README.txt`: only the "Dev:" changelog line and `docs/developer.md`;
   Theo adds the action to the ClickUp developer page.
5. `get-status` and `get-last-errors` stay unchanged.

Everything goes in this same PR. The three minor findings of the performance-reviewer (spec mode,
PASS) are accepted and written into the spec: a) `memory_peak_before` and a null `memory_growth_mb`
(requirements 1, 4, 7, Interfaces, Tests); b) the sentence for listeners in `docs/developer.md`
(requirement 13); c) "Orders: not read." and "External calls: 0." in the Performance budget.

## Follow-ups
Next: [F-UP-010-05]

Next spec: 011 `list-setting-values`, after this one is merged.
