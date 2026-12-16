# QA: feature/011-list-setting-values (PR #13)

Spec: docs/specs/011-list-setting-values.md. Manual checks on plugindev.dicha.app (or staging).
Browser QA on the local site: not run (no screen). Nothing below is marked as passed by browser-qa; the unit
tests (SettingValuesTest, SettingValuesAbilitiesTest) cover the logic. WP-CLI on the local site is
`cd /c/laragon/www/demo-wordpress && php wp-cli <command>`; on staging `wp <command>`.

## The new ability (MCP, wp-local or the staging MCP)
1. Digital Challenge -> AI assistant: set the access level to "Read only". Through MCP call
   `list-setting-values` with `setting` `filter_categories`: the names of `stored` match the categories ticked
   on the settings page; a deleted category shows `exists` false; a child category has a `path` like `Men > Shoes`.
2. Same call with `setting` `manufacturer`: the choices are the names the settings page offers (attributes,
   and `WooCommerce Brands` when that taxonomy exists).
3. `search` with part of a category name (also with `&` in the name): the right terms, `next_offset` set when
   there are more than `limit`; call again with `offset` = `next_offset`: the next page.
4. `values` with a few ids of a proposed list (one nonexistent): `resolved` shows names and `exists` false for the bad one.
5. Unknown `setting`: error `dicha_skroutz_feed_unknown_setting`.
6. `list-settings` shows the new sentence in the descriptions of the six settings.
7. Level "Off": the ability is not offered. Put the access level back to what it was.
8. The ability changes nothing: the change log (`wp option get dicha_skroutz_feed_change_log --format=json`)
   gets no new row from these calls.

## Performance (local site, spec "Performance budget"; F-UP-011-01)
9. Seed 5,000 categories (10 levels deep) and 5,000 tags and measure with `tests/manual/measure-setting-values.php`,
   as two separate runs (seed first, with `wp_defer_term_counting( true )`, then the measurement). Ceilings: at most
   26 queries, no `wp_options` write, memory growth at most 4 MB, at most 1 s per call. Delete the seeded terms after.

## DC regression basics
10. Admin screens load without PHP notices: Digital Challenge -> Skroutz settings, AI assistant page, a product's
    Digital Challenge tab.
11. Add to cart and checkout work on the shop front.
12. No new JS console errors on the admin screens above and on the shop.
13. WP-CLI feed commands run (`wp dicha-skroutz-xml`) and the feed file is produced.
