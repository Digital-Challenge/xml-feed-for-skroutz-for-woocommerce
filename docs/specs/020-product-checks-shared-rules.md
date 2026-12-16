# Spec 020: Product checks on the creator's own rules

Status: approved (Theo, 2026-12-15) · Size: M (part 2 of 5 of an L) · Depends on: none (`dev` at `1dcec45`) · Branch: chore/020-product-checks-shared-rules

Plan: `docs/decisions.md` → "Specs 019 to 023, removing duplicated code". 019 is merged (#27); 020 and 021 touch different
files and can be built at the same time; 022 waits for this spec (it uses `Dicha_Skroutz_Feed_Attributes`), 023 for 019 to 022.

References of the plan were checked on `189f0e0`; re-checked on `1dcec45` (#27 added 7 lines near the top of the creator,
#28 two more inside the variable branch):

| Plan (`189f0e0`) | Now (`1dcec45`) | What |
|---|---|---|
| `creator:429-431` | `creator:436-438` | size attributes of a product (`cats_with_no_vars_support`, filter) |
| `creator:479-497` | `creator:486-504` | the "Any" size/colour skip |
| `creator:675-727`, query at `:705`, `:708` | `creator:674-736`, query at `:714`, `:717` | `preview_product()` |
| `creator:1329` | `creator:1338-1343` | `prefix_attributes()` |
| `creator:1532` | `creator:1541-1551` | `setup_wc_attributes_list()` |
| `product-checks:282-295`, `data-helper:29`, `optional-fields-status:80`, `specifications:177`, `value-source:135` | unchanged | |
| (not in the plan) | `optional-fields-status:48` | a second `pa_` prefixing, unconditional (open question 2) |

## Goal
Nothing changes for the shop owner and nothing changes in the feed. The AI answers that explain a product
(`explain-product`) now apply exactly the rules the feed generation applies, because both run the same code: the settings
as the generation reads them (with the `dicha_skroutz_feed_custom_options` filter), the availability meta key as the
generation reads it, and one rule for "a variation with Any size or colour is left out". In the few cases where the two
copies had drifted, the explanation changes to match what the feed really does (listed in requirement 11 for approval).
Behind the screen, one small class holds the attribute rules (`pa_` prefix, original slugs, size attributes of a product,
the "Any" rule), and `preview_product()` runs the product query once instead of twice.

## Out of scope
- Any change of the feed XML, public hooks and their arguments, option names, meta keys, Greek feed values or Greek
  `WP_Error` messages (AGENTS.md → Repo-specific notes). The creator's behaviour wins every drift.
- The `'0'` value counted as "Any" by the creator (open question 3): kept here, the checks now report it.
- `Product_Checks::price()` keeps its own copy of the price rule (it returns the intermediate amounts the data helper does
  not). Its one drift, `(float)` on the Skroutz price meta where the data helper compares the raw meta, differs only for a
  non-numeric stored value; left for spec 023, which touches the meta reads of this file.
- The checks of the product query that a `dicha_skroutz_feed_product_query_args` filter could change (`type`, `status`,
  visibility, ...): the explainer already reports "excluded by a query filter" when no check fails.
- The `'pa_' . $row->attribute_name` lines that build a taxonomy from a WooCommerce attribute row
  (`settings-fields:450`, `specifications:72`): a WooCommerce attribute name never carries the prefix, so these stay; the
  attribute label list is spec 022.
- The literal meta keys in the feed code and the checks (spec 023).

## External API facts
None: no external service is called.

## Requirements
1. `includes/class-dc-skroutz-feed-attributes.php` holds `Dicha_Skroutz_Feed_Attributes` (static methods only, no state),
   loaded by one `require_once` in `Dicha_Skroutz_Feed::load_dependencies()` right after the `availability` line (88) and by
   `tests/bootstrap.php`.
2. `Attributes::prefix()` is the creator's `prefix_attributes()` unchanged: keys kept, an entry that is `empty()` returned
   as it is, `pa_` added only when the slug does not start with it. `init_options()` uses it for `manufacturer`, `color`,
   `size`, `title_attributes`; `Creator::prefix_attributes()` and `Product_Checks::prefixed_attributes()` are deleted.
3. `Attributes::taxonomy()` is the one prefixing of a single stored slug: `value-source:135`, the three calls of
   `Specifications::taxonomy()` (lines 59, 105, 166; the private method is deleted), `optional-fields-status:80` and
   `optional-fields-status:48`.
4. `Attributes::original_slugs()` is the creator's `setup_wc_attributes_list()` mapping; the creator fills
   `$wc_product_attributes_sanitized` from it once per generation and once per preview (as today), never per product.
5. `Attributes::size_attributes_for_product()` is `creator:436-438`: the size slugs of the settings, `[]` when the product
   is in a category of `cats_with_no_vars_support`, then the filter `dicha_skroutz_feed_size_vars_atts_for_product` with
   the same four arguments, cast to array. The creator calls it there.
6. `Attributes::any_size_or_color()` is the rule of `creator:486-504`: an attribute counts when its value is `empty()`
   (so `''` and `'0'`), after its key is mapped through `original_slugs()`, and when it is in the product's size attributes
   or in the colour attributes (non-strict `in_array()`, as today). The creator skips the variation when the result is not
   `[]`, exactly as its `continue 2` does today.
7. `Creator::feed_options()` returns the options of `init_options()`, after the filter `dicha_skroutz_feed_custom_options`.
8. `Data_Helper::availability_meta_key( $feed_type )` (static) applies `dicha_skroutz_feed_availability_meta_key` with the
   same arguments as `data-helper:29`, which now calls it. `admin/class-dc-skroutz-feed-data-helper.php` is also loaded by
   `load_dependencies()` (one line, right before the creator's): the checks run before any preview loads it.
9. `Product_Checks` takes the options and the feed type in its constructor and calls no `get_option()`:
   `include_backorders`, `selected_cats`, `cats_incl_mode`, `selected_tags`, `tags_incl_mode`, `global_markup`,
   `xml_availability`, `size`, `color`, `cats_with_no_vars_support` come from the options (a missing key reads as the
   empty value of today's `get_option()` default). It reads the availability meta through
   `Data_Helper::availability_meta_key( $feed_type )`, passes its feed type to
   `dicha_skroutz_feed_exclude_variation_from_xml` (no literal `'skroutz'`), and builds `variation_any_value` from
   `get_variation_attributes( false )`, `size_attributes_for_product( $parent_product, ... )`, the colour option,
   `original_slugs()` and `any_size_or_color()`; the `original_slugs()` map is computed once per instance (constructor
   or a lazily filled private property), never per call of `variation_checks()`. The constant `AVAILABILITY_META_KEY` is deleted (used only inside the
   class). Check ids, their order, the keys of `detail` and the shapes of `price()` and `availability()` do not change.
10. `Product_Explainer`, without injected checks, uses `Product_Checks::for_feed( 'skroutz' )` (the feed type of its entry,
    `Product_Entry` builds `new Dicha_Skroutz_Feed_Creator( 'skroutz' )`), built in its constructor as today.
11. Intended changes of the checks, not of the feed (Theo approves them, open question 1); in every other case the answers
    are equal to today's:
    - C1: a site that filters `dicha_skroutz_feed_availability_meta_key`: `availability` (`source`, `value`, `text`,
      `hidden`, `valid`) reads the filtered key, as the feed; today it read `dicha_skroutz_feed_custom_availability`.
    - C2: `variation_any_value` follows the feed: (a) a size or colour attribute with a non-Latin slug (e.g. Greek, no
      transliteration plugin) and value "Any" now fails the check and is listed by its settings slug (`pa_μέγεθος`); today
      it passed; (b) a parent in a category of `dicha_skroutz_feed_cats_with_no_variations_support`, or a size list changed
      by `dicha_skroutz_feed_size_vars_atts_for_product`, no longer fails on an "Any" size the feed keeps; (c) a size or
      colour value `0` now fails the check, as the feed leaves that variation out (open question 3). The `reasons` of
      `explain-product` follow (`variation_any_size_or_color` appears or goes away accordingly).
    - C3: a site that filters `dicha_skroutz_feed_custom_options`: `stock_status`, `category_filter`, `tag_filter`, the
      `global_markup` of `price` and the default of `availability` use the filtered values, as the feed.
    - C4: `dicha_skroutz_feed_exclude_variation_from_xml` receives the explainer's feed type; it is `'skroutz'`, so a
      callback sees the same arguments as today.
    - C5: empty entries of the size and colour settings stay in the list (no visible effect: an attribute key is never
      empty).
    - C6: `get-status` → optional fields: an attribute stored with its `pa_` prefix (possible through
      `update-setting`) is no longer reported as "does not exist" when the feed reads it; one stored without the prefix
      is checked as today.
12. `preview_product( $product_id )` returns `preview_products( [ $product_id ] )` reshaped: `in_query` true when the id is
    in its `in_query`, `nodes` and `errors` unchanged, a `WP_Error` passed through unchanged. The product query runs once
    (today twice, `creator:714` and `:717`). An id below 1 now runs no query (result `in_query` false, no nodes, no errors,
    as today's result).
13. The feed scenario suite (`tests/feed/run.php`, spec 018) exits 0 with the same totals as at the merge base, and
    `composer test` is green. Its scenarios `variable/any-size`, `variable/any-colour`, `variable/all-any-size`,
    `variable/all-any-colour`, `variable/any-material`, `variable/any-colour-greek-slugs`, `variable/greeklish-slugs`,
    `hooks/cats-with-no-variations-support` and `hooks/size-vars-atts-for-product` guard requirements 2 and 4 to 6.

## Interfaces
`includes/class-dc-skroutz-feed-attributes.php` → `Dicha_Skroutz_Feed_Attributes` (aim under 150 lines):
- `public static function prefix( array $slugs ): array`. `[ 0 => 'size', 1 => '', 2 => 'pa_color' ]` →
  `[ 0 => 'pa_size', 1 => '', 2 => 'pa_color' ]`.
- `public static function taxonomy( string $slug ): string`. `'season'` → `'pa_season'`, `'pa_season'` → `'pa_season'`.
- `public static function original_slugs(): array`, `@return array<string, string>`, from the global
  `$wc_product_attributes` (entries without `attribute_id` or below 1 skipped; a missing global gives `[]`):
  ```
  { "pa_%ce%bc%ce%ad%ce%b3%ce%b5%ce%b8%ce%bf%cf%82": "pa_μέγεθος", "pa_color": "pa_color" }
  ```
  key: `'pa_' . sanitize_title( attribute_name )`, the form of a variation's attribute key (with a transliteration plugin,
  e.g. `pa_megethos`); value: the taxonomy as WooCommerce registers it, the form the settings store.
- `public static function size_attributes_for_product( WC_Product $product, array $options, string $feed_type ): array`,
  `@return string[]`, e.g. `[ "pa_size" ]`: the prefixed size slugs that make size variations for this product; `[]` when
  none is set, when a category of the product is in `$options['cats_with_no_vars_support']`, or when the filter says so.
  Reads `$options['size']` and `$options['cats_with_no_vars_support']`.
- `public static function any_size_or_color( array $variation_attributes, array $size_attributes, array $color_attributes, array $original_slugs ): array`,
  `@return string[]`. Input `$variation_attributes` as `get_variation_attributes( false )` gives it (key without
  `attribute_` => value). `{ "pa_%ce%bc...": "", "pa_color": "red", "pa_material": "" }` with sizes `[ "pa_μέγεθος" ]`,
  colours `[ "pa_color" ]` → `[ "pa_μέγεθος" ]`: the mapped slugs of the size or colour attributes whose value is `empty()`,
  in the variation's order; `[]` when the variation has a value for each of them.

`admin/class-dc-skroutz-feed-creator.php` → `Dicha_Skroutz_Feed_Creator`:
- New `public function feed_options(): array` (runs `init_options()`, returns `$this->options`):
  ```
  { "manufacturer": ["pa_brand"], "color": ["pa_color"], "size": ["pa_size"], "title_attributes": [],
    "xml_availability": "1", "include_backorders": "yes", "description": "short", "global_markup": "",
    "flat_rate": "", "flat_rate_free": "", "selected_cats": ["12"], "selected_tags": [], "cats_incl_mode": "yes",
    "tags_incl_mode": "", "cats_with_no_vars_support": [], "optional_fields": { "season": { "source": "", ... } },
    "specifications": ["pa_material"] }
  ```
  The keys and values of `init_options()` today, after `dicha_skroutz_feed_custom_options` (a filter may add, drop or
  change any key): the four attribute lists prefixed by `Attributes::prefix()`; `xml_availability` the default
  availability key (`''` when never saved); `include_backorders`, `cats_incl_mode`, `tags_incl_mode` `'yes'` or `''`/
  `false` when off; `selected_cats` / `selected_tags` term ids as stored, `[]` when no filter; `global_markup` a percent as
  text, `''` when none; `flat_rate`, `flat_rate_free`, `description` as stored; `cats_with_no_vars_support` term ids from
  its filter; `optional_fields` `Optional_Fields::stored_configs()`; `specifications` `Specifications::stored_slugs()`.
- `preview_product( int $product_id )`: signature, docblock and return shape unchanged (requirement 12).
- Deleted: private `prefix_attributes()`. `setup_wc_attributes_list()` stays (private) and fills its property from
  `Attributes::original_slugs()`.

`admin/class-dc-skroutz-feed-data-helper.php` → new `public static function availability_meta_key( string $feed_type ): string`
(`'dicha_skroutz_feed_custom_availability'` unless filtered).

`includes/class-dc-skroutz-feed-product-checks.php` → `Dicha_Skroutz_Feed_Product_Checks`:
- `public function __construct( array $options, string $feed_type )` (the options of `Creator::feed_options()`).
- `public static function for_feed( string $feed_type ): self` = `new self( ( new Dicha_Skroutz_Feed_Creator( $feed_type ) )->feed_options(), $feed_type )`.
- `product_checks()`, `variation_checks()`, `price()`, `availability()`: signatures and return shapes unchanged. Only
  the content of `variation_any_value.detail.attributes` follows C2:
  ```
  { "id": "variation_any_value", "pass": false, "detail": { "attributes": [ "pa_μέγεθος" ] } }
  ```
  `attributes`: the settings slugs of the size or colour attributes the variation leaves on "Any", `[]` when it passes.
- Deleted: `AVAILABILITY_META_KEY`, private `prefixed_attributes()`.

`includes/class-dc-skroutz-feed-product-explainer.php` → constructor signature unchanged; the default checks per
requirement 10. `Specifications`, `Value_Source`, `Optional_Fields_Status`: no public change.

No new option, table, hook, Action Scheduler action, setting or screen text. The filters
`dicha_skroutz_feed_custom_options`, `dicha_skroutz_feed_cats_with_no_variations_support`,
`dicha_skroutz_feed_size_vars_atts_for_product` and `dicha_skroutz_feed_availability_meta_key` keep their arguments;
during `explain-product` they now run once more each, in the same request in which the preview already runs them.

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | logic, regression | `AttributesTest` (new); `OptionalFieldsTest` (one regression); `CreatorPreviewTest`, `SpecificationsTest`, `ValueSourceTest` unchanged, must stay green |
| 2 | regression | `ProductChecksTest`; `ProductExplainerTest`, `DataHelperTest` unchanged, must stay green |
| 3 | regression | `CreatorPreviewTest` |

- `AttributesTest`, `logic` (the rules decide which variations reach Skroutz): `prefix()` keeps keys and empty entries
  and never doubles `pa_`; `original_slugs()` maps a Greek attribute and skips `attribute_id` 0; `size_attributes_for_product()`
  gives `[]` for a product in a no-variations category and passes the four arguments to its filter, whose answer wins;
  `any_size_or_color()` counts `''` and `'0'`, maps a Greek key, ignores an empty non-size/colour attribute and returns
  `[]` when all have values.
- `OptionalFieldsTest`, `regression` (C6): `Optional_Fields_Status::check()` with `attribute` `pa_season` reports no problem
  when `taxonomy_exists( 'pa_season' )`; with `season` as today.
- `ProductChecksTest`: `checks()` builds `new Dicha_Skroutz_Feed_Product_Checks( $options, 'skroutz' )` with the creator's
  option keys instead of stubbing `get_option()`; variation fixtures use keys without `attribute_` (the fake ignores the
  argument of `get_variation_attributes()`); requires the data helper file. Assertions of the existing tests unchanged.
  New `regression`, one per drift: C1 (a filtered meta key is read), C2a (Greek "Any" fails), C2b (no-variations category
  and size filter pass), C2c (`'0'` fails), C3 (through `for_feed()`, a `dicha_skroutz_feed_custom_options` filter that
  turns `include_backorders` on makes an `onbackorder` product pass `stock_status`), C4 (the exclude filter receives the
  constructor's feed type). C5 has no observable effect in the checks; `AttributesTest` covers `prefix()`.
- `CreatorPreviewTest`, task 3, `regression`: `preview_product( 7 )` calls `wc_get_products` exactly once (the call count is
  the requirement); every existing `preview_product()` test stays green unchanged.

test-engineer: no. Nothing new is computed: the creator's rules move unchanged (the feed suite proves the output) and the
checks adopt them; the implementer writes the regression tests after the code.

## Acceptance criteria
- [ ] Req. 1 to 3: `git grep -nE "'pa_'" -- admin includes` lists only `class-dc-skroutz-feed-attributes.php`,
      `settings-fields.php:450` and `specifications.php:72` (grep,
      code-reviewer); `AttributesTest`, `OptionalFieldsTest`.
- [ ] Req. 4 to 6: `AttributesTest`; feed suite (req. 13).
- [ ] Req. 7 to 10: `git grep -n "get_option\|'skroutz'" includes/class-dc-skroutz-feed-product-checks.php` finds nothing;
      `ProductChecksTest`, `ProductExplainerTest` green.
- [ ] Req. 11: `ProductChecksTest` regressions C1 to C4; `OptionalFieldsTest` (C6).
- [ ] Req. 12: `CreatorPreviewTest`.
- [ ] Req. 13: manual QA steps 1 and 3; `composer test`.

## Tasks
1. **One class for the attribute rules** (req. 1 to 6). Create `Dicha_Skroutz_Feed_Attributes`; the creator's
   `init_options()`, `setup_wc_attributes_list()`, the size rule (436-438) and the "Any" loop (486-504) call it; delete
   `prefix_attributes()`. `Value_Source`, `Specifications`, `Optional_Fields_Status` use `taxonomy()`. One `require_once`
   in `load_dependencies()` after line 88 (touch no other line: 021 adds lines there) and one in `tests/bootstrap.php`.
   Files: `includes/class-dc-skroutz-feed-attributes.php` (new), `admin/class-dc-skroutz-feed-creator.php`,
   `includes/fields/class-dc-skroutz-feed-value-source.php`, `includes/fields/class-dc-skroutz-feed-specifications.php`,
   `includes/fields/class-dc-skroutz-feed-optional-fields-status.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/bootstrap.php`, `tests/unit/AttributesTest.php`, `tests/unit/OptionalFieldsTest.php`. Tests: `AttributesTest`,
   `OptionalFieldsTest`, `CreatorPreviewTest`, `SpecificationsTest`, `ValueSourceTest`.
2. **Checks on the creator's options** (req. 7 to 11). `Creator::feed_options()`, `Data_Helper::availability_meta_key()`
   (the constructor calls it; the data helper `require_once` before the creator's line in `load_dependencies()`),
   `Product_Checks` constructor, `for_feed()` and reads per requirement 9, the explainer's default checks. Files:
   `admin/class-dc-skroutz-feed-creator.php`, `admin/class-dc-skroutz-feed-data-helper.php`,
   `includes/class-dc-skroutz-feed-product-checks.php`, `includes/class-dc-skroutz-feed-product-explainer.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/ProductChecksTest.php`. Tests: `ProductChecksTest`,
   `ProductExplainerTest`, `DataHelperTest`.
3. **One query per product preview** (req. 12). `preview_product()` wraps `preview_products()`. Files:
   `admin/class-dc-skroutz-feed-creator.php`, `tests/unit/CreatorPreviewTest.php`. Tests: `CreatorPreviewTest`.

Docs (docs-writer, same PR): `docs/developer.md` lines 35 (Product_Checks takes the creator's options), 158-159 and
185-186 (`preview_product()` wraps `preview_products()`, one query), a row for `Dicha_Skroutz_Feed_Attributes`;
`docs/support-agent.md` line 640 (`variation_any_size_or_color` now follows the feed: Greek slugs, value `0`,
no-variations categories) and the optional-fields check of `get-status`; `docs/user-guide.md` unchanged.
`docs/decisions.md`: the answers to the open questions.

## WooCommerce compatibility
- HPOS: no order is touched.
- Block checkout: not affected (feed generation and AI answers only); the declarations stay as they are.

## Performance budget
Scale: catalog — the code runs inside the feed generation loop (per variable product and per variation) and in the
preview that `find-products-missing-data` and `explain-product` use.
- Target: 50.000 products, 250.000 variations, 5.000 terms, 300 attribute taxonomies; shared hosting without object cache.
- 300 attribute taxonomies → a map of 300 entries, 300 `sanitize_title()` calls per generation, per preview and per
  `Product_Checks` instance; `original_slugs()` is never called inside the product or variation loop (the creator passes
  its `$wc_product_attributes_sanitized` property to `any_size_or_color()`).
- Generation: no new query, hook fire or loop. Per variable product one `size_attributes_for_product()` (one
  `array_intersect` of its category ids, one filter call: as today). Per variation one `any_size_or_color()` over its own
  attributes (a handful) with `isset` lookups in the map and `in_array` over the size and colour settings (a few slugs):
  as today. `original_slugs()` runs once per generation or preview (requirement 4), not per item. 250.000 extra static
  calls cost milliseconds; memory unchanged (one map of the attribute taxonomies, as today).
- Preview: `preview_product()` runs `wc_get_products()` once instead of twice: one product query fewer per
  `explain-product` and `preview-product-entry` call. `preview_products()` (the scan) unchanged.
- Checks: per `explain-product` call one `feed_options()` (about 20 `get_option()` reads, served by the options cache)
  and one `original_slugs()`; nothing per term or per variation beyond today's.
- No table, meta lookup, scheduled action, external call or storefront code. Full generation time unchanged: no API, no
  rate limit. No measurement task: no query or loop is added; the suite (req. 13) proves the output is the same.

## Security notes
No new entry point, form, AJAX action, route, cron job or secret. The static helpers read stored settings and the
global attribute list, never a request. `explain-product` and `preview-product-entry` keep their level (`read`),
capability and rate limit; `get-status` unchanged apart from C6.

## AI abilities (MCP)
No new ability, check, area or registry entry; every input and output schema is unchanged. `explain-product` answers
change only in the cases of requirement 11 (C1 to C5), and the optional-fields check of `get-status` (C6).
`preview-product-entry` and `find-products-missing-data` answers are unchanged (the feed does not change).

## Browser check
Not needed: no screen changes (kickoff, Theo 2026-12-15: browser steps go to the manual QA list). Manual QA, on the
local site from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed (AGENTS.md → Feed
scenario suite). Products: simple 370 "Eames Plastic Side Chair", variable 784 with variations 785, 786, 787 (checked
2026-12-15). No AI access level needed.
1. (merge base) Plugin folder clean, at `git merge-base HEAD origin/dev` (`git checkout --detach <that commit>`): run
   `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down the totals
   and the exit code (0 expected). Then
   `php wp-cli eval 'echo wp_json_encode( ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 786 ) );' > "$TEMP/explain-786-before.json"`
   and the same for 370 into `explain-370-before.json`. Back to the branch: `git checkout chore/020-product-checks-shared-rules`.
2. On the branch, the two `explain` commands into `explain-786-after.json` and `explain-370-after.json`: each equal to its
   "before" file, except `changed_since_last_generation` and `last_generation` if a generation ran in between (the local
   site has none of the cases C1 to C6).
3. On the branch, the suite again: exit 0 and the same totals as step 1. Write both results in the PR. Delete the four
   JSON files.

## Open questions
1. Approve the changes C1 to C5 of requirement 11 (the explanation follows the feed where the copies drifted)?
   Recommended: yes. The explainer exists to explain the creator's verdict; every case is one where today's answer
   contradicts what the feed does. Rejecting one keeps a drifted copy, which this spec exists to remove.
   **Answer (Theo, 2026-12-15): yes, C1 to C5 approved.**
2. `optional-fields-status:48` (not in the plan) prefixes `pa_` without checking, while the feed (`value-source:135`) checks:
   an attribute stored as `pa_season` (possible through `update-setting`) is read by the feed but reported as missing by
   `get-status`. Use `Attributes::taxonomy()` there too (C6)? Recommended: yes, same reason as Q1; one line. Only
   requirement 3's mention of line 48, C6, the `OptionalFieldsTest` regression and the Q2 notes depend on it.
   **Answer (Theo, 2026-12-15): yes, line 48 uses `Attributes::taxonomy()` (C6 approved).**
3. The creator counts an attribute value `0` as "Any" (`empty()`), so a variation whose size or colour term has the slug
   `0` (e.g. a size "0") is left out of the feed. This spec keeps it (no feed change) and the checks now report it.
   Recommended: decide a separate `fix:` after 020 (`'' ===` in `any_size_or_color()`, a feed change, with a suite
   scenario), or accept it as is. Nothing in this spec depends on the answer.
   **Answer (Theo, 2026-12-15): as recommended: 020 keeps the creator's behaviour; whether to make a separate `fix:` is
   left to Theo as [F-UP-020-01].** Theo, later the same day: no `fix:`, the value `0` stays counted as "Any",
   because a size or colour slug `0` is not a likely case (recorded in docs/decisions.md).

## Follow-ups

None open.

Next: [F-UP-020-04]
