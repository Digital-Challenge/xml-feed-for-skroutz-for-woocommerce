# Spec 011: Names and ids of the filter and attribute settings (AI read ability)

Status: approved (Theo, 2026-12-03) · Size: M · Depends on: 010 (merged, PR #12) · Branch: feature/011-list-setting-values

Plan: `docs/decisions.md` → "Spec 005" (Next custom abilities), "Specs 006 to 009" and "Spec 009"
(`list-setting-values`, moved to the end). Theo's question of 2026-12-03 ("an extra key in
`list-settings` instead of a separate ability?") is answered in "Design: options weighed" below.

## Goal
Six settings store ids or slugs: `filter_categories` and `filter_tags` (term ids), `manufacturer`,
`color`, `size` and `title_attributes` (attribute slugs, two of them also brand taxonomy keys). Today an
assistant sees only `["15","27"]` in `list-settings` and has no way to learn the id of a category it
should add. After this spec an assistant at Read only can ask "which categories does the filter exclude",
get their names (with the parent path), find the id of "Παπούτσια" among thousands of categories, and
check the names of a new list before it asks the person to approve `update-setting`.

## Out of scope
- Any change to the five common abilities, their contract (`includes/dc-common-abilities.json`) or the
  template code of `Dicha_Skroutz_Feed_Abilities` outside `custom_definitions()` (see Design).
- A new write ability: the lists are still changed only by `update-setting` (whole list, preview, yes).
- Refusing ids or slugs that do not exist in `update-setting` or the form (open question 4).
- A `get-status` check for stored values that no longer exist (open question 3).
- Attribute terms (e.g. "Red"): no setting stores them.
- The settings form and its brand list: unchanged (no screen changes).

## External API facts
No external API. WordPress and WooCommerce internals read on the local site (core 7.2-RC4,
WooCommerce 11.3.1) and the DC catalogue (dc-dev-team 1.2.0), 2026-12-03:
- `get_terms()` args `search`, `number`, `offset`, `include`, `orderby` (`term_id` accepted),
  `hide_empty`, `update_term_meta_cache`: https://developer.wordpress.org/reference/classes/wp_term_query/__construct/
  (checked 2026-12-03). `search` becomes `((t.name LIKE '%x%') OR (t.slug LIKE '%x%'))` with
  `esc_like()`: `wp-includes/class-wp-term-query.php:1124-1129`.
- `hierarchical` defaults to true (`class-wp-term-query.php:212`); then, for a hierarchical taxonomy,
  no SQL `LIMIT` is applied (:646-656) and `number`/`offset` are applied by `array_slice` after loading
  every matching term (:885-892). Each `get_terms()` is 2 queries: the id select and
  `_prime_term_caches()` (:845).
- WooCommerce `wc_change_term_counts()` runs on the `get_terms` filter outside admin and AJAX (so in
  REST and MCP calls): `get_term_meta()` per term and `set_transient( 'wc_term_counts' )`
  (`woocommerce/includes/wc-term-functions.php:640-682`). `suppress_filter` true skips that filter
  (`wp-includes/taxonomy.php`, `get_terms()`). WooCommerce also makes `menu_order` the default order of
  `product_cat` (termmeta join, DISTINCT, filesort) when no `orderby` is given (:24-52, 61-127).
- An empty `include` with `number` 0 returns the whole taxonomy (`number` 0 means all, see the
  WP_Term_Query page above).
- Indexes: `wp_terms` PRIMARY `term_id`, `KEY name(191)`, `KEY slug(191)`; `wp_term_taxonomy` UNIQUE
  `(term_id, taxonomy)`, `KEY taxonomy`: `wp-admin/includes/schema.php:70-83`.
- Term names are stored HTML-escaped (`pre_term_name` → `_wp_specialchars`, so `&` is `&amp;`):
  `wp-includes/default-filters.php:32-36`.
- `wc_get_attribute_taxonomies()`: object cache, else the transient `wc_attribute_taxonomies`, else one
  query on `{prefix}woocommerce_attribute_taxonomies` ordered by `attribute_name`; labels plain text:
  `woocommerce/includes/wc-attribute-functions.php:55-77`.
- The Abilities API validates every output against its `output_schema`
  (`wp-includes/abilities-api/class-wp-ability.php:947-952`); an object property not in `properties`
  passes unless `additionalProperties` is `false` (`wp-includes/rest-api.php`,
  `rest_validate_object_value_from_schema()`, around line 2588).
- DCP-020 template (`patterns/DCP-020-ai-abilities/includes/class-{{SLUG}}-abilities.php`): the plugin
  fills in only `checks()`, `details()`, `error_sources()` and `custom_definitions()` (lines 24-25);
  `list_settings()` (lines 808-850) builds each row inline, with `choices` only for `enum`, and has no
  filter, action or method the plugin fills in. Pattern → Verify: "a diff of the abilities class against
  the template that shows only the four places the plugin fills in"; Apply step 2 re-copies the class
  keeping only those four places. The contract's `list-settings` row schema has no
  `additionalProperties`, and the JSON is copied byte for byte.

## Design: options weighed
| | A. Extra key in `list-settings` (Theo's idea) | B. Custom ability `list-setting-values` | C. A in the kit (DCP-020 change) |
|---|---|---|---|
| Names of stored values | yes, in place | yes (`stored`) | yes, in place |
| Ids of values not stored yet, thousands of terms | no: needs search and paging anyway | yes: `search`, `offset`, `limit` | no |
| Names of a proposed new list before the preview | no | yes (`values`) | no |
| Drift from DCP-020 | yes: edits `list_settings()`, outside the four places; Verify's diff shows it, the next DCP-020 refresh (Apply step 2) drops it unless re-done by hand; `/dc-dev-team:repo-update` Detect itself checks only marker strings, so it would not flag it | none: `custom_definitions()` is a fill-in place | none in the repo, but a new pattern version for every DC plugin |
| Contract | the key is undocumented (the JSON cannot be edited), WordPress accepts it (no `additionalProperties`) | own schema and description | new contract version |
| Cost | term queries on every `list-settings` call, also when the assistant wants only the schedule | only when asked | as A |

**Chosen: B, plus a pointer in place.** The template offers no extension point in `list-settings`, and
A would still need a second ability for writing. So: one read ability that answers both needs, and the
six registry descriptions (registry data is the plugin's own, not template code) end with
"Names, and the ids of values not stored yet: list-setting-values." so `list-settings` leads the
assistant to it. C stays an option for the kit if a second DC plugin needs names in `list-settings`
(open question 2).

## Requirements
Values reader (`Dicha_Skroutz_Feed_Setting_Values`)
1. Supports exactly the six setting ids above; `report()` with any other id returns the
   `WP_Error` `dicha_skroutz_feed_unknown_setting` (status 400).
2. Kind per setting: `filter_categories` → taxonomy `product_cat`, `filter_tags` → `product_tag`
   (`value_kind` `term_id`); the four others → `value_kind` `attribute_slug`, taxonomy null.
3. Attribute choices, the same as the settings form offers: every `wc_get_attribute_taxonomies()` row
   (value `attribute_name`, name `attribute_label`), in that order; then, only for `manufacturer` and
   `title_attributes`, each brand taxonomy registered for `product` (`get_object_taxonomies( 'product' )`):
   `pwb-brand` → value `pwb-brand`, name `Perfect Brands for WooCommerce`; `yith_product_brand` → value
   `yith_product_brand`, name `YITH Brands Add-On`; `product_brand` → value `woo__product_brand`, name
   `WooCommerce Brands`. Search: case-insensitive contains on value or name (`mb_stripos` when it
   exists, else `stripos`), then `offset` and `limit` on the filtered list.
4. Every `get_terms()` of the class (page, include, ancestors) passes `hierarchical` false,
   `suppress_filter` true, `hide_empty` false and `update_term_meta_cache` false; the include and
   ancestor queries also `orderby` `none`. A `get_terms()` with an empty id list is never run.
   Term choices: one `get_terms()` with `taxonomy`, `orderby` `term_id`, `order`
   `ASC`, `number` = `limit + 1`, `offset` and, when `search` is not
   empty, `search` = `htmlspecialchars( $search, ENT_NOQUOTES, 'UTF-8', false )` (so "Shoes & Bags"
   matches the stored `Shoes &amp; Bags`). `limit` 0 runs no query and returns `matches` `[]`.
5. Paging: `next_offset` is `offset + limit` when one more item exists beyond the page, else null.
   `limit` is clamped to 0..100 (default 50), `offset` to 0..100000.
6. Resolving a list (`stored` and `resolved`): each item becomes `{value, name, path, exists}`, in the
   given order, duplicates removed (first kept), non-scalar items dropped, values cast to string. Terms:
   only a value that passes `ctype_digit()` and is greater than 0 is an id (`-15`, `15.5`, `" 15"`, `0`
   are not); the ids of `stored` and `values` together are resolved with one `get_terms()` with
   `include`, `taxonomy` and `number` = their count (requirement 4's args), and with no query when there
   is no id. A value that is not an id, a missing id or an id of another taxonomy → `exists` false,
   `name` and `path` null. Attributes: `exists` true when the value is one of the setting's choices (requirement 3).
7. `stored`: the setting's stored option (from `Dicha_Skroutz_Feed_Settings::registry()`), not an array
   → `[]`; at most the first 200 values resolved (`STORED_MAX`); `stored_count` = all stored values
   after requirement 6's cleanup.
8. `values` input: at most 100 resolved (`VALUES_MAX`), the rest ignored; `resolved` is `[]` when empty.
9. Names: `wp_specialchars_decode( $name, ENT_QUOTES )` for terms and labels.
10. `path` (only `product_cat`, else null): ancestor names from the top, then the term's own name, joined
    by ` > `. Ancestors are loaded level by level, one `get_terms( include )` per level (requirement 4's
    args, `number` = the count) for all terms of the call whose parent is not loaded yet, no query for a
    level with no such parent, at most 10 levels (`MAX_DEPTH`); a parent loop or a deeper
    tree stops there and the path starts with `… > `. A missing parent ends the path at that point.
11. Reading never writes: no option, transient, meta or cache write of our own.

Ability (`Dicha_Skroutz_Feed_Setting_Values_Abilities`)
12. `list-setting-values`: level `read`, readonly, `capabilities` `[ manage_options ]` (the settings
    capability), `permission` `Dicha_Skroutz_Feed_Product_Abilities::can_read`; added in
    `Dicha_Skroutz_Feed_Abilities::custom_definitions()` with one more `+ ( new ... )->definitions()`.
13. Input as in Interfaces; `""` for `search`, `offset`, `limit` and `[]` or `""` for `values` mean "not
    given". Output exactly as in Interfaces.
14. Description (contract for the assistant) says: what the six settings store; that `stored` gives the
    names of the current value; to add or remove a value, send the whole new list to `update-setting`;
    before asking for the preview, resolve the proposed list with `values` and show the person the
    names; `exists` false means a deleted or mistyped value; `stored_count` over 200 means the rest are
    resolved with `values`; search matches name or slug, terms ordered by id, page with `next_offset`.
15. Registry: the description of each of the six entries in
    `admin/class-dc-skroutz-feed-settings-registry.php` ends with
    ` Names, and the ids of values not stored yet: list-setting-values.`; nothing else in the registry.

Docs and records
16. docs-writer, same PR: `docs/support-agent.md` (ability table, the Read only list, error code),
    `docs/user-guide.md` (one line: the assistant finds categories, tags and attributes by name),
    `docs/developer.md` (the two classes), `README.txt` changelog line.
17. `docs/decisions.md`: Theo's question and the chosen design (Task 3).

## Interfaces
`includes/class-dc-skroutz-feed-setting-values.php` → `Dicha_Skroutz_Feed_Setting_Values`
- Constants `STORED_MAX = 200`, `VALUES_MAX = 100`, `LIMIT_MAX = 100`, `LIMIT_DEFAULT = 50`,
  `OFFSET_MAX = 100000`, `MAX_DEPTH = 10`; `SETTINGS` (id => taxonomy or `''` for attributes);
  `BRAND_TAXONOMIES` (taxonomy => [ value, name ], requirement 3).
- `public function report( string $setting, string $search, array $values, int $offset, int $limit )`
  → `array|WP_Error`. Everything else private.

`includes/class-dc-skroutz-feed-setting-values-abilities.php` → `Dicha_Skroutz_Feed_Setting_Values_Abilities`
- `public function __construct( ?Dicha_Skroutz_Feed_Setting_Values $values = null )` (tests inject).
- `public function definitions(): array` → `[ 'list-setting-values' => [...] ]`, shape of
  `custom_definitions()` (as `Dicha_Skroutz_Feed_Generation_Stats_Abilities`).
- `public function values( array $input )` → `array|WP_Error`: reads the input (requirement 13), calls
  `report()`.

Changed: `Dicha_Skroutz_Feed_Abilities::custom_definitions()` (one added term), `Dicha_Skroutz_Feed::load_dependencies()`
(two `require_once`), the six registry descriptions. No option, table, hook or scheduled action is added.

Ability `xml-feed-for-skroutz-for-woocommerce/list-setting-values` input (`additionalProperties` false,
`default` `{}`): `setting` (required, `enum` of the six ids), `search` (string, maxLength 100, default
`""`), `values` (array of strings, maxItems 100, items maxLength 200, default `[]`), `offset` (integer
0..100000, default 0), `limit` (integer 0..100, default 50).

Output (`@return array{setting: string, value_kind: string, taxonomy: string|null, stored: array, stored_count: int, resolved: array, matches: array, offset: int, next_offset: int|null}`):
```json
{ "setting": "filter_categories", "value_kind": "term_id", "taxonomy": "product_cat",
  "stored": [ { "value": "15", "name": "Shoes & Bags", "path": "Men > Shoes & Bags", "exists": true },
              { "value": "88", "name": null, "path": null, "exists": false } ],
  "stored_count": 2,
  "resolved": [ { "value": "27", "name": "Sandals", "path": "Women > Shoes > Sandals", "exists": true } ],
  "matches": [ { "value": "27", "name": "Sandals", "path": "Women > Shoes > Sandals", "exists": true } ],
  "offset": 0, "next_offset": null }
```
- `setting`: the id asked. `value_kind`: `term_id` (values are term ids as strings, as stored) or
  `attribute_slug` (attribute slug without `pa_`, or a brand key of requirement 3).
- `taxonomy`: `product_cat`, `product_tag`, or null for the attribute settings.
- `stored`: the current value of the setting, resolved, stored order, at most 200; `[]` when nothing is
  stored. `stored_count`: number of stored values (can exceed 200).
- `resolved`: the `values` input resolved, input order; `[]` when `values` was not given.
- `matches`: one page of the values the setting accepts (after `search`); `[]` with `limit` 0 or no match.
  Terms by id ascending, attributes in the form's order.
- Item `value`: exactly what `update-setting` takes. `name`: term name or attribute label, entities
  decoded; null when `exists` is false. `path`: `product_cat` only, ` > ` between levels; null
  otherwise. `exists`: the value is a term of that taxonomy, or a choice the form offers for that setting.
- `offset`: the offset used. `next_offset`: the offset of the next page, null when this was the last.

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | logic | `SettingValuesTest` |
| 2 | security, logic (input handling) | `SettingValuesAbilitiesTest`, plus `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`, `AgentSettingChangesTest`, `GenerationStatsAbilitiesTest` (one `require_once` each, unchanged assertions) |
| 3 | none (records in `docs/decisions.md`) | |

`logic` here decides what an assistant later sends to `update-setting` (which products are in the feed),
so names and `exists` must be right. test-engineer: no. It reads names, not money, stock, orders or a
third-party sync; the implementer writes the tests after the code, with `get_terms()`,
`wc_get_attribute_taxonomies()` and `get_object_taxonomies()` stubbed by Brain Monkey.

## Acceptance criteria
- [ ] Stored `["15","88","15"]` for `filter_categories`, term 15 named `Shoes &amp; Bags` under `Men`, 88
      missing: `stored` = 15 with name `Shoes & Bags` and path `Men > Shoes & Bags`, then 88 with
      `exists` false; `stored_count` 2 (`SettingValuesTest`).
- [ ] A non-numeric value, `-15`, `15.5` (with term 15 existing) and an id of `product_tag` asked for
      `filter_categories` → `exists` false, and `-15`/`15.5` are not in the `include` sent (`SettingValuesTest`).
- [ ] Every `get_terms()` call receives `hierarchical` false and `suppress_filter` true; the include and
      ancestor calls `orderby` `none` (`SettingValuesTest`).
- [ ] Nothing stored, no `values`, `limit` 0 → `get_terms()` is never called; a page whose terms are all
      top-level runs no ancestor query (`SettingValuesTest`).
- [ ] 250 stored ids → 200 in `stored`, `stored_count` 250 (`SettingValuesTest`).
- [ ] Search with `limit` 2 and three matching terms → 2 items, `next_offset` 2; then `offset` 2 → 1 item,
      `next_offset` null; the search sent to `get_terms()` is `Shoes &amp; Bags` for `Shoes & Bags` (`SettingValuesTest`).
- [ ] `limit` 0 → `matches` `[]` and no page query (`SettingValuesTest`).
- [ ] Parent loop (A parent B, B parent A) → the call ends, path starts with `… > ` (`SettingValuesTest`).
- [ ] `manufacturer` with `product_brand` registered → choice `woo__product_brand` / `WooCommerce Brands`;
      `color` never offers it, and stored `pwb-brand` for `color` has `exists` false (`SettingValuesTest`).
- [ ] Attribute search is case-insensitive: `χρώμα` finds the label `Χρώμα`, `COLOR` finds the slug `color` (`SettingValuesTest`).
- [ ] Unknown setting → `dicha_skroutz_feed_unknown_setting`, 400 (`SettingValuesTest`).
- [ ] Definition: level `read`, readonly, capabilities `[ manage_options ]`, permission false without
      the capability; not registered at `off`, registered at `read` (`SettingValuesAbilitiesTest`, security).
- [ ] `""` for `search`, `offset`, `limit`, `values` → defaults 50 / 0 / none (`SettingValuesAbilitiesTest`).
- [ ] `git diff dev -- includes/class-dc-skroutz-feed-abilities.php` shows only the changed line of
      `custom_definitions()`; `includes/dc-common-abilities.json` unchanged (review).
- [ ] The measurement of "Performance budget" meets its ceilings: ≤ 26 queries, no `wp_options`
      write, memory growth ≤ 4 MB, ≤ 1 s per call (manual QA).
- [ ] Local site, MCP (`wp-local`), level Read only: `list-setting-values` for `filter_categories` and
      `manufacturer` returns the names the settings page shows; `list-settings` shows the new sentence (manual QA).

## Tasks
1. Values reader (requirements 1 to 11). Files: `includes/class-dc-skroutz-feed-setting-values.php`,
   `tests/unit/SettingValuesTest.php`, `tests/manual/measure-setting-values.php` (the seed and
   measurement of "Performance budget", not run by PHPUnit). Tests: `SettingValuesTest`.
2. Ability, wiring, registry (requirements 12 to 15), custom ability after DCP-020 "Rules for every
   ability" in the shape of `Dicha_Skroutz_Feed_Generation_Stats_Abilities` (spec 010). Files:
   `includes/class-dc-skroutz-feed-setting-values-abilities.php`, `includes/class-dc-skroutz-feed-abilities.php`
   (`custom_definitions()` only), `includes/class-dc-skroutz-feed.php`,
   `admin/class-dc-skroutz-feed-settings-registry.php`, `tests/unit/SettingValuesAbilitiesTest.php`, one
   `require_once` of each new class in the five ability tests named in "Tests". Tests:
   `SettingValuesAbilitiesTest` and those five.
3. Decisions record (requirement 17). File: `docs/decisions.md`. New section "Spec 011,
   list-setting-values (Theo, 2026-12-03)" at the top: Theo's question, the table of "Design: options
   weighed" in three lines, the chosen design, his answers to the open questions. In "Spec 009" the row
   011 becomes "spec 011, design in 'Spec 011'"; in "Specs 006 to 009" and "Spec 005 → Next custom
   abilities" the `list-setting-values` description gets "(design superseded by 'Spec 011': also search,
   paging and resolving a proposed list)"; the DCP-020 row's Reason adds "Spec 011 added
   `list-setting-values`; `list_settings()` stays as the template". No tests.

Requirement 16 is the docs-writer's, in the same PR.

## WooCommerce compatibility
- HPOS: no orders read. Block checkout: not touched; declarations unchanged.

## Performance budget
Target: 5,000 categories, 5,000 tags, 200 attributes, stored lists up to a few thousand ids, no object cache.
- Queries per call, terms: 1 registry option read; `get_terms()` calls: 1 `include` for `stored` +
  `values` (≤ 300 ids), 1 page (≤ 101 rows), ≤ 10 ancestor levels (in practice 2 to 4), each 2 queries
  (id select + `_prime_term_caches()`): ceiling ≤ 26 queries per call. None when a list is empty
  (requirement 4). `hierarchical` false keeps the SQL `LIMIT`; `suppress_filter` true keeps
  WooCommerce's `wc_change_term_counts()` (a termmeta read per term and a transient write) out.
  Attributes: `wc_get_attribute_taxonomies()` (transient, up to 2 option reads, or 1 small table query),
  `get_object_taxonomies()` (no query); paging in memory over ≤ a few hundred rows.
- Indexes: the page query filters `tt.taxonomy` (`KEY taxonomy`) and joins `wp_terms` on its primary
  key; `LIKE '%x%'` cannot use `KEY name`, so it scans the rows of that taxonomy only (≤ 5,000, a few ms);
  `ORDER BY t.term_id` with `LIMIT 101 OFFSET n`. The `include` queries use the primary key, with
  `orderby` `none` (no termmeta join, no filesort).
- Measurement (manual QA, acceptance): seed 5,000 categories (10 levels deep) and 5,000 tags on the local
  site, `php wp-cli option delete _transient_wc_term_counts`, then call `report()` through
  `php wp-cli eval` with `SAVEQUERIES`: browse `filter_categories` at offset 0 and 4,900, one search, and
  200 stored ids + 100 `values`. Each call: ≤ 26 queries, no INSERT or UPDATE on `wp_options`, memory
  growth over the boot ≤ 4 MB, ≤ 1 s. The seed script goes in `tests/manual/` and its terms are removed
  afterwards.
- Memory growth: ≤ about 700 `WP_Term` objects (stored 200, values 100, page 101, ancestors), under
  2 MB; output under 60 KB at the caps. No loop is unbounded: every list is capped by a constant.
- Full browse of 5,000 categories at `limit` 100: 50 calls, under one minute of the 60 reads a minute
  rate limit; a search normally needs one call.
- Storefront and other admin requests: two more class files loaded; no query. Nothing is cached or stored.
- External calls: 0.

## Security notes
- New surface: one read ability (REST `wp-abilities/v1`, MCP adapter), registered only at Read only or
  above; `permission_callback` `manage_options`, and `required_capabilities` on 7.2+; the template checks
  the level again and rate-limits 60 reads a minute per user.
- Input: `setting` is an enum, strings and arrays have length and count limits in the schema and clamps
  in code. No SQL of our own: `get_terms()` prepares and `esc_like()`s the search; ids go through `include`.
- Output: names of categories, tags and attributes, which the same users see on the settings page. No
  customer data, no secrets.
- Writes stay with `update-setting` (preview, the person's yes, change log). Human-only as before: the
  access level.

## AI abilities (MCP)
- Common five: unchanged code and contract. `get-status`: no new check (open question 3).
  `get-last-errors`: no new area. Registry: no new entry; the six list settings keep `secret` false and
  `agent` true, and their descriptions point to `list-setting-values` (requirement 15).
- New `list-setting-values` (read, `manage_options`, readonly, idempotent): input and output in
  Interfaces. Answers "which categories/tags/attributes does this setting use", "what is the id of X",
  and "what would this new list mean" before an `update-setting` preview.
- No new write ability: `update-setting` already changes the six lists with preview and change log.

## Browser check
Not needed: there is no screen. The access level for the MCP check is set by a person on Digital
Challenge → AI assistant and put back afterwards.

## Open questions
Answered by Theo, 2026-12-03: all four as recommended (B; no kit change now; no get-status check; no refusal of unknown ids).

1. Design B (separate ability, registry descriptions point to it) instead of a key in `list-settings`?
   Recommended: yes. A is drift outside the template's four places, lost at the next DCP-020 refresh,
   undocumented in the contract, and still needs B for finding new ids.
2. Propose to dc-plugin-dev-kit a DCP-020 change (a fifth fill-in place that adds names to
   `list-settings` rows)? Recommended: not now; only when a second DC plugin stores ids in settings, so
   the shape is designed from two cases.
3. A `get-status` check "the categories or tags filter refers to deleted terms"? Recommended: not now:
   it adds term queries to every status call, and `list-setting-values` already shows `exists` false.
   A follow-up if support meets it.
4. Should `update-setting` (and the form) refuse ids or slugs that do not exist? Recommended: not in this
   spec: the sanitizer is shared with the form, would drop stored ids of deleted terms on the next save
   (a change of stored data) and adds queries to every save; the ability's description makes the
   assistant resolve the new list and show the names before the preview.

## Follow-ups
- [F-UP-011-01] Performance measurement (manual QA): run the seed of 10,000 terms and the `report()` measurement as separate runs, so the "no wp_options write" check covers only the `report()` calls; wrap the seed in `wp_defer_term_counting( true )` (performance-reviewer, spec review).
- [F-UP-011-02] Ancestor memory over budget in the worst case: up to 400 distinct chains of depth 10 load about 4,400 WP_Term (5-7 MB) vs "about 700, under 2 MB" (queries stay <= 26). Correct the budget figure or cap ancestor terms per call (`includes/class-dc-skroutz-feed-setting-values.php:300-313`; performance-reviewer, code, minor).
- [F-UP-011-03] The manual measurement does not exercise the ancestor path: stored/page cases are whole chains (0 ancestor queries) and all cases share one warm process. Use 200 stored leaves (depth 9) of different chains plus 100 other leaves as `values`, run first or in its own process (`tests/manual/measure-setting-values.php:74-100`; performance-reviewer, code, minor).
Next: [F-UP-011-06]
