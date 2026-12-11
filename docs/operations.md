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

CPT posts (`bol_library`, `bol_asset`, `bol_release`) are a projection. A post that no longer appears in the projection is set to **draft**, not deleted.

**Uninstall keeps everything** unless `BOL_UNINSTALL_DROP` is `true`. Deleting a site in a network drops that site's tables together with WordPress's own tables.

## Schedules

- `tol_sync_cron` runs hourly. It syncs, then runs the worker as a fallback.
- `tol_worker` is a single event scheduled right after each accepted webhook.

## Incident runbook

| Symptom | Check | Action |
|---|---|---|
| Pages show stale data | **Tools → Tracking Open Library**, list of sync attempts | Read the `errors` column. Network or CDN errors fix themselves on the next run. `R-LM-5` means bizcity-platform published a manifest that does not match its files; report it there. |
| Status `UNSIGNED_REFUSED` on production | Expected while Q-LCL-12 is open | Do not set `WP_ENVIRONMENT_TYPE` to anything other than `production` on the live site to get around it. |
| `BAD_SIGNATURE`, `UNTRUSTED_KEY`, `REVOKED_KEY`, `WRONG_PUBLISHER` | Compare `BOL_TRUSTED_KEYS` with the platform's published key | Treat the data as untrusted. The last good generation stays active; do not force it. |
| `quarantined` rows in the webhook list | `last_error` | `R-LA-10`: two different bodies for one delivery or one key. Investigate the source and keep both rows as evidence. |
| Queue rows stuck in `failed` | `last_error` | Fix the cause, then reset the row to `queued` with SQL, and record why. |
| Projection hash differs from bizcity-platform `library/_activity/projection.json` | Local webhook events are included, so the hashes differ by design | To compare like for like, export the events (`wp eval`) and run `node tools/library-activity.mjs replay <file>` in bizcity-platform. The hashes must be equal. |
| Secret leaked | | Rotate it in GitHub and in `wp-config.php` together. Deliveries signed with the old secret get `401`. |
