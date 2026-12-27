# Tracking Open Library

**English** · [Tiếng Việt](README.vi.md)

WordPress plugin that serves [Open BA](https://github.com/hoanganh8389/open-ba) (Open Business Analysis, formerly Bizcity Open Library) on [bizcity.vn/open-library/](https://bizcity.vn/open-library/) and adds community tracking. <!-- [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA — owner 2026-12-22: Open Library renamed Open BA; plugin slug, paths, REST, shortcode, tables and keys unchanged --> It receives GitHub webhooks, never writes back, verifies every snapshot it syncs and shows the result as rebuildable pages.

<!-- [2026-12-15 05:47 PM Johnny Chu - Chu Hoàng Anh] ON-POS — owner direction 2026-12-15: Open Library is the AI Knowledge & Capability Library; text from opensilk-growth brand/messaging.json › openLibrary / openNeuralese -->
**Open BA is the open-source business analysis library of Open Backend.** Where developers and agents look up business logic that is already solved (intents, workflows, rules, exceptions, controls) and the Business Silks, Trust Silks, functions and contracts behind it, through Open Neuralese, so nobody pays to rediscover it. Every asset keeps its identity, provenance, version, source, trust status and relationships; the source repository stays the authority and sharing needs the contributor's consent. Today: a 20-domain business map with draft playbooks in [open-ba](https://github.com/hoanganh8389/open-ba), Business Silks shared with consent, and public functions and contract symbols of Open Backend releases. Aiming for thousands of business cases; current counts come from the open-ba scoreboard. Names, URLs and the API keep "open-library" so existing links do not break.

Its long-term job is to serve all seven asset types of [Open Neuralese](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/standard/OPEN-NEURALESE-v1.md) (a draft standard). This plugin serves what bizcity-platform has published and signed; it never becomes the authority for an asset.

| Asset type | Status (Open Neuralese standard; this plugin serves Silk projections and function records) |
| --- | --- |
| Business Silk | implemented |
| Function | implemented |
| Contract | implemented for JSON Schemas at a pinned commit — `agent/contracts`; reads `open_neuralese_contracts@1` (bizcity-platform, open-silk) |
| Framework | implemented for stable releases of the core repo — `agent/frameworks`; reads `open_neuralese_frameworks@1`, live once the library publishes it |
| Workflow | partial — reads `open_neuralese_library@2` and serves `agent/silks/…?view=workflow`; live once the library publishes `@2` |
| Evidence | implemented — `agent/evidence`; reads `open_neuralese_evidence@1` (the 5 newest verification runs per kind and scope; the status is what the source repo declares, the library does not certify it) |
| Failure Knowledge | implemented in the plugin — `agent/failure-maps`; reads `open_neuralese_failure@1`. No data yet: bizcity-platform only has test fixtures, open-ketoan waits for its accounting team |

- `/open-library/` lists the public API (functions, types, constants) per release. It uses the `[bizcity_open_library]` shortcode, moved here from bizcity-web.
- `/open-library/<library>/<kind>/<name>/` is a reference page per symbol, like developer.wordpress.org/reference: signature, import line, source link, history per release and comments. `/open-library/<library>/<kind>/` lists a kind A–Z. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
- `/open-library/impact/` shows what the library has proven, on which release, and which test run proves it; unmeasured items say so. Vietnamese: `/open-library/vi/impact/`. <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — Q-LCL-27 -->
- `/open-library/repos/` lists public repositories whose owners chose to be listed. Vietnamese: `/open-library/vi/repos/`. <!-- [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e -->
- `/open-library/agents/` shows agents and the work they signed. Vietnamese: `/open-library/vi/agents/`. <!-- [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e -->
- `/open-library/silks/` lists Silk Threads (business knowledge) with intent search; `/open-library/silk/<owner>/<repo>/<id>/` is one thread. Content appears only when the contributor's consent covers it; verified reuse is shown as unknown and business value as not measured. Vietnamese: add `/vi`. <!-- [2026-12-14 05:14 PM Johnny Chu - Chu Hoàng Anh] POS-012 -->
- `/open-library/portfolio/<login>/` (noindex) and `/open-library/repos/<owner>/<repo>/` are contributor and repository portfolios: counts and honest statuses only, no score and no rank. Vietnamese: add `/vi`. <!-- [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] POS-012 -->
- `/open-ba/` lists business domains and topics; `/open-ba/<domain>/<topic>/` is one business page built from the signed `library/_ba/` of open-ba: flow, ledgers, screens by role and progress derived from evidence, with sample data only. A topic without a page answers `200` with how to write one; an unknown topic is `404`. Needs a published page holding `[open_ba]` (or `BOL_BA_PATH`). English: `/en/open-ba/…` through the site's translation plugin (labels in English, content in Vietnamese, noindex). Self-check: [docs/tools/open-ba-selfcheck.js](docs/tools/open-ba-selfcheck.js). <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 -->
- `/tracking-open-library/` is the community page (`[tracking_open_library]`). It shows data freshness, Today / 7 days / 30 days / All tabs, filters, counters, an activity feed with source links, and rankings by category with no composite score ([docs/ranking.md](docs/ranking.md)).
- `/tracking-open-library/<library>/` shows a library's pull requests, releases, API coverage and recent activity.
- `/tracking-open-library/<library>/<asset>/` now redirects (`301`) to the symbol page under `/open-library/`. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
- `/tracking-open-library/contributors/<github-id>/` lists a contributor's work by role: author, reviewer, opener and merger. The merger is never counted as the author.
- **Read-only REST API** at `/wp-json/bizcity-library/v1/` ([docs/api.md](docs/api.md)): libraries, assets, versions, search, activity and metrics, plus `agent/search` and `agent/assets/{id}` for coding agents. Agent responses carry only eleven allowlisted fields (exact import line, signature, description, role, source locator, where it is used), never comments or titles. Every response states the generation, signature state and freshness, and supports `ETag`. The same agent records exist as static files in bizcity-platform, so agents never depend on this website.
- **Claim your page** (optional): a contributor signs in with GitHub once; the page then shows their avatar and @handle with a badge. No token or email is kept, and rankings do not change.
- **Runtime calls** are shown only when apps report them voluntarily (`library/_runtime/summary.json`, declared and unverified). Until then the page says "not measured".
- **Comments** on library and asset pages require login and are stored as plain text. Every comment is held for review; users can report a comment, and a set number of reports puts it back on hold. Comments are rate-limited and every moderation action goes to the audit log. Comments are never evidence and never reach agents.

GitHub is the source of truth and [bizcity-platform](https://github.com/hoanganh8389/bizcity-platform) publishes the data. WordPress holds only a **projection**: the plugin can delete and rebuild it from the event ledger at any time ([ADR-0004](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/adr/ADR-0004-cpt-la-projection-so-su-kien-rieng.md)).

<!-- opensilk:campaign:start -->
<p align="center"><a href="https://github.com/hoanganh8389/awesome-kill-saas"><img src="https://raw.githubusercontent.com/hoanganh8389/opensilk-growth/main/brand/kill-saas-now.svg" alt="KILL SAAS NOW. 10 minutes. 90% done. If you want." width="720"></a></p>

**KILL SAAS NOW. 10 minutes. 90% done. If you want.**

**Kill one SaaS. Own your business.**

- **Own your customers** — [Open Cake](https://github.com/hoanganh8389/open-cake).
- **Own your sales** — [Open-Kiot](https://github.com/hoanganh8389/open-kiot) & [Open POS](https://github.com/hoanganh8389/open-pos).
- **Own your numbers** — [Open-Kế toán](https://github.com/hoanganh8389/open-ketoan).
- **Own your technology** — [Open Backend](https://github.com/hoanganh8389/open-backend).

**This repo: Stop Rediscovering.**

<sub>Kill means ending a subscription by choice, after you migrate, back up and accept the result. Keep your SaaS if it is the right choice.</sub>
<!-- opensilk:campaign:end -->

<!-- opensilk:value:start -->
> **AI has intelligence. Silks give it experience.**
>
> **Agent Less. Build More.** Why pay AI to solve the same problem twice?
>
> - **Less Rebuilding:** reuse the Open Backend foundation.
> - **Less Rewriting:** reuse capabilities from Open BA.
> - **Less Rediscovery:** reuse business knowledge through Silk Threads.
>
> **This repo — Less Rewriting:** serves Open BA functions and Business Silks to agents through Open Neuralese.
>
> [Try AgentLess Skill](https://github.com/hoanganh8389/agentless-skill#quick-start) · [Open Backend](https://github.com/hoanganh8389/open-backend) · [Open BA](https://bizcity.vn/open-library/) · [See the benchmarks](https://github.com/hoanganh8389/opensilk-benchmarks/blob/main/BENCHMARKS.md)
>
> **Open Backend — An open-source, self-hostable, experience-driven backend for developers and AI agents.** Open Neuralese, our open semantic standard for helping AI agents find and reuse business knowledge and capabilities, is a draft today. Correct books. Your own data.
<!-- opensilk:value:end -->

## How it works

```text
GitHub webhook ──HMAC──▶ /wp-json/bizcity-library/v1/github ──▶ bol_sync_queue (durable, 202)
                                                                   │ worker (lease, retry)
                                                                   ▼
bizcity-platform library/manifest.json ──verify──▶ bol_generations ─▶ bol_events (append-only) ──replay──▶ CPT pages
   files pinned to source_sha, sha256 checked        last good kept                same hash as Node
```

- **Contracts.** The plugin implements [`bizcity_library_activity@1` and `bizcity_library_manifest@1`](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/standard/BIZCITY-LIBRARY-ACTIVITY-v1.md) (rules R-LA-1…13 and R-LM-1…7) in plain PHP. It runs the **same test vectors** as the Node reference and must produce the **same projection hash**.
- **Webhook intake is read-only.** The plugin checks the HMAC over the raw body before it parses any JSON and accepts only `pull_request` and `pull_request_review`. A replayed delivery ID that arrives with a different body goes to quarantine. The plugin never calls the GitHub API with a token and never writes to GitHub.
- **Verified sync.** The trusted signing keys live in `wp-config.php` and never come from the downloaded data. Files are pinned to the manifest's commit and checked for size and sha256. A generation cannot go backwards. If any step fails, the plugin keeps the last good generation and records the failure as stale or quarantined.
- **Multisite.** Each site gets its own tables. A new site gets its tables when it is created.

## Install

Requires WordPress 6.0+ and PHP 7.4+ (sodium is bundled with WordPress).

1. Copy the plugin into `wp-content/plugins/tracking-open-library/` and activate it. On multisite, activate it on each site that needs it, or network-activate it for all sites. <!-- [2026-12-11 08:10 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
2. Add the configuration to `wp-config.php` ([docs/configuration.md](docs/configuration.md)):

   ```php
   define( 'BOL_WEBHOOK_SECRET', '…at least 20 random characters…' );
   ```

   The public key `bizcity-library-2026` is built in, so `BOL_TRUSTED_KEYS` is optional. Set it only to replace or revoke keys. <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 -->

3. Run `wp tol sync` (or use **Tools → Tracking Open BA → Sync now**).
4. Create a page at `/open-library/` (any path works; the plugin finds the published page that holds the shortcode, or set `BOL_LIBRARY_PATH`) with the content `[bizcity_open_library]`, and a page at `/tracking-open-library/` with `[tracking_open_library]`.
5. In GitHub, point a webhook (content type `application/json`, the same secret, events *Pull requests* and *Pull request reviews*) at `https://<site>/wp-json/bizcity-library/v1/github`.

> **Signing status.** bizcity-platform does not sign `library/manifest.json` yet (open question Q-LCL-12). Under ADR-0004 a **production** site activates only `VERIFIED` generations. A staging site can accept unsigned data by setting `BOL_ALLOW_UNSIGNED` together with `WP_ENVIRONMENT_TYPE` set to `staging`; its pages then show an "unsigned" badge.

## Commands

```bash
wp tol sync [--force]      # fetch and verify a new generation
wp tol worker [--limit=N]  # process queued webhooks
wp tol status              # active generation, queue, projection hash
wp tol replay              # rebuild the CPT pages from the local ledger
wp tol reconcile           # recover missed PR events from the GitHub API
wp tol export <file>       # back up the event ledger (bizcity_library_backup@1)
wp tol import <file>       # restore: verified, append-only
wp tol claims list         # claimed contributor pages
wp tol claims remove <id>  # unlink gh:<id> (admin)
```

## Tests

```bash
php tests/run.php          # needs bizcity-platform next to this repo, or BIZCITY_PLATFORM_DIR
docker run --rm -v "$PWD:/p" -v "$PWD/../bizcity-platform:/bp" -e BIZCITY_PLATFORM_DIR=/bp php:8.2-cli php /p/tests/run.php
```

`tests/run.php` checks fourteen things against bizcity-platform (T15–T29 cover later features; T29 reads open-ba's `library/_ba/` from `BIZCITY_OPEN_BA_DIR` or `../open-ba` when present):

1. The schema is identical to the platform's copy.
2. All 64 contract vectors pass.
3. All 23 GitHub normalizer cases pass.
4. The signed fixture verifies, and four replay orders give the Node hash.
5. Replaying the real ledger gives the Node hash.
6. The real `library/manifest.json` gets the expected verdicts.
7. The webhook gate handles every case correctly.
8. Metrics and rankings (`bol_rank@1`) are correct and reproducible: VN day boundaries, the merger is not credited as the author, and duplicates, conflicts and retractions do not inflate anything.
9. The agent serializer and search (`bol_search@2`) give the same results as Node: shared vectors, all real records unchanged by re-serialization, and every search evaluation case ranked identically.
10. Adversarial inputs are refused:
    - reconcile and backoff;
    - backup round trip, truncation, tampering and foreign origin;
    - JSON depth;
    - malicious webhook headers;
    - malicious manifest paths.
11. The security-review fixes hold:
    - the cached feed equals the computed feed;
    - IPv6 /64 buckets;
    - change-file names;
    - contributor pages only for trusted people;
    - hidden titles;
    - no trailing-newline matches.
12. Runtime counts (`bol_runtime@1`) parse strictly and rank as documented; claim checks (PKCE against a Node value, state and code patterns, profile filtering, the claim decision, avatar URL) hold.
13. The built-in public key verifies the real signed `library/manifest.json`, and catches tampering and revocation.
14. Reference rows from the real data: every symbol becomes a row, A–Z order, case-sensitive lookup, re-exports imported from the public entry point, `import type` for interfaces and types, source links pinned to a full SHA, unsafe paths and entries dropped, package and letter filters, history per release. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->

See [docs/testing.md](docs/testing.md) for the WordPress multisite smoke test.

## Documentation

- [REST API](docs/api.md): endpoints, envelope, agent record, search, caching and limits.
- [Configuration](docs/configuration.md): every `BOL_*` constant and its default.
- [Security model](docs/security-model.md): trust boundaries, what is verified, threats and responses.
- [Operations](docs/operations.md): endpoints, data, retention, uninstall, incident runbook.
- [Testing](docs/testing.md): parity tests and the Docker multisite smoke test.
- [Security review C06](docs/security-review-c06.md): findings, fixes, red-team results, performance.
- [Ranking](docs/ranking.md): every counter and ranking, windows, tie-breaks, exclusions.
- [AGENTS.md](AGENTS.md): rules for AI agents and contributors.

<!-- opensilk:scoreboard:start -->
## Vision and scoreboard for AI-built business applications

**Vision:** Anyone can build and own trustworthy software with AI.

**Mission:** Democratize ownership of technology, data and business operations, so people and AI can build, use, replace and upgrade applications independently as one continuous, trusted, self-owned system.

**North Star:** Time and cost to turn a business intent into a correct, safe, verifiable and maintainable result, not lines of code generated.

| North Star metric | D90 target | D365 target |
| --- | ---: | ---: |
| PE03 · Cost per accepted app reduction | ≥ 40 % | ≥ 60 % |
| PE04 · Time to trusted app reduction | ≥ 50 % | ≥ 70 % |
| AD11 · Organic agent selection rate | ≥ 15 % | ≥ 35 % |
| BR03 · Business reuse rate | ≥ 40 % | ≥ 65 % |
| FW01 · Verified learning conversion | ≥ 75 % | ≥ 95 % |
| FW03 · Known error recurrence | ≤ 15 / 1000 runs | ≤ 4 / 1000 runs |
| TR08 · Context continuity task success | ≥ 90 % | ≥ 98 % |
| AP01 · Repeat adoption | ≥ 35 % | ≥ 60 % |
| AP03 · Verified cross-app agent task rate | ≥ 90 % | ≥ 98 % |

<sub>D90 and D365 targets. Live status, evidence and all 59 metrics: [Open Backend Agent Adoption Scoreboard](https://github.com/hoanganh8389/opensilk-growth/blob/main/reports/scoreboard.md) · strategy: [Bizcity Agent-Centric](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/strategy/BIZCITY-AGENT-CENTRIC-STRATEGY.md).</sub>
<!-- opensilk:scoreboard:end -->

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

<!-- opensilk:footer:start -->
---

## [KILL SAAS NOW](https://github.com/hoanganh8389/awesome-kill-saas)

**10 minutes. 90% done. If you want.**

Kill one SaaS. Own your business.

- **Own your customers** — [Open Cake](https://github.com/hoanganh8389/open-cake).
- **Own your sales** — [Open-Kiot](https://github.com/hoanganh8389/open-kiot) & [Open POS](https://github.com/hoanganh8389/open-pos).
- **Own your numbers** — [Open-Kế toán](https://github.com/hoanganh8389/open-ketoan).
- **Own your technology** — [Open Backend](https://github.com/hoanganh8389/open-backend).

Start with 90% done. Aim for up to 90% fewer AI tokens.

Tools of the campaign: [Clone Everything](https://github.com/hoanganh8389/clone-everything) · [Excel to Anything](https://github.com/hoanganh8389/excel-to-anything) · [Screenshot to Anything](https://github.com/hoanganh8389/screenshot-to-anything) · [HTML to Anything](https://github.com/hoanganh8389/html-to-anything) · [AgentLess](https://github.com/hoanganh8389/agentless-skill).

**[Powered by Open Backend](https://github.com/hoanganh8389/open-backend).**

⭐ [Star Open Backend on GitHub](https://github.com/hoanganh8389/open-backend) · [Report an issue](https://github.com/hoanganh8389/tracking-open-library/issues) — Built in the open by the Open Backend maintainers.
<!-- opensilk:footer:end -->

<!-- opensilk:contact:start -->
**Contact:** Johnny Chu (Chu Hoàng Anh)

📞 0931576886 · ✉️ [hoanganh.itm@gmail.com](mailto:hoanganh.itm@gmail.com) · [x.com/hlvchu](https://x.com/hlvchu) · [x.com/johnnychubiz](https://x.com/johnnychubiz) · [bizcity.vn](https://bizcity.vn)
<!-- opensilk:contact:end -->
