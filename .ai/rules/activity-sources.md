---
paths:
  - 'app/Services/ActivitySources/**'
  - 'app/Data/ActivitySourceConfigs/**'
  - 'app/Enums/ActivityEventSourceType.php'
  - 'app/Settings/ActivitySourceSettings.php'
  - 'app/Console/Commands/stubs/**'
---

# Activity sources

## Scaffold a new source
`php artisan make:activity-source <Name>` creates the source, its config and its settings migration, then adds the enum case and the settings property. Names are resolved by convention from the enum case: `<Name>ActivitySource` and `<Name>SourceConfig`.

Then complete, by hand, the `match` arms of `ActivityEventSourceType` and the `app.sources.<name>` translations in the three languages.

## Writing `scan()`
- It runs every minute: read only what falls between `$since` and `$until`, and start as few processes as possible.
- Consecutive windows overlap, so the same trace is seen several times. `RecordActivityEvent` recognizes it by repository, source, type and `occurredAt`: take that instant from the trace itself, never from `now()`.
- Local files written by other tools are untrusted. Skip a malformed line, never fail the whole scan for it.
- Give commands as an array (`Process::run(['git', …])`), never as an interpolated string.

## Testing
Use `Process::fake()` for commands, as stray processes are forbidden in tests, and a temporary folder for local files. Cover a missing tool and malformed input.
