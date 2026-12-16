# QA: feature/018-feed-scenario-tests (spec 018, PR #25)

Browser QA did not run (no screen). Checks 1-6 are manual, on plugindev.dicha.app or the local site (site idle).

1. Run the full feed scenario suite on the local site, from the WordPress root: `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`. Expect exit 0, every group PASS (90 scenarios), database check PASS.
2. Generate the feed on a shop with colour x size products (`php wp-cli dicha-skroutz-xml generate`). For a colour group, `price_with_vat` of the `<product>` is the lowest price of that colour's own sizes (R25).
3. On a shop with Greek-slug attributes, open a group link from the feed. The product page opens with the colour selected, and the link has no size argument (R26).
4. Admin screens load (settings page, product data tab "Export feeds"), no PHP notices.
5. Add to cart and checkout work.
6. No new JS console errors in the admin and on the shop. WP-CLI commands run (`dicha-skroutz-xml generate`).
7. Add a brand (or colour term) named `Q&A`: in the feed it is `Q&amp;A` in the XML (one level of escaping), and the XML is valid.
8. Write a product description with an apostrophe and an `&` (e.g. `Men's R&D`): the feed has plain text `Men's R&amp;D` (no backslash, no `&amp;amp;`).
9. Colour x size product with prices around the Free Shipping limit: a colour group whose own price is above the limit has `shipping_costs` 0, one below keeps the cost; a colour-only product is judged like a simple product, and variations not in the feed (out of stock, excluded) do not count.

Browser-qa passed: none (not run).
