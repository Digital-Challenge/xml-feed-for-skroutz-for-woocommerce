# Spec 005: AI assistant access and abilities (DCP-020)

Status: approved (Theo, 2026-11-30) · Size: M · Depends on: 004 (merged) and the lock heartbeat `b2be05a` (merged) · Branch: feature/005-ai-access-abilities

Part 5 of 5 (series order in spec 001 → Series). Risk high (DCP-020): it decides what an AI
assistant may read and change on a client's site.

## Goal
A person can let an AI assistant (our support agent, the client's own) work with the plugin over
MCP, from Digital Challenge → AI assistant: Off (default), Read only, or Read and change for 24
hours or permanently. At Read only the assistant answers "is the feed up to date, where is it, is
it scheduled, what failed, who changed what"; at Read and change it can, after the person's
explicit yes for each change, change any setting of the plugin's page, exactly as the page would
save it (same checks, same rescheduling, same change log). The access level stays human-only.

## Out of scope
- Starting a feed generation from an assistant (Theo, 2026-11-30: no `generate-feed`); the "Update
  XML feed" button, WP-CLI and the schedule stay the ways to generate.
- A "why is product X not in the feed" ability: its own spec, next after this one (Follow-ups).
- Entries of the WooCommerce logs in `get-last-errors` (the creator writes per-run sources
  `xml-feed-for-skroutz-for-woocommerce-<HHMM>` to file logs; follow-up).
- Per-product fields (EAN, availability, Skroutz price): no ability.
- wordpress.org review and Plugin Check of `includes/shared/` (Theo, before a release).
- Anything about AI on the plugin's own settings page (DCP-020: only the shared page).

## External API facts
- `wp_register_ability( string $name, array $args ): ?WP_Ability`, since WordPress 6.9.0, only on
  `wp_abilities_api_init`; args `label`, `description`, `category`, `execute_callback`,
  `permission_callback` (required), `input_schema`, `output_schema`, `meta`. Source:
  https://developer.wordpress.org/reference/functions/wp_register_ability/ (checked 2026-11-30).
- `wp_abilities_api_init` fires once, when the abilities registry is first used (lazy). Source:
  `wp-includes/abilities-api/class-wp-abilities-registry.php` lines 315-333 of the local core
  (WordPress 7.2-RC3), read 2026-11-30.
- REST: `wp-abilities/v1/abilities` and `wp-abilities/v1/abilities/<name>/run`. Source:
  `wp-includes/rest-api/endpoints/class-wp-rest-abilities-v1-*-controller.php`, local core, read 2026-11-30.
- `update_option()` runs `sanitize_option()` (filter `sanitize_option_{$option}`, only where
  `register_setting()` ran), then the filter `pre_update_option_{$option}` for every writer, and
  fires `update_option_{$option}` only when the value changed. Source: `wp-includes/option.php`
  lines 846-1019 and `wp-includes/formatting.php` line 5258 of the local core, read 2026-11-30.
- `as_get_scheduled_actions( $args, $return_format )` with `hook`, `group`, `status`, `date`,
  `date_compare`, `per_page`, `orderby`, `order`; `as_next_scheduled_action()`. Source:
  https://actionscheduler.org/api/ (checked 2026-11-30). `ActionScheduler_Store::query_actions(
  $query, $query_type = 'select' )` returns a count with `'count'`: `classes/abstracts/ActionScheduler_Store.php`
  line 115 of the copy in WooCommerce 11.3.1 (local), read 2026-11-30.
- The queue cleaner marks an action in progress for 300 s as failed (`mark_failures()`, filter
  `action_scheduler_failure_period`) while its PHP process may still run; the log message is
  translated (`woocommerce` domain), so no code matches on it. Source:
  `classes/ActionScheduler_QueueCleaner.php` lines 354-355 and `classes/abstracts/ActionScheduler_Logger.php`
  line 171 of the same local copy, read 2026-11-30.

## Requirements
1. Copied byte for byte from DCP-020 (`cmp` clean), catalogue `Digital-Challenge/dc-plugin-dev-kit`
   → `plugins/dc-dev-team/patterns/DCP-020-ai-abilities/`: `includes/dc-common-abilities.json`,
   `includes/shared/class-dc-ai-assistant.php`, `includes/shared/index.php`, `includes/shared/languages/`
   (`index.php`, `dc-ai-assistant.pot`, `dc-ai-assistant-el.po`, `.mo`, `.l10n.php`: the catalogue
   ships the Greek of the shared page, so nothing is created here).
2. From the templates, placeholders filled (`Dicha_Skroutz_Feed`, `dicha_skroutz_feed`,
   `DICHA_SKROUTZ_FEED`, `xml-feed-for-skroutz-for-woocommerce`, plugin name `Skroutz/BestPrice XML`),
   file names per AGENTS.md: `includes/class-dc-skroutz-feed-agent-access.php` (no other change) and
   `includes/class-dc-skroutz-feed-abilities.php` (changes only in `checks()`, `details()` and
   `error_sources()`; `custom_definitions()` stays the template's empty one).
3. `Dicha_Skroutz_Feed::define_agent_access_hooks()` is the one of DCP-020, called from the
   constructor; the shared page and both classes are `require_once`d in `load_dependencies()`.
4. Registry (`Dicha_Skroutz_Feed_Settings_Registry::entries()`): `agent` becomes true for all 21
   settings (Theo, 2026-11-30), and it gains the DCP-016 template's `agent_access` and
   `agent_access_until` entries with `agent` false and `sanitize` `''`, their `option` written as
   the literal names `dicha_skroutz_feed_agent_access` / `_until` (the array stays a literal, no
   class lookups). `register_plugin_settings()` keeps its own lists: it never registers the access
   options. The change log watches them from then on (registry options).
5. How an assistant gives values (`update-setting` → `value`, of the type `list-settings` shows),
   and the registry `description`s say it, since they are the preview's `effect`:
   - `enum`: one of the `choices[].value` (`"6"`, `""` for "No WP Cron", `"yes"`/`""`, `"0"`/`"1"`).
   - `integer`: a JSON integer (`cron_minute`, 0 to 59).
   - `string`: a JSON string (`global_markup` `"12.5"`, `shipping_cost`, `free_shipping`, `monitor_email`).
   - `list`: a JSON array of strings, the whole new list (it replaces the stored one; `[]` empties
     it): `manufacturer`, `color`, `size`, `title_attributes` the values the form's select offers
     (attribute slugs as in Products → Attributes, without `pa_`; brand taxonomy keys such as
     `pwb-brand` where the form offers them); `filter_categories`, `filter_tags` term ids (`"15"`;
     integers are stored as strings, as the form stores them).
   - `cron_hours` and `cron_minute` are the keys `h` and `m` of one option: changing one keeps the
     other (template merge). The `cron_hours` description adds: "Large shops use No WP Cron with a
     server cron job; a schedule runs the whole catalogue in one background job."
6. Money settings are checked on the server, as the form's number field does in the browser:
   `Dicha_Skroutz_Feed_Settings::sanitize_decimal( $input, string $option = '' ): string` replaces
   `sanitize_text()` (whose only users were these three): a scalar is read as text and trimmed;
   `null` or `''` → `''`; a value matching `/^\d+([.,]\d+)?$/` → the same with `,` as `.`; anything else (negative,
   non-numeric, `10%`) → the stored value, as `sanitize_availability()` does. One-argument wrappers
   for the registry and the form (as spec 003 R7a / spec 004 did for the modes):
   `sanitize_global_markup()`, `sanitize_shipping_cost()`, `sanitize_free_shipping()`. Without
   them a direct one-argument call would fall back to `''` and clear the setting.
7. Same effect as the form, for every writer (nothing moved, verified here): the schedule follows
   the filters `pre_update_option_dicha_skroutz_feed_cron` and `_monitor_enabled` and the
   `add_option_` actions of `Dicha_Skroutz_Feed::define_monitor_hooks()`, registered on every
   request, so `update-setting` on `cron_hours`, `cron_minute` or `monitor_enabled` reschedules
   the Action Scheduler actions exactly as a form save. The value is sanitized once, by the
   registry's `sanitize` method (the `sanitize_option_` filters exist only on the form's requests);
   the categories and tags modes use `sanitize_categories_mode()` / `sanitize_tags_mode()`. The
   write runs inside `Dicha_Skroutz_Feed_Change_Log::as_ability()` (template).
8. `includes/class-dc-skroutz-feed-agent-status.php` → `Dicha_Skroutz_Feed_Agent_Status::checks()`
   returns, in this order, each with `id`, `label`, `state` (`ok`, `attention`, `error`, `off`),
   `message` (English, no personal data) and `where` (wp-admin URL):
   - `feed_file`: the file (`Paths::get_default_feed_filepath() . Paths::get_feed_filename() . '.xml'`)
     exists → `ok`; `dicha_skroutz_feed_last_run` set but no file → `error`; never generated → `attention`.
   - `feed_fresh`: age of `last_run` not over the hours of the filter
     `dicha_skroutz_feed_max_hours_before_alert` (default 4) → `ok`; over → `attention` (age, and
     that an alert was sent when `dicha_skroutz_feed_last_alert_time` is set); never → `attention`.
   - `schedule`: `dicha_skroutz_feed_cron['h']` set and a pending or in-progress
     `dicha_skroutz_feed_generation` in group `dicha_feeds_generation` → `ok` ("every N hours at
     minute M"); set but none → `error`; `h` `''` → `off` ("No WP Cron: a server cron job or WP-CLI
     must generate the feed"); the option a string (old `hourly`/`twicedaily`/`daily`) → `attention`
     ("old format: a person saves the plugin's page once before an assistant changes the schedule").
   - `jobs_overdue`: a pending `dicha_skroutz_feed_generation` or `dicha_skroutz_feed_monitor` in
     that group more than an hour late → `attention`, else `ok`.
   - `generation_running`: the lock option `Dicha_Skroutz_Feed_Generation_Lock::OPTION_PREFIX . 'skroutz'`
     (value `<time>:<token>`, read with one prepared `SELECT` as the lock does) younger than
     `STALE_AFTER` → `ok` "running, last heartbeat at"; older → `attention` "stale lock, the next
     run takes it over"; none → `ok` "not running".
   - `monitor`: `dicha_skroutz_feed_monitor_enabled` `yes` with a valid email → `ok`; `yes`
     without one → `attention`; else `off`.
   - `log_level`: `disabled` → `attention` ("problems are not logged"), else `ok`.
9. `details()` returns `feed_url`, `feed_file_bytes` (int or null), `feed_modified` and `last_run`
   (ISO 8601 UTC or null), `schedule` (`hours` int or null, `minute` int), `next_generation`
   (ISO 8601 or null), `generation_running` (bool), `monitor_enabled` (bool),
   `max_hours_before_alert` (number), `last_alert` (ISO 8601 or null), `log_level`. Never the email.
10. `error_sources()` returns two areas, both from `Dicha_Skroutz_Feed_Agent_Status`:
    - `jobs` (only when Action Scheduler is loaded, as the template) → `failed_jobs( int $since )`:
      per hook (`dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`) in group
      `dicha_feeds_generation` (the template's `{{SLUG}}` group is not used by this plugin; other
      feed plugins' actions in the shared group are never read): the count of failed actions
      scheduled since `$since` (`query_actions( ..., 'count' )`) and the newest one (`per_page` 1,
      `orderby` date `DESC`) for time and last log message (cut to 200 characters); one item per
      hook with a count above 0, `where` the Scheduled Actions screen filtered by hook. `code`:
      `timed_out_by_scheduler` when the newest failure is of `dicha_skroutz_feed_generation` and
      either `last_run` falls between its scheduled time and that time plus the schedule's hours
      (24 when `h` is not set), or the lock is held, not stale, and taken after its scheduled time
      (message: "Action Scheduler marked the job failed after 300 s, but the feed was generated at
      ..." / "... the generation is still running"); `job_failed` otherwise.
    - `feed` → `feed_errors( int $since )`: `feed_missing` (last run set, no file) and `feed_stale`
      (older than the alert hours), each at most once, `entity` `{ type: feed, id: skroutz }`.
11. `Dicha_Skroutz_Feed_Activator::activate()` creates `dicha_skroutz_feed_agent_access` with `off`,
    autoload off (`add_option( ..., 'off', '', false )`). Updated sites have no such option,
    which `level()` reads as `off`.
12. `uninstall.php`, outside any condition: `delete_option()` of both access options (named,
    although the `LIKE` covers them) and the transients of the abilities
    (`_transient_dicha_skroutz_feed_ab_%` and `_transient_timeout_dicha_skroutz_feed_ab_%`,
    prepared `LIKE` with `esc_like()`).
13. i18n (Theo, 2026-11-30): only `languages/xml-feed-for-skroutz-for-woocommerce.pot` is updated
    (`make-pot` with `--exclude=dc-update,tests,vendor,includes/shared`); Greek comes from
    translate.wordpress.org, so DCP-020's `agent-access-strings-el.po` is not merged (the repo has
    no `-el.po`). The shared page's own Greek ships with requirement 1.
14. `.distignore` ships `includes/shared/` (check the `git archive` file list); `.phpcs.xml.dist`
    already excludes it and lists `dc_ai_assistant`, `dc_register_ai_assistant` and `dc-ai-assistant`
    (verify, nothing to change).
15. `README.txt` changelog: "Feature: AI assistants can read the feed status, errors, settings and
    their change log, and with your permission change the plugin's settings, one at a time after
    your yes. Off until you allow it in Digital Challenge → AI assistant." and "Fix: Global Price
    Increase, Fixed Shipping Cost and Free Shipping over accept only non-negative numbers (a comma
    is read as the decimal point)." `AGENTS.md` → "This repo": the AI abilities line no longer says
    "not there yet".
16. Docs (docs-writer, same PR): `docs/support-agent.md` the access levels, the five abilities,
    the value formats of requirement 5, the old-format schedule and the `cron_hours` caution, and
    the two job codes of requirement 10; `docs/user-guide.md` where the access is set.

## Interfaces
- Copied: `DC_AI_Assistant` 1.0.0 (`includes/shared/`), `includes/dc-common-abilities.json`.
- `includes/class-dc-skroutz-feed-agent-access.php` → `Dicha_Skroutz_Feed_Agent_Access` (template;
  `OPTION_GROUP = 'dicha_skroutz_feed_agent_access_group'`, `OPTION_LEVEL = 'dicha_skroutz_feed_agent_access'`,
  `OPTION_UNTIL = 'dicha_skroutz_feed_agent_access_until'`, filter `dicha_skroutz_feed/agent_access/level`).
- `includes/class-dc-skroutz-feed-abilities.php` → `Dicha_Skroutz_Feed_Abilities` (template;
  `CATEGORY = 'xml-feed-for-skroutz-for-woocommerce'`; public `update_setting( array $input, bool $apply )`,
  `list_settings( array $input )` as the template).
- `includes/class-dc-skroutz-feed-agent-status.php` → `Dicha_Skroutz_Feed_Agent_Status` (instance
  methods): `checks(): array`, `details(): array`, `failed_jobs( int $since ): array`,
  `feed_errors( int $since ): array`.
- `admin/class-dc-skroutz-feed-settings.php` → `Dicha_Skroutz_Feed_Settings::sanitize_decimal( $input, string $option = '' ): string`,
  `sanitize_global_markup( $input ): string`, `sanitize_shipping_cost( $input ): string`,
  `sanitize_free_shipping( $input ): string`; `sanitize_text()` removed.
- `admin/class-dc-skroutz-feed-settings-registry.php` → entries of requirements 4 and 5.
- `includes/class-dc-skroutz-feed.php` → private `define_agent_access_hooks(): void`.
- Abilities (`xml-feed-for-skroutz-for-woocommerce/<name>`): `get-status`, `get-last-errors`,
  `list-settings`, `list-setting-changes` (read), `update-setting` (read_changes). No custom ability.
- Options `dicha_skroutz_feed_agent_access`, `dicha_skroutz_feed_agent_access_until`; transients
  `dicha_skroutz_feed_ab_tok_*`, `dicha_skroutz_feed_ab_rate_*`; error codes of the contract
  (`dc_*`); `get-last-errors` codes `timed_out_by_scheduler`, `job_failed`, `feed_missing`,
  `feed_stale`. No new Action Scheduler hook.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (catalogue files and templates, tested in dc-plugin-dev-kit; `cmp` and the template diff check them; no older access setting to migrate) | |
| 2 | logic (money): `sanitize_decimal()` and its three wrappers: `''`, `null`, `' 12.5 '` → `'12.5'`, `'2,5'` → `'2.5'`, `'0'`; `'-5'`, `'abc'`, `'10%'`, `'1e3'` keep the stored value; idempotent | `SettingsSanitizeTest` (existing class; its `sanitize_text` rows move to the new methods) |
| 2 | security: with the plugin's registry, `update_setting()` on `agent_access` (`"read_changes"`) and `agent_access_until` (`"permanent"`) returns `dc_not_changeable` and never calls `update_option()`. logic: with `dicha_skroutz_feed_cron` stored `['h'=>4,'m'=>50]`, `update_setting()` applied on `cron_hours` `"6"` saves `['h'=>6,'m'=>50]`, the same array `sanitize_cron(['h'=>'6','m'=>'50'])` gives for the form (whose schedule `FeedScheduleTest` covers); `cron_minute` `15` saves `['h'=>4,'m'=>15]`; `cron_hours` `""` saves `['h'=>'','m'=>50]`; `global_markup` `"abc"` returns `dc_value_rejected`, nothing saved | `AgentSettingChangesTest` |
| 3 | none (`checks()`, `details()` and the error areas are status output: DCP-020 Verify) | |

`AgentSettingChangesTest` (Theo asked for it) tests this plugin's registry and sanitizers through
the template's `update_setting()`, not the template's rails, which the kit tests.

test-engineer: no (no external API sync, stock, orders or payments; the money part is a small
input check, the price computation is unchanged; the implementer writes both classes after the code).

## Acceptance criteria
On the local site use `php wp-cli` from the WordPress root (AGENTS.md); restore every setting changed.
- [ ] DCP-020 Detect "Present" loop prints nothing; `cmp` of the access class against its filled
      template is clean; the abilities class differs from its filled template only inside
      `checks()`, `details()` and `error_sources()`.
- [ ] `SettingsSanitizeTest` and `AgentSettingChangesTest` green; `composer check` green;
      `msgfmt --check includes/shared/languages/dc-ai-assistant-el.po`.
- [ ] At Off nothing of the plugin is registered: `php wp-cli --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/get-status" ) );'` prints `NULL`.
- [ ] At Read only: the four read abilities registered, `update-setting` not; `list-settings`
      shows 23 settings, `can_change` false everywhere.
- [ ] At Read and change: `list-settings` shows `can_change` true for the 21 plugin settings and
      false for `agent_access` and `agent_access_until`; `update-setting` on `agent_access` returns
      `dc_not_changeable`.
- [ ] `update-setting` on `log_level` returns a preview and a token; with the token the option
      changes and `list-setting-changes` shows the entry with `via` `ability` and the reason.
- [ ] `global_markup` `"12,5"` previews `after` `"12.5"` and applies; `"-5"` and `"abc"` return
      `dc_value_rejected` and the option is unchanged.
- [ ] With "Every 4 hours" at minute 50 saved on the page, `update-setting` applied on
      `cron_hours` `"6"`: the option is `['h'=>6,'m'=>50]` and Tools → Scheduled Actions shows one
      pending `dicha_skroutz_feed_generation` with recurrence `50 */6 * * *`, as after saving
      "Every 6 hours" / 50 on the page; `cron_hours` `""` leaves no pending generation action.
- [ ] `monitor_enabled` `""` via the ability removes the pending `dicha_skroutz_feed_monitor`;
      `"yes"` schedules it again.
- [ ] `filter_categories` `["<an existing id>"]` applies and stores `["<id>"]`; `[]` empties it.
- [ ] At Read, `php wp-cli option update dicha_skroutz_feed_agent_access read_changes` leaves it at
      `read` and writes a warning to WooCommerce → Status → Logs.
- [ ] Compatibility for sites that update (DCP-020): new installs and updated sites start at Off;
      no access setting or ability is replaced (none existed); deleting the plugin removes both
      access options always; no stored setting changes value by the update.

## Tasks
1. Access level, shared page, abilities template (requirements 1 to 3, 11 to 15). Files:
   `includes/shared/**`, `includes/dc-common-abilities.json`, `includes/class-dc-skroutz-feed-agent-access.php`,
   `includes/class-dc-skroutz-feed-abilities.php` (template as is), `includes/class-dc-skroutz-feed.php`,
   `includes/class-dc-skroutz-feed-activator.php`, `uninstall.php`, `languages/*.pot`, `.distignore`
   (if needed), `README.txt`, `AGENTS.md`. No tests.
2. Settings an assistant changes (requirements 4 to 7). Files:
   `admin/class-dc-skroutz-feed-settings-registry.php`, `admin/class-dc-skroutz-feed-settings.php`,
   `tests/unit/SettingsSanitizeTest.php`, `tests/unit/AgentSettingChangesTest.php`. Tests:
   `SettingsSanitizeTest`, `AgentSettingChangesTest`.
3. Status and errors (requirements 8 to 10). Files: `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-abilities.php` (`checks()`, `details()`, `error_sources()`),
   `includes/class-dc-skroutz-feed.php` (`require_once`). No tests.

## WooCommerce compatibility
- HPOS: not affected (no order data in any ability). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations, 5,000 terms, shared hosting without object cache.
- Storefront and normal admin requests: only `add_filter()`/`add_action()` calls; the registry,
  and with it `level()` (one non-autoloaded `get_option()`), runs only on requests that use
  abilities (lazy `wp_abilities_api_init`).
- `get-status`: about 10 `get_option()`, one prepared `SELECT` for the lock, one
  `file_exists()`/`filesize()`/`filemtime()`, at most five `as_get_scheduled_actions()` with
  `per_page` 1, always with `hook` (the group is shared with other feed plugins), and one
  `as_next_scheduled_action()`, on the indexed `hook`/`status`/`group_id` columns of
  `actionscheduler_actions`. Under 50 ms.
- `get-last-errors`: `jobs` per hook one `count` query, one ids query (`per_page` 1), one
  `fetch_action()` and one `get_logs()`: 2 × 4 = 8 queries whatever the size of the queue, plus one
  prepared `SELECT` for the lock (read once per request); `feed`:
  two `get_option()` and one `file_exists()`.
- `list-settings`: 23 settings over 22 non-autoloaded options, one query each. Lists are bounded
  by what the form allows (term ids of at most 5,000 terms). `list-setting-changes`: spec 004's
  option (at most about 1.6 MB), at most 50 entries returned.
- `update-setting`: one `get_option()`, the sanitizer, one `update_option()`, the change log write
  (spec 004); on `cron_*` one `as_unschedule_all_actions()` and one `as_schedule_cron_action()`, on
  `monitor_enabled` one check and one (un)schedule: the same queries as a form save. At most 20
  writes a minute per user (rate limit).
- The feed generation is unchanged: the whole catalogue in one Action Scheduler action, a
  deviation from performance.md → Jobs that Theo accepts for now (2026-11-30; recorded in
  `docs/decisions.md` by the supervisor). An assistant changes the schedule only within the
  form's choices (at most hourly), and the lock (heartbeat, `STALE_AFTER` 600 s) never lets two
  generations run at once.
- No external API: Skroutz and BestPrice fetch the file themselves, so no rate-limit arithmetic.

## Security notes
- New surface: the Abilities API (REST `wp-abilities/v1`, the MCP adapter), only at a level above
  Off; every ability's permission is `Dicha_Skroutz_Feed_Settings::CAPABILITY` (`manage_options`,
  the plugin page's capability); the execute callback checks the level again; rate limits per user
  (60 read, 20 write calls a minute).
- New form: the plugin's section on Digital Challenge → AI assistant (`options.php`, group
  `dicha_skroutz_feed_agent_access_group`, nonce and capability by WordPress). Only a person in
  wp-admin with `manage_options` raises the level (`guard_level()`, `guard_until()`, the
  `add_option_` undo); abilities, REST, AJAX, cron and WP-CLI can only lower it; `read_changes`
  ends after 24 hours unless confirmed permanent.
- Writes: `update-setting` only, for the 21 settings: preview, the person's yes, token bound to
  user, ability, input and stored option value, single use, 10 minutes; the form's sanitizer
  (requirement 6 adds the server-side number check that the form's browser field did alone); the
  change log with before, after and the reason.
- What write access allows (Theo, 2026-11-30): prices (markup), shipping, which products are in
  the feed (filters, modes, backorders, availability), the attributes, the schedule and who gets
  the alerts. With a stolen credential at Read and change, someone could change what Skroutz
  shows. Bounds: Off by default, 24 hours by default, a preview and a yes per change, every
  change in the change log and reversible from the page. The filters take ids unchecked, as the
  form's sanitizer does; a preview shows ids, not names (follow-up).
- Human-only, never an ability: the access level (both options: refused by `changeable()` whatever
  the registry says, and by the guard), product fields, starting a generation, deleting data.
- No secrets exist in the plugin. `list-settings` shows the monitor email to the same capability
  as the page; `get-status` and `get-last-errors` never show it (messages redacted by the template).

## AI abilities (MCP)
- Common five (contract DCP-020): `get-status` with the checks of requirement 8 and the details of
  requirement 9; `get-last-errors` areas `jobs` and `feed`; `list-settings` with the 21 settings
  and the two access entries (`secret` false for all; `agent` true for the 21, false for the
  access); `update-setting` for the 21; `list-setting-changes` from spec 004's log.
- Custom: none (Theo, 2026-11-30). The support questions "is the feed up to date, where is it, is
  it scheduled, did a job fail, who changed what" are answered by the common five; "why is product
  X not in the feed" is the next spec.
- `docs/support-agent.md` lists the five; `docs/user-guide.md` says where the access is set.

## Browser check
On http://demo-wordpress.test/wp-admin/ as an administrator:
- Digital Challenge → AI assistant: a section "Skroutz/BestPrice XML" with Off selected; the choices
  Off, Read only, Read and change settings (with "For 24 hours" / "Permanently" and the
  confirmation box), the shared page's texts in Greek for a Greek admin. Saving it leaves other DC
  plugins' sections as they were.
- Save "Read only": the field says "Now: read only."; the read abilities (acceptance criteria)
  return real values (feed URL, last run, schedule).
- Save "Read and change settings" for 24 hours: the field shows until when. `update-setting` on
  `log_level` and on `cron_hours`; after a reload the plugin's page shows the new values, and
  Tools → Scheduled Actions the new recurrence of `dicha_skroutz_feed_generation`. Restore both.
- Save "Off": the abilities are gone for the next call. The plugin's own page shows nothing about AI.

## Open questions
None open. Decided (Theo, 2026-11-30):
1. Which settings an assistant may change: all 21 (`agent` true); only the access level (both
   options) stays human-only.
2. `generate-feed`: no. No custom ability, no on-demand Action Scheduler hook.
3. Greek of the access field: only the `.pot` is updated; translations from translate.wordpress.org.
4. Greek of the `dc-ai-assistant` domain: the catalogue's files in `includes/shared/languages/`;
   Plugin Check and wordpress.org are Theo's concern before a release.
5. "Why is product X not in the feed": a separate spec, next after this one (Follow-ups).
6. Feed generation stays one Action Scheduler action for now; the deviation is accepted.

## Follow-ups
- **VERY IMPORTANT** (next spec after 005, Theo 2026-11-30): a read ability "why is product X not
  in the feed", with a small public read-only method in `Dicha_Skroutz_Feed_Creator` and its own
  `logic` tests.
- A read ability listing the valid values of the list settings (attributes, categories, tags with
  their names), so an assistant maps names to ids and a preview can show names.
- WooCommerce log entries of the creator in `get-last-errors`.

Review round 1 (2026-11-30), findings that did not block. Theo asked to fix all three in PR #6:
fixed in 08f44fe, ed23cad and d44a6ee (delta reviews code, security and performance PASS).
- (security, low) `update-setting` on a list setting (`manufacturer`, `color`, `size`,
  `title_attributes`) accepts nested arrays (`[["brand"]]`): `fits_type()` checks only that it is a
  list and `sanitize_attribute_list()` keeps nested arrays after `wc_clean()`. After a human's yes
  every generation stops with a TypeError in `prefix_attributes()` (`strpos()` on an array, PHP 8).
  Fix: keep only scalar items in `sanitize_attribute_list()`
  (`array_values( array_map( 'strval', array_filter( wc_clean( $input ), 'is_scalar' ) ) )`).
- (code, minor) The `where` of `jobs_overdue` and `schedule` could be the Scheduled Actions screen
  filtered by hook and status (as the template does) instead of the plugin's page.
- (performance, minor) `get-status` builds two `Dicha_Skroutz_Feed_Agent_Status` instances, so
  `as_next_scheduled_action()` and the lock `SELECT` run twice (up to 6 + 2 queries, still under
  50 ms); `get-last-errors` runs the lock `SELECT` once more (9 queries, not 8). Fix: one instance
  per call, memoize `next_generation_raw()` / `lock_time()`, or correct the budget numbers.

Delta review of those fixes (code-reviewer, 2026-11-30), minor. Theo asked to fix both in PR #6:
fixed in 0a8fb4a (delta code review PASS).
- The `Dicha_Skroutz_Feed_Agent_Status` instance (and its memoized next generation and lock time)
  lives as long as the PHP process, because `Dicha_Skroutz_Feed_Abilities` is built once at
  bootstrap. Over HTTP MCP every call is its own request, so no effect; over STDIO
  (`wp mcp-adapter serve`, one process per session) later `get-status` / `get-last-errors` calls
  show the lock and next generation of the first call. Fix: reset `$this->agent_status = null` at
  the start of the `get-status` and `get-last-errors` execute callbacks.
- The `where` of the `schedule` check filters Scheduled Actions by `status=pending`, which is empty
  by definition when that check fails; drop `status` (or use `failed`) for `schedule`, keep
  `pending` for `jobs_overdue`.
