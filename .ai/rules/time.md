---
paths:
  - 'app/Actions/Session/**'
  - 'app/Actions/Activity/**'
  - 'app/Actions/ActivityReport/**'
  - 'app/Data/**'
  - 'app/Support/**'
  - 'app/ViewModels/**'
  - 'app/Console/**'
  - 'app/Http/Requests/**'
  - 'routes/console.php'
---

# Time and sessions

## Instants are UTC, days are local
`started_at`, `ended_at` and `occurred_at` are UTC instants. A day (`sessions.date`) is a calendar day in the user's timezone, `config('app.display_timezone')`.

Go through `App\Support\LocalDate` to move from one to the other:

- today: `LocalDate::today()`, never `today()` nor `now()->toDateString()`
- the day of an instant: `LocalDate::fromInstant($startedAt)`
- the instants of a day: `[$start, $end] = LocalDate::bounds($date)`, then `whereBetween('occurred_at', [$start, $end])`

Times typed by the user are in the display timezone: parse them with it, then convert to UTC, as `SessionData::fromArray()` does.

## Never lose tracked time
- Sessions of one project do not overlap. Look for free time with `FindSessionGaps` instead of refusing or dropping an entry.
- Only auto sessions may be deleted or rebuilt by the app. Manual and running sessions are never altered by another operation.
- Handle a running session (`ended_at` null) in every query on sessions.
- Think of work that crosses midnight, and of the clock change.

Every change here needs a test on the time that remains, not only on the number of sessions.
