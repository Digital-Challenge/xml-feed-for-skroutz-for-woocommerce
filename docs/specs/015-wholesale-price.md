# Spec 015: Wholesale Price in the feed

Status: approved (Theo, 2026-12-06; open questions 1 to 6 as recommended) · On hold: not built now (Theo,
2026-12-06), see `docs/decisions.md` → "015, Wholesale Price" · Size: M · Depends on: 016 (merged, PR #18) ·
Branch: feature/015-wholesale-price (created when the work resumes)

Plan: `docs/decisions.md` → "Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)": the Wholesale Price row,
"015, Wholesale Price (last)" and "Common to the four specs". Built on 013, 014 and 016 (`includes/fields/`,
`Optional_Fields::FIELDS`, `Field_Formats`, nodes added with `+=` after the creator's merge, `Optional_Fields_Status`).

## Goal
A shop can send Skroutz its Wholesale Price (`wholesale_price`: the price it buys the product at, without VAT). The
section "Optional product fields" gets a row "Wholesale Price": Not used (the default), Cost of Goods Sold (WooCommerce's
own cost, WooCommerce 9.7 or later with the feature on) or Custom field (a meta key, as in 013, for cost plugins that
keep the cost in post meta). The cost is read from simple products and from each variation (a variation without its own
uses its product's) and written with up to 2 decimals as `price_with_vat` is; an entry with sizes gets the lowest cost
of the sizes it lists. The row says that the feed file is public. Nothing chosen: the same feed byte for byte. Assistants change
the setting with the existing abilities; `get-status`, `explain-product`, the warnings and the rules file know the field.

## Out of scope
- A plugin-owned cost field (Theo, kickoff); attribute, tag or fixed-text sources; quick and bulk edit.
- Removing VAT or converting currency (open question 3): amounts go out as entered, as `price_with_vat` goes out in the
  shop currency.
- WooCommerce 9.5 and 9.6 (experimental COGS with another variation API, External API facts): treated as unsupported.
- A non-guessable feed file name (open question 4). Declaring `cost_of_goods_sold` compatibility (the DCP-005 method stays
  as the pattern): 10.3 and later count every plugin compatible; 9.7 to 10.2 list every undeclared plugin "uncertain".
- `find-products-missing-data` (its four fields were decided in spec 009; a missing cost is no gap),
  `list-setting-values` (the setting stores no ids), `update-product-fields` (no plugin field), `wpml-config.xml` (no text,
  no plugin meta), streaming the XML (F-UP-013-01). New hooks: none; `dicha_skroutz_feed_custom_options` gets the config
  under `optional_fields`, `dicha_skroutz_feed_custom_node_data` sees `wholesale_price`.

## External API facts
**Skroutz.** The EN and EL files of spec 007 (https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb,
`.../index.el.html.md.erb`), read 2026-12-06 with `gh api repos/skroutz/developer.skroutz.gr/contents/<path>`; last commit
of both `843ddc8`, 2026-11-13. EN and EL agree.

| Fact | EN | EL |
|---|---|---|
| Table: Wholesale Price, Decimal, "- (up to 2 decimal places)", required No, example `12.50` | 200 | 203 |
| "The price at which the product is purchased from the distributor, excluding V.A.T." / "Η χονδρική τιμή αγοράς του προϊόντος, χωρίς Φ.Π.Α." | 668 | 697 |
| Up to 2 decimal places; "greater than or equal to `0`"; "must be submitted **without V.A.T.**"; "should be in euros" | 670-676 | 699-705 |
| Example `<wholesale_price>120.50</wholesale_price>`; product example `20.00` right after `<price_with_vat>30.00</price_with_vat><vat>` | 682, 1105-1107, 1157 | 711, 1145, 1197 |
| The size variation table has no Wholesale Price row (product level only) | 822-833 | |
| Price: "retail price including V.A.T", up to 2 decimals, in euros | 377-386 | |
| XSD (outdated, ignored, spec 007): `xs:decimal`, a product child only | 1361, 1412, 1596, 1702 | |

UNVERIFIED (not stated): what Skroutz does with the value; whether it keeps a value after the node disappears; whether the
Data Feed Validator (`http://validator.skroutz.gr`) accepts `wholesale_price` on some products only, or `12.5` (one
decimal: the rule "up to 2" and `xs:decimal` allow it, the examples show two): QA, NEEDS HUMAN. BestPrice ignores nodes it
does not know (Theo, 2026-12-04).

**WooCommerce Cost of Goods Sold (COGS).** Code read 2026-12-06 on GitHub tags (`gh api
repos/woocommerce/woocommerce/contents/plugins/woocommerce/<path>?ref=<tag>`) and in the local WooCommerce 11.3.1.
- `src/Internal/CostOfGoodsSold/CostOfGoodsSoldController.php`: absent at 9.4.0. 9.5.0: feature `cost_of_goods_sold`,
  `is_experimental` true, `enabled_by_default` false ("Feature under active development, enable only for testing
  purposes"). 10.3.0: `is_experimental` false, still `enabled_by_default` false, `default_plugin_compatibility` COMPATIBLE.
  Release post: https://developer.woocommerce.com/2025/10/22/woocommerce-10-3-cogs-comes-to-core-and-mcp-beta/ ("Turn Cost
  of Goods Sold into a non-experimental feature"). Turned on in WooCommerce > Settings > Advanced > Features, "Cost of Goods
  Sold" (https://woocommerce.com/document/woocommerce-cost-of-goods-sold-cogs/); option
  `woocommerce_feature_cost_of_goods_sold_enabled` `yes`/`no` (`CogsAwareUnitTestSuiteTrait.php:14`), saved autoloaded
  (`FeaturesController.php:1000`). Local QA site: `no`.
- API (`includes/abstracts/abstract-wc-product.php`, `includes/class-wc-product-variation.php`): 9.5.0 and 9.6.0 have
  `get_cogs_value(): float` and the variation's `get_cogs_value_overrides_parent()` (meta `_cogs_value_overrides_parent`).
  From 9.7.0 (checked 9.7.0, 9.8.0, 9.9.0, 10.0.0, 10.3.0, 11.3.1): `get_cogs_value(): ?float` (the defined value),
  `get_cogs_effective_value(): float` (as money, null → 0), `get_cogs_total_value(): float` ("the final, actual cost
  value", https://developer.woocommerce.com/2025/05/21/cost-of-goods-soldcogs-is-ready-to-blossom-out-of-beta-this-summer/),
  variation `get_cogs_value_is_additive(): bool` and `get_parent_cogs_effective_value(): float`.
- Every getter except `get_cogs_value_is_additive()` starts with `cogs_is_enabled( __METHOD__ )`
  (`src/Internal/CostOfGoodsSold/CogsAwareTrait.php:20-35`): with the feature off it calls `wc_doing_it_wrong()` ("The Cost
  of Goods sold feature is disabled, thus the method called will do nothing and will return dummy data.") and returns null
  or 0.
- Storage (11.3.1): meta `_cogs_total_value` on products and variations holds the defined value (`''` → null); variation
  meta `_cogs_value_is_additive` `yes`. Loaded into the object only with the feature on: products
  `class-wc-product-data-store-cpt.php:516-541`, variations `class-wc-product-variation-data-store-cpt.php:413-467` (from
  the `get_post_meta( $id )` the read already does). A product's `0` is stored as null, "not set"
  (`adjust_cogs_value_before_set()`, `abstract-wc-product.php:2539`); a variation keeps `0` (`class-wc-product-variation.php:723`).
- Variation total (`get_cogs_total_value_core()`, `class-wc-product-variation.php:737-744`): additive → the parent's
  effective value + its own; else own null → the parent's effective value; else its own. `get_parent_cogs_effective_value()`
  (750-758) calls `wc_get_product( <parent id> )` once per variation object. `get_cogs_total_value()` applies the filter
  `woocommerce_get_product_cogs_total_value( float $total, WC_Product $product )` (since 9.5.0, `abstract-wc-product.php:2599-2617`).
- Admin (11.3.1): "Cost of goods (€)" on the General tab of simple and variable products (variable: "applied as the default
  value for variations"), "Cost (€)" per variation ("Leave blank to use the default value from 'General'")
  (`html-product-data-general.php:110-124`, `html-variation-admin.php:230-256`); no screen for the additive flag (post of
  2025-05-21 above).
- `Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled()`: absent at 6.5.0, present at 7.1.0.
- UNVERIFIED (WooCommerce's docs and posts above do not say): whether a cost is meant with or without tax, and its
  currency. Whether WooCommerce Multilingual copies `_cogs_total_value` to translations (it matters only when the site's
  default language is not Greek: the creator then reads the Greek translations).

## Design notes (the points left to the architect)
1. **COGS from WooCommerce 9.7.0.** `cogs_state()` is `unsupported` below (no `get_cogs_value_is_additive()`), `off` with
   the feature off, else `on`. Only at `on` is a COGS getter called (no `doing_it_wrong`, no missing method; as
   `get_global_unique_id()` in wordpress-plugin.md). Otherwise the source can still be chosen, nothing is written, and the
   row and `get-status` say why. 9.5/9.6 were "for testing" with another variation API: not worth a second code path.
2. **Variations without `get_cogs_total_value()`.** That getter loads the parent with `wc_get_product()` once per
   variation (facts): up to 250,000 product loads. The plugin applies WooCommerce's rule with the public getters and the
   parent it already holds, then WooCommerce's filter `woocommerce_get_product_cogs_total_value`, as the getter does: the
   same amount. Simple products call `get_cogs_total_value()`.
3. **Custom field on variations.** A variation reads its own meta; empty, not an amount or not above 0 → its product's
   value, as COGS defaults variations to the product's cost. One meta key for products and variations.
4. **Entry level only** (Skroutz has no variation node): simple → its amount; a colour group (one variation) → that
   variation's; an entry with several variations (sizes) → the lowest, as the creator takes `min()` of the sizes' prices
   when they have a Skroutz price (open question 1). Over exactly the same set as that `min()`: the size items the entry
   writes, after `get_variations_group_data()` drops the excluded, out-of-stock and erroneous ones
   (`admin/class-dc-skroutz-feed-creator.php:1026-1084`, `1235-1258`). A size the feed does not list never sets the
   entry's cost. The creator records those variations while it builds the items (requirement 11); the group's full
   `group_variations` is not used. Never inside `<variation>`.
5. **Format** as `price_with_vat` (`wc_format_decimal( $x, 2, true )`: dot, at most 2 decimals, trailing zeros trimmed:
   `120.5`, `20`), in pure PHP so the tests need no WooCommerce stub. An amount that rounds to 0 or less writes nothing
   (open question 2). Not CDATA (a number, as `price_with_vat`): the CDATA list does not change.
6. **Off by default and public.** Not used until chosen; the row says the feed file is public (by default
   `wp-content/uploads/dc-export-feeds/skroutz.xml`, open question 4). A developer can keep costs out of one feed type with
   `dicha_skroutz_feed_custom_options` (`optional_fields['wholesale_price']['source']` = `''` for that type).
7. **A seventh entry of `Optional_Fields::FIELDS`** (`entry` true: read from variations, never by
   `Optional_Fields::for_node()`): stored configs, the form loop, the sanitizer and the status come with it. Its reader is
   `Dicha_Skroutz_Feed_Wholesale_Price`, the parsing goes to `Field_Formats`. The node is added with `+=` after the 014
   nodes and before `specifications` (27 of the 32 slots, spec 013 Design notes 3).
8. **`explain-product` gains `wholesale_price`**: what the source holds for the product asked and why nothing is written,
   the support question "I set a cost, why does Skroutz not get it?".

## Requirements
Formats and reader
1. `Value_Source::COGS = 'cogs'`. `Optional_Fields::FIELDS` gains, last, `wholesale_price`: option
   `dicha_skroutz_feed_wholesale_price`, `max` 0, sources `''`, `cogs`, `meta`, `entry` true, `plugin_meta` `''`;
   `label()` "Wholesale Price". Its config has 013's four keys (`attribute`, `text` always `''`). `Value_Source::read()`
   is unchanged (source `cogs` gives `''`).
2. `Field_Formats::amount( string $raw ): ?float`: remove all whitespace (U+00A0 and U+202F too); remove one leading and one
   trailing `€` or `EUR` (any case); one optional leading `-` or `+`; then the first match of: `^\d+$`; `^\d*[.,]\d+$` (one
   separator is the decimal point: `1.234` is 1.234); `^\d{1,3}(\.\d{3})+,\d+$` or `^\d{1,3}(\.\d{3}){2,}$` (dots group
   thousands); `^\d{1,3}(,\d{3})+\.\d+$` or `^\d{1,3}(,\d{3}){2,}$` (commas group). The grouping removed, comma → dot,
   `(float)`, the sign applied. Anything else → null.
3. `Field_Formats::money( float $amount ): string`: `round( $amount, 2 )`; 0 or less → `''`; else `number_format( $x, 2,
   '.', '' )` with trailing zeros, then a trailing dot, removed.
4. `Wholesale_Price::cogs_state(): string` (static), in this order: `unsupported` when `method_exists(
   'WC_Product_Variation', 'get_cogs_value_is_additive' )` is false, or `class_exists(
   'Automattic\WooCommerce\Utilities\FeaturesUtil' )` is false; `on` when `FeaturesUtil::feature_is_enabled(
   'cost_of_goods_sold' )`; else `off`. Computed once per object (requirement 5), never per product.
5. `__construct( array $config, ?string $cogs_state = null )`: the config through `Optional_Fields::sanitize(
   'wholesale_price', … )`; the state is `$cogs_state`, or `cogs_state()` computed only for source `cogs`. The source
   read (`source()`): `meta` with a non-empty meta key; `cogs` at state `on`; else `''`, and then no method reads a product.
   `stored()` (static) = `new self( (array) get_option( OPTION, [] ) )`.
6. `amount( WC_Product $product ): float` (a simple product): `cogs` → `get_cogs_total_value()`; `meta` →
   `Field_Formats::amount( <Value_Source read> ) ?? 0.0`; `''` → `0.0`. `for_node( $product )`: `[ 'wholesale_price' =>
   money( amount ) ]`, `[]` when `money()` is `''`.
7. `parent_amount( WC_Product $parent ): float` (a variable product, once per product): `cogs` →
   `get_cogs_effective_value()`; `meta` → as 6; `''` → `0.0`.
8. `variation_amount( WC_Product $variation, float $parent_amount ): float`: `cogs`: additive → `$parent_amount +
   get_cogs_effective_value()`; else `get_cogs_value()` null → `$parent_amount`; else `get_cogs_effective_value()`; then
   `(float) apply_filters( 'woocommerce_get_product_cogs_total_value', $total, $variation )` (WooCommerce's filter, with a
   `phpcs:ignore` of the prefix sniff naming it). `meta`: its own amount when `money()` of it is not `''`, else
   `$parent_amount`. `''` → `0.0`.
9. `for_group( float $parent_amount, array $written_variations ): array`: `$written_variations` are the variations the
   entry writes (requirement 11), and the method reads only those: `variation_amount()` once per variation; the lowest
   whose `money()` is not `''` → `[ 'wholesale_price' => money( lowest ) ]`; none, an empty list, or source `''` (nothing
   read) → `[]`.
10. `explain( WC_Product $product, ?WC_Product $parent = null ): ?array`: stored source `''` → null. Else the shape of
    Interfaces, with `problem` about the product's own value: `cogs` not `on` → `cogs_unsupported` / `cogs_off`; `meta`
    without a meta key → `no_meta_key` (both: `raw`, `amount` `''`, nothing read). `meta`: `raw` the read value (cut to
    100 characters); `''` → `empty`, `amount()` null → `not_a_number`, `money()` `''` → `not_positive`, else `''`.
    `cogs`: `raw` `(string) get_cogs_value()`, `''` when null; a variation not additive with own null → `empty`; else
    `money()` of its amount `''` → (own null → `empty`, else `not_positive`), else `''`. `amount`: `money()` of 6 (simple),
    7 (variable), 8 (variation, with `parent_amount( $parent )`, `0.0` without a parent); `from_parent` true only for a
    variation whose own value is not used and whose `amount` is not `''`; `additive` the variation's flag (`cogs`), else false.

Feed
11. Creator, only added lines (no existing line changes):
    (a) private `?Dicha_Skroutz_Feed_Wholesale_Price $wholesale_price = null`; `init_data_helper()` builds it from
    `$this->options['optional_fields']['wholesale_price'] ?? []`.
    (b) private `array $entry_written_variations = []` (`WC_Product_Variation[]`), the variations the current entry
    writes, set in `get_variations_group_data()` (as `$this->entry_group_outlet` is per entry): `[]` as the method's first
    line, before the `80-3` check; in the colour branch, after `$variable_group_data = [ … ]`, `[ $variation ]`; in the
    size branch a local `$written_sizes = []` on its own line after the line that sets `$variation_nodes = []`, then after
    each full item's `$variation_nodes[] = [ … ]`, `$written_sizes[ array_key_last( $variation_nodes ) ] = $variation;`
    (the stubs of excluded and out-of-stock sizes are not recorded), and after the error cleanup, in the second `if ( !
    empty( $variation_nodes ) )` next to `$variable_group_data['variations'] = $variation_nodes;`,
    `$this->entry_written_variations = array_values( array_intersect_key( $written_sizes, $variation_nodes ) );`. So it
    holds exactly the items of `variations`, in their order, the set the `min()` of `price_with_vat` runs over; `[]` when
    every size is dropped (the entry is dropped too, error `80-2`).
    (c) Simple: after the 014 `+=`, `$node_data += $this->wholesale_price->for_node( $product );`. Variable: after
    `$entry_parent_values = …`, `$wholesale_parent = $this->wholesale_price->parent_amount( $product );`; in the loop
    after the 014 `+=`, `$node_data += $this->wholesale_price->for_group( $wholesale_parent,
    $this->entry_written_variations );`. Both before the 016 `+=`. Size items get no key.
12. Byte for byte, against `git merge-base HEAD origin/dev`: with the option missing, Not used, `cogs` with COGS off, or
    `meta` with an empty meta key, the node arrays and the feed file are as on the base, and no `doing_it_wrong_run` fires.
13. Node warnings: `node_fields()` after `expiration_date`: `'wholesale_price' => [ 'wholesale_price', 0, [ 'format' ] ]`
    (the existing `^\d+(\.\d{1,2})?$`): rule id `wholesale_price.format`.
14. Rules file: `## Wholesale Price {#wholesale_price}` after `quantity` (the Skroutz table's order), in the others'
    format: `Node: \`wholesale_price\`. Required: no. Max: 2 decimals.`; the facts (purchase price from the distributor,
    without VAT, in euros, `>= 0`, example `120.50`, product level only); how the plugin writes it (WooCommerce's Cost of
    Goods Sold or a custom field, a dot and at most 2 decimals, never 0, the lowest of the sizes the entry lists, no VAT or currency
    change); for the agent: a wholesale price above `price_with_vat / (1 + vat / 100)` usually means a wrong cost (decimals
    read as thousands); the feed file is public; `Plugin checks: wholesale_price.format`. `other_fields` keeps InStock only.
    Header `Read on 2026-12-06 (last commit of the sources 2026-11-13)`. 38 sections.
15. `tests/manual/many-products.php create … [cost]`: every product (each parent) gets `dc_perf_cost` = `12,50` and
    `_cogs_total_value` = `12.5`, every even variation `dc_perf_cost` = `9.80` and `_cogs_total_value` = `9.8`, odd ones
    nothing; `size` applies with `entry` or `cost`. `delete` removes them with the posts.

Settings page
16. Row "Wholesale Price" (the FIELDS loop: after Expiration Date, before Specifications). Select: "Not used", "Cost of
    Goods Sold (WooCommerce)" (`cogs`), "Custom field" (`meta`). Below it, as in 013 (own line, the select's width, no
    visible label, placeholder `Enter meta key…`, aria-label, `autocomplete="off"`): the meta key input; for `cogs` a line
    `p.dicha-skroutz-optional-cogs` by `cogs_state()`: `on` "WooCommerce's Cost of Goods Sold is on: the cost of each
    product and variation is sent."; `off` "WooCommerce's Cost of Goods Sold is off. Turn it on in WooCommerce > Settings >
    Advanced > Features; until then nothing is sent." with the last part a link to
    `admin_url( 'admin.php?page=wc-settings&tab=advanced&section=features' )`; `unsupported` "WooCommerce's Cost of Goods
    Sold needs WooCommerce 9.7 or later; until then nothing is sent." Description: "The price you buy the product at,
    without VAT, in euros, sent with up to 2 decimals; empty, 0 and negative values are not sent. A variation without its
    own cost uses its product's; an entry with sizes gets the lowest cost of the sizes in the feed. A custom field may hold 12.50,
    12,50, 1.234,56 or 1,234.56, with or without €." and, in bold, "Off by default. The feed file is public: anyone who
    knows its address can read the costs you send." Section text adds "Wholesale Price is read from each variation too."
17. `admin/js/dc-skroutz-feed-admin.js` shows `.dicha-skroutz-optional-cogs` only for `cogs` (the meta key only for `meta`,
    as today), on load and on change. Without JavaScript all show and saving works.
18. `register_setting()` (type `array`, `sanitize_wholesale_price( $input ): array` through `sanitize_optional_field()`: a
    truncated save keeps the stored value); autoload off and the change log (DCP-019) through the registry entry
    `wholesale_price` (AI abilities).

AI, status, release
19. `Optional_Fields_Status::check()`: `NAMES` gains `wholesale_price` => `Wholesale Price`; source `cogs`: in use "Wholesale
    Price (WooCommerce's Cost of Goods Sold)"; by `Dicha_Skroutz_Feed_Wholesale_Price::cogs_state()` (called only for this
    source), problem `off` "Wholesale Price: WooCommerce's Cost of Goods Sold is off
    (WooCommerce > Settings > Advanced > Features).", `unsupported` "Wholesale Price: WooCommerce's Cost of Goods Sold needs
    WooCommerce 9.7 or later."; `meta`: 013's rule.
20. `explain-product`: `Product_Explainer::explain()` returns `wholesale_price` = `$this->wholesale->explain( $product,
    <its parent for a variation, else null> )`, computed with the checks, before the entry. Output schema `wholesale_price`
    `[ 'object', 'null' ]`; the description gains the sentence of "AI abilities".
21. `README.txt` under `= Unreleased =`: "Feature: The feed can include the Skroutz Wholesale Price, from WooCommerce's Cost
    of Goods Sold or a custom field (off by default)." `.pot` regenerated.
22. Docs (docs-writer): user guide (the row, the public file, VAT, COGS on, the formats, variations and sizes), support
    agent guide (config, status lines, rule id, the `explain-product` codes), developer guide (class, creator lines, why not
    `get_cogs_total_value()` on variations, keeping costs out of a feed type).

## Interfaces
- `includes/fields/class-dc-skroutz-feed-wholesale-price.php` → `Dicha_Skroutz_Feed_Wholesale_Price` (new): `FIELD` and
  `NODE` `'wholesale_price'`, `OPTION` `'dicha_skroutz_feed_wholesale_price'`, `COGS_ON` `'on'`, `COGS_OFF` `'off'`,
  `COGS_UNSUPPORTED` `'unsupported'`, `MAX_RAW` 100; `public static cogs_state(): string`; `public static stored(): self`;
  `public __construct( array $config, ?string $cogs_state = null )`; `public source(): string`; `public amount(
  WC_Product $product ): float`; `public for_node( WC_Product $product ): array`; `public parent_amount( WC_Product $parent
  ): float`; `public variation_amount( WC_Product $variation, float $parent_amount ): float`; `public for_group( float
  $parent_amount, array $written_variations ): array`; `public explain( WC_Product $product, ?WC_Product $parent = null ): ?array`.
  - Amounts (`amount()`, `parent_amount()`, `variation_amount()`): floats in the shop's currency (euros on Skroutz),
    unrounded, `0.0` for none, negative when a custom field holds one. COGS case of the acceptance criteria: 776 →
    `4.0`; 777 (own null) → `4.0`; 779 (additive, own 1) → `5.0`; 805 (own 0) → `0.0`.
  - `for_group()`'s `$written_variations` (`WC_Product_Variation[]`): the creator's `$entry_written_variations`, the
    entry's written items in the order of `variations` (a colour group: its one variation); it is not the group's
    `group_variations`. 784's entry: `[ <786>, <787> ]`, without 785, which the feed does not list.
  - `for_node()` / `for_group()`: `{ "wholesale_price": "38.5" }` (784's entry): a string, dot, at most 2 decimals, no
    trailing zeros, above 0; `[]` when none. XML, not CDATA, after the 014 nodes and before `<specifications>`:
    `<wholesale_price>38.5</wholesale_price>`. Size items never have it.
  - `explain()` of 842 (custom field `abc`, its parent 776 `1.234,5`): `{ "source": "meta", "meta_key": "dc_qa_cost", "raw":
    "abc", "amount": "1234.5", "from_parent": true, "additive": false, "problem": "not_a_number" }`. `source` the stored
    source (`cogs`, `meta`); `meta_key` `""` for `cogs`; `raw` what the source holds for this product (custom field text
    ≤ 100 characters; COGS: its own defined cost, e.g. `"38.5"`), `""` none; `amount` as the feed formats what applies
    to it, `""` none; `problem` `""` or one of `cogs_unsupported`, `cogs_off`, `no_meta_key`, `empty`, `not_a_number`,
    `not_positive` (a contract). Strings and booleans only; `null` when Not used.
- `includes/fields/class-dc-skroutz-feed-field-formats.php` (changed): `public static amount( string $raw ): ?float`
  (`"12,50 €"` → `12.5`, `"1.234,56"` → `1234.56`, `"1,234.56"` → `1234.56`, `"1.234"` → `1.234`, `"-3"` → `-3.0`,
  `"abc"`, `""`, `"12.5.3"`, `"$12"` → null); `public static money( float $amount ): string` (`120.5` → `"120.5"`, `20.0`
  → `"20"`, `12.346` → `"12.35"`, `0.004` → `""`, `-3.0` → `""`).
- Changed: `Dicha_Skroutz_Feed_Value_Source::COGS`; `Dicha_Skroutz_Feed_Optional_Fields::FIELDS` (seven) and `label()`;
  `Dicha_Skroutz_Feed_Creator` (requirement 11: private `$wholesale_price`, private `array $entry_written_variations`,
  added lines in `init_data_helper()`, `get_variations_group_data()` and the two product branches);
  `Dicha_Skroutz_Feed_Node_Warnings::node_fields()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Form::render_field()`, `print_section_info()`; `Dicha_Skroutz_Feed_Settings` (`public
  sanitize_wholesale_price( $input ): array`, the sanitizer map); `Dicha_Skroutz_Feed_Settings_Registry::entries()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Status::NAMES`, `check()`; `Dicha_Skroutz_Feed_Product_Explainer::__construct(
  ?Entry $entry = null, ?Checks $checks = null, ?Dicha_Skroutz_Feed_Wholesale_Price $wholesale = null )` (null →
  `stored()`), `explain()`; `Dicha_Skroutz_Feed_Product_Abilities::definitions()` (schema, description);
  `Dicha_Skroutz_Feed::load_dependencies()` (the new file after the 016 one).
- Option `dicha_skroutz_feed_wholesale_price`: `{ "source": "meta", "attribute": "", "meta_key": "dc_qa_cost", "text": "" }`
  (strings; `source` `""`, `cogs` or `meta`); missing: Not used; autoload off; deleted by `uninstall.php`'s
  `dicha_skroutz_feed_%`. No meta, table, hook, Action Scheduler action or ability is added; WooCommerce's filter
  `woocommerce_get_product_cogs_total_value` is applied to variations' totals. Rule id `wholesale_price.format`.
- `get-status` `optional_fields`: `{ "state": "attention", "message": "Wholesale Price: WooCommerce's Cost of Goods Sold is off
  (WooCommerce > Settings > Advanced > Features)." }`; `ok`: "In use: Wholesale Price (WooCommerce's Cost of Goods Sold).".

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 2, 3 (each form and each example of Interfaces, NBSP, `EUR` any case, `+4`, `,5`, `1,23,456`, `€`, `5.`; `money()` of the examples, `1.234` → `"1.23"`; no values whose third decimal is 5: binary floats make them depend on PHP's rounding) | `FieldFormatsTest` (new methods) |
| 1 | logic: requirements 5 to 10 with the state passed in (`off` and `unsupported` call no product method; source `''` and `meta` without a key read nothing; simple total; parent effective; variation own, inherited, additive, own `0` → none; the filter changes a variation's total; meta own, the parent's for empty, not an amount, `-3` and `0`; group lowest of the list given, one variation, an empty list → `[]`, none usable → `[]`, each variation read once and no other read; `explain()` every code, `from_parent`, `additive`, `raw` cut to 100, the Interfaces example) | `WholesalePriceTest` |
| 1 | data: stored 013 and 014 configs sanitize to themselves; logic: seven FIELDS in order, the `wholesale_price` config has four keys, `for_node()` never returns it | `OptionalFieldsTest` |
| 2 | regression: nothing set keeps today's keys (existing test); logic: a simple node has `wholesale_price` after the 014 nodes and before `specifications`; a size entry gets the lowest of the sizes it writes, its items none; an out-of-stock size, a size excluded by `dicha_skroutz_feed_exclude_variation_from_xml` and a size dropped for an error (e.g. no price) do not count even with the lowest cost, so the entry's `wholesale_price` comes from the same items as `min()` of `price_with_vat`; a colour group its variation's, with the parent's as fallback; `cogs` without COGS (no `FeaturesUtil` in the tests) adds nothing; `wholesale_price.format` hits `12.345`, `-1`, `1,5` and passes `12.5`, `0`; 38 ids and the header date | `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest` |
| 3 | logic: `sanitize_wholesale_price()` with the form and the object shape, a source outside the three → `''`, `attribute` and `text` blanked, a truncated save keeps the stored value | `SettingsSanitizeTest` |
| 4 | logic: `wholesale_price` null when Not used; for a variation the `explain()` result with its parent | `ProductExplainerTest` |

None for `cogs_state()` (WooCommerce's feature detection: the acceptance criteria check `off`, the review the order of the
checks), the form row, the status lines, the registry entry, the JS and the fixture (output, text, wiring, a manual
script: QA). Existing tests to change, the spec as the reason: `OptionalFieldsTest::
test_fields_are_in_node_order_with_their_options_limits_and_sources` and `test_stored_configs_reads_and_sanitizes_the_six_options`
(seven), `RulesFileTest::SECTION_IDS` (38) and the header date asserted in
`test_shipped_file_has_every_section_and_a_complete_header` (2026-12-06). `NodeWarningsTest::
test_rule_ids_match_the_shipped_file` stays as it is and passes with the new rule. Test files that require the creator require the new class;
`tests/support/class-fake-wc-products.php` gains the four COGS getters.

test-engineer: yes, for `FieldFormatsTest` (new methods) and `WholesalePriceTest`: the shop's costs go to Skroutz for every
product and variation; the parsing, the COGS rule for variations and the lowest-of-sizes rule are money that a wrong
reading breaks silently. The implementer writes the other tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder. Option: `php wp-cli option update
dicha_skroutz_feed_wholesale_price '<json>' --format=json`; meta: `php wp-cli post meta update <id> <key> <value>`; COGS:
`php wp-cli option update woocommerce_feature_cost_of_goods_sold_enabled yes`. At the end: COGS `no`, delete the option,
`_cogs_total_value`, `_cogs_value_is_additive` and `dc_qa_cost` of the products below.
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'` prints nothing.
- [ ] Byte for byte (testing.md → Comparing generated output, as in spec 013): `diff` without `<created_at>` prints nothing
      with (a) the option missing, (b) the page saved with Not used, (c) `{"source":"cogs"}` and COGS `no`, (d)
      `{"source":"meta","meta_key":""}`. In (c), `php wp-cli eval '$n = 0; add_action( "doing_it_wrong_run", function () use
      ( &$n ) { $n++; } ); ( new Dicha_Skroutz_Feed_Creator() )->preview_product( 784 ); echo $n;'` prints 0.
- [ ] COGS `yes`, `{"source":"cogs"}`, `_cogs_total_value` 370 `120.5`; 784 `40`, 785 `1`, 786 `38.5`; 776 `4`, 778 `0.5`, 842
      `3.5`, 779 `1` with `_cogs_value_is_additive` `yes`; 803 `1.8`, 804 `2.25`, 805 `0`. Generate: 370 `120.5`; 784 `38.5`
      (not `1`: 785 is out of stock on the local site, so not a listed size) and none in its items; 776-21 `3.5` (778, out
      of stock, does not count); 776-22 `4`; 804 `2.25`; 805 none; not CDATA, before `<specifications>` where there is one.
- [ ] `{"source":"meta","meta_key":"dc_qa_cost"}`, `dc_qa_cost` 370 `12,50 €`; 784 `40`, 785 `1`, 786 `38.50`; 776 `1.234,5`,
      778 `0,5`, 842 `abc`, 779 `-3`, 780 `0,99`; 804 `2.256`. Generate: 370 `12.5`; 784 `38.5`; 776-21 `1234.5`; 776-22
      `0.99`; 804 `2.26`; 805 none; no PHP warning. `explain-product` 842 gives the Interfaces example; `preview-product-entry` 370 warns nothing for it.
- [ ] `get-status` `optional_fields`: COGS `no` with `cogs` → the `attention` of Interfaces; COGS `yes` → `ok` with "Wholesale
      Price (WooCommerce's Cost of Goods Sold)".
- [ ] Access `read_changes` (precondition the human sets): `update-setting` `wholesale_price` `{ "source": "meta",
      "meta_key": "dc_qa_cost" }` previews (its `effect` is the registry description) and applies after the yes;
      `list-setting-changes` has it via `ability`. `get-skroutz-feed-rules`: 38 sections; `{ "sections": [ "wholesale_price" ]
      }` ends with `Plugin checks: wholesale_price.format`.
- [ ] Cost check (Performance budget): numbers within the limits, in the PR.
- [ ] NEEDS HUMAN, Skroutz validator: the feed of the COGS case. Result in the PR; a refusal goes to Theo.

## Tasks
1. Formats and reader (requirements 1 to 10). Files: `includes/fields/class-dc-skroutz-feed-field-formats.php`,
   `-value-source.php`, `-optional-fields.php`, new `includes/fields/class-dc-skroutz-feed-wholesale-price.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/support/class-fake-wc-products.php`. Tests: `FieldFormatsTest`,
   `WholesalePriceTest` (test-engineer), `OptionalFieldsTest`.
2. Feed, warnings, rules, cost check (requirements 11 to 15). Files: `admin/class-dc-skroutz-feed-creator.php` (added
   lines), `includes/class-dc-skroutz-feed-node-warnings.php`, `includes/reference/skroutz-feed-rules.md`,
   `tests/manual/many-products.php`, the test files that require the creator. Tests: `CreatorPreviewTest`,
   `NodeWarningsTest`, `RulesFileTest`; then byte for byte and the cost check.
3. Settings page and status (requirements 16 to 19): field, sanitizer and registry entry of the settings class of DCP-016
   (`patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`); the change log of DCP-019
   (`patterns/DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php`, not edited) follows the registry; the
   status is the plugin's part of DCP-020 (`patterns/DCP-020-ai-abilities/includes/ai/class-{{SLUG}}-abilities.php`, not
   edited). Files: `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`, `-optional-fields-status.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `-settings-registry.php`, `admin/js/dc-skroutz-feed-admin.js`. Tests:
   `SettingsSanitizeTest`.
4. `explain-product` and release (requirements 20 to 22), a custom ability's definition of DCP-020 (the abilities template
   not edited). Files: `includes/class-dc-skroutz-feed-product-explainer.php`,
   `includes/ai/class-dc-skroutz-feed-product-abilities.php`, `README.txt`, the `.pot`. Tests: `ProductExplainerTest`.

## WooCommerce compatibility
- HPOS and block checkout: not affected (no order or checkout code). COGS needs WooCommerce 9.7+ and is feature-detected;
  the plugin's minimum stays 6.5.0 (wordpress-plugin.md → Main file).

## Performance budget
Target: 50,000 products, 250,000 variations; worst case 290,000 entries (40,000 simple + 250,000 one-variation colour
groups under 10,000 parents), or 10,000 parents with 250,000 size items; shared hosting, no object cache; one run over the
catalogue (spec 005). Decimal units.
- Queries: +1 per run, preview and `explain-product` (the option, autoload off). `cogs_state()`: the feature option is
  autoloaded and WooCommerce reads it on every product read: 0. Per product, parent and variation: 0. COGS values come
  from the objects WooCommerce loaded (facts), the parent's once per variable product from the object in hand; custom
  fields through `get_post_meta()` from the cache the read primed (spec 013). Not chosen: `get_cogs_total_value()` on
  variations, one `wc_get_product( <parent> )` per variation (up to 250,000 product loads with `woocommerce_product_read`;
  0.1 to 0.3 ms each, 25 to 75 s, an UNVERIFIED estimate). Storefront and other requests: 0 (the class file loads). No new
  query, so no index question.
- Loops: none new over the catalogue. Per variable product, the variations of each group, already loaded by
  `get_available_variations()`; `for_group()` reads only the ones the entry writes, each once, and keeps only the lowest float.
- CPU (estimate): a COGS getter ≈ 3 µs (container lookup and the cached option), at most 3 per item, plus the filter; a
  custom field ≈ 3 µs plus parsing ≈ 3 µs: ≤ 15 µs per item, 300,000 items ≈ 4.5 s. The limit (cost check) ≤ 30 µs per
  item gives at most 9 s.
- Memory, PHP: the node table stays at 32 slots (27 used, +0); one string of ≤ 32 B per entry: 290,000 × 32 B ≈ 9 MB at
  worst. The XML string and file: `<wholesale_price>1234.57</wholesale_price>` with indentation ≈ 50 B, 290,000 × 50 B ≈ 15 MB.
- Memory, libxml (outside `memory_limit`): about 0.6 KB per written value (spec 013's estimate), about 0.34 KB with the
  tree freed before the DOM (spec 016 task 4, −44 % measured): 290,000 entries ≈ 99 MB, 50,000 simple products ≈ 17 MB, a
  shop of 20,000 entries ≈ 7 MB.
- Memory of the whole XML stage at the target (the performance review of this spec, from 013's and 016's budgets): the
  feed with 013's and 014's fields ≈ 4-5 GB before 016's task 4 (013's 810 MB were +15-20 % of the stage), ≈ 2.3-3 GB
  after it; 016's Specifications add up to 2.0 GB at K = 10 (the cap); 015 adds ≈ 99 MB. In all ≈ 2.4-5.1 GB, of which
  015 is 2-4 %. A shop of 20,000 entries: ≈ 160-210 MB + 138 MB (K = 10) + 7 MB ≈ 170-355 MB. Past the host's process
  limit (an LVE of 1 GB, for example) the run ends without a PHP error and the previous feed file stays (spec 016 →
  Failure mode): a target-size catalogue is past it already without 015 (open question 6).
- Settings page and `get-status`: the option and `cogs_state()`, 0 queries more.
- Cost check (task 2), fixture `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php
  create 1000 variable 10 cost` (1,000 parents, 10,000 one-variation groups), COGS `yes` on both sides:
  - Microbenchmark, branch, once with `{"source":"cogs"}` and once with `{"source":"meta","meta_key":"dc_perf_cost"}`:
    `php wp-cli eval '$w = Dicha_Skroutz_Feed_Wholesale_Price::stored(); $t = 0; $n = 0; foreach ( get_posts( [ "post_type" => "product", "post_status" => "any", "posts_per_page" => -1, "fields" => "ids", "meta_key" => "_dc_perf_fixture" ] ) as $id ) { $p = wc_get_product( $id ); $vars = $p->is_type( "variable" ) ? $p->get_available_variations( "objects" ) : []; $s = hrtime( true ); if ( $vars ) { $pa = $w->parent_amount( $p ); foreach ( $vars as $v ) { $w->for_group( $pa, [ $v ] ); } } else { $w->for_node( $p ); } $t += hrtime( true ) - $s; $n += 1 + count( $vars ); wp_cache_flush_runtime(); } printf( "items %d us_per_item %.1f\n", $n, $t / 1e3 / $n );'`.
    Limit ≤ 30.
  - Full runs: spec 013's command (Performance budget → "Full run"), 3 fresh processes on the base (`switch --detach
    <merge-base>`) and 3 on the branch, same fixture, for both options. Limits, medians: queries ≤ base + 1; growth ≤ base
    + 2 MB; maxrss ≤ base + 8 MB (10,000 values × 0.34 KB + the string ≈ 4 MB expected); time reported. In the feed
    `grep -o '<wholesale_price>' | wc -l` 10,000, of which `9.8` 5,000 and `12.5` 5,000 (`grep -o`, not `grep -c`).
  - Size: `delete`, `create 1000 variable 10 cost size` (the script stops when `dicha_skroutz_feed_size` is empty): 1,000
    `<wholesale_price>9.8</wholesale_price>`.
  - Storefront, `{"source":"cogs"}`: `php wp-cli eval 'global $wpdb; echo $wpdb->num_queries;'` the same on base and branch.
  - Then `delete` (marker count 0), restore the options, COGS `no`.
- External calls: 0. No HTTP, order read or scheduled action.

## Security notes
- No new entry point: one row on the existing form (`options.php`, the `settings_fields()` nonce, `manage_options` through
  `option_page_capability_*`), sanitized by `sanitize_wholesale_price()` (source allowlist, meta key `wc_clean()`d and cut
  to 255), escaped on output; the Features link through `esc_url( admin_url() )`. No secret, AJAX, REST route, cron job.
- Disclosure: costs go to a file anyone can download. Off by default, the row says so (open question 4); `update-setting`
  turns it on only after the person's yes on a preview whose `effect` says the costs become public (open question 5).
- A meta key may name any product meta (F-UP-013-02): only a value that parses as an amount is written, as a number.
- `explain-product` and `preview-product-entry` show costs to `manage_options` at level `read`; the admin sees them on the
  product screen. No COGS getter runs unless COGS is on (no `doing_it_wrong`, no missing method; requirements 4, 12).
- XML: a number from `money()`; a filter's other value is caught by `wholesale_price.format`.

## AI abilities (MCP)
- `get-status`: the check `optional_fields` covers Wholesale Price (requirement 19). `get-last-errors`: no new area.
- Registry entry `wholesale_price`: type `object`, key null, `secret` false, `agent` true (open question 5), label
  Wholesale Price, `sanitize` `sanitize_wholesale_price`, description (the preview's `effect`): 'Where the feed reads each
  product\'s Wholesale Price (node wholesale_price: the price the shop buys at, without VAT, in euros, up to 2 decimals).
  Turning it on publishes the shop\'s costs: the feed file is public. A JSON object of strings {"source", "attribute",
  "meta_key", "text"}; keys left out become "". source "" writes nothing (the default); "cogs": WooCommerce\'s Cost of
  Goods Sold (WooCommerce 9.7 or later with Cost of Goods Sold on in WooCommerce > Settings > Advanced > Features, else
  nothing is written; get-status optional_fields says why); "meta": the product custom field named in meta_key (12.50,
  12,50, 1.234,56, 1,234.56, with or without € or EUR; other values are not written). Read from simple products and from
  each variation: a variation without its own value uses its product\'s; an entry with sizes gets the lowest of the sizes it lists. Empty, 0
  and negative amounts are not written. attribute and text are always "".'
- `explain-product` gains `wholesale_price` (requirement 20); its description ends with: 'wholesale_price (null when
  Wholesale Price is not used) tells what its source holds for the product asked (raw), the amount that applies to it
  (amount; from_parent when a variation uses its product\'s) and why its own value is not used (problem: cogs_unsupported,
  cogs_off, no_meta_key, empty, not_a_number, not_positive); an entry with sizes writes the lowest amount of the sizes it lists.'
- Unchanged: `preview-product-entry` (shows the node), `get-skroutz-feed-rules` (new section only),
  `find-products-missing-data`, `list-setting-values`, `update-product-fields` (Out of scope).
- No custom ability: the state (`get-status`, `explain-product`, `preview-product-entry`) and the change (`update-setting`,
  preview and yes, change log) are covered; the costs are edited in WooCommerce or in the plugin that owns the custom
  field, and the plugin has no cost field to write (Theo). Human-only: the access level; turning COGS on in WooCommerce.

## Browser check
Local site in Theo's own Chrome (Claude in Chrome), admin logged in; no access level needed. Restore every setting and
product value changed, and COGS to off.
1. Settings page, "Optional product fields": a row "Wholesale Price" after Expiration Date, before Specifications; the
   select offers Not used, Cost of Goods Sold (WooCommerce), Custom field; the bold public-file note is visible.
2. Custom field: the meta key input on its own line below, as wide as the select, placeholder `Enter meta key…`, no
   visible label, no autofill. Cost of Goods Sold: no meta key input, the line "…is off. Turn it on in WooCommerce >
   Settings > Advanced > Features…" with a link. Not used: neither.
3. Save with Cost of Goods Sold: "Settings saved.", kept after reload. Follow the link, tick "Cost of Goods Sold", save;
   back on the page the line says it is on.
4. Product 370 → General: "Cost of goods (€)" 120.50, Update. Product 784: 40; its variation 786 "Cost (€)" 38.50, Save.
   Generate with the page's button and open http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/skroutz.xml: 370
   has `<wholesale_price>120.5</wholesale_price>`, 784 `<wholesale_price>38.5</wholesale_price>` and none in its
   `<variation>` items.
5. Custom field with `dc_qa_cost` (370 set to `12,50 €` with WP-CLI first), Save, generate: 370 `12.5`, 784 none.
6. Clear the three costs, Not used, Save, generate: no `<wholesale_price>`; untick Cost of Goods Sold in WooCommerce.

## Open questions
Decided (Theo, kickoff 2026-12-06): the sources are WooCommerce's Cost of Goods Sold and a custom field (meta key, as in
013); no plugin-owned field.
Decided (Theo, approval 2026-12-06): 1 to 6 as recommended. 4: the note now, and "exposing the cost publicly is bad":
a separate spec makes the feed file name non-guessable (`docs/decisions.md` → "Non-guessable feed file name"). 6: (b),
streaming (F-UP-013-01) is a later spec of its own.
1. An entry with sizes: the lowest cost of the sizes it lists (out-of-stock, excluded and erroneous sizes left out, the
   same items as its price's `min()`)? Recommended: yes, as its price when sizes have a Skroutz price; the alternative,
   the parent's cost, ignores sizes with their own cost.
2. Never write 0? Recommended: yes. WooCommerce stores a product's 0 as "not set", and a 0 tells Skroutz the shop pays
   nothing; Skroutz allows 0, so a variation's explicit 0 could be written instead.
3. Amounts sent as entered, the row saying "without VAT"? Recommended: yes. Greek shops keep net purchase costs; a switch
   "my costs include VAT" would divide by each product's VAT rate, a later spec if a client needs it.
4. The public feed file: the note only, now? Recommended: yes, and a separate spec if Theo wants a non-guessable file
   name (it changes the URL the shop gives Skroutz; developers have `dicha_skroutz_feed_custom_xml_filename` today).
5. May an assistant turn Wholesale Price on (`agent` true)? Recommended: yes, as spec 005 decided for every setting: the
   preview names the effect ("publishes the shop's costs") and nothing changes before the person's yes.
6. The memory of the XML stage, and when to stream it. At the target the stage holds ≈ 2.4-5.1 GB in all (Performance
   budget: the feed with 013's and 014's fields ≈ 2.3-3 GB after 016's task 4, Specifications up to 2.0 GB at K = 10);
   015 adds ≈ 99 MB of it (2-4 %), ≈ 7 MB on a shop of 20,000 entries (of ≈ 170-355 MB). Options: (a) accept 015's share
   and leave streaming (F-UP-013-01) with no place in the order, as decided for 013, 014 and 016; (b) accept 015's share
   and put F-UP-013-01 in the order now, as the next spec after 015, a separate spec (it changes existing creator lines;
   byte for byte against the merged 015 proves it). Recommended: (b). With 015 the four field specs are done and the
   node shape is stable, which was the reason to wait; a target-size catalogue is past a 1 GB process limit already
   without 015; streaming is what would also let the Specifications cap of 10 be raised (spec 016). 015 does not wait
   for it.

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When one is fixed or rejected,
its line is removed and its ID is never used again: the `Next:` line only goes up.

Next: [F-UP-015-01]
