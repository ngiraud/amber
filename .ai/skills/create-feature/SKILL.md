---
name: create-feature
description: Prepares a new feature by scoping it, creating its branch, and writing an approved plan to .ai/plans/. Use when the user starts a feature with /create-feature.
disable-model-invocation: true
---

# Create a feature

The result is an approved plan in `.ai/plans/<slug>.md`, on the right branch. No feature code is written here.

## 1. Scope

Start from what the user gave with the command: an idea, notes or an issue. If there is nothing, ask what the feature is.

Then settle, in a single `AskUserQuestion` call, only what the command did not say:

- the **slug**, in kebab-case, with your suggestion first
- **where to work**: a new branch from `main` (the default), or the current branch

For a new branch, run `git fetch origin`, then `git checkout --no-track -b feature/<slug> origin/main`. Ask first if the working tree is not clean.

## 2. Plan

Enter plan mode. Read `.ai/context.md`, the rules in `.ai/rules/` that match the files in scope, and the closest existing feature. Use `database-schema` for the current schema.

Ask about anything that would change the design. Decide the rest yourself and say so in the plan.

The plan holds:

- **Context and goal**: what is wanted and why, including the decisions the user made
- **Approach**: the files to create or change, and the existing code to reuse
- **Existing data**: what happens to the data of installed apps, if the schema changes
- **Edge cases**: lost or double-counted time first, then running sessions, midnight and timezones
- **Verification**: the behaviours that the tests must prove

Once approved, save it to `.ai/plans/<slug>.md`.

## 3. Hand off

Give the plan's path and suggest running `/implement-feature` in a fresh session: the plan carries the context.
