# QA: feature/017-non-guessable-feed-name (PR #20)

Spec: docs/specs/017-non-guessable-feed-name.md. Manual checks on plugindev.dicha.app (or staging).
Marked "browser-qa PASS": passed by the browser-qa agent on the local site (Theo's Chrome, 8/8 Browser check steps plus the AI steps).
Marked "NEEDS HUMAN": not run by any agent. WP-CLI on the local site is
`cd /c/laragon/www/demo-wordpress && php wp-cli <command>`; on staging `wp <command>`.
`$F` is `wp-content/uploads/dc-export-feeds/`. Restore at the end of each check: delete the options
`dicha_skroutz_feed_private_file_name` and `dicha_skroutz_feed_file_key`, delete `skroutz-*` in `$F`, generate.

## Feed folder and URL page
1. [browser-qa PASS] "Update XML feed", then open `$F` in the browser: no "Index of" listing (an `index.php` is there).
2. [browser-qa PASS] Settings page on an existing shop: URL `.../skroutz.xml`, a warning that anyone who guesses it can read the feed;
   the section "Feed URL" with the unticked "Use a private feed URL" and a bold note to change the URL at Skroutz, BestPrice and every other reader.
3. [browser-qa PASS] Tick, Save: URL `.../skroutz-<16 hex>.xml`, a warning naming the old URL with "Remove the old URL"; the new URL opens
   the same XML as the old one.
4. [browser-qa PASS] "Update XML feed": both URLs show the same, newer `<created_at>`.
5. [NEEDS HUMAN] "Remove the old URL" with the real browser confirm (the agent stubbed `window.confirm()`): Cancel changes nothing,
   OK removes the old URL (404 for `skroutz.xml` and its zip), the private URL opens, other plugins' files in `$F` stay.
6. [NEEDS HUMAN] "Change the private URL" with the real confirm: Cancel changes nothing; OK gives a new random part that opens the same XML,
   the previous URL gives 404.
7. [browser-qa PASS] Reload: no notice stays.

## Hosts and shops
8. [NEEDS HUMAN] A host without hard links (`link()` disabled or a file system that refuses them), if one is available: opt in, the page says
   the old file is a copy (state "attention"), generate, both files hold the same bytes. Locally checked with `php -d disable_functions=link`.
9. [NEEDS HUMAN] On a staging shop with a real Skroutz and BestPrice account: change the feed URL at Skroutz and at BestPrice to the private
   one while the old one is still kept, check that both fetch it, then "Remove the old URL". Skroutz's validator (http://validator.skroutz.gr)
   accepts the private URL.
10. [NEEDS HUMAN] Reinstall: deactivate and delete the plugin (uninstall keeps the files), install and activate again: the same
    `skroutz-<16 hex>.xml` is adopted, the page shows the private URL, no old URL.
11. New install (fresh site): activate, the URL is private from the start and there is no "Feed URL" section.
12. Server cron and `php wp-cli dicha-skroutz-xml generate --type=skroutz` write the private file (and the old one while it is kept).

## AI abilities (access "Read and changes", set by you; the agent must not lower it)
13. [browser-qa PASS] `get-status` check `feed_url`: `off` before, `attention` after opt-in; its `details.feed_url` ends `skroutz-[hidden].xml`.
14. [browser-qa PASS] `update-setting` `private_file_name` `"yes"` previews first, applies after your yes; `""` gives `dc_value_rejected`;
    `feed_file_key` gives `dc_not_changeable`; `list-settings` shows `feed_file_key` as secret with no value.
15. [browser-qa PASS] `list-setting-changes` has both settings, the key as `hidden`; no output holds the random part.

## DC regression basics
16. Admin screens load (Settings page, WooCommerce product edit tab "Feed settings"), no PHP notices.
17. Add to cart and checkout work.
18. No new JS console errors on the settings page.
19. WP-CLI commands run (`dicha-skroutz-xml generate`).
