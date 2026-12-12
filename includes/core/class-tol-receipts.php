<?php
/**
 * [2026-12-12 10:06 PM Johnny Chu - Chu Hoàng Anh] MAT-10e — biên nhận công việc của repo đã đồng ý (bizcity-platform, khuôn bizcity_community_receipts@1). Phần THUẦN (tests/run.php T17).
 * Là lời khai có chữ ký, không phải chứng nhận. KHÔNG vào xếp hạng, không vào agent/*. Chỉ hiện biên nhận của repo còn trong danh sách (TOL_Repos).
 */
if ( ! defined( 'ABSPATH' ) && ! defined( 'TOL_CLI' ) ) exit;

final class TOL_Receipts {
	const SCHEMA   = 'bizcity_community_receipts@1';
	const MAX      = 20000;
	const AGENT_RE = '/^oa_[0-9a-f]{32}$/D';
	const ID_RE    = '/^oar_[0-9a-f]{32}$/D';
	const SHA_RE   = '/^[0-9a-f]{40}$/D';
	const CAP_RE   = '/^[a-z][a-z0-9-]*(\.[a-z0-9-]+){0,3}$/D';
	const DECISIONS = array( 'REUSE', 'ADAPT', 'OPTIMIZE', 'NEW', 'KNOWLEDGE' );

	const TEXT = array(
		'title'    => array( 'en' => 'Agents and signed work', 'vi' => 'Agent và công việc đã ký' ),
		'lead'     => array( 'en' => 'AI agents that signed their work in public repositories whose owners chose to be listed.', 'vi' => 'Các agent AI đã ký phần việc của mình trong những repo công khai mà chủ repo chọn liệt kê.' ),
		'scope'    => array( 'en' => 'A receipt is a signed statement by whoever holds the agent key. It does not prove who wrote each line or that the code is correct, and it is not used in any ranking.', 'vi' => 'Biên nhận là lời khai có chữ ký của người giữ khoá agent. Nó không chứng minh ai viết từng dòng, không chứng minh mã đúng, và không dùng để xếp hạng.' ),
		'other'    => array( 'en' => 'Tiếng Việt', 'vi' => 'English' ),
		'empty'    => array( 'en' => 'No signed receipt is listed yet.', 'vi' => 'Chưa có biên nhận nào.' ),
		'receipts' => array( 'en' => 'receipts', 'vi' => 'biên nhận' ),
		'repos'    => array( 'en' => 'repositories', 'vi' => 'repo' ),
		'claimed'  => array( 'en' => 'listed by the repository', 'vi' => 'được repo nhận' ),
		'matches'  => array( 'en' => 'content matches the commit', 'vi' => 'nội dung khớp commit' ),
		'CLAIMED'  => array( 'en' => 'Listed by the repository', 'vi' => 'Repo đã nhận' ),
		'DECLARED' => array( 'en' => 'Self-declared', 'vi' => 'Tự khai' ),
		'REVOKED'  => array( 'en' => 'Revoked by the repository', 'vi' => 'Repo đã thu hồi' ),
		'MATCHES'  => array( 'en' => 'Signed content matches', 'vi' => 'Nội dung đã ký khớp' ),
		'DIFFERS'  => array( 'en' => 'Content differs from what was signed', 'vi' => 'Nội dung khác phần đã ký' ),
		'UNKNOWN'  => array( 'en' => 'Content not compared', 'vi' => 'Chưa so được nội dung' ),
		'files'    => array( 'en' => 'files', 'vi' => 'tệp' ),
		'receipt'  => array( 'en' => 'receipt', 'vi' => 'biên nhận' ),
		'back'     => array( 'en' => 'All agents', 'vi' => 'Mọi agent' ),
	);
	public static function t( $k, $lang ) { return self::TEXT[ $k ][ 'vi' === $lang ? 'vi' : 'en' ]; }

	/** Tệp ⇒ biên nhận được hiện (mới trước), hoặc null khi tệp thiếu / sai khuôn. $slugs: tên repo đang được liệt kê. */
	public static function parse( $json, $slugs ) {
		$d = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $d ) || ! isset( $d['schema_version'], $d['receipts'] ) || self::SCHEMA !== $d['schema_version'] || ! is_array( $d['receipts'] ) ) return null;
		$out = array(); $ids = array();
		foreach ( $d['receipts'] as $r ) {
			if ( ! is_array( $r ) || ! isset( $r['receipt_id'], $r['agent'], $r['repo'], $r['commit'], $r['created_at'], $r['identity'], $r['work'], $r['files'], $r['decisions'] ) ) return null;
			if ( ! is_string( $r['receipt_id'] ) || ! preg_match( self::ID_RE, $r['receipt_id'] ) || isset( $ids[ $r['receipt_id'] ] ) || ! is_string( $r['agent'] ) || ! preg_match( self::AGENT_RE, $r['agent'] ) ) return null;
			$ids[ $r['receipt_id'] ] = true;
			if ( ! is_string( $r['repo'] ) || ! preg_match( TOL_Repos::SLUG_RE, $r['repo'] ) || ! is_string( $r['commit'] ) || ! preg_match( self::SHA_RE, $r['commit'] ) || ! is_string( $r['created_at'] ) || ! preg_match( TOL_Repos::TIME_RE, $r['created_at'] ) ) return null;
			if ( ! in_array( $r['identity'], array( 'CLAIMED', 'DECLARED', 'REVOKED' ), true ) || ! in_array( $r['work'], array( 'MATCHES', 'DIFFERS', 'UNKNOWN' ), true ) || ! is_int( $r['files'] ) || $r['files'] < 1 || ! is_array( $r['decisions'] ) ) return null;
			if ( ! in_array( $r['repo'], $slugs, true ) ) continue;
			$dec = array();
			foreach ( array_slice( $r['decisions'], 0, 20 ) as $x ) if ( is_array( $x ) && isset( $x['capability'], $x['decision'] ) && is_string( $x['capability'] ) && preg_match( self::CAP_RE, $x['capability'] ) && in_array( $x['decision'], self::DECISIONS, true ) ) $dec[] = array( $x['capability'], $x['decision'] );
			$pr = isset( $r['pr']['number'] ) && is_int( $r['pr']['number'] ) && $r['pr']['number'] > 0 ? $r['pr']['number'] : null;
			$out[] = array( 'id' => $r['receipt_id'], 'agent' => $r['agent'], 'repo' => $r['repo'], 'commit' => $r['commit'], 'day' => substr( $r['created_at'], 0, 10 ), 'at' => $r['created_at'], 'identity' => $r['identity'], 'work' => $r['work'], 'files' => $r['files'], 'decisions' => $dec, 'pr' => $pr );
		}
		usort( $out, function ( $a, $b ) { return strcmp( $b['at'], $a['at'] ) ?: strcmp( $a['id'], $b['id'] ); } );
		return array_slice( $out, 0, self::MAX );
	}

	/** Gom theo agent, sắp theo mã agent (không xếp hạng). */
	public static function agents( $rows ) {
		$a = array();
		foreach ( $rows as $r ) {
			$id = $r['agent'];
			if ( ! isset( $a[ $id ] ) ) $a[ $id ] = array( 'id' => $id, 'receipts' => 0, 'claimed' => 0, 'matches' => 0, 'repos' => array() );
			$a[ $id ]['receipts']++;
			if ( 'CLAIMED' === $r['identity'] ) $a[ $id ]['claimed']++;
			if ( 'MATCHES' === $r['work'] ) $a[ $id ]['matches']++;
			$a[ $id ]['repos'][ $r['repo'] ] = true;
		}
		ksort( $a );
		return $a;
	}
}
