# Changelog

## [0.3.0] — 2026-12-11

LCL-C05: read-only REST API, agent endpoints, search with a measured evaluation, improvement candidates for reviewers. <!-- [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 -->

### Added
- Read-only REST routes under `/wp-json/bizcity-library/v1/` ([docs/api.md](docs/api.md)): `libraries`, `assets`, `assets/{id}`, `assets/{id}/versions`, `search`, `activity`, `metrics`, `agent/search`, `agent/assets/{id}`.
  - `GET` only, schema-validated parameters, paging, `ETag` / `304`, `BOL_API_RATE` per hashed IP.
  - Every response states generation, source SHA, signature state and freshness; without data, `503` with the static fallback.
  - Defaults to the latest release; an unknown or pinned release is never answered from another one.
- `TOL_Agent` (pure PHP, port of bizcity-platform `tools/library-agent.mjs`): agent serializer with eleven allowlisted fields, text cleaning, embedded-instruction detection (`withheld`), and search `bol_search@1` (Vietnamese / English synonyms, every term must match, a better match always ranks above a more popular asset). Folding works without ext-intl.
- Test T9: shared vectors, idempotent serialization of all 608 real records, identical results on all 41 search evaluation cases.
- Admin page: search evaluation and the improvement candidates (proposals only; reviewers turn them into issues).
- `BOL_API_RATE` constant.

## [0.2.0] — 2026-12-11

LCL-C04: community UI, asset and contributor pages, comment moderation, rankings by category with freshness.

### Added
- `[tracking_open_library]` community page:
  - freshness bar (last successful sync, generation, signature, queue lag, STALE);
  - Today / 7 days / 30 days / All windows in `BOL_DISPLAY_TZ`, with repo, kind and verified-only filters;
  - counters and an activity feed with source links;
  - library health;
  - "not measured" list.
- `TOL_Metrics`, ranking algorithm `bol_rank@1` (pure PHP, test T8, [docs/ranking.md](docs/ranking.md)):
  - tables: most reused, rising, fixed and optimized (verified only), PR authors (verified / pending), reviewers, reuse by role (UNKNOWN bucket);
  - no composite score, and the merger is never credited as the author.
- Asset pages for reused assets too, with signature, description, role, import line, release, consumers and timeline; `/developers/` links to them.
- Contributor pages at `/tracking-open-library/contributors/<id>/`, split by role.
- Comment moderation on library and asset pages:
  - login required, plain text only, everything held for review;
  - per-account and per-IP rate limits;
  - reports with a nonce that put a comment back on hold;
  - `bol_moderation_log` audit table and a moderation section on the admin page.
- `TOL_Rules::live()`, the replay filter shared by the projection and the metrics (no change in behavior; the projection hash is unchanged).

## [0.1.0] — 2026-12-11

First release (bizcity-platform PHASE-005 · 32, slice LCL-C03; Q-LCL-9 and Q-LCL-10 decided 2026-12-11).

### Added
- PHP port of `bizcity_library_activity@1` and `bizcity_library_manifest@1`: `canon`, the JSON Schema subset, rules R-LA-1…13 and R-LM-1…7, the GitHub normalizer and deterministic replay. It runs the platform's 64 + 23 vectors and gives the same projection hash as Node on PHP 7.4 and 8.2.
- Read-only webhook at `POST /wp-json/bizcity-library/v1/github`. It checks the HMAC over the raw body, stores deliveries in the durable `bol_sync_queue`, and quarantines a replayed delivery ID that arrives with a different body.
- Queue worker (lease, retry, quarantine) feeding the append-only ledger `bol_events`.
- Verified sync of bizcity-platform `library/manifest.json`:
  - trusted keys come from `wp-config.php`;
  - files are pinned to `source_sha` and checked for size and sha256;
  - a generation cannot go backwards;
  - the last good generation is kept when a sync fails.
- `UNSIGNED` data is refused on production.
- CPT projection `bol_library`, `bol_asset` and `bol_release` (`bol_contributor` is registered), with the canonical route `/tracking-open-library/<library>/<asset>/`.
- `[bizcity_open_library]` shortcode moved from bizcity-web. It reads verified files and links to the canonical asset pages, and it replaces the bizcity-web version when both are active.
- Admin status page (nonce and capability required) and the `wp tol sync|worker|status|replay` commands.
- Multisite support: each site has its own tables, and a new site gets them when it is created.
- Uninstall keeps data unless `BOL_UNINSTALL_DROP` is set.
