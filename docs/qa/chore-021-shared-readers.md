# QA checklist: chore/021-shared-readers (spec 021, PR #31)

Browser QA by browser-qa: not run (kickoff answer, no screen changes). Feed scenario suite: merge base c623891 115 passed, 0 failed, exit 0; head 9e9a179 115 passed, 0 failed, exit 0 (supervisor). `composer test`: 604 OK. No full-scale measurements in the spec (no `dc-measure.txt`). No `languages/*.po` in the repo (only the .pot), so no msgfmt check.

Manual checks (spec "Browser check"), local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed. Products: simple 370, variable 784 with variation 786.
1. Merge base: in the plugin folder (clean) `git checkout --detach $(git merge-base HEAD origin/dev)`; run `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down the totals and the exit code (0). Then into `"$TEMP/021-before.json"`:
   `php wp-cli eval '$s = new Dicha_Skroutz_Feed_Agent_Status(); echo wp_json_encode( [ $s->details(), $s->checks(), $s->feed_errors( 0 ), ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 370 ), ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 786 ), ( new Dicha_Skroutz_Feed_Generation_Stats() )->report( "", 10 ), Dicha_Skroutz_Feed_Monitor::get_last_run_display_time(), Dicha_Skroutz_Feed_Paths::get_default_xml_file_url(), Dicha_Skroutz_Feed_Paths::get_default_xml_file_view_url(), Dicha_Skroutz_Feed_Folder::generation_running() ] );'`
   Back: `git checkout chore/021-shared-readers`.
2. On the branch, the same command into `"$TEMP/021-after.json"`: equal to the "before" file except `computed_at` and the minutes or hours in the `feed_fresh` message. (Settings page string and feed URLs are the same before and after.)
3. D1 and D2 without writing: `php wp-cli eval 'add_filter( "pre_option_dicha_skroutz_feed_last_run", fn() => "15/12/2024 10:00:00" ); $e = ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 370 ); echo wp_json_encode( [ $e["last_generation"], $e["changed_since_last_generation"], Dicha_Skroutz_Feed_Monitor::get_last_run_display_time() ] );'` prints `[null,false,"15\/12\/2024 10:00:00"]`; the same with `fn() => "0"` and `echo wp_json_encode( ( new Dicha_Skroutz_Feed_Agent_Status() )->details()["last_run"] );` prints `null`.
4. On the branch, the suite again: exit 0 and the same totals as step 1 (115 passed). Write both results in the PR. Delete the two JSON files.

DC regression basics:
5. Admin screens load (settings page with the "last run" line, AI assistant page, products list, product edit) with no PHP notice.
6. Add to cart and checkout work.
7. No new JS console errors on the product edit screen and the products list.
8. WP-CLI: the feed generation command runs, the feed file is written at the same path and URL as before the branch.
