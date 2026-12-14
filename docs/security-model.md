# Security model

## Trust boundaries

| Input | Trusted for | Checked by |
|---|---|---|
| GitHub webhook body | Nothing until the HMAC matches. After that, only the typed fields (ids, numbers, SHAs, timestamps) | `TOL_Webhook::gate` (size, HMAC over the raw body with `hash_equals`, headers), then `TOL_Rules::from_github` (R-LA-12) and `check_activity` (R-LA-1…11) |
| `library/manifest.json` | File list, sizes, hashes. The source is proven only when the signature is `VERIFIED` | `TOL_Sync::judge`: schema, R-LM-2…6, publisher repo, no generation rollback, ed25519 signature against `BOL_TRUSTED_KEYS` |
| Library files | Their bytes, once size and sha256 match the manifest | `TOL_Rules::check_file` (R-LM-5); files are read at `source_sha`, never at a moving branch |
| GitHub OAuth callback <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> | Only the numeric id and login of the signed-in account, after state, cookie and PKCE checks | `TOL_OAuth::callback`: one-time state bound to an HttpOnly cookie, PKCE S256, token used once for `GET /user` then revoked, `profile()` keeps only `id` and `login` |
| `library/_runtime/summary.json` | Declared counts only (`provenance: declared`), never evidence | `TOL_Runtime::parse`: closed shape, one bad row rejects the file; the platform's `library-runtime.mjs check` runs before publishing |
| `library/_impact/summary.json`, `library/_impact/<library>/<release>.json` <!-- [2026-12-12 02:43 PM Johnny Chu - Chu Hoàng Anh] LCL-ASSET — Q-LCL-27 --> | Claims, tests and runs of one release | `TOL_Impact`: closed shape, every count recomputed, a `PASS` needs a passing test from a finished run on a clean tree at the release commit; one error rejects the file. Only releases listed in the summary can be opened |
| `library/_silk/<repo>.json` <!-- [2026-12-14 12:40 AM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 --> | What a source repository declared about a Silk Thread at a pinned commit. Status is not certified; every string is written by strangers | `TOL_Silk`: closed shape, one bad row rejects the file; links must be pinned `github.com` URLs; all text is escaped on output; never read by agent routes or rankings. Withdrawal removes the thread at the next synced generation |
| `library/_silk/_people-<repo>.json` <!-- [2026-12-14 05:03 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 --> | Which GitHub logins a source repository declared as contributors of a published thread | `TOL_Silk::parse_people`: closed shape, login pattern, only threads currently published; person pages are `noindex` |
| Community Silk (`library/_silk_community/`): text written by strangers | Same closed shape and escaping; suspicious text dropped by the platform; labelled not reviewed; noindex, out of the sitemap, never in agent views <!-- [2026-12-14 05:40 PM Johnny Chu - Chu Hoàng Anh] Q-SILK-3 --> |
| `library/_community/repos.json` <!-- [2026-12-12 06:52 PM Johnny Chu - Chu Hoàng Anh] MAT-10e --> | That the owner committed a consent file at `consent_sha`. Names and descriptions are written by strangers | `TOL_Repos`: closed states, one bad row rejects the file; text is cleaned, embedded instructions dropped, output escaped, links `ugc nofollow`; never read by agent routes (test T16) |
| `library/_community/receipts.json` <!-- [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e --> | That the holder of an agent key signed a statement about a commit | `TOL_Receipts`: closed values, only listed repositories, no free text; never read by agent routes or rankings (test T17) |
| Built-in public key <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 --> | Signatures by `bizcity-library-2026` for `hoanganh8389/bizcity-platform` | `TOL_Config::BUILTIN_TRUSTED_KEYS`, used when `BOL_TRUSTED_KEYS` is not set. Changing it requires a plugin release. Anyone who can write plugin files can already change any code, so this adds no new attack path. |
| `wp-config.php` constants | Trust root (keys, secret, source) | Not editable from the admin screen |

## What the plugin never does

- Write to GitHub, or call the GitHub API with a token, except the single `GET /user` and the token revocation of a claim the visitor started. <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
- Read PR bodies, comments or URLs. A person appears as `gh:<numeric id>` with a role; a handle and avatar appear only after that person claims the page.
- Keep a title that contains markup, a URL, an email address, a secret pattern, control characters or bidi characters. Such titles are dropped, not "cleaned" (R-LA-6).
- Activate an `UNSIGNED` generation on production.
- Use `postmeta` as the event store or for de-duplication (ADR-0004).
- Expose the CPTs through the REST API (`show_in_rest` is false) or allow them to be edited by hand. The plugin's own REST routes ([api.md](api.md)) are `GET` only and read projected fields and verified files, never `postmeta` or comments.
- Put comments, PR or issue titles, handles, HTML or URLs into an agent response, or turn retrieved text into tools, permissions or actions.

## Threats and responses

| Threat | Response |
|---|---|
| Forged webhook | `401` before any JSON is parsed. |
| Replayed delivery | The same body is a `duplicate`. A different body under the same delivery ID gets `409` and is stored separately as `quarantined`; the original row is not overwritten. |
| Same event key with different facts | Both versions go to the ledger, and replay quarantines **every** version of that key (R-LA-10, R-LA-13). |
| Old event arriving late | Replay folds by `(occurred_at, event_id)`, takes the latest release by semver, and a merged PR never goes back to open. |
| Tampered or partial sync, CDN lag | The sha256 does not match, the generation is quarantined and the last good generation stays active. |
| Rollback to an older snapshot | A generation lower than the active one is quarantined. The same generation with a different scope is also quarantined. |
| Fork or wrong publisher | The manifest's `repo_slug` and `publisher.repo_slug` must equal `BOL_SOURCE_REPO`. The signature must also come from a key whose `publisher_repo_slug` matches. |
| SSRF through the source URL | Only `https://` on `BOL_ALLOWED_HOSTS`, through `wp_safe_remote_get`, with redirects off and a size cap. |
| Oversized input | 8192 bytes per event (R-LA-8), `BOL_MAX_BODY` per webhook, `BOL_MAX_SYNC_BYTES` per generation. |
| Admin CSRF | Both admin actions require `manage_options` and a nonce. |
| Comment XSS, spam or prompt injection | Login required; HTML stripped on save and text escaped on display; no auto-links and no author URL; pingbacks refused; 2000-character and UTF-8 checks; rate limit per account and per hashed IP; every comment held for review; reports with a per-user nonce; audit log. Comments are never evidence, metrics or agent input. |
| Prompt injection or RAG poisoning through the agent API <!-- [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 --> | Agent routes use a separate serializer (`TOL_Agent::asset`): eleven allowlisted fields rebuilt from the verified view, text cleaned again, suspected embedded instructions `withheld`, a `notice` that the content is data. Comments never reach these routes (smoke test step 13). The API is read-only and grants nothing. |
| API abuse | Schema-validated parameters (patterns, enums, bounds) before any read; pagination caps; `BOL_API_RATE` per hashed IP; `ETag` / `304`; data cached per generation. |
| Login CSRF / sending a victim a callback link <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> | State is 32 random bytes, stored hashed for 10 minutes, deleted on first use, and must match the hash of an HttpOnly `SameSite=Lax` cookie set by the same browser at start. Any mismatch answers "expired" and changes nothing. |
| Stolen authorization code | PKCE S256: the verifier never leaves the server. The redirect URI is fixed. |
| Token leak | Empty scope; the token lives in one local variable, is revoked with `DELETE /applications/{client_id}/token` right after `GET /user`, and is never logged or stored. |
| Claiming someone else's page | The account claims only its own numeric id; only ids that already have a page (trusted people) can be claimed. A claim never changes rankings. |
| Profile data injection (name, avatar URL, email) | Only `id` (integer) and `login` (`^[A-Za-z0-9-]{1,39}$`) are read; the avatar URL is built from the id. |
| Claim endpoint abuse | 10 requests per minute per client (hashed IP); GitHub base URLs cannot be overridden on production. |
| Inflated or malicious runtime counts | Counts are labelled declared and unverified, production only, never extrapolated; one bad row rejects the whole file; the file reaches the site only through a reviewed PR and a verified generation. |
| Webhook flood, queue flooding <!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 --> | `429` after `BOL_WEBHOOK_FAIL_RATE` bad signatures per minute per client (IPv6 per /64), checked before the HMAC; `503` above `BOL_QUEUE_MAX` unfinished rows; finished rows drop their body and are pruned. |
| Lost webhooks | Hourly reconcile from the GitHub API, with the same event keys, so nothing is double-counted. |
| CPU or storage DoS through pages and REST | The live set is precomputed at refresh; the metrics cache has a bounded key space (projection hash + day + known parameters) and holds no feed; an unknown `repo` gets `404`. |
| Contributor-page and title spam | Pages only for people with a verified event or a merged PR as author, always `noindex`; titles of unmerged PRs are not shown. |
| Newline smuggling (`"x\n"` passing `^…$`) | Every anchored pattern uses PCRE `D`, matching JavaScript, so the PHP and Node checks agree. |
| Data loss | `wp tol export` / `import` (append-only, verified). Uninstall keeps data unless `BOL_UNINSTALL_DROP`. |
| Ranking gaming | Only replay-filtered events count, so duplicates and conflicts are excluded. Several reviews of one PR count once. Mergers and openers are not authors. There is no composite score and no LOC, commit or star counts ([ranking.md](ranking.md)). |

## Parity

The PHP rules are a port of the Node reference in bizcity-platform `tools/library-activity.mjs`. `tests/run.php` runs the platform's own vectors and compares projection hashes. If the two implementations disagree on any case, the tests fail.
