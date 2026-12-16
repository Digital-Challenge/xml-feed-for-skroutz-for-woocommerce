# QA: feature/008-dcp-020-refresh (spec 008)

Browser QA did not run for this branch (Theo's choice); its steps are the manual checks below. Local site
http://demo-wordpress.test/ (WordPress 7.2-RC4). WP-CLI is `php wp-cli <command>`, run from
`C:/laragon/www/demo-wordpress` (AGENTS.md). The local AI level is `read_changes`, `permanent`: keep it and
restore any setting you change.

Gates: green on f162d92 (quality gate), only docs since. Reviews: code PASS (138b05f), security PASS (f162d92),
performance not applicable.
Translations: plugin has only the `.pot` (no `languages/*.po`). `msgfmt --check` on
`includes/shared/languages/dc-ai-assistant-el.po` passes: 7 translated, 0 fuzzy, 0 untranslated (two header warnings in a file copied from the catalogue).
Zip: 64 files, no tests, docs, .claude, .env, dev config or vendor/.

## Manual checks (NEEDS HUMAN)
1. [ ] Digital Challenge -> AI assistant (as administrator): the section "Skroutz/BestPrice XML" looks as before and shows the level in force; the other DC sections are unchanged.
2. [ ] Through the wp-local MCP (`mcp-adapter-discover-abilities`): the 8 abilities `xml-feed-for-skroutz-for-woocommerce/*` are listed. `get-status` and `get-last-errors` (with `since: ""`) answer without an error.
3. [ ] `php wp-cli --user=1 eval 'foreach ( wp_get_abilities( [ "category" => "xml-feed-for-skroutz-for-woocommerce" ] ) as $a ) { echo $a->get_name(), " ", implode( ",", $a->get_required_capabilities() ), "\n"; }'` prints `manage_options` for each of the 8.
4. [ ] The same with `"has_required_capabilities" => true` and `--user=4` (local customer, no `manage_options`) prints none.
5. [ ] `update-setting` on `log_level`: the preview with `{ "setting": ..., "value": ..., "reason": ... }`, then the apply with the same input in the order `reason, value, setting` plus the token gives `applied: true`. `list-setting-changes` shows it with `via: ability`. Restore `log_level`.
6. [ ] No PHP notice or WordPress "untyped schema" notice in the debug log while listing and running the abilities.

## DC regression basics
7. [ ] Admin screens load (plugin settings, AI assistant page, product data tab "Feeds").
8. [ ] Add to cart and checkout work.
9. [ ] No new JS console errors.
10. [ ] WP-CLI commands of the plugin run; the feed still generates and is unchanged.
