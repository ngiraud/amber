---
paths:
  - 'tests/**'
  - 'database/factories/**'
---

# Tests

## Where a test goes
`tests/Feature/<Domain>/` follows the domains of `app/Actions/`. Name the file after the operation, not the controller: `LogPastSessionTest.php`. `tests/Unit/` is for code that needs no framework.

Use `it()` inside a `describe()` per layer. Declare the domain group at the top of the file, after the imports, and chain the layer on each `describe()`:

```php
pest()->group('client');

describe('create client', function () { /* ... */ })->group('controllers');
describe('CreateClient action', function () { /* ... */ })->group('actions');
```

Reuse an existing group before coining one.

## What to test where
- **Action**: the behaviour, with a real database. Most tests belong here.
- **Controller**: that it delegates, with `CreateClient::fake()->shouldReceive('handle')`, and what it answers.
- **Validation**: our own rules, not each `required`.

Start with the normal case, then the edge cases, then the refusals.

## What the base setup already does
`TestCase` applies `RefreshDatabase`, disables Vite and forbids stray processes. Do not repeat it. Prefer `expect()` to `$this->assert*()`, except for responses and the database.

## Time
Freeze it with `$this->travelTo()` as soon as a result depends on now. For anything about days, set `config(['app.display_timezone' => …])` and test an instant whose local day differs from the UTC one.

## A failing test
Work out whether the code or the test is wrong before changing either. Never weaken an assertion to make it pass, and never delete a test without asking.
