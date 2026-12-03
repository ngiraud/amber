# Architecture

Product context, vocabulary and past decisions are in `.ai/context.md`. Read it before designing a feature.

Code is organized by layer, then by domain (`Activity`, `ActivityReport`, `Client`, `Project`, `Session`, `Settings`...):

| Layer | Role |
| --- | --- |
| `app/Actions/<Domain>/` | All business logic, one operation per class |
| `app/Data/` | Plain readonly DTOs passed between layers |
| `app/ViewModels/` | Read side: the queries and figures a page needs, as Inertia props |
| `app/Services/` | Integrations and long-lived objects: activity sources, menu bar, file watcher |
| `app/Settings/` | User settings, through `spatie/laravel-settings` |
| `app/Support/` | Small helpers without business logic, such as `LocalDate` |

## Actions

- An action extends `App\Actions\Action` and exposes `handle()`. Name it verb + singular noun: `CreateClient`, `LogPastSession`.
- Inject actions, in controllers as in other actions. `Action::make()` is for tests and for places without injection, such as an enum.
- Take a DTO rather than an array as soon as there are several related values.
- Reuse the existing action instead of writing to its model directly. A session is always created through `CreateSession`, which computes its day, its duration and its rounding.
- Wrap several dependent writes in `DB::transaction()`.

## Performance

`activity:scan` runs every minute and `sessions:reconstruct` every five, on the user's laptop, next to their own work:

- Never query inside a loop over events, sessions or days. Load once, then group.
- Compute totals in SQL, not by loading models to add them up.
- `activity_events` grows without limit: bound every query on it by date, and paginate lists with a cursor.
- Lazy loading throws (`Model::shouldBeStrict()`): eager load what the resource reads.
