# QA: feature/014-outlet-expiration-date (PR #17)

Spec: docs/specs/014-outlet-expiration-date.md. Manual checks on plugindev.dicha.app (or staging).
Marked "browser-qa PASS": passed by the browser-qa agent on the local site (Theo's Chrome, 7/7 steps, site restored).
Marked "NEEDS HUMAN": not run by any agent. WP-CLI on the local site is
`cd /c/laragon/www/demo-wordpress && php wp-cli <command>`; on staging `wp <command>`.

## Settings and product screens
1. [browser-qa PASS] Settings, "Optional product fields": six rows. Outlet offers Not used, Product tag, Custom field,
   Field on the product page; Expiration Date offers Not used, Custom field, Field on the product page.
2. [browser-qa PASS] Outlet -> Product tag shows a tag select (typing `myap` lists the tag); Custom field shows the meta key
   input; Field on the product page shows the Export Feeds line; Not used shows none.
3. [browser-qa PASS] Outlet = Product tag, Expiration Date = Field on the product page, Save: "Settings saved.", both kept.
4. [browser-qa PASS] Product -> Export Feeds: an "Expiration date" picker; set a date, Update, reload: kept. Variations have no date field.
5. [browser-qa PASS] Outlet = Field on the product page: "Skroutz outlet" checkbox on the product, select on each variation
   (Same as the product, Yes, No); both kept after reload; unticking deletes the meta.

## Feed
6. [browser-qa PASS] Generate: the outlet product has `<outlet>Y</outlet>` and the date as `<expiration_date><![CDATA[YYYY-MM-DD]]></expiration_date>`; its variation set to No has `<outlet>N</outlet>`.
7. [browser-qa PASS] Both options Not used: the feed has no new nodes (byte for byte the old feed).
8. A custom field with `ΝΑΙ`, `true`, `0`, `maybe` (outlet) and `31/12/2027`, `20271130`, `next spring` (date): `Y`/`N` or no node
   for outlet, the date as `YYYY-MM-DD`, an unreadable text sent as it is and reported by the product warnings.

## Skroutz validator (NEEDS HUMAN)
9. Upload a feed with `<variation><outlet>N</outlet>` and an `expiration_date` of `next spring` to http://validator.skroutz.gr:
   note whether it accepts them. A refusal goes to Theo.

## AI abilities (NEEDS HUMAN where the access level matters)
10. [browser-qa PASS] `update-setting` outlet, `list-setting-values`, `get-status` (optional_fields), `get-skroutz-feed-rules` (outlet section).
11. `update-product-fields` preview, apply with the token (checked live by the implementer).
12. NEEDS HUMAN: at access "Read only" `update-product-fields` is not listed (covered by a unit test only).

## DC regression basics
13. Admin screens load (Skroutz settings, product edit, Export Feeds tab, AI assistant page) with no PHP notice.
14. Add to cart and checkout work; storefront pages have no new JS console errors.
15. WP-CLI: `wp option get dicha_skroutz_feed_change_log --format=json` shows the outlet change; the feed generation command runs.
