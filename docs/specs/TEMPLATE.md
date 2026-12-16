# Spec NNN: Title

Status: draft | approved | done · Size: S | M | L · Depends on: · Branch: <type>/NNN-short-name

## Goal
One paragraph: what changes for the client or the admin when this is done.

## Out of scope

## External API facts
Confirmed facts only, each with its source URL and the date checked. Anything not confirmed:
"UNVERIFIED".

## Requirements
Numbered and testable.

## Interfaces
The public classes and methods that will exist when this is done, with file and signature:
`includes/class-<slug>-<thing>.php` → `<Prefix>_<Thing>::method( type $arg ): type`, and what it
returns or stores. Also options, tables, hooks and Action Scheduler actions by name. Tests are
written against these, and the code implements them exactly as written.
For a method that returns an array, and for what is stored or sent to a third party, one example
of the result and a line per field: what it means, its unit, when it is empty or null. E.g.
`{ "sent": 12, "failed": 1, "next_cursor": 430 }`: `sent` orders the API accepted in this batch,
`failed` orders it refused (logged, retried next run), `next_cursor` the last order id read, `null`
when the run is complete. The code's docblock carries the same shape as `@return array{...}`.

## Tests
Only the four kinds of `docs/standards/testing.md` get a test: `logic` (money, stock, orders, what
is sent to or imported from a third party), `security` (each entry point refuses a request
without its capability, nonce, signature or access level), `data` (migrations and stored formats
of live sites) and `regression` (a bug found). Never: code copied from the patterns catalogue,
wiring, HTML output, texts and translations, getters.

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic, security | `OrderImportTest` |
| 2 | none (settings field, checked by browser QA) | |

test-engineer: yes / no (reason). Yes only when there is `logic` worth an independent check: an
external API sync, money, stock, the order flow, payments. No: the implementer writes the tests
above, after the code, or the table has none.

## Acceptance criteria
- [ ] Each line is checked: by a test when it is one of the four kinds (table above), otherwise by
      browser QA or the manual QA checklist.

## Tasks
Numbered implementation steps in the order they are built. Each one lists the requirements it
covers, the files it touches and the test classes of the "Tests" table by name (e.g.
`OrderImportTest`), or "no tests" when the table says none. One task is one implementer run of about 300 lines of code at most.

## WooCommerce compatibility
<!-- Only for plugins related to WooCommerce. -->
- HPOS: required. Which features touch orders and how they work with both storage modes
  (wordpress-plugin.md → HPOS).
- Block checkout: yes (simple, done here) / no (reason, estimate, the human's decision). The
  `cart_checkout_blocks` declaration follows.

## Performance budget
Target scale (products, variations, terms, attribute values, orders per day), the most expensive
operation and its cost (queries per batch, memory and time per job, API calls per item, total time
of a full sync). Memory as the growth over the boot of the same process (performance.md → Jobs,
memory, time), never as an absolute number. "Not applicable" only with a reason.

## Security notes
Which endpoints, forms and webhooks are added, who can reach them, which secrets.

## AI abilities (MCP)
The common abilities of pattern DCP-020 that apply to the plugin (`get-status` and
`get-last-errors` always, the settings ones when it has settings) keep their contract. Here:
the new checks of `get-status` and areas of `get-last-errors`, the new entries of the settings
registry (with `secret` and whether an assistant may change them, `agent`), and the custom
abilities of this feature: per ability its name, what it reads or changes, input, output,
capability, access level (`read` or `read_changes`), and for writes the preview. At least one way
to read the state of the feature, through a common or a custom ability. "None" only with a reason.

## Browser check
Which screens and actions the browser-qa agent checks on the local site after the implementation,
and what must be visible. "Not needed" when the change has no screen. Preconditions the human
sets first (an AI access level above the site's current one, `off` after install: no agent raises
it; a dummy webhook secret or a mock); steps that lower the level come last. Without test
credentials for a service: outgoing calls are in the tests (fixtures), an incoming webhook is one
crafted, signed request to the local site's route, written in the step.

## Open questions

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor
writes them, a human decides: fix now, new task, or reject. The requirements above never change
because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When
one is fixed or rejected, its line is removed and its ID is never used again: the `Next:` line
only goes up.

Next: [F-UP-NNN-01]
<!-- - [F-UP-NNN-01] MINOR, code-reviewer, `includes/class-x.php:42`: what, and why it can wait -->
