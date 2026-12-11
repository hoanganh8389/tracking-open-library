<?php
/**
 * [2026-12-11 05:55 PM Johnny Chu - Chu Hoàng Anh] LCL-C04 — số đo + xếp hạng theo hạng mục, thuật toán bol_rank@1 (PHASE-005 · 32 §5). Thuần PHP, không WordPress.
 * Tái lập được: cùng sổ (sau lọc replay TOL_Rules::live) + cùng phiên bản thuật toán + cùng "bây giờ" và múi giờ ⇒ cùng kết quả. Mô tả công khai: docs/ranking.md.
 *   - KHÔNG có điểm tổng hợp; mỗi bảng một số đo, mẫu số / khung thời gian / luật hoà ghi kèm.
 *   - Không dùng số commit / LOC / star / số function tạo mới. Người merge KHÔNG được tính là tác giả; người mở PR không tính là tác giả.
 *   - Chưa đo ⇒ null (hiện "chưa đo"), không bao giờ 0 giả.
 *
 * @package TrackingOpenLibrary
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Metrics {
	const VERSION = 'bol_rank@1';
	const WINDOWS = array( 'today' => 1, '7d' => 7, '30d' => 30, 'all' => 0 );
	const KINDS   = array( 'pr', 'asset', 'release', 'reuse' );
	/** Số đo chưa có nguồn bằng chứng ở bản này — hiện "chưa đo". */
	const NOT_MEASURED = array( 'runtime_calls', 'agent_lookups', 'domain_contributors', 'docs_contributors', 'test_contributors', 'asset_contributors' );

	/** Ngày địa phương (Y-m-d) của một mốc UTC ISO. */
	public static function day( $iso, $tz ) {
		$d = new DateTime( $iso, new DateTimeZone( 'UTC' ) );
		$d->setTimezone( new DateTimeZone( $tz ) );
		return $d->format( 'Y-m-d' );
	}

	/** Khoảng ngày [từ, đến] của cửa sổ, và khoảng liền trước cùng độ dài. 'all' ⇒ null. */
	public static function range( $window, $now, $tz ) {
		$n = isset( self::WINDOWS[ $window ] ) ? self::WINDOWS[ $window ] : 7;
		if ( ! $n ) return array( null, null );
		$today = new DateTime( '@' . $now ); $today->setTimezone( new DateTimeZone( $tz ) );
		$to   = $today->format( 'Y-m-d' );
		$from = ( clone $today )->modify( '-' . ( $n - 1 ) . ' days' )->format( 'Y-m-d' );
		$pto  = ( clone $today )->modify( '-' . $n . ' days' )->format( 'Y-m-d' );
		$pfr  = ( clone $today )->modify( '-' . ( 2 * $n - 1 ) . ' days' )->format( 'Y-m-d' );
		return array( array( $from, $to ), array( $pfr, $pto ) );
	}

	private static function within( $day, $r ) { return null === $r || ( $day >= $r[0] && $day <= $r[1] ); }

	public static function kind( $e ) {
		if ( 'asset.reused' === $e->event_type ) return 'reuse';
		$p = strstr( $e->event_type, '.', true );
		return in_array( $p, self::KINDS, true ) ? $p : 'other';
	}

	private static function verified( $e ) { return 'verified' === $e->verification_state; }

	private static function rank( &$rows, $keys ) {
		usort( $rows, function ( $a, $b ) use ( $keys ) {
			foreach ( $keys as $k ) { if ( $a[ $k ] !== $b[ $k ] ) return $a[ $k ] < $b[ $k ] ? 1 : -1; }
			return strcmp( $a['id'], $b['id'] );
		} );
	}

	/**
	 * $live: sự kiện đã lọc (TOL_Rules::live). $o: now (int, UTC), tz, window, repo (slug|''), kind (pr|asset|release|reuse|''), verified (bool),
	 * roles (asset_id ⇒ vai chính | 'UNKNOWN'), limit (bảng xếp hạng, mặc định 10).
	 */
	public static function compute( $live, $o ) {
		$tz = $o['tz']; $limit = isset( $o['limit'] ) ? (int) $o['limit'] : 10;
		list( $r, $prev ) = self::range( $o['window'], $o['now'], $tz );
		$roles = isset( $o['roles'] ) ? $o['roles'] : array();
		$repo  = isset( $o['repo'] ) ? $o['repo'] : '';
		$c = array( 'prs_opened' => 0, 'prs_merged_verified' => 0, 'prs_merged_pending' => 0, 'prs_closed_unmerged' => 0, 'reviews' => 0, 'releases' => 0,
			'assets_created' => 0, 'assets_changed' => 0, 'assets_retired' => 0, 'fixed_verified' => 0, 'optimized_verified' => 0,
			'reuse_new_verified' => 0, 'reuse_new_observed' => 0, 'active_repos' => 0, 'active_contributors' => 0 );
		$feed = array(); $repos = array(); $people = array(); $merged = array();
		$pair_first = array(); $pair_ver = array(); $reuse_events = array();
		$authors = array(); $reviewers = array(); $improved = array( 'fixed' => array(), 'optimized' => array() );
		foreach ( $live as $e ) {
			$day = self::day( $e->occurred_at, $tz );
			$mine = ! $repo || $e->repo_slug === $repo;
			// cạnh dùng lại (người dùng, tài sản): lần đầu thấy + đã xác minh chưa — tính trên TOÀN sổ tới cuối cửa sổ
			if ( 'asset.reused' === $e->event_type && ( null === $r || $day <= $r[1] ) ) {
				foreach ( $e->asset_ids as $id ) {
					$k = $e->repo_slug . "\n" . $id;
					if ( ! isset( $pair_first[ $k ] ) ) $pair_first[ $k ] = $day;
					if ( self::verified( $e ) ) { if ( ! isset( $pair_ver[ $k ] ) ) $pair_ver[ $k ] = $day; $reuse_events[ $id ] = ( isset( $reuse_events[ $id ] ) ? $reuse_events[ $id ] : 0 ) + 1; }
				}
			}
			if ( ! $mine || ! self::within( $day, $r ) ) continue;
			$t = $e->event_type; $pr = $e->repo_slug . '#' . $e->pr_number;
			$repos[ $e->repo_slug ] = true;
			foreach ( $e->public_actor_ids as $a ) $people[ $a->id ] = true;
			if ( 'pr.opened' === $t ) $c['prs_opened']++;
			if ( 'pr.closed_unmerged' === $t ) $c['prs_closed_unmerged']++;
			if ( 'pr.reviewed' === $t ) {
				$c['reviews']++;
				foreach ( $e->public_actor_ids as $a ) if ( 'reviewer' === $a->role ) $reviewers[ $a->id ][ $pr ] = true; // một PR tính một lần dù review nhiều lượt
			}
			if ( 'pr.merged' === $t ) {
				$merged[ $pr ] = ( isset( $merged[ $pr ] ) && $merged[ $pr ] ) || self::verified( $e );
				foreach ( $e->public_actor_ids as $a ) if ( 'author' === $a->role ) $authors[ $a->id ][ $pr ] = ( isset( $authors[ $a->id ][ $pr ] ) && $authors[ $a->id ][ $pr ] ) || self::verified( $e );
			}
			if ( 'release.published' === $t ) $c['releases']++;
			if ( 'asset.created' === $t ) $c['assets_created'] += count( $e->asset_ids );
			if ( 'asset.changed' === $t ) $c['assets_changed'] += count( $e->asset_ids );
			if ( 'asset.deprecated' === $t || 'asset.removed' === $t ) $c['assets_retired'] += count( $e->asset_ids );
			foreach ( array( 'fixed', 'optimized' ) as $x ) {
				if ( "asset.$x" === $t && self::verified( $e ) ) {
					$c[ "{$x}_verified" ] += count( $e->asset_ids );
					foreach ( $e->asset_ids as $id ) $improved[ $x ][ $id ] = ( isset( $improved[ $x ][ $id ] ) ? $improved[ $x ][ $id ] : 0 ) + 1;
				}
			}
			$k = isset( $o['kind'] ) ? $o['kind'] : '';
			if ( ( ! $k || self::kind( $e ) === $k ) && ( empty( $o['verified'] ) || self::verified( $e ) ) ) $feed[] = $e;
		}
		foreach ( $merged as $v ) $c[ $v ? 'prs_merged_verified' : 'prs_merged_pending' ]++;
		$c['active_repos'] = count( $repos ); $c['active_contributors'] = count( $people );
		// dùng lại: cạnh mới trong cửa sổ (theo ngày thấy lần đầu); lọc repo = repo DÙNG
		$new = array(); $newprev = array();
		foreach ( $pair_first as $k => $d ) {
			list( $consumer, $id ) = explode( "\n", $k, 2 );
			if ( $repo && $consumer !== $repo ) continue;
			$vd = isset( $pair_ver[ $k ] ) ? $pair_ver[ $k ] : null;
			if ( self::within( $d, $r ) ) { if ( null !== $vd ) $c['reuse_new_verified']++; else $c['reuse_new_observed']++; }
			if ( null !== $vd && null !== $r && self::within( $vd, $r ) ) $new[ $id ] = ( isset( $new[ $id ] ) ? $new[ $id ] : 0 ) + 1;
			if ( null !== $vd && null !== $prev && self::within( $vd, $prev ) ) $newprev[ $id ] = ( isset( $newprev[ $id ] ) ? $newprev[ $id ] : 0 ) + 1;
		}
		// Dùng lại nhiều nhất (tới cuối cửa sổ): số repo dùng có cạnh đã xác minh ↓, số sự kiện dùng lại đã xác minh ↓, mã ↑
		$users = array(); $observed = array();
		foreach ( $pair_first as $k => $d ) {
			list( $consumer, $id ) = explode( "\n", $k, 2 );
			if ( isset( $pair_ver[ $k ] ) ) $users[ $id ][ $consumer ] = true; else $observed[ $id ][ $consumer ] = true;
		}
		$reused = array();
		foreach ( $users as $id => $set ) $reused[] = array( 'id' => $id, 'repos' => count( $set ), 'events' => $reuse_events[ $id ], 'observed_repos' => isset( $observed[ $id ] ) ? count( $observed[ $id ] ) : 0, 'consumers' => array_keys( $set ) );
		self::rank( $reused, array( 'repos', 'events' ) );
		$rising = array();
		foreach ( $new as $id => $n ) $rising[] = array( 'id' => $id, 'new' => $n, 'delta' => $n - ( isset( $newprev[ $id ] ) ? $newprev[ $id ] : 0 ) );
		self::rank( $rising, array( 'new', 'delta' ) );
		$imp = array();
		foreach ( $improved as $x => $m ) { $rows = array(); foreach ( $m as $id => $n ) $rows[] = array( 'id' => $id, 'count' => $n ); self::rank( $rows, array( 'count' ) ); $imp[ $x ] = array_slice( $rows, 0, $limit ); }
		$ar = array();
		foreach ( $authors as $id => $prs ) { $v = count( array_filter( $prs ) ); $ar[] = array( 'id' => $id, 'verified' => $v, 'pending' => count( $prs ) - $v ); }
		self::rank( $ar, array( 'verified', 'pending' ) );
		$rr = array();
		foreach ( $reviewers as $id => $prs ) $rr[] = array( 'id' => $id, 'prs' => count( $prs ) );
		self::rank( $rr, array( 'prs' ) );
		// dùng theo vai chính: cạnh đã xác minh (tới cuối cửa sổ), có ô UNKNOWN
		$by_role = array();
		foreach ( $users as $id => $set ) { $role = isset( $roles[ $id ] ) ? $roles[ $id ] : 'UNKNOWN'; $by_role[ $role ] = ( isset( $by_role[ $role ] ) ? $by_role[ $role ] : 0 ) + count( $set ); }
		arsort( $by_role ); // hoà: thứ tự chèn ổn định không đảm bảo ⇒ xếp lại theo (số ↓, tên ↑)
		$tmp = array(); foreach ( $by_role as $k => $n ) $tmp[] = array( 'id' => $k, 'edges' => $n ); self::rank( $tmp, array( 'edges' ) );
		usort( $feed, function ( $a, $b ) { return strcmp( $b->occurred_at, $a->occurred_at ) ?: strcmp( $b->event_id, $a->event_id ); } );
		return array(
			'version' => self::VERSION, 'window' => $o['window'], 'range' => $r, 'tz' => $tz, 'repo' => $repo,
			'counters' => $c, 'feed' => $feed,
			'reused' => array_slice( $reused, 0, $limit ), 'rising' => null === $r ? null : array_slice( $rising, 0, $limit ), 'improved' => $imp,
			'contributors' => array( 'author' => array_slice( $ar, 0, $limit ), 'reviewer' => array_slice( $rr, 0, $limit ) ),
			'roles' => $tmp, 'not_measured' => self::NOT_MEASURED,
		);
	}

	/**
	 * [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — chỉ dòng hoạt động (cùng điều kiện lọc với compute(): repo, cửa sổ, loại, chỉ đã xác minh), mới trước.
	 * Dùng khi số đo lấy từ đệm (đệm không giữ feed). Phải luôn trả đúng mảng 'feed' của compute() — test T11 so hai đường.
	 */
	public static function feed( $live, $o ) {
		list( $r ) = self::range( $o['window'], $o['now'], $o['tz'] );
		$repo = isset( $o['repo'] ) ? $o['repo'] : ''; $k = isset( $o['kind'] ) ? $o['kind'] : '';
		$feed = array();
		foreach ( $live as $e ) {
			if ( $repo && $e->repo_slug !== $repo ) continue;
			if ( ! self::within( self::day( $e->occurred_at, $o['tz'] ), $r ) ) continue;
			if ( ( ! $k || self::kind( $e ) === $k ) && ( empty( $o['verified'] ) || self::verified( $e ) ) ) $feed[] = $e;
		}
		usort( $feed, function ( $a, $b ) { return strcmp( $b->occurred_at, $a->occurred_at ) ?: strcmp( $b->event_id, $a->event_id ); } );
		return $feed;
	}

	/** Hồ sơ một người (mã gh:N): PR là tác giả (đã xác minh / chờ), PR đã review, PR đã mở — tách vai, không gộp điểm. */
	public static function person( $live, $id ) {
		$out = array( 'author' => array(), 'reviewer' => array(), 'opener' => array(), 'merger' => array(), 'first' => null, 'last' => null );
		foreach ( $live as $e ) {
			foreach ( $e->public_actor_ids as $a ) {
				if ( $a->id !== $id ) continue;
				$pr = $e->repo_slug . '#' . $e->pr_number;
				$out['first'] = $out['first'] ?: $e->occurred_at; $out['last'] = $e->occurred_at;
				$row = array( 'repo' => $e->repo_slug, 'pr' => $e->pr_number, 'at' => $e->occurred_at, 'verified' => self::verified( $e ), 'summary' => property_exists( $e, 'summary' ) ? $e->summary : null );
				if ( isset( $out[ $a->role ] ) ) {
					if ( isset( $out[ $a->role ][ $pr ] ) ) $row['verified'] = $row['verified'] || $out[ $a->role ][ $pr ]['verified'];
					$out[ $a->role ][ $pr ] = $row;
				}
			}
		}
		foreach ( array( 'author', 'reviewer', 'opener', 'merger' ) as $k ) { $out[ $k ] = array_values( $out[ $k ] ); usort( $out[ $k ], function ( $a, $b ) { return strcmp( $b['at'], $a['at'] ); } ); }
		return $out;
	}

	/** Mọi mã người xuất hiện (để dựng trang người đóng góp). */
	public static function people( $live ) {
		$ids = array();
		foreach ( $live as $e ) foreach ( $e->public_actor_ids as $a ) $ids[ $a->id ] = true;
		$ids = array_keys( $ids ); sort( $ids, SORT_STRING );
		return $ids;
	}

	/** Dòng thời gian của một tài sản (mọi sự kiện có asset_id đó), mới trước. */
	public static function timeline( $live, $asset_id ) {
		$out = array();
		foreach ( $live as $e ) if ( in_array( $asset_id, $e->asset_ids, true ) ) $out[] = $e;
		usort( $out, function ( $a, $b ) { return strcmp( $b->occurred_at, $a->occurred_at ) ?: strcmp( $b->event_id, $a->event_id ); } );
		return $out;
	}
}
