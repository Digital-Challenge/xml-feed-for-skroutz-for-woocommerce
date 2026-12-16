# Run report: spec 022 One brand table, attribute labels and shared setting fields
Date: 2026-12-15 · Size: M (part 4 of 5 of an L) · Branch: chore/022-shared-fields · dc-dev-team version: 1.4.2
Kickoff: parallel specs = one at a time (decided for 019 to 023), browser QA = no, hours estimated then = 5

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 1 | 32 | 35 | 251k | 3.58 |
| docs-writer | 1 | 0 | 5 | 35k | 0.12 |
| code-reviewer | 1 | 2 | 14 | 76k | 0.72 |
| security-reviewer | 1 | 2 | 13 | 57k | 0.55 |
| architect | 1 | 10 | 41 | 209k | 3.16 |
| performance-reviewer | 1 | 2 | 11 | 55k | 0.52 |
| implementer | 3 | 5 | 34 | 65k | 0.81 |
| **total** | 8 agent runs, 1 sessions | 53 | | | **9.45** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length, not working time.
(qa-release not included: it runs after this report.)

## Flow
- Tasks in the spec: 3 · implementer runs: 4 (fixes among them: 1) · test-engineer runs: 0
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 1 (`ValueSourceTest:171`, the spec named it: it asserted which field the code asks `wc_get_object_terms()` for)
- Returns from the quality gate: 0
- Scale: catalog · Performance review: spec PASS (1 trivial budget note, applied at approval), code did not run (no limits set)
- Review round 1: code PASS, security PASS
- Round 2: not needed · Blockers: 0 · Trivial fixed: 1 (F-UP-022-01, on Theo's request, f3b14ea; delta code PASS, security PASS) · Follow-ups: 0
- Browser QA: did not run (Theo's kickoff decision for 019 to 023); steps go to the manual QA list
- Docs writer: ran, spec/code differences found: 1 (a private `attribute_choices()` memo besides the two renderers, named in developer.md)
- Feed scenario suite: 115 passed / 0 failed, exit 0, at merge base 57dc366 and head 5be17a0 (main checkout detached with Theo's consent, switched back)
- Human interventions beyond the spec approval: 2 (consent to detach the main checkout for the suite; «φτιάξε τα trivial»)
- Usage-limit messages: 0

## What slowed us down
- none

## Suggestion for the dc-dev-team plugin
- The architect left public names it deleted (`prepare_attributes_list()`, `BRAND_TAXONOMIES`) as a requirement, not an open question; on a wordpress.org plugin a deleted public method or constant should always be an open question.

## What the human found in their own testing (filled in later)
- 
