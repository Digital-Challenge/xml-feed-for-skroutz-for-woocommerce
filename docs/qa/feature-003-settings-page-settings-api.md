# QA: feature/003-settings-page-settings-api (spec 003)

Browser QA did not run for this branch (Theo's decision), so nothing is marked as passed on the
local site. Run on plugindev.dicha.app (or staging); items 12 to 17 need WP-CLI / the DB and the
local site `http://demo-wordpress.test/` for seeding.

Gates: security sniffs 0 errors, `composer analyse` OK, `composer test` 53 tests green (2026-11-30).
Translations: only the `.pot` exists, no `.po` to check with `msgfmt`.

## Browser check (spec)
1. [ ] Digital Challenge menu has the DC icon; tabs "Plugin's Homepage" and "Skroutz/BestPrice XML", the latter active on the plugin's page; the homepage tab shows the link to dicha.gr/plugins once.
2. [ ] The page shows the XML Feed Tools box, documentation links and the four sections with every field as before; the categories and tags selects list the same terms in the same order (compare with Products -> Categories).
3. [ ] Change the manufacturer, a checkbox, the schedule ("Every 6 hours", minute 45) and the email; Save: "Settings saved." shows once; reload: every value kept.
4. [ ] Empty a multi-select, untick a checkbox, Save: kept empty.
5. [ ] "Update XML feed": the success notice shows once; reload the page: it is gone.
6. [ ] Plugins screen: "Settings" link is first in the plugin's row.
7. [ ] Opening `admin.php?page=xml-feed-for-skroutz-for-woocommerce&feed_success=1` by hand shows no notice.

## Acceptance criteria needing the site or WP-CLI
8. [ ] Compatibility: page URL `admin.php?page=xml-feed-for-skroutz-for-woocommerce`, option names and group unchanged. Save the form without touching anything: `wp option get <option> --format=json` for each of the 20 options prints the same value as before the save. Do it on a site with all options set and on one where they were never saved (see the follow-up: a truncated save creates missing options with the fallback).
9. [ ] Scheduling: save "Every 6 hours", minute 45: Tools -> Scheduled Actions shows one pending `dicha_skroutz_feed_generation` in group `dicha_feeds_generation`, schedule `45 */6 * * *`. Save "No WP Cron": none. Cancel it on that screen, save the form unchanged: it is back.
10. [ ] Monitor: `wp option update dicha_skroutz_feed_monitor_enabled yes` schedules `dicha_skroutz_feed_monitor` (hourly); `wp option update dicha_skroutz_feed_monitor_enabled ''` removes it.
11. [ ] Autoload: on a site where `dicha_skroutz_feed_log_level` does not exist, save the form once, then `wp option update dicha_skroutz_feed_log_level full`; `SELECT autoload FROM wp_options WHERE option_name = 'dicha_skroutz_feed_log_level'` prints `auto-off` both times. On a site that already has it with `off`, it stays `off`.
12. [ ] Measurement at 5,000 terms (local site; seed, measure, delete the seeded terms): `wp term generate product_cat --count=5000 --max_depth=4`, `wp term generate product_tag --count=5000`; then `wp --exec="define( 'SAVEQUERIES', true );" eval` a script that runs `dicha_skroutz_feed_filter_categories_callback()` and `dicha_skroutz_feed_filter_tags_callback()` inside `ob_start()` and prints the new `$wpdb->queries`, time and `memory_get_peak_usage()` growth. Limits: 1 s, 32 MB. Queries: the spec says at most 4, but the performance review expects about 8 (the callbacks also read 4 autoload-off options, one query each); count the term queries (2) separately, and record the total. Record the time the browser takes to open each select with 5,000 options. Numbers go to the PR body.
13. [ ] Truncated POST: set `php_value max_input_vars 200` (or `.user.ini`) for the local site, select 300 tags, Save: the error about `max_input_vars` shows, nothing is saved, and `wp option get` of every option prints the value it had before the save.
14. [ ] A category saved earlier and still selected shows as selected after saving another field, also when the list is at the 20,000 cap (requirement 13). If seeding 20,000 terms is too slow, use a lowered cap in a local filter and say so in the PR.

## DC regression basics
15. [ ] Admin screens load (Digital Challenge pages, product edit "Skroutz" tab, product list, Scheduled Actions) without PHP notices.
16. [ ] Add to cart and checkout work on the storefront.
17. [ ] No new JS console errors on the settings page (cron hour/minute fields still react) and the product edit screen.
18. [ ] WP-CLI commands of the plugin run (generate the feed, check the feed file in `wp-content/uploads/dc-export-feeds/`); the feed content is unchanged.
