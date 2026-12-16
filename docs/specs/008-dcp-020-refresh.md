# Spec 008: Refresh pattern DCP-020 (AI access and the common abilities) to dc-dev-team 1.2.0

Status: approved (Theo, 2026-12-03) · Size: M · Depends on: 007 (merged); `chore/dc-repo-update-1.2.0` merged into `dev`
(open question 1) · Branch: feature/008-dcp-020-refresh

## Goal
Spec 005 applied pattern DCP-020 from dc-dev-team 0.10.0. Commit 37388ac later fixed the `since`/`via`
inputs by hand. This spec brings the plugin up to the 1.2.0 catalogue version, and nothing else changes.
After it:
- WordPress no longer reports the untyped schema nodes of the contract.
- An assistant's preview applies whatever order the assistant sends its input keys in.
- A refused raise of the access level leaves a trace even on a site without WooCommerce.
- On WordPress 7.2+, each of the plugin's eight abilities declares that it needs `manage_options`.
  WordPress then checks that before the plugin's own permission check, and a client lists the
  abilities only to users who may run them.

Nothing changes for the shop owner, the feed or the AI assistant page.

**Pattern every task follows: DCP-020** (`patterns/DCP-020-ai-abilities.md`, its "Updated:" lines
1.0.0, 1.1.0 and 1.2.0, Detect "Old copy", Apply step 2, "Rules for every ability", Compatibility,
Verify). Placeholders: `{{PREFIX_CLASS}}` = `Dicha_Skroutz_Feed`, `{{PREFIX_LOWER}}` =
`dicha_skroutz_feed`, `{{PREFIX_CONST}}` = `DICHA_SKROUTZ_FEED`, `{{SLUG}}` =
`xml-feed-for-skroutz-for-woocommerce`, `{{PLUGIN_NAME}}` = `Skroutz/BestPrice XML`. Class files keep
the repo's names `class-dc-skroutz-feed-<thing>.php` (AGENTS.md → Repo-specific notes).

## Out of scope
- `includes/shared/` (the AI assistant page and its `languages/`): `cmp` shows it is already
  identical to the 1.2.0 files. `uninstall.php` already deletes both access options outside any
  condition. `Dicha_Skroutz_Feed::define_agent_access_hooks()` is unchanged.
- The 1.1.0 behaviour of the abilities class: an empty `since` or `via` counts as not given, and
  `get-last-errors` looks back 30 days. It is already in place (37388ac). The diff below confirms it.
- New abilities, new `get-status` checks, new `get-last-errors` areas, registry entries. Also
  `Tested up to` (still 7.0), which belongs to the release.
- A compatibility path for preview tokens made before the update (see Compatibility).

## External API facts
WordPress Abilities API, all checked 2026-12-03 in `WordPress/wordpress-develop` trunk on GitHub and
in the local site's WordPress `7.2-RC4` (`wp-includes/version.php`):
- `wp_register_ability()` accepts `required_capabilities` (list of strings, `@since 7.2.0`). These are
  "minimum capabilities required for every execution of the ability, regardless of input", "checked
  before `$permission_callback`, which handles input-dependent requirements". `permission_callback`
  is still accepted alongside it. Source:
  https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-includes/abilities-api/class-wp-ability.php
- `WP_Ability::get_required_capabilities(): array` exists from 7.2.0. `check_permissions()` calls
  `current_user_can()` for each one first, then the `permission_callback`, and both must pass (same
  file).
- `wp_get_abilities( [ 'has_required_capabilities' => true ] )` leaves out the abilities whose
  required capabilities the current user lacks. Permission callbacks do not run for this filter.
  Source: https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-includes/abilities-api.php
- REST `GET /wp-abilities/v1/abilities` returns a `required_capabilities` field for each ability and
  accepts `has_required_capabilities`. Source:
  https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-includes/rest-api/endpoints/class-wp-rest-abilities-v1-list-controller.php
- A schema with a list of types picks the first type, in the schema's order, that the value matches
  (`rest_get_best_type_for_value()`, local `wp-includes/rest-api.php`). With the contract's
  `[ "string", "integer", ... ]` order, a string such as `"6"` for `cron_hours` stays a string and an
  integer stays an integer.
- Trac ticket #66325 (milestone 7.2) could not be fetched (HTTP 403). The release date of WordPress
  7.2 final is UNVERIFIED.

## Requirements
1. `includes/dc-common-abilities.json` is byte-identical to the catalogue's (`cmp` clean). This adds
   `type` to the mixed `value`/`before`/`after` nodes, the 1.2.0 `dc_invalid_input` wording, and the
   catalogue's indentation.
2. `includes/class-dc-skroutz-feed-agent-access.php` is byte-identical to the template with the
   placeholders filled. Today the only difference is in `warn()`: the template has a `return` after the
   WooCommerce log and, on a site without WooCommerce, `error_log()` with the sniff ignore from the
   template.
3. `includes/class-dc-skroutz-feed-abilities.php` is the filled 1.2.0 template, with only the repo's
   own places kept:
   - the `$agent_status` property, and its reset to `null` in `get_status()` and in
     `get_last_errors()`;
   - `custom_definitions()` returns the union of `Dicha_Skroutz_Feed_Product_Abilities` and
     `Dicha_Skroutz_Feed_Rules_Abilities`;
   - `checks()`, `details()` and `agent_status()` use `Dicha_Skroutz_Feed_Agent_Status`;
   - `error_sources()` has the areas `jobs` and `feed` of `Dicha_Skroutz_Feed_Agent_Status`;
   - there is no template `failed_jobs()` and no license check (decided in spec 005).

   From the template it gains these, unchanged:
   - `sorted()`, used in `binding()`;
   - `capability()`, which `can_manage()` uses;
   - `'capabilities' => [ self::capability() ]` in each common definition;
   - `required_capabilities` in `args()`, set only when `$definition['capabilities']` is not empty and
     `method_exists( 'WP_Ability', 'get_required_capabilities' )`;
   - the template's docblock of `custom_definitions()`.
4. The three custom definitions (`explain-product`, `preview-product-entry`, `get-skroutz-feed-rules`)
   each declare `'capabilities' => [ Dicha_Skroutz_Feed_Settings::CAPABILITY ]` (`manage_options`).
   `permission` stays `Dicha_Skroutz_Feed_Product_Abilities::can_read`. Their names, levels, schemas,
   descriptions and outputs do not change.
5. WordPress 7.2+: each of the plugin's registered abilities has `required_capabilities` equal to
   `[ "manage_options" ]`. That is 8 at `read_changes` and 7 at `read`, because `update-setting` is a
   write. A user without `manage_options` gets none of them from
   `wp_get_abilities( [ 'has_required_capabilities' => true ] )`. On 6.9 to 7.1 the arguments have no
   `required_capabilities` key, and `permission_callback` works as before.
6. `update-setting`: a preview, then the apply with the same input whose keys come in another order,
   is applied and logged. A changed value or another user still gets `dc_preview_invalid`.
7. Nothing stored changes: the options `dicha_skroutz_feed_agent_access` and `_until`, the change log
   `dicha_skroutz_feed_change_log`, the registry, the transients `dicha_skroutz_feed_ab_*`, and the
   ability names and category.
8. `README.txt` → Changelog → Unreleased gets one line:
   `* Improvement: AI abilities declare the capability they need (WordPress 7.2+), and an assistant's
   preview of a settings change applies whatever order it sends its input in.`
9. `docs/decisions.md` → DC patterns: the DCP-020 row becomes `applied`, dated, with this branch and
   what was refreshed. The `$agent_status` property and its two resets are recorded as an intended
   difference from the template, next to spec 005's `failed_jobs()` and license note, so that
   `/dc-dev-team:repo-update` does not report them as drift.
10. The docs-writer, in the same PR, updates three documents:
    - `docs/support-agent.md`: the input errors `ability_invalid_input` (WordPress refused input that
      does not match the schema) and `dc_invalid_input` (the plugin refused it). On 7.2+, a user
      without `manage_options` does not see the abilities.
    - `docs/developer.md`: the DCP-020 version is 1.2.0, the filled-in places of the abilities class,
      and the `capabilities` key of a custom definition.
    - `docs/user-guide.md`: nothing.

## Interfaces
- `includes/class-dc-skroutz-feed-abilities.php` → `Dicha_Skroutz_Feed_Abilities`. The public methods
  are unchanged. These private methods are new, copied from the template:
  `private static function sorted( $value )` returns the same value with the keys of every object
  sorted (`ksort`, `SORT_STRING`), and lists keep their order. `private static function capability(): string`
  returns `Dicha_Skroutz_Feed_Settings::CAPABILITY`, or `manage_options` without the class.
  `args()` adds the key `required_capabilities` as described in requirement 3.
- The shape of a definition, the one `custom_definitions()` returns, gains `capabilities`.
  Example, `get-skroutz-feed-rules`:
  `{ "level": "read", "readonly": true, ..., "permission": ["Dicha_Skroutz_Feed_Product_Abilities","can_read"], "capabilities": ["manage_options"], "execute": [...] }`
  - `capabilities`: the capabilities every call needs, whatever the input. Never empty here.
    Declared to WordPress 7.2+ as `required_capabilities`, and ignored before 7.2.
  - `permission`: unchanged. On every version it checks the same capability again.
- `includes/class-dc-skroutz-feed-product-abilities.php` → `Dicha_Skroutz_Feed_Product_Abilities::definitions(): array`
  and `includes/class-dc-skroutz-feed-rules-abilities.php` → `Dicha_Skroutz_Feed_Rules_Abilities::definitions(): array`:
  the same arrays plus `capabilities`.
- `includes/class-dc-skroutz-feed-agent-access.php` → `Dicha_Skroutz_Feed_Agent_Access`: the public
  API is unchanged. The private `warn()` gains the `error_log()` line
  `[xml-feed-for-skroutz-for-woocommerce] <message> User <id>, from <stored> to <asked>.`, which
  holds no secret.
- Options, hooks, Action Scheduler actions, tables: none added or changed.

## Compatibility for sites that update
- Access level: existing installs keep their level and their time, `permanent` included. Nothing is
  migrated, so there is no `data` test.
- **An open preview token from before the update.** `binding()` now hashes the input with its keys
  sorted. A token made before the update was bound to the input in the order it was sent. When it is
  used after the update, the binding matches only if the keys were already in sorted order. Otherwise
  the token is used up and refused with `dc_preview_invalid` (409), the setting stays as it was, and
  the assistant asks for a new preview, as the message says. A token lives at most 10 minutes, so
  only a preview open during the update is affected. No shim, because it would change catalogue code.
- WordPress 7.2+: a user without `manage_options` (e.g. a shop manager) already got the abilities
  refused by `permission_callback`. Now they are also left out of the lists that use
  `has_required_capabilities`. An administrator sees no change.
- WordPress before 7.2: nothing changes.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none: catalogue code (contract JSON byte for byte, access class and abilities template). It is tested in dc-plugin-dev-kit (`10-catalogue-files.php`, `03-abilities.php`, `14-no-woocommerce.php`, `15-required-capabilities.php`). Verify is `cmp` and the template diff. The existing classes that use the abilities class must stay green unedited | `ProductAbilitiesTest`, `RulesAbilitiesTest`, `AgentSettingChangesTest`, `AgentStatusFailedJobsTest` (existing, unchanged) |
| 2 | security: each of `explain-product` and `preview-product-entry` declares `capabilities` `[ 'manage_options' ]`, equal to `Dicha_Skroutz_Feed_Settings::CAPABILITY` | `ProductAbilitiesTest` (existing class, one new method) |
| 2 | security: `get-skroutz-feed-rules` declares `capabilities` `[ 'manage_options' ]` | `RulesAbilitiesTest` (existing class, one new method) |
| 3 | none: a docs record | |

The whole suite of 189 tests stays green, and no existing test is edited.

test-engineer: no. Nothing here computes money, stock, orders or what goes to a third party. Task 2 adds
two `security` checks of a definition key, which the implementer writes with the code.

## Acceptance criteria
- [ ] `cmp` of `includes/dc-common-abilities.json` with the catalogue's prints nothing. So does `cmp` of
      the access class with its filled template. Detect "Present" of DCP-020 passes (manual, task 1).
- [ ] `diff` of the abilities class against its filled 1.2.0 template shows only the places of
      requirement 3 (manual, task 1).
- [ ] The custom definitions declare `capabilities` (`ProductAbilitiesTest`, `RulesAbilitiesTest`).
- [ ] On the local site (7.2-RC4), requirement 5 holds for an administrator and for a user without
      `manage_options` (browser check).
- [ ] Requirement 6 holds on the local site (browser check).
- [ ] `composer check`, `composer analyse` and the whole `composer test` suite are green.
- [ ] The decisions row and the changelog line are in place (requirements 8 and 9).

## Tasks
1. **Catalogue copies** (requirements 1, 2, 3, 5, 6, 7). DCP-020 Apply step 2:
   - copy the JSON byte for byte;
   - render the access class from the template with the placeholders filled;
   - render the abilities class from the template and put back the repo's places of requirement 3,
     nothing else.

   Files: `includes/dc-common-abilities.json`, `includes/class-dc-skroutz-feed-agent-access.php`,
   `includes/class-dc-skroutz-feed-abilities.php`. Tests: no new tests. The gate runs
   `ProductAbilitiesTest`, `RulesAbilitiesTest`, `AgentSettingChangesTest` and
   `AgentStatusFailedJobsTest` unchanged. Then the `cmp` and the template diff.
2. **Custom definitions** (requirements 4 and 8). DCP-020 "Rules for every ability" →
   `required_capabilities`. Files: `includes/class-dc-skroutz-feed-product-abilities.php`,
   `includes/class-dc-skroutz-feed-rules-abilities.php`, `tests/unit/ProductAbilitiesTest.php`,
   `tests/unit/RulesAbilitiesTest.php`, `README.txt`. Tests: `ProductAbilitiesTest`,
   `RulesAbilitiesTest`.
3. **Record** (requirement 9). Files: `docs/decisions.md` → DC patterns, the DCP-020 row:
   `applied | <date> | feature/008-dcp-020-refresh | Refreshed from 0.10.0 (spec 005) to 1.2.0 (spec 008): contract JSON byte for byte, access class warn() with error_log(), abilities class sorted()/capability()/capabilities/required_capabilities, capabilities on the 3 custom definitions. Intended differences from the template: Agent_Status ($agent_status and its resets), no failed_jobs(), no license check.`
   Also the note of requirement 9 under "Spec 005". Then the whole suite once. No tests.

## WooCommerce compatibility
- HPOS: not touched (no order code).
- Block checkout: not touched.

## Performance budget
Not applicable:
- no loop over products, orders or terms, no query, no job and no HTTP is added;
- `sorted()` walks the input of one write call, a handful of keys;
- `required_capabilities` adds one `current_user_can()` for each ability call, and an identical check
  in the plugin's `permission_callback` was already there;
- the storefront and the admin pages run nothing new.

A performance review is not needed.

## Security notes
- No new form, AJAX, REST route, webhook, cron job or secret.
- Abilities: the same capability (`manage_options`) is now also declared to WordPress 7.2+, which
  checks it before the plugin's `permission_callback` (defence in depth). Every call still goes
  through the access level, the rate limit and, for writes, the preview token.
- Preview token: it is still bound to the user, the ability, the input and the stored value, single
  use, valid 10 minutes. Sorting the keys of objects only makes inputs with the same content match.
  Lists keep their order, so a list with another order is another input.
- The `error_log()` fallback writes the refused levels and the user id, and no secret or customer
  data.

## AI abilities (MCP)
- The common abilities (contract DCP-020): `get-status`, `get-last-errors`, `list-settings`,
  `update-setting`, `list-setting-changes`. These do not change:
  - the checks of `get-status`;
  - the areas `jobs` and `feed` of `get-last-errors`;
  - the registry of `list-settings` / `update-setting`.

  Each now declares `capabilities` `[ manage_options ]`. The contract's descriptions and schemas come
  from the 1.2.0 JSON.
- Custom, unchanged except `capabilities` `[ manage_options ]`:
  - `explain-product`: read, level `read`;
  - `preview-product-entry`: read, level `read`;
  - `get-skroutz-feed-rules`: read, level `read`.
- No new ability: the refresh adds no feature. The access level, credentials and feed generation stay
  human-only (spec 005).

## Browser check
On http://demo-wordpress.test/ as an administrator. The local level is `read_changes`, `permanent`;
keep it, and restore any setting changed.
- Digital Challenge → AI assistant: the section "Skroutz/BestPrice XML" looks as before and shows the
  level in force. The other DC sections are unchanged.
- Through the wp-local MCP (`mcp-adapter-discover-abilities`): the 8 abilities
  `xml-feed-for-skroutz-for-woocommerce/*` are listed. `get-status` and `get-last-errors` (with
  `since: ""`) answer without an error.
- WP-CLI, from the WordPress root:
  `php wp-cli --user=1 eval 'foreach ( wp_get_abilities( [ "category" => "xml-feed-for-skroutz-for-woocommerce" ] ) as $a ) { echo $a->get_name(), " ", implode( ",", $a->get_required_capabilities() ), "\n"; }'`
  prints `manage_options` for each of the 8. The same with `"has_required_capabilities" => true` and
  `--user=4` (the local customer, no `manage_options`) prints none.
- `update-setting` on `log_level`: the preview with `{ "setting": ..., "value": ..., "reason": ... }`,
  then the apply with the same input in the order `reason, value, setting` plus the token gives
  `applied: true`. `list-setting-changes` shows it with `via: ability`. Restore `log_level`.

## Open questions
1. **Build after `chore/dc-repo-update-1.2.0`?** That branch, which is not merged, brings the 1.2.0
   standards, the template and the gates (`phpstan.neon.dist`, the baseline, `.phpcs-security.xml`),
   and rewrites the same DCP-020 row of `docs/decisions.md`. Recommended: yes. Merge it into `dev` first
   and rebase this branch on `dev` before task 1. Otherwise the gates run on 0.10.0 rules and task 3
   conflicts on that row.
2. **A changelog line (requirement 8)?** Recommended: yes, one "Improvement" line. Shops on WordPress
   7.2 see a different ability list for non-admins, and the DCP-020 Compatibility asks the changelog
   to say what changes for assistants.
3. **Previews open during the update fail once (Compatibility).** Recommended: accept it, with no
   shim. It lasts at most 10 minutes, nothing is changed by mistake, and the assistant is told to ask
   for a new preview.

Answers (Theo, 2026-12-03): 1 yes, PR #9 merged into `dev` first and this branch rebased on it;
2 yes; 3 accepted, no shim. Browser QA: not run (Theo's choice); the browser check steps go to
the manual QA list.

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor
writes them, a human decides: fix now, new task, or reject. The requirements above never change
because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When
one is fixed or rejected, its line is removed and its ID is never used again: the `Next:` line
only goes up.

Next: [F-UP-008-05]
<!-- F-UP-008-01 to -04 fixed in cdaaaf1 (Theo, 2026-12-03). -->
