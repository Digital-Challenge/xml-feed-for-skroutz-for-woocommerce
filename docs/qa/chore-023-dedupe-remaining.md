# QA: chore/023-dedupe-remaining (spec 023, PR #33)

Pure refactor, no change visible to users. Browser QA did not run (kickoff, Theo 2026-12-15). Checks 1-5 are the spec's
"Browser check" (docs/specs/023-dedupe-remaining.md), on the local site from `C:/laragon/www/demo-wordpress` with
`php wp-cli`; the site loads the main checkout, so detach it (clean) at the named commit and put it back afterwards.
Site idle and wp-admin closed for the suite. Products: simple 370, variable 784, variation 786.

Automated, already green: gates on 98001bc (sniffs, analyse, test); feed scenario suite on base c5c3802 and head 95fe38b,
both 115 passed / 0 failed, exit 0.

1. Main checkout at the merge base (`c5c3802`): run the suite
   `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php` (exit 0, 115 passed).
   Then dump (D, the command in the spec) into `"$TEMP/023-before.json"`.
2. Main checkout at the branch head: the suite again (exit 0, same totals), then (D) into `"$TEMP/023-after.json"`.
   `diff` of the two files: only `computed_at` and the times relative to now in `feed_fresh` / `schedule` messages.
   Anything else (an image warning included) fails. Delete both files.
3. Admin, Digital Challenge, plugin settings: "Log level" shows the stored value
   (`php wp-cli option get dicha_skroutz_feed_log_level`; "Basic logging" if none). Leave without saving.
4. At the branch head: note `php wp-cli option get dicha_skroutz_feed_last_run` (L0) and the feed path P
   (`php wp-cli eval 'echo Dicha_Skroutz_Feed_Paths::feed_file_path( Dicha_Skroutz_Feed_Paths::get_feed_filename() );'`).
   Run `php wp-cli dicha-skroutz-xml generate --type=skroutz`: "Success: XML file generated successfully for 'skroutz'.",
   P and `P.zip` modified now, last run an integer above L0, autoload `off`
   (`php wp-cli option list --search=dicha_skroutz_feed_last_run --fields=option_name,autoload`). Then
   `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/preview-matches-feed.php`
   prints `OK <n>`. If the log level is not "No logging": WooCommerce, Status, Logs, source
   `xml-feed-for-skroutz-for-woocommerce`, today's file has "XML generation started for feed type: skroutz".
5. Put the main checkout back on its branch.

DC regression basics (plugindev.dicha.app or staging):

6. Admin screens load (plugin settings page, AI assistant page, product Feeds tab): no PHP notice, no new JS console error.
7. Add to cart and checkout work.
8. Generate the feed from the admin (or server cron entry point) and open the XML: products present, no error in the log.
9. WP-CLI `dicha-skroutz-xml generate --type=skroutz` and `--type=bestprice` run.
