# QA: feature/006-explain-preview-product (spec 006)

Browser QA did not run for this branch (no screen). On the local site WP-CLI is `php wp-cli <command>`,
run from `C:/laragon/www/demo-wordpress` (AGENTS.md → Repo-specific notes). Abilities need `--user=<admin>`.
Restore the access level after the checks (the local site is at `read_changes`).

Gates: green on 7fc76bf (quality gate), only docs since. Reviews: code PASS (3dcc8f6), security PASS
(7fc76bf), performance PASS (7fc76bf).
Translations: `msgfmt --check` on `includes/shared/languages/dc-ai-assistant-el.po` passes (7 translated;
two header warnings in a file copied from the catalogue). The plugin has only the `.pot`.

## Checked by the implementer on the local site (not browser QA)
- Creator diff has added lines only; the feed is byte-identical to the baseline (without `<created_at>`)
  before and after ability calls; `last_run` and the feed mtime are unchanged after 12 calls.
- Explain/preview results for products 370, 979, 50, 980, 743, 787, 776, 786, 999999 as the spec says.
- Measurement: 370 = 35 queries / 0.04 s; 1000-variation fixture = 1,126 queries / 3.55 s, delta ~30 MB (F-UP-006-9).

## Manual checks (NEEDS HUMAN)
1. [ ] At Off on Digital Challenge → AI assistant: `wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/explain-product" )` is NULL (same for the preview ability).
2. [ ] At Read only: both abilities exist and `->execute( [ "product_id" => 370 ] )` returns an array. Restore the level.
3. [ ] Optional: call both abilities from an MCP client.
4. [ ] After the calls, the feed file and the "last run" on the plugin page are unchanged.

## DC regression basics
5. [ ] Admin screens load (plugin settings, AI assistant page, product data tab "Feeds").
6. [ ] Add to cart and checkout work.
7. [ ] No new JS console errors.
8. [ ] WP-CLI commands of the plugin run; the feed still generates.
