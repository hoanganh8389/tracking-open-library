# Operations

## Endpoint

`POST /wp-json/bizcity-library/v1/github`

| Response | When |
|---|---|
| `202 {"status":"queued"}` | Stored durably; the worker is scheduled. |
| `202 {"status":"duplicate"}` | The same delivery ID with the same body was already stored. |
| `202 {"status":"ignored"}` | The event type is not tracked. Nothing is stored. |
| `200 {"status":"pong"}` | `ping` |
| `409 {"status":"quarantined"}` | The same delivery ID arrived with a different body. |
| `401` / `400` / `413` / `503` | Bad signature / bad headers / body too large / secret not configured. |

## Data (per site, `$wpdb->prefix` + `bol_`)

| Table | Content | Retention |
|---|---|---|
| `bol_events` | Append-only event ledger (unique on `event_id` + `payload_hash`) | Kept. It is never updated or deleted by the plugin. |
| `bol_sync_queue` | Raw webhook bodies with status `queued` / `leased` / `done` / `ignored` / `rejected` / `quarantined` / `failed` | Kept (needed to investigate quarantine). |
| `bol_generations` | One row per sync attempt: manifest, signature state, status, errors | The 200 most recent rows. The active row is always kept. |
| `bol_files` | Verified files of a generation | The 3 most recent good generations. These are copies of public data. |
| `bol_moderation_log` | Comment moderation actions: comment id, post id, action, user id, time. Comment text is not copied. | Kept. |

CPT posts (`bol_library`, `bol_asset`, `bol_release`) are a projection. A post that no longer appears in the projection is set to **draft**, not deleted.

**Uninstall keeps everything** unless `BOL_UNINSTALL_DROP` is `true`. Deleting a site in a network drops that site's tables together with WordPress's own tables.

## Schedules

- `tol_sync_cron` runs hourly. It syncs, then runs the worker as a fallback.
- `tol_worker` is a single event scheduled right after each accepted webhook.

## Pages

| URL | Content |
|---|---|
| `/tracking-open-library/` (a page with `[tracking_open_library]`) | Freshness, windows, filters, counters, feed, rankings, library health |
| `/tracking-open-library/<library>/` | Library (`bol_library`) |
| `/tracking-open-library/<library>/<asset>/` | Redirects `301` to the symbol page. The `bol_asset` post still holds comments and activity. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF --> |
| `/tracking-open-library/contributors/<id>/` | Contributor (`bol_contributor`, numeric GitHub id) |
| `/tracking-open-library/claim/?intent=claim\|unlink` | Starts a GitHub sign-in to claim or unlink a contributor page; the callback is `/tracking-open-library/claim/callback/`. <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> |
| `/open-library/` (the published page with `[bizcity_open_library]`; override with `BOL_LIBRARY_PATH`) <!-- [2026-12-11 08:14 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> | Public API per release. Library and asset pages link here. |
| `/open-library/<library>/`, `/<library>/<kind>/`, `/<library>/<kind>/<name>/` <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF --> | Reference: library overview, kind list (A–Z, `lib_pkg`, `lib_q`, `lib_page`), symbol page. Kinds: `function`, `class`, `interface`, `type`, `const`. `?lib_release=` shows an older release with `noindex`. Unknown names return `404`. Symbols are listed in the `bolref` sitemap. |
| `/open-library/impact/` (English), `/open-library/vi/impact/` (Vietnamese) <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — Q-LCL-27 --> | Impact and verification: required and proven claims, tests, runs, indicators, experiments. `?lib_release=` shows an older release with `noindex`. Without valid data the page says so. |
| `/open-library/repos/` (English), `/open-library/vi/repos/` (Vietnamese) <!-- [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e --> | Public repositories whose owners agreed to be listed |
| `/open-library/agents/` (English), `/open-library/vi/agents/` (Vietnamese) <!-- [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e --> | Agents and signed work receipts from listed repositories |

After updating the plugin, the rewrite rules and tables upgrade on the next request. If a URL returns 404, run `wp rewrite flush`. The reference rules flush themselves when the API page slug or the library list changes (option `tol_ref_rules`).

## Comment moderation

- The queue is WordPress's own **Comments → Pending** screen. **Tools → Tracking Open Library** shows the pending count and the latest moderation log entries.
- Comments come only from logged-in users and are stored as plain text (HTML removed, no automatic links, up to 2000 characters, valid UTF-8 only). Pingbacks and trackbacks are refused.
- A reported comment returns to *pending* once `BOL_REPORT_HOLD` distinct users have reported it. Each report needs a per-user nonce.
- Comments are community opinion. They are never evidence, never counted in metrics and never shown to agents.

## Reconcile, backup and restore

<!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 -->
- **Reconcile** (hourly, with the sync cron; `wp tol reconcile` by hand):
  - reads the 30 most recently updated PRs of each tracked repo from `api.github.com`, unauthenticated;
  - adds only missing events; an event already received by webhook is a `duplicate`;
  - on `403` / `429` it waits 60 s × 2^(n−1), at most one hour (`tol_reconcile_wait_until`);
  - the last run is in `tol_last_reconcile`.
  - `rejected` with R-LA-12 "not into the default branch" is expected.
- **Backup**: `wp tol export /path/site.jsonl` writes the event ledger in `bizcity_library_backup@1`: a header (event count, projection hash, body sha256), then one line per event. Posts, the queue and generations are not included; they are rebuilt from the ledger and the next sync.
- **Restore**: `wp tol import /path/site.jsonl`.
  - It refuses a file whose hash, origin or any R-LA rule fails, and writes nothing in that case.
  - It appends only, so running it again is safe.
  - It ends with a refresh and prints `same: true` when the projection hash equals the backup's.
  - After restoring to a new site, run `wp tol sync` to fetch the current generation.
- **Queue retention**: `done` and `ignored` rows lose their body at once and are deleted after 30 days. Quarantined, rejected and failed rows are kept.

## Claims and runtime counts

<!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
- `wp tol claims list` prints claimed pages (`gh:<id>`, @handle, date). `wp tol claims remove <id>` unlinks one, for example when the person asks by email; both the claim and the removal go to the moderation log.
- A claim only changes display (avatar, @handle, badge). Evidence and rankings still use the numeric id.
- To turn claiming off, remove `BOL_GITHUB_CLIENT_ID` from `wp-config.php`. Existing claims stay until removed.
- Runtime counts come only from `library/_runtime/summary.json` in the verified generation. Apps send their monthly files by PR to bizcity-platform; this site never accepts counts directly. A malformed summary is ignored as a whole and pages show "not measured".

## Incident runbook

| Symptom | Check | Action |
|---|---|---|
| Pages show stale data | **Tools → Tracking Open Library**, list of sync attempts | Read the `errors` column. Network or CDN errors fix themselves on the next run. `R-LM-5` means bizcity-platform published a manifest that does not match its files; report it there. |
| Status `UNSIGNED_REFUSED` on production | Expected while Q-LCL-12 is open | Do not set `WP_ENVIRONMENT_TYPE` to anything other than `production` on the live site to get around it. |
| `BAD_SIGNATURE`, `UNTRUSTED_KEY`, `REVOKED_KEY`, `WRONG_PUBLISHER` | Compare `BOL_TRUSTED_KEYS` (or the built-in key, [configuration.md](configuration.md#trusted-keys)) with the platform's published key | Treat the data as untrusted. The last good generation stays active; do not force it. |
| `quarantined` rows in the webhook list | `last_error` | `R-LA-10`: two different bodies for one delivery or one key. Investigate the source and keep both rows as evidence. |
| Queue rows stuck in `failed` | `last_error` | Fix the cause, then reset the row to `queued` with SQL, and record why. |
| Projection hash differs from bizcity-platform `library/_activity/projection.json` | Local webhook events are included, so the hashes differ by design | To compare like for like, export the events (`wp eval`) and run `node tools/library-activity.mjs replay <file>` in bizcity-platform. The hashes must be equal. |
| Spam or abusive comments | Comments → Pending; `bol_moderation_log` | Mark as spam or trash; the log records who did it. Lower `BOL_COMMENT_RATE` if needed. |
| Rankings look wrong | Compare with [ranking.md](ranking.md) | Rankings come from the ledger. Run `wp tol replay`, then check the events, not the posts. |
| Webhook answers `429 too_many_failures` | A client sent `BOL_WEBHOOK_FAIL_RATE` bad signatures within a minute | Usually a wrong secret after rotation, or a probe. It clears after 60 s. GitHub redelivers, and reconcile recovers anything missed. |
| Webhook answers `503 queue_full` | `TOL_Store::pending()`; is cron running? | Run `wp tol worker`, or fix WP-Cron (`DISABLE_WP_CRON` needs a system cron). |
| Reconcile status `backoff` | `tol_reconcile_wait_until` | GitHub rate limit; it resumes by itself. |
| Secret leaked | | Rotate it in GitHub and in `wp-config.php` together. Deliveries signed with the old secret get `401`. |
