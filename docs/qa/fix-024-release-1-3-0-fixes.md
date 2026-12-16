# QA: fix/024-release-1-3-0-fixes (PR #35, spec 024)

Site: plugindev.dicha.app (or staging). Browser QA did not run on the local site: every check below is for the human.
On the local site use `php wp-cli` where the list says `wp`.

## Spec 024 checks
1. Settings page `admin.php?page=xml-feed-for-skroutz-for-woocommerce`: the WP Cron schedule field description shows as two paragraphs, the second in bold, no `<br>`.
2. Left-over zip. With the private feed URL on, copy a `skroutz-<random>.xml.zip` of the feed folder to `skroutz.xml.zip` (spec "Browser check" step 2 has the command), so only the zip is old. Reload the page: the URL box shows the old-URL warning and "Remove the old URL". Press it and confirm: notice "The old URL is removed.", the box shows "Only those you give this URL to can read the feed.", `skroutz.xml.zip` is gone.
3. `admin.php?page=dc-ai-assistant` loads with the section "Skroutz/BestPrice XML" and its Access field (another DC plugin's copy: looks as before; this plugin's copy: texts in English until translate.wordpress.org has them).
4. NEEDS HUMAN: set the access to "Read only" (Digital Challenge, AI assistant), then
   `wp eval --user=<admin> 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/find-products-missing-data" )->execute( [ "include_invalid" => true ] ) );'`
   returns an array, not `ability_invalid_output`; with `"include_invalid" => "false"` the answer has `include_invalid` false. Set the access back to what it was.
5. On a host where WordPress writes over FTP (if one is available): generate the feed; the XML file is updated (new time), no `.tmp` left in `uploads/dc-export-feeds/`.
6. Generate the feed (admin button and `wp dicha-skroutz-xml generate --type=skroutz`): succeeds; the "Last run" shows the product count (`products_exported`); View XML opens the latest feed.
7. Full-scale memory check (task 6): on a seeded copy of the largest catalogue (20,000+ products), run the measurement command of the spec's Performance budget on `dev` before this PR and on this branch: branch `freed_real_mb` ≥ 2 and above the base's, and the statistics' `memory_peak` not above the base's. Small-seed run (500 products, 456 entries, medians, base/branch): freed_kb -2.0 / 774.1; freed_real_mb 0/0/0 vs 2.0/0/0 (only reported at this size: the array is smaller than one 2 MB chunk); queries 3557/3557; seconds 2.33/2.27; growth_mb 17.1/17.1; maxrss_mb 319.7/319.2; 1.70 KB per entry (about 85 MB at 50,000, 493 MB at 290,000).
8. Plugin Check (if you run it on staging): no `plugin_header_tested_up_to_not_allowed`, no `TextDomainMismatch`.

## DC regression basics
9. Admin screens load (settings page, AI assistant page, product edit tab "Export feeds", product list columns) with no PHP notice.
10. Add to cart and checkout work as before (the plugin does not touch them).
11. No new JS console errors on the settings page and the product edit page.
12. WP-CLI: `wp dicha-skroutz-xml generate --type=skroutz` and `--type=bestprice` run and exit 0.
13. The feed validates: open the XML, product with "&" in a category or title shows "&" (not `&amp;amp;`), no password-protected product in it.

Already passed (no browser): feed scenario suite 115 passed, 0 failed, exit 0 (after tasks 3 and 6).
