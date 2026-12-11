# Testing

## Parity tests (no WordPress)

```bash
BIZCITY_PLATFORM_DIR=../bizcity-platform php tests/run.php
```

| Test | What it proves |
|---|---|
| T1 | `schema/library-activity.schema.json` is byte-identical (ignoring line endings) to bizcity-platform's copy. |
| T2 | All 64 contract vectors (events, batches, manifests, signatures) give the same rule results as Node. |
| T3 | All 23 GitHub normalizer cases (R-LA-12) give the same type, key, provenance, state, SHA and actors. |
| T4 | The signed fixture verifies (`VERIFIED`), its files match, and four replay orders give the Node `projection_hash`. A conflict quarantines both versions. |
| T5 | Replaying the real ledger `library/_activity/*.jsonl` gives the hash stored in `projection.json`. |
| T6 | The real `library/manifest.json` is judged correctly: staging accepts `UNSIGNED`, production refuses it, and rollback, a foreign repo or a tampered manifest or file is caught. |
| T7 | The webhook gate covers a missing or short secret, wrong HMAC, altered body, missing signature, oversized body, bad headers, and the valid case. |

Without ext-sodium, the tests skip the signature cases and say so. To run them, use Docker:

```bash
docker run --rm -v "$PWD:/p" -v "$PWD/../bizcity-platform:/bp" -e BIZCITY_PLATFORM_DIR=/bp php:8.2-cli php /p/tests/run.php
docker run --rm -v "$PWD:/p" -v "$PWD/../bizcity-platform:/bp" -e BIZCITY_PLATFORM_DIR=/bp php:7.4-cli php /p/tests/run.php
```

## WordPress multisite smoke test (Docker)

1. Start `mysql:8.0` and `wordpress:php8.2-apache` on one network, with this repo mounted read-only at `wp-content/plugins/tracking-open-library`.
2. Using `wordpress:cli`:
   - run `wp core multisite-install`;
   - set `WP_ENVIRONMENT_TYPE=staging`, `BOL_ALLOW_UNSIGNED=true` and `BOL_WEBHOOK_SECRET`;
   - create a second site with `wp site create --slug=dev`;
   - run `wp plugin activate tracking-open-library --network`.
3. Run `wp tol sync`. Expect `active`, 15 files and 48 events, with the projection hash equal to bizcity-platform's `projection.json`.
4. Send signed `pull_request` deliveries. Expect `202 queued`, then `202 duplicate` for the same body, `409 quarantined` for the same ID with a different body, and `401` for a bad signature.
5. Run `wp tol worker`. Export the events with `wp eval` and run `node tools/library-activity.mjs replay <file>`: the hash must equal the plugin's.
6. On the second site, the worker waits until that site has synced, and the two sites' ledgers stay separate.
7. Check that these return `200`: `/developers/` (shortcode), `/tracking-open-library/<library>/` and `/tracking-open-library/<library>/<asset>/`, plus a shortcode link to the asset page.
8. Set `WP_ENVIRONMENT_TYPE=production` and run `wp tol sync --force`. Expect it to be refused, with the active generation unchanged.
9. Deactivate and uninstall the plugin, then confirm that `bol_events` still has its rows.

The last run on 2026-12-11 passed every step on WordPress 7.2 with PHP 8.2 and MySQL 8.0.
