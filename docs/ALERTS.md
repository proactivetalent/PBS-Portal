# Building alerts: daily digest + critical instant alerts

Replaces the old `mail:sendalerts` bulk sender (paused since 2026-10-14).

## What members get

- **Daily digest, 7:00 AM New York time.** One email that groups everything that changed at their buildings in the last day, by building.
- **Instant email, only for urgent items.** This covers new FDNY violation orders, HPD repair/vacate orders, Class C HPD violations, DOB stop-work/vacate complaints, and ECB/OATH hearings in the next 7 days.
  - Only members who chose "email" or "both" in their alert settings get instant emails.
  - At most one per building per hour.
  - Nothing between 9 PM and 7 AM.
- **Members who never picked a setting** get the digest only.
- **Settings are respected.**
  - "App only" gets no email.
  - Per-agency choices (DOB, ECB, FDNY, HPD, inspections, permits) count only for members who saved them in Settings after this change (`agency_flags_set_at` is set). Older rows keep every agency on, because those flags were never really chosen (the old screen hid the checkboxes and saved the text "false" as true). Needs migration `2026_12_23_000002` (or `database/sql/agency_flags_set_at.sql`). `ALERTS_RESPECT_AGENCY_FLAGS=false` turns per-agency choices off entirely; the same switch covers the daily reminders.
- **Every email has a "Stop alert emails" link** and a one-click unsubscribe header. Unsubscribing sets the member to app-only; nothing else changes.

## Guards against over-sending

| Guard | Default |
|---|---|
| `ALERTS_MODE` | `off`: records nothing and sends nothing |
| Dry run (`ALERTS_MODE=dryrun`) | Builds every email but writes it to `storage/app/alerts-dryrun/` instead of sending |
| `ALERTS_ONLY_TO` | Comma-separated emails (applies with or without config caching; run `php artisan config:clear` after changing it). In live mode, only these get mail; everyone else is logged as `held` |
| Old backlog | `alert_collector` is never read by the new system. `mail:sendalerts` refuses to run |
| New building | Silent for its first full sync and for 48 hours after it is added, so its history is not emailed |
| Old records | A "new" record dated more than 14 days ago (`ALERTS_MAX_AGE_DAYS`) is never emailed |
| Stale queue | Anything not sent within 36 hours is expired, never sent late |
| Repeats | Each change is recorded once (dedupe key), and goes to each member at most once |
| Per member | At most 10 alert emails a day (`ALERTS_MAX_EMAILS_PER_DAY`) |
| Per run | If one run would send more than 300 emails (`ALERTS_MAX_EMAILS_PER_RUN`), it sends **nothing** and logs a critical error |

## Rollout (do these in order)

1. **Deploy with alerts off.** Nothing changes for members.
   - Run the migration: `php artisan migrate --path=database/migrations/2026_12_23_000001_create_alert_ledger_tables.php`, or run `database/sql/alert_ledger.sql`.
   - This only adds two new tables (`alert_events`, `alert_deliveries`).
   - Then run `php artisan config:clear`.
2. **Dry run for 2–3 days.**
   - Set `ALERTS_MODE=dryrun`.
   - Each morning, check `php artisan alerts:status` and open a few files in `storage/app/alerts-dryrun/`.
   - Look at volume per member, subjects, and whether anything looks like old news.
3. **Live for staff only, 2–3 days.**
   - Set `ALERTS_MODE=live` and `ALERTS_ONLY_TO=jon@...,staff@...`. These must be addresses of members who watch buildings.
   - Members' emails are logged as `held` and never sent later.
4. **Live for everyone.** Remove `ALERTS_ONLY_TO`.
5. **To stop instantly at any time:** set `ALERTS_MODE=off` and run `php artisan config:clear`.

Events recorded during a dry run, or held during staff-only mode, are never sent afterwards.

## Commands

- `alerts:instant`: scheduled every 5 minutes.
- `alerts:digest`: scheduled daily at 07:00 New York time.
- `alerts:status --hours=24`: read-only report of what was recorded, suppressed, sent and held.

## Related change

Buildings are now marked "synced" by the data sync itself (`MarkPropertiesSynced`, queued at the end of each `sync:data` run). Before, this only happened inside the old alert email command. Buildings added while alerts were paused were therefore re-downloading their full history on every sync.
