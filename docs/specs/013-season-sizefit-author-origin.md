# Spec 013: Season, Size Fit, Author and Country of Origin in the feed

Status: approved (Theo, 2026-12-04; open question 3 changed: parent only) · Size: M · Depends on: none (014, 016 and 015 are built on it, in that order) · Branch: feature/013-season-sizefit-author-origin

Plan: `docs/decisions.md` → "Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)". Revised after
the performance review of the spec (round 1) and Theo's answers to the open questions (2026-12-04).

## Goal
A shop can send Skroutz four optional fields: Season (`season`), Size Fit (`size_fit`), Author (`author`) and
Country of Origin (`country_of_origin`). A new settings section has one dropdown per field: Not used, a product
attribute, or Custom field (a meta key typed below it); Country also Fixed text (e.g. `Ελλάδα`), which is also the
default for products without a value of their own. Values come from the product, for a variable product from the
parent, never from its variations. Nothing set: the same feed byte for byte. Assistants change the settings with
the existing abilities, `get-status` flags a field that points to nothing, and the warnings and the rules file
know the four limits. The "value source" built here is what spec 014 extends.

## Out of scope
- Outlet, Expiration Date (014), Specifications (016), Wholesale Price (015); plugin-owned product fields (014);
  quick and bulk edit; Fixed text for Season, Size Fit, Author; taxonomies other than attributes; values of
  variations (Theo: a variation never has a different value for these four).
- New hooks: `dicha_skroutz_feed_custom_node_data` gets the four keys, `dicha_skroutz_feed_custom_options` the four
  settings (key `optional_fields`). Cutting to the Skroutz limits or stripping HTML: the warnings of spec 007
  report them (`read()` only caps a value at 1,024 characters, requirement 3).
- Lowering the memory of the XML stage (F-UP-013-01). Manufacturer and Color keep term names as stored (`&amp;`).
  `wpml-config.xml` (Design notes 2). A new ability.

## External API facts
Skroutz XML specification, the EN and EL files of spec 007 → External API facts, read 2026-12-04 (last commit of
both 2026-11-13). EN and EL agree on all of this (EN table lines 201-206 and sections 686-770; EL 204-209, 715-798).

| Field → node | Type | Max | Required | Doc text (EN) | Example |
|---|---|---|---|---|---|
| Season → `season` | String | 100 | No | "The season associated with the product. Useful for fashion and seasonal items." | `SS26` |
| Size Fit → `size_fit` | String | 100 | No | "The fit type of the product. Applicable to fashion/apparel items." | `regular` |
| Author → `author` | String | 255 | No | "The author of the product. Useful for books and publications." | `J.K. Rowling` |
| Country of Origin → `country_of_origin` | String | 255 | No | "The country where the product was manufactured." | `Greece` |

- Product level only: the size variation table (EN 825-833) has none of the four. No allowed values, format or
  language are stated; whether Skroutz prefers `Ελλάδα`, `Greece` (both pages' example) or a code is UNVERIFIED.
- Specifications (EN 784-786): a `spec` for a field with its own node (`author`, `country_of_origin`) is ignored.
  No element order is stated. The XML example has `<manufacturer><![CDATA[Converse]]></manufacturer>` (EN 1113).
- Data Feed Validator `http://validator.skroutz.gr`, linked from https://developer.skroutz.gr/products/xml_feed/
  (checked 2026-12-04), "You can upload your XML file". Whether it refuses a new field on one product only (the
  Jun 2024 note above `xmlProcess()` says so for manufacturer, color, EAN, weight) or a node after `<variations>`
  is UNVERIFIED: QA, NEEDS HUMAN.
- BestPrice reads the same file and ignores nodes it does not know (Theo, 2026-12-04; no official public BestPrice
  XML specification was found, web search 2026-12-04).

Local code, WooCommerce 11.3.1, PHP 8.2.35, read 2026-12-04:
- `read_product_data()` calls `get_post_meta( $id )` for every product (`class-wc-product-data-store-cpt.php:452`):
  after `wc_get_product()` its post meta is in the cache. `WC_Data::get_meta()` of an internal key with a getter
  (`_sku`, `_weight`, ...) calls `wc_doing_it_wrong()` on every call (`abstract-wc-data.php:383-401, 415-422`).
- `read_attributes()` loads taxonomy attributes through `wc_get_object_terms()` → `get_the_terms()`
  (`class-wc-product-data-store-cpt.php:613-638`): the terms are in the object term cache. Attributes are keyed by
  `sanitize_title( $name )`; `WC_Product::get_attribute()` would query per product and taxonomy.
- Term names are stored HTML-escaped (`pre_term_name` → `_wp_specialchars`); `SimpleXMLElement::addChild( 'a',
  'Dolce & Gabbana' )` writes an empty `<a/>` with a warning: a raw `&` in a non-CDATA node loses the value.
- `array_merge()` sizes its result for the sum of its arguments' counts; today's nodes have 18 or 19 keys (370,
  784, 776-21/22, 803-*, read with `preview_product()` 2026-12-04). `saveXML()` holds the SimpleXML tree and the
  DOMDocument of `loadXML()` at once (creator:1541-1576); libxml memory is outside `memory_limit` and
  `memory_get_peak_usage()`. `getrusage()['ru_maxrss']` gives KB here too (Windows: the peak working set).

## Design notes
1. One source per field; Country's text is a source and the default; CDATA (open questions 1, 2, 7). Code in
   `includes/fields/` (three classes), not in the data helper (797 lines, never split).
2. No `wpml-config.xml` entry: `init_options()` reads the settings before the creator switches WPML to Greek, so a
   translated text would never reach the feed. Custom fields are the shop's own, translated in WPML.
3. The four nodes are added to `$node_data` after the merge, so the merged table keeps its 32 slots (18-19 keys
   today, 23 with these four). Added inside the group data, 014's two would raise the sum of the merge's
   arguments to 33 and double the table (+1,280 B × 250,000 nodes). Rule for 014 to 016: their nodes are added
   the same way, through `for_node()`.
4. A variable product's values are read once, before its group loop, and the same array is added to every group:
   no cache in `Optional_Fields`, and the strings are shared by the groups.

## Requirements
Value source (`Dicha_Skroutz_Feed_Value_Source`)
1. A config has exactly the string keys `source`, `attribute`, `meta_key`, `text`, in that order; `source` is
   `''` (not used), `attribute`, `meta` or `text`.
2. `sanitize( $input, $sources, $max_text )`: a non-array gives four `''`; a missing or non-scalar key `''`. A
   `source` `attribute:<slug>` (the form's shape) gives `source` `attribute` and `attribute` `<slug>`; another
   `source` not in `$sources` gives `''`. `attribute`, `meta_key`: `wc_clean()`, cut to 255 characters. `text`:
   `sanitize_text_field()`, cut to `$max_text` characters (`mb_substr`), `''` when `text` is not in `$sources`.
   Inputs of an unused source are kept. Idempotent.
3. The constructor computes once the taxonomy (`pa_<attribute>`, or `attribute` as is when it starts with `pa_`),
   its key `sanitize_title( $taxonomy )` and `taxonomy_exists( $taxonomy )`. `read( WC_Product $product ): string`
   (never the text) reads the product it is given:
   - `attribute`: taxonomy missing → `''`; `get_attributes()[ $key ]` missing, not a `WC_Product_Attribute` taxonomy
     attribute, or used for variations on a variable product → `''`; else the names of `wc_get_object_terms(
     $product->get_id(), $taxonomy, 'name' )` joined with `, `, each through `wp_specialchars_decode( $name, ENT_QUOTES )`.
   - `meta`: `meta_key` `''` → `''`; else `get_post_meta( $product->get_id(), $meta_key, true )` (no `get_meta()`):
     a scalar as string; an array of scalars: its non-empty items joined with `, `; anything else `''`.
   - `text`, `''`: `''`, with no product method called.
   The result trimmed and cut to `MAX_VALUE` (1,024) characters with `mb_substr`.
4. `text(): string` gives `text` when `source` is not `''`, else `''`.

Optional fields (`Dicha_Skroutz_Feed_Optional_Fields`)
5. `FIELDS`, in node order: `season` (option `dicha_skroutz_feed_season`, max 100, sources `''`, `attribute`,
   `meta`), `size_fit` (`dicha_skroutz_feed_size_fit`, 100, same), `author` (`dicha_skroutz_feed_author`, 255,
   same), `country_of_origin` (`dicha_skroutz_feed_country_of_origin`, 255, also `text`).
6. `sanitize( $field, $input )` is requirement 2 with the field's sources and max; an unknown field gives four
   `''`. `stored_configs()`: field → `sanitize( <field>, get_option( <option>, [] ) )` for the four.
7. The constructor takes configs keyed by field (as `stored_configs()` gives them, maybe changed by the
   `dicha_skroutz_feed_custom_options` filter), sanitizes each again and builds the sources with a `source`.
8. `for_node( WC_Product $product ): array`, per field in `FIELDS` order: source `text`: the text, no read;
   otherwise `read( $product )`, or `text()` when it is `''`. Only non-empty values, keyed by node name. No source
   set: `[]`, and no product method is called.

Feed
9. Creator: `init_options()` adds `'optional_fields' => Dicha_Skroutz_Feed_Optional_Fields::stored_configs()`
   before the `dicha_skroutz_feed_custom_options` filter; `init_data_helper()` builds `$this->optional_fields`
   from `$this->options['optional_fields'] ?? []`.
10. Simple product: after its `array_merge()`, before `dicha_skroutz_feed_custom_node_data`, `$node_data +=
    $this->optional_fields->for_node( $product )`.
11. Variable product: in the branch with groups, before `foreach ( $variations_groups ... )`, `$optional_nodes =
    $this->optional_fields->for_node( $product )` (the parent); after each group's `array_merge()`
    (creator:540-547), before the same filter, `$node_data += $optional_nodes`. The four are the last nodes.
12. `decide_nodes_for_cdata()`: the default list of `dicha_skroutz_feed_fields_in_cdata` ends with `season`,
    `size_fit`, `author`, `country_of_origin`.
13. The creator's diff against `git merge-base HEAD origin/dev` has only added lines, except `'additional_imageurl'`
    gaining a comma. Nothing set (options missing, or every `source` `''`): node arrays and feed file as on the base.
14. `Dicha_Skroutz_Feed_Node_Warnings::node_fields()`, after `quantity`: `season` `[ 'season', 100, [] ]`,
    `size_fit` `[ 'size_fit', 100, [] ]`, `author` `[ 'author', 255, [] ]`, `country_of_origin`
    `[ 'country_of_origin', 255, [] ]`; `rule_ids()` then has the four `<field>.max_length`.
15. Rules file: sections `season`, `size_fit`, `author`, `country_of_origin` (`## Season {#season}` ...) after
    `quantity`, in the others' format (`Node: \`season\`. Required: no. Max: 100 characters.`): doc text, example,
    "Product level only."; Country: no values or format stated; Author, Country: a Specifications entry for it is
    ignored; last line `Plugin checks: <field>.max_length`. `other_fields` drops the four; header `Read on 2026-12-04
    (last commit of the sources 2026-11-13)`; 33 sections.
16. `tests/manual/many-products.php create [n] [variable <v>] [fields]`: with `fields`, every product (not the
    variations) also gets the non-variation taxonomy attribute `dcperffit` (created when missing, terms `DC fit A`
    and `DC fit B`, both on every product) and the meta `dc_perf_author` = `DC perf author`; terms and attribute
    carry the marker and are recorded in `dc_perf_fixture_attributes`, so `delete` removes them.

Settings page
17. Section `dicha_skroutz_feed_optional_fields_section`, "Optional product fields", between the data and the log
    sections; text: a field is written only for products with a value, read from the product (the parent of a
    variable one); use an attribute no other field uses, and not one used for variations.
18. One row per field (labels Season, Size Fit, Author, Country of Origin), `render_field()`: a select (id = option,
    name `<option>[source]`, class `select-woo-input`): "Not used" (`''`), optgroup "Product attributes" (each
    `wc_get_attribute_taxonomies()` row: value `attribute:<attribute_name>`, label `attribute_label`), "Custom field"
    (`meta`), Country also "Fixed text" (`text`); the stored choice selected, a stored attribute not in the list as
    an extra selected option "<slug> (not found)". Below: input `<option>[meta_key]`; Country also `<option>[text]`
    explaining requirement 8; both maxlength 255. A description with the Skroutz limit and example. All escaped.
19. `admin/js/dc-skroutz-feed-admin.js` shows `meta_key` only for Custom field, and Country's `text` for any source
    but Not used, on load and on change; without JavaScript every input shows and saving works. The file moves to
    the `jQuery(function($){ 'use strict'; ... })` wrapper (coding-style.md → JavaScript).
20. `register_setting()` for the four options (type `array`, sanitizers `sanitize_<field>`): on a truncated save the
    stored value, sanitized; else `Optional_Fields::sanitize( <field>, $input )`. Autoload off (`default_autoload_off()`).
21. Registry entries `season`, `size_fit`, `author`, `country_of_origin` ("AI abilities").

AI, status, release
22. `Dicha_Skroutz_Feed_Setting_Values::SETTINGS` gains the four ids (`''`: attributes, no brand taxonomies); their
    `stored` is `[ attribute ]` when `attribute` is not `''`, else `[]`, whatever the source. The
    `list-setting-values` description gains after its first sentence: "season, size_fit, author and country_of_origin
    store one attribute slug in the attribute key of their object; to change it send the whole object to update-setting."
23. `get-status` check `optional_fields` after `log_level`: `off` when no field has a source; `attention` when a
    field has `attribute` with an empty or unknown taxonomy (`taxonomy_exists()`), `meta` with an empty `meta_key`,
    or `text` with an empty `text`; else `ok`. The message names each field in use and its source.
24. `README.txt` under `= Unreleased =`: "Feature: The feed can include Season, Size Fit, Author and Country of
    Origin, from a product attribute or a custom field; Country of Origin also from a fixed text." `.pot` regenerated.
25. Docs (docs-writer): user guide (sources, read from the product or its parent, Country's default, the example
    `Greece`), support agent guide (the four objects, the status check, rule ids; on a large catalogue the fields
    raise the memory of the generation: a run that stops without an error after turning them on), developer guide
    (classes, `optional_fields`, CDATA, the after-merge rule of Design notes 3).

## Interfaces
- `includes/fields/class-dc-skroutz-feed-value-source.php` → `Dicha_Skroutz_Feed_Value_Source`: constants `NONE = ''`,
  `ATTRIBUTE = 'attribute'`, `META = 'meta'`, `TEXT = 'text'`, `FORM_ATTRIBUTE_PREFIX = 'attribute:'`, `MAX_KEY = 255`,
  `MAX_VALUE = 1024`; `public static sanitize( $input, array $sources, int $max_text ): array`;
  `public __construct( array $config )` (a sanitized config); `public source(): string`; `public text(): string`;
  `public config(): array`; `public read( WC_Product $product ): string`.
  Config, as stored and as `list-settings` shows it: `{ "source": "attribute", "attribute": "yliko", "meta_key": "",
  "text": "" }`: `source` where the value comes from (`""` nothing written); `attribute` the slug as in Products →
  Attributes, without `pa_`; `meta_key` the custom field; `text` Country only (fixed text and default, at most 255
  characters), always `""` for the other three. Strings, never null; `""` when not set.
- `includes/fields/class-dc-skroutz-feed-optional-fields.php` → `Dicha_Skroutz_Feed_Optional_Fields`: `const FIELDS`
  (field → `[ 'option' => string, 'max' => int, 'sources' => string[] ]`); `public static sanitize( string $field,
  $input ): array`; `public static stored_configs(): array`; `public static label( string $field ): string`
  (translated); `public __construct( array $configs )`; `public configs(): array` (field → sanitized config);
  `public for_node( WC_Product $product ): array` (`$product`: a simple product, or a variable product's parent).
  Example, product 370, Season ← `yliko`, Country ← Fixed text: `{ "season": "Μέταλλο, Ξύλο", "country_of_origin":
  "Ελλάδα" }`: term names (decoded, `, ` between several), the custom field or the text, at most 1,024 characters;
  a field without a value is absent, never `""`. XML, last in the product:
  `<season><![CDATA[Μέταλλο, Ξύλο]]></season><country_of_origin><![CDATA[Ελλάδα]]></country_of_origin>`.
- `includes/fields/class-dc-skroutz-feed-optional-fields-form.php` → `Dicha_Skroutz_Feed_Optional_Fields_Form`:
  `public print_section_info(): void`, `public render_field( array $args ): void` (`$args['field']`). `includes/fields/index.php`.
- Changed: `Dicha_Skroutz_Feed_Creator` (private `?Dicha_Skroutz_Feed_Optional_Fields $optional_fields`);
  `Dicha_Skroutz_Feed_Settings`: new `public sanitize_season( $input ): array` and `sanitize_size_fit`,
  `sanitize_author`, `sanitize_country_of_origin` alike, private `sanitize_optional_field( $input, string $field ):
  array`; `Dicha_Skroutz_Feed_Agent_Status`: private `check_optional_fields(): array`; `load_dependencies()` (the
  three files after `class-dc-skroutz-feed-availability.php`); the registry, warnings and setting values above.
- Options `dicha_skroutz_feed_season`, `_size_fit`, `_author`, `_country_of_origin` (configs, autoload off, deleted
  by `uninstall.php`'s `dicha_skroutz_feed_%`); creator options key `optional_fields` (field → config).
- `get-status` row: `{ "id": "optional_fields", "label": "Optional Skroutz fields", "state": "attention", "message":
  "Season: the attribute nope does not exist.", "where": "<the plugin's settings page URL>" }`.
- `list-setting-values` `season` as above: `"value_kind": "attribute_slug"`, `"taxonomy": null`, `"stored": [ {
  "value": "yliko", "name": "Υλικό", "path": null, "exists": true } ]`, `"stored_count": 1`.
- Rule ids `season.max_length`, `size_fit.max_length`, `author.max_length`, `country_of_origin.max_length`. No new
  table, meta, hook, Action Scheduler action or ability.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 1 to 4 (non-array, non-scalar keys, form shape, unknown source, `text` dropped where not allowed, cut at 255 and at the max in characters of Greek text, idempotent; names joined and decoded; no `wc_get_object_terms` for a product without the attribute; an attribute used for variations on a variable product gives `''`; a Greek taxonomy name found under its `sanitize_title()` key; meta through `get_post_meta` (an internal key such as `_sku` too, `get_meta` never called), scalar, array of scalars, nested array, empty key; a 2,000-character value cut to 1,024; source `text` reads nothing) | `ValueSourceTest` |
| 1 | logic: requirements 5 to 8 (order and limits, Season refuses `text`, Country keeps it, missing options, invalid config, nothing set gives `[]` without reading, the product's value before the text, empty values absent) | `OptionalFieldsTest` |
| 2 | regression: a simple node with nothing set keeps exactly today's keys (existing test); logic: with Season set the last key is `season` in a simple node and in every group node of a variable product, with the parent's value; the CDATA list holds the four; warnings at 100/101 and 255/256 characters of Greek text, `<b>` in `author` → `general.html`; 33 section ids in order, the header date | `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest` |
| 3 | logic: the four sanitizers with the form shape and the object shape; a truncated save keeps the stored value | `SettingsSanitizeTest` |
| 4 | logic: `stored` of `season` is `[ attribute ]`, `[]` when empty; `value_kind` `attribute_slug` | `SettingValuesTest` |

None for the `get-status` check, the form, the registry entries, the JS and the fixture option (status text,
output, data, wiring, a manual script: QA). The tests that require the creator (`CreatorPreviewTest`,
`ProductEntryTest`, `MissingDataTest`, `CreateFeedManualModeTest`, `FeedGenerationLockTest`,
`GenerationFinishedTest`) also require the two new classes; `tests/support/class-fake-wc-products.php` gains a
`WC_Product_Attribute` fake.

test-engineer: yes, for `ValueSourceTest` and `OptionalFieldsTest`: these values go to Skroutz and BestPrice for
every product, and the reading rules and the two input shapes are what a wrong reading breaks silently. The
implementer writes the other tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder, `$S` the scratchpad. Set
options with `php wp-cli option update <option> '<json>' --format=json`; restore all you change. Nodes are CDATA.
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] Requirement 13: `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'` prints only the `'additional_imageurl'` line.
- [ ] Byte for byte (testing.md → Comparing generated output): clean tree, `git -C $P switch --detach <merge-base>`,
      `php wp-cli dicha-skroutz-xml generate`, copy `wp-content/uploads/dc-export-feeds/skroutz.xml` to
      `$S/before.xml`, back to the branch, generate; `diff <(grep -v '<created_at>' $S/before.xml) <(grep -v '<created_at>' wp-content/uploads/dc-export-feeds/skroutz.xml)`
      prints nothing (a) with none of the four options stored, (b) after saving the page with all four Not used.
- [ ] Season ← attribute `yliko`, Country ← Fixed text `Ελλάδα`, generate: `<season>` 370 `Μέταλλο, Ξύλο`, 776-21 and
      776-22 `Ξύλο`; 784, 804, 805 none (803 uses `yliko` for variations); all six `<country_of_origin>` `Ελλάδα`;
      the two are the last nodes of each product (after `<variations>` in 784 and 776-*).
- [ ] Size Fit ← attribute `color` (used for variations on 776): no node has `<size_fit>`.
- [ ] Country ← attribute `brand`, text `Ελλάδα`: 784 `Alessi`, 776-21/22 `Eva Solo`, 370, 804, 805 `Ελλάδα`.
- [ ] Author ← Custom field `dc_qa_author`, meta 370 `Dolce & Gabbana`, parent 803 `Parent author`, variation 804
      `Variation author`: 370 `Dolce & Gabbana` (`&` intact, no PHP warning), 804 and 805 `Parent author`, others
      none. Then Author ← Custom field `_sku`: no "doing it wrong" in the output or `debug.log`. Delete the three meta.
- [ ] Access `read_changes` (precondition): `list-settings` lists the four as `object`; `update-setting` `season`
      `{ "source": "attribute", "attribute": "yliko" }` previews `after` with all four keys, applies after the yes;
      `list-setting-changes` has it via `ability`, and a form save via `admin`.
- [ ] `list-setting-values` `season` gives the Interfaces example; `get-status` `optional_fields` is `off` with
      nothing set, `ok` as above, `attention` with Season attribute `nope`.
- [ ] `preview-product-entry` 370 shows `season` and `country_of_origin`; `get-skroutz-feed-rules` gives 33 sections,
      and `{ "sections": [ "season" ] }` ends with `Plugin checks: season.max_length`.
- [ ] Cost (Performance budget): the microbenchmark and the full runs within their limits, numbers in the PR.
- [ ] NEEDS HUMAN, Skroutz validator (`http://validator.skroutz.gr`, upload the file): the feed of the Season +
      Country case, and one with Author on 370 only. Result in the PR; a refusal goes to Theo.

## Tasks
1. Value source and optional fields (requirements 1 to 8). Files: `includes/fields/` (value source, optional
   fields, `index.php`), `includes/class-dc-skroutz-feed.php`, `tests/support/class-fake-wc-products.php`.
   Tests: `ValueSourceTest`, `OptionalFieldsTest` (test-engineer).
2. Feed (requirements 9 to 16). Files: `admin/class-dc-skroutz-feed-creator.php` (added lines, plus the comma),
   `includes/class-dc-skroutz-feed-node-warnings.php`, `includes/reference/skroutz-feed-rules.md`,
   `tests/manual/many-products.php`, the test files that require the creator. Tests: `CreatorPreviewTest`,
   `NodeWarningsTest`, `RulesFileTest`; then byte for byte and the cost check.
3. Settings page (requirements 17 to 21): fields, sanitizers and registry entries of the settings class of DCP-016;
   the change log of DCP-019 follows the registry. Files: `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `admin/class-dc-skroutz-feed-settings-registry.php`,
   `admin/js/dc-skroutz-feed-admin.js`. Tests: `SettingsSanitizeTest`.
4. AI, status, release (requirements 22 to 24), the plugin's parts of DCP-020. Files:
   `includes/class-dc-skroutz-feed-setting-values.php`, `includes/ai/class-dc-skroutz-feed-setting-values-abilities.php`,
   `includes/class-dc-skroutz-feed-agent-status.php`, `README.txt`, the `.pot`. Tests: `SettingValuesTest`.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations, worst case about 290,000 nodes (40,000 simple + 250,000 one-variation
colour groups); 20,000 values per attribute, up to 300 attribute taxonomies; shared hosting, no object cache; one
run over the whole catalogue (accepted, decisions → Spec 005).
- Queries: +4 per run and per preview call (the four `get_option()`, autoload off), 0 per product, because
  (a) meta is read with `get_post_meta()`, cached by `read_product_data()` for every loaded product; (b) terms are
  in the object term cache from `read_attributes()`, and a product without the attribute stops at `isset`.
  Variations are never read.
- CPU (estimate): per product at most 4 reads (`get_the_terms()` ~20-40 µs, meta a few µs, text none): 50,000 × 4
  × 40 µs ≈ 8 s; per node 4 values written (~10 µs each) and one `+=`: 290,000 × 4 × 10 µs ≈ 12 s. About 10-20 s
  per run at target with all four fields. Measured limit: `for_node()` ≤ 150 µs per product with four fields.
- Memory (estimate, not measured): ~0.7 KB per written value at peak, ~0.6 KB of it libxml (an element and a CDATA
  node in both the SimpleXML tree and the DOMDocument of `saveXML()`), outside `memory_limit` and
  `memory_get_peak_usage()`. Four fields on 290,000 nodes ≈ 810 MB more at peak; Country's fixed text alone ≈
  200 MB; about +15-20 % of the XML stage. On hosting with a process cap (LVE) the kernel may kill the run with no
  PHP error, the lock staying until it expires. Accepted by Theo (open question 8), F-UP-013-01. On the PHP side
  the values of a variable product are read once and shared by its groups, in slots the merged tables already
  have (Design notes 3, 4). A value is at most 1,024 characters.
- Settings page: one `wc_get_attribute_taxonomies()` (cached by WooCommerce); 4 selects × up to 300 attribute
  taxonomies (not terms): no AJAX. `get-status`: the four options and `taxonomy_exists()`, in memory.
- Cost check, fixture `create 1000 variable 10 fields` (requirement 16; 1,000 parents, 10,000 one-variation nodes):
  Season ← `color` (used for variations: the skip path), Size Fit ← `dcperffit` (two terms), Author ← meta
  `dc_perf_author`, Country ← Fixed text `Ελλάδα`.
  - Microbenchmark, branch: `php wp-cli eval '$f = new Dicha_Skroutz_Feed_Optional_Fields( Dicha_Skroutz_Feed_Optional_Fields::stored_configs() ); $t = 0; $n = 0; foreach ( get_posts( [ "post_type" => "product", "post_status" => "any", "posts_per_page" => -1, "fields" => "ids", "meta_key" => "_dc_perf_fixture" ] ) as $id ) { $p = wc_get_product( $id ); $s = hrtime( true ); $f->for_node( $p ); $t += hrtime( true ) - $s; ++$n; wp_cache_flush_runtime(); } printf( "products %d us_per_product %.1f\n", $n, $t / 1e3 / $n );'`.
    Limit: ≤ 150 µs per product.
  - Full run, 3 fresh processes on the base (`switch --detach <merge-base>`) and 3 on the branch, same fixture and
    options: `php wp-cli eval 'if ( function_exists( "memory_reset_peak_usage" ) ) memory_reset_peak_usage(); $q = $GLOBALS["wpdb"]->num_queries; $m = memory_get_usage(); $t = microtime( true ); ob_start(); ( new Dicha_Skroutz_Feed_Creator() )->create_feed(); ob_end_clean(); printf( "queries %d seconds %.2f growth_mb %.1f maxrss_mb %.1f\n", $GLOBALS["wpdb"]->num_queries - $q, microtime( true ) - $t, ( memory_get_peak_usage() - $m ) / 1048576, getrusage()["ru_maxrss"] / 1024 );'`.
    Limits, medians: queries ≤ base + 4; growth ≤ base + 6 MB; maxrss ≤ base + 40 MB (10,000 nodes × 4 values ×
    1 KB; ~28 MB expected); time reported, no limit. Then `delete` the fixture (marker count 0), restore options.
- No external API, HTTP call or scheduled action; on the storefront only three class files load.

## Security notes
- No new entry point: four fields on the existing form (`options.php`, the `settings_fields()` nonce,
  `manage_options` through `option_page_capability_*`), sanitized (requirement 2), escaped on output.
- No secret. Abilities: the existing `list-settings`, `update-setting` (preview, `preview_token`, the person's yes,
  change log) and `list-setting-values`, at their levels.
- A meta key can put any product meta in the public feed: chosen only by an admin, or by an assistant after the
  person's yes on a preview that shows the key. Values reach the XML as CDATA through the existing writer (control
  characters removed): no XML injection.

## AI abilities (MCP)
- `get-status`: check `optional_fields` (requirement 23). `get-last-errors`: no new area (an empty field is no error).
- Registry entries: type `object`, key null, `secret` false, `agent` true (spec 005: an assistant may change every
  setting), labels Season, Size Fit, Author, Country of Origin, `sanitize` `sanitize_<id>`. Description of `season`:
  'Where the feed reads each product\'s Season (node season, up to 100 characters): a JSON object of strings
  {"source", "attribute", "meta_key", "text"}; keys left out become "". source "" writes nothing; "attribute": the
  terms of the product attribute whose slug (as in Products > Attributes, without pa_) is in attribute, not one
  used for variations; "meta": the product custom field named in meta_key. text is always "" here. Read from the
  product, for a variable product from its parent, never from variations. Names, and the slugs of attributes not
  stored yet: list-setting-values.'
  `size_fit` and `author`: the same with "Size Fit (node size_fit, up to 100 characters)" and "Author (node author,
  up to 255 characters)". `country_of_origin`: with "Country of Origin (node country_of_origin, up to 255
  characters)", and instead of the `text` sentence: 'source "text": text for every product. With "attribute" or
  "meta", a non-empty text is written for the products without a value of their own. text: up to 255 characters.'
- `list-setting-values` (requirement 22); `explain-product`, `preview-product-entry` and `get-skroutz-feed-rules`
  show the new nodes, warnings and sections. No new custom ability: these and `update-setting` cover reading and
  changing; human-only as before: the access level.

## Browser check
Local site, admin logged in; no access level needed. Restore every setting changed.
1. Settings page: section "Optional product fields" after the data section, four rows; each select has Not used,
   the seven attributes (Brand, Color, Διαθεσιμότητα, Μέγεθος, Υλικό, Ελληνικό μέγεθος, Ελληνικό χρώμα) and
   Custom field; Country also Fixed text.
2. Custom field shows the meta key input, Not used hides it; on Country the text input shows for every choice but Not used.
3. Season Υλικό, Country Fixed text `Ελλάδα`, Save: "Settings saved.", both kept after reload.
4. Generate with the page's button, open http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/skroutz.xml:
   370 and 776-21 have `<season>` and `<country_of_origin>`; 784, 804 and 805 only `<country_of_origin>`.
5. `php wp-cli option update dicha_skroutz_feed_season '{"source":"attribute","attribute":"nope","meta_key":"","text":""}' --format=json`,
   reload: Season shows "nope (not found)" selected. Then all four Not used, save, generate.

## Open questions
1. One source per field? Answered by Theo, 2026-12-04: yes, one dropdown per field, as recommended.
2. Country's text as a source and as the default? Answered by Theo, 2026-12-04: yes, as recommended.
3. Variation values? Answered by Theo, 2026-12-04: no; the product only, the parent for a variable one.
4. One attribute in two fields? Answered by Theo, 2026-12-04: allowed, with a line on the section, no check.
5. BestPrice and unknown nodes? Answered by Theo, 2026-12-04: BestPrice ignores nodes it does not know.
6. Fixed text for Season, Size Fit and Author? Answered by Theo, 2026-12-04: no.
7. CDATA for the four nodes, term names decoded? Answered by Theo, 2026-12-04: yes, CDATA.
8. The memory cost of the XML stage? Answered by Theo, 2026-12-04: accepted; streaming the XML later (F-UP-013-01).

## Follow-ups
- [F-UP-013-01] MAJOR, performance-reviewer (spec review): the XML stage holds the SimpleXML tree, the DOMDocument of
  `loadXML()` and the `saveXML()` string at once (creator:1541-1576), mostly libxml memory outside `memory_limit`.
  Stream the feed with `XMLWriter`, or free `$xml_data` before `loadXML()`, as a separate spec (it changes existing
  lines). Accepted cost for now (open question 8).

- [F-UP-013-02] low, security-reviewer (round 1): an AI assistant at `read_changes` can point a field at a private
  product meta (`_purchase_note`, `_cogs_*`, `_wc_cog_*`, `_downloadable_files`) and its value goes into the public
  feed (`admin/class-dc-skroutz-feed-settings-registry.php:296-326`, `includes/fields/class-dc-skroutz-feed-value-source.php:85,189`).
  Accepted in the spec's Security notes. Possible fix, ability path only: reject known private keys in `update_setting()`
  for the four object settings, and say in the preview `effect` that the value becomes public in the feed.
- [F-UP-013-03] minor, code-reviewer (round 1): `Value_Source::sanitize()` accepts source `attribute` with an empty
  slug and slugs that start with `pa_`; the reader handles both, but the form, `get-status` and `list-setting-values`
  do not (`includes/fields/class-dc-skroutz-feed-optional-fields-form.php:49-51,62`,
  `includes/class-dc-skroutz-feed-agent-status.php:422`, `includes/fields/class-dc-skroutz-feed-value-source.php:78-85,98`).
  An empty slug shows "Not used" and the next save of the page drops the field from the feed; `pa_yliko` is reported
  "not found" while the feed is written. Fix: one canonical form in `sanitize()` (strip a leading `pa_`, empty slug
  gives source `''`); it changes the wording of requirement 2.
- [F-UP-013-04] minor, code-reviewer (round 1): the `optional_fields` status message takes translated labels
  (`Dicha_Skroutz_Feed_Optional_Fields::label()`) into an English message (`includes/class-dc-skroutz-feed-agent-status.php:414`);
  use fixed English names like the other status checks.
- [F-UP-013-05] minor, implementer (task 3): `admin/class-dc-skroutz-feed-settings.php` was 807 lines before this
  spec (limit 600) and grew by about 70; split it in a separate change.
- [F-UP-013-06] minor, docs-writer: `find-products-missing-data` reports only ean, image, category and price
  (`HIT_FIELDS`), so the new `<field>.max_length` warnings do not show there.

- [F-UP-013-07] minor, code-reviewer (delta of the input fix): `$label` of the field is overwritten by the
  `foreach ( $attributes as $slug => $label )` loop (`includes/fields/class-dc-skroutz-feed-optional-fields-form.php:47,64`);
  harmless today (the aria-labels are built before the loop), rename it `$field_label`.

Next: [F-UP-013-08]
