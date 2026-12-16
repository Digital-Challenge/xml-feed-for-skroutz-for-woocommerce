# Spec 022: One brand map, one attribute label list, one renderer per settings field type

Status: approved (Theo, 2026-12-15) · Size: M (part 4 of 5 of an L) · Depends on: 020 (#30, `Dicha_Skroutz_Feed_Attributes`), merged; `dev` at `57dc366` (019 #27, 020 #30, 021 #31 merged) · Branch: chore/022-shared-fields

Plan: `docs/decisions.md` → "Specs 019 to 023, removing duplicated code" (row 022, bullet "022.", item B6).
023 also edits `admin/class-dc-skroutz-feed-data-helper.php`: build 023 after this spec is merged (see "Notes for spec 023").

The plan's references were checked on `189f0e0`; re-checked on `57dc366`. Unchanged: `settings-fields:70-81, 225-236,
331-365, 371-405, 440`, `setting-values:62-66, 395-412`, `optional-fields-form:273-283`, `specifications:69-74`,
`value-source:195-220`. Moved by spec 020 (+12 lines in data-helper): the brand checks of the title `data-helper:125-136`
(plan 113-124) and of the manufacturer `:476-487` (plan 464-475), the three brand getters `:512-565` (plan 500-553), the
colour lookup `:697-701` inside the loop `:686-706` (plan 669-697), the size lookup `:766-770` inside `:755-775` (plan
738-766); the term reader of `specifications` is `:200-209` (plan 209-220). Not in the plan, found now and in scope: the
"Attributes in product name" select (`settings-fields:218-264`) is the same select as the manufacturer one, with its own
brand group label; the form lists the brands Perfect Brands, YITH, WooCommerce while the feed appends them to the title in
the order WooCommerce, YITH, Perfect Brands (requirement 3); the two include/exclude selects carry an inline style
(`settings-fields:340, 380`).

## Goal
Nothing changes for the shop owner, in the feed or on the settings page. Behind the screen, the three brand taxonomies
live in one table instead of four copies, the product attribute labels are read by one method instead of four, the
settings page prints its four attribute selects and its two category/tag filters through one renderer each, the feed
looks up a variation's colour and size name in one place, and one reader gives the term names of a product attribute
to the optional fields and the Skroutz specifications.

## Out of scope
- Any change of the feed XML, public hooks and their arguments, option names, meta keys, Greek feed values, Greek
  `WP_Error` messages, or the settings form's field names, ids, option values and stored values.
- The settings sanitizers (`admin/class-dc-skroutz-feed-settings.php`) and the registry descriptions.
- The creator's own lookup of a variation's term (`creator:503-523`, the group id): a different rule (it keeps the term
  object), not a copy.
- The plugin `dc-feed-google-meta` holds a ported copy of the same brand code: another repo, not touched.
- AJAX search for the long term selects (a known deviation, `docs/developer.md` line 119).

## External API facts
- YITH WooCommerce Brands Add-On: "Set other product taxonomies available as "brands" (i.e. categories, tags, and
  attributes)", listed as a premium feature; current version 2.47.0. Source: https://wordpress.org/plugins/yith-woocommerce-brands-add-on/
  (checked 2026-12-15).
- The static property `YITH_WCBR::$brands_taxonomy` and its default value `yith_product_brand`: UNVERIFIED (no public
  documentation found on 2026-12-15; the feed has read it at `data-helper:558` since before this spec).
- No other external service is called.

## Requirements
1. **One brand table.** New static class `Dicha_Skroutz_Feed_Brands` (`includes/class-dc-skroutz-feed-brands.php`),
   loaded by one `require_once` right after the attributes line (91) of `Dicha_Skroutz_Feed::load_dependencies()` and by
   `tests/bootstrap.php`. Its constant `TAXONOMIES` is the only place that names the three stored values `pwb-brand`,
   `yith_product_brand`, `woo__product_brand`, their taxonomies and their names, in the form's order (Perfect Brands,
   YITH, WooCommerce). The stored values never change. Deleted: `Setting_Values::BRAND_TAXONOMIES`, the brand blocks of
   `settings-fields:70-81, 225-236`, `Data_Helper::get_wc_brands_native()`, `get_perfect_brands_terms()`,
   `get_yith_brands_terms()` (private). `Setting_Values::BRAND_TAXONOMIES` is public but has no caller outside the class
   (grep of the local site's `plugins`, `themes`, `mu-plugins`, 2026-12-15).
2. **YITH taxonomy, one rule.** `Brands::taxonomy( 'yith_product_brand' )` is `YITH_WCBR::$brands_taxonomy` when
   `class_exists( 'YITH_WCBR', false )`, else `null`; `pwb-brand` → `pwb-brand`, `woo__product_brand` → `product_brand`,
   any other value → `null`. `Brands::choices()` offers a brand when its `taxonomy()` is not `null` and is registered for
   `product` (`get_object_taxonomies( 'product' )`); the settings form and `list-setting-values` use it (Q1 = yes).
3. **Feed reads brands through `Brands::terms()`.** `skroutz_get_manufacturer()` keeps the first non-empty value in the
   order of the setting: a brand value gives its term names joined with `, `, any other value `get_attribute()`, nothing
   gives `OEM`. `skroutz_get_name()` appends the terms of every selected brand after the product attributes in the order
   WooCommerce Brands, YITH, Perfect Brands (today's order, `data-helper:125-136`), whatever the order of the setting: it
   walks `array_reverse( Brands::TAXONOMIES, true )` with a one-line comment on why, and keeps the same keys in
   `$terms_to_add` (the stored values, as today). A brand value matches
   only in the feed's prefixed form (`pa_woo__product_brand`, as `Attributes::prefix()` leaves it), as today.
4. **One attribute label list.** `Dicha_Skroutz_Feed_Attributes::labels()` is the only caller of
   `wc_get_attribute_taxonomies()` in `admin/` and `includes/` (the readers `settings-fields:440`,
   `setting-values:397-400`, `optional-fields-form:273-283`, `specifications:69-74` switch to it). It skips a row that is
   not an object or lacks `attribute_name` / `attribute_label`, and keeps no cache of its own (WooCommerce caches the
   query; each caller reads it once per object, as today). Labels are decoded with `wp_specialchars_decode( ...,
   ENT_QUOTES )` and escaped at output (Q2 = yes).
5. **One attribute term-name reader.** `Attributes::term_names( $product_id, $taxonomy )` reads
   `wc_get_object_terms( $product_id, $taxonomy )` (the object term cache) and returns slug => decoded name in the order
   WooCommerce returns. `Value_Source::read_attribute()` joins its values with `, `; `Specifications::values()` takes the
   values as `$names` and the map as `$terms` (variation attributes of a variable product only). Same values, same order.
6. **One variation colour/size lookup.** A private `Data_Helper::variation_attribute_values()` holds the loop and the
   Greek-slug lookup (`taxonomy_exists()` twice, `get_term_by( 'slug', ... )`, the name or else the value, `empty()`
   values dropped) of `:686-706` and `:755-775`; `skroutz_get_color()` joins its result with `/`, `skroutz_get_size()` joins
   `array_unique()` of it with `/`, as today.
7. **One renderer per settings field type.** `Settings_Fields::print_attribute_select()` prints the four attribute
   selects (manufacturer and "Attributes in product name" with a brand group, labelled "Other brand taxonomies:" and
   "Other taxonomies:"; colour and size without); `print_term_filter()` prints the categories and tags filters (mode
   select, term select, the missing selected terms, the description). The six `*_callback()` methods keep their names
   (the settings class builds them from the option name, `settings:410`) and only call the renderers and print their own
   description. Same `id`, `name`, option values, option order, selected states, CSS classes and translatable strings
   (the `.pot` msgids stay the same). `prepare_attributes_list()` (public, no caller outside the class: grep of the local
   site, 2026-12-15; `dc-feed-google-meta` has its own method of that name) is replaced by a private memo.
8. **No inline style.** The two mode selects lose `style="vertical-align:top;"` and get the class
   `dicha-skroutz-incl-excl-mode`; `admin/css/dc-skroutz-feed-admin.css` (enqueued on the settings page,
   `admin:67`) gets `.wp-core-ui select.dicha-skroutz-incl-excl-mode { vertical-align: top; }` (specificity above core's
   `.wp-core-ui select`, which sets `middle`). The page looks the same.
9. **Pure refactor.** The feed scenario suite exits 0 with the same totals as at the merge base (115 passed / 0 failed on
   `dev` at `57dc366`); `composer test`, `composer analyse` and `composer lint:security -- <changed PHP files>` are green.

## Interfaces
`includes/class-dc-skroutz-feed-brands.php` → `Dicha_Skroutz_Feed_Brands` (static, no state):
- `const TAXONOMIES = [ 'pwb-brand' => [ 'taxonomy' => 'pwb-brand', 'name' => 'Perfect Brands for WooCommerce' ],
  'yith_product_brand' => [ 'taxonomy' => 'yith_product_brand', 'name' => 'YITH Brands Add-On' ], 'woo__product_brand'
  => [ 'taxonomy' => 'product_brand', 'name' => 'WooCommerce Brands' ] ]`: stored value => taxonomy and plugin name (a
  plugin name, never translated). The YITH `taxonomy` entry is not used: `taxonomy()` reads `YITH_WCBR::$brands_taxonomy` (Q1 = yes).
- `public static function taxonomy( string $value ): ?string`: requirement 2, e.g. `"product_brand"` for
  `woo__product_brand`, `null` for `color`.
- `public static function choices(): array`, e.g. `{ "pwb-brand": "Perfect Brands for WooCommerce", "woo__product_brand":
  "WooCommerce Brands" }`: key the stored value, value the name; only registered brands, in `TAXONOMIES` order; `[]` when
  none is registered.
- `public static function terms( WC_Product $product, string $feed_value ): ?array`: `null` when `$feed_value` is not
  `pa_` + a key of `TAXONOMIES`; otherwise the `WP_Term[]` of `get_the_terms( $product->get_id(), taxonomy() )`, e.g.
  `[ WP_Term{ "term_id": 51, "slug": "acme", "name": "Acme" } ]` (names as stored, not decoded, as today), `[]` when
  `taxonomy()` is `null`, or `get_the_terms()` gives `false` or a `WP_Error`.

`includes/class-dc-skroutz-feed-attributes.php` → `Dicha_Skroutz_Feed_Attributes`, existing methods unchanged, new:
- `public static function labels(): array`, e.g. `{ "color": "Χρώμα", "size": "Size", "yliko": "Dolce & Gabbana" }`: key
  the attribute name without `pa_`, value the decoded label (requirement 4), in WooCommerce's order (attribute name
  ascending, after the `woocommerce_attribute_taxonomies` filter); `[]` when the shop has no attributes.
- `public static function term_names( int $product_id, string $taxonomy ): array`, e.g. `{ "metallo": "Μέταλλο", "xylo":
  "Ξύλο" }`: key the term slug, value the decoded name; `[]` when the product has no term of it or the taxonomy is missing.

`admin/class-dc-skroutz-feed-settings-fields.php` → `Dicha_Skroutz_Feed_Settings_Fields`: the public callbacks keep their
names and signatures; new private `print_attribute_select( string $option, string $brand_group_label = '' ): void` (`''`
prints no brand group) and `print_term_filter( string $taxonomy, string $mode_option, string $terms_option ): void`;
private memo `attribute_choices(): array` `{ "attributes": Attributes::labels(), "brands": Brands::choices() }` replaces
the public `prepare_attributes_list()` and the property `$attributes_list`. `get_taxonomy_list_tree()` unchanged.

`admin/class-dc-skroutz-feed-data-helper.php` → `Dicha_Skroutz_Feed_Data_Helper`: public methods unchanged; new private
`variation_attribute_values( WC_Product $variation, array $attributes ): array`, e.g. `[ "Κόκκινο", "Μπλε" ]`: the
display name per attribute of `$attributes` (feed options, `pa_` prefixed) with a non-empty value, in that order.

`Setting_Values::choices()`, `Optional_Fields_Form::attributes()`, the `Specifications` constructor and
`Value_Source::read_attribute()` keep their signatures and results. No new option, table, hook, Action Scheduler action,
setting, screen text or notice. New CSS class `dicha-skroutz-incl-excl-mode`.

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | logic, regression | `BrandsTest` (new), `DataHelperTest` (two tests added); `SettingValuesTest` unchanged, must stay green |
| 2 | logic | `AttributesTest` (two tests added); `SpecificationsTest`, `ValueSourceTest` (one assertion changed), `OptionalFieldsTest`, `SettingValuesTest`, `CreatorPreviewTest` must stay green |
| 3 | none (HTML output and wiring of the settings page: manual QA steps 1 to 3) | |

- `BrandsTest`, `logic` (the manufacturer Skroutz receives): `terms()` is `null` for `pa_color`, for `woo__product_brand`
  without `pa_` and for `pa_other-brand`; `pa_woo__product_brand` returns the terms of `product_brand` and
  `pa_pwb-brand` those of `pwb-brand`; `false` and a `WP_Error` from `get_the_terms()` give `[]`. `choices()` with
  `product_brand` and `pwb-brand` registered gives exactly the example above, keys in `TAXONOMIES` order; none registered
  gives `[]`. `regression` (Q1 = yes): without the class `YITH_WCBR` and with `yith_product_brand` registered,
  `choices()` has no `yith_product_brand` and `terms( ..., 'pa_yith_product_brand' )` is `[]`; in a second test, run with
  `@runInSeparateProcess` and `@preserveGlobalState disabled`, a stub `class YITH_WCBR { public static $brands_taxonomy =
  'product_tag'; }` and `product_tag` registered give `yith_product_brand` in `choices()` and the terms of `product_tag`.
- `DataHelperTest`, `logic`: `skroutz_get_name()` of a product named `Chair` with `title_attributes`
  `[ 'pa_pwb-brand', 'pa_woo__product_brand' ]`, Perfect Brands term `Zeta`, WooCommerce Brands term `Acme`, gives
  `Chair Acme Zeta`; a brand term already in the name (`Acme Chair`) is not appended. `skroutz_get_manufacturer()` with
  `manufacturer` `[ 'pa_pwb-brand', 'pa_woo__product_brand', 'pa_brand' ]`: Perfect Brands without terms, WooCommerce
  Brands `A` and `B` gives `A, B`; no brand terms and attribute `pa_brand` `Alessi` gives `Alessi`; nothing gives `OEM`.
- `AttributesTest`, `logic`: `labels()` decodes (`Dolce &amp; G` → `Dolce & G`, `Tom&#039;s` → `Tom's`), skips a row
  without `attribute_label` and reads WooCommerce again on a second call (no cache of its own); `term_names()` gives slug
  => decoded name in the given order, `[]` without terms.
- `ValueSourceTest::test_read_attribute_joins_the_term_names_decoded` (line 171) asserts the field argument of
  `wc_get_object_terms()`, an internal detail: it expects the call without a field (`[ 370, 'pa_yliko', 'all' ]`, the
  stub's default). `tests/support/trait-field-stubs.php`: the `wc_get_object_terms` stub turns a stored string into a term
  object (slug = the string) when the code asks for objects, and an object into its name when it asks for `name`, so
  every existing fixture stays as it is.

test-engineer: no. Nothing new is computed: code moves into shared helpers, the one ordering rule and the YITH rule are
pinned by tests the implementer writes after the code, and the feed suite proves the output.

## Acceptance criteria
- [ ] Req. 1: `git grep -n "woo__product_brand\|Perfect Brands for WooCommerce\|get_the_terms" -- admin includes` lists
      only the brands file (code-reviewer); `BrandsTest`.
- [ ] Req. 2: `BrandsTest` (the regression tests of Q1); manual QA step 2 (`list-setting-values` unchanged).
- [ ] Req. 3: `DataHelperTest`; the suite (manufacturer scenarios of `simple-data`).
- [ ] Req. 4: `git grep -n "wc_get_attribute_taxonomies" -- admin includes` lists only the attributes file;
      `AttributesTest`, `SpecificationsTest`, `SettingValuesTest`.
- [ ] Req. 5: `git grep -n "wc_get_object_terms" -- includes/fields` lists nothing; `AttributesTest`, `ValueSourceTest`,
      `SpecificationsTest`, `OptionalFieldsTest`.
- [ ] Req. 6: `git grep -c "get_term_by" -- admin/class-dc-skroutz-feed-data-helper.php` is 1; the suite
      (`variable-core/greek-slugs`, `variable/greeklish-slugs`).
- [ ] Req. 7, 8: manual QA steps 1 to 3; `git grep -n "style=" -- admin/class-dc-skroutz-feed-settings-fields.php` lists
      nothing.
- [ ] Req. 9: manual QA steps 1 and 5; `composer test`, `composer analyse`, `composer lint:security -- <changed files>`.

## Tasks
1. **The brand table and the feed getters** (req. 1 to 3, 6). Create `Dicha_Skroutz_Feed_Brands`; its `require_once`
   after line 91 of `load_dependencies()` (touch no other line) and in `tests/bootstrap.php`; switch
   `skroutz_get_name()`, `skroutz_get_manufacturer()`, delete the three brand getters; add
   `variation_attribute_values()` for colour and size; `Setting_Values::choices()` takes its brands from
   `Brands::choices()`, `BRAND_TAXONOMIES` deleted. Files: `includes/class-dc-skroutz-feed-brands.php` (new),
   `includes/class-dc-skroutz-feed.php`, `tests/bootstrap.php`, `admin/class-dc-skroutz-feed-data-helper.php`,
   `includes/class-dc-skroutz-feed-setting-values.php`, `tests/unit/BrandsTest.php` (new), `tests/unit/DataHelperTest.php`.
   Tests: `BrandsTest`, `DataHelperTest`, `SettingValuesTest`.
2. **Labels and term names** (req. 4, 5). `Attributes::labels()` and `term_names()`; switch `Setting_Values::choices()`
   (labels), `Optional_Fields_Form::attributes()`, the `Specifications` constructor and `values()`,
   `Value_Source::read_attribute()`; the stub and the one assertion named in "Tests". Files:
   `includes/class-dc-skroutz-feed-attributes.php`, `includes/class-dc-skroutz-feed-setting-values.php`,
   `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`, `includes/fields/class-dc-skroutz-feed-specifications.php`,
   `includes/fields/class-dc-skroutz-feed-value-source.php`, `tests/support/trait-field-stubs.php`,
   `tests/unit/AttributesTest.php`, `tests/unit/ValueSourceTest.php`. Tests: `AttributesTest`, `SpecificationsTest`,
   `ValueSourceTest`, `OptionalFieldsTest`, `SettingValuesTest`, `CreatorPreviewTest`.
3. **The settings field renderers** (req. 7, 8; brand group from req. 1, labels from req. 4). `attribute_choices()`,
   `print_attribute_select()`, `print_term_filter()`, the six callbacks reduced to them, the CSS class and rule. Files:
   `admin/class-dc-skroutz-feed-settings-fields.php`, `admin/css/dc-skroutz-feed-admin.css`. No tests (manual QA steps 1
   to 3, run by the human: the local site loads the main plugin folder, not the worktree).

Docs (docs-writer, same PR), `docs/developer.md` only: a map row for `Brands` (after line 33); line 33 (`Attributes`:
`labels()`, `term_names()`); line 23 (`Settings_Fields`: the two renderers, no `prepare_attributes_list()`); line 215
(`Setting_Values`: no `BRAND_TAXONOMIES`, brands from `Brands::choices()`); line 226 (`Value_Source` reads
`Attributes::term_names()`). Q1 = yes: `docs/support-agent.md` line 765, `yith_product_brand` is offered only
while the YITH Brands plugin is active. `docs/user-guide.md` unchanged (no visible change).

## Notes for spec 023
023 edits `data-helper` too. After this spec: the brand getters are gone (`Brands::terms()`), the colour and size
variation loops call `variation_attribute_values()`, the meta key reads 023 moves to `Product_Fields` constants are the
EAN read (`data-helper:373` today) and the price read (`:410` today): re-check their lines after this merge. Reusable:
`Brands::TAXONOMIES`, `choices()`, `terms()`; `Attributes::labels()`, `term_names()` (with `prefix()`, `taxonomy()`,
`original_slugs()`, `size_attributes_for_product()`, `any_size_or_color()` of 020). 023's read-only ability block does
not touch `Setting_Values` beyond its definition class.

## WooCommerce compatibility
- HPOS: no order is touched.
- Block checkout: not affected (settings page and feed getters); the declarations stay as they are.

## Performance budget
Scale: catalog — the changed getters run per product and per variation in the full feed generation (Action Scheduler,
WP-CLI, server cron).

Target scale (performance.md): 50,000 products, 250,000 variations. The refactor adds no query, no loop and no stored
data; per product or variation the calls are the same before and after:
- name and manufacturer: one `get_the_terms()` per selected brand (object term cache), as the three getters did;
  `Brands::taxonomy()` adds one `class_exists()` per YITH read, as `get_yith_brands_terms()` did.
- colour and size of a variation: per selected attribute, `taxonomy_exists()` twice and, for a Greek slug, one
  `get_term_by()` (WordPress caches term queries per request), in the same order.
- optional fields and specifications: one `wc_get_object_terms()` per attribute (object term cache); `Value_Source`
  now asks for the objects instead of `wp_list_pluck()` of the names: same query, one small array per call, released at
  return.
- `Attributes::labels()`: once per `Specifications` object (once per generation), as the constructor reads it today.
The settings page and `list-setting-values` read the labels once per request (WooCommerce's cache) and the brand list
from `get_object_taxonomies()` (memory). The full generation time and memory do not change; the suite (same totals) is
the check, no full-scale measurement is needed.
Also at this scale (spec review, 2026-12-15): 5,000 terms, 300 attribute taxonomies × 20,000 values; memory growth per
generation as today (≤128 MB, 20 s per action, no object cache); queries per batch as today (none new); 0 external
calls per item.

## Security notes
No new entry point, form, AJAX action, route, cron job or secret. The settings form posts the same fields to
`options.php` with the same sanitizers and capability. The renderers escape late: `esc_attr()` for values, `esc_html()`
for labels and term names (decoded labels are escaped at output, req. 4), `(int)` for term ids; the inline style becomes a
class (req. 8).

## AI abilities (MCP)
No new ability, check, area or registry entry; an internal refactor. `list-setting-values` (`Setting_Values`) keeps its
input and output schema, values, names and order; Q1 = yes: `yith_product_brand` is listed while the YITH
Brands plugin is active instead of while a taxonomy of that name is registered. `get-status`, `get-last-errors`,
`list-settings`, `update-setting`, `explain-product` and `preview-product-entry` are unchanged.

## Browser check
Not needed by the browser-qa agent (kickoff, Theo 2026-12-15: browser steps go to the manual QA list). Manual QA on the
local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed for the suite
(AGENTS.md → Feed scenario suite). Local data (checked 2026-12-15): `dicha_skroutz_feed_manufacturer` `["brand"]`,
`dicha_skroutz_feed_title_attributes` `["brand","woo__product_brand"]`, `product_brand` registered, YITH not active;
product 370 "Eames Plastic Side Chair". No AI access level needed; steps 1 and 2 write nothing.
1. (merge base) Plugin folder clean, at `git merge-base HEAD origin/dev` (`git checkout --detach <that commit>`): the
   suite `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down the
   totals and exit code (0, 115 passed expected). Then render the touched fields into `"$TEMP/022-before.html"`:
   `php wp-cli eval '$f = new Dicha_Skroutz_Feed_Settings_Fields(); $o = new Dicha_Skroutz_Feed_Optional_Fields_Form( $f ); foreach ( [ "manufacturer", "color", "size", "title_attributes", "filter_categories", "filter_tags" ] as $k ) { call_user_func( [ $f, "dicha_skroutz_feed_{$k}_callback" ] ); } $o->render_field( [ "field" => "season" ] ); $o->render_field( [ "field" => "outlet" ] ); $o->render_specifications( [] ); $v = new Dicha_Skroutz_Feed_Setting_Values(); foreach ( [ "manufacturer", "title_attributes", "color", "season", "specifications" ] as $s ) { echo wp_json_encode( $v->report( $s, "", [], 0, 100 ) ); }'`.
   Back to the branch.
2. On the branch, the same command into `"$TEMP/022-after.html"`; `diff -w` of the two files shows only the two mode
   selects (`style="vertical-align:top;"` → `class="dicha-skroutz-incl-excl-mode"`) and nothing else.
3. Admin, Digital Challenge → the plugin's settings page: Manufacturer, Color, Size, Attributes in product name show the
   same choices and selections as before (Manufacturer: the attribute "brand" selected; Attributes in product name:
   "brand" and "WooCommerce Brands" selected, the latter under "Other taxonomies:"); the Categories and Tags filters show
   the Exclude/Include select aligned to the top of the term box as before; the Optional product data rows look the same.
   Note `php wp-cli option get dicha_skroutz_feed_change_log --format=json` (count), press "Save Changes" without
   editing: "Settings saved.", the six options (`wp option get` of manufacturer, color, size, title_attributes,
   filter_categories, filter_tags, and the two `dicha_skroutz_incl_excl_mode_*`) equal their values before the save and
   the change log has no new entry for any of these eight options.
4. Admin, Products → edit product 370 → tab "Export Feeds": the Skroutz fields show as before (smoke; the tab is not
   edited by this spec). Leave without saving.
5. On the branch, wp-admin closed, the suite again: exit 0 and the same totals as step 1. Write both results in the PR;
   delete the two files.

## Open questions
1. **YITH taxonomy:** the settings form and `list-setting-values` offer "YITH Brands Add-On" when a taxonomy named
   `yith_product_brand` is registered, while the feed reads `YITH_WCBR::$brands_taxonomy` only when the class `YITH_WCBR`
   exists. Use the feed's rule for both (yes) or keep the two rules (no)? Recommended: yes. The feed is what reaches
   Skroutz; YITH premium can make another taxonomy the brand taxonomy (wordpress.org, above), so the literal test can
   offer a choice the feed reads from another taxonomy, and with YITH inactive the feed writes nothing for that choice
   anyway. Visible only on a site with YITH Brands installed. Depends on it: requirement 2, the `BrandsTest` regression
   tests, the support-agent line.
   **Answer (Theo, 2026-12-15): yes**, the feed's rule for both.
3. **Public names deleted** (asked at approval): `Settings_Fields::prepare_attributes_list()` and
   `Setting_Values::BRAND_TAXONOMIES` are public, with no caller outside their class. **Answer (Theo, 2026-12-15):
   delete them**, no wrappers.
2. **Label entities:** only `Setting_Values` and `Specifications` decode the attribute labels; the two settings forms
   print them raw. Decode everywhere and escape at output (yes) or keep the forms raw (no)? Recommended: yes. Nothing
   visible changes on the screens: `esc_html()` never double-encodes an entity (`_wp_specialchars( ..., $double_encode =
   false )`, WordPress 7.2 core on the local site, checked 2026-12-15), so `Dolce &amp; G` and the decoded `Dolce & G`
   print the same HTML; one rule is simpler than two. Depends on it: requirement 4's `$decode` parameter (only if no).
   **Answer (Theo, 2026-12-15): yes**, decode everywhere and escape at output; no `$decode` parameter.

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Next: [F-UP-022-02]
