# Spec 006: Explain and preview a product's feed entry (AI read abilities)

Status: approved (Theo, 2026-11-30) · Size: M · Depends on: 005 (merged) · Branch: feature/006-explain-preview-product

Part 1 of 4 of the read-abilities series (plan and order in `docs/decisions.md` → "Specs 006 to 009").

## Goal
A support person or the client's AI assistant, at access level Read only, can ask about any product
or variation. "Why is it not in the Skroutz feed?" and "Why does it show this price or availability?"
come back with the reasons and where to fix each. "What will it look like in the XML?" comes back with
the entry exactly as the next generation will write it, without running a generation. The answers come
from the feed creator's own code, run for that one product. A hand-written copy of its rules could drift
from them; this cannot.

## Out of scope
- `list-setting-values`, `find-products-missing-data`, `get-generation-stats` (specs 007 to 009).
- Any write: product fields, settings (that is `update-setting`), starting a generation (Theo, spec 005).
- Feed types other than `skroutz`. The creator gets the feed type only to pass it to filters.
- Refactoring the creator (decided: never). WPML sites whose default language is not Greek work as in a
  generation (requirement 3), but they are not checked here: the local site has no WPML.
- WooCommerce log entries in `get-last-errors` (a follow-up of 005, still open).

## External API facts
- `WP_Ability::execute( $input = null )` checks the input and the permission, then runs the callback.
  Source: `wp-includes/abilities-api/class-wp-ability.php` line 1005 of the local core (WordPress
  7.2-RC3), read 2026-11-30. Registration as in spec 005 → External API facts.
- WooCommerce 11.3.1 (local), read 2026-11-30. `includes/data-stores/class-wc-product-data-store-cpt.php`:
  `include` becomes `post__in` (line 2308); `product_category_id` / `product_tag_id` become a `tax_query`
  by `term_id` with no `include_children` (lines 2389-2411), so the `true` default of
  `WP_Tax_Query` applies (`wp-includes/class-wp-tax-query.php` line 144); `visibility` `catalog` is
  `NOT IN exclude-from-catalog` (lines 2482-2500). `includes/class-wc-product-variable.php` lines 347-373:
  `get_available_variations()` skips a variation that does not exist, one that is out of stock while
  `woocommerce_hide_out_of_stock_items` is `yes`, and one that is not visible (disabled or no price;
  `class-wc-product-variation.php` line 669).
- `_prime_post_caches( $ids, $update_term_cache, $update_meta_cache )`, `get_ancestors()`: local core
  `wp-includes/post.php` line 8736 and `wp-includes/taxonomy.php` line 5163, read 2026-11-30.
- `wp_using_ext_object_cache()` (since 3.7.0, `wp-includes/load.php` line 815) and
  `wp_cache_supports( $feature )` (since 6.1.0, `wp-includes/cache.php` line 314). A drop-in that does
  not define `wp_cache_supports()` gets the fallback in `wp-includes/cache-compat.php` line 198. Local
  core, read 2026-11-30. On WordPress 6.0 the function does not exist, so the creator's
  `flush_runtime_cache()` falls back to `wp_cache_flush()`.
- WPML `wpml_switch_language` opens a language scope, and only `null` closes it:
  https://wpml.org/wpml-hook/wpml_switch_language/ (checked 2026-11-30). The creator switches with
  `SitePress::switch_lang( 'el', false )` instead. How to undo that switch is UNVERIFIED.
- RightPress `rp_wcdpd_request_is_product_feed`: UNVERIFIED (third party). The creator already uses it,
  and the preview uses it the same way.

## Requirements
Creator (`admin/class-dc-skroutz-feed-creator.php`)
1. The creator gains exactly one public method, `preview_product()`, with its docblock. No existing line
   changes: `git diff main -- admin/class-dc-skroutz-feed-creator.php` shows only added lines. The method:
   0. first checks the object cache. If `wp_using_ext_object_cache()` is true, and
      `function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_runtime' )` is false
      (WordPress before 6.1, or an object-cache drop-in without runtime flush), it returns `WP_Error`
      `dicha_skroutz_feed_preview_unavailable` (status 503). It then does none of the steps below and
      runs no query. The reason: the build ends with `flush_runtime_cache()`, which on such a site calls
      `wp_cache_flush()` and would empty the whole persistent Redis/Memcached cache on every call;
   a. empties `products_for_export` and `products_with_errors`, then calls `init_options()`,
      `init_data_helper()` and `setup_wc_attributes_list()`;
   b. adds a closure to `dicha_skroutz_feed_product_query_args` at priority `PHP_INT_MAX`. The closure
      sets `include` to `[ $product_id ]` when the args have no non-empty `include`, or when the id is
      in that list (compared as ints). Otherwise it sets `include` to `[ 0 ]`;
   c. sets `in_query` to whether `collect_products_for_export()` returns the id (compared as ints);
   d. only when `in_query` is true: adds `rp_wcdpd_request_is_product_feed` → `__return_true` as
      `run_generation()` does, then calls `build_product_export_data()`;
   e. removes both filters in a `finally`, so they are also removed when the build throws;
   f. returns `[ 'in_query' => bool, 'nodes' => products_for_export, 'errors' => products_with_errors ]`.
      The node arrays are exactly what `saveXML()` would receive, and the `WP_Error` values are left as
      they are;
   g. never takes the generation lock, never calls `saveXML()` or `write_logs()`, writes no option,
      file or log, and prints nothing.
2. The generation does not change. The feed generated on the local site equals
   `.git/dc-feed-baseline-skroutz.xml` except for the `<created_at>` line, both before and after preview
   calls (acceptance criteria).
3. A preview runs the same filters as a generation (all `dicha_skroutz_feed_*` of the creator and the
   data helper, and the WPML switch to `el`), for one product. On a WPML site whose default language is
   not Greek, the request stays switched to `el` after the call, as a generation does. For that reason,
   requirement 12 reads the product checks before it calls the preview.

Entry (`Dicha_Skroutz_Feed_Product_Entry`)
4. `for_product( int $product_id )` works as follows:
   - The id is not a `WC_Product`, or it is a variation without a parent: `WP_Error`
     `dicha_skroutz_feed_product_not_found`, status 404.
   - A variation is resolved to its parent: `product_id` is the id asked for, `parent_id` the parent.
   - The product (or the parent) is neither simple nor variable: `in_query` and `in_feed` false, no
     entries, and the creator is not called.
   - A variable product with more than `MAX_VARIATIONS` (1000) children (`get_children()`): `WP_Error`
     `dicha_skroutz_feed_product_too_large`, status 422, and the creator is not called.
   - Otherwise the children are primed with `_prime_post_caches( $chunk, true, true )`, in chunks of 200 (terms too, a few term queries less. The ~1 query per variation that remains is WooCommerce's own `WC_Data_Store_WP::read_meta()`, which reads `$wpdb` directly and cannot be primed; measured 1,126 queries at 1000 variations. F-UP-006-3, Theo 2026-12-01.)
     Then the images are primed the same way: the `_thumbnail_id` of each child (read from the primed
     meta, no query), plus the product's own `_thumbnail_id` and `_product_image_gallery` ids, unique
     and above 0. `wp_get_attachment_url()` then reads every image URL from the cache (no N+1). After
     that, `preview_product()` runs for the simple or parent id, on
     `new Dicha_Skroutz_Feed_Creator( 'skroutz' )` or on the creator given to the constructor. A
     `WP_Error` from it (`dicha_skroutz_feed_preview_unavailable`) is returned unchanged.
5. The result has `product_id`, `parent_id` (int or null), `type`, `name`, `in_query`, `in_feed`,
   `entries`, `skipped`, `truncated`, `feed_type` (`skroutz`), `computed_at` (ISO 8601 UTC) and
   `last_generation` (`dicha_skroutz_feed_last_run` as ISO 8601 UTC, or null).
   - Simple or variable product asked: `entries` is every node of the product.
   - Variation asked: `entries` is only the node whose `id` equals the variation id, or the node one of
     whose `variations[].variationid` does. `in_feed` is true when there is such a node.
   - `product_entries_count` (int) is the number of nodes of the whole product (the simple or parent
     id), counted before the variation filter and before the 50 cap. It is 0 when the creator was not
     called.
   - `skipped` is every error item of the product: `{ id, name, errors: [ { feed_code, code, message } ] }`.
     `code` and the English `message` come from the table in requirement 7. An unknown `feed_code` gets
     the code `node_error` and the `WP_Error`'s own message.
   - At most 50 entries, 200 variations per entry and 50 skipped items. `truncated` is true when any of
     these was cut.
6. `format_node( array $node )` (public static) writes a node as `xmlProcess()` writes it. Scalars become
   strings; the characters `\x00-\x08\x0B\x0C\x0E-\x1F\x7F` become spaces; values are trimmed; `''` is
   left out. `additional_imageurl` is a list of strings, treated the same way. `variations` is a list of
   variation arrays, treated the same way. The key order stays. `description` is cut to 1000 characters
   and then gets `description_truncated` true.
7. The reason codes, a contract (tested). The "Where" column is the kind of place to fix; a reason's
   `where` field is its URL string, or null:
   - `product`: `admin_url( 'post.php?post=<id>&action=edit' )` of the simple product, or of the parent
     for a variation (variations are edited inside the parent);
   - `settings`: `admin_url( 'admin.php?page=xml-feed-for-skroutz-for-woocommerce' )`;
   - `developer`: null, and the message names the filter.

   There is no separate kind field. In a reason, `code`, `feed_code`, `where` and `count` are a contract
   (tested). `message` and `fix` are free English text (not tested).

   | Code | When | Where |
   |---|---|---|
   | `type_not_supported` | neither simple nor variable | product |
   | `not_published` · `hidden_from_catalog` · `password_protected` · `virtual` · `downloadable` | product checks of requirement 8 | product |
   | `out_of_stock` | stock status `outofstock` | product |
   | `backorder_excluded` | `onbackorder` while "include backorders" is off; feed code `10-2` | settings |
   | `category_filter` · `tag_filter` | requirement 8 | settings |
   | `excluded_by_query_filter` | the query left it out, and every check of requirement 8 passes | developer (`dicha_skroutz_feed_product_query_args`) |
   | `excluded_by_product_filter` | in the query, but no node and no error item | developer (`dicha_skroutz_feed_exclude_product_from_xml`) |
   | `variation_out_of_stock` | feed code `10-1`, or variation check `variation_stock` | product |
   | `variation_excluded_by_filter` | feed code `10-4`, or check `variation_filter` | developer (`dicha_skroutz_feed_exclude_variation_from_xml`) |
   | `invalid_availability` · `availability_hidden` | feed codes `20` · `60` (value "hide from XML") | product, or settings when the value comes from the default setting |
   | `price_not_positive` · `no_image` · `no_category` | feed codes `30` · `40` · `50` | product |
   | `no_exportable_variations` · `all_size_variations_skipped` · `variation_data_error` | feed codes `80-1` · `80-2` · `80-3` | product |
   | `variation_disabled` · `variation_no_price` · `variation_any_size_or_color` | checks of requirement 9 | product |
   | `variation_not_located` | variation asked, parent in the feed, and none of the above | product |

Checks (`Dicha_Skroutz_Feed_Product_Checks`). These read the stored settings with `get_option()` and
the creator's defaults. The creator's verdict decides in or out; the checks only explain it.
8. `product_checks( WC_Product $product )` returns, in this order, `{ id, pass, detail }`. The `detail`
   names the value that decided (terms with name and id):
   - `type`: simple or variable.
   - `status`: publish.
   - `catalog_visibility`: `visible` or `catalog`.
   - `password`: none.
   - `virtual`: false.
   - `downloadable`: false.
   - `stock_status`: `instock`, or `onbackorder` too when `wc_string_to_bool( dicha_skroutz_feed_include_backorders )`.
   - `category_filter`: `dicha_skroutz_feed_filter_categories` is empty → pass. In include mode
     (`wc_string_to_bool( dicha_skroutz_incl_excl_mode_categories )`) it passes when one of the
     product's categories, or one of their ancestors (`get_ancestors()`), is selected. In exclude mode it
     fails in that case.
   - `tag_filter`: the same for tags, direct tags only.

   The `detail` of both filters names only the terms that decided: the product's terms and their
   ancestors that are also in the selection. It never names every selected term, so it makes at most
   one `get_term()` per term of the product, and the size of the selection does not matter (it is
   compared as an id list).

   A failing check maps to the code of requirement 7 that has the same name (`status` → `not_published`,
   `catalog_visibility` → `hidden_from_catalog`, `password` → `password_protected`, `type` →
   `type_not_supported`). A failing `stock_status` gives `backorder_excluded` when the stock status is
   `onbackorder` (which fails only while backorders are off), and `out_of_stock` for any other value
   (`outofstock` or a custom status).
9. `variation_checks( WC_Product_Variation $variation, WC_Product_Variable $parent )` returns:
   - `variation_status`: publish.
   - `variation_price`: not `''`.
   - `variation_stock`: in stock, or on backorder when backorders are included.
   - `variation_any_value`: no empty value for an attribute of the size or colour settings (`pa_`-prefixed).
   - `variation_filter`: `apply_filters( 'dicha_skroutz_feed_exclude_variation_from_xml', false, $variation, $parent, 'skroutz' )` is false.

   They map to `variation_disabled`, `variation_no_price`, `variation_out_of_stock`,
   `variation_any_size_or_color` and `variation_excluded_by_filter`.
10. `price( WC_Product $product )` returns `{ source, skroutz_price, global_markup, shop_price, computed }`.
    It follows the if-chain of `skroutz_get_price()` without its filter: `skroutz_price` (meta
    `dicha_skroutz_feed_price` > 0), then `global_markup`, then `shop_price`
    (`wc_get_price_including_tax()`). All amounts are strings from `wc_format_decimal( $x, 2, true )`, or
    null when not used.
11. `availability( WC_Product $product )` returns `{ source, value, text, hidden, valid }`. The source is
    `product`, then `parent`, then `default_setting`, as in `skroutz_get_availability()`. `text` comes
    from `Dicha_Skroutz_Feed_Availability::get_options()`, or is null. `hidden` is true for value `5`.

Explainer (`Dicha_Skroutz_Feed_Product_Explainer`)
12. `explain( int $product_id )` runs the checks (requirements 8 to 11) first and the entry
    (requirement 4) after them. A `WP_Error` from the entry (`product_not_found`, `product_too_large`,
    `preview_unavailable`) is returned unchanged. Otherwise it returns:
    - the entry's ids, `type`, `name`, `in_feed`, `last_generation`, and `edit_url`. `edit_url` is
      the `product` URL of requirement 7: the simple product's edit screen, or the parent's for a
      variation;
    - `verdict`: `in_feed`, `not_in_feed`, or `partly_in_feed` (a variable product asked, with entries and
      skipped items both);
    - `reasons` (at most 30) and `checks` (product checks, plus variation checks for a variation);
    - `price`: requirement 10, plus `feed_price` and `changed_by_filter`;
    - `availability`: requirement 11, plus `feed_availability`;
    - `feed_quantity`;
    - `changed_since_last_generation`: the `date_modified` of the product asked is after the last run.

    Sources: the product is `wc_get_product( $product_id )` (for a variation, the parent is
    `wc_get_product( $variation->get_parent_id() )`). The last run is
    `(int) get_option( 'dicha_skroutz_feed_last_run', 0 )`, a UTC Unix timestamp (`saveXML()` stores
    `current_time( 'timestamp', true )`); 0 means never, which gives `last_generation` null. The change
    time is `get_date_modified()->getTimestamp()`. `changed_since_last_generation` is true only when the
    last run is above 0, `get_date_modified()` is not null, and that timestamp is greater than the last
    run.

    `feed_*` are the values of the node asked for (for a variation in a size group, its `variations[]`
    item), or null. `changed_by_filter` is true when `feed_price` and `computed` both exist and differ:
    a filter or a pricing plugin changed the price.
13. `reasons` are `{ code, feed_code, message, fix, where, count }`, in this order. `count` is the number
    of skipped items, of the set the step uses, that carry the code (an item counts once); it is 1 for a
    reason that does not come from skipped items.
    1. Not in the query: the failing product checks. If none fails: `excluded_by_query_filter`. Stop
       here.
    2. In the query, with `product_entries_count` 0 and `skipped` empty: `excluded_by_product_filter`
       (this also holds for a variation asked). Stop here.
    3. The skipped items, every distinct code once, with `count`. For a product asked, all of the
       product's items. For a variation asked, the items keyed by its id. If there are none and
       `product_entries_count` is 0, all of the product's items instead, because then the whole product
       is out (for example `80-1`, keyed by the parent).
    4. A variation asked and not in the feed: its failing variation checks. If steps 3 and 4 gave nothing:
       `variation_not_located` (the parent has nodes, and none holds this variation).

    A product in the feed with nothing skipped has `reasons` `[]`.

Abilities
14. `Dicha_Skroutz_Feed_Product_Abilities::definitions()` returns `explain-product` and
    `preview-product-entry` in the template's custom shape:
    - level `read`, `readonly` true;
    - plain English `label` and `description` (the description says the values are computed now, and the
      file changes only at the next generation);
    - `input_schema` `{ product_id: integer, minimum 1 }`, required, `additionalProperties` false;
    - `output_schema` with the top-level fields of requirements 5 and 12;
    - `permission` `[ __CLASS__, 'can_read' ]`, which is `current_user_can( Dicha_Skroutz_Feed_Settings::CAPABILITY )`
      (`manage_options`);
    - `execute`: `explain()` / `preview()`, which call `absint()` on `product_id` and then the explainer
      or the entry.

    It reads no access level (DCP-020).
15. `Dicha_Skroutz_Feed_Abilities::custom_definitions()` returns `( new Dicha_Skroutz_Feed_Product_Abilities() )->definitions();`.
    It is the only change to the template file. Registration by level, the level check at call time and
    the 60-a-minute read limit stay the template's.
16. `load_dependencies()` `require_once`s the four new files after the abilities class.
17. `README.txt` changelog: "Feature: AI assistants with Read only access can explain why a product or
    variation is or is not in the feed (with its price and availability), and show its XML entry without
    generating the feed."
18. Docs (docs-writer, same PR):
    - `docs/support-agent.md`: the two abilities, the codes of requirement 7, "computed now", the cap
      of 1000 variations (or the lower value the measurement sets), and `preview_unavailable` (sites on
      WordPress 6.0 or with an old object-cache drop-in: update WordPress or the drop-in);
    - `docs/developer.md`: `preview_product()`, and that the filters also run during a preview;
    - `docs/user-guide.md`: one short Greek paragraph.

## Interfaces
- `admin/class-dc-skroutz-feed-creator.php` → `Dicha_Skroutz_Feed_Creator::preview_product( int $product_id )`.
  It has no return type declaration (PHP 7.4 has no union types); the docblock says
  `@return array|WP_Error`: the array of requirement 1f, or `dicha_skroutz_feed_preview_unavailable`
  (requirement 1, step 0).
- `includes/class-dc-skroutz-feed-product-entry.php` → `Dicha_Skroutz_Feed_Product_Entry`:
  `const MAX_VARIATIONS = 1000`, `__construct( ?Dicha_Skroutz_Feed_Creator $creator = null )`,
  `for_product( int $product_id )` (array or `WP_Error`),
  `public static format_node( array $node ): array`,
  `public static feed_code_reason( string $feed_code ): array` (`[ 'code' => ..., 'message' => ... ]`, requirement 7).
- `includes/class-dc-skroutz-feed-product-checks.php` → `Dicha_Skroutz_Feed_Product_Checks`:
  `product_checks( WC_Product $product ): array`,
  `variation_checks( WC_Product_Variation $variation, WC_Product_Variable $parent ): array`,
  `price( WC_Product $product ): array`, `availability( WC_Product $product ): array`.
- `includes/class-dc-skroutz-feed-product-explainer.php` → `Dicha_Skroutz_Feed_Product_Explainer`:
  `__construct( ?Dicha_Skroutz_Feed_Product_Entry $entry = null, ?Dicha_Skroutz_Feed_Product_Checks $checks = null )`,
  `explain( int $product_id )` (array or `WP_Error`).
- `includes/class-dc-skroutz-feed-product-abilities.php` → `Dicha_Skroutz_Feed_Product_Abilities`:
  `definitions(): array`, `public static can_read(): bool`, `explain( array $input )`,
  `preview( array $input )` (array or `WP_Error`).
- `includes/class-dc-skroutz-feed-abilities.php` → `custom_definitions()` body only.
- Abilities `xml-feed-for-skroutz-for-woocommerce/explain-product` and `/preview-product-entry`. Error codes
  `dicha_skroutz_feed_product_not_found` (404), `dicha_skroutz_feed_product_too_large` (422) and
  `dicha_skroutz_feed_preview_unavailable` (503). These are errors of the call, not reasons. Reason
  codes of requirement 7.
- `tests/manual/large-variable-product.php`: a WP-CLI `eval-file` fixture, local site only, with
  arguments `create` and `delete` (see Acceptance criteria). `tests/manual/measure-explain.php <id>` prints
  the queries, seconds and peak MB of one `explain()` call.
- `tests/manual/preview-matches-feed.php`: a WP-CLI `eval-file` QA script, not a unit test. It reads the
  generated feed, runs `for_product()` on every published simple or variable product (at most 500), and
  prints `OK <n>` or each difference. Every `<product>` and its fields must equal an entry, and every
  entry must be in the feed.
- No new option, table, hook or Action Scheduler action. Classes stay under 400 lines each.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: the query args carry `include` `[id]` (a third-party `include` without the id gives `[0]`); an id the query does not return gives `in_query` false, no nodes and no `wc_get_product()`; a simple product gives one node keyed by its id with the keys of `get_simple_product_data()`; price 0 gives an error item with code `30` and no node; no filter of the preview stays added, also after an exception; no lock query, no `update_option()`, no `wc_get_logger()`, no output; a second call on the same instance does not carry the first one's nodes; with `wp_using_ext_object_cache()` true and `wp_cache_supports( 'flush_runtime' )` false (or missing) it returns `dicha_skroutz_feed_preview_unavailable`, and `wc_get_products()`, `wp_cache_flush()` and `wp_cache_flush_runtime()` are never called; with an external cache that supports `flush_runtime` it builds as usual | `CreatorPreviewTest` (fake WooCommerce product classes in `tests/support/class-fake-wc-products.php`, loaded only when the real classes are missing) |
| 2 | logic: `format_node()` (control characters, trim, empty values left out, the image list, nested variations, 1000-character cut); a variation located by `id` and by `variationid`; `product_entries_count` counts every node of the product, before the variation filter and the cap; the caps and `truncated`; not found; 1001 children are refused without calling the creator; a grouped product skips the creator; the image ids of the children, the thumbnail and the gallery are primed in one batch per 200, unique and above 0; a `preview_unavailable` error of the creator is passed on unchanged; the feed-code table | `ProductEntryTest` |
| 3 | logic: each product check passing and failing; a category through an ancestor; exclude mode; with 2000 selected categories the `detail` names only the product's matching terms, and `get_term()` is never called for the others; backorders on and off; the variation checks; the three price sources (shop 10.00 with markup `12.5` → `11.25`); availability from product, parent and default; `5` hidden; an unknown value invalid | `ProductChecksTest` |
| 4 | logic: the order of requirement 13 with fake entry and checks; `excluded_by_query_filter`; `excluded_by_product_filter`; distinct codes with `count`; variation reasons: items keyed by its id, all of the product's items when `product_entries_count` is 0, `excluded_by_product_filter` for a variation, and `variation_not_located` only with `product_entries_count` above 0; `out_of_stock` vs `backorder_excluded`; `partly_in_feed`; `changed_by_filter`; `changed_since_last_generation` (false for last run 0 and for a null `get_date_modified()`); `where` URL or null per code, and `edit_url` of the parent for a variation; the entry's `WP_Error`s are passed on unchanged | `ProductExplainerTest` |
| 5 | security: `can_read()` is false without `manage_options`; at level `off` neither ability is registered; at `read` both are registered with level `read` and `readonly` true | `ProductAbilitiesTest` |

test-engineer: yes, for `CreatorPreviewTest` and `ProductExplainerTest` only, before task 1. The creator
method is the one place that could reach the generation, and the explanation is what support tells a
client about price and stock, so both get a check from a second writer. The implementer writes the other
three after the code. The strongest check of "equals the feed" is the QA script, which the implementer
runs on the local site.

## Acceptance criteria
Run on the local site from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). Restore
anything you change.
- [ ] `git diff main -- admin/class-dc-skroutz-feed-creator.php | grep '^-' | grep -v '^---'` prints
      nothing. The only diff in `includes/class-dc-skroutz-feed-abilities.php` is the body of
      `custom_definitions()`.
- [ ] Feed unchanged: run `php wp-cli dicha-skroutz-xml generate`, then
      `diff <(grep -v '<created_at>' wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/.git/dc-feed-baseline-skroutz.xml) <(grep -v '<created_at>' wp-content/uploads/dc-export-feeds/skroutz.xml)`.
      It prints nothing after task 1 and after task 5. If it differs, generate on `main` the same way to
      tell a data change from a code change, and report it. Never overwrite the baseline.
- [ ] After the checks below call the abilities on 370, 776, 787, 979, 980 and 50, the
      `dicha_skroutz_feed_last_run` value and `stat -c %Y` of the feed file are what they were before
      the calls, and the diff above still prints nothing.
- [ ] `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/preview-matches-feed.php`,
      run right after a generation, prints `OK 6`.
- [ ] The five test classes and `composer check` are green.
- [ ] At Off (set on the AI assistant page by a person),
      `php wp-cli --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/explain-product" ) );'`
      prints `NULL`. At Read only, both abilities exist, and `->execute( [ "product_id" => 370 ] )`
      returns an array.
- [ ] `explain-product` gives:
      - 370: `verdict` `in_feed`, `reasons` `[]`, and `price.feed_price` equal to its `<price_with_vat>` in the feed;
      - 979: `not_in_feed` with `virtual`;
      - 50: `backorder_excluded` with `where` `http://demo-wordpress.test/wp-admin/admin.php?page=xml-feed-for-skroutz-for-woocommerce`;
      - 980: `no_image` with `feed_code` `40`;
      - 743 (draft): `not_published` with `where` `http://demo-wordpress.test/wp-admin/post.php?post=743&action=edit`;
      - 787: `in_feed`.
- [ ] Measured cost, local site only, each command in its own fresh process (cold, no object cache).
      `tests/manual/measure-explain.php` reads `get_num_queries()`, `microtime( true )` and
      `memory_get_peak_usage( true )` around one `explain()` call:
      - `php wp-cli eval-file .../tests/manual/measure-explain.php 370` (simple): at most 60 queries
        and 0.5 s.
      - The 1000-variation fixture: at most 2,500 queries, 5 s and 64 MB peak (the peak includes the
        WordPress boot, as a request would).
        - Create it with `php wp-cli eval-file .../tests/manual/large-variable-product.php create`. That
          makes the published variable product "DC perf fixture" with 40 colours × 25 sizes, as terms
          with the slug prefix `dcperf-` in the attribute taxonomies of the first colour and first size
          setting. When such a taxonomy does not exist, the script creates it and remembers that.
        - Each of the 1000 variations has price 10, is in stock, and has its own image attachment. All
          the attachments point to one copy, `uploads/dc-perf-fixture.jpg`, of an existing image, so no
          original file is shared.
        - Every created post, term and attribute carries the meta `_dc_perf_fixture`.
        - Measure the fixture's parent id, then remove it with the same script's `delete`. That removes
          only what carries the marker: the product with its variations, the attachments with the
          copied file, the terms, and the attributes the script created. Check that
          `php wp-cli post list --post_type=product,product_variation,attachment --meta_key=_dc_perf_fixture --format=count`
          prints `0`.
      - If the 1000-variation run exceeds a limit, lower `MAX_VARIATIONS` to the largest of 750, 500 or
        250 that passes (`create <n>` makes n/25 colours). Record the measured numbers and the value in
        the PR, and in the Follow-ups for Theo.
- [ ] `preview-product-entry`:
      - 776 gives the entries `776-21` and `776-22`;
      - 786 gives only the entry of 784, whose `variations` hold 786;
      - 999999 gives `dicha_skroutz_feed_product_not_found`.

## Tasks
1. Creator preview method (requirements 1 to 3). Files: `admin/class-dc-skroutz-feed-creator.php`,
   `tests/support/class-fake-wc-products.php` (written by the test-engineer). Tests: `CreatorPreviewTest`.
   Then the feed diff check.
2. Product entry and the QA script (requirements 4 to 7, and 16 for this file). Files:
   `includes/class-dc-skroutz-feed-product-entry.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/manual/preview-matches-feed.php`, `tests/manual/large-variable-product.php`,
   `tests/manual/measure-explain.php` (that script needs the explainer, so it runs after task 4),
   `tests/unit/ProductEntryTest.php`. Tests: `ProductEntryTest`.
3. Product checks (requirements 8 to 11). Files: `includes/class-dc-skroutz-feed-product-checks.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/ProductChecksTest.php`. Tests: `ProductChecksTest`.
4. Explainer (requirements 12 and 13). Files: `includes/class-dc-skroutz-feed-product-explainer.php`,
   `includes/class-dc-skroutz-feed.php`. Tests: `ProductExplainerTest`. Then the measured-cost criterion;
   lower `MAX_VARIATIONS` here if it fails.
5. Abilities (requirements 14 to 17). The custom ability class follows the shape of
   `Dc_Custom_Availability_Min_Qty_Ability` (`Digital-Challenge/dc-custom-availability`,
   `includes/class-dc-custom-availability-min-qty-ability.php`), with DCP-020's rules for custom
   abilities. Files: `includes/class-dc-skroutz-feed-product-abilities.php`,
   `includes/class-dc-skroutz-feed-abilities.php`, `includes/class-dc-skroutz-feed.php`, `README.txt`,
   `tests/unit/ProductAbilitiesTest.php`. Tests: `ProductAbilitiesTest`. Then the acceptance criteria.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations (5 per product on average), 5,000 terms, shared hosting
without object cache, 128 MB and 30 s per web request.
- No ability scans the catalogue: each call works on one product. A variation is computed together with
  its parent, because the parent's groups decide its node. The QA script scans at most 500 products,
  and only on the local site.
- Simple product, `explain-product`: the checks use about 10 queries (product, terms, the
  `product_cat_children` option for ancestors). The preview runs two id queries bounded by `post__in`
  (at most one row each) plus the data helper's getters for one product, about 20 queries (category
  tree, attachment URLs from the primed image cache, tax rates, brand and attribute terms). Estimated
  under 50 queries; the measured limit is 60 queries and 0.5 s (acceptance criteria).
- Variable product with V children: one `get_children()`, then `ceil( V / 200 )` × 2 queries to prime
  the children (posts, meta), and `ceil( I / 200 )` × 2 to prime their I images (thumbnails of the
  children, the parent's thumbnail and gallery; requirement 4). Without the image priming,
  `wp_get_attachment_url()` would run about 2 queries per variation (about 2,000 at V = 1000), the one
  N+1 that `get_available_variations()` leaves. After that, each variation loads from the primed caches,
  and `get_term_by()` runs once per distinct attribute term (65 for the fixture). Estimate at V = 1000:
  10 + 10 priming queries plus a few hundred for terms, category tree and tax, well under the limit.
  These are estimates, not measurements: 2 to 5 ms a query on shared hosting makes even 1,000 queries
  2 to 5 s. The measured-cost criterion decides: at most 2,500 queries, 5 s and 64 MB peak at
  V = 1000 on the local fixture. If it fails, `MAX_VARIATIONS` goes down (750, 500 or 250), and the
  value goes to Theo. Over the cap the call is refused before any query of the build
  (`dicha_skroutz_feed_product_too_large`). For V = 5 (the average): under 0.5 s.
- Output is bounded: 50 entries, 200 variations per entry, 50 skipped items, 30 reasons, and
  descriptions of 1000 characters. About 100 KB at most.
- The creator's `flush_runtime_cache()` runs at the end of the build. On a site without a persistent
  object cache, or one whose cache supports `flush_runtime` (WordPress 6.1+), it empties only this
  request's runtime cache. The explainer has read its checks before that, so nothing is loaded twice.
  On a site with a persistent cache that cannot flush only the runtime (WordPress 6.0, an old
  drop-in), it would call `wp_cache_flush()` and empty the whole Redis/Memcached cache. So the preview
  refuses there before any query (`dicha_skroutz_feed_preview_unavailable`, requirement 1 step 0):
  zero cache flushes, at any call rate.
- Calls are bounded per user by the template: 60 reads a minute, so the worst case is 60 × 5 s (the
  measured limit), one after the other.
- Storefront and other admin requests: only four class files are loaded, with no hooks and no queries.
  Nothing is written.
- No external API (Skroutz and BestPrice fetch the file themselves), so there is no rate-limit
  arithmetic and no sync time. The generation itself does not change (one action, a deviation Theo
  accepted on 2026-11-30).

## Security notes
- New surface: two abilities over the Abilities API (REST `wp-abilities/v1`, the MCP adapter), only at
  access level Read only or above. Permission is `manage_options`
  (`Dicha_Skroutz_Feed_Settings::CAPABILITY`, the plugin page's capability, Theo's choice). The template
  checks the level again at call time and rate-limits to 60 reads a minute per user. REST
  authentication (cookie with nonce, or application passwords) is WordPress core's.
- Input: one integer, `minimum` 1 in the schema and `absint()` in `execute`. An id of any other post
  type gives `dicha_skroutz_feed_product_not_found`. Drafts and private products can be explained:
  someone with `manage_options` sees them anyway.
- Output: product data that the product screen shows to the same capability, edit URLs and settings
  values. No customer data and no secrets (the plugin has none). Nothing is written: no option, file,
  log or lock (requirement 1g, acceptance criteria). The only writes are the template's rate-limit
  transients.
- Heavy work is reachable only by `manage_options` above Off, capped at 1000 variations (or lower,
  after the measurement) and rate-limited. A call never empties a persistent object cache
  (requirement 1, step 0).
- Developer filters run once for the product in an ability request (requirement 3). A client filter with
  side effects would run then too (open question 2).
- Human-only, as before: product fields, the access level, starting a generation.

## AI abilities (MCP)
- Common five: no change. No new check in `get-status`, no new area in `get-last-errors`, no registry
  entry.
- Custom, both read only, level `read`, capability `manage_options`, annotations `readonly` and
  `idempotent`:
  - `explain-product`. Input `product_id` (product or variation). Output: requirement 12. Answers
    "why is X not in the feed, or in it with another price or availability", with what to fix and where.
  - `preview-product-entry`. Input `product_id`. Output: requirement 5. Answers "how will X look in the
    XML": the fields as the generation writes them, computed now.
- No write ability: per-product fields stay human-only (spec 005), and a generation never starts from an
  assistant.

## Browser check
Not needed: there is no screen. The access level for the registration check is set by a person on
Digital Challenge → AI assistant, because WP-CLI cannot raise it (spec 005 guard). Put it back to
Off at the end.

## Open questions
1. Cap of 1000 variations per product (over it the call is refused). Recommended: 1000, if the
   measured-cost criterion passes (at most 2,500 queries, 5 s and 64 MB); otherwise the largest of 750,
   500 or 250 that passes. The average is 5 per product. With no cap, a 5,000-variation product can time
   out the request.
2. Developer filters run during a preview, once per call and outside a generation. Recommended: accept,
   and document it in `docs/developer.md`. Only the same filters give the same values as the feed, and a
   feed filter with side effects is unlikely.
3. test-engineer for `CreatorPreviewTest` and `ProductExplainerTest` only. Recommended: yes (the reasons
   are under Tests).
4. Description in the preview cut at 1000 characters. Recommended: yes. Full descriptions can be tens of
   KB, and the assistant only needs to see what starts the field.

Answers (Theo, 2026-11-30): 1 yes, 1000 is enough (the measured-cost fallback still applies);
2 yes, the filters must run in a preview; 3 yes; 4 yes. Keep the spec as one (no 006a/006b split).

## Follow-ups
- (from 005, still open) WooCommerce log entries of the creator in `get-last-errors`.
- [F-UP-006-1] (performance review of the spec) The 1000-variation measurement covers only the
  size-grouping path. Add `create 1000 nosize` to `tests/manual/large-variable-product.php` to measure
  1000 one-variation groups (second attribute not a size) with the same limits.

Follow-ups Next: F-UP-006-12

Next: spec 007 (Skroutz feed rules: rules file, `get-skroutz-feed-rules`, objective warnings; `docs/decisions.md` → "Spec 007"), after this one is merged, in a new session from the updated `main`. Then 008 `list-setting-values`, 009 `find-products-missing-data`, 010 `get-generation-stats`.
