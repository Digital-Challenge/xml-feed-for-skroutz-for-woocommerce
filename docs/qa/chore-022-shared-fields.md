# QA checklist: chore/022-shared-fields (spec 022, PR #32)

Browser QA by browser-qa: not run (kickoff answer, Theo). Gates: green on 5be17a0 (quality gate), only docs since. Feed scenario suite: merge base 57dc366 115 passed, 0 failed, exit 0; 5be17a0 115 passed, 0 failed, exit 0 (supervisor). `composer test`: 615 green. No full-scale measurements in the spec (no `dc-measure.txt`). msgfmt: only the shared `dc-ai-assistant-el.po` exists (7 translated, 0 fuzzy, 0 untranslated; header warnings of the copied shared file, not edited here); the plugin has only its .pot.

Manual checks (spec "Browser check"), local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed for the suite. The local site loads the main plugin folder, not the worktree: check out the branch there. Local data: manufacturer `["brand"]`, title_attributes `["brand","woo__product_brand"]`, `product_brand` registered, YITH not active; product 370.
1. Merge base: plugin folder clean, `git checkout --detach $(git merge-base HEAD origin/dev)`; run `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php` (exit 0, 115 passed). Then render the touched fields into `"$TEMP/022-before.html"`:
   `php wp-cli eval '$f = new Dicha_Skroutz_Feed_Settings_Fields(); $o = new Dicha_Skroutz_Feed_Optional_Fields_Form( $f ); foreach ( [ "manufacturer", "color", "size", "title_attributes", "filter_categories", "filter_tags" ] as $k ) { call_user_func( [ $f, "dicha_skroutz_feed_{$k}_callback" ] ); } $o->render_field( [ "field" => "season" ] ); $o->render_field( [ "field" => "outlet" ] ); $o->render_specifications( [] ); $v = new Dicha_Skroutz_Feed_Setting_Values(); foreach ( [ "manufacturer", "title_attributes", "color", "season", "specifications" ] as $s ) { echo wp_json_encode( $v->report( $s, "", [], 0, 100 ) ); }'`
   Back to the branch.
2. On the branch, the same command into `"$TEMP/022-after.html"`; `diff -w` shows only the two mode selects (`style="vertical-align:top;"` became `class="dicha-skroutz-incl-excl-mode"`) and nothing else.
3. Settings page (Digital Challenge): Manufacturer, Color, Size, Attributes in product name show the same choices and selections as before (Manufacturer: "brand" selected; Attributes in product name: "brand" and "WooCommerce Brands" selected, the latter under "Other taxonomies:"). The Categories and Tags filters show the Exclude/Include select aligned to the top of the term box. Optional product data rows look the same. Note the count of `php wp-cli option get dicha_skroutz_feed_change_log --format=json`, press "Save Changes" without editing: "Settings saved."; the six options (manufacturer, color, size, title_attributes, filter_categories, filter_tags) and the two `dicha_skroutz_incl_excl_mode_*` equal their values before; no new change-log entry for them.
4. Products, edit product 370, tab "Export Feeds": the Skroutz fields show as before. Leave without saving.
5. On the branch, wp-admin closed, the suite again: exit 0, 115 passed. Write both results in the PR; delete the two files.

DC regression basics:
6. Admin screens load (settings page, AI assistant page, products list, product edit) with no PHP notice.
7. Add to cart and checkout work.
8. No new JS console errors on the settings page and the product edit screen.
9. WP-CLI: the feed generation command runs, the feed file is written at the same path and URL as before.
