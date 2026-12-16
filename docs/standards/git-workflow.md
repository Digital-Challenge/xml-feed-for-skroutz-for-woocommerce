# Git & GitHub workflow (Digital Challenge)

Applies to every repo in `github.com/Digital-Challenge`, humans and agents alike.

## Repos

- New plugin repos are created in the org, **private**, slug starting with `dc-`, words joined
  with dashes (`dc-custom-admin`, not `dc_custom_admin`). The slug is also the plugin folder,
  the base file name and the text domain, so choose it once.
- Two long-lived branches (pattern DCP-023), both named in AGENTS.md:
  - `dev`, the **work branch** and the GitHub default branch: every branch starts from it and every
    PR goes to it. Below, "`<base>`" means `dev`.
  - The **release branch**: `main`, or `master` in the repos that have it (dc-custom-admin,
    dc-timologia, dc-rma-request, dc-eurobank-payment-gateway, bridge-4-erp). It holds what is
    released or about to be: only the owner merges `dev` into it. Below, "`<release>`".
  - A repo not yet on DCP-023 has no `dev`: there `<base>` is its release branch until
    `/dc-dev-team:repo-update` moves it.
- Required root files: `.gitignore`,
  `.editorconfig`, `.aiignore`, `.distignore`, `LICENSE.txt` (GPLv2), `README.txt`, `index.php`,
  `AGENTS.md`, `CLAUDE.md`,
  `.github/workflows/release.yml` (calls `Digital-Challenge/dc-plugin-release-workflows`),
  `.github/pull_request_template.md`.
- Repo secrets `UPDATES_FTP_HOST`, `UPDATES_FTP_USER`, `UPDATES_FTP_PASS` are set by Theo/a human
  in GitHub settings. Agents never see or set them.

## Branches

- Always branch from a freshly pulled `<base>`:
  `git switch <base> && git pull --ff-only && git switch -c <type>/<NNN>-<short-name>`
- `<type>`: `feature`, `fix`, `chore`, `docs`, `hotfix`. A hotfix (only with a human's go) is the
  one branch that starts from `<release>`: its PR goes to `<release>`, and after the release the
  owner merges `<release>` back into `dev` (merge commit), so the next release keeps the fix.
- `<NNN>`: the number of the spec in `docs/specs/` (e.g. `feature/004-order-pull`). Work without
  a spec file (a size S change, a chore) has no number: `<type>/<short-name>`, e.g.
  `fix/feed-price-rounding`.
- The ClickUp task id (`CU-xxxx`), when there is one, goes in the PR body (`ClickUp: CU-xxxx`),
  not in the branch name: the ClickUp GitHub integration links the PR to the task from there.
- One task per branch. Rebase on `<base>` before opening the PR if it moved
  (`git fetch origin && git rebase origin/<base>`); never rebase a branch someone else pushed to.

## Commits

- Conventional Commits: `feat: pull Trendyol orders every 10 minutes`,
  `fix: verify nonce on manual feed generation`. Imperative, English, ≤ 72 chars subject.
  Types: `feat`, `fix`, `chore`, `docs`, `test`, `refactor`, `perf`. Not `minor`, not the
  changelog text, not Greek. (Today only dc-shopflix-sc does this; it is the rule from now on.)
- The squash-merge title follows the same format, since it is what lands on `<base>`.
- Commit when a step works, not at the end of the day. No "wip" commits on PR branches.
- Never commit dev tools in `vendor/` (it holds runtime packages only, wordpress-plugin.md → Dependencies), `dist/`, `.env*`, logs, IDE folders, client data or credentials.

## Pull Requests

- Open with `gh pr create --base <base> --fill` then edit the body from the template.
- The PR body links the spec and the ClickUp task, lists what changed, the gate results, the
  code-reviewer and security-reviewer verdicts and the manual QA steps.
- Draft PR while work is ongoing (`gh pr create --draft`), ready for review when gates are green.
- Review: code-reviewer + security-reviewer agents, then a human reviewer (Thodoris or Stefanos
  for code, PM for scope). The human merges into `dev` with **Squash and merge**, except in the
  one case below (Agent merge).
- `dev` → `<release>`: only the owner opens and merges it, with **Create a merge commit**, never
  squash. A squash gives `<release>` a commit that `dev` does not have, so the next `dev` →
  `<release>` PR shows old changes again and conflicts.
- Every verdict comment carries one machine-readable line per reviewer, for the exact head
  commit it reviewed:
  `<!-- dc-verdict reviewer=code-reviewer verdict=PASS sha=<full head sha> -->` (same for
  `security-reviewer`, and for `performance-reviewer` when it ran). A new commit makes old
  verdicts void.
- performance-reviewer: runs on the spec before human approval when the spec touches bulk
  data, scheduled jobs, external API paging or save hooks, and on the code when the spec has a
  "Performance budget".

## Reviews (decided, from the cost review of dc-trndyl-sync and dc-temu-sync)

- At most **2 review rounds** per PR. Round 1 reviews the whole branch. Round 2 exists only if
  round 1 had a BLOCK: only the reviewer that blocked runs again, and it reads only the commits
  since its round 1 verdict and checks its own blockers. A BLOCK in round 2 goes to a human.
- One exception after a PASS: when browser QA failed and the implementer fixed it (no review
  BLOCK), code-reviewer and security-reviewer re-check only that fix, in delta mode, so every line
  of code is reviewed. A BLOCK there goes to a human; it is not a third round.
- A PASS ends the reviews, whatever else the report lists. Findings that do not block (major,
  medium, minor, low) are written to the spec's "Follow-ups" and to the PR body, each with its ID
  (`[F-UP-004-01]`, spec template → Follow-ups), so a human can name it exactly. A human
  decides: fix now, new task, or reject; a fixed or rejected one is removed, its ID never reused. Agents do not start a round to clear them.
- Review findings never become new numbered requirements in the spec. A fix after a BLOCK is
  done by the implementer, who writes the regression test together with the fix.
- A verdict stays valid when the only commits after it change `docs/qa/`, `docs/specs/`, `docs/runs/`, `docs/decisions.md`, the three guides (`docs/user-guide.md`, `docs/support-agent.md`, `docs/developer.md`), `docs/images/` or `README.txt` (QA checklist,
  follow-ups, run report, decisions, documentation, changelog). Any other commit makes it void.
  The same list lets qa-release and the merge gate trust an earlier green run of the gates.
- The human QA on the local or staging site starts after round 1, not after the last round:
  real data finds what reviews cannot.

## Agent merge (decided)

An agent may merge a PR only through `hooks/scripts/merge-gate.sh <pr>` of the dc-dev-team
plugin; a direct `gh pr merge` stays blocked. The script merges (squash, delete branch,
`--match-head-commit`) only when ALL hold, otherwise it answers "HUMAN MERGE NEEDED" and a
human merges:
- title `fix:`, `docs:` or `chore:` (not `chore(release)`, not breaking), fewer than 100 changed
  lines;
- no sensitive files: payments/gateways, licensing and `update-checker.php`, `dc-update/`, `lib/`,
  `includes/shared/`, AI access and abilities (`*agent-access*`, `*abilit*`, the change log),
  `uninstall.php`, activator/deactivator/migrations, `.github/`, `.claude/`, `.junie/`,
  `AGENTS.md`, `CLAUDE.md`, `docs/standards/`, `.distignore`, `tests/bootstrap.php`, composer and
  gate configs (`.phpcs*`, `phpstan*`, `phpunit*`);
- no sensitive code added in PHP/JS: schema changes, capabilities/roles, REST routes,
  `wp_ajax_nopriv_`, auth, user creation/deletion, `delete_option`, raw `$wpdb->query/delete`,
  `unserialize`, `eval`, shell calls;
- code-reviewer AND security-reviewer PASS on the current head commit, or on an earlier commit
  when everything committed after it is only `docs/qa/`, `docs/specs/`, `docs/runs/`, `docs/decisions.md`, the three guides (`docs/user-guide.md`, `docs/support-agent.md`, `docs/developer.md`), `docs/images/` or `README.txt`; if a
  performance-reviewer verdict exists on the PR, the same holds for it;
- gates green: re-run by the script, unless the quality gate recorded a full green run on the head
  commit or on an earlier one with only the paths above changed after it (`dc-gate-green` in the
  git folder)
  (security sniffs, PHPStan, PHPUnit), PR open, not draft,
  mergeable, against `<base>`: `dev`, never `<release>`, in a repo on DCP-023 (in a repo not yet
  on it `<base>` is still the release branch); changed specs are `Status: approved (...)`.
Merging never releases: version bump and "Release plugin" remain human.
- After merge: delete the branch. Release (version bump + "Release plugin" action) is a separate
  human decision.

## Releases

- A release is one commit on a `chore/release-<version>` branch from `dev`, through a PR into
  `dev` like any change: bump the three version places (header `Version:`, `<PREFIX>_VERSION`
  constant, README.txt `Version:`, or `Stable tag:` in a wordpress.org plugin), turn the changelog
  heading into `= <version> [YYYY-MM-DD] =`, update "Tested up to" / "WC tested up to". Commit
  message: `chore(release): <version>`.
- Then the owner merges `dev` into `<release>` (PR `dev` → `<release>`, merge commit) and runs the
  "Release plugin" action from `<release>` with the same version. It must match the `Version:`
  header; started from any other branch the action stops (pattern DCP-006).
- A hotfix release ships from `<release>` without what waits in `dev`: the `chore(release)` commit
  goes on the hotfix branch itself (or on a branch from `<release>`), its PR goes to `<release>`,
  the owner merges it and runs "Release plugin", then merges `<release>` back into `dev` (merge
  commit). An agent opens a hotfix PR only when a human asked for the hotfix; merging it is
  always the owner's.

## Protection

GitHub Free does not offer branch protection for private repos, so `dev` and `<release>` are protected on the
client side: the dc-dev-team plugin hooks block commits on `dev`, `main` and `master`, pushes to them, force
pushes, destructive resets/cleans, `gh pr merge` (except via merge-gate), approvals, releases and
workflow runs (also through `gh api`), and the GitHub MCP tools that merge, approve, push or change
files and repos (creating and updating a PR and commenting stay open). If the org moves to GitHub Team, add a ruleset
requiring PRs and one approval on `dev` and `<release>`, so the rule holds for humans too.
