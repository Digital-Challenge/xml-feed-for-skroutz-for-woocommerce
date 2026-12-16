# Spec 018: Feed scenario tests on the local WooCommerce

Status: approved (Theo, 2026-12-14) · Size: M · Depends on: none (`dev` at `bdd7451`) · Branch: feature/018-feed-scenario-tests

Plan agreed with Theo in chat (2026-12-14): one spec, not two. No DC pattern applies (index checked
2026-12-14: none covers feed or scenario tests).

## Goal
Before every release a person runs one WP-CLI command on the local QA site and learns whether the
Skroutz XML feed is still generated correctly, above all the grouping of variable products: only
size attributes become nested `<variations>`, every other variation attribute (colour, material…)
gives its own `<product>`. The suite builds fixture products in the real local WooCommerce, runs the
generation's own code (`Dicha_Skroutz_Feed_Creator::preview_products()`, the same build as a
generation; `tests/manual/preview-matches-feed.php` already proves preview = feed), writes the XML
with the generation's own writer, and compares every node with a hand-written expectation. The
whole run happens inside one database transaction that is rolled back, so the site is left
byte-for-byte as it was. Shop owners see no change; the only production change is a refactor.

## Out of scope
- WPML (language switch), RightPress, other feed types than `skroutz`, AI abilities' output.
- The real file write, temp files and zip (`FeedFolderTest`, `FileNameTest` cover them).
- WooCommerce 6.5.0 (the minimum): needs a second local site. The suite runs on the local WC (11.3.2 today).
- Catalogue-scale speed (`tests/manual/many-products.php` and the measure scripts).
- Fixing any behaviour the suite pins as doubtful: that is Theo's decision per follow-up (R12).

## External API facts
Skroutz XML specification, English source
https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
(checked 2026-12-14; the repo's `includes/reference/skroutz-feed-rules.md` read the same source on 2026-12-05):
- Size variations go in nested `<variation>` elements, "exclusively for items available in multiple
  sizes", not for "dimensions, colors, or other technical specifications".
- "In case multiple colors for a given model exist, they should be submitted as different products
  with separate Unique IDs"; for WooCommerce `<parent product ID>-<attribute term ID>` is recommended.
- Price: retail price including VAT, in euros, "up to 2 decimal places". VAT rate between 1 and 100, or 0.
- Quantity: integer 0 to 10000000. Required variation fields: id, availability, size, quantity.
- The Greek availability texts are the plugin's own list (`Dicha_Skroutz_Feed_Availability::get_options()`),
  taken from the Greek page of the same repository (rules file, 2026-12-05).

## Design notes
- **Why a transaction.** Facts measured by Theo's session on 2026-12-14: the local DB `demo_wp`
  (MySQL 8.0.43) was converted to InnoDB that day, all 160 tables (backup
  `C:/laragon/backups/demo_wp-before-innodb-2026-12-14.sql`). A proof run created an attribute
  (`wc_create_attribute()` + `register_taxonomy()`), Greek terms, a category, an attachment post, a
  simple and a variable product with 2 variations and an option, ran `preview_products()` inside
  `START TRANSACTION`, then `ROLLBACK` + `wp_cache_flush()`: `CHECKSUM TABLE` was identical on all 160 tables.
- **What a rollback does not undo:** InnoDB `AUTO_INCREMENT` counters. Each run leaves a gap in the ids
  of `wp_posts`, `wp_terms` and the other tables it inserted into. Harmless; `CHECKSUM TABLE` does not see it.
- **Traps found in the code that the fixtures must handle:** WooCommerce gives a product saved without
  a category the `default_product_cat` (data store, line ~1027); a variation's save defers the parent's
  sync to `shutdown` (`wc_deferred_product_sync()`); `WC_Tax::get_tax_location()` without a customer
  finds rates only when `woocommerce_tax_based_on` is `base` (or prices include tax); the active plugin
  "Autoconvert Greeklish Permalinks" rewrites Greek slugs through `sanitize_title`.
- **What "excluded" looks like.** A product the query drops (status, visibility, type, stock, password,
  category/tag filter) or the filter `dicha_skroutz_feed_exclude_product_from_xml` drops has no error
  code: it is missing from `in_query` (query) or present in `in_query` with no node and no error (filter).
  Error codes exist only for what `detect_data_errors()` and the variation clean-up record.
- **Doubtful behaviour, read in the code, to be confirmed by a fixture.** In colour × size, every colour
  `<product>` gets `price_with_vat` from the parent (`get_variable_parent_level_data()` →
  `skroutz_get_price( $parent )`, the parent's active price = the minimum of all variations);
  `get_variations_group_data()` replaces it only when a variation of the group has a Skroutz price
  (creator ~line 1256) or when the group has no size variations. So a blue group whose sizes cost 40
  shows the red group's 30. Also: parent-managed stock gives a group quantity of parent stock × number
  of variations (comment at ~line 1054); with "hide out of stock" on and every variation out of stock the
  error is 80-1 with the "Any" message. These are pinned (R12), not fixed.

## Requirements

**Production change**
1. `Dicha_Skroutz_Feed_Creator::saveXML()` no longer builds the XML itself: it calls the new public
   `build_xml()` (Interfaces) with `$this->products_for_export` and the `created_at` it computes today, and
   records `'The feed is not valid XML, the previous file is kept'` and returns when it gets `null`, as today.
   The bytes written to the feed file are unchanged for the same nodes and `created_at`. `build_xml()`
   writes no file, option or log and prints nothing. Memory rules (a lost `unset` or a second parse adds
   ~50-150 MB at 25k product nodes and stops a generation at 256 MB): the SimpleXML object is unset before
   `loadXML()` and the XML string right after it; the `DOMDocument` is a local variable (never a property or
   static); the document is parsed once; `$nodes` is only read, never copied or changed. `null` comes only
   from `loadXML()` failing or `$dom->saveXML()` returning `false`.
   **The one intended difference:** today a `$dom->saveXML()` that returns `false` writes an empty feed file;
   after this change it gives `null`, so the error "The feed is not valid XML, the previous file is kept" is
   recorded and the previous file stays.

**Runner and safety**
2. Entry: `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php [<group>[,<group>…]]`
   from the WordPress root. No group: all groups. Unknown group: refusal (exit 2). Groups: `variable-core`,
   `variable`, `query`, `simple`, `profiles`, `hooks`.
3. Before any write the runner refuses (exit 2, one line per reason, nothing written) unless all hold:
   run by WP-CLI; the host of `home_url()` is `localhost`, `127.0.0.1` or ends in `.test` or `.local`, and
   `DB_HOST` is `localhost`, `127.0.0.1` or `::1` (with or without port or socket); every `BASE TABLE` of
   `DB_NAME` (from `information_schema.TABLES`) has engine InnoDB; `wp_using_ext_object_cache()` is false;
   `Dicha_Skroutz_Feed_Creator::preview_unavailable()` is null; WooCommerce is active; `permalink_structure`
   is not empty (the expected links are written for pretty permalinks).
4. Isolation: the runner takes `CHECKSUM TABLE` of every base table of `DB_NAME` and a listing (name, size,
   mtime) of the feed folder (`Dicha_Skroutz_Feed_Paths::get_default_feed_filepath()`) and of `WC_LOG_DIR`,
   records `SELECT CONNECTION_ID()`, then `START TRANSACTION`. At the end: `ROLLBACK`, `wp_cache_flush()`,
   same connection id, same checksums on every table, same listings. Any difference: exit 3, with the tables
   or files that differ and the line "fixtures carry the meta `_dicha_skroutz_feed_suite`; restore from the
   backup or delete them". Table names come only from `information_schema`, are checked against
   `^[A-Za-z0-9_$]+$` and quoted with backticks.
5. During the transaction a callback on wpdb's `query` filter blocks (returns `''`) and records as a failure
   every statement that would commit: those starting (case-insensitive, after spaces and comments) with
   `CREATE`, `ALTER`, `DROP`, `TRUNCATE`, `RENAME`, `LOCK`, `UNLOCK`, `COMMIT`, `BEGIN`, `START TRANSACTION`,
   `SET autocommit`, `GRANT`, `REVOKE`, except the runner's own. The run then rolls back and exits 1.
6. A fatal error or uncaught exception still ends rolled back: a shutdown function, registered right after
   `START TRANSACTION`, rolls back if the transaction is open, flushes the cache, runs the checks of R4 and
   prints them. After a normal end the same shutdown function, which runs after WordPress' `shutdown`
   action, compares the checksums once more; a difference there is exit 3 ("a shutdown callback wrote").
7. Settings only in memory: for the run, every option of `Dicha_Skroutz_Feed_Settings_Registry::entries()`
   and the WooCommerce options of R14 are answered by `pre_option_<name>` callbacks at priority `PHP_INT_MAX`,
   in the stored format of the settings page (what its sanitizer saves). No `update_option()`, so no
   change-log entry. A `get_option()` during a build of any other option starting with `dicha_skroutz` is a
   failure ("unpinned option read: <name>").
8. Hook isolation: before the fixtures, the runner removes, for the whole run, every third-party callback
   on (a) every hook whose name starts with `dicha_skroutz_feed`, (b) `sanitize_title`, (c) the WooCommerce
   product-data hooks starting with `woocommerce_product_get_`, `woocommerce_product_variation_get_`,
   `woocommerce_variation_prices_`, and `woocommerce_get_price_including_tax`,
   `woocommerce_available_variation`, `woocommerce_hide_invisible_variations`. Third-party: the callback's
   file (Reflection) is outside `wp-includes/`, `wp-admin/`, the WooCommerce plugin folder and this plugin;
   PHP built-ins stay. The report lists each removed one (hook, priority, file and line). (Open question 1.)
9. Fixtures: every post carries the meta `_dicha_skroutz_feed_suite` = `1`; every term, attribute, tax class
   and product slug starts with `dcs-`; attachments are posts with `post_mime_type` `image/jpeg` and
   `_wp_attached_file` `dcs/<name>.jpg`, no file; after its variations are saved, each variable parent is
   synced with `WC_Product_Variable::sync()` (as the product screen does) and the deferred-sync list is
   emptied; a new attribute is registered as a taxonomy and added to `$wc_product_attributes` as
   WooCommerce does at `init`; a Greek-slug attribute is checked after creation to still hold its Greek
   slug, else the scenario fails with that reason; VAT comes from the suite's own tax classes
   (`dcs-24`, `dcs-13`, `dcs-0`, rates for `GR`), never from the site's standard rates.
10. Per scenario: apply profile + overrides (R7), add the scenario's hook callbacks, run a new
    `Dicha_Skroutz_Feed_Creator( 'skroutz' )->preview_products()` on the scenario's products, pass `nodes`
    to `build_xml( $nodes, '' )` on the same instance, parse the XML, remove the callbacks. Pass only when
    `in_query`, every `<product>` (none missing, none extra, nodes in file order, values exact) and
    `errors` (key → node → code, none missing, none extra) equal the expectation.
11. Invariants, once per profile on one preview of all fixture products of the selected groups, written by
    `build_xml()`: well-formed XML with root `mywebstore` and one `products`; `<id>` unique; non-empty
    `<mpn>` unique; every `<product>` has non-empty `id, name, link, image, category, price_with_vat, vat,
    availability, manufacturer, quantity`; every `<variation>` has `variationid, availability, size,
    quantity, price_with_vat`; prices match `^\d+(\.\d{1,2})?$` and are > 0; `vat` is 0 or 1–100 with ≤ 2
    decimals; quantity an integer 0–10000000; availability one of the plugin's texts except "hide"; no
    PHP warning or notice raised from this plugin's files during the build (deprecations listed only).
12. Expectations are hand-written from the rules of this spec and the Skroutz facts above, never copied
    from an earlier run (testing.md → Comparing generated output). Where today's output differs from what
    the rule says should happen, the expectation pins today's output and carries
    `'pinned' => 'F-UP-018-<n>: <one line>'`; the implementer takes the ids from this spec's `Next:` line,
    lists them in its report, and the supervisor writes them under Follow-ups. No production change for a
    pinned case without Theo's approval. The price hypothesis above is the first candidate.
13. Report: a header (site URL, WordPress, WooCommerce, PHP, groups, removed callbacks), one line per
    scenario `[PASS]`/`[FAIL]` `<group>/<scenario> (<profile>)`, pinned ones with their id, each failure with
    product, node, expected and actual; then invariants per profile, the database check, totals. Exit 0 all
    pass, 1 a scenario/invariant failed, 2 refused, 3 database or files differ.
14. Profiles (WooCommerce part pinned in all three: `woocommerce_default_country` `GR`,
    `woocommerce_tax_based_on` `base`, `woocommerce_price_num_decimals` `2`,
    `woocommerce_tax_round_at_subtotal` `no`, `woocommerce_manage_stock` `yes`, `woocommerce_weight_unit`
    `kg`, `default_product_cat` `0`):
    - `base`: taxes on, prices entered with tax, hide out of stock off; plugin: manufacturer `dcs-brand`
      then `woo__product_brand`; colour `dcs-colour`, `dcs-χρώμα`; size `dcs-size`, `dcs-μέγεθος`;
      availability `1`; backorders off; description short; no markup, shipping, filters, title attributes,
      optional fields or specifications; EAN field off; One Size off; log level disabled.
    - `full`: prices entered without tax, hide out of stock on, availability `2`, markup 10, shipping 3.50
      free from 50, backorders on, EAN field on, One Size on, description long, title attribute `dcs-material`.
    - `no-tax`: `woocommerce_calc_taxes` `no`, availability `2.5`, otherwise `base`.
15. `composer test` is unaffected: no file under `tests/feed/` ends in `Test.php`; `tests/` stays out of the zip.

**Scenario catalogue** (profile `base` unless named; ids are `<group>/<scenario>`; each lists what decides it)

16. `variable-core` (Task 1): `size-only` (one `<product>`, id = parent id, mpn = parent SKU, `size` = sizes
    joined with `,`, quantity = sum, one `<variation>` per size with own SKU or no mpn); `colour-x-size`
    (one `<product>` per colour, id `<parent>-<colour term id>`, name `<parent> <Colour>`, `color`, link =
    first variation's link without the size argument, mpn = first variation's own SKU, image = the colour's
    variation image, only its sizes nested; colours priced differently, R12 hypothesis); `greek-slugs`
    (colour × size on `dcs-χρώμα` × `dcs-μέγεθος`, Greek term names in `color`, `size`, name, ids by term id).
17. `variable` (Task 2): `colour-only` (one product per variation, id = variation id, price, VAT,
    availability, EAN from the variation, no `<variations>`); `colour-material-size`
    (`<parent>-<colour>-<material>`); `material-only` (non-size, non-colour: per variation, no `color`);
    `size-attribute-not-for-variations` (first value of the parent's size on every node);
    `any-size` / `any-colour` (variation dropped silently; all of them: 80-1 on the parent);
    `any-material` (kept, the attribute ignored in the key); `out-of-stock-variation` hide off (size group:
    10-1 keyed by the variation, node gone; non-size: 10-1 on the product) and hide on (absent, no error);
    `all-sizes-out-of-stock` (parent not in `in_query`); `all-sizes-dropped` (one size out of stock, hide
    off, the other dropped by the variation filter: 80-2); `backorder-variation` off (10-2) and on (`full`,
    quantity 5); `parent-managed-stock` (pinned sum); `disabled-variation`, `variation-without-price`
    (absent, WooCommerce drops them); `skroutz-price-variation` (group price = minimum of its nodes);
    `availability-variation-vs-parent` (variation meta, then parent meta, then setting); `duplicate-skus`
    (variations without SKU: parent SKU, then `<SKU>-1`, `<SKU>-2`); `custom-attribute` (non-taxonomy:
    the value text in the id, pinned); `variation-image` (variation image vs parent, gallery minus the group
    image); `duplicate-variations` (two same-colour variations without size: 80-3);
    `weight-parent-or-variation`.
18. `query` (Task 2): absent from `in_query`: draft, private, pending, visibility hidden, search-only,
    virtual, downloadable, password, out of stock, backorder with backorders off (and present with them on),
    grouped, external, category include/exclude with a child category, tag include/exclude. Present with
    no node and no error: `exclude-filter`. Errors: availability "hide" (60), invalid availability (20).
19. `simple` (Task 3): price (sale price; Skroutz price beats markup; prices with/without tax; 0 → 30);
    VAT 24/13/0, non-taxable, taxes off (`no-tax`: default 24); quantity (managed, default 10, backorder 5
    in `full`, cap 10000000); category = deepest tree; no image (40); no category (50); manufacturer (first
    non-empty attribute, WooCommerce Brands, OEM); MPN/EAN (meta vs GTIN, EAN field on/off); size (first
    value; One Size in `full`); colour joined with `/`; weight; shipping with free threshold (`full`);
    short/long description without HTML; title attributes without duplicates (`full`); hostile text (Greek,
    `&`, `]]>`, emoji, a control character: valid XML, the character removed); one scenario each for
    season, size_fit, author, country_of_origin, outlet, expiration date, specifications (overrides).
20. `profiles` (Task 3): the same three fixtures (a simple product with full data, a colour × size product
    with one size on backorder and one out of stock, a simple product on backorder) under `base`, `full` and
    `no-tax`, each with its own complete expected nodes.
21. `hooks` (Task 3), with the suite's own callbacks, each also asserting the arguments it received
    (types, `'skroutz'` as feed type): `dicha_skroutz_feed_exclude_product_from_xml`;
    `dicha_skroutz_feed_exclude_variation_from_xml` in a size group (10-4 keyed by the variation) and a
    non-size group (`exclude_xml` 10-4 on the product); `dicha_skroutz_feed_cats_with_no_variations_support`
    (sizes are no longer nested); `dicha_skroutz_feed_size_vars_atts_for_product` (material nested instead
    of size); `dicha_skroutz_feed_custom_variation_additional_images` (array, empty array, null).

**Unit tests and release**
22. `DataHelperTest` (Brain Monkey, `tests/support/` fakes) covers the getters of
    `Dicha_Skroutz_Feed_Data_Helper`: markup and rounding (Skroutz price ignores markup; ≤ 0 → 30),
    quantity (managed, negative → 0, default 10 and its filter, backorder 5 / 10-2, cap, variable → 90-1),
    weight (g, kg with ` kg`, 0 → empty), shipping (below / at the free threshold, no free threshold, no
    flat rate), availability fallback (own meta, parent meta, setting; `5` → 60; unknown → 20). No grouping test with fakes.
23. The suite is a required step before every release: `AGENTS.md` (repo-specific notes) and
    `docs/developer.md` (Tests and checks; Map) say run it on the local QA site, exit 0, before the
    `chore(release)` commit, and record the result in the release PR. (Open question 3.)
24. `docs/decisions.md` records: the InnoDB conversion (2026-12-14, backup path), the transaction +
    rollback cleanup and its checks, the `AUTO_INCREMENT` gaps, the hook isolation list, and the release step.

**Decided by Theo at the Task 1 checkpoint (2026-12-14)** (fixes of what Task 1 pinned; the "Out of scope" line on
fixing pinned behaviour no longer covers these two):
25. F-UP-018-01: in a non-size group that has size variations, the `<product>` `price_with_vat` is the lowest
    price of that group's own variations (as shown in its `<variation>` nodes), not the parent's lowest price.
    Fix it now only if it stays inside `get_variations_group_data()` / the group's price step, adds no query and
    changes nothing for size-only, colour-only and Skroutz-price groups; otherwise leave it pinned and report
    why (a separate task later).
26. F-UP-018-02: the group link of a Greek-slug (non-ASCII) attribute uses the attribute key as WooCommerce
    writes and reads it (the encoded `attribute_pa_…` key), so the product page preselects the term. Fix it now
    only if it is local to the link building and ASCII slugs keep byte-identical links; otherwise leave it
    pinned and report why.
27. Measurements on a seeded catalogue use at most 500 products from now on (Theo: 800 accepted for R1).

**Decided by Theo after review (2026-12-14): fix F-UP-018-05, -06, -07, -09, -10 in this PR (Task 6).**
28. F-UP-018-05/06: `<description>` is plain text exactly as the shop wrote it: no added slashes (an apostrophe
    stays `'`), HTML tags removed, entities decoded once so `&`, `>`, `<`, `"` reach Skroutz as those characters
    (the XML writer escapes them once). The same holds for every other text node that goes through the same
    clean-up; the implementer lists which nodes that is and their before/after on the demo feed.
29. F-UP-018-07: every `<product>` node whose price is not the parent's (each colour group of a colour × size
    product, R25, i.e. `$has_size_variations && $groups_count > 1`; and each colour-only node, which already carries its
    variation's price) gets `shipping_costs` from its own price on the same basis a simple product uses (the lowest
    `get_price()` of the node's variations, before markup), so the free-shipping threshold applies per node exactly as
    for a simple product at that price. Simple and size-only products unchanged. (Colour-only included by the
    supervisor under Theo's rule "correct if simple", review of Task 6, 2026-12-14; Theo may revert it.)
30. F-UP-018-09: the runner refuses (exit 2, nothing written) when `START TRANSACTION` does not succeed.
31. F-UP-018-10: R5's blocked list also covers `ROLLBACK`, `SAVEPOINT`, `RELEASE`, `XA` and the other statements
    that commit implicitly (`ANALYZE`, `OPTIMIZE`, `REPAIR`, `FLUSH`, `RESET`, `LOAD DATA|XML|INDEX`,
    `CACHE INDEX`, `INSTALL`, `UNINSTALL`); the runner's own `ROLLBACK` stays allowed.
32. Each fix has a scenario (or unit test) that FAILs before it; pinned expectations of F-UP-018-05/06 move to the rule.
33. Review of Task 6: every value written outside CDATA (the `dicha_skroutz_feed_fields_in_cdata` filter can take
    any field out) is escaped as XML text in `xmlProcess`, so a decoded `&` in a description (R28) or any field
    cannot break the feed; default output (description in CDATA) unchanged.
34. Review of Task 6, round 2 (Theo, 2026-12-14): values written outside CDATA are decoded once and then escaped,
    so term names WordPress stores escaped (`Dolce &amp; Gabbana`) reach Skroutz as `Dolce & Gabbana` exactly as
    before Task 6, while a bare `&` (R28 descriptions, SKU/MPN meta) is still escaped; a regression scenario with a
    manufacturer and a colour term `Q&A` in default settings. The per-node free-shipping price of R29 is the lowest
    `get_price()` of the variations that stay in the feed (not hidden, no error).

**Decided by Theo after the independent review (2026-12-14): Task 7.** The review session ran 30 mutations
(27 caught) and a probe; the items below are what Theo kept. Not done, by his decision: the free-shipping
threshold findings (they matter only in the Skroutz redirection mode, practically retired), the tie between
categories of equal depth (M20), and the size of a simple product with several sizes (it stays the first value:
a rare case that should not exist; `variable/size-attribute-not-for-variations` and the simple size scenarios keep
their expectation, marked as accepted, not as a copy of the code).
35. Values written as CDATA reach Skroutz with entities decoded exactly once, as R34 does for escaped values: a
    category `Printers &amp; Scanners` (WordPress stores term names escaped), a colour-group `<name>` with a term
    `Q&A`, a title attribute with `&` give `&` inside the CDATA. The same holds for the other CDATA writes of
    `xmlProcess` (specifications, additional images). A value already decoded on its way (the description, R28)
    is not decoded a second time. Text holding `]]>` still gives valid XML (`simple/hostile-text` keeps passing).
    Scenarios: a simple product in a category `X & Y`; a colour × size product with a colour term `Q&A` (group
    `<name>`, `<color>`, `<category>`); a title attribute term with `&`.
36. Shortcodes are removed from `<description>` (long and short): the shortcode tags go (`[vc_row …]`,
    `[/vc_column]`, `[gallery ids="1,2"]`), the text a shortcode wraps stays
    (`[vc_column_text]Hello[/vc_column_text]` → `Hello`), nothing is rendered (no `do_shortcode()`). It covers
    the shortcodes registered when the feed is generated and the page-builder tags that may not be registered in a
    WP-CLI / Action Scheduler run (at least WPBakery `vc_*`, which Woodmart shops use); the implementer checks on
    the demo site which tags are registered in WP-CLI and reports it. Bracketed text that is not a shortcode
    (`[1]`, `[new]` with no such tag) stays. Removal happens before the HTML is stripped (R28 order otherwise
    unchanged). Scenarios: a WPBakery-style description, a registered shortcode, plain text with brackets.
37. The runner refuses to start (exit 2, nothing written) while the site is active: a WP-Cron run in progress
    (`doing_cron`) or an Action Scheduler claim taken in the last 3 minutes (not the async-request lock, which
    any wp-admin request sets without running actions: Theo, 2026-12-14); the message names what it saw
    and says to close wp-admin and wait. After the run, when the database check differs, the runner compares the
    `options` rows (name + hash, captured before the run) and the Action Scheduler tables: if every difference is
    a WP-Cron / Action Scheduler / transient lock row, it reports "site activity during the run, not suite
    leftovers: close wp-admin and run again" (exit 3, no backup advice). Any other difference keeps exit 3 with the
    tables and rows named and the advice to inspect them first; the backup in `docs/decisions.md` is named with
    its date and the warning that restoring it loses every later change. `AGENTS.md` and `docs/developer.md` say
    the same.
38. One scenario with Greek slugs runs with the site's `sanitize_title` callbacks kept (Greeklish plugins such as
    `autoconvert-greeklish-permalinks`), all other R8 isolation unchanged: sizes still nest, colour groups still
    split, the group link preselects the term with the slug the plugin produced. When no such callback is
    present, the scenario reports SKIP with the reason (never PASS) and the run still exits 0.
39. More scenarios (expectations from the rules of this spec and Skroutz; where no rule exists, the current
    behaviour is pinned with a new F-UP id and reported): a variation with stock −2 and backorders off (quantity
    never negative); outlet on a variable product (parent and variation); a colour attribute on a variable parent
    not used for variations; "Any" on a Greek-slug attribute; a variation with two size attributes; a group link
    that keeps a `#fragment`; a tax class with two rates for Greece (the rate WooCommerce applies to a Greek
    address without postcode); a second scenario for each rule the review saw guarded by one scenario only
    (M05, M06, M07, M11, M13, M18, M24, M27, M30), where R35–R38 do not already add one.
40. `variable/custom-attribute` loses its `pinned` mark: F-UP-018-03 was accepted (Theo, 2026-12-14), so its
    output is the expectation. Every remaining pinned id is in Follow-ups.
41. `docs/developer.md` (Tests and checks) lists what the suite knowingly does not cover: the ~30 public filters
    without a contract scenario, WPML, YITH and Perfect Brands, fixtures saved through WP-CLI (kses applies as for
    an admin with `unfiltered_html` off), the threshold and category-tie decisions above.

## Interfaces

Production:
- `admin/class-dc-skroutz-feed-creator.php` →
  `Dicha_Skroutz_Feed_Creator::build_xml( array $nodes, string $created_at = '' ): ?string`.
  `$nodes`: the `nodes` of `preview_products()` (= `products_for_export`). `$created_at`: `Y-m-d H:i:s`
  Europe/Athens, `''` writes no `created_at` node. Returns the whole document exactly as `saveXML()` writes
  it to the file (`$dom->saveXML()`, formatted per `dicha_skroutz_feed_format_output`, CDATA per
  `dicha_skroutz_feed_fields_in_cdata`), or `null` when it is not well-formed. Example (abridged):
  `<?xml version="1.0" encoding="UTF-8"?>\n<mywebstore>\n  <products>\n    <product>\n      <id>812</id>…`.
  `require_once 'mod_simplexml.php'`, `decide_nodes_for_cdata()` and the DOM steps move into it. No other
  public method, hook or option changes. Memory rules and the `false` → `null` difference: R1.

Suite (test code under `tests/feed/`, not shipped; classes prefixed `Dicha_Skroutz_Feed_Suite_`):
- `run.php`: argument parsing, `Dicha_Skroutz_Feed_Suite_Runner::run( array $groups ): int`, `WP_CLI::halt()`.
- `class-feed-suite-guard.php` → `Guard::refusals(): string[]`, `checksums(): array<string,string>` (table →
  checksum), `files(): array<string,string>` (path → "size mtime"), `begin(): void`, `rollback(): void`,
  `blocked_statements(): string[]`.
- `class-feed-suite-settings.php` → `Settings::profile( string $name ): array<string,mixed>`,
  `apply( array $values ): void`, `clear(): void`, `unpinned_reads(): string[]`.
- `class-feed-suite-hooks.php` → `Hooks::isolate(): array` (list of `[ hook, priority, file:line ]`).
- `class-feed-suite-fixtures.php` → builders returning ids: `attribute( string $slug, string $name, array
  $terms ): string` (taxonomy), `category( string $name, int $parent = 0 ): int`, `tag( string $name ): int`,
  `tax_class( string $slug, string $rate ): string`, `image( string $name ): int`, `simple( array $props ): int`,
  `variable( array $props, array $variations ): array` (`[ 'parent' => int, '<variation name>' => int, … ]`).
- `class-feed-suite-xml.php` → `Xml::products( string $xml ): array` (list of products as below),
  `Xml::invariants( string $xml ): string[]` (violations, empty when none).
- `class-feed-suite-report.php`, `class-feed-suite-runner.php`; scenarios in `tests/feed/scenarios/<group>.php`,
  each returning a list of scenario arrays:

```php
[
	'id'       => 'variable-core/colour-x-size',
	'profile'  => 'base',
	'settings' => [],   // option => value on top of the profile; '{term:<name>}' allowed
	'hooks'    => [],   // hook => [ callable, priority, accepted args ], for this scenario only
	'build'    => static function ( Dicha_Skroutz_Feed_Suite_Fixtures $f ): array { /* name => id */ },
	'preview'  => [ 'shirt' ],   // fixture names given to preview_products()
	'expect'   => [   // abridged here: a real expectation lists every node
		'in_query' => [ 'shirt' ],
		'products' => [ [
			[ 'id', '{id:shirt}-{term:red}' ],
			[ 'name', 'DCS Shirt Red' ],
			[ 'link', '{link:shirt}?attribute_pa_dcs-colour=red' ],
			[ 'image', '{uploads}/dcs/shirt-red.jpg' ],
			[ 'price_with_vat', '30.00' ],
			[ 'variations', [ [ [ 'variationid', '{id:shirt-red-s}' ], [ 'size', 'S' ], [ 'quantity', '3' ] ] ] ],
		] ],
		'errors'   => [ '{id:shirt-blue-m}' => [ 'quantity' => '10-1' ] ],
	],
	'pinned'   => '',   // 'F-UP-018-01: …' when today's behaviour is pinned
]
```
- `products`: one entry per `<product>`, in file order; each an ordered list of `[ node, text ]` pairs as
  read from the XML (CDATA unwrapped, strings). A repeated node (`additional_imageurl`) is repeated. A node
  with children holds a list (`variations` → list of variations, `specifications` → its `spec` pairs); a node
  with attributes is named `node[attr=value]` (`spec[name=Υλικό]`). An absent node is absent from the list.
- Placeholders, resolved at run time: `{id:<name>}` fixture id, `{term:<name>}` term id, `{link:<name>}`
  `get_permalink()` of the fixture, `{uploads}` `wp_upload_dir()['baseurl']`.
- `errors`: key of `preview_products()['errors']` (product or group id, or variation id) → node name → error code (string).

Unit test: `tests/unit/DataHelperTest.php` (class `DataHelperTest`). No new option, table, hook or scheduled action.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic | feed suite group `variable-core` (the extraction of R1 is checked by every scenario and the comparison in the acceptance criteria) |
| 2 | logic | feed suite groups `variable`, `query` |
| 3 | logic | feed suite groups `simple`, `profiles`, `hooks` |
| 4 | logic | `DataHelperTest` |
| 5 | none (documentation and decisions) | |
| 6 | logic, regression | full feed suite; `DataHelperTest` |
| 7 | logic, regression | full feed suite; `DataHelperTest` |

The supervisor runs a group with `cd /c/laragon/www/demo-wordpress && php wp-cli eval-file
wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php <group>` and `DataHelperTest`
with `composer test -- --filter DataHelperTest`.

**Test lines against production lines (for the PR):** the production change is about 40 lines; the suite
and `DataHelperTest` will be well over 2,000. That is the purpose of the spec: the feed is what goes to a
third party (`logic`), the code under test already exists, and the scenarios are its missing acceptance tests.

test-engineer: no. The scenarios are the acceptance tests themselves; they need real WooCommerce and the
Task 1 runner, which the test-engineer flow (PHPUnit, before the code) does not cover. `DataHelperTest`
characterises existing code, so "red before green" does not apply. Independence comes from R12:
expectations follow the rules of this spec, and every gap with the code is reported, not absorbed.

## Acceptance criteria
- [ ] Full run on the local QA site: exit 0, every group PASS, database check PASS, within the budget below.
- [ ] Each refusal of R3 tested by hand once (e.g. a non-InnoDB scratch table, `home_url` filtered to a
      public host in a throw-away `--require` file): exit 2, nothing written (checksums unchanged).
- [ ] A scenario that tries `CREATE TABLE` (temporary check by the implementer, not committed): blocked, exit 1, DB unchanged.
- [ ] A fatal error thrown inside a scenario (temporary, not committed): rolled back, DB check PASS printed, exit non-zero.
- [ ] Changing one expected value makes exactly that scenario FAIL with expected and actual shown.
- [ ] R1: the feed generated with `php wp-cli dicha-skroutz-xml generate` on the branch equals the one from
      `git merge-base HEAD origin/dev` byte for byte except the `created_at` line (testing.md → Comparing generated output).
- [ ] R1 cost: the same two generations (branch and merge-base) on a seeded catalogue
      (`tests/manual/many-products.php create 3000 variable 5`, deleted after) record memory growth
      (`memory_peak` − `memory_start` of the generation stats) and duration. Branch growth ≤ merge-base
      growth + 2 MB; branch duration ≤ merge-base duration + 10 %.
- [ ] `composer test`, `composer analyse`, `composer lint:security -- admin/class-dc-skroutz-feed-creator.php` green; `DataHelperTest` PASS.
- [ ] Every pinned expectation carries an F-UP id that is in this spec's Follow-ups.
- [ ] `AGENTS.md`, `docs/developer.md` and `docs/decisions.md` hold R23 and R24.

## Tasks
1. **Runner, safety, transaction, XML writer, first variable scenarios.** R1–R15, R16. Files:
   `admin/class-dc-skroutz-feed-creator.php` (R1), `tests/feed/run.php`, the classes of Interfaces,
   `tests/feed/scenarios/variable-core.php`. Tests: group `variable-core`.
   **CHECKPOINT: the flow stops after Task 1.** Theo reviews the runner (safety checks, transaction,
   isolation, scenario format, report) before any other task starts.
1b. **Fixes decided at the checkpoint.** R25, R26. Files: `admin/class-dc-skroutz-feed-creator.php`
   (and the data helper only if the link is built there), `tests/feed/scenarios/variable-core.php` (expectations
   move from pinned to the rule; a colour × size case with equal prices and an ASCII-slug link keep their
   values). Tests: group `variable-core`. The R1 byte comparison holds for the refactor commit; after 1b the
   feed differs from `dev` only in the prices and links of R25/R26 (diff checked and reported).
2. **Remaining variable scenarios and the query scenarios.** R17, R18. Files: `tests/feed/scenarios/variable.php`,
   `tests/feed/scenarios/query.php`, fixture builder additions. Tests: groups `variable`, `query`.
3. **Simple scenarios, profiles, hook contract.** R19–R21. Files: `tests/feed/scenarios/simple.php`,
   `profiles.php`, `hooks.php`. Tests: groups `simple`, `profiles`, `hooks`.
4. **Data helper unit tests.** R22. Files: `tests/unit/DataHelperTest.php` (shared stubs in `tests/support/`
   only if two tests need them). Tests: `DataHelperTest`.
5. **Release step and records.** R23, R24. Files: `AGENTS.md`, `docs/developer.md`, `docs/decisions.md`. No tests.
6. **Fixes decided after review.** R28–R32. Files: `admin/class-dc-skroutz-feed-data-helper.php` and/or the
   creator (description clean-up, group shipping), `tests/feed/class-feed-suite-guard.php`, the scenarios that
   pinned F-UP-018-05/06 (`tests/feed/scenarios/simple-data.php`), a group-shipping scenario under profile `full`,
   `README.txt` changelog lines, `docs/developer.md` pinned list. Tests: full suite; `DataHelperTest` if a getter changes.
7. **Fixes and scenarios after the independent review.** R35–R41. Files: `admin/class-dc-skroutz-feed-creator.php`
   (CDATA decode), `admin/class-dc-skroutz-feed-data-helper.php` (shortcodes), `tests/feed/class-feed-suite-guard.php`
   and the runner/report (R37), `tests/feed/class-feed-suite-hooks.php` (R38), the scenario files, `AGENTS.md`,
   `docs/developer.md`, `README.txt` changelog lines. Tests: full suite (each fix with a scenario that FAILs before
   it, R32); `DataHelperTest` for the description getter.

## WooCommerce compatibility
- HPOS: not touched (no orders).
- Block checkout: not applicable (no cart or checkout code).

## Performance budget
- Production: `build_xml()` does what `saveXML()` did, in the same order; the DOM is freed when it returns,
  so peak memory is the same as today (DOM and string coexist at `saveXML()`, as now). No added query.
- Suite scale: about 90 fixture products and 260 variations, on the local site only, never on a shop.
- Bounded loops: one `preview_products()` per scenario, its query narrowed to the scenario's ids (2 to 5
  products); one extra preview per profile over all fixtures (≤ 90 products) for the invariants.
- Estimate (to be measured in Task 1 and reported): 350 CRUD saves × ~40 ms = 14 s; ~110 previews × ~0.3 s
  = 33 s; 3 profile passes × ~3 s = 9 s; 3 checksum passes over 160 tables × ~2 s = 6 s; total ≈ 62 s.
  Budget: full run ≤ 120 s, one group ≤ 60 s, memory growth over WP-CLI boot ≤ 256 MB.
- `CHECKSUM TABLE` reads every row of every table, so its cost grows with the database, not the fixtures.
  The report shows the checksum time apart from the scenario time, and the row count of the largest
  table. Task 1 measures it on the local database as it is and reports it with the rest of the budget.
- The transaction holds row locks for the run: nobody uses the local site meanwhile (wp-admin tabs closed).

## Security notes
- No new form, AJAX, REST route, webhook, cron job, capability or secret. `build_xml()` is reachable only
  from PHP.
- The suite is under `tests/` (excluded from the zip by `.distignore`), runs only through WP-CLI by a person,
  refuses non-local sites and databases (R3), writes only inside a transaction that is always rolled back
  (R4–R6) and blocks statements that would commit (R5). Raw SQL only for `START TRANSACTION`, `ROLLBACK`,
  `SELECT CONNECTION_ID()`, `information_schema` (prepared with `DB_NAME`) and `CHECKSUM TABLE` (names validated, R4).
- No `eval`, shell call or `unserialize`. Fixtures hold no real customer or client data.

## AI abilities (MCP)
None. The suite is developer tooling with no state on a site after its run, and `build_xml()` changes
nothing an assistant can observe: `get-status` and `get-last-errors` keep their contract unchanged, no
registry entry is added.

## Browser check
Not needed: no screen changes. The checks are the suite's own report and the R1 file comparison.

## Open questions

Decided by Theo with the approval (2026-12-14): all four as recommended below.
1. **Which hooks lose third-party callbacks during the run (R8)?** Recommended: the three families in R8.
   The local site runs `code-snippets`, `dc-custom-availability`, `dc-skroutz-sc`, `dc-feed-google-meta`,
   `woodmart-core` and `autoconvert-greeklish-permalinks`; any of them could change a price, a stock value or
   a slug, and the suite must test this plugin, not the site's mix. The report lists what was removed.
2. **A composer script?** Recommended: none. The WP-CLI phar of this site is a renamed file in the
   WordPress root (`php wp-cli`), so a script would hard-code one machine's layout; the command goes in
   `AGENTS.md` and `docs/developer.md`.
3. **Where the release rule lives (R23).** Recommended: `AGENTS.md` (repo-specific notes) and
   `docs/developer.md`, not `docs/standards/git-workflow.md`: the standards are shared DC files that
   `/dc-dev-team:repo-update` refreshes, and repo rules belong in `AGENTS.md`.
4. **A concurrent write (a browser on the site) makes the database check fail.** Recommended: stay strict,
   no table excluded; the report names the tables and the run is repeated with the site idle.

## Follow-ups

- [F-UP-018-04] A parent that manages stock gives the group quantity = parent stock × number of variations (3 × 10 = 30, not 10). Pinned in `variable/parent-managed-stock`.


Next: [F-UP-018-18]
