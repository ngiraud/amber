---
paths:
  - 'app/Models/**'
  - 'database/**'
---

# Models and migrations

## Never edit a released migration
The app is installed on users' machines, and their database is migrated when they update. A migration that is in a tagged release (`git tag --contains <commit>`) is frozen: write a new one. It must keep existing data, and run on SQLite, which cannot change everything about a table in place. The same goes for `database/settings/`.

## Model conventions
- No `$fillable`, `$guarded` or `$casts`: models are unguarded, and casts go in `casts()`.
- Primary keys are ULIDs, through `HasUlids`.
- Scopes are protected methods with the `#[Scope]` attribute.
- Relations declare their generics: `@return BelongsTo<Project, $this>`.
- A new model comes with its factory. Give the factory a state for each meaningful situation.

## Money is stored in cents
`projects.hourly_rate` and `projects.daily_rate` are integers in the database, and accessors expose them in euros. Raw SQL (`selectRaw`, `DB::table()`) bypasses the accessor and returns cents.

`activity_reports.total_amount_ht` is an exception to know about: `GenerateActivityReportJob` already gives cents to the accessor, which multiplies them again. The attribute therefore reads in **cents**, and the pages and the PDF divide it by 100. Change all of them together, with a data migration, or none.

## Durations are stored in minutes
A session stores its actual duration (`duration_minutes`) and the rounded one (`rounded_minutes`). Say which one a figure uses, and never mix them in a total.
