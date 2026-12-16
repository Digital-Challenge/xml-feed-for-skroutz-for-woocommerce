# Spec 009: Find the feed's products with missing data (AI read ability)

Status: approved (Theo, 2026-12-03) · Size: M · Depends on: 007 and 008 (both merged) · Branch: feature/009-find-products-missing-data

Plan: `docs/decisions.md` → "Specs 006 to 009" (the 008 row there is this ability) and "Spec 007"
(it reuses `check_node()` and `image_sizes()`). Numbering (Theo, 2026-12-03): 009 is this spec, 010
`get-generation-stats`, 011 `list-setting-values`.

## Goal
An assistant at access level Read only can ask "which products of my Skroutz feed have no EAN, image,
category or price?" and get the answer page by page: per product the gaps, the entry ids, whether the
gap keeps it out of the feed, and the edit link. The values come from the creator's own build, run on
a bounded window of products (no generation, nothing written), so the answer equals the feed. On
request, the same 007 rules also flag invalid values (an EAN `fgdshgdfsd`) and, with a separate
switch, images smaller than 1000 px.

## Out of scope
- Manufacturer: Skroutz accepts the plugin's fallback `OEM`, so it is not a gap (Theo, 2026-12-03).
- Other gaps (MPN, description, availability, stock, "Any" variations, filters): `explain-product`
  explains them per product. Products the feed leaves out for another reason are not listed.
- A whole-catalogue report in one call or in the background (Action Scheduler job, stored report).
- Any write: product fields stay human-only (spec 005). A generation never starts.
- A product left out by an error (no image, no category, price 0) shows only those errors: the
  creator builds no node for it, so its EAN is not checked until the error is fixed.
- WPML sites whose default language is not Greek: they work as a preview does (006 requirement 3),
  not checked here.

## External API facts
No external API. WordPress and WooCommerce internals, local core 7.2-RC4 and WooCommerce 11.3.1, read
2026-12-03:
- `wp_posts` has `PRIMARY (ID)`, `KEY type_status_date (post_type,post_status,post_date,ID)` and
  `KEY post_parent (post_parent)` (`wp-admin/includes/schema.php` lines 185-186).
- `WC_Product_Variable::get_available_variations()` (`includes/class-wc-product-variable.php`
  lines 346-372) skips a variation that is not visible; `variation_is_visible()`
  (`class-wc-product-variation.php` line 679) is `publish` and `'' !== get_price()`. So a published
  variation without a price is left out of the feed with no error item.
- `WC_Product_Variation::get_image_id( 'view' )` falls back to the parent's image (same file, line 440).
- `WC_Product_Variable_Data_Store_CPT::read_children()` (line 178): `get_children()` is the `publish`
  and `private` (disabled) children, visible ones `publish`. `get_available_variations()` loads every
  id of `get_children()` with `wc_get_product()` (line 346 on), so disabled variations cost a load too.
- The creator (`admin/class-dc-skroutz-feed-creator.php`, this repo): `build_product_export_data()`
  runs `collect_products_for_export()` again (line 251), so a preview runs the product query twice.
  Every 20 products it calls `maybe_flush_runtime_cache()` (lines 282-285), which flushes when
  `memory_get_usage()` is above `min( 0.8 × limit, limit − 50 MB )` (lines 1225-1236): 78 MB at a
  128 MB limit, which a WooCommerce boot alone can pass. Primed caches then hold only until that flush.
- `WC_Data_Store_WP::read_meta()` reads `$wpdb` directly (line 86): about one query per product or
  variation that cannot be primed (measured in 006: 1,126 queries for 1000 variations).
- `WC_Product_Factory::get_product_type( $id )` (`includes/class-wc-product-factory.php` line 107).
- `_prime_post_caches()` and `wp_cache_supports()`: as spec 006 → External API facts.

## Requirements
Creator (`admin/class-dc-skroutz-feed-creator.php`)
1. Two changes, and nothing else: `git diff main -- admin/class-dc-skroutz-feed-creator.php` shows
   only added lines.

   a. A new public method `preview_products( array $product_ids )`, with its docblock. It works as
   `preview_product()` (006 requirement 1: step 0 `preview_unavailable()`, `find_max_memory_limit()`,
   a to g) with these differences:
   - The ids are cast to int, kept above 0 and unique. None left: it returns
     `[ 'in_query' => [], 'nodes' => [], 'errors' => [] ]` and runs no query.
   - The closure on `dicha_skroutz_feed_product_query_args` (priority `PHP_INT_MAX`) sets `include` to
     the ids, or, when the args already have a non-empty `include`, to the ids also in it (as ints);
     `[ 0 ]` when none is.
   - `in_query` is the list (ints, ascending) of the asked ids that `collect_products_for_export()`
     returns. The build runs only when it is not empty.
   - Widened query guard: when `collect_products_for_export()` returns any id that was not asked (a
     third-party filter, e.g. `pre_get_posts`, ignored `include`), it returns `WP_Error`
     `dicha_skroutz_feed_preview_query_widened` (status 500, message naming the cause) before
     `build_product_export_data()`, with the filters removed by the `finally`. No build runs, so a scan
     can never build the whole catalogue.

   b. The same guard in the existing `preview_product()` (006), as added lines between its query and
      its build: an id other than the asked one gives the same error and no build. This closes
      F-UP-006-11; `explain-product` and `preview-product-entry` pass the error on unchanged.
2. The generation does not change: the feed generated on the local site equals
   `.git/dc-feed-baseline-skroutz.xml` except for `<created_at>`, before and after scans.

Window (`Dicha_Skroutz_Feed_Scan_Window`)
3. `candidates( int $after_id, int $limit )`: one query, `$wpdb->prepare()`:
   `SELECT ID FROM {posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID ASC LIMIT %d`.
   Returns ints. The creator's query decides later which of them are in the feed.
4. `child_counts( array $parent_ids )`: `product_variation` rows with `post_status IN ( 'publish', 'private' )`
   per `post_parent` (every child WooCommerce loads, External API facts), one `GROUP BY post_parent`
   query with one `%d` placeholder per id; `[]` and no query for no ids.
   `children( array $parent_ids )`: `child id => parent id` of the same rows (published and private),
   ascending, one query. It is bounded by `select()`: at most `MAX_ITEMS` rows, or `MAX_VARIATIONS`
   for a product built alone.
5. `select( array $candidates, array $child_counts, bool $more )` (static, pure) walks the candidates
   in order, with `items` = products + their children (published and private):
   - more than `MAX_VARIATIONS` (500) children: added to `too_large`, not built, passed;
   - else, when `build` is not empty and `items + 1 + children > MAX_ITEMS` (500): the window ends
     before it;
   - else added to `build`.

   Returns `{ build, too_large, next_cursor }`. `next_cursor` is the last candidate added to
   `build` or `too_large` when the window ended early or `$more` is true (the query returned `limit`
   rows); otherwise null. The first candidate that is not too large is always built.
6. `prime( array $product_ids, array $child_ids )`: `_prime_post_caches( $chunk, true, true )` in
   chunks of `PRIME_CHUNK` (200) for the products, then for every child of `children()` (published
   and private, because the build loads both). Returns the image ids read from the primed meta (no
   query): `_thumbnail_id` of each product and child, the ids of each product's
   `_product_image_gallery`, as ints, above 0, unique. The priming helps the build only until the
   creator's first `maybe_flush_runtime_cache()` flush (External API facts); the cost criteria are
   measured at a 128 MB limit, so they include that case.

Scan (`Dicha_Skroutz_Feed_Missing_Data`)
7. `scan( int $after_id, int $limit, bool $include_invalid, bool $include_image_size )`:
   1. `$after_id` below 0 becomes 0; `$limit` is clamped to 1..`MAX_LIMIT` (100). Every scan checks
      the four `FIELDS` (`ean`, `image`, `category`, `price`); there is no field filter, so a missing
      image is always reported.
   2. `Dicha_Skroutz_Feed_Creator::preview_unavailable()` is returned unchanged before any query.
   3. Window: requirements 3 to 6, then `Dicha_Skroutz_Feed_Node_Warnings::image_sizes()` on the image
      ids, then, still before the creator (whose build flushes the runtime cache), for each built
      product its `post_title` (`get_post_field( 'post_title', $id, 'raw' )`) and
      `WC_Product_Factory::get_product_type()`, and the children whose primed `post_status` is
      `publish` and whose stored `_price` (`get_post_meta( $id, '_price', true )`) is `''` ("no
      price"). Disabled (`private`) children are never reported.
   4. `preview_products( build )` on the creator given to the constructor, or a new
      `Dicha_Skroutz_Feed_Creator( 'skroutz' )`. Its `WP_Error` is returned unchanged.
   5. Returns the result of requirement 10.
8. `problems( array $preview, array $owners, array $no_price, array $image_sizes, bool $include_invalid, bool $include_image_size )`
   (pure) returns `{ by_product: product id => groups, unmatched: int }`. `$owners` maps each built
   product to itself and each child to its parent. A key belongs to the product found by: the part of
   the key before the first `-`, as an int, in `$owners`. Error items, nodes and keys that match none
   count in `unmatched` (only a developer filter on the ids can cause it). Only products in
   `$preview['in_query']` get groups. Hits, in this order:
   - Each node (`check_node( $node, $image_sizes )`), hits whose `field` maps to one of the four:
     `ean` and `variations.ean` → ean; `image` → image; `category` → category; `price_with_vat`
     and `variations.price_with_vat` → price. Other fields' hits are dropped. By rule:
     - a `*.required` rule: code `missing`, always;
     - `image_link.min_size`: code `image_too_small`, `value` `<w>x<h>`, only with
       `$include_image_size` (never through `$include_invalid`);
     - any other rule: code `invalid`, only with `$include_invalid`.

     `in_feed` true, `rule` and `section` the hit's.
   - Each `WP_Error` of each error item with code `30`, `40` or `50`: field price, image or category,
     code `missing`, `feed_code` the code, `in_feed` false, `id` the item key. Other codes are ignored.
   - Each `$no_price` variation whose parent has at least one node or error item: field price, code
     `missing`, `in_feed` false, `id` the variation id.

   `rule` is null and `section` the field's (`ean`, `image_link`, `category_name`, `price`) when no
   `check_node()` hit gave them; `feed_code` is null except for error items.
9. Groups: hits of one product with the same `field`, `code`, `rule`, `feed_code` and `in_feed`, in
   first-hit order: `{ field, code, section, rule, feed_code, in_feed, count, ids, value }`. `count`
   the hits; `ids` the first `Dicha_Skroutz_Feed_Node_Warnings::MAX_IDS` (10) distinct ids, as
   strings; `value` the first hit's (null for `missing`). Bounded by the rule table: at most 8 groups
   per product, 19 with both switches.
10. The result of `scan()` (Interfaces has the example):
    - `products`: one row per product in `in_query` with at least one group, ascending id:
      `{ product_id, name, type, edit_url, in_feed, problems }`;
    - `counts`: per field (always the four keys), the rows with at least one group of that field;
    - `scanned`: `{ products, in_feed_query, variations, too_large, unmatched }`;
    - `include_invalid`, `include_image_size`, `after_id`, `next_cursor`, `done` (`next_cursor` is null),
      `computed_at` (ISO 8601 UTC), `last_generation` (as 006).
11. Nothing is written: no option, file, log, lock or meta (only the template's rate-limit transients).

`Dicha_Skroutz_Feed_Node_Warnings`
12. F-UP-007-5: in `check_node()` and `check_fields()` each `$hits = array_merge( $hits, $x )` in a
    loop becomes `array_push( $hits, ...$x )`. Output identical; `NodeWarningsTest` unchanged and green.

Ability
13. `Dicha_Skroutz_Feed_Missing_Data_Abilities::definitions()` returns `find-products-missing-data`:
    level `read`, `readonly` true, `permission` `[ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ]`,
    `capabilities` `[ Dicha_Skroutz_Feed_Settings::CAPABILITY ]`, execute `find()`. Input: `after_id`
    (integer, minimum 0, default 0), `limit` (integer, 1 to 100, default 50), `include_invalid`
    (boolean, default false), `include_image_size` (boolean, default false); nothing required,
    `additionalProperties` false, object `default` `[]`. Output schema: the top-level fields of
    requirement 10. `find()` passes the four inputs (defaults when missing) to `scan()`.
    Label "Find products with missing feed data". Description, exactly: "Lists the products of the
    Skroutz/BestPrice feed that lack an EAN, image, category or price, a window of products per call:
    pass next_cursor as after_id until done is true. Each product lists its problems grouped by field
    and code: missing (empty in its entry, or the entry is left out of the feed: in_feed false,
    feed_code 30, 40 or 50, or a variation without a price); with include_invalid also invalid (the
    value breaks an objective Skroutz rule; rule and section point to get-skroutz-feed-rules); with
    include_image_size also image_too_small (the main image is under 1000 px on its longer side).
    Products the feed leaves out for other reasons are not listed: explain-product tells why. If
    scanned.unmatched is above 0, the list of products left out of the feed is incomplete. The
    values are computed now; the feed file changes only at the next generation."
14. `custom_definitions()` returns the union of the product, rules and missing-data definitions; its
    only change. `load_dependencies()` requires the three new files after
    `class-dc-skroutz-feed-rules-abilities.php`.
15. `README.txt` → Changelog → Unreleased: "Feature: AI assistants can list, page by page, the products
    of the feed that lack an EAN, image, category or price."
16. Docs (docs-writer, same PR): `docs/support-agent.md` (the ability, the codes, the two switches, paging,
    `too_large` (over 500 variations, disabled ones counted) → `explain-product` still explains such a
    product up to 1000 variations, why a skipped
    product shows only its error, `dicha_skroutz_feed_preview_query_widened` → a plugin or theme
    filter widens the product query, a developer must fix it, also for `explain-product`);
    `docs/developer.md` (`preview_products()`, the guard in both preview methods, the window rules and
    constants, that the developer filters run during a scan); `docs/user-guide.md` (one short Greek paragraph).

## Interfaces
- `admin/class-dc-skroutz-feed-creator.php` → `Dicha_Skroutz_Feed_Creator::preview_products( array $product_ids )`,
  no return type, `@return array|WP_Error`: `{ in_query: int[], nodes: array, errors: array }` (keys as
  the generation keys them), or `dicha_skroutz_feed_preview_unavailable` (503), or
  `dicha_skroutz_feed_preview_query_widened` (500, requirement 1a).
  `Dicha_Skroutz_Feed_Creator::preview_product( int $product_id )` (006): its `@return` gains
  `dicha_skroutz_feed_preview_query_widened` (requirement 1b); nothing else changes.
- `includes/class-dc-skroutz-feed-scan-window.php` → `Dicha_Skroutz_Feed_Scan_Window`:
  `const MAX_LIMIT = 100`, `DEFAULT_LIMIT = 50`, `MAX_ITEMS = 500`, `MAX_VARIATIONS = 500`,
  `PRIME_CHUNK = 200`; `candidates( int $after_id, int $limit ): array`, `child_counts( array $parent_ids ): array`,
  `children( array $parent_ids ): array`, `public static select( array $candidates, array $child_counts, bool $more ): array`,
  `prime( array $product_ids, array $child_ids ): array`.
  `select()` example: `{ "build": [776, 784], "too_large": [790], "next_cursor": 790 }`: `build` ids
  the creator builds now; `too_large` ids with over 500 variations (published and private), passed
  unchecked; `next_cursor` the last id read, null when the catalogue is done.
- `includes/class-dc-skroutz-feed-missing-data.php` → `Dicha_Skroutz_Feed_Missing_Data`:
  `const FIELDS = [ 'ean', 'image', 'category', 'price' ]`,
  `__construct( ?Dicha_Skroutz_Feed_Scan_Window $window = null, ?Dicha_Skroutz_Feed_Creator $creator = null )`,
  `scan( int $after_id, int $limit, bool $include_invalid, bool $include_image_size )` (array or `WP_Error`),
  `problems( array $preview, array $owners, array $no_price, array $image_sizes, bool $include_invalid, bool $include_image_size ): array`.
- `includes/class-dc-skroutz-feed-missing-data-abilities.php` → `Dicha_Skroutz_Feed_Missing_Data_Abilities`:
  `definitions(): array`, `find( array $input )` (array or `WP_Error`).
- Ability `xml-feed-for-skroutz-for-woocommerce/find-products-missing-data`. Codes `missing`,
  `invalid`, `image_too_small` (a contract, tested). Error code
  `dicha_skroutz_feed_preview_query_widened` (500). No option, table, hook or Action Scheduler action;
  no translatable string.
- Result of `scan()`, one example:
  ```json
  { "products": [ { "product_id": 776, "name": "Variable with size and color", "type": "variable",
      "edit_url": "http://demo-wordpress.test/wp-admin/post.php?post=776&action=edit", "in_feed": true,
      "problems": [
        { "field": "ean", "code": "missing", "section": "ean", "rule": "ean.required", "feed_code": null,
          "in_feed": true, "count": 2, "ids": [ "776-21", "776-22" ], "value": null },
        { "field": "price", "code": "missing", "section": "price", "rule": null, "feed_code": null,
          "in_feed": false, "count": 1, "ids": [ "779" ], "value": null } ] } ],
    "counts": { "ean": 1, "image": 0, "category": 0, "price": 1 },
    "scanned": { "products": 50, "in_feed_query": 41, "variations": 212, "too_large": [], "unmatched": 0 },
    "include_invalid": false, "include_image_size": false,
    "after_id": 0, "next_cursor": 1032, "done": false,
    "computed_at": "2026-12-03T10:00:00+00:00", "last_generation": "2026-12-03T03:00:00+00:00" }
  ```
  - `name` raw post title; `type` from `get_product_type()`; `edit_url` the product's edit screen;
    `in_feed` true when the product has at least one entry.
  - `problems[]`: `field` one of the four; `code` (requirement 8); `section` a section of
    `get-skroutz-feed-rules`; `rule` the 007 rule id, null when the gap is not from a rule;
    `feed_code` the creator's code `30`/`40`/`50`, else null; `in_feed` whether these entries are
    written (false: they are left out); `count` hits; `ids` entry or variation ids (up to 10);
    `value` the first value for `invalid` (cut to 100 characters) and `<w>x<h>` in pixels for
    `image_too_small`, else null.
  - `counts`: per field (always the four keys), the listed products with at least one group of it.
  - `scanned.products` candidates read (built and too large); `in_feed_query` of them in the
    creator's query; `variations` the children (published and private) of the built ones, the
    variations the build loads; `too_large` ids (never
    more than `limit`); `unmatched` requirement 8.
  - `next_cursor` the id to pass as `after_id`, null with `done` true when no product is left.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: `include` is the ids; a third-party `include` keeps the common ids, or `[0]`; `in_query` ints ascending, only asked ids; no build when empty; empty input runs no query; filters removed, also after an exception; no lock, option, log or output; `preview_unavailable`; a query that returns an id not asked gives `dicha_skroutz_feed_preview_query_widened`, the build never runs and both filters are removed, in `preview_products()` and in `preview_product()` | `CreatorPreviewTest` (existing class, new methods) |
| 2 | logic: `select()` (limit reached → cursor; budget 500 ends the window before a product, never before the first; 501 children → `too_large` and passed; 500 built alone; empty → null); `child_counts()` and `children()` ask for `publish` and `private`, and 400 published + 700 private children (fake `$wpdb` rows) come out `too_large`; `prime()` returns thumbnail, child and gallery ids, unique, above 0, after priming in chunks of 200. security: the cursor and the ids reach `$wpdb->prepare()` as `%d` values | `ScanWindowTest` |
| 3 | logic: requirements 7 to 10 with a fake window and creator: field mapping, manufacturer and other fields dropped; `required` → `missing` always; `min_size` → `image_too_small` only with `include_image_size` and never with `include_invalid` alone; other rules → `invalid` only with `include_invalid`; feed codes 30/40/50 and other codes ignored; a size item error keyed by a variation → its parent; group key `776-21` → 776; `unmatched`; no-price variations only of parents with a node or error item; groups, `count`, 10 ids; `counts` with the four keys; `after_id` and `limit` normalisation; rows only for `in_query`, ascending; `preview_unavailable` and creator errors passed on; `too_large` and `next_cursor` passed through | `MissingDataTest` |
| 4 | security: `can_read()` false without `manage_options`; not registered at `off`, registered at `read` with `readonly` true; `capabilities` `[ 'manage_options' ]`. logic: `find()` defaults and the two switches passed on | `MissingDataAbilitiesTest` |
| 5 | none: manual QA scripts and measurements on the local site | |

test-engineer: no. The scan reports; it changes no price, stock, order or anything sent to a third
party. The creator method's safety is checked by the byte-for-byte diff and the feed baseline, and its
tests mirror the existing `CreatorPreviewTest` cases. The implementer writes the tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). A person sets the
access level to Read only for the ability checks and back afterwards. Restore anything changed.
- [ ] `git diff main -- admin/class-dc-skroutz-feed-creator.php | grep '^-' | grep -v '^---'` prints
      nothing; in `includes/class-dc-skroutz-feed-abilities.php` only `custom_definitions()` differs.
- [ ] The feed baseline diff of spec 006 prints nothing after task 1 and after task 4; after the
      checks below, `dicha_skroutz_feed_last_run` and the feed file's `stat -c %Y` are unchanged.
- [ ] Right after a generation, `tests/manual/missing-data-matches-feed.php` prints `OK 6`.
- [ ] Default call: 980 has `image` `missing` with `feed_code` `40`, `in_feed` false; 776 `ean`
      `missing` with ids `776-21` and `776-22`; 803 `ean` `missing` with ids `804`, `805`; 979 and 50
      are not listed; no group has a field outside the four or a code other than `missing`; `done` true.
- [ ] With `include_invalid` true, 784 also has `ean` `invalid`, rule `ean.digits`, value `ytfgyt` (if
      its EAN is still that of the baseline feed), and no group has code `image_too_small`.
- [ ] With `include_image_size` true only, every group is `missing` or `image_too_small`; each
      `image_too_small` value is `<w>x<h>` with the longer side below 1000.
- [ ] Paging: `limit` 2 from `after_id` 0, following `next_cursor` until `done`, lists the same
      product ids as one call with `limit` 100, none twice, cursors strictly increasing.
- [ ] Cost, each run in a fresh process at a 128 MB limit, so the creator's memory flush happens as
      on a small host: `php -d memory_limit=128M wp-cli eval-file .../tests/manual/measure-missing-data.php <after_id> <limit>`
      (memory as growth over the boot, performance.md), `after_id` the fixture's first id − 1:
      - 100 simple products (`tests/manual/many-products.php create 100`), `limit` 100: at most
        1,000 queries, 3 s, 64 MB. Else `MAX_LIMIT` becomes 50 and `DEFAULT_LIMIT` 25;
      - 100 variable products of 4 variations (`many-products.php create 100 variable 4`, 500 items),
        `limit` 100: at most 2,500 queries, 6 s, 64 MB. Else `MAX_ITEMS` becomes 300;
      - a 500-variation product (`large-variable-product.php create 500`), `limit` 1, and the same
        with 500 one-variation groups (`create 500 nosize`, F-UP-006-1): each at most 2,500 queries,
        6 s, 64 MB. Else `MAX_VARIATIONS` becomes the largest of 400, 300, 250 that passes both;
      - `create 501`: `limit` 1 lists it in `scanned.too_large` and builds nothing.
      Delete each fixture after use (`... delete`; the marker count is `0`). Record the numbers in the PR.
- [ ] Disabled variations count: `large-variable-product.php create 1100 private 700` (400 published,
      700 private, over the 500 limit only with the disabled ones), then `limit` 1 from its id − 1 lists the id in `scanned.too_large`, builds nothing,
      and stays within 50 queries. Delete it.
- [ ] `EXPLAIN` of the candidates query (requirement 3) on the site with the 100-product fixture,
      `after_id` 0 and `limit` 100: record the `key` and `rows` in the PR.
- [ ] At Off the ability is not registered; at Read only it is and returns an array.
- [ ] The five test classes, `composer check`, `composer analyse` and `composer test` are green.

## Tasks
1. Creator method and the guard in `preview_product()` (requirements 1, 2; closes F-UP-006-11). Files: `admin/class-dc-skroutz-feed-creator.php`,
   `tests/unit/CreatorPreviewTest.php`. Tests: `CreatorPreviewTest`. Then the feed diff.
2. Window and the 007 follow-up (requirements 3 to 6, 12). Files:
   `includes/class-dc-skroutz-feed-scan-window.php`, `includes/class-dc-skroutz-feed-node-warnings.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/ScanWindowTest.php`. Tests: `ScanWindowTest`,
   `NodeWarningsTest` (existing, unchanged).
3. Scan (requirements 7 to 11). Files: `includes/class-dc-skroutz-feed-missing-data.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/MissingDataTest.php`. Tests: `MissingDataTest`.
4. Ability (requirements 13 to 15), custom ability after DCP-020 "Rules for every ability" in the shape
   of `Dicha_Skroutz_Feed_Rules_Abilities` (spec 007). Files:
   `includes/class-dc-skroutz-feed-missing-data-abilities.php`, `includes/class-dc-skroutz-feed-abilities.php`,
   `includes/class-dc-skroutz-feed.php`, `README.txt`, `tests/unit/MissingDataAbilitiesTest.php`.
   Tests: `MissingDataAbilitiesTest`.
5. QA scripts and measurements (no tests): `tests/manual/many-products.php` (`create [n] [variable <v>]`:
   n (default 100) published simple products, or variable products of v variations each in the first
   colour attribute of the settings, price 10, in stock, one category, a copied image on all but every
   tenth, no EAN, marker `_dc_perf_fixture`; `delete`); `tests/manual/large-variable-product.php`
   gains `nosize` (one non-size attribute, so each variation is its own group, F-UP-006-1) and
   `private <k>` (the last k variations disabled); `tests/manual/measure-missing-data.php`
   (queries, seconds, memory growth over the boot of one `scan()`), `tests/manual/missing-data-matches-feed.php`
   (after a generation: pages through `scan()` with `limit` 100; every `<product>` without `<ean>` is
   in an `ean`/`missing` group with `in_feed` true, and every id of those groups is a `<product>`;
   prints `OK <n>` or each difference). Then the acceptance criteria.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target as 006: 50,000 products, 250,000 variations, shared hosting without object cache, a 128 MB
memory limit. Per call: at most 64 MB of memory growth above the boot of the request
(performance.md → Jobs, memory, time) and well under 30 s. No ability scans the catalogue in one
request.
- Bounds per call: at most `limit` (100) candidates and `MAX_ITEMS` (500) products plus variations,
  disabled ones included (WooCommerce loads them too); a product of up to `MAX_VARIATIONS` (500)
  is built even alone (501 items); more is `too_large` and costs only the window queries.
- Window queries: candidates 1. With the `PRIMARY` plan it reads every `wp_posts` row from the cursor
  to the 100th published product (the variations and attachments between them too), and on the last
  page to the end of the table: at target scale about 400,000 rows in all, so a few thousand per
  window and at most the rest of the table on the last one. With `type_status_date` it reads the index
  entries of the published products (at most 50,000, index only) and sorts them. Either way well under
  100 ms; the `EXPLAIN` in the acceptance criteria records which. Child counts 1 and child ids 1
  (`post_parent` index, one `IN` list of at most 100 ids). Priming
  `ceil(P/200)×3 + ceil(V/200)×3 + ceil(I/200)×2`: at P = 100, V = 400, I = 500, 15 queries.
- Build: the creator's product query runs twice (in `preview_products()` and again inside
  `build_product_export_data()`), both bounded by `post__in`. Then, estimated without object cache:
  a simple product about 6 to 8 queries (`read_meta()`, `wp_get_post_terms()` for the category,
  term parents once per term, tax rates once per class); a variable parent about 15 to 20 (children
  transient, attributes, available variations, its own getters); a variation in a size group about
  1.1 (006 measured 1,126 for 1000); a variation that is its own group about 2 (group name, terms,
  the group's getters).
- Estimates per call: 100 simple products about 800; 100 variable products of 4 variations
  (500 items) about 100 × 18 + 400 × 1.1 ≈ 2,250; a lone 500-variation product about 600 in size
  groups and about 1,000 to 1,250 as 500 one-variation groups.
- Priming holds only until the creator's first flush. At a 128 MB limit `maybe_flush_runtime_cache()`
  flushes every 20 products once usage passes 78 MB, which a heavy boot can reach; the primed posts,
  meta and terms are then read again, worst case about 1,100 more queries for a 500-item window. The
  cost criteria run at `-d memory_limit=128M`, so they include it: at most 2,500 queries, 6 s and
  64 MB growth for the variable and the lone-product windows, 1,000 queries and 3 s for 100 simple
  products, with the fallbacks there (`MAX_LIMIT` 50, `MAX_ITEMS` 300, `MAX_VARIATIONS` 400/300/250).
- Time on shared hosting at 2 to 5 ms a query: up to 2,500 queries is 5 to 12.5 s per call.
- No N+1 left that can be primed: names, types, statuses, `_price` and thumbnails are read from the
  primed caches before the build; image sizes from `image_sizes()` (chunks of 200). Checks:
  `check_node()` on at most about 500 nodes or items in memory (F-UP-007-5 removes the quadratic
  `array_merge`).
- Memory: at most the nodes of one window of about 500 items (006 measured about 30 MB growth at 1000
  variations); limit
  64 MB growth above the boot.
- Output: rows only for products with gaps, at most `limit`, each at most 8 groups (19 with both
  switches) of 10 ids and 100-character values, about 250 bytes a group: worst case about 100 KB at
  the default `limit` 50 (200 KB at 100, 475 KB at 100 with both switches). Typically a few KB,
  because a product rarely has more than two gaps.
- Full scan at target scale: best case max( 50,000 / 100, 300,000 / 500 ) = 600 calls; worst case
  about 1,700 calls, because a window closes before a product that does not fit, so products of 250
  to 500 variations are built one per call (300,000 / 250 = 1,200 calls, plus 48,800 / 100 = 488 for
  the simple products). At 5 to 12.5 s a call that is about 1 to 6 hours of sequential calls; the template's 60 reads a minute never binds (at most 12 calls a minute at 5 s). A shop of 2,000 products and 5,000 variations: max( 20, 14 ) = 20 calls.
- Storefront and other admin requests: three more class files, no hooks, no queries. Nothing written.

## Security notes
- New surface: one read ability over the Abilities API (REST `wp-abilities/v1`, MCP adapter), only at
  level Read only or above, `manage_options` both as `permission_callback` and, on 7.2+,
  `required_capabilities`; the template checks the level again at call time and rate-limits 60 reads a
  minute per user.
- Input: two integers and two booleans, validated by the schema, then clamped and filtered in `scan()`.
  SQL only through `$wpdb->prepare()` with `%d` placeholders (one per id of an `IN` list), table
  names from `$wpdb->posts`.
- Output: product titles, ids, edit links and feed values that the product screen shows to the same
  capability. No customer data, no secrets. Nothing is written (requirement 11).
- Heavy work only for `manage_options`, bounded per call (Performance budget). The developer filters
  of the feed run during a scan, as in a preview (006 open question 2). A third-party query filter
  that ignores `include` (F-UP-006-11) can no longer make a scan, `explain-product` or
  `preview-product-entry` build the whole catalogue: the guard of requirement 1 refuses before the
  build (`dicha_skroutz_feed_preview_query_widened`).
- Human-only, as before: product fields, settings outside `update-setting`, the access level,
  starting a generation.

## AI abilities (MCP)
- Common five: no change. No `get-status` check, no `get-last-errors` area, no registry entry: the
  scan has no state.
- New `find-products-missing-data`: read only, level `read`, `manage_options`, annotations `readonly`
  and `idempotent`. Input and output: requirements 10 and 13. Answers "which products lack EAN, image,
  category or price"; the agent then uses `explain-product` for one product and
  `get-skroutz-feed-rules` for a section.
- No write ability: filling product fields stays human-only (spec 005).

## Browser check
Not needed: there is no screen. The access level for the registration check is set by a person on
Digital Challenge → AI assistant and put back afterwards.

## Open questions
None left. The draft's six questions are answered below.

## Decisions (Theo, 2026-12-03)
1. `preview_products()` in the creator: yes (only added lines, the byte-for-byte rule of 006).
2. Manufacturer: Skroutz accepts `OEM`, so it is not an error. The manufacturer check is removed
   altogether (no `manufacturer_fallback`, no missing-manufacturer code); the ability checks EAN,
   image, category and price.
3. A missing image is always reported. The image size check (`image_link.min_size`) runs only with
   its own opt-in, `include_image_size` (default false), as code `image_too_small`; `include_invalid`
   covers the other invalid values and never turns the size check on. To keep the interface simple
   there is no field filter: every scan checks the four fields.
4. Published variations without a price are reported as `price` `missing`, `in_feed` false: yes.
5. Window limits accepted (`limit` up to 100, default 50; 500 items per call, disabled variations
   counted), with `too_large` lowered from 1000 to 500 variations (`MAX_VARIATIONS` 500, fallbacks
   400/300/250).
6. The same widened-query guard in the existing `preview_product()`, in task 1: yes. It closes
   F-UP-006-11.

## Follow-ups
Next: [F-UP-009-04]

Next spec: 010 `get-generation-stats` (needs Theo's yes on the write path, `docs/decisions.md` →
"Specs 006 to 009"), then 011 `list-setting-values`, each after the one before is merged.
