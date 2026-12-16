# Spec 024: Release 1.3.0 fixes (the release-readiness review)

Status: approved (Theo, 2026-12-16) · Size: M · Depends on: none (`dev` at `a9fda27`: specs 019 to 023 and #34 merged) · Branch: fix/024-release-1-3-0-fixes

1.3.0 is not released yet (last release 1.2.4 = `a237770`). The release-readiness review found the items below; Theo
decided every one of them on 2026-12-16 (D1 to D7, `docs/decisions.md` → "Release 1.3.0 review"). This spec records
them; the scope is fixed. Every file:line was checked on `a9fda27`.

## Goal
1.3.0 goes to wordpress.org with a changelog a shop owner can read, without the two Plugin Check errors, with the feed
updated also on hosts where WordPress writes files over FTP, without the private feed file name in any log, with a
"Remove the old URL" button that a left-over zip can no longer hide, and with AI answers (preview, warnings,
missing-data list, explain) that show what the feed writes. The AI pattern (DCP-020) is brought up to dc-dev-team
1.4.2, and `update-product-fields` stops claiming that its changes are kept in the change log.

## Out of scope
- Re-opening D1 to D7. The DCP-020 pattern itself and the other DC plugins (kit issues
  https://github.com/Digital-Challenge/dc-plugin-dev-kit/issues/26 and /27).
- `== Upgrade Notice ==`: README.txt has none at `a9fda27`; none is added (D1 is about the changelog). README.txt keeps
  both `Version:` and `Stable tag:`.
- On FTP hosts, the zip (`ZipArchive`, native) and the old-name copy (`Folder::refresh_old_file()`, native) are not moved
  to `WP_Filesystem`: if PHP cannot write the folder, no new zip is made and the old-name copy reports its error as today.
- With only a left-over zip, the old-URL warning keeps its text and lists the `.xml` URL (texts unchanged).
- Product_Entry keeps not turning tabs and line breaks of specifications into spaces as `write_xml()` does (not in the
  review's list).
- Streaming the XML (F-UP-013-01) and freeing nodes one by one during `xmlProcess()`.

## External API facts
Checked 2026-12-16, in the local WordPress 7.2 source (`C:/laragon/www/demo-wordpress`) and the URLs given.
- **F1, `WP_Filesystem_*::move( $source, $destination, $overwrite )`**
  (https://developer.wordpress.org/reference/classes/wp_filesystem_ftpext/move/): `ftpext` returns
  `ftp_rename( $this->link, $source, $destination )` and ignores `$overwrite` (`class-wp-filesystem-ftpext.php:432-434`);
  `ftpsockets` returns `(bool) $this->ftp->rename()` (`:439-441`); `direct` with `$overwrite` deletes the destination
  first, then `@rename()`, then copy (`class-wp-filesystem-direct.php:364-385`); `ssh2` deletes the destination, then
  renames (`class-wp-filesystem-ssh2.php:577-589`). The base class has `public $method` (`class-wp-filesystem-base.php:56`),
  set to `direct`, `ftpext`, `ftpsockets` or `ssh2` by each constructor.
- **F2** Whether an FTP server's rename replaces an existing file: server dependent, **UNVERIFIED**. When it refuses,
  `move()` returns false and the old feed stays.
- **F3** Plugin Check 2.2.0 (installed on the local site, `plugin-check/includes/Checker/Checks/Plugin_Repo/Plugin_Readme_Check.php:1015-1048`):
  ERROR `plugin_header_tested_up_to_not_allowed` ("The "Tested up to" field must be declared only in the readme file"),
  linking https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/#readme-header-information,
  where "Tested up to" is a readme header field.
- **F4** Translations (https://make.wordpress.org/core/2024/10/21/i18n-improvements-6-7/): since 6.7
  `load_plugin_textdomain()` only registers the path (`l10n.php:1124`, `@since 6.7.0` at `:1094`) and the file loads just in
  time; `get_translations_for_domain()` (`l10n.php:1582-1586`) skips just-in-time loading once `$l10n[ $domain ]` is
  set. So a `load_textdomain()` of a bundled file into the plugin's domain stops the plugin's wordpress.org translations.
- **F5** `rest_sanitize_boolean()` (`rest-api.php:1661-1672`): strings `false` and `0` are false, `''` is false, other
  strings true. `rest_is_boolean()` (`:1682`) accepts `false`, `true`, `0`, `1`, so before 7.2 the string `"false"` passes
  the input schema unchanged; 7.2 also sanitizes the input (`WP_Ability::sanitize_input()`, `class-wp-ability.php:585`).
- **F6** `WP_Ability::validate_output()` (`class-wp-ability.php:947-962`): the output is checked with
  `rest_validate_value_from_schema()`; a mismatch fails the whole call with `ability_invalid_output`.
- **F7** RightPress filter `rp_wcdpd_request_is_product_feed`: third party, **UNVERIFIED** (the plugin uses it since
  before 1.2.4; spec 006).

## Requirements
**A. DCP-020 up to dc-dev-team 1.4.2 (item 13, D7).** The diff of the catalogue against `a9fda27` is exactly 1 to 4.
1. `includes/ai/dc-common-abilities.json` is the catalogue's byte for byte (it adds the error `dc_change_log_missing`, line 12).
2. `includes/ai/class-dc-skroutz-feed-agent-access.php` is the template with the placeholders filled: it gains the
   private static `keep_out_of_autoload()`, called at the end of `register_setting()`, and the new comment in `stored()`.
3. `includes/ai/class-dc-skroutz-feed-abilities.php` is the template with its four filled places and the recorded
   differences (`$agent_status` and its two resets, no `failed_jobs()`, `checks()` through `Agent_Status`): it gains
   `change_log_missing()`, the change-log guard and `$logged` in `run()`, the `class_exists()` guards of
   `update_setting()` and `list_setting_changes()` (which loses its `: array` return type). Plus requirement 11.
4. `uninstall.php` removes `dicha_skroutz_feed_agent_access` and `_agent_access_until` on every site of a multisite
   network (the closure and loop of DCP-020 → Compatibility → Uninstall), outside any condition; the rest is unchanged.
5. `includes/shared/` and `includes/ai/index.php` are already identical to the catalogue (`cmp`, `a9fda27`): nothing is
   copied; part B applies on top. The repo has no `-el.po`, so `agent-access-strings-el.po` is not merged.
6. `docs/decisions.md` → DC patterns, DCP-020 row: 1.4.2, this PR, the intended differences of parts B and C.

**B. The AI assistant page in the plugin's text domain (item 10, D2b).**
7. In the repo's copy of `includes/shared/class-dc-ai-assistant.php`, `TEXT_DOMAIN` and the domain of all 8 translatable
   strings (`:115, 116, 179, 185, 187, 191, 200, 205`) are `xml-feed-for-skroutz-for-woocommerce`. `MENU_SLUG`
   (`dc-ai-assistant`), `VERSION`, the filter and the markup do not change.
8. Nothing is loaded into the plugin's domain (F4): the method `load_textdomain()` and its two calls in `boot()` are
   removed, and the file docblock says the copy uses the plugin's text domain (kit issue #27). `includes/shared/languages/`
   (5 files) is deleted: nothing would read it.
9. `languages/xml-feed-for-skroutz-for-woocommerce.pot` is regenerated, `includes/shared` no longer excluded, so it holds
   the 8 strings: `cd /c/laragon/www/demo-wordpress && php wp-cli i18n make-pot wp-content/plugins/xml-feed-for-skroutz-for-woocommerce wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/languages/xml-feed-for-skroutz-for-woocommerce.pot --exclude=dc-update,tests,tools,vendor,docs --domain=xml-feed-for-skroutz-for-woocommerce`.
10. `docs/decisions.md` records the deviation (DCP-020 row): `/dc-dev-team:repo-update` keeps the domain and does not
    bring back `includes/shared/languages/` in this repo until kit issue #27 is done.

**C. `update-product-fields` is not logged (item 11, D5).**
11. `run()` takes the apply message from the definition when it has one:
    `'message' => $definition['applied_message'] ?? ( $logged ? 'Applied and kept in the change log.' : 'Applied.' )`.
    It is the only line of `run()` that differs from the template.
12. `update-product-fields` sets `applied_message` to `Applied. Product field changes are not kept in the change log.`;
    its description ends with `The change is not kept in the change log (list-setting-changes does not show it): to undo
    it, call this ability again with the previous values of the preview.`; the preview `effect` is `The next feed
    generation writes these values. The change is not kept in the change log.` `update-setting` is unchanged.

**D. `find-products-missing-data` (item 2).**
13. Every `value` of a problem group is a string or null: null for `missing`, else the hit's value cast to string
    (`missing-data.php:212`; a `max_length` hit gives its length, e.g. `"14"`). No call fails with `ability_invalid_output`.
14. `include_invalid` and `include_image_size` are `rest_sanitize_boolean( $input[...] )` when set, else false
    (`missing-data-abilities.php:156-157`): `"false"`, `"0"` and `""` are false (F5).

**E. Feed file write (items 3 and 4, D3).** A new `Dicha_Skroutz_Feed_File_Writer` (Interfaces) does the replace.
15. The three messages `Could not create the file: <path>` of `saveXML()` (`creator:1597, 1616, 1623`) come from
    `File_Writer::failure()`, with the random part masked by `Dicha_Skroutz_Feed_File_Name::mask()`. So the WooCommerce
    log (`creator:1380`), the `errors` of `dicha_skroutz_feed/generation/finished` and the stored statistics show `[hidden]`.
16. `replace()` tries the native `rename()` first (atomic); no PHP warning of it, or of the fallback, reaches a log:
    both calls are silenced as `Folder::replace_with_copy_of()` does (`@` with the named `phpcs:ignore` and its reason).
17. Only when the native rename fails and `$filesystem->method` is not `direct`: `$filesystem->move( $tmp, $final, true )`.
    With `direct` there is no second try (F1: it would delete the live feed, then repeat the same rename).
18. Both fail: `replace()` returns false and `saveXML()` keeps today's path (the masked error, temp files removed, run
    `failed`). Known limit (F1): `ssh2` deletes the old file before it renames.
19. It serves both renames, the XML (`creator:1615`) and the zip (`:1622`).

**F. Values as the feed writes them (item 6).**
20. `Dicha_Skroutz_Feed_Xml_Text::decode()` holds the creator's rule (`decode_for_cdata()`, `creator:1796-1803`):
    `description` as it is, any other node `html_entity_decode( $value, ENT_QUOTES | ENT_XML1, 'UTF-8' )`.
    `as_written()` is `decode( $node_name, clean( $value ) )`.
21. The creator calls `Xml_Text::decode()` at `:1751, 1757, 1774, 1779` (`:1757` is the inline copy) and
    `decode_for_cdata()` is deleted. The feed stays byte for byte (the feed scenario suite).
22. `Product_Entry::format_node()` writes every scalar value through `Xml_Text::as_written( <its key>, $value )` and each
    additional image with the key `additional_imageurl`; the description is cut after that, as today. The names and
    values of `specifications` are only cleaned (`Xml_Text::clean()`), as `Specifications::write_xml()` writes them.
23. `Node_Warnings` reads every value it checks and shows through `as_written()` with the value's node key (the
    `max_length` hits measure the decoded text); the specifications are only cleaned, as in 22.

**G. The explainer reads prices as the feed (item 7).**
24. `Dicha_Skroutz_Feed_Feed_Context::run( $callback )` adds `__return_true` to `rp_wcdpd_request_is_product_feed`,
    runs the callback, removes the filter in `finally` and returns the callback's value.
25. The creator's build (`run_generation()` `:272-279`, `preview_products()` `:743-750`) goes through it.
26. `Product_Explainer::explain()` runs its checks, `price()` and `availability()` (`explainer:89-96`) inside one
    `Feed_Context::run()`; the filter is gone when `explain()` returns.

**H. Old URL (item 5).**
27. `Folder::kept_old_files()` keeps a base when `<base>.xml` **or** `<base>.xml.zip` is a file (`folder:161`);
    `remove_old_files()` is unchanged. So the URL box shows the old-URL warning and its button, `get-status` `feed_url`
    is `attention`, and "Change the private URL" waits until the zip is removed.

**I. Lint (item 8).**
28. `monitor:182` passes `time()` instead of `current_time( 'timestamp', true )` (same value).
29. `schedule-fields:79-83`: the two sentences are two `<p class="desc">` paragraphs, no `<br>`.

**J. Release texts (items 1, 9 and 12, D1, D2a, D4).**
30. README.txt: no `= Unreleased =`; right after `== Changelog ==` comes the `= 1.3.0 =` section below, exactly; the
    sections from `= 1.2.4 =` down do not change; the version stays 1.3.0 everywhere. `release.yml` publishes only that
    section, so nothing of 1.3.0 is outside it.
31. The `Tested up to:` line leaves the header of `xml-feed-for-skroutz-for-woocommerce.php` (F3); README.txt keeps it;
    `WC requires at least` and `WC tested up to` stay. `docs/decisions.md`, DCP-004 row: the deviation, kit issue #26.
32. AGENTS.md → This repo: the release line ends with "wordpress.org SVN is updated by hand: its `trunk/` and
    `tags/<version>/` get exactly the files of the zip that `release.yml` builds (the `.distignore` list), nothing else
    (Theo, 2026-12-16)"; the AI line no longer says the shared page is "never edited here"; a new line names the two
    wordpress.org deviations (B, 31) with the kit issues and the make-pot command of requirement 9.
33. `docs/developer.md` gets a "Releases" section with the rule of 32 (docs-writer).

**K. Free the nodes before serialization (only if Q1 = yes).**
34. `saveXML()` hands the array to `build_xml()` as `$this->build_xml( $this->take_nodes(), $created_at )`, with no
    local variable that would keep it alive (private `take_nodes()`: stores the count in a private `?int $nodes_count`,
    returns the array and empties the property). `build_xml()` runs `unset( $nodes );` then `gc_mem_caches()` guarded by `function_exists()` (hosts may disable it) right after
    `xmlProcess( [ 'products' => $nodes ], ... )` (`:1660` at `118a4bd`) and before `new DOMDocument` (`:1662`, so
    before the `dicha_skroutz_feed_format_output` filter). `unset()` only puts the array's small blocks in the
    allocator's free lists; `gc_mem_caches()` gives back the 2 MB chunks left empty, also those the object-cache flush
    at the end of the build emptied ("Reclaims memory used by the Zend Engine memory manager", returns the bytes
    freed, PHP 7 and 8: https://www.php.net/manual/en/function.gc-mem-caches.php, checked 2026-12-16). A caller that
    keeps its own copy (the feed scenario suite) keeps it intact.
35. `generation_finished()` sends `products_exported` = `$nodes_count ?? count( $this->products_for_export )`: the same
    numbers as today on every path. The XML does not change.
36. Per-run state. `run_generation()` starts with private `reset_run_state()`: `products_for_export`,
    `products_with_errors` and `xml_creation_errors` `[]`, `nodes_count` null, so a second run on the same object (the
    creator of `define_feed_generation_hooks()` lives the whole request, e.g. an Action Scheduler batch) neither adds to
    the first run's arrays nor reports its count or errors (`xml_creation_errors`: same kind, found while checking
    this). The lock-lost path (`:277-280`) calls private `end_lost_run()`: `generation_finished( 'lock_lost' )` with the
    count of the array, then `products_for_export = []`, so the array is not kept for the rest of the request.

The `= 1.3.0 =` section (requirement 30), owner-facing first, all developer lines in one:
```text
= 1.3.0 =
*Release Date - 16 Dec 2026*
* Security: The feed file name gets a random part so nobody can guess its URL: on new installs always, on existing shops after "Use a private feed URL" (the old URL keeps working until you remove it). The feed folder gets an index.php so servers do not list it.
* Improvement: Password-protected products are no longer included in the feed.
* Fix: Outlet is written only as "Y", never "N": at the top of a simple product, and inside each size variation that is outlet (its own setting, else the product's), with no outlet on the variable product itself.
* Fix: A product group by colour shows the lowest price of its own sizes in the feed, not the lowest price of the whole product, and the free shipping limit is checked against that price (colour-only products as simple ones), using only the variations that stay in the feed.
* Fix: Category names, product titles, brands, colours and other names with "&" (for example "Printers & Scanners") reach Skroutz as "&", never as "&amp;" or "&amp;amp;"; a bare "&" or a character that XML does not allow no longer breaks the feed.
* Fix: Product descriptions are plain text as written in the shop: no backslash before an apostrophe, no "&amp;", and shortcodes (for example WPBakery `[vc_row]`) are removed while the text they wrap stays.
* Fix: A size given twice for the same variation (two size attributes with the same name) is written once.
* Fix: The link of a product group for attributes with Greek slugs keeps the attribute as WooCommerce writes it, and no longer carries a size argument.
* Fix: On hosts where WordPress writes files over FTP, the feed file is updated again instead of staying at its last version.
* Fix: An old feed zip left at the old URL no longer hides "Remove the old URL".
* Fix: "View XML" opens the latest feed, not a copy cached by the browser.
* Feature: The feed can include Skroutz Specifications: the product attributes chosen in the settings, each with its name and values.
* Feature: The feed can include Outlet and Expiration Date, from a custom field or a new field on the product page (Outlet also on each variation, and from a product tag).
* Feature: The feed can include Season, Size Fit, Author and Country of Origin, from a product attribute or a custom field; Country of Origin also from a fixed text.
* Feature: A "Copy URL" button next to the feed URL to submit to Skroutz and BestPrice.
* Feature: Basic logging writes all feed runs of a day into one WooCommerce log file; full logging keeps one file per run.
* Feature: Every change of the plugin's settings is recorded (who, when, from where), starting with this version.
* Feature: AI assistants, off until you allow them in Digital Challenge → AI assistant, can read the feed status, errors, settings and their change log; explain why a product or variation is or is not in the feed, with its price and availability, and show its XML entry without generating the feed; list the products that lack an EAN, image, category or price and the values that break a Skroutz rule; read the Skroutz XML rules, the duration, memory and product counts of the last 10 generations, and the names of the categories, tags and attributes. With your permission, and after your yes to each change, they can change the plugin's settings and mark products outlet or set their Expiration Date.
* Fix: The AI assistant's answers follow the feed: the same Skroutz price, options, attribute rules and dynamic prices (RightPress) as the feed, names with "&" as the feed writes them, and the list of products with missing data no longer fails on a value that is too long. Outlet and Expiration Date changes made by an assistant are not kept in the change log, and its answer now says so.
* Improvement: Only one generation of the same feed runs at a time, and the XML and zip files are replaced atomically, so marketplaces never download a half-written feed.
* Improvement: Unknown availability values are no longer saved on products and variations, and Quick Edit "Default availability" now removes the stored value, like the product screen and Bulk Edit.
* Improvement: The settings page saves through the WordPress Settings API and shows "Settings saved.", and offers the YITH brand only while YITH WooCommerce Brands is active, as the feed already did.
* Fix: Global Price Increase, Fixed Shipping Cost and Free Shipping over accept only non-negative numbers (a comma is read as the decimal point).
* Fix: Uninstall also removes the category/tag include-exclude mode options.
* Security: The "Update XML feed" button checks the user's permission and a security token, and a feed file that cannot be written no longer puts the private file name in the logs.
* Performance: Building the feed uses less peak memory in the XML stage.
* Compatibility: Requires WordPress 6.0 and WooCommerce 6.5.0 or newer; checked with WordPress 7.2 and WooCommerce 11.3.
* i18n: Translations are loaded on init, the "See all Digital Challenge plugins" link text is now in English, and the texts of Digital Challenge → AI assistant are part of this plugin's translations.
* Developers: The constants `DICHA_SKROUTZ_FEED_FILE` and `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` are removed (use `DICHA_SKROUTZ_FEED_PLUGIN_FILE` and `DICHA_SKROUTZ_FEED_PLUGIN_URL`); `Dicha_Skroutz_Feed_Admin::skroutz_get_availability_options()`, `get_default_feed_upload_folder_name()`, `get_feed_filename()` and `get_default_feed_filepath()` moved to `Dicha_Skroutz_Feed_Availability::get_options()` and `Dicha_Skroutz_Feed_Paths`, and `Dicha_Skroutz_Feed_Product_Entry::feed_code_reason()` and `Dicha_Skroutz_Feed_Missing_Data::FEED_CODES` to `Dicha_Skroutz_Feed_Feed_Codes`, all without wrappers; the filter `dicha_skroutz_feed_custom_node_data` now runs before the data check, so a callback that fills a missing value puts the product in the feed; in a variable product with colour and size groups each group's price is the lowest price of its own variations, so a `dicha_skroutz_feed_custom_price` callback that changes only the parent's price must change the variations' price too; a file name set with `dicha_skroutz_feed_custom_xml_filename` gets no random part; new action `dicha_skroutz_feed/generation/finished` with the numbers of each run; AI abilities declare their capability on WordPress 7.2+ and their previews no longer depend on the order of the input; a stored last-run value that is not a positive time (the 1.0.x text, or 0) reads as "never generated"; uninstall removes the AI assistant access on every site of a multisite network; the feed, the settings page and the AI abilities share one class each for product fields, product checks, last run, feed codes, brands, attributes and paths, with no change to the feed, the filters or the actions.
```

## Interfaces
- `includes/class-dc-skroutz-feed-file-writer.php` (new) → `Dicha_Skroutz_Feed_File_Writer`:
  `__construct( $filesystem )` (`@param WP_Filesystem_Base`, the connected `$wp_filesystem` of `saveXML()`);
  `replace( string $tmp, string $final ): bool` (true when `$final` holds the data of `$tmp`; requirements 16 to 18);
  `public static failure( string $path ): string`, e.g.
  `Could not create the file: /home/shop/public_html/wp-content/uploads/dc-export-feeds/skroutz-[hidden].xml`.
  Required in `load_dependencies()` next to the folder class.
- `includes/class-dc-skroutz-feed-feed-context.php` (new) → `Dicha_Skroutz_Feed_Feed_Context`:
  `const RIGHTPRESS_FILTER = 'rp_wcdpd_request_is_product_feed'`; `public static run( callable $callback )` (`@return mixed`,
  the callback's value). Required in `load_dependencies()`.
- `includes/class-dc-skroutz-feed-xml-text.php` → `Dicha_Skroutz_Feed_Xml_Text`, added:
  `public static decode( string $node_name, string $value ): string` (`decode( 'category', 'Printers &amp; Scanners' )` →
  `Printers & Scanners`; `decode( 'description', 'A &amp; B' )` → `A &amp; B`);
  `public static as_written( string $node_name, $value ): string` (`as_written( 'name', " Tom &amp; Jerry\x07" )` → `Tom & Jerry`).
- `Dicha_Skroutz_Feed_Product_Entry::format_node( array $node ): array`, same signature. Example:
  `[ 'id' => 776, 'name' => 'Tom &amp; Jerry', 'description' => 'A &amp; B', 'specifications' => [ 'Υλικό' => 'X &amp; Y' ] ]`
  → `[ 'id' => '776', 'name' => 'Tom & Jerry', 'description' => 'A &amp; B', 'specifications' => [ 'Υλικό' => 'X &amp; Y' ] ]`.
- `Dicha_Skroutz_Feed_Node_Warnings::check_node()` / `for_nodes()`: same signatures and hit shapes; values decoded (23).
- `Dicha_Skroutz_Feed_Missing_Data::problems()`: same shape, `value` `?string`. One group:
  `{ "field": "ean", "code": "invalid", "section": "ean", "rule": "ean.max_length", "feed_code": null, "in_feed": true, "count": 1, "ids": [ "812" ], "value": "14" }`:
  `value` the text shown (for `max_length` the length in characters; else the value, at most 100 characters), null for `missing`.
- `Dicha_Skroutz_Feed_Missing_Data_Abilities::find( array $input )`: booleans as requirement 14; output unchanged.
- `Dicha_Skroutz_Feed_Folder::kept_old_files(): array`: base names without `.xml`, sorted, e.g. `[ "skroutz" ]` with only
  `skroutz.xml.zip` left.
- `Dicha_Skroutz_Feed_Abilities`: private `change_log_missing(): WP_Error`; `list_setting_changes( array $input )` returns
  `array|WP_Error`; definition key `applied_message` (string, optional). `Dicha_Skroutz_Feed_Agent_Access`: private static
  `keep_out_of_autoload(): void`.
- `update-product-fields` apply output:
  `{ "applied": true, "result": { "count": 2, "notices": [] }, "message": "Applied. Product field changes are not kept in the change log." }`.
- `DC_AI_Assistant` (this repo's copy): `TEXT_DOMAIN = 'xml-feed-for-skroutz-for-woocommerce'`, no `load_textdomain()`.
- Creator: private `decode_for_cdata()` removed. Only if Q1 = yes: private `?int $nodes_count = null`, private
  `take_nodes(): array`, private `reset_run_state(): void`, private `end_lost_run(): void`. Payload of `dicha_skroutz_feed/generation/finished` unchanged; `errors` example:
  `[ "Could not create the file: /home/shop/public_html/wp-content/uploads/dc-export-feeds/skroutz-[hidden].xml" ]`.
- No new option, table, meta, hook, Action Scheduler action, setting, label or notice.

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | none: DCP-020 catalogue code (checked by `cmp` and `template-diff.php`), the text domain and the ability texts (texts) | |
| 2 | regression (items 3, 4) | `FeedFileWriterTest` (new class for the new `Dicha_Skroutz_Feed_File_Writer`) |
| 3 | regression (items 6, 7); `CreatorPreviewTest` existing, must stay green | `ProductEntryTest`, `NodeWarningsTest`, `ProductExplainerTest`, `CreatorPreviewTest` |
| 4 | regression (item 2, the `"false"` string, item 5); item 8 none (output, lint) | `MissingDataTest`, `MissingDataAbilitiesTest`, `FeedFolderTest` |
| 5 | none: changelog, header, AGENTS.md (texts) | |
| 6 | data (`products_exported`, stored by the statistics); regression (a second run in the same request, the lock-lost array); only if Q1 = yes. The memory gain is measured (Performance budget), not unit-tested | `GenerationFinishedTest` |

test-engineer: no. Each test is a `regression` of a found bug (or a `data` check of an unchanged payload), which the
implementer writes with the fix; there is no new logic worth an independent check.

## Acceptance criteria
- [ ] `FeedFileWriterTest`: the native rename fails (target a non-empty folder, as `FeedFolderTest:579`) and `method`
      `ftpext`: `replace()` true, the fake `move()` called once with `( $tmp, $final, true )`; `method` `direct`: false,
      `move()` never called; both fail: false; the native rename works: true, `move()` never called; during these an
      error handler that records only what `error_reporting()` lets through records nothing; `failure()` of a path with
      the stored key `0123456789abcdef` returns it with `[hidden]` and without the key.
- [ ] `ProductEntryTest`: the `format_node()` example of Interfaces, exactly.
- [ ] `NodeWarningsTest`: a `category` of 246 `a` + ` &amp; b` (254 stored, 250 decoded) gives no
      `category_name.max_length`; 250 `a` + ` &amp; b` gives it with value 254.
- [ ] `ProductExplainerTest`: a fake `price()` finds `__return_true` on `rp_wcdpd_request_is_product_feed`
      (`has_filter()` not false); after `explain()` returns, `has_filter()` is false.
- [ ] `MissingDataTest`: a node with `ean` `12345678901234`, `include_invalid` true: the `ean.max_length` group has
      `value` `"14"` (`assertSame`); a `missing` group has null.
- [ ] `MissingDataAbilitiesTest`: `find()` passes false, false to the scanner for
      `[ 'include_invalid' => 'false', 'include_image_size' => '0' ]` and for `[]`; true, true for
      `[ 'include_invalid' => true, 'include_image_size' => 'true' ]`.
- [ ] `FeedFolderTest`: private on, the private file present and only `skroutz.xml.zip` as old file: `kept_old_files()`
      is `[ 'skroutz' ]`; `remove_old_files()` is `[ 'removed' => [ 'skroutz.xml.zip' ], 'failed' => [] ]`; the zip is gone.
- [ ] Only if Q1 = yes, `GenerationFinishedTest` (private members through reflection, as its `finish()` helper): the
      existing methods pass unchanged; `products_for_export` `[]` and `nodes_count` 3 give `products_exported` 3;
      `take_nodes()` with 3 entries returns those 3, then `nodes_count` is 3 and `products_for_export` `[]`;
      `reset_run_state()` after `products_for_export` 3 entries, `products_with_errors` 1, `xml_creation_errors` 1,
      `nodes_count` 5: the three arrays `[]` and `nodes_count` null, and a following `generation_finished( 'success' )`
      with `products_for_export` of 2 entries sends `products_exported` 2, `products_skipped` 0, `errors` `[]`;
      `end_lost_run()` with `products_for_export` 3 entries fires once with `result` `lock_lost` and `products_exported`
      3, and afterwards `products_for_export` is `[]`.
- [ ] Only if Q1 = yes, measurement (Performance budget, task 6): within its limits, numbers in the PR.
- [ ] `cmp` of the contract with the catalogue is clean; `template-diff.php` (DCP-020 → Verify, with
      `--prefix=dicha_skroutz_feed --class=Dicha_Skroutz_Feed --const=DICHA_SKROUTZ_FEED --name="Skroutz/BestPrice XML"`)
      exits 0 for the access class, and for the abilities class lists only the allowed four, `get_status()`,
      `get_last_errors()`, `run()` (requirement 11 only), the `$agent_status` property, `failed_jobs()` and `agent_status()`.
- [ ] `uninstall.php` read: the access options are removed in the loop of every site. `git grep -n "dc-ai-assistant" -- includes/shared`
      prints only the `MENU_SLUG` line; the `.pot` has `msgid "AI assistant (MCP)"`.
- [ ] Feed scenario suite (AGENTS.md) after tasks 3 and 6 and at the end: exit 0, same totals as at the merge base.
- [ ] `php wp-cli dicha-skroutz-xml generate --type=skroutz` succeeds on the local site; then
      `tests/manual/preview-matches-feed.php` and `missing-data-matches-feed.php` print `OK`.
- [ ] Plugin Check, from the WordPress root: `php wp-cli plugin check xml-feed-for-skroutz-for-woocommerce --exclude-directories=tests,docs,tools,.claude,.github --exclude-files=AGENTS.md,CLAUDE.md,composer.json,phpunit.xml.dist,phpstan.neon.dist,phpstan-baseline.neon,.phpcs.xml.dist,.phpcs-security.xml,.distignore,.editorconfig,.gitignore,.gitattributes --format=csv --fields=file,line,type,code,message`
      reports no `plugin_header_tested_up_to_not_allowed` and no `TextDomainMismatch`.
- [ ] README.txt: `grep -c "= Unreleased =" README.txt` is 0; the `awk` of `release.yml` with `= 1.3.0 =` prints the
      section of requirement 30.
- [ ] NEEDS HUMAN, precondition access "Read only" (Digital Challenge → AI assistant), `<admin>` an administrator login:
      `php wp-cli eval --user=<admin> 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/find-products-missing-data" )->execute( [ "include_invalid" => true ] ) );'`
      returns an array, not `ability_invalid_output`; with `"include_invalid" => "false"` the answer has `include_invalid`
      false. Then the human sets the access back to what it was.

## Tasks
Catalogue: `C:/Users/Theo/AppData/Local/Claude-Data/claude_pzs8sxrjxfjjc/rpm/b4e5b0e0/8aa573b1/plugin_019HkqTEn3pTrkZtN3KuF4hX/patterns/`.
1. **DCP-020 1.4.2, the AI page's text domain, `update-product-fields`** (first: B and C touch its files). Requirements
   1 to 12. Pattern `DCP-020-ai-abilities.md` (Apply step 2, Compatibility → Uninstall, Verify) and folder
   `DCP-020-ai-abilities/`. Files: `includes/ai/dc-common-abilities.json`, `-agent-access.php`, `-abilities.php`,
   `-product-field-abilities.php`, `uninstall.php`, `includes/shared/class-dc-ai-assistant.php`,
   `includes/shared/languages/` (deleted), `languages/*.pot`, `docs/decisions.md` (DCP-020 row). Three commits: the
   pattern, the text domain, the message. No tests.
2. **Feed file write.** Requirements 15 to 19. Files: new `includes/class-dc-skroutz-feed-file-writer.php`,
   `admin/class-dc-skroutz-feed-creator.php` (`saveXML()` only), `includes/class-dc-skroutz-feed.php`. Tests:
   `FeedFileWriterTest`. Then one generation on the local site (Acceptance).
3. **Values as the feed writes them; the explainer in the feed context.** Requirements 20 to 26. Files:
   `includes/class-dc-skroutz-feed-xml-text.php`, new `includes/class-dc-skroutz-feed-feed-context.php`, the creator
   (`xmlProcess()`, `decode_for_cdata()`, `run_generation()`, `preview_products()`), `-product-entry.php`,
   `-node-warnings.php`, `-product-explainer.php`, `includes/class-dc-skroutz-feed.php`. Tests: `ProductEntryTest`,
   `NodeWarningsTest`, `ProductExplainerTest`, `CreatorPreviewTest`. Feed scenario suite.
4. **Missing data, the old URL zip, lint.** Requirements 13, 14, 27 to 29. Files: `-missing-data.php`,
   `includes/ai/-missing-data-abilities.php`, `-folder.php`, `-monitor.php`, `admin/class-dc-skroutz-feed-schedule-fields.php`.
   Tests: `MissingDataTest`, `MissingDataAbilitiesTest`, `FeedFolderTest`.
5. **Release texts.** Requirements 30 to 32 (33: docs-writer). Pattern `DCP-004-plugin-headers.md` (the deviation).
   Files: `README.txt`, `xml-feed-for-skroutz-for-woocommerce.php`, `AGENTS.md`, `docs/decisions.md` (DCP-004 row).
   No tests; Plugin Check (Acceptance).
6. **Only if Q1 = yes: free the nodes before serialization.** Requirements 34 to 36. Files: the creator
   (`run_generation()`, `generation_finished()`, `saveXML()`, `build_xml()`, the new private methods),
   `tests/unit/GenerationFinishedTest.php`. Tests: `GenerationFinishedTest`. Feed scenario suite; the measurement of
   Performance budget (500 products, after the task's commit).

Docs-writer, same PR: `docs/developer.md` (Releases section; the shared page's domain and the make-pot command;
masked errors at `:358` and `:384`; `File_Writer`, `Feed_Context`), `docs/support-agent.md` (`update-product-fields`
not logged; missing-data `value` and booleans; decoded preview values), `docs/user-guide.md` (FTP hosts, left-over zip).

## WooCommerce compatibility
- HPOS: not affected (no order is read or written). Block checkout: not affected.

## Performance budget
Scale: catalog, only because of task 6 (Q1). Tasks 1 to 5 alone are `none`: no loop or query per product (same decode
per value in the creator; previews add one `html_entity_decode()` per value of one scan window, ≤ 500 items, ~10-20 ms).
- Target: 50,000 products, 250,000 variations, worst case 290,000 entries (spec 016); 128 MB growth over boot per run;
  no persistent object cache; no order read; no external call.
- Today the node array A (2.3-3.5 KB per entry: 115-175 MB at 50,000 entries) is alive while `asXML()` and `saveXML()`
  make the XML string S (~1.9 KB per entry, ~95 MB). Task 6 does not make the target fit (A alone exceeds 128 MB;
  streaming is F-UP-013-01): it lowers the XML stage from A + S to S plus the part of A left in partly used 2 MB chunks.
- Task 6 adds no loop, query or API call; CPU: `gc_mem_caches()` once per run (and once per `build_xml()` call of the
  feed scenario suite), one pass over the free slots, ≤ 2 s at 290,000 entries (estimate). `reset_run_state()` and
  `end_lost_run()` only assign.
- Measurement, at most 500 products (`docs/decisions.md` → spec 018 R27). From the WordPress root:
  `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php create 500`;
  then 3 fresh processes on the merge base (`git switch --detach a9fda27`) and 3 on the branch (after task 6's commit),
  same fixture and options, each:
  `php wp-cli eval 'if ( function_exists( "memory_reset_peak_usage" ) ) memory_reset_peak_usage(); $p = []; $n = 0; $at = function ( $v ) use ( &$p ) { $p[] = [ memory_get_usage(), memory_get_usage( true ) ]; return $v; }; add_filter( "dicha_skroutz_feed_fields_in_cdata", $at ); add_filter( "dicha_skroutz_feed_format_output", $at ); add_action( "dicha_skroutz_feed/generation/finished", function ( $r ) use ( &$n ) { $n = $r["products_exported"]; } ); $q = $GLOBALS["wpdb"]->num_queries; $m = memory_get_usage(); $t = microtime( true ); ob_start(); ( new Dicha_Skroutz_Feed_Creator() )->create_feed(); ob_end_clean(); printf( "entries %d freed_kb %.1f freed_real_mb %.1f queries %d seconds %.2f growth_mb %.1f maxrss_mb %.1f\n", $n, ( $p[0][0] - $p[1][0] ) / 1024, ( $p[0][1] - $p[1][1] ) / 1048576, $GLOBALS["wpdb"]->num_queries - $q, microtime( true ) - $t, ( memory_get_peak_usage() - $m ) / 1048576, getrusage()["ru_maxrss"] / 1024 );'`
  The two points (checked on `a9fda27` and `118a4bd`, each filter applied once per run): `$p[0]` at
  `dicha_skroutz_feed_fields_in_cdata`, the start of `build_xml()` (`decide_nodes_for_cdata()`); `$p[1]` at
  `dicha_skroutz_feed_format_output`, after the `new DOMDocument` that follows the unset and `gc_mem_caches()`.
  Limits, medians: entries equal; branch freed_kb ≥ 1.0 × entries (no description in the fixture), base |freed_kb| ≤
  0.1 × entries; freed_real_mb only reported here (at 500 products the array, about 0.76 MB, is smaller than one 2 MB chunk; F-UP-024-04, Theo 2026-12-16); queries branch ≤ base + 2; seconds
  branch ≤ base + 1; growth_mb branch ≤ base + 0.5 and maxrss_mb branch ≤ base + 2 (no regression: at this size the
  run's peak is in the build stage). In the PR: the numbers per side, KB per entry, A extrapolated to 50,000 and 290,000
  entries. Then `many-products.php delete` (marker count 0) and one `php wp-cli dicha-skroutz-xml generate --type=skroutz`.
  Full scale: manual QA for Theo (same command on a seeded copy of the largest catalogue): branch freed_real_mb ≥ 2 and
  above the base's, and the statistics' `memory_peak` not above the base's.

## Security notes
- No new form, admin-post or AJAX action, REST route, webhook, cron job or secret.
- The private part of the feed name (spec 017) no longer leaves through the WooCommerce log, the PHP log (silenced
  native and fallback warnings), the `generation/finished` payload or the stored statistics.
- The fallback uses the site's own `WP_Filesystem` method and credentials; both paths come from `Dicha_Skroutz_Feed_Paths`,
  never from input. `direct` never deletes the live feed (17).
- The admin-post `dicha_skroutz_feed_remove_old_file` keeps `manage_options` and its nonce; it deletes the same two
  names as before, now also when only the zip is left.
- Abilities: booleans sanitized, output types match the schemas, no level or capability changes; `update-product-fields`
  keeps level `read_changes`, preview, token and `edit_post` per item. `keep_out_of_autoload()` reads
  `$_POST['option_page']` only to create the option with `off` (template; `options.php` checks the nonce). Uninstall
  removes the AI grant on every site, so no reinstall inherits write access.
- Only the release zip reaches wordpress.org SVN: no docs, tests or agent files are published (D4).

## AI abilities (MCP)
No new ability: the spec fixes existing ones. `get-status`: no new check; `feed_url` is `attention` also when only an old
zip is left (27). `get-last-errors`: no new area; its feed errors show `[hidden]`. Contract: `dc_change_log_missing`
(never returned here: the plugin has its change log). `find-products-missing-data`: `value` always string or null,
booleans as 14. `preview-product-entry`, `explain-product`: values and warnings as the feed writes them; the explainer's
price in the RightPress context. `update-product-fields`: says it is not logged (12). No registry entry changes.

## Browser check
All steps as admin, on http://demo-wordpress.test/wp-admin/ (admin language Greek: the quoted texts may show
translated). No AI access level needed.
1. `admin.php?page=xml-feed-for-skroutz-for-woocommerce`: the WP Cron schedule field shows its description as two
   paragraphs, the second in bold, no `<br>`.
2. Left-over zip. Precondition, from the WordPress root:
   `php wp-cli eval '$d = Dicha_Skroutz_Feed_Paths::get_default_feed_filepath(); copy( glob( $d . "skroutz-*.xml.zip" )[0], $d . "skroutz.xml.zip" ); echo file_exists( $d . "skroutz.xml" ) ? "xml too" : "only zip";'`
   prints `only zip`. Reload the page: the URL box shows the old-URL warning and "Remove the old URL" (before the fix:
   "Change the private URL"). Press it and confirm: notice "The old URL is removed.", the box back to "Only those you give
   this URL to can read the feed.", and `skroutz.xml.zip` is gone from the folder.
3. `admin.php?page=dc-ai-assistant`: the page loads with the section "Skroutz/BestPrice XML" and its Access field. Which
   copy owns the page: `php wp-cli eval 'echo ( new ReflectionClass( "DC_AI_Assistant" ) )->getFileName();'`. Another DC
   plugin's copy (expected here, they load first): the page looks as before. This plugin's copy: its texts in English on
   this Greek site until translate.wordpress.org has them (D2b).

## Open questions
**Q1 (D6(b)): free the feed's node array before the XML is serialized?** Theo asked for the facts first.
- **Where** (lines at `118a4bd`; tasks 2 and 3 moved them). `admin/class-dc-skroutz-feed-creator.php`: `saveXML()` passes
  the array at `:1547` (`$xml_datas = $this->build_xml( $this->products_for_export, $created_at );`); `build_xml()` turns
  it into the SimpleXML tree at `:1660`, creates the `DOMDocument` at `:1662` and serializes from `:1665` (`asXML()`,
  `DOMDocument::loadXML()`, `saveXML()`). Today the array lives in `$this->products_for_export` until the creator object
  is destroyed; the object of `define_feed_generation_hooks()` lives the whole request (an Action Scheduler batch), so
  the array stays after the file is written, and after a lost lock (`:277-280`) for the rest of the request.
- **The change (task 6).** `saveXML()` hands the array to `build_xml()` through `take_nodes()` (count stored, property
  emptied, no local copy); `build_xml()` runs `unset( $nodes );` then `gc_mem_caches()` guarded by `function_exists()` (hosts may disable it) right after `:1660`, before
  `new DOMDocument`. `run_generation()` starts by resetting the run's arrays and count, and the lock-lost path empties
  the array after its action (requirement 36). `xmlProcess()` and the XML are not touched. About 30 lines in one file.
- **Who reads the array after `build_xml()`.** Only `generation_finished()` (`:312`, `count()` for `products_exported` of
  the action `dicha_skroutz_feed/generation/finished`, which `Generation_Stats` stores and `get-generation-stats` reports):
  it reads the stored count instead. Nothing else: `write_logs()` (`:1349-1386`) reads `products_with_errors`; no public
  filter or action receives the array (`dicha_skroutz_feed_custom_node_data`, `:414` and `:587`, gets one node before it is
  stored); WP-CLI and the server-cron script read only `create_feed()`'s result and `was_blocked_by_lock()`; the monitor and
  the last run read the option written at `:1634`; `preview_products()` returns the array but never calls `saveXML()`; the
  property is private. The feed scenario suite calls the public `build_xml()` with its own copy, which stays intact.
- **How much (estimate; the measurement of task 6 gives the real figure at 500 products).** The array holds 2.3 to 3.5 KB
  per entry (a 32-slot node table of about 1.3 KB, spec 016, plus its strings, the description the largest): 115 to 175
  MB at 50,000 entries (the performance reviewer's figure). The SimpleXML and DOM trees live in libxml, outside
  `memory_limit` (spec 016, measured); the XML strings are inside it, about 1.9 KB per entry on the local feed (6
  products, 11,207 bytes, short descriptions), about 95 MB at 50,000.
  `unset()` alone frees the array for PHP's own count (`memory_get_usage()`) but not for the system: almost every block
  of it is small (≤ 3,072 bytes; a node's table about 1,280), and PHP's allocator keeps freed small blocks in its free
  lists, so `memory_get_usage( true )`, the statistics' `memory_peak` (`:309`, `memory_get_peak_usage( true )`) and the
  memory the host counts (RSS, e.g. a CloudLinux LVE) stay. The allocator gives empty chunks back on its own only when
  an allocation would pass `memory_limit`, so `unset()` alone helps against the fatal error, not against the host's
  count (Zend allocator behaviour as the performance reviewer describes it; not measured here). `gc_mem_caches()` gives
  back at once the 2 MB chunks left completely empty; a chunk that still holds one live block stays.
  So the gain is those empty chunks, not the whole array: the XML stage needs the string plus the part of the array
  left in partly used chunks instead of array + string. The shops that gain are those whose array fits in
  `memory_limit` but array + string does not: they fail today at the end of the run. Task 6 moves the failure point
  (the largest catalogue that fits) up; it does not remove it. At the target (50,000 products, 128 MB) it does not make
  the run fit: the array alone is 115 to 175 MB, so the run still fails while it builds the array. The real fix is to
  stream the XML (F-UP-013-01). The statistics' `memory_peak` drops only on runs whose peak was in the XML stage;
  at 500 products the peak is in the build stage, so the measurement checks the freed memory, and the peak and RSS
  only for no regression.
- **What could break, and the cover.** `products_exported` read after the array is gone (`GenerationFinishedTest`, a new
  `data` method; the lock-lost path counts the array before it empties it); a second run in the same request
  (`GenerationFinishedTest`, `reset_run_state()`); a change of the XML (`xmlProcess()` untouched; the feed
  scenario suite must exit 0 with the merge base's totals); other readers (none, above). Not a regression: 1.2.4 kept the
  array too.
- **Recommendation: yes**, in this release: small, the public payload and the XML unchanged, and the gain lands where
  large shops fail today, the XML stage at the end of the run. If no: task 6 and requirements 34 to 36 are deleted, and
  Performance budget becomes `Scale: none`.
- **Answer (Theo, 2026-12-16): yes.** Task 6 is in this PR; the performance measurement uses at most 500 products.

## Follow-ups
Next: [F-UP-024-06]
