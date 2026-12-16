# QA: feature/013-season-sizefit-author-origin (PR #16)

Spec: docs/specs/013-season-sizefit-author-origin.md. Manual checks on plugindev.dicha.app (or staging).
Marked "browser-qa PASS": passed by the browser-qa agent on the local site (Claude in Chrome, 5/5 steps, no JS
console errors, site restored). Marked "NEEDS HUMAN": not run by any agent. WP-CLI on the local site is
`cd /c/laragon/www/demo-wordpress && php wp-cli <command>`; on staging `wp <command>`.

## Settings section and feed
1. [browser-qa PASS] Digital Challenge -> Skroutz settings: a section with four rows (Season, Size Fit, Author,
   Country of Origin), each a dropdown with Not used, the product attributes and Custom field; Country also Fixed text.
2. [browser-qa PASS] Custom field and Fixed text show their input only when chosen, and hide it again.
3. [browser-qa PASS] Save with Season = an attribute (Υλικό) and Country = Fixed text (Ελλάδα): after the reload both are kept.
4. [browser-qa PASS] Regenerate the feed: products with the attribute have `<season>` and `<country_of_origin>`; products
   without a season value have only `<country_of_origin>` (the fixed text); a variable product takes the value of the parent.
5. [browser-qa PASS] A custom field or attribute that matches nothing shows "nope (not found)" (Season checked; the same row
   for Size Fit, Author and Country was NOT checked: look at those three).
6. [browser-qa PASS] All four on Not used: the feed has no new nodes and is byte for byte the old feed (compare with a copy
   of the feed made before the update).
7. [browser-qa PASS] The four saved options have autoload off (`wp option get` / database: `autoload` is `auto-off`/`no`).
8. Values over the limits (Season and Size Fit 100 characters, Author and Country 255): the feed still writes them
   (cut at 1,024 characters only) and the product warnings of spec 007 report them.
9. A value with `&`, `<` or quotes in an attribute or a custom field: the feed XML stays valid.

## Skroutz validator (NEEDS HUMAN)
10. Upload a feed with the four nodes to http://validator.skroutz.gr (spec's open point): no error for `season`,
    `size_fit`, `author`, `country_of_origin`. Note whether `Ελλάδα`, `Greece` or a code is preferred.
11. Optional: BestPrice ignores the unknown nodes (decided by Theo); a quick look at the BestPrice import.

## AI abilities (NEEDS HUMAN: agents never raise the access level)
12. Set AI assistant access to "Read only": `list-settings` shows the four new settings; `get-status` has an
    `optional_fields` check that flags a field pointing to nothing (a missing attribute or empty custom field).
13. `preview-product-entry` for a product with a value: the four nodes appear with their values; `get-skroutz-feed-rules`
    includes `season`, `size_fit`, `author`, `country_of_origin` with their limits.
14. Level "Read and change settings" (`read_changes`): `update-setting` on each of the four fields works and
    `list-setting-changes` shows a row per change (DCP-019); an invalid value is refused. Put the level back afterwards.
15. Level "Off": none of these abilities is offered.

## DC regression basics
16. Admin screens load without PHP notices: Digital Challenge -> Skroutz settings, AI assistant page, a product's
    Digital Challenge tab.
17. Add to cart and checkout work on the shop front.
18. No new JS console errors on the settings page (browser-qa PASS) and the product edit screen.
19. WP-CLI feed generation runs: `wp dicha-skroutz-xml generate --type=skroutz` (or the server cron entry point) finishes without errors;
    the feed file is written to `uploads/dc-export-feeds/`.
20. Translations: `languages/xml-feed-for-skroutz-for-woocommerce.pot` is current; the Greek comes from translate.wordpress.org.
21. Inputs of the optional fields (fix 44db63e, Theo's request): in your own Chrome, choose Custom field on Season and
    Fixed text on Country, click into each input and type a letter: no autofill dropdown of saved names, addresses or
    emails. browser-qa saw none, but its screenshots may not capture Chrome's native popup (NEEDS HUMAN). The inputs sit
    below the select, as wide as it, placeholders `Enter meta key…` and `Fixed text, e.g. Greece` (browser-qa PASS).
