# QA checklist: chore/020-product-checks-shared-rules (spec 020, PR #30)

Browser QA by browser-qa: not run (kickoff answer, no screen changes). Feed scenario suite on b315a30: 115 passed, 0 failed, exit 0 (supervisor). `composer test`: 594 OK. No full-scale measurements in the spec (no `dc-measure.txt`).

Manual checks (spec "Browser check"), local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli`, site idle and wp-admin closed. Products: simple 370, variable 784 with variation 786.
1. Merge base: in the plugin folder (clean) `git checkout --detach $(git merge-base HEAD origin/dev)`; run `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`; write down the totals and the exit code (0). Then `php wp-cli eval 'echo wp_json_encode( ( new Dicha_Skroutz_Feed_Product_Explainer() )->explain( 786 ) );' > "$TEMP/explain-786-before.json"` and the same for 370 into `explain-370-before.json`. Back: `git checkout chore/020-product-checks-shared-rules`.
2. On the branch, the two `explain` commands into `explain-786-after.json` and `explain-370-after.json`: each equal to its "before" file, except `changed_since_last_generation` and `last_generation` if a generation ran in between.
3. On the branch, the suite again: exit 0 and the same totals as step 1 (115 passed expected). Write both results in the PR. Delete the four JSON files.

DC regression basics:
4. Admin screens load (settings page, AI assistant page, products list, product edit) with no PHP notice.
5. Add to cart and checkout work.
6. No new JS console errors on the product edit screen and the products list.
7. WP-CLI: the feed generation command runs and the feed file is the same as before the branch.
