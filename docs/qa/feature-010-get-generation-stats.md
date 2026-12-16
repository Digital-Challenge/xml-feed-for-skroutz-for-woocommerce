# QA: feature/010-get-generation-stats (PR #12)

Spec: docs/specs/010-get-generation-stats.md. Manual checks on plugindev.dicha.app (or staging).
Browser QA on the local site: not run (no screen). The implementer checked on the local site by script and
WP-CLI (all passed): creator diff has only added lines, feed equals the baseline, rows with trigger
`wp_cli`, `server_cron` and `action_scheduler`, option autoload off, the other abilities add no row, the
ability returns the runs at level "Read and changes". Levels Off and Read only are covered by unit tests
only: checks 1 and 2 below. WP-CLI on the local site is `php wp-cli <command>`; on staging `wp <command>`.

## The recording
1. Generate the feed from the settings page (button). Then
   `wp option get dicha_skroutz_feed_generation_stats --format=json`: the first row has `feed_type`
   `skroutz`, `result` `success`, `duration` > 0, `memory_peak` > 0 and `products_exported` equal to
   `grep -c '<product>'` of the XML in `uploads/dc-export-feeds/`.
2. `wp option list --search=dicha_skroutz_feed_generation_stats --fields=option_name,autoload`: autoload is `off`/`no`.
3. A generation by WP-CLI, by the server cron (`includes/dicha-skroutz-feed-create-cron.php`) and by the
   scheduled Action Scheduler job each add a first row with `trigger` `wp_cli`, `server_cron`,
   `action_scheduler`.
4. After 11 generations the option holds only 10 rows, newest first.
5. The XML equals the one of `dev` except `<created_at>`.

## The ability (access level Read only)
6. At level Off (Digital Challenge -> AI assistant) `xml-feed-for-skroutz-for-woocommerce/get-generation-stats`
   is not registered; at Read only it is registered and read only.
7. From a real MCP client (Claude Desktop, ChatGPT or another), at Read only, ask "how long does my Skroutz
   feed take, how much memory does it use and how many products went in?". The answer matches the stored
   rows (duration, memory in MB, products, result).
8. `limit` 1 returns one run; `feed_type` `bestprice` returns no runs (`runs` empty) and the same `recorded`; `averages` and `max` are null there. With the default call, `averages` (only `success` runs, with `runs_counted`) and `max` (per field) match the rows.
9. A user without `manage_options` is refused; nothing is written.
10. Calling the other abilities (explain-product, preview-product-entry, find-products-missing-data,
    get-status) adds no row to the option.
11. Hook: a snippet on `dicha_skroutz_feed/generation/finished` receives the array of the finished run.

## DC regression basics
12. Admin screens load (Digital Challenge -> Skroutz feed settings, AI assistant), no PHP notices.
13. Add to cart and checkout work on the storefront.
14. No new JavaScript console errors in wp-admin and on the storefront.
15. WP-CLI commands run (`wp dicha-skroutz-xml generate`).
