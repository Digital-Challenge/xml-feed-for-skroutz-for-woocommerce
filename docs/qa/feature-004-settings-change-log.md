# QA: feature/004-settings-change-log (spec 004)

Browser QA did not run for this branch (Theo's decision). Items 1 to 2 are the browser check of
the spec; items 3 to 10 need WP-CLI. On the local site WP-CLI is `php wp-cli <command>`, run from
`C:/laragon/www/demo-wordpress` (AGENTS.md → Repo-specific notes); read `wp <command>` below as that.

Results (2026-11-30): Theo's manual test on the local site ok (items 1, 2, 8, 11 to 13 and the page
side of 6 and 7). Claude ran the WP-CLI items with `php wp-cli` on e1aa17c and restored every
setting it changed.

Gates: green on 76c5c63 (quality gate), only docs since. Reviews at 043c1f8: code PASS, security PASS, performance PASS.
Translations: only the `.pot` exists, no `.po` to check with `msgfmt`.

## Browser check (spec)
1. [x] Digital Challenge -> Skroutz/BestPrice XML: change every field in turn (schedule, manufacturer, checkboxes, selects, email, log level), Save: "Settings saved." shows once; reload: every value kept.
2. [x] Change the categories and tags include/exclude mode, Save: the chosen mode is kept after the save.

## Acceptance criteria needing WP-CLI
3. [x] Template diff prints nothing (the `gh api ... | diff` command of the spec's acceptance criteria).
4. [x] Registry, form and sanitizers agree: the `wp eval` of the spec prints `21 entries, 20 options, form same, mismatches: none`.
5. [x] With `dicha_skroutz_incl_excl_mode_categories` stored as `1`, `sanitize_categories_mode( "x" )` prints `string(1) "1"`; same for tags.
6. [x] Change the log level on the page and save; then `wp option update dicha_skroutz_feed_include_backorders yes` (`''` if already `yes`); `wp option get dicha_skroutz_feed_change_log --format=json` shows both, newest first: the CLI one with `via` `cli`, `user_id` 0; the page one with `via` `admin`, the admin's `user_login`, setting `log_level` with `before` and `after`. Seen: admin entry by `theogk` (`full` → `minimal`), then the cli entry, newest first.
7. [x] Change hour and minute of the schedule and save: one new entry, option `dicha_skroutz_feed_cron`, two items `cron_hours` and `cron_minute`. Seen also via `php wp-cli option update dicha_skroutz_feed_cron` (`""`/45 → 6/15): one entry, two items; an unchanged `option update` adds none.
8. [x] Save the page twice without changing anything: the entry count of the log is the same after the second save.
9. [x] `wp option list --search=dicha_skroutz_feed_change_log --fields=option_name,autoload` shows `off`.
10. [x] `uninstall.php` calls `delete_option( 'dicha_skroutz_feed_change_log' )` before `dicha_skroutz_feed_remove_plugin_options()` (read it; never delete the plugin on the local site).

## DC regression basics
11. [x] Admin screens load (Digital Challenge pages, product edit "Skroutz" tab, product list, Scheduled Actions) without PHP notices.
12. [x] Add to cart and checkout work on the storefront.
13. [x] No new JS console errors on the settings page.
14. [x] WP-CLI commands of the plugin (`wp dicha-skroutz-xml generate`) run. Seen: `--type=skroutz` succeeds in about 4 s and adds no log entry.
