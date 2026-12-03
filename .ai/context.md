# Amber: product context

The **why** and the vocabulary of the product. The schema lives in the code: inspect it with Boost's `database-schema`. Conventions live in `.ai/guidelines/` (always loaded) and `.ai/rules/` (matched to the files you touch).

## Product

Amber is a desktop app for freelance developers, built with NativePHP and Electron. It watches local development activity, turns it into work sessions, and produces monthly activity reports (PDF and CSV) to send to clients. Everything stays on the user's machine, in a SQLite database.

There is **one user per install**: no accounts, no login, no roles, no policies.

The goal is **reliable time**. Invoices are made elsewhere, from the time Amber reports: billing features are secondary, and losing tracked time is the most serious bug this project can have.

## Glossary

| Term | Meaning |
| --- | --- |
| Activity event | A dated trace of work (commit, file change, AI session) attached to a project |
| Activity source | What produces events: Git, GitHub, fswatch, Claude Code, Gemini, Mistral Vibe, Opencode |
| Session | A period of work on one project. Running while `ended_at` is null |
| Auto session | Derived from activity events, and rebuilt from them at any time |
| Manual session | Started with the timer or logged by the user. Never rebuilt |
| Reconstruction | Building auto sessions from events: `gaps` adds what is missing, `replace` rebuilds the auto sessions of the day |
| Gap | Time without a session, suggested when logging a past session |
| Activity report | A client's monthly report (CRA), made of one line per day and project |
| Rounded minutes | Duration after the project's rounding (15, 30 or 60 minutes, always up), next to the actual duration |

## Decisions and their reasons

- **Sessions of one project never overlap. Sessions of different projects may**: the user can work on two projects at once, and both are billed.
- **The manual session adapts, never the existing ones.** Logging over an existing session of the same project fits the new one into the free time, creating one session per gap if needed. Refusing the entry was tried, and frustrated the user.
- **Auto sessions are disposable.** Reconstruction runs every five minutes and replaces those of the day, so they cannot be edited: a change would be lost.
- **Reconstruction runs in a transaction**, so that replaced sessions come back if anything fails.
- **The calendar day is the user's**, not the UTC one: work done after midnight counts on the new local day.
- **AI is optional.** Reports must work without a provider, and the API key is encrypted by the system's keychain.
- **Claude Code is run, never impersonated.** Amber starts the installed `claude` command and never reads its OAuth token: Anthropic forbids using it elsewhere. It suits a personal install; check Anthropic's terms on subscriptions before promoting it to other users.

## Roadmap

- **Project phases**: split a project's time (a fixed-price V1, then a V2 billed by the day) in tracking and in reports. Time first, not billing.
- **Database backup and restore**: manual export and import.
- **OAuth activity sources** (Slack, Linear, Notion, Jira, Zoom, Teams, Figma, Google Calendar), on top of the existing `ActivitySource` contract.
