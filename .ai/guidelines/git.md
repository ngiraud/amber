# Git

- The default branch is `main`. Feature branches are named `feature/<slug>`, in kebab-case.
- Commit only when asked. Running `/complete-feature` is that approval for its local commits.
- Always ask before pushing.
- Pull requests are squash-merged: update a branch by rebasing it, never by merging `main` into it.
- Never bypass a check to make a commit pass. Fix the cause.

## Commits

Conventional Commits in English: `<type>: <subject>`, for example `feat: suggest gaps when logging a past session`.

- The subject is imperative, lowercase, under 70 characters, without a trailing period.
- Add a body only to explain a why that the subject does not carry.
- One commit is one logical change, with its tests.
- `[skip ci]` is only for a change that touches neither the code nor its dependencies.
