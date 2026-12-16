# Run report: spec 018 Feed scenario tests on the local WooCommerce
Date: 2026-12-14 · Size: M · Branch: feature/018-feed-scenario-tests · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (one spec), browser QA = not asked (no screen), hours estimated then = 5

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 2 | 479 | 214 | 397k | 26.43 |
| docs-writer | 3 | 2 | 28 | 47k | 0.52 |
| security-reviewer | 4 | 7 | 49 | 54k | 1.85 |
| code-reviewer | 6 | 17 | 102 | 128k | 4.42 |
| architect | 1 | 14 | 37 | 211k | 3.45 |
| performance-reviewer | 2 | 2 | 13 | 66k | 0.79 |
| qa-release | 2 | 5 | 16 | 35k | 0.32 |
| implementer | 11 | 203 | 490 | 325k | 14.56 |
| **total** | 29 agent runs, 2 sessions | 730 | | | **52.34** |

Totals include Task 6 and Task 7. Supervisor minutes are session length, not working time. The independent review session Theo ran himself is not in this table.

## Flow
- Tasks in the spec: 6 (5 + Task 1b added at the checkpoint) · implementer runs: 7 (fixes among them: 1) · test-engineer runs: 0
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0
- Returns from the quality gate: 0
- Review round 1: code BLOCK, security PASS, performance PASS
- Round 2: code-reviewer delta, PASS · Blockers: 1 · Follow-ups: 5 from review (F-UP-018-07..11) + 4 pinned suite behaviours (03..06)
- Browser QA: did not run (no screen)
- Docs writer: ran, spec/code differences found: 0 (the developer.md pinned list missed F-UP-018-05, fixed)
- Human interventions beyond the spec approval: 2 (checkpoint decisions R25–R27: fix F-UP-018-01/02 now, measurements at ≤ 500 products; "let the 3000-product seed run")
- Usage-limit messages: 0

## Task 6 (added by Theo after the PR was ready)
- Follow-ups fixed in the same PR: F-UP-018-05, -06, -07, -09, -10 (R28–R34); F-UP-018-03 accepted, -11 closed.
- Implementer runs: 4 (Task 6, R29 basis change, review fix, R34 fix) · reviews: code 3 (BLOCK, BLOCK, PASS), security 2 (PASS, PASS)
- Human interventions: 2 (which follow-ups to fix; approval of the round-2 BLOCK fix)
- Blockers found by review that the suite missed: R29 applied to the wrong groups (scenario covered only colour-only); doubled entities in term names (no fixture had `&` in a term name).

## Task 7 (after an independent review Theo ran in a fresh session)
- The independent review ran 30 mutations: 27 caught, 3 survived (M20 category tie, M22 negative stock, M26 two VAT rates); it found one real old bug the suite passed (`&amp;` in CDATA names) and a dangerous exit-3 message (advice to restore a morning backup after a wp-admin heartbeat).
- Implementer runs: 2 (Task 7; second scenarios once the mutation descriptions were sent) · reviews: code 1 (PASS, delta), security 1 (PASS, delta), performance did not run (production change is one decode call and one regex per description) · docs-writer 1.
- Suite: 90 → 113 scenarios, exit 0, 38 s. M13's second scenario skipped (Theo: shipping threshold out of scope). Follow-ups from review: F-UP-018-13..17; new pinned F-UP-018-12.
- Human interventions: 2 (which review findings to act on; shortcodes removed, simple sizes kept).
- After the reviews: F-UP-018-13 and -14 fixed (1 implementer run, FAIL-before shown for both); the runner kept refusing an idle site on the Action Scheduler async-request lock (its value was also misread as the time taken, F-UP-018-16), so Theo had that check dropped. Suite 114 scenarios, exit 0, 41.5 s; composer test 580.

## What slowed us down
- R1 measurement: seeding 3000 variable products × 5 took ~0.2–0.4 products/s on the local site; two attempts were killed after ~70 min, settled on 800 products (Theo accepted). The spec asked 3000 without a timing check.
- wp-cron on WordPress 7.2 writes on `shutdown` and through a loopback request, which made the suite's final DB check fail intermittently until the runner waited for and suppressed cron.
- Task 7 fixes: the runner's Action Scheduler lock check refused the idle site again and again (about an hour of waiting) until Theo had it dropped; the claim check is the real signal.
- The R26 fix passed the suite in Task 1b only because the test profile had two size attributes; the code-reviewer caught the one-size case.

## Suggestion for the dc-dev-team plugin
- An independent review with mutation testing in a fresh session found what three rounds of in-flow review missed (an old encoding bug, a dangerous recovery message); worth a standard step for `logic` suites before the PR is ready.
- Fixes of output encoding need fixtures created the way WordPress stores data (terms escaped by `pre_term_name`), not raw strings with kses removed.
- When a spec asks a seeded-catalogue measurement, the architect should state a size the local site can seed in ≤ 10 minutes (measure one batch first), not a production-like size.
- For fixes of output (links, encodings), the brief should require a scenario per setting variant that changes the code path (e.g. one vs several configured attributes), not just the profile's default.

## What the human found in their own testing (filled in later)
- 
