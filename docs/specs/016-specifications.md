# Spec 016: Specifications in the feed

Status: approved (Theo, 2026-12-06; open question 2 changed: the label as it is, no translation) · Size: M · Depends on: 014 (merged, PR #17) · Branch: feature/016-specifications

Plan: `docs/decisions.md` → "Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)": the Specifications row,
"016, Specifications" and "Common to the four specs". Built on specs 013 and 014 (`includes/fields/`, nodes added with
`+=` after the creator's merge, the section "Optional product fields", `Optional_Fields_Status`).

## Goal
A shop can send Skroutz `specifications`: the product attributes it picks in a new row "Specifications" of the section
"Optional product fields" (a multi-select of all attributes, Size and Color included). Each picked attribute that an
entry has becomes `<spec name="<attribute label>">terms joined with ", "</spec>`. An attribute used for variations gives
each entry the value of its own variations. An attribute whose value already goes to its own node in that entry
(Manufacturer, Color, Size, Season, Size Fit, Author, Country of Origin) is not repeated. Nothing picked: the same feed
byte for byte. Assistants change the setting with the existing abilities; `get-status`, `list-setting-values`, the
warnings and the rules file know it. At most 10 attributes can be chosen, and task 4 frees the SimpleXML tree before the
DOM is built (about −44 % of the XML stage's peak memory for every shop), so the cost of the specs has a bound
(Performance budget, open question 1).

## Out of scope
- Custom (per-product, non-taxonomy) attributes (a later spec, open question 7); a name of our own per attribute and any
  translation of the label (open question 2); specs from custom fields; specs inside a
  size `<variation>` (Skroutz has none); a warning that guesses whether Skroutz will ignore a spec (the rules file tells
  the agent); Wholesale Price (015).
- New hooks: `dicha_skroutz_feed_custom_options` gets the key `specifications` (slugs), `dicha_skroutz_feed_custom_node_data`
  sees the key `specifications`, `dicha_skroutz_feed_fields_in_cdata` gets `spec`.
- Streaming the XML (F-UP-013-01). Task 4 does only the cheap part.
- `wpml-config.xml`: the setting holds slugs, no text. F-UP-013-05 (settings class size): the class grows by about 25 lines
  (the registration and `sanitize_specifications()`), as 014 decided (decided 7 there).

## External API facts
Skroutz XML specification, the EN and EL files of spec 007 → External API facts, read 2026-12-05 with `gh api
repos/skroutz/developer.skroutz.gr/contents/<path>` (last commit of both `843ddc8`, 2026-11-13; Specifications added in
`25509b9` "Extra attributes feedspec", 2026-06-25):
- EN https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
- EL https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.el.html.md.erb

| Fact | EN | EL |
|---|---|---|
| Table: Specifications, type "Embedded XML Element", length `-`, required No, example `<specifications><spec name="...">...</spec></specifications>` | 207 | 210 |
| Each attribute is a `<spec>` whose `name` XML attribute is the label and whose text is the value. EN: "arbitrary product-specific attributes as key-value pairs"; EL: "χαρακτηριστικά προϊόντος που δεν καλύπτονται από τα βασικά XML πεδία" (not covered by the basic fields) | 772-776 | 801-804 |
| "These extra attributes are stored and may be used internally for catalogue enrichment." | 778 | 806-807 |
| "Attribute names and values must not contain HTML notation." | 780 | 809 |
| "If the same `name` appears more than once, the last occurrence is taken into consideration." | 782 | 811 |
| Not for "information already covered by a dedicated feed field (e.g. `manufacturer`, `mpn`, `color`, `size`, `author`, `country_of_origin`). Such entries will be **ignored**." | 784-786 | 813-815 |
| Examples: `<spec name="Bulb Power (W)">10</spec>`, product XML `<spec name="Material">Canvas</spec>` placed before `<variations>`, no CDATA | 791-794, 1127-1130, 1177-1180 | 820-823, 1166-1169, 1218-1221 |
| The size variation table has no Specifications row | 822-833 | |
| XSD (outdated, ignored, spec 007): `spec` string content, `name` required; product children in `xs:all` (any order) | 1377-1437, 1420-1435 | |

UNVERIFIED (not stated): how Skroutz decides that a spec repeats a dedicated field (by name? in which language?); any limit
on the number of specs or the length of a name or value; whether `<specifications>` after `<variations>` (where 013 and
014 already put their nodes) and CDATA in a `spec` pass the Data Feed Validator (`http://validator.skroutz.gr`), or a
field present on some products only: QA, NEEDS HUMAN. BestPrice ignores nodes it does not know (Theo, 2026-12-04).

Local code, read 2026-12-05 (WooCommerce 11.3.1, PHP 8.2.35, libxml 2.10.4):
- `read_attributes()` (`class-wc-product-data-store-cpt.php:613-660`) loads each taxonomy attribute's terms with
  `wc_get_object_terms()` → `get_the_terms()`: they are in the object term cache after `wc_get_product()`.
  `WC_Product::set_attributes()` (`abstract-wc-product.php:1315-1325`) keys them by `sanitize_title( name )` and sorts them
  by position (the order of the product page).
- A variation's attributes are `sanitize_title( parent attribute name )` → term slug, read at load by
  `wc_get_product_variation_attributes()` (`wc-product-functions.php:1192`); `''` is "Any".
  `WC_Product_Variation::get_attribute()` calls `get_term_by()` per call (`class-wc-product-variation.php:144-162`): not used.
- `wc_get_attribute_taxonomies()` (`wc-attribute-functions.php:55-85`) returns the rows of Products → Attributes
  (`attribute_name`, `attribute_label`) from the object cache, else the transient `wc_attribute_taxonomies`, else one query.
  The plugin already reads labels this way (`class-dc-skroutz-feed-setting-values.php:398`,
  `class-dc-skroutz-feed-optional-fields-form.php:238`).
- `SimpleXMLElement::addAttribute()` escapes the value: `Dolce & "G" <x>` is written `Dolce &amp; &quot;G&quot; &lt;x&gt;`,
  a tab and a newline as `&#9;` and `&#10;`; a CDATA value holding `]]>` is split into two sections and parses back
  intact (`php -r` checks, 2026-12-05). `addChildCData()` of `admin/mod_simplexml.php` returns nothing.
- XML stage memory, scratch benchmark 2026-12-05 (100,000 products, SimpleXML tree, `asXML()`, `loadXML()`, `saveXML()` as
  in `saveXML()`; peak working set by `getrusage()`): 0 specs 90 MB, 1 spec 244 MB, 5 specs 726 MB, so about 1.2 KB per
  spec and 0.34 KB per `<specifications>`; 500,000 specs added 2.0 s. With the SimpleXML tree freed before `loadXML()`:
  50 MB and 407 MB (−44 %), the output the same.
- WooCommerce's selectWoo (`assets/js/selectWoo/selectWoo.full.js`) reads `data-*` attributes into its options before its
  defaults (`Options`, lines 5052-5059 and 5133-5156), and `maximumSelectionLength > 0` turns the limit on (4731-4736):
  `data-maximum-selection-length="10"` on the select needs no JS change.
- `Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER` is 600 s; `saveXML()` writes a temporary file and renames it.

## Design notes (the "For the architect" points)
1. **Name:** the attribute's label as it is in Products → Attributes (`attribute_label` of `wc_get_attribute_taxonomies()`,
   as the plugin reads labels elsewhere), read once in the constructor. No translation is handled (Theo, 2026-12-06: Skroutz
   reads attribute names well). Skroutz's own examples are labels (`Material`, `Type`). Open question 2.
2. **Value:** the product's terms joined with `, ` in one spec, as 013's attribute fields. One spec per term would keep only
   the last (a repeated name: the last counts). Open question 3.
3. **Order:** the product's attribute order (the product page), not the setting's (selectWoo posts the list order anyway).
4. **Variations** (open question 4): an attribute used for variations gives each entry the distinct values of its own
   variations. A colour group (or any non-size group, e.g. 803) has one combination of non-size values, so one term; a
   variation with "Any" gives the parent's terms (the entry stands for all of them). Size items get no specs (Skroutz has
   none in `<variation>`), and a size attribute is in `<size>`, so it is skipped (5).
5. **Skip "for that product"** (Theo's guidance, open question 5): an attribute is left out of an entry when a node it is
   configured for has a value in that entry: `manufacturer`, `color`, `size` (their settings) and `season`, `size_fit`,
   `author`, `country_of_origin` (013 source `attribute`). Checked on the entry's node, so nothing is lost where that node
   stays empty (Season ← an attribute used for variations on 803: no `<season>`, so 804 and 805 get the spec). Not the
   name's title attributes (the name is no dedicated field) and not MPN or EAN (they never come from attributes).
6. **Node shape:** `'specifications' => [ name => value ]`, the last key, added with `+=` after the merge (26 of 32 slots,
   013 Design notes 3): the cheapest shape, and "the last counts" by itself. Equal maps of one product share one array.
7. **Writer:** `xmlProcess()` writes no XML attributes today; added lines hand the `specifications` key to `write_xml()`
   (`addAttribute()`, value as CDATA through the CDATA list entry `spec`, the only changed creator line besides task 4).
8. **Hidden attributes** ("Visible on the product page" unticked) are read too, as in 013 (open question 6).
9. No new ability; the registry entry gives the change log (DCP-019); the `optional_fields` check covers the status, so
   `Agent_Status` (594 lines, limit 600) changes one line.
10. **Cap** (performance review, open question 1): at most 10 chosen attributes, so K (specs per entry) ≤ 10. Held in
    `slugs()`, so what is stored is what is used whoever writes the option (the form, `update-setting`, a filter); the
    select refuses an 11th choice. Theo's guidance named no cap; the libxml cost per spec (Performance budget) asks for one.

## Requirements
Reader and writer (`Dicha_Skroutz_Feed_Specifications`)
1. `slugs( $raw )`: a non-array gives `[]`; scalar items as trimmed strings; `''` dropped; duplicates by key (2) dropped, the
   first kept; order kept; then the first `MAX_CHOSEN` (10) kept, a missing attribute counting like any other.
   `stored_slugs()` = `slugs( get_option( OPTION, [] ) )`.
2. Taxonomy of a slug: as is when it starts with `pa_`, else `pa_<slug>`; its key `sanitize_title( taxonomy )`.
   `own_nodes( array $options )`: key → node names, from the lists `$options['manufacturer']`, `['color']`, `['size']` →
   `manufacturer`, `color`, `size`, and from each config of `$options['optional_fields']` whose `source` is `attribute`
   with a non-empty `attribute` → its field name; each node once per key. Non-array options and non-string items are
   ignored.
3. `__construct( array $slugs, array $own_nodes )`: the chosen keys are those of `slugs( $slugs )` whose taxonomy exists
   (`taxonomy_exists()`, once each). Labels, when a key is chosen: one `wc_get_attribute_taxonomies()` call; a chosen
   slug's label is the `attribute_label` of the row whose `attribute_name` is the slug without `pa_`, decoded with
   `wp_specialchars_decode( ENT_QUOTES )`, control characters to spaces, trimmed; no such row or `''` → the slug. Kept for
   the object's life. No translation (open question 2).
4. `values( WC_Product $product )` (a simple product or a variable product's parent): no chosen key → `[]` and no product
   method called. Else, in the order of `$product->get_attributes()`, each chosen key whose attribute is a
   `WC_Product_Attribute` with `is_taxonomy()`: terms `wc_get_object_terms( $product->get_id(), $attribute->get_name() )`;
   `value` their names decoded (`wp_specialchars_decode( ENT_QUOTES )`) joined with `, `, control characters to spaces,
   trimmed, cut to 1,024 characters (`mb_substr`) when longer; `terms` slug → decoded name when the product is variable and
   `get_variation()` is true, else `[]`. An item whose `value` is `''` is left out.
5. `nodes( array $values, array $node_data )`: per item in order, left out when any node of `own_nodes[ key ]` holds a
   scalar in `$node_data` whose trimmed string is not `''`; else `name => value` (a later item with the same name replaces
   the value). Empty → `[]`, else `[ 'specifications' => map ]`.
6. `for_node( WC_Product $product, array $node_data )` = `nodes( values( $product ), $node_data )`.
7. `for_group( array $parent_values, array $group_variations, array $node_data )`: an item with `terms` gets the entry's
   value from each variation's `get_attributes()[ key ]` (a slug; missing = `''`): any `''` → the item's `value` (the
   parent's terms); else the distinct `terms[ slug ]` in order of first appearance joined with `, ` (a slug not in
   `terms` adds nothing); `''` → the item is left out. Items without `terms` stay as they are. Then `nodes()`. When the
   result equals the one returned by the previous call since the last `values()`, that same array is returned. Reads no
   meta, term or option.
8. `write_xml( SimpleXMLElement $product_node, array $specs, bool $cdata )`: name (cast to string) and value (scalars only)
   with control characters to spaces and trimmed; a pair with an empty name or value is skipped; none left → nothing is
   written; else one `<specifications>` child of `$product_node` with a `<spec>` per pair, the value as CDATA when
   `$cdata`, else as text escaped with `htmlspecialchars( ENT_XML1 | ENT_QUOTES, 'UTF-8' )`, and the XML attribute `name`
   set with `addAttribute()`. It keeps no reference to `$product_node`, a node it adds or their document after it returns
   (no static, no property, nothing returned): one would keep the whole tree alive and task 4 would free nothing.

Feed
9. Creator, only added lines: `init_options()` adds `'specifications' => Dicha_Skroutz_Feed_Specifications::stored_slugs()`
   after `optional_fields`; `init_data_helper()` builds `$this->specifications` from `$this->options['specifications'] ?? []`
   and `own_nodes( $this->options )`.
10. Simple: after the 014 `+=`, `$node_data += $this->specifications->for_node( $product, $node_data );`. Variable: before the
    group loop `$specs_parent_values = $this->specifications->values( $product );`, and after the 014 `+=` in the loop
    `$node_data += $this->specifications->for_group( $specs_parent_values, $variations_group['group_variations'], $node_data );`.
    Both before `dicha_skroutz_feed_custom_node_data`.
11. `xmlProcess()`: right after `$node_name` is set, a `specifications` key with an array value goes to `write_xml(
    $xml_data, $value, in_array( 'spec', $this->fields_in_cdata, true ) )` and the loop continues. `decide_nodes_for_cdata()`:
    the default list ends with `'spec'`.
12. Against `git merge-base HEAD origin/dev`, the creator's diff has only added lines except `'expiration_date'` gaining a
    comma (and task 4's line). Nothing chosen (option missing or `[]`, or only missing attributes): node arrays and feed
    file as on the base.
13. Node warnings: `check_node()` checks each pair of an array `specifications`: the `general.html` pattern in the name or the
    value → hit `specifications.html` (section and field `specifications`, value `<name>: <value>`). `rule_ids()` has it.
14. Rules file: `## Specifications {#specifications}` after `expiration_date`, in the others' format: `Node: \`specifications\`,
    one \`spec\` per specification ...`, `Required: no. Max: none stated.`; the facts above (EN and EL wording, catalogue
    enrichment, no HTML, last name counts, ignored for dedicated fields with the list, product level only); how the
    plugin writes it (label, `, `, variations, skip rule); `Plugin checks: specifications.html`. `other_fields` keeps
    Wholesale Price and InStock. Header date unchanged (2026-12-05). 37 sections.

Settings page
15. Section text gains: "Specifications also read the attributes used for variations: each entry gets the value of its own
    variations."
16. Row "Specifications" after Expiration Date, `Optional_Fields_Form::render_specifications()`: a select, id and
    `name="dicha_skroutz_feed_specifications[]"`, class `select-woo-input`, `multiple`, one option per
    `wc_get_attribute_taxonomies()` row (value `attribute_name`, label `attribute_label`), the stored ones selected, and each
    stored slug not in the list as an extra selected option "<slug> (not found)", `data-maximum-selection-length="10"`.
    Description: at most 10 attributes; each chosen attribute is
    written for the products that have it, its name as the name and its values joined with commas as the value, example
    `<spec name="Υλικό">Βαμβάκι</spec>`; not repeated where its value goes to its own field (Manufacturer, Color, Size or a
    field above); an attribute used for variations gives each entry its own value. All escaped; no JS change (the page's
    selectWoo init covers the class).
17. `register_setting()` (type `array`) with a new `sanitize_specifications( $input, string $option = '' ): array` =
    `Dicha_Skroutz_Feed_Specifications::slugs( $this->sanitize_attribute_list( $input, $option ) )` (a truncated save keeps
    the stored value; more than 10 → the first 10); autoload off through the registry; registry entry `specifications`
    with `sanitize` `sanitize_specifications` (AI abilities).

AI, status, release
18. `Optional_Fields_Status::check( array $configs, array $specifications = [] )`; `Agent_Status::check_optional_fields()`
    passes `Dicha_Skroutz_Feed_Specifications::stored_slugs()`. In use: "Specifications (<n> attribute(s))"; problem, a slug
    whose taxonomy does not exist: "Specifications: the attribute nope does not exist." / "the attributes nope, gone do not
    exist." (at most 10 named, then "and <n> more"); `off` only when no field and no specification is used.
19. `Setting_Values::SETTINGS` gains `'specifications' => ''`; the `list-setting-values` description reads "manufacturer, color,
    size, title_attributes and specifications store attribute slugs without pa_ ...".
20. `README.txt` under `= Unreleased =`: "Feature: The feed can include Skroutz Specifications: the product attributes chosen
    in the settings, each with its name and values." `.pot` regenerated.
21. Docs (docs-writer): user guide (the row, the skip rule, variations, the example), support agent guide (the setting, the
    status line, the rule id, the node in `preview-product-entry`), developer guide (class, creator lines, node shape, CDATA
    entry, task 4).

XML stage memory (task 4)
22. `saveXML()`: `$dom->loadXML( $xml_data->asXML(), LIBXML_PARSEHUGE );` becomes `$xml_string = $xml_data->asXML();`,
    `unset( $xml_data );`, `$dom->loadXML( $xml_string, LIBXML_PARSEHUGE );`, `unset( $xml_string );`. Nothing else changes.
    The `unset()` frees the tree only while nothing else holds it or one of its nodes: `$xml_data` is local to `saveXML()`,
    `xmlProcess()`'s sub nodes are locals, `write_xml()` keeps none (requirement 8), and no task adds one.

## Interfaces
- `includes/fields/class-dc-skroutz-feed-specifications.php` → `Dicha_Skroutz_Feed_Specifications` (new): `OPTION =
  'dicha_skroutz_feed_specifications'`, `NODE = 'specifications'`, `SPEC = 'spec'`, `MAX_VALUE = 1024`, `MAX_CHOSEN = 10`;
  `public static slugs(
  $raw ): array`; `public static stored_slugs(): array`; `public static own_nodes( array $options ): array`; `public
  __construct( array $slugs, array $own_nodes )`; `public values( WC_Product $product ): array`; `public nodes( array $values,
  array $node_data ): array`; `public for_node( WC_Product $product, array $node_data ): array`; `public for_group( array
  $parent_values, array $group_variations, array $node_data ): array`; `public static write_xml( SimpleXMLElement
  $product_node, array $specs, bool $cdata ): void`.
  - `own_nodes()` with Season ← `yliko`: `{ "pa_brand": [ "manufacturer" ], "pa_color": [ "color" ], "pa_megethos": [ "size" ],
    "pa_yliko": [ "season" ] }`: attribute key → node names (strings); `{}` when nothing is configured.
  - `values( 803 )`: `{ "pa_yliko": { "name": "Υλικό", "value": "Μέταλλο, Ξύλο", "terms": { "metallo": "Μέταλλο", "xylo":
    "Ξύλο" } } }`: keyed by attribute key in product order; `name` the label, never `""`; `value` the product's term names,
    never `""`, at most 1,024 characters; `terms` slug → name only for an attribute used for variations on a variable
    product, else `[]`. Strings only.
  - `nodes()`, `for_node()`, `for_group()`: `{ "specifications": { "Υλικό": "Μέταλλο" } }` (803's entry 804), `[]` when no
    spec: name → value, both non-empty strings (a name like `2024` becomes an int key in PHP; the writer casts it back).
  - Node of 370 with Υλικό and Διαθεσιμότητα chosen, last key: `"specifications": { "Υλικό": "Μέταλλο, Ξύλο",
    "Διαθεσιμότητα": "Διαθέσιμο σε 4-10 μέρες" }`. XML, last in the product (after `<variations>` and the 013/014 nodes):
    `<specifications><spec name="Υλικό"><![CDATA[Μέταλλο, Ξύλο]]></spec><spec name="Διαθεσιμότητα"><![CDATA[Διαθέσιμο σε
    4-10 μέρες]]></spec></specifications>`.
- Changed: `Dicha_Skroutz_Feed_Creator` (private `?Dicha_Skroutz_Feed_Specifications $specifications = null`, the lines of
  requirements 9 to 11, task 4's line); `Dicha_Skroutz_Feed_Node_Warnings::check_node()`, `rule_ids()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Form` (`public render_specifications( array $args ): void`, `print_section_info()`);
  `Dicha_Skroutz_Feed_Settings::register_plugin_settings()` and the new `public sanitize_specifications( $input, string
  $option = '' ): array`; `Dicha_Skroutz_Feed_Settings_Registry::entries()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Status::check( array $configs, array $specifications = [] ): array`;
  `Dicha_Skroutz_Feed_Agent_Status::check_optional_fields()`; `Dicha_Skroutz_Feed_Setting_Values::SETTINGS`; the
  `list-setting-values` description; `Dicha_Skroutz_Feed::load_dependencies()` (the new file after the 014 ones).
- Option `dicha_skroutz_feed_specifications`: `[ "yliko", "availability" ]`, attribute slugs as in Products → Attributes
  without `pa_`, at most 10, `[]` or missing: none; autoload off; deleted by `uninstall.php`'s `dicha_skroutz_feed_%`. Creator options
  key `specifications` (the same list).
- `get-status` row `optional_fields`: `{ "state": "ok", "message": "In use: Season (the attribute yliko), Specifications (2
  attributes)." }`; `attention`: "Specifications: the attribute nope does not exist.".
- `list-setting-values` `specifications`: `"value_kind": "attribute_slug"`, `"taxonomy": null`, `"stored": [ { "value":
  "yliko", "name": "Υλικό", "path": null, "exists": true } ]`.
- Rule id `specifications.html`. No new table, meta, hook, Action Scheduler action or ability.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 1 to 8 (slugs: non-array, non-scalar items, `pa_yliko` and `yliko` as one, order, 12 items with a duplicate → the first 10 distinct; the label from `wc_get_attribute_taxonomies()` decoded, no row or an empty label → the slug, nothing chosen → no call; `own_nodes()` from the three lists and the 013 configs, a config with another source ignored; `values()`: product order, an attribute not chosen or not on the product, a custom attribute ignored, names decoded and joined, a 2,000-character value cut to 1,024, a missing taxonomy dropped, nothing chosen calls no product method, `terms` only for a variation attribute of a variable product; `nodes()`: skipped when its own node has a value, kept when that node is empty or absent, two attributes with one label keep the later value; `for_group()`: the entry's own term, distinct values joined, Any → the parent's value, a slug not among the parent's terms gives no spec, other items unchanged; `write_xml()`: `&`, `"`, `<` in a name escaped, a CDATA value with `]]>` parses back intact, escaped text without CDATA, control characters, empty pairs skipped, nothing left writes no `<specifications>`) | `SpecificationsTest` |
| 2 | regression: nothing chosen keeps today's keys (existing test); logic: a simple node ends with `specifications`; each group node of a variable product gets its own entry's value; an attribute set as Color is skipped where the group has `color` and kept where it has none; the CDATA list ends with `spec`; `specifications.html` on a name and on a value; 37 section ids in order | `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest` |
| 3 | logic: `stored` of `specifications` lists each slug with its name, `exists` false for a deleted one; `value_kind` `attribute_slug`; `sanitize_specifications()`: 11 posted → the first 10, a nested item dropped, nothing posted → `[]`, a truncated save keeps the stored list (the cap that bounds the budget) | `SettingValuesTest`, `SettingsSanitizeTest` |
| 4 | none: output only; the byte-for-byte criterion and the cost check (C) prove it | |
| 5 | none: measurement, no code | |

None for the status lines, the form row and the registry entry (status text, output, wiring: QA). Existing tests to change,
the spec as the reason: `CreatorPreviewTest::test_cdata_list_holds_the_optional_nodes` (ends with `spec`),
`RulesFileTest::SECTION_IDS` (37). Test files that require the creator also require the new class;
`tests/support/class-fake-wc-products.php` gains what the tests need (variation attributes, term objects with slug and name).

test-engineer: yes, for `SpecificationsTest`: these values go to Skroutz and BestPrice for every product and entry, and the
variation, skip and escaping rules are what a wrong reading breaks silently. The implementer writes the other tests.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder, `$S` the scratchpad; set the option
with `php wp-cli option update dicha_skroutz_feed_specifications '<json>' --format=json`; restore all you change (the option
does not exist today: delete it at the end). Stored today: Manufacturer `brand`, Color `color`, Size `megethos`, `μεγεθος`.
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] Requirement 12: `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'` prints only the `'expiration_date'` line (with task 4 also the `loadXML` line).
- [ ] Byte for byte (testing.md → Comparing generated output, as in spec 013): `diff` without `<created_at>` prints nothing
      (a) with the option missing, (b) after saving the page with nothing chosen.
- [ ] `["yliko","brand","color","megethos","availability"]`, generate: 370 `Υλικό` `Μέταλλο, Ξύλο` then `Διαθεσιμότητα`;
      776-21 and 776-22 only `Υλικό` `Ξύλο`; 784 no `<specifications>`; 804 `Υλικό` `Μέταλλο`, 805 `Ξύλο`; values in CDATA,
      `<specifications>` last in each product.
- [ ] Also Season `{"source":"attribute","attribute":"yliko"}`: 370 and 776-* have `<season>` and no `Υλικό` spec; 804 and
      805 keep theirs (no `<season>`). Restore Season.
- [ ] Access `read_changes` (precondition the human sets): `update-setting` `specifications` with 11 slugs previews only
      the first 10 (no apply); `["yliko"]` previews and applies after the yes; `list-setting-changes` has it via `ability`; `list-setting-values` `specifications` gives the
      Interfaces example; `get-status` `optional_fields` `ok` with "Specifications (1 attribute)", `attention` with
      `["nope"]`; `preview-product-entry` 370 shows `specifications`; `get-skroutz-feed-rules` 37 sections, `{ "sections": [
      "specifications" ] }` ends with `Plugin checks: specifications.html`.
- [ ] Cost check (task 5): numbers within the limits of the Performance budget, in the PR.
- [ ] NEEDS HUMAN, Skroutz validator: the feed of the fourth criterion. Result in the PR; a refusal goes to Theo.

## Tasks
1. Reader and writer (requirements 1 to 8). Files: new `includes/fields/class-dc-skroutz-feed-specifications.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/support/class-fake-wc-products.php`. Tests: `SpecificationsTest`
   (test-engineer).
2. Feed, warnings, rules (requirements 9 to 14). Files: `admin/class-dc-skroutz-feed-creator.php` (added lines, the comma),
   `includes/class-dc-skroutz-feed-node-warnings.php`, `includes/reference/skroutz-feed-rules.md`, the test files that require
   the creator. Tests: `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest`; then byte for byte.
3. Settings, AI, release (requirements 15 to 21): field and registry entry of the settings class of DCP-016
   (`patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`); the change log of DCP-019
   (`patterns/DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php`, not edited) follows the registry; the
   plugin's parts of DCP-020 (`patterns/DCP-020-ai-abilities/includes/ai/class-{{SLUG}}-abilities.php`, not edited). Files:
   `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`, `-optional-fields-status.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `-settings-registry.php`, `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-setting-values.php`, `includes/ai/class-dc-skroutz-feed-setting-values-abilities.php`,
   `README.txt`, the `.pot`, `tests/unit/SettingsSanitizeTest.php`. Tests: `SettingValuesTest`, `SettingsSanitizeTest`.
4. XML stage memory (requirement 22). Files: `admin/class-dc-skroutz-feed-creator.php`. No tests; byte for byte again.
5. Cost check (Performance budget), after the last task, no code. No tests.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations; worst case 290,000 entries (40,000 simple + 250,000 one-variation colour
groups under 10,000 parents); 300 attribute taxonomies, 20,000 terms per attribute (only a product's own terms are read);
K specs per entry, K ≤ 10 by the cap (requirement 1, open question 1); shared hosting, no object cache; one run over the
catalogue (spec 005). Decimal units (1 MB = 1,000 KB).
- Queries: +1 per run and per preview (the option, autoload off); labels: one `wc_get_attribute_taxonomies()` per run and
  per preview, in the constructor (object cache, else transient: usually 0, at most 2 queries). Per product and per
  variation 0: terms from the object term cache that `read_attributes()` filled, variation slugs from the loaded variation,
  no `get_term_by()`.
  Storefront: 0 (the class file loads). No index needed: no new query.
- Loops, all over data WooCommerce already loaded for the product: its attributes (membership by `isset` on the chosen
  keys, never a scan of the 300); one attribute's terms of that product; the variations of one group (already loaded by
  `get_available_variations()`); one entry's map in `write_xml()` (≤ 10 pairs). Nothing grows with the catalogue but the
  existing loop.
- Per entry with K specs (the per-spec numbers measured, External API facts):
  - libxml, outside `memory_limit`: 0.34 + 1.2·K KB (an XML attribute and a text node per spec, twice 013's 0.6 KB per
    value); with task 4, −44 % measured: 0.19 + 0.67·K KB. Task 4 cuts the rest of the stage (the feed without specs) by
    44 % too.
  - PHP, inside `memory_limit`: the map (zend_array 56 B + 32 B per bucket + 8 B of hash per bucket: 376 B for K ≤ 8, 696 B
    for K ≤ 16, 1,336 B for K ≤ 32) + 48 B per joined value; labels kept once in the object, a one-term value shares the
    term's name. Worst: every entry its own map (a variation attribute chosen), a simple entry with K values, a group entry
    with 1 (the others share the parent's strings): 40,000 × (map + 48·K) + 250,000 × (map + 48). Typical (no variation
    attribute chosen): one map per parent shared by its entries (requirement 7). The node table stays at 32 slots (+0).
  - CPU: reading ~40 µs per chosen attribute a product has (013's estimate for `get_the_terms()` and decoding), `nodes()` /
    `for_group()` ~10 µs per entry, writing, parsing and serializing 4 µs per spec (measured): 50,000·K·40 µs + 290,000 ×
    10 µs + 290,000·K·4 µs.

| K | libxml, 290,000 entries (without / with task 4) | libxml, 50,000 simple (without / with) | PHP worst | CPU |
|---|---|---|---|---|
| 5 | 1.84 GB / 1.03 GB | 317 / 178 MB | ≈ 131 MB | ≈ 19 s |
| 10 (the cap) | 3.58 GB / 2.0 GB | 617 / 345 MB | ≈ 233 MB | ≈ 35 s |
| 20 (no cap) | 7.06 GB / 3.94 GB | 1.22 / 0.68 GB | ≈ 438 MB | ≈ 66 s |

  Check of the K = 10 row: 290,000 × (0.34 + 12) KB = 3.58 GB, 290,000 × (0.19 + 6.7) KB = 2.0 GB; 40,000 × (696 + 480) B
  + 250,000 × (696 + 48) B = 47 + 186 MB; 20 + 2.9 + 11.6 s. A typical shop of 20,000 entries at K = 10: 247 MB of libxml,
  138 MB with task 4. All of it comes on top of 013's and 014's ≈ 1.1 GB at the target.
- Failure mode: the XML stage runs at the end of the run, in one process. Past the host's per-process memory limit (an LVE
  on CloudLinux shared hosting, which counts libxml too) the process is killed with no PHP error; the generation lock stays
  until it is stale (600 s) and the feed stays on the previous file (temporary file and rename). Past `memory_limit` the PHP
  side ends with a fatal error, the feed the same. This is why the cap and task 4 ship with 016.
- Settings page: one `wc_get_attribute_taxonomies()` (cached), one multi-select of ≤ 300 attributes (not terms): no AJAX.
  `get-status`: the option and `taxonomy_exists()` per chosen slug, in memory.
- Cost check (task 5), commands named so that every run measures the same. Fixture `php wp-cli eval-file
  wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php create 1000 variable 10 fields`
  (1,000 parents with `dcperffit` = 2 terms, 10,000 one-variation groups in `pa_color`); option `["dcperffit","color"]`.
  - Microbenchmark, branch: `php wp-cli eval '$s = new Dicha_Skroutz_Feed_Specifications( Dicha_Skroutz_Feed_Specifications::stored_slugs(), [] ); $tv = 0; $tg = 0; $np = 0; $ng = 0; foreach ( get_posts( [ "post_type" => "product", "post_status" => "any", "posts_per_page" => -1, "fields" => "ids", "meta_key" => "_dc_perf_fixture" ] ) as $id ) { $p = wc_get_product( $id ); $vars = $p->is_type( "variable" ) ? $p->get_available_variations( "objects" ) : []; $a = hrtime( true ); $v = $s->values( $p ); $tv += hrtime( true ) - $a; ++$np; foreach ( $vars as $var ) { $a = hrtime( true ); $s->for_group( $v, [ $var ], [] ); $tg += hrtime( true ) - $a; ++$ng; } wp_cache_flush_runtime(); } printf( "parents %d us_values %.1f groups %d us_group %.1f\n", $np, $tv / 1e3 / max( 1, $np ), $ng, $tg / 1e3 / max( 1, $ng ) );'`.
    Limits: `us_values` ≤ 150, `us_group` ≤ 20.
  - Expected counts, before the fixture is created: on the task 3 commit, generate with (A)'s and with (B)'s options and
    count `grep -o '<spec ' <feed> | wc -l` (not `grep -c`: with `dicha_skroutz_feed_format_output` false the feed is one
    line, as in 014): D_A and D_B, the demo products' specs (776-21, 776-22 and the other `pa_color` entries in (A)).
  - Full runs: spec 013's command (Performance budget → "Full run"), 3 fresh processes per side, same fixture and options,
    medians. (A) and (B) measure the specs without task 4 (whose −44 % would hide them): the branch at the task 3 commit
    (`switch --detach <task 3 sha>`) against the base (`switch --detach <merge-base>`).
    (A) Color `[]` (the colour attribute becomes a spec, every entry its own map): count 20,000 + D_A; queries ≤ base + 3,
    growth ≤ base + 8 MB (10,000 × ~0.45 KB ≈ 4.5 MB expected), maxrss ≤ base + 40 MB (10,000 × 2.74 KB ≈ 27 MB expected).
    (B) Color `["color"]` (the colour spec skipped, maps shared): count 10,000 + D_B; queries ≤ base + 3, growth ≤ base + 3
    MB, maxrss ≤ base + 25 MB (≈ 15 MB expected).
    (C) Task 4: the branch at HEAD with (A)'s options against the base: branch maxrss ≤ base maxrss; both numbers and the
    difference in the PR.
  - Then `delete` (marker count 0), restore Color `["color"]` and delete the option.
- No external API (0 calls), no HTTP, no order read, no scheduled action.

## Security notes
- No new entry point: one field on the existing form (`options.php`, the `settings_fields()` nonce, `manage_options` through
  `option_page_capability_*`), sanitized by `sanitize_specifications()` (the existing `sanitize_attribute_list()`: scalars,
  `wc_clean()`; then `slugs()`, at most 10), escaped on output. No secret.
- Abilities: the existing `list-settings`, `update-setting` (preview, `preview_token`, the person's yes, change log) and
  `list-setting-values`, at their levels. An assistant at `read_changes` can add an attribute, hidden ones included, to the
  public feed only after the person's yes on a preview that names it (as F-UP-013-02 for meta keys).
- XML: names through `addAttribute()` (escaped by libxml), values as CDATA (libxml splits `]]>`) or escaped text, control
  characters removed: no XML injection.

## AI abilities (MCP)
- `get-status`: the check `optional_fields` covers Specifications (requirement 18). `get-last-errors`: no new area (an
  attribute without terms is no error).
- Registry entry `specifications`: type `list`, key null, `secret` false, `agent` true (spec 005), label Specifications,
  `sanitize` `sanitize_specifications`, description: 'Product attributes written as Skroutz specifications (node
  specifications, one spec per attribute: its label as name, its terms joined with ", " as the value): the whole new list as
  a JSON array of attribute slugs as in Products > Attributes, without pa_, at most 10 (only the first 10 are kept); []
  writes none. Size and Color may be chosen: an
  attribute is not repeated in an entry whose own node already holds its value (manufacturer, color, size, season,
  size_fit, author, country_of_origin). An attribute used for variations gives each entry the value of its own variations.
  Names, and the slugs of attributes not stored yet: list-setting-values.'
- `list-setting-values` `specifications` (requirement 19); `explain-product` and `preview-product-entry` show the node and
  `specifications.html`; `get-skroutz-feed-rules` the section.
- No custom ability: reading the setting with names (`list-settings`, `list-setting-values`), changing it (`update-setting`,
  preview and yes, change log), the result per product (`preview-product-entry`) and the rules (`get-skroutz-feed-rules`)
  are covered. A spec has no value of its own to edit: it comes from the product's attributes. Human-only as before: the
  access level.

## Browser check
Local site in Theo's own Chrome (Claude in Chrome), admin logged in; no access level needed (the abilities are checked in
the Acceptance criteria). Delete the option at the end.
1. Settings page, "Optional product fields": the section text has the variations line; a seventh row "Specifications" after
   Expiration Date, a multi-select listing Brand, Color, Διαθεσιμότητα, Μέγεθος, Υλικό, Ελληνικό μέγεθος, Ελληνικό χρώμα;
   the description says at most 10 attributes and shows `<spec name="Υλικό">Βαμβάκι</spec>`.
2. Choose Υλικό, Color and Διαθεσιμότητα, Save: "Settings saved.", the three still selected after reload.
3. Generate with the page's button, open http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/skroutz.xml: 370 has
   `<specifications>` with `Υλικό` then `Διαθεσιμότητα`; 776-21 only `Υλικό` (Color is in `<color>`); 804 `Υλικό` `Μέταλλο`;
   784 none.
4. `php wp-cli option update dicha_skroutz_feed_specifications '["yliko","nope"]' --format=json`, reload: Υλικό and "nope (not
   found)" selected.
5. Clear the select, Save, generate: no `<specifications>` in the file; then `php wp-cli option delete
   dicha_skroutz_feed_specifications`.

## Open questions
Decided (Theo, 2026-12-06; also in `docs/decisions.md` → 016):
1. 016's cost at the XML stage (Performance budget, the table: libxml memory outside `memory_limit`, 1.2 KB per spec per
   entry)? Decided: accepted with a cap of 10 chosen attributes (requirements 1, 16, 17; the K = 10 row) and task 4 in
   scope. Streaming (F-UP-013-01) stays later; it would allow the cap to be raised.
2. The spec's `name`? Decided: the attribute's label as it is in Products → Attributes, with no translation handling
   ("Skroutz is very flexible in reading the attribute correctly"): `attribute_label` of `wc_get_attribute_taxonomies()`
   (Design notes 1, requirement 3).
3. Several terms in one spec, joined with `, `? Decided: yes.
4. An attribute used for variations: each entry its own variations' value, "Any" the parent's terms, no specs in size
   items? Decided: yes.
5. Skip an attribute only where its own node has a value in that entry? Decided: yes.
6. Attributes hidden from the product page are written too when chosen? Decided: yes.
7. Custom (per-product) attributes? Decided: not now; a later spec, with no place in the order yet.
- Kickoff: browser QA yes, in Theo's own Chrome (Claude in Chrome); parallel specs not asked (013 → 014 → 016 → 015).

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When one is fixed or rejected,
its line is removed and its ID is never used again: the `Next:` line only goes up.

None open: F-UP-016-01 to 07 were fixed in PR #18 at Theo's request.

Next: [F-UP-016-08]
