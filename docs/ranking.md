# Metrics and rankings: `bol_rank@1`

This page shows exactly how the community page (`[tracking_open_library]`) counts and ranks, so anyone can recompute the result. The implementation is `includes/core/class-tol-metrics.php`; `tests/run.php` T8 checks it.

## Principles

- **One table per metric. There is no composite score.** Any future weights need the owner's approval, calibration and an audit.
- **Never measured:** commits, lines of code, stars, the number of new functions.
- **Unmeasured is not zero.** Metrics with no evidence source are listed as *not measured*: runtime calls (until a runtime summary exists, below), agent lookups, domain experts, docs, tests, and contributors per asset.
- **Reproducible.** Recomputing from the same ledger, algorithm version, time and timezone gives the same result. Shuffling the input changes nothing.

## Input

The events are those that survive replay (`TOL_Rules::live`, rule R-LA-13):

- invalid events are dropped;
- exact duplicates count once;
- if one key appears with two payload hashes, every version of that key is quarantined and none is counted;
- an event named in another event's `supersedes` is retracted.

The live set is the local ledger: the synced platform events plus the webhook events.

## Windows

Days are local dates in `BOL_DISPLAY_TZ` (default `Asia/Ho_Chi_Minh`) and the page shows the timezone.

| Window | Range |
|---|---|
| Today | The current local date. |
| 7 days | The current date and the 6 dates before it. |
| 30 days | The current date and the 29 dates before it. |
| All | The whole ledger. |

The **previous window** is the period of the same length just before. "Now" is rounded down to 5 minutes, and results are cached for 5 minutes.

## Counters (inside the window; repo filter = repo of the event)

| Counter | Definition |
|---|---|
| PRs opened | `pr.opened` events (a reopen is a separate key). |
| PRs merged, verified / pending | Distinct `repo#pr` with `pr.merged`. Verified if any merge event for that PR is `verified` (REST API); otherwise pending (webhook only). |
| PRs closed unmerged | `pr.closed_unmerged` |
| Reviews | `pr.reviewed` events. |
| Releases | `release.published` |
| New / changed / retired assets | Asset ids in `asset.created` / `asset.changed` / `asset.deprecated` and `asset.removed`. |
| Verified fixes / optimizations | Asset ids in `asset.fixed` / `asset.optimized` with `verification_state = verified` only. These are emitted only with a checked regression or benchmark; the plugin never infers them from titles. |
| New reuse edges, verified / observed | Edge = (consuming repo, asset). Counted on the **first day the edge was seen**. The same edge seen again at a new commit is not new. Repo filter = consuming repo. |
| Active repos / contributors | Distinct repos / people ids with an event in the window. |

## Rankings

Ties are always broken by id, ascending.

| Table | Ranked by |
|---|---|
| Most reused | 1. Repos with a **verified** edge to the asset, as of the end of the window. 2. Verified reuse events. The table also shows repos with an observed-only edge, which do not count toward the rank. |
| Rising (not for "All") | 1. New verified edges in the window. 2. The change against the previous window. |
| Most fixed / most optimized | Verified events in the window, as two separate tables. |
| PR authors | 1. Distinct merged PRs **authored**, verified. 2. Pending. The **merger and the opener are not authors.** |
| Reviewers | Distinct PRs reviewed. Several reviews on one PR count once. |
| Reuse by primary role | Verified edges grouped by the asset's primary role from the release inventory, with an **UNKNOWN** bucket. Secondary roles are not double-counted. |

## Runtime calls: `bol_runtime@1`

<!-- [2026-12-11 07:53 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 -->

Source: `library/_runtime/summary.json` (`bizcity_library_runtime_summary@1`), built by bizcity-platform from monthly files that apps send by PR. Counts are **declared by the app and not verified**.

- Rows are `[date, asset_id, release, consumer, environment, calls]`. A row is in the window when its date is inside `TOL_Metrics::range` for the window.
- Only `production` rows count. Other environments are summed per environment and shown apart, never ranked.
- "Most called": 1. calls ↓, 2. distinct reporting repos ↓, 3. asset id ↑.
- Coverage is shown per reporting repo (instances reporting / total, full or sampled with its rate). **Sampled counts are never scaled up** and nothing is extrapolated to all installs.
- Runtime calls are a separate table. They never feed `bol_rank@1`.

## Claimed profiles

A claim (GitHub OAuth) shows the avatar, @handle and a badge next to the numeric id. It changes no number and no position in any table.

## Exclusions and limits

- People are numeric GitHub ids. A person who claims their page also shows an avatar and @handle (LCL-C07); ranking still uses the id.
- Removing a reuse edge has no event type yet, so edges are only ever added.
- Comments are **never** metrics, evidence or agent input.
- Suspected gaming (repeated PRs, collusion) is flagged for human review, never penalized automatically. To appeal, submit a correcting event through review.
