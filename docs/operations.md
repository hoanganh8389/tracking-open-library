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
| `/tracking-open-library/<library>/<asset>/` | Asset (`bol_asset`). Pages exist for assets that changed and for assets reused by another repo. |
| `/tracking-open-library/contributors/<id>/` | Contributor (`bol_contributor`, numeric GitHub id) |
| `/developers/` (a page with `[bizcity_open_library]`) | Public API per release |

After updating the plugin, the rewrite rules and tables upgrade on the next request. If a URL returns 404, run `wp rewrite flush`.

## Comment moderation

- The queue is WordPress's own **Comments → Pending** screen. **Tools → Tracking Open Library** shows the pending count and the latest moderation log entries.
- Comments come only from logged-in users and are stored as plain text (HTML removed, no automatic links, up to 2000 characters, valid UTF-8 only). Pingbacks and trackbacks are refused.
- A reported comment returns to *pending* once `BOL_REPORT_HOLD` distinct users have reported it. Each report needs a per-user nonce.
- Comments are community opinion. They are never evidence, never counted in metrics and never shown to agents.

## Incident runbook

| Symptom | Check | Action |
|---|---|---|
| Pages show stale data | **Tools → Tracking Open Library**, list of sync attempts | Read the `errors` column. Network or CDN errors fix themselves on the next run. `R-LM-5` means bizcity-platform published a manifest that does not match its files; report it there. |
| Status `UNSIGNED_REFUSED` on production | Expected while Q-LCL-12 is open | Do not set `WP_ENVIRONMENT_TYPE` to anything other than `production` on the live site to get around it. |
| `BAD_SIGNATURE`, `UNTRUSTED_KEY`, `REVOKED_KEY`, `WRONG_PUBLISHER` | Compare `BOL_TRUSTED_KEYS` with the platform's published key | Treat the data as untrusted. The last good generation stays active; do not force it. |
| `quarantined` rows in the webhook list | `last_error` | `R-LA-10`: two different bodies for one delivery or one key. Investigate the source and keep both rows as evidence. |
| Queue rows stuck in `failed` | `last_error` | Fix the cause, then reset the row to `queued` with SQL, and record why. |
| Projection hash differs from bizcity-platform `library/_activity/projection.json` | Local webhook events are included, so the hashes differ by design | To compare like for like, export the events (`wp eval`) and run `node tools/library-activity.mjs replay <file>` in bizcity-platform. The hashes must be equal. |
| Spam or abusive comments | Comments → Pending; `bol_moderation_log` | Mark as spam or trash; the log records who did it. Lower `BOL_COMMENT_RATE` if needed. |
| Rankings look wrong | Compare with [ranking.md](ranking.md) | Rankings come from the ledger. Run `wp tol replay`, then check the events, not the posts. |
| Secret leaked | | Rotate it in GitHub and in `wp-config.php` together. Deliveries signed with the old secret get `401`. |
