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
| T9 | Agent view and `bol_search@1` (LCL-C05): the shared vectors `library-agent.vectors.json` (cleaning, folding, embedded-instruction detection, terms, search order), the serializer drops unknown fields, `../` paths and bad ids; all 608 real records are unchanged by `TOL_Agent::asset`; all 41 evaluation cases give the same rank and top three as `library/_agent/eval/report.json` from Node. Runs the table-based folding when ext-intl is missing. |
| T8 | `bol_rank@1` checks:<br>• VN day boundary (16:59:59Z versus 17:00:00Z);<br>• webhook plus API merge counts as one verified PR;<br>• the merger is not an author;<br>• repeated reviews of one PR count once;<br>• duplicates, a new SHA of the same edge and conflicts do not inflate reuse;<br>• the UNKNOWN role bucket is present;<br>• runtime calls are "not measured";<br>• repo, kind and verified filters work;<br>• shuffled input gives the same result;<br>• a `supersedes` retraction is applied. |

Without ext-sodium, the tests skip the signature cases and say so. To run them, use Docker:

```bash
docker run --rm -v "$PWD:/p" -v "$PWD/../bizcity-platform:/bp" -e BIZCITY_PLATFORM_DIR=/bp php:8.2-cli php /p/tests/run.php
docker run --rm -v "$PWD:/p" -v "$PWD/../bizcity-platform:/bp" -e BIZCITY_PLATFORM_DIR=/bp php:7.4-cli php /p/tests/run.php
```

T10 and T11 are the adversarial tests (LCL-C06): <!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 -->
- reconcile on list-shaped items;
- backoff;
- backup round trip, truncation, tampering and foreign origin;
- JSON depth;
- malicious webhook headers;
- malicious manifest paths;
- the review fixes: cached feed equals computed feed, IPv6 /64, change-file names, trusted contributors, hidden titles, and the `D` modifier.

T12 (LCL-C07) covers: <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
- runtime parsing: a valid summary, and malicious or malformed summaries that must be rejected whole;
- the runtime board: window range, production only, ranking order, coverage, no scaling of sampled counts;
- PKCE S256 against a value computed in Node, state / code / token patterns;
- `profile()` keeps only `id` and `login`; the claim decision (claimed, refused, unlinked, nothing); avatar URL from the id.

The C07 smoke test ran a GitHub mock (authorize, token with PKCE check, `/user` with an email and a hostile avatar URL, token revocation) next to WordPress. Results: claim, unlink, replayed state, missing cookie, wrong cookie, malformed state, cancel on GitHub, account without a page, throttle (10 then `busy`), claiming off, base URL override ignored on production; token revoked every time, no email stored; runtime board, asset page and REST `metrics.runtime` match the injected data; a summary with a markup consumer is rejected whole.

T15 (LCL-ASSET) covers the impact data: <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — T15 -->
- the real `library/_impact/` files parse, and the recomputed totals equal Node's;
- 17 altered matrices and 7 altered summaries are rejected whole: invented `PASS`, proof from a dirty or unfinished run, inflated totals, hidden gates, figures on unmeasured indicators, unsafe ids and paths;
- every interface string exists in English and Vietnamese;
- the three trust answers stay separate, and only verified imports from other repositories count as adoption.

The red-team smoke test on WordPress and its results are in [security-review-c06.md](security-review-c06.md).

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
7. Check that these return `200`: the API page (shortcode), `/tracking-open-library/<library>/` and `/tracking-open-library/<library>/<asset>/`, plus a shortcode link to the asset page.
8. Set `WP_ENVIRONMENT_TYPE=production` and run `wp tol sync --force`. Expect it to be refused, with the active generation unchanged.
9. Deactivate and uninstall the plugin, then confirm that `bol_events` still has its rows.
10. Community (0.2.0):
    - Create the pages `/tracking-open-library/` and `/open-library/`. Send signed PR opened, review and merged deliveries, plus titles containing `<script>` or a URL.
    - Expect contributor pages for the author, reviewer and merger. The merger's page shows "Tác giả PR đã merge (0)".
    - The XSS titles must not appear anywhere.
    - Reused assets get canonical pages, and the API page links to them.
11. Comments, with subscribers logged in over HTTP:
    - Anonymous users get `403`, and HTML is stripped.
    - Comments are held, and a held comment is not visible to anonymous users. After approval it shows as text with no link.
    - Text over 2000 characters, or invalid UTF-8, is refused with a clear message.
    - Three reporters put a comment back on hold. A wrong nonce, or another user's nonce, gets `403`.
    - The rate limit gives `429`, and the moderation log has every action.
12. Export the events with `wp eval` and run `node tools/library-activity.mjs replay`: the hash must still equal the plugin's.
13. REST API (0.3.0), against a generation that contains `library/_agent/`:
    - `libraries`, `assets` (paging, `kind` filter), `assets/{id}`, `assets/{id}/versions` (present / absent per release, `added` change with its PR), `search`, `agent/search`, `agent/assets/{id}`, `activity`, `metrics` return the documented shapes; agent records have exactly the eleven fields and no URL.
    - A pinned release that lacks the asset gives `404`, not an answer from another release.
    - Bad `kind`, `library`, `release`, `per_page`, `role`, `window`, `repo` and an over-long `q` give `400` or `404`; `POST` gives `404`.
    - `If-None-Match` gives `304`.
    - Every evaluation case sent over HTTP returns the same top three as Node (the WordPress image has ext-intl, so this covers the `Normalizer` folding path; T9 covers the table path).
    - An approved comment containing an injection marker appears on the asset page as escaped text and in **no** API response.
    - A site that has never synced returns `503 tol_no_data` with the static fallback.
    - With `BOL_API_RATE` at 10, the eleventh request in a minute gets `429` with `Retry-After`.

14. Reference (0.6.0), production mode with the real signed generation: <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
    - `200` for the landing page, a library, a kind, `?lib_az=A`, `?lib_pkg=`, a symbol page and `?lib_release=<older>` (which carries `noindex`); `404` for an unknown name, kind or library.
    - The symbol page has the right title and canonical, the import line from the public entry point for a re-export, and a source link pinned to the release SHA.
    - An old `/tracking-open-library/<library>/<asset>/` URL redirects `301` to the symbol page.
    - `/wp-sitemap.xml` lists `bolref` and no `bol_asset`; `<script>` in `lib_q` is escaped.
    - Renaming the API page moves the reference URLs and the redirects without a manual flush.

The last run on 2026-12-11 passed every step (1–14) on WordPress 7.2 with PHP 8.2 and MySQL 8.0.
