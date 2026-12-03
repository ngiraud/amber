# Conventions

Pint, Rector, PHPStan, ESLint, Prettier, `vue-tsc` and the tests in `tests/Architecture/` already enforce formatting, imports, strict types and class shapes. This file only covers what they do not.

- Write code, comments and documentation in English.
- Never abbreviate variable names, except for the usual `$q` in a nested query closure.
- Import classes with `use`, in docblocks too. Never write a fully qualified name in the code.
- **Fix a PHPStan or TypeScript error at its source.** Never add `@phpstan-ignore`, a baseline entry, an `@var` that forces a type, `@ts-ignore` or `any`. An error that resists usually points at a design flaw: rework the code, or ask.
- A docblock holds one or two sentences: the intent the code does not show. Do not comment what the code already says.
- Never use try/catch in a controller. Throw an exception from `app/Exceptions/`, named after the failure (`SessionOverlapException`), which defines its own response in `render()`. Its message reaches the user.
- An enum shown in the interface uses the `EnhanceEnum` trait and implements `label()`. Pass its choices to the front with `options()`.
- Use contextual attributes (`#[Config]`, `#[Storage]`...) when they replace a manual lookup.
- For NativePHP, read the documentation through Context7: `search-docs` does not cover it.

## Definition of done

`composer test:all` passes: Pint, Rector, ESLint, Prettier, PHPStan, `vue-tsc` and Pest. While iterating, run only the affected tests.
