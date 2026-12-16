# QA: feature/005-ai-access-abilities (spec 005)

Browser QA did not run for this branch (Theo's decision): items 1 to 4 are the browser check of the
spec, items 5 to 15 are the acceptance criteria that need WP-CLI. On the local site WP-CLI is
`php wp-cli <command>`, run from `C:/laragon/www/demo-wordpress` (AGENTS.md → Repo-specific notes).
Restore every setting you change. Abilities need `--user=<admin>`.

Gates: green on e673062 (quality gate), only docs since. Reviews: code PASS (round 2, after the
`since` fix in e673062), security PASS, performance PASS.
Translations: `msgfmt --check` on `includes/shared/languages/dc-ai-assistant-el.po` passes (7
translated, 0 fuzzy, 0 untranslated; two header warnings, Last-Translator and Language-Team, in a
file copied from the catalogue). The plugin has only the `.pot`, no `.po`.

## Browser check (spec), on http://demo-wordpress.test/wp-admin/
1. [ ] Digital Challenge → AI assistant: a section "Skroutz/BestPrice XML" with Off selected; choices Off, Read only, Read and change settings ("For 24 hours" / "Permanently", confirmation box); Greek texts for a Greek admin. Saving leaves other DC plugins' sections as they were.
2. [ ] Save "Read only": the field says "Now: read only."; the read abilities return real values (feed URL, last run, schedule).
3. [ ] Save "Read and change settings" for 24 hours: the field shows until when. `update-setting` on `log_level` and on `cron_hours`; after a reload the plugin's page shows the new values, and Tools → Scheduled Actions the new recurrence of `dicha_skroutz_feed_generation`. Restore both.
4. [ ] Save "Off": the abilities are gone for the next call. The plugin's own page shows nothing about AI.

## Acceptance criteria needing WP-CLI
5. [ ] DCP-020 Detect "Present" loop prints nothing; `cmp` of the access class against its filled template is clean; the abilities class differs from its filled template only inside `checks()`, `details()` and `error_sources()`.
6. [ ] At Off: `php wp-cli --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/get-status" ) );'` prints `NULL`.
7. [ ] At Read only: the four read abilities are registered, `update-setting` is not; `list-settings` shows 23 settings, `can_change` false everywhere.
8. [ ] At Read and change: `list-settings` shows `can_change` true for the 21 plugin settings, false for `agent_access` and `agent_access_until`; `update-setting` on `agent_access` returns `dc_not_changeable`.
9. [ ] `update-setting` on `log_level` returns a preview and a token; with the token the option changes and `list-setting-changes` shows the entry with `via` `ability` and the reason.
10. [ ] `global_markup` `"12,5"` previews `after` `"12.5"` and applies; `"-5"` and `"abc"` return `dc_value_rejected` and the option is unchanged.
11. [ ] With "Every 4 hours" at minute 50 saved on the page, `update-setting` applied on `cron_hours` `"6"`: the option is `['h'=>6,'m'=>50]` and Scheduled Actions shows one pending `dicha_skroutz_feed_generation` with recurrence `50 */6 * * *`; `cron_hours` `""` leaves no pending generation action.
12. [ ] `monitor_enabled` `""` via the ability removes the pending `dicha_skroutz_feed_monitor`; `"yes"` schedules it again.
13. [ ] `filter_categories` `["<an existing id>"]` applies and stores `["<id>"]`; `[]` empties it.
14. [ ] At Read, `php wp-cli option update dicha_skroutz_feed_agent_access read_changes` leaves it at `read` and writes a warning to WooCommerce → Status → Logs.
15. [ ] Updated sites start at Off (no option, `level()` reads `off`); deleting the plugin removes both access options (read `uninstall.php`, never delete the plugin on the local site); no stored setting changes value by the update.
16. [ ] `get-last-errors` `jobs` honours `since`: a failed generation older than `since` is not listed (regression of the round 1 BLOCK).

## DC regression basics
17. [ ] Admin screens load (Digital Challenge pages, product edit "Skroutz" tab, product list, Scheduled Actions) without PHP notices.
18. [ ] Add to cart and checkout work on the storefront.
19. [ ] No new JS console errors on the settings page and the AI assistant page.
20. [ ] WP-CLI commands of the plugin (`php wp-cli dicha-skroutz-xml generate`) run.
