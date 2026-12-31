# Changelog

## [Unreleased]

## [0.30.2] — 2026-12-31

### Changed
- <!-- [2026-12-31 11:43 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI --> Library and Open BA pages hide links to internal documents and work codes from visitors.

## [0.30.0] — 2026-12-31

### Changed
- <!-- [2026-12-31 02:23 PM Johnny Chu - Chu Hoàng Anh] CONG-KHAI --> The tracking page, contributor pages, library pages and symbol activity show visitors totals, names, photos and contribution counts only. The event feed, pull request titles, filters, coverage and sync status are shown to administrators only. The REST API is unchanged.

## [0.29.0] — 2026-12-31

### Changed
- <!-- [2026-12-31 12:06 AM Johnny Chu - Chu Hoàng Anh] CONG-KHAI --> Verification results are internal: visitors who open `impact/`, `benchmark/` or `agents/` are sent (302) to the library home. The links, the sitemap entries and the "trust" section of a symbol page are shown to administrators only. Data, sync and REST are unchanged.

## [0.28.0] — 2026-12-30

### Added
- <!-- [2026-12-30 06:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-SEO --> Open BA topics with content are in the `bolref` sitemap, carry a description taken from the intent of a published Silk (never from an unpublished one), and output BreadcrumbList + TechArticle JSON-LD.
- `/open-ba/<domain>/` answers 301 to that domain's section on the Open BA page; an unknown domain answers 404.

### Changed
- Topics that have no content yet are `noindex`.

## [0.27.1] — 2026-12-29

### Changed
- <!-- [2026-12-29 10:37 PM Johnny Chu - Chu Hoàng Anh] OBF-1 --> Visible text on the community repositories page and the reference home says "Open Backend" instead of "OpenSilk". Text only: library keys (`open-silk`), REST, Silk IDs, signed data and the alias map are unchanged.

## [0.27.0] — 2026-12-27

### Added
- <!-- [2026-12-27 11:01 PM Johnny Chu - Chu Hoàng Anh] OBM-G4 --> Repo alias for the Open Backend rename: `schema/repo-aliases.json` (copy of bizcity-platform `schema/repo-alias/repo-aliases.json`, test T32). GitHub events that arrive under `hoanganh8389/open-backend` after the rename map to the existing `open-silk` entry with the same `event_id`; REST `?library=open-backend`, reference pages, catalog and the library shortcode resolve to `open-silk`. Library keys, Silk IDs and files are unchanged.

## [0.26.0] — 2026-12-26

### Added
- <!-- [2026-12-26 02:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-FRAME --> Pages that carry a plugin shortcode (`[bizcity_open_library]`, `[open_ba]`, `[tracking_open_library]`), and every sub-page routed through them (Silk pages, Open BA topics, impact, repos…), now ask open-hub for its header and footer through the `bizcity_open_hub_frame` filter. Before, open-hub framed only blog and account pages, so /open-ba/ and /open-library/ showed the theme's header. No effect without open-hub. Turn off with `define( 'BOL_OPEN_HUB_FRAME', false );`.

## [0.25.0] — 2026-12-26

### Added
- <!-- [2026-12-26 02:14 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-MENU --> Filter `bol_ba_status` for themes and plugins (open-hub adds an "Open BA" item to its Developers menu): `apply_filters( 'bol_ba_status', null )` returns `null` when there is no Open BA page or no `library/_ba/` in the active generation, otherwise `array( url, domains, topics, pages )`, read from the signed index and cached per generation.

## [0.24.1] — 2026-12-26

### Fixed
- <!-- [2026-12-26 12:21 PM Johnny Chu - Chu Hoàng Anh] LCL-PIN-COMMIT --> Sync could keep an old generation for a while after a new one was merged: the manifest was fetched by branch name from raw.githubusercontent.com, whose cache served a stale copy to WordPress (bizcity.vn received generation 46 while main already had 48). Sync now asks the GitHub API for the commit of the branch (`Accept: application/vnd.github.sha`) and fetches the manifest at that commit. If the API does not answer with a 40-character commit id, sync uses the branch name as before. The API only returns a commit id; the manifest is still checked by its signature.

## [0.24.0] — 2026-12-25

### Added
- <!-- [2026-12-25 10:28 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES chắt từ Silk --> Pages distilled from Silk (open-ba `docs/OPEN-BA-PAGE-v1.md` §4.4): a page model may carry `origin: "silk"`, with an empty flow and `built_from.page_source` = `catalog/silk-map.tsv`. Such a page shows a "Distilled from Silk" badge, the Silks with their status, and a "From the Silks" section filled from the signed `library/_silk/` the site has synced: flow, rules, example, limitations and notes of each public Silk. A Silk without consent shows its name, role and status only. The landing page marks these topics "From Silk". Pages without `origin` behave as before.

## [0.23.1] — 2026-12-25

### Fixed
- <!-- [2026-12-25 09:39 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bố cục --> `/open-ba/`: every topic table has the same fixed column widths (62 / 20 / 18 %), so the 20 domain tables line up. Topics with a page are bold red on a light row; topics without one are plain text, so the real pages stand out. "No page yet" is muted. Ledger tables on a topic page have fixed columns too. On phones the Silk column is hidden and tables size to content.

## [0.23.0] — 2026-12-25

### Added
- <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 --> `/open-ba/` business pages (open-ba `docs/TRANG-NGHIEP-VU.md`, step 3), read from the signed `library/_ba/` of the active generation. `/open-ba/` lists the domains and topics; `/open-ba/<domain>/<topic>/` renders one `open_ba_page@1`: Silks underneath (a Silk without consent shows name, repo and role only), flow with rule codes (rule text of a public Silk comes from the synced `library/_silk/`), ledgers, screens by role, progress with status derived from evidence, next steps and pinned sources. A topic without a page answers `200` with how to write one; an unknown topic answers `404` without a redirect.
- <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 --> The page model is checked against a closed allowlist (`TOL_Ba::parse_page`): only `kpi`, `table`, `note`, `steps` blocks; table cells are text, `{badge, tone}` or `{button}` with no link; every text is escaped; links are GitHub URLs pinned to a commit. A file that does not match shows "page could not be read" instead of a partial page.
- <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 --> Shortcode `[open_ba]` and constant `BOL_BA_PATH` choose the root page. English through the site's `/en/` translation prefix: English labels marked `no_translate`, Vietnamese content marked `lang="vi"` with a notice, noindex until the page source has an English version.
- <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 --> Admin status row "Trang Open BA"; test T29 (hostile models, escaping, real `library/_ba/`); read-only browser self-check `docs/tools/open-ba-selfcheck.js`.

## [0.22.0] — 2026-12-25

### Changed
- <!-- [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 --> Default source is now [open-ba](https://github.com/hoanganh8389/open-ba) (ADR-0008, cutover step C4): `BOL_SOURCE_BASE` `https://raw.githubusercontent.com/hoanganh8389/open-ba`, `BOL_SOURCE_REPO` `hoanganh8389/open-ba`. Sites that define these constants keep their values.
- <!-- [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 --> Built-in trusted keys: `open-ba-library-2026` (publisher `hoanganh8389/open-ba`) added; `bizcity-library-2026` (bizcity-platform) kept so the source can be switched back. A site that defines `BOL_TRUSTED_KEYS` must add the open-ba entry itself, or sync stops with `UNTRUSTED_KEY` and the last good generation stays active.
- <!-- [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 --> Test T13 checks both keys and the default source; with `BIZCITY_OPEN_BA_DIR` it also verifies and judges open-ba's real signed manifest.

## [0.21.3] — 2026-12-22

### Fixed
- <!-- [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX --> Search box on the reference landing page and repo pages fills the row (was shrunk to the placeholder width and cut off); the button matches its height.
- <!-- [2026-12-22 08:29 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-UX --> `/en/` landing page: own English text (labels, links, index table headers) marked `no_translate`, so the Transposh machine translation no longer turns "Hàm" into "Jaw" and "Hằng" into "Hang". Vietnamese output is unchanged. Detail pages (function, class, impact tables) still pass through Transposh.

## [0.21.2] — 2026-12-22

### Changed
- <!-- [2026-12-22 01:52 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA --> Display name **Open BA** (Open Business Analysis), formerly Open Library (owner 2026-12-22; repository hoanganh8389/open-ba). Page titles, breadcrumbs, Markdown headings for agents, the admin screen label and the CPT label say Open BA. **Unchanged:** plugin slug and folder, `/open-library/…` and `/tracking-open-library/…` paths, REST `/wp-json/bizcity-library/v1`, shortcode `[bizcity_open_library]`, `bol_*` tables, options, webhook HMAC, trusted keys, sync source (bizcity-platform). Moving the signed publisher to open-ba is a later release (bizcity-platform ADR-0008, open-ba docs/CUTOVER.md C4).

### Docs
- <!-- [2026-12-15 05:47 PM Johnny Chu - Chu Hoàng Anh] ON-POS --> README positions Open Library as the AI Knowledge & Capability Library (owner direction 2026-12-15): role, what it serves today, the seven Open Neuralese asset types with status, consent and source authority. Value block regenerated. No code change.

## [0.21.1] — 2026-12-16

### Fixed
- <!-- [2026-12-16 03:19 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-C10 --> Silk search on the site (`agent/silks?q=`, the Silk list filter) now follows the same rule as `find` in bizcity-platform: Vietnamese diacritics folded (đ → d), whole-word match, a Silk is kept when it matches at least half the words, id / title / keywords score above intent. Before, every word had to appear with its exact diacritics, so an agent typing without accents ("chon lo het han truoc") got NOT_FOUND although the local tool found the Silk. T18 now runs the labelled query set `schema/silk-library/silk-queries.vectors.json` with the same thresholds as Node.

## [0.21.0] — 2026-12-15

### Added
- <!-- [2026-12-15 10:59 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-11 --> Evidence and failure knowledge: reads `library/_neuralese/evidence-<repo>.json` (`open_neuralese_evidence@1`) and `failure-<repo>.json` (`open_neuralese_failure@1`) with the same item check as contracts (one kind table, `parse_assets`), on shared vectors from bizcity-platform. Routes `agent/evidence[/{owner}/{repo}/{run_id}]` and `agent/failure-maps[/{owner}/{repo}/{path id}]`, same level, budget and `format=md` rules; `llms.txt` lists both. T28 matches the routes through the WordPress delimiter.

### Changed
- T22 golden case follows the decided pricing silk (0.2.1: spec decided, only Q8 open, 2 conflicts).

## [0.20.0] — 2026-12-15

### Added
- MAT-14 ON-11: reads `library/_neuralese/contracts-<repo>.json` (`open_neuralese_contracts@1`), checked like bizcity-platform on the shared vectors. `agent/contracts` and `agent/contracts/{owner}/{repo}/{id}` (the id may contain `/`, e.g. `spine/app-lock`) with `level`, `budget`, `format=md`; context points at the blob pinned to the commit; `/llms.txt` lists the contracts. T27; 11 mutations caught.

## [0.19.1] — 2026-12-15

### Fixed
- `agent/frameworks/{owner}/{repo}/{id}` returned 404: WordPress matches routes with `@^…$@i`, so the `@` in the id ended the pattern. It is now `\@`. T26 matches the route through the same delimiter.

## [0.19.0] — 2026-12-15

### Added
- Reads `library/_neuralese/frameworks-<repo>.json` (`open_neuralese_frameworks@1`): one item per stable release of the core repo, checked like bizcity-platform (`frameworks.vectors.json`, 13 validation + 5 level-selection cases). An item must name its own repo's release page and manifest file, never self-certify (`trust.verification` null), and cite the source commit. <!-- [2026-12-15 08:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-10 -->
- `agent/frameworks` (newest first) and `agent/frameworks/{owner}/{repo}/{id}` (id like `open-silk@0.9.0`) with the same level and budget rules and `format=md`; the context level points at the release's `release-manifest.json`. `/llms.txt` lists the releases.
- Nothing changes on the site until bizcity-platform publishes the file (it is in the signed manifest from generation 32); older plugins ignore it.

## [0.18.1] — 2026-12-15

### Fixed
- The `format=md` header named `open_neuralese_library@1` even when the served file was `@2`; it now names the schema of the file the item came from. Test T25. <!-- [2026-12-15 07:50 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 HOTFIX -->

## [0.18.0] — 2026-12-15

### Added
- Reads `open_neuralese_library@2` as well as `@1`: each item may carry a `workflow` view of the Silk's flow section (steps, state transitions, the rules it cites), checked with the same rules as bizcity-platform (`base2` / `cases2` vectors). Card-only Silks get a card-only workflow. <!-- [2026-12-15 07:07 PM Johnny Chu - Chu Hoàng Anh] MAT-14 ON-09 -->
- `agent/silks/{owner}/{repo}/{id}?view=workflow` (JSON and `format=md`) with the same level and budget rules; a Silk without a flow section answers 404 `tol_no_workflow`. Search rows and `/llms.txt` say which Silks have a flow.
- Nothing changes on the site until bizcity-platform publishes `@2`; `@1` files keep working.

## [0.17.1] — 2026-12-15

### Fixed
- `agent/silks/…?format=md` answered 500: the response wrapper merged the Markdown response object as an array. It now passes through with the same ETag, cache and `nosniff` headers. Regression test T24 (`tests/serve-md.php`). <!-- [2026-12-15 04:44 PM Johnny Chu - Chu Hoàng Anh] ON-05 HOTFIX -->

## [0.17.0] — 2026-12-15

### Added
- `agent/silks/{owner}/{repo}/{id}?format=md`: the same level and budget rules as JSON, as plain Markdown (`text/markdown`) with the source, the reference-data notice and the status in a header. Over budget it says `BUDGET_TOO_SMALL` and the minimum; card-only threads say `NOT_SHARED`; nothing is cut to fit. <!-- [2026-12-15 04:34 PM Johnny Chu - Chu Hoàng Anh] ON-05 -->
- `/llms.txt`: an Open Library section (how to search and read Silk Threads within a budget, one line per published thread) through the filter `bizcity_open_hub_llms_sections`. Sites without a plugin that applies this filter are unchanged.

## [0.16.0] — 2026-12-15

### Added
- Silk Threads for agents: `agent/silks?q=` (cards with tokens per level) and `agent/silks/{owner}/{repo}/{id}?level=&budget=`. Over budget the API says so and returns the card; it never trims rules, open questions or conflicts. Reads the platform's pre-computed `_neuralese-*.json`, validated with the same vectors as the Node side (T22). Older plugins ignore that file. <!-- [2026-12-15 03:31 PM Johnny Chu - Chu Hoàng Anh] ON-05 -->

## [0.15.0] — 2026-12-14

### Added
- Reuse with a test receipt: `_reuse-*.json` from the platform is shown on the source thread and counted in portfolios, with links to the reusing thread and its receipt. No receipt means "Unknown", never 0. No score, no ranking. <!-- [2026-12-14 07:18 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 -->

## [0.14.1] — 2026-12-14

### Fixed
- Open Library pages with a language prefix (`/zh-tw/open-library/…`, `/en/…`) returned 404 next to a translation plugin that prefixes rewrite rules: our rules started with `^`, which then sat in the middle of the pattern. <!-- [2026-12-14 07:10 PM Johnny Chu - Chu Hoàng Anh] HUB-I18N -->

## [0.14.0] — 2026-12-14

### Changed
- Silk pages are always white with black text and red accents. The dark mode that followed the device setting is removed, and source file names no longer get the theme's grey chips. <!-- [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 -->

### Added
- Silk Threads of community repositories (`library/_silk_community/*.json`, published by the platform only when the owner declares `share.silk`). They are labelled "Community — not reviewed", are not indexed by search engines, are not in the sitemap and have no people portfolios. <!-- [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 -->

## [0.13.0] — 2026-12-14

### Added
- Contributor portfolios `/open-library/portfolio/<login>/` (noindex) and repository portfolios `/open-library/repos/<owner>/<repo>/`, plus `/vi/`. People come only from `library/_silk/_people-<repo>.json`, which the platform builds from `contributors: [gh:…]` in published Silk files. Counts and honest statuses only: no score, no rank, shared credit is not split. <!-- [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 -->

## [0.12.0] — 2026-12-14

### Added
- Silk Thread pages: `/open-library/silks/` (list and intent search) and `/open-library/silk/<owner>/<repo>/<id>/`, plus `/vi/` versions. Data comes only from `library/_silk/*.json` of the verified generation. A page shows the card; rules, flow and examples appear only when the index carries `content`, which the platform emits only for threads whose consent file covers content. Verified reuse is shown as unknown and business value as not measured. <!-- [2026-12-14 12:40 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 -->
- `silk` and `silks` are reserved names and can never be library names.

### Evidence
- `php tests/run.php` T1–T18 pass. A disposable WordPress (PHP 8.2) synced generation 24 from GitHub with a verified signature: list and FEFO pages 200, unknown thread 404. Screenshots: `docs/evidence/q-silk-3/` (real data).

## [0.11.0] — 2026-12-13

### Added
- Public page `/open-library/benchmark/` (and `/vi/`): search quality on three question sets including the hardest one, verification totals, and SilkBench status. Tokens and cost appear only when an arm has enough passing runs. <!-- [2026-12-13 12:46 AM Johnny Chu - Chu Hoàng Anh] LCL -->

## [0.10.0] — 2026-12-13

### Changed
- Search is now `bol_search@5`: it also reads a Vietnamese "when to use" line for the functions apps import (314). On 100 independent questions the right function is in the first five 65% of the time (24% without the lines). <!-- [2026-12-13 12:05 AM Johnny Chu - Chu Hoàng Anh] LCL -->

## [0.9.2] — 2026-12-12

### Changed
- Search is now `bol_search@4`: when fewer results than asked match every word, partial matches fill the remaining places after them. A single full match no longer hides the others. <!-- [2026-12-12 11:59 PM Johnny Chu - Chu Hoàng Anh] LCL -->

## [0.9.1] — 2026-12-12

### Changed
- Search is now `bol_search@3`, the same rules as bizcity-platform: when two results score the same, the one whose name has fewer words you did not ask for comes first. On 24 independent questions the right function is the first result 62.5% of the time (50% before); top five is unchanged at 75%. <!-- [2026-12-12 11:52 PM Johnny Chu - Chu Hoàng Anh] LCL -->

## [0.9.0] — 2026-12-12

### Added
- Public page `/open-library/agents/` (English) and `/open-library/vi/agents/`: AI agents that signed work in listed repositories, with each receipt, its pull request and whether the signed content matches the commit. Data: `library/_community/receipts.json`. Receipts are signed statements, not certification, and are not used in rankings. <!-- [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e -->
- Test T17.

## [0.8.1] — 2026-12-12

### Fixed
- The repository list was rejected whole above 2,000 entries, leaving an empty page. The page is now split into pages of 30, and the cap is 20,000 with the oldest dropped. <!-- [2026-12-12 07:01 PM Johnny Chu - Chu Hoàng Anh] MAT-10h -->

## [0.8.0] — 2026-12-12

### Added
- Public page `/open-library/repos/` (English) and `/open-library/vi/repos/` (Vietnamese): public repositories whose owners committed `.bizcity/open-agent.json` with sharing on. Data comes from `library/_community/repos.json` in the verified generation. Being listed is not a certification, and the page says so. <!-- [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — danh sách repo của cộng đồng -->
- Text written by repository owners is cleaned and escaped, outgoing links carry `ugc nofollow`, and none of it reaches the agent routes.
- Test T16.

### Changed
- A library can no longer be called `repos` or `agents` (R-LIM-9).

## [0.7.3] — 2026-12-12

### Fixed
- `bol_library_status` linked the community page at `/tracking-open-library/`, which is a 404 when the shortcode page lives elsewhere. The link is now the published page holding `[tracking_open_library]`. <!-- [2026-12-12 03:17 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — địa chỉ trang cộng đồng -->

## [0.7.2] — 2026-12-12

### Added
- Filter `bol_library_status`: the verified status of the latest release (claims with proof, critical gates, links) for themes and other plugins; `null` when there is no verified data. <!-- [2026-12-12 03:10 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — bol_library_status -->

## [0.7.1] — 2026-12-12

### Changed
- Search is now `bol_search@2`, the same rules as bizcity-platform (R-LA-16): a term must match from the start of a word, and results that match more of the query come first. On 24 new questions, the right function is in the first five results 75% of the time (70.8% before). <!-- [2026-12-12 02:56 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — bol_search@2 -->
- Test T9 evaluates the release named in the case file instead of a fixed one.

## [0.7.0] — 2026-12-12

LCL-ASSET: what the library has proven, and which test run proves it (bizcity-platform PHASE-005 · 35; owner decisions Q-LCL-24, Q-LCL-26, Q-LCL-27). <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — trang tác động và kiểm chứng -->

### Added
- Public page `/open-library/impact/` (English) and `/open-library/vi/impact/` (Vietnamese), with `hreflang`, canonical URL and sitemap entries. It shows:
  - what must be proven and what is proven, as two separate tables;
  - every claim, with the tests and the run behind it;
  - every imported run, including the ones that cannot be used as proof;
  - the indicators with value, baseline, sample, release and state; anything not measured shows a reason, never zero.
- `?lib_release=` shows the matrix of an older release (`noindex`).
- Symbol pages have a "Tin cậy" section with three separate answers: guidance, verification, adoption. They are never added into one score.
- `TOL_Impact` reads `library/_impact/` from the verified generation, checks the shape and **recounts every number**. A `PASS` without a passing test from a usable run, or a total that does not add up, rejects the whole file.

### Changed
- A library can no longer be called `impact`, `capability`, `intent`, `industry` or a language code: these are page paths (R-LIM-9).

## [0.6.3] — 2026-12-11

### Fixed
- Community page: the two ranking tables no longer overlap. Grid cells can shrink, tables scroll sideways, long asset ids wrap, and the narrow reading column widens as on the reference pages. <!-- [2026-12-11 11:31 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->

## [0.6.2] — 2026-12-11

LCL-META: the library now also tracks `@bizcity/platform`, `@bizcity/server` and `@bizcity/web-shell` (bizcity-platform generation 6). <!-- [2026-12-11 11:21 PM Johnny Chu - Chu Hoàng Anh] LCL-META -->

### Changed
- Deep entry points such as `@bizcity/platform/core/authz/engine` are accepted (up to nine segments).
- History: a release that did not track the symbol's package shows "chưa theo dõi" instead of "không", and "Có từ bản" says when tracking of the package started in that release.
- Test T14 covers tracking scope and deep entry points.

## [0.6.1] — 2026-12-11

### Fixed
- Reference pages are no longer squeezed by narrow page templates: when the page that holds `[bizcity_open_library]` uses a reading column (open-hub "Khung trống", 760px), the column widens to the outer container (`:has(.bol-ref)`). Kind lists scroll sideways on small screens and the package column no longer breaks mid-word. <!-- [2026-12-11 10:38 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->
- If the editor wrapped the shortcode in code formatting (`<p><code>…</code></p>`), the plugin removes that wrapper, so the page is no longer set in a monospace font with an empty grey box. Only the tags right next to the plugin's own markers are removed.

## [0.6.0] — 2026-12-11

LCL-REF: a function reference in the style of developer.wordpress.org/reference, built from the verified generation. <!-- [2026-12-11 10:15 PM Johnny Chu - Chu Hoàng Anh] LCL-REF -->

### Added
- `/open-library/<library>/`, `/<library>/<kind>/` and `/<library>/<kind>/<name>/`, with kinds `function`, `class`, `interface`, `type` and `const`.
  - The landing page adds a search box and one card per library with counts per kind.
  - Kind lists: A–Z letters, a package filter, a name search and pages of 100.
  - Symbol page: summary (or "no description yet", never guessed), signature, import line from the public entry point, a facts table, source link pinned to the release commit, history per release with the first release, other symbols in the same file, and the community block (activity and comments).
  - `?lib_release=` shows an older release with `noindex`. Two packages with the same name get a chooser page.
- No post per symbol: rows are cached per generation. An unknown name, kind or library returns a real `404`.
- Sitemap provider `bolref` lists the library, kind and symbol URLs of the latest release; `bol_asset` leaves the WordPress sitemap.
- Titles and canonical URLs for core, Yoast and Rank Math.
- Test T14: reference rows from the real bizcity-platform data.

### Changed
- Old `/tracking-open-library/<library>/<asset>/` URLs redirect with `301` to the symbol page; asset links point there too.
- Rewrite rules follow the page that holds `[bizcity_open_library]` and flush themselves when its slug or the library list changes.
- Test T6 accepts a signed real manifest: it must be VERIFIED with the built-in key, and the unsigned cases run on a copy without the signature.

## [0.5.3] — 2026-12-11

### Changed
- The publisher's public key `bizcity-library-2026` is built into the plugin (`TOL_Config::BUILTIN_TRUSTED_KEYS`), so sites with a locked `wp-config.php` verify signed data without configuration. `BOL_TRUSTED_KEYS` still replaces the list, including to revoke. <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 -->
- Test T13: the built-in key verifies the real signed `library/manifest.json`, and catches tampering and revocation.

## [0.5.2] — 2026-12-11

### Changed
- The API page moves to `/open-library/`; `bizcity.vn/developers/` stays with open-hub (owner decision, updates Q-LCL-10). <!-- [2026-12-11 08:14 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
  - Links from library, asset and community pages go to the published page that holds `[bizcity_open_library]`, cached for an hour and refreshed when a page is saved.
  - `BOL_LIBRARY_PATH` overrides the path; the fallback is `/open-library/`.

## [0.5.1] — 2026-12-11

### Changed
- The plugin is no longer network-only (`Network: true` removed). On multisite each site can activate it on its own; network activation still works. <!-- [2026-12-11 08:10 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->

## [0.5.0] — 2026-12-11

LCL-C07: voluntary runtime counts and verified GitHub profile claims (bizcity-platform standard LIBRARY-ACTIVITY 0.4.0-draft, §3c and §3d). <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->

### Added
- `TOL_Runtime` (`bol_runtime@1`) reads `library/_runtime/summary.json` from the verified generation.
  - The parser is strict: one malformed row or source and the whole file is ignored, so pages show "not measured".
  - Community page: a runtime counter and a "Most called (declared)" table. Only `production` counts; ranked by calls ↓, reporting repos ↓, asset id ↑. Coverage and sampling are shown, and sampled counts are never scaled up. Other environments are listed apart and not ranked.
  - Asset page: declared production calls in the last 30 days and all time.
  - REST `metrics` gains a `runtime` block; `runtime_calls` leaves `not_measured` once a summary exists.
- `TOL_OAuth`: a contributor who already has a page can claim it with GitHub OAuth at `/tracking-open-library/claim/`.
  - One-time state (64 hex) bound to an HttpOnly cookie, PKCE S256, empty scope, `allow_signup=false`.
  - The token is used for one `GET /user`, then revoked and dropped. Only `{login, at}` is stored, in the option `tol_claims`.
  - The page shows the avatar (built from the numeric id), the @handle and a badge. Rankings do not change (`bol_rank@1`).
  - Unlink by signing in again with `intent=unlink`, or with `wp tol claims remove <id>`.
  - At most 10 claim requests per minute per client.
- `wp tol claims list` and `wp tol claims remove <id>`.
- Test T12.

### Changed
- Rewrite rules are flushed once after a plugin update (option `tol_rules_version`).
- With `BOL_UNINSTALL_DROP`, uninstall also removes `tol_claims`, `tol_rules_version` and the claim transients.

### Fixed (found in the smoke test)
- Cancelling on GitHub showed a generic error. WordPress removes `$_GET['error']` during request parsing, so the callback now reads the query string.
- A refused or empty unlink no longer redirects to a contributor page that does not exist.

## [0.4.0] — 2026-12-11

LCL-C06: adversarial tests, reconcile, backup / restore, and the fixes from the security review. Full record: [docs/security-review-c06.md](docs/security-review-c06.md). <!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 -->

### Added
- `TOL_Reconcile`: hourly fetch of recent PRs from the public GitHub API, to recover missed webhooks.
  - It derives `merged` from `merged_at`, because the list API has no `merged` field.
  - It backs off exponentially on `403` / `429` and respects `X-RateLimit-*`.
  - It can be turned off with `BOL_RECONCILE`; `wp tol reconcile` runs it by hand.
- `TOL_Backup` (`bizcity_library_backup@1`): `wp tol export <file>` and `wp tol import <file>`.
  - An import checks the body hash, the origin of each event and every R-LA rule, then appends only.
  - It reports whether the projection hash after import equals the one in the backup.
- Webhook flood control: `BOL_WEBHOOK_FAIL_RATE` bad signatures per minute per client, then `429`.
- Queue cap: `BOL_QUEUE_MAX`, then `503 queue_full`.
- Tests T10 (adversarial) and T11 (review fixes).

### Changed
- DB version 3: `bol_events.live` stores the replay-filtered set computed by `refresh()`. Pages and REST read that column instead of filtering the whole ledger on every request.
- The metrics cache no longer stores the activity feed, and its key is projection hash + local date + parameters.
- `/metrics` and `/activity` answer `404` for a repo that is not tracked.
- REST and webhook rate limits count IPv6 clients per /64.
- Contributor pages are created only for people with a verified event or authorship of a merged PR, and are `noindex`. PR titles are shown only for merged PRs or verified events.
- Sync and refresh use MySQL `GET_LOCK`. An unchanged refresh writes no posts.
- `done` and `ignored` queue rows drop their body and are pruned after 30 days. Expired leases past `MAX_ATTEMPTS` become `failed`.

### Fixed
- Anchored regular expressions now use `D`. PCRE `$` matched before a final newline, so PHP accepted values that the Node reference rejects.
- Assets whose IDs differ only in case no longer share one post (MySQL compares `meta_value` case-insensitively).
- A database error while writing an event is no longer reported as a duplicate, so the event is no longer lost.
- Approving a held comment again clears its reporters.
- Array query parameters are ignored instead of being cast to `"Array"`.
- `/developers/` accepts change files named `<from>..<to>.json`.
- Uninstall deletes the options again; an inline comment had swallowed the call. It also clears transients and `_tol_reporters`.
- Network deactivation clears cron on every site; sites beyond the first 500 schedule their own cron.
- When activation fails, the error message is no longer empty.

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
