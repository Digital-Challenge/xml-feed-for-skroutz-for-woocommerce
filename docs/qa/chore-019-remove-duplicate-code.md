# QA checklist: chore/019-remove-duplicate-code (spec 019, PR #27)

Browser QA by browser-qa: not run (kickoff answer). Feed scenario suite: 114 passed, 0 failed, 0 skipped, exit 0 (implementer, at 1531f9a). No full-scale measurements in the spec (no `dc-measure.txt`).

Manual checks (spec "Browser check", steps 1 to 7; local site or plugindev.dicha.app; WP-CLI as `php wp-cli` locally). Products: simple 370, variable 784 with variation 786.
1. Setup: note `post meta list` of 370 and 786 and the options `dicha_skroutz_feed_outlet`, `dicha_skroutz_feed_expiration_date`; set both options' `source` to `plugin_field`.
2. Edit 370: EAN, Skroutz Price, Skroutz Availability, outlet and Expiration date are shown; set `5201234567890`, `12.50`, "Available from 1 to 3 days", outlet, `2027-05-30`, Update. After reload all five show; meta is `5201234567890`, `12.5`, `2`, `yes`, `2027-05-30`.
3. Edit 370: clear all five (availability "Default availability", outlet unticked), Update: the five metas are gone.
4. Variation 786: "Skroutz Availability", "Skroutz Price", "EAN/Barcode", outlet (Same as parent / Yes / No), no date. Set "Available", `9.90`, `5200000000001`, No: meta `1`, `9.9`, `5200000000001`, `no`. Reset to defaults/empty/"Same as parent": the four are gone.
5. Products list Quick Edit 370 "Available from 4 to 6 days": column shows it, meta `2.5`. Quick Edit "Default availability": column shows "Default availability" and the meta is deleted (not stored empty).
6. Bulk Edit 370 and 784 "Available": both `1`; "— No Change —": still `1`; "Default availability": both removed.
7. Restore the two options and the metas written in step 1.

DC regression basics:
8. Admin screens load (settings page, AI assistant page, products list, product edit) with no PHP notice.
9. Add to cart and checkout work.
10. No new JS console errors on the product edit screen and the products list.
11. WP-CLI: the feed generation command runs and the feed file is the same as before the branch.
