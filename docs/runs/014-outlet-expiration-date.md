# Run report: spec 014 Outlet and Expiration Date
Date: 2026-12-05 · Size: M · Branch: feature/014-outlet-expiration-date · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (the order 013 → 014 → 016 → 015 is sequential), browser QA = yes, in Theo's own Chrome, hours estimated then = not recorded

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 1 | 419 | 104 | 328k | 13.55 |
| docs-writer | 2 | 5 | 31 | 153k | 1.15 |
| security-reviewer | 3 | 5 | 39 | 124k | 2.05 |
| test-engineer | 1 | 3 | 12 | 94k | 0.56 |
| code-reviewer | 4 | 10 | 66 | 204k | 4.06 |
| architect | 1 | 66 | 152 | 363k | 14.04 |
| performance-reviewer | 2 | 49 | 48 | 188k | 5.70 |
| qa-release | 1 | 1 | 7 | 44k | 0.18 |
| browser-qa | 1 | 10 | 50 | 268k | 2.00 |
| implementer | 8 | 204 | 255 | 183k | 7.92 |
| **total** | 23 agent runs, 1 sessions | 771 | | | **51.21** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length, not working time.

## Flow
- Tasks in the spec: 5 · implementer runs: 8 (fixes among them: 3) · test-engineer runs: 1
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0. The test helper `get_tag_ids()`, added in task 1, had the wrong signature and made `ProductChecksTest` fatal; task 2 fixed it. In the fix round, `ProductFieldAbilitiesTest` (task 5) moved from message texts to error codes.
- Returns from the quality gate: 0
- Spec performance review: BLOCK once, then PASS after one revision. A delta after Theo added the write ability at approval: PASS with one minor, which the supervisor fixed in the spec.
- Review round 1: code PASS, security PASS, performance PASS
- Round 2: not needed. The in-place fixes of 6 non-blocking findings (Theo's standing rule) were re-checked in delta by code and security: PASS, PASS. After Theo removed the log: delta by code (twice) and security, PASS · Blockers: 0 · Follow-ups: 1 (F-UP-014-01 removed with the log)
- Browser QA: PASS, steps 7/7 plus 4 ability acceptance items, fix needed: no
- Docs writer: ran twice (the second run removed the log from the guides), spec/code differences found: 0
- Human interventions beyond the spec approval: 1 (after the review, Theo removed the product field log and `list-product-field-changes`, which he had approved in open question 11)
- Usage-limit messages: 0

## What slowed us down
- Task 2's cost check, about 3 hours of the implementer's time. Most of it was waiting for background jobs: building the 1,000 × 10 fixtures and three full runs each on base and branch for two fixtures. The interim hand-back while it waited, then a context compaction, lost the final numbers, so a message had to ask for them again.
- The spec took one architect run of 66 minutes ($14). It included a performance BLOCK and a second delta after the write ability was added at approval.
- The storefront query count came out as 138 in task 2 and 92 in task 3, because the two tasks counted with different methods.
- Open question 11 (an own log for product writes) was approved with a one-word "yes" in a list of 11 answers, then removed after the review. That cost a spec edit, two implementer runs, a docs run and three delta reviews.

## Suggestion for the dc-dev-team plugin
- Measure a spec's cost once, after the last task: a "cost check" step before review, not inside an implementer task, with fixtures reused between specs of the same repo.
- Name one exact command for each number in the spec's performance budget (for example the storefront query count), so that two runs measure the same thing.
- Tell implementers to send their single hand-back only when their background jobs have ended, never an interim one.
- When an open question adds a new stored thing (an option, a log, an ability), the approval summary should say in one line what it stores and where it shows, so that the human decides it knowingly.

## What the human found in their own testing (filled in later)
- 
