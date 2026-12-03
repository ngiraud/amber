---
name: review-feature
description: Reviews the current branch against the project's own criteria with a fresh sub-agent, and reports the findings in the chat. Use when the user runs /review-feature or asks for a review of a feature before its pull request.
---

# Review a feature

The criteria are in `.ai/prompts/code-review.md`. Nothing is posted, changed or committed.

## 1. Scope

The range is `origin/main...HEAD`, after a `git fetch --quiet origin main`, plus the uncommitted changes, or the range the user gave. Leave out lock files, `CLAUDE.md` and `AGENTS.md`, which are generated. If nothing is left, say so and stop.

## 2. Review in a fresh sub-agent

Delegate to a `general-purpose` sub-agent, never inline: right after writing the code, your own context defends its choices. Running this skill is the user's request for that sub-agent. Above about 15 files, use one per group of related files, a class with its test.

Tell it to:

- follow `.ai/prompts/code-review.md`, starting with what it says to read
- read each changed file in full, then its hunks, and check callers when a finding depends on them
- quote the code of each finding with its `file:line`, and drop a finding it cannot quote

## 3. Report

Check each finding against the code yourself. Give them by severity (blocker, warning, nit), with the `file:line` and the concrete fix. If you disagree with one, keep it and say why. Then ask which ones to fix.
