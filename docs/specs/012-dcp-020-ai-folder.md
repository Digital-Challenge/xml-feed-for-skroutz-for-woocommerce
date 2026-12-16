# Spec 012: Move the DCP-020 files to includes/ai/ (dc-dev-team 1.3.0)

Status: approved (Theo, 2026-12-04) · Size: M · Depends on: 011 (merged, `dev` 90cd408) · Branch: chore/012-dcp-020-ai-folder

## Goal
Pattern DCP-020 1.3.0 keeps the AI access class, the abilities class and the contract of the five
common abilities in `includes/ai/` (with its `index.php`), and the abilities class reads the
contract from there. This plugin still has them in `includes/` (Detect "Old place"). After this spec
the files are in `includes/ai/`, together with the plugin's five own `*-abilities.php` classes
(Theo's decision, below), and nothing else changes: the same classes load, the same abilities are
registered at each access level, with the same names, schemas and outputs. Nothing changes for the
shop owner, the feed, the AI assistant page or a connected assistant.

**Pattern: DCP-020** (`patterns/DCP-020-ai-abilities.md`, `Updated:` 1.3.0, Detect "Old place",
Apply step 2 "From the old place", Verify). Placeholders as in spec 008: `{{PREFIX_CLASS}}` =
`Dicha_Skroutz_Feed`, `{{PREFIX_LOWER}}` = `dicha_skroutz_feed`, `{{PREFIX_CONST}}` =
`DICHA_SKROUTZ_FEED`, `{{SLUG}}` = `xml-feed-for-skroutz-for-woocommerce`.

**Deliberate deviation from the pattern (Theo, 2026-12-04).** The pattern moves only its own three
files and leaves the plugin's own files where they are. Here the five custom ability classes move
too. Their helper and domain classes (`rules-file`, `missing-data`, `scan-window`,
`generation-stats`, `setting-values`, `product-entry`, `product-checks`, `product-explainer`,
`agent-status`, `node-warnings`) stay in `includes/`. Recorded in `docs/decisions.md` → "Spec 012"
(written with this spec) and in the DCP-020 row (task 2), so that `/dc-dev-team:repo-update` does
not report it as drift.

## Out of scope
- `includes/shared/`: `cmp` shows it is identical to the 1.3.0 files.
- `includes/class-dc-skroutz-feed-agent-status.php` and every other helper class: they stay in
  `includes/`.
- Renaming anything: file names keep the repo scheme `class-dc-skroutz-feed-<thing>.php`, and no
  class, constant, option, transient, hook, ability name or category changes.
- `docs/standards/*.md` still describe the 1.2.0 layout (`wordpress-plugin.md` lines 13-16 and 294
  name `includes/dc-common-abilities.json`). The standards are refreshed by
  `/dc-dev-team:repo-update`, not here (open question 2).
- A README.txt changelog line (open question 1).

## External API facts
None. No external API is called or changed. The WordPress functions involved
(`wp_json_file_decode()`, `wp_get_abilities()`) are used as before.

## Requirements
1. These files move with `git mv` (never copied: two copies would both load, "Cannot declare
   class"). Contents unchanged unless requirement 3 says otherwise:

   | From `includes/` | To `includes/ai/` |
   |---|---|
   | `class-dc-skroutz-feed-agent-access.php` | `class-dc-skroutz-feed-agent-access.php` |
   | `class-dc-skroutz-feed-abilities.php` | `class-dc-skroutz-feed-abilities.php` |
   | `dc-common-abilities.json` | `dc-common-abilities.json` |
   | `class-dc-skroutz-feed-rules-abilities.php` | `class-dc-skroutz-feed-rules-abilities.php` |
   | `class-dc-skroutz-feed-product-abilities.php` | `class-dc-skroutz-feed-product-abilities.php` |
   | `class-dc-skroutz-feed-missing-data-abilities.php` | `class-dc-skroutz-feed-missing-data-abilities.php` |
   | `class-dc-skroutz-feed-generation-stats-abilities.php` | `class-dc-skroutz-feed-generation-stats-abilities.php` |
   | `class-dc-skroutz-feed-setting-values-abilities.php` | `class-dc-skroutz-feed-setting-values-abilities.php` |

   After it, none of these eight paths exists in `includes/`.
2. `includes/ai/index.php` is new, byte for byte the catalogue's `DCP-020-ai-abilities/includes/ai/index.php`.
3. `includes/ai/dc-common-abilities.json` is byte for byte the 1.3.0 catalogue file. Today it
   differs only in its `note` line, which now names `includes/ai/dc-common-abilities.json`.
4. `includes/ai/class-dc-skroutz-feed-abilities.php` is the filled 1.3.0 template. `contract()`
   and its docblock read `includes/ai/dc-common-abilities.json`. The diff against the filled
   template shows only the intended differences already recorded in the DCP-020 row: the
   `$agent_status` property and its two resets to `null`, `custom_definitions()` (the union of the
   five own classes), `checks()`, `details()`, `agent_status()` and `error_sources()` through
   `Dicha_Skroutz_Feed_Agent_Status`, no `failed_jobs()`, no license check. `list_settings()` stays
   as the template.
5. `includes/ai/class-dc-skroutz-feed-agent-access.php` is byte-identical to the filled 1.3.0
   template (it is already identical today; only its folder changes).
6. `Dicha_Skroutz_Feed::load_dependencies()` (`includes/class-dc-skroutz-feed.php`) requires the
   seven moved PHP files from `includes/ai/`. The order of the `require_once` lines stays as it is.
7. Every other reference is fixed, found with
   `git grep -n -e 'agent-access.php' -e '-abilities.php' -e 'dc-common-abilities.json'`:
   - the `require_once` lines of the six test classes listed in "Tests";
   - the 19 `#:` source references of `languages/xml-feed-for-skroutz-for-woocommerce.pot` to
     `includes/class-dc-skroutz-feed-agent-access.php:<line>`, which become
     `includes/ai/class-dc-skroutz-feed-agent-access.php:<line>` with the same line numbers (the
     file content is unchanged). By hand, not `make-pot` (the `.pot` is regenerated before the
     release, decisions.md "Cycle closed").

   After it, the same `git grep` finds the old paths only under `docs/specs/`, `docs/runs/` and
   `docs/standards/` (history and the 1.2.0 standards, left as they are).
8. No behaviour change. On the local site, at the current level `read_changes` (`permanent`),
   before and after, from the WordPress root:
   `php wp-cli eval 'var_dump( class_exists( "Dicha_Skroutz_Feed_Abilities" ), count( wp_get_abilities() ) ); $n = array_filter( array_map( function ( $a ) { return $a->get_name(); }, wp_get_abilities() ), function ( $n ) { return 0 === strpos( $n, "xml-feed-for-skroutz-for-woocommerce/" ); } ); sort( $n ); echo count( $n ), "\n", implode( "\n", $n ), "\n";'`
   prints the same output. Measured by the architect on `dev` 90cd408 (2026-12-04): `bool(true)`,
   `int(79)`, `11`, and the 11 names `explain-product`, `find-products-missing-data`,
   `get-generation-stats`, `get-last-errors`, `get-skroutz-feed-rules`, `get-status`,
   `list-setting-changes`, `list-setting-values`, `list-settings`, `preview-product-entry`,
   `update-setting`. A contract that is not found registers none of the common five, without an
   error: `6` instead of `11` means requirement 4 is broken.
9. The release zip still ships the folder: the file list of the `release.yml` build command
   (`git archive` with the `.distignore` excludes) contains the nine files of `includes/ai/`. No
   `.distignore`, `.gitignore`, `phpstan.neon.dist`, `phpstan-baseline.neon`,
   `tools/phpstan-bootstrap.php`, `.phpcs.xml.dist` or `.phpcs-security.xml` change is needed
   (none names these paths; checked 2026-12-04).
10. `docs/decisions.md`: the DCP-020 row records 1.3.0 and the deviation (task 2). The docs-writer, in
    the same PR, updates `docs/developer.md` only: the file map rows and the DCP-020 bullets that
    name the moved paths (lines 32, 35, 38, 40, 124-126, 203 today), and "1.2.0 template" becomes
    "1.3.0". `docs/user-guide.md` and `docs/support-agent.md`: nothing (they name no moved path).

## Interfaces
- Classes, public methods, signatures, options, transients, hooks, Action Scheduler actions,
  abilities: unchanged. Only the files move (requirement 1).
- `includes/ai/class-dc-skroutz-feed-abilities.php` →
  `Dicha_Skroutz_Feed_Abilities::contract(): array`: same signature and return as before; reads
  `DICHA_SKROUTZ_FEED_PLUGIN_DIR . 'includes/ai/dc-common-abilities.json'`.
- `includes/ai/index.php`: `<?php // Silence is golden`, as the catalogue file.

## Tests
No new tests (testing.md → Never tested in a plugin: moved files and catalogue code; the common
five are tested in dc-plugin-dev-kit). The existing ability test classes need only their
`require_once` paths changed, nothing else. They alias `wp_json_file_decode()` to read the real
file at the path `contract()` builds, so they also prove the contract is found at its new place.

| Task | Kinds | Test class |
|---|---|---|
| 1 | none new: moved files and catalogue code. The existing classes stay green with only their `require_once` paths changed | `AgentSettingChangesTest`, `ProductAbilitiesTest`, `RulesAbilitiesTest`, `MissingDataAbilitiesTest`, `GenerationStatsAbilitiesTest`, `SettingValuesAbilitiesTest`, `AgentStatusFailedJobsTest` (existing; the last one unchanged) |
| 2 | none: a docs record | |

The whole suite stays green with the same number of tests as on `dev` (the implementer notes the
count before task 1).

test-engineer: no. Nothing is computed, sent or stored differently; no test is written.

## Acceptance criteria
- [ ] `git status` after task 1 shows the eight paths of requirement 1 as renames (`R`), and
      `includes/` has none of them (manual).
- [ ] `cmp` of `includes/ai/dc-common-abilities.json` and of `includes/ai/index.php` with the
      catalogue's prints nothing; the DCP-020 Detect "Present" loop (pattern file, lines 260-262,
      run from the repo root with `<this folder>` the catalogue folder) prints nothing (manual).
- [ ] `cmp` of the access class with its filled 1.3.0 template prints nothing; `diff` of the
      abilities class with its filled 1.3.0 template shows only the places of requirement 4 (manual).
- [ ] The `git grep` of requirement 7 finds old paths only under `docs/specs/`, `docs/runs/`,
      `docs/standards/` (manual).
- [ ] Requirement 8: the same output before and after on the local site (manual, WP-CLI).
- [ ] Requirement 9: `git archive --format=tar HEAD -- . $(sed -e 's/\r$//' -e '/^[[:space:]]*#/d' -e '/^[[:space:]]*$/d' -e 's#/$##' -e '/^\//!s#^#**/#' -e 's#^/##' -e 's/^/:(exclude,glob)/' .distignore) | tar -t | grep '^includes/ai/'`
      lists 9 files (manual, after the task 1 commit).
- [ ] `composer lint:security -- <changed PHP files>`, `composer analyse` and the whole
      `composer test` are green.
- [ ] The DCP-020 row and the `docs/developer.md` paths are updated (requirement 10).

## Tasks
1. **Move and rewire** (requirements 1-9). DCP-020 Apply step 2 "From the old place", with the
   deviation above.
   - Note the local site output of requirement 8 and the test count first.
   - `git mv` the eight files of requirement 1 (`mkdir includes/ai` first); copy
     `includes/ai/index.php` and `includes/ai/dc-common-abilities.json` byte for byte from the
     catalogue; in the abilities class change only `contract()` and its docblock as the template.
   - Fix `load_dependencies()`, the six test classes and the `.pot` references (requirement 7).
   - Run the gates, the `cmp`/`diff` checks, requirement 8 again and the archive list.

   Files: the eight moved files, `includes/ai/index.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/unit/AgentSettingChangesTest.php`, `tests/unit/ProductAbilitiesTest.php`,
   `tests/unit/RulesAbilitiesTest.php`, `tests/unit/MissingDataAbilitiesTest.php`,
   `tests/unit/GenerationStatsAbilitiesTest.php`, `tests/unit/SettingValuesAbilitiesTest.php`,
   `languages/xml-feed-for-skroutz-for-woocommerce.pot`. One commit for the move and the path fixes
   (an intermediate commit with only the move would not load). Tests: no new tests; the gate runs
   the seven existing classes of the table, then the whole suite.
2. **Record** (requirement 10). `docs/decisions.md` → DC patterns, the DCP-020 row becomes:
   `applied | <date> | #<PR> | Refreshed from 0.10.0 (spec 005) to 1.2.0 (spec 008); moved to includes/ai/ for 1.3.0 (spec 012): access class, abilities class (contract() reads includes/ai/), contract JSON byte for byte, includes/ai/index.php. Spec 010 (#12) added the custom ability get-generation-stats after "Rules for every ability". Spec 011 (#13) added list-setting-values; list_settings() stays as the template. Intended differences from the pattern: the five own *-abilities.php classes are in includes/ai/ too, their helpers in includes/ (Theo, 2026-12-04, "Spec 012"). Intended differences from the template: Agent_Status ($agent_status and its resets), no failed_jobs(), no license check.`
   No tests.

## WooCommerce compatibility
- HPOS: not touched (no order code).
- Block checkout: not touched.

## Performance budget
Not applicable: the same files are required once per request from another folder, and the
contract is read once per request at registration, as before. No loop, query, job or HTTP call is
added or changed. A performance review is not needed.

## Security notes
- No new form, AJAX action, REST route, webhook, cron job or secret.
- The access level, its guards, the rate limit and the preview tokens are the same code, loaded
  from `includes/ai/`. Requirement 8 proves the abilities still register through the access class.
- `includes/ai/index.php` keeps the new folder from listing its files. The moved PHP files keep
  their direct-access guard unchanged. The contract JSON was reachable by URL in `includes/` and
  still is: it is the public contract, with no secret or site data.

## AI abilities (MCP)
- The common abilities (contract DCP-020): `get-status`, `get-last-errors`, `list-settings`,
  `update-setting`, `list-setting-changes`. Unchanged: the checks of `get-status`, the areas `jobs`
  and `feed` of `get-last-errors`, the registry. Their descriptions and schemas come from the 1.3.0
  JSON, which differs from today's only in the `note` line that is not registered.
- Custom, unchanged: `explain-product`, `preview-product-entry`, `get-skroutz-feed-rules`,
  `find-products-missing-data`, `get-generation-stats`, `list-setting-values`.
- No new ability: the spec moves files and adds no feature. Human-only stays as in spec 005.

## Browser check
Not needed: no screen changes. The proof that everything still loads and registers is the WP-CLI
check of requirement 8 (part of task 1, run by the implementer and repeated by the supervisor). A
class that failed to load would stop the plugin, which that check also shows.

## Open questions
1. **A README.txt changelog line?** Recommended: no. Nothing changes for a site or an assistant,
   and the wordpress.org changelog is read by shop owners.
2. **Refresh `docs/standards/` to 1.3.0 here?** The 1.3.0 standard template already shows
   `includes/ai/` ("AI access and abilities classes", which also fits the deviation). Recommended:
   no, a separate `/dc-dev-team:repo-update` run after this is merged, so this PR stays a file move
   and the standards come from the tool, not by hand.

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor
writes them, a human decides: fix now, new task, or reject. The requirements above never change
because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When
one is fixed or rejected, its line is removed and its ID is never used again: the `Next:` line
only goes up.

- [F-UP-012-01] (low, security-reviewer) `docs/standards/wordpress-plugin.md:294` still names `includes/dc-common-abilities.json`: refresh `docs/standards/` to dc-dev-team 1.3.0 with `/dc-dev-team:repo-update` after this PR is merged (open question 2).

Next: [F-UP-012-02]
