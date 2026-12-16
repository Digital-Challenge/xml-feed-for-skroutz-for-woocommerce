# Run report: spec 016 Specifications in the feed
Date: 2026-12-06 · Size: M · Branch: feature/016-specifications · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (the order 013 → 014 → 016 → 015 is sequential), browser QA = yes, in Theo's own Chrome, hours estimated then = not recorded

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 1 | 1406 | 90 | 322k | 13.96 |
| docs-writer | 3 | 5 | 37 | 148k | 1.20 |
| test-engineer | 1 | 2 | 5 | 72k | 0.36 |
| security-reviewer | 3 | 7 | 47 | 96k | 2.07 |
| code-reviewer | 3 | 11 | 65 | 149k | 3.45 |
| architect | 1 | 1039 | 124 | 365k | 11.50 |
| performance-reviewer | 2 | 18 | 34 | 160k | 4.07 |
| qa-release | 1 | 5 | 11 | 52k | 0.26 |
| browser-qa | 1 | 5 | 55 | 218k | 1.75 |
| implementer | 6 | 102 | 156 | 95k | 2.93 |
| **total** | 21 agent runs, 1 sessions | 2600 | | | **41.54** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length, not working time; the
architect's minutes include the time the spec waited for Theo's answers (the architect was resumed twice: after the
performance BLOCK and to record the answers). The log counts resumed agents as one run (docs-writer ran twice,
performance-reviewer three times).

## Flow
- Tasks in the spec: 5 · implementer runs: 4 (tasks 4 and 5 in one run; fixes among them: 0) · test-engineer runs: 1
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0 (one test kept as written: it expects
  `for_group()` to drop unchosen keys, out of the letter of requirement 7; follow-up F-UP-016-02)
- Returns from the quality gate: 0
- Spec performance review: BLOCK (budget only for K = 5 with no cap on K), then PASS after one revision (cap of 10, task 4 in
  scope, cost check measured before task 4)
- Review round 1: code PASS, security PASS, performance PASS
- Round 2: not needed · Blockers: 0 · Follow-ups: 4, all fixed in this PR at Theo's request (one implementer run, delta
  review code PASS and security PASS at 4fb6b1d; performance not re-run: the normal path keeps one cleaning pass per value),
  which left 3 new ones (F-UP-016-05 to 07), also fixed at Theo's request (one implementer run, delta review code PASS
  and security PASS at 2b42669, then a whitespace-only commit). Open follow-ups: 0
- Browser QA: PASS, steps 5/5, fix needed: no
- Docs writer: ran (four times: guides, then counts and what `explain-product` shows, then each batch of follow-up fixes), spec/code differences found: 2
  (registry description shorter than the spec; `explain-product` returns warnings, not the node)
- Human interventions beyond the spec approval: 2 (open question 2 changed: the label as it is, no translation handling;
  after the PR was ready, Theo asked to fix the four follow-ups in this PR and for invalid characters to be dropped so the
  feed still builds)
- Usage-limit messages: 0

## What slowed us down
- Task 5's fixture (`many-products.php create 1000 variable 10 fields`) took 45 minutes of a 87-minute implementer run.
- The spec's first performance budget counted only K = 5 specs per entry with no cap on K: one extra architect and
  reviewer round before Theo could be asked.
- The guides' option counts were already stale from earlier specs; the docs-writer needed a second run to fix them.

## Suggestion for the dc-dev-team plugin
- The architect could state a bound for every per-entry multiplier (here: specs per entry) in the Performance budget, so
  the spec review does not have to find a missing cap.
- The docs-writer could derive counts (options, registry entries) from the code on every run instead of editing the
  previous number.

## What the human found in their own testing (filled in later)
- 
