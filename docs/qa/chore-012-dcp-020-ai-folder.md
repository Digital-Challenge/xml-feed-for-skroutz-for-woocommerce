# QA: chore/012-dcp-020-ai-folder (spec 012)

Only files move (DCP-020 files to `includes/ai/`). Nothing changes for the shop owner. Browser QA did not run (no screen changes); WP-CLI check of requirement 8 passed (11 abilities before and after).

1. Plugin activates on plugindev.dicha.app with no PHP error or notice (Plugins page, then debug log). [WP-CLI load check passed locally]
2. WooCommerce -> Skroutz feed settings screens load (settings, products, monitor).
3. Settings -> AI assistant page loads; the access level shows and can be changed, then restore it.
4. With an assistant level of `read_changes`: `wp eval` of requirement 8 prints `bool(true)`, `int(79)` (site-dependent), 11 plugin abilities (`explain-product`, `find-products-missing-data`, `get-generation-stats`, `get-last-errors`, `get-skroutz-feed-rules`, `get-status`, `list-setting-changes`, `list-setting-values`, `list-settings`, `preview-product-entry`, `update-setting`). [passed locally]
5. A feed generation runs (Generate now or WP-CLI) and the XML file is produced.
6. Add to cart and checkout work.
7. No new JS console errors on the admin screens above.
8. WP-CLI commands of the plugin run.
9. The release zip lists the 9 files of `includes/ai/` (checked: yes, 73 files in the zip).
