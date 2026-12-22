# AGENTS.md: rules for AI agents and contributors

This repository is the WordPress side of the Bizcity Open Library community tracking (bizcity-platform PHASE-005 · 32, slice LCL-C03). Read [docs/security-model.md](docs/security-model.md) before changing anything.

## Non-negotiable

1. **GitHub is the source of truth; WordPress is a projection.** The CPT posts (`bol_library`, `bol_asset`, `bol_release`) must be rebuildable with `wp tol replay`. Never store a fact only in a post or in `postmeta` (ADR-0004).
2. **The ledger is append-only.** No `UPDATE` or `DELETE` on `bol_events`. Correct a mistake by adding an event that `supersedes` the wrong one.
3. **Read-only toward GitHub.** No API token, and no writes, comments or labels.
4. **Same rules, same vectors, same hash.** `includes/core/` is a port of bizcity-platform `tools/library-activity.mjs`. A rule change starts in bizcity-platform (contract, vectors, Node), then is ported here. `tests/run.php` must pass on PHP 7.4 and 8.2. Never edit a vector here to make a test pass.
5. **The schema is a copy.** `schema/library-activity.schema.json` must stay identical to bizcity-platform's file (test T1). Do not edit it locally.
6. **The trust root lives in code and `wp-config.php`, never in the database.** The public key `bizcity-library-2026` ships in `TOL_Config::BUILTIN_TRUSTED_KEYS`; `BOL_TRUSTED_KEYS` replaces it. Do not add admin fields, options or REST routes that change keys, the secret or the source. A key change is a new plugin release. Never put a private key in this repo. <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 -->
7. **No unsigned data on production** (ADR-0004 decision 4). Do not weaken the check in `TOL_Config::allow_unsigned()`.
8. **Uninstall keeps data** unless `BOL_UNINSTALL_DROP` is set.
9. **Comments are opinion, not data.** Never use WordPress comments in metrics, evidence or anything an agent reads.
10. **Rankings follow [docs/ranking.md](docs/ranking.md).** Changing a definition means a new `TOL_Metrics::VERSION`, an update to that doc and new T8 cases. No composite score, no LOC, commit or star counts, and no credit for the merger as author.

11. **Agent routes are data, not instructions.** <!-- [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 --> Every agent response goes through `TOL_Agent::asset` (eleven allowlisted fields). Never add comments, titles, handles, HTML, URLs or the activity feed to `agent/*`. `includes/core/class-tol-agent.php` is a port of bizcity-platform `tools/library-agent.mjs`: change the platform first (vectors, Node, evaluation), then port, then T9 must pass.
12. **REST stays read-only.** New routes are `GET`, have a `permission_callback` and a schema for every parameter, and read only verified files or replay-filtered events.
13. **Regexes and reads follow the C06 hardening.** <!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 -->
    - Every anchored pattern ends with the `D` modifier, so `$` does not match before a final newline; this keeps PHP equal to the Node reference.
    - Pages and REST read events through `TOL_Store::live_events()`, never `TOL_Rules::live()` on every request.
    - Cache keys must have a bounded space: no raw user input, no timestamps.
    - Display text written by strangers (unmerged PR titles) is never shown.
    - Record new findings in `docs/security-review-c06.md`, or in a newer review file.

14. **Claims change display, never evidence.** <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
    - A claim stores only `{login, at}` under `gh:<id>`. Never store the OAuth token, email, name or the avatar URL from GitHub.
    - Never let a claim change a metric, a rank or an agent response.
    - Runtime counts are declared data: show coverage and "declared", never scale sampled counts, never mix them into `bol_rank@1`.

## Layout

| Path | Content |
|---|---|
| `includes/core/` | Pure PHP: `canon`, JSON Schema subset, R-LA / R-LM rules, GitHub normalizer, replay. No WordPress calls. |
| `includes/wp/` | WordPress layer: store, webhook, worker, sync, projection, shortcode, community page, moderation, read-only REST (`class-tol-rest.php`), reconcile (`class-tol-reconcile.php`), backup / restore (`class-tol-backup.php`), admin page, CLI. |
| `tests/run.php` | Parity tests against bizcity-platform (`BIZCITY_PLATFORM_DIR`). |
| `docs/` | Configuration, security model, operations, testing. |

## Before you push

```bash
BIZCITY_PLATFORM_DIR=../bizcity-platform php tests/run.php     # all ĐẠT (pass), including signature cases (needs sodium; use Docker)
find . -name '*.php' -print0 | xargs -0 -n1 php -l             # PHP 7.4 syntax
```

Changes to the webhook, sync, worker or projection: run the Docker multisite smoke test in [docs/testing.md](docs/testing.md) and report the results.

## Conventions

- Identifiers are in English. Comments and user messages are in Vietnamese with diacritics; public docs are in English with a Vietnamese README.
- Change stamps: `[YYYY-MM-DD HH:MM AM/PM Johnny Chu - Chu Hoàng Anh] <CODE> — <what changed>`. Take the time from the clock and never name an agent or model.
- Commits and PRs carry no AI attribution lines.

15. **Open BA (formerly Open Library) serves Open Neuralese assets; it never owns them.** <!-- [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA --> <!-- [2026-12-15 05:47 PM Johnny Chu - Chu Hoàng Anh] ON-POS --> Every asset keeps its identity, provenance, version, source, trust status and relationships as published by bizcity-platform. Do not add an asset type the signed manifest does not carry, do not raise a status, and do not show content beyond the contributor's consent.
