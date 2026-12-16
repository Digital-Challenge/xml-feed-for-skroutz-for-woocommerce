# Spec 019: One class for the Skroutz product fields

Status: approved (Theo, 2026-12-15) · Size: M (part 1 of 5 of an L) · Depends on: none (`dev` at `189f0e0`) · Branch: chore/019-remove-duplicate-code

Plan: Theo's request of 2026-12-15 (remove duplicated code, no change of the feed) is size L. It is split into five M
specs, 019 to 023; the split, the scope of each and the order are in `docs/decisions.md` → "Specs 019 to 023, removing
duplicated code (architect plan, 2026-12-15, waits for Theo)". 019, 020 and 021 touch different files and can be built at
the same time; 022 waits for 020, 023 for 019, 020 and 021.

## Goal
Nothing changes for the shop owner except one thing: in the products list, Quick Edit → Skroutz availability → "Default
availability" now removes the stored value instead of storing an empty one, like the product screen and Bulk Edit already
do (the feed and the list show the same thing either way). Behind the screen, one class shows and saves all five Skroutz
fields of a product and of a variation (EAN/Barcode, Skroutz Price, Skroutz Availability, Skroutz outlet, Expiration
date), with one save routine, one permission check and the meta keys written in one place. The AI ability
`update-product-fields` and Quick/Bulk Edit save through that same routine. The class `Dicha_Skroutz_Feed_Entry_Field_Inputs`
goes away.

## Out of scope
- The feed generation, the data helper, `Product_Checks` and the creator: they keep their literal meta keys until spec 023
  (they are files of specs 020 and 022; using the constants there now would make 020 wait for 019).
- Any change of feed output, public hooks and their arguments, option names, meta keys, Greek feed values, Greek `WP_Error`
  messages (AGENTS.md → Repo-specific notes), screen texts or markup.
- The filter `dicha_skroutz_feed_availability_meta_key`: the screens keep writing the fixed key, as today; only the feed
  reads the filtered key.
- The default of the EAN setting differs between the product screen (shown by default on WooCommerce older than 9.2) and the
  feed (not read unless the setting is saved as "yes"): open question 2.

## External API facts
None: no external service is called.

## Requirements
1. `Dicha_Skroutz_Feed_Product_Fields` holds the five meta keys as constants (Interfaces) and nothing else in the plugin
   writes them as literals in the files of this spec: `Product_Fields`, `Product_List`, `Product_Field_Abilities` and
   `Optional_Fields::FIELDS` (`plugin_meta` of `outlet` and `expiration_date` are the constants, same values).
2. `Product_Fields::value_to_store( $field, $raw, $is_variation )` is the one rule of what a posted value becomes: `null`
   (leave the stored value), `''` (delete the meta) or the value to store, per the table in Interfaces. It reproduces
   today's rules of each field exactly; the only change is requirement 7.
3. `Product_Fields::save_product( $product_id, $posted )` and `save_variation( $variation_id, $posted )` write only through
   one private `save_meta()` and return the changed lines. They write nothing and return `[]` when the user lacks
   `edit_post` on the post; `save_variation()` also needs `edit_post` on the parent (WooCommerce registers
   `product_variation` without `map_meta_cap`). A value equal to the stored one writes nothing and gives no line.
4. `save_variation()` never writes `expiration_date` (a variation takes the parent's), whatever `$posted` holds.
5. The product screen (`save_product_custom_fields()`) and the variation save (`save_variation_skroutz_fields()`) keep
   their nonces and read the request as today: EAN only while the EAN setting is on (else not posted), and a missing EAN,
   availability or price counts as `''` (deletes, as today); a missing outlet or date counts as not posted. A value that is
   not a string (an array in a forged request) counts as missing. Both then call `save_product()` / `save_variation()`.
6. The prices are stored as today: the posted text through `wc_format_decimal()`, cast to float and stored as its string
   (`12.50` → `12.5`; a comma separator is converted by `wc_format_decimal()` as today), `''` or `0` deletes.
7. Quick Edit: "Default availability" (`''`) deletes `dicha_skroutz_feed_custom_availability` (today it stores `''`). A valid
   value is stored, an unknown one changes nothing. Existing empty values on live sites stay as they are: the feed, the
   column and the list filter already treat `''` and a missing meta the same, so no migration.
8. Bulk Edit keeps its choices: "— No Change —" (`''`) changes nothing, "Default availability" (`restore_default`) deletes,
   a valid value is stored, an unknown one changes nothing.
9. Quick and Bulk Edit keep their nonce checks (`inlineeditnonce`, `bulk-posts`) and `manage_woocommerce`, and save through
   `save_product( $post_id, [ 'availability' => ... ] )`, so they also need `edit_post`.
10. `update-product-fields` keeps its contract (input, output, errors, preview, token, `state()`) and writes only through
    `Product_Fields::save_product()` / `save_variation()`.
11. `includes/fields/class-dc-skroutz-feed-entry-field-inputs.php` is deleted with its `require_once`; the screens print the
    same fields, labels and markup as before; the outlet and date inputs still appear only when the source of that field
    is "Field on the product page", read once per request.
12. The feed scenario suite (`tests/feed/run.php`, spec 018) exits 0 with the same totals as at the merge base, and
    `composer test` is green.

## Interfaces
`admin/class-dc-skroutz-feed-product-fields.php` → `Dicha_Skroutz_Feed_Product_Fields` (aim under 450 lines; render and save
of the five fields; the hooks and their wiring in `Dicha_Skroutz_Feed::define_product_hooks()` do not change):
- Constants: `EAN_META = 'dicha_skroutz_feed_ean_barcode'`, `AVAILABILITY_META = 'dicha_skroutz_feed_custom_availability'`,
  `PRICE_META = 'dicha_skroutz_feed_price'`, `OUTLET_META = 'dicha_skroutz_feed_is_outlet'`,
  `DATE_META = 'dicha_skroutz_feed_expiry_date'`, and `META_KEYS` = field => key for the fields `ean`, `availability`,
  `price`, `outlet`, `expiration_date`.
- Hook methods, names and signatures unchanged: `register_export_feeds_tab( array $tabs ): array`,
  `render_export_feeds_panel(): void`, `add_ean_field_under_sku(): void`, `add_skroutz_price_field(): void`,
  `save_product_custom_fields( $post_id ): void`, `print_variation_skroutz_fields( int $loop, array $variation_data, WP_Post $variation ): void`,
  `save_variation_skroutz_fields( int $variation_id, int $i ): void`.
- `public static function value_to_store( string $field, ?string $raw, bool $is_variation ): ?string`

  | Field | `null` raw | `''` | Stored | Anything else |
  |---|---|---|---|---|
  | `ean` | `null` | `''` (also `'0'`) | the text | |
  | `availability` | `null` | `''` (also `'0'`) | a key of `Dicha_Skroutz_Feed_Availability::get_options()` | `null` |
  | `price` | `null` | `''` (also `'0'`) | `(string) (float) wc_format_decimal( $raw )` | |
  | `outlet` | `null` | `''` | `yes`; `no` only for a variation | `null` |
  | `expiration_date` | `null` | `''` | a valid `YYYY-MM-DD` (`Dicha_Skroutz_Feed_Field_Formats::is_date()`) | `null` |
  An unknown field returns `null`.
- `public function save_product( int $product_id, array $posted ): array` and
  `public function save_variation( int $variation_id, array $posted ): array`. `$posted`: field => raw string, `null` or
  absent for "not posted"; unknown keys are ignored. Return, `@return array<int, array{product_id: int, field: string, before: string, after: string}>`:
  ```
  [ { "product_id": 784, "field": "outlet", "before": "", "after": "yes" },
    { "product_id": 784, "field": "price",  "before": "12.5", "after": "" } ]
  ```
  `product_id` the post written (the variation's own id for a variation); `field` one of the five names; `before` the stored
  meta as text, `''` when there was none; `after` what is stored now, `''` when the meta was deleted. `[]` when nothing
  changed or the user may not edit it.
- Private: `save_meta()` (one write per changed field, the line), `posted()` (one reader of `$_POST` for the hook methods),
  `plugin_fields()` (the two source options, once per request), `is_ean_field_enabled()` (unchanged).

`admin/class-dc-skroutz-feed-product-list.php` → `Dicha_Skroutz_Feed_Product_List::quick_and_bulk_edit_save_availability( int $post_id ): void`
(signature and hook unchanged) builds the raw value and calls `save_product()`; the column and the filter read
`Product_Fields::AVAILABILITY_META`.

`includes/ai/class-dc-skroutz-feed-product-field-abilities.php` → `Dicha_Skroutz_Feed_Product_Field_Abilities`: public
methods unchanged; the private writer becomes a `Dicha_Skroutz_Feed_Product_Fields`; `state()` and the preview lines read
`Product_Fields::OUTLET_META` / `DATE_META`.

`includes/fields/class-dc-skroutz-feed-optional-fields.php` → `Optional_Fields::FIELDS['outlet']['plugin_meta']` =
`Dicha_Skroutz_Feed_Product_Fields::OUTLET_META`, `['expiration_date']['plugin_meta']` = `DATE_META`.

No new option, table, hook, Action Scheduler action or setting. No screen text changes.

## Tests
| Task | Kinds | Test class |
|---|---|---|
| 1 | security, regression; the `logic` tests of spec 014 moved unchanged | `ProductFieldsTest` (renamed from `EntryFieldInputsTest`), `AvailabilityValidationTest` (product and variation tests unchanged), `ProductFieldAbilitiesTest` (unchanged, must stay green), `OptionalFieldsTest` (unchanged) |
| 2 | security, regression | `AvailabilityValidationTest` |

- `ProductFieldsTest`: `tests/unit/EntryFieldInputsTest.php` moves to `tests/unit/ProductFieldsTest.php`; its calls are
  adapted to the new API (`value_to_store( 'outlet', ... )`, `save_product( 784, [ 'outlet' => 'yes', 'expiration_date' => '2027-05-30' ] )`),
  its assertions stay. New: `security`: without `edit_post` neither `save_product()` nor `save_variation()` writes any of
  the five fields; `regression`: `value_to_store()` for `ean`, `availability`, `price` matches today's rules (`''`/`'0'`
  delete, unknown availability `null`, price `12.50` → `12.5`); `save_variation()` ignores
  `expiration_date`; a non-string posted value on the screen deletes EAN/availability/price and leaves outlet/date.
- `AvailabilityValidationTest`, task 2: `test_quick_edit_validates_availability` changes (requirement 7): `''` deletes,
  `'3'` stores, `'bogus'` changes nothing. New `security`: Quick and Bulk Edit write nothing without `manage_woocommerce`
  and nothing without `edit_post`.
- The test files that `require_once` the deleted file (`AgentSettingChangesTest`, `AvailabilityValidationTest`,
  `EntryFieldInputsTest`, `GenerationStatsAbilitiesTest`, `MissingDataAbilitiesTest`, `ProductAbilitiesTest`,
  `ProductFieldAbilitiesTest`, `RulesAbilitiesTest`, `SettingValuesAbilitiesTest`) require
  `admin/class-dc-skroutz-feed-product-fields.php` instead; `OptionalFieldsTest` requires it too (the constant). No other
  change to them.

test-engineer: no. Nothing new is computed: the spec moves code; the implementer writes the regression and security tests
after the code, and the `logic` tests of spec 014 move with their assertions unchanged.

## Acceptance criteria
- [ ] Req. 1: `git grep -nE "'dicha_skroutz_feed_(ean_barcode|custom_availability|price|is_outlet|expiry_date)'"` lists, in
      the files of this spec, only the constants in `Product_Fields` (grep, code-reviewer).
- [ ] Req. 2, 6: `ProductFieldsTest` regression tests of `value_to_store()`.
- [ ] Req. 3, 4: `ProductFieldsTest` (lines returned, unchanged value writes nothing, `edit_post` on post and parent,
      variation date ignored).
- [ ] Req. 5: `ProductFieldsTest` (nonce, non-string values), `AvailabilityValidationTest` product and variation tests green
      unchanged.
- [ ] Req. 7, 8, 9: `AvailabilityValidationTest`; browser check steps 5 and 6.
- [ ] Req. 10: `ProductFieldAbilitiesTest` green without changes to its assertions.
- [ ] Req. 11: the file is gone, `git grep Entry_Field_Inputs` finds only `docs/` history (specs, decisions); browser check
      steps 2 to 4.
- [ ] Req. 12: suite run at the merge base and on the branch, same totals, exit 0 (manual QA, written in the PR); `composer test`.

## Tasks
1. **Product_Fields saves every field** (req. 1 to 6, 10, 11). Move the outlet/date render and save of
   `Entry_Field_Inputs` into `Product_Fields`; add the constants, `value_to_store()`, `save_product()`, `save_variation()`,
   `save_meta()`, `posted()`; the two hook saves call them. Delete `includes/fields/class-dc-skroutz-feed-entry-field-inputs.php`
   and its `require_once` in `includes/class-dc-skroutz-feed.php` (line 95; touch no other line of `load_dependencies()`, specs
   020 and 021 add lines there). `Optional_Fields::FIELDS` uses the constants. `Product_Field_Abilities` writes through
   `Product_Fields`. Move `EntryFieldInputsTest` to `ProductFieldsTest`, fix the `require_once` lines named in Tests.
   Files: `admin/class-dc-skroutz-feed-product-fields.php`, `includes/fields/class-dc-skroutz-feed-entry-field-inputs.php`
   (deleted), `includes/fields/class-dc-skroutz-feed-optional-fields.php`, `includes/ai/class-dc-skroutz-feed-product-field-abilities.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/*` as named. Tests: `ProductFieldsTest`, `AvailabilityValidationTest`,
   `ProductFieldAbilitiesTest`, `OptionalFieldsTest`.
2. **Quick and Bulk Edit through Product_Fields** (req. 7 to 9). `quick_and_bulk_edit_save_availability()` maps the request
   to a raw value (`restore_default` → `''`, Bulk `''` → not posted) and calls `save_product()`; the column and filter read
   the constant. Files: `admin/class-dc-skroutz-feed-product-list.php`, `tests/unit/AvailabilityValidationTest.php`.
   Tests: `AvailabilityValidationTest`.

Docs (docs-writer, same PR): `docs/developer.md` (the `Product_Fields` row and API replace the `Entry_Field_Inputs`
paragraph, lines 23, 100, 259, 275, 281); `docs/support-agent.md` line 149 is already right for Quick Edit (check it);
`docs/user-guide.md` unchanged. `docs/decisions.md`: the Quick Edit decision (open question 1).

## WooCommerce compatibility
- HPOS: no order is touched.
- Block checkout: not affected (product admin screens only); the declarations stay as they are.

## Performance budget
Scale: catalog — the code runs on product save hooks (`woocommerce_process_product_meta`, `woocommerce_save_product_variation`,
`save_post` for Quick/Bulk Edit).
- Target: 50.000 products, 250.000 variations; Bulk Edit of up to one list page (WordPress caps it at the page size,
  at most 999).
- No new hook, loop or query type. Each save reads the post's meta once (`get_post_meta()`: one query per post when its
  meta is not yet cached, then the cache) and writes only the fields whose value changed (today: up to five writes per
  product save, always). Bulk Edit of N products: N × (at most 1 meta query + at most 1 write), as today.
- `save_post` during an ERP or CSV import: the handler returns before any query (no `_inline_edit` / `bulk-posts` nonce in
  the request), as today.
- `update-product-fields`: at most 50 items per call, posts and meta primed in up to three queries (the ids, their
  parents, `update_meta_cache`), as today.
- Storefront: nothing runs.
- Orders: none touched. External calls: 0 per item. Terms/attribute values: not read.
- Memory: no job; growth per request is limited to WordPress's own Bulk Edit (no per-item array kept).
- Slowest operation: Bulk Edit of 999 products, ≤ 999 meta writes on top of WordPress's own bulk edit; the meta reads
  hit the cache WooCommerce has already loaded.

## Security notes
No new entry point, form, AJAX action, route, cron job or secret. The existing ones:
- Product screen save (`woocommerce_process_product_meta`): nonce `dicha_skroutz_save_product_fields`, now also
  `edit_post` on the product inside `save_product()`.
- Variation save (`woocommerce_save_product_variation`, WooCommerce's AJAX, which checks `edit_products` and its nonce):
  nonce `dicha_skroutz_save_variation_fields`, `edit_post` on the variation and on the parent (all five fields, today only
  outlet).
- Quick/Bulk Edit (`save_post`): WordPress nonces `inlineeditnonce` / `bulk-posts`, `manage_woocommerce`, now also
  `edit_post`. Values through `sanitize_text_field( wp_unslash() )` and the availability allowlist.
- Ability `update-product-fields`: unchanged (level `read_changes`, `edit_products`, `edit_post` per item and parent,
  preview and token).

## AI abilities (MCP)
No new ability, check, area or registry entry. `get-status` and `get-last-errors` are unchanged. `update-product-fields`
keeps its contract and now writes through the product screen's own `save_product()` / `save_variation()`, as its
description already says. Its writes stay unrecorded in the change log (decision of 2026-12-05, `docs/decisions.md` →
DC patterns → DCP-019).

## Browser check
Not run by browser-qa (kickoff answer, Theo 2026-12-15): these steps go to the manual QA list.

Local site, as admin (no shop manager exists on the site; the capability checks are in the tests). No AI access level
needed. WP-CLI from `C:/laragon/www/demo-wordpress` as `php wp-cli`. Products: simple 370 "Eames Plastic Side Chair",
variable 784 with variations 785, 786, 787 (checked 2026-12-15). Decimal separator `.` (`php wp-cli option get
woocommerce_price_decimal_sep`).
1. Setup (WP-CLI): write down `php wp-cli post meta list 370 --format=json`, the same for 786, and
   `php wp-cli option get dicha_skroutz_feed_outlet --format=json`, `... dicha_skroutz_feed_expiration_date --format=json`,
   `... dicha_skroutz_feed_enable_ean_field` (expected `yes`). Then `php wp-cli option patch update dicha_skroutz_feed_outlet
   source plugin_field` and the same for `dicha_skroutz_feed_expiration_date`.
2. Admin, edit 370: Inventory shows "EAN/Barcode"; General shows "Skroutz Price (€)"; "Export Feeds" shows "Skroutz
   Availability", the "Skroutz outlet" checkbox and "Expiration date". Set EAN `5201234567890`, price `12.50`,
   availability "Available from 1 to 3 days", tick outlet, date `2027-05-30`, Update. After reload all five are shown;
   `php wp-cli post meta get 370 <key>` gives `5201234567890`, `12.5`, `2`, `yes`, `2027-05-30`.
3. Admin, 370: clear EAN, price and date, availability "Default availability", untick outlet, Update. The five
   `post meta get` print nothing (exit 1).
4. Admin, 784 → Variations, open 786: "Skroutz Availability", "Skroutz Price", "EAN/Barcode", "Skroutz outlet" (Same as
   parent / Yes / No), no date. Set "Available", `9.90`, `5200000000001`, No; Save changes; meta of 786: `1`, `9.9`,
   `5200000000001`, `no`. Then "Default availability", empty price and EAN, "Same as parent", Save: the four print nothing.
5. Admin, Products list: column "Skroutz availability". Quick Edit 370 → "Available from 4 to 6 days", Update: the column
   shows it, meta `2.5`. Quick Edit 370 → "Default availability", Update: the column shows "Default availability" and
   `php wp-cli post meta list 370 --keys=dicha_skroutz_feed_custom_availability` lists nothing (the change of req. 7).
6. Admin, Bulk Edit 370 and 784 → "Skroutz availability" "Available": both meta `1`. Bulk Edit both with "— No Change —":
   both still `1`. Bulk Edit both "Default availability": both meta gone.
7. Restore (WP-CLI): the two options to the JSON written in step 1 (`php wp-cli option update <name> '<json>' --format=json`)
   and every meta of 370 and 786 written in step 1.

## Open questions
1. Quick Edit "Default availability": delete the meta (as the product screen and Bulk Edit) or keep storing `''`?
   Recommended: delete (requirement 7). The feed, the column and the filter cannot tell the two apart, so nothing
   visible changes, and one rule remains. Only requirement 7 and the changed test depend on it.
   **Answer (Theo, 2026-12-15): delete, as recommended.**
2. The EAN setting's default differs: the product screen shows the field by default on WooCommerce before 9.2, the feed
   reads the EAN only when the setting is stored as "yes". Recommended: leave it out of this refactor (making them agree
   changes the feed of sites on old WooCommerce that never saved the settings page) and decide it as a separate fix.
   **Answer (Theo, 2026-12-15): leave it out; no fix and no follow-up, few sites run WooCommerce older than 9.2.**
3. Quick/Bulk Edit add `edit_post` to `manage_woocommerce` (requirement 9) rather than replace it. Recommended: add, so
   nobody gains a permission; a shop manager has both.
   **Answer (Theo, 2026-12-15): add, as recommended.**

## Follow-ups

Next: [F-UP-019-03]

