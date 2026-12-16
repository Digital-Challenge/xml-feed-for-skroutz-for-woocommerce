@AGENTS.md

# Claude Code

The rules of this repo are in `AGENTS.md` (imported above) and are shared with every agent,
Junie included. Repo rules, repo-specific notes and deviations go there, never here. This file
holds only what applies to Claude Code alone.

- Work runs through the dc-dev-team plugin: `/dc-dev-team:feature` for every change,
  `/dc-dev-team:review`, `/dc-dev-team:ship`, `/dc-dev-team:repo-update`. Its hooks and quality
  gates apply in this repo.
- Start Claude Code in this folder (the repo root), never at the root of the WordPress install.
