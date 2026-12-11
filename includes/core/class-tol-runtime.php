<?php
/**
 * [2026-12-11 07:32 PM Johnny Chu - Chu Hoàng Anh] LCL-C07 — số đếm runtime tự nguyện, thuật toán bol_runtime@1 (chuẩn LIBRARY-ACTIVITY 0.4.0 §3c, R-LA-19…22).
 * Đọc library/_runtime/summary.json (bizcity_library_runtime_summary@1) đã qua bộ kiểm của bizcity-platform và manifest; ở đây kiểm lại khuôn chặt
 * (khuôn đóng, cột cố định, mẫu mã / ngày / số) — sai một dòng ⇒ bỏ cả tệp, hiện "chưa đo".
 *   - Tự khai (declared), không bao giờ "đã xác minh"; KHÔNG ngoại suy (sampled giữ đúng số báo).
 *   - Chỉ environment production vào bảng "Gọi nhiều nhất"; môi trường khác hiện riêng, không xếp hạng.
 *   - Xếp: tổng lượt gọi ↓ → số repo báo ↓ → mã ↑. Tách khỏi bol_rank@1.
 *   - Ngày = nhãn ngày trong tệp (theo tz app khai), so với khoảng ngày của cửa sổ (TOL_Metrics::range).
 * Thuần PHP, không WordPress.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Runtime {
	const SUMMARY = 'bizcity_library_runtime_summary@1';
	const ALGO    = 'bol_runtime@1';
	const COLUMNS = array( 'date', 'asset_id', 'release', 'consumer', 'environment', 'calls' );
	const ENVS    = array( 'production', 'staging', 'dev', 'test' );
	const ASSET_RE = '~^[@A-Za-z0-9_./-]{1,200}#[A-Za-z0-9_$]{1,120}$~D';
	const SLUG_RE  = '~^[A-Za-z0-9-]{1,39}/[A-Za-z0-9._-]{1,100}$~D';

	/** Chuỗi JSON ⇒ array( 'sources' => [...], 'rows' => [[date, asset, release, consumer, env, calls]…] ) hoặc null (khuôn sai / rỗng chuỗi). */
	public static function parse( $json ) {
		if ( ! is_string( $json ) || '' === $json ) return null;
		$d = json_decode( $json, true, 16 );
		if ( ! is_array( $d ) || self::SUMMARY !== ( isset( $d['schema_version'] ) ? $d['schema_version'] : '' ) || self::ALGO !== ( isset( $d['algorithm'] ) ? $d['algorithm'] : '' ) ) return null;
		if ( ! isset( $d['columns'], $d['rows'], $d['sources'] ) || self::COLUMNS !== $d['columns'] || ! is_array( $d['rows'] ) || ! is_array( $d['sources'] ) ) return null;
		$src = array();
		foreach ( $d['sources'] as $s ) {
			if ( ! is_array( $s ) || ! isset( $s['consumer'], $s['environment'], $s['period'], $s['coverage'], $s['sampling'] ) ) return null;
			if ( ! is_string( $s['consumer'] ) || ! preg_match( self::SLUG_RE, $s['consumer'] ) || ! in_array( $s['environment'], self::ENVS, true ) || ! is_string( $s['period'] ) || ! preg_match( '/^[0-9]{4}-[0-9]{2}$/D', $s['period'] ) ) return null;
			$c = $s['coverage']; $m = $s['sampling'];
			if ( ! is_array( $c ) || ! is_int( isset( $c['instances_reporting'] ) ? $c['instances_reporting'] : null ) || ! ( null === $c['instances_total'] || is_int( $c['instances_total'] ) ) ) return null;
			if ( ! is_array( $m ) || ! in_array( isset( $m['method'] ) ? $m['method'] : '', array( 'full', 'sampled' ), true ) || ! ( is_int( $m['rate'] ) || is_float( $m['rate'] ) ) ) return null;
			$src[] = array( 'consumer' => $s['consumer'], 'environment' => $s['environment'], 'period' => $s['period'], 'reporting' => $c['instances_reporting'], 'total' => $c['instances_total'], 'method' => $m['method'], 'rate' => (float) $m['rate'] );
		}
		$rows = array();
		foreach ( $d['rows'] as $r ) {
			if ( ! is_array( $r ) || 6 !== count( $r ) || array_keys( $r ) !== range( 0, 5 ) ) return null;
			list( $date, $id, $rel, $cons, $env, $calls ) = $r;
			if ( ! is_string( $date ) || ! preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date ) || ! is_string( $id ) || ! preg_match( self::ASSET_RE, $id )
				|| ! is_string( $rel ) || ! preg_match( '/^[0-9A-Za-z][0-9A-Za-z.+-]{0,39}$/D', $rel ) || ! is_string( $cons ) || ! preg_match( self::SLUG_RE, $cons )
				|| ! in_array( $env, self::ENVS, true ) || ! is_int( $calls ) || $calls < 0 ) return null;
			$rows[] = $r;
		}
		return array( 'sources' => $src, 'rows' => $rows );
	}

	/** Có số đo chưa (ít nhất một tệp nguồn). Chưa ⇒ "chưa đo", không phải 0. */
	public static function measured( $s ) { return is_array( $s ) && ! empty( $s['sources'] ); }

	/**
	 * Số đo trong cửa sổ. $o: now, tz, window, repo (slug repo DÙNG | ''), asset ('' | mã), limit.
	 * Trả array( measured, range, calls, consumers, other_env (env ⇒ lượt), top: [{id, calls, consumers}], coverage: [{consumer, reporting, total, method, rate}] ).
	 */
	public static function board( $s, $o ) {
		$limit = isset( $o['limit'] ) ? (int) $o['limit'] : 10;
		list( $r ) = TOL_Metrics::range( $o['window'], $o['now'], $o['tz'] );
		$out = array( 'algorithm' => self::ALGO, 'provenance' => 'declared', 'measured' => self::measured( $s ), 'range' => $r, 'calls' => 0, 'consumers' => 0, 'other_env' => array(), 'top' => array(), 'coverage' => array() );
		if ( ! $out['measured'] ) return $out;
		$repo = isset( $o['repo'] ) ? (string) $o['repo'] : ''; $asset = isset( $o['asset'] ) ? (string) $o['asset'] : '';
		$by = array(); $cons = array();
		foreach ( $s['rows'] as $x ) {
			list( $date, $id, , $c, $env, $calls ) = $x;
			if ( ( $repo && $c !== $repo ) || ( $asset && $id !== $asset ) ) continue;
			if ( null !== $r && ( $date < $r[0] || $date > $r[1] ) ) continue;
			if ( 'production' !== $env ) { $out['other_env'][ $env ] = ( isset( $out['other_env'][ $env ] ) ? $out['other_env'][ $env ] : 0 ) + $calls; continue; }
			$out['calls'] += $calls; $cons[ $c ] = true;
			if ( ! isset( $by[ $id ] ) ) $by[ $id ] = array( 'id' => $id, 'calls' => 0, 'c' => array() );
			$by[ $id ]['calls'] += $calls; $by[ $id ]['c'][ $c ] = true;
		}
		$top = array();
		foreach ( $by as $x ) $top[] = array( 'id' => $x['id'], 'calls' => $x['calls'], 'consumers' => count( $x['c'] ) );
		usort( $top, function ( $a, $b ) { return $b['calls'] <=> $a['calls'] ?: $b['consumers'] <=> $a['consumers'] ?: strcmp( $a['id'], $b['id'] ); } );
		$out['top'] = array_slice( $top, 0, $limit ); $out['consumers'] = count( $cons );
		ksort( $out['other_env'] );
		$cov = array();
		foreach ( $s['sources'] as $x ) if ( 'production' === $x['environment'] && ( ! $repo || $x['consumer'] === $repo ) && isset( $cons[ $x['consumer'] ] ) ) {
			$k = $x['consumer'];
			// nhiều tháng: giữ tháng mới nhất của mỗi repo (độ phủ hiện hành)
			if ( ! isset( $cov[ $k ] ) || $x['period'] > $cov[ $k ]['period'] ) $cov[ $k ] = $x;
		}
		ksort( $cov ); $out['coverage'] = array_values( $cov );
		return $out;
	}
}
