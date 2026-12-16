# QA: feature/009-find-products-missing-data (PR #11)

Spec: docs/specs/009-find-products-missing-data.md. Manual checks on plugindev.dicha.app (or staging).
Browser QA on the local site: not run (no screen). The ability checks were made on the local site by
script and WP-CLI (docs/qa/009-measurements.md). WP-CLI on the local site is `php wp-cli <command>`.

## Before you start (local site)
0. Restore the AI access level on the local site to "Read and changes, permanent": the Off check of the
   spec lowered it (Digital Challenge -> AI assistant). Check the option `dicha_skroutz_feed_agent_access`.

## The ability (staging, access level Read only)
1. At Off the ability `xml-feed-for-skroutz-for-woocommerce/find-products-missing-data` is not
   registered; at Read only it is registered, is read only and returns an array (also at higher levels).
2. One call from a real MCP client (Claude Desktop, ChatGPT or another) connected to the site's MCP
   endpoint: ask "which products of my Skroutz feed have no EAN, image, category or price?" and check the
   answer (products, gaps, edit links) against the product screens.
3. Default call: a product without an image is listed with `image` `missing`, `in_feed` false; a variable
   product with variations without EAN lists the variation ids; products with all four values are absent;
   `done` true on the last page.
4. `include_invalid` true: a product with an EAN that is not digits (e.g. `ytfgyt`) also shows `ean` `invalid`.
5. `include_image_size` true: images under 1000 px show `image_too_small` with `<w>x<h>`.
6. Paging: a small `limit` and `next_cursor` until `done` lists the same products as one call with
   `limit` 100, none twice.
7. A user without `manage_options` is refused; nothing is written (feed file and last run unchanged).
8. Generate the feed and compare: every `<product>` without `<ean>` is in an `ean` group with `in_feed` true.

## DC regression basics
9. Admin screens load (Digital Challenge -> Skroutz feed settings, AI assistant), no PHP notices.
10. The feed generates (button and WP-CLI), the XML equals the one of `dev` except `<created_at>`.
11. Add to cart and checkout work on the storefront.
12. No new JS console errors on the admin screens and the product edit screen.
13. WP-CLI commands of the plugin run.

## Already checked (no browser)
- Local site, scripts: items 3 to 6 and 8 (`OK 6`), cost runs at 128 MB, EXPLAIN, feed and creator diff:
  docs/qa/009-measurements.md. Browser QA: not run.
