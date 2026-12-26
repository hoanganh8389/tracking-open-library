# Configuration

All settings are PHP constants in `wp-config.php`, except the built-in public signing key (below). The admin screen has no fields for them, so a user who can edit content cannot change the trust root, the secret or the data source.

| Constant | Default | Meaning |
|---|---|---|
| `BOL_WEBHOOK_SECRET` | none | Shared secret for `X-Hub-Signature-256`, at least 20 characters. Without it the webhook answers `503`. |
| `BOL_TRUSTED_KEYS` | built-in keys `bizcity-library-2026` and `open-ba-library-2026` <!-- [2026-12-25 08:46 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-CUTOVER C4 --> <!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 --> | JSON string in the `bizcity_library_trusted_keys@1` format (ed25519 public keys, status, publisher). If it is malformed, the plugin treats it as having no keys. |
| `BOL_ALLOW_UNSIGNED` | `false` | Accept `UNSIGNED` manifests. **Ignored when `wp_get_environment_type()` is `production`**, which is WordPress's default (ADR-0004 decision 4). |
| `BOL_OPEN_HUB_FRAME` | `true` | <!-- [2026-12-26 02:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-FRAME --> Pages with a plugin shortcode ask open-hub (`bizcity_open_hub_frame`) for its header and footer. No effect without open-hub. Set `false` to keep the theme header. |
| `BOL_SOURCE_BASE` | `https://raw.githubusercontent.com/hoanganh8389/open-ba` (before 0.22.0: `…/bizcity-platform`) | Where `library/` is read from. Must be `https://` on an allowed host. |
| `BOL_SOURCE_REF` | `main` | Branch or tag for `library/manifest.json`. Files are always read at the manifest's `source_sha`. |
| `BOL_SOURCE_REPO` | `hoanganh8389/open-ba` (before 0.22.0: `hoanganh8389/bizcity-platform`) | The manifest's `repo_slug` and `publisher.repo_slug` must equal this. |
| `BOL_ALLOWED_HOSTS` | `['raw.githubusercontent.com']` | Allowed hosts for sync, as an array or a comma-separated string. |
| `BOL_MAX_BODY` | `1048576` | Largest webhook body accepted, in bytes (`413` above it). |
| `BOL_MAX_SYNC_BYTES` | `33554432` | Largest total size of one generation. |
| `BOL_DISPLAY_TZ` | `Asia/Ho_Chi_Minh` | Timezone for dates, day windows and rankings. |
| `BOL_STALE_AFTER` | `7200` | Seconds since the last successful sync before the pages show **STALE** (minimum 600). |
| `BOL_COMMENT_RATE` | `5` | Comments per account per 10 minutes. The limit per (hashed) IP is 4× this. Moderators are exempt. |
| `BOL_REPORT_HOLD` | `3` | Distinct reporters needed to put an approved comment back on hold. |
| `BOL_API_RATE` | `120` | Read-only REST requests per minute per client (hashed IP), minimum 10. Over the limit: `429` with `Retry-After`. <!-- [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 --> |
| `BOL_WEBHOOK_FAIL_RATE` | `20` | Bad webhook signatures per minute per client (hashed IP, IPv6 per /64) before the webhook answers `429` without checking the HMAC. Minimum 5. <!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 --> |
| `BOL_QUEUE_MAX` | `5000` | Unfinished queue rows (`queued` + `leased`) before new deliveries get `503 queue_full`. GitHub retries, and reconcile recovers what is lost. Minimum 100. |
| `BOL_RECONCILE` | `true` | Hourly fetch of recent PRs from the public GitHub API to recover missed webhooks. Set `false` to turn it off. |
| `BOL_BA_PATH` | auto | Path of the Open BA page (`[open_ba]`), for example `/open-ba/`. Without it the plugin uses the first published page that holds the shortcode; with no such page, `/open-ba/` is not served. <!-- [2026-12-25 09:27 PM Johnny Chu - Chu Hoàng Anh] OPEN-BA-PAGES bước 3 --> |
| `BOL_LIBRARY_PATH` | auto | Path of the API page (`[bizcity_open_library]`), for example `/open-library/`. Without it the plugin uses the first published page that holds the shortcode, else `/open-library/`. <!-- [2026-12-11 08:14 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> |
| `BOL_GITHUB_CLIENT_ID` | none | Client ID of the GitHub OAuth App used to claim contributor pages. Without it (or the secret) claiming is off and no claim link is shown. <!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 --> |
| `BOL_GITHUB_CLIENT_SECRET` | none | Client secret of that OAuth App, at least 20 characters. Keep it only in `wp-config.php`. |
| `BOL_OAUTH_GITHUB_BASE`, `BOL_OAUTH_API_BASE` | `https://github.com`, `https://api.github.com` | Test-only overrides for a GitHub mock. **Ignored when the environment is `production`.** |
| `BOL_UNINSTALL_DROP` | `false` | Only when `true`, uninstall drops the plugin's tables, options and posts on every site. |

## Trusted keys

<!-- [2026-12-11 09:39 PM Johnny Chu - Chu Hoàng Anh] Q-LCL-12 -->
The plugin ships with the publisher's public key, so a site whose `wp-config.php` is locked (for example by a security plugin) still verifies signed data:

| key_id | public_key | publisher |
|---|---|---|
| `bizcity-library-2026` | `rsDPfLDGWAUVc4Y6gbo3rP3yoMIfdZ3MVtkKEykhaIg=` | `hoanganh8389/bizcity-platform` |
| `open-ba-library-2026` | `rsDPfLDGWAUVc4Y6gbo3rP3yoMIfdZ3MVtkKEykhaIg=` | `hoanganh8389/open-ba` |

Since 0.22.0 the default source is open-ba ([ADR-0008](https://github.com/hoanganh8389/bizcity-platform/blob/main/docs/adr/ADR-0008-open-ba-noi-cong-bo-thu-vien.md)). Both publishers share one generation counter, so switching the source never looks like a rollback. To go back to bizcity-platform, define `BOL_SOURCE_BASE` and `BOL_SOURCE_REPO` with the Platform values; Platform must then publish a generation higher than the active one.

The private key never leaves the publisher's machine. To replace or revoke the built-in key, define `BOL_TRUSTED_KEYS`, which replaces the whole list:

```php
define( 'BOL_TRUSTED_KEYS', '{"schema_version":"bizcity_library_trusted_keys@1","keys":[{"key_id":"bizcity-library-2026","alg":"ed25519","public_key":"<base64 raw 32 bytes>","status":"active","publisher_repo_slug":"hoanganh8389/bizcity-platform"}]}' );
```

To revoke a key, set its `status` to `revoked`. A manifest signed with a revoked key is then rejected as `REVOKED_KEY`, and the last good generation stays active.

## Staging without a signing key

```php
define( 'WP_ENVIRONMENT_TYPE', 'staging' );
define( 'BOL_ALLOW_UNSIGNED', true );
```

Pages show an "unsigned" badge, because a checksum without a signature shows that the data is intact but not where it came from.

## Claiming contributor pages (GitHub OAuth App)

<!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->
1. On GitHub, create an **OAuth App** (not a GitHub App) owned by the organization: *Settings → Developer settings → OAuth Apps → New*.
2. Homepage URL: the site's home. Authorization callback URL: `https://<site>/tracking-open-library/claim/callback/` (exactly; GitHub rejects any other redirect).
3. Put the client ID and a new client secret in `wp-config.php` as `BOL_GITHUB_CLIENT_ID` and `BOL_GITHUB_CLIENT_SECRET`.
4. Visit any contributor page: a "Claim with GitHub" link appears for visitors.

The app asks for no scopes, so GitHub shows only public profile access. The plugin never stores the token.

## Behind a proxy or CDN

<!-- [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 -->
Rate limits use `REMOTE_ADDR` only; `X-Forwarded-For` is never trusted. Behind a proxy, configure the web server so that `REMOTE_ADDR` is the real client, for example with `mod_remoteip` or nginx `real_ip` limited to the proxy's addresses. Otherwise every client shares one bucket.

## Memory

A page view loads the replay-filtered live set: about 85 MB at 8,000 events. Keep `memory_limit` at 128 MB or more, and at 256 MB or more above about 10,000 events. See [security-review-c06.md](security-review-c06.md).
