# Decisions

Decisions taken in chat or in a review, so that nothing stays only in chat. Newest first inside
each section.

## Release 1.3.0 review (Theo, 2026-12-16, spec 024)

A release-readiness review of 1.3.0 (not released; last release 1.2.4 = `a237770`) found 13 items. Theo decided every one
in chat on 2026-12-16; spec 024 (`fix/024-release-1-3-0-fixes`, from `dev` at `a9fda27`) builds them. The scope is fixed.
- **D1, changelog.** `= Unreleased =` (#31 to #34) is merged into `= 1.3.0 =` (version stays 1.3.0, date 16 Dec 2026):
  what shop owners notice and the behaviour changes first, every developer-facing line in one "Developers:" line, plus
  the two missing changes (`efa0365`: `dicha_skroutz_feed_custom_node_data` before the data check; `61cb0ab`: a size
  given twice is written once). `release.yml` publishes only the `= 1.3.0 =` section.
- **D2a, Plugin Check.** No `Tested up to` in the PHP header (README.txt only); `WC tested up to` / `WC requires at least`
  stay. A deviation from wordpress-plugin.md / DCP-004 until kit issue dc-plugin-dev-kit#26 is done.
- **D2b, AI page text domain.** This wordpress.org plugin's copy of `includes/shared/class-dc-ai-assistant.php` uses the
  plugin's text domain, its strings join the plugin's `.pot`; the pattern stays as it is for other DC plugins (kit issue
  dc-plugin-dev-kit#27). Spec 024 decides the rest: no `load_textdomain()` in the copy and no `includes/shared/languages/`
  (loading a file into the plugin's domain would stop the just-in-time loading of its wordpress.org translations).
- **D3, FTP hosts.** When the native `rename()` of the feed fails, fall back to `$wp_filesystem->move( $tmp, $final, true )`;
  the native rename stays the first try (atomic); both failing is today's error path, with the file name masked. Spec 024
  skips the fallback for the `direct` method (its `move()` deletes the live feed first, then repeats the same rename).
- **D4, wordpress.org SVN.** Its `trunk/` and the version tag get only the files of the release zip that `release.yml`
  builds, nothing extra (AGENTS.md and `docs/developer.md`).
- **D5, `update-product-fields`.** Its answer, description and preview say that the change is NOT kept in the change log
  (decided 2026-12-05: product field changes are not logged).
- **D6(b), free the node array before the XML is serialized:** yes (Theo, 2026-12-16), task 6 of spec 024; the memory measurement uses at most 500 products.
- **Kickoff (2026-12-16):** one spec; no browser QA (Theo did not ask for it when offered): the three steps of the
  spec's "Browser check" go to the manual QA list.
- **D7, DCP-020.** Brought up to the catalogue of dc-dev-team 1.4.2 (`dc_change_log_missing`, `keep_out_of_autoload()`,
  multisite uninstall), first, because D2b and D5 touch the same files.
- Also in spec 024 (review items, no decision needed): `find-products-missing-data` with `include_invalid` (an int
  `value`, the string `"false"`), the private file name in the logs, a left-over `.xml.zip` hiding "Remove the old URL",
  term names decoded in previews and warnings as in the feed, the explainer's price inside the RightPress filter, two lint
  findings (`current_time( 'timestamp', true )`, a `<br>` for spacing).

## Specs 019 to 023, removing duplicated code (architect plan, 2026-12-15, plan accepted by Theo the same day)

- **Kickoff (Theo, 2026-12-15):** one spec at a time (019, then 020, 021, 022, 023, each in its own session); no
  browser QA: the browser steps of each spec go to the manual QA list.
- **Spec 020 (Theo, 2026-12-15, PR #30):** open questions answered as recommended: 1) the AI checks follow the feed
  where the copies drifted (C1 to C5: filtered availability meta key, the creator's "Any" rule with Greek slugs,
  no-variations categories, the size filter and value `0`, the `dicha_skroutz_feed_custom_options` filter); 2)
  `optional-fields-status` line 48 also uses `Attributes::taxonomy()` (C6); 3) value `0` counted as "Any" stays as it is:
  Theo decided (2026-12-15) not to make a `fix:`, because a size or colour term with the slug `0` is not a likely case
  (F-UP-020-01 closed, accepted as is). `Dicha_Skroutz_Feed_Attributes` exists for spec 022.
  Beyond the spec: `preview_products()` (the scan) also runs its product query once (the private
  `build_product_export_data()` takes the already fetched ids).
- **Spec 021 (Theo, 2026-12-15, PR #31):** approved; open question 1 answered as recommended: `Product_Entry::feed_code_reason()`
  and `Missing_Data::FEED_CODES` are deleted, `Dicha_Skroutz_Feed_Feed_Codes` is the one table. A last-run value that is not a
  positive Unix time (1.0.x text, `0`, negative) reads as "never generated" everywhere (D1/D2 of the spec).
- **Spec 022 (Theo, 2026-12-15, PR #32):** approved; open questions answered as recommended: 1) the settings form and
  `list-setting-values` offer the YITH brand only while `YITH_WCBR` exists and read `YITH_WCBR::$brands_taxonomy`, the
  feed's rule; 2) attribute labels are decoded everywhere and escaped at output; 3) the public
  `Settings_Fields::prepare_attributes_list()` and `Setting_Values::BRAND_TAXONOMIES` are deleted, no wrappers.
  `Dicha_Skroutz_Feed_Brands` is the one brand table; `Attributes::labels()` and `term_names()` exist for spec 023.
- **Spec 023 (Theo, 2026-12-15, PR #33):** approved; open question 1 answered **no** (changed from the architect's
  recommendation after Theo asked what it meant): `explain-product` and `preview-product-entry` prime through
  `Scan_Window::prime()` but keep the image ids of the product getters (`get_image_id()`, `get_gallery_image_ids()`), the
  ones the feed sends, so their image warnings stay exactly as today; the missing-data scan stays on the meta. The
  principle of spec 020 holds: the explainer explains the feed. `Dicha_Skroutz_Feed_Log` is the one reader of the log level
  (default `minimal`), `Last_Run::record()` the one writer of the last run. Left for a separate `fix:` if Theo wants it:
  `product-checks:172` casts the Skroutz price to float, the feed (`data-helper`, `creator`) does not (spec 023, Out of scope).
  This ends the series 019 to 023.
- **Skroutz price read (Theo, 2026-12-15, PR #34, `fix:` found in spec 023):** the explainer follows the feed. One read
  `Dicha_Skroutz_Feed_Product_Fields::skroutz_price()` (`max( 0.0, meta )`, the feed's expression, no cast) serves
  `Data_Helper::skroutz_get_price()`, the creator's variation check and `Product_Checks::price()`. On PHP 8 a meta text that
  does not start with a number (`abc`, `€12`) is a Skroutz price of 0 (feed error 30) for both; on PHP 7.4 both fall back to
  the shop price. A meta `12,50` reads as 12 in both (not changed).
- **Date format (Theo, 2026-12-15, open question for 021 as recommended):** `Z` stays in what the common DC abilities
  return (DCP-019, DCP-020 code, never edited here); every custom ability and reader of this plugin writes `+00:00`
  (`gmdate( 'c' )`).
- **Quick Edit "Default availability" (Theo, 2026-12-15, spec 019 open question 1):** deletes the meta, like the product
  screen and Bulk Edit; existing empty values stay (the feed, the column and the filter read them as missing); Quick and
  Bulk Edit need `edit_post` on top of `manage_woocommerce` (open question 3). PR #27.
- **Follow-ups of spec 019 (Theo, 2026-12-15):** F-UP-019-02 fixed in PR #27 (ed95f16, test bootstrap). F-UP-019-01
  rejected: a variation save keeps `edit_post` on the variation and on the parent, so a custom role without the primitive
  `edit_product` cannot save a variation's Skroutz fields (administrator and shop manager have it).
- **EAN setting default (Theo, 2026-12-15, spec 019 open question 2):** left as it is, no fix and no follow-up: few sites
  run WooCommerce older than 9.2.

Theo's request (2026-12-15, to land on `dev` before 1.3.0 goes to `main`): remove duplicated code with no change of the
feed output, public hooks and their arguments, option names, meta keys, Greek feed values or Greek `WP_Error` messages.
Every spec: the feed scenario suite (spec 018) exits 0 with the same totals as at its merge base, `composer test` green;
where copies drifted, the spec names the winning behaviour as a requirement with a `regression` test. Size L, split in
five M specs by the files they touch, so that 019, 020 and 021 can be built at the same time (each adds or removes one
`require_once` in a different place of `load_dependencies()`; docs-writer edits of `docs/developer.md` may need a
trivial merge). File:line references below were checked on `189f0e0`.

| Spec | Scope (Theo's items) | Files | Depends on |
|---|---|---|---|
| 019 | (A) one `Product_Fields` class, meta key constants, Quick/Bulk Edit and `update-product-fields` through it | product-fields, product-list, entry-field-inputs (deleted), optional-fields, product-field-abilities | none |
| 020 | (B1) `Product_Checks` on the creator's filtered options and shared helpers; (B2) `preview_product()` wraps `preview_products()`; the `pa_` prefixing everywhere | creator, product-checks, data-helper (one static), new `includes/class-dc-skroutz-feed-attributes.php`, optional-fields-status, specifications, value-source | none |
| 021 | (B3) one reader of `dicha_skroutz_feed_last_run` and of the max-hours filter, one staleness rule; (B4) lock helpers; (B5) one feed code table; the feed file path and URL builders | new `class-dc-skroutz-feed-last-run.php` and `class-dc-skroutz-feed-feed-codes.php`, monitor, agent-status, schedule-fields, product-entry, missing-data, explainer, generation-stats, file-name, generation-lock, folder, paths, file-status | none |
| 022 | (B6) brand taxonomy map, attribute label list, category/tag filter fields, colour/size/manufacturer selects, colour/size term lookup, attribute term names | settings-fields, setting-values, data-helper, optional-fields-form, specifications, value-source, attributes | 020 (same files, the `Attributes` class) |
| 023 | (B6) read-only permission block of the custom abilities, `preview_token` schema from the contract, log-level default and the warn pattern, cache priming, the meta key constants in the feed code, the creator's own feed path | the five read ability classes, product-field-abilities, creator, data-helper, product-checks, agent-status, schedule-fields, product-entry, scan-window | 019, 020, 021 (022 only if it is not merged first: they share data-helper) |

Order: 019, 020 and 021 first, in any order or together; 022 after 020; 023 last, because it only reuses what the
others create (the constants of 019, `Attributes` of 020, the readers of 021). Each later spec is written fully after
the human approves this plan; the scope below is what the architect will put in it.

- **020.** `Dicha_Skroutz_Feed_Attributes` (static): `prefix( array )` with the creator's behaviour (keeps empty entries,
  `creator:1329`), `taxonomy( string )` (`optional-fields-status:80`, `specifications:177`, `value-source:135`),
  `original_slugs()` (the creator's `setup_wc_attributes_list()`, `:1532`), `size_attributes_for_product()` (the
  `cats_with_no_vars_support` rule and the filter `dicha_skroutz_feed_size_vars_atts_for_product`, same arguments,
  `creator:429-431`), `any_size_or_color()` (the "Any" rule of `creator:479-497`, the creator's `empty()` and non-strict
  `in_array()`). `Creator::feed_options(): array` (the result of `init_options()`, filter `dicha_skroutz_feed_custom_options`
  included). `Product_Checks` takes those options and the feed type (no `get_option()`, no hardcoded `skroutz`), reads the
  availability meta key through `Data_Helper::availability_meta_key( $feed_type )` (filter
  `dicha_skroutz_feed_availability_meta_key`, `data-helper:29`), drops `prefixed_attributes()` (`product-checks:282-295`).
  The creator's behaviour wins every drift (the explainer must explain the creator's verdict). `preview_product()`
  (`creator:675-727`) runs the query once (`:705`, `:708` today) through `preview_products()`, same return shape.
  Tests: regression per drift in `ProductChecksTest`; `CreatorPreviewTest` (the query runs once is the requirement).
- **021.** `Dicha_Skroutz_Feed_Last_Run` (static): `time(): ?int` (a positive number, else null: `'0'` and the legacy
  `d/m/Y H:i:s` text of old versions are null, never 1970), `recorded(): bool` (option present with any value, for
  `file-name:158`), `display(): string` (`Monitor::get_last_run_display_time()` keeps its name and delegates; legacy text
  shown as is), `max_hours(): float` (default 4), `is_stale( int $now ): bool` (age > `floor( hours * 3600 )`, the
  monitor's rule; `agent-status:276` uses `<=` without `floor` today). Readers: `product-entry:374`, `missing-data:166`,
  `explainer:112`, `generation-stats:113,121`, `agent-status:546,573`, `monitor:169,191,210`, `schedule-fields:219`,
  `file-name:158`. `Dicha_Skroutz_Feed_Generation_Lock` statics `option_name()` (with `sanitize_key`), `read_time()`,
  `is_stale()` (age >= `STALE_AFTER`), `any_running()` for `generation-lock:93-99`, `folder:307-326`,
  `agent-status:507-537`. `Dicha_Skroutz_Feed_Feed_Codes`: one table feed code → reason code, message, missing-data field
  for `product-entry:227-254`, `explainer:326-385` (`feed_map`), `missing-data:50-54`. `Paths::feed_file_path( $name )`
  and the URL through `get_xml_file_url()` (`paths:77-80` vs `:103-110`). Date format, open question for 021: the
  change log, the access class and the abilities class write `...Z` (`change-log:346`, `agent-access:132`,
  `abilities:758`) and are DC pattern code (DCP-019, DCP-020), never edited here; `agent-status:599` feeds the same
  `get-status` / `get-last-errors` answers. Recommended: keep `Z` in what the common abilities return (one format per
  answer) and `gmdate( 'c' )` in the custom abilities, as today. Stored change-log entries hold `time` as a Unix integer
  (checked on the local site), formatted only when read, so no stored entry needs a migration either way.
- **022.** Brand taxonomies in one constant (`settings-fields:70-81, :225-236`, `setting-values:62-66`,
  `data-helper:113-124, :464-475`) and one getter for `data-helper:500-553`; the stored values (`pwb-brand`,
  `yith_product_brand`, `woo__product_brand`) never change; open question: the form tests the literal taxonomy
  `yith_product_brand`, the feed reads `YITH_WCBR::$brands_taxonomy` (recommended: the feed's way for both). Attribute
  labels once (`settings-fields:440`, `setting-values:395-412`, `optional-fields-form:273-277`, `specifications:69-74`;
  only `setting-values` decodes entities; recommended: decode everywhere, escape at output). One renderer for the
  category/tag filter fields (`settings-fields:331-365`, `:371-405`) and for the colour/size/manufacturer selects
  (`:113-159`). One colour/size term lookup (`data-helper:669-697`, `:738-766`), one attribute term-name reader
  (`value-source:195-220`, `specifications:209-220`).
- **023.** One read-only permission and capability block for the five read definitions (`Product_Abilities::can_read`
  stays as the one callback; it duplicates the template's `Abilities::can_manage()`, which is pattern code and stays).
  The `preview_token` schema of `update-product-fields` (`product-field-abilities:110-113`) read from
  `Dicha_Skroutz_Feed_Abilities::contract()` (`dc-common-abilities.json`, `update-setting` input), never retyped; the
  contract file and the abilities class are not edited. One log-level reader with the default `minimal`
  (`creator:224,240,1409`, `schedule-fields:185`, `agent-status:89,397`) and one warn helper (`creator:224-229`,
  `:240-245`). One cache-priming helper (`product-entry:345-364`, `scan-window:182-207`). The feed code reads the meta
  keys from `Product_Fields` (`creator:1171`, `data-helper:361,398`, `product-checks`) and the creator builds its feed
  paths through `Paths`.

## Feed scenario suite (Theo, 2026-12-14, spec 018, PR #25)

- **InnoDB conversion.** On 2026-12-14 all 160 tables of the local QA database `demo_wp` (MySQL 8.0.43) were converted to InnoDB, at Theo's request, so the suite can run in a transaction. Backup from before: `C:/laragon/backups/demo_wp-before-innodb-2026-12-14.sql`. The runner refuses (exit 2) when any base table is not InnoDB.
- **Cleanup by transaction + rollback, not by deleting fixtures** (Theo prefers rollback). The whole run is one `START TRANSACTION` and ends in `ROLLBACK` + `wp_cache_flush()`. Checks: same connection id; `CHECKSUM TABLE` of every base table equal before and after (and once more in a shutdown function, which runs after WordPress' `shutdown`); the feed folder and `WC_LOG_DIR` listings equal. Any difference is exit 3. Statements that would commit (`CREATE`, `ALTER`, `DROP`, `TRUNCATE`, `RENAME`, `LOCK`, `COMMIT`, `BEGIN`, `SET autocommit`, ...) are blocked and fail the run. A fatal error still rolls back (shutdown function). Settings are answered in memory by `pre_option_*`, so nothing is saved and no change-log entry is written. Strict on purpose: a concurrent write (a browser on the site) fails the database check and the run is repeated with the site idle; no table is excluded (open question 4).
- **`AUTO_INCREMENT` gaps.** A rollback does not undo InnoDB `AUTO_INCREMENT` counters: each run leaves a gap in the ids of `wp_posts`, `wp_terms` and the other tables it inserted into. Harmless, and `CHECKSUM TABLE` does not see it.
- **wp-cron wait.** WordPress may spawn a wp-cron request at the start of the process; it writes to the database in another process and would fail the check. The runner waits (up to 75 seconds, reads only) until the `doing_cron` lock is gone, refuses with a "repeat in a minute" line otherwise, and during the run filters out due cron jobs so no new request is spawned at `shutdown`.
- **Hook isolation (open question 1, as recommended).** For the whole run the runner removes every third-party callback (file outside `wp-includes/`, `wp-admin/`, the WooCommerce folder and this plugin) from: every hook starting with `dicha_skroutz_feed`, `sanitize_title`, the WooCommerce hooks `woocommerce_product_get_*`, `woocommerce_product_variation_get_*`, `woocommerce_variation_prices_*`, `woocommerce_get_price_including_tax`, `woocommerce_available_variation`, `woocommerce_hide_invisible_variations`. Reason: the local site runs `code-snippets`, `dc-custom-availability`, `dc-skroutz-sc`, `dc-feed-google-meta`, `woodmart-core` and `autoconvert-greeklish-permalinks`, which can change a price, a stock value or a slug; the suite tests this plugin, not the site's mix. The report lists each removed callback.
- **Open questions 1 to 4 decided as recommended:** (1) the three hook families above; (2) no composer script, because the WP-CLI phar of this site is a renamed file (`php wp-cli`), so the command lives in `AGENTS.md` and `docs/developer.md`; (3) the release rule lives in `AGENTS.md` and `docs/developer.md`, not in `docs/standards/git-workflow.md` (shared DC file, refreshed by `/dc-dev-team:repo-update`); (4) strict database check, see above.
- **The release step (R23).** The whole suite (no group) must exit 0 on the local QA site, idle, before the `chore(release)` commit, and the result is written in the release PR. The command is in `AGENTS.md`.
- **Decided at the Task 1 checkpoint (R25 to R27).** R25 (F-UP-018-01): in a non-size group, the `<product>` `price_with_vat` is the lowest price of that group's own variations. R26 (F-UP-018-02): the group link of a Greek-slug attribute uses the encoded `attribute_pa_...` key as WooCommerce writes it, ASCII links unchanged. Both were fixed in task 1b (commits c9899f9, 5094ae5). R27: measurements on a seeded catalogue use at most 500 products from now on (800 accepted for R1). The other behaviours the suite found (F-UP-018-03, -04, -05, -06) stay pinned, listed in the spec's Follow-ups.
- **Decided after review (Task 6, R28 to R33).** Theo had F-UP-018-05, -06, -07, -09 and -10 fixed in this PR: plain-text descriptions (no added slashes, entities decoded once), per-node free-shipping threshold for colour groups and colour-only nodes on the simple-product price basis (colour-only included under Theo's rule "correct if simple"; he may revert it), every non-CDATA value written as escaped XML text, the runner refuses when `START TRANSACTION` fails and blocks every implicitly committing statement.
- **Accepted behaviour, not changed (F-UP-018-03, closed).** A non-size attribute typed inside the product (custom, no `pa_` taxonomy) has no term id, so its group id is `<parent id>-<value text>` (creator.php:521-523, deliberate). Renaming the value changes the id and Skroutz sees a new product. Theo: accepted, a very rare case; changing the scheme would change live shops' ids.
- **Closed, not a problem (F-UP-018-11).** Group links keep WooCommerce's lower-case percent-encoding (`%ce%ba`); before R26 the plugin wrote upper case. Same URL.
- **Independent review and Task 7 (R35 to R41, Theo, 2026-12-14).** A fresh review session ran 30 mutations (27 caught) and found an old bug: names with `&` inside CDATA (category, colour group, title attribute) reached Skroutz as `&amp;`. Fixed (R35), with shortcodes removed from descriptions keeping the text they wrap (R36, Theo: "αφαίρεση"; `strip_shortcodes()` not used because it drops the wrapped text), a runner that refuses an active site and tells cron activity apart from leftovers (R37), a scenario with the Greeklish `sanitize_title` callback kept (R38) and the missing scenarios (R39). **Not done, by Theo's decision:** the free-shipping threshold findings (they matter only in the Skroutz redirection mode, practically retired), so the second scenario for M13 was skipped too; the tie between categories of equal depth (M20); a simple product with several sizes keeps only the first size (a rare case that should not exist). New pinned behaviour F-UP-018-12; review follow-ups F-UP-018-13 to -17 wait for Theo. Later the same day Theo had F-UP-018-13 (possessive shortcode regex) and -14 (description decoded once out of CDATA) fixed, and dropped the Action Scheduler async-request lock from the runner's refusal (it is set by any wp-admin request and kept refusing an idle site); the claim and `doing_cron` checks stay, which makes F-UP-018-16 moot. Accepted as they are (Theo, 2026-12-14): F-UP-018-12 (an unused colour attribute joined with "/", pinned in `variable/colour-attribute-not-for-variations`), F-UP-018-15 (exit 3 calls any `actionscheduler_*` difference site activity; exit stays 3) and F-UP-018-17 (`variable/greeklish-slugs` expects the transliteration of `autoconvert-greeklish-permalinks`, the plugin every DC site uses). F-UP-018-04 stays open.

## Simpler texts on the settings page (Theo, 2026-12-10)

- The descriptions on the settings page and the product screen are for shop owners, not
  developers: short, without XML nodes, filter names or parsing rules. Theo wrote the new texts
  himself (commit "simplify descriptions for users"). The details that left the screen live in
  `docs/user-guide.md`, `docs/support-agent.md` and `docs/developer.md`, later also in a public
  ClickUp doc.
- The settings registry descriptions (`admin/class-dc-skroutz-feed-settings-registry.php`) stay
  detailed: AI assistants and the change log read them. Only screen names in them follow the
  screen (the variation choice "Same as parent").
- Renamed on screen: section "Settings for Plugin Skroutz/Best Price XML" → "Product data",
  "Optional product fields" → "Optional product data", product field "Skroutz/BestPrice
  Availability" → "Skroutz Availability", variation choice "Same as the product" → "Same as
  parent". Option, meta and section ids are unchanged. Changed strings lose their Greek
  translation until translate.wordpress.org has the new ones.

## Basic logging in one log file per day (Theo, 2026-12-08, PR #23)

- Size S small feature, the 5-line spec in the PR body approved by Theo ("Ok, προχώρα"). Clients
  complained about many small log files (an hourly feed left 24 a day). Log level `minimal` now
  writes with the source `xml-feed-for-skroutz-for-woocommerce` (one file per day, shared with the
  lock warnings); `full` keeps `xml-feed-for-skroutz-for-woocommerce-<HHMM>` (one file per run,
  with the products with errors), so a run with many errors never grows the daily file.
- Browser QA not run: Theo checks it himself ("Όχι, θα το δω εγώ").
- The two non-blocking review findings were fixed in the same PR at Theo's request ("διόρθωσε και
  τα 2 F-UP"): the docblock of `write_logs()` (`[F-UP-P23-1]`) and the alignment of the `$source`
  assignment (`[F-UP-P23-2]`). No follow-ups left.

## "Copy URL" button next to the feed URL (Theo, 2026-12-08, PR #22)

- Size S small feature, the 5-line spec in the PR body approved by Theo ("Ok, με browser QA"). A
  `type="button"` button in the "XML Feed Tools" box copies the URL to submit to Skroutz and
  BestPrice (the plain feed URL, no `?v=`): `navigator.clipboard.writeText()` on a secure page, a
  temporary textarea + `document.execCommand('copy')` otherwise (admins over plain http), and as the
  last resort the URL selected with "Press Ctrl+C to copy". The result is spoken with
  `wp.a11y.speak()`. The spec-017 URL box (old URLs) gets no button.
- Theo had the three non-blocking review findings fixed in the same PR ("Ναι διόρθωσέ τα όλα"): the
  label no longer sticks on "Copied!" after a quick second click, focus returns to the button after
  the fallback copy, the feed URL is computed once. He also asked for the .pot to be regenerated at
  the end; it changed only in its date and line references.
- Left as follow-ups (PR body): `[F-UP-P22-1]` when the Clipboard API rejects, the textarea fallback
  runs after the promise, outside the click; if the browser refuses it there, the person gets
  "Press Ctrl+C to copy" with the URL selected, which is acceptable.

## "View XML" shows the latest feed (Theo, 2026-12-08, PR #21)

- Browsers cache the static feed file (servers send it with `Last-Modified` and no `Cache-Control`),
  so after a new generation "View XML" sometimes showed an old feed. The admin's "View XML feed"
  button and "View XML" link carry `?v=<modification time of the feed file>`
  (`Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url()`), not `time()`: the URL changes only
  when the file changes, so an unchanged large feed is not downloaded again. The URL given to
  Skroutz and BestPrice, the spec-017 URL box and `get-status`'s `feed_url` carry no parameter. A CDN
  that ignores query strings is a server setting, not the plugin's. Size S fix, browser QA not run
  (Theo).

## Spec 017, non-guessable feed name (Theo, 2026-12-08)

- **Kickoff:** one spec (no parallel specs); browser QA yes, in Theo's own Chrome (Claude in Chrome).
- **The random part is 16 characters, not 32** ("Νομίζω οι 32 χαρακτήρες είναι πάρα πολλοί, ας τους
  κάνουμε 16"): 16 lowercase hex, 64 bits (`skroutz-<16 hex>.xml`). Because `get-last-errors`'
  `redact()` only hides tokens of 32 characters or more, every ability output that can carry a feed
  file name passes `Dicha_Skroutz_Feed_File_Name::mask()` (spec 017, requirement 21): no ability ever
  returns the random part.
- **The URL change must be clear** ("στη ρύθμιση που κάνεις optIn, να γράφει ξεκάθαρα ότι πρέπει να
  κάνεις αλλαγή του URL στο Skroutz και όποιο άλλο marketplace το χρησιμοποιεί"): the checkbox
  description, the warning after opting in and the assistant's setting description say that the
  feed URL must be changed at Skroutz, BestPrice and every other marketplace that reads the feed.
- **A last confirmation before "Remove the old URL"** ("να υπάρχει μια τελευταία επιβεβαίωση (ίσως JS
  confirm) όταν πας να κάνεις διαγραφή του παλιού, που αποδέχεσαι ότι το έχεις αλλάξει στον Skroutz"):
  a `window.confirm()` asking whether the new URL is already at Skroutz, BestPrice and every other
  marketplace.
- **The guides** ("οι οδηγοί για devs, agents, support κτλ να ενημερωθούν κατάλληλα για να λένε σωστές
  πληροφορίες"): user guide, support-agent guide (also for AI support agents) and developer guide,
  each with the content spec 017, requirement 23 lists.
- **The draft's open questions, all as recommended:**
  1. After opting in, the old file is kept and updated at every generation until a person clicks
     "Remove the old URL" (no 404, no stale file, no redirect).
  2. An assistant may opt in (`agent` true), after the person's yes; removing the old URL and
     changing the random part are human-only buttons.
  3. "Change the private URL" exists, human-only; the previous URL stops at once.
  4. WP-CLI and the server-cron script print no URL; no new command.
  5. `index.php` goes into the shared `dc-export-feeds/` folder on every site.
  6. Uninstall unchanged; a reinstall takes the random part back from the file name. Updated
     2026-12-08 (F-UP-017-01): `uninstall.php` also calls `delete_option()` for the two private-URL
     options before its raw SQL, so a persistent object cache keeps no stale value; it still removes
     every option and keeps the product meta and the feed folder.
  7. The private URL shows only on the plugin's page, never through an ability.
- **Review follow-ups** (Theo, 2026-12-08, after review round 1 all PASS): F-UP-017-01 to 04 and 06
  fixed in PR #20 (delta review code and security PASS); F-UP-017-05 (separate `bestprice` feed type
  on the page) kept as a follow-up; F-UP-017-07 (test-line ratio) and the delta review's 08 and 09
  wait in the spec's Follow-ups.

## After spec 016: 015 on hold, the next specs (Theo, 2026-12-06)

- **015, Wholesale Price: approved and on hold.** The spec is written and approved
  (`docs/specs/015-wholesale-price.md`, open questions 1 to 6 as recommended) and is not built now
  ("ας είναι έτοιμο ως spec/πλάνο, αλλά δεν θα το υλοποιήσουμε τώρα"). Nothing of it is in the code.
  When it resumes: branch `feature/015-wholesale-price` from `dev`, then stage 2 of the feature flow
  (test-engineer: yes), kickoff question 2 (browser QA) asked again. Re-check the spec against what
  `dev` holds by then (line numbers of the creator, the rules file's section count and header date).
- **Why it waits:** the costs would go into a file anyone can download if they know or guess its
  URL; Theo: exposing the cost publicly is bad (spec 015, open question 4).
- **017, non-guessable feed file name (written as spec 017; its decisions in the section above).**
  Theo's requirements:
  - The feed file name gets a random suffix, so that nobody can guess the URL and read the feed.
  - Existing installs: a checkbox on the settings page lets the admin opt in. Nothing changes
    until they do, so Skroutz never gets a 404 after an update; after opting in the admin changes
    the feed URL at Skroutz.
  - New installs: the random name is used from the start, with no checkbox shown.
  - For the architect: how a new install is told from an existing one (an activation marker, an
    existing feed file or option…); what happens to the old file after the opt-in (deleted at
    once, kept for a while, a redirect?); the same file goes to BestPrice (its URL too); the
    filter `dicha_skroutz_feed_custom_xml_filename` (`includes/class-dc-skroutz-feed-paths.php`)
    stays public API, and the upload folder `dc-export-feeds/` is shared with the other DC feed
    plugins (AGENTS.md: never rename it); whether the folder can list its files (a random name
    does not help if it can); where the URL is shown (settings page, `get-status`,
    WP-CLI/server cron output, the guides); whether the suffix can be regenerated; whether an AI
    assistant may opt in (it changes the URL Skroutz reads); the change log; uninstall.
- **Streaming the XML (F-UP-013-01):** a later spec of its own (spec 015, open question 6 (b)), no
  number yet.
- **Order after 017:** not decided (015, streaming).

## Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)

Skroutz added fields to its XML specification between March and June 2026 that the plugin does
not write. Source: the EN and EL files of spec 007 → External API facts, re-read 2026-12-04; the
last commit of both is still 2026-11-13, so spec 007's table and
`includes/reference/skroutz-feed-rules.md` → `other_fields` are current. The beta fields of size
variations (`link`, `mpn`, `ean`, `price_with_vat`) are already written. `InStock` is deprecated
and is not added.

| Skroutz field → node | In the doc since | Rules (EN and EL agree) |
|---|---|---|
| Wholesale Price → `wholesale_price` | 2026-03-20 (without VAT: 2026-05-06) | `>= 0`, up to 2 decimals, without VAT, in euros |
| Season → `season` | 2026-05-18 (any string: 2026-06-10) | max 100 |
| Size Fit → `size_fit` | 2026-05-18 (any string: 2026-06-10) | max 100 |
| Outlet → `outlet`, also `variation > outlet` | 2026-05-18 | `Y`, `N`, `Yes`, `No`; the variation's value overrides the product's |
| Author → `author` | 2026-05-18 | max 255 |
| Expiration Date → `expiration_date` | 2026-05-18 | max 255, `YYYY-MM-DD` recommended |
| Country of Origin → `country_of_origin` | 2026-05-29 | max 255 |
| Specifications → `specifications > spec` with `name="…"` | 2026-06-25 | No HTML. A repeated `name`: the last one counts. A spec for a field that has its own node (manufacturer, mpn, color, size, author, country_of_origin) is ignored by Skroutz. |

**How to read this entry.** Theo decided the four specs and their order. The rest under each
spec is Theo's guidance for the architect, not a limit: the architect may change it or propose
something better, saying why in the spec, and Theo decides at the spec's approval. "For the
architect" lists what Theo left open.

- **Four specs, in this order (decided):** 013 → 014 → 016 → 015. Each branches from `dev` after
  the one before it is merged: all four touch the creator, the data helper, the settings and the
  product fields.
- **013, Season, Size Fit, Author, Country of Origin** (branch
  `feature/013-season-sizefit-author-origin`).
  - Guidance: one setting per field on the settings page. Its dropdown lists the product
    attributes and one more option, "Custom field". When "Custom field" is chosen, a text input
    shows below it for the meta key of a product custom field.
  - Guidance: Country of Origin has one more option, "Fixed text", with a text input (e.g.
    `Ελλάδα`), so that the value goes to every product by default.
  - For the architect: one attribute per field or several (Manufacturer takes several); whether
    the fixed text is a source of its own or the fallback for products whose attribute or custom
    field is empty (Theo's words: "to go to all products by default"); how the custom field is
    read for variations (colour groups, size variations); one attribute in two fields (the
    settings page already warns against it).
  - Suggestion: one reusable "value source" (attribute, custom field, fixed text, own field, tag)
    built in 013, so that 014 reuses it.
  - **Decided at the spec's approval (Theo, 2026-12-04; spec 013 → Open questions):** one source
    per field; Country's fixed text is both a source and the default for products without a value;
    the four values come only from the parent product (a simple product: itself), never from
    variations ("a variation will never have a different value for these fields"); one attribute
    in two fields is allowed, without a check; no fixed text for Season, Size Fit, Author; the four
    nodes in CDATA; the memory cost at the XML stage is accepted, and streaming the XML
    (F-UP-013-01) comes later, with no place in the order yet.
  - **Kickoff (Theo, 2026-12-04):** browser QA yes; parallel specs not asked (one spec at a time).
    The browser QA ran in Theo's own Chrome (Claude in Chrome), where he was logged in (Theo, 2026-12-05).
  - **Built (2026-12-05):** PR #16; review round 1 PASS (code, security, performance), browser QA
    PASS. Pieces 014 to 016 reuse: `Dicha_Skroutz_Feed_Value_Source` in `includes/fields/` (sources
    attribute, custom field, fixed text) and the nodes added with `+=` after the creator's
    `array_merge()` through a `for_node()` (`docs/developer.md`). Follow-ups F-UP-013-02 to 06 wait
    for Theo. Spec 014 starts in a new session, only after PR #16 is merged into `dev`.
  - **Inputs under a source select (Theo, 2026-12-05, after testing PR #16):** the meta key input
    goes on its own line directly below the select, as wide as the select, with no visible label,
    the placeholder `Enter meta key…` and an aria-label, as in the plugin `dc-feed-google-meta`;
    the word "name" is not used for it ("meta key" is clearer); no browser autocomplete or autofill
    on focus (`autocomplete="off"`). Country's fixed text input follows the same style. Specs 014
    to 016 use the same inputs.
- **014, Outlet and Expiration Date.**
  - Guidance, Outlet, one setting with three sources: (a) a product tag chosen in the settings
    that marks the outlet products, at product level only, not on variations; (b) a custom field
    (meta key, as in 013); (c) "Use a new field" (working name, a better one is welcome): the
    plugin adds its own checkbox to the product and to each variation.
  - Guidance, Expiration Date: the same without the tag, so (b) a custom field or (c) the plugin's
    own field on the product and on each variation (a date field).
  - For the architect: which custom field values mean outlet (`Y`, `yes`, `1`, `true`…); whether
    `N` is ever written or only `Y`; which date formats a custom field may hold and how they become
    `YYYY-MM-DD`; how a variation's value meets the product's (size variations:
    `variation > outlet`; colour groups: the entry's own node); the names of the new meta (prefix
    `dicha_skroutz_feed_`, kept at uninstall, AGENTS.md → Uninstall). Quick and bulk edit were not
    asked for.
  - **Kickoff and answers (Theo, 2026-12-05; spec 014 → Open questions):**
    - Browser QA yes, in Theo's own Chrome (Claude in Chrome); parallel specs not asked (one spec,
      the order is sequential).
    - Expiration Date comes only from the parent product (a simple product: itself), for both
      sources: the custom field is never read on variations and variations get no date field.
    - Checkbox fields store `yes` or nothing: an unticked outlet box deletes the meta, never `no`.
      A variation stores `yes`, `no`, or nothing for "Same as the product" (the default), so its
      `no` can override an outlet product.
    - The settings class split (F-UP-013-05) is not done before 016: it stays a follow-up with no
      place in the order, and 014 adds its sanitizers to the class as it is.
    - Streaming the XML (F-UP-013-01) comes later, not before 015/016: the order stays 013 → 014 →
      016 → 015. The memory cost of 014 at the XML stage is accepted.
    - A write ability for assistants to mark products outlet and set Expiration Dates is part of
      014 (not later).
    - Standing instruction for this spec: a small problem found in review that is fixed in a few
      lines, adds no complexity and needs no decision of Theo's is fixed in the PR, not written to
      Follow-ups.
  - **Done (2026-12-05, PR #17, a human merges it):**
    - New pieces that 015 and 016 can reuse: `Value_Source::TAG` and `PLUGIN_FIELD`, `Field_Formats`
      (`outlet()`, `date()`), `Entry_Fields` (entry-level nodes and the group rule), `Entry_Field_Inputs`
      (fields on the product page), `Optional_Fields_Status`, and the write ability `update-product-fields`.
    - Follow-up F-UP-014-02 waits for Theo.
    - No record of product changes (Theo, 2026-12-05, after the review). The product field log and
      `list-product-field-changes` are removed, together with F-UP-014-01. `update-product-fields` keeps nothing, as a
      save on the product screen (spec 014, open question 11).
  - **Outlet only `Y`, inside each size variation (Theo, 2026-12-15, fix/outlet-only-yes, PR #28;
    supersedes spec 014 decisions 2 and 4 for outlet).** `N` is never written anywhere. A simple product gets
    `<outlet>Y</outlet>` at top level when outlet. A variable product with size variations gets no top-level
    `<outlet>`; each `<variation>` that is outlet (its own value, else the parent's: "Same as the product", a tag
    or no per-variation source) gets `<outlet>Y</outlet>`. Colour entries exported as their own product keep the
    entry-level node, `Y` only. Why: parent `Y` with one size `N` and the rest empty was unclear for Skroutz.
    - Spec 016 starts in a new session, only after PR #17 is merged into `dev`.
- **016, Specifications.**
  - Guidance: the user picks specific attributes in a setting, among all the attributes, Size and
    Color included. Nothing is loaded automatically: no attribute chosen, no `<specifications>`.
  - Guidance: an attribute whose value already goes to its own node for that product
    (manufacturer, color, size, the 013 fields…) is skipped as a spec.
  - For the architect: the `name` (the attribute's label?) and the value (several terms joined?);
    the values of variations in colour groups and size variations. `xmlProcess()` writes no
    element attributes today, so the creator changes: the byte-for-byte rule of spec 006 applies,
    and performance-reviewer runs (the terms of every chosen attribute on every product).
  - **Kickoff and answers (Theo, 2026-12-06; spec 016 → Open questions):**
    - Browser QA yes, in Theo's own Chrome (Claude in Chrome); parallel specs not asked (013 → 014
      → 016 → 015 is sequential).
    - The memory cost at the XML stage (spec 016 → Performance budget, after the performance
      review's BLOCK) is accepted with a cap of 10 chosen attributes and task 4 (the SimpleXML
      tree freed before the DOM is built) in scope. Streaming (F-UP-013-01) stays later; it would
      let the cap be raised.
    - The spec's `name` is the attribute's label as it is in Products → Attributes, with no
      translation handling ("μην ασχολείσαι με μεταφράσεις… ο σκρουτζ είναι πολύ ευέλικτος στο να
      διαβάζει σωστά το attribute").
    - Several terms in one spec joined with `, `; an attribute used for variations gives each entry
      its own variations' value ("Any": the parent's terms), size items get no specs; an attribute
      is skipped only where its own node has a value in that entry; attributes hidden from the
      product page are written when chosen.
    - Custom (per-product) attributes: not in 016; a later spec, with no place in the order yet
      ("άσ' το για αργότερα σε άλλο μελλοντικό spec").
  - **Built (2026-12-06, PR #18, a human merges it):** review round 1 PASS (code, security,
    performance), browser QA PASS, cost check within every limit (`docs/runs/016-cost-check.md`).
    New pieces 015 can reuse: `Dicha_Skroutz_Feed_Specifications` in `includes/fields/` (a node
    with XML attributes through `write_xml()`, the CDATA entry `spec`), and `saveXML()` frees the
    SimpleXML tree before `loadXML()`. Follow-ups F-UP-016-01 to 04 wait for Theo.
    Spec 015 starts in a new session, only after PR #18 is merged into `dev`.
- **015, Wholesale Price (last).**
  - Guidance: Theo decides the sources when the spec starts: WooCommerce's native cost of goods
    for sure, maybe one third-party plugin too. The architect asks at kickoff.
  - For the architect: it sends the shop's cost to a third party, so off by default, and `logic`
    tests (money). Which WooCommerce version has the native cost of goods is UNVERIFIED (minimum
    here 6.5.0).
  - **Kickoff and approval (Theo, 2026-12-06):** sources WooCommerce's Cost of Goods Sold and a
    custom field (meta key), no plugin-owned field; open questions 1 to 6 as recommended (spec 015
    → Open questions). Approved, then put on hold: see "After spec 016" above.
- **Common to the four specs (architect's plan, 2026-12-04):**
  - An empty value writes no node. A shop that sets nothing new gets the same feed byte for byte
    (spec 006 → Acceptance criteria).
  - UNVERIFIED: whether the Skroutz validator rejects a new field when only one product has it or
    all have it empty. The note above `xmlProcess()` (Jun 2024) says it does for manufacturer,
    color, EAN and weight. Check with the Skroutz Data Feed Validator in each spec's QA.
  - The same XML also goes to BestPrice, which ignores the nodes it does not know (Theo,
    2026-12-04): no BestPrice check is needed for new nodes.
  - Specs 014 to 016 add their nodes to `$node_data` after the `array_merge()` of the creator, as
    013 does (spec 013 → Design notes, performance review: the node array stays at 32 slots).
  - `includes/reference/skroutz-feed-rules.md`: each spec moves its fields out of `other_fields`
    into sections of their own (stable ids), and adds node warnings (max lengths, `Y`/`N`, `>= 0`
    with 2 decimals, the date format).
  - New settings go in the settings registry (change log DCP-019, `list-setting-values`, the
    abilities of DCP-020), in `wpml-config.xml` where they hold text, and in the three guides.

## Spec 012, DCP-020 files to includes/ai/ (Theo, 2026-12-04)

- **Apply now.** DCP-020 1.3.0 Detect gave "Old place"; spec 012 moves the files (Apply step 2
  "From the old place").
- **Deliberate deviation from the pattern.** Besides the access class, the abilities class and the
  contract, the plugin's five own ability classes also move to `includes/ai/`
  (`class-dc-skroutz-feed-rules-abilities.php`, `-product-abilities.php`,
  `-missing-data-abilities.php`, `-generation-stats-abilities.php`,
  `-setting-values-abilities.php`). Only those `*-abilities.php` files: their helper and domain
  classes (rules file, missing data, scan window, generation stats, setting values, product
  entry/checks/explainer, agent status, node warnings) stay in `includes/`. It also fits the
  layout line of the dc-dev-team 1.3.0 standard ("includes/ai/ AI access and abilities classes").
  `/dc-dev-team:repo-update` must not report these files as misplaced.
- File names keep the repo scheme; no class, option, hook or ability is renamed.

## Cycle closed: specs 001 to 011 (Theo, 2026-12-03)

The work planned at adoption (2026-11-30) is built: the adoption and the DC patterns (PR #1),
specs 001 to 005 (constants, admin split, Settings API, change log, AI access and abilities),
specs 006 to 011 (the read abilities `explain-product`, `preview-product-entry`,
`get-skroutz-feed-rules`, `find-products-missing-data`, `get-generation-stats`,
`list-setting-values`) and the DCP-020 refresh (spec 008). Every spec is merged into `dev` except
011 (PR #13, waiting for Theo's merge). No spec is planned after it.

- **Next (for the next session):** none planned (superseded: specs 013 to 016 above, 2026-12-04).
  After PR #13 is merged, Theo merges `dev` into
  `main` and releases (git-workflow.md → Releases). Before the release:
  - run `php wp-cli i18n make-pot` (from the WordPress root, AGENTS.md → WP-CLI) for the `.pot`,
    which was edited by hand ("Overnight run" below);
  - turn `= Unreleased =` in README.txt into the new version, with `Version:`, the version constant
    and `Stable tag` (`release.yml` checks they agree);
  - the README.txt changelog must say that `DICHA_SKROUTZ_FEED_FILE` and
    `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` are gone (DCP-012 row) and that password-protected products
    leave the feed (see the open decision below).
- **Still open, for Theo to decide (none blocks the release):**
  - ~~password-protected products leave the feed~~ **decided (Theo, 2026-12-14, release 1.3.0): they
    leave the feed.** Theo wanted them out if possible. `has_password => false` does work in
    `wc_get_products()`: WooCommerce passes query vars it does not map straight to `WP_Query`
    (`WC_Data_Store_WP::get_wp_query_args()`), and the SQL has `post_password = ''` (checked with
    `posts_request` on the local site). Guarded by the feed scenario `query/virtual-downloadable-password`;
  - WooCommerce log entries of the creator in `get-last-errors` (follow-up of 005, listed in spec 006);
  - follow-ups kept for later, not now (Theo, 2026-12-03): F-UP-006-1 (measure 1000 one-variation
    groups), F-UP-007-5 (measure the worst case of the warnings; its `array_merge` part is done,
    `array_push` in `class-dc-skroutz-feed-node-warnings.php`), F-UP-011-01 to -03 (see "Spec 011").
- **Records tidied with this entry:** F-UP-011-04/-05 rejected (see "Spec 011"); F-UP-006-11 removed from
  spec 006 (closed by spec 009, answer 6); the decided "Spec 009 needs Theo's yes" line removed from
  spec 006; the uninstall "Pending fix" under "Adoption" marked done.

## Spec 011, list-setting-values (Theo, 2026-12-03)

- **Theo's question.** Could an extra key in `list-settings` show the names of stored ids, instead of a
  separate ability?
- **Options weighed (spec 011, "Design: options weighed").**

  | Option | Result |
  |---|---|
  | A. Extra key in `list-settings` | Names of stored ids only; no ids of new values, no names of a proposed list; edits `list_settings()` outside the four fill-in places, so the next DCP-020 refresh drops it. |
  | B. Custom ability `list-setting-values` | Stored names, search and paging for new ids, names of a proposed list; no drift, queries only when asked. |
  | C. A in the kit (DCP-020 change) | No drift in the repo, but a new pattern version for every DC plugin, and A's limits remain. |

- **Chosen design: B**, plus a pointer in place: the six registry descriptions end with "Names, and the
  ids of values not stored yet: list-setting-values."
- **Theo's answers to the open questions (2026-12-03), all four as recommended:** 1) B, not a key in
  `list-settings`; 2) no DCP-020 change proposed to the kit now (only when a second DC plugin stores ids
  in settings); 3) no `get-status` check for deleted terms; 4) `update-setting` and the form do not
  refuse unknown ids or slugs.
- **Kickoff.** One spec, so the parallel question was skipped. No browser QA: the ability has no screen.
- **Reviews.** Spec-mode performance review: BLOCK, fixed by one architect round, then PASS. Code:
  code, security and performance (code) PASS in round 1, no round 2. The merge gate sends PR #13 to a
  human merge (a `feat:`).
- **Follow-ups (Theo, 2026-12-03).** F-UP-011-04 (`""` for `offset`/`limit` refused by the schema
  over MCP) and F-UP-011-05 (`next_offset` past `OFFSET_MAX` on a taxonomy of over 100,000 terms):
  **rejected**, removed from the spec, IDs never reused. F-UP-011-01 to -03 (measurement script, worst-case
  ancestor memory, measuring the ancestor path): **kept for later, not now**. None was urgent: no
  wrong data, no visible error for a shop.

## Spec 010, get-generation-stats (Theo, 2026-12-03)

- **Write path: yes (Theo, 2026-12-03).** This is the open decision of "Specs 006 to 009" below
  (bullet "009 needs Theo's decision...", numbered 009 there, spec 010 now). At the end of
  `run_generation()` the creator fires a new public action `dicha_skroutz_feed/generation/finished`
  with the run's numbers (start, duration, peak memory, memory limit, products exported, products
  skipped, result, trigger). A small listener class keeps the last 10 runs in the non-autoloaded
  option `dicha_skroutz_feed_generation_stats`, which `uninstall.php` already removes
  (`dicha_skroutz_feed_%`). The read ability `get-generation-stats` reports them (Read only,
  `manage_options`, never starts a generation).
- **Byte-for-byte rule, against `dev`:** `git diff dev -- admin/class-dc-skroutz-feed-creator.php`
  shows only added lines, and the generated feed equals `.git/dc-feed-baseline-skroutz.xml` except
  for `<created_at>`.
- **Not re-raised:** the whole catalogue in one run (Spec 005, "Feed generation in one run").
- **Open questions of spec 010 (Theo, 2026-12-03):** 1) yes, the stored row also has `feed_type`,
  `memory_start`, `products_queried` and up to 3 file-write errors; 2) the 10 runs are shared by all
  feed types; 3) accepted: no lock for two feed types finishing at once (one statistic may be lost,
  never feed data); 4) no `== Filters ==` section in `README.txt`, only a "Dev:" changelog line plus
  `docs/developer.md`, and Theo adds the hook to the ClickUp developer page; 5) `get-status` and
  `get-last-errors` stay unchanged. Everything goes in the same PR.
- **Performance review of the spec (PASS, three minor findings accepted by Theo, written into the
  spec):** a) at the start of `run_generation()` the creator also keeps `memory_get_peak_usage( true )`
  as `memory_peak_before` (added lines only, log line unchanged); `report()` returns
  `memory_growth_mb` null when `memory_peak` ≤ `memory_peak_before` (the peak came from earlier work in
  the same process, e.g. other Action Scheduler actions); null was chosen over a flag so a wrong number
  cannot be read; b) `docs/developer.md` says listeners of `dicha_skroutz_feed/generation/finished` run
  inside the generation (lock held, time limit) and must be fast, slow or external work goes to its own
  Action Scheduler action (`as_enqueue_async_action()`); c) the Performance budget has "Orders: not
  read." and "External calls: 0."
- **Kickoff.** One spec, so the parallel question was skipped. No browser QA: the ability has no screen.
- **Review round 1 (2026-12-03):** code, security and performance (code) PASS on `ac6fdee`. Task 4
  (averages, max, F-UP-010-01/-02) added at Theo's request; delta review on `54188d7`: code and security
  PASS. F-UP-010-04 (Theo, 2026-12-03): the schema-keys test was dropped (wiring, testing.md), `8d449dc`.
- **Addendum after review (Theo, 2026-12-03), same PR #12, task 4:** the ability returns `averages` and
  `max`, numbers computed only from the `success` runs among the runs returned (after `feed_type` and
  `limit`): averages of duration, peak MB, peak percent, growth MB (non-null values only), products
  exported and skipped, with `runs_counted`; maxima of duration, peak MB and peak percent. With no
  success run both are null as a whole (architect's choice over an object of nulls: one check for the
  agent). Rounding as the per-run fields, counts as ints. This is not the prose "summary" field refused
  in spec 007: these are numbers.
- **Follow-ups F-UP-010-01 and -02 (Theo): fixed in task 4** (`limit` description and `MAX_RUNS`, with
  one more `require_once` in the four existing ability tests; test docblocks `Kind: data.` /
  `Kind: logic.`). **F-UP-010-03 (Theo): kept** the hint in `docs/support-agent.md` to ask the host for a
  higher `memory_limit` when `memory_peak_percent` is above about 80. The three IDs are removed and
  never reused.
- **Why `memory_growth_mb` is mostly null on the local site (no code change).** The local catalogue has
  6 products: the generation fits inside the memory peak PHP already reached while booting WordPress
  and WooCommerce. Memory is measured with `real_usage = true`, in 2 MB chunks, so the peak does not
  rise and `memory_peak` equals `memory_peak_before`: null by design of performance finding a. On a
  real catalogue the generation raises the peak and the growth shows; the local `server_cron` run
  shows 2.0. `memory_reset_peak_usage()` (PHP 8.2+) is not used: it would change the peak the log
  writes, and the minimum PHP is 7.4.
- **Next (for the next session):** after PR #12 is merged, in a new session from the updated `dev`:
  spec 011 `list-setting-values`.

## Spec 009, find products missing data (Theo, 2026-12-03)

- **Spec order (Theo, 2026-12-03).** Spec 008 was used for the DCP-020 refresh, so the numbering
  below shifts again. `list-setting-values` was the next planned spec; Theo skipped it and moved it
  to the end. The current order is:

  | Spec | Abilities | Status |
  |---|---|---|
  | 009 | `find-products-missing-data` | merged, PR #11 |
  | 010 | `get-generation-stats` | merged, PR #12; Theo said yes to the write path on 2026-12-03 ("Spec 010" above) |
  | 011 | `list-setting-values` | built in PR #13, design in 'Spec 011' |

  This replaces the "Numbering shifts" line of spec 007 and the numbers in the table of
  "Specs 006 to 009" below.
- **Kickoff.** One spec, so the parallel question was skipped. No browser QA: the ability has no screen.
- **Open questions of spec 009 (Theo):**
  1. Yes to the read-only creator method `preview_products()` (only added lines).
  2. No manufacturer check: Skroutz accepts `OEM`, so it is not a gap. The ability checks EAN, image,
     category and price.
  3. A missing image is always reported. Image min-size warnings are a separate opt-in
     (`include_image_size`, default false). `include_invalid` covers the other invalid values and
     never turns the size check on.
  4. Published variations without a price are reported as `price` `missing`.
  5. Limits accepted (100 products and 500 items a call), but `too_large` is lowered to 500
     variations (was 1000).
  6. The widened-query guard is also added to `preview_product()` of spec 006. This closes F-UP-006-11.
- **Architect, after the answers:** the ability has no `fields` input; every call checks the four
  fields, so a missing image is never filtered out. Theo was told of this and can ask for the filter back.
- **Feed baseline refreshed (2026-12-03).** `.git/dc-feed-baseline-skroutz.xml` predated Theo's
  size-dedupe commit `61cb0ab` (`<size>M/M,S/S</size>` became `M,S`). It was replaced with a feed
  generated from `dev`. The branch's feed equals it, except for `<created_at>`.
- **Local site, AI access level.** The Off acceptance check of spec 009 lowered
  `dicha_skroutz_feed_agent_access` from `read_changes` (permanent) to `off`. Only a person at wp-admin
  can raise it, so Theo restores it on the AI assistant page. Restored by Theo to permanent, 2026-12-03.
- **Follow-ups F-UP-009-01 to -03 (Theo, 2026-12-03): fixed in PR #11** (commits `8666775`,
  `09e3690`). The full-scan estimate is now 600 to about 1,700 calls (about 1 to 6 hours). The
  requires load after the rules abilities. The description and the support guide say that
  `scanned.unmatched > 0` means the list of products left out of the feed is incomplete.
- **Next (for the next session):** after PR #11 is merged, in a new session from the updated `dev`:
  spec 010 `get-generation-stats`, only once Theo has said yes to the write path. Without that yes,
  010 is dropped or limited to what `get-status` already reads, and the next spec is 011
  `list-setting-values`.

## Spec 007, Skroutz feed rules for the assistant (Theo, 2026-12-01)

After testing 006, Theo found that `explain-product` explains only the plugin's own checks
(in or out of the feed), not whether Skroutz will accept the values (e.g. an EAN `fgdshgdfsd`
passes silently). Decided, hybrid:
- **No `summary` field** in any output (Theo: not wanted).
- **Objective Skroutz rules in PHP**, returned as `warnings` (each with a rule id) by
  `explain-product` and `preview-product-entry`: required fields (MPN, EAN, manufacturer,
  description…), max lengths, EAN digits, price decimals, VAT and quantity ranges, allowed values,
  https links, no HTML, image count, image size from the attachment metadata (no download). Warnings
  never change whether a product is in the feed. They are computed on data the preview already
  holds (no extra queries) and are reused later by `find-products-missing-data`.
- **Judgement rules for the user's own agent**: a new read ability `get-skroutz-feed-rules` returns
  the rules, optionally only for the fields asked (fewer tokens). The agent judges name
  composition, category relevance, real manufacturer, colour vs image, description quality, etc.
- **Our own clean rules file, not a copy of the Skroutz page.** Product data rules only: the field
  table (required/optional, limits, allowed values incl. the exact Greek availability values),
  product-level rules (name, images, category, manufacturer, MPN/EAN, sizes and size variations).
  Left out: the XSD, code and XML examples, crawler IPs/user agents, HTTPS/server/file-level rules
  that are not product data. Stable headings per field, so the ability can return a section and a
  warning's rule id points to it.
  - **The table is authoritative; the XSD is outdated and ignored** (Theo). The file says so in its
    header, for whoever updates it later, with the sources:
    `https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb`
    and the Greek `.../index.el.html.md.erb` (more current than developer.skroutz.gr), and the date read.
  - It must ship in the plugin zip (`docs/` is in `.distignore`), so it lives in a shipped path
    (architect to choose, e.g. `includes/reference/`), and `docs/` links to it: one source.
- **`explain-product` description** tells the agent to start with whether the product is in the
  feed, list the warnings, and call `get-skroutz-feed-rules` to judge the rest. Beyond that the
  agent does what it wants (Theo).
- **Numbering shifts** (superseded by "Spec 009" above, 2026-12-03)**:** 007 = this spec (depends on 006 merged); `list-setting-values` → 008,
  `find-products-missing-data` → 009 (reuses 007's checks), `get-generation-stats` → 010 (still
  needs Theo's yes on the write path below). The plan below keeps its old numbers.

## Specs 006 to 009, the five read abilities (architect plan, 2026-11-30, waits for Theo)

Numbers superseded: see "Spec 009" above (009 find-products-missing-data, 010
get-generation-stats, 011 list-setting-values). The reasoning below still holds.

Theo's request was size L, so it is split into four M specs. They are built one at a time: each
spec branches from `main` only after the one before it is merged, because each adds its abilities
to the same `custom_definitions()` of the abilities class. Every ability is read only, at access
level Read only, with permission `manage_options`, and none starts a generation.

| Spec | Abilities | Depends on | Touches the creator |
|---|---|---|---|
| 006 | `explain-product`, `preview-product-entry` | 005 (merged) | one public read-only method, `preview_product()` |
| 007 | `list-setting-values` (design superseded by 'Spec 011': also search, paging and resolving a proposed list) | 006 | no |
| 008 | `find-products-missing-data` | 007 | no |
| 009 | `get-generation-stats` | 008, plus Theo's yes below | yes, a write path (see below) |

- **Why 006 first, with both abilities (agrees with Theo).** They need the same single computation
  (one product's entry, computed by the creator itself), and "why is product X not in the feed" is
  the one Theo marked VERY IMPORTANT. 006 also sets the shape the later specs copy: one small
  definitions class per ability group (`Dicha_Skroutz_Feed_Product_Abilities`, as
  `Dc_Custom_Availability_Min_Qty_Ability` in dc-custom-availability), and
  `custom_definitions()` returns the union of those classes' definitions. Each later spec adds one
  line there.
- **Why not 007 first, although it is the easiest.** It needs nothing from 006, and 006 needs
  nothing from it: `explain-product` names only the product's own categories and tags itself.
  Putting 007 first would only push the important spec back by one build and review cycle. If
  Theo wants a quick, low-risk first run anyway, 007 can swap with 006. Nothing else changes.
- **008 after 007.** It is the spec where performance matters most: a window of at most about 100
  products per call, with a keyset cursor on the product id, primed caches, and the same data
  helper getters the creator uses to decide "no image", "no category" and "price 0". It reuses
  006's checks.
- **009 needs Theo's decision before its spec is written (decided: yes, Theo 2026-12-03, now spec 010,
  see "Spec 010" above).** Today the duration, peak
  memory and counts exist only as WooCommerce log lines. Nothing is written at log level
  `disabled`, and counts are written only at `full`. The log handler can be the database or
  files. So reading the logs is fragile, and the architect recommends against it. The
  recommendation is a write path in the generation: at the end of `run_generation()` a new action
  `dicha_skroutz_feed/generation/finished` with the run's numbers (start, duration, peak memory,
  memory limit, products exported, products skipped, result, trigger). A small listener class
  then keeps the last 10 runs in a non-autoloaded option `dicha_skroutz_feed_generation_stats`
  (about 2 KB, removed by `uninstall.php`'s `dicha_skroutz_feed_%`). This changes the creator
  more than "one small read-only method": about 10 added lines in a private method, plus a new
  public hook. The feed bytes stay the same, and the baseline check of spec 006 applies there
  too. Without Theo's yes, 009 is dropped or limited to what `get-status` already reads.
- **Byte-for-byte rule for every spec that touches the creator:** `git diff main --
  admin/class-dc-skroutz-feed-creator.php` shows only added lines. The feed generated on the local
  site equals `.git/dc-feed-baseline-skroutz.xml`, except for the `<created_at>` line (commands in
  spec 006 → Acceptance criteria).

## Spec 005, AI access and abilities (Theo, 2026-11-30)

- **Kickoff.** One spec (no parallel question); no browser QA for 005 (Theo): the AI assistant
  page and the abilities are left to Theo's own testing.
- **Open questions of spec 005 (Theo):** 1) an assistant may change ALL settings of the registry
  (prices, shipping, filters, schedule, email, everything); only the access level stays human-only
  (DCP-020 general rule); 2) no `generate-feed` ability: the generation is heavy and must not start
  from MCP; 3) only the `.pot` is updated, translations come from translate.wordpress.org (Theo);
  4) the Greek files of the `dc-ai-assistant` domain ship inside the plugin (from the catalogue);
  whether Plugin Check / wordpress.org objects is Theo's concern before the release; 5) "why is
  product X not in the feed" is its own spec after 005 (VERY IMPORTANT, in the spec's Follow-ups);
  6) see the next point.
- **Feed generation in one run (Theo).** The whole catalogue keeps being generated in one Action
  Scheduler action (WP-Cron schedule) or one server-cron / WP-CLI run, as today. This deviation
  from performance.md → Jobs (bounded work per action) is accepted for now. Do not raise it again
  in reviews; it is revisited only if Theo asks, or before any on-demand generation from an AI
  assistant.
- **Approved with the architect's additions (Theo):** server-side number check for Global Price
  Increase, Fixed Shipping Cost and Free Shipping over (empty or non-negative number, else the
  stored value is kept; also for the form, "Fix:" changelog line); an old string-format cron
  value shows `attention` in `get-status`; follow-up for a read ability with the names of
  attributes, categories and tags.
- **Abilities class vs template (review round 1, supervisor).** `Dicha_Skroutz_Feed_Abilities` has
  no public `failed_jobs()` (the template's reads the `{{SLUG}}` group, which this plugin does not
  use; the jobs area is `Dicha_Skroutz_Feed_Agent_Status::failed_jobs()`) and no license check in
  `checks()` (no license). Both are intended: `/dc-dev-team:repo-update` must not report them as drift.
- **Abilities class, `$agent_status` (spec 008).** The `$agent_status` property of `Dicha_Skroutz_Feed_Abilities`
  and its two resets (the `Agent_Status` helper kept between calls) are an intended difference from the
  template, like `failed_jobs()` and the license check above: `/dc-dev-team:repo-update` must not report them as drift.
- **Next (for the next session):** after PR #6 is merged, in a new session from the updated `main`:
  the spec "why is product X not in the feed" (read ability, VERY IMPORTANT, spec 005 Follow-ups).
  (The review follow-ups of 005 were all fixed in PR #6 at Theo's request.)
- **Next custom abilities (Theo, 2026-11-30).** Theo chose five read abilities for the next specs:
  `explain-product` (why a product or variation is not in the feed, or has another price or
  availability), `preview-product-entry` (the product's XML entry without a generation),
  `find-products-missing-data` (products without EAN, image, category, price or manufacturer,
  paginated), `list-setting-values` (design superseded by 'Spec 011': also search, paging and resolving a proposed list) (names and ids of attributes, categories, tags) and
  `get-generation-stats` (duration, peak memory and counts of the last generations). Not chosen:
  `feed-summary`, `update-product-feed-fields`. Split and order are decided by the architect
  in the next session; specs are written one at a time against the merged `main`.

## Spec 004, settings change log (Theo, 2026-11-30)

- **Kickoff.** One spec at a time (series); no browser QA for 004 (Theo): the settings save is left
  to Theo's own testing.
- **Open questions of spec 004 (Theo):** 1) yes, one-argument `sanitize_categories_mode()` and
  `sanitize_tags_mode()` for the form and the registry; 2) Theo installs `wp-cli.phar` in Laragon,
  so the `via: cli` acceptance check runs as written.
- **WP-CLI on the local site (Theo):** installed as `C:/laragon/www/demo-wordpress/wp-cli`, run with
  `php wp-cli <command>` from the WordPress root (AGENTS.md → Repo-specific notes). The older
  notes below that say WP-CLI is not installed here (e.g. the `.pot` note) are out of date.
- **Next (for the next session):** spec 005 (AI access and abilities, DCP-020) starts only after
  PR #5 is merged and the lock heartbeat (commit `b2be05a`) is on `main`, in a new session, branch
  from the updated `main`. Have the architect re-check the 005 draft against `main` first (004 was
  drafted before 003 and needed a refresh). The registry now lives in
  `admin/class-dc-skroutz-feed-settings-registry.php`; 005 adds its entries there.

## Spec 003, settings page on the Settings API (Theo, 2026-11-30)

- **Kickoff.** One spec at a time (series); no browser QA for 003 (Theo): the screens are left to
  Theo's own testing.
- **Open questions of spec 003 (Theo):** 1) action links in the settings class, as the DCP-016
  template; 2) keep the sections page id `dicha_skroutz_feed_settings` (`SECTIONS_PAGE`); 3) keep
  requirements 12 to 15 (single-query taxonomy lists, cap, `array_flip`, `max_input_vars` guard);
  4) AJAX search for the categories and tags selects not now: stays in the spec's Follow-ups.
- **Follow-ups of spec 003 (Theo, 2026-11-30):**
  - Size of `admin/class-dc-skroutz-feed-settings.php` (over 600 lines, sanitizers and feed
    notice in the template class): accepted. Do not raise it again in later reviews.
  - A truncated save on a site where an option does not exist yet creates it with the fallback
    (`''`, `[]`, cron `[ 'h' => '', 'm' => 0 ]`): Theo considers it ok.
  - `max_input_vars` suggestion in the guides and to hosts: 5000. Not a follow-up any more.
  - Page title `Skroutz/BestPrice XML by Digital Challenge`, as the DCP-016 template (replaces the
    round 1 decision to keep the old title). Leaving out the template's empty REGISTRY and FIELDS
    AND SECTIONS separators is ok.
  - Fixed in PR #4 at Theo's request: the cron value is checked before scheduling, the option
    caches are primed before the fields, the `include` query has a `number`.
  - AJAX search for the selects: left for later. Old lint findings on untouched lines: left.
- **Next (for the next session):** spec 004 (settings change log, DCP-019) starts only after PR #4
  is merged, in a new session, branch from the updated `main`. Spec 005 must call the shared
  sanitizers with the option name (`sanitize_incl_excl_mode( $v, '<option>' )`, spec 003 R7a fix).

## Spec 002, admin class split part 1 (Theo, 2026-11-30)

- **Kickoff.** One spec at a time (the series 002 to 005 depends spec on spec); no browser QA for
  002 (Theo): the screens are left to Theo's own testing.
- **`Dicha_Skroutz_Feed_Availability` (Theo):** yes, a sixth class for the availability options
  and their validation.
- **No wrappers for moved static methods (Theo).** No external plugin or code calls the plugin's
  classes directly; every customization goes through `apply_filters()` / `do_action()`, whose
  names and arguments never change. So moved public methods (spec 002 and the specs after it)
  leave the old class with no wrapper and no `@deprecated` stub.
- **Product list availability filter, `meta_query` on `meta_value` (performance follow-up of
  spec 002): ignored by theo-gk.** Kept as it is: admin-only and used rarely. Do not raise it again
  in later reviews unless the filter starts running outside the admin product list.
- **Next (for the next session):** spec 003 (settings page, Settings API) starts only after PR #2
  is merged, in a new session, branch from the updated `main`. It inherits the "no wrappers" rule
  above and the minor follow-ups of spec 002 that touch the admin class (methods without
  visibility, non-strict `in_array`).

## Overnight run (2026-11-30, decisions delegated by Theo, to review in PR #1)

Theo asked for one PR with everything and delegated the decisions to Claude while away. Each
decision below is Claude's, marked "(Claude)", and waits for Theo's review in the PR.

- **One PR (Theo).** Adoption, reformat, security fixes and the low-risk patterns are all in PR #1,
  each in its own commits, instead of the separate PRs repo-adopt and repo-update describe.
- **Manual feed generation needs `manage_options` (Claude)**, the capability of the settings page
  that shows the button, plus a nonce. A refused request gets a 403.
- **Generation lock (Claude).** One lock per feed type (`dicha_skroutz_feed_generation_lock_<type>`),
  taken atomically (`INSERT IGNORE`, own token), stale after 30 minutes (a crashed run), released
  only by its owner. A second run of the same feed type while one runs: the button shows "A feed
  generation is already running", the server-cron script prints it and exits with code 1, WP-CLI
  reports it as an error. Different feed types (skroutz, bestprice) still run in parallel.
- **Atomic feed write (Claude).** XML and zip are written to a unique temp file and renamed over the
  final one, so Skroutz/BestPrice never download a half-written file. A failed zip rename is an
  error of the run.
- **Password-protected products leave the feed (Claude).** A product behind a password is not
  meant for everybody, and Skroutz would send buyers to a page they cannot open. It is a behaviour
  change for shops that have such products: it needs a changelog line, and a developer can bring
  them back with the existing filter `dicha_skroutz_feed_product_query_args`. **Theo to confirm.**
- **Custom availability is validated (Claude)** against the Skroutz values on every save path; an
  unknown value is not saved, the existing value stays.
- **wordpress.org exceptions of DCP-004 (Claude):** the plugin and listing name stay without "by
  Digital Challenge" (that would rename the wordpress.org listing), `Stable tag` and `Contributors`
  stay, Plugin URI is the wordpress.org page.
- **DCP-017 (Claude):** the Greek link text became "See all Digital Challenge plugins". There is no
  `-el.po` in the repo, so the Greek must be added on translate.wordpress.org for the new msgid.
- **`.pot` edited by hand (Claude):** WP-CLI is not installed here; run `wp i18n make-pot` before
  the next release so references and the creation date are right.
- **Not applied tonight, need Theo's approval of a spec:** DCP-016 with the admin
  class split, DCP-019, DCP-020. The dc-dev-team rule is that an agent never approves a spec, even
  when told to work alone; the spec(s) are in `docs/specs/` with `Status: draft`.

## Adoption (dc-dev-team repo-adopt, 2026-11-30)

- **Formatting (Theo, 2026-11-30): now.** The reformat to the house style (DCP-003) and the missing
  docblocks (DCP-015). Done in PR #1 (commits 44802ad, 83164ef, 3d02dbb) after Theo asked for one
  PR. The adopt commit itself changes no plugin code.
- **Big classes (Theo, 2026-11-30).**
  - `Dicha_Skroutz_Feed_Admin` (`admin/class-dc-skroutz-feed-admin.php`, 2109 lines): **yes, after
    the patterns**, as a refactor spec through `/dc-dev-team:feature`, together with the settings
    page work of DCP-016. Proposed split (no hook, option or behaviour changes):
    `Dicha_Skroutz_Feed_Settings` (menu, tab, register/render/save, possibly
    `Dicha_Skroutz_Feed_Settings_Fields` for the 18 field renderers), `Dicha_Skroutz_Feed_Monitor`
    (generation status check, email alerts, Action Scheduler scheduling),
    `Dicha_Skroutz_Feed_Product_Fields` (product and variation edit fields),
    `Dicha_Skroutz_Feed_Product_List` (availability column, list filter, quick and bulk edit),
    `Dicha_Skroutz_Feed_Paths` (static feed folder, filename and URL helpers). The admin class keeps
    assets, WooCommerce features and the action links. Size L, about 6 to 8 agent hours.
  - `Dicha_Skroutz_Feed_Creator` (1355 lines): **never**. Proposed split was Product_Query,
    Node_Builder and Xml_Writer; the feed output must stay byte for byte the same and the gain does
    not justify the risk.
  - `Dicha_Skroutz_Feed_Data_Helper` (794 lines): **never**. Cohesive `skroutz_get_*` getters, one
    per feed field; only the brands helpers (about 80 lines) would split off.
- **Uninstall (Theo, 2026-11-30).** `uninstall.php` deletes every option of the plugin and the
  scheduled actions, and keeps the product and variation meta (EAN, custom availability, Skroutz
  price) and the `wp-content/uploads/dc-export-feeds/` folder. No "Delete all data" setting.
  **Pending fix, done in `2adc5cc` (2026-11-30):** it missed `dicha_skroutz_incl_excl_mode_categories` and
  `dicha_skroutz_incl_excl_mode_tags`, and its `LIKE` query was not built with `$wpdb->prepare()` /
  `$wpdb->esc_like()` (wordpress-plugin.md → Uninstall and deactivation).
- **File names (Theo, 2026-11-30).** New class files follow the repo's scheme
  `class-dc-skroutz-feed-<thing>.php`, not `class-<slug>-<thing>.php` (AGENTS.md → Repo-specific
  notes).
- **Greek outside i18n functions** (17 lines: Skroutz availability values, `WP_Error` messages
  compared in `detect_data_errors()`) is feed output or logic, not part of DCP-017. Changing it is a
  behaviour change that needs its own spec.
- **Release (Theo, 2026-11-30).** The plugin is released to wordpress.org over SVN by hand. The
  shared DC release workflow is not used (DCP-006 skipped). `.github/workflows/release.yml` only
  makes the GitHub side: it checks that the `Version:` header, the version constant, `Stable tag`
  and a `= x.y.z =` changelog entry agree, builds the zip from `.distignore`, creates the tag
  `x.y.z` (no `v`, as the wordpress.org SVN tags) and the GitHub Release with the changelog entry as
  notes and the zip attached. Run by a human only.
- **PHPStan** also scans `woocommerce-packages-stubs.php` (Action Scheduler functions), which the
  dc-dev-team template does not list. Without it every `as_*()` call is a false "function not found".

## Spec 008 kickoff (Theo, 2026-12-03)

- One spec, no parallel question. Browser QA: no (Theo checks the site himself).

## DC patterns

Standards and tooling from dc-dev-team 1.3.1, 2026-12-04.
Code patterns detected with dc-dev-team 0.10.0, 2026-11-30.

| ID | Status | Date | PR / branch | Reason |
|---|---|---|---|---|
| DCP-001 | not-applicable | 2026-11-30 | | No license key: free plugin distributed through wordpress.org. |
| DCP-002 | already-present | 2026-11-30 | | `.editorconfig` byte-identical to the canonical one (`cmp` clean). |
| DCP-003 | applied | 2026-11-30 | #1 | Commits 44802ad and 3d02dbb, checked with `git diff -w`. Strict comparisons and `current_time()` sniffs left as they are (they change behaviour). |
| DCP-004 | applied | 2026-11-30 | #1 | Plugin Name, README name line, Contributors and Stable tag kept (wordpress.org listing); Plugin URI is the wordpress.org page; header order, Author URI and README `Version` line done. Deviation (spec 024 #35, D2a): no `Tested up to` in the PHP header (README.txt only) until kit issue dc-plugin-dev-kit#26 is done. |
| DCP-005 | applied | 2026-11-30 | #1 | Spec 001, commit 6025a2d: `Dicha_Skroutz_Feed::declare_woocommerce_features_compatibility()` in the core class, `custom_order_tables` and `cart_checkout_blocks` both `true`; the admin method is removed. |
| DCP-006 | skipped | 2026-11-30 | #1 | Theo: releases go to wordpress.org over SVN, by hand; the shared workflow is not needed. `.github/workflows/release.yml` is a GitHub-only release instead (checks the versions, tag, GitHub Release with the changelog and the zip). Re-open only if the plugin moves to the dicha.gr update server. |
| DCP-007 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No `.distignore` before; no plugin-specific lines needed. |
| DCP-008 | applied | 2026-11-30 | chore/dc-dev-team-adopt | |
| DCP-009 | applied | 2026-11-30 | #1 | `load_plugin_textdomain` hooked on `init`; no string is translated before `init`. |
| DCP-010 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No runtime `vendor/` and no root `composer.json` before; root `composer.json` has only `php`, no root `composer.lock`. |
| DCP-011 | applied | 2026-11-30 | #1 | WordPress 6.0, WooCommerce 6.5.0 in header, README.txt, WC fallback, `.phpcs.xml.dist`, AGENTS.md; PHP 7.4 kept. |
| DCP-012 | applied | 2026-11-30 | #1 | Spec 001, commits 6025a2d and the alias removal after it. No aliases (Theo, open question 1 (b), as DCP-012 says): `DICHA_SKROUTZ_FEED_FILE` and `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` are gone. The 1.3.0 README.txt changelog must say so (line ready in the release notes of PR #1). |
| DCP-013 | not-applicable | 2026-11-30 | | Updates from wordpress.org, not from dicha.gr. |
| DCP-014 | applied | 2026-11-30 | #1 | `Dicha_Skroutz_Feed::get_assets_version()` used by both enqueue methods; `defer` and selectWoo kept. |
| DCP-015 | applied | 2026-11-30 | #1 | Commit 83164ef; no `@return void` added, as the pattern says. |
| DCP-016 | applied | 2026-12-08 | #20 | Old version: menu, tab and settings inside the admin class, custom `admin_post_save_settings` handler (`includes/class-dc-skroutz-feed.php:123`), untranslated tab labels, no `settings_errors()`. Together with the admin class split (above). Applied in #4; spec 013 (#16) added the section "Optional product fields" (four array settings, their sanitizers in the settings class, as the template); spec 014 (#17) added Outlet and Expiration Date to it (a tag select with WooCommerce's term search); spec 016 (#18) added Specifications to it (an attribute multi-select, at most 10, `sanitize_specifications()` in the settings class). spec 017 (#20) added the section "Feed URL" (checkbox `private_file_name`, one-way `sanitize_private_file_name()` in the settings class) and a URL box with two admin-post buttons in the new class `admin/class-dc-skroutz-feed-url-settings.php` (the settings class was already over 600 lines). |
| DCP-017 | applied | 2026-11-30 | #1 | Greek link text now English; no `-el.po` in the repo (translations from wordpress.org), so the Greek is not moved; `.pot` updated by hand. |
| DCP-018 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No `CLAUDE.md` or `.junie/` in the repo before. |
| DCP-019 | applied | 2026-12-08 | #20 | Change log option `dicha_skroutz_feed_change_log`, 20 watched options from the settings registry (spec 004). Applied in #5; spec 013 (#16) added its four settings to the registry, so the change log watches them with no other change; spec 014 (#17) added two more the same way; spec 016 (#18) one more (`specifications`). Product meta written by `update-product-fields` is not recorded (Theo, 2026-12-05). spec 017 (#20) two more (`private_file_name`, and `feed_file_key` as `secret`, hidden in the log). |
| DCP-020 | applied | 2026-12-16 | #35 | Refreshed from 0.10.0 (spec 005) to 1.2.0 (spec 008); moved to includes/ai/ for 1.3.0 (spec 012): access class, abilities class (contract() reads includes/ai/), contract JSON byte for byte, includes/ai/index.php. Spec 010 (#12) added the custom ability get-generation-stats after "Rules for every ability". Spec 011 (#13) added list-setting-values; list_settings() stays as the template. Intended differences from the pattern: the five own *-abilities.php classes are in includes/ai/ too, their helpers in includes/ (Theo, 2026-12-04, "Spec 012"). Intended differences from the template: Agent_Status ($agent_status and its resets), no failed_jobs(), no license check. The 1.3.1 update of the pattern (custom abilities classes in includes/ai/ too) is in since #14: repo-update 1.3.1 found every class of abilities there and none outside it (2026-12-04). Spec 013 (#16) added the four object settings to the registry and list-setting-values, and the get-status check optional_fields. Spec 014 (#17) added the custom write ability update-product-fields (level read_changes, preview and token as the template) in includes/ai/class-dc-skroutz-feed-product-field-abilities.php; only custom_definitions() changed. Intended difference (Theo, 2026-12-05): its writes are not recorded, against the rule "every write is kept with the agent's reason"; the template's apply message still says "kept in the change log" (superseded by spec 024 (b): the ability now says its changes are not kept). Spec 016 (#18) added the registry entry `specifications` (so `update-setting`, `list-settings`, `list-setting-values`) and its lines in the get-status check optional_fields; no new ability. Spec 017 (#20) added the registry entries `private_file_name` (agent true) and `feed_file_key` (secret, agent false), the get-status check `feed_url` and details `feed_file_name`, and `mask()` of the feed's random part in get-status, get-last-errors (`failed_job_item()`) and get-generation-stats; no new ability. Spec 024 (#35) brings it to 1.4.2 (`dc_change_log_missing`, `keep_out_of_autoload()`, the `class_exists()` guards of the abilities class, the grant removed on every site of a multisite network in `uninstall.php`). Intended differences added by spec 024: (a) the repo's copy of `includes/shared/class-dc-ai-assistant.php` uses the plugin's text domain `xml-feed-for-skroutz-for-woocommerce` (`TEXT_DOMAIN` and its 8 strings, no `load_textdomain()`, `includes/shared/languages/` deleted, the 8 strings are in the plugin's `.pot`), because a bundled file loaded into another domain stops the wordpress.org translations of the plugin since WordPress 6.7; `/dc-dev-team:repo-update` keeps the domain and does not bring `includes/shared/languages/` back in this repo until kit issue #27 is done (Theo, 2026-12-16, D2b); (b) `run()` takes the apply message from the definition's `applied_message` when it has one, which `update-product-fields` sets to say that its changes are not kept in the change log (the only line of `run()` that differs from the template). |
| DCP-023 | applied | 2026-12-03 | chore/dc-repo-update-1.2.0 | `dev` created from `main` and made the default branch by Theo before this run (no open PRs to move). AGENTS.md has the Work/Release branch lines; the release-branch job is added to the repo's own `.github/workflows/release.yml` (DCP-006 stays skipped). |
