---
name: implement-feature
description: Implements a feature from its approved plan in .ai/plans/, with its tests, ready for the user to review. Use when the user asks to implement or resume a planned feature.
---

# Implement a feature

The plan is `.ai/plans/<slug>.md`, where the current branch is `feature/<slug>`. If there is none, ask whether to proceed without a plan or to run `/create-feature` first.

Implement the whole plan with its tests, without stopping between steps. Model new code and tests on the closest sibling in the same domain, and read the rules in `.ai/rules/` that match each file before writing it.

Work from the inside out: migration and model, actions with their tests, HTTP layer, then `php artisan wayfinder:generate` and the interface, with its translations in the three languages.

Stop and ask only if the plan turns out to be wrong in a way that changes its design or scope. For a smaller deviation, choose, carry on, and update the plan so that it stays true.

## Ready for review when

- Every behaviour listed in the plan has a test.
- The affected tests and `composer test:types` pass.
- A changed page was rendered without a console error, if a browser is available. Otherwise, say that it was not.

Leave the full suite, the simplification pass and the changelog to `/complete-feature`: the user may still ask for changes.

## Hand off

Report what was built, any deviation from the plan, and what is worth checking by hand with `composer native:dev`. Do not commit. The user reviews, asks for changes if needed, then runs `/complete-feature`.
