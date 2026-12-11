# Configuration

All settings are PHP constants in `wp-config.php`. The admin screen has no fields for them, so a user who can edit content cannot change the trust root, the secret or the data source.

| Constant | Default | Meaning |
|---|---|---|
| `BOL_WEBHOOK_SECRET` | none | Shared secret for `X-Hub-Signature-256`, at least 20 characters. Without it the webhook answers `503`. |
| `BOL_TRUSTED_KEYS` | none | JSON string in the `bizcity_library_trusted_keys@1` format (ed25519 public keys, status, publisher). If it is malformed, the plugin treats it as having no keys. |
| `BOL_ALLOW_UNSIGNED` | `false` | Accept `UNSIGNED` manifests. **Ignored when `wp_get_environment_type()` is `production`**, which is WordPress's default (ADR-0004 decision 4). |
| `BOL_SOURCE_BASE` | `https://raw.githubusercontent.com/hoanganh8389/bizcity-platform` | Where `library/` is read from. Must be `https://` on an allowed host. |
| `BOL_SOURCE_REF` | `main` | Branch or tag for `library/manifest.json`. Files are always read at the manifest's `source_sha`. |
| `BOL_SOURCE_REPO` | `hoanganh8389/bizcity-platform` | The manifest's `repo_slug` and `publisher.repo_slug` must equal this. |
| `BOL_ALLOWED_HOSTS` | `['raw.githubusercontent.com']` | Allowed hosts for sync, as an array or a comma-separated string. |
| `BOL_MAX_BODY` | `1048576` | Largest webhook body accepted, in bytes (`413` above it). |
| `BOL_MAX_SYNC_BYTES` | `33554432` | Largest total size of one generation. |
| `BOL_DISPLAY_TZ` | `Asia/Ho_Chi_Minh` | Timezone for dates, day windows and rankings. |
| `BOL_STALE_AFTER` | `7200` | Seconds since the last successful sync before the pages show **STALE** (minimum 600). |
| `BOL_COMMENT_RATE` | `5` | Comments per account per 10 minutes. The limit per (hashed) IP is 4× this. Moderators are exempt. |
| `BOL_REPORT_HOLD` | `3` | Distinct reporters needed to put an approved comment back on hold. |
| `BOL_API_RATE` | `120` | Read-only REST requests per minute per client (hashed IP), minimum 10. Over the limit: `429` with `Retry-After`. <!-- [2026-12-11 06:44 PM Johnny Chu - Chu Hoàng Anh] LCL-C05 --> |
| `BOL_UNINSTALL_DROP` | `false` | Only when `true`, uninstall drops the plugin's tables, options and posts on every site. |

## Trusted keys example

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
