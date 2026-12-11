<?php
/**
 * [2026-12-11 06:56 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — đối soát webhook bị mất (PHASE-005 · 32 §10.3): đọc REST CÔNG KHAI của GitHub
 * (không token, không ghi), chỉ GET https://api.github.com/repos/<slug>/pulls cho repo trong library/repos.json ĐÃ KIỂM; mỗi PR ⇒ sự kiện qua
 * cùng bộ chuẩn hoá R-LA-12 (via api). Khoá trùng với webhook ⇒ "duplicate" (không thổi phồng); merge qua REST ⇒ khoá riêng pr/<n>/merged/api, verified.
 * Giới hạn tần suất của GitHub (60 / giờ không token): đọc X-RateLimit-*, 403 / 429 ⇒ lùi dần (60 s × 2^n, tối đa 1 giờ), không gọi lại trước hạn.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TOL_Reconcile {
	const HOST = 'https://api.github.com';

	/**
	 * Thuần: một mục của danh sách /pulls ⇒ các sự kiện. Danh sách KHÔNG có trường `merged` (chỉ bản chi tiết có) — suy từ merged_at (kiểu đã kiểm),
	 * nếu không PR đã merge sẽ bị ghi nhầm là "đóng không merge". Thêm sự kiện "mở" (cùng khoá với webhook ⇒ trùng, không xung đột) cho PR đã đóng.
	 */
	public static function normalize_item( $item, $repos, $now_iso ) {
		if ( ! ( $item instanceof stdClass ) ) return array( 'events' => array(), 'rejected' => array( 'mục không phải object' ) );
		$x = TOL_Json::copy( $item );
		if ( ! property_exists( $x, 'merged' ) ) $x->merged = is_string( isset( $x->merged_at ) ? $x->merged_at : null ) && '' !== $x->merged_at;
		$variants = array( $x );
		if ( 'closed' === ( isset( $x->state ) ? $x->state : '' ) ) { $o = TOL_Json::copy( $x ); $o->state = 'open'; $o->merged = false; $variants[] = $o; }
		$out = array( 'events' => array(), 'rejected' => array(), 'ignored' => array() );
		foreach ( $variants as $v ) {
			$r = TOL_Rules::from_github( $v, 'pull_request', 'api', $repos, $now_iso );
			if ( ! empty( $r['event'] ) ) $out['events'][] = $r['event'];
			elseif ( ! empty( $r['rejected'] ) ) $out['rejected'][] = $r['rejected'];
			else $out['ignored'][] = isset( $r['ignored'] ) ? $r['ignored'] : '?';
		}
		return $out;
	}

	/** Thuần: hạn chờ sau lần bị GitHub từ chối thứ $n (60 s × 2^(n−1), tối đa 3600 s). */
	public static function backoff( $n ) { return (int) min( 3600, 60 * pow( 2, max( 0, $n - 1 ) ) ); }

	public static function run( $per_page = 30 ) {
		if ( ! TOL_Config::reconcile() ) return array( 'status' => 'off' );
		$until = (int) get_option( 'tol_reconcile_wait_until', 0 );
		if ( time() < $until ) return array( 'status' => 'backoff', 'until' => gmdate( 'Y-m-d\TH:i:s\Z', $until ) );
		$raw = TOL_Store::file( 'library/repos.json' );
		$repos = $raw ? TOL_Json::decode( $raw ) : null;
		if ( ! $repos || ! isset( $repos->repos ) ) return array( 'status' => 'waiting', 'message' => 'chưa có library/repos.json đã kiểm' );
		$sum = array( 'status' => 'done', 'requests' => 0, 'added' => 0, 'duplicate' => 0, 'conflict' => 0, 'rejected' => 0, 'error' => 0 ); // [2026-12-11 07:04 PM Johnny Chu - Chu Hoàng Anh] LCL-C06 — 'error' từ add_event (lỗi CSDL)
		$now = gmdate( 'Y-m-d\TH:i:s\Z' ); $dirty = false;
		foreach ( get_object_vars( $repos->repos ) as $r ) {
			if ( ! isset( $r->repo_slug ) || ! preg_match( '~^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$~D', $r->repo_slug ) ) continue;
			$url = self::HOST . '/repos/' . $r->repo_slug . '/pulls?state=all&sort=updated&direction=desc&per_page=' . max( 1, min( 100, (int) $per_page ) );
			$res = wp_safe_remote_get( $url, array( 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 4 * 1048576, 'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'tracking-open-library' ) ) );
			$sum['requests']++;
			if ( is_wp_error( $res ) ) { $sum['status'] = 'partial'; $sum['error'] = $res->get_error_message(); break; }
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 403 === $code || 429 === $code ) {
				$n = (int) get_option( 'tol_reconcile_fails', 0 ) + 1;
				$reset = (int) wp_remote_retrieve_header( $res, 'x-ratelimit-reset' );
				$wait = max( time() + self::backoff( $n ), $reset > time() && $reset < time() + 3600 ? $reset : 0 );
				update_option( 'tol_reconcile_fails', $n, false ); update_option( 'tol_reconcile_wait_until', $wait, false );
				$sum['status'] = 'backoff'; $sum['until'] = gmdate( 'Y-m-d\TH:i:s\Z', $wait ); break;
			}
			if ( 200 !== $code ) { $sum['status'] = 'partial'; $sum['error'] = "HTTP $code"; continue; }
			$list = TOL_Json::decode( wp_remote_retrieve_body( $res ), $ok );
			if ( ! $ok || ! is_array( $list ) ) { $sum['status'] = 'partial'; $sum['error'] = 'thân không phải mảng JSON'; continue; }
			foreach ( $list as $item ) {
				$n = self::normalize_item( $item, $repos, $now );
				$sum['rejected'] += count( $n['rejected'] );
				foreach ( $n['events'] as $e ) { $s = TOL_Store::add_event( $e, 'reconcile' ); $sum[ $s ]++; if ( 'error' === $s ) $sum['status'] = 'partial'; elseif ( 'duplicate' !== $s ) $dirty = true; }
			}
			$left = wp_remote_retrieve_header( $res, 'x-ratelimit-remaining' );
			if ( '' !== $left && (int) $left < 5 ) { $reset = (int) wp_remote_retrieve_header( $res, 'x-ratelimit-reset' ); if ( $reset > time() ) update_option( 'tol_reconcile_wait_until', min( $reset, time() + 3600 ), false ); $sum['status'] = 'partial'; $sum['note'] = 'gần hết hạn mức GitHub — chờ tới lượt sau'; break; }
		}
		if ( 'backoff' !== $sum['status'] ) update_option( 'tol_reconcile_fails', 0, false );
		update_option( 'tol_last_reconcile', array( 'at' => time() ) + $sum, false );
		if ( $dirty ) TOL_Projection::refresh();
		return $sum;
	}
}
