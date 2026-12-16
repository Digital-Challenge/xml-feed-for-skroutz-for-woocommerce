# Spec 023: The last copies: read ability block, token schema, log level, cache priming, meta keys, the creator's file path

Status: approved (Theo, 2026-12-15) · Size: M (part 5 of 5 of an L) · Depends on: 019 (#27), 020 (#30), 021 (#31), 022 (#32), all merged; `dev` at `c5c3802` · Branch: chore/023-dedupe-remaining

Plan: `docs/decisions.md` → "Specs 019 to 023, removing duplicated code" (row 023, bullet "023.", the constraints paragraph).

The plan's references were checked on `189f0e0`; re-checked on `c5c3802`:
- Read definitions: `product-abilities:48-49, 71-72` (explain-product) and `:76-77, 94-95` (preview-product-entry),
  `rules-abilities:34-35, 77-78`, `missing-data-abilities:41-42, 140-141`, `generation-stats-abilities:44-45, 124-125`,
  `setting-values-abilities:56-57, 117-118`: six definitions in the five classes (the plan said five). `can_read()` is
  `product-abilities:106-108`.
- `preview_token`: `product-field-abilities:110-113` (unchanged); the contract's copy is `dc-common-abilities.json:199`.
- Log level: `creator:231` (plan 224), `:247` (240), `:1363` (1409); `schedule-fields:185`; `agent-status:89`, `:395` (397).
  The warn copies: `creator:231-236` (in `heartbeat()`), `:247-252` (in `log_generation_refused()`). Found now, in scope:
  `monitor:235` reads the option without a default (same result, requirement 3).
- Priming: `product-entry:300-327` (`prime_caches()`, plan 345-364), called at `:109`, constant `PRIME_CHUNK` `:27`;
  `scan-window:174-207` (`prime()`).
- Meta keys: `creator:1140` (plan 1171), `data-helper:366` EAN (plan 361), `:403` price (plan 398), `product-checks:172`
  (price). Found now, in scope: `data-helper:43`, the default key of the filter `dicha_skroutz_feed_availability_meta_key`.
- Creator: feed path `:1574, 1589-1590`, last-run write `:1645`.

## Goal
Nothing changes for the shop owner, in the feed, on the settings page or in what an AI agent gets. Behind the screen the
last copies of the series go: the six read abilities take their access block from one method, the token field of
`update-product-fields` comes from the shared DC contract instead of a retyped copy, the log level is read in one place
and written through one logging method, explain/preview and the missing-data scan prime their caches through one helper,
the feed code reads the Skroutz meta keys from the constants of spec 019, and the creator builds its file path and writes
the last-run time through the helpers of spec 021.

## Out of scope
- Any change of the feed XML, public hooks and their arguments, option names, meta keys, Greek feed values, Greek
  `WP_Error` messages, or what the abilities accept and return (schemas, levels, permissions).
- DC pattern code, never edited: `Dicha_Skroutz_Feed_Abilities` (`can_manage()`, `contract()`), `dc-common-abilities.json`,
  `Dicha_Skroutz_Feed_Agent_Access` (its own `wc_get_logger()->warning()` at `agent-access:424`), the change log.
- The output schema of `update-product-fields` (`preview_token` `:135`, `expires_in` `:136`): the contract's
  `update-setting` output gives `expires_in` a description, so reading it would change the schema an agent sees.
- The filter `dicha_skroutz_feed_custom_availability` (`data-helper:727`): a public hook whose name is the same string as
  the meta key; it stays a literal.
- The other logger calls of `write_logs()` (`creator:1375-1395`) and of the monitor (`:236-244`): their sources
  (`-<HHMM>`, `-generation-alert`) and levels stay; only their read of the log level changes.
- The zip entry name `creator:1612` (`get_base_feed_filename() . '.xml'`): a name inside the zip, not a path.
- **Found while re-checking, not changed here:** `product-checks:172` casts the Skroutz price meta to float before
  `max( 0.0, ... )`; `data-helper:403` and `creator:1140` call `max( 0.0, <meta string> )`. Equal for every number the
  product screen stores; for a non-numeric text written by an import the explainer's price and the feed's may differ.
  Making them agree changes the feed or the explainer, so it is not part of a pure refactor (Theo decides on a `fix:`).

## External API facts
None: no external service is called.

## Requirements
1. **One read access block.** `Dicha_Skroutz_Feed_Product_Abilities::read_access()` returns the four keys `level`,
   `readonly`, `permission`, `capabilities` (Interfaces). The six read definitions (`explain-product`,
   `preview-product-entry`, `get-skroutz-feed-rules`, `find-products-missing-data`, `get-generation-stats`,
   `list-setting-values`) take these four keys only from it (`[ ...own keys ] + Dicha_Skroutz_Feed_Product_Abilities::read_access()`)
   and write none of them themselves. `can_read()` stays the one permission callback; the template's `can_manage()` is
   not touched. Every definition has the same values for the four keys as today, so `args()` builds the same arguments.
2. **Token schema from the contract.** The `preview_token` property of the `update-product-fields` input schema is
   `Dicha_Skroutz_Feed_Abilities::contract()['abilities']['update-setting']['input_schema']['properties']['preview_token']`,
   or `[ 'type' => 'string' ]` when the contract has no such entry (the template reads the token from the input, and the
   input schema refuses unknown properties, so the property must exist). Today's value is exactly the contract's: the
   input schema stays the same.
3. **One log level reader, one logging method.** New static class `Dicha_Skroutz_Feed_Log`
   (`includes/class-dc-skroutz-feed-log.php`), loaded by one `require_once` right after the brands line (92) of
   `Dicha_Skroutz_Feed::load_dependencies()` and by `tests/bootstrap.php`. `level()` is the only `get_option()` of
   `dicha_skroutz_feed_log_level` in `admin/` and `includes/`: default `minimal` (this plugin's default; the standard keeps
   it for existing plugins), any stored string as it is. `log()` is the logging method of `docs/standards/wordpress-plugin.md`
   → Background work, logging, CLI, with that default. Callers:
   - `Creator::heartbeat()` and `log_generation_refused()` call `Log::log( <today's message>, 'warning' )`: same message,
     source `xml-feed-for-skroutz-for-woocommerce`, level `warning`, nothing with `disabled`.
   - `Creator::write_logs()` reads `Log::level()` once; `Schedule_Fields::dicha_skroutz_feed_log_level_callback()`,
     `Agent_Status::details()` (`log_level`) and `check_log_level()` read `Log::level()`; the monitor (`:235`) logs when
     `'disabled' !== Log::level()` (today it reads without a default: the same result for every stored value, since only
     `disabled` stops it).
4. **One cache-priming helper.** `Product_Entry::for_product()` primes through
   `( new Dicha_Skroutz_Feed_Scan_Window() )->prime( [ <root id> ], $children )`. Its private `prime_caches()` and the
   constant `PRIME_CHUNK` are deleted (no caller outside the class: grep of the local site's `plugins`, `themes`,
   `mu-plugins`, 2026-12-15). Its own priming of the images goes too: `image_sizes()` primes the same ids with the same
   arguments right after. The ids passed to `Node_Warnings::image_sizes()` are `prime()`'s result followed by the root's
   `get_image_id()` and `get_gallery_image_ids()` (the getters the feed reads, `data-helper:218, 239`), unique, above 0, in
   that order (Q1 = no: the explainer explains the feed). They hold every id today's `prime_caches()` returns, so the
   image warnings stay exactly as today; an extra id (the stored image, only where a plugin filters the getters) is read
   for its size and matches no node.
5. **Meta keys from `Product_Fields`.** `creator:1140`, `data-helper:403` and `product-checks:172` read
   `Dicha_Skroutz_Feed_Product_Fields::PRICE_META`, `data-helper:366` reads `EAN_META`, and
   `Data_Helper::availability_meta_key()` passes `AVAILABILITY_META` as the default value of its filter (same filter name,
   same two arguments). The same strings, so the same meta is read.
6. **The creator's file path and last run.** `saveXML()` builds `$filename_with_path` as
   `Dicha_Skroutz_Feed_Paths::feed_file_path( Dicha_Skroutz_Feed_Paths::get_feed_filename( $this->feed_type ) )`, the same
   string as today's `get_default_feed_filepath() . get_feed_filename() . '.xml'`; `$xml_location_path` stays for the
   folder calls (`mkdir`, `protect()`, `remove_stale_temp_files()`, `refresh_old_file()`). New
   `Dicha_Skroutz_Feed_Last_Run::record( int $time )` is the only writer of `dicha_skroutz_feed_last_run`:
   `update_option( OPTION, $time, false )`, what `creator:1645` writes today (Unix time in UTC, autoload off). The creator
   calls `Last_Run::record( time() )` at the same place (`current_time( 'timestamp', true )` is `time()`).
7. **Pure refactor.** The feed scenario suite exits 0 with the same totals as at the merge base (115 passed / 0 failed on
   `dev` at `c5c3802`); `composer test`, `composer analyse` and `composer lint:security -- <changed PHP files>` are green.

## Interfaces
`includes/ai/class-dc-skroutz-feed-product-abilities.php` → `Dicha_Skroutz_Feed_Product_Abilities`, new:
- `public static function read_access(): array`, `@return array{level: string, readonly: bool, permission: array{0: string, 1: string}, capabilities: string[]}`:
  `{ "level": "read", "readonly": true, "permission": [ "Dicha_Skroutz_Feed_Product_Abilities", "can_read" ], "capabilities": [ "manage_options" ] }`:
  `level` the access level the template checks; `readonly` the annotation (also `idempotent`); `permission` the
  `permission_callback`; `capabilities` `[ Dicha_Skroutz_Feed_Settings::CAPABILITY ]`, the `required_capabilities` on
  WordPress 7.2+. Never empty. `can_read()` and `definitions()` keep their signatures.

`includes/ai/class-dc-skroutz-feed-product-field-abilities.php` → `Dicha_Skroutz_Feed_Product_Field_Abilities`: public
methods unchanged; new private static `token_schema(): array`, e.g. `{ "type": "string", "description": "Leave out (or
empty) to get a preview. ..." }` (the contract's entry as it is), `{ "type": "string" }` without it.

`includes/class-dc-skroutz-feed-log.php` → `Dicha_Skroutz_Feed_Log` (static, no state, file under 60 lines):
- `const OPTION = 'dicha_skroutz_feed_log_level'`, `const DEFAULT_LEVEL = 'minimal'`.
- `public static function level(): string`: `"minimal"`, `"disabled"` or `"full"` as stored (`(string) get_option( OPTION,
  DEFAULT_LEVEL )`); `"minimal"` when the option is absent; any other stored string returned unchanged (get-status shows
  what is stored, as today).
- `public static function log( string $message, string $level = 'info', string $needs = 'minimal' ): void`: writes
  `wc_get_logger()->log( $level, $message, [ 'source' => DICHA_SKROUTZ_FEED_SLUG ] )`, nothing when `level()` is
  `disabled`, when `$needs` is `full` and `level()` is not `full`, or when `wc_get_logger()` does not exist.

`includes/class-dc-skroutz-feed-last-run.php` → `Dicha_Skroutz_Feed_Last_Run`, new
`public static function record( int $time ): void`. Stored: option `dicha_skroutz_feed_last_run` = `1797342229` (Unix time
in UTC of the last successful file write; WordPress keeps it as the text `"1797342229"`), autoload off. Readers unchanged.

`includes/class-dc-skroutz-feed-product-entry.php` → `Dicha_Skroutz_Feed_Product_Entry`: `for_product()` unchanged;
deleted: private `prime_caches()`, `const PRIME_CHUNK`. `includes/class-dc-skroutz-feed-scan-window.php` →
`Scan_Window::prime( array $product_ids, array $child_ids ): array` unchanged (e.g. `[ 50, 53, 51, 52 ]`: unique image ids
above 0, the thumbnails of the products and variations first, then the gallery images; `[]` when none); its docblock
names its two callers.

`Data_Helper::availability_meta_key()`, `skroutz_get_ean()`, `skroutz_get_price()`, `Product_Checks::price()`, the
creator's private `saveXML()`, `heartbeat()`, `log_generation_refused()`, `write_logs()`, `Monitor`, `Schedule_Fields` and
`Agent_Status` public methods keep their signatures and results. No new option, table, hook, Action Scheduler action,
setting, screen text or notice. The filter `dicha_skroutz_feed_upload_folder` runs once more per generation (the path).

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | none (the four keys move, same values; the existing `security` tests of each definition prove it) | `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`, `GenerationStatsAbilitiesTest`, `SettingValuesAbilitiesTest`, `ProductFieldAbilitiesTest` unchanged, must stay green |
| 2 | none (a getter and the standard's logging method; no drift) | `CreatorPreviewTest`, `FeedGenerationLockTest`, `GenerationFinishedTest`, `CreateFeedManualModeTest`, `AgentStatusFeedTest`, `AgentStatusFailedJobsTest`, `FeedScheduleTest` unchanged, must stay green |
| 3 | logic (moved), regression (the getters' image ids are kept) | `ProductEntryTest` (one test changed, one added); `ScanWindowTest`, `MissingDataTest`, `ProductExplainerTest` unchanged, must stay green |
| 4 | data | `LastRunTest` (one test added); `DataHelperTest`, `ProductChecksTest`, `CreatorPreviewTest`, `FileNameTest` unchanged, must stay green |

- `ProductEntryTest` (task 3): requires `includes/class-dc-skroutz-feed-scan-window.php`. The `get_post_meta` stub answers
  by key: `_thumbnail_id` → the fake product's `image_id`, `_product_image_gallery` → its `gallery` joined with `,`,
  unless the test's own map `$meta[ <id> ][ <key> ]` holds a value. `test_children_and_images_are_primed_in_chunks`
  asserts the priming calls, an internal detail that this spec changes: it expects `[ 20 ]`, 200 children, 50 children,
  then `image_sizes()`' `[ 5, 7, 6 ]`, term flags `[ true, true, true, false ]`, 4 calls (its docblock says so). New,
  `regression` (the merged helper must keep the feed's image ids): simple product 7 whose getter gives image 9 while
  `$meta[7]['_thumbnail_id']` is `'5'` and the gallery meta is `''`: the last primed list (`image_sizes()`) is `[ 5, 9 ]`.
- `LastRunTest` (task 4), `data` (the stored format every reader of live sites depends on): `record( 1797342229 )`
  leaves exactly one write `[ 'update_option', 'dicha_skroutz_feed_last_run', 1797342229, false ]` in the option store,
  and `time()` then gives `1797342229`.

test-engineer: no. Nothing new is computed: code moves into shared helpers, the feed's image ids are pinned by a
regression test the implementer writes after the code, and the feed suite proves the output.

## Acceptance criteria
- [ ] Req. 1: `git grep -n "'can_read'" -- includes` lists only `read_access()`; `git grep -n "'level'" -- includes/ai`
      lists no `'read'` value outside `read_access()` (code-reviewer); the six definition tests of task 1 green unchanged;
      manual QA step 2 (definitions equal).
- [ ] Req. 2: `git grep -n "Leave out (or empty)" -- includes/ai/*.php` lists nothing; manual QA step 2.
- [ ] Req. 3: `git grep -n "get_option( 'dicha_skroutz_feed_log_level'" -- admin includes` lists nothing;
      `git grep -n "wc_get_logger()->warning" -- admin includes` lists only `agent-access:424`; manual QA steps 2 to 4.
- [ ] Req. 4: `git grep -n "_prime_post_caches" -- includes/class-dc-skroutz-feed-product-entry.php` lists nothing;
      `ProductEntryTest`; manual QA steps 2 and 4 (`preview-matches-feed.php`).
- [ ] Req. 5: `git grep -nE "'dicha_skroutz_feed_(ean_barcode|custom_availability|price|is_outlet|expiry_date)'" --
      admin/class-dc-skroutz-feed-creator.php admin/class-dc-skroutz-feed-data-helper.php includes/class-dc-skroutz-feed-product-checks.php`
      lists only the filter name at `data-helper:727`; the suite.
- [ ] Req. 6: `git grep -n "dicha_skroutz_feed_last_run" -- admin includes` lists only the last-run file;
      `git grep -n "'\.xml'" -- admin/class-dc-skroutz-feed-creator.php` lists only the zip entry name; `LastRunTest`;
      manual QA step 4.
- [ ] Req. 7: manual QA steps 1, 2; `composer test`, `composer analyse`, `composer lint:security -- <changed files>`.

## Tasks
1. **The read access block and the token schema** (req. 1, 2). `read_access()`; the six definitions drop their four keys
   and add `read_access()`; `token_schema()` for the input `preview_token`. Files:
   `includes/ai/class-dc-skroutz-feed-product-abilities.php`, `class-dc-skroutz-feed-rules-abilities.php`,
   `class-dc-skroutz-feed-missing-data-abilities.php`, `class-dc-skroutz-feed-generation-stats-abilities.php`,
   `class-dc-skroutz-feed-setting-values-abilities.php`, `class-dc-skroutz-feed-product-field-abilities.php` (all in
   `includes/ai/`). Tests: `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`,
   `GenerationStatsAbilitiesTest`, `SettingValuesAbilitiesTest`, `ProductFieldAbilitiesTest`.
2. **The log class** (req. 3). Create `Dicha_Skroutz_Feed_Log` from the standard's `log()` (wordpress-plugin.md → Background
   work, logging, CLI; default `minimal`); its `require_once` after line 92 of `load_dependencies()` (touch no other line)
   and in `tests/bootstrap.php`; switch the creator (`heartbeat()`, `log_generation_refused()`, `write_logs()`),
   `Schedule_Fields`, `Agent_Status`, the monitor. Files: `includes/class-dc-skroutz-feed-log.php` (new),
   `includes/class-dc-skroutz-feed.php`, `tests/bootstrap.php`, `admin/class-dc-skroutz-feed-creator.php`,
   `admin/class-dc-skroutz-feed-schedule-fields.php`, `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-monitor.php`. Tests: `CreatorPreviewTest`, `FeedGenerationLockTest`,
   `GenerationFinishedTest`, `CreateFeedManualModeTest`, `AgentStatusFeedTest`, `AgentStatusFailedJobsTest`,
   `FeedScheduleTest`.
3. **One priming helper** (req. 4). `for_product()` calls `Scan_Window::prime()`; `prime_caches()` and `PRIME_CHUNK`
   deleted; the `prime()` docblock names both callers; the test changes named in "Tests". Files:
   `includes/class-dc-skroutz-feed-product-entry.php`, `includes/class-dc-skroutz-feed-scan-window.php`,
   `tests/unit/ProductEntryTest.php`. Tests: `ProductEntryTest`, `ScanWindowTest`, `MissingDataTest`, `ProductExplainerTest`.
4. **Meta keys, the creator's path and last run** (req. 5, 6). The constants in the four reads and the filter default;
   `feed_file_path()` in `saveXML()`; `Last_Run::record()` and its call. Files: `admin/class-dc-skroutz-feed-creator.php`,
   `admin/class-dc-skroutz-feed-data-helper.php`, `includes/class-dc-skroutz-feed-product-checks.php`,
   `includes/class-dc-skroutz-feed-last-run.php`, `tests/unit/LastRunTest.php`. Tests: `LastRunTest`, `DataHelperTest`,
   `ProductChecksTest`, `CreatorPreviewTest`, `FileNameTest`.

Docs (docs-writer, same PR), `docs/developer.md` only: a map row for `Log` (after line 15); line 15 (`Last_Run::record()`,
the only writer); line 38 (`Product_Entry` primes through `Scan_Window::prime()`); line 41 (`read_access()`); line 45
(`prime()` has two callers); line 88 (`saveXML()` through `feed_file_path()` and `Last_Run::record()`); line 143
(`log_level` through `Log::level()`); line 179 (no `prime_caches()`; the image ids are `Scan_Window::prime()`'s plus the root's getter ids, as the feed reads them); line
263 (the feed code reads the constants too); line 415 (`Log::log()`, `Log::level()`). `docs/support-agent.md` and
`docs/user-guide.md` unchanged (nothing visible changes).

## WooCommerce compatibility
- HPOS: no order is touched.
- Block checkout: not affected (feed code, AI definitions, logging); the declarations stay as they are.

## Performance budget
Scale: catalog — the changed meta reads run per product and variation in the full generation (Action Scheduler, WP-CLI,
server cron), and the priming runs in `explain-product`, `preview-product-entry` and the `find-products-missing-data` scan.

Target scale (performance.md): 50,000 products, 250,000 variations, 1,000 variations per product at most in
explain/preview (`Product_Entry::MAX_VARIATIONS`), 100 products / 500 items per scan call. No new query, loop, job, option
or stored data:
- Meta keys: a constant instead of a literal, the same `get_meta()` per product or variation (meta cache).
- Log level: one `get_option()` per read, the same number of reads as today (once per run in `write_logs()`, once per lost
  lock or refused run, once per settings page or `get-status` request).
- Priming in explain/preview, per call: before, the children in chunks of 200 (terms and meta), the images in chunks of
  200 (meta), then `image_sizes()` primed them again (no query, cached). After: the root (its post and meta
  already cached by `wc_get_product()`; on WordPress 6.1+ `_prime_post_caches()` still runs at most 1 query for its terms,
  a constant per call, and the build's later term reads of the root then come from the cache), the children as before, the images once by
  `image_sizes()` in chunks of 200 (the same query, moved). The root's image ids come from `prime()`'s `get_post_meta()` and
  from the getters `get_image_id()` / `get_gallery_image_ids()` of the loaded product, both on its loaded meta cache: no
  query. The budget of spec 006 (simple product 60 queries and 0.5 s; 1,000 variations 2,500 queries, 5 s,
  64 MB growth) is unchanged. The scan runs the same method as today.
- The creator builds the path once per run and writes the last run once per successful run, as today.
Full generation time and memory do not change; the suite (same totals) and `tests/manual/preview-matches-feed.php` are
the checks, no full-scale measurement is needed. External calls: 0. Terms and attribute values: not read by the changes.

## Security notes
No new entry point, form, AJAX action, route, cron job or secret. The six read abilities keep `permission_callback`
`Product_Abilities::can_read()` (`manage_options`), level `read` and `required_capabilities` `[ "manage_options" ]` on
WordPress 7.2+; their existing `security` tests stay as they are. `update-product-fields` keeps its preview, token and
apply flow, `edit_products` and level `read_changes`; the fallback of requirement 2 keeps the token property even with a
broken contract, so an apply is never refused for an unknown property. The log lines are the same (feed type only, no
personal data, no secret).

## AI abilities (MCP)
No new ability, check, area or registry entry; every name, level, permission, input and output schema stays the same.
`get-status` `details.log_level` and the check `log_level` read through `Log::level()`, same values. `explain-product`
and `preview-product-entry`: the same output, image warnings included. `get-last-errors`, `find-products-missing-data`,
`get-generation-stats`, `list-setting-values`, `get-skroutz-feed-rules`, `update-product-fields` unchanged.

## Browser check
Not run by browser-qa (kickoff, Theo 2026-12-15: browser steps go to the manual QA list). Manual QA on the local site,
from `C:/laragon/www/demo-wordpress` with `php wp-cli`; the site loads the plugin's main checkout
(`wp-content/plugins/xml-feed-for-skroutz-for-woocommerce`), not the worktree: Theo detaches that folder (clean) at the
named commit and puts it back afterwards. Site idle and wp-admin closed for the suite (AGENTS.md → Feed scenario suite).
Products: simple 370, variable 784, variation 786 (checked 2026-12-15). No AI access level needed (the definitions are
read through reflection, nothing is registered or called over MCP). Steps 1 and 2 write nothing; step 4 writes the local
feed file and the last run, as any generation does. Dump command (D), into a file `"$TEMP/023-<name>.json"`:
`php wp-cli eval '$a = new Dicha_Skroutz_Feed_Abilities(); $d = new ReflectionMethod( $a, "definitions" ); $d->setAccessible( true ); $g = new ReflectionMethod( $a, "args" ); $g->setAccessible( true ); $ab = []; foreach ( $d->invoke( $a ) as $n => $def ) { $x = $g->invoke( $a, $n, $def ); unset( $x["execute_callback"] ); $ab[ $n ] = [ $def["level"], $x ]; } $s = new Dicha_Skroutz_Feed_Agent_Status(); $e = new Dicha_Skroutz_Feed_Product_Entry(); echo wp_json_encode( [ $ab, $s->details()["log_level"], $s->checks(), $e->for_product( 370 ), $e->for_product( 784 ), $e->for_product( 786 ), ( new Dicha_Skroutz_Feed_Missing_Data() )->scan( 0, 50, true, true ) ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );'`
1. (merge base) Main checkout at `git merge-base HEAD origin/dev` (`c5c3802` today): the suite
   `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down totals and
   exit code (0, 115 passed / 0 failed expected). Then (D) into `"$TEMP/023-before.json"`.
2. Main checkout at the branch head: the suite again (exit 0, the same totals), then (D) into `"$TEMP/023-after.json"`.
   `diff` of the two files: only `computed_at` values and the times relative to now in the check messages (`feed_fresh`,
   `schedule`). Anything else, an image warning included, is a failure. Write both suite results in the PR; delete the two files.
3. Admin, Digital Challenge → the plugin's settings page: "Log level" shows the stored value
   (`php wp-cli option get dicha_skroutz_feed_log_level`; "Basic logging" when the command finds no option). Leave
   without saving.
4. Main checkout at the branch head. Write down `php wp-cli option get dicha_skroutz_feed_last_run` (L0) and the path
   `php wp-cli eval 'echo Dicha_Skroutz_Feed_Paths::feed_file_path( Dicha_Skroutz_Feed_Paths::get_feed_filename() );'`
   (P). Run `php wp-cli dicha-skroutz-xml generate --type=skroutz`: "Success: XML file generated successfully for
   'skroutz'." P and `P.zip` have a modification time of now (`stat -c %y`); the last run is an integer above L0;
   `php wp-cli option list --search=dicha_skroutz_feed_last_run --fields=option_name,autoload` shows autoload `off`.
   Then `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/preview-matches-feed.php`
   prints `OK <n>`. If the log level is not "No logging": WooCommerce → Status → Logs, source
   `xml-feed-for-skroutz-for-woocommerce`, today's file has "XML generation started for feed type: skroutz". Put the main
   checkout back.

## Open questions
1. **Image ids of explain/preview (D1):** with one priming helper, `explain-product` and `preview-product-entry` read the
   product's image ids from its meta, as the missing-data scan does, instead of the product getters the feed uses. Accept
   (yes) or keep the getters (no: `for_product()` adds the getters' ids to the helper's result, two lines, the scan stays
   on meta)? Recommended: yes. The ids are the same on every site where no plugin filters the image getters (WooCommerce
   reads them from that meta); where one does, only the image size and type warnings change, never the verdict, the
   entries or the feed; and one rule for both callers is what this series is for. Depends on it: requirement 4's D1, the
   regression test of `ProductEntryTest` (`[ 5 ]` or `[ 5, 9 ]`), the developer.md line 179 note, manual QA step 2's
   accepted difference.
   **Answer (Theo, 2026-12-15): no, the getters' ids stay; the explainer explains the feed.**

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Next: [F-UP-023-03]
