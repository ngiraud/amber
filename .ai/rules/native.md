---
paths:
  - 'app/Providers/NativeAppServiceProvider.php'
  - 'app/Services/*.php'
  - 'app/Listeners/**'
  - 'app/Events/Native/**'
  - 'config/nativephp.php'
  - 'resources/js/composables/useNative*.ts'
  - '.github/workflows/publish.yml'
---

# NativePHP

## The code also runs without Electron
Tests, Artisan and the browser (`amber.test`) have no native runtime. Fake native facades in tests (`fakeNotification()` in `tests/Pest.php`), and never make a business action depend on a native answer.

## Two databases in development
`composer native:dev` uses NativePHP's own database, migrated with `php artisan native:migrate`. The browser version uses the one from `.env`. Check which one you are reading before drawing conclusions from the data.

## What ships
The packaged app contains neither `node_modules`, the front sources nor the tests, and its `.env` is stripped of secrets: see `cleanup_exclude_files` and `cleanup_env_keys` in `config/nativephp.php`. Add any new secret there. External tools (`git`, `gh`, `fswatch`) may be absent, so check before using them.

## macOS and Linux
Both are built. Use `Environment::isMac()` where behaviour differs.

## Electron's binary
Electron no longer downloads its binary on install. `composer native:electron` does, and `composer native:dev` runs it first.
