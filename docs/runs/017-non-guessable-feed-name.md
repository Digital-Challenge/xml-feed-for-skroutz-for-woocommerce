# Run report: spec 017 Non-guessable feed file name
Date: 2026-12-08 · Size: M · Branch: feature/017-non-guessable-feed-name · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (one spec), browser QA = yes, in Theo's own Chrome (Claude in Chrome), hours estimated then = not given

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 2 | 5457 | 215 | 360k | 27.91 |
| docs-writer | 2 | 8 | 34 | 145k | 1.14 |
| test-engineer | 1 | 3 | 8 | 75k | 0.51 |
| security-reviewer | 2 | 10 | 46 | 161k | 2.73 |
| code-reviewer | 2 | 10 | 54 | 141k | 2.72 |
| architect | 1 | 71 | 131 | 363k | 13.50 |
| performance-reviewer | 2 | 21 | 29 | 96k | 2.62 |
| browser-qa | 1 | 4 | 31 | 231k | 1.35 |
| implementer | 5 | 24 | 114 | 116k | 2.54 |
| **total** | 16 agent runs, 2 sessions | 5609 | | | **55.01** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length, not working time.

## Flow
- Tasks in the spec: 4 · implementer runs: 5 (fixes among them: 1) · test-engineer runs: 1
- Questions from the test-engineer: 1 (which `$wpdb` reader `generation_running()` uses) · acceptance tests the implementer changed: 1 (`FeedFolderTest`'s fake `$wpdb` gained `esc_like()`; no assertion changed)
- Returns from the quality gate: 0
- Spec performance review: BLOCK (a full copy of the feed in the opt-in request, 24–30 s at the target; no cleanup of stale temp files), then PASS after one architect revision (hard links, `remove_stale_temp_files()`)
- Review round 1: code PASS, security PASS, performance PASS
- Round 2: not needed · delta re-check of the follow-up fixes Theo chose (F-UP-017-01 to 04, 06): code PASS, security PASS · Blockers: 0 · Follow-ups: 9 written, 5 fixed in this PR, 4 waiting (05, 07, 08, 09)
- Browser QA: PASS, steps 8/8 and the AI steps of the acceptance criteria; 2 NEEDS HUMAN (`update-setting private_file_name ""` previewed instead of `dc_value_rejected`, fixed as F-UP-017-02; the native confirm dialog was stubbed, left for manual QA), fix needed: no
- Docs writer: ran twice (guides, then the follow-up fixes), spec/code differences found: 0
- Human interventions beyond the spec approval: 2 (approval with remarks: 16 characters instead of 32, clearer URL-change texts, a last confirm before "Remove the old URL", correct guides; the choice of follow-ups to fix now)
- Usage-limit messages: 0

## What slowed us down
- The first draft copied the whole feed (600–850 MB) inside the opt-in request; the spec's performance review blocked it and the architect revised the spec once (hard links).
- The architect run took 71 minutes and $13.50 and the spec grew to 450 lines (limit about 300): the largest single cost.
- An acceptance criterion (`update-setting private_file_name ""` → `dc_value_rejected`) had no test and both reviewers passed R1–R22; only browser-qa saw it, as NEEDS HUMAN. The ability calls the sanitizer without `$option`, unlike the form.

## Suggestion for the dc-dev-team plugin
- When a spec's acceptance criteria call an ability on a setting with a custom sanitizer, the Tests section should name a `logic` test of that sanitizer as the ability calls it (no `$option`), not only as the form does.
- browser-qa should report an approved acceptance criterion that the code does not meet as FAIL, not NEEDS HUMAN; NEEDS HUMAN is for steps only a person can do.
- The implementer could run the WP-CLI acceptance criteria of its task before review (here the 600 MB and no-`link()` checks waited for the fix run).

## What the human found in their own testing (filled in later)
- 
