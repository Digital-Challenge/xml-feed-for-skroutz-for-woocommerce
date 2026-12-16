# QA checklist: chore/002-admin-split-products-monitor

Spec: docs/specs/002-admin-split-products-monitor-paths.md. Refactor: nothing should change for the
shop owner. Browser QA by the agent: not run (Theo's decision), so every check below is manual.
Feed byte-for-byte check (CLI, local): done after each task, only `created_at` differs.

Site: plugindev.dicha.app (or staging), as an administrator.

1. [ ] Products > edit a simple product: "Export Feeds" tab shows the Skroutz/BestPrice availability select.
2. [ ] "Skroutz Price" shows under the prices; with the EAN setting on, "EAN/Barcode" shows under SKU.
3. [ ] Save a value in each, reload: the values are kept.
4. [ ] Variable product, open a variation: availability, Skroutz price (and EAN when enabled) show; save, reload: kept.
5. [ ] Products list: "Skroutz availability" column shows; "Filter by Skroutz Availability" filters the list.
6. [ ] Quick Edit and Bulk Edit show the availability select and save it.
7. [ ] Digital Challenge > Skroutz/BestPrice XML: "Last XML feed generated at" and the feed URL show.
8. [ ] "Update XML feed" regenerates the feed and shows the success notice; the feed URL opens valid XML.
9. [ ] `wp dicha-skroutz-xml generate` runs; `wp eval 'echo count( Dicha_Skroutz_Feed_Availability::get_options() ), " ", Dicha_Skroutz_Feed_Paths::get_default_feed_filepath();'` prints `7` and the usual feed folder path.
10. [ ] Monitor: the Action Scheduler action `dicha_skroutz_feed_monitor` (group `dicha_feeds_generation`) is scheduled and runs without error (WooCommerce > Status > Scheduled Actions).

DC regression basics
11. [ ] Admin screens load without PHP notices (settings page, product edit, products list).
12. [ ] Add to cart and checkout work on the storefront.
13. [ ] No new JS console errors in the admin screens above.
14. [ ] WP-CLI commands of the plugin run.
