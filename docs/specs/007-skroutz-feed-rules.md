# Spec 007: Skroutz feed rules for the assistant (warnings and a rules ability)

Status: approved (Theo, 2026-12-01) · Size: M · Depends on: 006 (merged) · Branch: feature/007-skroutz-feed-rules

Decisions: `docs/decisions.md` → "Spec 007, Skroutz feed rules for the assistant (Theo, 2026-12-01)".
They are decided and are not reopened here.

## Goal
`explain-product` and `preview-product-entry` (spec 006) also say which values of the product's entry
break an objective Skroutz rule (an EAN `fgdshgdfsd`, a missing MPN, a name over 300 characters, an
`http` link, a 600×600 image, an availability Skroutz no longer lists), each as a warning with a rule id.
A new read ability `get-skroutz-feed-rules` returns our own clean rules file, all of it or only the
sections asked, so the client's agent can judge what PHP cannot (name composition, category, real
manufacturer, colour against the image, description quality). Warnings never change whether a product
is in the feed, and the feed itself does not change.

## Out of scope
- `list-setting-values` (008), `find-products-missing-data` (009, it reuses `check_node()`),
  `get-generation-stats` (010).
- Any change to the creator, the data helper or the feed output: `git diff main -- admin/` is empty.
- Warnings for products that are not in the feed: the creator builds no node for them, and their
  `reasons` (006) come first. Once the reason is fixed, the warnings show.
- Judgement rules in PHP (name composition, manufacturer in the name, category relevance, colour vs
  image, watermarks, borders, "No image" placeholders, session ids in links). They are in the file.
- The EAN check digit (GS1): the Skroutz table does not ask for it.
- Changing the legacy availability options `3` (`Διαθέσιμο από 4 έως 10 ημέρες`) and `4`
  (`Διαθέσιμο από 10 έως 30 ημέρες`): they stay in the plugin and show as warnings (decision 2). The
  quantity cap `min( $quantity, 10000000 )` of `skroutz_get_quantity()` is valid (decision 2).
- A warning for percent-encoded links (Greek slugs): decision 1.
- Duplicate ids across the feed: needs the whole feed, not one product.

## External API facts
Skroutz XML specification, checked 2026-12-01; last commit of both files 2026-11-13 (GitHub API
`commits?path=...`, checked 2026-12-01):
- EN: https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
- EL: https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.el.html.md.erb

The field table is authoritative and the XSD is ignored (Theo). Where EN and EL differ, EL is followed,
except for the quantity limit, where EN is followed (decision 2). "Max" is the table's length column;
its unit is not stated, and it is counted in characters (`mb_strlen`), not bytes (decision 3). Whether
Skroutz itself counts bytes is UNVERIFIED.

| Section id | Skroutz field → node here | Req. | Max | Rules (EL unless marked) |
|---|---|---|---|---|
| `general` | all fields | | | No HTML in any field of the product or of a size variation. One entry per Unique ID (first one wins). Prices with VAT, in euros. Several languages: each product once, preferably Greek (EN: English). |
| `unique_id` | Unique ID → `id` | yes | 200 | Same for the product's life, never reused; a title changed to another model disables it. WooCommerce colour variations: `<parent id>-<term id>` recommended. |
| `name` | Name → `name` | yes | 300 | All attributes (manufacturer, model, colour, version, condition). Not new: say so (used, refurbished, display), or disabled. No warranty, shipping, payment, gifts or offers, marketing. No size. |
| `product_link` | Product Link → `link` | yes | 1000 | Valid URL starting with `https`. Not URL-encoded. A product page, not a category or collection. No session id (EL only). |
| `image_link` | Image Link → `image` | yes | 400 | Starts with `https`; the real file, not a script. No watermark or shop logo. Not URL-encoded. No "No image" placeholder (send it empty). No borders. The object at least one dimension larger than 1000 px. Publicly accessible. AVIF not supported. |
| `additional_image_link` | Additional Image Link → `additional_imageurl` | no¹ | 400 | Same limits as Image Link. At most 15 unique image links per product. |
| `category_name` | Category Name → `category` | yes | 250 | Full path. Avoid ambiguous categories ("Printers & Scanners"). |
| `price` | Price → `price_with_vat` | yes | 2 decimals | With VAT, the same for everyone, no conditions, in euros. |
| `vat_rate` | VAT Rate → `vat` | yes | 2 decimals | `0`, or between `1` and `100`. |
| `availability` | Availability → `availability` | yes | 60 | One of: `Άμεσα διαθέσιμο` (handed to the courier within 1 working day), `Διαθέσιμο από 1 έως 3 ημέρες` (up to 2), `Διαθέσιμο από 4 έως 6 ημέρες` (up to 6), `Διαθέσιμο από 7 έως 12 ημέρες` (up to 12). Working days Mon-Fri, no holidays; transit comes on top. |
| `manufacturer` | Manufacturer → `manufacturer` | yes | 100 | Also in the name. The real manufacturer, not the brand an accessory is for (a Belkin case for iPhone: Belkin). |
| `mpn` | MPN / ISBN → `mpn` | yes | 80 | Required for all categories; books: the ISBN. |
| `ean` | EAN / Barcode → `ean` | yes | 13 | Type Integer. Required for all categories; one unique EAN per retail product. |
| `size` | Size → `size` | no¹ | 500 | Comma separated; `1/2` for halves; ranges with `-`; two sizes with `/`. Not in the name. Only clothing, footwear and standard sizes, never dimensions or colours. Sized products without it are not classified. |
| `weight` | Weight → `weight` | no² | | Grams, or with `kg`. |
| `shipping_costs` | Shipping Costs → `shipping_costs` | no | Decimal | Independent of weight and location, else empty. `0` free. Wrong for one product: removed for all. Redirection billing only. |
| `color` | Color → `color` | no³ | 100 | The colour in the image. One colour per entry; other colours are other entries. |
| `description` | Description → `description` | yes | 10000 | Required for all categories. |
| `quantity` | Quantity → `quantity` | yes | 8 | Integer `>= 0` and `<= 10000000` (EN "less or equal"; EL says "μικρότερες", Theo decided EN is right: `10000000` is valid). `0` when out of stock. With sizes: the sum of the sizes. |
| `size_variations` | Size Variations → `variations` | no⁴ | | Only for sizes, never dimensions or colours. The parent keeps every field. No HTML. |
| `variation_unique_id` | Variation Unique ID → `variationid` | yes | 200 | Same rules as Unique ID. |
| `variation_availability` | → `variations.availability` | yes | 100 | The same four values. |
| `variation_size` | → `variations.size` | yes | 64 | Same formats as Size. |
| `variation_quantity` | → `variations.quantity` | yes | 8 | Same range as Quantity. |
| `variation_price` | → `variations.price_with_vat` | no | 2 decimals | As Price. |
| `variation_link` | → `variations.link` | no (beta) | 2000 | As Product Link. |
| `variation_mpn` | → `variations.mpn` | no (beta) | 80 | Where the MPN identifies the variation. |
| `variation_ean` | → `variations.ean` | no (beta) | 80 | Type Integer (80 is the table's value). |
| `other_fields` | not written by the plugin | no | | Wholesale Price (2 decimals, `>= 0`, without VAT), Season 100, Size Fit 100, Outlet 1 (`Y`, `N`, `Yes`, `No`; also per variation), Author 255, Expiration Date 255 (`YYYY-MM-DD`), Country of Origin 255, Specifications (`<spec name>`, no HTML, not for fields that exist), InStock (deprecated). |

¹ Fashion with sizes; additional images when the shop shows them. ² Shops with weight shipping rules.
³ All fashion. ⁴ Recommended where sizes are required. Beta variation fields: their values are not used
yet (the product's are) and may be removed.

WordPress, local core 7.2-RC3, read 2026-12-01: `wp_get_attachment_metadata()` and
`wp_get_attachment_url()` (`wp-includes/post.php` lines 7338, 7428) read the post and its meta, which
006's `prime_caches()` loads for every image id (`_prime_post_caches( $chunk, false, true )`);
`get_post_mime_type()` line 1277. `width` and `height` of the metadata are the stored file's
(`wp-admin/includes/image.php` line 249). `WP_Ability::normalize_input()`
(`wp-includes/abilities-api/class-wp-ability.php` line 537) uses the schema's `default` for a call
without input. WooCommerce 11.3.1 (local) `includes/class-wc-tax.php` line 448 returns the tax `rate`
as `(float)`, so the feed's `vat` is `24`, not `24.0000`. WPCS `AlternativeFunctionsSniff` (tools/vendor, lines 258-300) does not flag
`file_get_contents()` when the path contains `plugin_dir_path(`.

## Requirements
Rules file
1. `includes/reference/skroutz-feed-rules.md` (and `includes/reference/index.php`, silence) ships in
   the zip: no `.distignore` line matches it.
2. Header (text before the first section): what the file is; "The field table of the Skroutz XML
   specification is authoritative; the XSD on the same page is outdated and ignored. Where the English
   and Greek pages differ, the Greek one is followed, except the quantity limit"; that lengths are
   counted in characters; both source URLs; "Read on 2026-12-01 (last
   commit of the sources 2026-11-13)"; how to update it (keep the section ids, update the date, update
   `Dicha_Skroutz_Feed_Node_Warnings` when a checked limit changes).
3. One section per row of the facts table, in that order, each starting with the line
   `## <Skroutz field name> {#<section id>}`. Each section gives the node it maps to, required or not
   (with its footnote), the max length, every rule of its row, and a last line
   `Plugin checks: <rule ids>` (or `Plugin checks: none`). Product-data rules only: no XSD, no code or
   XML examples, no crawler IPs or user agents, no server or file-level rules. Every statement comes
   from the two sources; nothing from memory. The `quantity` and `variation_quantity` sections say
   that `10000000` is valid (`<= 10000000`, from the English page, decided by Theo over the Greek
   "μικρότερες"), so an agent does not flag it. The `product_link`, `image_link` and `variation_link`
   sections keep "not URL-encoded" as a rule for the agent, with the note that WordPress
   percent-encodes Greek slugs and the plugin does not warn about it. The `image_link` and
   `additional_image_link` sections say the plugin warns below 1000 px on the longer side.
4. `Dicha_Skroutz_Feed_Rules_File::parse( string $markdown )` splits on lines matching
   `/^## (.+?) \{#([a-z0-9_]+)\}[ \t]*$/m` and returns `header` (trimmed text before the first heading)
   and `sections` (id → `{ id, title, text }`, `text` trimmed, without the heading line), in file
   order. A repeated id keeps the first.
5. `sections( array $ids = [] )` reads the file once per request (static cache) with
   `file_get_contents( plugin_dir_path( __FILE__ ) . 'reference/skroutz-feed-rules.md' )`, and returns
   `{ header, sections: [ { id, title, text } ], available_sections: [ { id, title } ], unknown_sections: [] }`.
   No ids: every section. Ids: those found, in file order, and the others (after `sanitize_key()`, ids
   that are not strings are dropped) in `unknown_sections`. A missing or empty file:
   `WP_Error` `dicha_skroutz_feed_rules_unavailable`, status 500.

Warnings (`Dicha_Skroutz_Feed_Node_Warnings`)
6. A value is read as the XML writes it: scalars to string, `\x00-\x08\x0B\x0C\x0E-\x1F\x7F` to spaces,
   trimmed. Missing, `null`, `WP_Error` or `''` is empty. Lengths in `mb_strlen`.
7. `check_node( array $node, array $image_sizes = [], int $only_variation_id = 0 )` returns hits
   `{ rule, section, field, id, value }` in node key order. `id` is the node's `id` (an item's
   `variationid`) as a string. Rule id is `<section>.<check>`:
   - `required`: empty. Product node: `id`, `name`, `link`, `image`, `category`, `price_with_vat`,
     `vat`, `availability`, `manufacturer`, `mpn`, `ean`, `description`, `quantity`. Each
     `variations[]` item: `variationid`, `availability`, `size`, `quantity`.
   - `max_length`: longer than the facts table's Max, for every node or item field with a number there
     (each `additional_imageurl` value against 400), except `availability` and `quantity`, which
     `allowed_value` and `range` cover.
   - `https`: a non-empty `link`, `image`, `additional_imageurl` value or item `link` not starting with
     `https://` (case-insensitive).
   - `digits`: a non-empty `ean` (node or item) not matching `/^\d+$/`.
   - `format`: `price_with_vat` (node or item) not matching `/^\d+(\.\d{1,2})?$/`; `shipping_costs`
     not matching `/^\d+(\.\d+)?$/`.
   - `range`: `vat` not matching `/^\d+(\.\d{1,2})?$/`, or above 0 and below 1, or above 100;
     `quantity` (node or item) not matching `/^\d+$/` or `> 10000000` (`10000000` is valid, decision 2).
   - `allowed_value`: `availability` (node or item) not one of the texts of
     `Dicha_Skroutz_Feed_Availability::get_options()` for the keys of `CURRENT_AVAILABILITY_KEYS`
     (`1`, `2`, `2.5`, `3.5`).
   - `avif` (image fields): the map's `mime` is `image/avif`, or the URL path ends in `.avif`
     (case-insensitive).
   - `min_size` (image fields): the URL is in `$image_sizes` with width and height above 0, and
     `max( width, height ) < 1000` (1000×1000 passes, decision 3). A URL not in the map, or without
     both sizes, is not checked.
   - `additional_image_link.max_count`: more than 15 unique values of `image` plus `additional_imageurl`.
   - `general.html`: any scalar value (node or item) matching `/<\/?[a-z][a-z0-9]*\b[^>]*>/i`.

   `field` is the node key; item fields are `variations.<key>`. Item sections are the `variation_*`
   ones of the facts table. `value`: null for `required`; the length for `max_length`; `<w>x<h>` for
   `min_size`; the number for `max_count`; otherwise the value, cut to 100 characters. With
   `$only_variation_id` above 0, items whose `variationid` (int) differs are skipped.
8. `for_nodes( array $nodes, array $image_sizes = [], int $only_variation_id = 0 )` groups the hits of
   every node by `rule` and `field`, in first-hit order: `{ rule, section, field, message, value, count, ids }`.
   `value` is the first hit's; `count` the hits; `ids` the first 10 distinct ids. `message` is free
   English text (not tested). The groups are bounded by the rule table.
9. `rule_ids()` lists every rule id that `check_node()` can return. Each one's section exists in the
   shipped file, and that section's `Plugin checks:` line names it.
10. `image_sizes( array $attachment_ids )` (static) first primes its own caches: the unique ids above 0,
    in chunks of `PRIME_CHUNK` (200), each with `_prime_post_caches( $chunk, false, true )`. Then it
    returns `url => { width, height, mime }` for each id whose `wp_get_attachment_url()` is a string,
    with `wp_get_attachment_metadata()` width and height (0 when missing) and `get_post_mime_type()`.
    `_prime_post_caches()` queries only ids not yet in the cache (local core `wp-includes/post.php`
    line 8736 and `_get_non_cached_ids()`; `update_meta_cache()` in `wp-includes/meta.php` line 1234,
    read 2026-12-01), so after 006's priming it adds no query, and 009 can call it on ids nobody primed
    at `ceil( I / 200 ) × 2` queries for I images (performance review, Theo 2026-12-01).

Entry, explainer and abilities
11. `Dicha_Skroutz_Feed_Product_Entry::for_product()`: `prime_caches()` returns the image ids it primed;
    `image_sizes()` runs on them right after the priming, before `preview_product()` (whose
    `flush_runtime_cache()` empties the caches). The result gains `warnings`: `for_nodes()` on the
    nodes after the variation filter and before the 50-entry cap, with `$only_variation_id` the
    variation asked (else 0). `warnings` is `[]` on every path that builds no node. Nothing else in
    the result changes.
12. `Dicha_Skroutz_Feed_Product_Explainer::explain()` returns the entry's `warnings` unchanged, after
    `reasons`. `verdict`, `in_feed` and `reasons` never depend on warnings.
13. Both output schemas of `Dicha_Skroutz_Feed_Product_Abilities` gain `warnings` (`type` `array`).
    `explain-product` description, exactly: "Explains a product or variation in the Skroutz/BestPrice
    feed. Start with whether it is in the feed (verdict, reasons: what to fix and where). Then list the
    warnings: values of its entry that break an objective Skroutz rule, each with a rule id and the
    section that get-skroutz-feed-rules returns; warnings never change whether the product is in the
    feed. Then call get-skroutz-feed-rules for the sections you need and judge the rest yourself (name,
    category, manufacturer, colour against the image, description). Price and availability are
    explained too. The values are computed now; the feed file changes only at the next generation."
    `preview-product-entry` description gains: "It also lists warnings: values that break an objective
    Skroutz rule, each with a rule id and its section in get-skroutz-feed-rules."
14. `Dicha_Skroutz_Feed_Rules_Abilities::definitions()` returns `get-skroutz-feed-rules`: level `read`,
    `readonly` true; input `{ sections: array of string (pattern ^[a-z0-9_]+$, maxLength 40), maxItems 50,
    uniqueItems }`, nothing required, `additionalProperties` false, `default` `[]`; output the shape of
    requirement 5; permission `Dicha_Skroutz_Feed_Product_Abilities::can_read`; execute `rules()`.
    Description: "Returns the Skroutz XML rules for product data from the rules file shipped with the
    plugin (the Skroutz field table is authoritative; read on the date in the header). Pass sections
    (for example the section of a warning) to get only those; without it, every section.
    available_sections lists them all. Use it to judge what the plugin cannot check."
15. `Dicha_Skroutz_Feed_Abilities::custom_definitions()` returns the union of the product and the rules
    definitions; its only change. `load_dependencies()` requires the three new class files after
    `class-dc-skroutz-feed-availability.php` and before the abilities classes.
16. `README.txt` changelog: "Feature: AI assistants see which values of a product break a Skroutz rule
    (EAN, MPN, lengths, links, images and more) and can read the Skroutz XML rules from the plugin."
17. Docs (docs-writer, same PR), each linking to `includes/reference/skroutz-feed-rules.md`:
    `docs/support-agent.md` (the new ability, `warnings`, rule ids, the order explain → warnings →
    rules); `docs/developer.md` (the classes, `check_node()` for 009, that `image_sizes()` primes its
    own caches in chunks of 200 so a caller need not prime first, how to update the rules file);
    `docs/user-guide.md` (one short Greek paragraph).

## Interfaces
- `includes/reference/skroutz-feed-rules.md`, `includes/reference/index.php` (new, shipped).
- `includes/class-dc-skroutz-feed-rules-file.php` → `Dicha_Skroutz_Feed_Rules_File`:
  `public static parse( string $markdown ): array`, `public sections( array $ids = [] )` (array or
  `WP_Error`).
- `includes/class-dc-skroutz-feed-node-warnings.php` → `Dicha_Skroutz_Feed_Node_Warnings`:
  `const CURRENT_AVAILABILITY_KEYS = [ '1', '2', '2.5', '3.5' ]`, `const MAX_IDS = 10`,
  `const MAX_VALUE = 100`, `const MAX_IMAGES = 15`, `const PRIME_CHUNK = 200`,
  `public static image_sizes( array $attachment_ids ): array` (primes its own caches, requirement 10),
  `public check_node( array $node, array $image_sizes = [], int $only_variation_id = 0 ): array`,
  `public for_nodes( array $nodes, array $image_sizes = [], int $only_variation_id = 0 ): array`,
  `public static rule_ids(): array`. Pure apart from `image_sizes()`; 009 calls `check_node()` on
  nodes it builds.
- `includes/class-dc-skroutz-feed-rules-abilities.php` → `Dicha_Skroutz_Feed_Rules_Abilities`:
  `definitions(): array`, `rules( array $input )` (array or `WP_Error`).
- Changed: `Dicha_Skroutz_Feed_Product_Entry::for_product()` (adds `warnings`; private
  `prime_caches()` returns `int[]`), `Dicha_Skroutz_Feed_Product_Explainer::explain()` (adds
  `warnings`), `Dicha_Skroutz_Feed_Product_Abilities::definitions()` (schemas, descriptions),
  `Dicha_Skroutz_Feed_Abilities::custom_definitions()` body, `Dicha_Skroutz_Feed::load_dependencies()`.
- Ability `xml-feed-for-skroutz-for-woocommerce/get-skroutz-feed-rules`; error
  `dicha_skroutz_feed_rules_unavailable` (500). Rule ids of requirement 7 (a contract).
- Changed manual fixture `tests/manual/large-variable-product.php` (spec 006): each attachment gets its
  own URL (its own `_wp_attached_file`, e.g. `dc-perf-fixture/<n>.jpg`, a copy of the one image, removed
  by `delete`) and real metadata through `wp_update_attachment_metadata()` with `width`, `height` and a
  `sizes` array (e.g. `thumbnail`, `medium`, `large` entries), so `image_sizes()` handles 1000 distinct
  URLs and metadata of a realistic size.
- No new option, table, hook, filter or Action Scheduler action. No new translatable string.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: `parse()` (header, ids, titles, text without the heading, file order, a repeated id keeps the first); `sections()` with no ids, with ids, with unknown and non-string ids; the shipped file has exactly the 29 section ids of the facts table, in order, and its header both source URLs and "Read on" | `RulesFileTest` |
| 2 | logic: each check of requirement 7 firing and not firing; EAN `fgdshgdfsd` → `ean.digits` with that value; `9780471117094` passes; 14 digits → `ean.max_length`; item EAN of 80 digits passes; VAT `0`, `24`, `13.5` pass, `0.5`, `101`, `24.000` fail; quantity `10000000` passes, `10000001` fails; availability texts of keys `3` and `4` fail, the four current pass; `http://` link; image `999x800` → `min_size`, `1000x1000` and `1200x800` pass, URL not in map not checked; an `https` link with percent-encoded Greek gives no warning; a 300-character Greek name passes (characters, not bytes); `.AVIF`; 16 unique images → `max_count`, 15 pass; `<p>` and `<br/>` → `general.html`, `size <5` passes; missing `mpn` → `mpn.required`; `$only_variation_id` skips other items; grouping (count, ids cap 10, first value); `image_sizes()` from stubbed WordPress functions, priming 450 unique ids in chunks of 200, 200 and 50 before reading them; requirement 9 against the shipped file | `NodeWarningsTest` |
| 3 | logic: `for_product()` returns `warnings` from its nodes; `image_sizes()` runs before the creator (a fake creator records that the metadata was read first); a variation asked gets only its item's warnings; `[]` for a grouped product; `explain()` returns the entry's warnings unchanged and `[]` when not in the feed, with the same `verdict` and `reasons` | `ProductEntryTest`, `ProductExplainerTest` (existing classes, new methods) |
| 4 | security: `can_read()` false without `manage_options`; at level `off` `get-skroutz-feed-rules` is not registered, at `read` it is, `readonly` true. logic: `rules()` passes `sections` on and returns the `WP_Error` of a missing file | `RulesAbilitiesTest` |

test-engineer: no. The warnings only read nodes the 006 code already builds; they change no feed value,
no money, stock or order, and nothing is written. The implementer writes the tests after the code;
`NodeWarningsTest` follows the examples of the table above, which come from the sources.

## Acceptance criteria
Run on the local site from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). Restore
anything you change. The access level for the ability checks is set by a person (Read only) and put
back to Off at the end.
- [ ] `git diff main -- admin/` prints nothing; in `includes/class-dc-skroutz-feed-abilities.php` only
      the body of `custom_definitions()` differs.
- [ ] Feed unchanged: `php wp-cli dicha-skroutz-xml generate`, then the baseline diff of spec 006 →
      Acceptance criteria prints nothing.
- [ ] `grep -nE 'includes|reference|\.md$' .distignore` prints only the anchored root `.md` lines
      (`/README.md`, `/CHANGELOG.md`, `/CONTRIBUTING.md`, `/SECURITY.md`, `/CODE_OF_CONDUCT.md`, `/CLAUDE.md`, `/CLAUDE.local.md`, `/AGENTS.md`, `/GEMINI.md`, `/guidelines-*.md`).
- [ ] The four test classes and `composer check` are green.
- [ ] `explain-product` 370: `verdict` `in_feed`; `warnings` an array whose items have the keys of
      requirement 8, and each `section` is returned by `get-skroutz-feed-rules` with
      `{ "sections": [ <that section> ] }`.
- [ ] Invalid EAN on 370: if `php wp-cli option get dicha_skroutz_feed_enable_ean_field` is `yes`,
      update meta `dicha_skroutz_feed_ean_barcode`, otherwise `_global_unique_id`, to `fgdshgdfsd`
      (note the old value first). `explain-product` 370 then has `verdict` `in_feed`, the same
      `reasons` as before, and a warning `ean.digits` with `value` `fgdshgdfsd`. Restore the meta
      (delete it if it had none). Do not generate the feed while it is changed.
- [ ] `preview-product-entry` 786 (a size variation in the node of 784, spec 006): every `ids` value of
      its warnings is the node's `id` or `786`, never another variation's id.
- [ ] `get-skroutz-feed-rules` with no input returns 29 sections; with
      `{ "sections": [ "ean", "nope" ] }` one section `ean` and `unknown_sections` `[ "nope" ]`.
- [ ] Cost against `main` (performance review, Theo 2026-12-01). Create the 1000-variation fixture once
      with this branch's `tests/manual/large-variable-product.php create` (distinct URLs, real
      metadata), then run `tests/manual/measure-explain.php` on 370 and on the fixture's parent, each in
      a fresh process, on `main` and on this branch (switch with a clean tree), then `delete` it:
      - the query count is the same on both, for 370 and for the fixture;
      - at V = 1000 the branch uses at most 5 MB more peak memory and 100 ms more time than `main`;
      - the fixture stays within 006's limits: 2,500 queries, 5 s, 64 MB above the boot (Theo, 2026-12-01, closes F-UP-006-9).
      Record the numbers in the PR.

## Tasks
1. Rules file and reader (requirements 1 to 5). Files: `includes/reference/skroutz-feed-rules.md`,
   `includes/reference/index.php`, `includes/class-dc-skroutz-feed-rules-file.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/RulesFileTest.php`. Tests: `RulesFileTest`.
   The implementer reads both Skroutz sources while writing the file.
2. Warnings (requirements 6 to 10). Files: `includes/class-dc-skroutz-feed-node-warnings.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/NodeWarningsTest.php`. Tests: `NodeWarningsTest`.
   Fill the `Plugin checks:` lines of the rules file here.
3. Entry and explainer (requirements 11 and 12). Files: `includes/class-dc-skroutz-feed-product-entry.php`,
   `includes/class-dc-skroutz-feed-product-explainer.php`, `tests/unit/ProductEntryTest.php`,
   `tests/unit/ProductExplainerTest.php`, `tests/manual/large-variable-product.php` (distinct URLs and
   real metadata, Interfaces). Tests: `ProductEntryTest`, `ProductExplainerTest`. Then the cost
   criterion against `main`.
4. Abilities (requirements 13 to 16), custom abilities after DCP-020 in the shape of
   `Dicha_Skroutz_Feed_Product_Abilities` (spec 006). Files:
   `includes/class-dc-skroutz-feed-rules-abilities.php`, `includes/class-dc-skroutz-feed-product-abilities.php`,
   `includes/class-dc-skroutz-feed-abilities.php`, `includes/class-dc-skroutz-feed.php`, `README.txt`,
   `tests/unit/RulesAbilitiesTest.php`. Tests: `RulesAbilitiesTest`. Then the acceptance criteria.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target as 006: 50,000 products, 250,000 variations, shared hosting without object cache, 128 MB and
30 s per web request. Each call works on one product (at most 1000 variations, 006's cap).
- Queries: zero added. 006's `prime_caches()` loads the posts and meta of the I images in
  `ceil( I / 200 ) × 2` queries; `image_sizes()` primes the same ids again in chunks of 200, which finds
  them all cached and runs no query, and reads them before the build flushes the runtime cache. Called
  alone (009), it costs `ceil( I / 200 ) × 2` queries instead of 2 per image. The checks read only the
  node arrays. The criterion compares the counts with `main`.
- CPU and memory: at most 1000 nodes or items × about 20 fields × a few string checks: well under 50 ms.
  The size map is at most 1001 entries (about 200 KB). Measured against `main` on the fixture with
  distinct URLs and real metadata: at most +5 MB peak and +100 ms (acceptance criteria).
- Output: groups bounded by the rule table (about 45 rule × field pairs), 10 ids each, values cut to
  100 characters: under 20 KB. `get-skroutz-feed-rules`: one local file of about 20 KB read once per
  request, no query; output at most the whole file.
- No image download, no HTTP, nothing written. Storefront: three more class files loaded, no hooks.
- No external API, so no rate-limit arithmetic. Calls stay under the template's 60 reads a minute.

## Security notes
- New surface: one read ability over the Abilities API, at access level Read only or above,
  permission `manage_options`, rate-limited by the template, checked again at call time (DCP-020).
- Input: a list of section ids, validated by the schema (pattern, length, count) and `sanitize_key()`;
  they are only compared with parsed ids, never used in a path. The file path is fixed.
- Output: public Skroutz rules and product values the product screen shows to the same capability.
  No customer data, no secrets. Nothing is written.
- Human-only, as before: product fields, settings through `update-setting` only, the access level,
  starting a generation.

## AI abilities (MCP)
- Common five: no change. No new check in `get-status`, no area in `get-last-errors`, no registry entry.
- `explain-product`, `preview-product-entry` (006): gain `warnings` and the descriptions of requirement 13.
- New `get-skroutz-feed-rules`: read only, level `read`, `manage_options`, annotations `readonly` and
  `idempotent`. Input `sections` (optional). Output requirement 5. Answers "what does Skroutz require
  for this field" so the agent can judge name, category, manufacturer, colour and description.
- No write ability: product fields stay human-only (spec 005).

## Browser check
Not needed: nothing on a screen changes.

## Open questions
None left. The draft's four questions are answered below.

## Decisions
1. URL-encoded links (Greek slugs): no warning; the "not URL-encoded" rule stays in the rules file for
   the agent (Theo, 2026-12-01).
2. The legacy availability values `Διαθέσιμο από 4 έως 10 ημέρες` and `Διαθέσιμο από 10 έως 30 ημέρες`
   stay in the plugin and produce the warning `availability.allowed_value`. The quantity limit is
   `10000000` inclusive: `<= 10000000` is valid and only `> 10000000` warns. The English page says
   "less or equal" and the Greek "μικρότερες"; the English is right here, and the rules file says so in
   both quantity sections (Theo, 2026-12-01).
3. Image size: warn only when the longer side is below 1000 px; 1000×1000 passes. Field lengths are
   counted in characters (`mb_strlen`), not bytes (Theo, 2026-12-01).
4. Performance review (PASS), both findings taken into the spec (Theo, 2026-12-01): (a) `image_sizes()`
   primes its own caches in chunks of `PRIME_CHUNK` (200) with `_prime_post_caches( $chunk, false, true )`
   before its loop (requirement 10, Interfaces, `docs/developer.md`); (b) the manual fixture writes real
   attachment metadata and a separate URL per attachment, and the cost criterion compares peak memory
   and time with `main` (at most +5 MB and +100 ms at V = 1000) and keeps 006's limit as at most 64 MB above the boot (Theo, 2026-12-01).

## Notes for spec 009
`find-products-missing-data` reuses `check_node()` and `image_sizes()` (performance review, Theo
2026-12-01). Its scan must:
- run in chunks: a bounded number of products per call (keyset cursor on the product id), or Action
  Scheduler with the cursor in the args; never the whole catalogue in one request;
- flush the runtime cache after each product (or each small chunk), as the creator does;
- collect counters and groups per rule (count and a few ids), not every hit of every product.

## Follow-ups
Next: F-UP-007-6
- [F-UP-007-5] (performance review, minor) Worst case of the warnings not measured (fixture with
  empty `_global_unique_id`/quantity on all 1000 variations, 3 runs per side, median time). Before
  009 reuses `check_node()` in a scan, replace the `array_merge` in the loop
  (`class-dc-skroutz-feed-node-warnings.php:192`) with `array_push( ...$x )` or one `$hits[]`.
