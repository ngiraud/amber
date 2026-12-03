---
name: complete-feature
description: Finishes a feature the user has reviewed by committing it, simplifying it in a separate commit, validating it, then pushing and opening the GitHub pull request after a single approval. Use when the user runs /complete-feature.
disable-model-invocation: true
---

# Complete a feature

The user has reviewed the code and is happy with it. Running this command approves the local commits below. Nothing is pushed before the question in step 4.

## 1. Commit the reviewed work

- Add the change to `CHANGELOG.md` under `## [Unreleased]` (Added, Changed, Fixed, Removed), in plain language for what the user sees. Never create a version section: `php artisan release` does it.
- Update `README.md` where the change makes it wrong or incomplete.
- Delete `.ai/plans/<slug>.md`. If it holds a decision or a trap that the code does not show, move that to `.ai/context.md` or to a rule first. Remove the feature from the roadmap in `.ai/context.md`.
- Commit in the format given by the git guidelines, staging files by name. Leave out `.env`, credentials and unrelated changes.

## 2. Simplify, in its own commit

Skip this step for a change of a few lines.

Reread the files the branch changes compared to `main`, with the rules in `.ai/rules/` that match them. Reuse existing code where the feature duplicates it, remove what is not needed, and look for queries in loops. Leave behaviour and unrelated code untouched.

## 3. Validate

Run `composer test:all` and `npm run build` until they pass. Fix the cause of a failure, not the check. If a test that predates the feature fails, work out whether the code or the test is wrong before changing either.

Commit the simplification alone, as `refactor: simplify <what>`, so that the user can read or revert it on its own. A fix to the feature itself goes in a separate commit.

## 4. Ask once

Write the pull request in English, from everything the branch changes compared to `main`:

- **Title**: under 70 characters, in the Conventional Commits style. It becomes the squashed commit.
- **Description**: a `## Summary` of 2 to 4 bullets that says why as well as what. Add a `## Test plan` only for a manual check that CI cannot do.

Show the commits, the pull request, and what the simplification changed. Point out any fix made in step 3. Then ask a single question: push and open as ready, push and open as draft, drop the simplification first, or stop here.

On `main`, there is no pull request: report the commits and stop.

## 5. Ship

```bash
git push -u origin <branch>
gh pr create --base main --title "<title>" --body "<description>" [--draft]
```

Finish with the pull request's URL.
