# Security review and red-team record: LCL-C06 (plugin 0.4.0)

<!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — security review record, red-team smoke, performance -->

**Date:** 2026-12-11. **Scope:** the whole plugin at 0.4.0: webhook, worker, sync, projection, pages, REST, moderation, reconcile, backup and uninstall.

**Method:**
1. An independent code review. The reviewer was given the code, not our conclusions.
2. Fixture tests T10 and T11 in `tests/run.php`, run on PHP 7.4 and 8.2.
3. A red-team smoke test on a Docker WordPress multisite (staging, `BOL_ALLOW_UNSIGNED`), against the real `library/` data from bizcity-platform `main`.

**Outcome:**
- No high-severity issue was found.
- The fixes below are in 0.4.0.
- One open item, reviewer counting in rankings, is a metric-definition change for the owner (Q-LCL-13).
- A human security reviewer still has to sign off before production. This record is input for that review; it does not replace it.

## Findings and status

| # | Severity | Finding | Status in 0.4.0 |
|---|---|---|---|
| F1 | medium | The metrics cache stored the whole activity feed (about 10 MB at 10k events), under a key that changed every 5 minutes, so `wp_options` kept growing. | Fixed. The cache holds no feed, and the key is projection hash + local date + parameters (windows are whole days, so this is exact). The feed is rebuilt from the precomputed live set. T11 proves the rebuilt feed equals `compute()`'s feed in 120 filter combinations. |
| F2 | medium | CPU DoS: every page view and `/activity` call re-ran the replay filter over the whole ledger (1.7–3.4 s at 8–10k events). `/metrics` accepted any `repo`. The rate-limit bucket was the full IPv6 address. | Fixed. `refresh()` marks the live set in a new `bol_events.live` column (DB v3); readers use it only while its marker equals the current projection hash, otherwise they recompute. `repo` must be a tracked repo, otherwise `404`. IPv6 clients are bucketed by /64 for the REST and webhook limits. |
| F3 | medium | Ranking and spam abuse: anyone on GitHub can open or review a PR. Each such person got an indexed contributor page, and their PR titles were shown. | Fixed for pages and titles. Contributor pages exist only for people with a verified event or authorship of a merged PR, and are `noindex, nofollow`. Titles are shown only for merged PRs or verified events, on every page and in REST `activity`. **Open (Q-LCL-13):** whether `pr.reviewed` should count toward the reviewer table only for some `author_association` values. That changes `bol_rank@1`, so it needs the owner. |
| F4 | low | A worker that died while holding a lease left the row re-leased forever. | Fixed. An expired lease with `attempts ≥ MAX_ATTEMPTS` becomes `failed` with a reason. |
| F5 | low | Queue bodies were kept forever. | Fixed. `done` and `ignored` rows drop their body (the event is in the ledger; `body_sha` stays for duplicate detection) and are pruned after 30 days. Quarantined, rejected and failed rows keep their body for the on-call person. |
| F6 | low | Sync and refresh locks were transients, which can race. | Fixed. `GET_LOCK('tol_sync')` (no wait) and `GET_LOCK('tol_refresh')` (waits up to 30 s). |
| F7 | low | `add_event` reported a database error as `duplicate`, so the queue row was marked done and the event was lost. | Fixed. It returns `error`; the worker retries the row, and reconcile and import report `partial`. |
| F8 | low | Reporters could immediately re-hide a comment a moderator had approved again. | Fixed. Approving a held comment clears `_tol_reporters`. (A minimum account age for reporting is not added; moderators can lower the limit.) |
| F9 | low | `(string) $_GET[x]` on an array gave `"Array"` and a PHP warning. | Fixed. `is_string` guards in both shortcodes. |
| F10 | low | Cleanup gaps: network deactivation cleared cron only on the current site; sites past the first 500 got no cron; uninstall left transients and comment meta. | Fixed. Network deactivation clears every site; each site reschedules its cron on first use; uninstall deletes `tol_*` options, transients and `_tol_reporters`. |
| F11 | low | The `/developers/` shortcode refused change files named `<from>..<to>.json`. | Fixed with a dedicated pattern: neither side may start with a dot or contain `/`. |

## Found during this review (not in the reviewer's list)

| # | Finding | Fix | Proof |
|---|---|---|---|
| N1 | PCRE `$` also matches before a final `\n`; JavaScript does not. PHP therefore accepted `"x\n"` where the Node reference rejects it: schema patterns, webhook headers, the agent sanitizer, `valid_rel`. | All 36 anchored patterns and the schema pattern builder `TOL_Json::re` now use the `D` modifier. | T11; a mutation test (removing `D` from `TOL_Json::re`) makes T11 fail. |
| N2 | Two assets whose IDs differ only in case (`…#WebModuleParts`, `…#webModuleParts`) shared one post, because MySQL compares `meta_value` case-insensitively. Every refresh overwrote one with the other, and one asset had no page. | `put()` compares `_tol_key` exactly in PHP. | Smoke test: two posts and two pages; an unchanged refresh now writes nothing (before: 6 writes per refresh). |
| N3 | Uninstall: a comment placed on the same line swallowed `delete_option`, so options were never deleted and the post-deletion loop ran 7 times. Introduced earlier in this phase, never released. | Fixed. | Code review. |
| N4 | When a generation failed to activate, the message was empty, because `ROLLBACK` cleared `last_error` first. | The error is read before `ROLLBACK`. | Smoke test step 9. |
| N5 | The catalog accepted any role string. It was escaped on output, but not validated. | Roles must match `^[A-Z]{3}$`, as in the agent sanitizer. | Smoke test step 8. |

## Red-team smoke test (Docker multisite, 2026-12-11)

| Step | Attack or failure | Result |
|---|---|---|
| 1 | REST regression (27 checks, 41 search cases over HTTP) | Pass. |
| 2 | `repo=evil/x` on `/metrics` and `/activity`; array parameters on both pages | `404`; pages render (`200`) and ignore the arrays. |
| 3 | A PR opened and reviewed by strangers, with a spam title | No contributor page, title shown nowhere (pages, REST). After the merge: an author page with `noindex, nofollow`; the reviewer still has no page. |
| 4 | 23 webhooks with bad signatures from one client | 20 × `401`, then `429`. A valid delivery from that client also gets `429` for 60 s. GitHub's own IPs are not affected, and missed deliveries are recovered by reconcile. |
| 5 | Queue at `BOL_QUEUE_MAX` (300) | `503 queue_full`. |
| 6 | A row leased 5 times with an expired lease; a row leased twice | The first becomes `failed` ("hết số lần thử"); the second is leased again (attempt 3). `done` rows have an empty body. |
| 7 | Delete every projection post, then `wp tol replay`; export, then import into a new site, then import again | Same projection hash in all three. The second import adds 0 and finds 51 duplicates. |
| 8 | A malicious generation with `"><script>`, `<img onerror>`, `<svg onload>` and `javascript:` in every summary, signature, role, title and value; activated, then crawled: community page, library page, asset pages, contributor page, `/developers/` (index, release, changes), every REST route, the admin page | 0 unescaped payloads anywhere. REST returns them as JSON strings (data, not markup); HTML pages show them escaped. |
| 9 | Activation fails half-way (a file path longer than the column) | Rolled back: the old generation stays active, no staged rows or files remain, the error message names the cause. |
| 10 | Live reconcile against the GitHub API (5 repos, unauthenticated) | 268 events added, 18 rejected (R-LA-12: PR not into the default branch, which is expected); the second run adds 0. |

## Performance (Docker on a workstation; indicative only)

| Ledger | Measure | p50 | p95 |
|---|---|---|---|
| 319 events | community page / library page / `/developers/` | 117–124 ms | 140–179 ms |
| 319 events | REST `activity` / `metrics` / `agent/search` | 54–88 ms | 78–117 ms |
| 7,819 events | community page / library page | 331–544 ms | 542–788 ms |
| 7,819 events | REST `activity` / `metrics` / `agent/search` / `assets` | 158–385 ms | 237–805 ms |
| 7,819 events | webhook ingest (60 deliveries) | 55 ms | 68 ms |

Other measurements at 7,819 events:
- `refresh()` takes 5.4 s and peaks at 96 MB. An unchanged refresh takes 3.6 s and writes nothing.
- The worker processes 60 deliveries in 5.3 s, including one refresh.
- Reading the live set takes 169 ms, against 3.4 s for the old replay filter.

**Known limit:** a page view still loads the whole live set, about 85 MB at 8k events. Keep `memory_limit` ≥ 128 MB, and ≥ 256 MB above roughly 10k events. Filtering the feed in SQL is the next step if the ledger grows past that. It is listed as gap G-PERF-1 in the bizcity-platform C06 red-team matrix.
