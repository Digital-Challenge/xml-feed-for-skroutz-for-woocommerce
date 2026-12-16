# QA: feature/016-specifications (PR #18)

Spec: docs/specs/016-specifications.md. Manual checks on plugindev.dicha.app (or staging).
Marked "browser-qa PASS": passed by the browser-qa agent on the local site (Theo's Chrome, 5/5 steps, option deleted afterwards).
Marked "NEEDS HUMAN": not run by any agent. WP-CLI on the local site is
`cd /c/laragon/www/demo-wordpress && php wp-cli <command>`; on staging `wp <command>`.
On staging pick a product with a "Material"-like attribute (local: Υλικό on product 370) and delete the option at the end.

## Settings screen
1. [browser-qa PASS] Settings, "Optional product fields": a seventh row "Specifications" after Expiration Date, a multi-select of
   all attributes (Size and Color included); the description says at most 10 attributes and shows a `<spec name="...">` example.
2. [browser-qa PASS] Choose three attributes, Save: "Settings saved.", the three still selected after reload.
3. [browser-qa PASS] `option update dicha_skroutz_feed_specifications '["yliko","nope"]' --format=json`, reload: Υλικό selected and
   "nope (not found)" shown.

## Feed
4. [browser-qa PASS] Generate with Υλικό, Color and Διαθεσιμότητα chosen: the product has `<specifications>` last, with
   `<spec name="Υλικό"><![CDATA[Μέταλλο, Ξύλο]]></spec>`; a variation gets only its own value; Color is not repeated where
   `<color>` has a value; a product without the attribute has none.
5. [browser-qa PASS] Clear the select, Save, generate: no `<specifications>` in the feed; the feed is the same as before.
6. Choose 11 attributes in the form: only the first 10 are kept.

## Skroutz validator (NEEDS HUMAN)
7. Upload the feed of check 4 to http://validator.skroutz.gr: note whether it accepts `<specifications>` after `<variations>`,
   CDATA in `spec`, and a field present on some products only. A refusal goes to Theo.

## AI abilities (NEEDS HUMAN where the access level matters)
8. Access "Read and changes" (`read_changes`), set by you in Digital Challenge -> AI assistant: `update-setting` `specifications`
   with 11 slugs previews only the first 10 (no apply); `["yliko"]` previews and applies after your yes;
   `list-setting-changes` shows it; `list-setting-values` `specifications` lists the attributes; `get-status` `optional_fields`
   is `ok` with "Specifications (1 attribute)" and `attention` with `["nope"]`; `preview-product-entry` on a product shows
   `specifications`; `get-skroutz-feed-rules` has 37 sections and `{ "sections": ["specifications"] }` ends with
   `Plugin checks: specifications.html`. Restore the setting afterwards.

## DC regression basics
9. Admin screens load (Skroutz settings, product edit, Export Feeds tab, AI assistant page) with no PHP notice.
10. Add to cart and checkout work; storefront pages have no new JS console errors.
11. WP-CLI: `wp option get dicha_skroutz_feed_change_log --format=json` shows the specifications change; the feed generation
    command runs.

## Follow-up fixes (F-UP-016-01 to 04)
12. Put an invisible character XML does not allow (e.g. U+FFFF, or a control character pasted from another program) in a
    chosen attribute's term and in a product name, generate: the feed builds, each such character is a space, the rest of the
    text is kept. Restore the term and the name afterwards.
13. Access "Read only" or higher: `explain-product` on a product with specifications returns a `specifications` key with
    label → value pairs; on a product without any it is `null`. The case where `loadXML()` still fails (error "The feed is not
    valid XML, the previous file is kept", the previous skroutz.xml kept) has no input that reproduces it and no test.
