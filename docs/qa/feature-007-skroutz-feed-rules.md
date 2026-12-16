# QA: feature/007-skroutz-feed-rules (spec 007)

Browser QA did not run for this branch (no screen changes). On the local site WP-CLI is `php wp-cli <command>`,
run from `C:/laragon/www/demo-wordpress` (AGENTS.md). Abilities need `--user=<admin>`. The ability checks need the
access level set to Read only by a person; put it back to Off afterwards.

Gates: green on 509577d (quality gate), only docs since. Reviews (all at 509577d): code PASS, security PASS,
performance PASS.
Translations: plugin has only the `.pot` (no `languages/*.po`). `msgfmt --check` on
`includes/shared/languages/dc-ai-assistant-el.po` passes: 7 translated, 0 fuzzy, 0 untranslated (two header warnings in a file copied from the catalogue).
Zip: 64 files, no tests, docs, .claude, .env, dev config or vendor/.

## Checked by the implementer on the local site (not browser QA)
- Cost against main (1000-variation fixture): queries 1126 = 1126, time 3.5 s main / 3.3 s branch, peak memory equal.

## Manual checks (NEEDS HUMAN)
1. [ ] At Off on Digital Challenge → AI assistant, `get-skroutz-feed-rules` and `explain-product` are not registered. Set Read only: both exist. Restore Off at the end.
2. [ ] `explain-product` on 370: `verdict` `in_feed`, `warnings` is an array; each `section` exists in `get-skroutz-feed-rules`.
3. [ ] Bad EAN: set the EAN meta of 370 (`dicha_skroutz_feed_ean_barcode` if option `dicha_skroutz_feed_enable_ean_field` is `yes`, else `_global_unique_id`) to `fgdshgdfsd`: `explain-product` shows a warning `ean.digits` with that value and the same `reasons`. Restore the meta. Do not generate the feed while it is changed.
4. [ ] `preview-product-entry` on 786: every `ids` value in the warnings is the node's `id` or `786`.
5. [ ] `get-skroutz-feed-rules` without input returns 29 sections.
6. [ ] `get-skroutz-feed-rules` with `{ "sections": [ "ean", "nope" ] }` returns section `ean` and `unknown_sections` `[ "nope" ]`.
7. [ ] Feed unchanged: generate the feed; it is the same as before (warnings never change what is in the feed).

## DC regression basics
8. [ ] Admin screens load (plugin settings, AI assistant page, product data tab "Feeds").
9. [ ] Add to cart and checkout work.
10. [ ] No new JS console errors.
11. [ ] WP-CLI commands of the plugin run; the feed still generates.
