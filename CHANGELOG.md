# Changelog

All notable changes to Amber will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.12.1] — 2026-12-10

### Fixed

- Timeline week totals include the days of the neighbouring month when a week straddles two months, and the calendar shows those days with their hours

---

## [0.12.0] — 2026-12-03

### Added

- Finished manual sessions can be edited (project, times, description, notes) from session lists and the session page
- The past session form suggests the untracked gaps of the selected day, filling the start and end times in one click
- The past session form is pre-filled with sensible times: from the last session until now for today, or right after the last session for a past day
- The model used for AI summaries can be chosen in the settings
- AI summaries can use the Claude Code installed on the computer, without an API key
- Testing the AI connection shows why it failed

### Changed

- Manual sessions overlapping other sessions of the same project are fitted to the available time, creating one session per gap when needed; existing sessions are never altered by this
- Sessions can no longer be logged in the future
- Hours and minutes are typed in number fields instead of being picked from dropdowns
- Upgraded to Electron 45, Laravel 13, Inertia 3, Laravel AI 1, Pest 5 and Vite 8, clearing the known security advisories
- `composer test:all` also checks TypeScript types and the application's architecture
- `composer native:dev` downloads the Electron binary when it is missing
- AI errors tell apart an invalid API key, exhausted credits and an unreachable provider

### Fixed

- Reconstruction discarded a whole block of activity as soon as it overlapped a manual, running or previously reconstructed session; it now keeps all the time around it
- Reconstruction runs in a transaction, so replaced auto sessions are restored if it fails
- Reconstructed sessions no longer end in the future or run over the next block
- Sessions, dashboard, timeline, reconstruction and reports now use the calendar day of the display timezone instead of UTC, so work done right after midnight is no longer counted on the previous day
- Calendars follow the display language
- AI summaries of a report no longer stop at the first error: rate limited requests are retried, and lines skipped by the model are asked again

---

## [0.11.0] — 2026-06-30

### Added

- Project and client stats now expose the actual worked time (raw, un-rounded session duration) alongside the rounded total, shown in a tooltip on the "Total hours" stat
- The "Total hours" tooltip also converts both the rounded and actual time into an equivalent number of work days, based on each project's daily reference hours

---

## [0.10.0] — 2026-05-13

### Fixed

- Weekly totals in the month timeline excluded Monday sessions because the iterator's `$current` carried the previous week's end-of-day time, causing the `gte()` filter to drop sessions dated at 00:00:00
- Manually logged past sessions were stored two hours off (Paris vs UTC) because naive datetime strings from the picker were parsed as UTC; they are now parsed in the user's display timezone and converted to UTC before storage
- The project dropdown in the "Log past session" sheet became empty after a validation error because `projects` is an optional Inertia prop not re-sent on redirect-back; it is now reloaded explicitly on submit error

---

## [0.9.0] — 2026-03-31

### Changed

- Day timeline now zooms adaptively to the visible session range instead of always showing the full 24-hour grid
- Sessions are grouped by project and assigned stable tracks — a project's sessions always appear on the same row(s) within a day
- Timeline layout is now flex-based; height adjusts naturally to the number of tracks without fixed calculations
- Session bars now display the project name and duration inline; text color adapts automatically for contrast against the project color
- Active sessions show an animated stripe pattern instead of a pulse
- Clicking a session bar navigates directly to the session detail page

### Fixed

- Today's date ring in MonthCalendar was clipped at corner cells due to `overflow-hidden` on the container — fixed by applying border-radius directly to corner cells

---

## [0.8.0] — 2026-03-30

### Fixed

- Dashboard now polls the server every 30 seconds so sessions, stats, and the project breakdown reflect recent changes without requiring a manual page navigation

---

## [0.7.0] — 2026-03-24

### Changed

- Session reconstruction is now automatic — sessions are rebuilt every few minutes in the background; no manual "Reconstruct" action needed during normal use
- Reconstruct actions moved to Settings > Activity with an explanatory note; removed from Dashboard and Timeline headers
- Activity backfill (when the app was closed) now auto-reconstructs sessions and shows a toast with event and session counts instead of prompting the user to reconstruct manually
- Manual sync from Settings > Sources now triggers a single reconstruction pass after all sources complete, preventing redundant rebuilds when syncing multiple sources in parallel

---

## [0.6.0] — 2026-03-24

### Added

- Stats, tabs, and client notes on project and client detail pages — each now shows time tracked, billable amounts, recent sessions, and notes
- Context menu on report lines — right-click individual entries to perform quick actions directly from the report view

### Changed

- Reports and sessions UI improvements: layout, spacing, and interaction polish across report and session views
- Enum options are now resolved on the backend and passed to the frontend, removing client-side enum logic

### Fixed

- AI report summarization now limits context size and batches requests to prevent token overflow on large datasets
- Release notes are now read directly from `CHANGELOG.md` instead of the GitHub tag API
- PHPStan errors in ViewModels resolved by using `toArray()` for raw query results

---

## [0.5.0] — 2026-03-22

### Added

- Screen lock/wake handling: active manual sessions are automatically stopped when the screen locks, preventing idle time from being billed during sleep or absence
- fswatch is restarted on screen unlock to ensure file activity is tracked correctly after wake
- `php artisan release` now creates annotated Git tags and populates GitHub release notes from the corresponding `CHANGELOG.md` section

---

## [0.4.0] — 2026-03-21

### Added

- Multi-language support (English, French, German) — all UI strings, flash messages, CSV headers, and enum labels are fully translated
- Locale selector in Settings > General — switching language updates the entire UI reactively without a page reload
- Frontend translation composable (`useTranslation`) reads from server-injected `window.__translations`; supports named replacements and pipe-based pluralisation
- Locale-aware month names and weekday labels throughout the app (Timeline calendar, report month picker, date labels) using `Intl.DateTimeFormat`

### Changed

- Clicking "Reconstruct sessions" in the activity backfill toast now opens the reconstruction dialog directly instead of navigating to the Timeline page first

---

## [0.3.0] — 2026-03-20

### Added

- Date format preference in Settings > General — choose between DD/MM/YYYY, MM/DD/YYYY, YYYY-MM-DD, or DD Mon YYYY; applied everywhere dates are displayed
- Time format preference in Settings > General — toggle between 24h (14:30) and 12h (02:30 PM); applied everywhere times are displayed
- "Sync past activity" step in onboarding checklist with spotlight on the Sources page sync button

### Fixed

- Onboarding create sheet no longer auto-opens when navigating to Clients or Projects pages after spotlight interaction

---

## [0.2.0] — 2026-03-20

### Added

- `php artisan release` command — interactive release wizard with preflight checks (branch, clean tree, sync with origin), current state display (commits since last tag), full test
  suite run, patch/minor/major version selection, CHANGELOG update, and tag creation/push

---

## [0.1.0] — 2026-03-20 — Initial Public Release

### Added

- Auto-updater (when `nativephp.updater.enabled` is true): version chip in title bar shows current version and update state (checking, downloading, ready) with a popover for
  release notes and install action
- Software Updates card in Settings > General with inline status, download progress bar, and "Restart & Install" button when auto-updater is enabled
- Manual GitHub release check (when auto-updater is disabled): "Check for updates" button in title bar popover and Settings > General fetches the latest GitHub release and links to
  it
- "Check for updates" command in the command palette — delegates to auto-updater or GitHub check based on config
- Automatic update check on app launch (production only) and every 2 hours via scheduler (skipped when auto-updater is disabled)
- `EnsureUpdaterEnabled` middleware guards auto-updater routes and returns 403 when the updater is disabled
- Deep link support extended: `session/toggle`, `session/switch`, `navigate/{page}` (dashboard, timeline, reports, clients, projects, sessions, activity, settings), and
  `activity/sync` (scans all sources with start/completion native notifications)
- Rich text editor (Tiptap) for session notes — available on session detail page, log past session sheet, live session sheet, and the title bar note dialog
- Session notes dialog with full-height editor, auto-focus, and discard protection (blocks accidental close)
- Rich text editor: headings (H1–H3), task lists, code blocks with syntax highlighting, links, typography, tables with row/column controls, and YouTube embed
- Activity Reports (CRA) with LLM-powered summarization
- Multi-provider AI support: Mistral, OpenAI, Anthropic, Ollama
- PDF/Excel export for activity reports
- Report finalization and status tracking (draft / finalized / sent)
- Git branch and diff stats on activity events
- GitHub PR association via `gh` CLI
- Claude Code prompt context in activity events
- Opencode AI activity source
- Timeline view for reviewing and editing time entries
- ReconstructDailySessions and ReconstructSessionsFromDate actions
- Time entries with rounding and validation
- Settings > Reset Database with confirmation dialog
- Settings > Sources with centralized sync management (per-source progress)
- Onboarding checklist on Dashboard with spotlight mechanism
- Deep link support (`amber://`) to start/stop sessions from Raycast or external tools
- Git activity source (git log with diff stats, branch switches)
- GitHub activity source (pull requests via `gh` CLI)
- Claude Code activity source (parses `~/.claude/projects/` JSONL files)
- Filesystem activity source (fswatch file change events)
- Gemini AI activity source
- Mistral Vibe activity source
- Session management: start, stop, switch project
- macOS menu bar integration
- Session notes
- Session validation workflow
- OS-aware installation instructions per activity source
- Timeline month stats, week breakdown, and stat component refactor
- Command palette and native menu hotkeys
- Quick note field on active session title bar
- Native folder picker for repository and source paths
- Reconstruct dialog button on dashboard
- Clients CRUD
- Projects CRUD with color, TJM, hourly rate, daily reference hours, rounding
- Project repositories management
- App layout with sidebar navigation
- NativePHP + Electron desktop app scaffold
- SQLite embedded database

### Changed

- Removed `scan_interval_minutes` setting — scan window is now hardcoded (3 min) since the cron schedule is fixed
- Replaced native date/time inputs with calendar popover pickers (DatePicker and DateTimePicker components)
- Replaced Add Session buttons with Log Session using LogPastSessionSheet
- Moved session actions into TitleBar with split sheets and create dropdown
- Clients ordered alphabetically by name
- Centralized active projects ordering via ActiveProjectsProps

### Fixed

- Report lines rendered by date descending
- AI config API key sync when needed
- Rounding and daily_reference_hours no longer mandatory
