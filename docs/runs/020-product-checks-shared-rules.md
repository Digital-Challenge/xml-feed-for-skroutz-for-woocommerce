# Run report: spec 020 Product checks on the creator's own rules
Date: 2026-12-15 · Size: M (part 2 of 5 of an L) · Branch: chore/020-product-checks-shared-rules · dc-dev-team version: 1.4.2
Kickoff: parallel specs = one at a time, browser QA = no (both recorded for specs 019 to 023), hours estimated then = 5 per M spec

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| docs-writer | 1 | 1 | 7 | 41k | 0.15 |
| supervisor | 2 | 475 | 148 | 428k | 18.63 |
| security-reviewer | 1 | 1 | 8 | 54k | 0.45 |
| code-reviewer | 1 | 2 | 13 | 82k | 0.76 |
| architect | 1 | 9 | 38 | 184k | 2.76 |
| performance-reviewer | 2 | 2 | 19 | 69k | 1.02 |
| implementer | 3 | 7 | 41 | 66k | 0.78 |
| **total** | 9 agent runs, 2 sessions | 497 | | | **24.56** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length (it includes the wait for
Theo's approval), not working time; the supervisor row also counts the parent session that started this one.

## Flow
- Tasks in the spec: 3 · implementer runs: 5 (fixes among them: 2, F-UP-020-02 and F-UP-020-03 picked by Theo) · test-engineer runs: 0
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0
- Returns from the quality gate: 0
- Scale: catalog · Performance review: spec PASS (one trivial note, written into the spec), code PASS
- Review round 1: code PASS, security PASS
- Round 2: not needed · Blockers: 0 · Trivial fixed: 2 (F-UP-020-02 and F-UP-020-03, after Theo picked them; delta re-checks code PASS, security PASS on d4aeee8 and e24341b) · Follow-ups: 1 (F-UP-020-01, accepted as is by Theo)
- Browser QA: did not run (kickoff answer; no screen changes), steps 0/0, fix needed: no
- Docs writer: ran, spec/code differences found: 0
- Human interventions beyond the spec approval: 3 (Theo picked F-UP-020-02, then F-UP-020-03, to fix in this PR, and accepted F-UP-020-01 as is)
- Usage-limit messages: 0
- Feed scenario suite on the head (b315a30): 115 passed, 0 failed, exit 0; merge-base run is manual QA step 1

## What slowed us down
- Task 3: the spec's wrapper alone still left two product queries (`preview_products()` queried, then the build queried
  again); the implementer found it and added a parameter to a private method. The architect's interface check missed the
  second query inside `build_product_export_data()`.
- The task 3 implementer piped the suite output through `tail` and lost the exit code; the supervisor ran the suite again.

## Suggestion for the dc-dev-team plugin
- Implementer brief template for repos with a scenario suite: "capture the exit code (`; echo exit=$?`), never pipe it".
- Architect: when a spec counts queries ("runs once"), trace the callee chain to the query, not only the top method.

## What the human found in their own testing (filled in later)
- 
