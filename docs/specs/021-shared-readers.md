# Spec 021: One reader for the last run, the lock, the feed codes and the feed paths

Status: approved (Theo, 2026-12-15) · Size: M (part 3 of 5 of an L) · Depends on: none (`dev` at `c623891`, 019 #27 and 020 #30 merged) · Branch: chore/021-shared-readers

Plan: `docs/decisions.md` → "Specs 019 to 023, removing duplicated code" (row 021, bullet "021.", bullet "Date format").
022 does not touch these files; 023 waits for this spec (it reuses the readers below).

The plan's references were checked on `189f0e0`; re-checked on `c623891`: every one is unchanged (020 did not touch
these lines). Not in the plan, found now and in scope: `agent-status:178` (the `feed_stale` rule of `get-last-errors`,
already the monitor's), `agent-status:218` (`timed_out_by_scheduler` reads the last run), `agent-status:558-564`,
`file-name:164`, `file-status:38,72`, `folder:239`, `paths:120` (feed file paths), `explainer:376,379` (two messages
copied from the feed code table), `activator:16-18` (activation loads `file-name` without `load_dependencies()`).

## Goal
Nothing changes for the shop owner, in the feed or in the settings page. Behind the screen, one small class reads the
time of the last generation and decides when the feed is stale (today nine copies in eight files), the lock helpers live
in the lock class (three copies), one table maps the creator's error codes to the AI reason codes (three copies), and
the feed file path and URL are built in one place each. Where the copies had drifted, every reader now follows one rule:
a stored value that is not a positive Unix time (the `d/m/Y H:i:s` text of 1.0.x, `0`, a negative number) means "never
generated", never 1970 (requirement 6).

## Out of scope
- Any change of the feed XML, public hooks and their arguments, option names, meta keys, Greek feed values or Greek
  `WP_Error` messages (AGENTS.md → Repo-specific notes).
- The creator: it keeps writing `dicha_skroutz_feed_last_run` (`creator:1645`) and building its own feed paths
  (`creator:1574,1589`); spec 023 moves those.
- The date format of `get-status` and `get-last-errors` (`...Z`, decided 2026-12-15, docs/decisions.md → "Date format").
- `Folder` methods that receive the folder as an argument from the creator (`refresh_old_file()`, `link_to_private()`,
  ...), and `folder:348` (age of temp files, a different rule that also uses `STALE_AFTER`).
- The admin-post handlers of `admin/class-dc-skroutz-feed-url-settings.php` (they keep calling
  `Folder::generation_running()`, which delegates).

## External API facts
None: no external service is called.

## Requirements
1. Two new files, each loaded by one `require_once` in `Dicha_Skroutz_Feed::load_dependencies()` right after the
   `file-status` line (87) and by `tests/bootstrap.php`: `includes/class-dc-skroutz-feed-last-run.php`
   (`Dicha_Skroutz_Feed_Last_Run`) and `includes/class-dc-skroutz-feed-feed-codes.php` (`Dicha_Skroutz_Feed_Feed_Codes`).
   Both static, no state. `Dicha_Skroutz_Feed_Activator::activate()` also requires the last-run file before
   `File_Name::on_activation()` (activation runs without `load_dependencies()`).
2. `Last_Run::time()` is the only reader of `dicha_skroutz_feed_last_run` in `includes/` and `admin/` (the creator's writer
   stays): a positive Unix time when the stored value `is_numeric()` and its `(int)` is above 0, otherwise `null`.
3. `Last_Run::max_hours()` is the only call of the filter `dicha_skroutz_feed_max_hours_before_alert`: same single
   argument (`4`, an int), result cast to float. `Last_Run::is_stale( $now )` is the only staleness rule: `false` when
   `time()` is null, else `$now - time() > floor( max_hours() * HOUR_IN_SECONDS )` (the monitor's rule).
4. Readers switched, private copies deleted: `Monitor::check_feed_generation_status()` (returns when `time()` is null,
   else alerts on `is_stale( time() )`; private `get_max_seconds_allowed_not_generated()` deleted),
   `Monitor::get_last_run_display_time()` (keeps its name and signature, returns `Last_Run::display()`),
   `Agent_Status` (`details()`, `feed_errors()`, `failed_job_item()`, `check_feed_file()`, `check_feed_fresh()`; private
   `last_run()` and `max_hours()` deleted; its private `iso()` with `Z` stays), `Schedule_Fields:219`,
   `File_Name::on_activation()` (`Last_Run::recorded()`), and the ISO readers `Product_Entry` (private
   `last_generation()` deleted), `Missing_Data:166,184`, `Product_Explainer:112,135`, `Generation_Stats:113,121`, which use
   `Last_Run::iso()` (`gmdate( 'c' )`, `+00:00`) and `Last_Run::time()`.
5. `Last_Run::display()` returns what `get_last_run_display_time()` returns today: for a `time()`, the site's local time
   `d/m/Y H:i:s` plus ` UTC+<gmt_offset>` (built with `gmdate()`; WordPress sets PHP's default timezone to UTC, so the
   result equals today's `date()`); a stored non-numeric, non-empty string (the 1.0.x text) as it is; otherwise `''`
   (the settings page prints "Never").
6. Drifts, the winning behaviour (requirement 2's rule) and what visibly changes (each has a `regression` test):
   - **D1, the 1.0.x text** (`15/12/2024 10:00:00`, written by 1.0.x until the next generation): `preview-product-entry`
     and `explain-product` `last_generation`, and `find-products-missing-data` `last_generation`, become `null` (today
     `1970-01-01T00:00:15+00:00`); `explain-product` `changed_since_last_generation` becomes `false` (today `true` for
     every product). `get-status`, `get-last-errors`, `get-generation-stats`, the monitor and the settings page already
     read it as never or show it as is: unchanged.
   - **D2, `0` or a negative number** (never written by the plugin; only by hand or another tool): `get-status`
     `last_run` becomes `null` (today `1970-01-01T00:00:00Z`), check `feed_file` without a file becomes `attention`
     "never generated" (today `error` "generated before, file missing"), `feed_fresh` says "never generated" (state
     `attention` both times), `get-last-errors` area `feed` gives no `feed_missing` / `feed_stale` (today both);
     `get-generation-stats` `last_generation` becomes `null` (today `1970-01-01T00:00:00+00:00`); the monitor sends no
     alert (today one every 24 hours), as when the option is absent; for a negative number the settings page shows
     "Never" (today a 1969 date).
   - **D3, staleness**: `check_feed_fresh()` used `age <= hours * 3600` without `floor`, the monitor and `feed_errors()`
     `age > floor( hours * 3600 )`. For whole-second ages the two are the same test (an integer is greater than `x` exactly
     when it is greater than `floor( x )`), so nothing visible changes; the test pins the boundary.
   - `Last_Run::recorded()` (`false !== get_option( ..., false )`, any stored value, the 1.0.x text and `0` included) keeps
     `file-name:158` exactly as it is: no drift.
7. `Dicha_Skroutz_Feed_Generation_Lock` gets the lock helpers as statics: `option_name()` (the constructor uses it),
   `read_time()`, `is_stale()` (age `>=` `STALE_AFTER`, the rule all three copies use) and `any_running()`.
   `Folder::generation_running()` keeps its name and returns `any_running( time() )`; `Agent_Status` reads the lock through
   `read_time( 'skroutz' )` (its per-instance cache stays) and `is_stale()`; its private `lock_is_stale()` is deleted;
   `acquire()` keeps its own raw read (the compare-and-swap needs the exact stored token) and tests it with `is_stale()`.
   No drift: an empty stored value is stale for `acquire()` and `any_running()` and "no lock" for `read_time()`, as today.
8. `Feed_Codes` holds the one table feed code → reason code, English message, missing-data field (today
   `product-entry:229-241`, `missing-data:50-54`, `explainer:328-332`, and the two copied messages `explainer:376,379`).
   `Product_Entry::skipped_item()` uses `reason()`, `Missing_Data` uses `missing_field()`, `Product_Explainer::reason()`
   uses `feed_code_of()`, and `code_message()` falls back to `message_of()` after its own list (its `backorder_excluded`
   and `variation_out_of_stock` lines are deleted). Only if Q1 = yes: `Product_Entry::feed_code_reason()` and
   `Missing_Data::FEED_CODES` are deleted (no caller outside the plugin, see Q1); if no, both stay as one-line delegates.
   No drift: the explainer's three-entry map is the reverse of three table rows, and no reason code the explainer builds
   from a check is in any other row, so every `feed_code`, `code` and `message` stays the same.
9. `Paths::feed_file_path( $name )` is the one builder of a path in the feed folder (`get_default_feed_filepath() . $name
   . '.xml'`): `paths:120`, `agent-status:558-564`, `file-name:164`, `file-status:38,72`, `folder:239`.
   `get_default_xml_file_url()` returns `get_xml_file_url( get_feed_filename() )`: the same string.
10. Pure refactor: the feed scenario suite exits 0 with the same totals as at the merge base (115 pass / 0 fail at 020's
    merge), `composer test`, `composer analyse` and the security sniffs on the changed files are green.

## Interfaces
`includes/class-dc-skroutz-feed-last-run.php` → `Dicha_Skroutz_Feed_Last_Run` (static):
- `const OPTION = 'dicha_skroutz_feed_last_run'`
- `public static function time(): ?int`: `1797342229` (UTC Unix time of the last successful file write), `null` when never
  (option absent, `''`, `'0'`, negative, the 1.0.x text).
- `public static function recorded(): bool`: the option exists with any value.
- `public static function iso(): ?string`: `"2026-12-15T13:43:49+00:00"` (`gmdate( 'c', time() )`), `null` when never.
- `public static function display(): string`: `"15/12/2026 15:43:49 UTC+2"`, the 1.0.x text as stored, or `""`.
- `public static function max_hours(): float`: `4.0` unless filtered.
- `public static function is_stale( int $now ): bool`: requirement 3.

`includes/class-dc-skroutz-feed-feed-codes.php` → `Dicha_Skroutz_Feed_Feed_Codes` (static), one private constant table
of the 11 rows of `product-entry:229-241` with a third column, the missing-data field (`'30'` → `price`, `'40'` →
`image`, `'50'` → `category`, `null` for the others):
- `public static function reason( string $feed_code ): array`, e.g. `{ "code": "no_image", "message": "The product has no
  image." }`: `code` the reason code of the contract, `message` English for the agent; an unknown feed code gives
  `{ "code": "node_error", "message": "" }` (the caller then uses the `WP_Error` message, as today).
- `public static function feed_code_of( string $reason_code ): ?string`: `"10-2"` for `backorder_excluded`, `null` for a
  code that is in no row (e.g. `out_of_stock`, `not_published`).
- `public static function message_of( string $reason_code ): ?string`: the row's message, `null` when in no row.
- `public static function missing_field( string $feed_code ): ?string`: `"image"` for `'40'`, `null` for `'10-1'`.

`includes/class-dc-skroutz-feed-generation-lock.php` → `Dicha_Skroutz_Feed_Generation_Lock`, constants unchanged, new:
- `public static function option_name( string $feed_type ): string`: `OPTION_PREFIX . sanitize_key( $feed_type )`.
- `public static function read_time( string $feed_type ): ?int`: one prepared `SELECT option_value` (fresh, not cached);
  `1797342229` (the time part of the token), `null` when no row or an empty value.
- `public static function is_stale( int $lock_time, int $now ): bool`: `$now - $lock_time >= STALE_AFTER`.
- `public static function any_running( int $now ): bool`: the prepared `LIKE` query of `folder:312-317` over every feed
  type; true when one value is not stale (an empty value counts as `0`).

`includes/class-dc-skroutz-feed-paths.php` → new `public static function feed_file_path( string $name ): string`
(`$name` without `.xml`). Unchanged signatures: `Monitor::get_last_run_display_time()`, `Folder::generation_running()`,
`Paths::get_default_xml_file_url()`, every `Agent_Status`, `Product_Entry`, `Missing_Data`, `Product_Explainer` and
`Generation_Stats` public method. Deleted (private): `Agent_Status::last_run()`, `max_hours()`, `lock_is_stale()`,
`Product_Entry::last_generation()`, `Monitor::get_max_seconds_allowed_not_generated()`. Deleted only if Q1 = yes:
`Product_Entry::feed_code_reason()`, `Missing_Data::FEED_CODES`.

No new option, table, hook, Action Scheduler action, setting, screen text or notice. The filter
`dicha_skroutz_feed_upload_folder` runs a few more times per `get-status` call (one per built path, as other paths do).

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | data, regression | `LastRunTest` (new), `AgentStatusFeedTest` (new); `FileNameTest`, `AgentStatusFailedJobsTest` unchanged, must stay green |
| 2 | regression | `ProductEntryTest`, `MissingDataTest`, `ProductExplainerTest`, `GenerationStatsTest` (one test each) |
| 3 | logic | `FeedCodesTest` (new); `ProductEntryTest`, `ProductExplainerTest`, `MissingDataTest`, `MissingDataAbilitiesTest` must stay green |
| 4 | none (moved code, no drift: the existing tests cover the stale rule, `any_running()` and the paths) | `FeedGenerationLockTest`, `FeedFolderTest`, `FileStatusTest`, `FileNameTest`, `AgentStatusFailedJobsTest`, `AgentStatusFeedTest` unchanged, must stay green |

- `LastRunTest`: `data` (what 1.0.x sites store): `time()` is `null` for `15/12/2024 10:00:00`, `recorded()` is true for
  it. `regression` D2: `time()` is `null` for `'0'`, `0`, `'-5'`, `''` and an absent option, an int for `'1797342229'` and
  `1797342229`; `iso()` is `gmdate( 'c', ... )` or `null`. `regression` D3: with the filter returning `1.5`, `is_stale()`
  is false at `$now = time + 5400` and true at `+ 5401`; with `0.0005` (1.8 s, floor 1) false at `+ 1`, true at `+ 2`;
  false when never generated. The test defines `HOUR_IN_SECONDS` when missing (the bootstrap does not).
- `AgentStatusFeedTest`, `regression` D2: last run `'0'`, no feed file: `feed_errors( 0 )` is `[]`, the `feed_file` check
  (through `ReflectionMethod`, like `AgentStatusFailedJobsTest`) has state `attention`. No assertion on message texts.
- Task 2, `regression` D1, each with the stored value `15/12/2024 10:00:00`: `ProductEntryTest` `for_product()`
  `last_generation` is `null`; `MissingDataTest` scan `last_generation` is `null`; `ProductExplainerTest`
  `changed_since_last_generation` is `false` for a product modified at `1800000000`. `GenerationStatsTest`, D2: `'0'`
  gives `last_generation` `null`.
- `FeedCodesTest`, `logic` (why a product does not reach Skroutz, as the agent is told): `ProductEntryTest::test_feed_code_table`
  moves here unchanged except the call (`Feed_Codes::reason()`; only if Q1 = yes, else it stays where it is); new:
  `feed_code_of()` gives `10-1`, `10-2`, `10-4` for the explainer's three codes and `null` for every value of
  `Product_Explainer::CHECK_CODES` that is in no row, `out_of_stock`, `excluded_by_query_filter`; `missing_field()` maps
  `30`, `40`, `50` and gives `null` for `10-1`.

test-engineer: no. Nothing new is computed: code moves into shared readers, the drifts are pinned by regression tests the
implementer writes after the code, and the feed suite proves the output.

## Acceptance criteria
- [ ] Req. 1 to 4: `git grep -n "dicha_skroutz_feed_last_run" -- admin includes` lists only `class-dc-skroutz-feed-last-run.php`
      and `creator:1645`; `git grep -n "max_hours_before_alert'" -- admin includes` lists only the last-run file
      (code-reviewer); `LastRunTest`, `FileNameTest`.
- [ ] Req. 5: manual QA step 2 (the settings page string is the same before and after).
- [ ] Req. 6: `LastRunTest`, `AgentStatusFeedTest`, the task 2 regressions; manual QA step 3.
- [ ] Req. 7: `git grep -n "OPTION_PREFIX\|STALE_AFTER" -- admin includes` lists only the lock file and `folder:348`;
      `FeedGenerationLockTest`, `FeedFolderTest` green.
- [ ] Req. 8: `git grep -n "variation_data_error\|'no_image'" -- admin includes` lists only the feed-codes file;
      `FeedCodesTest`, `ProductExplainerTest`, `MissingDataTest` green.
- [ ] Req. 9: `git grep -n "wp_upload_dir()\['baseurl'\]" -- admin includes` lists only `get_xml_file_url()`;
      `git grep -nE "get_default_feed_filepath\(\) \. .*'\.xml'" -- includes` lists nothing; `FileStatusTest`,
      `AgentStatusFailedJobsTest` green; manual QA step 2.
- [ ] Req. 10: manual QA steps 1 and 4; `composer test`, `composer analyse`, `composer lint:security -- <changed files>`.

## Tasks
1. **The last-run reader and its status readers** (req. 1 to 3, 4 without the ISO readers, 5, 6). Create
   `Dicha_Skroutz_Feed_Last_Run`; switch the monitor, `Agent_Status`, `Schedule_Fields`, `File_Name`; the activator's
   `require_once`; the last-run `require_once` after line 87 of `load_dependencies()` (touch no other line) and in
   `tests/bootstrap.php`. Files:
   `includes/class-dc-skroutz-feed-last-run.php` (new), `includes/class-dc-skroutz-feed-monitor.php`,
   `includes/class-dc-skroutz-feed-agent-status.php`, `admin/class-dc-skroutz-feed-schedule-fields.php`,
   `includes/class-dc-skroutz-feed-file-name.php`, `includes/class-dc-skroutz-feed-activator.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/bootstrap.php`, `tests/unit/LastRunTest.php` (new),
   `tests/unit/AgentStatusFeedTest.php` (new). Tests: `LastRunTest`, `AgentStatusFeedTest`, `FileNameTest`,
   `AgentStatusFailedJobsTest`.
2. **The ISO readers** (req. 4, 6 D1). `Product_Entry`, `Missing_Data`, `Product_Explainer` (lines 112 and 135 only),
   `Generation_Stats` read through `Last_Run`. Files: `includes/class-dc-skroutz-feed-product-entry.php`,
   `includes/class-dc-skroutz-feed-missing-data.php`, `includes/class-dc-skroutz-feed-product-explainer.php`,
   `includes/class-dc-skroutz-feed-generation-stats.php` and their four test files. Tests: `ProductEntryTest`,
   `MissingDataTest`, `ProductExplainerTest`, `GenerationStatsTest`.
3. **One feed code table** (req. 8). Create `Dicha_Skroutz_Feed_Feed_Codes`, its `require_once` right after the last-run
   line in `load_dependencies()` and in `tests/bootstrap.php`; switch the three readers; delete per Q1. Files:
   `includes/class-dc-skroutz-feed-feed-codes.php` (new), `includes/class-dc-skroutz-feed.php`, `tests/bootstrap.php`,
   `includes/class-dc-skroutz-feed-product-entry.php`, `includes/class-dc-skroutz-feed-missing-data.php`,
   `includes/class-dc-skroutz-feed-product-explainer.php` (`reason()` and `code_message()` only),
   `tests/unit/FeedCodesTest.php` (new), `tests/unit/ProductEntryTest.php` (only if Q1 = yes: the moved test). Tests:
   `FeedCodesTest`, `ProductEntryTest`, `ProductExplainerTest`, `MissingDataTest`, `MissingDataAbilitiesTest`.
4. **Lock helpers and feed paths** (req. 7, 9). Statics of `Generation_Lock`, `Folder::generation_running()` delegates,
   `Agent_Status` lock reads, `Paths::feed_file_path()` and its callers. A test file that reaches the lock read requires
   the lock file. Files: `includes/class-dc-skroutz-feed-generation-lock.php`, `includes/class-dc-skroutz-feed-folder.php`,
   `includes/class-dc-skroutz-feed-agent-status.php`, `includes/class-dc-skroutz-feed-paths.php`,
   `includes/class-dc-skroutz-feed-file-name.php`, `includes/class-dc-skroutz-feed-file-status.php`. Tests:
   `FeedGenerationLockTest`, `FeedFolderTest`, `FileStatusTest`, `FileNameTest`, `AgentStatusFailedJobsTest`,
   `AgentStatusFeedTest`.

Docs (docs-writer, same PR): `docs/developer.md` map rows for `Last_Run` and `Feed_Codes`, the rows of the lock (line
14: the statics), `Paths` (26: `feed_file_path()`), `Folder` (28: `generation_running()` delegates), monitor (33),
`Product_Entry` (35: no `feed_code_reason()` if Q1 = yes), lines 140 and 164 (the readers), a "Behaviour changes" bullet
for D1 and D2; `docs/support-agent.md` lines 418 and 542 (`last_run` that is not a positive time, the 1.0.x text or `0`,
reads as never: `null`); `docs/user-guide.md` unchanged (no screen changes).

## WooCommerce compatibility
- HPOS: no order is touched.
- Block checkout: not affected (status readers and AI answers only); the declarations stay as they are.

## Performance budget
Scale: none — single option reads and the existing lock query (one indexed `option_name` lookup or prefix `LIKE`); no
loop over products, no job, no new query.

## Security notes
No new entry point, form, AJAX action, route, cron job or secret. The two prepared lock queries move unchanged into
`Generation_Lock` (`$wpdb->prepare()`, `esc_like()` for the prefix, the `phpcs:ignore` with its reason moves with the
`LIKE` query). The admin-post handlers that call `Folder::generation_running()` are not edited and keep `manage_options`
and their nonce. No ability changes level, capability or rate limit.

## AI abilities (MCP)
No new ability, check, area or registry entry; every input and output schema is unchanged. Answers that now flow through
the new readers, same keys and types: `get-status` (`details.last_run`, `max_hours_before_alert`, `generation_running`,
`feed_url`; checks `feed_file`, `feed_fresh`, `generation_running`, `feed_url`), `get-last-errors` (areas `feed`:
`feed_missing`, `feed_stale`; `jobs`: `timed_out_by_scheduler`), `explain-product` and `preview-product-entry`
(`last_generation`, `changed_since_last_generation`, `reasons[].feed_code`, `skipped[].errors[]`),
`find-products-missing-data` (`last_generation`, `problems[].feed_code`), `get-generation-stats` (`last_generation`).
Values change only in the cases D1 and D2 of requirement 6. Dates keep their format: `...Z` in `get-status` /
`get-last-errors`, `+00:00` in the custom abilities (docs/decisions.md → "Date format").

## Browser check
Not needed: no screen changes (kickoff, Theo 2026-12-15: browser steps go to the manual QA list). Manual QA, on the
local site from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed (AGENTS.md → Feed
scenario suite). Products: simple 370 "Eames Plastic Side Chair", variation 786 of variable 784 (checked 2026-12-15;
`dicha_skroutz_feed_last_run` was `1797342229`). No AI access level needed; nothing is written (step 3 answers the option
in memory with `pre_option_*`).
1. (merge base) Plugin folder clean, at `git merge-base HEAD origin/dev` (`git checkout --detach <that commit>`): the
   suite `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down the
   totals and exit code (0 expected). Then into `"$TEMP/021-before.json"`:
   `php wp-cli eval '$s = new Dicha_Skroutz_Feed_Agent_Status(); echo wp_json_encode( [ $s->details(), $s->checks(), $s->feed_errors( 0 ), ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 370 ), ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 786 ), ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( "", 10 ), Dicha_Skroutz_Feed_Monitor::get_last_run_display_time(), Dicha_Skroutz_Feed_Paths::get_default_xml_file_url(), Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url(), Dicha_Skroutz_Feed_Folder::generation_running() ] );'`.
   Back to the branch: `git checkout chore/021-shared-readers`.
2. On the branch, the same command into `"$TEMP/021-after.json"`: equal to the "before" file except `computed_at` and the
   minutes or hours in the `feed_fresh` message (time passed between the runs).
3. On the branch, D1 and D2 without writing:
   `php wp-cli eval 'add_filter( "pre_option_dicha_skroutz_feed_last_run", fn() => "15/12/2024 10:00:00" ); $e = ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 370 ); echo wp_json_encode( [ $e["last_generation"], $e["changed_since_last_generation"], Dicha_Skroutz_Feed_Monitor::get_last_run_display_time() ] );'`
   prints `[null,false,"15\/12\/2024 10:00:00"]`; the same with `fn() => "0"` and
   `echo wp_json_encode( ( new Dicha_Skroutz_Feed_Agent_Status() )->details()["last_run"] );` prints `null`.
4. On the branch, the suite again: exit 0 and the same totals as step 1. Write both results in the PR; delete the two
   JSON files.

## Open questions
1. Delete `Product_Entry::feed_code_reason()` and `Missing_Data::FEED_CODES` (public, but internal since specs 006 and
   009), or keep them as one-line delegates? Recommended: delete. Neither is a hook, `docs/developer.md` lists them only as
   internals, and no other code on the local site calls them (grep of `wp-content/plugins`, `themes`, `mu-plugins` outside
   this plugin, 2026-12-15; GitHub code search returned nothing, not conclusive). Keeping them leaves two names for one
   table. Only the deletions, the move of `test_feed_code_table` and the developer.md note on line 35 depend on it.
   **Answer (Theo, 2026-12-15): yes, delete them (as recommended).**

## Follow-ups

None open. F-UP-021-01 to 03 (trivial) fixed in 8f9857f at Theo's request (2026-12-15).

Next: [F-UP-021-04]
