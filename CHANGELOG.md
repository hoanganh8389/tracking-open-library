# Changelog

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
