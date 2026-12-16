# Testing rules

Tests exist to catch a broken requirement where a mistake is expensive. They are not a second
copy of the implementation, and covering every line is not a goal. **(decided)** A
test is written only for one of four kinds of code; everything else is checked by PHPStan, the
reviewers, browser QA and the release checks.

## The four kinds: the only reasons to write a test

Before writing a test, name its kind. **No kind, no test.**

| Kind | What it covers | The test | Example |
|---|---|---|---|
| `logic` | Code that computes or decides something about money, stock, orders, or what is sent to or imported from a third party | the result for the normal case and the edge cases the spec names | the price with commission and rounding, the category mapping, when an SMS is sent, the pages of an import |
| `security` | Every entry point a request reaches: form, `admin_post_*`, AJAX, REST route, webhook, ability | one test that a request without the capability, the nonce, the signature or the access level is refused and changes nothing | a shop customer posting to the AJAX action; a webhook with a wrong secret |
| `data` | What live sites already have stored: migrations, stored formats, old tokens and option values | old data still works after the update; a migration loses nothing and runs once | a 1.2.x token still verifies; a key moved to its new option; the upgrade routine run twice |
| `regression` | A bug that a review or a person found | one test that fails without the fix, added to the existing test class of that area | the email that kept the English defaults for the next order |

Every test method starts its docblock with its kind, so that the review is mechanical:
```php
/**
 * Kind: security. A customer without manage_woocommerce cannot resend the review email.
 */
public function test_resend_needs_manage_woocommerce(): void {
```

## Never tested in a plugin

- **Code from the patterns catalogue.** Files copied byte for byte (`includes/shared/`,
  `dc-common-abilities.json`) and the parts of a template the plugin did not change (change log,
  AI access, abilities, settings class, update checker) are tested once, in dc-plugin-dev-kit
  (`tests/patterns/`). The pattern's Verify shows that the plugin has that code unchanged: `cmp`
  for a file copied byte for byte, and for a template a diff against it with the placeholders
  filled that shows only the places the plugin fills in (none for the change log and the access
  class; the four methods of the abilities class; the fields, sanitizers and registry of the
  settings class; the values of the update checker). `dc-update/` is a third-party library (Plugin Update Checker) at the version DCP-013
  pins: tested by its authors, not by us. The plugin tests only what it adds itself, when it is
  one of the four kinds (its own abilities, a sanitizer of a setting that touches money, a
  migration).
- **Wiring:** that a hook, a filter, a menu or a shortcode is registered (`add_action` was
  called). If it is missing, the feature does not work at all, and browser QA sees that.
- **Output:** the HTML a page or an email prints, CSS classes, the order of fields. Browser QA and
  the human's QA check what people see.
- **Texts and translations:** labels, descriptions, notices, error messages, Greek strings, the
  content of `.po` files. Exception, because they are a contract that code or an agent depends on:
  ability names, error codes, option and meta names, hook names, JSON schemas, the `via` values of
  the change log. Translations are checked with `msgfmt --check` by the implementer after it
  edits a `.po`, and by qa-release before a release, not by unit tests.
- **Simple code:** getters, setters, constants, a method that only passes values on.
- **WordPress, WooCommerce or a library itself:** that `update_option()` saves, that WooCommerce
  computes a total. Test our use of them, not them.

## Code from the catalogue, in a plugin

| Pattern | Tests in the plugin |
|---|---|
| Files copied byte for byte (DCP-001 `class-dc-licenses.php`, DCP-020 shared page and contract, DCP-013 `dc-update/`) | none: `cmp` shows they are the files tested in the kit (`dc-update/`: the library at the pinned version) |
| DCP-019 change log, DCP-020 access level and abilities, DCP-016 settings class, DCP-013 update checker | none for the template's code; `data` for a migration the pattern asks for (an old access setting, an older log under the same option name); `security` and `logic` for the plugin's own custom abilities |
| DCP-001 license key | `data` when the key moves from another option (Apply step 5), and `data`: saving the plugin's own settings leaves the key unchanged (the known trap of Apply step 4) |
| Formatting, docblocks, headers, constants, text domain, assets, `.distignore`, CI, tools, minimum versions, WooCommerce features | none: gates, grep, the zip file list and browser QA check them |

Any other pattern: the tests its Verify names, and none when it names none.

## Adopting a repo

`repo-adopt` writes **no tests**. It installs the tooling (PHPUnit, Brain Monkey, the bootstrap
and base test case) and keeps every test the repo already has. Tests are written later, when code
changes in a feature or a fix, under these rules. Existing suites stay as they are; new tests do
not copy their style when it breaks these rules, and merging or trimming an old suite is a
separate chore only when a human asks for it.

## Who decides and who writes

- **architect:** the spec's "Tests" section names, per task, the kinds that apply and the test
  class (`logic` and `security` in `OrderImportTest`), or "none" with the reason. `test-engineer:
  yes` only when the spec has `logic` worth an independent check.
- **human:** approves that section with the spec and may strike a test ("no test for this").
- **test-engineer**, only when the spec says `test-engineer: yes`, once per spec, before the
  implementation: the `logic` acceptance tests, one or more per criterion, against the public
  classes and methods of the spec's "Interfaces" section. A different agent writing from the spec
  checks the requirement, not the code that happens to exist.
- **implementer**, with the code: the tests the spec's "Tests" section names that the
  test-engineer did not write, a `regression` test with every fix that follows a review finding or
  a bug, and, for code the spec does not mention, a test only when it is one of the four kinds.
  It may change or delete an existing test only when the supervisor's brief names that test and
  the reason (the spec changed, or the test asserted an internal detail). It never weakens a test
  to get a green run.
- **code-reviewer:** checks the tests against this file. Findings, which do not block (they go to
  the spec's Follow-ups): a test without a kind or outside the four kinds, an assertion on a text,
  a test of catalogue code, test lines more than 1.5 times the production lines of the diff, a new
  test class for one fix, and a missing `logic`, `security` or `regression` test the spec named.
  **The one missing test that blocks:** a migration or a change of stored data (`data`) without a
  test.

## What a good test looks like here

- One test class per file, `tests/**/<Class>Test.php` (e.g. `tests/OrderImportTest.php`):
  PHPUnit runs every file under `tests/` whose name ends in `Test.php`, and nothing else.
  `tests/support/` and `tests/fixtures/` hold helpers and data, never a `*Test.php`.
- It asserts what the admin, the customer or the external API can observe: the stored value,
  the request that was sent (method, path, body), the returned result, the scheduled action,
  what was refused.
- It does not assert how the code got there: no exact counts of `get_option()` or
  `update_post_meta()` calls, no order of internal helper calls. Stub WordPress functions with
  `Functions\when()` (or the shared stubs in `tests/support/`); use `Functions\expect()` only
  when the call itself is the requirement (e.g. "exactly one POST is sent").
- A test that reads a text file of the repo (`.po`, `.pot`, CSV, a fixture) splits it into lines
  with `preg_split( '/\R/u', $contents )`, never `explode( "\n", ... )`: a Windows checkout has CRLF
  endings.
- External HTTP is always faked from fixtures in `tests/fixtures/<service>/`, recorded from real
  (stage or redacted) responses. No fixture: report "fixture needed", never invent a response.
- Hostile cases belong to the `security` kind: missing capability, wrong nonce, wrong webhook
  secret; and to `logic` where the spec names them: a duplicate delivery of the same webhook or
  order, 429/5xx, malformed JSON.
- Shared setup lives in `tests/support/` (fake `$wpdb`, option store, HTTP spy). A new test file
  does not copy 100 lines of stubs from another one.

## Comparing generated output

A before/after comparison of what the plugin generates (an XML feed, an export, a document)
builds the "before" at the time of the check from the commit the branch started from,
`git merge-base HEAD origin/<base>` (not the tip of `<base>`, which may have moved since): the same
command on the same local data, with the plugin folder checked out at that commit (clean working
tree, then back to the branch), or in a temporary `git worktree` the local site can load. Never compare against a copy
kept from an earlier run, in `.git/` or anywhere else: a commit on `<base>` makes it stale, and
the comparison then shows changes the branch did not make.

## When the tests run

- After each file edit: only the security sniffs on that file (fast, no tests).
- When the implementer finishes a task: PHPStan on the files it changed and the tests of that
  task (the filter file `dc-gate-filter` in the git folder). After the last task: PHPStan and the whole suite, once; a green
  run is recorded and not repeated by qa-release or the merge gate on the same commit.
- When the implementer edits a `.po`: `msgfmt --check` on that file, and its `.mo` and `.l10n.php`
  rebuilt.
- At release, qa-release checks the translations: `msgfmt --check --statistics -o /dev/null` on
  each `languages/*.po` (the shared pages' too). A syntax error fails the release check; the
  number of untranslated strings is reported to the human, who decides.

## Red before green, for the right reason (test-engineer only)

Acceptance tests are written before the code, so they fail at first. "Class not found" is not a
useful failure: it says nothing about the test. The test-engineer therefore:
1. runs only its new tests and reports them as "red, not implemented yet";
2. checks each test by reading it against the criterion, not by its colour;
3. never reports a red run as proof that the tests are correct.
The proof comes later: the implementer's code turns them green without editing them. A test
that needed a change to pass is reported to the supervisor with the reason.

## Budget

- Roughly one line of test code per line of production code. More than 1.5 times is a review
  finding and needs a reason in the PR.
- One test class per production class or per feature area, not one per review round or per
  finding (`OrderImportTest`, not `OrderRound3Test`, not `Abilities010Fix1Test`).
- `composer test` for the whole suite stays under two minutes locally.
